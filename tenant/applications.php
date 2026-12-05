<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('tenant');
$pdo = getDB();
$uid = (int)$user['id'];

$stmt = $pdo->prepare('SELECT ra.*, p.title AS property_title, p.monthly_rent, p.district FROM rental_applications ra JOIN properties p ON p.id = ra.property_id WHERE ra.tenant_id = ? ORDER BY ra.created_at DESC');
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
    <h2 style="margin-top:0;">My Rental Applications</h2>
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
              <td><?= e($a['owner_remarks'] ?: '-') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

