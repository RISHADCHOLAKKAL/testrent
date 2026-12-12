<?php
require_once __DIR__ . '/../config/config.php';
$pdo = getDB();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user && ($user['role'] === 'admin' || user_can_act_as($user, 'owner'))) {
    require_csrf();
    $pdo->prepare('INSERT INTO service_providers (name, category, district, locality, phone, rate_info, is_verified) VALUES (?, ?, ?, ?, ?, ?, ?)')
        ->execute([
            trim($_POST['name']),
            $_POST['category'] ?? 'Plumber',
            $_POST['district'] ?? 'Ernakulam',
            trim($_POST['locality'] ?? ''),
            trim($_POST['phone']),
            trim($_POST['rate_info'] ?? '₹300 visit charge'),
            $user['role'] === 'admin' ? 1 : 0
        ]);
    flash_set('success', 'Service provider added to directory.');
    redirect('public/services.php');
}

$cat = trim($_GET['category'] ?? '');
$dist = trim($_GET['district'] ?? '');
$where = ['1=1'];
$params = [];
if ($cat !== '') { $where[] = 'category = ?'; $params[] = $cat; }
if ($dist !== '') { $where[] = 'district = ?'; $params[] = $dist; }

$stmt = $pdo->prepare('SELECT * FROM service_providers WHERE ' . implode(' AND ', $where) . ' ORDER BY is_verified DESC, rating DESC');
$stmt->execute($params);
$providers = $stmt->fetchAll();

$pageTitle = 'Verified Local Service Directory – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="container" style="margin-top:28px;">
  <div class="page-banner">
    <div>
      <span class="badge" style="background:rgba(255,255,255,0.16);color:#fff;margin-bottom:8px;"><i class="fas fa-hard-hat"></i> Verified Local Trades</span>
      <h1 style="font-size:1.85rem;">Local Service Provider Directory</h1>
      <p>Verified plumbers, electricians, movers, cleaners, and technicians across Kerala.</p>
    </div>
    <a href="<?= BASE_URL ?>/service_provider/register.php" class="btn btn-primary btn-sm"><i class="fas fa-user-plus"></i> Join as Service Pro</a>
  </div>

  <form method="GET" class="card" style="margin-bottom:22px;display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
    <select name="category" class="form-control" style="max-width:220px;">
      <option value="">All Categories</option>
      <?php foreach (['Plumber','Electrician','Movers & Packers','Cleaner','Carpenter','AC Technician','Internet/CCTV'] as $c): ?>
        <option value="<?= e($c) ?>" <?= $cat===$c?'selected':'' ?>><?= e($c) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="district" class="form-control" style="max-width:220px;">
      <option value="">All Districts</option>
      <?php foreach (KERALA_DISTRICTS as $d): ?>
        <option value="<?= e($d) ?>" <?= $dist===$d?'selected':'' ?>><?= e($d) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    <a href="<?= BASE_URL ?>/public/services.php" class="btn btn-outline btn-sm">Reset</a>
  </form>

  <div class="grid grid-3">
    <?php foreach ($providers as $sp): ?>
      <div class="card reveal">
        <div style="display:flex;justify-content:space-between;align-items:center;">
          <span class="badge badge-primary"><?= e($sp['category']) ?></span>
          <span class="badge badge-<?= $sp['is_verified'] ? 'success' : 'warning' ?>"><?= $sp['is_verified'] ? 'Verified' : 'Community' ?></span>
        </div>
        <h3 style="margin:10px 0 4px;"><?= e($sp['name']) ?></h3>
        <div style="font-size:0.86rem;color:var(--text-muted);"><i class="fas fa-map-marker-alt"></i> <?= e($sp['locality']) ?>, <?= e($sp['district']) ?></div>
        <div style="font-size:0.88rem;margin:8px 0;"><strong>Phone:</strong> <a href="tel:<?= e($sp['phone']) ?>"><?= e($sp['phone']) ?></a></div>
        <div style="font-size:0.84rem;color:var(--text-muted);">Rate: <?= e($sp['rate_info']) ?> &bull; Rating: ★ <?= e((string)$sp['rating']) ?></div>
      </div>
    <?php endforeach; ?>
  </div>

  <?php if ($user && ($user['role'] === 'admin' || user_can_act_as($user, 'owner'))): ?>
    <div class="card" style="margin-top:28px;">
      <h3 style="margin-top:0;">Recommend / Add Service Provider</h3>
      <form method="POST" class="grid grid-3">
        <?= csrf_field() ?>
        <div class="form-group"><label class="form-label">Business / Technician Name *</label><input type="text" name="name" class="form-control" required></div>
        <div class="form-group">
          <label class="form-label">Category</label>
          <select name="category" class="form-control"><option>Plumber</option><option>Electrician</option><option>Movers &amp; Packers</option><option>Cleaner</option><option>Carpenter</option><option>AC Technician</option><option>Internet/CCTV</option></select>
        </div>
        <div class="form-group">
          <label class="form-label">District</label>
          <select name="district" class="form-control"><?php foreach (KERALA_DISTRICTS as $d): ?><option><?= e($d) ?></option><?php endforeach; ?></select>
        </div>
        <div class="form-group"><label class="form-label">Locality</label><input type="text" name="locality" class="form-control"></div>
        <div class="form-group"><label class="form-label">Phone *</label><input type="text" name="phone" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Rate Info</label><input type="text" name="rate_info" class="form-control" value="₹300 visit charge"></div>
        <div><button type="submit" class="btn btn-primary">Add Provider</button></div>
      </form>
    </div>
  <?php endif; ?>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

