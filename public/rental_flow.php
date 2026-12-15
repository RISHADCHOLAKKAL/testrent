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

$apps = [];
$agreements = [];
$activeAgreements = [];
$payments = [];
$policeAgreements = [];
$selectedPv = null;
$selectedPvId = 0;
$eligibleVisitedProps = [];

if ($isOwner) {
    $appStmt = $pdo->prepare("SELECT ra.*, ra.owner_notes AS owner_remarks, p.title AS property_title, p.monthly_rent, p.advance_amount, u.full_name AS tenant_name, u.email AS tenant_email FROM rental_requests ra JOIN properties p ON p.id = ra.property_id JOIN users u ON u.id = ra.tenant_id WHERE ra.request_type = 'application' AND p.owner_id = ? ORDER BY FIELD(ra.status, \"pending\", \"info_requested\", \"approved\", \"rejected\"), ra.created_at DESC, ra.id DESC");
    $appStmt->execute([$uid]);
    $apps = $appStmt->fetchAll();

    $agrStmt = $pdo->prepare("SELECT ra.*, p.title AS property_title, u.full_name AS tenant_name FROM rental_agreements ra JOIN properties p ON p.id = ra.property_id JOIN users u ON u.id = ra.tenant_id WHERE ra.owner_id = ? ORDER BY FIELD(ra.status, 'active', 'notice_period', 'renewed', 'expired', 'terminated'), ra.created_at DESC, ra.id DESC");
    $agrStmt->execute([$uid]);
    $agreements = $agrStmt->fetchAll();

    $activeAgrStmt = $pdo->prepare("SELECT ra.*, p.title AS property_title FROM rental_agreements ra JOIN properties p ON p.id = ra.property_id WHERE ra.owner_id = ? AND ra.status IN ('active','notice_period') ORDER BY ra.created_at DESC, ra.id DESC");
    $activeAgrStmt->execute([$uid]);
    $activeAgreements = $activeAgrStmt->fetchAll();

    $payStmt = $pdo->prepare('
        SELECT rp.*, p.title AS property_title, u.full_name AS tenant_name,
               rp.id AS record_id, rp.latest_transaction_ref AS transaction_ref, rp.latest_payment_method AS payment_method,
               IF(rp.status="paid","verified",IF(rp.status="verification_pending","submitted",NULL)) AS rec_status, rp.receipt_path
        FROM rent_payments rp
        JOIN rental_agreements ra ON ra.id = rp.agreement_id
        JOIN properties p ON p.id = rp.property_id
        JOIN users u ON u.id = rp.tenant_id
        WHERE ra.owner_id = ?
        ORDER BY FIELD(rp.billing_month, "ADVANCE") DESC, rp.due_date DESC, rp.id DESC
    ');
    $payStmt->execute([$uid]);
    $payments = $payStmt->fetchAll();

    $pvStmt = $pdo->prepare("
        SELECT ra.*, p.title AS property_title, p.full_address, p.district, p.locality, p.pincode,
               t.full_name AS tenant_name, t.mobile AS tenant_mobile, t.email AS tenant_email,
               t.address AS tenant_perm_address, t.occupation AS tenant_occupation, t.emergency_contact_name, t.emergency_contact_phone,
               app.id_document_path, app.family_or_roommate_details
        FROM rental_agreements ra
        JOIN properties p ON p.id = ra.property_id
        JOIN users t ON t.id = ra.tenant_id
        LEFT JOIN rental_requests app ON app.id = ra.application_id AND app.request_type = 'application'
        WHERE ra.owner_id = ?
        ORDER BY FIELD(ra.status, 'active', 'notice_period', 'renewed', 'expired', 'terminated'), ra.created_at DESC, ra.id DESC
    ");
    $pvStmt->execute([$uid]);
    $policeAgreements = $pvStmt->fetchAll();
    $selectedPvId = (int)($_GET['agreement_id'] ?? ($policeAgreements[0]['id'] ?? 0));
    foreach ($policeAgreements as $pvItem) {
        if ((int)$pvItem['id'] === $selectedPvId) {
            $selectedPv = $pvItem;
            $pdo->prepare('UPDATE rental_agreements SET police_verification_generated_at = NOW() WHERE id = ?')->execute([$selectedPvId]);
            break;
        }
    }
} else {
    $appStmt = $pdo->prepare("SELECT ra.*, ra.owner_notes AS owner_remarks, p.title AS property_title, p.monthly_rent, p.district FROM rental_requests ra JOIN properties p ON p.id = ra.property_id WHERE ra.request_type = 'application' AND ra.tenant_id = ? ORDER BY ra.created_at DESC, ra.id DESC");
    $appStmt->execute([$uid]);
    $apps = $appStmt->fetchAll();

    $eligVisitsStmt = $pdo->prepare("
        SELECT pv.id AS visit_id, pv.property_id, pv.visit_date, pv.time_slot, pv.status AS visit_status,
               p.title AS property_title, p.district, p.locality, p.monthly_rent
        FROM rental_requests pv
        JOIN properties p ON p.id = pv.property_id
        WHERE pv.request_type = 'visit' AND pv.tenant_id = ?
          AND pv.status IN ('approved', 'completed')
          AND p.lifecycle_status IN ('AVAILABLE', 'VISIT_SCHEDULED', 'AVAILABLE_SOON')
          AND NOT EXISTS (
              SELECT 1 FROM rental_agreements ag
              WHERE ag.property_id = p.id
                AND ag.status IN ('active', 'notice_period')
          )
          AND NOT EXISTS (
              SELECT 1 FROM rental_requests ra
              WHERE ra.request_type = 'application'
                AND ra.property_id = pv.property_id
                AND ra.tenant_id = pv.tenant_id
                AND ra.status IN ('pending', 'approved')
          )
          AND pv.id = (
              SELECT MAX(pv2.id) FROM rental_requests pv2
              WHERE pv2.request_type = 'visit'
                AND pv2.property_id = pv.property_id
                AND pv2.tenant_id = pv.tenant_id
                AND pv2.status IN ('approved', 'completed')
          )
        ORDER BY pv.visit_date DESC, pv.id DESC
        LIMIT 5
    ");
    $eligVisitsStmt->execute([$uid]);
    $eligibleVisitedProps = $eligVisitsStmt->fetchAll();

    $agrStmt = $pdo->prepare("SELECT ra.*, p.title AS property_title, u.full_name AS owner_name FROM rental_agreements ra JOIN properties p ON p.id = ra.property_id JOIN users u ON u.id = ra.owner_id WHERE ra.tenant_id = ? ORDER BY FIELD(ra.status, 'active', 'notice_period', 'renewed', 'expired', 'terminated'), ra.created_at DESC, ra.id DESC");
    $agrStmt->execute([$uid]);
    $agreements = $agrStmt->fetchAll();

    $payStmt = $pdo->prepare('SELECT rp.*, p.title AS property_title, rp.latest_transaction_ref AS transaction_ref, rp.gateway_payment_id, rp.receipt_number, IF(rp.status="paid","verified",IF(rp.status="verification_pending","submitted",NULL)) AS rec_status FROM rent_payments rp JOIN properties p ON p.id = rp.property_id WHERE rp.tenant_id = ? ORDER BY FIELD(rp.billing_month, "ADVANCE") DESC, rp.due_date DESC, rp.id DESC');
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

$fqcByAgreement = [];
$fqcPendingCount = 0;
try {
    $fqcStmt = $pdo->prepare('
        SELECT ra.id AS agreement_id, ra.property_id, ra.fqc_submitted_by AS submitted_by, ra.fqc_submitted_role AS submitted_role,
               ra.fqc_visit_date AS visit_date, ra.fqc_items_json AS items_json, ra.fqc_overall_notes AS overall_notes,
               ra.fqc_status AS status, ra.fqc_confirmed_by AS confirmed_by, ra.fqc_confirmed_at AS confirmed_at,
               ra.fqc_opposite_remarks AS opposite_remarks, u.full_name AS submitted_name
        FROM rental_agreements ra
        JOIN users u ON u.id = ra.fqc_submitted_by
        WHERE ra.fqc_status IS NOT NULL AND ' . ($isOwner ? 'ra.owner_id = ?' : 'ra.tenant_id = ?')
    );
    $fqcStmt->execute([$uid]);
    foreach ($fqcStmt->fetchAll() as $fr) {
        $fqcByAgreement[(int)$fr['agreement_id']] = $fr;
    }
} catch (Throwable $e) {
    $fqcByAgreement = [];
}

foreach ($currentAgreements as $ca) {
    $fq = $fqcByAgreement[(int)$ca['id']] ?? null;
    if (!$fq || $fq['status'] !== 'confirmed') {
        $fqcPendingCount++;
    }
}

$pendingAppsCount = 0;
foreach ($apps as $ap) {
    if (in_array($ap['status'], ['pending', 'info_requested'], true)) {
        $pendingAppsCount++;
    }
}

$paidTotal = 0.0;
$dueTotal = 0.0;
$dueCount = 0;
$verifyPendingCount = 0;
foreach ($payments as $pm) {
    if ($pm['status'] === 'paid') {
        $paidTotal += (float)$pm['amount'];
    } else {
        $dueTotal += (float)$pm['amount'];
        $dueCount++;
        if (($pm['rec_status'] ?? '') === 'submitted' || $pm['status'] === 'verification_pending') {
            $verifyPendingCount++;
        }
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
        $docs = $pdo->prepare("SELECT id, entity_id AS agreement_id, uploaded_by, doc_type AS document_type, title, file_path, created_at FROM media_documents WHERE entity_type = 'agreement' AND entity_id = ? ORDER BY created_at DESC");
        $docs->execute([$a['id']]);
        $docRows = $docs->fetchAll();
    }
    ?>
    <div class="rf-item-card <?= $isPast ? 'is-past' : 'is-active' ?>">
      <div class="rf-item-head">
        <div>
          <div class="rf-item-title">
            <span><?= e($a['property_title']) ?></span>
            <span class="badge badge-<?= $statusBadge ?>"><?= ucfirst(str_replace('_', ' ', e($a['status']))) ?></span>
          </div>
          <div class="rf-item-meta">
            <span><strong>Code:</strong> <?= e($a['agreement_code']) ?></span>
            <span><strong><?= $isOwner ? 'Tenant' : 'Owner' ?>:</strong> <?= e($isOwner ? $a['tenant_name'] : $a['owner_name']) ?></span>
            <span><strong>Rent:</strong> <?= format_inr($a['monthly_rent']) ?>/mo</span>
            <?php if (!$isOwner): ?>
              <span><strong>Advance:</strong> <?= format_inr($a['advance_amount']) ?></span>
            <?php endif; ?>
            <span><strong>Term:</strong> <?= e($a['start_date']) ?> → <?= e($a['end_date']) ?></span>
          </div>
        </div>
        <div class="rf-sign-pills">
          <span class="badge badge-<?= $ownerSigned ? 'success' : 'warning' ?>">
            <i class="fas fa-<?= $ownerSigned ? 'check' : 'clock' ?>"></i> Owner <?= $ownerSigned ? 'Signed' : 'Pending' ?>
          </span>
          <span class="badge badge-<?= $tenantSigned ? 'success' : 'warning' ?>">
            <i class="fas fa-<?= $tenantSigned ? 'check' : 'clock' ?>"></i> Tenant <?= $tenantSigned ? 'Signed' : 'Pending' ?>
          </span>
        </div>
      </div>

      <div class="rf-actions-row">
        <a href="<?= BASE_URL ?>/public/agreement_esign.php?id=<?= (int)$a['id'] ?>" class="btn btn-primary btn-sm">
          <i class="fas fa-pen-nib"></i> <?= ($ownerSigned && $tenantSigned) || $isPast ? 'View Agreement PDF' : 'Sign Agreement' ?>
        </a>
        <a href="<?= BASE_URL ?>/public/final_quality_check.php?agreement_id=<?= (int)$a['id'] ?>&amp;portal=<?= e($portalParam) ?>" class="btn btn-outline btn-sm">
          <i class="fas fa-clipboard-check"></i> Quality Check
        </a>
        <?php if ($isOwner): ?>
          <a href="<?= BASE_URL ?>/public/rental_flow.php?portal=owner&amp;agreement_id=<?= (int)$a['id'] ?>&amp;tab=sec-police#sec-police" class="btn btn-outline btn-sm">
            <i class="fas fa-shield-alt"></i> Police Form
          </a>
          <?php if (!$isPast): ?>
            <form method="POST" action="<?= BASE_URL ?>/owner/agreements.php" style="margin:0;">
              <?= csrf_field() ?>
              <input type="hidden" name="return_to" value="public/rental_flow.php?portal=owner&amp;tab=sec-agreements#sec-agreements">
              <input type="hidden" name="action" value="renew">
              <input type="hidden" name="agreement_id" value="<?= (int)$a['id'] ?>">
              <button type="submit" class="btn btn-outline btn-sm">Renew +11 Mo</button>
            </form>
            <?php if ($a['status'] === 'notice_period'): ?>
              <form method="POST" action="<?= BASE_URL ?>/owner/agreements.php" style="margin:0;">
                <?= csrf_field() ?>
                <input type="hidden" name="return_to" value="public/rental_flow.php?portal=owner&amp;tab=sec-agreements#sec-agreements">
                <input type="hidden" name="action" value="confirm_move_out">
                <input type="hidden" name="agreement_id" value="<?= (int)$a['id'] ?>">
                <button type="submit" class="btn btn-success btn-sm">Confirm Move-Out</button>
              </form>
            <?php endif; ?>
          <?php endif; ?>
        <?php endif; ?>
      </div>

      <?php if ($isOwner && (!$isPast || $docRows)): ?>
        <div class="rf-subbox">
          <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
            <strong style="font-size:0.84rem;"><i class="fas fa-folder-open" style="color:var(--primary);"></i> Document Vault</strong>
            <?php if ($docRows): ?>
              <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <?php foreach ($docRows as $d): ?>
                  <a href="<?= BASE_URL . '/' . e($d['file_path']) ?>" target="_blank" class="rf-doc-chip">
                    <i class="fas fa-file-pdf"></i> <?= e($d['title']) ?>
                  </a>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <span style="font-size:0.8rem;color:var(--text-muted);">No documents uploaded yet</span>
            <?php endif; ?>
          </div>
          <?php if (!$isPast): ?>
            <form method="POST" action="<?= BASE_URL ?>/owner/agreements.php" enctype="multipart/form-data" class="rf-inline-form" style="margin-top:10px;">
              <?= csrf_field() ?>
              <input type="hidden" name="return_to" value="public/rental_flow.php?portal=owner&amp;tab=sec-rent#sec-rent">
              <input type="hidden" name="action" value="upload_doc">
              <input type="hidden" name="agreement_id" value="<?= (int)$a['id'] ?>">
              <select name="document_type" class="form-control rf-compact-input">
                <option value="signed_agreement">Signed Agreement</option>
                <option value="property_doc">Property Document</option>
                <option value="other">Other</option>
              </select>
              <input type="text" name="doc_title" class="form-control rf-compact-input" placeholder="Document title" required>
              <input type="file" name="doc_file" required style="font-size:0.8rem;">
              <button type="submit" class="btn btn-primary btn-sm">Upload to Vault &rarr; Rent</button>
            </form>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <?php if (!$isOwner && !$isPast && $a['status'] === 'active'): ?>
        <details style="margin-top:12px;">
          <summary style="cursor:pointer;font-size:0.84rem;color:var(--warning);font-weight:600;">Request Move-Out Notice</summary>
          <form method="POST" action="<?= BASE_URL ?>/tenant/agreements.php" class="rf-inline-form" style="margin-top:10px;" onsubmit="return confirm('Submit move-out notice?');">
            <?= csrf_field() ?>
            <input type="hidden" name="return_to" value="public/rental_flow.php?portal=tenant&amp;tab=sec-agreements#sec-agreements">
            <input type="hidden" name="action" value="submit_notice">
            <input type="hidden" name="agreement_id" value="<?= (int)$a['id'] ?>">
            <input type="date" name="expected_move_out_date" class="form-control rf-compact-input" value="<?= date('Y-m-d', strtotime('+' . (int)$a['notice_period_days'] . ' days')) ?>" required>
            <input type="text" name="notice_reason" class="form-control rf-compact-input" placeholder="Reason (optional)">
            <button type="submit" class="btn btn-warning btn-sm">Submit Notice</button>
          </form>
        </details>
      <?php endif; ?>
    </div>
    <?php
};

$activeMenu = 'rental_flow';
$pageTitle = 'Applications & Docs – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<style>
.rf-tabbar-shell {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 18px;
  padding: 6px;
  box-shadow: var(--shadow-xs);
  margin-bottom: 18px;
  overflow-x: auto;
}
.rf-tabbar {
  display: flex;
  align-items: center;
  gap: 6px;
  min-width: max-content;
}
.rf-tab-pill {
  border: 1px solid transparent;
  background: transparent;
  color: var(--text-muted);
  border-radius: 13px;
  padding: 10px 16px;
  font-size: 0.86rem;
  font-weight: 700;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  white-space: nowrap;
  transition: background-color 0.2s ease, color 0.2s ease, box-shadow 0.2s ease, transform 0.15s ease;
}
.rf-tab-pill:hover {
  background: var(--bg-soft);
  color: var(--secondary);
}
.rf-tab-pill.active {
  background: var(--primary);
  color: #fff !important;
  box-shadow: 0 6px 16px rgba(33, 78, 61, 0.22);
}
[data-theme="dark"] .rf-tab-pill.active {
  background: var(--coral);
}
.rf-tab-count {
  padding: 2px 8px;
  border-radius: 999px;
  font-size: 0.72rem;
  font-weight: 800;
  background: var(--bg-soft);
  color: var(--secondary);
}
.rf-tab-pill.active .rf-tab-count {
  background: rgba(255, 255, 255, 0.22);
  color: #fff;
}
.rf-guide-strip {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
  background: var(--primary-light);
  border: 1px solid rgba(33, 78, 61, 0.16);
  border-radius: 16px;
  padding: 13px 18px;
  margin-bottom: 22px;
  font-size: 0.88rem;
}
[data-theme="dark"] .rf-guide-strip {
  border-color: rgba(124, 196, 160, 0.22);
}

.rf-section-head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px;
  margin-bottom: 14px;
}
.rf-section-head h3 { margin: 0; font-size: 1.12rem; }

.rf-item-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 18px;
  padding: 18px 20px;
  margin-bottom: 14px;
  box-shadow: var(--shadow);
}
.rf-item-card.is-active { border-left: 4px solid var(--primary); }
.rf-item-card.is-past { opacity: 0.88; }
.rf-item-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  flex-wrap: wrap;
  gap: 10px;
}
.rf-item-title {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 8px;
  font-weight: 700;
  font-size: 1rem;
}
.rf-item-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 6px 16px;
  font-size: 0.84rem;
  color: var(--text-muted);
  margin-top: 6px;
}
.rf-sign-pills { display: flex; gap: 6px; flex-wrap: wrap; }
.rf-actions-row {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  align-items: center;
  margin-top: 12px;
}
.rf-subbox {
  margin-top: 14px;
  padding: 12px 14px;
  border-radius: 12px;
  background: var(--bg-soft);
  border: 1px solid var(--border);
}
.rf-inline-form {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  align-items: center;
}
.rf-compact-input {
  width: auto;
  min-width: 150px;
  font-size: 0.82rem;
  padding: 6px 10px;
}
.rf-doc-chip {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-size: 0.78rem;
  padding: 4px 10px;
  border-radius: 999px;
  background: var(--surface);
  border: 1px solid var(--border);
}
.rf-kpi-bar {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
  margin-bottom: 14px;
}
.rf-kpi-pill {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 9px 15px;
  font-size: 0.86rem;
}
</style>

