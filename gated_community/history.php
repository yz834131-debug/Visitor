<?php
// history.php
require_once __DIR__ . '/includes/config.php';
requireRole('admin', 'owner', 'guard');
$pageTitle = 'Visit History — ' . APP_NAME;
$db = db();
$role    = $_SESSION['role'];
$userId  = $_SESSION['user_id'];

// Filters
$fName    = trim($_GET['name']    ?? '');
$fOwner   = trim($_GET['owner']   ?? '');
$fVehicle = trim($_GET['vehicle'] ?? '');
$fDateFrom= trim($_GET['from']    ?? '');
$fDateTo  = trim($_GET['to']      ?? '');
$fAction  = trim($_GET['action']  ?? '');

// ── Visitor logs ──────────────────────────────────────────────
$sql = "
  SELECT vl.id, vl.action, vl.scanned_at, vl.notes,
    v.visitor_name, v.visitor_phone, v.vehicle_plate, v.purpose,
    v.visit_start, v.visit_end,
    u_owner.name AS owner_name, u_owner.house_number,
    u_guard.name AS guard_name
  FROM visit_logs vl
  JOIN visitors v ON v.id = vl.visitor_id
  JOIN users u_owner ON u_owner.id = v.owner_id
  LEFT JOIN users u_guard ON u_guard.id = vl.guard_id
  WHERE 1=1
";
$params = [];

if ($role === 'owner') { $sql .= ' AND v.owner_id=?'; $params[] = $userId; }
if ($fName)    { $sql .= ' AND v.visitor_name LIKE ?'; $params[] = "%$fName%"; }
if ($fOwner && $role !== 'owner') { $sql .= ' AND u_owner.name LIKE ?'; $params[] = "%$fOwner%"; }
if ($fVehicle) { $sql .= ' AND v.vehicle_plate LIKE ?'; $params[] = "%$fVehicle%"; }
if ($fDateFrom){ $sql .= ' AND DATE(vl.scanned_at) >= ?'; $params[] = $fDateFrom; }
if ($fDateTo)  { $sql .= ' AND DATE(vl.scanned_at) <= ?'; $params[] = $fDateTo; }
if ($fAction)  { $sql .= ' AND vl.action = ?'; $params[] = $fAction; }
$sql .= ' ORDER BY vl.scanned_at DESC LIMIT 200';

$stmt = $db->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

// ── Owner access logs ─────────────────────────────────────────
$oSql = "
  SELECT oal.*, u.name AS owner_name, u.house_number, u.phone AS owner_phone,
    g.name AS guard_name
  FROM owner_access_logs oal
  JOIN users u ON u.id = oal.owner_id
  LEFT JOIN users g ON g.id = oal.guard_id
  WHERE 1=1
";
$oParams = [];
if ($role === 'owner') { $oSql .= ' AND oal.owner_id=?'; $oParams[] = $userId; }
if ($fDateFrom){ $oSql .= ' AND DATE(oal.scanned_at) >= ?'; $oParams[] = $fDateFrom; }
if ($fDateTo)  { $oSql .= ' AND DATE(oal.scanned_at) <= ?'; $oParams[] = $fDateTo; }
$oSql .= ' ORDER BY oal.scanned_at DESC LIMIT 100';
$ostmt = $db->prepare($oSql);
$ostmt->execute($oParams);
$ownerLogs = $ostmt->fetchAll();
?>
<?php include __DIR__ . '/includes/header.php'; ?>
<h1 class="page-title"><i class="fa fa-clock-rotate-left"></i> Visit History</h1>

