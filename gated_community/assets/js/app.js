// assets/js/app.js

// ── Auto-dismiss alerts ──────────────────────────────────────
document.querySelectorAll('.alert').forEach(el => {
  setTimeout(() => { el.style.opacity = '0'; el.style.transition = '.5s'; setTimeout(()=>el.remove(),500); }, 4500);
});

// ── Modal helpers ────────────────────────────────────────────
function openModal(id) {
  const m = document.getElementById(id);
  if (m) { m.classList.add('active'); document.body.style.overflow='hidden'; }
}
function closeModal(id) {
  const m = document.getElementById(id);
  if (m) { m.classList.remove('active'); document.body.style.overflow=''; }
}
document.querySelectorAll('.modal-overlay').forEach(overlay => {
  overlay.addEventListener('click', e => { if (e.target === overlay) closeModal(overlay.id); });
});
document.querySelectorAll('[data-modal-open]').forEach(btn => {
  btn.addEventListener('click', () => openModal(btn.dataset.modalOpen));
});
document.querySelectorAll('[data-modal-close]').forEach(btn => {
  btn.addEventListener('click', () => closeModal(btn.dataset.modalClose));
});

// ── Confirm dialogs ──────────────────────────────────────────
document.querySelectorAll('[data-confirm]').forEach(el => {
  el.addEventListener('click', e => {
    if (!confirm(el.dataset.confirm)) e.preventDefault();
  });
});

// ── QR Code generation (uses qrcode.js CDN) ─────────────────
function generateQR(containerId, text, size = 200) {
  const el = document.getElementById(containerId);
  if (!el) return;
  el.innerHTML = '';
  if (typeof QRCode !== 'undefined') {
    new QRCode(el, { text, width: size, height: size, correctLevel: QRCode.CorrectLevel.M });
  } else {
    // Fallback: use Google Charts API
    const img = document.createElement('img');
    img.src = `https://api.qrserver.com/v1/create-qr-code/?size=${size}x${size}&data=${encodeURIComponent(text)}`;
    img.alt = 'QR Code';
    img.style.maxWidth = size + 'px';
    el.appendChild(img);
  }
}

// ── Copy to clipboard ────────────────────────────────────────
function copyToClipboard(text, btn) {
  navigator.clipboard.writeText(text).then(() => {
    const orig = btn.innerHTML;
    btn.innerHTML = '<i class="fa fa-check"></i> Copied!';
    setTimeout(() => btn.innerHTML = orig, 2000);
  });
}

// ── Live clock in nav ────────────────────────────────────────
const clockEl = document.getElementById('live-clock');
if (clockEl) {
  setInterval(() => {
    const n = new Date();
    clockEl.textContent = n.toLocaleTimeString();
  }, 1000);
}

// ── Auto-refresh guard dashboard table every 30s ─────────────
if (document.body.dataset.autoRefresh) {
  setTimeout(() => location.reload(), 30000);
}

// ── Chat polling ─────────────────────────────────────────────
let chatPollTimer;
function startChatPoll(otherUserId) {
  clearInterval(chatPollTimer);
  chatPollTimer = setInterval(() => {
    const lastId = document.querySelector('.message[data-id]')?.dataset.id || 0;
    fetch(`/gated_community/api/chat_poll.php?other_id=${otherUserId}&last_id=${lastId}`)
      .then(r => r.json())
      .then(data => {
        if (data.messages && data.messages.length) {
          const box = document.getElementById('chat-messages');
          data.messages.forEach(m => {
            const div = document.createElement('div');
            div.className = 'message incoming';
            div.dataset.id = m.id;
            div.innerHTML = `${escHtml(m.message)}<div class="message-time">${m.sent_at}</div>`;
            box.appendChild(div);
          });
          box.scrollTop = box.scrollHeight;
        }
        // Update unread badges in sidebar
        if (data.unread_counts) {
          Object.entries(data.unread_counts).forEach(([uid, cnt]) => {
            const badge = document.querySelector(`.unread-badge[data-uid="${uid}"]`);
            if (badge) { badge.textContent = cnt; badge.style.display = cnt > 0 ? '' : 'none'; }
          });
        }
      }).catch(() => {});
  }, 3000);
}

function escHtml(str) {
  return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// ── Download QR as PNG ───────────────────────────────────────
function downloadQR(containerId, filename) {
  const el = document.getElementById(containerId);
  const img = el.querySelector('img');
  if (!img) return;
  const a = document.createElement('a');
  a.href = img.src;
  a.download = filename || 'visitor_qr.png';
  a.click();
}
