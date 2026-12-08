<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('service_provider');
$pdo = getDB();
$uid = (int)$user['id'];

$spStmt = $pdo->prepare('SELECT * FROM service_providers WHERE user_id = ? LIMIT 1');
$spStmt->execute([$uid]);
$sp = $spStmt->fetch();
$spId = (int)($sp['id'] ?? 0);

$stats = ['pending' => 0, 'accepted' => 0, 'ongoing' => 0, 'completed' => 0, 'earnings' => 0, 'avg_rating' => 0];
if ($spId) {
    $jStmt = $pdo->prepare("
        SELECT
          SUM(job_status = 'Assigned') AS pending_cnt,
          SUM(job_status = 'Accepted') AS accepted_cnt,
          SUM(job_status = 'In Progress') AS ongoing_cnt,
          SUM(job_status = 'Completed') AS completed_cnt
        FROM owner_complaints WHERE assigned_provider_id = ?
    ");
    $jStmt->execute([$spId]);
    $jr = $jStmt->fetch();
    $stats['pending'] = (int)($jr['pending_cnt'] ?? 0);
    $stats['accepted'] = (int)($jr['accepted_cnt'] ?? 0);
    $stats['ongoing'] = (int)($jr['ongoing_cnt'] ?? 0);
    $stats['completed'] = (int)($jr['completed_cnt'] ?? 0);

    $eStmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM service_payments WHERE provider_id = ? AND payment_status = 'paid'");
    $eStmt->execute([$spId]);
    $stats['earnings'] = (float)$eStmt->fetchColumn();

    $rStmt = $pdo->prepare('SELECT COALESCE(AVG(rating), 0) FROM service_reviews WHERE provider_id = ?');
    $rStmt->execute([$spId]);
    $stats['avg_rating'] = round((float)$rStmt->fetchColumn(), 1);
}

$dashSection = 'service_provider';
$activeMenu = 'dashboard';
$pageTitle = 'Service Provider Dashboard – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Service Provider Hub</h2>

    <?php if ($sp && $sp['approval_status'] !== 'approved'): ?>
      <div class="alert alert-<?= $sp['approval_status'] === 'rejected' ? 'danger' : 'warning' ?>">
        <i class="fas fa-info-circle"></i>
        <span>Account Approval Status: <strong><?= strtoupper(e($sp['approval_status'])) ?></strong>
          <?= $sp['rejection_reason'] ? ' — Reason: ' . e($sp['rejection_reason']) : ' (Waiting for Admin review before receiving job assignments).' ?>
        </span>
      </div>
    <?php endif; ?>

    <div class="grid grid-4" style="margin-bottom:24px;">
      <div class="card stat-card"><div><div class="stat-lbl">Incoming Requests</div><div class="stat-val" data-count="<?= $stats['pending'] ?>">0</div></div><div class="stat-icon" style="background:#FEF3C7;color:#92400E;"><i class="fas fa-bell"></i></div></div>
      <div class="card stat-card"><div><div class="stat-lbl">Accepted / Ongoing</div><div class="stat-val"><?= $stats['accepted'] ?> / <?= $stats['ongoing'] ?></div></div><div class="stat-icon" style="background:#E0F2FE;color:#075985;"><i class="fas fa-tools"></i></div></div>
      <div class="card stat-card"><div><div class="stat-lbl">Completed Jobs</div><div class="stat-val" data-count="<?= $stats['completed'] ?>">0</div></div><div class="stat-icon" style="background:#DCFCE7;color:#166534;"><i class="fas fa-check-circle"></i></div></div>
      <div class="card stat-card"><div><div class="stat-lbl">Total Earnings</div><div class="stat-val"><?= format_inr($stats['earnings']) ?></div><small>Rating: ★ <?= $stats['avg_rating'] ?: ($sp['rating'] ?? '4.5') ?></small></div><div class="stat-icon" style="background:#CCFBF1;color:#115E59;"><i class="fas fa-rupee-sign"></i></div></div>
    </div>

    <div class="card">
      <h3 style="margin-top:0;">Quick Actions</h3>
      <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <a href="<?= BASE_URL ?>/service_provider/jobs.php" class="btn btn-primary btn-sm">Manage Assigned Jobs</a>
        <a href="<?= BASE_URL ?>/service_provider/earnings.php" class="btn btn-outline btn-sm">View Payment History</a>
        <a href="<?= BASE_URL ?>/service_provider/reviews.php" class="btn btn-outline btn-sm">View Customer Reviews</a>
        <a href="<?= BASE_URL ?>/service_provider/profile.php" class="btn btn-outline btn-sm">Edit Service Profile</a>
      </div>
    </div>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

