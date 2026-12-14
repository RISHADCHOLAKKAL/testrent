<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('owner');
$pdo = getDB();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'post_notice') {
        $propId = $_POST['property_id'] !== '' ? (int)$_POST['property_id'] : null;
        $title = trim($_POST['title'] ?? '');
        $msg = trim($_POST['message'] ?? '');
        $prio = $_POST['priority'] ?? 'Normal';
        $exp = $_POST['expires_on'] ?: null;

        $pdo->prepare("INSERT INTO notifications (user_id, is_notice, owner_id, property_id, type, title, message, priority, expires_on, is_read) VALUES (?, 1, ?, ?, 'notice_board', ?, ?, ?, ?, 1)")
            ->execute([$uid, $uid, $propId, $title, $msg, $prio, $exp]);

        // Notify affected tenants
        $tSql = $propId
            ? "SELECT tenant_id FROM rental_agreements WHERE owner_id = ? AND property_id = ? AND status IN ('active','notice_period')"
            : "SELECT tenant_id FROM rental_agreements WHERE owner_id = ? AND status IN ('active','notice_period')";
        $tStmt = $pdo->prepare($tSql);
        $tStmt->execute($propId ? [$uid, $propId] : [$uid]);
        foreach ($tStmt->fetchAll(PDO::FETCH_COLUMN) as $tid) {
            add_notification($pdo, (int)$tid, 'notice', 'New Notice: ' . $title, $msg, 'tenant/notice_board.php');
        }
        flash_set('success', 'Notice published to tenant notice board.');
    } elseif ($act === 'delete_notice') {
        $nid = (int)($_POST['notice_id'] ?? 0);
        $pdo->prepare('DELETE FROM notifications WHERE id = ? AND is_notice = 1 AND owner_id = ?')->execute([$nid, $uid]);
        flash_set('info', 'Notice removed.');
    }
    redirect('owner/notice_board.php');
}

$props = $pdo->prepare('SELECT id, title FROM properties WHERE owner_id = ?');
$props->execute([$uid]);
$myProps = $props->fetchAll();

$notices = $pdo->prepare('SELECT nb.*, p.title AS property_title FROM notifications nb LEFT JOIN properties p ON p.id = nb.property_id WHERE nb.is_notice = 1 AND nb.owner_id = ? ORDER BY nb.created_at DESC');
$notices->execute([$uid]);
$list = $notices->fetchAll();

$dashSection = 'owner';
$activeMenu = 'notices';
$pageTitle = 'Digital Notice Board – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Landlord-to-Tenant Digital Notice Board</h2>
    <div class="grid grid-3">
      <form method="POST" class="card">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="post_notice">
        <h3 style="margin-top:0;">Post Announcement</h3>
        <div class="form-group">
          <label class="form-label">Target Property</label>
          <select name="property_id" class="form-control">
            <option value="">All My Properties</option>
            <?php foreach ($myProps as $mp): ?><option value="<?= (int)$mp['id'] ?>"><?= e($mp['title']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label class="form-label">Notice Title *</label><input type="text" name="title" class="form-control" required></div>
        <div class="grid grid-2">
          <div class="form-group"><label class="form-label">Priority</label><select name="priority" class="form-control"><option>Normal</option><option>Important</option><option>Urgent</option></select></div>
          <div class="form-group"><label class="form-label">Expires On</label><input type="date" name="expires_on" class="form-control"></div>
        </div>
        <div class="form-group"><label class="form-label">Message *</label><textarea name="message" class="form-control" rows="3" required></textarea></div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Publish Notice</button>
      </form>

      <div class="card" style="grid-column:span 2;">
        <h3 style="margin-top:0;">Published Notices</h3>
        <?php foreach ($list as $n): ?>
          <div style="padding:12px 0;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;gap:12px;">
            <div>
              <span class="badge badge-<?= $n['priority']==='Urgent'?'danger':($n['priority']==='Important'?'warning':'info') ?>"><?= e($n['priority']) ?></span>
              <strong><?= e($n['title']) ?></strong>
              <div style="font-size:0.82rem;color:var(--text-muted);"><?= e($n['property_title'] ?: 'All Properties') ?> &bull; <?= e($n['created_at']) ?></div>
              <p style="margin:6px 0 0;font-size:0.9rem;"><?= nl2br(e($n['message'])) ?></p>
            </div>
            <form method="POST" style="margin:0;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete_notice">
              <input type="hidden" name="notice_id" value="<?= (int)$n['id'] ?>">
              <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

