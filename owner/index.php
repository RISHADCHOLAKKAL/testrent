<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('owner');
$pdo = getDB();
$uid = (int)$user['id'];

$portfolio = $pdo->prepare("
    SELECT
      COUNT(*) AS total_props,
      SUM(lifecycle_status IN ('AVAILABLE', 'VISIT_SCHEDULED')) AS avail_props,
      SUM(lifecycle_status = 'OCCUPIED') AS occupied_props,
      SUM(is_expired_hidden = 1) AS expired_props
    FROM properties WHERE owner_id = ?
");
$portfolio->execute([$uid]);
$stats = $portfolio->fetch();

$incomeStmt = $pdo->prepare("
    SELECT
      COALESCE(SUM(CASE WHEN rp.status = 'paid' THEN rp.amount ELSE 0 END), 0) AS total_collected,
      COALESCE(SUM(CASE WHEN rp.status IN ('pending', 'overdue', 'verification_pending') THEN rp.amount ELSE 0 END), 0) AS pending_rent
    FROM rent_payments rp
    JOIN rental_agreements ra ON ra.id = rp.agreement_id
    WHERE ra.owner_id = ?
");
$incomeStmt->execute([$uid]);
$income = $incomeStmt->fetch();

$maintStmt = $pdo->prepare("
    SELECT COALESCE(SUM(mt.actual_cost), 0) AS maint_cost
    FROM service_tickets mt
    JOIN properties p ON p.id = mt.property_id
    WHERE mt.ticket_source = 'tenant_maintenance' AND p.owner_id = ?
");
$maintStmt->execute([$uid]);
$maintCost = (float)$maintStmt->fetchColumn();

// Properties expiring within 3 days or already expired
$expStmt = $pdo->prepare("
    SELECT id, title, expires_at, is_expired_hidden
    FROM properties
    WHERE owner_id = ? AND (is_expired_hidden = 1 OR expires_at <= DATE_ADD(NOW(), INTERVAL 3 DAY))
    ORDER BY expires_at ASC
");
$expStmt->execute([$uid]);
$expiringProps = $expStmt->fetchAll();

$recentApps = $pdo->prepare("
    SELECT ra.*, ra.owner_notes AS owner_remarks, p.title AS property_title, u.full_name AS tenant_name
    FROM rental_requests ra
    JOIN properties p ON p.id = ra.property_id
    JOIN users u ON u.id = ra.tenant_id
    WHERE ra.request_type = 'application' AND p.owner_id = ?
    ORDER BY ra.created_at DESC LIMIT 5
");
$recentApps->execute([$uid]);
$apps = $recentApps->fetchAll();

$dashSection = 'owner';
$activeMenu = 'dashboard';
$pageTitle = 'Owner Dashboard – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <div class="page-banner">
      <div>
        <span class="badge" style="background:rgba(255,255,255,0.16);color:#fff;margin-bottom:8px;"><i class="fas fa-building"></i> Owner Portfolio</span>
        <h2>Owner Property Portfolio</h2>
        <p>Real-time portfolio performance, rent collection, and 15-day listing confirmations.</p>
      </div>
      <a href="<?= BASE_URL ?>/owner/add_property.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add New Property</a>
    </div>

    <?php if (($user['verification_status'] ?? 'not_submitted') !== 'verified' && !(int)$user['is_verified_owner']): ?>
      <div class="alert alert-warning">
        <i class="fas fa-id-card"></i>
        <span>Your owner identity verification status is <strong><?= strtoupper(str_replace('_', ' ', e($user['verification_status'] ?? 'not_submitted'))) ?></strong>. <a href="<?= BASE_URL ?>/auth/verification.php"><strong>Submit / check verification documents</strong></a>.</span>
      </div>
    <?php endif; ?>

    <?php foreach ($expiringProps as $ep): ?>
      <div class="alert alert-<?= $ep['is_expired_hidden'] ? 'danger' : 'warning' ?>" style="justify-content:space-between;">
        <span>
          <i class="fas fa-clock"></i>
          <strong><?= e($ep['title']) ?></strong> —
          <?= $ep['is_expired_hidden'] ? 'Hidden due to 15-day expiry!' : 'Expires on ' . e($ep['expires_at']) ?>
        </span>
        <form method="POST" action="<?= BASE_URL ?>/owner/properties.php" style="margin:0;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="confirm_available">
          <input type="hidden" name="property_id" value="<?= (int)$ep['id'] ?>">
          <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check"></i> Still Available</button>
        </form>
      </div>
    <?php endforeach; ?>

    <div class="grid grid-4" style="margin-bottom:24px;">
      <div class="card stat-card">
        <div><div class="stat-lbl">Total Properties</div><div class="stat-val"><?= (int)$stats['total_props'] ?></div></div>
        <div class="stat-icon" style="background:var(--primary-light);color:var(--primary);"><i class="fas fa-building"></i></div>
      </div>
      <div class="card stat-card">
        <div><div class="stat-lbl">Available / Occupied</div><div class="stat-val"><?= (int)$stats['avail_props'] ?> / <?= (int)$stats['occupied_props'] ?></div></div>
        <div class="stat-icon" style="background:rgba(33,122,75,0.14);color:var(--success);"><i class="fas fa-key"></i></div>
      </div>
      <div class="card stat-card">
        <div><div class="stat-lbl">Collected Rent</div><div class="stat-val"><?= format_inr($income['total_collected']) ?></div></div>
        <div class="stat-icon" style="background:rgba(13,148,136,0.14);color:var(--teal);"><i class="fas fa-rupee-sign"></i></div>
      </div>
      <div class="card stat-card">
        <div><div class="stat-lbl">Pending Rent / Maint.</div><div class="stat-val" style="font-size:1.2rem;"><?= format_inr($income['pending_rent']) ?> / <?= format_inr($maintCost) ?></div></div>
        <div class="stat-icon" style="background:rgba(240,106,78,0.14);color:var(--coral);"><i class="fas fa-tools"></i></div>
      </div>
    </div>

    <div class="card">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
        <h3 style="margin:0;">Recent Rental Applications</h3>
        <a href="<?= BASE_URL ?>/owner/applications.php" class="btn btn-outline btn-sm">View All</a>
      </div>
      <?php if (!$apps): ?>
        <p style="color:var(--text-muted);">No rental applications received yet.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="data-table">
            <thead><tr><th>Property</th><th>Applicant</th><th>Move-in Date</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach ($apps as $a): ?>
                <tr>
                  <td><?= e($a['property_title']) ?></td>
                  <td><?= e($a['tenant_name']) ?></td>
                  <td><?= e($a['expected_move_in_date']) ?></td>
                  <td><span class="badge badge-info"><?= e($a['status']) ?></span></td>
                  <td><a href="<?= BASE_URL ?>/owner/applications.php" class="btn btn-outline btn-sm">Review</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

