<?php
require_once __DIR__ . '/config/config.php';
require_once ROOT_PATH . '/classes/MLClient.php';

$pdo = getDB();
$user = current_user();
$userFavIds = [];
if ($user) {
    $fStmt = $pdo->prepare('SELECT property_id FROM favorites WHERE user_id = ?');
    $fStmt->execute([$user['id']]);
    $userFavIds = array_map('intval', $fStmt->fetchAll(PDO::FETCH_COLUMN));
}

$featured = $pdo->query("
    SELECT p.*,
           (SELECT image_path FROM property_images WHERE property_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) AS primary_image,
           u.is_verified_owner
    FROM properties p
    JOIN users u ON u.id = p.owner_id
    WHERE p.is_expired_hidden = 0 AND p.approval_status = 'approved'
      AND p.lifecycle_status IN ('AVAILABLE', 'VISIT_SCHEDULED', 'AVAILABLE_SOON')
    ORDER BY p.created_at DESC
    LIMIT 6
")->fetchAll();

$recommended = MLClient::getRecommendations($pdo, $user ? (int)$user['id'] : null, 3);

$stats = $pdo->query("
    SELECT
      (SELECT COUNT(*) FROM properties WHERE approval_status = 'approved' AND is_expired_hidden = 0) AS total_props,
      (SELECT COUNT(*) FROM properties WHERE lifecycle_status = 'AVAILABLE' AND is_expired_hidden = 0) AS avail_props,
      (SELECT COUNT(*) FROM users WHERE status = 'active') AS total_users
")->fetch();

$pageTitle = 'Smart Home – AI-Powered Property Rental & Management';
require_once ROOT_PATH . '/includes/header.php';
?>
<section class="hero">
  <div class="container">
    <h1>Find Verified Homes with<br>AI Rent Intelligence</h1>
    <p>Discover transparent residential rentals across Kerala with KSEB duplicate protection, 4-stage live availability tracking, digital agreements, and Scikit-learn fair rent estimates.</p>

    <form action="<?= BASE_URL ?>/public/browse.php" method="GET" class="hero-search">
      <select name="district" class="form-control">
        <option value="">All Districts</option>
        <?php foreach (KERALA_DISTRICTS as $d): ?>
          <option value="<?= e($d) ?>"><?= e($d) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="property_type" class="form-control">
        <option value="">Property Type</option>
        <?php foreach (PROPERTY_TYPES as $t): ?>
          <option value="<?= e($t) ?>"><?= e($t) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="bedrooms" class="form-control">
        <option value="">Any BHK</option>
        <option value="1">1 BHK</option>
        <option value="2">2 BHK</option>
        <option value="3">3 BHK</option>
        <option value="4">4+ BHK</option>
      </select>
      <input type="number" name="max_rent" class="form-control" placeholder="Max Rent (₹)">
      <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
    </form>

    <div style="display:flex;gap:28px;margin-top:28px;flex-wrap:wrap;font-size:0.95rem;">
      <div><strong><?= (int)$stats['total_props'] ?></strong> Active Listings</div>
      <div><strong><?= (int)$stats['avail_props'] ?></strong> Available Now</div>
      <div><strong><?= (int)$stats['total_users'] ?></strong> Verified Members</div>
      <div><strong>13-Digit KSEB</strong> Duplicate Blocker</div>
    </div>
  </div>
</section>

<section class="container" style="margin-top:48px;">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
    <div>
      <h2 style="margin:0;">Smart AI Recommendations</h2>
      <p style="margin:4px 0 0;color:var(--text-muted);font-size:0.92rem;">Personalized matches based on preferences, activity, and locality demand.</p>
    </div>
    <a href="<?= BASE_URL ?>/public/browse.php" class="btn btn-outline btn-sm">Explore All &rarr;</a>
  </div>
  <div class="grid grid-3">
    <?php foreach ($recommended as $prop): ?>
      <?php include ROOT_PATH . '/includes/property_card.php'; ?>
    <?php endforeach; ?>
  </div>
</section>

<section class="container" style="margin-top:52px;">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
    <div>
      <h2 style="margin:0;">Latest Verified Properties</h2>
      <p style="margin:4px 0 0;color:var(--text-muted);font-size:0.92rem;">Reconfirmed every 15 days so you never waste time on stale listings.</p>
    </div>
    <a href="<?= BASE_URL ?>/public/browse.php?sort=newest" class="btn btn-outline btn-sm">View All &rarr;</a>
  </div>
  <div class="grid grid-3">
    <?php foreach ($featured as $prop): ?>
      <?php include ROOT_PATH . '/includes/property_card.php'; ?>
    <?php endforeach; ?>
  </div>
</section>

<section class="container" style="margin-top:56px;">
  <div class="grid grid-4">
    <div class="card">
      <div class="stat-icon" style="background:#dbeafe;color:#1d4ed8;margin-bottom:12px;"><i class="fas fa-bolt"></i></div>
      <h3 style="margin:0 0 8px;">KSEB Duplicate Blocker</h3>
      <p style="font-size:0.88rem;color:var(--text-muted);margin:0;">13-digit KSEB consumer number validation prevents fake or duplicate listings while keeping numbers masked.</p>
    </div>
    <div class="card">
      <div class="stat-icon" style="background:#dcfce7;color:#166534;margin-bottom:12px;"><i class="fas fa-brain"></i></div>
      <h3 style="margin:0 0 8px;">AI Fair Rent Predictor</h3>
      <p style="font-size:0.88rem;color:var(--text-muted);margin:0;">Python Scikit-learn regression evaluates whether an asking rent is reasonable, high, or a great deal.</p>
    </div>
    <div class="card">
      <div class="stat-icon" style="background:#fef3c7;color:#92400e;margin-bottom:12px;"><i class="fas fa-clipboard-check"></i></div>
      <h3 style="margin:0 0 8px;">Move-In / Out Condition Log</h3>
      <p style="font-size:0.88rem;color:var(--text-muted);margin:0;">Document walls, fans, taps, and appliances with photos to prevent deposit disputes.</p>
    </div>
    <div class="card">
      <div class="stat-icon" style="background:#ccfbf1;color:#115e59;margin-bottom:12px;"><i class="fas fa-users"></i></div>
      <h3 style="margin:0 0 8px;">Roommate Expense Split</h3>
      <p style="font-size:0.88rem;color:var(--text-muted);margin:0;">Split rent, KSEB bills, water, and internet equally or by custom percentage with settlement tracking.</p>
    </div>
  </div>
</section>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

