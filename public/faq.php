<?php
require_once __DIR__ . '/../config/config.php';
$pageTitle = 'FAQ – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="container" style="margin-top:28px;max-width:960px;">
  <div class="page-banner">
    <div>
      <span class="badge" style="background:rgba(255,255,255,0.16);color:#fff;margin-bottom:8px;"><i class="fas fa-question-circle"></i> Help Center</span>
      <h1 style="font-size:1.85rem;">Frequently Asked Questions</h1>
      <p>Answers on KSEB verification, 15-day listing freshness, visits, and digital agreements.</p>
    </div>
    <a href="<?= BASE_URL ?>/public/contact.php" class="btn btn-primary btn-sm">Contact Support</a>
  </div>
  <div class="grid grid-2">
    <div class="card"><h3 style="margin-top:0;">Why is a 13-digit KSEB Consumer Number required?</h3><p style="color:var(--text-muted);margin-bottom:0;">It uniquely identifies each residential electricity connection to prevent duplicate or fraudulent listings. Your full consumer number is never exposed publicly.</p></div>
    <div class="card"><h3 style="margin-top:0;">Why do listings expire after 15 days?</h3><p style="color:var(--text-muted);margin-bottom:0;">To keep the marketplace fresh, owners must click "Still Available" every 15 days. Unconfirmed listings are automatically hidden until reactivated.</p></div>
    <div class="card"><h3 style="margin-top:0;">Do I have to pay an advance before contacting an owner?</h3><p style="color:var(--text-muted);margin-bottom:0;">No. Direct chat and visit requests are free. Never pay advance amounts outside verified rental agreements.</p></div>
    <div class="card"><h3 style="margin-top:0;">Are digital agreements legally executed?</h3><p style="color:var(--text-muted);margin-bottom:0;">Smart Home generates structured agreement records and stores uploaded signed documents. It does not claim legal execution unless a valid digital signing mechanism is used.</p></div>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

