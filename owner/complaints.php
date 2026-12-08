<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('owner');
$pdo = getDB();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';

    if ($act === 'submit_complaint') {
        $pid = (int)($_POST['property_id'] ?? 0);
        $cat = trim($_POST['category'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $phone = trim($_POST['contact_phone'] ?? $user['mobile']);

        $imgPath = null;
        if (!empty($_FILES['image']['name'])) {
            $up = upload_file($_FILES['image'], 'maintenance', ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'], 5242880);
            if ($up['ok']) $imgPath = $up['path'];
        }
        $code = 'CMP-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(2)));
        $pdo->prepare('INSERT INTO owner_complaints (complaint_code, owner_id, property_id, category, description, image_path, contact_phone) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$code, $uid, $pid, $cat, $desc, $imgPath, $phone]);

        $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin'")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($admins as $aid) {
            add_notification($pdo, (int)$aid, 'complaint', 'New Owner Complaint ' . $code, $user['full_name'] . ' submitted a ' . $cat . ' complaint.', 'admin/complaints.php');
        }
        flash_set('success', 'Complaint ' . $code . ' submitted to Admin for service provider assignment.');
    } elseif ($act === 'quote_decision') {
        $qid = (int)($_POST['quotation_id'] ?? 0);
        $decision = $_POST['decision'] === 'approved' ? 'approved' : 'rejected';
        $qStmt = $pdo->prepare('SELECT sq.*, oc.complaint_code, sp.user_id AS prov_uid FROM service_quotations sq JOIN owner_complaints oc ON oc.id = sq.complaint_id JOIN service_providers sp ON sp.id = sq.provider_id WHERE sq.id = ? AND oc.owner_id = ?');
        $qStmt->execute([$qid, $uid]);
        if ($q = $qStmt->fetch()) {
            $pdo->prepare('UPDATE service_quotations SET status = ? WHERE id = ?')->execute([$decision, $qid]);
            if ($q['prov_uid']) {
                add_notification($pdo, (int)$q['prov_uid'], 'service', 'Quotation ' . ucfirst($decision), 'Your quote for ' . $q['complaint_code'] . ' was ' . $decision, 'service_provider/jobs.php');
            }
            flash_set('success', 'Quotation ' . $decision . '.');
        }
    } elseif ($act === 'submit_review') {
        $cid = (int)($_POST['complaint_id'] ?? 0);
        $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
        $revText = trim($_POST['review_text'] ?? '');
        $cStmt = $pdo->prepare("SELECT * FROM owner_complaints WHERE id = ? AND owner_id = ? AND job_status = 'Completed' LIMIT 1");
        $cStmt->execute([$cid, $uid]);
        if ($c = $cStmt->fetch()) {
            $pdo->prepare('INSERT IGNORE INTO service_reviews (complaint_id, provider_id, owner_id, rating, review_text) VALUES (?, ?, ?, ?, ?)')
                ->execute([$cid, $c['assigned_provider_id'], $uid, $rating, $revText]);
            $pdo->prepare('UPDATE service_providers SET rating = (SELECT COALESCE(AVG(rating), 4.5) FROM service_reviews WHERE provider_id = ?) WHERE id = ?')
                ->execute([$c['assigned_provider_id'], $c['assigned_provider_id']]);
            flash_set('success', 'Thank you! Your rating and review have been saved.');
        }
    }
    redirect('owner/complaints.php');
}

$myProps = $pdo->prepare('SELECT id, title FROM properties WHERE owner_id = ?');
$myProps->execute([$uid]);
$props = $myProps->fetchAll();

$cats = $pdo->query('SELECT name FROM service_categories WHERE is_active = 1 ORDER BY name ASC')->fetchAll(PDO::FETCH_COLUMN);

$complaints = $pdo->prepare('
    SELECT oc.*, p.title AS property_title, sp.name AS provider_name, sp.phone AS provider_phone
    FROM owner_complaints oc
    JOIN properties p ON p.id = oc.property_id
    LEFT JOIN service_providers sp ON sp.id = oc.assigned_provider_id
    WHERE oc.owner_id = ?
    ORDER BY oc.created_at DESC
');
$complaints->execute([$uid]);
$list = $complaints->fetchAll();

$dashSection = 'owner';
$activeMenu = 'complaints';
$pageTitle = 'Property Complaints & Service Jobs – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Owner Property Complaints &amp; Service Payments</h2>

    <div class="grid grid-3">
      <form method="POST" enctype="multipart/form-data" class="card">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="submit_complaint">
        <h3 style="margin-top:0;">Submit Property Complaint</h3>
        <div class="form-group">
          <label class="form-label">Property *</label>
          <select name="property_id" class="form-control" required>
            <?php foreach ($props as $pr): ?><option value="<?= (int)$pr['id'] ?>"><?= e($pr['title']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Service Category *</label>
          <select name="category" class="form-control" required>
            <?php foreach ($cats as $ct): ?><option value="<?= e($ct) ?>"><?= e($ct) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label class="form-label">Contact Phone *</label><input type="text" name="contact_phone" class="form-control" value="<?= e($user['mobile']) ?>" required></div>
        <div class="form-group"><label class="form-label">Issue Description *</label><textarea name="description" class="form-control" rows="3" required></textarea></div>
        <div class="form-group"><label class="form-label">Photo Attachment</label><input type="file" name="image" accept="image/*" class="form-control"></div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Submit Complaint</button>
      </form>

      <div style="grid-column:span 2;display:grid;gap:16px;">
        <?php foreach ($list as $c):
          $qStmt = $pdo->prepare('SELECT * FROM service_quotations WHERE complaint_id = ? ORDER BY created_at DESC LIMIT 1');
          $qStmt->execute([$c['id']]);
          $quote = $qStmt->fetch();

          $pStmt = $pdo->prepare("SELECT * FROM service_payments WHERE complaint_id = ? AND payment_status = 'paid' LIMIT 1");
          $pStmt->execute([$c['id']]);
          $paid = $pStmt->fetch();

          $rStmt = $pdo->prepare('SELECT * FROM service_reviews WHERE complaint_id = ? LIMIT 1');
          $rStmt->execute([$c['id']]);
          $rev = $rStmt->fetch();
        ?>
          <div class="card">
            <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;">
              <div>
                <strong><?= e($c['complaint_code']) ?></strong> &bull; <span class="badge badge-primary"><?= e($c['category']) ?></span>
                <div style="font-size:0.86rem;color:var(--text-muted);"><?= e($c['property_title']) ?> <?= $c['provider_name'] ? ' • Provider: ' . e($c['provider_name']) . ' (' . e($c['provider_phone']) . ')' : '' ?></div>
              </div>
              <span class="badge badge-info"><?= e($c['job_status']) ?></span>
            </div>
            <p style="margin:8px 0;font-size:0.9rem;"><?= nl2br(e($c['description'])) ?></p>

            <?php if ($quote): ?>
              <div class="code-box-soft" style="margin-top:8px;">
                <strong>Quotation:</strong> <?= format_inr($quote['estimated_amount']) ?> (<?= e($quote['status']) ?>)
                <?php if ($quote['notes']): ?><div style="font-size:0.82rem;color:var(--text-muted);"><?= e($quote['notes']) ?></div><?php endif; ?>

                <?php if ($quote['status'] === 'pending'): ?>
                  <form method="POST" style="display:flex;gap:6px;margin-top:8px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="quote_decision">
                    <input type="hidden" name="quotation_id" value="<?= (int)$quote['id'] ?>">
                    <button name="decision" value="approved" class="btn btn-success btn-sm">Approve Quotation</button>
                    <button name="decision" value="rejected" class="btn btn-danger btn-sm">Reject</button>
                  </form>
                <?php elseif ($quote['status'] === 'approved' && !$paid): ?>
                  <div style="margin-top:8px;">
                    <button type="button" class="btn btn-primary btn-sm" onclick="startRazorpayServicePay(<?= (int)$quote['id'] ?>, <?= (float)$quote['estimated_amount'] ?>, '<?= e($c['complaint_code']) ?>')">
                      <i class="fas fa-credit-card"></i> Pay <?= format_inr($quote['estimated_amount']) ?> (Razorpay Test)
                    </button>
                  </div>
                <?php elseif ($paid): ?>
                  <div style="margin-top:8px;">
                    <span class="badge badge-success">Paid: <?= e($paid['receipt_number']) ?></span>
                    <a href="<?= BASE_URL ?>/owner/service_receipt.php?id=<?= (int)$paid['id'] ?>" class="btn btn-outline btn-sm">View Receipt</a>
                  </div>
                <?php endif; ?>
              </div>
            <?php endif; ?>

            <?php if ($c['job_status'] === 'Completed' && !$rev && $c['assigned_provider_id']): ?>
              <form method="POST" style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px;align-items:center;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="submit_review">
                <input type="hidden" name="complaint_id" value="<?= (int)$c['id'] ?>">
                <select name="rating" class="form-control" style="width:auto;font-size:0.84rem;">
                  <option value="5">★★★★★ (5)</option><option value="4">★★★★ (4)</option><option value="3">★★★ (3)</option><option value="2">★★ (2)</option><option value="1">★ (1)</option>
                </select>
                <input type="text" name="review_text" class="form-control" style="flex:1;" placeholder="Write a review for the service provider..." required>
                <button type="submit" class="btn btn-forest btn-sm">Confirm &amp; Review</button>
              </form>
            <?php elseif ($rev): ?>
              <div style="margin-top:8px;font-size:0.84rem;color:var(--success);">Your Rating: ★ <?= (int)$rev['rating'] ?>/5 — <?= e($rev['review_text']) ?></div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </main>
</div>

<script>
async function startRazorpayServicePay(quotationId, amount, code) {
  const res = await fetch(`${SmartHome.baseUrl}/api/razorpay_verify.php`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': SmartHome.csrfToken },
    body: JSON.stringify({ action: 'create_order', quotation_id: quotationId })
  });
  const order = await res.json();
  if (!order.ok) {
    SmartHome.toast(order.error || 'Could not create payment order.');
    return;
  }

  // Test-mode Razorpay verification flow
  const fakePayId = 'pay_test_' + Math.random().toString(36).substring(2, 10);
  const confirmPay = confirm(`Razorpay Test Checkout\nComplaint: ${code}\nOrder: ${order.order_id}\nAmount: ₹${Number(amount).toLocaleString('en-IN')}\n\nClick OK to complete verified test payment.`);
  if (!confirmPay) return;

  const vRes = await fetch(`${SmartHome.baseUrl}/api/razorpay_verify.php`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': SmartHome.csrfToken },
    body: JSON.stringify({
      action: 'verify_payment',
      payment_row_id: order.payment_row_id,
      razorpay_order_id: order.order_id,
      razorpay_payment_id: fakePayId,
      razorpay_signature: order.server_hmac_preview
    })
  });
  const vData = await vRes.json();
  if (vData.ok) {
    SmartHome.confetti();
    SmartHome.toast('Payment verified! Receipt ' + vData.receipt_number);
    setTimeout(() => location.reload(), 900);
  } else {
    SmartHome.toast(vData.error || 'Payment verification failed.');
  }
}
</script>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

