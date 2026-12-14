<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('owner');
$pdo = getDB();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    $agrId = (int)($_POST['agreement_id'] ?? 0);

    $chk = $pdo->prepare('SELECT * FROM rental_agreements WHERE id = ? AND owner_id = ? LIMIT 1');
    $chk->execute([$agrId, $uid]);
    $agr = $chk->fetch();

    if ($agr) {
        if ($action === 'upload_doc' && !empty($_FILES['doc_file']['name'])) {
            $up = upload_file($_FILES['doc_file'], 'documents', ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'], 5242880);
            if ($up['ok']) {
                $pdo->prepare("INSERT INTO media_documents (entity_type, entity_id, uploaded_by, doc_type, title, file_path) VALUES ('agreement', ?, ?, ?, ?, ?)")
                    ->execute([$agrId, $uid, $_POST['document_type'] ?? 'signed_agreement', trim($_POST['doc_title'] ?? 'Agreement Document'), $up['path']]);
                flash_set('success', 'Document uploaded to Digital Vault.');
            } else {
                flash_set('danger', $up['error']);
                redirect('public/rental_flow.php?portal=owner#sec-agreements');
            }
        } elseif ($action === 'renew') {
            $newEnd = date('Y-m-d', strtotime($agr['end_date'] . ' +11 months'));
            $pdo->prepare("UPDATE rental_agreements SET end_date = ?, status = 'active' WHERE id = ?")->execute([$newEnd, $agrId]);
            flash_set('success', 'Agreement renewed until ' . $newEnd);
        } elseif ($action === 'confirm_move_out') {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE rental_agreements SET status = 'expired', move_out_date = CURDATE() WHERE id = ?")->execute([$agrId]);
            $pdo->prepare("UPDATE properties SET lifecycle_status = 'AVAILABLE', expected_vacancy_date = NULL WHERE id = ?")->execute([$agr['property_id']]);
            $pdo->prepare("INSERT INTO property_history_logs (property_id, event_type, actor_id, old_value, new_value, reason, effective_at) VALUES (?, 'status_change', ?, 'NOTICE_PERIOD', 'AVAILABLE', 'Owner confirmed tenant move-out', NOW())")->execute([$agr['property_id'], $uid]);
            $pdo->commit();
            flash_set('success', 'Move-out confirmed. Property is now AVAILABLE again!');
        }
    }
    $defaultReturn = ($action === 'upload_doc') ? 'public/rental_flow.php?portal=owner&tab=sec-rent#sec-rent' : 'public/rental_flow.php?portal=owner#sec-agreements';
    $returnTo = (!empty($_POST['return_to']) && str_starts_with($_POST['return_to'], 'public/rental_flow.php')) ? $_POST['return_to'] : $defaultReturn;
    redirect($returnTo);
}

redirect('public/rental_flow.php?portal=owner#sec-agreements');

$agreements = $pdo->prepare('SELECT ra.*, p.title AS property_title, u.full_name AS tenant_name FROM rental_agreements ra JOIN properties p ON p.id = ra.property_id JOIN users u ON u.id = ra.tenant_id WHERE ra.owner_id = ? ORDER BY ra.created_at DESC');
$agreements->execute([$uid]);
$list = $agreements->fetchAll();

$dashSection = 'owner';
$activeMenu = 'agreements';
$pageTitle = 'Agreements & Document Vault – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">2. Rental Agreements &amp; Digital Document Vault</h2>
    <?php $flowStep = 3; $flowRole = 'owner'; require ROOT_PATH . '/includes/rental_flow_stepper.php'; ?>
    <p style="color:var(--text-muted);font-size:0.88rem;">Note: Generated agreement records are for structured tracking and do not constitute legally executed e-signatures unless a valid signing mechanism is used.</p>

    <?php foreach ($list as $a):
      $docs = $pdo->prepare("SELECT id, entity_id AS agreement_id, uploaded_by, doc_type AS document_type, title, file_path, created_at FROM media_documents WHERE entity_type = 'agreement' AND entity_id = ? ORDER BY created_at DESC");
      $docs->execute([$a['id']]);
      $docRows = $docs->fetchAll();
    ?>
      <div class="card" style="margin-bottom:18px;">
        <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;">
          <div>
            <strong><?= e($a['agreement_code']) ?></strong> &bull; <?= e($a['property_title']) ?>
            <div style="font-size:0.86rem;color:var(--text-muted);">Tenant: <?= e($a['tenant_name']) ?> | Rent: <?= format_inr($a['monthly_rent']) ?> | <?= e($a['start_date']) ?> to <?= e($a['end_date']) ?></div>
          </div>
          <span class="badge badge-info"><?= e($a['status']) ?></span>
        </div>

        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px;">
          <a href="<?= BASE_URL ?>/public/final_quality_check.php?agreement_id=<?= (int)$a['id'] ?>" class="btn btn-accent btn-sm"><i class="fas fa-clipboard-check"></i> Final Quality Check</a>
          <a href="<?= BASE_URL ?>/public/agreement_esign.php?id=<?= (int)$a['id'] ?>" class="btn btn-primary btn-sm"><i class="fas fa-pen-nib"></i> E-Sign &amp; View PDF</a>
          <a href="<?= BASE_URL ?>/owner/police_verification.php?agreement_id=<?= (int)$a['id'] ?>" class="btn btn-outline btn-sm"><i class="fas fa-shield-alt"></i> Police Form</a>
          <form method="POST" style="margin:0;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="renew">
            <input type="hidden" name="agreement_id" value="<?= (int)$a['id'] ?>">
            <button type="submit" class="btn btn-outline btn-sm">Renew +11 Months</button>
          </form>
          <?php if ($a['status'] === 'notice_period'): ?>
            <form method="POST" style="margin:0;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="confirm_move_out">
              <input type="hidden" name="agreement_id" value="<?= (int)$a['id'] ?>">
              <button type="submit" class="btn btn-success btn-sm">Confirm Move-Out &amp; Make Available</button>
            </form>
          <?php endif; ?>
        </div>

        <form method="POST" enctype="multipart/form-data" style="margin-top:14px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="upload_doc">
          <input type="hidden" name="agreement_id" value="<?= (int)$a['id'] ?>">
          <select name="document_type" class="form-control" style="width:auto;font-size:0.82rem;">
            <option value="signed_agreement">Signed Agreement</option>
            <option value="property_doc">Property Document</option>
            <option value="other">Other</option>
          </select>
          <input type="text" name="doc_title" class="form-control" placeholder="Document Title" style="width:180px;font-size:0.82rem;" required>
          <input type="file" name="doc_file" required style="font-size:0.82rem;">
          <button type="submit" class="btn btn-primary btn-sm">Upload to Vault</button>
        </form>

        <?php if ($docRows): ?>
          <div style="margin-top:10px;font-size:0.84rem;">
            <strong>Vault Documents:</strong>
            <?php foreach ($docRows as $d): ?>
              <a href="<?= BASE_URL . '/' . e($d['file_path']) ?>" target="_blank" style="margin-right:12px;"><i class="fas fa-file-pdf"></i> <?= e($d['title']) ?></a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

