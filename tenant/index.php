<?php
require_once __DIR__ . '/../config/config.php';
require_once ROOT_PATH . '/classes/MLClient.php';
require_once ROOT_PATH . '/classes/TrustScore.php';
$user = require_role('tenant');
$pdo = getDB();
$uid = (int)$user['id'];
$trust = TrustScore::calculate($pdo, $uid);

$activeAgr = $pdo->prepare("
    SELECT ra.*, p.title AS property_title, p.district, p.locality
    FROM rental_agreements ra
    JOIN properties p ON p.id = ra.property_id
    WHERE ra.tenant_id = ? AND ra.status IN ('active', 'notice_period')
    ORDER BY ra.created_at DESC LIMIT 1
");
$activeAgr->execute([$uid]);
$agreement = $activeAgr->fetch();

$pendingRent = $pdo->prepare("SELECT COALESCE(SUM(amount + late_fee), 0) FROM rent_payments WHERE tenant_id = ? AND status IN ('pending', 'overdue')");
$pendingRent->execute([$uid]);
$dueAmount = (float)$pendingRent->fetchColumn();

$visitsCount = $pdo->prepare("SELECT COUNT(*) FROM property_visits WHERE tenant_id = ? AND status IN ('pending', 'approved')");
$visitsCount->execute([$uid]);
$upcomingVisits = (int)$visitsCount->fetchColumn();

$appsCount = $pdo->prepare("SELECT COUNT(*) FROM rental_applications WHERE tenant_id = ?");
$appsCount->execute([$uid]);
$totalApps = (int)$appsCount->fetchColumn();

$favCount = $pdo->prepare("SELECT COUNT(*) FROM favorites WHERE user_id = ?");
$favCount->execute([$uid]);
$totalFavs = (int)$favCount->fetchColumn();

$recommended = MLClient::getRecommendations($pdo, $uid, 3);

$dashSection = 'tenant';
$activeMenu = 'dashboard';
$pageTitle = 'Tenant Dashboard – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
      <h2 style="margin:0;">Welcome, <?= e($user['full_name']) ?></h2>
      <div class="card" style="padding:10px 18px;display:flex;align-items:center;gap:12px;">
        <span style="font-size:0.84rem;color:var(--text-muted);font-weight:700;">Tenant Trust Score:</span>
        <strong style="font-size:1.25rem;color:var(--primary);" data-count="<?= (int)$trust['score'] ?>" data-suffix="/100">0/100</strong>
        <span class="badge badge-<?= e($trust['badge']) ?>"><?= e($trust['label']) ?></span>
      </div>
    </div>

    <?php if (($user['verification_status'] ?? 'not_submitted') !== 'verified'): ?>
      <div class="alert alert-warning">
        <i class="fas fa-id-card"></i>
        <span>Tenant ID Verification Status: <strong><?= strtoupper(str_replace('_', ' ', e($user['verification_status'] ?? 'not_submitted'))) ?></strong>. <a href="<?= BASE_URL ?>/auth/verification.php"><strong>Submit / view your ID documents</strong></a>.</span>
      </div>
    <?php endif; ?>

    <div class="grid grid-4" style="margin-bottom:24px;">
      <div class="card stat-card">
        <div><div class="stat-lbl">Pending Rent</div><div class="stat-val"><?= format_inr($dueAmount) ?></div></div>
        <div class="stat-icon" style="background:#fee2e2;color:#991b1b;"><i class="fas fa-rupee-sign"></i></div>
      </div>
      <div class="card stat-card">
        <div><div class="stat-lbl">Active Visits</div><div class="stat-val"><?= $upcomingVisits ?></div></div>
        <div class="stat-icon" style="background:#e0f2fe;color:#075985;"><i class="fas fa-calendar-check"></i></div>
      </div>
      <div class="card stat-card">
        <div><div class="stat-lbl">Applications</div><div class="stat-val"><?= $totalApps ?></div></div>
        <div class="stat-icon" style="background:#dcfce7;color:#166534;"><i class="fas fa-file-alt"></i></div>
      </div>
      <div class="card stat-card">
        <div><div class="stat-lbl">Saved Watchlist</div><div class="stat-val"><?= $totalFavs ?></div></div>
        <div class="stat-icon" style="background:#fef3c7;color:#92400e;"><i class="fas fa-heart"></i></div>
      </div>
    </div>

    <?php if ($agreement): ?>
      <div class="card" style="margin-bottom:24px;border-left:4px solid var(--primary);">
        <h3 style="margin-top:0;">Current Tenancy: <?= e($agreement['property_title']) ?></h3>
        <p style="margin:6px 0;font-size:0.92rem;">
          <strong>Agreement:</strong> <?= e($agreement['agreement_code']) ?> |
          <strong>Monthly Rent:</strong> <?= format_inr($agreement['monthly_rent']) ?> |
          <strong>Status:</strong> <span class="badge badge-info"><?= e($agreement['status']) ?></span> |
          <strong>Valid Until:</strong> <?= e($agreement['end_date']) ?>
        </p>
        <div style="display:flex;gap:10px;margin-top:12px;flex-wrap:wrap;">
          <a href="<?= BASE_URL ?>/tenant/rent.php" class="btn btn-primary btn-sm">Pay / View Rent</a>
          <a href="<?= BASE_URL ?>/tenant/roommates.php" class="btn btn-accent btn-sm">Roommate Split</a>
          <a href="<?= BASE_URL ?>/tenant/maintenance.php" class="btn btn-outline btn-sm">Raise Maintenance Ticket</a>
          <a href="<?= BASE_URL ?>/tenant/agreements.php" class="btn btn-outline btn-sm">Agreement &amp; Notice</a>
        </div>
      </div>
    <?php endif; ?>

    <h3>Recommended For You</h3>
    <div class="grid grid-3">
      <?php foreach ($recommended as $prop): ?>
        <?php include ROOT_PATH . '/includes/property_card.php'; ?>
      <?php endforeach; ?>
    </div>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

