<?php
require_once __DIR__ . '/../config/config.php';
$admin = require_role('admin');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $vid = (int)($_POST['verif_id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    $reason = trim($_POST['rejection_reason'] ?? '');

    $vStmt = $pdo->prepare("SELECT * FROM moderation_requests WHERE id = ? AND request_type = 'kyc' LIMIT 1");
    $vStmt->execute([$vid]);
    if ($v = $vStmt->fetch()) {
        $newStatus = ($decision === 'verified') ? 'verified' : 'rejected';
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE moderation_requests SET status = ?, admin_notes = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?')
            ->execute([$newStatus, $newStatus === 'rejected' ? $reason : null, $admin['id'], $vid]);
        $pdo->prepare('UPDATE users SET verification_status = ?, is_verified_owner = IF(?="verified" AND (role="owner" OR can_be_owner=1), 1, IF(?="rejected", 0, is_verified_owner)) WHERE id = ?')
            ->execute([$newStatus, $newStatus, $newStatus, $v['user_id']]);

        $msg = ($newStatus === 'verified')
            ? 'Your identity documents have been verified!'
            : 'Your verification was rejected. Reason: ' . ($reason ?: 'Please upload clearer documents.');
        add_notification($pdo, (int)$v['user_id'], 'verification', 'Document Verification: ' . ucfirst($newStatus), $msg, 'auth/verification.php');
        log_audit($pdo, (int)$admin['id'], 'user_verification_' . $newStatus, 'user_verification', $vid, $reason);
        $pdo->commit();
        flash_set('success', 'Verification marked as ' . $newStatus);
    }
    redirect('admin/verifications.php');
}

$list = $pdo->query("SELECT uv.*, uv.category AS id_type, uv.reference_text AS id_number_masked, uv.primary_doc_path AS id_document_path, uv.secondary_doc_path AS ownership_doc_path, uv.admin_notes AS rejection_reason, u.full_name, u.email, u.mobile FROM moderation_requests uv JOIN users u ON u.id = uv.user_id WHERE uv.request_type = 'kyc' ORDER BY uv.status = 'pending' DESC, uv.created_at DESC")->fetchAll();

$dashSection = 'admin';
$activeMenu = 'verifications';
$pageTitle = 'Tenant & Owner Verifications – Admin';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <div class="page-banner">
      <div>
        <span class="badge" style="background:rgba(255,255,255,0.16);color:#fff;margin-bottom:8px;"><i class="fas fa-id-card"></i> KYC Review</span>
        <h2>Tenant &amp; Owner Document Verifications</h2>
        <p>Review encrypted government IDs and property ownership documents.</p>
      </div>
    </div>
    <div class="card table-wrap">
      <table class="data-table">
        <thead><tr><th>User &amp; Role</th><th>ID Details</th><th>Secure Preview</th><th>Status</th><th>Decision</th></tr></thead>
        <tbody>
          <?php if (!$list): ?>
            <tr><td colspan="5" style="color:var(--text-muted);">No verification submissions yet.</td></tr>
          <?php else: ?>
            <?php foreach ($list as $v): ?>
              <tr>
                <td>
                  <strong><?= e($v['full_name']) ?></strong> <span class="badge badge-primary"><?= e($v['user_role']) ?></span><br>
                  <small><?= e($v['email']) ?> | <?= e($v['mobile']) ?></small>
                </td>
                <td><?= strtoupper(e($v['id_type'])) ?><br><code><?= e($v['id_number_masked']) ?></code></td>
                <td>
                  <a href="<?= BASE_URL ?>/api/secure_doc.php?path=<?= urlencode($v['id_document_path']) ?>" target="_blank" class="btn btn-outline btn-sm">Preview ID</a>
                  <?php if ($v['ownership_doc_path']): ?>
                    <a href="<?= BASE_URL ?>/api/secure_doc.php?path=<?= urlencode($v['ownership_doc_path']) ?>" target="_blank" class="btn btn-outline btn-sm">Ownership Doc</a>
                  <?php endif; ?>
                </td>
                <td>
                  <span class="badge badge-<?= $v['status']==='verified'?'success':($v['status']==='rejected'?'danger':'warning') ?>"><?= e($v['status']) ?></span>
                  <?php if ($v['rejection_reason']): ?><div style="font-size:0.76rem;color:var(--danger);"><?= e($v['rejection_reason']) ?></div><?php endif; ?>
                </td>
                <td>
                  <form method="POST" style="display:flex;gap:4px;flex-wrap:wrap;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="verif_id" value="<?= (int)$v['id'] ?>">
                    <input type="text" name="rejection_reason" class="form-control" placeholder="Rejection reason..." style="width:140px;font-size:0.78rem;padding:4px;">
                    <?php if ($v['status'] !== 'verified'): ?>
                      <button name="decision" value="verified" class="btn btn-success btn-sm">Approve</button>
                    <?php endif; ?>
                    <button name="decision" value="rejected" class="btn btn-danger btn-sm">Reject</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
