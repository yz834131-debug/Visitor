<?php
// api/verify_qr.php  — JSON endpoint for AJAX QR verification
require_once __DIR__ . '/../includes/config.php';
requireRole('guard');
$db = db();

$payload = trim($_POST['payload'] ?? '');
if (!$payload) jsonResponse(['ok' => false, 'error' => 'No payload.'], 400);

$decoded = json_decode($payload, true);
$token   = isset($decoded['token']) ? $decoded['token'] : $payload;

// Owner access?
if (isset($decoded['type']) && $decoded['type'] === 'owner_access') {
    $s = $db->prepare('SELECT id,name,house_number,phone FROM users WHERE id=? AND role=\'owner\' AND is_active=1');
    $s->execute([$decoded['owner_id']]);
    $o = $s->fetch();
    if ($o) jsonResponse(['ok' => true, 'type' => 'owner', 'data' => $o]);
    jsonResponse(['ok' => false, 'error' => 'Owner not found.'], 404);
}

$s = $db->prepare('SELECT v.*, u.name AS owner_name, u.house_number FROM visitors v JOIN users u ON u.id=v.owner_id WHERE v.qr_token=?');
$s->execute([$token]);
$v = $s->fetch();
if (!$v) jsonResponse(['ok' => false, 'error' => 'Visitor not found.'], 404);

// Expiry check
if ($v['qr_expires_at'] && strtotime($v['qr_expires_at']) < time() && $v['status'] === 'pending') {
    $db->prepare('UPDATE visitors SET status=\'expired\' WHERE id=?')->execute([$v['id']]);
    $v['status'] = 'expired';
}

jsonResponse(['ok' => true, 'type' => 'visitor', 'data' => $v]);
