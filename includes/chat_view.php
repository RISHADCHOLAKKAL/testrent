<?php
/**
 * Shared Chat UI for Owner & Tenant
 * Expects $dashSection ('owner' | 'tenant')
 */
$pdo = getDB();
$uid = (int)$user['id'];

// Start conversation from property details if ?start_property=ID
if ($dashSection === 'tenant' && !empty($_GET['start_property'])) {
    $pid = (int)$_GET['start_property'];
    $pStmt = $pdo->prepare('SELECT id, owner_id FROM properties WHERE id = ? LIMIT 1');
    $pStmt->execute([$pid]);
    if ($prop = $pStmt->fetch()) {
        if ((int)$prop['owner_id'] !== $uid) {
            $cChk = $pdo->prepare('SELECT id FROM conversations WHERE property_id = ? AND tenant_id = ? LIMIT 1');
            $cChk->execute([$pid, $uid]);
            $cid = $cChk->fetchColumn();
            if (!$cid) {
                $pdo->prepare('INSERT INTO conversations (property_id, owner_id, tenant_id, last_message_at) VALUES (?, ?, ?, NOW())')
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
    $pdo->prepare('UPDATE conversations SET is_blocked = IF(is_blocked=1, 0, 1), blocked_by = ? WHERE id = ? AND (owner_id = ? OR tenant_id = ?)')
        ->execute([$uid, $cid, $uid, $uid]);
    redirect($dashSection . '/messages.php?conv_id=' . $cid);
}

$col = ($dashSection === 'owner') ? 'c.owner_id' : 'c.tenant_id';
$otherJoin = ($dashSection === 'owner') ? 'c.tenant_id' : 'c.owner_id';
$threadsStmt = $pdo->prepare("
    SELECT c.*, p.title AS property_title, u.full_name AS other_name,
           (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.sender_id != ? AND m.is_read = 0) AS unread_count
    FROM conversations c
    JOIN properties p ON p.id = c.property_id
    JOIN users u ON u.id = $otherJoin
    WHERE $col = ?
    ORDER BY c.last_message_at DESC, c.created_at DESC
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
              <div style="display:flex;justify-content:space-between;">
                <strong><?= e($t['other_name']) ?></strong>
                <?php if ((int)$t['unread_count'] > 0): ?><span class="badge badge-danger"><?= (int)$t['unread_count'] ?></span><?php endif; ?>
              </div>
              <div style="font-size:0.8rem;color:var(--text-muted);"><?= e($t['property_title']) ?></div>
            </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <div class="chat-window">
        <?php if ($activeConvId): ?>
          <div style="padding:12px 16px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
            <span id="chatStatusText" style="font-size:0.86rem;font-weight:600;">Loading...</span>
            <form method="POST" style="margin:0;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="toggle_block">
              <input type="hidden" name="conv_id" value="<?= $activeConvId ?>">
              <button type="submit" class="btn btn-outline btn-sm">Block / Unblock</button>
            </form>
          </div>
          <div class="chat-messages" id="chatMessages"></div>
          <form id="chatForm" enctype="multipart/form-data" style="padding:12px;border-top:1px solid var(--border);display:flex;gap:8px;align-items:center;">
            <input type="hidden" name="conv_id" value="<?= $activeConvId ?>">
            <input type="text" name="message_text" id="chatInput" class="form-control" placeholder="Type your message...">
            <input type="file" name="attachment" id="chatFile" style="max-width:170px;font-size:0.8rem;">
            <button type="submit" class="btn btn-primary btn-sm">Send</button>
          </form>
        <?php else: ?>
          <div style="padding:36px;text-align:center;color:var(--text-muted);">Select a conversation to start messaging.</div>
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

  async function fetchMessages() {
    try {
      const res = await fetch(`${SmartHome.baseUrl}/api/chat.php?conv_id=${convId}`);
      const data = await res.json();
      if (!data.ok) return;
      const statusEl = document.getElementById('chatStatusText');
      statusEl.innerHTML = data.is_blocked ? '<span class="badge badge-danger">Blocked</span>' :
        (data.is_online ? '<span class="badge badge-success">Online</span>' : '<span class="badge badge-secondary">Offline</span>');

      const box = document.getElementById('chatMessages');
      box.innerHTML = data.messages.map(m => `
        <div class="msg-bubble ${Number(m.sender_id) === myId ? 'msg-me' : 'msg-them'}">
          <div>${m.message_text}</div>
          ${m.attachment_path ? `<div style="margin-top:4px;"><a href="${SmartHome.baseUrl}/${m.attachment_path}" target="_blank" style="color:inherit;text-decoration:underline;">View Attachment</a></div>` : ''}
          <div style="font-size:0.7rem;opacity:0.75;margin-top:4px;">${m.created_at} ${Number(m.sender_id) === myId && m.is_read == 1 ? '✓✓' : ''}</div>
        </div>
      `).join('');
      box.scrollTop = box.scrollHeight;
    } catch (err) {
      console.error('Chat fetch error:', err);
    }
  }

  document.getElementById('chatForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(e.target);
    const res = await fetch(`${SmartHome.baseUrl}/api/chat.php`, {
      method: 'POST',
      headers: { 'X-CSRF-Token': SmartHome.csrfToken },
      body: fd
    });
    const data = await res.json();
    if (data.ok) {
      document.getElementById('chatInput').value = '';
      document.getElementById('chatFile').value = '';
      fetchMessages();
    } else if (data.error) {
      alert(data.error);
    }
  });

  fetchMessages();
  setInterval(fetchMessages, 4000);
});
</script>
<?php endif; ?>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

