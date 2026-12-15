<?php
require_once __DIR__ . '/../config/config.php';
require_once ROOT_PATH . '/classes/TrustScore.php';
$user = require_role('owner');
$pdo = getDB();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $appId = (int)($_POST['app_id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    $remarks = trim($_POST['owner_remarks'] ?? '');

    $stmt = $pdo->prepare("SELECT ra.*, ra.owner_notes AS owner_remarks, p.owner_id, p.title, p.listing_type, p.monthly_rent, p.advance_amount, p.lifecycle_status, p.property_rules FROM rental_requests ra JOIN properties p ON p.id = ra.property_id WHERE ra.id = ? AND ra.request_type = 'application' AND p.owner_id = ? LIMIT 1");
    $stmt->execute([$appId, $uid]);
    $app = $stmt->fetch();

    if ($app && in_array($decision, ['approved', 'rejected', 'info_requested'], true)) {
        if ($decision === 'approved') {
            // Prevent multiple active agreements for same property
            $actChk = $pdo->prepare("SELECT id FROM rental_agreements WHERE property_id = ? AND status IN ('active', 'notice_period') LIMIT 1");
            $actChk->execute([$app['property_id']]);
            if ($actChk->fetch()) {
                flash_set('danger', 'This property already has an active rental agreement.');
                $returnTo = (!empty($_POST['return_to']) && str_starts_with($_POST['return_to'], 'public/rental_flow.php')) ? $_POST['return_to'] : 'public/rental_flow.php?portal=owner#sec-applications';
                redirect($returnTo);
            }

            $pdo->beginTransaction();
            try {
                $pdo->prepare("UPDATE rental_requests SET status = 'approved', owner_notes = ? WHERE id = ? AND request_type = 'application'")->execute([$remarks, $appId]);
                $pdo->prepare("UPDATE rental_requests SET status = 'rejected', owner_notes = 'Another application was approved' WHERE request_type = 'application' AND property_id = ? AND id != ? AND status = 'pending'")->execute([$app['property_id'], $appId]);

                $newPropStatus = ($app['listing_type'] === 'sale') ? 'SOLD_OUT' : 'OCCUPIED';
                $pdo->prepare('UPDATE properties SET lifecycle_status = ? WHERE id = ?')->execute([$newPropStatus, $app['property_id']]);
                $pdo->prepare("INSERT INTO property_history_logs (property_id, event_type, actor_id, old_value, new_value, reason, effective_at) VALUES (?, 'status_change', ?, ?, ?, ?, NOW())")
                    ->execute([$app['property_id'], $uid, $app['lifecycle_status'], $newPropStatus, 'Application approved (' . $newPropStatus . ')']);

                $code = 'AGR-' . date('Y') . '-' . str_pad((string)$appId, 4, '0', STR_PAD_LEFT);
                $startDate = $app['expected_move_in_date'] ?: date('Y-m-d');
                $endDate = date('Y-m-d', strtotime($startDate . ' +11 months'));

                $pdo->prepare('
                    INSERT INTO rental_agreements (agreement_code, property_id, owner_id, tenant_id, application_id, monthly_rent, advance_amount, security_deposit, start_date, end_date, rules_and_conditions, status, move_in_date)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "active", ?)
                ')->execute([$code, $app['property_id'], $uid, $app['tenant_id'], $appId, $app['monthly_rent'], $app['advance_amount'], $app['advance_amount'], $startDate, $endDate, $app['property_rules'], $startDate]);
                $agrId = (int)$pdo->lastInsertId();

                $month = date('Y-m', strtotime($startDate));
                $dueDate = date('Y-m-05', strtotime($startDate));
                if ((float)$app['advance_amount'] > 0) {
                    $pdo->prepare('INSERT INTO rent_payments (agreement_id, property_id, tenant_id, billing_month, due_date, amount, status) VALUES (?, ?, ?, "ADVANCE", ?, ?, "pending")')
                        ->execute([$agrId, $app['property_id'], $app['tenant_id'], $startDate, $app['advance_amount']]);
                }
                $pdo->prepare('INSERT INTO rent_payments (agreement_id, property_id, tenant_id, billing_month, due_date, amount, status) VALUES (?, ?, ?, ?, ?, ?, "pending")')
                    ->execute([$agrId, $app['property_id'], $app['tenant_id'], $month, $dueDate, $app['monthly_rent']]);

                add_notification($pdo, (int)$app['tenant_id'], 'application', 'Application Approved! Final Quality Check', 'Your application for ' . $app['title'] . ' was approved. Complete & confirm the Final Visit & Quality Check before signing agreement ' . $code . '.', 'public/final_quality_check.php?agreement_id=' . $agrId);

                $globalAutoMsg = get_system_setting($pdo, 'auto_message_on_property_taken', '1') === '1';
                $sendAutoMsg = isset($_POST['auto_message_option_present'])
                    ? !empty($_POST['auto_send_message'])
                    : $globalAutoMsg;
                if ($sendAutoMsg) {
                    send_property_taken_messages($pdo, (int)$app['property_id'], $uid, (int)$app['tenant_id'], $app['title'], $code, $newPropStatus, $startDate);
                }

                $pdo->commit();
                flash_set('success', 'Application approved! Complete and confirm the Final Visit & Quality Check before signing Agreement ' . $code . '.');
                redirect('public/final_quality_check.php?agreement_id=' . $agrId);
            } catch (Throwable $e) {
                $pdo->rollBack();
                flash_set('danger', 'Error approving application: ' . $e->getMessage());
            }
        } else {
            $pdo->prepare("UPDATE rental_requests SET status = ?, owner_notes = ? WHERE id = ? AND request_type = 'application'")->execute([$decision, $remarks, $appId]);
            add_notification($pdo, (int)$app['tenant_id'], 'application', 'Application Update', 'Your application for ' . $app['title'] . ' status: ' . $decision, 'tenant/applications.php');
            flash_set('info', 'Application updated.');
        }
    }
    $returnTo = (!empty($_POST['return_to']) && str_starts_with($_POST['return_to'], 'public/rental_flow.php')) ? $_POST['return_to'] : 'public/rental_flow.php?portal=owner#sec-applications';
    redirect($returnTo);
}

redirect('public/rental_flow.php?portal=owner#sec-applications');

$stmt = $pdo->prepare("SELECT ra.*, ra.owner_notes AS owner_remarks, p.title AS property_title, u.full_name AS tenant_name, u.email AS tenant_email FROM rental_requests ra JOIN properties p ON p.id = ra.property_id JOIN users u ON u.id = ra.tenant_id WHERE ra.request_type = 'application' AND p.owner_id = ? ORDER BY ra.created_at DESC");
$stmt->execute([$uid]);
$apps = $stmt->fetchAll();

$dashSection = 'owner';
$activeMenu = 'applications';
$pageTitle = 'Rental Applications – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">1. Rental Applications</h2>
    <?php $flowStep = 1; $flowRole = 'owner'; require ROOT_PATH . '/includes/rental_flow_stepper.php'; ?>
    <div class="card table-wrap">
      <table class="data-table">
        <thead><tr><th>Property</th><th>Applicant</th><th>Employment / Income</th><th>Move-in</th><th>Status</th><th>Decision</th></tr></thead>
        <tbody>
          <?php foreach ($apps as $a):
            $ts = TrustScore::calculate($pdo, (int)$a['tenant_id']);
          ?>
            <tr>
              <td><?= e($a['property_title']) ?></td>
              <td>
                <strong><?= e($a['tenant_name']) ?></strong>
                <span class="badge badge-<?= e($ts['badge']) ?>" style="margin-left:4px;">Trust: <?= (int)$ts['score'] ?>/100</span>
                <br><small><?= (int)$a['occupants_count'] ?> occupant(s)</small>
              </td>
              <td>
                <?= e($a['employment_info']) ?><br><small><?= format_inr($a['monthly_income']) ?>/mo</small>
                <?php if (!empty($a['additional_info'])): ?>
                  <div class="code-box-soft" style="margin-top:6px;padding:6px 8px;font-size:0.78rem;">
                    <strong>Notes / Reply:</strong> <?= nl2br(e($a['additional_info'])) ?>
                  </div>
                <?php endif; ?>
                <?php if (!empty($a['id_document_path']) || !empty($a['supporting_doc_path'])): ?>
                  <div style="margin-top:4px;font-size:0.78rem;">
                    <?php if (!empty($a['id_document_path'])): ?><a href="<?= BASE_URL . '/' . e($a['id_document_path']) ?>" target="_blank">ID Doc</a><?php endif; ?>
                    <?php if (!empty($a['supporting_doc_path'])): ?> | <a href="<?= BASE_URL . '/' . e($a['supporting_doc_path']) ?>" target="_blank">Supporting Doc</a><?php endif; ?>
                  </div>
                <?php endif; ?>
              </td>
              <td><?= e($a['expected_move_in_date']) ?></td>
              <td><span class="badge badge-info"><?= e($a['status']) ?></span></td>
              <td>
                <?php if (in_array($a['status'], ['pending', 'info_requested'], true)): ?>
                  <form method="POST" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="app_id" value="<?= (int)$a['id'] ?>">
                    <input type="text" name="owner_remarks" class="form-control" placeholder="Remarks..." style="width:140px;font-size:0.8rem;">
                    <button name="decision" value="approved" class="btn btn-success btn-sm">Approve</button>
                    <button name="decision" value="info_requested" class="btn btn-warning btn-sm">Ask Info</button>
                    <button name="decision" value="rejected" class="btn btn-danger btn-sm">Reject</button>
                  </form>
                <?php else: ?>
                  <small><?= e($a['owner_remarks'] ?: 'Processed') ?></small>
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

