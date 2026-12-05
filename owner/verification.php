<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('owner');
$pdo = getDB();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $idType = $_POST['id_type'] ?? 'aadhaar';
    $idNum = trim($_POST['id_number'] ?? '');
    $masked = str_repeat('X', max(0, strlen($idNum) - 4)) . substr($idNum, -4);

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];
    $docUp = upload_file($_FILES['id_document'] ?? [], 'documents', $allowed, 5242880);
    if (!$docUp['ok']) {
        flash_set('danger', $docUp['error']);
        redirect('owner/verification.php');
    }
    $ownPath = null;
    if (!empty($_FILES['ownership_proof']['name'])) {
        $ownUp = upload_file($_FILES['ownership_proof'], 'documents', $allowed, 5242880);
        if ($ownUp['ok']) $ownPath = $ownUp['path'];
    }

    $pdo->prepare('INSERT INTO owner_verifications (user_id, id_type, id_number_masked, document_path, ownership_proof_path) VALUES (?, ?, ?, ?, ?)')
        ->execute([$uid, $idType, $masked, $docUp['path'], $ownPath]);
    flash_set('success', 'Verification documents submitted for admin review.');
    redirect('owner/verification.php');
}

$reqs = $pdo->prepare('SELECT * FROM owner_verifications WHERE user_id = ? ORDER BY created_at DESC');
$reqs->execute([$uid]);
$list = $reqs->fetchAll();

$dashSection = 'owner';
$activeMenu = 'verification';
$pageTitle = 'Owner Verification – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Owner Identity Verification</h2>
    <div class="grid grid-2">
      <div class="card">
        <h3 style="margin-top:0;">Submit Verification Documents</h3>
        <form method="POST" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <div class="form-group">
            <label class="form-label">ID Type</label>
            <select name="id_type" class="form-control">
              <option value="aadhaar">Aadhaar Card</option>
              <option value="pan">PAN Card</option>
              <option value="passport">Passport</option>
              <option value="driving_license">Driving License</option>
            </select>
          </div>
          <div class="form-group"><label class="form-label">ID Number (stored masked)</label><input type="text" name="id_number" class="form-control" required></div>
          <div class="form-group"><label class="form-label">Government ID Document (PDF/JPG/PNG)</label><input type="file" name="id_document" class="form-control" required></div>
          <div class="form-group"><label class="form-label">Property Tax / Ownership Proof (Optional)</label><input type="file" name="ownership_proof" class="form-control"></div>
          <button type="submit" class="btn btn-primary">Submit for Review</button>
        </form>
      </div>
      <div class="card">
        <h3 style="margin-top:0;">Verification History</h3>
        <?php foreach ($list as $r): ?>
          <div style="padding:10px 0;border-bottom:1px solid var(--border);">
            <strong><?= strtoupper(e($r['id_type'])) ?></strong> (<?= e($r['id_number_masked']) ?>)
            <span class="badge badge-<?= $r['status']==='approved'?'success':($r['status']==='rejected'?'danger':'warning') ?>"><?= e($r['status']) ?></span>
            <div style="font-size:0.82rem;color:var(--text-muted);"><?= e($r['created_at']) ?> <?= $r['admin_notes'] ? '— ' . e($r['admin_notes']) : '' ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

