<?php
require_once __DIR__ . '/../config/config.php';
$user = require_login();
$pdo = getDB();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $fullName = trim($_POST['full_name'] ?? $user['full_name']);
        $district = trim($_POST['district'] ?? '');
        $locality = trim($_POST['locality'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $pincode = trim($_POST['pincode'] ?? '');
        $occupation = trim($_POST['occupation'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $isDualRoleEligible = !in_array($user['role'], ['admin', 'service_provider'], true);
        $canOwner = $isDualRoleEligible ? (isset($_POST['can_be_owner']) ? 1 : 0) : (int)$user['can_be_owner'];
        $canTenant = $isDualRoleEligible ? (isset($_POST['can_be_tenant']) ? 1 : 0) : (int)$user['can_be_tenant'];

        $photoPath = $user['profile_photo'];
        if (!empty($_FILES['profile_photo']['name'])) {
            $up = upload_file($_FILES['profile_photo'], 'profiles', ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'], 2097152);
            if ($up['ok']) {
                $photoPath = $up['path'];
            } else {
                flash_set('danger', $up['error']);
                redirect('auth/profile.php');
            }
        }

        $pdo->prepare('UPDATE users SET full_name = ?, pan_number = ?, can_be_owner = ?, can_be_tenant = ? WHERE id = ?')
            ->execute([$fullName, strtoupper(trim($_POST['pan_number'] ?? '')), $canOwner, $canTenant, $uid]);
        $pdo->prepare('UPDATE user_profiles SET profile_photo = ?, district = ?, locality = ?, address = ?, pincode = ?, occupation = ?, bio = ? WHERE user_id = ?')
            ->execute([$photoPath, $district, $locality, $address, $pincode, $occupation, $bio, $uid]);
        flash_set('success', 'Profile updated successfully.');
        redirect('auth/profile.php');
    }

    if ($action === 'change_password') {
        $curr = $_POST['current_password'] ?? '';
        $newPw = $_POST['new_password'] ?? '';
        $conf = $_POST['confirm_password'] ?? '';
        if (!password_verify($curr, $user['password_hash'])) {
            flash_set('danger', 'Current password is incorrect.');
        } elseif (strlen($newPw) < 8 || $newPw !== $conf) {
            flash_set('danger', 'New passwords must match and be at least 8 characters.');
        } else {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($newPw, PASSWORD_DEFAULT), $uid]);
            flash_set('success', 'Password changed successfully.');
        }
        redirect('auth/profile.php');
    }

    if ($action === 'verify_contact') {
        $pdo->prepare('UPDATE users SET is_verified_email = 1, is_verified_mobile = 1 WHERE id = ?')->execute([$uid]);
        flash_set('success', 'Email and mobile verified for your account.');
        redirect('auth/profile.php');
    }

    if ($action === 'revoke_session') {
        $sid = (int)($_POST['session_row_id'] ?? 0);
        $pdo->prepare('UPDATE user_sessions SET is_revoked = 1 WHERE id = ? AND user_id = ?')->execute([$sid, $uid]);
        flash_set('info', 'Session revoked.');
        redirect('auth/profile.php');
    }

    if ($action === 'request_deletion') {
        $pdo->prepare("UPDATE users SET status = 'deletion_requested' WHERE id = ?")->execute([$uid]);
        log_audit($pdo, $uid, 'account_deletion_requested', 'user', $uid, 'User requested account deletion');
        flash_set('warning', 'Account deletion request submitted to administrator.');
        redirect('auth/profile.php');
    }
}

$profile = $pdo->prepare('SELECT * FROM user_profiles WHERE user_id = ?');
$profile->execute([$uid]);
$prof = $profile->fetch() ?: [];

$sessions = $pdo->prepare('SELECT * FROM user_sessions WHERE user_id = ? AND is_revoked = 0 ORDER BY last_activity DESC LIMIT 10');
$sessions->execute([$uid]);
$activeSessions = $sessions->fetchAll();

$logins = $pdo->prepare('SELECT * FROM login_history WHERE user_id = ? ORDER BY created_at DESC LIMIT 10');
$logins->execute([$uid]);
$loginHist = $logins->fetchAll();

$dashSection = match ($user['role']) {
    'admin' => 'admin',
    'service_provider' => 'service_provider',
    default => user_can_act_as($user, 'owner') ? 'owner' : 'tenant',
};
$activeMenu = 'profile';
$pageTitle = 'Profile & Security – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Profile &amp; Account Security</h2>

    <div class="grid grid-2">
      <div class="card">
        <h3 style="margin-top:0;">Personal Details &amp; Dual-Role Settings</h3>
        <form method="POST" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update_profile">
          <div style="display:flex;align-items:center;gap:14px;margin-bottom:16px;">
            <img src="<?= property_image_url($prof['profile_photo'] ?? '') ?>" alt="Profile" style="width:68px;height:68px;border-radius:50%;object-fit:cover;border:2px solid var(--border);">
            <div>
              <input type="file" name="profile_photo" accept="image/*">
              <div style="font-size:0.78rem;color:var(--text-muted);margin-top:4px;">
                Badges:
                <?= (int)$user['is_verified_email'] ? '<span class="badge badge-success">Email Verified</span>' : '<span class="badge badge-warning">Email Unverified</span>' ?>
                <?= (int)$user['is_verified_mobile'] ? '<span class="badge badge-success">Mobile Verified</span>' : '<span class="badge badge-warning">Mobile Unverified</span>' ?>
              </div>
            </div>
          </div>
          <div class="grid grid-2">
            <div class="form-group">
              <label class="form-label">Full Name</label>
              <input type="text" name="full_name" class="form-control" value="<?= e($user['full_name']) ?>" required>
            </div>
            <div class="form-group">
              <label class="form-label">PAN Number (for HRA Receipts)</label>
              <input type="text" name="pan_number" class="form-control" maxlength="10" placeholder="ABCDE1234F" value="<?= e($user['pan_number'] ?? '') ?>">
            </div>
          </div>
          <div class="grid grid-2">
            <div class="form-group">
              <label class="form-label">District</label>
              <select name="district" class="form-control">
                <option value="">Select District</option>
                <?php foreach (KERALA_DISTRICTS as $d): ?>
                  <option value="<?= e($d) ?>" <?= ($prof['district']??'')===$d?'selected':'' ?>><?= e($d) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Locality</label>
              <input type="text" name="locality" class="form-control" value="<?= e($prof['locality'] ?? '') ?>">
            </div>
          </div>
          <div class="grid grid-2">
            <div class="form-group">
              <label class="form-label">Occupation</label>
              <input type="text" name="occupation" class="form-control" value="<?= e($prof['occupation'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label class="form-label">PIN Code</label>
              <input type="text" name="pincode" class="form-control" value="<?= e($prof['pincode'] ?? '') ?>">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Address</label>
            <textarea name="address" class="form-control" rows="2"><?= e($prof['address'] ?? '') ?></textarea>
          </div>
          <div class="form-group">
            <label class="form-label">Bio</label>
            <textarea name="bio" class="form-control" rows="2"><?= e($prof['bio'] ?? '') ?></textarea>
          </div>
          <?php if (!in_array($user['role'], ['admin', 'service_provider'], true)): ?>
            <div class="form-group" style="display:flex;gap:18px;">
              <label><input type="checkbox" name="can_be_owner" <?= (int)$user['can_be_owner']?'checked':'' ?>> Enable Property Owner Role</label>
              <label><input type="checkbox" name="can_be_tenant" <?= (int)$user['can_be_tenant']?'checked':'' ?>> Enable Tenant Role</label>
            </div>
          <?php endif; ?>
          <button type="submit" class="btn btn-primary">Save Profile</button>
        </form>

        <?php if (!(int)$user['is_verified_email'] || !(int)$user['is_verified_mobile']): ?>
          <form method="POST" style="margin-top:12px;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="verify_contact">
            <button type="submit" class="btn btn-accent btn-sm">Verify Email &amp; Mobile Now</button>
          </form>
        <?php endif; ?>
      </div>

      <div>
        <div class="card" style="margin-bottom:22px;">
          <h3 style="margin-top:0;">Change Password</h3>
          <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="change_password">
            <div class="form-group">
              <label class="form-label">Current Password</label>
              <input type="password" name="current_password" class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label">New Password</label>
              <input type="password" name="new_password" class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label">Confirm New Password</label>
              <input type="password" name="confirm_password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary">Update Password</button>
          </form>
        </div>

        <div class="card" style="margin-bottom:22px;">
          <h3 style="margin-top:0;">Active Sessions</h3>
          <div class="table-wrap">
            <table class="data-table">
              <thead><tr><th>IP</th><th>Last Active</th><th>Action</th></tr></thead>
              <tbody>
                <?php foreach ($activeSessions as $s): ?>
                  <tr>
                    <td><?= e($s['ip_address']) ?><?= $s['session_id'] === session_id() ? ' <span class="badge badge-success">Current</span>' : '' ?></td>
                    <td><?= e($s['last_activity']) ?></td>
                    <td>
                      <form method="POST" style="display:inline;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="revoke_session">
                        <input type="hidden" name="session_row_id" value="<?= (int)$s['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Revoke</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="card">
          <h3 style="margin-top:0;">Account Deletion</h3>
          <p style="font-size:0.86rem;color:var(--text-muted);">Need to close your account? Submit a deletion request for admin review.</p>
          <form method="POST" onsubmit="return confirm('Submit account deletion request?');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="request_deletion">
            <button type="submit" class="btn btn-outline btn-sm" style="color:var(--danger);border-color:var(--danger);">Request Account Deletion</button>
          </form>
        </div>
      </div>
    </div>

    <div class="card" style="margin-top:22px;">
      <h3 style="margin-top:0;">Recent Login History</h3>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Date &amp; Time</th><th>IP Address</th><th>Status</th><th>Browser</th></tr></thead>
          <tbody>
            <?php foreach ($loginHist as $lh): ?>
              <tr>
                <td><?= e($lh['created_at']) ?></td>
                <td><?= e($lh['ip_address']) ?></td>
                <td><span class="badge badge-<?= $lh['status']==='success'?'success':'danger' ?>"><?= e($lh['status']) ?></span></td>
                <td style="max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= e($lh['user_agent']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

