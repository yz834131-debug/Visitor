<?php
// owner/my_qr.php
require_once __DIR__ . '/../includes/config.php';
requireRole('owner');
$owner = currentUser();
$pageTitle = 'My Personal QR — ' . APP_NAME;

$payload = json_encode([
    'type'         => 'owner_access',
    'owner_id'     => $owner['id'],
    'owner_name'   => $owner['name'],
    'house_number' => $owner['house_number'],
    'phone'        => $owner['phone'],
    'generated_at' => date('Y-m-d H:i:s'),
], JSON_UNESCAPED_UNICODE);
?>
<?php include __DIR__ . '/../includes/header.php'; ?>
<h1 class="page-title"><i class="fa fa-id-card"></i> My Personal QR Code</h1>

<div class="card" style="max-width:400px; margin:0 auto; text-align:center">
  <div class="card-header"><span class="card-title">Owner Gate Access QR</span></div>
  <p class="text-muted mb-2" style="font-size:.9rem">Show this to the guard for your own entry/exit.</p>
  <div id="owner-qr-div" style="display:flex;justify-content:center;margin:1rem 0"></div>
  <div class="visitor-info-row"><span class="visitor-info-label">Name</span><span><?= e($owner['name']) ?></span></div>
  <div class="visitor-info-row"><span class="visitor-info-label">House</span><span><?= e($owner['house_number']) ?></span></div>
  <div class="visitor-info-row"><span class="visitor-info-label">Phone</span><span><?= e($owner['phone']) ?></span></div>
  <div class="form-actions" style="justify-content:center;margin-top:1rem">
    <button onclick="downloadQR('owner-qr-div','my_access_qr.png')" class="btn btn-primary">
      <i class="fa fa-download"></i> Download
    </button>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
const payload = <?= json_encode($payload) ?>;
document.addEventListener('DOMContentLoaded', () => {
  generateQR('owner-qr-div', payload, 240);
});
function downloadQR(containerId, filename) {
  const el = document.getElementById(containerId);
  const canvas = el.querySelector('canvas');
  if (canvas) {
    const a = document.createElement('a'); a.href = canvas.toDataURL(); a.download = filename; a.click();
  }
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
