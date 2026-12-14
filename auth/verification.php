<?php
require_once __DIR__ . '/../config/config.php';
$user = require_login();
$pdo = getDB();
$uid = (int)$user['id'];

$isOwner = user_can_act_as($user, 'owner');
$docRole = $isOwner ? 'owner' : 'tenant';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $idType = $_POST['id_type'] ?? 'aadhaar';
    $idNum = preg_replace('/\s+/', '', trim($_POST['id_number'] ?? ''));
    if (strlen($idNum) < 4) {
        $errors[] = 'Please enter a valid ID number.';
    }
    $masked = str_repeat('X', max(0, strlen($idNum) - 4)) . substr($idNum, -4);

    $allowed = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
    $secDir = ROOT_PATH . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'verifications';
    if (!is_dir($secDir)) mkdir($secDir, 0755, true);

    $saveSecure = function (array $file) use ($allowed, $secDir): array {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Please upload a valid document file.'];
        }
        if (($file['size'] ?? 0) > 5242880) {
            return ['ok' => false, 'error' => 'Document exceeds 5 MB limit.'];
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!isset($allowed[$mime])) {
            return ['ok' => false, 'error' => 'Only PDF, JPG, and PNG files are allowed.'];
        }
        $fname = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        if (!move_uploaded_file($file['tmp_name'], $secDir . DIRECTORY_SEPARATOR . $fname)) {
            return ['ok' => false, 'error' => 'Failed to store document securely.'];
        }
        return ['ok' => true, 'path' => 'storage/verifications/' . $fname];
    };

    $idUp = $saveSecure($_FILES['id_document'] ?? []);
    if (!$idUp['ok']) $errors[] = $idUp['error'];

    $ownPath = null;
    if (!empty($_FILES['ownership_doc']['name'])) {
        $ownUp = $saveSecure($_FILES['ownership_doc']);
        if ($ownUp['ok']) $ownPath = $ownUp['path'];
        else $errors[] = $ownUp['error'];
    } elseif ($isOwner) {
        $errors[] = 'Owners must also upload a property ownership or authorization document.';
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        $pdo->prepare("INSERT INTO moderation_requests (request_type, user_id, user_role, category, reference_text, primary_doc_path, secondary_doc_path, status) VALUES ('kyc', ?, ?, ?, ?, ?, ?, 'pending')")
            ->execute([$uid, $docRole, $idType, $masked, $idUp['path'], $ownPath]);
        $pdo->prepare("UPDATE users SET verification_status = 'pending' WHERE id = ?")->execute([$uid]);

        $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($admins as $aid) {
            add_notification($pdo, (int)$aid, 'verification', 'New Document Verification', $user['full_name'] . ' (' . $docRole . ') submitted ID documents for verification.', 'admin/verifications.php');
        }
        $pdo->commit();
        flash_set('success', 'Documents securely uploaded and submitted for Admin verification.');
        redirect('auth/verification.php');
    }
}

$histStmt = $pdo->prepare("SELECT id, user_id, user_role, category AS id_type, reference_text AS id_number_masked, primary_doc_path AS id_document_path, secondary_doc_path AS ownership_doc_path, status, admin_notes AS rejection_reason, reviewed_by, reviewed_at, created_at FROM moderation_requests WHERE request_type = 'kyc' AND user_id = ? ORDER BY created_at DESC");
$histStmt->execute([$uid]);
$history = $histStmt->fetchAll();

