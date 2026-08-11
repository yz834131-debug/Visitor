<?php
// owner/visitors.php
require_once __DIR__ . '/../includes/config.php';
requireRole('owner');
$pageTitle = 'My Visitors — ' . APP_NAME;
$ownerId = $_SESSION['user_id'];
$db = db();
$owner = currentUser();
$msg = $err = '';

// Create visitor
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $name    = trim($_POST['v_name']    ?? '');
    $phone   = trim($_POST['v_phone']   ?? '');
    $vehicle = trim($_POST['v_vehicle'] ?? '');
    $purpose = trim($_POST['v_purpose'] ?? '');
    $vstart  = trim($_POST['v_start']   ?? '');
    $vend    = trim($_POST['v_end']     ?? '');

    if (!$name || !$phone || !$vstart || !$vend) {
        $err = 'Visitor name, phone, visit start, and visit end are required.';
    } elseif (strtotime($vend) <= strtotime($vstart)) {
        $err = 'Visit end must be after visit start.';
    } else {
        $token = bin2hex(random_bytes(16));
        $stmt = $db->prepare('INSERT INTO visitors (owner_id,visitor_name,visitor_phone,vehicle_plate,purpose,visit_start,visit_end,qr_token) VALUES (?,?,?,?,?,?,?,?)');
        $stmt->execute([$ownerId, $name, $phone, $vehicle ?: null, $purpose ?: null, $vstart, $vend, $token]);
        $newId = $db->lastInsertId();
        $msg = 'Visitor added! <a href="visitor_qr.php?id=' . $newId . '">Generate QR Code &rarr;</a>';
    }
}

// Delete visitor
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int)($_POST['del_id'] ?? 0);
    $db->prepare('DELETE FROM visitors WHERE id=? AND owner_id=?')->execute([$id, $ownerId]);
    $msg = 'Visitor record deleted.';
}

// Filters
$q = trim($_GET['q'] ?? '');
$status_f = $_GET['sf'] ?? '';
$sql = "
  SELECT v.*,
    (SELECT scanned_at FROM visit_logs WHERE visitor_id=v.id AND action='check_in'  ORDER BY scanned_at DESC LIMIT 1) AS checked_in_at,
    (SELECT scanned_at FROM visit_logs WHERE visitor_id=v.id AND action='check_out' ORDER BY scanned_at DESC LIMIT 1) AS checked_out_at
  FROM visitors v
  WHERE v.owner_id=?
";
$params = [$ownerId];
if ($q) { $sql .= ' AND (v.visitor_name LIKE ? OR v.visitor_phone LIKE ? OR v.vehicle_plate LIKE ?)'; $params = array_merge($params, ["%$q%","%$q%","%$q%"]); }
if ($status_f) { $sql .= ' AND v.status=?'; $params[] = $status_f; }
$sql .= ' ORDER BY v.created_at DESC';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$visitors = $stmt->fetchAll();
?>
<?php include __DIR__ . '/../includes/header.php'; ?>
<h1 class="page-title"><i class="fa fa-person-walking"></i> My Visitors</h1>

<?php if ($msg): ?><div class="alert alert-success"><i class="fa fa-check-circle"></i> <?= $msg ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error"><i class="fa fa-circle-exclamation"></i> <?= e($err) ?></div><?php endif; ?>

<!-- Add Visitor Form -->
<div class="card">
  <div class="card-header"><span class="card-title"><i class="fa fa-plus-circle"></i> Add New Visitor</span></div>
  <form method="POST">
    <input type="hidden" name="action" value="create">
    <div class="form-grid">
      <div class="form-group">
        <label>Visitor Name *</label>
        <input type="text" name="v_name" class="form-control" placeholder="Full name" required>
      </div>
      <div class="form-group">
        <label>Phone Number *</label>
        <input type="text" name="v_phone" class="form-control" placeholder="01X-XXXXXXX" required>
      </div>
      <div class="form-group">
        <label>Car Number Plate <small class="text-muted">(optional)</small></label>
        <input type="text" name="v_vehicle" class="form-control" placeholder="e.g. WXY1234">
      </div>
      <div class="form-group">
        <label>Purpose of Visit <small class="text-muted">(optional)</small></label>
        <input type="text" name="v_purpose" class="form-control" placeholder="e.g. Family visit">
      </div>
      <div class="form-group">
        <label>Planned Visit Start *</label>
        <input type="datetime-local" name="v_start" class="form-control" required>
      </div>
      <div class="form-group">
        <label>Planned Visit End *</label>
        <input type="datetime-local" name="v_end" class="form-control" required>
      </div>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><i class="fa fa-plus"></i> Add Visitor</button>
      <p class="input-hint" style="align-self:center">After adding, click the QR button to generate &amp; share the QR code.</p>
    </div>
  </form>
