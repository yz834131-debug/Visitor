<?php
// includes/header.php
$user = currentUser();
$role = $_SESSION['role'] ?? '';
$roleLabel = ucfirst($role);
$dashboardUrl = match($role) {
    'admin' => APP_URL . '/admin/dashboard.php',
    'owner' => APP_URL . '/owner/dashboard.php',
    'guard' => APP_URL . '/guard/dashboard.php',
    default => APP_URL . '/login.php',
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle ?? APP_NAME) ?></title>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="role-<?= e($role) ?>">
<nav class="navbar">
  <div class="nav-brand">
    <i class="fa fa-shield-halved"></i> <?= APP_NAME ?>
    <span class="role-badge"><?= e($roleLabel) ?></span>
  </div>
  <div class="nav-links">
    <?php if ($role === 'admin'): ?>
      <a href="<?= APP_URL ?>/admin/dashboard.php"><i class="fa fa-gauge"></i> Dashboard</a>
      <a href="<?= APP_URL ?>/admin/owners.php"><i class="fa fa-users"></i> Owners</a>
      <a href="<?= APP_URL ?>/history.php"><i class="fa fa-clock-rotate-left"></i> History</a>
    <?php elseif ($role === 'owner'): ?>
      <a href="<?= APP_URL ?>/owner/dashboard.php"><i class="fa fa-gauge"></i> Dashboard</a>
      <a href="<?= APP_URL ?>/owner/visitors.php"><i class="fa fa-person-walking"></i> Visitors</a>
      <a href="<?= APP_URL ?>/history.php"><i class="fa fa-clock-rotate-left"></i> History</a>
      <a href="<?= APP_URL ?>/chat/inbox.php"><i class="fa fa-comments"></i> Chat</a>
    <?php elseif ($role === 'guard'): ?>
      <a href="<?= APP_URL ?>/guard/dashboard.php"><i class="fa fa-gauge"></i> Dashboard</a>
      <a href="<?= APP_URL ?>/guard/scan.php"><i class="fa fa-qrcode"></i> Scan</a>
      <a href="<?= APP_URL ?>/history.php"><i class="fa fa-clock-rotate-left"></i> History</a>
      <a href="<?= APP_URL ?>/chat/inbox.php"><i class="fa fa-comments"></i> Chat</a>
    <?php endif; ?>
    <a href="<?= APP_URL ?>/logout.php" class="btn-logout"><i class="fa fa-right-from-bracket"></i> Logout</a>
  </div>
</nav>
<main class="main-content">
