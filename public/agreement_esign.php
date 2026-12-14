<?php
require_once __DIR__ . '/../config/config.php';
$user = require_login();
$pdo = getDB();
$uid = (int)$user['id'];
$agrId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('
    SELECT ra.*, p.title AS property_title, p.full_address, p.district, p.locality, p.pincode,
           o.full_name AS owner_name, o.mobile AS owner_mobile, o.email AS owner_email,
           t.full_name AS tenant_name, t.mobile AS tenant_mobile, t.email AS tenant_email
    FROM rental_agreements ra
    JOIN properties p ON p.id = ra.property_id
    JOIN users o ON o.id = ra.owner_id
    JOIN users t ON t.id = ra.tenant_id
    WHERE ra.id = ? AND (ra.owner_id = ? OR ra.tenant_id = ? OR ? = "admin")
    LIMIT 1
');
$stmt->execute([$agrId, $uid, $uid, $user['role']]);
$agr = $stmt->fetch();

if (!$agr) {
    flash_set('danger', 'Rental agreement not found.');
    redirect('index.php');
}

$fqcStmt = $pdo->prepare('SELECT ra.id AS agreement_id, ra.fqc_submitted_by AS submitted_by, ra.fqc_submitted_role AS submitted_role, ra.fqc_visit_date AS visit_date, ra.fqc_items_json AS items_json, ra.fqc_overall_notes AS overall_notes, ra.fqc_status AS status, ra.fqc_confirmed_by AS confirmed_by, ra.fqc_confirmed_at AS confirmed_at, ra.fqc_opposite_remarks AS opposite_remarks, su.full_name AS submitted_name, cu.full_name AS confirmed_name FROM rental_agreements ra LEFT JOIN users su ON su.id = ra.fqc_submitted_by LEFT JOIN users cu ON cu.id = ra.fqc_confirmed_by WHERE ra.id = ? AND ra.fqc_status IS NOT NULL LIMIT 1');
$fqcStmt->execute([$agrId]);
$fqc = $fqcStmt->fetch();
$isQualityConfirmed = ($fqc && $fqc['status'] === 'confirmed');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_signature') {
    require_csrf();
    if (!$isQualityConfirmed) {
        flash_set('warning', 'Both Owner and Tenant must complete and confirm the Final Visit & Quality Check before signing the agreement.');
        redirect('public/final_quality_check.php?agreement_id=' . $agrId);
    }
    $sigData = trim($_POST['signature_data'] ?? '');
    if (str_starts_with($sigData, 'data:image/png;base64,')) {
        if ($uid === (int)$agr['owner_id']) {
            $pdo->prepare('UPDATE rental_agreements SET owner_signature_data = ?, owner_signed_at = NOW() WHERE id = ?')->execute([$sigData, $agrId]);
            add_notification($pdo, (int)$agr['tenant_id'], 'agreement', 'Agreement Signed by Owner', 'Owner signed agreement ' . $agr['agreement_code'], 'public/agreement_esign.php?id=' . $agrId);
        } elseif ($uid === (int)$agr['tenant_id']) {
            $pdo->prepare('UPDATE rental_agreements SET tenant_signature_data = ?, tenant_signed_at = NOW() WHERE id = ?')->execute([$sigData, $agrId]);
            add_notification($pdo, (int)$agr['owner_id'], 'agreement', 'Agreement Signed by Tenant', 'Tenant signed agreement ' . $agr['agreement_code'], 'public/agreement_esign.php?id=' . $agrId);
        }
        $_SESSION['celebrate_confetti'] = true;
        $bothSigned = ($uid === (int)$agr['owner_id'] && !empty($agr['tenant_signature_data']))
                   || ($uid === (int)$agr['tenant_id'] && !empty($agr['owner_signature_data']));

        if ($bothSigned) {
            if (get_system_setting($pdo, 'auto_message_on_property_taken', '1') === '1') {
                send_property_taken_messages($pdo, (int)$agr['property_id'], (int)$agr['owner_id'], (int)$agr['tenant_id'], $agr['property_title'], $agr['agreement_code'], 'OCCUPIED', $agr['start_date']);
            }
            flash_set('success', 'Agreement fully signed by both parties! Proceeding to Step 3: Advance & Rent Payment.');
            redirect($uid === (int)$agr['tenant_id'] ? 'tenant/rent.php' : 'owner/rent.php');
        } else {
            flash_set('success', 'Your digital signature is saved! Waiting for the other party to sign.');
            redirect('public/agreement_esign.php?id=' . $agrId);
        }
    }
    redirect('public/agreement_esign.php?id=' . $agrId);
}

