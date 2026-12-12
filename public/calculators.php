<?php
require_once __DIR__ . '/../config/config.php';
require_once ROOT_PATH . '/classes/MLClient.php';

$pdo = getDB();
$user = current_user();
$mlResult = null;

$formVals = [
    'district'          => $_POST['district'] ?? 'Ernakulam',
    'locality'          => $_POST['locality'] ?? 'Kakkanad',
    'property_type'     => $_POST['property_type'] ?? 'Apartment',
    'bedrooms'          => (int)($_POST['bedrooms'] ?? 2),
    'bathrooms'         => (int)($_POST['bathrooms'] ?? 2),
    'built_up_area'     => (int)($_POST['built_up_area'] ?? 1100),
    'furnishing_status' => $_POST['furnishing_status'] ?? 'Semi-Furnished',
    'parking'           => $_POST['parking'] ?? 'Car',
    'water_source'      => $_POST['water_source'] ?? 'Pipeline',
    'amenities_count'   => (int)($_POST['amenities_count'] ?? 5),
    'owner_rent'        => $_POST['owner_rent'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['calc_type'] ?? '') === 'fair_rent') {
    require_csrf();
    $mlResult = MLClient::predictFairRent($pdo, [
        'district'          => $formVals['district'],
        'locality'          => $formVals['locality'],
        'property_type'     => $formVals['property_type'],
        'bedrooms'          => $formVals['bedrooms'],
        'bathrooms'         => $formVals['bathrooms'],
        'built_up_area'     => $formVals['built_up_area'],
        'furnishing_status' => $formVals['furnishing_status'],
        'parking'           => $formVals['parking'],
        'water_source'      => $formVals['water_source'],
        'amenities_count'   => $formVals['amenities_count'],
        'owner_rent'        => (float)($formVals['owner_rent'] ?: 0),
    ], null, $user['id'] ?? null);
}

