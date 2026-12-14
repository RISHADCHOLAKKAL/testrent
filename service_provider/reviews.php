<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('service_provider');
$pdo = getDB();

$sp = $pdo->prepare('SELECT id FROM service_providers WHERE user_id = ? LIMIT 1');
$sp->execute([$user['id']]);
$spId = (int)$sp->fetchColumn();

$reviews = [];
if ($spId) {
    $st = $pdo->prepare("SELECT oc.rating, oc.review_text, oc.reviewed_at AS created_at, oc.ticket_code AS complaint_code, u.full_name AS owner_name FROM service_tickets oc JOIN users u ON u.id = oc.requester_id WHERE oc.ticket_source = 'owner_complaint' AND oc.assigned_provider_id = ? AND oc.rating IS NOT NULL ORDER BY oc.reviewed_at DESC");
    $st->execute([$spId]);
    $reviews = $st->fetchAll();
}

$dashSection = 'service_provider';
$activeMenu = 'reviews';
$pageTitle = 'Reviews & Ratings – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Customer Reviews &amp; Ratings</h2>
    <div class="card">
      <?php if (!$reviews): ?>
        <p style="color:var(--text-muted);">No customer reviews yet.</p>
      <?php else: ?>
        <?php foreach ($reviews as $r): ?>
          <div style="padding:12px 0;border-bottom:1px solid var(--border);">
            <div style="display:flex;justify-content:space-between;">
              <strong><?= e($r['owner_name']) ?> (<?= e($r['complaint_code']) ?>)</strong>
              <span class="badge badge-warning">★ <?= (int)$r['rating'] ?>/5</span>
            </div>
            <p style="margin:6px 0 0;font-size:0.9rem;"><?= e($r['review_text']) ?></p>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

