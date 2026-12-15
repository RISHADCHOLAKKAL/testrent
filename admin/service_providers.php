<?php
require_once __DIR__ . '/../config/config.php';
$admin = require_role('admin');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'moderate_provider') {
        $spId = (int)($_POST['sp_id'] ?? 0);
        $decision = $_POST['decision'] ?? '';
        $reason = trim($_POST['reason'] ?? '');
        $spStmt = $pdo->prepare('SELECT * FROM service_providers WHERE id = ? LIMIT 1');
        $spStmt->execute([$spId]);
        if ($sp = $spStmt->fetch()) {
            if ($decision === 'approved') {
                $pdo->prepare("UPDATE service_providers SET approval_status='approved', is_verified=1, is_active=1, rejection_reason=NULL WHERE id=?")->execute([$spId]);
                if ($sp['user_id']) {
                    $pdo->prepare("UPDATE users SET verification_status='verified' WHERE id=?")->execute([$sp['user_id']]);
                    add_notification($pdo, (int)$sp['user_id'], 'system', 'Service Provider Approved!', 'Your service provider account has been verified and activated.', 'service_provider/index.php');
                }
            } elseif ($decision === 'rejected') {
                $pdo->prepare("UPDATE service_providers SET approval_status='rejected', is_verified=0, rejection_reason=? WHERE id=?")->execute([$reason, $spId]);
                if ($sp['user_id']) {
                    $pdo->prepare("UPDATE users SET verification_status='rejected' WHERE id=?")->execute([$sp['user_id']]);
                    add_notification($pdo, (int)$sp['user_id'], 'system', 'Service Provider Rejected', 'Reason: ' . ($reason ?: 'Documents insufficient'), 'service_provider/index.php');
                }
            } elseif ($decision === 'toggle_active') {
                $pdo->prepare('UPDATE service_providers SET is_active = IF(is_active=1, 0, 1) WHERE id=?')->execute([$spId]);
            }
            log_audit($pdo, (int)$admin['id'], 'service_provider_' . $decision, 'service_provider', $spId, $reason);
            flash_set('success', 'Service provider updated.');
        }
    } elseif ($act === 'add_category') {
        $catName = trim($_POST['category_name'] ?? '');
        if ($catName !== '') {
            $pdo->prepare("INSERT IGNORE INTO app_configs (config_type, config_key, icon, category_group, is_active) VALUES ('service_category', ?, 'fa-tools', 'Service', 1)")->execute([$catName]);
            flash_set('success', 'Category added.');
        }
    }
    redirect('admin/service_providers.php');
}

$providers = $pdo->query('SELECT * FROM service_providers ORDER BY created_at DESC')->fetchAll();
$cats = $pdo->query("SELECT id, config_key AS name, icon, category_group, is_active FROM app_configs WHERE config_type = 'service_category' ORDER BY config_key ASC")->fetchAll();

$dashSection = 'admin';
$activeMenu = 'service_providers';
$pageTitle = 'Service Providers – Admin';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Service Provider Management &amp; Categories</h2>

    <div class="card" style="margin-bottom:22px;">
      <h3 style="margin-top:0;">Manage Service Categories</h3>
      <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
        <?php foreach ($cats as $c): ?>
          <span class="badge badge-primary"><?= e($c['name']) ?></span>
        <?php endforeach; ?>
      </div>
      <form method="POST" style="display:flex;gap:8px;max-width:420px;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_category">
        <input type="text" name="category_name" class="form-control" placeholder="New category name..." required>
        <button type="submit" class="btn btn-primary btn-sm">Add Category</button>
      </form>
    </div>

    <div class="card table-wrap">
      <h3 style="margin-top:0;">Registered Service Providers</h3>
      <table class="data-table">
        <thead><tr><th>Provider</th><th>Category &amp; Location</th><th>Exp / Qual</th><th>Document</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($providers as $sp): ?>
            <tr>
              <td><strong><?= e($sp['name']) ?></strong><br><small><?= e($sp['phone']) ?> <?= $sp['email'] ? '| '.e($sp['email']) : '' ?></small></td>
              <td><?= e($sp['category']) ?><br><small><?= e($sp['locality']) ?>, <?= e($sp['district']) ?></small></td>
              <td><?= (int)$sp['experience_years'] ?> yrs<br><small><?= e($sp['qualification'] ?: '-') ?></small></td>
              <td>
                <?php if ($sp['document_path']): ?>
                  <a href="<?= BASE_URL ?>/api/secure_doc.php?path=<?= urlencode($sp['document_path']) ?>" target="_blank" class="btn btn-outline btn-sm">Preview Doc</a>
                <?php else: ?>
                  <small>-</small>
                <?php endif; ?>
              </td>
              <td>
                <span class="badge badge-<?= $sp['approval_status']==='approved'?'success':($sp['approval_status']==='rejected'?'danger':'warning') ?>"><?= e($sp['approval_status']) ?></span>
                <span class="badge badge-<?= $sp['is_active']?'info':'secondary' ?>"><?= $sp['is_active']?'Active':'Inactive' ?></span>
              </td>
              <td>
                <form method="POST" style="display:flex;gap:4px;flex-wrap:wrap;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="moderate_provider">
                  <input type="hidden" name="sp_id" value="<?= (int)$sp['id'] ?>">
                  <input type="text" name="reason" class="form-control" placeholder="Reason..." style="width:110px;font-size:0.78rem;padding:4px;">
                  <button name="decision" value="approved" class="btn btn-success btn-sm">Approve</button>
                  <button name="decision" value="rejected" class="btn btn-danger btn-sm">Reject</button>
                  <button name="decision" value="toggle_active" class="btn btn-outline btn-sm"><?= $sp['is_active']?'Deactivate':'Activate' ?></button>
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

