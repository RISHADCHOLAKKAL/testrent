<?php
require_once __DIR__ . '/../config/config.php';
$user = require_login();
$pdo = getDB();
$uid = (int)$user['id'];

// Ensure table exists even if upgrade_v4.sql hasn't been imported manually
$pdo->exec("
    CREATE TABLE IF NOT EXISTS `final_quality_checks` (
      `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `agreement_id` INT UNSIGNED NOT NULL,
      `property_id` INT UNSIGNED NOT NULL,
      `submitted_by` INT UNSIGNED NOT NULL,
      `submitted_role` ENUM('owner', 'tenant') NOT NULL,
      `visit_date` DATE NOT NULL,
      `items_json` TEXT NOT NULL,
      `overall_notes` TEXT NULL,
      `status` ENUM('pending_confirmation', 'confirmed', 'revision_requested') NOT NULL DEFAULT 'pending_confirmation',
      `confirmed_by` INT UNSIGNED NULL,
      `confirmed_at` DATETIME NULL,
      `opposite_remarks` TEXT NULL,
      `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      UNIQUE KEY `uq_fqc_agr` (`agreement_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

// Fetch all agreements for this user (or admin)
$portalParam = $_GET['portal'] ?? '';
$isOwnerView = ($portalParam === 'owner') || ($portalParam !== 'tenant' && user_can_act_as($user, 'owner'));
$dashSection = $user['role'] === 'admin' ? 'admin' : ($isOwnerView ? 'owner' : 'tenant');

$agrsStmt = $pdo->prepare('
    SELECT ra.id, ra.agreement_code, ra.property_id, ra.owner_id, ra.tenant_id, ra.status AS agr_status,
           p.title AS property_title, p.locality, p.district,
           o.full_name AS owner_name, t.full_name AS tenant_name,
           fqc.status AS fqc_status
    FROM rental_agreements ra
    JOIN properties p ON p.id = ra.property_id
    JOIN users o ON o.id = ra.owner_id
    JOIN users t ON t.id = ra.tenant_id
    LEFT JOIN final_quality_checks fqc ON fqc.agreement_id = ra.id
    WHERE (ra.owner_id = ? OR ra.tenant_id = ? OR ? = "admin")
    ORDER BY ra.created_at DESC
');
$agrsStmt->execute([$uid, $uid, $user['role']]);
$allAgreements = $agrsStmt->fetchAll();

$agrId = (int)($_POST['agreement_id'] ?? $_GET['agreement_id'] ?? ($allAgreements[0]['id'] ?? 0));
$agr = null;
foreach ($allAgreements as $row) {
    if ((int)$row['id'] === $agrId) {
        $agr = $row;
        break;
    }
}

$myRole = $agr ? (($uid === (int)$agr['owner_id']) ? 'owner' : 'tenant') : $dashSection;
$otherId = $agr ? (($myRole === 'owner') ? (int)$agr['tenant_id'] : (int)$agr['owner_id']) : 0;

$checkItemsList = [
    'Walls & Paint',
    'Doors & Windows',
    'Electricals, Fans & Lights',
    'Plumbing & Taps',
    'Water Supply & Motor',
    'Kitchen & Appliances',
    'Keys, Locks & Security',
    'Cleanliness & Surroundings',
];

$fqc = null;
if ($agr) {
    $fqcStmt = $pdo->prepare('SELECT fqc.*, su.full_name AS submitted_name, cu.full_name AS confirmed_name FROM final_quality_checks fqc JOIN users su ON su.id = fqc.submitted_by LEFT JOIN users cu ON cu.id = fqc.confirmed_by WHERE fqc.agreement_id = ? LIMIT 1');
    $fqcStmt->execute([$agrId]);
    $fqc = $fqcStmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $agr) {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($fqc && $fqc['status'] === 'confirmed') {
        flash_set('info', 'This Final Visit & Quality Check is already confirmed and locked.');
        redirect('public/final_quality_check.php?agreement_id=' . $agrId);
    }

    if ($action === 'submit_check' && (!$fqc || $fqc['status'] === 'revision_requested' || ($fqc['status'] === 'pending_confirmation' && (int)$fqc['submitted_by'] === $uid))) {
        $visitDate = $_POST['visit_date'] ?: date('Y-m-d');
        $overallNotes = trim($_POST['overall_notes'] ?? '');
        $itemsData = [];
        foreach ($checkItemsList as $idx => $label) {
            $itemsData[] = [
                'item'   => $label,
                'status' => $_POST['item_status'][$idx] ?? 'Good',
                'notes'  => trim($_POST['item_notes'][$idx] ?? ''),
            ];
        }
        $json = json_encode($itemsData);

        if ($fqc) {
            $pdo->prepare("UPDATE final_quality_checks SET submitted_by=?, submitted_role=?, visit_date=?, items_json=?, overall_notes=?, status='pending_confirmation', confirmed_by=NULL, confirmed_at=NULL WHERE id=?")
                ->execute([$uid, $myRole, $visitDate, $json, $overallNotes, $fqc['id']]);
        } else {
            $pdo->prepare("INSERT INTO final_quality_checks (agreement_id, property_id, submitted_by, submitted_role, visit_date, items_json, overall_notes, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending_confirmation')")
                ->execute([$agrId, $agr['property_id'], $uid, $myRole, $visitDate, $json, $overallNotes]);
        }
        add_notification($pdo, $otherId, 'agreement', 'Confirm Final Visit & Quality Check', $user['full_name'] . ' submitted the final quality/items check for ' . $agr['property_title'] . '. Please confirm before signing.', 'public/final_quality_check.php?agreement_id=' . $agrId);
        flash_set('success', 'Final Visit & Quality Check submitted! Waiting for the opposite party to confirm.');
        redirect('public/final_quality_check.php?agreement_id=' . $agrId);
    }

    if ($action === 'confirm_check' && $fqc && ((int)$fqc['submitted_by'] !== $uid || $fqc['submitted_role'] !== $myRole)) {
        $oppRemarks = trim($_POST['opposite_remarks'] ?? '');
        $pdo->prepare("UPDATE final_quality_checks SET status='confirmed', confirmed_by=?, confirmed_at=NOW(), opposite_remarks=? WHERE id=?")
            ->execute([$uid, $oppRemarks, $fqc['id']]);
        add_notification($pdo, (int)$fqc['submitted_by'], 'agreement', 'Quality Check Confirmed!', $user['full_name'] . ' confirmed the Final Visit & Quality Check for ' . $agr['property_title'] . '. Proceed to Agreement E-Sign.', 'public/agreement_esign.php?id=' . $agrId);
        flash_set('success', 'Final Visit & Quality Check confirmed and locked! You can now proceed to Agreement & E-Sign.');
        redirect('public/final_quality_check.php?agreement_id=' . $agrId . '&portal=' . urlencode($dashSection));
    }

    if ($action === 'request_revision' && $fqc && ((int)$fqc['submitted_by'] !== $uid || $fqc['submitted_role'] !== $myRole)) {
        $oppRemarks = trim($_POST['opposite_remarks'] ?? 'Please update item details.');
        $pdo->prepare("UPDATE final_quality_checks SET status='revision_requested', opposite_remarks=? WHERE id=?")
            ->execute([$oppRemarks, $fqc['id']]);
        add_notification($pdo, (int)$fqc['submitted_by'], 'agreement', 'Quality Check Revision Requested', $user['full_name'] . ' requested a revision: ' . $oppRemarks, 'public/final_quality_check.php?agreement_id=' . $agrId);
        flash_set('warning', 'Revision requested. The submitting party has been notified.');
        redirect('public/final_quality_check.php?agreement_id=' . $agrId);
    }
}

$existingItems = $fqc ? (json_decode($fqc['items_json'], true) ?: []) : [];
$activeMenu = 'rental_flow';
$pageTitle = '2. Final Visit & Quality Check – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:16px;">
      <div>
        <a href="<?= BASE_URL ?>/public/rental_flow.php?portal=<?= e($dashSection) ?>&amp;tab=sec-quality#sec-quality" style="font-size:0.82rem;font-weight:700;display:inline-flex;align-items:center;gap:5px;margin-bottom:4px;">&larr; Back to Applications &amp; Docs</a>
        <h2 style="margin:0;">2. Final Visit &amp; Quality / Items Check</h2>
        <p style="margin:4px 0 0;color:var(--text-muted);font-size:0.9rem;">Verify property condition &amp; items from both Owner and Tenant sides before signing the Agreement.</p>
      </div>
      <?php if ($allAgreements): ?>
        <form method="GET" style="margin:0;">
          <select name="agreement_id" class="form-control fqc-select" onchange="this.form.submit()" style="min-width:260px;">
            <?php foreach ($allAgreements as $agOpt): ?>
              <option value="<?= (int)$agOpt['id'] ?>" <?= (int)$agOpt['id']===$agrId?'selected':'' ?>>
                <?= e($agOpt['agreement_code']) ?> – <?= e($agOpt['property_title']) ?> (<?= e($agOpt['fqc_status'] ?: 'Pending') ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </form>
      <?php endif; ?>
    </div>

    <?php $flowStep = 2; $flowRole = $myRole; require ROOT_PATH . '/includes/rental_flow_stepper.php'; ?>

    <?php if (!$agr): ?>
      <div class="card">
        <h3 style="margin-top:0;">No Agreements Ready for Final Quality Check</h3>
        <p style="color:var(--text-muted);">Once an Owner approves a rental application in Step 1, the deal automatically moves here for mutual Final Visit &amp; Quality Verification.</p>
        <a href="<?= BASE_URL ?>/<?= $dashSection === 'owner' ? 'owner/applications.php' : 'tenant/applications.php' ?>" class="btn btn-primary btn-sm">Go to Step 1: Applications &rarr;</a>
      </div>
    <?php else: ?>
      <!-- Deal Overview Card -->
      <div class="card" style="margin-bottom:20px;">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
          <div>
            <div style="font-size:0.8rem;color:var(--text-muted);font-weight:700;text-transform:uppercase;">Deal Reference: <?= e($agr['agreement_code']) ?></div>
            <h3 style="margin:4px 0;"><?= e($agr['property_title']) ?></h3>
            <div style="font-size:0.88rem;color:var(--text-muted);">
              <i class="fas fa-map-marker-alt" style="color:var(--coral);"></i> <?= e($agr['locality']) ?>, <?= e($agr['district']) ?> &bull;
              Owner (Seller): <strong><?= e($agr['owner_name']) ?></strong> &bull;
              Tenant (Customer): <strong><?= e($agr['tenant_name']) ?></strong>
            </div>
          </div>
          <div>
            <?php if ($fqc && $fqc['status'] === 'confirmed'): ?>
              <span class="badge badge-success" style="font-size:0.86rem;padding:8px 14px;"><i class="fas fa-lock"></i> CONFIRMED &amp; LOCKED</span>
            <?php elseif ($fqc && $fqc['status'] === 'pending_confirmation'): ?>
              <span class="badge badge-warning" style="font-size:0.86rem;padding:8px 14px;"><i class="fas fa-hourglass-half"></i> AWAITING OPPOSITE PARTY</span>
            <?php elseif ($fqc && $fqc['status'] === 'revision_requested'): ?>
              <span class="badge badge-danger" style="font-size:0.86rem;padding:8px 14px;"><i class="fas fa-exclamation-circle"></i> REVISION REQUESTED</span>
            <?php else: ?>
              <span class="badge badge-secondary" style="font-size:0.86rem;padding:8px 14px;">NOT SUBMITTED YET</span>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Main Quality Check Card -->
      <div class="card">
        <?php if ($fqc && $fqc['status'] === 'confirmed'): ?>
          <div class="alert alert-success">
            <i class="fas fa-lock"></i>
            <span><strong>Confirmed &amp; Locked:</strong> Submitted by <strong><?= e($fqc['submitted_name']) ?></strong> (<?= ucfirst(e($fqc['submitted_role'])) ?>) on <?= e($fqc['visit_date']) ?> and confirmed by <strong><?= e($fqc['confirmed_name']) ?></strong> on <?= e($fqc['confirmed_at']) ?>. This record is permanently locked and included in the Agreement.</span>
          </div>

          <div class="table-wrap" style="margin-bottom:18px;">
            <table class="data-table">
              <thead><tr><th>Item / Quality Check</th><th>Verified Condition</th><th>Remarks / Details</th></tr></thead>
              <tbody>
                <?php foreach ($existingItems as $it): ?>
                  <tr>
                    <td><strong><?= e($it['item']) ?></strong></td>
                    <td><span class="badge badge-<?= $it['status']==='Good'?'success':($it['status']==='Fair'?'info':'warning') ?>"><?= e($it['status']) ?></span></td>
                    <td><?= e($it['notes'] ?: '-') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <?php if ($fqc['overall_notes'] || $fqc['opposite_remarks']): ?>
            <div class="code-box-soft" style="margin-bottom:18px;font-size:0.9rem;">
              <?php if ($fqc['overall_notes']): ?><div><strong>Submitter Notes:</strong> <?= nl2br(e($fqc['overall_notes'])) ?></div><?php endif; ?>
              <?php if ($fqc['opposite_remarks']): ?><div><strong>Confirmation Remarks:</strong> <?= nl2br(e($fqc['opposite_remarks'])) ?></div><?php endif; ?>
            </div>
          <?php endif; ?>

          <a href="<?= BASE_URL ?>/public/agreement_esign.php?id=<?= $agrId ?>" class="btn btn-primary">
            <i class="fas fa-pen-nib"></i> Proceed to Step 3: Agreement &amp; E-Sign &rarr;
          </a>

        <?php elseif ($fqc && $fqc['status'] === 'pending_confirmation' && (int)$fqc['submitted_by'] !== $uid): ?>
          <div class="alert alert-info">
            <i class="fas fa-user-check"></i>
            <span><strong><?= e($fqc['submitted_name']) ?></strong> (<?= ucfirst(e($fqc['submitted_role'])) ?>) completed the Final Visit on <strong><?= e($fqc['visit_date']) ?></strong>. Please review and confirm these items to unlock Agreement E-Signing.</span>
          </div>

          <div class="table-wrap" style="margin-bottom:18px;">
            <table class="data-table">
              <thead><tr><th>Item / Quality Check</th><th>Condition</th><th>Details / Notes</th></tr></thead>
              <tbody>
                <?php foreach ($existingItems as $it): ?>
                  <tr>
                    <td><strong><?= e($it['item']) ?></strong></td>
                    <td><span class="badge badge-<?= $it['status']==='Good'?'success':($it['status']==='Fair'?'info':'warning') ?>"><?= e($it['status']) ?></span></td>
                    <td><?= e($it['notes'] ?: '-') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <?php if ($fqc['overall_notes']): ?>
            <div class="code-box-soft" style="margin-bottom:16px;font-size:0.9rem;"><strong>Overall Notes:</strong> <?= nl2br(e($fqc['overall_notes'])) ?></div>
          <?php endif; ?>

          <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="agreement_id" value="<?= $agrId ?>">
            <div class="form-group">
              <label class="form-label">Confirmation / Revision Remarks (Optional)</label>
              <input type="text" name="opposite_remarks" class="form-control" placeholder="e.g. Verified all items & keys during final visit">
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
              <button type="submit" name="action" value="confirm_check" class="btn btn-success"><i class="fas fa-check-double"></i> Confirm &amp; Lock Quality Check &rarr;</button>
              <button type="submit" name="action" value="request_revision" class="btn btn-danger"><i class="fas fa-undo"></i> Request Revision</button>
            </div>
          </form>

        <?php else: ?>
          <?php if ($fqc && $fqc['status'] === 'pending_confirmation'): ?>
            <div class="alert alert-warning">
              <i class="fas fa-clock"></i>
              <span><strong>Waiting for Confirmation:</strong> Your Final Visit &amp; Quality Check has been sent to the opposite party. Once they confirm, it will lock and unlock Agreement signing.</span>
            </div>
          <?php elseif ($fqc && $fqc['status'] === 'revision_requested'): ?>
            <div class="alert alert-danger">
              <i class="fas fa-exclamation-triangle"></i>
              <span><strong>Revision Requested:</strong> <?= e($fqc['opposite_remarks']) ?></span>
            </div>
          <?php endif; ?>

          <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="agreement_id" value="<?= $agrId ?>">
            <input type="hidden" name="action" value="submit_check">
            <div class="grid grid-2" style="margin-bottom:12px;">
              <div class="form-group">
                <label class="form-label">Final Visit Date *</label>
                <input type="date" name="visit_date" class="form-control" value="<?= e($fqc['visit_date'] ?? date('Y-m-d')) ?>" required>
              </div>
              <div class="form-group">
                <label class="form-label">Submitting As</label>
                <input type="text" class="form-control" value="<?= ucfirst(e($myRole)) ?> (<?= e($user['full_name']) ?>)" disabled>
              </div>
            </div>

            <div class="table-wrap">
              <table class="data-table">
                <thead><tr><th>Quality / Item</th><th>Condition</th><th>Item Details / Notes</th></tr></thead>
                <tbody>
                  <?php foreach ($checkItemsList as $idx => $label):
                    $prev = $existingItems[$idx] ?? ['status' => 'Good', 'notes' => ''];
                  ?>
                    <tr>
                      <td><strong><?= e($label) ?></strong></td>
                      <td>
                        <select name="item_status[<?= $idx ?>]" class="form-control" style="padding:6px;">
                          <?php foreach (['Good', 'Fair', 'Needs Repair'] as $opt): ?>
                            <option value="<?= e($opt) ?>" <?= ($prev['status'] ?? '')===$opt?'selected':'' ?>><?= e($opt) ?></option>
                          <?php endforeach; ?>
                        </select>
                      </td>
                      <td><input type="text" name="item_notes[<?= $idx ?>]" class="form-control" value="<?= e($prev['notes'] ?? '') ?>" placeholder="Details, count, or fixes needed..."></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>

            <div class="form-group" style="margin-top:14px;">
              <label class="form-label">Overall Quality &amp; Final Visit Notes</label>
              <textarea name="overall_notes" class="form-control" rows="2" placeholder="Mention keys, meter readings, or any agreed items..."><?= e($fqc['overall_notes'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Submit Final Visit &amp; Quality Check</button>
          </form>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
