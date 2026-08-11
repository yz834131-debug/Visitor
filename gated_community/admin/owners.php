<?php
// admin/owners.php
require_once __DIR__ . '/../includes/config.php';
requireRole('admin');
$pageTitle = 'Manage Owners — ' . APP_NAME;
$db = db();
$msg = $err = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name    = trim($_POST['name']    ?? '');
        $email   = trim($_POST['email']   ?? '');
        $phone   = trim($_POST['phone']   ?? '');
        $house   = trim($_POST['house']   ?? '');
        $role    = $_POST['role'] === 'guard' ? 'guard' : 'owner';
        $pass    = trim($_POST['password'] ?? '');

        if (!$name || !$email || !$pass) {
            $err = 'Name, email, and password are required.';
        } else {
            $hash = password_hash($pass, PASSWORD_BCRYPT, ['cost'=>12]);
            try {
                $stmt = $db->prepare('INSERT INTO users (name,email,phone,password,role,house_number) VALUES (?,?,?,?,?,?)');
                $stmt->execute([$name, $email, $phone, $hash, $role, $house ?: null]);
                $msg = ucfirst($role) . ' account created successfully.';
            } catch (PDOException $e) {
                $err = 'Email already exists.';
            }
        }
    }

    if ($action === 'delete') {
        $id = (int)($_POST['delete_id'] ?? 0);
        if ($id) {
            $db->prepare('DELETE FROM users WHERE id=? AND role IN (\'owner\',\'guard\')', )->execute([$id]);
            $msg = 'Account deleted.';
        }
    }

    if ($action === 'toggle') {
        $id = (int)($_POST['toggle_id'] ?? 0);
        $db->prepare('UPDATE users SET is_active = 1 - is_active WHERE id=?')->execute([$id]);
        $msg = 'Account status updated.';
    }
}

$filter = trim($_GET['q'] ?? '');
$role_f = $_GET['role_f'] ?? '';
$sql = "SELECT u.*, (SELECT COUNT(*) FROM visitors v WHERE v.owner_id=u.id) AS visitor_count FROM users u WHERE u.role IN ('owner','guard')";
$params = [];
if ($filter) { $sql .= ' AND (u.name LIKE ? OR u.email LIKE ? OR u.house_number LIKE ?)'; $params = array_merge($params, ["%$filter%","%$filter%","%$filter%"]); }
if ($role_f) { $sql .= ' AND u.role=?'; $params[] = $role_f; }
$sql .= ' ORDER BY u.role, u.created_at DESC';
$stmt = $db->prepare($sql);
$stmt->execute($params);
$accounts = $stmt->fetchAll();
?>
<?php include __DIR__ . '/../includes/header.php'; ?>
<h1 class="page-title"><i class="fa fa-users"></i> Manage Owners &amp; Guards</h1>

<?php if ($msg): ?><div class="alert alert-success"><i class="fa fa-check-circle"></i> <?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-error"><i class="fa fa-circle-exclamation"></i> <?= e($err) ?></div><?php endif; ?>

<div class="card">
  <div class="card-header">
    <span class="card-title">Create New Account</span>
  </div>
  <form method="POST">
    <input type="hidden" name="action" value="create">
    <div class="form-grid">
      <div class="form-group">
        <label>Role</label>
        <select name="role" class="form-control">
          <option value="owner">Owner</option>
          <option value="guard">Guard / Security</option>
        </select>
      </div>
      <div class="form-group">
        <label>Full Name *</label>
        <input type="text" name="name" class="form-control" placeholder="e.g. Ahmad bin Ali" required>
      </div>
      <div class="form-group">
        <label>Email *</label>
        <input type="email" name="email" class="form-control" placeholder="email@example.com" required>
      </div>
      <div class="form-group">
        <label>Phone Number</label>
        <input type="text" name="phone" class="form-control" placeholder="01X-XXXXXXX">
      </div>
      <div class="form-group">
        <label>House Number <small class="text-muted">(owners)</small></label>
        <input type="text" name="house" class="form-control" placeholder="e.g. A-12">
      </div>
      <div class="form-group">
        <label>Password *</label>
        <input type="password" name="password" class="form-control" placeholder="Min 8 characters" required minlength="8">
      </div>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><i class="fa fa-plus"></i> Create Account</button>
    </div>
  </form>
</div>

<div class="card">
  <div class="card-header">
    <span class="card-title">All Accounts</span>
    <span class="text-muted" style="font-size:.85rem"><?= count($accounts) ?> record(s)</span>
  </div>
  <form method="GET" class="filter-bar" style="margin-bottom:1rem">
    <input type="text" name="q" class="form-control" placeholder="Search name / email / house..." value="<?= e($filter) ?>" style="max-width:260px">
    <select name="role_f" class="form-control" style="max-width:150px">
      <option value="">All Roles</option>
      <option value="owner" <?= $role_f==='owner'?'selected':'' ?>>Owner</option>
      <option value="guard" <?= $role_f==='guard'?'selected':'' ?>>Guard</option>
    </select>
    <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-search"></i> Search</button>
    <a href="owners.php" class="btn btn-secondary btn-sm"><i class="fa fa-rotate"></i> Reset</a>
  </form>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>Role</th><th>Name</th><th>Email</th><th>Phone</th><th>House No.</th><th>Visitors</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($accounts as $a): ?>
        <tr>
          <td>
            <?php if ($a['role'] === 'owner'): ?>
              <span class="status-badge badge-blue">Owner</span>
            <?php else: ?>
              <span class="status-badge badge-grey">Guard</span>
            <?php endif; ?>
          </td>
          <td><strong><?= e($a['name']) ?></strong></td>
          <td><?= e($a['email']) ?></td>
          <td><?= e($a['phone']) ?></td>
          <td><?= e($a['house_number'] ?? '—') ?></td>
          <td><?= $a['visitor_count'] ?></td>
          <td>
            <?php if ($a['is_active']): ?>
              <span class="status-badge badge-green"><span class="dot dot-green"></span>Active</span>
            <?php else: ?>
              <span class="status-badge badge-red">Inactive</span>
            <?php endif; ?>
          </td>
          <td>
            <form method="POST" style="display:inline">
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="toggle_id" value="<?= $a['id'] ?>">
              <button type="submit" class="btn btn-warning btn-sm btn-icon" title="Toggle Active">
                <i class="fa fa-power-off"></i>
              </button>
            </form>
            <form method="POST" style="display:inline">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="delete_id" value="<?= $a['id'] ?>">
              <button type="submit" class="btn btn-danger btn-sm btn-icon" title="Delete"
                data-confirm="Delete this account? All their visitor records will also be removed.">
                <i class="fa fa-trash"></i>
              </button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$accounts): ?>
        <tr><td colspan="8" class="text-center text-muted" style="padding:1.5rem">No accounts found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
