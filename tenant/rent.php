<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('tenant');
$pdo = getDB();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_payment') {
    require_csrf();
    $rpId = (int)($_POST['rent_payment_id'] ?? 0);
    $method = $_POST['payment_method'] ?? 'UPI';
    $ref = trim($_POST['transaction_ref'] ?? '');

    $chk = $pdo->prepare('SELECT rp.*, ra.owner_id FROM rent_payments rp JOIN rental_agreements ra ON ra.id = rp.agreement_id WHERE rp.id = ? AND rp.tenant_id = ? LIMIT 1');
    $chk->execute([$rpId, $uid]);
    if ($rp = $chk->fetch()) {
        $receiptPath = null;
        if (!empty($_FILES['receipt']['name'])) {
            $up = upload_file($_FILES['receipt'], 'documents', ['image/jpeg'=>'jpg','image/png'=>'png','application/pdf'=>'pdf'], 3145728);
            if ($up['ok']) $receiptPath = $up['path'];
        }
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO payment_records (rent_payment_id, submitted_by, amount, payment_method, transaction_ref, receipt_path, status) VALUES (?, ?, ?, ?, ?, ?, "submitted")')
            ->execute([$rpId, $uid, $rp['amount'], $method, $ref, $receiptPath]);
        $pdo->prepare("UPDATE rent_payments SET status = 'verification_pending' WHERE id = ?")->execute([$rpId]);
        add_notification($pdo, (int)$rp['owner_id'], 'rent', 'Rent Payment Submitted', $user['full_name'] . ' submitted payment ref ' . $ref . ' for verification.', 'owner/rent.php');
        $pdo->commit();
        flash_set('success', 'Payment reference submitted! Status is Verification Pending until owner confirms.');
    }
    redirect('tenant/rent.php');
}

$stmt = $pdo->prepare('SELECT rp.*, p.title AS property_title, pr.transaction_ref, pr.status AS rec_status FROM rent_payments rp JOIN properties p ON p.id = rp.property_id LEFT JOIN payment_records pr ON pr.rent_payment_id = rp.id WHERE rp.tenant_id = ? ORDER BY rp.due_date DESC');
$stmt->execute([$uid]);
$ledger = $stmt->fetchAll();

$dashSection = 'tenant';
$activeMenu = 'rent';
$pageTitle = 'Rent & Receipts – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
      <h2 style="margin:0;">Rent Ledger &amp; Payment Receipts</h2>
      <button onclick="window.print()" class="btn btn-outline btn-sm no-print"><i class="fas fa-print"></i> Print Statement</button>
    </div>

    <div class="card table-wrap">
      <table class="data-table">
        <thead><tr><th>Month</th><th>Property</th><th>Amount</th><th>Due Date</th><th>Status</th><th>Action / Receipt</th></tr></thead>
        <tbody>
          <?php foreach ($ledger as $r): ?>
            <tr>
              <td><strong><?= e($r['billing_month']) ?></strong></td>
              <td><?= e($r['property_title']) ?></td>
              <td><?= format_inr($r['amount']) ?></td>
              <td><?= e($r['due_date']) ?></td>
              <td><span class="badge badge-<?= $r['status']==='paid'?'success':($r['status']==='overdue'?'danger':'warning') ?>"><?= e($r['status']) ?></span></td>
              <td>
                <?php if (in_array($r['status'], ['pending', 'overdue'], true)): ?>
                  <form method="POST" enctype="multipart/form-data" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="submit_payment">
                    <input type="hidden" name="rent_payment_id" value="<?= (int)$r['id'] ?>">
                    <select name="payment_method" class="form-control" style="width:auto;font-size:0.8rem;">
                      <option>UPI</option><option>Bank Transfer</option><option>Cash</option><option>Cheque</option>
                    </select>
                    <input type="text" name="transaction_ref" class="form-control" placeholder="Transaction Ref *" style="width:150px;font-size:0.8rem;" required>
                    <input type="file" name="receipt" style="width:150px;font-size:0.78rem;">
                    <button type="submit" class="btn btn-primary btn-sm">Record Payment</button>
                  </form>
                <?php elseif ($r['status'] === 'paid'): ?>
                  <span class="badge badge-success">Verified Receipt</span> Ref: <code><?= e($r['transaction_ref']) ?></code>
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
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