<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <div class="page-banner no-print">
      <div>
        <span class="badge" style="background:rgba(255,255,255,0.16);color:#fff;margin-bottom:8px;"><i class="fas fa-folder-open"></i> <?= $isOwner ? 'Owner Registration &amp; Tenancy' : 'Tenant Onboarding Hub' ?></span>
        <h2>Applications &amp; Docs</h2>
        <p>
          <?= $isOwner
            ? 'Review applications, verify registration quality checks, sign agreements, collect rent, and print police forms.'
            : 'Apply for visited homes, confirm final quality checks, e-sign agreements, and pay advance or monthly rent.' ?>
        </p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        <button type="button" class="btn btn-outline btn-sm flow-tab-btn" data-target="all" style="background:rgba(255,255,255,0.14);color:#fff !important;border-color:rgba(255,255,255,0.3);">
          <i class="fas fa-layer-group"></i> View All Sections
        </button>
      </div>
    </div>

    <!-- User-Friendly Horizontal Pill Tabs (Registration & Tenancy Flow) -->
    <div class="rf-tabbar-shell no-print">
      <div class="rf-tabbar" role="tablist">
        <button type="button" class="rf-tab-pill flow-tab-btn active" data-target="sec-applications">
          <i class="fas fa-file-signature"></i>
          <span>1. Applications</span>
          <span class="rf-tab-count"><?= count($apps) ?></span>
        </button>

        <button type="button" class="rf-tab-pill flow-tab-btn" data-target="sec-quality">
          <i class="fas fa-clipboard-check"></i>
          <span>2. Quality Check</span>
          <?php if ($fqcPendingCount > 0): ?>
            <span class="rf-tab-count" style="background:var(--coral);color:#fff;"><?= $fqcPendingCount ?> pending</span>
          <?php else: ?>
            <span class="rf-tab-count"><?= count($currentAgreements) ?></span>
          <?php endif; ?>
        </button>

        <button type="button" class="rf-tab-pill flow-tab-btn" data-target="sec-agreements">
          <i class="fas fa-file-contract"></i>
          <span>3. Agreements &amp; E-Sign</span>
          <span class="rf-tab-count"><?= count($currentAgreements) ?></span>
        </button>

        <button type="button" class="rf-tab-pill flow-tab-btn" data-target="sec-rent">
          <i class="fas fa-rupee-sign"></i>
          <span>4. Advance &amp; Rent</span>
          <span class="rf-tab-count"><?= $dueCount > 0 ? $dueCount . ' due' : count($payments) ?></span>
        </button>

        <?php if ($isOwner): ?>
          <button type="button" class="rf-tab-pill flow-tab-btn" data-target="sec-police">
            <i class="fas fa-shield-alt"></i>
            <span>5. Police Verification</span>
            <span class="rf-tab-count"><?= count($policeAgreements) ?></span>
          </button>
        <?php endif; ?>
      </div>
    </div>

    <!-- Contextual Next-Step Guidance Banner -->
    <?php
      $guideMsg = '';
      $guideTab = '';
      $guideBtn = '';
      if ($isOwner && $pendingAppsCount > 0) {
          $guideMsg = "You have <strong>{$pendingAppsCount}</strong> rental application(s) waiting for your review.";
          $guideTab = 'sec-applications';
          $guideBtn = 'Review Applications';
      } elseif (!$isOwner && !empty($eligibleVisitedProps)) {
          $cntV = count($eligibleVisitedProps);
          $guideMsg = "You have <strong>{$cntV}</strong> recently visited property ready for a rental application.";
          $guideTab = 'sec-applications';
          $guideBtn = 'Apply Now';
      } elseif ($fqcPendingCount > 0) {
          $guideMsg = "Registration Quality Check is awaiting submission or confirmation for <strong>{$fqcPendingCount}</strong> agreement(s) before final signing.";
          $guideTab = 'sec-quality';
          $guideBtn = 'Open Quality Check';
      } elseif ($dueCount > 0) {
          $guideMsg = "<strong>{$dueCount}</strong> advance/rent payment(s) totaling <strong>" . format_inr($dueTotal) . "</strong> pending.";
          $guideTab = 'sec-rent';
          $guideBtn = 'Go to Payments';
      }
    ?>
    <?php if ($guideMsg): ?>
      <div class="rf-guide-strip no-print">
        <div><i class="fas fa-compass" style="color:var(--coral);margin-right:6px;"></i> <?= $guideMsg ?></div>
        <button type="button" class="btn btn-primary btn-sm flow-tab-btn" data-target="<?= e($guideTab) ?>"><?= e($guideBtn) ?> &rarr;</button>
      </div>
    <?php endif; ?>

    <!-- STEP 1: APPLICATIONS -->
    <section id="sec-applications" class="flow-section">
      <div class="rf-section-head">
        <h3><i class="fas fa-file-signature" style="color:var(--primary);"></i> 1. <?= $isOwner ? 'Rental Applications' : 'My Applications' ?></h3>
      </div>

      <?php if (!$isOwner && !empty($eligibleVisitedProps)): ?>
        <div class="rf-item-card" style="border-left:4px solid var(--coral);background:var(--bg-soft);">
          <div style="font-weight:700;margin-bottom:10px;">
            <i class="fas fa-lightbulb" style="color:var(--coral);"></i> Ready to Apply (Recently Visited Properties)
          </div>
          <div style="display:grid;gap:10px;">
            <?php foreach ($eligibleVisitedProps as $ev): ?>
              <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;padding:10px 12px;border-radius:10px;background:var(--surface);border:1px solid var(--border);">
                <div>
                  <strong><?= e($ev['property_title']) ?></strong>
                  <span class="badge badge-<?= $ev['visit_status'] === 'completed' ? 'success' : 'info' ?>" style="margin-left:6px;">Visit <?= e($ev['visit_status']) ?></span>
                  <div style="font-size:0.82rem;color:var(--text-muted);margin-top:2px;">
                    <?= e($ev['locality']) ?>, <?= e($ev['district']) ?> &bull; <?= format_inr($ev['monthly_rent']) ?>/mo &bull; Visited <?= e($ev['visit_date']) ?> (<?= e($ev['time_slot']) ?>)
                  </div>
                </div>
                <a href="<?= BASE_URL ?>/tenant/apply.php?property_id=<?= (int)$ev['property_id'] ?>&amp;visit_id=<?= (int)$ev['visit_id'] ?>" class="btn btn-primary btn-sm">
                  <i class="fas fa-file-signature"></i> Apply Now
                </a>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <?php if (!$apps): ?>
        <div class="card"><p style="color:var(--text-muted);margin:0;"><?= $isOwner ? 'No rental applications received yet.' : 'You have not submitted any rental applications yet.' ?></p></div>
      <?php elseif ($isOwner): ?>
        <?php foreach ($apps as $a):
          $ts = TrustScore::calculate($pdo, (int)$a['tenant_id']);
          $appBadge = match ($a['status']) {
              'approved' => 'success',
              'rejected' => 'danger',
              'info_requested' => 'warning',
              default => 'info',
          };
        ?>
          <div class="rf-item-card <?= in_array($a['status'], ['pending', 'info_requested'], true) ? 'is-active' : '' ?>">
            <div class="rf-item-head">
              <div>
                <div class="rf-item-title">
                  <span><?= e($a['tenant_name']) ?></span>
                  <span class="badge badge-<?= e($ts['badge']) ?>">Trust <?= (int)$ts['score'] ?>/100</span>
                  <span class="badge badge-<?= $appBadge ?>"><?= ucfirst(str_replace('_', ' ', e($a['status']))) ?></span>
                </div>
                <div class="rf-item-meta">
                  <span><strong>Property:</strong> <?= e($a['property_title']) ?></span>
                  <span><strong>Job:</strong> <?= e($a['employment_info']) ?></span>
                  <span><strong>Income:</strong> <?= format_inr($a['monthly_income']) ?>/mo</span>
                  <span><strong>Move-in:</strong> <?= e($a['expected_move_in_date']) ?></span>
                  <span><strong>Occupants:</strong> <?= (int)$a['occupants_count'] ?></span>
                </div>
              </div>
              <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <?php if (!empty($a['id_document_path'])): ?>
                  <a href="<?= BASE_URL . '/' . e($a['id_document_path']) ?>" target="_blank" class="rf-doc-chip"><i class="fas fa-id-card"></i> ID Doc</a>
                <?php endif; ?>
                <?php if (!empty($a['supporting_doc_path'])): ?>
                  <a href="<?= BASE_URL . '/' . e($a['supporting_doc_path']) ?>" target="_blank" class="rf-doc-chip"><i class="fas fa-file-alt"></i> Supporting Doc</a>
                <?php endif; ?>
              </div>
            </div>

            <?php if (!empty($a['additional_info'])): ?>
              <div class="rf-subbox" style="font-size:0.84rem;">
                <strong>Notes / Tenant Reply:</strong> <?= nl2br(e($a['additional_info'])) ?>
              </div>
            <?php endif; ?>

            <?php if (in_array($a['status'], ['pending', 'info_requested'], true)): ?>
              <form method="POST" action="<?= BASE_URL ?>/owner/applications.php" class="rf-inline-form" style="margin-top:12px;">
                <?= csrf_field() ?>
                <input type="hidden" name="return_to" value="public/rental_flow.php?portal=owner&amp;tab=sec-applications#sec-applications">
                <input type="hidden" name="auto_message_option_present" value="1">
                <input type="hidden" name="app_id" value="<?= (int)$a['id'] ?>">
                <input type="text" name="owner_remarks" class="form-control rf-compact-input" placeholder="Remarks (optional)" style="flex:1;min-width:180px;">
                <button name="decision" value="approved" class="btn btn-success btn-sm">Approve</button>
                <button name="decision" value="info_requested" class="btn btn-warning btn-sm">Ask Info</button>
                <button name="decision" value="rejected" class="btn btn-danger btn-sm">Reject</button>
                <label style="font-size:0.78rem;color:var(--text-muted);display:flex;align-items:center;gap:5px;width:100%;">
                  <input type="checkbox" name="auto_send_message" value="1" <?= $autoMsgDefaultOn ? 'checked' : '' ?>>
                  Auto-send message to Owner &amp; Tenant when property is taken
                </label>
              </form>
            <?php elseif (!empty($a['owner_remarks'])): ?>
              <div style="margin-top:8px;font-size:0.82rem;color:var(--text-muted);"><strong>Remarks:</strong> <?= e($a['owner_remarks']) ?></div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <?php foreach ($apps as $a):
          $appBadge = match ($a['status']) {
              'approved' => 'success',
              'rejected' => 'danger',
              'info_requested' => 'warning',
              default => 'info',
          };
        ?>
          <div class="rf-item-card">
            <div class="rf-item-head">
              <div>
                <div class="rf-item-title">
                  <a href="<?= BASE_URL ?>/public/property_details.php?id=<?= (int)$a['property_id'] ?>"><?= e($a['property_title']) ?></a>
                  <span class="badge badge-<?= $appBadge ?>"><?= ucfirst(str_replace('_', ' ', e($a['status']))) ?></span>
                </div>
                <div class="rf-item-meta">
                  <span><strong>Rent:</strong> <?= format_inr($a['monthly_rent']) ?>/mo</span>
                  <span><strong>District:</strong> <?= e($a['district']) ?></span>
                  <span><strong>Move-in:</strong> <?= e($a['expected_move_in_date']) ?></span>
                </div>
              </div>
            </div>
            <?php if (!empty($a['owner_remarks'])): ?>
              <div class="rf-subbox" style="font-size:0.84rem;">
                <strong>Owner Remarks:</strong> <?= e($a['owner_remarks']) ?>
              </div>
            <?php endif; ?>
            <?php if ($a['status'] === 'info_requested'): ?>
              <form method="POST" action="<?= BASE_URL ?>/tenant/applications.php" enctype="multipart/form-data" class="rf-inline-form" style="margin-top:12px;">
                <?= csrf_field() ?>
                <input type="hidden" name="return_to" value="public/rental_flow.php?portal=tenant&amp;tab=sec-applications#sec-applications">
                <input type="hidden" name="action" value="reply_info">
                <input type="hidden" name="app_id" value="<?= (int)$a['id'] ?>">
                <input type="text" name="tenant_reply" class="form-control rf-compact-input" placeholder="Reply to owner..." style="flex:1;" required>
                <input type="file" name="supporting_doc" accept=".pdf,.jpg,.jpeg,.png" style="font-size:0.8rem;">
                <button type="submit" class="btn btn-primary btn-sm">Send Reply</button>
              </form>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>

    <!-- STEP 2: FINAL VISIT & QUALITY CHECK (Integrated Registration Verification) -->
    <section id="sec-quality" class="flow-section">
      <div class="rf-section-head">
        <h3><i class="fas fa-clipboard-check" style="color:var(--primary);"></i> 2. Final Visit &amp; Quality Check</h3>
        <span class="badge badge-primary">Required during tenancy registration</span>
      </div>
      <?php if (!$currentAgreements): ?>
        <div class="card">
          <p style="color:var(--text-muted);margin:0;">Final Visit &amp; Quality Check becomes available automatically once an application is approved and a rental agreement is generated.</p>
        </div>
      <?php else: ?>
        <?php foreach ($currentAgreements as $ca):
          $fq = $fqcByAgreement[(int)$ca['id']] ?? null;
          $fqStatus = $fq['status'] ?? 'not_submitted';
          $fqBadge = match ($fqStatus) {
              'confirmed' => ['Confirmed & Locked', 'success', 'fa-lock'],
              'pending_confirmation' => ['Awaiting Confirmation', 'warning', 'fa-hourglass-half'],
              'revision_requested' => ['Revision Requested', 'danger', 'fa-exclamation-circle'],
              default => ['Not Submitted Yet', 'secondary', 'fa-clipboard'],
          };
          $fqItems = $fq ? (json_decode($fq['items_json'], true) ?: []) : [];
        ?>
          <div class="rf-item-card <?= $fqStatus !== 'confirmed' ? 'is-active' : '' ?>">
            <div class="rf-item-head">
              <div>
                <div class="rf-item-title">
                  <span><?= e($ca['property_title']) ?></span>
                  <span class="badge badge-<?= $fqBadge[1] ?>"><i class="fas <?= $fqBadge[2] ?>"></i> <?= $fqBadge[0] ?></span>
                </div>
                <div class="rf-item-meta">
                  <span><strong>Agreement:</strong> <?= e($ca['agreement_code']) ?></span>
                  <span><strong><?= $isOwner ? 'Tenant' : 'Owner' ?>:</strong> <?= e($isOwner ? $ca['tenant_name'] : $ca['owner_name']) ?></span>
                  <?php if ($fq): ?>
                    <span><strong>Submitted by:</strong> <?= e($fq['submitted_name']) ?> (<?= e($fq['visit_date']) ?>)</span>
                    <span><strong>Items Logged:</strong> <?= count($fqItems) ?></span>
                  <?php endif; ?>
                </div>
              </div>
              <a href="<?= BASE_URL ?>/public/final_quality_check.php?agreement_id=<?= (int)$ca['id'] ?>&amp;portal=<?= e($portalParam) ?>" class="btn btn-<?= $fqStatus === 'confirmed' ? 'outline' : 'primary' ?> btn-sm">
                <i class="fas fa-clipboard-check"></i> <?= $fqStatus === 'confirmed' ? 'View Locked Checklist' : 'Open / Confirm Checklist' ?> &rarr;
              </a>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>

    <!-- STEP 3: AGREEMENTS & E-SIGN -->
    <section id="sec-agreements" class="flow-section">
      <div class="rf-section-head">
        <h3><i class="fas fa-file-contract" style="color:var(--primary);"></i> 3. Agreements &amp; E-Sign</h3>
        <div style="display:flex;gap:8px;">
          <span class="badge badge-success"><?= count($currentAgreements) ?> Active / New</span>
          <span class="badge badge-secondary"><?= count($pastAgreements) ?> History</span>
        </div>
      </div>

      <?php if (!$agreements): ?>
        <div class="card"><p style="color:var(--text-muted);margin:0;">Agreements appear automatically once an application is approved.</p></div>
      <?php else: ?>
        <?php if ($currentAgreements): ?>
          <?php foreach ($currentAgreements as $a) { $renderAgreementCard($a, false); } ?>
        <?php else: ?>
          <div class="card" style="margin-bottom:14px;">
            <p style="color:var(--text-muted);margin:0;">No active agreements right now. Check Past Agreements History below.</p>
          </div>
        <?php endif; ?>

        <?php if ($pastAgreements): ?>
          <details class="card" style="margin-top:12px;" <?= !$currentAgreements ? 'open' : '' ?>>
            <summary style="cursor:pointer;font-weight:700;display:flex;align-items:center;justify-content:space-between;list-style:none;">
              <span><i class="fas fa-history" style="color:var(--text-muted);"></i> Past Agreements History (<?= count($pastAgreements) ?>)</span>
              <span style="font-size:0.82rem;color:var(--text-muted);">Show / Hide</span>
            </summary>
            <div style="margin-top:14px;">
              <?php foreach ($pastAgreements as $a) { $renderAgreementCard($a, true); } ?>
            </div>
          </details>
        <?php endif; ?>
      <?php endif; ?>
    </section>

    <!-- STEP 3: ADVANCE & RENT -->
    <section id="sec-rent" class="flow-section">
      <div class="rf-section-head">
        <h3><i class="fas fa-rupee-sign" style="color:var(--primary);"></i> 4. <?= $isOwner ? 'Advance & Rent Ledger' : 'Advance & Rent Payments' ?></h3>
        <button onclick="window.print()" class="btn btn-outline btn-sm no-print"><i class="fas fa-print"></i> Print Statement</button>
      </div>

      <div class="rf-kpi-bar no-print">
        <div class="rf-kpi-pill"><strong>Paid:</strong> <span style="color:var(--success);font-weight:700;"><?= format_inr($paidTotal) ?></span></div>
        <div class="rf-kpi-pill"><strong>Due / Pending:</strong> <span style="color:var(--<?= $dueTotal > 0 ? 'warning' : 'text-muted' ?>);font-weight:700;"><?= format_inr($dueTotal) ?></span></div>
        <?php if ($verifyPendingCount > 0): ?>
          <div class="rf-kpi-pill"><span class="badge badge-warning"><?= $verifyPendingCount ?> Awaiting Verification</span></div>
        <?php endif; ?>
      </div>

      <?php if ($isOwner && !empty($activeAgreements)): ?>
        <form method="POST" action="<?= BASE_URL ?>/owner/rent.php" class="card no-print rf-inline-form" style="margin-bottom:16px;">
          <?= csrf_field() ?>
          <input type="hidden" name="return_to" value="public/rental_flow.php?portal=owner&amp;tab=sec-rent#sec-rent">
          <input type="hidden" name="action" value="generate_rent">
          <strong style="font-size:0.88rem;">Generate Rent:</strong>
          <select name="agreement_id" class="form-control rf-compact-input">
            <?php foreach ($activeAgreements as $ag): ?><option value="<?= (int)$ag['id'] ?>"><?= e($ag['agreement_code']) ?> – <?= e($ag['property_title']) ?></option><?php endforeach; ?>
          </select>
          <input type="month" name="billing_month" class="form-control rf-compact-input" value="<?= date('Y-m') ?>" required>
          <button type="submit" class="btn btn-primary btn-sm">Generate Invoice</button>
        </form>
      <?php endif; ?>

      <div class="card table-wrap">
        <?php if ($isOwner): ?>
          <table class="data-table">
            <thead><tr><th>Type / Month</th><th>Property &amp; Tenant</th><th>Amount</th><th>Due Date</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
              <?php if (!$payments): ?>
                <tr><td colspan="6" style="color:var(--text-muted);">No rent or advance entries yet.</td></tr>
              <?php else: ?>
                <?php foreach ($payments as $r): ?>
                  <tr>
                    <td>
                      <?= $r['billing_month'] === 'ADVANCE' ? '<span class="badge badge-coral">Advance Deposit</span>' : '<strong>' . e($r['billing_month']) . '</strong>' ?>
                    </td>
                    <td><?= e($r['property_title']) ?><br><small style="color:var(--text-muted);"><?= e($r['tenant_name']) ?></small></td>
                    <td><strong><?= format_inr($r['amount']) ?></strong></td>
                    <td><?= e($r['due_date']) ?></td>
                    <td><span class="badge badge-<?= $r['status']==='paid'?'success':($r['status']==='overdue'?'danger':'warning') ?>"><?= e($r['status']) ?></span></td>
                    <td>
                      <?php if ($r['record_id']): ?>
                        <div style="font-size:0.8rem;margin-bottom:4px;"><?= e($r['payment_method']) ?>: <code><?= e($r['transaction_ref']) ?></code></div>
                        <?php if ($r['status'] === 'paid'): ?>
                          <a href="<?= BASE_URL ?>/tenant/rent_receipt.php?id=<?= (int)$r['id'] ?>" class="btn btn-outline btn-sm">HRA Receipt</a>
                        <?php elseif ($r['rec_status'] === 'submitted'): ?>
                          <form method="POST" action="<?= BASE_URL ?>/owner/rent.php" style="display:flex;gap:6px;flex-wrap:wrap;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="return_to" value="public/rental_flow.php?portal=owner&amp;tab=sec-rent#sec-rent">
                            <input type="hidden" name="action" value="verify_payment">
                            <input type="hidden" name="record_id" value="<?= (int)$r['record_id'] ?>">
                            <button name="decision" value="verified" class="btn btn-success btn-sm">Verify &amp; Mark Paid</button>
                            <button name="decision" value="rejected" class="btn btn-danger btn-sm">Reject</button>
                          </form>
                        <?php endif; ?>
                      <?php else: ?>
                        <small style="color:var(--text-muted);">Awaiting payment</small>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        <?php else: ?>
          <table class="data-table">
            <thead><tr><th>Type / Month</th><th>Property</th><th>Amount</th><th>Due Date</th><th>Status</th><th>Payment / Receipt</th></tr></thead>
            <tbody>
              <?php if (!$payments): ?>
                <tr><td colspan="6" style="color:var(--text-muted);">Advance and monthly rent appear automatically once an agreement is active.</td></tr>
              <?php else: ?>
                <?php foreach ($payments as $r): ?>
                  <tr>
                    <td>
                      <?= $r['billing_month'] === 'ADVANCE' ? '<span class="badge badge-coral">Advance Deposit</span>' : '<strong>' . e($r['billing_month']) . '</strong>' ?>
                    </td>
                    <td><?= e($r['property_title']) ?></td>
                    <td><strong><?= format_inr($r['amount']) ?></strong></td>
                    <td><?= e($r['due_date']) ?></td>
                    <td><span class="badge badge-<?= $r['status']==='paid'?'success':($r['status']==='overdue'?'danger':'warning') ?>"><?= e($r['status']) ?></span></td>
                    <td>
                      <?php if (in_array($r['status'], ['pending', 'overdue'], true)): ?>
                        <button type="button" class="btn btn-primary btn-sm" onclick="openPayModal(<?= (int)$r['id'] ?>, '<?= e($r['billing_month']) ?>', <?= (float)$r['amount'] ?>)">
                          <i class="fas fa-bolt"></i> Pay Online
                        </button>
                        <details style="margin-top:6px;">
                          <summary style="cursor:pointer;font-size:0.78rem;color:var(--text-muted);">Or upload manual payment</summary>
                          <form method="POST" action="<?= BASE_URL ?>/tenant/rent.php" enctype="multipart/form-data" class="rf-inline-form" style="margin-top:6px;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="return_to" value="public/rental_flow.php?portal=tenant&amp;tab=sec-rent#sec-rent">
                            <input type="hidden" name="action" value="submit_payment">
                            <input type="hidden" name="rent_payment_id" value="<?= (int)$r['id'] ?>">
                            <select name="payment_method" class="form-control rf-compact-input" style="min-width:100px;">
                              <option>UPI</option><option>Bank Transfer</option><option>Cash</option><option>Cheque</option>
                            </select>
                            <input type="text" name="transaction_ref" class="form-control rf-compact-input" placeholder="Ref No. *" style="min-width:110px;" required>
                            <input type="file" name="receipt" style="font-size:0.76rem;max-width:150px;">
                            <button type="submit" class="btn btn-outline btn-sm">Submit</button>
                          </form>
                        </details>
                      <?php elseif ($r['status'] === 'paid'): ?>
                        <a href="<?= BASE_URL ?>/tenant/rent_receipt.php?id=<?= (int)$r['id'] ?>" class="btn btn-forest btn-sm">
                          <i class="fas fa-file-invoice"></i> HRA Receipt
                        </a>
                        <div style="font-size:0.76rem;color:var(--text-muted);margin-top:4px;">Ref: <code><?= e($r['transaction_ref']) ?></code></div>
                      <?php else: ?>
                        <small style="color:var(--text-muted);">Ref: <code><?= e($r['transaction_ref']) ?></code> (Pending verification)</small>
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
      <!-- STEP 4: POLICE VERIFICATION -->
      <section id="sec-police" class="flow-section">
        <div class="rf-section-head no-print">
          <h3><i class="fas fa-shield-alt" style="color:var(--primary);"></i> 5. Kerala Police Tenant Form</h3>
          <?php if ($policeAgreements): ?>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
              <form method="GET" action="<?= BASE_URL ?>/public/rental_flow.php#sec-police" style="margin:0;">
                <input type="hidden" name="portal" value="owner">
                <input type="hidden" name="tab" value="sec-police">
                <select name="agreement_id" class="form-control rf-compact-input" onchange="this.form.submit()">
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
          <div class="card"><p style="color:var(--text-muted);margin:0;">No rental agreements found to generate a police verification form.</p></div>
        <?php else: ?>
          <div class="card" style="padding:30px;max-width:820px;">
            <div style="text-align:center;border-bottom:2px solid var(--primary);padding-bottom:14px;margin-bottom:20px;">
              <h3 style="margin:0;color:var(--primary);">KERALA POLICE – TENANT / OCCUPANT INTIMATION FORM</h3>
              <div style="font-size:0.84rem;color:var(--text-muted);">Station House Officer, Local Police Station, <?= e($selectedPv['district']) ?> District</div>
            </div>

            <div class="table-wrap">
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
            </div>

            <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-top:36px;font-size:0.9rem;">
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
        <input type="hidden" name="return_to" value="public/rental_flow.php?portal=tenant&amp;tab=sec-rent#sec-rent">
        <input type="hidden" name="action" value="gateway_pay">
        <input type="hidden" name="rent_payment_id" id="payModalRpId">
        <button type="submit" class="btn btn-primary" style="width:100%;">Confirm &amp; Pay Now</button>
      </form>
    </div>
  </div>
