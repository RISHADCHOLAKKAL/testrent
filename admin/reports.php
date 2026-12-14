<?php
require_once __DIR__ . '/../config/config.php';
$admin = require_role('admin');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $rid = (int)($_POST['report_id'] ?? 0);
    $status = $_POST['status'] ?? 'reviewed';
    $pdo->prepare("UPDATE moderation_requests SET status = ?, reviewed_by = ? WHERE id = ? AND request_type = 'property_report'")->execute([$status, $admin['id'], $rid]);
    log_audit($pdo, (int)$admin['id'], 'report_' . $status, 'property_report', $rid, 'Report status updated');
    flash_set('success', 'Report updated.');
    redirect('admin/reports.php');
}

$reports = $pdo->query("SELECT pr.*, pr.category AS reason, p.title AS property_title, u.full_name AS reporter FROM moderation_requests pr JOIN properties p ON p.id = pr.property_id JOIN users u ON u.id = pr.user_id WHERE pr.request_type = 'property_report' ORDER BY pr.created_at DESC")->fetchAll();
$dashSection = 'admin';
$activeMenu = 'reports';
$pageTitle = 'Reports & Duplicates – Admin';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Reported Listings &amp; Dispute Resolution</h2>
    <div class="card table-wrap">
      <table class="data-table">
        <thead><tr><th>Property</th><th>Reporter</th><th>Reason</th><th>Details</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($reports as $r): ?>
            <tr>
              <td><a href="<?= BASE_URL ?>/public/property_details.php?id=<?= (int)$r['property_id'] ?>"><?= e($r['property_title']) ?></a></td>
              <td><?= e($r['reporter']) ?></td>
              <td><span class="badge badge-danger"><?= e($r['reason']) ?></span></td>
              <td><?= e($r['details']) ?></td>
              <td><span class="badge badge-info"><?= e($r['status']) ?></span></td>
              <td>
                <form method="POST" style="display:flex;gap:4px;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="report_id" value="<?= (int)$r['id'] ?>">
                  <button name="status" value="resolved" class="btn btn-success btn-sm">Resolve</button>
                  <button name="status" value="dismissed" class="btn btn-outline btn-sm">Dismiss</button>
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

