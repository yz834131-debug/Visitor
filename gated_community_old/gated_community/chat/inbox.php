<?php
// chat/inbox.php
require_once __DIR__ . '/../includes/config.php';
requireRole('owner', 'guard');
$pageTitle = 'Chat — ' . APP_NAME;
$db     = db();
$myId   = $_SESSION['user_id'];
$myRole = $_SESSION['role'];

// Send message
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $toId  = (int)($_POST['to_id'] ?? 0);
    $msg   = trim($_POST['message'] ?? '');
    if ($toId && $msg) {
        $db->prepare('INSERT INTO chat_messages (sender_id,receiver_id,message) VALUES (?,?,?)')
           ->execute([$myId, $toId, $msg]);
        header('Location: inbox.php?with=' . $toId);
        exit;
    }
}

// Mark messages as read
$withId = (int)($_GET['with'] ?? 0);
if ($withId) {
    $db->prepare('UPDATE chat_messages SET is_read=1 WHERE receiver_id=? AND sender_id=?')->execute([$myId, $withId]);
}

// Contacts: if owner → all guards; if guard → all owners
if ($myRole === 'owner') {
    $contacts = $db->query("SELECT id,name,role,house_number FROM users WHERE role='guard' AND is_active=1 ORDER BY name")->fetchAll();
} else {
    $contacts = $db->query("SELECT id,name,role,house_number FROM users WHERE role='owner' AND is_active=1 ORDER BY name")->fetchAll();
}

// Unread counts per contact
$unreadStmt = $db->prepare("SELECT sender_id, COUNT(*) AS cnt FROM chat_messages WHERE receiver_id=? AND is_read=0 GROUP BY sender_id");
$unreadStmt->execute([$myId]);
$unreadMap = [];
foreach ($unreadStmt->fetchAll() as $r) $unreadMap[$r['sender_id']] = $r['cnt'];

// Conversation
$messages = [];
if ($withId) {
    $stmt = $db->prepare("
        SELECT m.*, u.name AS sender_name
        FROM chat_messages m
        JOIN users u ON u.id=m.sender_id
        WHERE (m.sender_id=? AND m.receiver_id=?) OR (m.sender_id=? AND m.receiver_id=?)
        ORDER BY m.sent_at ASC
        LIMIT 100
    ");
    $stmt->execute([$myId,$withId,$withId,$myId]);
    $messages = $stmt->fetchAll();
}

$withUser = null;
if ($withId) {
    $wu = $db->prepare('SELECT * FROM users WHERE id=?');
    $wu->execute([$withId]);
    $withUser = $wu->fetch();
}
?>
<?php include __DIR__ . '/../includes/header.php'; ?>
<h1 class="page-title"><i class="fa fa-comments"></i> Chat</h1>

<div class="chat-layout">
  <!-- Sidebar: contact list -->
  <div class="chat-sidebar">
    <div style="padding:.85rem 1rem; border-bottom:1px solid var(--border); font-weight:700; font-size:.9rem; color:var(--muted);">
      <?= $myRole === 'owner' ? 'Guards' : 'Owners' ?>
    </div>
    <?php foreach ($contacts as $c): ?>
    <?php $unread = $unreadMap[$c['id']] ?? 0; ?>
    <a href="inbox.php?with=<?= $c['id'] ?>"
       class="chat-contact <?= $withId === $c['id'] ? 'active' : '' ?>">
      <div class="avatar"><?= strtoupper(substr($c['name'],0,1)) ?></div>
      <div>
        <div class="chat-contact-name"><?= e($c['name']) ?></div>
        <div class="chat-contact-role">
          <?= ucfirst($c['role']) ?>
          <?= $c['house_number'] ? '· ' . e($c['house_number']) : '' ?>
        </div>
      </div>
      <?php if ($unread): ?>
        <span class="unread-badge" data-uid="<?= $c['id'] ?>"><?= $unread ?></span>
      <?php else: ?>
        <span class="unread-badge" data-uid="<?= $c['id'] ?>" style="display:none">0</span>
      <?php endif; ?>
    </a>
    <?php endforeach; ?>
    <?php if (!$contacts): ?>
    <p class="text-center text-muted" style="padding:1.5rem;font-size:.85rem">No contacts available.</p>
    <?php endif; ?>
  </div>

  <!-- Chat window -->
  <div class="chat-window">
    <?php if ($withUser): ?>
    <div class="chat-header">
      <div class="d-flex align-center gap-1">
        <div class="avatar"><?= strtoupper(substr($withUser['name'],0,1)) ?></div>
        <div>
          <div><?= e($withUser['name']) ?></div>
          <div style="font-size:.78rem;color:var(--muted);font-weight:400">
            <?= ucfirst($withUser['role']) ?> <?= $withUser['house_number'] ? '· ' . e($withUser['house_number']) : '' ?>
          </div>
        </div>
      </div>
    </div>
    <div class="chat-messages" id="chat-messages">
      <?php foreach ($messages as $m): ?>
      <div class="message <?= $m['sender_id'] == $myId ? 'outgoing' : 'incoming' ?>" data-id="<?= $m['id'] ?>">
        <?= e($m['message']) ?>
        <div class="message-time"><?= date('d/m H:i', strtotime($m['sent_at'])) ?></div>
      </div>
      <?php endforeach; ?>
      <?php if (!$messages): ?>
      <p class="text-center text-muted" style="margin-top:2rem;font-size:.85rem">No messages yet. Say hello!</p>
      <?php endif; ?>
    </div>
    <form method="POST" class="chat-input-area" id="chat-form">
      <input type="hidden" name="to_id" value="<?= $withId ?>">
      <input type="text" name="message" id="msg-input" class="form-control" placeholder="Type a message..." autocomplete="off" required>
      <button type="submit" class="btn btn-primary"><i class="fa fa-paper-plane"></i></button>
    </form>

    <?php else: ?>
    <div style="display:flex;align-items:center;justify-content:center;height:100%;color:var(--muted);flex-direction:column;gap:.5rem">
      <i class="fa fa-comments" style="font-size:3rem;opacity:.3"></i>
      <p>Select a contact to start chatting</p>
    </div>
    <?php endif; ?>
  </div>
</div>

<script>
// Scroll to bottom
const chatBox = document.getElementById('chat-messages');
if (chatBox) chatBox.scrollTop = chatBox.scrollHeight;

// Poll for new messages every 3s
<?php if ($withId): ?>
startChatPoll(<?= $withId ?>);
<?php endif; ?>
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
