<?php
require_once __DIR__ . '/../config/config.php';

if (is_logged_in()) {
    redirect('index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $ip = get_client_ip();
    $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250);
    $pdo = getDB();

    // IP Rate Limiting: max 10 failed attempts in 15 mins
    $rlStmt = $pdo->prepare("SELECT COUNT(*) FROM login_history WHERE ip_address = ? AND status = 'failed' AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
    $rlStmt->execute([$ip]);
    if ((int)$rlStmt->fetchColumn() >= 10) {
        $error = 'Too many failed login attempts. Please wait 15 minutes before trying again.';
        $pdo->prepare("INSERT INTO login_history (email_attempted, ip_address, user_agent, status) VALUES (?, ?, ?, 'blocked')")->execute([$email, $ip, $ua]);
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && $user['locked_until'] && strtotime($user['locked_until']) > time()) {
            $error = 'Account temporarily locked due to multiple failed attempts. Try again later.';
            $pdo->prepare("INSERT INTO login_history (user_id, email_attempted, ip_address, user_agent, status) VALUES (?, ?, ?, ?, 'blocked')")->execute([$user['id'], $email, $ip, $ua]);
        } elseif (!$user || !password_verify($password, $user['password_hash'])) {
            if ($user) {
                $fails = (int)$user['failed_login_attempts'] + 1;
                $lockUntil = $fails >= 5 ? date('Y-m-d H:i:s', strtotime('+15 minutes')) : null;
                $pdo->prepare('UPDATE users SET failed_login_attempts = ?, locked_until = ? WHERE id = ?')->execute([$fails, $lockUntil, $user['id']]);
            }
            $pdo->prepare("INSERT INTO login_history (user_id, email_attempted, ip_address, user_agent, status) VALUES (?, ?, ?, ?, 'failed')")->execute([$user['id'] ?? null, $email, $ip, $ua]);
            $error = 'Invalid email or password.';
        } elseif ($user['status'] === 'suspended') {
            $error = 'Your account has been suspended. Please contact support.';
        } elseif ($user['status'] === 'deleted') {
            $error = 'This account is no longer active.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            $pdo->prepare('UPDATE users SET failed_login_attempts = 0, locked_until = NULL, last_active_at = NOW() WHERE id = ?')->execute([$user['id']]);
            $pdo->prepare("INSERT INTO login_history (user_id, email_attempted, ip_address, user_agent, status) VALUES (?, ?, ?, ?, 'success')")->execute([$user['id'], $email, $ip, $ua]);
            $pdo->prepare('INSERT INTO user_sessions (user_id, session_id, ip_address, user_agent, last_activity) VALUES (?, ?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE last_activity = NOW(), is_revoked = 0')
                ->execute([$user['id'], session_id(), $ip, $ua]);

            if ($user['role'] === 'admin') {
                redirect('admin/index.php');
            } elseif ($user['role'] === 'service_provider') {
                redirect('service_provider/index.php');
            } elseif (($user['verification_status'] ?? 'not_submitted') === 'not_submitted' && (int)$user['is_verified_owner'] === 0) {
                flash_set('info', 'Please submit your identity verification documents to complete onboarding.');
                redirect('auth/verification.php');
            } elseif (user_can_act_as($user, 'owner')) {
                redirect('owner/index.php');
            } else {
                redirect('tenant/index.php');
            }
        }
    }
}

$pageTitle = 'Sign In – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="container" style="max-width:460px;margin:56px auto;">
  <div class="card">
    <h2 style="margin-top:0;">Welcome Back</h2>
    <p style="color:var(--text-muted);font-size:0.92rem;">Sign in to manage your properties, visits, or rentals.</p>

    <?php if ($error): ?>
      <div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i><span><?= e($error) ?></span></div>
    <?php endif; ?>

    <form method="POST">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label">Email Address</label>
        <input type="email" name="email" class="form-control" required autofocus>
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" required>
      </div>
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;font-size:0.88rem;">
        <a href="<?= BASE_URL ?>/auth/forgot_password.php">Forgot password?</a>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;">Sign In</button>
    </form>

    <div class="code-box-soft" style="margin-top:20px;font-size:0.82rem;color:var(--text-muted);">
      <strong>Demo Accounts (Password: <code>password</code>):</strong><br>
      Admin: <code>admin@smarthome.local</code><br>
      Owner: <code>rajesh.owner@smarthome.local</code><br>
      Tenant: <code>arjun.tenant@smarthome.local</code>
    </div>
    <p style="text-align:center;margin-top:16px;font-size:0.9rem;">
      New to Smart Home? <a href="<?= BASE_URL ?>/auth/register.php">Create Account</a> &bull;
      <a href="<?= BASE_URL ?>/service_provider/register.php">Register as Service Provider</a>
    </p>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

