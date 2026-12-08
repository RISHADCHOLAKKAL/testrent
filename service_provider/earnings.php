<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('service_provider');
$pdo = getDB();

$sp = $pdo->prepare('SELECT id FROM service_providers WHERE user_id = ? LIMIT 1');
$sp->execute([$user['id']]);
$spId = (int)$sp->fetchColumn();

$payments = [];
if ($spId) {
    $st = $pdo->prepare('SELECT sp.*, oc.complaint_code, p.title AS property_title, u.full_name AS owner_name FROM service_payments sp JOIN owner_complaints oc ON oc.id = sp.complaint_id JOIN properties p ON p.id = oc.property_id JOIN users u ON u.id = sp.owner_id WHERE sp.provider_id = ? ORDER BY sp.created_at DESC');
    $st->execute([$spId]);
    $payments = $st->fetchAll();
}

$dashSection = 'service_provider';
$activeMenu = 'earnings';
$pageTitle = 'Earnings & Payment History – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Earnings &amp; Payment History</h2>
    <div class="card table-wrap">
      <table class="data-table">
        <thead><tr><th>Receipt</th><th>Complaint</th><th>Property / Owner</th><th>Amount</th><th>Transaction ID</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($payments as $p): ?>
            <tr>
              <td><code><?= e($p['receipt_number'] ?: '-') ?></code></td>
              <td><?= e($p['complaint_code']) ?></td>
              <td><?= e($p['property_title']) ?><br><small><?= e($p['owner_name']) ?></small></td>
              <td><strong><?= format_inr($p['amount']) ?></strong></td>
              <td><code><?= e($p['razorpay_payment_id'] ?: '-') ?></code></td>
              <td><span class="badge badge-<?= $p['payment_status']==='paid'?'success':'warning' ?>"><?= e($p['payment_status']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

