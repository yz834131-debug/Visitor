<?php
// login.php
require_once __DIR__ . '/includes/config.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . match($_SESSION['role']) {
        'admin' => APP_URL . '/admin/dashboard.php',
        'owner' => APP_URL . '/owner/dashboard.php',
        'guard' => APP_URL . '/guard/dashboard.php',
        default  => APP_URL . '/login.php',
    });
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($email && $password) {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['name']    = $user['name'];
            $redirect = match($user['role']) {
                'admin' => APP_URL . '/admin/dashboard.php',
                'owner' => APP_URL . '/owner/dashboard.php',
                'guard' => APP_URL . '/guard/dashboard.php',
                default  => APP_URL . '/login.php',
            };
            header('Location: ' . $redirect);
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    } else {
        $error = 'Please enter both email and password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login &mdash; <?= APP_NAME ?></title>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
<div class="login-page">
  <div class="login-card">
    <div class="login-logo">
      <div class="logo-icon"><i class="fa fa-shield-halved"></i></div>
      <h1><?= APP_NAME ?></h1>
      <p>Gated Community Visitor Management</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error"><i class="fa fa-circle-exclamation"></i> <?= e($error) ?></div>
    <?php endif; ?>
    <?php if (isset($_GET['error']) && $_GET['error'] === 'unauthorized'): ?>
      <div class="alert alert-error"><i class="fa fa-ban"></i> Access denied.</div>
    <?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label for="email"><i class="fa fa-envelope"></i> Email Address</label>
        <input type="email" id="email" name="email" class="form-control" placeholder="your@email.com" value="admin@gated.com" required autofocus value="<?= e($_POST['email'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="password"><i class="fa fa-lock"></i> Password</label>
        <input type="password" id="password" name="password" class="form-control" placeholder="Password" value="Admin@1234" required>
      </div>
      <div style="margin-top:1.5rem">
        <button type="submit" class="btn btn-primary w-100" style="justify-content:center;padding:.75rem">
          <i class="fa fa-right-to-bracket"></i> Sign In
        </button>
      </div>
    </form>

    <div style="margin-top:1.5rem; padding-top:1.25rem; border-top:1px solid var(--border); font-size:.82rem; color:var(--muted); text-align:center;">
      Default Admin: <strong>admin@gated.com</strong> / <strong>Admin@1234</strong>
    </div>
  </div>
</div>
<script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
