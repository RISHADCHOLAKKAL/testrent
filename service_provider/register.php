<?php
require_once __DIR__ . '/../config/config.php';
if (is_logged_in()) redirect('index.php');

$pdo = getDB();
$cats = $pdo->query('SELECT name FROM service_categories WHERE is_active = 1 ORDER BY name ASC')->fetchAll(PDO::FETCH_COLUMN);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $fullName = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $mobile = preg_replace('/\D+/', '', trim($_POST['mobile'] ?? ''));
    $password = $_POST['password'] ?? '';
    $category = trim($_POST['category'] ?? '');
    $exp = max(0, (int)($_POST['experience_years'] ?? 1));
    $qual = trim($_POST['qualification'] ?? '');
    $district = trim($_POST['district'] ?? '');
    $locality = trim($_POST['locality'] ?? '');
    $rateInfo = trim($_POST['rate_info'] ?? '₹300 visit charge');

    if (strlen($fullName) < 2) $errors[] = 'Full name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (!preg_match('/^[6-9]\d{9}$/', $mobile)) $errors[] = 'Valid 10-digit mobile number is required.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($category === '') $errors[] = 'Please select a service category.';

    if (empty($errors)) {
        $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? OR mobile = ? LIMIT 1');
        $chk->execute([$email, $mobile]);
        if ($chk->fetch()) {
            $errors[] = 'Email or mobile number is already registered.';
        } else {
            $photoPath = null;
            if (!empty($_FILES['profile_image']['name'])) {
                $up = upload_file($_FILES['profile_image'], 'profiles', ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'], 3145728);
                if ($up['ok']) $photoPath = $up['path'];
                else $errors[] = $up['error'];
            }
            $docPath = null;
            if (!empty($_FILES['supporting_doc']['name'])) {
                // Store verification document outside public uploads/
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($_FILES['supporting_doc']['tmp_name']);
                $allowed = ['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png'];
                if (!isset($allowed[$mime])) {
                    $errors[] = 'Supporting document must be PDF, JPG, or PNG.';
                } else {
                    $secDir = ROOT_PATH . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'verifications';
                    if (!is_dir($secDir)) mkdir($secDir, 0755, true);
                    $fname = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
                    if (move_uploaded_file($_FILES['supporting_doc']['tmp_name'], $secDir . DIRECTORY_SEPARATOR . $fname)) {
                        $docPath = 'storage/verifications/' . $fname;
                    }
                }
            }
        }
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            $pdo->prepare('INSERT INTO users (full_name, email, mobile, password_hash, role, can_be_owner, can_be_tenant, status, verification_status) VALUES (?, ?, ?, ?, "service_provider", 0, 0, "active", "pending")')
                ->execute([$fullName, $email, $mobile, password_hash($password, PASSWORD_DEFAULT)]);
            $uid = (int)$pdo->lastInsertId();

            $pdo->prepare('INSERT INTO user_profiles (user_id, profile_photo, district, locality, occupation) VALUES (?, ?, ?, ?, ?)')
                ->execute([$uid, $photoPath, $district, $locality, $category]);
            $pdo->prepare('INSERT INTO notification_preferences (user_id) VALUES (?)')->execute([$uid]);

            $pdo->prepare('INSERT INTO service_providers (user_id, name, email, category, district, locality, phone, profile_image, experience_years, qualification, document_path, rate_info, is_verified, approval_status, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, "pending", 1)')
                ->execute([$uid, $fullName, $email, $category, $district, $locality, $mobile, $photoPath, $exp, $qual, $docPath, $rateInfo]);

            // Notify admins
            $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($admins as $aid) {
                add_notification($pdo, (int)$aid, 'system', 'New Service Provider Registration', $fullName . ' (' . $category . ') registered and awaits approval.', 'admin/service_providers.php');
            }
            $pdo->commit();
            flash_set('success', 'Service Provider registration submitted! Sign in to track admin approval.');
            redirect('auth/login.php');
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'Registration failed: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Service Provider Registration – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="container" style="max-width:680px;margin:40px auto;">
  <div class="card">
    <h2 style="margin-top:0;">Service Provider Registration</h2>
    <p style="color:var(--text-muted);font-size:0.9rem;">Join Smart Home as a verified Electrician, Plumber, Carpenter, Technician, or Maintenance Specialist.</p>

    <?php if ($errors): ?>
      <div class="alert alert-danger"><div><?php foreach ($errors as $er) echo '<div>• ' . e($er) . '</div>'; ?></div></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <div class="grid grid-2">
        <div class="form-group"><label class="form-label">Full Name / Business Name *</label><input type="text" name="full_name" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Email Address *</label><input type="email" name="email" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Phone Number (10 digits) *</label><input type="text" name="mobile" class="form-control" maxlength="10" required></div>
        <div class="form-group"><label class="form-label">Password (min 8 chars) *</label><input type="password" name="password" class="form-control" required></div>
        <div class="form-group">
          <label class="form-label">Service Category *</label>
          <select name="category" class="form-control" required>
            <?php foreach ($cats as $c): ?><option value="<?= e($c) ?>"><?= e($c) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label class="form-label">Experience (Years) *</label><input type="number" name="experience_years" class="form-control" value="2" min="0" required></div>
        <div class="form-group"><label class="form-label">Qualification / Certification</label><input type="text" name="qualification" class="form-control" placeholder="e.g. ITI Electrical / Licensed"></div>
        <div class="form-group"><label class="form-label">Standard Visit Rate</label><input type="text" name="rate_info" class="form-control" value="₹300 visit charge"></div>
        <div class="form-group">
          <label class="form-label">Service District *</label>
          <select name="district" class="form-control" required>
            <?php foreach (KERALA_DISTRICTS as $d): ?><option value="<?= e($d) ?>"><?= e($d) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label class="form-label">Service Locality / Town *</label><input type="text" name="locality" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Profile Image</label><input type="file" name="profile_image" accept="image/*" class="form-control"></div>
        <div class="form-group"><label class="form-label">Supporting ID / License Document *</label><input type="file" name="supporting_doc" accept=".pdf,.jpg,.jpeg,.png" class="form-control" required></div>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;">Register as Service Provider</button>
    </form>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

