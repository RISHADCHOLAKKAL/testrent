<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('owner');
$pdo = getDB();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $qid = (int)($_POST['question_id'] ?? 0);
    $reply = trim($_POST['reply_text'] ?? '');
    $qStmt = $pdo->prepare("SELECT pq.id, pq.property_id, pq.sender_id AS tenant_id, pq.receiver_id AS owner_id, p.title AS property_title FROM messages pq JOIN properties p ON p.id = pq.property_id WHERE pq.id = ? AND pq.msg_type = 'qa' AND pq.receiver_id = ? LIMIT 1");
    $qStmt->execute([$qid, $uid]);
    if (($q = $qStmt->fetch()) && $reply !== '') {
        $pdo->prepare("UPDATE messages SET reply_text = ?, replied_at = NOW(), qa_status = 'answered' WHERE id = ?")->execute([$reply, $qid]);
        add_notification($pdo, (int)$q['tenant_id'], 'question', 'Owner Replied to Your Question', 'Reply on ' . $q['property_title'] . ': ' . mb_substr($reply, 0, 70), 'public/property_details.php?id=' . $q['property_id']);
        flash_set('success', 'Reply sent to tenant.');
    }
    redirect('owner/questions.php');
}

$qs = $pdo->prepare("SELECT pq.id, pq.property_id, pq.sender_id AS tenant_id, pq.receiver_id AS owner_id, pq.message_text AS question_text, pq.reply_text, pq.replied_at, pq.qa_status AS status, pq.created_at, p.title AS property_title, u.full_name AS tenant_name FROM messages pq JOIN properties p ON p.id = pq.property_id JOIN users u ON u.id = pq.sender_id WHERE pq.msg_type = 'qa' AND pq.receiver_id = ? ORDER BY pq.qa_status ASC, pq.created_at DESC");
$qs->execute([$uid]);
$list = $qs->fetchAll();

$dashSection = 'owner';
$activeMenu = 'questions';
$pageTitle = 'Property Questions (Ask Info) – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Property Questions (Ask Information)</h2>
    <?php if (!$list): ?>
      <div class="card"><p style="color:var(--text-muted);">No questions asked on your properties yet.</p></div>
    <?php else: ?>
      <?php foreach ($list as $q): ?>
        <div class="card" style="margin-bottom:16px;">
          <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:6px;">
            <div>
              <strong><?= e($q['property_title']) ?></strong> &bull; Asked by <?= e($q['tenant_name']) ?>
              <div style="font-size:0.78rem;color:var(--text-muted);"><?= e($q['created_at']) ?></div>
            </div>
            <span class="badge badge-<?= $q['status']==='answered'?'success':'warning' ?>"><?= e($q['status']) ?></span>
          </div>
          <p style="margin:10px 0;"><strong>Q:</strong> <?= nl2br(e($q['question_text'])) ?></p>
          <?php if ($q['reply_text']): ?>
            <div class="code-box-soft"><strong>Your Reply:</strong> <?= nl2br(e($q['reply_text'])) ?> <small style="color:var(--text-muted);">(<?= e($q['replied_at']) ?>)</small></div>
          <?php else: ?>
            <form method="POST" style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px;">
              <?= csrf_field() ?>
              <input type="hidden" name="question_id" value="<?= (int)$q['id'] ?>">
              <input type="text" name="reply_text" class="form-control" style="flex:1;" placeholder="Write your reply..." required>
              <button type="submit" class="btn btn-primary btn-sm">Send Reply</button>
            </form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