$vStatus = $user['verification_status'] ?? ((int)$user['is_verified_owner'] ? 'verified' : 'not_submitted');
$dashSection = match ($user['role']) {
    'admin' => 'admin',
    'service_provider' => 'service_provider',
    default => $isOwner ? 'owner' : 'tenant',
};
$activeMenu = 'verification';
$pageTitle = 'Identity Document Verification – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <div class="page-banner">
      <div>
        <span class="badge" style="background:rgba(255,255,255,0.16);color:#fff;margin-bottom:8px;"><i class="fas fa-shield-alt"></i> Encrypted Document Vault</span>
        <h2 style="margin:0;">Identity &amp; Document Verification</h2>
        <p>Keep your government ID verified for instant owner trust badges and paperless rental agreements.</p>
      </div>
      <span class="badge badge-<?= $vStatus==='verified'?'success':($vStatus==='rejected'?'danger':($vStatus==='pending'?'warning':'secondary')) ?>" style="font-size:0.82rem;padding:8px 16px;">
        Status: <?= strtoupper(str_replace('_', ' ', e($vStatus))) ?>
      </span>
    </div>

    <?php if ($errors): ?>
      <div class="alert alert-danger"><div><?php foreach ($errors as $er) echo '<div>• ' . e($er) . '</div>'; ?></div></div>
    <?php endif; ?>

    <div class="grid grid-2">
      <div class="card">
        <h3 style="margin-top:0;">Submit Verification Documents</h3>
        <p style="font-size:0.86rem;color:var(--text-muted);">Documents are stored outside public folders and accessed only by authorized Admins. Complete Aadhaar numbers are never stored or exposed.</p>
        <form method="POST" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <div class="form-group">
            <label class="form-label">Government ID Type *</label>
            <select name="id_type" class="form-control" required>
              <option value="aadhaar">Aadhaar Card</option>
              <option value="voter_id">Voter ID</option>
              <option value="passport">Passport</option>
              <option value="driving_license">Driving Licence</option>
              <option value="other">Other Govt ID</option>
            </select>
          </div>
          <div class="form-group"><label class="form-label">ID Number (stored masked as XXXX1234) *</label><input type="text" name="id_number" class="form-control" required></div>
          <div class="form-group"><label class="form-label">Upload ID Proof (PDF / JPG / PNG, max 5MB) *</label><input type="file" name="id_document" accept=".pdf,.jpg,.jpeg,.png" class="form-control" required></div>
          <?php if ($isOwner): ?>
            <div class="form-group"><label class="form-label">Property Ownership / Tax Receipt / Authorization Doc *</label><input type="file" name="ownership_doc" accept=".pdf,.jpg,.jpeg,.png" class="form-control" required></div>
          <?php endif; ?>
          <button type="submit" class="btn btn-primary">Submit Documents Securely</button>
        </form>
      </div>

      <div class="card">
        <h3 style="margin-top:0;">Verification History</h3>
        <?php if (!$history): ?>
          <p style="color:var(--text-muted);">No documents submitted yet.</p>
        <?php else: ?>
          <?php foreach ($history as $h): ?>
            <div style="padding:12px 0;border-bottom:1px solid var(--border);">
              <div style="display:flex;justify-content:space-between;">
                <strong><?= strtoupper(e($h['id_type'])) ?> (<?= e($h['id_number_masked']) ?>)</strong>
                <span class="badge badge-<?= $h['status']==='verified'?'success':($h['status']==='rejected'?'danger':'warning') ?>"><?= e($h['status']) ?></span>
              </div>
              <div style="font-size:0.82rem;color:var(--text-muted);margin-top:4px;">Submitted: <?= e($h['created_at']) ?></div>
              <?php if ($h['rejection_reason']): ?>
                <div style="font-size:0.84rem;color:var(--danger);margin-top:4px;">Rejection Reason: <?= e($h['rejection_reason']) ?></div>
              <?php endif; ?>
              <div style="margin-top:6px;">
                <a href="<?= BASE_URL ?>/api/secure_doc.php?path=<?= urlencode($h['id_document_path']) ?>" target="_blank" class="btn btn-outline btn-sm">View ID</a>
                <?php if ($h['ownership_doc_path']): ?>
                  <a href="<?= BASE_URL ?>/api/secure_doc.php?path=<?= urlencode($h['ownership_doc_path']) ?>" target="_blank" class="btn btn-outline btn-sm">View Ownership Doc</a>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

