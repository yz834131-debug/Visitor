<?php
// owner/visitor_qr.php
require_once __DIR__ . '/../includes/config.php';
requireRole('owner');
$ownerId = $_SESSION['user_id'];
$owner   = currentUser();
$db = db();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: visitors.php'); exit; }

$stmt = $db->prepare('SELECT * FROM visitors WHERE id=? AND owner_id=?');
$stmt->execute([$id, $ownerId]);
$v = $stmt->fetch();
if (!$v) { header('Location: visitors.php'); exit; }

// (Re)generate QR token with 2-hour expiry on each click
$now      = new DateTime();
$expires  = (clone $now)->modify('+' . QR_VALID_HOURS . ' hours');
$db->prepare('UPDATE visitors SET qr_generated_at=?, qr_expires_at=? WHERE id=?')
   ->execute([$now->format('Y-m-d H:i:s'), $expires->format('Y-m-d H:i:s'), $id]);

// Build the QR payload (JSON)
$payload = json_encode([
    'token'         => $v['qr_token'],
    'house'         => $owner['house_number'],
    'owner_name'    => $owner['name'],
    'visitor_name'  => $v['visitor_name'],
    'visitor_phone' => $v['visitor_phone'],
    'vehicle_plate' => $v['vehicle_plate'],
    'purpose'       => $v['purpose'],
    'visit_start'   => $v['visit_start'],
    'visit_end'     => $v['visit_end'],
    'generated_at'  => $now->format('Y-m-d H:i:s'),
    'expires_at'    => $expires->format('Y-m-d H:i:s'),
], JSON_UNESCAPED_UNICODE);

$pageTitle = 'Visitor QR — ' . APP_NAME;
?>
<?php include __DIR__ . '/../includes/header.php'; ?>
<h1 class="page-title"><i class="fa fa-qrcode"></i> Visitor QR Code</h1>

<div style="display:grid; grid-template-columns:1fr 1fr; gap:1.25rem; max-width:800px">
  <!-- Visitor Info -->
  <div class="card">
    <div class="card-header"><span class="card-title">Visitor Details</span></div>
    <div class="visitor-info-row">
      <span class="visitor-info-label">House No.</span>
      <span><?= e($owner['house_number']) ?></span>
    </div>
    <div class="visitor-info-row">
      <span class="visitor-info-label">Owner</span>
      <span><?= e($owner['name']) ?></span>
    </div>
    <div class="visitor-info-row" style="border-top:2px solid var(--border);margin-top:.5rem;padding-top:.5rem">
      <span class="visitor-info-label">Visitor Name</span>
      <span><strong><?= e($v['visitor_name']) ?></strong></span>
    </div>
    <div class="visitor-info-row">
      <span class="visitor-info-label">Phone</span>
      <span><?= e($v['visitor_phone']) ?></span>
    </div>
    <div class="visitor-info-row">
      <span class="visitor-info-label">Vehicle Plate</span>
      <span><?= e($v['vehicle_plate'] ?: '—') ?></span>
    </div>
    <div class="visitor-info-row">
      <span class="visitor-info-label">Purpose</span>
      <span><?= e($v['purpose'] ?: '—') ?></span>
    </div>
    <div class="visitor-info-row">
      <span class="visitor-info-label">Visit Start</span>
      <span><?= date('d M Y H:i', strtotime($v['visit_start'])) ?></span>
    </div>
    <div class="visitor-info-row">
      <span class="visitor-info-label">Visit End</span>
      <span><?= date('d M Y H:i', strtotime($v['visit_end'])) ?></span>
    </div>
  </div>

  <!-- QR Code -->
  <div class="card">
    <div class="card-header"><span class="card-title">Scan QR Code</span></div>
    <div class="qr-container">
      <div id="qr-div"></div>
      <div class="qr-info mt-1">
        QR Generated: <?= $now->format('d M Y H:i') ?><br>
        <span class="qr-expires">Expires: <?= $expires->format('d M Y H:i') ?></span>
      </div>
      <div class="form-actions" style="justify-content:center; margin-top:1rem">
        <button onclick="downloadQR('qr-div','visitor_qr_<?= e($v['visitor_name']) ?>.png')" class="btn btn-primary btn-sm">
          <i class="fa fa-download"></i> Download QR
        </button>
        <button onclick="copyPayload()" class="btn btn-secondary btn-sm">
          <i class="fa fa-copy"></i> Copy Token
        </button>
      </div>
      <div class="mt-2" style="font-size:.75rem; color:var(--muted); text-align:center; word-break:break-all">
        Token: <?= e($v['qr_token']) ?>
      </div>
    </div>
  </div>
</div>

<div class="mt-2">
  <a href="visitors.php" class="btn btn-secondary"><i class="fa fa-arrow-left"></i> Back to Visitors</a>
  <a href="visitor_qr.php?id=<?= $id ?>" class="btn btn-warning"><i class="fa fa-rotate"></i> Refresh QR (Reset 2h timer)</a>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
const payload = <?= json_encode($payload) ?>;
document.addEventListener('DOMContentLoaded', () => {
  generateQR('qr-div', payload, 220);
});
function copyPayload() {
  navigator.clipboard.writeText(payload).then(() => alert('QR payload copied to clipboard!'));
}
function downloadQR(containerId, filename) {
  const el = document.getElementById(containerId);
  const canvas = el.querySelector('canvas');
  const img = el.querySelector('img');
  if (canvas) {
    const a = document.createElement('a');
    a.href = canvas.toDataURL('image/png');
    a.download = filename;
    a.click();
  } else if (img) {
    const a = document.createElement('a');
    a.href = img.src;
    a.download = filename;
    a.click();
  }
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
