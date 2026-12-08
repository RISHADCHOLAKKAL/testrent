<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('tenant');
$pdo = getDB();
$uid = (int)$user['id'];
$pid = (int)($_GET['property_id'] ?? 0);
$visitId = (int)($_GET['visit_id'] ?? 0);

$pStmt = $pdo->prepare('SELECT p.*, u.full_name AS owner_name FROM properties p JOIN users u ON u.id = p.owner_id WHERE p.id = ? LIMIT 1');
$pStmt->execute([$pid]);
$prop = $pStmt->fetch();
if (!$prop) {
    flash_set('danger', 'Property not found.');
    redirect('public/browse.php');
}

// Require an approved visit for this property
$vStmt = $pdo->prepare("SELECT * FROM property_visits WHERE property_id = ? AND tenant_id = ? AND status = 'approved' ORDER BY id DESC LIMIT 1");
$vStmt->execute([$pid, $uid]);
$approvedVisit = $vStmt->fetch();

if (!$approvedVisit) {
    flash_set('warning', 'Only approved property visits provide the Apply for Rental option. Please wait for owner visit approval.');
    redirect('tenant/visits.php');
}
$visitId = (int)$approvedVisit['id'];

// Prevent duplicate pending or approved applications
$dupApp = $pdo->prepare("SELECT id, status FROM rental_applications WHERE property_id = ? AND tenant_id = ? AND status IN ('pending', 'approved') LIMIT 1");
$dupApp->execute([$pid, $uid]);
if ($ex = $dupApp->fetch()) {
    flash_set('info', 'You already have an active (' . $ex['status'] . ') application for this property.');
    redirect('tenant/applications.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $emp = trim($_POST['employment_info'] ?? '');
    $income = (float)($_POST['monthly_income'] ?? 0);
    $occ = max(1, (int)($_POST['occupants_count'] ?? 1));
    $fam = trim($_POST['family_or_roommate_details'] ?? '');
    $moveIn = $_POST['expected_move_in_date'] ?? date('Y-m-d');
    $duration = max(1, (int)($_POST['rental_duration_months'] ?? 11));
    $msg = trim($_POST['message_to_owner'] ?? '');
    $addInfo = trim($_POST['additional_info'] ?? '');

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
        INSERT INTO rental_applications (property_id, tenant_id, visit_id, employment_info, monthly_income, occupants_count, family_or_roommate_details, expected_move_in_date, rental_duration_months, id_document_path, supporting_doc_path, message_to_owner, additional_info)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ')->execute([$pid, $uid, $visitId, $emp, $income, $occ, $fam, $moveIn, $duration, $idDocPath, $supPath, $msg, $addInfo]);

    add_notification($pdo, (int)$prop['owner_id'], 'application', 'New Rental Application', $user['full_name'] . ' applied for ' . $prop['title'] . ' (Visit #' . $visitId . ')', 'owner/applications.php');
    add_notification($pdo, $uid, 'application', 'Application Submitted', 'Your rental application for ' . $prop['title'] . ' was sent to ' . $prop['owner_name'], 'tenant/applications.php');
    flash_set('success', 'Rental application submitted successfully!');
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
    <h2 style="margin-top:0;">Apply for Rental: <?= e($prop['title']) ?></h2>
    <div class="code-box-soft" style="margin-bottom:18px;font-size:0.9rem;">
      <strong>Property:</strong> <?= e($prop['locality']) ?>, <?= e($prop['district']) ?> &bull;
      <strong>Owner:</strong> <?= e($prop['owner_name']) ?> &bull;
      <strong>Tenant:</strong> <?= e($user['full_name']) ?> &bull;
      <strong>Rent:</strong> <?= format_inr($prop['monthly_rent']) ?>/mo &bull;
      <span class="badge badge-success">Approved Visit #<?= $visitId ?></span>
    </div>

    <form method="POST" enctype="multipart/form-data" class="card" style="max-width:760px;">
      <?= csrf_field() ?>
      <div class="grid grid-2">
        <div class="form-group"><label class="form-label">Occupation / Employment Details *</label><input type="text" name="employment_info" class="form-control" required placeholder="e.g. Software Engineer at Infopark"></div>
        <div class="form-group"><label class="form-label">Monthly Income (₹) *</label><input type="number" name="monthly_income" class="form-control" required min="1000"></div>
        <div class="form-group"><label class="form-label">Rental Duration (Months) *</label><input type="number" name="rental_duration_months" class="form-control" value="11" min="1" max="60" required></div>
        <div class="form-group"><label class="form-label">Expected Move-in Date *</label><input type="date" name="expected_move_in_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
        <div class="form-group"><label class="form-label">Number of Occupants *</label><input type="number" name="occupants_count" class="form-control" value="1" min="1" required></div>
      </div>
      <div class="form-group"><label class="form-label">Family or Roommate Details *</label><textarea name="family_or_roommate_details" class="form-control" rows="2" required></textarea></div>
      <div class="grid grid-2">
        <div class="form-group"><label class="form-label">ID Proof (PDF/JPG/PNG) *</label><input type="file" name="id_document" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Supporting Document (Salary Slip / Offer Letter)</label><input type="file" name="supporting_doc" class="form-control"></div>
      </div>
      <div class="form-group"><label class="form-label">Additional Information</label><textarea name="additional_info" class="form-control" rows="2" placeholder="Any pets, parking needs, or special requests..."></textarea></div>
      <div class="form-group"><label class="form-label">Message to Owner</label><textarea name="message_to_owner" class="form-control" rows="2"></textarea></div>
      <button type="submit" class="btn btn-primary">Submit Rental Application</button>
    </form>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