$pageTitle = 'Smart Calculators & AI Rent Predictor – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="container" style="margin-top:28px;">
  <div class="page-banner">
    <div>
      <span class="badge" style="background:rgba(255,255,255,0.16);color:#fff;margin-bottom:8px;"><i class="fas fa-brain"></i> 25k ML Pricing Engine</span>
      <h1 style="font-size:1.85rem;">Financial Calculators &amp; AI Fair Rent Predictor</h1>
      <p>Evaluate fair market rent across 14 Kerala districts alongside rental yield &amp; affordability ratios.</p>
    </div>
    <a href="<?= BASE_URL ?>/public/smart_recommend.php" class="btn btn-primary btn-sm"><i class="fas fa-magic"></i> Smart Match Finder</a>
  </div>

  <div class="grid grid-2">
    <!-- AI Fair Rent Predictor -->
    <div class="card">
      <h3 style="margin-top:0;"><i class="fas fa-robot" style="color:var(--primary);"></i> AI Fair Rent Predictor</h3>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="calc_type" value="fair_rent">
        <div class="grid grid-2">
          <div class="form-group">
            <label class="form-label">District</label>
            <select name="district" class="form-control">
              <?php foreach (KERALA_DISTRICTS as $d): ?>
                <option value="<?= e($d) ?>" <?= $formVals['district']===$d?'selected':'' ?>><?= e($d) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Locality</label>
            <input type="text" name="locality" class="form-control" placeholder="e.g. Kakkanad" value="<?= e($formVals['locality']) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Property Type</label>
            <select name="property_type" class="form-control">
              <?php foreach (PROPERTY_TYPES as $t): ?>
                <option value="<?= e($t) ?>" <?= $formVals['property_type']===$t?'selected':'' ?>><?= e($t) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Furnishing</label>
            <select name="furnishing_status" class="form-control">
              <?php foreach (['Unfurnished','Semi-Furnished','Fully-Furnished'] as $fn): ?>
                <option value="<?= e($fn) ?>" <?= $formVals['furnishing_status']===$fn?'selected':'' ?>><?= e($fn) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Bedrooms (BHK)</label>
            <input type="number" name="bedrooms" class="form-control" value="<?= (int)$formVals['bedrooms'] ?>" min="1" max="10">
          </div>
          <div class="form-group">
            <label class="form-label">Bathrooms</label>
            <input type="number" name="bathrooms" class="form-control" value="<?= (int)$formVals['bathrooms'] ?>" min="1" max="10">
          </div>
          <div class="form-group">
            <label class="form-label">Built-up Area (sqft)</label>
            <input type="number" name="built_up_area" class="form-control" value="<?= (int)$formVals['built_up_area'] ?>" min="150">
          </div>
          <div class="form-group">
            <label class="form-label">Parking</label>
            <select name="parking" class="form-control">
              <?php foreach (['None','Two-Wheeler','Car','Both'] as $pk): ?>
                <option value="<?= e($pk) ?>" <?= $formVals['parking']===$pk?'selected':'' ?>><?= e($pk) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Water Source</label>
            <select name="water_source" class="form-control">
              <?php foreach (['Pipeline','Well','Borewell','Multiple'] as $ws): ?>
                <option value="<?= e($ws) ?>" <?= $formVals['water_source']===$ws?'selected':'' ?>><?= e($ws) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Amenities Count</label>
            <input type="number" name="amenities_count" class="form-control" value="<?= (int)$formVals['amenities_count'] ?>" min="0" max="20">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Owner Asking Rent (Optional, ₹)</label>
          <input type="number" name="owner_rent" class="form-control" value="<?= e((string)$formVals['owner_rent']) ?>" placeholder="Compare against asking rent">
        </div>
        <button type="submit" class="btn btn-primary">Predict Fair Rent</button>
      </form>

      <?php if ($mlResult): ?>
        <div class="alert alert-info" style="margin-top:16px;display:block;">
          <strong>Estimated Fair Rent:</strong> <?= format_inr($mlResult['predicted_rent']) ?>/month<br>
          <strong>Suggested Range:</strong> <?= format_inr($mlResult['min_range']) ?> – <?= format_inr($mlResult['max_range']) ?><br>
          <strong>Confidence:</strong> <?= e($mlResult['confidence']) ?><br>
          <strong>Model:</strong> <code><?= e($mlResult['model_source'] ?? 'ml') ?></code>
          <?php if (!empty($mlResult['mae'])): ?> &bull; Avg Error (MAE): <?= format_inr($mlResult['mae']) ?><?php endif; ?>
          <?php if (!empty($mlResult['assessment'])): ?>
            <br><strong>Comparison:</strong> <?= e($mlResult['assessment']) ?> (<?= e((string)$mlResult['diff_percent']) ?>%)
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Rental Affordability Calculator -->
    <div class="card">
      <h3 style="margin-top:0;"><i class="fas fa-wallet" style="color:var(--accent);"></i> Rental Affordability Calculator</h3>
      <div class="grid grid-2">
        <div class="form-group"><label class="form-label">Monthly Income (₹)</label><input type="number" id="affIncome" class="form-control" value="60000"></div>
        <div class="form-group"><label class="form-label">Monthly Rent (₹)</label><input type="number" id="affRent" class="form-control" value="16000"></div>
        <div class="form-group"><label class="form-label">Utility Expenses (₹)</label><input type="number" id="affUtil" class="form-control" value="2500"></div>
        <div class="form-group"><label class="form-label">Other Monthly Budget (₹)</label><input type="number" id="affBudget" class="form-control" value="15000"></div>
      </div>
      <button type="button" class="btn btn-accent" onclick="calcAffordability()">Calculate Affordability</button>
      <div id="affOutput" style="margin-top:14px;font-size:0.92rem;"></div>
    </div>

    <!-- Advance & Deposit Calculator -->
    <div class="card">
      <h3 style="margin-top:0;"><i class="fas fa-shield-alt" style="color:var(--warning);"></i> Advance &amp; Deposit Calculator</h3>
      <div class="grid grid-2">
        <div class="form-group"><label class="form-label">Monthly Rent (₹)</label><input type="number" id="depRent" class="form-control" value="18000"></div>
        <div class="form-group"><label class="form-label">Advance Months</label><input type="number" id="depMonths" class="form-control" value="3"></div>
        <div class="form-group"><label class="form-label">Custom Refundable Deposit (₹)</label><input type="number" id="depCustom" class="form-control" value="54000"></div>
        <div class="form-group"><label class="form-label">Brokerage / Move-in Fee (₹)</label><input type="number" id="depFee" class="form-control" value="0"></div>
      </div>
      <button type="button" class="btn btn-primary" onclick="calcDeposit()">Calculate Breakdown</button>
      <div id="depOutput" style="margin-top:14px;font-size:0.92rem;"></div>
    </div>

    <!-- Property Investment Yield Calculator -->
    <div class="card">
      <h3 style="margin-top:0;"><i class="fas fa-chart-pie" style="color:var(--success);"></i> Property Investment Yield Calculator</h3>
      <div class="grid grid-2">
        <div class="form-group"><label class="form-label">Purchase Value (₹)</label><input type="number" id="invPrice" class="form-control" value="6500000"></div>
        <div class="form-group"><label class="form-label">Expected Monthly Rent (₹)</label><input type="number" id="invRent" class="form-control" value="24000"></div>
        <div class="form-group"><label class="form-label">Annual Expenses (Tax/Maint ₹)</label><input type="number" id="invExp" class="form-control" value="25000"></div>
      </div>
      <button type="button" class="btn btn-success" onclick="calcYield()">Calculate Yield</button>
      <div id="invOutput" style="margin-top:14px;font-size:0.92rem;"></div>
    </div>
  </div>
