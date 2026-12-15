<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('owner');
$pdo = getDB();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $vid = (int)($_POST['visit_id'] ?? 0);
    $status = $_POST['status'] ?? '';

    $chk = $pdo->prepare("SELECT pv.*, p.owner_id, p.title, p.lifecycle_status FROM rental_requests pv JOIN properties p ON p.id = pv.property_id WHERE pv.id = ? AND pv.request_type = 'visit' AND p.owner_id = ?");
    $chk->execute([$vid, $uid]);
    $visit = $chk->fetch();

    if ($visit && in_array($visit['status'], ['pending', 'approved', 'rescheduled'], true) && in_array($status, ['approved', 'rejected', 'completed', 'rescheduled'], true)) {
        if ($status === 'approved') {
            $ov = $pdo->prepare("SELECT id FROM rental_requests WHERE request_type = 'visit' AND property_id = ? AND visit_date = ? AND time_slot = ? AND status = 'approved' AND id != ?");
            $ov->execute([$visit['property_id'], $visit['visit_date'], $visit['time_slot'], $vid]);
            if ($ov->fetch()) {
                flash_set('danger', 'Another visit is already approved for that exact date and slot.');
                redirect('owner/visits.php');
            }
            if ($visit['lifecycle_status'] === 'AVAILABLE') {
                $pdo->prepare("UPDATE properties SET lifecycle_status = 'VISIT_SCHEDULED' WHERE id = ?")->execute([$visit['property_id']]);
                $pdo->prepare("INSERT INTO property_history_logs (property_id, event_type, actor_id, old_value, new_value, reason, effective_at) VALUES (?, 'status_change', ?, 'AVAILABLE', 'VISIT_SCHEDULED', 'Visit approved', NOW())")->execute([$visit['property_id'], $uid]);
            }
        }
        $pdo->prepare("UPDATE rental_requests SET status = ?, owner_notes = ? WHERE id = ? AND request_type = 'visit'")->execute([$status, trim($_POST['owner_notes'] ?? ''), $vid]);
        if (in_array($status, ['completed', 'rejected'], true) && $visit['lifecycle_status'] === 'VISIT_SCHEDULED') {
            $rem = $pdo->prepare("SELECT COUNT(*) FROM rental_requests WHERE request_type = 'visit' AND property_id = ? AND status = 'approved'");
            $rem->execute([$visit['property_id']]);
            if ((int)$rem->fetchColumn() === 0) {
                $pdo->prepare("UPDATE properties SET lifecycle_status = 'AVAILABLE' WHERE id = ?")->execute([$visit['property_id']]);
                $pdo->prepare("INSERT INTO property_history_logs (property_id, event_type, actor_id, old_value, new_value, reason, effective_at) VALUES (?, 'status_change', ?, 'VISIT_SCHEDULED', 'AVAILABLE', ?, NOW())")->execute([$visit['property_id'], $uid, 'Visit ' . $status]);
            }
        }
        add_notification($pdo, (int)$visit['tenant_id'], 'visit', 'Visit ' . ucfirst($status), 'Your visit for ' . $visit['title'] . ' on ' . $visit['visit_date'] . ' was ' . $status, 'tenant/visits.php');
        flash_set('success', 'Visit status updated to ' . $status);
    }
    redirect('owner/visits.php');
}

$stmt = $pdo->prepare("SELECT pv.*, p.title AS property_title, u.full_name AS tenant_name, u.mobile AS tenant_mobile FROM rental_requests pv JOIN properties p ON p.id = pv.property_id JOIN users u ON u.id = pv.tenant_id WHERE pv.request_type = 'visit' AND p.owner_id = ? ORDER BY pv.visit_date DESC");
$stmt->execute([$uid]);
$list = $stmt->fetchAll();

$dashSection = 'owner';
$activeMenu = 'visits';
$pageTitle = 'Visit Requests – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <div class="page-banner">
      <div>
        <span class="badge" style="background:rgba(255,255,255,0.16);color:#fff;margin-bottom:8px;"><i class="fas fa-calendar-check"></i> Tour Requests</span>
        <h2>Property Visit Requests</h2>
        <p>Approve, reject, or mark scheduled property visits as completed.</p>
      </div>
    </div>
    <div class="card table-wrap">
      <table class="data-table">
        <thead><tr><th>Property</th><th>Visitor</th><th>Date &amp; Slot</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php if (!$list): ?>
            <tr><td colspan="5" style="color:var(--text-muted);">No visit requests yet.</td></tr>
          <?php else: ?>
            <?php foreach ($list as $v):
              $vBadge = match ($v['status']) {
                  'completed' => 'success',
                  'approved'  => 'info',
                  'rejected', 'cancelled' => 'danger',
                  default     => 'warning',
              };
            ?>
              <tr>
                <td><?= e($v['property_title']) ?></td>
                <td><?= e($v['tenant_name']) ?><br><small><?= e($v['visitor_notes']) ?></small></td>
                <td><?= e($v['visit_date']) ?><br><small><?= e($v['time_slot']) ?></small></td>
                <td><span class="badge badge-<?= $vBadge ?>"><?= e($v['status']) ?></span></td>
                <td>
                  <?php if (in_array($v['status'], ['pending', 'approved', 'rescheduled'], true)): ?>
                    <form method="POST" style="display:flex;gap:6px;flex-wrap:wrap;">
                      <?= csrf_field() ?>
                      <input type="hidden" name="visit_id" value="<?= (int)$v['id'] ?>">
                      <?php if ($v['status'] !== 'approved'): ?>
                        <button name="status" value="approved" class="btn btn-success btn-sm">Approve</button>
                      <?php endif; ?>
                      <?php if ($v['status'] === 'approved'): ?>
                        <button name="status" value="completed" class="btn btn-outline btn-sm">Completed</button>
                      <?php endif; ?>
                      <button name="status" value="rejected" class="btn btn-danger btn-sm">Reject</button>
                    </form>
                  <?php elseif ($v['status'] === 'completed'): ?>
                    <span class="badge badge-success">Visit Completed</span>
                  <?php else: ?>
                    <small style="color:var(--text-muted);"><?= ucfirst(e($v['status'])) ?></small>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