<?php endif; ?>

<script>
const validSections = ['sec-applications', 'sec-quality', 'sec-agreements', 'sec-rent', 'sec-police'];

function activateFlowTab(target) {
  document.querySelectorAll('.flow-tab-btn').forEach(b => {
    b.classList.toggle('active', b.dataset.target === target);
  });
  document.querySelectorAll('.flow-section').forEach(sec => {
    sec.style.display = (target === 'all' || sec.id === target) ? '' : 'none';
  });
}

document.querySelectorAll('.flow-tab-btn').forEach(btn => {
  btn.addEventListener('click', () => activateFlowTab(btn.dataset.target));
});

function resolveInitialTab() {
  const tabParam = new URLSearchParams(window.location.search).get('tab');
  const hashId = location.hash.replace('#', '');
  if (tabParam && (tabParam === 'all' || validSections.includes(tabParam))) {
    activateFlowTab(tabParam);
  } else if (hashId && validSections.includes(hashId)) {
    activateFlowTab(hashId);
  } else {
    activateFlowTab('sec-applications');
  }
}

document.addEventListener('DOMContentLoaded', resolveInitialTab);
window.addEventListener('hashchange', () => {
  const hashId = location.hash.replace('#', '');
  if (hashId && validSections.includes(hashId)) {
    activateFlowTab(hashId);
  }
});

<?php if (!$isOwner): ?>
function openPayModal(id, month, amt) {
  document.getElementById('payModalRpId').value = id;
  document.getElementById('payModalDesc').textContent = 'Paying ' + (month === 'ADVANCE' ? 'Advance Deposit' : 'monthly rent for ' + month);
  document.getElementById('payModalAmt').textContent = '₹' + Number(amt).toLocaleString('en-IN');
  document.getElementById('payModal').style.display = 'grid';
}
<?php if (!empty($_SESSION['celebrate_confetti'])): unset($_SESSION['celebrate_confetti']); ?>
document.addEventListener('DOMContentLoaded', () => SmartHome.confetti());
<?php endif; ?>
<?php endif; ?>
</script>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
