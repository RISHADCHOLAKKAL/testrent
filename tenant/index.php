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

$visitsCount = $pdo->prepare("SELECT COUNT(*) FROM rental_requests WHERE request_type = 'visit' AND tenant_id = ? AND status IN ('pending', 'approved')");
$visitsCount->execute([$uid]);
$upcomingVisits = (int)$visitsCount->fetchColumn();

$appsCount = $pdo->prepare("SELECT COUNT(*) FROM rental_requests WHERE request_type = 'application' AND tenant_id = ?");
$appsCount->execute([$uid]);
$totalApps = (int)$appsCount->fetchColumn();

$favCount = $pdo->prepare("SELECT COUNT(*) FROM user_bookmarks WHERE user_id = ? AND bookmark_type = 'favorite'");
$favCount->execute([$uid]);
$totalFavs = (int)$favCount->fetchColumn();

$eligVisitsStmt = $pdo->prepare("
    SELECT pv.id AS visit_id, pv.property_id, pv.visit_date, pv.status AS visit_status,
           p.title AS property_title, p.district, p.locality, p.monthly_rent
    FROM rental_requests pv
    JOIN properties p ON p.id = pv.property_id
    WHERE pv.request_type = 'visit' AND pv.tenant_id = ?
      AND pv.status IN ('approved', 'completed')
      AND p.lifecycle_status IN ('AVAILABLE', 'VISIT_SCHEDULED', 'AVAILABLE_SOON')
      AND NOT EXISTS (
          SELECT 1 FROM rental_agreements ag
          WHERE ag.property_id = p.id
            AND ag.status IN ('active', 'notice_period')
      )
      AND NOT EXISTS (
          SELECT 1 FROM rental_requests ra
          WHERE ra.request_type = 'application'
            AND ra.property_id = pv.property_id
            AND ra.tenant_id = pv.tenant_id
            AND ra.status IN ('pending', 'approved')
      )
      AND pv.id = (
          SELECT MAX(pv2.id) FROM rental_requests pv2
          WHERE pv2.request_type = 'visit'
            AND pv2.property_id = pv.property_id
            AND pv2.tenant_id = pv.tenant_id
            AND pv2.status IN ('approved', 'completed')
      )
    ORDER BY pv.visit_date DESC, pv.id DESC
    LIMIT 3
");
$eligVisitsStmt->execute([$uid]);
$eligibleVisitedProps = $eligVisitsStmt->fetchAll();

$recommended = MLClient::getRecommendations($pdo, $uid, 3);

$dashSection = 'tenant';
$activeMenu = 'dashboard';
$pageTitle = 'Tenant Dashboard – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <div class="page-banner">
      <div style="min-width:0;flex:1;">
        <span class="badge" style="background:rgba(255,255,255,0.16);color:#fff;margin-bottom:8px;"><i class="fas fa-home"></i> Tenant Portal</span>
        <h2>Welcome, <?= e($user['full_name']) ?></h2>
        <p>Track visits, digital applications, rent receipts, and curated property matches.</p>
      </div>
      <div class="trust-banner-card">
        <div>
          <div class="trust-banner-label">Tenant Trust Score</div>
          <strong class="trust-banner-score" data-count="<?= (int)$trust['score'] ?>" data-suffix="/100"><?= (int)$trust['score'] ?>/100</strong>
        </div>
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
        <div style="min-width:0;"><div class="stat-lbl">Pending Rent</div><div class="stat-val"><?= format_inr($dueAmount) ?></div></div>
        <div class="stat-icon" style="background:rgba(220,38,38,0.12);color:var(--danger);"><i class="fas fa-rupee-sign"></i></div>
      </div>
      <div class="card stat-card">
        <div style="min-width:0;"><div class="stat-lbl">Active Visits</div><div class="stat-val"><?= $upcomingVisits ?></div></div>
        <div class="stat-icon" style="background:rgba(2,132,199,0.12);color:var(--info);"><i class="fas fa-calendar-check"></i></div>
      </div>
      <div class="card stat-card">
        <div style="min-width:0;"><div class="stat-lbl">Applications</div><div class="stat-val"><?= $totalApps ?></div></div>
        <div class="stat-icon" style="background:rgba(33,122,75,0.14);color:var(--success);"><i class="fas fa-file-alt"></i></div>
      </div>
      <div class="card stat-card">
        <div style="min-width:0;"><div class="stat-lbl">Saved Watchlist</div><div class="stat-val"><?= $totalFavs ?></div></div>
        <div class="stat-icon" style="background:rgba(240,106,78,0.14);color:var(--coral);"><i class="fas fa-heart"></i></div>
      </div>
    </div>

    <?php if ($agreement): ?>
      <div class="card" style="margin-bottom:24px;border-left:4px solid var(--primary);">
        <div class="tenancy-card-head">
          <div>
            <span class="section-kicker"><i class="fas fa-key"></i> Active Lease</span>
            <h3 style="margin:4px 0 0;">Current Tenancy: <?= e($agreement['property_title']) ?></h3>
          </div>
          <span class="badge badge-info"><?= e(strtoupper(str_replace('_', ' ', $agreement['status']))) ?></span>
        </div>
        <div class="tenancy-meta-grid">
          <div class="tenancy-meta-item">
            <span class="tenancy-meta-lbl">Agreement</span>
            <strong><?= e($agreement['agreement_code']) ?></strong>
          </div>
          <div class="tenancy-meta-item">
            <span class="tenancy-meta-lbl">Monthly Rent</span>
            <strong style="color:var(--primary);"><?= format_inr($agreement['monthly_rent']) ?></strong>
          </div>
          <div class="tenancy-meta-item">
            <span class="tenancy-meta-lbl">Location</span>
            <strong><?= e($agreement['locality']) ?>, <?= e($agreement['district']) ?></strong>
          </div>
          <div class="tenancy-meta-item">
            <span class="tenancy-meta-lbl">Valid Until</span>
            <strong><?= e($agreement['end_date']) ?></strong>
          </div>
        </div>
        <div class="tenancy-actions">
          <a href="<?= BASE_URL ?>/tenant/rent.php" class="btn btn-primary btn-sm">Pay / View Rent</a>
          <a href="<?= BASE_URL ?>/tenant/roommates.php" class="btn btn-accent btn-sm">Roommate Split</a>
          <a href="<?= BASE_URL ?>/tenant/maintenance.php" class="btn btn-outline btn-sm">Raise Maintenance Ticket</a>
          <a href="<?= BASE_URL ?>/tenant/agreements.php" class="btn btn-outline btn-sm">Agreement &amp; Notice</a>
        </div>
      </div>
    <?php endif; ?>

    <?php if (!empty($eligibleVisitedProps)): ?>
      <div class="card" style="margin-bottom:24px;border-left:4px solid var(--coral);">
        <h3 style="margin-top:0;"><i class="fas fa-lightbulb" style="color:var(--coral);"></i> Recently Visited Properties — Ready to Apply</h3>
        <div style="display:grid;gap:10px;">
          <?php foreach ($eligibleVisitedProps as $ev): ?>
            <div class="visited-apply-row">
              <div style="min-width:0;flex:1;">
                <div style="display:flex;align-items:center;flex-wrap:wrap;gap:6px;">
                  <strong><?= e($ev['property_title']) ?></strong>
                  <span class="badge badge-<?= $ev['visit_status'] === 'completed' ? 'success' : 'info' ?>">Visit <?= e($ev['visit_status']) ?></span>
                </div>
                <div style="font-size:0.82rem;color:var(--text-muted);margin-top:3px;"><?= e($ev['locality']) ?>, <?= e($ev['district']) ?> &bull; <?= format_inr($ev['monthly_rent']) ?>/mo &bull; Visited: <?= e($ev['visit_date']) ?></div>
              </div>
              <a href="<?= BASE_URL ?>/tenant/apply.php?property_id=<?= (int)$ev['property_id'] ?>&amp;visit_id=<?= (int)$ev['visit_id'] ?>" class="btn btn-primary btn-sm visited-apply-btn">
                <i class="fas fa-file-signature"></i> Apply for Rental
              </a>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <div class="rf-section-head" style="margin-bottom:16px;">
      <h3>Recommended For You</h3>
      <a href="<?= BASE_URL ?>/public/browse.php" class="btn btn-outline btn-sm">Browse All &rarr;</a>
    </div>
    <div class="grid grid-3">
      <?php foreach ($recommended as $prop): ?>
        <?php include ROOT_PATH . '/includes/property_card.php'; ?>
      <?php endforeach; ?>
    </div>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