</div>

<script>
function calcAffordability() {
  const inc = Number(document.getElementById('affIncome').value) || 1;
  const rent = Number(document.getElementById('affRent').value) || 0;
  const util = Number(document.getElementById('affUtil').value) || 0;
  const housing = rent + util;
  const pct = ((housing / inc) * 100).toFixed(1);
  const status = pct <= 30 ? 'Comfortable (Recommended <= 30%)' : (pct <= 45 ? 'Moderate Stretch' : 'High Burden (> 45%)');
  document.getElementById('affOutput').innerHTML = `<div class="alert alert-info">Housing Cost: <strong>₹${housing.toLocaleString('en-IN')}</strong> (${pct}% of income) — <strong>${status}</strong></div>`;
}
function calcDeposit() {
  const rent = Number(document.getElementById('depRent').value) || 0;
  const dep = Number(document.getElementById('depCustom').value) || (rent * (Number(document.getElementById('depMonths').value) || 0));
  const fee = Number(document.getElementById('depFee').value) || 0;
  const totalMoveIn = rent + dep + fee;
  document.getElementById('depOutput').innerHTML = `<div class="alert alert-info">Refundable Deposit: <strong>₹${dep.toLocaleString('en-IN')}</strong> | First Month Rent: <strong>₹${rent.toLocaleString('en-IN')}</strong> | Total Move-In Cash Needed: <strong>₹${totalMoveIn.toLocaleString('en-IN')}</strong></div>`;
}
function calcYield() {
  const price = Number(document.getElementById('invPrice').value) || 1;
  const rent = Number(document.getElementById('invRent').value) || 0;
  const exp = Number(document.getElementById('invExp').value) || 0;
  const annual = rent * 12;
  const net = annual - exp;
  const grossYield = ((annual / price) * 100).toFixed(2);
  const netYield = ((net / price) * 100).toFixed(2);
  document.getElementById('invOutput').innerHTML = `<div class="alert alert-success">Annual Income: <strong>₹${annual.toLocaleString('en-IN')}</strong> | Gross Yield: <strong>${grossYield}%</strong> | Net Yield: <strong>${netYield}%</strong></div>`;
}
</script>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

