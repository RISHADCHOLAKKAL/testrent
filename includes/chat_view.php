<?php
/**
 * Reworked Direct Owner-Tenant Messaging Panel (v3.1)
 * Expects $dashSection ('owner' | 'tenant')
 */
$pdo = getDB();
$uid = (int)$user['id'];

if ($dashSection === 'tenant' && !empty($_GET['start_property'])) {
    $pid = (int)$_GET['start_property'];
    $pStmt = $pdo->prepare('SELECT id, owner_id FROM properties WHERE id = ? LIMIT 1');
    $pStmt->execute([$pid]);
    if ($prop = $pStmt->fetch()) {
        if ((int)$prop['owner_id'] !== $uid) {
            $cChk = $pdo->prepare("SELECT id FROM messages WHERE msg_type = 'thread' AND property_id = ? AND receiver_id = ? LIMIT 1");
            $cChk->execute([$pid, $uid]);
            $cid = $cChk->fetchColumn();
            if (!$cid) {
                $pdo->prepare("INSERT INTO messages (msg_type, property_id, sender_id, receiver_id, message_text, replied_at) VALUES ('thread', ?, ?, ?, 'THREAD', NOW())")
                    ->execute([$pid, $prop['owner_id'], $uid]);
                $cid = $pdo->lastInsertId();
            }
            redirect('tenant/messages.php?conv_id=' . $cid);
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_block') {
    require_csrf();
    $cid = (int)($_POST['conv_id'] ?? 0);
    $pdo->prepare("UPDATE messages SET is_blocked = IF(is_blocked=1, 0, 1), blocked_by = ? WHERE id = ? AND msg_type = 'thread' AND (sender_id = ? OR receiver_id = ?)")
        ->execute([$uid, $cid, $uid, $uid]);
    redirect($dashSection . '/messages.php?conv_id=' . $cid);
}

$col = ($dashSection === 'owner') ? 'c.sender_id' : 'c.receiver_id';
$otherJoin = ($dashSection === 'owner') ? 'c.receiver_id' : 'c.sender_id';
$threadsStmt = $pdo->prepare("
    SELECT c.id, c.property_id, c.sender_id AS owner_id, c.receiver_id AS tenant_id, c.is_blocked, c.blocked_by, c.replied_at AS last_message_at, c.created_at,
           p.title AS property_title, u.full_name AS other_name, u.profile_photo AS other_photo,
           (SELECT COUNT(*) FROM messages m WHERE m.msg_type = 'chat' AND m.conversation_id = c.id AND m.sender_id != ? AND m.is_read = 0) AS unread_count
    FROM messages c
    JOIN properties p ON p.id = c.property_id
    JOIN users u ON u.id = $otherJoin
    WHERE c.msg_type = 'thread' AND $col = ?
    ORDER BY c.replied_at DESC, c.created_at DESC
");
$threadsStmt->execute([$uid, $uid]);
$threads = $threadsStmt->fetchAll();

$activeConvId = (int)($_GET['conv_id'] ?? ($threads[0]['id'] ?? 0));
$activeMenu = 'messages';
$pageTitle = 'Messages – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Direct Owner-Tenant Messages</h2>

    <div class="chat-box">
      <div class="chat-list">
        <?php if (!$threads): ?>
          <div style="padding:18px;color:var(--text-muted);font-size:0.9rem;">No conversations yet.</div>
        <?php else: ?>
          <?php foreach ($threads as $t): ?>
            <a href="?conv_id=<?= (int)$t['id'] ?>" class="chat-thread <?= (int)$t['id'] === $activeConvId ? 'active' : '' ?>">
              <div style="display:flex;align-items:center;gap:10px;">
                <img src="<?= e(property_image_url($t['other_photo'] ?? null)) ?>" alt="" style="width:36px;height:36px;border-radius:50%;object-fit:cover;flex-shrink:0;">
                <div style="flex:1;min-width:0;">
                  <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
                    <strong style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($t['other_name']) ?></strong>
                    <?php if ((int)$t['unread_count'] > 0): ?><span class="badge badge-danger"><?= (int)$t['unread_count'] ?></span><?php endif; ?>
                  </div>
                  <div style="font-size:0.78rem;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($t['property_title']) ?></div>
                </div>
              </div>
            </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <div class="chat-window">
        <?php if ($activeConvId): ?>
          <div style="flex:0 0 auto;padding:12px 16px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;background:var(--surface);">
            <span id="chatStatusText" style="font-size:0.86rem;font-weight:600;">Connecting...</span>
            <form method="POST" style="margin:0;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="toggle_block">
              <input type="hidden" name="conv_id" value="<?= $activeConvId ?>">
              <button type="submit" class="btn btn-outline btn-sm">Block / Unblock</button>
            </form>
          </div>

          <div class="chat-messages" id="chatMessages" style="flex:1 1 0;min-height:0;overflow-y:auto;"></div>

          <form id="chatForm" enctype="multipart/form-data" style="flex:0 0 auto;padding:12px 14px;border-top:1px solid var(--border);display:flex;gap:8px;align-items:center;background:var(--surface);">
            <?= csrf_field() ?>
            <input type="hidden" name="conv_id" value="<?= $activeConvId ?>">
            <label for="chatFile" class="btn btn-outline btn-sm" title="Attach Image/PDF" style="margin:0;flex-shrink:0;">
              <i class="fas fa-paperclip"></i>
            </label>
            <input type="file" name="attachment" id="chatFile" accept=".jpg,.jpeg,.png,.pdf" style="display:none;">
            <span id="chatFileName" style="font-size:0.75rem;color:var(--text-muted);max-width:90px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:none;"></span>
            <input type="text" name="message_text" id="chatInput" class="form-control" style="flex:1;min-width:100px;" placeholder="Type a message..." autocomplete="off">
            <button type="submit" id="chatSendBtn" class="btn btn-primary btn-sm" style="flex-shrink:0;">
              <i class="fas fa-paper-plane"></i> Send
            </button>
          </form>
        <?php else: ?>
          <div style="padding:36px;text-align:center;color:var(--text-muted);">Select a conversation or click "Chat with Owner" on a property to start messaging.</div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>

<?php if ($activeConvId): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const convId = <?= $activeConvId ?>;
  const myId = <?= $uid ?>;
  const fileInput = document.getElementById('chatFile');
  const fileLabel = document.getElementById('chatFileName');

  if (fileInput && fileLabel) {
    fileInput.addEventListener('change', () => {
      if (fileInput.files && fileInput.files[0]) {
        fileLabel.textContent = fileInput.files[0].name;
        fileLabel.style.display = 'inline-block';
      } else {
        fileLabel.style.display = 'none';
      }
    });
  }

  function esc(str) {
    const d = document.createElement('div');
    d.textContent = str || '';
    return d.innerHTML;
  }

  async function fetchMessages() {
    try {
      const res = await fetch(`${SmartHome.baseUrl}/api/chat.php?conv_id=${convId}`);
      const raw = await res.text();
      let data = {};
      try { data = JSON.parse(raw); } catch { return; }
      if (!data.ok) return;

      const statusEl = document.getElementById('chatStatusText');
      statusEl.innerHTML = data.is_blocked ? '<span class="badge badge-danger">Blocked</span>' :
        (data.is_online ? '<span class="badge badge-success">Online</span>' : '<span class="badge badge-secondary">Offline</span>');

      const box = document.getElementById('chatMessages');
      const wasBottom = (box.scrollHeight - box.scrollTop - box.clientHeight) < 80;
      box.innerHTML = data.messages.map(m => {
        const isMe = Number(m.sender_id) === myId;
        return `
          <div class="msg-bubble ${isMe ? 'msg-me' : 'msg-them'}">
            <div style="display:flex;align-items:center;gap:6px;margin-bottom:4px;font-size:0.75rem;opacity:0.85;">
              <img src="${esc(m.sender_photo_url)}" alt="" style="width:20px;height:20px;border-radius:50%;object-fit:cover;">
              <strong>${esc(m.sender_name)}</strong>
            </div>
            <div>${esc(m.message_text)}</div>
            ${m.attachment_path ? `<div style="margin-top:4px;"><a href="${SmartHome.baseUrl}/${esc(m.attachment_path)}" target="_blank" style="color:inherit;text-decoration:underline;">View Attachment</a></div>` : ''}
            <div style="font-size:0.7rem;opacity:0.75;margin-top:4px;">${esc(m.created_at)} ${isMe && m.is_read == 1 ? '✓✓' : (isMe ? '✓' : '')}</div>
          </div>
        `;
      }).join('');
      if (wasBottom || box.dataset.init !== '1') {
        box.scrollTop = box.scrollHeight;
        box.dataset.init = '1';
      }
    } catch (err) {
      console.error('Chat fetch error:', err);
    }
  }

  document.getElementById('chatForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const textVal = document.getElementById('chatInput').value.trim();
    const hasFile = fileInput && fileInput.files && fileInput.files.length > 0;
    if (!textVal && !hasFile) {
      SmartHome.toast('Please enter a message or attach a file.');
      return;
    }

    const btn = document.getElementById('chatSendBtn');
    btn.disabled = true;
    try {
      const fd = new FormData(e.target);
      const res = await fetch(`${SmartHome.baseUrl}/api/chat.php`, {
        method: 'POST',
        headers: { 'X-CSRF-Token': SmartHome.csrfToken },
        body: fd
      });
      const raw = await res.text();
      let data = {};
      try { data = JSON.parse(raw); } catch { data = { ok: false, error: 'Server returned invalid response.' }; }
      if (data.ok) {
        document.getElementById('chatInput').value = '';
        if (fileInput) fileInput.value = '';
        if (fileLabel) fileLabel.style.display = 'none';
        await fetchMessages();
      } else {
        SmartHome.toast(data.error || 'Failed to send message.');
      }
    } catch (err) {
      SmartHome.toast('Network error while sending message.');
    } finally {
      btn.disabled = false;
    }
  });

  fetchMessages();
  setInterval(fetchMessages, 4000);
});
</script>
<?php endif; ?>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
