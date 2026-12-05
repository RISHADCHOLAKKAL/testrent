<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('tenant');
$pdo = getDB();
$uid = (int)$user['id'];
$pid = (int)($_GET['property_id'] ?? 0);

$pStmt = $pdo->prepare('SELECT * FROM properties WHERE id = ? LIMIT 1');
$pStmt->execute([$pid]);
$prop = $pStmt->fetch();
if (!$prop) {
    flash_set('danger', 'Property not found.');
    redirect('public/browse.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $emp = trim($_POST['employment_info'] ?? '');
    $income = (float)($_POST['monthly_income'] ?? 0);
    $occ = max(1, (int)($_POST['occupants_count'] ?? 1));
    $fam = trim($_POST['family_or_roommate_details'] ?? '');
    $moveIn = $_POST['expected_move_in_date'] ?? date('Y-m-d');
    $msg = trim($_POST['message_to_owner'] ?? '');

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];
    $idDocPath = null;
    if (!empty($_FILES['id_document']['name'])) {
        $up = upload_file($_FILES['id_document'], 'documents', $allowed, 5242880);
        if ($up['ok']) $idDocPath = $up['path'];
    }
    $supPath = null;
    if (!empty($_FILES['supporting_doc']['name'])) {
        $up2 = upload_file($_FILES['supporting_doc'], 'documents', $allowed, 5242880);
        if ($up2['ok']) $supPath = $up2['path'];
    }

    $pdo->prepare('
        INSERT INTO rental_applications (property_id, tenant_id, employment_info, monthly_income, occupants_count, family_or_roommate_details, expected_move_in_date, id_document_path, supporting_doc_path, message_to_owner)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ')->execute([$pid, $uid, $emp, $income, $occ, $fam, $moveIn, $idDocPath, $supPath, $msg]);

    add_notification($pdo, (int)$prop['owner_id'], 'application', 'New Rental Application', $user['full_name'] . ' applied for ' . $prop['title'], 'owner/applications.php');
    flash_set('success', 'Rental application submitted!');
    redirect('tenant/applications.php');
}

$dashSection = 'tenant';
$activeMenu = 'applications';
$pageTitle = 'Apply for Rental – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Apply for: <?= e($prop['title']) ?></h2>
    <p style="color:var(--text-muted);"><?= e($prop['locality']) ?>, <?= e($prop['district']) ?> &bull; Rent: <?= format_inr($prop['monthly_rent']) ?>/mo &bull; Advance: <?= format_inr($prop['advance_amount']) ?></p>
    <form method="POST" enctype="multipart/form-data" class="card" style="max-width:720px;">
      <?= csrf_field() ?>
      <div class="grid grid-2">
        <div class="form-group"><label class="form-label">Employment / Student Info *</label><input type="text" name="employment_info" class="form-control" required placeholder="e.g. Software Engineer at Infopark"></div>
        <div class="form-group"><label class="form-label">Monthly Income (₹)</label><input type="number" name="monthly_income" class="form-control"></div>
        <div class="form-group"><label class="form-label">Number of Occupants *</label><input type="number" name="occupants_count" class="form-control" value="1" min="1" required></div>
        <div class="form-group"><label class="form-label">Expected Move-in Date *</label><input type="date" name="expected_move_in_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
      </div>
      <div class="form-group"><label class="form-label">Family or Roommate Details</label><textarea name="family_or_roommate_details" class="form-control" rows="2"></textarea></div>
      <div class="grid grid-2">
        <div class="form-group"><label class="form-label">ID Proof (PDF/JPG/PNG)</label><input type="file" name="id_document" class="form-control"></div>
        <div class="form-group"><label class="form-label">Supporting Document (Salary/Offer Letter)</label><input type="file" name="supporting_doc" class="form-control"></div>
      </div>
      <div class="form-group"><label class="form-label">Message to Owner</label><textarea name="message_to_owner" class="form-control" rows="3"></textarea></div>
      <button type="submit" class="btn btn-primary">Submit Application</button>
    </form>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

