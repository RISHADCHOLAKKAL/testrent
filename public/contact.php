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
<div class="container" style="margin-top:32px;max-width:650px;">
  <div class="card">
    <h1 style="margin-top:0;">Contact Support</h1>
    <form method="POST">
      <?= csrf_field() ?>
      <div class="form-group"><label class="form-label">Your Name</label><input type="text" name="name" class="form-control" required></div>
      <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
      <div class="form-group"><label class="form-label">Subject</label><input type="text" name="subject" class="form-control" required></div>
      <div class="form-group"><label class="form-label">Message</label><textarea name="message" class="form-control" rows="4" required></textarea></div>
      <button type="submit" class="btn btn-primary">Send Message</button>
    </form>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

