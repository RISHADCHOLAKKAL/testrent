<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('owner');
$pdo = getDB();
$uid = (int)$user['id'];

$agreements = $pdo->prepare('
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
    ORDER BY ra.created_at DESC
');
$agreements->execute([$uid]);
$list = $agreements->fetchAll();

$selectedId = (int)($_GET['agreement_id'] ?? ($list[0]['id'] ?? 0));
$selected = null;
foreach ($list as $item) {
    if ((int)$item['id'] === $selectedId) {
        $selected = $item;
        $pdo->prepare('UPDATE rental_agreements SET police_verification_generated_at = NOW() WHERE id = ?')->execute([$selectedId]);
        break;
    }
}

$dashSection = 'owner';
$activeMenu = 'police';
$pageTitle = 'Kerala Tenant Police Verification Generator – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:18px;" class="no-print">
      <h2 style="margin:0;">Kerala Tenant Police Verification Form</h2>
      <div style="display:flex;gap:8px;align-items:center;">
        <form method="GET" style="margin:0;">
          <select name="agreement_id" class="form-control" onchange="this.form.submit()" style="width:auto;">
            <?php foreach ($list as $l): ?>
              <option value="<?= (int)$l['id'] ?>" <?= (int)$l['id']===$selectedId?'selected':'' ?>><?= e($l['agreement_code']) ?> – <?= e($l['tenant_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </form>
        <?php if ($selected): ?>
          <button onclick="window.print()" class="btn btn-primary btn-sm"><i class="fas fa-print"></i> Print / Save PDF</button>
        <?php endif; ?>
      </div>
    </div>

    <?php if (!$selected): ?>
      <div class="card"><p>No active or past rental agreements found to generate a police verification form.</p></div>
    <?php else: ?>
      <div class="card" style="padding:34px;max-width:820px;">
        <div style="text-align:center;border-bottom:2px solid var(--primary);padding-bottom:14px;margin-bottom:20px;">
          <h3 style="margin:0;color:var(--primary);">KERALA POLICE – TENANT / OCCUPANT INTIMATION FORM</h3>
          <div style="font-size:0.84rem;color:var(--text-muted);">Station House Officer, Local Police Station, <?= e($selected['district']) ?> District</div>
        </div>

        <table class="data-table">
          <tbody>
            <tr><th>1. Landlord / Owner Name</th><td><?= e($user['full_name']) ?> (Mobile: <?= e($user['mobile']) ?>)</td></tr>
            <tr><th>2. Rented Property Address</th><td><?= e($selected['property_title']) ?>, <?= e($selected['full_address']) ?>, <?= e($selected['locality']) ?>, <?= e($selected['district']) ?> – <?= e($selected['pincode']) ?></td></tr>
            <tr><th>3. Tenant Full Name</th><td><?= e($selected['tenant_name']) ?></td></tr>
            <tr><th>4. Tenant Contact</th><td>Mobile: <?= e($selected['tenant_mobile']) ?> | Email: <?= e($selected['tenant_email']) ?></td></tr>
            <tr><th>5. Occupation / Workplace</th><td><?= e($selected['tenant_occupation'] ?: 'Submitted in application') ?></td></tr>
            <tr><th>6. Permanent Address</th><td><?= e($selected['tenant_perm_address'] ?: 'As per ID Proof') ?></td></tr>
            <tr><th>7. Co-Occupants / Family</th><td><?= e($selected['family_or_roommate_details'] ?: 'None declared') ?></td></tr>
            <tr><th>8. Emergency Contact</th><td><?= e($selected['emergency_contact_name'] ?: '-') ?> (<?= e($selected['emergency_contact_phone'] ?: '-') ?>)</td></tr>
            <tr><th>9. Lease Period</th><td><?= e($selected['start_date']) ?> to <?= e($selected['end_date']) ?> (Ref: <?= e($selected['agreement_code']) ?>)</td></tr>
            <tr><th>10. Attached ID Proof</th><td>
              <?php if ($selected['id_document_path']): ?>
                <a href="<?= BASE_URL . '/' . e($selected['id_document_path']) ?>" target="_blank" class="no-print">View Submitted ID Proof</a>
                <span class="print-only">Attached with submission</span>
              <?php else: ?>
                To be attached manually
              <?php endif; ?>
            </td></tr>
          </tbody>
        </table>

        <div style="display:flex;justify-content:space-between;margin-top:42px;font-size:0.9rem;">
          <div>Date: <?= date('d-m-Y') ?><br>Place: <?= e($selected['locality']) ?></div>
          <div style="text-align:right;">Signature of House Owner<br><strong><?= e($user['full_name']) ?></strong></div>
        </div>
      </div>
    <?php endif; ?>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

