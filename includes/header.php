<?php
/**
 * Shared Header & Navigation Bar (GreenNest v2.0 + PWA + Dark Mode)
 */
$currentUser = current_user();
$unreadNotif = $currentUser ? get_unread_notifications_count((int)$currentUser['id']) : 0;
$pageTitle = $pageTitle ?? APP_NAME . ' – ' . APP_TAGLINE;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#214E3D">
  <title><?= e($pageTitle) ?></title>
  <script>
    (function() {
      try {
        var t = localStorage.getItem('sh_theme') || 'light';
        document.documentElement.setAttribute('data-theme', t);
      } catch (e) {}
    })();
  </script>
  <link rel="manifest" href="<?= BASE_URL ?>/manifest.json">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= @filemtime(ROOT_PATH . '/assets/css/style.css') ?: '3.0' ?>">
  <?php if (!empty($loadLeaflet)): ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <?php endif; ?>
  <?php if (!empty($loadPannellum)): ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/pannellum@2.5.6/build/pannellum.css">
    <script src="https://cdn.jsdelivr.net/npm/pannellum@2.5.6/build/pannellum.js"></script>
  <?php endif; ?>
  <?php if (!empty($loadCharts)): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
  <?php endif; ?>
  <script>
    window.APP_BASE_URL = <?= json_encode(BASE_URL) ?>;
    window.CSRF_TOKEN = <?= json_encode(csrf_token()) ?>;
  </script>
</head>
<body>
<nav class="navbar">
  <div class="container navbar-inner">
    <?php $curScript = $_SERVER['PHP_SELF'] ?? ''; $isHomeLanding = (!$currentUser && str_ends_with($curScript, '/landing.php')) || (str_ends_with($curScript, '/index.php') && !str_contains($curScript, '/owner/') && !str_contains($curScript, '/tenant/') && !str_contains($curScript, '/admin/') && !str_contains($curScript, '/service_provider/')); ?>
    <ul class="nav-links" id="navLinks">
      <li><a href="<?= BASE_URL ?>/<?= $currentUser ? 'index.php' : 'landing.php' ?>" class="<?= $isHomeLanding ? 'active' : '' ?>"><?= e(t('nav_home')) ?></a></li>
      <li><a href="<?= BASE_URL ?>/public/browse.php" class="<?= str_contains($curScript, '/browse.php') || str_contains($curScript, '/property_details.php') ? 'active' : '' ?>"><?= e(t('nav_browse')) ?></a></li>
      <li><a href="<?= BASE_URL ?>/public/compare.php" class="<?= str_contains($curScript, '/compare.php') ? 'active' : '' ?>"><?= e(t('nav_compare')) ?></a></li>
      <li><a href="<?= BASE_URL ?>/public/services.php" class="<?= str_contains($curScript, '/services.php') ? 'active' : '' ?>"><?= e(t('nav_services')) ?></a></li>
      <li><a href="<?= BASE_URL ?>/public/calculators.php" class="<?= str_contains($curScript, '/calculators.php') ? 'active' : '' ?>"><?= e(t('nav_calc')) ?></a></li>
    </ul>

    <div class="nav-actions">
      <button type="button" id="themeToggle" class="btn btn-outline btn-sm" title="Toggle Dark/Light Mode">
        <i class="fas fa-moon"></i>
      </button>

      <?php if ($currentUser): ?>
        <a href="<?= BASE_URL ?>/auth/notifications.php" class="btn btn-outline btn-sm" title="Notifications" id="navBellLink">
          <i class="fas fa-bell"></i>
          <?php if ($unreadNotif > 0): ?>
            <span class="badge badge-danger" id="navNotifBadge"><?= $unreadNotif ?></span>
          <?php endif; ?>
        </a>
        <?php if ($currentUser['role'] === 'admin'): ?>
          <a href="<?= BASE_URL ?>/admin/index.php" class="btn btn-forest btn-sm"><?= e(t('admin_panel')) ?></a>
        <?php elseif ($currentUser['role'] === 'service_provider'): ?>
          <a href="<?= BASE_URL ?>/service_provider/index.php" class="btn btn-forest btn-sm">Provider Hub</a>
        <?php elseif (user_can_act_as($currentUser, 'owner') && user_can_act_as($currentUser, 'tenant')): ?>
          <div class="pill-tabs no-print">
            <a href="<?= BASE_URL ?>/owner/index.php" class="pill-tab <?= str_contains($_SERVER['PHP_SELF'] ?? '', '/owner/') ? 'active' : '' ?>">Owner</a>
            <a href="<?= BASE_URL ?>/tenant/index.php" class="pill-tab <?= str_contains($_SERVER['PHP_SELF'] ?? '', '/tenant/') ? 'active' : '' ?>">Tenant</a>
          </div>
        <?php elseif (user_can_act_as($currentUser, 'owner')): ?>
          <a href="<?= BASE_URL ?>/owner/index.php" class="btn btn-forest btn-sm"><?= e(t('owner_hub')) ?></a>
        <?php else: ?>
          <a href="<?= BASE_URL ?>/tenant/index.php" class="btn btn-forest btn-sm"><?= e(t('tenant_hub')) ?></a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/auth/profile.php" class="btn btn-outline btn-sm" title="Profile"><i class="fas fa-user"></i></a>
        <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-outline btn-sm" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
      <?php else: ?>
        <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-outline btn-sm"><?= e(t('sign_in')) ?></a>
        <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-primary btn-sm"><?= e(t('get_started')) ?></a>
      <?php endif; ?>
      <button type="button" class="nav-toggle" id="navToggle" aria-label="Toggle Menu"><i class="fas fa-bars"></i><span class="nav-toggle-lbl">Menu</span></button>
    </div>
  </div>
