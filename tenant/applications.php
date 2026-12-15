<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('tenant');
$pdo = getDB();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reply_info') {
    require_csrf();
    $appId = (int)($_POST['app_id'] ?? 0);
    $reply = trim($_POST['tenant_reply'] ?? '');

    $chk = $pdo->prepare("SELECT ra.*, p.owner_id, p.title FROM rental_requests ra JOIN properties p ON p.id = ra.property_id WHERE ra.id = ? AND ra.request_type = 'application' AND ra.tenant_id = ? AND ra.status = 'info_requested' LIMIT 1");
    $chk->execute([$appId, $uid]);
    if (($app = $chk->fetch()) && $reply !== '') {
        $supPath = $app['supporting_doc_path'];
        if (!empty($_FILES['supporting_doc']['name'])) {
            $up = upload_file($_FILES['supporting_doc'], 'documents', ['image/jpeg'=>'jpg','image/png'=>'png','application/pdf'=>'pdf'], 5242880);
            if ($up['ok']) $supPath = $up['path'];
        }
        $updatedInfo = trim(($app['additional_info'] ? $app['additional_info'] . "\n" : '') . '[Tenant Reply ' . date('Y-m-d H:i') . ']: ' . $reply);
        $pdo->prepare("UPDATE rental_requests SET additional_info = ?, supporting_doc_path = ?, status = 'pending' WHERE id = ? AND request_type = 'application'")
            ->execute([$updatedInfo, $supPath, $appId]);
        add_notification($pdo, (int)$app['owner_id'], 'application', 'Tenant Replied to Info Request', $user['full_name'] . ' replied on ' . $app['title'] . ': ' . mb_substr($reply, 0, 60), 'owner/applications.php');
        flash_set('success', 'Your reply has been sent to the owner for review.');
    }
    $returnTo = (!empty($_POST['return_to']) && str_starts_with($_POST['return_to'], 'public/rental_flow.php')) ? $_POST['return_to'] : 'public/rental_flow.php?portal=tenant#sec-applications';
    redirect($returnTo);
}

redirect('public/rental_flow.php?portal=tenant#sec-applications');

$stmt = $pdo->prepare("SELECT ra.*, ra.owner_notes AS owner_remarks, p.title AS property_title, p.monthly_rent, p.district FROM rental_requests ra JOIN properties p ON p.id = ra.property_id WHERE ra.request_type = 'application' AND ra.tenant_id = ? ORDER BY ra.created_at DESC");
$stmt->execute([$uid]);
$apps = $stmt->fetchAll();

$dashSection = 'tenant';
$activeMenu = 'applications';
$pageTitle = 'My Applications – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">1. My Rental Applications</h2>
    <?php $flowStep = 1; $flowRole = 'tenant'; require ROOT_PATH . '/includes/rental_flow_stepper.php'; ?>
    <div class="card table-wrap">
      <table class="data-table">
        <thead><tr><th>Property</th><th>Rent</th><th>Move-in Date</th><th>Status</th><th>Owner Remarks</th></tr></thead>
        <tbody>
          <?php foreach ($apps as $a): ?>
            <tr>
              <td><a href="<?= BASE_URL ?>/public/property_details.php?id=<?= (int)$a['property_id'] ?>"><?= e($a['property_title']) ?></a></td>
              <td><?= format_inr($a['monthly_rent']) ?></td>
              <td><?= e($a['expected_move_in_date']) ?></td>
              <td><span class="badge badge-<?= $a['status']==='approved'?'success':($a['status']==='rejected'?'danger':'info') ?>"><?= e($a['status']) ?></span></td>
              <td>
                <?= e($a['owner_remarks'] ?: '-') ?>
                <?php if ($a['status'] === 'info_requested'): ?>
                  <form method="POST" enctype="multipart/form-data" style="margin-top:8px;display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="reply_info">
                    <input type="hidden" name="app_id" value="<?= (int)$a['id'] ?>">
                    <input type="text" name="tenant_reply" class="form-control" placeholder="Reply to owner..." style="width:180px;font-size:0.8rem;" required>
                    <input type="file" name="supporting_doc" accept=".pdf,.jpg,.jpeg,.png" style="width:140px;font-size:0.75rem;">
                    <button type="submit" class="btn btn-primary btn-sm">Send Reply</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

