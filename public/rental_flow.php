<?php
require_once __DIR__ . '/../config/config.php';
require_once ROOT_PATH . '/classes/TrustScore.php';
$user = require_login();
$pdo = getDB();
$uid = (int)$user['id'];

$portal = $_GET['portal'] ?? '';
if ($portal === 'owner' && user_can_act_as($user, 'owner')) {
    $isOwner = true;
} elseif ($portal === 'tenant' && user_can_act_as($user, 'tenant')) {
    $isOwner = false;
} else {
    $isOwner = user_can_act_as($user, 'owner') && !str_contains($_SERVER['HTTP_REFERER'] ?? '', '/tenant/');
}

if (!$isOwner && !user_can_act_as($user, 'tenant')) {
    flash_set('danger', 'This section is available for owners and tenants only.');
    redirect('index.php');
}

$dashSection = $isOwner ? 'owner' : 'tenant';
$portalParam = $isOwner ? 'owner' : 'tenant';
$autoMsgDefaultOn = get_system_setting($pdo, 'auto_message_on_property_taken', '1') === '1';

if ($isOwner) {
    // 1. Owner Applications (pending/newest on top)
    $appStmt = $pdo->prepare('SELECT ra.*, p.title AS property_title, p.monthly_rent, p.advance_amount, u.full_name AS tenant_name, u.email AS tenant_email FROM rental_applications ra JOIN properties p ON p.id = ra.property_id JOIN users u ON u.id = ra.tenant_id WHERE p.owner_id = ? ORDER BY ra.created_at DESC, ra.id DESC');
    $appStmt->execute([$uid]);
    $apps = $appStmt->fetchAll();

    // 2. Owner Agreements (active/new on top, past expired/terminated below)
    $agrStmt = $pdo->prepare("SELECT ra.*, p.title AS property_title, u.full_name AS tenant_name FROM rental_agreements ra JOIN properties p ON p.id = ra.property_id JOIN users u ON u.id = ra.tenant_id WHERE ra.owner_id = ? ORDER BY FIELD(ra.status, 'active', 'notice_period', 'renewed', 'expired', 'terminated'), ra.created_at DESC, ra.id DESC");
    $agrStmt->execute([$uid]);
    $agreements = $agrStmt->fetchAll();

    $activeAgrStmt = $pdo->prepare("SELECT ra.*, p.title AS property_title FROM rental_agreements ra JOIN properties p ON p.id = ra.property_id WHERE ra.owner_id = ? AND ra.status IN ('active','notice_period') ORDER BY ra.created_at DESC, ra.id DESC");
    $activeAgrStmt->execute([$uid]);
    $activeAgreements = $activeAgrStmt->fetchAll();

    // 3. Owner Rent Ledger
    $payStmt = $pdo->prepare('
        SELECT rp.*, p.title AS property_title, u.full_name AS tenant_name,
               pr.id AS record_id, pr.transaction_ref, pr.payment_method, pr.status AS rec_status, pr.receipt_path
        FROM rent_payments rp
        JOIN rental_agreements ra ON ra.id = rp.agreement_id
        JOIN properties p ON p.id = rp.property_id
        JOIN users u ON u.id = rp.tenant_id
        LEFT JOIN payment_records pr ON pr.rent_payment_id = rp.id
        WHERE ra.owner_id = ?
        ORDER BY FIELD(rp.billing_month, "ADVANCE") DESC, rp.due_date DESC, rp.id DESC
    ');
    $payStmt->execute([$uid]);
    $payments = $payStmt->fetchAll();

    // 4. Owner Police Verification Data (active/new agreements first)
    $pvStmt = $pdo->prepare("
        SELECT ra.*, p.title AS property_title, p.full_address, p.district, p.locality, p.pincode,
               t.full_name AS tenant_name, t.mobile AS tenant_mobile, t.email AS tenant_email,
               tp.address AS tenant_perm_address, tp.occupation AS tenant_occupation, tp.emergency_contact_name, tp.emergency_contact_phone,
               app.id_document_path, app.family_or_roommate_details
        FROM rental_agreements ra
        JOIN properties p ON p.id = ra.property_id
        JOIN users t ON t.id = ra.tenant_id
        LEFT JOIN user_profiles tp ON tp.user_id = t.id
        LEFT JOIN rental_applications app ON app.id = ra.application_id
        WHERE ra.owner_id = ?
        ORDER BY FIELD(ra.status, 'active', 'notice_period', 'renewed', 'expired', 'terminated'), ra.created_at DESC, ra.id DESC
    ");
    $pvStmt->execute([$uid]);
    $policeAgreements = $pvStmt->fetchAll();
    $selectedPvId = (int)($_GET['agreement_id'] ?? ($policeAgreements[0]['id'] ?? 0));
    $selectedPv = null;
    foreach ($policeAgreements as $pvItem) {
        if ((int)$pvItem['id'] === $selectedPvId) {
            $selectedPv = $pvItem;
            $pdo->prepare('UPDATE rental_agreements SET police_verification_generated_at = NOW() WHERE id = ?')->execute([$selectedPvId]);
            break;
        }
    }
} else {
    // 1. Tenant Applications
    $appStmt = $pdo->prepare('SELECT ra.*, p.title AS property_title, p.monthly_rent, p.district FROM rental_applications ra JOIN properties p ON p.id = ra.property_id WHERE ra.tenant_id = ? ORDER BY ra.created_at DESC, ra.id DESC');
    $appStmt->execute([$uid]);
    $apps = $appStmt->fetchAll();

    // Recently visited properties eligible to apply for
    $eligVisitsStmt = $pdo->prepare("
        SELECT pv.id AS visit_id, pv.property_id, pv.visit_date, pv.time_slot, pv.status AS visit_status,
               p.title AS property_title, p.district, p.locality, p.monthly_rent
        FROM property_visits pv
        JOIN properties p ON p.id = pv.property_id
        WHERE pv.tenant_id = ?
          AND pv.status IN ('approved', 'completed')
          AND p.lifecycle_status IN ('AVAILABLE', 'VISIT_SCHEDULED', 'AVAILABLE_SOON')
          AND NOT EXISTS (
              SELECT 1 FROM rental_agreements ag
              WHERE ag.property_id = p.id
                AND ag.status IN ('active', 'notice_period')
          )
          AND NOT EXISTS (
              SELECT 1 FROM rental_applications ra
              WHERE ra.property_id = pv.property_id
                AND ra.tenant_id = pv.tenant_id
                AND ra.status IN ('pending', 'approved')
          )
          AND pv.id = (
              SELECT MAX(pv2.id) FROM property_visits pv2
              WHERE pv2.property_id = pv.property_id
                AND pv2.tenant_id = pv.tenant_id
                AND pv2.status IN ('approved', 'completed')
          )
        ORDER BY pv.visit_date DESC, pv.id DESC
        LIMIT 5
    ");
    $eligVisitsStmt->execute([$uid]);
    $eligibleVisitedProps = $eligVisitsStmt->fetchAll();

    // 2. Tenant Agreements (active/new on top, past expired/terminated below)
    $agrStmt = $pdo->prepare("SELECT ra.*, p.title AS property_title, u.full_name AS owner_name FROM rental_agreements ra JOIN properties p ON p.id = ra.property_id JOIN users u ON u.id = ra.owner_id WHERE ra.tenant_id = ? ORDER BY FIELD(ra.status, 'active', 'notice_period', 'renewed', 'expired', 'terminated'), ra.created_at DESC, ra.id DESC");
    $agrStmt->execute([$uid]);
    $agreements = $agrStmt->fetchAll();

    // 3. Tenant Rent Ledger
    $payStmt = $pdo->prepare('SELECT rp.*, p.title AS property_title, pr.transaction_ref, pr.gateway_payment_id, pr.receipt_number, pr.status AS rec_status FROM rent_payments rp JOIN properties p ON p.id = rp.property_id LEFT JOIN payment_records pr ON pr.rent_payment_id = rp.id WHERE rp.tenant_id = ? ORDER BY FIELD(rp.billing_month, "ADVANCE") DESC, rp.due_date DESC, rp.id DESC');
    $payStmt->execute([$uid]);
    $payments = $payStmt->fetchAll();
}

$currentAgreements = [];
$pastAgreements = [];
foreach ($agreements as $agrRow) {
    if (in_array($agrRow['status'], ['expired', 'terminated'], true)) {
        $pastAgreements[] = $agrRow;
    } else {
        $currentAgreements[] = $agrRow;
    }
}

$renderAgreementCard = function (array $a, bool $isPast = false) use ($pdo, $isOwner): void {
    $ownerSigned = !empty($a['owner_signature_data']);
    $tenantSigned = !empty($a['tenant_signature_data']);
    $statusBadge = match ($a['status']) {
        'active' => 'success',
        'notice_period' => 'warning',
        'expired', 'terminated' => 'secondary',
        default => 'info',
    };
    $docRows = [];
    if ($isOwner) {
        $docs = $pdo->prepare('SELECT * FROM agreement_documents WHERE agreement_id = ? ORDER BY created_at DESC');
        $docs->execute([$a['id']]);
        $docRows = $docs->fetchAll();
    }
    ?>
    <div class="card" style="margin-bottom:16px;<?= $isPast ? 'opacity:0.9;' : 'border-left:4px solid var(--primary);' ?>">
      <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;">
        <div>
          <strong><?= e($a['agreement_code']) ?></strong> &bull; <?= e($a['property_title']) ?>
          <?php if (!$isPast): ?><span class="badge badge-primary" style="margin-left:4px;">Current</span><?php endif; ?>
          <div style="font-size:0.86rem;color:var(--text-muted);">
            <?= $isOwner ? 'Tenant: ' . e($a['tenant_name']) : 'Owner: ' . e($a['owner_name']) ?>
            | Rent: <?= format_inr($a['monthly_rent']) ?>
            <?= !$isOwner ? ' | Advance: ' . format_inr($a['advance_amount']) : '' ?>
            | <?= e($a['start_date']) ?> to <?= e($a['end_date']) ?>
          </div>
          <div style="font-size:0.78rem;margin-top:4px;display:flex;gap:8px;flex-wrap:wrap;">
            <span class="badge badge-<?= $ownerSigned ? 'success' : 'warning' ?>">Owner: <?= $ownerSigned ? 'Signed' : 'Pending' ?></span>
            <span class="badge badge-<?= $tenantSigned ? 'success' : 'warning' ?>">Tenant: <?= $tenantSigned ? 'Signed' : 'Pending' ?></span>
          </div>
        </div>
        <span class="badge badge-<?= $statusBadge ?>"><?= e($a['status']) ?></span>
      </div>

      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px;">
        <a href="<?= BASE_URL ?>/public/final_quality_check.php?agreement_id=<?= (int)$a['id'] ?>" class="btn btn-accent btn-sm">
          <i class="fas fa-clipboard-check"></i> Final Visit &amp; Quality Check
        </a>
        <a href="<?= BASE_URL ?>/public/agreement_esign.php?id=<?= (int)$a['id'] ?>" class="btn btn-primary btn-sm">
          <i class="fas fa-pen-nib"></i> <?= ($ownerSigned && $tenantSigned) || $isPast ? 'View Agreement PDF' : 'E-Sign & View PDF' ?>
        </a>
        <?php if ($isOwner): ?>
          <a href="<?= BASE_URL ?>/public/rental_flow.php?portal=owner&amp;agreement_id=<?= (int)$a['id'] ?>#sec-police" class="btn btn-outline btn-sm">
            <i class="fas fa-shield-alt"></i> Police Form
          </a>
          <?php if (!$isPast): ?>
            <form method="POST" action="<?= BASE_URL ?>/owner/agreements.php" style="margin:0;">
              <?= csrf_field() ?>
              <input type="hidden" name="return_to" value="public/rental_flow.php?portal=owner#sec-agreements">
              <input type="hidden" name="action" value="renew">
              <input type="hidden" name="agreement_id" value="<?= (int)$a['id'] ?>">
              <button type="submit" class="btn btn-outline btn-sm">Renew +11 Months</button>
            </form>
            <?php if ($a['status'] === 'notice_period'): ?>
              <form method="POST" action="<?= BASE_URL ?>/owner/agreements.php" style="margin:0;">
                <?= csrf_field() ?>
                <input type="hidden" name="return_to" value="public/rental_flow.php?portal=owner#sec-agreements">
                <input type="hidden" name="action" value="confirm_move_out">
                <input type="hidden" name="agreement_id" value="<?= (int)$a['id'] ?>">
                <button type="submit" class="btn btn-success btn-sm">Confirm Move-Out &amp; Make Available</button>
              </form>
            <?php endif; ?>
          <?php endif; ?>
        <?php elseif (!$isPast && $a['status'] === 'active'): ?>
          <form method="POST" action="<?= BASE_URL ?>/tenant/agreements.php" style="margin-top:8px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;width:100%;" onsubmit="return confirm('Submit move-out notice?');">
            <?= csrf_field() ?>
            <input type="hidden" name="return_to" value="public/rental_flow.php?portal=tenant#sec-agreements">
            <input type="hidden" name="action" value="submit_notice">
            <input type="hidden" name="agreement_id" value="<?= (int)$a['id'] ?>">
            <label style="font-size:0.84rem;">Expected Move-Out:</label>
            <input type="date" name="expected_move_out_date" class="form-control" style="width:auto;" value="<?= date('Y-m-d', strtotime('+' . (int)$a['notice_period_days'] . ' days')) ?>" required>
            <input type="text" name="notice_reason" class="form-control" placeholder="Reason (optional)" style="width:200px;">
            <button type="submit" class="btn btn-warning btn-sm">Submit Move-Out Notice</button>
          </form>
        <?php endif; ?>
      </div>

      <?php if ($isOwner && !$isPast): ?>
        <form method="POST" action="<?= BASE_URL ?>/owner/agreements.php" enctype="multipart/form-data" style="margin-top:14px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
          <?= csrf_field() ?>
          <input type="hidden" name="return_to" value="public/rental_flow.php?portal=owner&amp;tab=sec-rent#sec-rent">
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
      <?php endif; ?>

      <?php if ($docRows): ?>
        <div style="margin-top:10px;font-size:0.84rem;">
          <strong>Vault Documents:</strong>
          <?php foreach ($docRows as $d): ?>
            <a href="<?= BASE_URL . '/' . e($d['file_path']) ?>" target="_blank" style="margin-right:12px;"><i class="fas fa-file-pdf"></i> <?= e($d['title']) ?></a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
    <?php
};

$latestApp = $apps[0] ?? null;
$latestAgr = $agreements[0] ?? null;
$bothSigned = $latestAgr && !empty($latestAgr['owner_signature_data']) && !empty($latestAgr['tenant_signature_data']);
$flowStep = $bothSigned ? 3 : ($latestAgr ? 2 : 1);
$flowRole = $dashSection;
$activeMenu = 'rental_flow';
$pageTitle = 'Applications & Documentation – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:16px;" class="no-print">
      <h2 style="margin:0;">Applications, Agreements, Rent &amp; Documentation</h2>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <button type="button" class="btn btn-primary btn-sm flow-tab-btn" data-target="all">All Sections</button>
        <button type="button" class="btn btn-outline btn-sm flow-tab-btn" data-target="sec-applications">1. Applications (<?= count($apps) ?>)</button>
        <button type="button" class="btn btn-outline btn-sm flow-tab-btn" data-target="sec-agreements">2. Agreements &amp; E-Sign (<?= count($agreements) ?>)</button>
        <button type="button" class="btn btn-outline btn-sm flow-tab-btn" data-target="sec-rent">3. Advance &amp; Rent (<?= count($payments) ?>)</button>
        <?php if ($isOwner): ?>
          <button type="button" class="btn btn-outline btn-sm flow-tab-btn" data-target="sec-police">4. Police Verification</button>
        <?php endif; ?>
      </div>
    </div>

    <?php require ROOT_PATH . '/includes/rental_flow_stepper.php'; ?>

    <!-- SECTION 1: APPLICATIONS -->
    <section id="sec-applications" class="flow-section" style="margin-bottom:28px;">
      <h3 style="margin:0 0 12px;"><i class="fas fa-file-signature" style="color:var(--primary);"></i> 1. <?= $isOwner ? 'Rental Applications' : 'My Rental Applications' ?></h3>
      <div class="card table-wrap">
        <?php if ($isOwner): ?>
          <table class="data-table">
            <thead><tr><th>Property</th><th>Applicant</th><th>Employment / Income</th><th>Move-in</th><th>Status</th><th>Decision</th></tr></thead>
            <tbody>
              <?php if (!$apps): ?>
                <tr><td colspan="6" style="color:var(--text-muted);">No rental applications received yet.</td></tr>
              <?php else: ?>
                <?php foreach ($apps as $a):
                  $ts = TrustScore::calculate($pdo, (int)$a['tenant_id']);
                ?>
                  <tr>
                    <td><?= e($a['property_title']) ?></td>
                    <td>
                      <strong><?= e($a['tenant_name']) ?></strong>
                      <span class="badge badge-<?= e($ts['badge']) ?>" style="margin-left:4px;">Trust: <?= (int)$ts['score'] ?>/100</span>
                      <br><small><?= (int)$a['occupants_count'] ?> occupant(s)</small>
                    </td>
                    <td>
                      <?= e($a['employment_info']) ?><br><small><?= format_inr($a['monthly_income']) ?>/mo</small>
                      <?php if (!empty($a['additional_info'])): ?>
                        <div class="code-box-soft" style="margin-top:6px;padding:6px 8px;font-size:0.78rem;">
                          <strong>Notes / Reply:</strong> <?= nl2br(e($a['additional_info'])) ?>
                        </div>
                      <?php endif; ?>
                      <?php if (!empty($a['id_document_path']) || !empty($a['supporting_doc_path'])): ?>
                        <div style="margin-top:4px;font-size:0.78rem;">
                          <?php if (!empty($a['id_document_path'])): ?><a href="<?= BASE_URL . '/' . e($a['id_document_path']) ?>" target="_blank">ID Doc</a><?php endif; ?>
                          <?php if (!empty($a['supporting_doc_path'])): ?> | <a href="<?= BASE_URL . '/' . e($a['supporting_doc_path']) ?>" target="_blank">Supporting Doc</a><?php endif; ?>
                        </div>
                      <?php endif; ?>
                    </td>
                    <td><?= e($a['expected_move_in_date']) ?></td>
                    <td><span class="badge badge-info"><?= e($a['status']) ?></span></td>
                    <td>
                      <?php if (in_array($a['status'], ['pending', 'info_requested'], true)): ?>
                        <form method="POST" action="<?= BASE_URL ?>/owner/applications.php" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                          <?= csrf_field() ?>
                          <input type="hidden" name="return_to" value="public/rental_flow.php?portal=owner#sec-applications">
                          <input type="hidden" name="auto_message_option_present" value="1">
                          <input type="hidden" name="app_id" value="<?= (int)$a['id'] ?>">
                          <input type="text" name="owner_remarks" class="form-control" placeholder="Remarks..." style="width:140px;font-size:0.8rem;">
                          <button name="decision" value="approved" class="btn btn-success btn-sm">Approve</button>
                          <button name="decision" value="info_requested" class="btn btn-warning btn-sm">Ask Info</button>
                          <button name="decision" value="rejected" class="btn btn-danger btn-sm">Reject</button>
                          <label style="font-size:0.76rem;color:var(--text-muted);display:flex;align-items:center;gap:4px;width:100%;">
                            <input type="checkbox" name="auto_send_message" value="1" <?= $autoMsgDefaultOn ? 'checked' : '' ?>>
                            Auto-send message to Owner &amp; Tenant when taken
                          </label>
                        </form>
                      <?php else: ?>
                        <small><?= e($a['owner_remarks'] ?: 'Processed') ?></small>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        <?php else: ?>
          <?php if (!empty($eligibleVisitedProps)): ?>
            <div style="margin-bottom:16px;padding:12px 14px;border-radius:10px;background:var(--bg-soft);border:1px solid var(--border);">
              <div style="font-weight:700;margin-bottom:8px;color:var(--primary);">
                <i class="fas fa-lightbulb" style="color:var(--coral);"></i> Recently Visited Properties — Ready to Apply
              </div>
              <div style="display:grid;gap:8px;">
                <?php foreach ($eligibleVisitedProps as $ev): ?>
                  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;padding:8px 10px;border-radius:8px;background:var(--surface);border:1px solid var(--border);">
                    <div>
                      <strong><?= e($ev['property_title']) ?></strong>
                      <span class="badge badge-<?= $ev['visit_status'] === 'completed' ? 'success' : 'info' ?>" style="margin-left:6px;">Visit <?= e($ev['visit_status']) ?></span>
                      <div style="font-size:0.82rem;color:var(--text-muted);">
                        <?= e($ev['locality']) ?>, <?= e($ev['district']) ?> &bull; <?= format_inr($ev['monthly_rent']) ?>/mo &bull; Visited: <?= e($ev['visit_date']) ?> (<?= e($ev['time_slot']) ?>)
                      </div>
                    </div>
                    <a href="<?= BASE_URL ?>/tenant/apply.php?property_id=<?= (int)$ev['property_id'] ?>&amp;visit_id=<?= (int)$ev['visit_id'] ?>" class="btn btn-primary btn-sm">
                      <i class="fas fa-file-signature"></i> Apply for Rental
                    </a>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>
          <table class="data-table">
            <thead><tr><th>Property</th><th>Rent</th><th>Move-in Date</th><th>Status</th><th>Owner Remarks</th></tr></thead>
            <tbody>
              <?php if (!$apps): ?>
                <tr><td colspan="5" style="color:var(--text-muted);">No rental applications submitted yet.</td></tr>
              <?php else: ?>
                <?php foreach ($apps as $a): ?>
                  <tr>
                    <td><a href="<?= BASE_URL ?>/public/property_details.php?id=<?= (int)$a['property_id'] ?>"><?= e($a['property_title']) ?></a></td>
                    <td><?= format_inr($a['monthly_rent']) ?></td>
                    <td><?= e($a['expected_move_in_date']) ?></td>
                    <td><span class="badge badge-<?= $a['status']==='approved'?'success':($a['status']==='rejected'?'danger':'info') ?>"><?= e($a['status']) ?></span></td>
                    <td>
                      <?= e($a['owner_remarks'] ?: '-') ?>
                      <?php if ($a['status'] === 'info_requested'): ?>
                        <form method="POST" action="<?= BASE_URL ?>/tenant/applications.php" enctype="multipart/form-data" style="margin-top:8px;display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                          <?= csrf_field() ?>
                          <input type="hidden" name="return_to" value="public/rental_flow.php?portal=tenant#sec-applications">
                          <input type="hidden" name="action" value="reply_info">
                          <input type="hidden" name="app_id" value="<?= (int)$a['id'] ?>">
                          <input type="text" name="tenant_reply" class="form-control" placeholder="Reply to owner..." style="width:180px;font-size:0.8rem;" required>
                          <input type="file" name="supporting_doc" accept=".pdf,.jpg,.jpeg,.png" style="width:140px;font-size:0.75rem;">
                          <button type="submit" class="btn btn-primary btn-sm">Send Reply</button>
                        </form>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </section>

    <!-- SECTION 2: AGREEMENTS & E-SIGN -->
    <section id="sec-agreements" class="flow-section" style="margin-bottom:28px;">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:8px;">
        <h3 style="margin:0;"><i class="fas fa-file-contract" style="color:var(--primary);"></i> 2. Rental Agreements, E-Sign &amp; Document Vault</h3>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <span class="badge badge-success"><?= count($currentAgreements) ?> Active / New</span>
          <span class="badge badge-secondary"><?= count($pastAgreements) ?> Past History</span>
        </div>
      </div>

      <?php if (!$agreements): ?>
        <div class="card"><p style="color:var(--text-muted);margin:0;">Agreement is automatically generated once an application is approved.</p></div>
      <?php else: ?>
        <?php if ($isOwner): ?>
          <p style="color:var(--text-muted);font-size:0.86rem;margin-top:0;">Note: Generated agreement records are for structured tracking and do not constitute legally executed e-signatures unless a valid signing mechanism is used.</p>
        <?php endif; ?>

        <?php if ($currentAgreements): ?>
          <?php foreach ($currentAgreements as $a) { $renderAgreementCard($a, false); } ?>
        <?php else: ?>
          <div class="card" style="margin-bottom:14px;">
            <p style="color:var(--text-muted);margin:0;">No active or new agreements right now. Approve an application above to generate a new agreement, or check Past Agreements History below.</p>
          </div>
        <?php endif; ?>

        <?php if ($pastAgreements): ?>
          <details class="card" style="margin-top:14px;" <?= !$currentAgreements ? 'open' : '' ?>>
            <summary style="cursor:pointer;font-weight:700;display:flex;align-items:center;justify-content:space-between;list-style:none;">
              <span><i class="fas fa-history" style="color:var(--text-muted);"></i> Past Agreements History (<?= count($pastAgreements) ?>)</span>
              <span style="font-size:0.82rem;color:var(--text-muted);">Click to expand / collapse</span>
            </summary>
            <div style="margin-top:14px;">
              <?php foreach ($pastAgreements as $a) { $renderAgreementCard($a, true); } ?>
            </div>
          </details>
        <?php endif; ?>
      <?php endif; ?>
    </section>

    <!-- SECTION 3: ADVANCE & MONTHLY RENT -->
    <section id="sec-rent" class="flow-section" style="margin-bottom:28px;">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
        <h3 style="margin:0;"><i class="fas fa-rupee-sign" style="color:var(--primary);"></i> 3. <?= $isOwner ? 'Advance & Monthly Rent Ledger' : 'Advance & Monthly Rent Payments' ?></h3>
        <button onclick="window.print()" class="btn btn-outline btn-sm no-print"><i class="fas fa-print"></i> Print Statement</button>
      </div>

      <?php if ($isOwner && !empty($activeAgreements)): ?>
        <form method="POST" action="<?= BASE_URL ?>/owner/rent.php" class="card no-print" style="margin-bottom:16px;display:flex;gap:10px;align-items:end;flex-wrap:wrap;">
          <?= csrf_field() ?>
          <input type="hidden" name="return_to" value="public/rental_flow.php?portal=owner#sec-rent">
          <input type="hidden" name="action" value="generate_rent">
          <div>
            <label class="form-label">Agreement</label>
            <select name="agreement_id" class="form-control">
              <?php foreach ($activeAgreements as $ag): ?><option value="<?= (int)$ag['id'] ?>"><?= e($ag['agreement_code']) ?> – <?= e($ag['property_title']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="form-label">Billing Month</label>
            <input type="month" name="billing_month" class="form-control" value="<?= date('Y-m') ?>" required>
          </div>
          <button type="submit" class="btn btn-primary">Generate Monthly Rent</button>
        </form>
      <?php endif; ?>

      <div class="card table-wrap">
        <?php if ($isOwner): ?>
          <table class="data-table">
            <thead><tr><th>Month</th><th>Property / Tenant</th><th>Amount</th><th>Due Date</th><th>Status</th><th>Payment Ref &amp; Verification</th></tr></thead>
            <tbody>
              <?php if (!$payments): ?>
                <tr><td colspan="6" style="color:var(--text-muted);">No rent or advance entries yet.</td></tr>
              <?php else: ?>
                <?php foreach ($payments as $r): ?>
                  <tr>
                    <td>
                      <?php if ($r['billing_month'] === 'ADVANCE'): ?>
                        <span class="badge badge-coral">Advance Payment</span>
                      <?php else: ?>
                        <strong>Rent: <?= e($r['billing_month']) ?></strong>
                      <?php endif; ?>
                    </td>
                    <td><?= e($r['property_title']) ?><br><small><?= e($r['tenant_name']) ?></small></td>
                    <td><?= format_inr($r['amount']) ?></td>
                    <td><?= e($r['due_date']) ?></td>
                    <td><span class="badge badge-<?= $r['status']==='paid'?'success':($r['status']==='overdue'?'danger':'warning') ?>"><?= e($r['status']) ?></span></td>
                    <td>
                      <?php if ($r['record_id']): ?>
                        <div><?= e($r['payment_method']) ?>: <code><?= e($r['transaction_ref']) ?></code> (<?= e($r['rec_status']) ?>)</div>
                        <?php if ($r['status'] === 'paid'): ?>
                          <a href="<?= BASE_URL ?>/tenant/rent_receipt.php?id=<?= (int)$r['id'] ?>" class="btn btn-outline btn-sm" style="margin-top:4px;">HRA Receipt</a>
                        <?php endif; ?>
                        <?php if ($r['rec_status'] === 'submitted'): ?>
                          <form method="POST" action="<?= BASE_URL ?>/owner/rent.php" style="display:flex;gap:4px;margin-top:4px;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="return_to" value="public/rental_flow.php?portal=owner#sec-rent">
                            <input type="hidden" name="action" value="verify_payment">
                            <input type="hidden" name="record_id" value="<?= (int)$r['record_id'] ?>">
                            <button name="decision" value="verified" class="btn btn-success btn-sm">Verify &amp; Mark Paid</button>
                            <button name="decision" value="rejected" class="btn btn-danger btn-sm">Reject</button>
                          </form>
                        <?php endif; ?>
                      <?php else: ?>
                        <small style="color:var(--text-muted);">Awaiting tenant payment</small>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        <?php else: ?>
          <?php if (!empty($eligibleVisitedProps)): ?>
            <div style="margin-bottom:16px;padding:12px 14px;border-radius:10px;background:var(--bg-soft);border:1px solid var(--border);">
              <div style="font-weight:700;margin-bottom:8px;color:var(--primary);">
                <i class="fas fa-lightbulb" style="color:var(--coral);"></i> Recently Visited Properties — Ready to Apply
              </div>
              <div style="display:grid;gap:8px;">
                <?php foreach ($eligibleVisitedProps as $ev): ?>
                  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;padding:8px 10px;border-radius:8px;background:var(--surface);border:1px solid var(--border);">
                    <div>
                      <strong><?= e($ev['property_title']) ?></strong>
                      <span class="badge badge-<?= $ev['visit_status'] === 'completed' ? 'success' : 'info' ?>" style="margin-left:6px;">Visit <?= e($ev['visit_status']) ?></span>
                      <div style="font-size:0.82rem;color:var(--text-muted);">
                        <?= e($ev['locality']) ?>, <?= e($ev['district']) ?> &bull; <?= format_inr($ev['monthly_rent']) ?>/mo &bull; Visited: <?= e($ev['visit_date']) ?> (<?= e($ev['time_slot']) ?>)
                      </div>
                    </div>
                    <a href="<?= BASE_URL ?>/tenant/apply.php?property_id=<?= (int)$ev['property_id'] ?>&amp;visit_id=<?= (int)$ev['visit_id'] ?>" class="btn btn-primary btn-sm">
                      <i class="fas fa-file-signature"></i> Apply for Rental
                    </a>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>
          <table class="data-table">
            <thead><tr><th>Payment Type / Month</th><th>Property</th><th>Amount</th><th>Due Date</th><th>Status</th><th>Action / Receipt</th></tr></thead>
            <tbody>
              <?php if (!$payments): ?>
                <tr><td colspan="6" style="color:var(--text-muted);">Advance and first month's rent appear automatically once your agreement is active.</td></tr>
              <?php else: ?>
                <?php foreach ($payments as $r): ?>
                  <tr>
                    <td>
                      <?php if ($r['billing_month'] === 'ADVANCE'): ?>
                        <span class="badge badge-coral">Advance Payment</span>
                      <?php else: ?>
                        <strong>Rent: <?= e($r['billing_month']) ?></strong>
                      <?php endif; ?>
                    </td>
                    <td><?= e($r['property_title']) ?></td>
                    <td><?= format_inr($r['amount']) ?></td>
                    <td><?= e($r['due_date']) ?></td>
                    <td><span class="badge badge-<?= $r['status']==='paid'?'success':($r['status']==='overdue'?'danger':'warning') ?>"><?= e($r['status']) ?></span></td>
                    <td>
                      <?php if (in_array($r['status'], ['pending', 'overdue'], true)): ?>
                        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                          <button type="button" class="btn btn-primary btn-sm" onclick="openPayModal(<?= (int)$r['id'] ?>, '<?= e($r['billing_month']) ?>', <?= (float)$r['amount'] ?>)">
                            <i class="fas fa-bolt"></i> Pay Online (Razorpay / UPI)
                          </button>
                        </div>
                        <form method="POST" action="<?= BASE_URL ?>/tenant/rent.php" enctype="multipart/form-data" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin-top:8px;">
                          <?= csrf_field() ?>
                          <input type="hidden" name="return_to" value="public/rental_flow.php?portal=tenant#sec-rent">
                          <input type="hidden" name="action" value="submit_payment">
                          <input type="hidden" name="rent_payment_id" value="<?= (int)$r['id'] ?>">
                          <select name="payment_method" class="form-control" style="width:auto;font-size:0.78rem;padding:5px;">
                            <option>UPI</option><option>Bank Transfer</option><option>Cash</option><option>Cheque</option>
                          </select>
                          <input type="text" name="transaction_ref" class="form-control" placeholder="Manual Ref *" style="width:130px;font-size:0.78rem;padding:5px;" required>
                          <input type="file" name="receipt" style="width:140px;font-size:0.75rem;">
                          <button type="submit" class="btn btn-outline btn-sm">Upload Manual</button>
                        </form>
                      <?php elseif ($r['status'] === 'paid'): ?>
                        <a href="<?= BASE_URL ?>/tenant/rent_receipt.php?id=<?= (int)$r['id'] ?>" class="btn btn-forest btn-sm">
                          <i class="fas fa-file-invoice"></i> Download HRA Receipt
                        </a>
                        <div style="font-size:0.76rem;color:var(--text-muted);margin-top:4px;">Ref: <code><?= e($r['transaction_ref']) ?></code></div>
                      <?php else: ?>
                        <small>Ref: <code><?= e($r['transaction_ref']) ?></code> (Awaiting owner verification)</small>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </section>

    <?php if ($isOwner): ?>
      <!-- SECTION 4: POLICE VERIFICATION -->
      <section id="sec-police" class="flow-section">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;" class="no-print">
          <h3 style="margin:0;"><i class="fas fa-shield-alt" style="color:var(--primary);"></i> 4. Kerala Tenant Police Verification Form</h3>
          <?php if ($policeAgreements): ?>
            <div style="display:flex;gap:8px;align-items:center;">
              <form method="GET" action="<?= BASE_URL ?>/public/rental_flow.php#sec-police" style="margin:0;">
                <input type="hidden" name="portal" value="owner">
                <select name="agreement_id" class="form-control" onchange="this.form.submit()" style="width:auto;">
                  <?php foreach ($policeAgreements as $l): ?>
                    <option value="<?= (int)$l['id'] ?>" <?= (int)$l['id']===$selectedPvId?'selected':'' ?>><?= e($l['agreement_code']) ?> – <?= e($l['tenant_name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </form>
              <?php if ($selectedPv): ?>
                <button onclick="window.print()" class="btn btn-primary btn-sm"><i class="fas fa-print"></i> Print / Save PDF</button>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div>

        <?php if (!$selectedPv): ?>
          <div class="card"><p style="color:var(--text-muted);margin:0;">No active or past rental agreements found to generate a police verification form.</p></div>
        <?php else: ?>
          <div class="card" style="padding:34px;max-width:820px;">
            <div style="text-align:center;border-bottom:2px solid var(--primary);padding-bottom:14px;margin-bottom:20px;">
              <h3 style="margin:0;color:var(--primary);">KERALA POLICE – TENANT / OCCUPANT INTIMATION FORM</h3>
              <div style="font-size:0.84rem;color:var(--text-muted);">Station House Officer, Local Police Station, <?= e($selectedPv['district']) ?> District</div>
            </div>

            <table class="data-table">
              <tbody>
                <tr><th>1. Landlord / Owner Name</th><td><?= e($user['full_name']) ?> (Mobile: <?= e($user['mobile']) ?>)</td></tr>
                <tr><th>2. Rented Property Address</th><td><?= e($selectedPv['property_title']) ?>, <?= e($selectedPv['full_address']) ?>, <?= e($selectedPv['locality']) ?>, <?= e($selectedPv['district']) ?> – <?= e($selectedPv['pincode']) ?></td></tr>
                <tr><th>3. Tenant Full Name</th><td><?= e($selectedPv['tenant_name']) ?></td></tr>
                <tr><th>4. Tenant Contact</th><td>Mobile: <?= e($selectedPv['tenant_mobile']) ?> | Email: <?= e($selectedPv['tenant_email']) ?></td></tr>
                <tr><th>5. Occupation / Workplace</th><td><?= e($selectedPv['tenant_occupation'] ?: 'Submitted in application') ?></td></tr>
                <tr><th>6. Permanent Address</th><td><?= e($selectedPv['tenant_perm_address'] ?: 'As per ID Proof') ?></td></tr>
                <tr><th>7. Co-Occupants / Family</th><td><?= e($selectedPv['family_or_roommate_details'] ?: 'None declared') ?></td></tr>
                <tr><th>8. Emergency Contact</th><td><?= e($selectedPv['emergency_contact_name'] ?: '-') ?> (<?= e($selectedPv['emergency_contact_phone'] ?: '-') ?>)</td></tr>
                <tr><th>9. Lease Period</th><td><?= e($selectedPv['start_date']) ?> to <?= e($selectedPv['end_date']) ?> (Ref: <?= e($selectedPv['agreement_code']) ?>)</td></tr>
                <tr><th>10. Attached ID Proof</th><td>
                  <?php if ($selectedPv['id_document_path']): ?>
                    <a href="<?= BASE_URL . '/' . e($selectedPv['id_document_path']) ?>" target="_blank" class="no-print">View Submitted ID Proof</a>
                    <span class="print-only">Attached with submission</span>
                  <?php else: ?>
                    To be attached manually
                  <?php endif; ?>
                </td></tr>
              </tbody>
            </table>

            <div style="display:flex;justify-content:space-between;margin-top:42px;font-size:0.9rem;">
              <div>Date: <?= date('d-m-Y') ?><br>Place: <?= e($selectedPv['locality']) ?></div>
              <div style="text-align:right;">Signature of House Owner<br><strong><?= e($user['full_name']) ?></strong></div>
            </div>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </main>
</div>

<?php if (!$isOwner): ?>
  <!-- Razorpay / UPI Checkout Modal -->
  <div id="payModal" style="display:none;position:fixed;inset:0;background:rgba(15,27,22,0.65);backdrop-filter:blur(4px);z-index:2500;place-items:center;">
    <div class="card" style="max-width:420px;width:92%;position:relative;">
      <button onclick="document.getElementById('payModal').style.display='none'" style="position:absolute;top:14px;right:14px;border:none;background:none;font-size:1.2rem;cursor:pointer;color:var(--text);">&times;</button>
      <h3 style="margin-top:0;"><i class="fas fa-shield-alt" style="color:var(--success);"></i> Smart Home UPI / Razorpay</h3>
      <p id="payModalDesc" style="font-size:0.9rem;color:var(--text-muted);"></p>
      <div style="background:var(--bg-soft);padding:14px;border-radius:12px;text-align:center;margin-bottom:16px;">
        <div style="font-size:0.82rem;color:var(--text-muted);">Scan UPI QR or Confirm Instant Pay</div>
        <div style="font-size:1.6rem;font-weight:800;color:var(--primary);margin:6px 0;" id="payModalAmt"></div>
        <span class="badge badge-success">Auto-generates HRA Tax Receipt</span>
      </div>
      <form method="POST" action="<?= BASE_URL ?>/tenant/rent.php">
        <?= csrf_field() ?>
        <input type="hidden" name="return_to" value="public/rental_flow.php?portal=tenant#sec-rent">
        <input type="hidden" name="action" value="gateway_pay">
        <input type="hidden" name="rent_payment_id" id="payModalRpId">
        <button type="submit" class="btn btn-primary" style="width:100%;">Confirm &amp; Pay Now</button>
      </form>
    </div>
  </div>
<?php endif; ?>

<script>
document.querySelectorAll('.flow-tab-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    const target = btn.dataset.target;
    document.querySelectorAll('.flow-tab-btn').forEach(b => {
      b.classList.toggle('btn-primary', b === btn);
      b.classList.toggle('btn-outline', b !== btn);
    });
    document.querySelectorAll('.flow-section').forEach(sec => {
      sec.style.display = (target === 'all' || sec.id === target) ? '' : 'none';
    });
  });
});

document.addEventListener('DOMContentLoaded', () => {
  const tab = new URLSearchParams(window.location.search).get('tab');
  if (tab) {
    const btn = document.querySelector(`.flow-tab-btn[data-target="${tab}"]`);
    if (btn) btn.click();
  }
});

window.addEventListener('hashchange', () => {
  const id = location.hash.replace('#', '');
  if (!id) return;
  const el = document.getElementById(id);
  if (el && el.style.display === 'none') {
    document.querySelector('.flow-tab-btn[data-target="all"]')?.click();
    el.scrollIntoView();
  }
});

<?php if (!$isOwner): ?>
function openPayModal(id, month, amt) {
  document.getElementById('payModalRpId').value = id;
  document.getElementById('payModalDesc').textContent = 'Paying monthly rent for ' + month;
  document.getElementById('payModalAmt').textContent = '₹' + Number(amt).toLocaleString('en-IN');
  document.getElementById('payModal').style.display = 'grid';
}
<?php if (!empty($_SESSION['celebrate_confetti'])): unset($_SESSION['celebrate_confetti']); ?>
document.addEventListener('DOMContentLoaded', () => SmartHome.confetti());
<?php endif; ?>
<?php endif; ?>
</script>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