</nav>
<div class="nav-backdrop no-print" id="navBackdrop"></div>
<?php
$flashes = flash_get();
$paymentAlertNotifs = [];
if ($currentUser && !str_contains($_SERVER['PHP_SELF'] ?? '', '/auth/notifications.php')) {
    $pNotifStmt = getDB()->prepare("SELECT id, title, message, link FROM notifications WHERE user_id = ? AND is_notice = 0 AND is_read = 0 AND type IN ('payment', 'rent') ORDER BY created_at DESC, id DESC LIMIT 3");
    $pNotifStmt->execute([(int)$currentUser['id']]);
    $rawPaymentNotifs = $pNotifStmt->fetchAll();
    $poppedIds = array_map('intval', $_SESSION['popped_notif_ids'] ?? []);
    foreach ($rawPaymentNotifs as $pn) {
        $pnId = (int)$pn['id'];
        if (!in_array($pnId, $poppedIds, true)) {
            $paymentAlertNotifs[] = $pn;
            $poppedIds[] = $pnId;
        }
    }
    if (count($poppedIds) > 50) {
        $poppedIds = array_slice($poppedIds, -50);
    }
    $_SESSION['popped_notif_ids'] = $poppedIds;
}
if (!empty($flashes) || !empty($paymentAlertNotifs)):
?>
<div class="top-notif-stack no-print" id="topNotifStack" role="status" aria-live="polite">
  <?php foreach ($flashes as $f):
    $fType = in_array($f['type'], ['success', 'danger', 'warning', 'info'], true) ? $f['type'] : 'info';
    $fIcon = match ($fType) {
        'success' => 'fa-check-circle',
        'danger' => 'fa-exclamation-circle',
        'warning' => 'fa-exclamation-triangle',
        default => 'fa-info-circle',
    };
  ?>
    <div class="top-notif-card alert-<?= e($fType) ?>" data-auto-hide="4500">
      <div class="top-notif-icon"><i class="fas <?= $fIcon ?>"></i></div>
      <div class="top-notif-body">
        <div class="top-notif-msg"><?= e($f['message']) ?></div>
      </div>
      <div class="top-notif-actions">
        <button type="button" class="top-notif-close" data-notif-close aria-label="Close notification">&times;</button>
      </div>
      <span class="top-notif-progress"></span>
    </div>
  <?php endforeach; ?>
  <?php foreach ($paymentAlertNotifs as $pn): ?>
    <div class="top-notif-card alert-success" data-auto-hide="5500" data-notif-id="<?= (int)$pn['id'] ?>" data-dismiss-url="<?= BASE_URL ?>/auth/notifications.php">
      <div class="top-notif-icon"><i class="fas fa-bell"></i></div>
      <div class="top-notif-body">
        <div class="top-notif-title"><?= e($pn['title']) ?></div>
        <div class="top-notif-msg"><?= e($pn['message']) ?></div>
      </div>
      <div class="top-notif-actions">
        <?php if (!empty($pn['link'])): ?>
          <a href="<?= BASE_URL ?>/auth/notifications.php?open=<?= (int)$pn['id'] ?>" class="btn btn-outline btn-sm top-notif-view">View</a>
        <?php endif; ?>
        <button type="button" class="top-notif-close" data-notif-close aria-label="Dismiss notification">&times;</button>
      </div>
      <span class="top-notif-progress"></span>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
