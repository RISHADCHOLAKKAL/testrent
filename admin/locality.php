<?php
require_once __DIR__ . '/../config/config.php';
$admin = require_role('admin');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $lid = (int)($_POST['loc_id'] ?? 0);
    $pdo->prepare('UPDATE locality_information SET is_verified = 1, updated_by = ? WHERE id = ?')->execute([$admin['id'], $lid]);
    log_audit($pdo, (int)$admin['id'], 'locality_verified', 'locality', $lid, 'Admin verified locality information');
    flash_set('success', 'Locality data verified.');
    redirect('admin/locality.php');
}

$locs = $pdo->query('SELECT * FROM locality_information ORDER BY is_verified ASC, district ASC')->fetchAll();
$dashSection = 'admin';
$activeMenu = 'locality';
$pageTitle = 'Locality Management – Admin';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
      <h2 style="margin:0;">Locality &amp; Risk Verification</h2>
      <a href="<?= BASE_URL ?>/public/locality_info.php" class="btn btn-primary btn-sm">Add / Edit Locality</a>
    </div>
    <div class="card table-wrap">
      <table class="data-table">
        <thead><tr><th>District</th><th>Locality</th><th>Flood</th><th>Landslide</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($locs as $l): ?>
            <tr>
              <td><?= e($l['district']) ?></td>
              <td><?= e($l['locality']) ?></td>
              <td><?= e($l['flood_risk']) ?></td>
              <td><?= e($l['landslide_risk']) ?></td>
              <td><span class="badge badge-<?= $l['is_verified']?'success':'warning' ?>"><?= $l['is_verified']?'Verified':'Unverified' ?></span></td>
              <td>
                <?php if (!$l['is_verified']): ?>
                  <form method="POST" style="margin:0;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="loc_id" value="<?= (int)$l['id'] ?>">
                    <button type="submit" class="btn btn-success btn-sm">Verify</button>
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