<!-- Filter Form -->
<div class="card">
  <form method="GET" class="form-grid" style="align-items:flex-end">
    <div class="form-group">
      <label>Visitor Name</label>
      <input type="text" name="name" class="form-control" placeholder="Search..." value="<?= e($fName) ?>">
    </div>
    <?php if ($role !== 'owner'): ?>
    <div class="form-group">
      <label>Owner Name</label>
      <input type="text" name="owner" class="form-control" placeholder="Owner..." value="<?= e($fOwner) ?>">
    </div>
    <?php endif; ?>
    <div class="form-group">
      <label>Vehicle Plate</label>
      <input type="text" name="vehicle" class="form-control" placeholder="Plate..." value="<?= e($fVehicle) ?>">
    </div>
    <div class="form-group">
      <label>Action</label>
      <select name="action" class="form-control">
        <option value="">All</option>
        <option value="check_in"  <?= $fAction==='check_in' ?'selected':''?>>Check-In</option>
        <option value="check_out" <?= $fAction==='check_out'?'selected':''?>>Check-Out</option>
      </select>
    </div>
    <div class="form-group">
      <label>Date From</label>
      <input type="date" name="from" class="form-control" value="<?= e($fDateFrom) ?>">
    </div>
    <div class="form-group">
      <label>Date To</label>
      <input type="date" name="to" class="form-control" value="<?= e($fDateTo) ?>">
    </div>
    <div class="form-group">
      <div style="display:flex;gap:.5rem">
        <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Filter</button>
        <a href="history.php" class="btn btn-secondary"><i class="fa fa-rotate"></i> Reset</a>
      </div>
    </div>
  </form>
</div>

<!-- Visitor Logs -->
<div class="card">
  <div class="card-header">
    <span class="card-title"><i class="fa fa-list-check"></i> Visitor Scan Logs (<?= count($logs) ?>)</span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>Date &amp; Time</th><th>Action</th><th>Visitor</th><th>Phone</th><th>Vehicle</th><th>House / Owner</th><th>Planned Visit</th><th>Guard</th></tr>
      </thead>
      <tbody>
        <?php foreach ($logs as $l): ?>
        <tr>
          <td style="font-size:.82rem;white-space:nowrap"><?= date('d M Y H:i', strtotime($l['scanned_at'])) ?></td>
          <td>
            <?php if ($l['action']==='check_in'): ?>
              <span class="status-badge badge-green"><span class="dot dot-green"></span>Check-In</span>
            <?php else: ?>
              <span class="status-badge badge-yellow"><span class="dot dot-yellow"></span>Check-Out</span>
            <?php endif; ?>
          </td>
          <td><strong><?= e($l['visitor_name']) ?></strong></td>
          <td><?= e($l['visitor_phone']) ?></td>
          <td><?= e($l['vehicle_plate'] ?: '—') ?></td>
          <td><?= e($l['house_number']) ?><br><small class="text-muted"><?= e($l['owner_name']) ?></small></td>
          <td style="font-size:.8rem">
            <?= date('d/m/y H:i', strtotime($l['visit_start'])) ?><br>
            → <?= date('d/m/y H:i', strtotime($l['visit_end'])) ?>
          </td>
          <td><?= e($l['guard_name'] ?? '—') ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$logs): ?>
        <tr><td colspan="8" class="text-center text-muted" style="padding:1.5rem">No records found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Owner Access Logs -->
<div class="card">
  <div class="card-header">
    <span class="card-title"><i class="fa fa-id-card"></i> Owner Access Logs (<?= count($ownerLogs) ?>)</span>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>Date &amp; Time</th><th>Action</th><th>Owner</th><th>House</th><th>Phone</th><th>Guard</th></tr>
      </thead>
      <tbody>
        <?php foreach ($ownerLogs as $ol): ?>
        <tr>
          <td style="font-size:.82rem;white-space:nowrap"><?= date('d M Y H:i', strtotime($ol['scanned_at'])) ?></td>
          <td>
            <?php if ($ol['action']==='entry'): ?>
              <span class="status-badge badge-blue">Entry</span>
            <?php else: ?>
              <span class="status-badge badge-grey">Exit</span>
            <?php endif; ?>
          </td>
          <td><strong><?= e($ol['owner_name']) ?></strong></td>
          <td><?= e($ol['house_number']) ?></td>
          <td><?= e($ol['owner_phone']) ?></td>
          <td><?= e($ol['guard_name'] ?? '—') ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$ownerLogs): ?>
        <tr><td colspan="6" class="text-center text-muted" style="padding:1.5rem">No owner access records.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
