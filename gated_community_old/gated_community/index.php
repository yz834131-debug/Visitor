<?php
// index.php
require_once __DIR__ . '/includes/config.php';
if (isset($_SESSION['user_id'])) {
    header('Location: ' . match($_SESSION['role']) {
        'admin' => APP_URL . '/admin/dashboard.php',
        'owner' => APP_URL . '/owner/dashboard.php',
        'guard' => APP_URL . '/guard/dashboard.php',
        default  => APP_URL . '/login.php',
    });
} else {
    header('Location: ' . APP_URL . '/login.php');
}
exit;
