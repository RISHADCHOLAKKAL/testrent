<?php
require_once __DIR__ . '/../config/config.php';
$admin = require_role('admin');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $vid = (int)($_POST['verif_id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    $notes = trim($_POST['admin_notes'] ?? '');
    $vStmt = $pdo->prepare('SELECT * FROM owner_verifications WHERE id = ?');
    $vStmt->execute([$vid]);
    if ($v = $vStmt->fetch()) {
        $pdo->prepare('UPDATE owner_verifications SET status = ?, admin_notes = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?')
            ->execute([$decision, $notes, $admin['id'], $vid]);
        if ($decision === 'approved') {
            $pdo->prepare('UPDATE users SET is_verified_owner = 1 WHERE id = ?')->execute([$v['user_id']]);
        }
        add_notification($pdo, (int)$v['user_id'], 'system', 'Owner Verification ' . ucfirst($decision), $notes ?: 'Your verification request was ' . $decision, 'owner/verification.php');
        log_audit($pdo, (int)$admin['id'], 'owner_verification_' . $decision, 'owner_verification', $vid, $notes);
        flash_set('success', 'Verification updated.');
    }
    redirect('admin/verifications.php');
}

$list = $pdo->query('SELECT ov.*, u.full_name, u.email FROM owner_verifications ov JOIN users u ON u.id = ov.user_id ORDER BY ov.created_at DESC')->fetchAll();
$dashSection = 'admin';
$activeMenu = 'verifications';
$pageTitle = 'Owner Verifications – Admin';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Owner Identity Verifications</h2>
    <div class="card table-wrap">
      <table class="data-table">
        <thead><tr><th>Owner</th><th>ID Type &amp; Masked No</th><th>Documents</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($list as $v): ?>
            <tr>
              <td><?= e($v['full_name']) ?><br><small><?= e($v['email']) ?></small></td>
              <td><?= strtoupper(e($v['id_type'])) ?>: <?= e($v['id_number_masked']) ?></td>
              <td>
                <a href="<?= BASE_URL . '/' . e($v['document_path']) ?>" target="_blank">ID Doc</a>
                <?php if ($v['ownership_proof_path']): ?> | <a href="<?= BASE_URL . '/' . e($v['ownership_proof_path']) ?>" target="_blank">Ownership Proof</a><?php endif; ?>
              </td>
              <td><span class="badge badge-<?= $v['status']==='approved'?'success':'warning' ?>"><?= e($v['status']) ?></span></td>
              <td>
                <form method="POST" style="display:flex;gap:4px;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="verif_id" value="<?= (int)$v['id'] ?>">
                  <input type="text" name="admin_notes" class="form-control" placeholder="Notes..." style="width:120px;font-size:0.8rem;">
                  <button name="decision" value="approved" class="btn btn-success btn-sm">Approve</button>
                  <button name="decision" value="rejected" class="btn btn-danger btn-sm">Reject</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

