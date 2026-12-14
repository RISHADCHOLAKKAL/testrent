<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('tenant');
$pdo = getDB();
$uid = (int)$user['id'];

$notices = $pdo->prepare("
    SELECT DISTINCT nb.*, p.title AS property_title, u.full_name AS owner_name
    FROM notifications nb
    JOIN rental_agreements ra ON ra.owner_id = nb.owner_id AND ra.tenant_id = ? AND ra.status IN ('active', 'notice_period')
    LEFT JOIN properties p ON p.id = nb.property_id
    JOIN users u ON u.id = nb.owner_id
    WHERE nb.is_notice = 1
      AND (nb.property_id IS NULL OR nb.property_id = ra.property_id)
      AND (nb.expires_on IS NULL OR nb.expires_on >= CURDATE())
    ORDER BY nb.created_at DESC
");
$notices->execute([$uid]);
$list = $notices->fetchAll();

$dashSection = 'tenant';
$activeMenu = 'notices';
$pageTitle = 'Digital Notice Board – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Building &amp; Owner Notice Board</h2>
    <?php if (!$list): ?>
      <div class="card"><p style="color:var(--text-muted);">No active notices from your landlord.</p></div>
    <?php else: ?>
      <div class="grid grid-2">
        <?php foreach ($list as $n): ?>
          <div class="card" style="border-left:4px solid var(--<?= $n['priority']==='Urgent'?'danger':($n['priority']==='Important'?'warning':'primary') ?>);">
            <div style="display:flex;justify-content:space-between;align-items:center;">
              <span class="badge badge-<?= $n['priority']==='Urgent'?'danger':($n['priority']==='Important'?'warning':'info') ?>"><?= e($n['priority']) ?></span>
              <small style="color:var(--text-muted);"><?= e(substr($n['created_at'], 0, 10)) ?></small>
            </div>
            <h3 style="margin:10px 0 4px;"><?= e($n['title']) ?></h3>
            <div style="font-size:0.82rem;color:var(--text-muted);">From <?= e($n['owner_name']) ?> &bull; <?= e($n['property_title'] ?: 'All Properties') ?></div>
            <p style="margin:10px 0 0;font-size:0.92rem;"><?= nl2br(e($n['message'])) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

