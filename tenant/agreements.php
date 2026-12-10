<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('tenant');
$pdo = getDB();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_notice') {
    require_csrf();
    $agrId = (int)($_POST['agreement_id'] ?? 0);
    $expOut = $_POST['expected_move_out_date'] ?? date('Y-m-d', strtotime('+30 days'));
    $reason = trim($_POST['notice_reason'] ?? '');

    $chk = $pdo->prepare("SELECT * FROM rental_agreements WHERE id = ? AND tenant_id = ? AND status = 'active' LIMIT 1");
    $chk->execute([$agrId, $uid]);
    if ($agr = $chk->fetch()) {
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE rental_agreements SET status = 'notice_period' WHERE id = ?")->execute([$agrId]);
        $pdo->prepare("UPDATE tenants SET status = 'notice_period', notice_submitted_at = NOW(), expected_move_out_date = ?, notice_reason = ? WHERE agreement_id = ?")->execute([$expOut, $reason, $agrId]);
        $pdo->prepare("UPDATE properties SET lifecycle_status = 'NOTICE_PERIOD', expected_vacancy_date = ? WHERE id = ?")->execute([$expOut, $agr['property_id']]);
        $pdo->prepare("INSERT INTO property_status_history (property_id, old_status, new_status, changed_by, reason) VALUES (?, 'OCCUPIED', 'NOTICE_PERIOD', ?, ?)")->execute([$agr['property_id'], $uid, 'Tenant submitted move-out notice for ' . $expOut]);
        $pdo->commit();
        add_notification($pdo, (int)$agr['owner_id'], 'notice', 'Move-Out Notice Submitted', $user['full_name'] . ' submitted a move-out notice for ' . $expOut, 'owner/agreements.php');
        flash_set('success', 'Move-out notice submitted. Property status is now NOTICE PERIOD.');
    }
    $returnTo = (!empty($_POST['return_to']) && str_starts_with($_POST['return_to'], 'public/rental_flow.php')) ? $_POST['return_to'] : 'public/rental_flow.php?portal=tenant#sec-agreements';
    redirect($returnTo);
}

redirect('public/rental_flow.php?portal=tenant#sec-agreements');

$stmt = $pdo->prepare('SELECT ra.*, p.title AS property_title, u.full_name AS owner_name FROM rental_agreements ra JOIN properties p ON p.id = ra.property_id JOIN users u ON u.id = ra.owner_id WHERE ra.tenant_id = ? ORDER BY ra.created_at DESC');
$stmt->execute([$uid]);
$list = $stmt->fetchAll();

$dashSection = 'tenant';
$activeMenu = 'agreements';
$pageTitle = 'My Rental Agreements – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">2. My Rental Agreements</h2>
    <?php $flowStep = 3; $flowRole = 'tenant'; require ROOT_PATH . '/includes/rental_flow_stepper.php'; ?>
    <?php foreach ($list as $a): ?>
      <div class="card" style="margin-bottom:18px;">
        <div style="display:flex;justify-content:space-between;">
          <div>
            <strong><?= e($a['agreement_code']) ?></strong> &bull; <?= e($a['property_title']) ?>
            <div style="font-size:0.86rem;color:var(--text-muted);">Owner: <?= e($a['owner_name']) ?> | Rent: <?= format_inr($a['monthly_rent']) ?> | Advance: <?= format_inr($a['advance_amount']) ?> | Valid: <?= e($a['start_date']) ?> to <?= e($a['end_date']) ?></div>
          </div>
          <span class="badge badge-info"><?= e($a['status']) ?></span>
        </div>

        <div style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap;">
          <a href="<?= BASE_URL ?>/public/final_quality_check.php?agreement_id=<?= (int)$a['id'] ?>" class="btn btn-accent btn-sm"><i class="fas fa-clipboard-check"></i> Final Quality Check</a>
          <a href="<?= BASE_URL ?>/public/agreement_esign.php?id=<?= (int)$a['id'] ?>" class="btn btn-primary btn-sm"><i class="fas fa-pen-nib"></i> View &amp; E-Sign Agreement</a>
        </div>

        <?php if ($a['status'] === 'active'): ?>
          <form method="POST" style="margin-top:14px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;" onsubmit="return confirm('Submit move-out notice?');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="submit_notice">
            <input type="hidden" name="agreement_id" value="<?= (int)$a['id'] ?>">
            <label style="font-size:0.84rem;">Expected Move-Out:</label>
            <input type="date" name="expected_move_out_date" class="form-control" style="width:auto;" value="<?= date('Y-m-d', strtotime('+' . (int)$a['notice_period_days'] . ' days')) ?>" required>
            <input type="text" name="notice_reason" class="form-control" placeholder="Reason (optional)" style="width:200px;">
            <button type="submit" class="btn btn-warning btn-sm">Submit Move-Out Notice</button>
          </form>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

