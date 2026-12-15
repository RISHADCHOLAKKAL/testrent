<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('owner');
$pdo = getDB();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_block') {
    require_csrf();
    $cid = (int)($_POST['conv_id'] ?? 0);
    $pdo->prepare("UPDATE messages SET is_blocked = IF(is_blocked=1, 0, 1), blocked_by = ? WHERE id = ? AND msg_type = 'thread' AND sender_id = ?")
        ->execute([$uid, $cid, $uid]);
    redirect('owner/messages.php?conv_id=' . $cid);
}

$threadsStmt = $pdo->prepare("
    SELECT c.id, c.property_id, c.sender_id AS owner_id, c.receiver_id AS tenant_id, c.is_blocked, c.blocked_by, c.replied_at AS last_message_at, c.created_at,
           p.title AS property_title,
           p.locality AS property_locality,
           p.district AS property_district,
           u.full_name AS other_name,
           u.profile_photo AS other_photo,
           (SELECT COUNT(*) FROM messages m WHERE m.msg_type = 'chat' AND m.conversation_id = c.id AND m.sender_id != ? AND m.is_read = 0) AS unread_count,
           (SELECT m2.message_text FROM messages m2 WHERE m2.msg_type = 'chat' AND m2.conversation_id = c.id ORDER BY m2.created_at DESC, m2.id DESC LIMIT 1) AS last_message_text,
           (SELECT m3.created_at FROM messages m3 WHERE m3.msg_type = 'chat' AND m3.conversation_id = c.id ORDER BY m3.created_at DESC, m3.id DESC LIMIT 1) AS last_msg_time
    FROM messages c
    JOIN properties p ON p.id = c.property_id
    JOIN users u ON u.id = c.receiver_id
    WHERE c.msg_type = 'thread' AND c.sender_id = ?
    ORDER BY c.replied_at DESC, c.created_at DESC
");
$threadsStmt->execute([$uid, $uid]);
$threads = $threadsStmt->fetchAll();

$hasExplicitConv = isset($_GET['conv_id']) && (int)$_GET['conv_id'] > 0;
$requestedConvId = (int)($_GET['conv_id'] ?? 0);
$activeThread = null;

if ($requestedConvId > 0) {
    foreach ($threads as $th) {
        if ((int)$th['id'] === $requestedConvId) {
            $activeThread = $th;
            break;
        }
    }
}
if (!$activeThread && !empty($threads)) {
    $activeThread = $threads[0];
}
$activeConvId = $activeThread ? (int)$activeThread['id'] : 0;
$totalUnread = array_sum(array_map(fn($r) => (int)$r['unread_count'], $threads));
$mobileViewMode = ($hasExplicitConv && $activeConvId > 0) ? 'chat' : 'list';

$dashSection = 'owner';
$activeMenu = 'messages';
$pageTitle = 'Messages – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<style>
  .om-page {
    display: flex;
    flex-direction: column;
    min-width: 0;
  }
  .om-page-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    flex-wrap: wrap;
    margin-bottom: 16px;
  }
  .om-page-head h2 {
    margin: 0;
    font-size: 1.45rem;
    font-weight: 800;
  }
  .om-page-sub {
    margin: 2px 0 0;
    font-size: 0.86rem;
    color: var(--text-muted);
  }
  .om-head-pills {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
  }
  .om-stat-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: var(--radius-pill);
    background: var(--surface);
    border: 1px solid var(--border);
    font-size: 0.79rem;
    font-weight: 700;
    color: var(--text);
  }
  .om-stat-pill.unread {
    background: var(--coral-light);
    border-color: rgba(240, 106, 78, 0.35);
    color: var(--coral-dark);
  }
  [data-theme="dark"] .om-stat-pill.unread {
    color: #FFB4A2;
  }

  .om-shell {
    display: grid;
    grid-template-columns: 330px minmax(0, 1fr);
    grid-template-rows: minmax(0, 1fr);
    height: clamp(540px, calc(100vh - 190px), 780px);
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 22px;
    overflow: hidden;
    box-shadow: var(--shadow);
  }

  /* Left Conversation List */
  .om-sidebar {
    display: flex;
    flex-direction: column;
    min-height: 0;
    min-width: 0;
    border-right: 1px solid var(--border);
    background: var(--surface);
  }
  .om-sidebar-top {
    padding: 14px;
    border-bottom: 1px solid var(--border);
    background: var(--bg-soft);
    display: flex;
    flex-direction: column;
    gap: 10px;
  }
  .om-sidebar-title-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 0.82rem;
    font-weight: 700;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: 0.04em;
  }
  .om-search-wrap {
    position: relative;
    display: flex;
    align-items: center;
  }
  .om-search-wrap i {
    position: absolute;
    left: 12px;
    color: var(--text-muted);
    font-size: 0.82rem;
    pointer-events: none;
  }
  .om-search-input {
    width: 100%;
    padding: 9px 12px 9px 34px;
    border-radius: var(--radius-pill);
    border: 1px solid var(--border);
    background: var(--surface);
    color: var(--text);
    font-size: 0.86rem;
    outline: none;
    transition: border-color 0.18s ease, box-shadow 0.18s ease;
  }
  .om-search-input:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(33, 78, 61, 0.12);
  }
  .om-thread-list {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto;
  }
  .om-thread-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 13px 14px;
    border-bottom: 1px solid var(--border);
    color: var(--text);
    transition: background-color 0.16s ease;
    position: relative;
  }
  .om-thread-item:hover {
    background: var(--bg-soft);
  }
  [data-theme="dark"] a.om-thread-item,
  [data-theme="dark"] a.om-back-btn {
    color: var(--text);
  }
  .om-thread-item.active {
    background: var(--primary-light);
  }
  .om-thread-item.active::before {
    content: "";
    position: absolute;
    left: 0;
    top: 8px;
    bottom: 8px;
    width: 4px;
    border-radius: 0 4px 4px 0;
    background: var(--coral);
  }
  .om-avatar {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    object-fit: cover;
    flex-shrink: 0;
    border: 2px solid var(--border);
    background: var(--bg-soft);
  }
  .om-thread-meta {
    flex: 1;
    min-width: 0;
  }
  .om-thread-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
    margin-bottom: 2px;
  }
  .om-thread-name {
    font-size: 0.92rem;
    font-weight: 700;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .om-thread-time {
    font-size: 0.72rem;
    color: var(--text-muted);
    flex-shrink: 0;
  }
  .om-thread-prop {
    font-size: 0.76rem;
    font-weight: 600;
    color: var(--primary);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    margin-bottom: 2px;
  }
  [data-theme="dark"] .om-thread-prop {
    color: #8CD3AE;
  }
  .om-thread-bottom {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
  }
  .om-thread-snippet {
    font-size: 0.79rem;
    color: var(--text-muted);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .om-unread-pill {
    min-width: 20px;
    height: 20px;
    padding: 0 6px;
    border-radius: var(--radius-pill);
    background: var(--coral);
    color: #fff;
    font-size: 0.72rem;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
  .om-empty-threads {
    padding: 36px 20px;
    text-align: center;
    color: var(--text-muted);
    font-size: 0.88rem;
  }

  /* Right Chat Pane */
  .om-main {
    display: flex;
    flex-direction: column;
    min-height: 0;
    min-width: 0;
    background: var(--bg);
  }
  .om-chat-head {
    flex: 0 0 auto;
    padding: 12px 18px;
    background: var(--surface);
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
  }
  .om-chat-peer {
    display: flex;
    align-items: center;
    gap: 11px;
    min-width: 0;
    flex: 1;
  }
  .om-back-btn {
    display: none;
    width: 36px;
    height: 36px;
    border-radius: 11px;
    border: 1px solid var(--border);
    background: var(--bg-soft);
    color: var(--text);
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 0.92rem;
  }
  .om-chat-peer-info {
    min-width: 0;
    flex: 1;
  }
  .om-chat-peer-name-row {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
  }
  .om-chat-peer-name {
    font-size: 0.98rem;
    font-weight: 800;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 100%;
  }
  .om-chat-peer-prop {
    font-size: 0.78rem;
    color: var(--text-muted);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .om-head-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-shrink: 0;
  }
  .om-head-actions form {
    margin: 0;
  }

  .om-messages {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto;
    padding: 18px 20px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    scroll-behavior: smooth;
  }
  .om-msg-row {
    display: flex;
    align-items: flex-end;
    gap: 8px;
    max-width: 78%;
  }
  .om-msg-row.me {
    align-self: flex-end;
    flex-direction: row-reverse;
  }
  .om-msg-row.them {
    align-self: flex-start;
  }
  .om-msg-mini-avatar {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    object-fit: cover;
    flex-shrink: 0;
    border: 1px solid var(--border);
  }
  .om-bubble {
    padding: 10px 14px;
    border-radius: 16px;
    font-size: 0.9rem;
    line-height: 1.48;
    word-break: break-word;
    box-shadow: var(--shadow-xs);
  }
  .om-msg-row.me .om-bubble {
    background: linear-gradient(135deg, var(--primary), var(--primary-dark));
    color: #fff;
    border-bottom-right-radius: 4px;
  }
  [data-theme="dark"] .om-msg-row.me .om-bubble {
    background: linear-gradient(135deg, #275E49, #1A4333);
    color: #F6FBF8;
  }
  .om-msg-row.them .om-bubble {
    background: var(--surface);
    color: var(--text);
    border: 1px solid var(--border);
    border-bottom-left-radius: 4px;
  }
  .om-msg-sender {
    font-size: 0.72rem;
    font-weight: 700;
    opacity: 0.78;
    margin-bottom: 3px;
  }
  .om-msg-text {
    white-space: pre-wrap;
  }
  .om-msg-attach {
    margin-top: 8px;
  }
  .om-msg-attach-img {
    display: block;
    max-width: 220px;
    max-height: 180px;
    border-radius: 10px;
    object-fit: cover;
    border: 1px solid rgba(255, 255, 255, 0.2);
  }
  .om-msg-attach-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 10px;
    border-radius: 10px;
    font-size: 0.78rem;
    font-weight: 600;
    background: rgba(0, 0, 0, 0.08);
    color: inherit !important;
  }
  .om-msg-row.me .om-msg-attach-link {
    background: rgba(255, 255, 255, 0.16);
  }
  .om-msg-meta {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 5px;
    font-size: 0.69rem;
    opacity: 0.72;
    margin-top: 4px;
  }

  .om-blocked-banner {
    padding: 10px 16px;
    background: var(--coral-light);
    color: var(--danger);
    border-top: 1px solid rgba(220, 38, 38, 0.25);
    font-size: 0.83rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
  }

  /* Composer */
  .om-composer-wrap {
    flex: 0 0 auto;
    padding: 10px 14px;
    background: var(--surface);
    border-top: 1px solid var(--border);
  }
  .om-file-preview {
    display: none;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 6px 10px;
    margin-bottom: 8px;
    border-radius: 10px;
    background: var(--bg-soft);
    border: 1px solid var(--border);
    font-size: 0.78rem;
    color: var(--text);
  }
  .om-file-preview.visible {
    display: flex;
  }
  .om-file-clear {
    background: none;
    border: none;
    color: var(--danger);
    cursor: pointer;
    font-size: 0.95rem;
    padding: 2px 6px;
  }
  .om-composer {
    display: flex;
    align-items: flex-end;
    gap: 8px;
    width: 100%;
  }
  .om-attach-btn {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    border: 1px solid var(--border);
    background: var(--bg-soft);
    color: var(--text);
    display: grid;
    place-items: center;
    cursor: pointer;
    flex-shrink: 0;
    transition: background-color 0.16s ease, border-color 0.16s ease;
  }
  .om-attach-btn:hover {
    border-color: var(--primary);
    background: var(--primary-light);
  }
  .om-input {
    flex: 1 1 auto;
    min-width: 0;
    min-height: 40px;
    max-height: 112px;
    resize: none;
    padding: 9px 14px;
    border-radius: 20px;
    border: 1px solid var(--border);
    background: var(--bg);
    color: var(--text);
    font-family: inherit;
    font-size: 0.92rem;
    line-height: 1.4;
    outline: none;
    transition: border-color 0.18s ease, box-shadow 0.18s ease;
  }
  .om-input:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(33, 78, 61, 0.12);
  }
  .om-send-btn {
    height: 40px;
    padding: 0 16px;
    border-radius: var(--radius-pill);
    flex-shrink: 0;
  }

  .om-empty-state {
    margin: auto;
    max-width: 340px;
    padding: 32px 20px;
    text-align: center;
    color: var(--text-muted);
  }
  .om-empty-icon {
    width: 56px;
    height: 56px;
    margin: 0 auto 12px;
    border-radius: 18px;
    background: var(--primary-light);
    color: var(--primary);
    display: grid;
    place-items: center;
    font-size: 1.4rem;
  }

  /* Tablet & Mobile Responsive */
  @media (max-width: 860px) {
    .om-shell {
      grid-template-columns: 1fr;
      height: calc(100dvh - 180px);
      min-height: 440px;
      border-radius: 18px;
    }
    .om-shell[data-mobile-view="list"] .om-main {
      display: none;
    }
    .om-shell[data-mobile-view="chat"] .om-sidebar {
      display: none;
    }
    .om-sidebar {
      border-right: none;
    }
    .om-back-btn {
      display: inline-flex;
    }
    .om-msg-row {
      max-width: 88%;
    }
  }

  @media (max-width: 640px) {
    .om-page-head {
      margin-bottom: 10px;
    }
    .om-page-head h2 {
      font-size: 1.24rem;
    }
    .om-page-head[data-mobile-view="chat"] {
      display: none;
    }
    .om-shell {
      height: calc(100dvh - 118px);
      min-height: 410px;
      border-radius: 16px;
    }
    .om-chat-head {
      padding: 10px 12px;
      gap: 8px;
    }
    .om-chat-head .om-avatar {
      width: 36px;
      height: 36px;
    }
    .om-block-label {
      display: none;
    }
    .om-messages {
      padding: 12px;
    }
    .om-msg-row {
      max-width: 90%;
    }
    .om-composer-wrap {
      padding: 8px 10px;
    }
    .om-input {
      font-size: 16px;
      padding: 8px 12px;
    }
    .om-send-text {
      display: none;
    }
    .om-send-btn {
      width: 40px;
      padding: 0;
    }
  }
</style>

<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main om-page">
    <div class="om-page-head" data-mobile-view="<?= e($mobileViewMode) ?>">
      <div>
        <h2>Tenant Messages</h2>
        <p class="om-page-sub">Respond quickly to property inquiries and active tenants.</p>
      </div>
      <div class="om-head-pills">
        <span class="om-stat-pill"><i class="fas fa-comments"></i> <?= count($threads) ?> Chats</span>
        <?php if ($totalUnread > 0): ?>
          <span class="om-stat-pill unread" id="omTotalUnreadPill"><i class="fas fa-envelope"></i> <?= (int)$totalUnread ?> Unread</span>
        <?php endif; ?>
      </div>
    </div>

    <div class="om-shell" id="omShell" data-mobile-view="<?= e($mobileViewMode) ?>">
      <!-- Left: Conversations -->
      <aside class="om-sidebar" aria-label="Conversations">
        <div class="om-sidebar-top">
          <div class="om-sidebar-title-row">
            <span>Conversations</span>
            <span><?= count($threads) ?></span>
          </div>
          <div class="om-search-wrap">
            <i class="fas fa-search"></i>
            <input type="search" id="omThreadSearch" class="om-search-input" placeholder="Search tenant or property..." autocomplete="off">
          </div>
        </div>

        <div class="om-thread-list" id="omThreadList">
          <?php if (!$threads): ?>
            <div class="om-empty-threads">
              <div class="om-empty-icon"><i class="fas fa-inbox"></i></div>
              <strong>No messages yet</strong>
              <p style="margin:6px 0 0;">When tenants message you about a property, conversations will appear here.</p>
            </div>
          <?php else: ?>
            <?php foreach ($threads as $t):
              $tid = (int)$t['id'];
              $isActive = ($tid === $activeConvId);
              $timeRaw = $t['last_msg_time'] ?: $t['last_message_at'] ?: $t['created_at'];
              $timeLabel = $timeRaw ? date('d M', strtotime($timeRaw)) : '';
              if ($timeRaw && date('Y-m-d', strtotime($timeRaw)) === date('Y-m-d')) {
                  $timeLabel = date('h:i A', strtotime($timeRaw));
              }
              $snippet = trim((string)($t['last_message_text'] ?? ''));
              if ($snippet === '') {
                  $snippet = 'Tap to open conversation';
              }
            ?>
              <a href="?conv_id=<?= $tid ?>"
                 class="om-thread-item <?= $isActive ? 'active' : '' ?>"
                 data-conv-id="<?= $tid ?>"
                 data-search="<?= e(strtolower($t['other_name'] . ' ' . $t['property_title'] . ' ' . ($t['property_locality'] ?? ''))) ?>">
                <img src="<?= e(property_image_url($t['other_photo'] ?? null)) ?>" alt="" class="om-avatar">
                <div class="om-thread-meta">
                  <div class="om-thread-top">
                    <span class="om-thread-name"><?= e($t['other_name']) ?></span>
                    <span class="om-thread-time"><?= e($timeLabel) ?></span>
                  </div>
                  <div class="om-thread-prop"><i class="fas fa-home" style="font-size:0.7rem;"></i> <?= e($t['property_title']) ?></div>
                  <div class="om-thread-bottom">
                    <span class="om-thread-snippet"><?= e($snippet) ?></span>
                    <?php if ((int)$t['unread_count'] > 0): ?>
                      <span class="om-unread-pill" data-thread-unread="<?= $tid ?>"><?= (int)$t['unread_count'] ?></span>
                    <?php endif; ?>
                  </div>
                </div>
              </a>
            <?php endforeach; ?>
            <div class="om-empty-threads" id="omNoSearchResults" style="display:none;">
              No matching conversations found.
            </div>
          <?php endif; ?>
        </div>
      </aside>

      <!-- Right: Active Chat Window -->
      <section class="om-main" aria-label="Chat window">
        <?php if ($activeThread): ?>
          <header class="om-chat-head">
            <div class="om-chat-peer">
              <a href="messages.php" class="om-back-btn" title="All Conversations" aria-label="Back to conversations">
                <i class="fas fa-arrow-left"></i>
              </a>
              <img src="<?= e(property_image_url($activeThread['other_photo'] ?? null)) ?>" alt="" class="om-avatar">
              <div class="om-chat-peer-info">
                <div class="om-chat-peer-name-row">
                  <span class="om-chat-peer-name"><?= e($activeThread['other_name']) ?></span>
                  <span id="omChatStatusText"><span class="badge badge-secondary">Connecting...</span></span>
                </div>
                <div class="om-chat-peer-prop">
                  <?= e($activeThread['property_title']) ?>
                  <?php if (!empty($activeThread['property_locality'])): ?>
                    &bull; <?= e($activeThread['property_locality']) ?>
                  <?php endif; ?>
                </div>
              </div>
            </div>

            <div class="om-head-actions">
              <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle_block">
                <input type="hidden" name="conv_id" value="<?= $activeConvId ?>">
                <button type="submit" class="btn btn-outline btn-sm" id="omBlockBtn" title="<?= !empty($activeThread['is_blocked']) ? 'Unblock tenant' : 'Block tenant' ?>">
                  <i class="fas fa-ban"></i>
                  <span class="om-block-label"><?= !empty($activeThread['is_blocked']) ? 'Unblock' : 'Block' ?></span>
                </button>
              </form>
            </div>
          </header>

          <div class="om-messages" id="omChatMessages"></div>

          <div class="om-blocked-banner" id="omBlockedBanner" style="display:<?= !empty($activeThread['is_blocked']) ? 'flex' : 'none' ?>;">
            <span><i class="fas fa-ban"></i> This conversation is currently blocked. Unblock to resume messaging.</span>
          </div>

          <div class="om-composer-wrap">
            <div class="om-file-preview" id="omFilePreview">
              <span style="display:flex;align-items:center;gap:6px;min-width:0;">
                <i class="fas fa-paperclip" style="color:var(--primary);"></i>
                <span id="omFileName" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"></span>
              </span>
              <button type="button" class="om-file-clear" id="omFileClear" title="Remove attachment">&times;</button>
            </div>

            <form id="omChatForm" class="om-composer" enctype="multipart/form-data">
              <?= csrf_field() ?>
              <input type="hidden" name="conv_id" value="<?= $activeConvId ?>">
              <label for="omChatFile" class="om-attach-btn" title="Attach Image or PDF (Max 3MB)">
                <i class="fas fa-paperclip"></i>
              </label>
              <input type="file" name="attachment" id="omChatFile" accept=".jpg,.jpeg,.png,.pdf" style="display:none;">
              <textarea name="message_text" id="omChatInput" class="om-input" rows="1" placeholder="Type a message..." autocomplete="off" <?= !empty($activeThread['is_blocked']) ? 'disabled' : '' ?>></textarea>
              <button type="submit" id="omChatSendBtn" class="btn btn-primary om-send-btn" <?= !empty($activeThread['is_blocked']) ? 'disabled' : '' ?>>
                <i class="fas fa-paper-plane"></i>
                <span class="om-send-text">Send</span>
              </button>
            </form>
          </div>
        <?php else: ?>
          <div class="om-empty-state">
            <div class="om-empty-icon"><i class="fas fa-comments"></i></div>
            <h3 style="margin:0 0 6px;">No Conversation Selected</h3>
            <p style="margin:0;font-size:0.88rem;">Select a tenant conversation from the left list to view messages and reply.</p>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const searchInput = document.getElementById('omThreadSearch');
  const threadItems = document.querySelectorAll('.om-thread-item');
  const noResults = document.getElementById('omNoSearchResults');

  if (searchInput && threadItems.length) {
    searchInput.addEventListener('input', () => {
      const q = searchInput.value.trim().toLowerCase();
      let shown = 0;
      threadItems.forEach((item) => {
        const hay = item.dataset.search || '';
        const match = !q || hay.includes(q);
        item.style.display = match ? 'flex' : 'none';
        if (match) shown++;
      });
      if (noResults) {
        noResults.style.display = shown === 0 ? 'block' : 'none';
      }
    });
  }

  <?php if ($activeConvId > 0): ?>
  const convId = <?= $activeConvId ?>;
  const myId = <?= $uid ?>;
  const form = document.getElementById('omChatForm');
  const input = document.getElementById('omChatInput');
  const sendBtn = document.getElementById('omChatSendBtn');
  const fileInput = document.getElementById('omChatFile');
  const filePreview = document.getElementById('omFilePreview');
  const fileNameEl = document.getElementById('omFileName');
  const fileClearBtn = document.getElementById('omFileClear');
  const messagesBox = document.getElementById('omChatMessages');
  const statusEl = document.getElementById('omChatStatusText');
  const blockedBanner = document.getElementById('omBlockedBanner');
  const blockLabel = document.querySelector('#omBlockBtn .om-block-label');

  function esc(str) {
    const d = document.createElement('div');
    d.textContent = str == null ? '' : String(str);
    return d.innerHTML.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  function formatMsgTime(raw) {
    if (!raw) return '';
    const dt = new Date(raw.replace(' ', 'T'));
    if (isNaN(dt.getTime())) return raw;
    return dt.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) + ' · ' + dt.toLocaleDateString([], { day: '2-digit', month: 'short' });
  }

  function autoResizeInput() {
    if (!input) return;
    input.style.height = 'auto';
    input.style.height = Math.min(input.scrollHeight, 112) + 'px';
  }

  function clearFile() {
    if (fileInput) fileInput.value = '';
    if (filePreview) filePreview.classList.remove('visible');
    if (fileNameEl) fileNameEl.textContent = '';
  }

  if (fileInput) {
    fileInput.addEventListener('change', () => {
      if (fileInput.files && fileInput.files[0]) {
        fileNameEl.textContent = fileInput.files[0].name;
        filePreview.classList.add('visible');
      } else {
        clearFile();
      }
    });
  }
  if (fileClearBtn) {
    fileClearBtn.addEventListener('click', clearFile);
  }

  if (input) {
    input.addEventListener('input', autoResizeInput);
    input.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' && !e.shiftKey && window.innerWidth > 768) {
        e.preventDefault();
        form.requestSubmit();
      }
    });
  }

  function renderAttachment(path) {
    if (!path) return '';
    const lower = path.toLowerCase();
    const url = `${SmartHome.baseUrl}/${esc(path)}`;
    if (lower.endsWith('.jpg') || lower.endsWith('.jpeg') || lower.endsWith('.png') || lower.endsWith('.webp')) {
      return `<div class="om-msg-attach"><a href="${url}" target="_blank" rel="noopener"><img src="${url}" alt="Attachment" class="om-msg-attach-img"></a></div>`;
    }
    return `<div class="om-msg-attach"><a href="${url}" target="_blank" rel="noopener" class="om-msg-attach-link"><i class="fas fa-file-pdf"></i> View Attachment</a></div>`;
  }

  let lastSig = '';
  async function fetchMessages() {
    try {
      const res = await fetch(`${SmartHome.baseUrl}/api/chat.php?conv_id=${convId}`);
      const raw = await res.text();
      let data = {};
      try { data = JSON.parse(raw); } catch { return; }
      if (!data.ok) return;

      const isBlocked = Number(data.is_blocked) === 1;
      if (statusEl) {
        statusEl.innerHTML = isBlocked
          ? '<span class="badge badge-danger">Blocked</span>'
          : (data.is_online ? '<span class="badge badge-success">Online</span>' : '<span class="badge badge-secondary">Offline</span>');
      }
      if (blockedBanner) blockedBanner.style.display = isBlocked ? 'flex' : 'none';
      if (blockLabel) blockLabel.textContent = isBlocked ? 'Unblock' : 'Block';
      if (input) input.disabled = isBlocked;
      if (sendBtn) sendBtn.disabled = isBlocked;

      // Clear active thread unread badge after fetch marks them read
      const activeBadge = document.querySelector(`[data-thread-unread="${convId}"]`);
      if (activeBadge) activeBadge.remove();

      const msgs = Array.isArray(data.messages) ? data.messages : [];
      const sig = msgs.length + ':' + (msgs.length ? msgs[msgs.length - 1].id + ':' + msgs[msgs.length - 1].is_read : '0');
      if (sig === lastSig) return;
      lastSig = sig;

      const wasBottom = (messagesBox.scrollHeight - messagesBox.scrollTop - messagesBox.clientHeight) < 90;

      if (!msgs.length) {
        messagesBox.innerHTML = `
          <div class="om-empty-state">
            <div class="om-empty-icon"><i class="fas fa-hand-sparkles"></i></div>
            <h4 style="margin:0 0 6px;">Start the conversation</h4>
            <p style="margin:0;font-size:0.85rem;">Say hello or answer questions about your property below.</p>
          </div>`;
        return;
      }

      messagesBox.innerHTML = msgs.map((m) => {
        const isMe = Number(m.sender_id) === myId;
        const ticks = isMe ? (Number(m.is_read) === 1 ? '✓✓' : '✓') : '';
        return `
          <div class="om-msg-row ${isMe ? 'me' : 'them'}">
            ${!isMe ? `<img src="${esc(m.sender_photo_url)}" alt="" class="om-msg-mini-avatar">` : ''}
            <div class="om-bubble">
              ${!isMe ? `<div class="om-msg-sender">${esc(m.sender_name)}</div>` : ''}
              <div class="om-msg-text">${esc(m.message_text)}</div>
              ${renderAttachment(m.attachment_path)}
              <div class="om-msg-meta">
                <span>${esc(formatMsgTime(m.created_at))}</span>
                ${ticks ? `<span>${ticks}</span>` : ''}
              </div>
            </div>
          </div>`;
      }).join('');

      if (wasBottom || messagesBox.dataset.init !== '1') {
        messagesBox.scrollTop = messagesBox.scrollHeight;
        messagesBox.dataset.init = '1';
      }
    } catch (err) {
      console.error('Chat fetch error:', err);
    }
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const textVal = input.value.trim();
    const hasFile = fileInput && fileInput.files && fileInput.files.length > 0;
    if (!textVal && !hasFile) {
      SmartHome.toast('Please enter a message or attach a file.');
      return;
    }

    sendBtn.disabled = true;
    try {
      const fd = new FormData(form);
      const res = await fetch(`${SmartHome.baseUrl}/api/chat.php`, {
        method: 'POST',
        headers: { 'X-CSRF-Token': SmartHome.csrfToken },
        body: fd
      });
      const raw = await res.text();
      let data = {};
      try { data = JSON.parse(raw); } catch { data = { ok: false, error: 'Server returned invalid response.' }; }
      if (data.ok) {
        input.value = '';
        autoResizeInput();
        clearFile();
        lastSig = '';
        messagesBox.dataset.init = '0';
        await fetchMessages();
      } else {
        SmartHome.toast(data.error || 'Failed to send message.');
      }
    } catch (err) {
      SmartHome.toast('Network error while sending message.');
    } finally {
      sendBtn.disabled = false;
    }
  });

  fetchMessages();
  setInterval(fetchMessages, 4000);
  <?php endif; ?>
});
</script>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
