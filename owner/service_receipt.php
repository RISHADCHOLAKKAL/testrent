<?php
require_once __DIR__ . '/../config/config.php';
$user = require_login();
$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('
    SELECT st.*, st.estimated_amount AS amount, st.ticket_code AS complaint_code, p.title AS property_title,
           o.full_name AS owner_name, prov.name AS provider_name, prov.phone AS provider_phone
    FROM service_tickets st
    JOIN properties p ON p.id = st.property_id
    JOIN users o ON o.id = st.requester_id
    JOIN service_providers prov ON prov.id = st.assigned_provider_id
    WHERE st.id = ? AND st.ticket_source = "owner_complaint" AND (st.requester_id = ? OR prov.user_id = ? OR ? = "admin")
    LIMIT 1
');
$stmt->execute([$id, $user['id'], $user['id'], $user['role']]);
$rec = $stmt->fetch();

if (!$rec || $rec['payment_status'] !== 'paid') {
    flash_set('danger', 'Service payment receipt not found.');
    redirect('index.php');
}

$pageTitle = 'Service Payment Receipt – ' . $rec['receipt_number'];
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="container" style="max-width:700px;margin:32px auto;">
  <div style="display:flex;justify-content:space-between;margin-bottom:14px;" class="no-print">
    <a href="javascript:history.back()" class="btn btn-outline btn-sm">&larr; Back</a>
    <button onclick="window.print()" class="btn btn-primary btn-sm"><i class="fas fa-print"></i> Print / Save PDF</button>
  </div>
  <div class="card" style="padding:32px;border:2px solid var(--primary);">
    <h2 style="margin:0;color:var(--primary);">SERVICE PAYMENT RECEIPT</h2>
    <div style="font-size:0.86rem;color:var(--text-muted);margin-bottom:18px;">Receipt No: <strong><?= e($rec['receipt_number']) ?></strong> &bull; Paid At: <?= e($rec['paid_at']) ?></div>
    <div class="table-wrap">
      <table class="data-table">
        <tbody>
          <tr><th>Complaint Code</th><td><?= e($rec['complaint_code']) ?> (<?= e($rec['category']) ?>)</td></tr>
          <tr><th>Property</th><td><?= e($rec['property_title']) ?></td></tr>
          <tr><th>Owner</th><td><?= e($rec['owner_name']) ?></td></tr>
          <tr><th>Service Provider</th><td><?= e($rec['provider_name']) ?> (<?= e($rec['provider_phone']) ?>)</td></tr>
          <tr><th>Razorpay Order ID</th><td><code><?= e($rec['razorpay_order_id']) ?></code></td></tr>
          <tr><th>Razorpay Payment ID</th><td><code><?= e($rec['razorpay_payment_id']) ?></code></td></tr>
          <tr><th>Amount Paid</th><td><strong style="font-size:1.2rem;color:var(--success);"><?= format_inr($rec['amount']) ?></strong></td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

