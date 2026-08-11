<?php
// owner/dashboard.php
require_once __DIR__ . '/../includes/config.php';
requireRole('owner');
$pageTitle = 'Owner Dashboard — ' . APP_NAME;
$ownerId = $_SESSION['user_id'];
$db = db();

$owner = currentUser();
$totalVisitors = $db->prepare('SELECT COUNT(*) FROM visitors WHERE owner_id=?');
$totalVisitors->execute([$ownerId]);
$totalVisitors = $totalVisitors->fetchColumn();

$activeNow = $db->prepare("SELECT COUNT(*) FROM visitors WHERE owner_id=? AND status='checked_in'");
$activeNow->execute([$ownerId]);
$activeNow = $activeNow->fetchColumn();

$overstay = $db->prepare("SELECT COUNT(*) FROM visitors WHERE owner_id=? AND status='checked_in' AND visit_end < NOW()");
$overstay->execute([$ownerId]);
$overstay = $overstay->fetchColumn();

$todayVisits = $db->prepare("SELECT COUNT(*) FROM visitors WHERE owner_id=? AND DATE(created_at)=CURDATE()");
$todayVisits->execute([$ownerId]);
$todayVisits = $todayVisits->fetchColumn();

// Recent 5 visitors
$stmt = $db->prepare("
  SELECT v.*,
    (SELECT scanned_at FROM visit_logs WHERE visitor_id=v.id AND action='check_in'  ORDER BY scanned_at DESC LIMIT 1) AS checked_in_at,
    (SELECT scanned_at FROM visit_logs WHERE visitor_id=v.id AND action='check_out' ORDER BY scanned_at DESC LIMIT 1) AS checked_out_at
  FROM visitors v
  WHERE v.owner_id=?
  ORDER BY v.created_at DESC
  LIMIT 5
");
$stmt->execute([$ownerId]);
$recent = $stmt->fetchAll();
?>
<?php include __DIR__ . '/../includes/header.php'; ?>
<h1 class="page-title"><i class="fa fa-gauge"></i> My Dashboard</h1>
<p class="text-muted mb-2">Welcome, <strong><?= e($owner['name']) ?></strong> &mdash; House: <strong><?= e($owner['house_number']) ?></strong></p>

<div class="stats-grid">
  <div class="stat-card stat-primary">
    <div class="stat-icon"><i class="fa fa-person-walking"></i></div>
    <div class="stat-value"><?= $totalVisitors ?></div>
    <div class="stat-label">Total Visitors</div>
  </div>
  <div class="stat-card stat-success">
    <div class="stat-icon"><i class="fa fa-calendar-day"></i></div>
    <div class="stat-value"><?= $todayVisits ?></div>
    <div class="stat-label">Today's Visitors</div>
  </div>
  <div class="stat-card stat-warning">
    <div class="stat-icon"><i class="fa fa-circle-dot"></i></div>
    <div class="stat-value"><?= $activeNow ?></div>
    <div class="stat-label">Currently Inside</div>
  </div>
  <div class="stat-card stat-danger">
    <div class="stat-icon"><i class="fa fa-triangle-exclamation"></i></div>
    <div class="stat-value"><?= $overstay ?></div>
    <div class="stat-label">Overstaying</div>
  </div>
</div>

<div class="d-flex gap-2 mb-2 flex-wrap">
  <a href="<?= APP_URL ?>/owner/visitors.php" class="btn btn-primary"><i class="fa fa-plus"></i> Add Visitor</a>
  <a href="<?= APP_URL ?>/owner/my_qr.php" class="btn btn-secondary"><i class="fa fa-qrcode"></i> My Personal QR</a>
  <a href="<?= APP_URL ?>/chat/inbox.php" class="btn btn-secondary"><i class="fa fa-comments"></i> Chat with Guard</a>
</div>

<div class="card">
  <div class="card-header">
    <span class="card-title"><i class="fa fa-clock-rotate-left"></i> Recent Visitors</span>
    <a href="<?= APP_URL ?>/owner/visitors.php" class="btn btn-sm btn-primary">View All</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>Visitor</th><th>Phone</th><th>Vehicle</th><th>Planned Visit</th><th>Check-in</th><th>Check-out</th><th>Status</th><th>QR</th></tr>
      </thead>
      <tbody>
        <?php foreach ($recent as $v): ?>
        <?php
          $now = new DateTime();
          $end = new DateTime($v['visit_end']);
          if ($v['status'] === 'checked_out') $badge = '<span class="status-badge badge-green"><span class="dot dot-green"></span>Checked Out</span>';
          elseif ($v['status'] === 'checked_in' && $end < $now) $badge = '<span class="status-badge badge-red"><span class="dot dot-red"></span>Overstay</span>';
          elseif ($v['status'] === 'checked_in') $badge = '<span class="status-badge badge-yellow"><span class="dot dot-yellow"></span>Inside</span>';
          elseif ($v['status'] === 'expired') $badge = '<span class="status-badge badge-grey">Expired</span>';
          else $badge = '<span class="status-badge badge-blue">Pending</span>';
        ?>
        <tr>
          <td><strong><?= e($v['visitor_name']) ?></strong></td>
          <td><?= e($v['visitor_phone']) ?></td>
          <td><?= e($v['vehicle_plate'] ?: '—') ?></td>
          <td style="font-size:.82rem"><?= date('d/m/y H:i', strtotime($v['visit_start'])) ?> – <?= date('d/m/y H:i', strtotime($v['visit_end'])) ?></td>
          <td style="font-size:.82rem"><?= $v['checked_in_at'] ? date('d/m/y H:i', strtotime($v['checked_in_at'])) : '—' ?></td>
          <td style="font-size:.82rem"><?= $v['checked_out_at'] ? date('d/m/y H:i', strtotime($v['checked_out_at'])) : '—' ?></td>
          <td><?= $badge ?></td>
          <td>
            <a href="<?= APP_URL ?>/owner/visitor_qr.php?id=<?= $v['id'] ?>" class="btn btn-sm btn-primary">
              <i class="fa fa-qrcode"></i> QR
            </a>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$recent): ?>
        <tr><td colspan="8" class="text-center text-muted" style="padding:1.5rem">No visitors yet. <a href="<?= APP_URL ?>/owner/visitors.php">Add one now.</a></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