$pageTitle = 'Kerala Rental Agreement & E-Signature – ' . $agr['agreement_code'];
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="container" style="max-width:860px;margin:30px auto;">
  <?php $flowStep = 3; $flowRole = ($uid === (int)$agr['owner_id']) ? 'owner' : 'tenant'; require ROOT_PATH . '/includes/rental_flow_stepper.php'; ?>
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;" class="no-print">
    <a href="javascript:history.back()" class="btn btn-outline btn-sm">&larr; Back</a>
    <button onclick="window.print()" class="btn btn-primary btn-sm"><i class="fas fa-file-pdf"></i> Print / Save as PDF</button>
  </div>

  <div class="card" style="padding:36px;">
    <div style="text-align:center;border-bottom:2px solid var(--primary);padding-bottom:16px;margin-bottom:22px;">
      <h2 style="margin:0;color:var(--primary);">RESIDENTIAL RENTAL AGREEMENT (KERALA)</h2>
      <div style="font-size:0.86rem;color:var(--text-muted);">Agreement Code: <strong><?= e($agr['agreement_code']) ?></strong> &bull; Executed via Smart Home E-Sign</div>
    </div>

    <p style="line-height:1.85;">
      This Residential Lease Agreement is made on <strong><?= e($agr['start_date']) ?></strong> between:
      <br><strong>LESSOR (Owner):</strong> <?= e($agr['owner_name']) ?> (Mobile: <?= e($agr['owner_mobile']) ?>, Email: <?= e($agr['owner_email']) ?>)
      <br><strong>LESSEE (Tenant):</strong> <?= e($agr['tenant_name']) ?> (Mobile: <?= e($agr['tenant_mobile']) ?>, Email: <?= e($agr['tenant_email']) ?>)
    </p>

    <h4>1. Demised Premises</h4>
    <p><?= e($agr['property_title']) ?>, <?= e($agr['full_address']) ?>, <?= e($agr['locality']) ?>, <?= e($agr['district']) ?> – <?= e($agr['pincode']) ?>.</p>

    <h4>2. Term, Rent &amp; Security Deposit</h4>
    <ul>
      <li><strong>Lease Period:</strong> <?= e($agr['start_date']) ?> to <?= e($agr['end_date']) ?></li>
      <li><strong>Monthly Rent:</strong> <?= format_inr($agr['monthly_rent']) ?> payable on or before day <?= (int)$agr['rent_due_day'] ?> of each month.</li>
      <li><strong>Security Deposit / Advance:</strong> <?= format_inr($agr['security_deposit']) ?> (refundable after move-out condition inspection deductions, if any).</li>
      <li><strong>Notice Period:</strong> <?= (int)$agr['notice_period_days'] ?> days written notice prior to vacating.</li>
    </ul>

    <?php if ($agr['rules_and_conditions']): ?>
      <h4>3. House Rules &amp; Conditions</h4>
      <p><?= nl2br(e($agr['rules_and_conditions'])) ?></p>
    <?php endif; ?>

    <?php if ($isQualityConfirmed):
      $fqcItems = json_decode($fqc['items_json'], true) ?: [];
    ?>
      <h4>4. Final Visit &amp; Quality / Items Verification</h4>
      <div class="code-box-soft" style="margin-bottom:14px;font-size:0.86rem;">
        <strong>Final Visit Date:</strong> <?= e($fqc['visit_date']) ?> &bull;
        <strong>Submitted By:</strong> <?= e($fqc['submitted_name']) ?> (<?= ucfirst(e($fqc['submitted_role'])) ?>) &bull;
        <strong>Confirmed By:</strong> <?= e($fqc['confirmed_name']) ?> (<?= e($fqc['confirmed_at']) ?>)
        <?php if ($fqc['overall_notes']): ?><br><strong>Notes:</strong> <?= e($fqc['overall_notes']) ?><?php endif; ?>
        <?php if ($fqc['opposite_remarks']): ?><br><strong>Confirmation Remarks:</strong> <?= e($fqc['opposite_remarks']) ?><?php endif; ?>
      </div>
      <div class="table-wrap" style="margin-bottom:18px;">
        <table class="data-table">
          <thead><tr><th>Item / Quality Check</th><th>Verified Condition</th><th>Details</th></tr></thead>
          <tbody>
            <?php foreach ($fqcItems as $fi): ?>
              <tr>
                <td><?= e($fi['item']) ?></td>
                <td><strong><?= e($fi['status']) ?></strong></td>
                <td><?= e($fi['notes'] ?: '-') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

    <div class="grid grid-2" style="margin-top:32px;padding-top:20px;border-top:1px solid var(--border);">
      <div>
        <strong>Owner Signature</strong>
        <?php if ($agr['owner_signature_data']): ?>
          <div style="margin-top:8px;border:1px solid var(--border);border-radius:10px;padding:8px;background:#fff;">
            <img src="<?= e($agr['owner_signature_data']) ?>" alt="Owner Signature" style="max-height:90px;">
            <div style="font-size:0.75rem;color:var(--success);">Signed at <?= e($agr['owner_signed_at']) ?></div>
          </div>
        <?php else: ?>
          <div style="font-size:0.84rem;color:var(--text-muted);margin-top:8px;">Pending Owner Signature</div>
        <?php endif; ?>
      </div>
      <div>
        <strong>Tenant Signature</strong>
        <?php if ($agr['tenant_signature_data']): ?>
          <div style="margin-top:8px;border:1px solid var(--border);border-radius:10px;padding:8px;background:#fff;">
            <img src="<?= e($agr['tenant_signature_data']) ?>" alt="Tenant Signature" style="max-height:90px;">
            <div style="font-size:0.75rem;color:var(--success);">Signed at <?= e($agr['tenant_signed_at']) ?></div>
          </div>
        <?php else: ?>
          <div style="font-size:0.84rem;color:var(--text-muted);margin-top:8px;">Pending Tenant Signature</div>
        <?php endif; ?>
      </div>
    </div>

    <?php if (!$isQualityConfirmed): ?>
      <div class="alert alert-warning no-print" style="margin-top:24px;justify-content:space-between;flex-wrap:wrap;">
        <span><i class="fas fa-clipboard-check"></i> <strong>Final Visit &amp; Quality Check Required:</strong> Both Owner and Tenant must confirm the quality/items check before signing this agreement.</span>
        <a href="<?= BASE_URL ?>/public/final_quality_check.php?agreement_id=<?= $agrId ?>" class="btn btn-primary btn-sm">Open Final Visit &amp; Quality Check &rarr;</a>
      </div>
    <?php elseif ($uid === (int)$agr['owner_id'] || $uid === (int)$agr['tenant_id']): ?>
      <div class="no-print" style="margin-top:28px;padding-top:20px;border-top:1px dashed var(--border);">
        <h4 style="margin-top:0;">Draw Your Digital Signature</h4>
        <div class="sig-pad-wrap" style="max-width:440px;">
          <canvas id="sigCanvas" width="440" height="150"></canvas>
        </div>
        <form method="POST" id="sigForm" style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save_signature">
          <input type="hidden" name="signature_data" id="sigDataInput">
          <button type="button" class="btn btn-outline btn-sm" onclick="clearSig()">Clear</button>
          <button type="submit" class="btn btn-primary btn-sm">Sign &amp; Save Agreement</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
