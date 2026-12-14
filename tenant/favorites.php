<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('tenant');
$pdo = getDB();
$uid = (int)$user['id'];

$stmt = $pdo->prepare("
    SELECT f.saved_rent, f.created_at AS saved_at, p.*,
           (SELECT file_path FROM media_documents WHERE entity_type = 'property' AND entity_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) AS primary_image
    FROM user_bookmarks f
    JOIN properties p ON p.id = f.property_id
    WHERE f.user_id = ? AND f.bookmark_type = 'favorite'
    ORDER BY f.created_at DESC
");
$stmt->execute([$uid]);
$favs = $stmt->fetchAll();

$dashSection = 'tenant';
$activeMenu = 'favorites';
$pageTitle = 'Watchlist & Favorites – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Saved Properties &amp; Watchlist</h2>
    <?php if (!$favs): ?>
      <div class="card"><p>No saved properties yet. <a href="<?= BASE_URL ?>/public/browse.php">Browse properties</a> to add to your watchlist.</p></div>
    <?php else: ?>
      <div class="grid grid-3">
        <?php foreach ($favs as $f):
          $priceDiff = (float)$f['monthly_rent'] - (float)$f['saved_rent'];
          $st = LIFECYCLE_STATUSES[$f['lifecycle_status']] ?? ['label' => $f['lifecycle_status'], 'badge' => 'secondary'];
        ?>
          <div class="card">
            <img src="<?= e(property_image_url($f['primary_image'])) ?>" style="width:100%;height:160px;object-fit:cover;border-radius:8px;margin-bottom:10px;">
            <span class="badge badge-<?= e($st['badge']) ?>"><?= e($st['label']) ?></span>
            <?php if ($priceDiff < 0): ?>
              <span class="badge badge-success">Price Dropped by <?= format_inr(abs($priceDiff)) ?>!</span>
            <?php endif; ?>
            <h3 style="margin:8px 0 4px;font-size:1rem;"><a href="<?= BASE_URL ?>/public/property_details.php?id=<?= (int)$f['id'] ?>"><?= e($f['title']) ?></a></h3>
            <div style="font-size:0.88rem;color:var(--text-muted);"><?= e($f['locality']) ?>, <?= e($f['district']) ?></div>
            <div style="font-weight:800;color:var(--primary);margin:8px 0;"><?= format_inr($f['monthly_rent']) ?>/mo</div>
            <div style="display:flex;gap:8px;">
              <button onclick="SmartHome.toggleCompare(<?= (int)$f['id'] ?>)" class="btn btn-outline btn-sm">+ Compare</button>
              <button onclick="SmartHome.toggleFavorite(<?= (int)$f['id'] ?>, this); location.reload();" class="btn btn-danger btn-sm">Remove</button>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

