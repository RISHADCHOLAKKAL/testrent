<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('owner');
$pdo = getDB();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'generate_rent') {
        $agrId = (int)($_POST['agreement_id'] ?? 0);
        $month = $_POST['billing_month'] ?? date('Y-m');
        $agr = $pdo->prepare('SELECT * FROM rental_agreements WHERE id = ? AND owner_id = ? LIMIT 1');
        $agr->execute([$agrId, $uid]);
        if ($a = $agr->fetch()) {
            $due = $month . '-' . str_pad((string)$a['rent_due_day'], 2, '0', STR_PAD_LEFT);
            try {
                $pdo->prepare('INSERT INTO rent_payments (agreement_id, property_id, tenant_id, billing_month, due_date, amount, status) VALUES (?, ?, ?, ?, ?, ?, "pending")')
                    ->execute([$agrId, $a['property_id'], $a['tenant_id'], $month, $due, $a['monthly_rent']]);
                add_notification($pdo, (int)$a['tenant_id'], 'rent', 'New Rent Invoice', 'Rent for ' . $month . ' (' . format_inr($a['monthly_rent']) . ') is due on ' . $due, 'tenant/rent.php');
                flash_set('success', 'Monthly rent entry generated.');
            } catch (PDOException $e) {
                flash_set('warning', 'Rent entry for ' . $month . ' already exists.');
            }
        }
    } elseif ($action === 'verify_payment') {
        $recId = (int)($_POST['record_id'] ?? 0);
        $decision = $_POST['decision'] ?? 'verified';
        $recStmt = $pdo->prepare('SELECT rp.id AS rent_payment_id, rp.agreement_id, rp.tenant_id, rp.billing_month, rp.amount AS due_amount, rp.latest_transaction_ref AS transaction_ref, rp.receipt_number, p.title AS property_title, u.full_name AS tenant_name FROM rent_payments rp JOIN rental_agreements ra ON ra.id = rp.agreement_id JOIN properties p ON p.id = rp.property_id JOIN users u ON u.id = rp.tenant_id WHERE rp.id = ? AND ra.owner_id = ?');
        $recStmt->execute([$recId, $uid]);
        if ($rec = $recStmt->fetch()) {
            $payLabel = ($rec['billing_month'] === 'ADVANCE') ? 'Advance Deposit' : ('Rent (' . $rec['billing_month'] . ')');
            $pdo->beginTransaction();
            $recNo = ($decision === 'verified') ? ('HRA-' . date('Y') . '-' . str_pad((string)$rec['rent_payment_id'], 4, '0', STR_PAD_LEFT)) : null;
            $newRentStatus = ($decision === 'verified') ? 'paid' : 'pending';
            $pdo->prepare('UPDATE rent_payments SET status = ?, paid_at = IF(?="paid", NOW(), NULL), receipt_number = COALESCE(receipt_number, ?), verified_by = ?, verified_at = NOW() WHERE id = ?')
                ->execute([$newRentStatus, $newRentStatus, $recNo, $uid, $rec['rent_payment_id']]);
            if ($decision === 'verified') {
                add_notification($pdo, (int)$rec['tenant_id'], 'payment', 'Payment Verified & Received', 'Your payment of ' . format_inr($rec['due_amount']) . ' for ' . $payLabel . ' (' . $rec['property_title'] . ', Ref: ' . $rec['transaction_ref'] . ') was confirmed by the owner. Receipt: ' . $recNo, 'tenant/rent.php');
                add_notification($pdo, $uid, 'payment', 'Payment Received', 'Confirmed receipt of ' . format_inr($rec['due_amount']) . ' from ' . $rec['tenant_name'] . ' for ' . $payLabel . ' (' . $rec['property_title'] . ', Ref: ' . $rec['transaction_ref'] . ').', 'owner/rent.php');
            } else {
                add_notification($pdo, (int)$rec['tenant_id'], 'rent', 'Payment Rejected', 'Your payment reference ' . $rec['transaction_ref'] . ' (' . format_inr($rec['due_amount']) . ') for ' . $payLabel . ' (' . $rec['property_title'] . ') was rejected.', 'tenant/rent.php');
            }
            $pdo->commit();
            flash_set('success', 'Payment marked as ' . $decision);
        }
    }
    $returnTo = (!empty($_POST['return_to']) && str_starts_with($_POST['return_to'], 'public/rental_flow.php')) ? $_POST['return_to'] : 'public/rental_flow.php?portal=owner#sec-rent';
    redirect($returnTo);
}

redirect('public/rental_flow.php?portal=owner#sec-rent');

$agreements = $pdo->prepare("SELECT ra.*, p.title AS property_title FROM rental_agreements ra JOIN properties p ON p.id = ra.property_id WHERE ra.owner_id = ? AND ra.status IN ('active','notice_period')");
$agreements->execute([$uid]);
$agrList = $agreements->fetchAll();

$payments = $pdo->prepare('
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
$payments->execute([$uid]);
$ledger = $payments->fetchAll();

$dashSection = 'owner';
$activeMenu = 'rent';
$pageTitle = 'Rent & Income Ledger – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
      <h2 style="margin:0;">3. Advance &amp; Monthly Rent Ledger</h2>
      <button onclick="window.print()" class="btn btn-outline btn-sm no-print"><i class="fas fa-print"></i> Print Statement</button>
    </div>
    <?php $flowStep = 4; $flowRole = 'owner'; require ROOT_PATH . '/includes/rental_flow_stepper.php'; ?>

    <?php if ($agrList): ?>
    <form method="POST" class="card no-print" style="margin-bottom:20px;display:flex;gap:10px;align-items:end;flex-wrap:wrap;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="generate_rent">
      <div>
        <label class="form-label">Agreement</label>
        <select name="agreement_id" class="form-control">
          <?php foreach ($agrList as $a): ?><option value="<?= (int)$a['id'] ?>"><?= e($a['agreement_code']) ?> – <?= e($a['property_title']) ?></option><?php endforeach; ?>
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
      <table class="data-table">
        <thead><tr><th>Month</th><th>Property / Tenant</th><th>Amount</th><th>Due Date</th><th>Status</th><th>Payment Ref &amp; Verification</th></tr></thead>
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
                    <form method="POST" style="display:flex;gap:4px;margin-top:4px;">
                      <?= csrf_field() ?>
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
        </tbody>
      </table>
    </div>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

