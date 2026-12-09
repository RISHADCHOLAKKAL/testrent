<?php
require_once __DIR__ . '/../config/config.php';

$msg = '';
$resetLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $u = $stmt->fetch();
    if ($u) {
        $rawToken = bin2hex(random_bytes(24));
        $tokenHash = hash('sha256', $rawToken);
        $pdo->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))')
            ->execute([$u['id'], $tokenHash]);
        // Local XAMPP environment: display generated reset link directly (no external paid SMTP)
        $resetLink = BASE_URL . '/auth/reset_password.php?token=' . $rawToken;
        $msg = 'Password reset link generated (valid for 1 hour).';
    } else {
        $msg = 'No registered account found with that email address.';
    }
}

$pageTitle = 'Forgot Password – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="container" style="max-width:460px;margin:56px auto;">
  <div class="card">
    <h2 style="margin-top:0;">Reset Password</h2>
    <?php if ($msg): ?>
      <div class="alert alert-info"><span><?= e($msg) ?></span></div>
    <?php endif; ?>
    <?php if ($resetLink): ?>
      <div class="alert alert-success">
        <div>
          <strong>Local Reset Link:</strong><br>
          <a href="<?= e($resetLink) ?>">Click here to reset your password</a>
        </div>
      </div>
    <?php endif; ?>
    <form method="POST">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label">Registered Email Address</label>
        <input type="email" name="email" class="form-control" required>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;">Generate Reset Link</button>
    </form>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

