<?php
require_once __DIR__ . '/../config/config.php';
$pageTitle = 'FAQ – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="container" style="margin-top:32px;max-width:900px;">
  <div class="card">
    <h1 style="margin-top:0;">Frequently Asked Questions</h1>
    <h3>Why is a 13-digit KSEB Consumer Number required?</h3>
    <p>It uniquely identifies each residential electricity connection to prevent duplicate or fraudulent listings. Your full consumer number is never exposed publicly.</p>
    <h3>Why do listings expire after 15 days?</h3>
    <p>To keep the marketplace fresh, owners must click "Still Available" every 15 days. Unconfirmed listings are automatically hidden until reactivated.</p>
    <h3>Do I have to pay an advance before contacting an owner?</h3>
    <p>No. Direct chat and visit requests are free. Never pay advance amounts outside verified rental agreements.</p>
    <h3>Are digital agreements legally executed?</h3>
    <p>Smart Home generates structured agreement records and stores uploaded signed documents. It does not claim legal execution unless a valid digital signing mechanism is used.</p>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