</div>

<!-- Visitor List -->
<div class="card">
  <div class="card-header">
    <span class="card-title">Visitor List (<?= count($visitors) ?>)</span>
  </div>
  <form method="GET" class="filter-bar">
    <input type="text" name="q" class="form-control" placeholder="Search name / phone / plate..." value="<?= e($q) ?>" style="max-width:260px">
    <select name="sf" class="form-control" style="max-width:160px">
      <option value="">All Status</option>
      <option value="pending"    <?= $status_f==='pending'?'selected':'' ?>>Pending</option>
      <option value="checked_in" <?= $status_f==='checked_in'?'selected':'' ?>>Inside</option>
      <option value="checked_out"<?= $status_f==='checked_out'?'selected':'' ?>>Checked Out</option>
      <option value="expired"    <?= $status_f==='expired'?'selected':'' ?>>Expired</option>
    </select>
    <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-search"></i> Filter</button>
    <a href="visitors.php" class="btn btn-secondary btn-sm"><i class="fa fa-rotate"></i> Reset</a>
  </form>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>#</th><th>Visitor</th><th>Phone</th><th>Vehicle</th><th>Planned Visit</th><th>Check-in</th><th>Check-out</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($visitors as $i => $v): ?>
        <?php
          $now = new DateTime();
          $end = new DateTime($v['visit_end']);
          if ($v['status'] === 'checked_out') $badge = '<span class="status-badge badge-green"><span class="dot dot-green"></span>Out</span>';
          elseif ($v['status'] === 'checked_in' && $end < $now) $badge = '<span class="status-badge badge-red"><span class="dot dot-red"></span>Overstay</span>';
          elseif ($v['status'] === 'checked_in') $badge = '<span class="status-badge badge-yellow"><span class="dot dot-yellow"></span>Inside</span>';
          elseif ($v['status'] === 'expired') $badge = '<span class="status-badge badge-grey">Expired</span>';
          else $badge = '<span class="status-badge badge-blue">Pending</span>';
        ?>
        <tr>
          <td class="text-muted"><?= $i+1 ?></td>
          <td><strong><?= e($v['visitor_name']) ?></strong></td>
          <td><?= e($v['visitor_phone']) ?></td>
          <td><?= e($v['vehicle_plate'] ?: '—') ?></td>
          <td style="font-size:.82rem; white-space:nowrap">
            <?= date('d/m/y H:i', strtotime($v['visit_start'])) ?><br>
            <span class="text-muted">to</span> <?= date('d/m/y H:i', strtotime($v['visit_end'])) ?>
          </td>
          <td style="font-size:.82rem"><?= $v['checked_in_at'] ? date('d/m/y H:i', strtotime($v['checked_in_at'])) : '<span class="text-muted">—</span>' ?></td>
          <td style="font-size:.82rem"><?= $v['checked_out_at'] ? date('d/m/y H:i', strtotime($v['checked_out_at'])) : '<span class="text-muted">—</span>' ?></td>
          <td><?= $badge ?></td>
          <td style="white-space:nowrap">
            <a href="<?= APP_URL ?>/owner/visitor_qr.php?id=<?= $v['id'] ?>" class="btn btn-primary btn-sm">
              <i class="fa fa-qrcode"></i> QR
            </a>
            <form method="POST" style="display:inline">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="del_id" value="<?= $v['id'] ?>">
              <button type="submit" class="btn btn-danger btn-sm btn-icon"
                data-confirm="Delete this visitor record?"><i class="fa fa-trash"></i></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$visitors): ?>
        <tr><td colspan="9" class="text-center text-muted" style="padding:1.5rem">No visitors found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
