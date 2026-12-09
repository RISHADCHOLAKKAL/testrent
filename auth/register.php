<?php
require_once __DIR__ . '/../config/config.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$old = ['full_name' => '', 'email' => '', 'mobile' => '', 'account_type' => 'tenant'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $rawMobile = trim($_POST['mobile'] ?? '');
    $mobile = preg_replace('/\D+/', '', $rawMobile);
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $accountType = $_POST['account_type'] ?? 'tenant';

    $old = [
        'full_name' => $fullName,
        'email' => $email,
        'mobile' => $mobile,
        'account_type' => $accountType,
    ];

    if (strlen($fullName) < 2) $errors[] = 'Full name must be at least 2 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if ($rawMobile !== $mobile || !preg_match('/^[6-9]\d{9}$/', $mobile)) {
        $errors[] = 'Please enter a valid 10-digit mobile number (numbers only, starting with 6-9).';
    }
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $pdo = getDB();
        $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? OR mobile = ? LIMIT 1');
        $chk->execute([$email, $mobile]);
        if ($chk->fetch()) {
            $errors[] = 'An account with this email or mobile number already exists.';
        } else {
            $role = ($accountType === 'owner') ? 'owner' : 'tenant';
            $canOwner = in_array($accountType, ['owner', 'both'], true) ? 1 : 0;
            $canTenant = in_array($accountType, ['tenant', 'both'], true) ? 1 : 0;
            $token = bin2hex(random_bytes(24));
            $otp = (string)random_int(100000, 999999);

            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('
                    INSERT INTO users (full_name, email, mobile, password_hash, role, can_be_owner, can_be_tenant, email_verification_token, mobile_otp)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $stmt->execute([
                    $fullName, $email, $mobile,
                    password_hash($password, PASSWORD_DEFAULT),
                    $role, $canOwner, $canTenant, $token, $otp
                ]);
                $uid = (int)$pdo->lastInsertId();
                $pdo->prepare('INSERT INTO user_profiles (user_id) VALUES (?)')->execute([$uid]);
                $pdo->prepare('INSERT INTO notification_preferences (user_id) VALUES (?)')->execute([$uid]);
                add_notification($pdo, $uid, 'system', 'Welcome to Smart Home!', 'Complete your profile and verify your email/mobile from Account Settings.', 'auth/profile.php');
                $pdo->commit();

                flash_set('success', 'Registration successful! You can now sign in.');
                redirect('auth/login.php');
            } catch (Throwable $e) {
                $pdo->rollBack();
                $errors[] = 'Registration failed. Please try again.';
            }
        }
    }
}

$pageTitle = 'Create Account – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="container" style="max-width:520px;margin:48px auto;">
  <div class="card">
    <h2 style="margin-top:0;">Create Your Smart Home Account</h2>
    <p style="color:var(--text-muted);font-size:0.92rem;">Join as a Tenant, Property Owner, or Both under one account.</p>

    <?php if ($errors): ?>
      <div class="alert alert-danger">
        <div><?php foreach ($errors as $err) echo '<div>• ' . e($err) . '</div>'; ?></div>
      </div>
    <?php endif; ?>

    <form method="POST">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label">Full Name</label>
        <input type="text" name="full_name" class="form-control" value="<?= e($old['full_name']) ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Email Address</label>
        <input type="email" name="email" class="form-control" value="<?= e($old['email']) ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">Mobile Number (10 digits)</label>
        <input type="text" name="mobile" class="form-control" maxlength="10" inputmode="numeric" pattern="[6-9][0-9]{9}" oninput="this.value=this.value.replace(/\D/g,'').slice(0,10)" value="<?= e($old['mobile']) ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">I want to use Smart Home as:</label>
        <select name="account_type" class="form-control">
          <option value="tenant" <?= $old['account_type']==='tenant'?'selected':'' ?>>Tenant / Property Seeker</option>
          <option value="owner" <?= $old['account_type']==='owner'?'selected':'' ?>>Property Owner</option>
          <option value="both" <?= $old['account_type']==='both'?'selected':'' ?>>Both Property Owner &amp; Tenant</option>
        </select>
      </div>
      <div class="grid grid-2">
        <div class="form-group">
          <label class="form-label">Password (min 8 chars)</label>
          <input type="password" name="password" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">Confirm Password</label>
          <input type="password" name="confirm_password" class="form-control" required>
        </div>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;">Create Account</button>
    </form>
    <p style="text-align:center;margin-top:16px;font-size:0.9rem;">
      Already have an account? <a href="<?= BASE_URL ?>/auth/login.php">Sign In</a><br>
      Are you an Electrician, Plumber, or Technician? <a href="<?= BASE_URL ?>/service_provider/register.php"><strong>Register as Service Provider</strong></a>
    </p>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

