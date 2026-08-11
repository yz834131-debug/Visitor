<?php
// api/chat_poll.php
require_once __DIR__ . '/../includes/config.php';
requireRole('owner', 'guard');
$myId   = $_SESSION['user_id'];
$otherId= (int)($_GET['other_id'] ?? 0);
$lastId = (int)($_GET['last_id']  ?? 0);

if (!$otherId) jsonResponse(['messages' => [], 'unread_counts' => []]);

$db = db();

// New messages from the other person
$stmt = $db->prepare("
    SELECT id, message, sent_at
    FROM chat_messages
    WHERE sender_id=? AND receiver_id=? AND id > ?
    ORDER BY sent_at ASC
");
$stmt->execute([$otherId, $myId, $lastId]);
$newMessages = $stmt->fetchAll();

// Mark as read
if ($newMessages) {
    $db->prepare('UPDATE chat_messages SET is_read=1 WHERE sender_id=? AND receiver_id=?')
       ->execute([$otherId, $myId]);
}

// Unread counts from all contacts
$ucStmt = $db->prepare("SELECT sender_id, COUNT(*) AS cnt FROM chat_messages WHERE receiver_id=? AND is_read=0 GROUP BY sender_id");
$ucStmt->execute([$myId]);
$unreadCounts = [];
foreach ($ucStmt->fetchAll() as $r) $unreadCounts[$r['sender_id']] = $r['cnt'];

jsonResponse([
    'messages'      => $newMessages,
    'unread_counts' => $unreadCounts,
]);
