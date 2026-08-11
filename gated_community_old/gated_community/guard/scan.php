<?php
// guard/scan.php
require_once __DIR__ . '/../includes/config.php';
requireRole('guard');
$pageTitle = 'QR Scanner — ' . APP_NAME;
$guardId   = $_SESSION['user_id'];
$db = db();

$mode     = $_GET['mode'] ?? 'checkin'; // checkin | checkout
$prefill  = $_GET['prefill'] ?? '';
$result   = null;
$visitor  = null;
$err      = '';

// ── Process manual token lookup (before scan approval) ───────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $token  = trim($_POST['token'] ?? '');

    if ($action === 'lookup' && $token) {
        // Parse JSON payload if full JSON given, otherwise treat as raw token
        $decoded = json_decode($token, true);
        $rawToken = isset($decoded['token']) ? $decoded['token'] : $token;

        // Owner access
        if (isset($decoded['type']) && $decoded['type'] === 'owner_access') {
            $owner = $db->prepare('SELECT * FROM users WHERE id=? AND role=\'owner\' AND is_active=1');
            $owner->execute([$decoded['owner_id']]);
            $ownerRow = $owner->fetch();
            if ($ownerRow) {
                $result = ['type' => 'owner', 'data' => $ownerRow];
            } else {
                $err = 'Owner not found or inactive.';
            }
        } else {
            // Visitor
            $stmt = $db->prepare('SELECT v.*, u.name AS owner_name, u.house_number FROM visitors v JOIN users u ON u.id=v.owner_id WHERE v.qr_token=?');
            $stmt->execute([$rawToken]);
            $visitor = $stmt->fetch();
            if (!$visitor) {
                $err = 'Invalid QR code — visitor not found.';
            } elseif ($mode === 'checkin') {
                if ($visitor['status'] === 'checked_in')  $err = 'Visitor already checked in.';
                elseif ($visitor['status'] === 'checked_out') $err = 'Visitor has already checked out. QR cannot be reused.';
                elseif ($visitor['status'] === 'expired') $err = 'QR code has expired.';
                elseif ($visitor['qr_expires_at'] && strtotime($visitor['qr_expires_at']) < time())
                    $err = 'QR code expired at ' . date('d M Y H:i', strtotime($visitor['qr_expires_at'])) . '.';
                else $result = ['type' => 'visitor_checkin', 'data' => $visitor];
            } else {
                // checkout
                if ($visitor['status'] === 'pending') $err = 'Visitor has not checked in yet.';
                elseif ($visitor['status'] === 'checked_out') $err = 'Visitor already checked out.';
                else $result = ['type' => 'visitor_checkout', 'data' => $visitor];
            }
        }
    }

    if ($action === 'approve_checkin') {
        $vid = (int)$_POST['visitor_id'];
        $stmt = $db->prepare('SELECT * FROM visitors WHERE id=? AND status=\'pending\'');
        $stmt->execute([$vid]);
        $v = $stmt->fetch();
        if ($v) {
            $db->prepare('UPDATE visitors SET status=\'checked_in\' WHERE id=?')->execute([$vid]);
            $db->prepare('INSERT INTO visit_logs (visitor_id,guard_id,action) VALUES (?,?,\'check_in\')')->execute([$vid, $guardId]);
            $result = ['type'=>'approved_checkin','name'=>$v['visitor_name']];
        } else {
            $err = 'Cannot approve — visitor state changed.';
        }
    }

    if ($action === 'approve_checkout') {
        $vid = (int)$_POST['visitor_id'];
        $stmt = $db->prepare('SELECT * FROM visitors WHERE id=? AND status=\'checked_in\'');
        $stmt->execute([$vid]);
        $v = $stmt->fetch();
        if ($v) {
            $db->prepare('UPDATE visitors SET status=\'checked_out\' WHERE id=?')->execute([$vid]);
            $db->prepare('INSERT INTO visit_logs (visitor_id,guard_id,action) VALUES (?,?,\'check_out\')')->execute([$vid, $guardId]);
            $result = ['type'=>'approved_checkout','name'=>$v['visitor_name']];
        } else {
            $err = 'Cannot check out — visitor state changed.';
        }
    }

    if ($action === 'approve_owner') {
        $oid  = (int)$_POST['owner_id'];
        $oactn = $_POST['owner_action'] ?? 'entry';
        $db->prepare('INSERT INTO owner_access_logs (owner_id,guard_id,action) VALUES (?,?,?)')->execute([$oid, $guardId, $oactn]);
        $result = ['type'=>'approved_owner', 'action' => $oactn];
    }
}

