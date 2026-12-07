<?php
require_once __DIR__ . '/../config/config.php';
$user = require_login();
$pdo = getDB();
$rpId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('
    SELECT rp.*, ra.agreement_code, ra.owner_id,
           p.title AS property_title, p.full_address, p.district, p.locality,
           o.full_name AS owner_name, o.pan_number AS owner_pan, o.email AS owner_email,
           t.full_name AS tenant_name, t.email AS tenant_email,
           pr.payment_method, pr.transaction_ref, pr.gateway_payment_id, pr.receipt_number, pr.verified_at
    FROM rent_payments rp
    JOIN rental_agreements ra ON ra.id = rp.agreement_id
    JOIN properties p ON p.id = rp.property_id
    JOIN users o ON o.id = ra.owner_id
    JOIN users t ON t.id = rp.tenant_id
    LEFT JOIN payment_records pr ON pr.rent_payment_id = rp.id AND pr.status = "verified"
    WHERE rp.id = ? AND (rp.tenant_id = ? OR ra.owner_id = ? OR ? = "admin")
    LIMIT 1
');
$stmt->execute([$rpId, $user['id'], $user['id'], $user['role']]);
$rec = $stmt->fetch();

if (!$rec || $rec['status'] !== 'paid') {
    flash_set('danger', 'Verified HRA receipt not found.');
    redirect('index.php');
}

$receiptNo = $rec['receipt_number'] ?: ('HRA-' . date('Y') . '-' . str_pad((string)$rec['id'], 4, '0', STR_PAD_LEFT));
$pageTitle = 'HRA Rent Receipt ' . $receiptNo;
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="container" style="max-width:780px;margin:32px auto;">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;" class="no-print">
    <a href="javascript:history.back()" class="btn btn-outline btn-sm">&larr; Back</a>
    <button onclick="window.print()" class="btn btn-primary btn-sm"><i class="fas fa-file-pdf"></i> Download / Print HRA Receipt</button>
  </div>

  <div class="card" style="padding:36px;border:2px solid var(--primary);">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid var(--border);padding-bottom:18px;">
      <div>
        <h2 style="margin:0;color:var(--primary);">RENT RECEIPT (HRA COMPLIANT)</h2>
        <div style="font-size:0.86rem;color:var(--text-muted);margin-top:4px;">Under Section 10(13A) of the Income Tax Act, 1961</div>
      </div>
      <div style="text-align:right;">
        <div style="font-weight:800;font-size:1.05rem;">Receipt No: <?= e($receiptNo) ?></div>
        <div style="font-size:0.84rem;color:var(--text-muted);">Date: <?= e(substr($rec['paid_at'] ?? date('Y-m-d'), 0, 10)) ?></div>
      </div>
    </div>

    <p style="margin:22px 0;font-size:1.02rem;line-height:1.8;">
      Received a sum of <strong><?= format_inr($rec['amount']) ?></strong> from
      <strong><?= e($rec['tenant_name']) ?></strong> towards residential rent for the month of
      <strong><?= e($rec['billing_month']) ?></strong> for the property situated at:
      <br><strong><?= e($rec['property_title']) ?></strong>, <?= e($rec['full_address']) ?>, <?= e($rec['locality']) ?>, <?= e($rec['district']) ?>.
    </p>

    <div class="grid grid-2" style="background:var(--bg-soft);padding:16px;border-radius:12px;font-size:0.9rem;margin-bottom:24px;">
      <div><strong>Agreement Code:</strong> <?= e($rec['agreement_code']) ?></div>
      <div><strong>Payment Method:</strong> <?= e($rec['payment_method'] ?? 'UPI') ?></div>
      <div><strong>Transaction Ref:</strong> <code><?= e($rec['transaction_ref'] ?? '-') ?></code></div>
      <div><strong>Gateway Payment ID:</strong> <code><?= e($rec['gateway_payment_id'] ?: 'Verified Manual') ?></code></div>
      <div><strong>Landlord / Owner:</strong> <?= e($rec['owner_name']) ?></div>
      <div><strong>Owner PAN:</strong> <code><?= e($rec['owner_pan'] ?: 'Not Provided') ?></code></div>
    </div>

    <div style="display:flex;justify-content:space-between;align-items:flex-end;margin-top:32px;">
      <div style="border:2px solid var(--success);color:var(--success);padding:8px 16px;border-radius:10px;font-weight:800;font-size:0.82rem;transform:rotate(-3deg);">
        VERIFIED PAID &bull; SMART HOME
      </div>
      <div style="text-align:right;">
        <div style="font-weight:700;"><?= e($rec['owner_name']) ?></div>
        <div style="font-size:0.8rem;color:var(--text-muted);">Landlord / Authorized Signatory</div>
      </div>
    </div>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

