<?php
require_once __DIR__ . '/../config/config.php';

$token = trim($_GET['token'] ?? $_POST['token'] ?? '');
$error = '';
$pdo = getDB();

$tokenHash = hash('sha256', $token);
$stmt = $pdo->prepare('SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1');
$stmt->execute([$tokenHash]);
$resetRow = $token ? $stmt->fetch() : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $resetRow) {
    require_csrf();
    $pw = $_POST['password'] ?? '';
    $cpw = $_POST['confirm_password'] ?? '';
    if (strlen($pw) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($pw !== $cpw) {
        $error = 'Passwords do not match.';
    } else {
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE users SET password_hash = ?, failed_login_attempts = 0, locked_until = NULL WHERE id = ?')
            ->execute([password_hash($pw, PASSWORD_DEFAULT), $resetRow['user_id']]);
        $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?')->execute([$resetRow['id']]);
        $pdo->commit();
        flash_set('success', 'Password updated! Please sign in.');
        redirect('auth/login.php');
    }
}

$pageTitle = 'Set New Password – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="container" style="max-width:460px;margin:56px auto;">
  <div class="card">
    <h2 style="margin-top:0;">Set New Password</h2>
    <?php if (!$resetRow): ?>
      <div class="alert alert-danger"><span>Invalid or expired reset token.</span></div>
      <a href="<?= BASE_URL ?>/auth/forgot_password.php" class="btn btn-outline">Request New Link</a>
    <?php else: ?>
      <?php if ($error): ?><div class="alert alert-danger"><span><?= e($error) ?></span></div><?php endif; ?>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <div class="form-group">
          <label class="form-label">New Password</label>
          <input type="password" name="password" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Confirm Password</label>
          <input type="password" name="confirm_password" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Update Password</button>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

