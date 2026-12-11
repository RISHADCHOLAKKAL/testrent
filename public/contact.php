<?php
require_once __DIR__ . '/../config/config.php';
$sent = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $sent = true;
    flash_set('success', 'Your message has been received by our support team.');
}
$pageTitle = 'Contact Support – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="container" style="margin-top:28px;max-width:740px;">
  <div class="page-banner">
    <div>
      <span class="badge" style="background:rgba(255,255,255,0.16);color:#fff;margin-bottom:8px;"><i class="fas fa-headset"></i> Support Desk</span>
      <h1 style="font-size:1.85rem;">Contact Support</h1>
      <p>Have a question about verification, property listings, or agreements? Send us a message.</p>
    </div>
  </div>
  <div class="card">
    <form method="POST">
      <?= csrf_field() ?>
      <div class="grid grid-2">
        <div class="form-group"><label class="form-label">Your Name</label><input type="text" name="name" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
      </div>
      <div class="form-group"><label class="form-label">Subject</label><input type="text" name="subject" class="form-control" required></div>
      <div class="form-group"><label class="form-label">Message</label><textarea name="message" class="form-control" rows="4" required></textarea></div>
      <button type="submit" class="btn btn-primary btn-lg">Send Message &rarr;</button>
    </form>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

