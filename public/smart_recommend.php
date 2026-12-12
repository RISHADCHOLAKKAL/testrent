<?php
require_once __DIR__ . '/../config/config.php';
require_once ROOT_PATH . '/classes/MLClient.php';
$pdo = getDB();
$user = current_user();

$amenitiesList = $pdo->query("SELECT * FROM lookup_categories WHERE group_type = 'amenity' AND is_active = 1 ORDER BY name ASC")->fetchAll();
$results = [];
$submitted = ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['recommend']));

if ($submitted) {
    $budget = (float)($_GET['budget'] ?? 25000);
    $prefDist = trim($_GET['district'] ?? '');
    $prefType = trim($_GET['property_type'] ?? '');
    $prefBhk = (int)($_GET['bedrooms'] ?? 0);
    $prefFurn = trim($_GET['furnishing_status'] ?? '');
    $reqAmenities = array_map('intval', $_GET['amenities'] ?? []);

    $props = $pdo->query("
        SELECT p.*, u.is_verified_owner,
               (SELECT image_path FROM property_images WHERE property_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) AS primary_image,
               (SELECT GROUP_CONCAT(pa.amenity_id) FROM property_amenities pa WHERE pa.property_id = p.id) AS amenity_ids
        FROM properties p
        JOIN users u ON u.id = p.owner_id
        WHERE p.is_expired_hidden = 0 AND p.approval_status = 'approved'
          AND p.lifecycle_status IN ('AVAILABLE', 'VISIT_SCHEDULED', 'AVAILABLE_SOON')
    ")->fetchAll();

    foreach ($props as $p) {
        $score = 30;
        $reasons = [];

        if ((float)$p['monthly_rent'] <= $budget) {
            $score += 25;
            $reasons[] = 'Within your ₹' . number_format($budget) . ' budget';
        } elseif ((float)$p['monthly_rent'] <= $budget * 1.15) {
            $score += 10;
        }

        if ($prefDist === '' || $p['district'] === $prefDist) {
            $score += 20;
            if ($prefDist !== '') $reasons[] = 'Located in ' . $prefDist;
        }
        if ($prefType === '' || $p['property_type'] === $prefType) {
            $score += 10;
            if ($prefType !== '') $reasons[] = 'Matches ' . $prefType . ' preference';
        }
        if ($prefBhk === 0 || (int)$p['bedrooms'] === $prefBhk) {
            $score += 10;
            if ($prefBhk > 0) $reasons[] = $prefBhk . ' BHK match';
        }
        if ($prefFurn !== '' && $p['furnishing_status'] === $prefFurn) {
            $score += 5;
        }

        $pAmIds = $p['amenity_ids'] ? array_map('intval', explode(',', $p['amenity_ids'])) : [];
        if ($reqAmenities) {
            $matchedAm = count(array_intersect($reqAmenities, $pAmIds));
            $amPct = ($matchedAm / count($reqAmenities)) * 15;
            $score += (int)round($amPct);
            if ($matchedAm > 0) $reasons[] = $matchedAm . '/' . count($reqAmenities) . ' requested amenities';
        }

        $fair = MLClient::predictFairRent($pdo, [
            'district' => $p['district'],
            'property_type' => $p['property_type'],
            'bedrooms' => (int)$p['bedrooms'],
            'bathrooms' => (int)$p['bathrooms'],
            'built_up_area' => (int)$p['built_up_area'],
            'furnishing_status' => $p['furnishing_status'],
            'owner_rent' => (float)$p['monthly_rent'],
        ], (int)$p['id'], $user['id'] ?? null);

        $isBestValue = ((float)$p['monthly_rent'] <= (float)$fair['predicted_rent']);
        if ($isBestValue) {
            $score = min(100, $score + 5);
            $reasons[] = 'Best Value (Listed below/at Fair Rent)';
        }

        $p['match_pct'] = min(99, max(25, $score));
        $p['fair_rent'] = $fair;
        $p['is_best_value'] = $isBestValue;
        $p['reasons'] = $reasons ?: ['Available verified property'];
        $results[] = $p;
    }

    usort($results, fn($a, $b) => $b['match_pct'] <=> $a['match_pct']);
    $results = array_slice($results, 0, 6);
}

$pageTitle = 'Smart Property Recommendation – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="container" style="margin-top:28px;">
  <div class="page-banner">
    <div>
      <span class="badge" style="background:rgba(255,255,255,0.16);color:#fff;margin-bottom:8px;"><i class="fas fa-magic"></i> Smart Match Scoring</span>
      <h1 style="font-size:1.85rem;">Automatic Property Recommendation</h1>
      <p>Tell us your budget and preferences — Smart Home scores every available property, estimates fair rent, and highlights best-value matches.</p>
    </div>
    <a href="<?= BASE_URL ?>/public/calculators.php" class="btn btn-primary btn-sm"><i class="fas fa-calculator"></i> Fair Rent Calculator</a>
  </div>

  <form method="GET" class="card" style="margin-bottom:26px;">
    <input type="hidden" name="recommend" value="1">
    <div class="grid grid-4">
      <div class="form-group"><label class="form-label">Max Monthly Budget (₹)</label><input type="number" name="budget" class="form-control" value="<?= e($_GET['budget'] ?? '25000') ?>" required></div>
      <div class="form-group">
        <label class="form-label">Preferred District</label>
        <select name="district" class="form-control">
          <option value="">Any District</option>
          <?php foreach (KERALA_DISTRICTS as $d): ?><option value="<?= e($d) ?>" <?= ($_GET['district']??'')===$d?'selected':'' ?>><?= e($d) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Property Type</label>
        <select name="property_type" class="form-control">
          <option value="">Any Type</option>
          <?php foreach (PROPERTY_TYPES as $pt): ?><option value="<?= e($pt) ?>" <?= ($_GET['property_type']??'')===$pt?'selected':'' ?>><?= e($pt) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Bedrooms (BHK)</label>
        <select name="bedrooms" class="form-control">
          <option value="0">Any BHK</option>
          <option value="1" <?= ($_GET['bedrooms']??'')==='1'?'selected':'' ?>>1 BHK</option>
          <option value="2" <?= ($_GET['bedrooms']??'')==='2'?'selected':'' ?>>2 BHK</option>
          <option value="3" <?= ($_GET['bedrooms']??'')==='3'?'selected':'' ?>>3 BHK</option>
        </select>
      </div>
    </div>
    <div class="form-group">
      <label class="form-label">Required Amenities</label>
      <div style="display:flex;flex-wrap:wrap;gap:12px;">
        <?php foreach ($amenitiesList as $am): ?>
          <label><input type="checkbox" name="amenities[]" value="<?= (int)$am['id'] ?>" <?= in_array((string)$am['id'], $_GET['amenities'] ?? [], true) ? 'checked' : '' ?>> <?= e($am['name']) ?></label>
        <?php endforeach; ?>
      </div>
    </div>
    <button type="submit" class="btn btn-primary"><i class="fas fa-magic"></i> Find Best Matches</button>
  </form>

  <?php if ($submitted): ?>
    <div class="grid grid-3">
      <?php foreach ($results as $p): ?>
        <div class="prop-card reveal visible">
          <div class="prop-img-wrap">
            <img src="<?= e(property_image_url($p['primary_image'])) ?>" alt="<?= e($p['title']) ?>">
            <span class="badge badge-success prop-status-tag"><?= (int)$p['match_pct'] ?>% Match</span>
            <?php if ($p['is_best_value']): ?>
              <span class="prop-type-tag" style="background:var(--coral);">Best Value</span>
            <?php endif; ?>
          </div>
          <div class="prop-body">
            <div class="prop-price"><?= format_inr($p['monthly_rent']) ?><span>/mo</span></div>
            <div style="font-size:0.8rem;color:var(--accent);font-weight:700;">
              Est. Fair Rent: <?= format_inr($p['fair_rent']['predicted_rent']) ?> (<?= e($p['fair_rent']['assessment'] ?? 'Fairly Priced') ?>)
            </div>
            <a href="<?= BASE_URL ?>/public/property_details.php?id=<?= (int)$p['id'] ?>" class="prop-title"><?= e($p['title']) ?></a>
            <div class="prop-loc"><?= e($p['locality']) ?>, <?= e($p['district']) ?></div>
            <ul style="font-size:0.8rem;padding-left:16px;margin:0 0 12px;color:var(--text-muted);">
              <?php foreach ($p['reasons'] as $rs): ?><li><?= e($rs) ?></li><?php endforeach; ?>
            </ul>
            <a href="<?= BASE_URL ?>/public/property_details.php?id=<?= (int)$p['id'] ?>" class="btn btn-primary btn-sm" style="width:100%;">View Details &rarr;</a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

