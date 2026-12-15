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
    $rlStmt = $pdo->prepare("SELECT COUNT(*) FROM activity_logs WHERE log_domain = 'security' AND ip_address = ? AND event_type = 'login' AND action_or_status = 'failed' AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
    $rlStmt->execute([$ip]);
    if ((int)$rlStmt->fetchColumn() >= 10) {
        $error = 'Too many failed login attempts. Please wait 15 minutes before trying again.';
        $pdo->prepare("INSERT INTO activity_logs (log_domain, event_type, email_attempted, action_or_status, target_type, ip_address, user_agent) VALUES ('security', 'login', ?, 'blocked', 'auth', ?, ?)")->execute([$email, $ip, $ua]);
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && $user['locked_until'] && strtotime($user['locked_until']) > time()) {
            $error = 'Account temporarily locked due to multiple failed attempts. Try again later.';
            $pdo->prepare("INSERT INTO activity_logs (log_domain, event_type, actor_id, email_attempted, action_or_status, target_type, target_id, ip_address, user_agent) VALUES ('security', 'login', ?, ?, 'blocked', 'auth', ?, ?, ?)")->execute([$user['id'], $email, $user['id'], $ip, $ua]);
        } elseif (!$user || !password_verify($password, $user['password_hash'])) {
            if ($user) {
                $fails = (int)$user['failed_login_attempts'] + 1;
                $lockUntil = $fails >= 5 ? date('Y-m-d H:i:s', strtotime('+15 minutes')) : null;
                $pdo->prepare('UPDATE users SET failed_login_attempts = ?, locked_until = ? WHERE id = ?')->execute([$fails, $lockUntil, $user['id']]);
            }
            $pdo->prepare("INSERT INTO activity_logs (log_domain, event_type, actor_id, email_attempted, action_or_status, target_type, target_id, ip_address, user_agent) VALUES ('security', 'login', ?, ?, 'failed', 'auth', ?, ?, ?)")->execute([$user['id'] ?? null, $email, $user['id'] ?? null, $ip, $ua]);
            $error = 'Invalid email or password.';
        } elseif ($user['status'] === 'suspended') {
            $error = 'Your account has been suspended. Please contact support.';
        } elseif ($user['status'] === 'deleted') {
            $error = 'This account is no longer active.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            $pdo->prepare('UPDATE users SET failed_login_attempts = 0, locked_until = NULL, last_active_at = NOW() WHERE id = ?')->execute([$user['id']]);
            $pdo->prepare("INSERT INTO activity_logs (log_domain, event_type, actor_id, email_attempted, action_or_status, target_type, target_id, ip_address, user_agent) VALUES ('security', 'login', ?, ?, 'success', 'auth', ?, ?, ?)")->execute([$user['id'], $email, $user['id'], $ip, $ua]);
            $pdo->prepare("INSERT INTO activity_logs (log_domain, event_type, actor_id, session_id, ip_address, user_agent, last_activity) VALUES ('session', 'session', ?, ?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE last_activity = NOW(), is_revoked = 0")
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
<div class="auth-split-shell">
  <div class="auth-split-grid">
    <div class="auth-showcase">
      <div>
        <span class="badge" style="background:rgba(255,255,255,0.16);color:#fff;margin-bottom:14px;"><i class="fas fa-shield-alt"></i> Smart Home Portal</span>
        <h2 style="color:#fff;margin:0 0 12px;font-size:1.85rem;">Verified Living Across Kerala</h2>
        <p style="color:#D5E2DB;font-size:0.92rem;margin:0 0 24px;">Access your rental agreements, AI rent valuations, KSEB-verified property listings, and direct owner-tenant chat in one secure place.</p>
      </div>
      <div style="display:grid;gap:10px;position:relative;z-index:1;">
        <div style="background:rgba(255,255,255,0.1);border:1px solid rgba(255,255,255,0.16);border-radius:14px;padding:12px 14px;font-size:0.84rem;">
          <i class="fas fa-check-circle" style="color:#86EFAC;margin-right:6px;"></i> <strong>100% Authentic Listings</strong> — 13-digit KSEB protected
        </div>
        <div style="background:rgba(255,255,255,0.1);border:1px solid rgba(255,255,255,0.16);border-radius:14px;padding:12px 14px;font-size:0.84rem;">
          <i class="fas fa-file-signature" style="color:#FDBA74;margin-right:6px;"></i> <strong>Instant E-Sign &amp; Receipts</strong> — legally structured PDFs
        </div>
      </div>
    </div>

    <div class="auth-form-pane">
      <div style="margin-bottom:22px;">
        <span class="badge badge-primary" style="margin-bottom:10px;"><i class="fas fa-lock"></i> Secure Sign In</span>
        <h2 style="margin:0 0 6px;font-size:1.65rem;">Welcome Back</h2>
        <p style="color:var(--text-muted);font-size:0.9rem;margin:0;">Sign in to manage your properties, visits, or rentals.</p>
      </div>

      <?php if ($error): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i><span><?= e($error) ?></span></div>
      <?php endif; ?>

      <form method="POST">
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label" for="loginEmail">Email Address</label>
          <div style="position:relative;">
            <i class="fas fa-envelope" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:0.9rem;pointer-events:none;"></i>
            <input type="email" name="email" id="loginEmail" class="form-control" style="padding-left:40px;" placeholder="you@example.com" required autofocus>
          </div>
        </div>
        <div class="form-group">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
            <label class="form-label" for="loginPass" style="margin:0;">Password</label>
            <a href="<?= BASE_URL ?>/auth/forgot_password.php" style="font-size:0.82rem;font-weight:600;">Forgot password?</a>
          </div>
          <div style="position:relative;">
            <i class="fas fa-key" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:0.9rem;pointer-events:none;"></i>
            <input type="password" name="password" id="loginPass" class="form-control" style="padding-left:40px;padding-right:42px;" placeholder="Enter your password" required>
            <button type="button" id="toggleLoginPass" aria-label="Show password" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;padding:6px;">
              <i class="fas fa-eye"></i>
            </button>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-lg" style="width:100%;margin-top:6px;">Sign In &rarr;</button>
      </form>

      <div class="code-box-soft" style="margin-top:22px;font-size:0.8rem;color:var(--text-muted);">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;flex-wrap:wrap;gap:6px;">
          <strong style="color:var(--secondary);">Quick Demo Sign-In</strong>
          <span>Password: <code>password</code></span>
        </div>
        <div style="display:flex;gap:6px;flex-wrap:wrap;">
          <button type="button" class="btn btn-outline btn-sm demo-fill-btn" data-email="admin@smarthome.local" style="font-size:0.76rem;padding:5px 10px;">Admin</button>
          <button type="button" class="btn btn-outline btn-sm demo-fill-btn" data-email="rajesh.owner@smarthome.local" style="font-size:0.76rem;padding:5px 10px;">Owner</button>
          <button type="button" class="btn btn-outline btn-sm demo-fill-btn" data-email="arjun.tenant@smarthome.local" style="font-size:0.76rem;padding:5px 10px;">Tenant</button>
        </div>
      </div>
      <p style="text-align:center;margin:18px 0 0;font-size:0.86rem;color:var(--text-muted);">
        New to Smart Home? <a href="<?= BASE_URL ?>/auth/register.php"><strong>Create Account</strong></a> &bull;
        <a href="<?= BASE_URL ?>/service_provider/register.php">Service Provider Sign Up</a>
      </p>
    </div>
  </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const passEl = document.getElementById('loginPass');
  const toggleBtn = document.getElementById('toggleLoginPass');
  if (passEl && toggleBtn) {
    toggleBtn.addEventListener('click', () => {
      const show = passEl.type === 'password';
      passEl.type = show ? 'text' : 'password';
      toggleBtn.innerHTML = show ? '<i class="fas fa-eye-slash"></i>' : '<i class="fas fa-eye"></i>';
    });
  }
  document.querySelectorAll('.demo-fill-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const em = document.getElementById('loginEmail');
      if (em) em.value = btn.dataset.email || '';
      if (passEl) passEl.value = 'password';
    });
  });
});
</script>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