// Recent scans today
$recent = $db->prepare("
  SELECT vl.*, v.visitor_name, v.visitor_phone, v.vehicle_plate, u.name AS guard_name
  FROM visit_logs vl
  JOIN visitors v ON v.id=vl.visitor_id
  JOIN users u ON u.id=vl.guard_id
  WHERE DATE(vl.scanned_at)=CURDATE()
  ORDER BY vl.scanned_at DESC LIMIT 20
");
$recent->execute();
$recentLogs = $recent->fetchAll();
?>
<?php include __DIR__ . '/../includes/header.php'; ?>
<h1 class="page-title">
  <i class="fa fa-qrcode"></i>
  <?= $mode === 'checkin' ? 'Visitor Check-In' : 'Visitor Check-Out' ?>
</h1>

<div class="d-flex gap-2 mb-2">
  <a href="?mode=checkin" class="btn <?= $mode==='checkin'?'btn-success':'btn-secondary' ?>"><i class="fa fa-right-to-bracket"></i> Check-In Mode</a>
  <a href="?mode=checkout" class="btn <?= $mode==='checkout'?'btn-warning':'btn-secondary' ?>"><i class="fa fa-right-from-bracket"></i> Check-Out Mode</a>
  <a href="<?= APP_URL ?>/guard/dashboard.php" class="btn btn-secondary"><i class="fa fa-arrow-left"></i> Dashboard</a>
</div>

<?php if ($err): ?>
  <div class="alert alert-error"><i class="fa fa-circle-exclamation"></i> <?= e($err) ?></div>
<?php endif; ?>
<?php if ($result && $result['type'] === 'approved_checkin'): ?>
  <div class="alert alert-success"><i class="fa fa-check-circle"></i> <strong><?= e($result['name']) ?></strong> has been checked in successfully!</div>
<?php endif; ?>
<?php if ($result && $result['type'] === 'approved_checkout'): ?>
  <div class="alert alert-success"><i class="fa fa-check-circle"></i> <strong><?= e($result['name']) ?></strong> has checked out successfully!</div>
<?php endif; ?>
<?php if ($result && $result['type'] === 'approved_owner'): ?>
  <div class="alert alert-success"><i class="fa fa-check-circle"></i> Owner <?= e($result['action']) ?> recorded.</div>
<?php endif; ?>

<div style="display:grid; grid-template-columns:1fr 1fr; gap:1.25rem; align-items:start">

  <!-- Camera Scanner -->
  <div class="card">
    <div class="card-header"><span class="card-title"><i class="fa fa-camera"></i> Camera Scan</span></div>
    <div id="reader"></div>
    <div class="form-actions" style="justify-content:center; margin-top:1rem">
      <button id="start-scan-btn" class="btn btn-primary" onclick="startCamera()"><i class="fa fa-play"></i> Start Camera</button>
      <button id="stop-scan-btn" class="btn btn-secondary hidden" onclick="stopCamera()"><i class="fa fa-stop"></i> Stop</button>
    </div>
    <p class="text-muted text-center" style="font-size:.82rem; margin-top:.5rem">
      Point camera at QR code. Detected QR will auto-fill below.
    </p>
  </div>

  <!-- Manual Input & Result -->
  <div class="card">
    <div class="card-header"><span class="card-title"><i class="fa fa-keyboard"></i> Manual Entry / Scan Result</span></div>
    <form method="POST" id="lookup-form">
      <input type="hidden" name="action" value="lookup">
      <input type="hidden" name="mode" value="<?= e($mode) ?>">
      <div class="form-group">
        <label>QR Token or Full JSON Payload</label>
        <textarea name="token" id="token-input" class="form-control" rows="4"
          placeholder="Paste QR payload here or scan with camera..."
          style="font-family:monospace;font-size:.8rem"><?= e($prefill ?: '') ?></textarea>
      </div>
      <button type="submit" class="btn btn-primary w-100" style="justify-content:center">
        <i class="fa fa-magnifying-glass"></i> Verify QR
      </button>
    </form>

    <?php if ($result && in_array($result['type'], ['visitor_checkin','visitor_checkout'])): ?>
    <?php $d = $result['data']; ?>
    <div class="scan-result-box success mt-2">
      <h3 style="color:var(--success);margin-bottom:.75rem"><i class="fa fa-circle-check"></i> Visitor Verified</h3>
      <div class="visitor-info-row"><span class="visitor-info-label">Name</span><strong><?= e($d['visitor_name']) ?></strong></div>
      <div class="visitor-info-row"><span class="visitor-info-label">Phone</span><?= e($d['visitor_phone']) ?></div>
      <div class="visitor-info-row"><span class="visitor-info-label">Vehicle</span><?= e($d['vehicle_plate'] ?: '—') ?></div>
      <div class="visitor-info-row"><span class="visitor-info-label">House</span><?= e($d['house_number']) ?></div>
      <div class="visitor-info-row"><span class="visitor-info-label">Owner</span><?= e($d['owner_name']) ?></div>
      <div class="visitor-info-row"><span class="visitor-info-label">Visit Start</span><?= date('d M Y H:i', strtotime($d['visit_start'])) ?></div>
      <div class="visitor-info-row"><span class="visitor-info-label">Visit End</span><?= date('d M Y H:i', strtotime($d['visit_end'])) ?></div>

      <?php if ($result['type'] === 'visitor_checkin'): ?>
      <form method="POST" style="margin-top:1rem">
        <input type="hidden" name="action" value="approve_checkin">
        <input type="hidden" name="visitor_id" value="<?= $d['id'] ?>">
        <button type="submit" class="btn btn-success w-100" style="justify-content:center">
          <i class="fa fa-circle-check"></i> APPROVE CHECK-IN
        </button>
      </form>
      <?php else: ?>
      <form method="POST" style="margin-top:1rem">
        <input type="hidden" name="action" value="approve_checkout">
        <input type="hidden" name="visitor_id" value="<?= $d['id'] ?>">
        <button type="submit" class="btn btn-warning w-100" style="justify-content:center">
          <i class="fa fa-right-from-bracket"></i> CONFIRM CHECK-OUT
        </button>
      </form>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($result && $result['type'] === 'owner'): ?>
    <?php $o = $result['data']; ?>
    <div class="scan-result-box success mt-2">
      <h3 style="color:var(--info);margin-bottom:.75rem"><i class="fa fa-id-card"></i> Owner Identified</h3>
      <div class="visitor-info-row"><span class="visitor-info-label">Owner</span><strong><?= e($o['name']) ?></strong></div>
      <div class="visitor-info-row"><span class="visitor-info-label">House</span><?= e($o['house_number']) ?></div>
      <div class="visitor-info-row"><span class="visitor-info-label">Phone</span><?= e($o['phone']) ?></div>
      <form method="POST" style="margin-top:1rem; display:flex; gap:.5rem">
        <input type="hidden" name="action" value="approve_owner">
        <input type="hidden" name="owner_id" value="<?= $o['id'] ?>">
        <button name="owner_action" value="entry" type="submit" class="btn btn-success" style="flex:1;justify-content:center">
          <i class="fa fa-right-to-bracket"></i> Entry
        </button>
        <button name="owner_action" value="exit" type="submit" class="btn btn-warning" style="flex:1;justify-content:center">
          <i class="fa fa-right-from-bracket"></i> Exit
        </button>
      </form>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- Recent Scan Logs Today -->
<div class="card mt-2">
  <div class="card-header"><span class="card-title"><i class="fa fa-list-check"></i> Today's Scan Log</span></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Time</th><th>Action</th><th>Visitor</th><th>Phone</th><th>Vehicle</th><th>Guard</th></tr></thead>
      <tbody>
        <?php foreach ($recentLogs as $l): ?>
        <tr>
          <td style="font-size:.82rem"><?= date('H:i:s', strtotime($l['scanned_at'])) ?></td>
          <td>
            <?php if ($l['action']==='check_in'): ?>
              <span class="status-badge badge-green"><i class="fa fa-right-to-bracket"></i> Check-In</span>
            <?php else: ?>
              <span class="status-badge badge-yellow"><i class="fa fa-right-from-bracket"></i> Check-Out</span>
            <?php endif; ?>
          </td>
          <td><?= e($l['visitor_name']) ?></td>
          <td><?= e($l['visitor_phone']) ?></td>
          <td><?= e($l['vehicle_plate'] ?: '—') ?></td>
          <td><?= e($l['guard_name']) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$recentLogs): ?>
        <tr><td colspan="6" class="text-center text-muted" style="padding:1.5rem">No scans today.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- html5-qrcode library -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"></script>
<script>
let html5QrCode = null;

function startCamera() {
  document.getElementById('start-scan-btn').classList.add('hidden');
  document.getElementById('stop-scan-btn').classList.remove('hidden');
  html5QrCode = new Html5Qrcode('reader');
  html5QrCode.start(
    { facingMode: 'environment' },
    { fps: 10, qrbox: { width: 250, height: 250 } },
    (decodedText) => {
      document.getElementById('token-input').value = decodedText;
      stopCamera();
      document.getElementById('lookup-form').submit();
    },
    () => {}
  ).catch(e => {
    alert('Camera error: ' + e);
    stopCamera();
  });
}

function stopCamera() {
  if (html5QrCode) {
    html5QrCode.stop().catch(()=>{});
    html5QrCode = null;
  }
  document.getElementById('start-scan-btn').classList.remove('hidden');
  document.getElementById('stop-scan-btn').classList.add('hidden');
}

// Auto-fill prefill token and submit
<?php if ($prefill): ?>
window.addEventListener('DOMContentLoaded', () => {
  document.getElementById('lookup-form').submit();
});
<?php endif; ?>
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
