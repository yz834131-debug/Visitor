<?php
// guard/dashboard.php
require_once __DIR__ . '/../includes/config.php';
requireRole('guard');
$pageTitle = 'Guard Dashboard — ' . APP_NAME;
$db = db();

// Expire pending QRs that are past qr_expires_at and never checked in
$db->exec("UPDATE visitors SET status='expired' WHERE status='pending' AND qr_expires_at IS NOT NULL AND qr_expires_at < NOW()");

$checkedIn  = $db->query("SELECT COUNT(*) FROM visitors WHERE status='checked_in'")->fetchColumn();
$overstay   = $db->query("SELECT COUNT(*) FROM visitors WHERE status='checked_in' AND visit_end < NOW()")->fetchColumn();
$todayIn    = $db->query("SELECT COUNT(*) FROM visit_logs WHERE action='check_in' AND DATE(scanned_at)=CURDATE()")->fetchColumn();
$todayOut   = $db->query("SELECT COUNT(*) FROM visit_logs WHERE action='check_out' AND DATE(scanned_at)=CURDATE()")->fetchColumn();

// Active visitors list with status
$actives = $db->query("
  SELECT v.*,
    u.name AS owner_name, u.house_number,
    (SELECT scanned_at FROM visit_logs WHERE visitor_id=v.id AND action='check_in' ORDER BY scanned_at DESC LIMIT 1) AS checked_in_at
  FROM visitors v
  JOIN users u ON u.id = v.owner_id
  WHERE v.status='checked_in'
  ORDER BY v.visit_end ASC
")->fetchAll();
?>
<?php include __DIR__ . '/../includes/header.php'; ?>
<div data-auto-refresh="1"></div>
<h1 class="page-title"><i class="fa fa-shield-halved"></i> Guard Dashboard <span style="font-size:.85rem;color:var(--muted);font-weight:400">Live</span></h1>

<div class="stats-grid">
  <div class="stat-card stat-warning">
    <div class="stat-icon"><i class="fa fa-circle-dot"></i></div>
    <div class="stat-value"><?= $checkedIn ?></div>
    <div class="stat-label">Currently Inside</div>
  </div>
  <div class="stat-card stat-danger">
    <div class="stat-icon"><i class="fa fa-triangle-exclamation"></i></div>
    <div class="stat-value"><?= $overstay ?></div>
    <div class="stat-label">Overstaying</div>
  </div>
  <div class="stat-card stat-success">
    <div class="stat-icon"><i class="fa fa-right-to-bracket"></i></div>
    <div class="stat-value"><?= $todayIn ?></div>
    <div class="stat-label">Today Check-ins</div>
  </div>
  <div class="stat-card stat-primary">
    <div class="stat-icon"><i class="fa fa-right-from-bracket"></i></div>
    <div class="stat-value"><?= $todayOut ?></div>
    <div class="stat-label">Today Check-outs</div>
  </div>
</div>

<div class="d-flex gap-2 mb-2 flex-wrap">
  <a href="<?= APP_URL ?>/guard/scan.php?mode=checkin" class="btn btn-success"><i class="fa fa-qrcode"></i> Check-In Scan</a>
  <a href="<?= APP_URL ?>/guard/scan.php?mode=checkout" class="btn btn-warning"><i class="fa fa-qrcode"></i> Check-Out Scan</a>
  <a href="<?= APP_URL ?>/chat/inbox.php" class="btn btn-secondary"><i class="fa fa-comments"></i> Chat</a>
</div>

<!-- Legend -->
<div class="d-flex gap-2 mb-2 align-center flex-wrap" style="font-size:.85rem">
  <strong>Status:</strong>
  <span><span class="dot dot-green"></span>Checked Out</span>
  <span><span class="dot dot-yellow"></span>Inside (On-time)</span>
  <span><span class="dot dot-red"></span>Overstay</span>
</div>

<!-- Active Visitors Table -->
<div class="card">
  <div class="card-header">
    <span class="card-title"><i class="fa fa-users-between-lines"></i> Visitors Currently Inside (<?= count($actives) ?>)</span>
    <span class="text-muted" style="font-size:.8rem">Auto-refreshes every 30s</span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>Status</th><th>Visitor</th><th>Phone</th><th>Vehicle</th><th>House/Owner</th><th>Check-in</th><th>Visit Until</th><th>Action</th></tr>
      </thead>
      <tbody>
        <?php foreach ($actives as $v): ?>
        <?php
          $now = new DateTime();
          $end = new DateTime($v['visit_end']);
          $isOver = $end < $now;
          $dotClass = $isOver ? 'dot-red' : 'dot-yellow';
          $label    = $isOver ? 'Overstay' : 'Inside';
        ?>
        <tr <?= $isOver ? 'style="background:#fff5f5"' : '' ?>>
          <td><span class="dot <?= $dotClass ?>"></span><?= $label ?></td>
          <td><strong><?= e($v['visitor_name']) ?></strong></td>
          <td><?= e($v['visitor_phone']) ?></td>
          <td><?= e($v['vehicle_plate'] ?: '—') ?></td>
          <td><?= e($v['house_number']) ?><br><small class="text-muted"><?= e($v['owner_name']) ?></small></td>
          <td style="font-size:.82rem"><?= $v['checked_in_at'] ? date('d/m/y H:i', strtotime($v['checked_in_at'])) : '—' ?></td>
          <td style="font-size:.82rem;<?= $isOver ? 'color:var(--danger);font-weight:700' : '' ?>"><?= date('d/m/y H:i', strtotime($v['visit_end'])) ?></td>
          <td>
            <a href="<?= APP_URL ?>/guard/scan.php?mode=checkout&prefill=<?= urlencode($v['qr_token']) ?>" class="btn btn-warning btn-sm">
              <i class="fa fa-right-from-bracket"></i> Check-Out
            </a>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$actives): ?>
        <tr><td colspan="8" class="text-center text-muted" style="padding:1.5rem">
          <span class="dot dot-green"></span>No visitors inside currently.
        </td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