</div>

<script>
const canvas = document.getElementById('sigCanvas');
if (canvas) {
  const ctx = canvas.getContext('2d');
  let drawing = false;
  ctx.lineWidth = 2.4;
  ctx.lineCap = 'round';
  ctx.strokeStyle = '#1D3B2F';

  const getPos = (e) => {
    const r = canvas.getBoundingClientRect();
    const touch = e.touches ? e.touches[0] : e;
    return {
      x: (touch.clientX - r.left) * (canvas.width / r.width),
      y: (touch.clientY - r.top) * (canvas.height / r.height)
    };
  };
  const start = (e) => { drawing = true; const p = getPos(e); ctx.beginPath(); ctx.moveTo(p.x, p.y); };
  const move = (e) => { if (!drawing) return; e.preventDefault(); const p = getPos(e); ctx.lineTo(p.x, p.y); ctx.stroke(); };
  const stop = () => { drawing = false; };

  canvas.addEventListener('mousedown', start);
  canvas.addEventListener('mousemove', move);
  window.addEventListener('mouseup', stop);
  canvas.addEventListener('touchstart', start);
  canvas.addEventListener('touchmove', move);
  window.addEventListener('touchend', stop);

  window.clearSig = () => ctx.clearRect(0, 0, canvas.width, canvas.height);
  document.getElementById('sigForm').addEventListener('submit', () => {
    document.getElementById('sigDataInput').value = canvas.toDataURL('image/png');
  });
}
<?php if (!empty($_SESSION['celebrate_confetti'])): unset($_SESSION['celebrate_confetti']); ?>
document.addEventListener('DOMContentLoaded', () => SmartHome.confetti());
<?php endif; ?>
</script>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

