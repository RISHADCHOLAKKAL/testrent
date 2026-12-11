<?php
require_once __DIR__ . '/../config/config.php';
$pdo = getDB();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
    require_csrf();
    $district = trim($_POST['district'] ?? '');
    $locality = trim($_POST['locality'] ?? '');
    if ($district && $locality) {
        $isAdmin = ($user['role'] === 'admin') ? 1 : 0;
        $stmt = $pdo->prepare('
            INSERT INTO locality_information (district, locality, flood_risk, landslide_risk, summer_water_scarcity, primary_water_source, road_condition, public_transport, nearby_hospitals, nearby_schools, landmarks, is_verified, updated_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
              flood_risk=VALUES(flood_risk), landslide_risk=VALUES(landslide_risk),
              summer_water_scarcity=VALUES(summer_water_scarcity), primary_water_source=VALUES(primary_water_source),
              road_condition=VALUES(road_condition), public_transport=VALUES(public_transport),
              nearby_hospitals=VALUES(nearby_hospitals), nearby_schools=VALUES(nearby_schools),
              landmarks=VALUES(landmarks), is_verified=VALUES(is_verified), updated_by=VALUES(updated_by)
        ');
        $stmt->execute([
            $district, $locality,
            $_POST['flood_risk'] ?? 'Unknown',
            $_POST['landslide_risk'] ?? 'Unknown',
            $_POST['summer_water_scarcity'] ?? 'Unknown',
            trim($_POST['primary_water_source'] ?? ''),
            trim($_POST['road_condition'] ?? ''),
            trim($_POST['public_transport'] ?? ''),
            trim($_POST['nearby_hospitals'] ?? ''),
            trim($_POST['nearby_schools'] ?? ''),
            trim($_POST['landmarks'] ?? ''),
            $isAdmin,
            $user['id']
        ]);
        flash_set('success', $isAdmin ? 'Locality information saved and verified.' : 'Locality update submitted (marked unverified until admin review).');
        redirect('public/locality_info.php');
    }
}

$rows = $pdo->query('SELECT * FROM locality_information ORDER BY is_verified DESC, district ASC, locality ASC')->fetchAll();
$pageTitle = 'Locality & Risk Information – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="container" style="margin-top:28px;">
  <div class="page-banner">
    <div>
      <span class="badge" style="background:rgba(255,255,255,0.16);color:#fff;margin-bottom:8px;"><i class="fas fa-map-marked-alt"></i> Environmental &amp; Safety Guide</span>
      <h1 style="font-size:1.85rem;">Locality, Flood, Landslide &amp; Amenity Guide</h1>
      <p>Admin-verified data is clearly marked. Community updates remain marked unverified until reviewed.</p>
    </div>
    <a href="<?= BASE_URL ?>/public/browse.php" class="btn btn-primary btn-sm">Browse Properties &rarr;</a>
  </div>

  <div class="grid grid-2" style="margin-bottom:28px;">
    <?php foreach ($rows as $r): ?>
      <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;">
          <h3 style="margin:0;"><?= e($r['locality']) ?>, <?= e($r['district']) ?></h3>
          <span class="badge badge-<?= (int)$r['is_verified'] ? 'success' : 'warning' ?>">
            <?= (int)$r['is_verified'] ? 'Admin Verified' : 'Unverified' ?>
          </span>
        </div>
        <div style="margin-top:10px;font-size:0.88rem;display:grid;gap:4px;">
          <div><strong>Flood Risk:</strong> <?= e($r['flood_risk']) ?> | <strong>Landslide Risk:</strong> <?= e($r['landslide_risk']) ?> | <strong>Summer Scarcity:</strong> <?= e($r['summer_water_scarcity']) ?></div>
          <div><strong>Water Source:</strong> <?= e($r['primary_water_source']) ?> | <strong>Road:</strong> <?= e($r['road_condition']) ?></div>
          <div><strong>Transport:</strong> <?= e($r['public_transport']) ?></div>
          <div><strong>Hospitals:</strong> <?= e($r['nearby_hospitals']) ?></div>
          <div><strong>Schools/Colleges:</strong> <?= e($r['nearby_schools']) ?></div>
          <div><strong>Landmarks:</strong> <?= e($r['landmarks']) ?></div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <?php if ($user && (user_can_act_as($user, 'owner') || $user['role'] === 'admin')): ?>
    <div class="card">
      <h3 style="margin-top:0;">Submit / Update Locality Information</h3>
      <form method="POST">
        <?= csrf_field() ?>
        <div class="grid grid-3">
          <div class="form-group">
            <label class="form-label">District</label>
            <select name="district" class="form-control" required>
              <?php foreach (KERALA_DISTRICTS as $d): ?><option value="<?= e($d) ?>"><?= e($d) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group"><label class="form-label">Locality</label><input type="text" name="locality" class="form-control" required></div>
          <div class="form-group"><label class="form-label">Water Source</label><input type="text" name="primary_water_source" class="form-control"></div>
          <div class="form-group"><label class="form-label">Flood Risk</label><select name="flood_risk" class="form-control"><option>Unknown</option><option>Low</option><option>Moderate</option><option>High</option></select></div>
          <div class="form-group"><label class="form-label">Landslide Risk</label><select name="landslide_risk" class="form-control"><option>Unknown</option><option>Low</option><option>Moderate</option><option>High</option></select></div>
          <div class="form-group"><label class="form-label">Summer Scarcity</label><select name="summer_water_scarcity" class="form-control"><option>Unknown</option><option>Low</option><option>Moderate</option><option>High</option></select></div>
        </div>
        <div class="grid grid-2">
          <div class="form-group"><label class="form-label">Road Condition</label><input type="text" name="road_condition" class="form-control"></div>
          <div class="form-group"><label class="form-label">Public Transport</label><input type="text" name="public_transport" class="form-control"></div>
          <div class="form-group"><label class="form-label">Nearby Hospitals</label><input type="text" name="nearby_hospitals" class="form-control"></div>
          <div class="form-group"><label class="form-label">Nearby Schools</label><input type="text" name="nearby_schools" class="form-control"></div>
        </div>
        <div class="form-group"><label class="form-label">Important Landmarks</label><input type="text" name="landmarks" class="form-control"></div>
        <button type="submit" class="btn btn-primary">Submit Locality Info</button>
      </form>
    </div>
  <?php endif; ?>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

