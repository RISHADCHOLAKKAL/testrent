<?php
require_once __DIR__ . '/../config/config.php';
$pdo = getDB();

$idsParam = trim($_GET['ids'] ?? '');
$ids = array_values(array_unique(array_filter(array_map('intval', explode(',', $idsParam)))));
$ids = array_slice($ids, 0, MAX_COMPARE_PROPERTIES);

$props = [];
if ($ids) {
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("
        SELECT p.*, u.is_verified_owner,
               (SELECT file_path FROM media_documents WHERE entity_type = 'property' AND entity_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) AS primary_image,
               (SELECT GROUP_CONCAT(a.config_key SEPARATOR ', ') FROM app_configs a WHERE a.config_type = 'amenity' AND JSON_CONTAINS(COALESCE(p.amenities_json, '[]'), CAST(a.id AS CHAR))) AS amenities_list
        FROM properties p
        JOIN users u ON u.id = p.owner_id
        WHERE p.id IN ($ph)
    ");
    $stmt->execute($ids);
    $props = $stmt->fetchAll();
}

$allProps = $pdo->query("SELECT id, title, district, monthly_rent FROM properties WHERE approval_status='approved' AND is_expired_hidden=0 ORDER BY created_at DESC LIMIT 30")->fetchAll();

$pageTitle = 'Compare Properties – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="container" style="margin-top:28px;">
  <div class="page-banner">
    <div>
      <span class="badge" style="background:rgba(255,255,255,0.16);color:#fff;margin-bottom:8px;"><i class="fas fa-columns"></i> Side-by-Side Specs</span>
      <h1 style="font-size:1.85rem;">Property Comparison</h1>
      <p>Compare up to 4 verified properties side-by-side with rent, risk, and amenity differences highlighted.</p>
    </div>
    <button onclick="SmartHome.clearCompare(); window.location='<?= BASE_URL ?>/public/compare.php';" class="btn btn-outline btn-sm" style="background:rgba(255,255,255,0.12);color:#fff !important;border-color:rgba(255,255,255,0.3);">Clear Selection</button>
  </div>

  <?php if (count($props) < 2): ?>
    <div class="card">
      <h3 style="margin-top:0;">Select Properties to Compare</h3>
      <p style="color:var(--text-muted);">Pick 2 to 4 properties below or click "+ Compare" on any property card.</p>
      <form method="GET" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
        <select id="addCompareSel" class="form-control" style="max-width:360px;">
          <option value="">-- Choose a property --</option>
          <?php foreach ($allProps as $ap): ?>
            <option value="<?= (int)$ap['id'] ?>"><?= e($ap['title']) ?> (<?= e($ap['district']) ?> - <?= format_inr($ap['monthly_rent']) ?>)</option>
          <?php endforeach; ?>
        </select>
        <button type="button" class="btn btn-primary" onclick="const v=document.getElementById('addCompareSel').value; if(v){SmartHome.toggleCompare(v); window.location='<?= BASE_URL ?>/public/compare.php?ids='+SmartHome.getCompareList().join(',');}">Add &amp; Compare</button>
      </form>
    </div>
  <?php else: ?>
    <?php
    $rows = [
      'Monthly Rent'    => fn($p) => format_inr($p['monthly_rent']),
      'Advance Amount'  => fn($p) => format_inr($p['advance_amount']),
      'Location'        => fn($p) => $p['locality'] . ', ' . $p['district'],
      'Property Type'   => fn($p) => $p['property_type'],
      'Bedrooms'        => fn($p) => $p['bedrooms'] . ' BHK',
      'Bathrooms'       => fn($p) => (string)$p['bathrooms'],
      'Built-up Area'   => fn($p) => $p['built_up_area'] . ' sqft',
      'Furnishing'      => fn($p) => $p['furnishing_status'],
      'Parking'         => fn($p) => $p['parking_availability'],
      'Water Source'    => fn($p) => $p['water_source'] . ' (' . $p['summer_water_availability'] . ')',
      'Flood Risk'      => fn($p) => $p['flood_risk'],
      'Landslide Risk'  => fn($p) => $p['landslide_risk'],
      'Verified Owner'  => fn($p) => (int)$p['is_verified_owner'] ? 'Yes' : 'No',
      'Amenities'       => fn($p) => $p['amenities_list'] ?: 'Basic',
    ];
    ?>
    <div class="card table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Attribute</th>
            <?php foreach ($props as $p): ?>
              <th>
                <a href="<?= BASE_URL ?>/public/property_details.php?id=<?= (int)$p['id'] ?>"><?= e($p['title']) ?></a>
              </th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $label => $fn):
            $vals = array_map($fn, $props);
            $isDiff = count(array_unique($vals)) > 1;
          ?>
            <tr class="<?= $isDiff ? 'diff-row' : '' ?>">
              <td><strong><?= e($label) ?></strong> <?= $isDiff ? '<span class="badge badge-warning">Diff</span>' : '' ?></td>
              <?php foreach ($vals as $v): ?>
                <td><?= e((string)$v) ?></td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

