<?php
// admin/dashboard.php
require_once __DIR__ . '/../includes/config.php';
requireRole('admin');
$pageTitle = 'Admin Dashboard — ' . APP_NAME;

$db = db();
$totalOwners   = $db->query("SELECT COUNT(*) FROM users WHERE role='owner'")->fetchColumn();
$totalGuards   = $db->query("SELECT COUNT(*) FROM users WHERE role='guard'")->fetchColumn();
$totalVisitors = $db->query("SELECT COUNT(*) FROM visitors")->fetchColumn();
$todayCheckins = $db->query("SELECT COUNT(*) FROM visit_logs WHERE action='check_in' AND DATE(scanned_at)=CURDATE()")->fetchColumn();
$active        = $db->query("SELECT COUNT(*) FROM visitors WHERE status='checked_in'")->fetchColumn();
$overstay      = $db->query("SELECT COUNT(*) FROM visitors WHERE status='checked_in' AND visit_end < NOW()")->fetchColumn();

$recentOwners = $db->query("SELECT * FROM users WHERE role='owner' ORDER BY created_at DESC LIMIT 5")->fetchAll();
?>
<?php include __DIR__ . '/../includes/header.php'; ?>
<h1 class="page-title"><i class="fa fa-gauge"></i> Admin Dashboard</h1>

<div class="stats-grid">
  <div class="stat-card stat-primary">
    <div class="stat-icon"><i class="fa fa-users"></i></div>
    <div class="stat-value"><?= $totalOwners ?></div>
    <div class="stat-label">Total Owners</div>
  </div>
  <div class="stat-card stat-secondary" style="--clr:var(--mid)">
    <div class="stat-icon"><i class="fa fa-user-shield"></i></div>
    <div class="stat-value" style="color:var(--mid)"><?= $totalGuards ?></div>
    <div class="stat-label">Guards</div>
  </div>
  <div class="stat-card stat-primary">
    <div class="stat-icon"><i class="fa fa-person-walking"></i></div>
    <div class="stat-value"><?= $totalVisitors ?></div>
    <div class="stat-label">Total Visitors</div>
  </div>
  <div class="stat-card stat-success">
    <div class="stat-icon"><i class="fa fa-right-to-bracket"></i></div>
    <div class="stat-value"><?= $todayCheckins ?></div>
    <div class="stat-label">Today Check-ins</div>
  </div>
  <div class="stat-card stat-warning">
    <div class="stat-icon"><i class="fa fa-circle-dot"></i></div>
    <div class="stat-value"><?= $active ?></div>
    <div class="stat-label">Currently Inside</div>
  </div>
  <div class="stat-card stat-danger">
    <div class="stat-icon"><i class="fa fa-triangle-exclamation"></i></div>
    <div class="stat-value"><?= $overstay ?></div>
    <div class="stat-label">Overstaying</div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <span class="card-title"><i class="fa fa-users"></i> Recent Owner Accounts</span>
    <a href="<?= APP_URL ?>/admin/owners.php" class="btn btn-primary btn-sm"><i class="fa fa-plus"></i> Manage Owners</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>House No.</th><th>Joined</th></tr></thead>
      <tbody>
        <?php foreach ($recentOwners as $o): ?>
        <tr>
          <td><?= e($o['name']) ?></td>
          <td><?= e($o['email']) ?></td>
          <td><?= e($o['phone']) ?></td>
          <td><?= e($o['house_number']) ?></td>
          <td><?= date('d M Y', strtotime($o['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$recentOwners): ?>
        <tr><td colspan="5" class="text-center text-muted" style="padding:1.5rem">No owners yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
