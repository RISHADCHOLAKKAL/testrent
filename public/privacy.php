<?php
require_once __DIR__ . '/../config/config.php';
$pageTitle = 'Privacy Policy – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="container" style="margin-top:28px;max-width:920px;">
  <div class="page-banner">
    <div>
      <span class="badge" style="background:rgba(255,255,255,0.16);color:#fff;margin-bottom:8px;"><i class="fas fa-user-shield"></i> Trust &amp; Security</span>
      <h1 style="font-size:1.85rem;">Privacy Policy</h1>
      <p>How Smart Home protects ID verification records, KSEB consumer numbers, and tenancy agreements.</p>
    </div>
  </div>
  <div class="card">
    <p>Smart Home protects sensitive user data including identification documents, KSEB consumer numbers, and rental agreements. Private tenant documents and full consumer numbers are never exposed publicly.</p>
    <p style="margin-bottom:0;">Users can manage active sessions, view login history, and request account deletion from their <a href="<?= BASE_URL ?>/auth/profile.php">Profile &amp; Security</a> page.</p>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

