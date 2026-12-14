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
        $pdo->prepare('UPDATE users SET reset_token_hash = ?, reset_expires_at = DATE_ADD(NOW(), INTERVAL 1 HOUR), reset_used_at = NULL WHERE id = ?')
            ->execute([$tokenHash, $u['id']]);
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
<div class="container" style="max-width:490px;margin:56px auto;">
  <div class="card">
    <span class="badge badge-coral" style="margin-bottom:10px;"><i class="fas fa-key"></i> Account Recovery</span>
    <h2 style="margin:0 0 6px;">Reset Password</h2>
    <p style="color:var(--text-muted);font-size:0.88rem;margin:0 0 18px;">Enter your registered email address to generate a secure 1-hour reset link.</p>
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
      <button type="submit" class="btn btn-primary btn-lg" style="width:100%;">Generate Reset Link &rarr;</button>
    </form>
    <p style="text-align:center;margin-top:16px;font-size:0.86rem;"><a href="<?= BASE_URL ?>/auth/login.php">&larr; Back to Sign In</a></p>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

