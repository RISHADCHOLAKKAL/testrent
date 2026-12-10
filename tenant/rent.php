<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('tenant');
$pdo = getDB();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    $rpId = (int)($_POST['rent_payment_id'] ?? 0);

    $chk = $pdo->prepare('SELECT rp.*, ra.owner_id, p.title AS property_title FROM rent_payments rp JOIN rental_agreements ra ON ra.id = rp.agreement_id JOIN properties p ON p.id = rp.property_id WHERE rp.id = ? AND rp.tenant_id = ? LIMIT 1');
    $chk->execute([$rpId, $uid]);
    $rp = $chk->fetch();

    $payLabel = $rp ? ($rp['billing_month'] === 'ADVANCE' ? 'Advance Deposit' : 'Rent (' . $rp['billing_month'] . ')') : '';

    if ($rp && $action === 'submit_payment') {
        $method = $_POST['payment_method'] ?? 'UPI';
        $ref = trim($_POST['transaction_ref'] ?? '');
        $receiptPath = null;
        if (!empty($_FILES['receipt']['name'])) {
            $up = upload_file($_FILES['receipt'], 'documents', ['image/jpeg'=>'jpg','image/png'=>'png','application/pdf'=>'pdf'], 3145728);
            if ($up['ok']) $receiptPath = $up['path'];
        }
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO payment_records (rent_payment_id, submitted_by, amount, payment_method, transaction_ref, receipt_path, status) VALUES (?, ?, ?, ?, ?, ?, "submitted")')
            ->execute([$rpId, $uid, $rp['amount'], $method, $ref, $receiptPath]);
        $pdo->prepare("UPDATE rent_payments SET status = 'verification_pending' WHERE id = ?")->execute([$rpId]);
        add_notification($pdo, (int)$rp['owner_id'], 'payment', 'Payment Transfer Submitted', $user['full_name'] . ' transferred ' . format_inr($rp['amount']) . ' via ' . $method . ' for ' . $payLabel . ' (' . $rp['property_title'] . '). Ref: ' . $ref, 'owner/rent.php');
        add_notification($pdo, $uid, 'payment', 'Payment Transfer Submitted', 'Your ' . $method . ' transfer of ' . format_inr($rp['amount']) . ' for ' . $payLabel . ' (' . $rp['property_title'] . ') was submitted (Ref: ' . $ref . '). Awaiting owner verification.', 'tenant/rent.php');
        $pdo->commit();
        flash_set('success', 'Payment reference submitted! Status is Verification Pending until owner confirms.');
    } elseif ($rp && $action === 'gateway_pay') {
        $gwId = 'pay_' . strtoupper(bin2hex(random_bytes(6)));
        $ref = 'UPI-' . date('Ymd') . '-' . random_int(1000, 9999);
        $recNo = 'HRA-' . date('Y') . '-' . str_pad((string)$rpId, 4, '0', STR_PAD_LEFT);
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO payment_records (rent_payment_id, submitted_by, amount, payment_method, transaction_ref, gateway_payment_id, receipt_number, notes, status, verified_by, verified_at) VALUES (?, ?, ?, "UPI", ?, ?, ?, "Instant Razorpay/UPI Checkout", "verified", ?, NOW())')
            ->execute([$rpId, $uid, $rp['amount'], $ref, $gwId, $recNo, $rp['owner_id']]);
        $pdo->prepare("UPDATE rent_payments SET status = 'paid', paid_at = NOW() WHERE id = ?")->execute([$rpId]);
        add_notification($pdo, (int)$rp['owner_id'], 'payment', 'Payment Received', 'Received ' . format_inr($rp['amount']) . ' from ' . $user['full_name'] . ' for ' . $payLabel . ' (' . $rp['property_title'] . ') via UPI/Gateway (' . $gwId . ').', 'owner/rent.php');
        add_notification($pdo, $uid, 'payment', 'Payment Transferred', 'Transferred ' . format_inr($rp['amount']) . ' for ' . $payLabel . ' (' . $rp['property_title'] . ') via UPI/Gateway. Receipt ' . $recNo . ' generated.', 'tenant/rent.php');
        $pdo->commit();
        $_SESSION['celebrate_confetti'] = true;
        flash_set('success', 'Online payment successful! HRA Receipt ' . $recNo . ' generated.');
    }
    $returnTo = (!empty($_POST['return_to']) && str_starts_with($_POST['return_to'], 'public/rental_flow.php')) ? $_POST['return_to'] : 'public/rental_flow.php?portal=tenant#sec-rent';
    redirect($returnTo);
}

redirect('public/rental_flow.php?portal=tenant#sec-rent');

$stmt = $pdo->prepare('SELECT rp.*, p.title AS property_title, pr.transaction_ref, pr.gateway_payment_id, pr.receipt_number, pr.status AS rec_status FROM rent_payments rp JOIN properties p ON p.id = rp.property_id LEFT JOIN payment_records pr ON pr.rent_payment_id = rp.id WHERE rp.tenant_id = ? ORDER BY FIELD(rp.billing_month, "ADVANCE") DESC, rp.due_date DESC');
$stmt->execute([$uid]);
$ledger = $stmt->fetchAll();

$dashSection = 'tenant';
$activeMenu = 'rent';
$pageTitle = 'Rent & HRA Receipts – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
      <h2 style="margin:0;">3. Advance &amp; Monthly Rent Payments</h2>
      <button onclick="window.print()" class="btn btn-outline btn-sm no-print"><i class="fas fa-print"></i> Print Statement</button>
    </div>
    <?php $flowStep = 4; $flowRole = 'tenant'; require ROOT_PATH . '/includes/rental_flow_stepper.php'; ?>

    <div class="card table-wrap">
      <table class="data-table">
        <thead><tr><th>Payment Type / Month</th><th>Property</th><th>Amount</th><th>Due Date</th><th>Status</th><th>Action / Receipt</th></tr></thead>
        <tbody>
          <?php foreach ($ledger as $r): ?>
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
                  <form method="POST" enctype="multipart/form-data" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin-top:8px;">
                    <?= csrf_field() ?>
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
        </tbody>
      </table>
    </div>
  </main>
</div>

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
    <form method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="gateway_pay">
      <input type="hidden" name="rent_payment_id" id="payModalRpId">
      <button type="submit" class="btn btn-primary" style="width:100%;">Confirm &amp; Pay Now</button>
    </form>
  </div>
</div>

<script>
function openPayModal(id, month, amt) {
  document.getElementById('payModalRpId').value = id;
  document.getElementById('payModalDesc').textContent = 'Paying monthly rent for ' + month;
  document.getElementById('payModalAmt').textContent = '₹' + Number(amt).toLocaleString('en-IN');
  document.getElementById('payModal').style.display = 'grid';
}
<?php if (!empty($_SESSION['celebrate_confetti'])): unset($_SESSION['celebrate_confetti']); ?>
document.addEventListener('DOMContentLoaded', () => SmartHome.confetti());
<?php endif; ?>
</script>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
