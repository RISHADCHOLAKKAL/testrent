<?php
/**
 * Shared Header & Navigation Bar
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
  <title><?= e($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
  <?php if (!empty($loadLeaflet)): ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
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
    <a href="<?= BASE_URL ?>/index.php" class="brand">
      <span class="brand-icon"><i class="fas fa-home"></i></span>
      <span>Smart Home</span>
    </a>

    <ul class="nav-links" id="navLinks">
      <li><a href="<?= BASE_URL ?>/index.php">Home</a></li>
      <li><a href="<?= BASE_URL ?>/public/browse.php">Browse Properties</a></li>
      <li><a href="<?= BASE_URL ?>/public/compare.php">Compare</a></li>
      <li><a href="<?= BASE_URL ?>/public/calculators.php">Calculators &amp; AI</a></li>
      <li><a href="<?= BASE_URL ?>/public/about.php">About</a></li>
      <li><a href="<?= BASE_URL ?>/public/contact.php">Contact</a></li>
    </ul>

    <div class="nav-actions">
      <?php if ($currentUser): ?>
        <a href="<?= BASE_URL ?>/auth/notifications.php" class="btn btn-outline btn-sm" title="Notifications">
          <i class="fas fa-bell"></i>
          <?php if ($unreadNotif > 0): ?>
            <span class="badge badge-danger"><?= $unreadNotif ?></span>
          <?php endif; ?>
        </a>
        <?php if ($currentUser['role'] === 'admin'): ?>
          <a href="<?= BASE_URL ?>/admin/index.php" class="btn btn-primary btn-sm">Admin Panel</a>
        <?php elseif (user_can_act_as($currentUser, 'owner')): ?>
          <a href="<?= BASE_URL ?>/owner/index.php" class="btn btn-primary btn-sm">Owner Hub</a>
        <?php endif; ?>
        <?php if (user_can_act_as($currentUser, 'tenant') && $currentUser['role'] !== 'admin'): ?>
          <a href="<?= BASE_URL ?>/tenant/index.php" class="btn btn-outline btn-sm">Tenant Hub</a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/auth/profile.php" class="btn btn-outline btn-sm"><i class="fas fa-user"></i></a>
        <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-outline btn-sm" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
      <?php else: ?>
        <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-outline btn-sm">Sign In</a>
        <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-primary btn-sm">Get Started</a>
      <?php endif; ?>
      <button class="nav-toggle" id="navToggle" aria-label="Toggle Menu"><i class="fas fa-bars"></i></button>
    </div>
  </div>
</nav>
<?php
$flashes = flash_get();
if (!empty($flashes)):
?>
<div class="container" style="margin-top: 16px;">
  <?php foreach ($flashes as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?>">
      <i class="fas fa-info-circle"></i>
      <span><?= e($f['message']) ?></span>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

