<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('service_provider');
$pdo = getDB();

$cats = $pdo->query("SELECT config_key FROM app_configs WHERE config_type = 'service_category' AND is_active = 1 ORDER BY config_key ASC")->fetchAll(PDO::FETCH_COLUMN);
$spStmt = $pdo->prepare('SELECT * FROM service_providers WHERE user_id = ? LIMIT 1');
$spStmt->execute([$user['id']]);
$sp = $spStmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $sp) {
    require_csrf();
    $pdo->prepare('UPDATE service_providers SET category=?, district=?, locality=?, experience_years=?, qualification=?, rate_info=? WHERE id=?')
        ->execute([
            $_POST['category'] ?? $sp['category'],
            $_POST['district'] ?? $sp['district'],
            trim($_POST['locality'] ?? ''),
            (int)($_POST['experience_years'] ?? 1),
            trim($_POST['qualification'] ?? ''),
            trim($_POST['rate_info'] ?? ''),
            $sp['id']
        ]);
    flash_set('success', 'Service profile updated.');
    redirect('service_provider/profile.php');
}

$dashSection = 'service_provider';
$activeMenu = 'sp_profile';
$pageTitle = 'Service Profile – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Manage Service Profile</h2>
    <?php if ($sp): ?>
      <form method="POST" class="card" style="max-width:680px;">
        <?= csrf_field() ?>
        <div class="grid grid-2">
          <div class="form-group">
            <label class="form-label">Service Category</label>
            <select name="category" class="form-control">
              <?php foreach ($cats as $c): ?><option <?= $sp['category']===$c?'selected':'' ?>><?= e($c) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group"><label class="form-label">Experience (Years)</label><input type="number" name="experience_years" class="form-control" value="<?= (int)$sp['experience_years'] ?>"></div>
          <div class="form-group">
            <label class="form-label">District</label>
            <select name="district" class="form-control">
              <?php foreach (KERALA_DISTRICTS as $d): ?><option <?= $sp['district']===$d?'selected':'' ?>><?= e($d) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group"><label class="form-label">Locality</label><input type="text" name="locality" class="form-control" value="<?= e($sp['locality']) ?>"></div>
          <div class="form-group"><label class="form-label">Qualification</label><input type="text" name="qualification" class="form-control" value="<?= e($sp['qualification']) ?>"></div>
          <div class="form-group"><label class="form-label">Rate Info</label><input type="text" name="rate_info" class="form-control" value="<?= e($sp['rate_info']) ?>"></div>
        </div>
        <button type="submit" class="btn btn-primary">Save Service Profile</button>
      </form>
    <?php endif; ?>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

