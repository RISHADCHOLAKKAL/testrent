<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('tenant');
$pdo = getDB();
$uid = (int)$user['id'];

$bookPropId = (int)($_GET['book_property'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'book_visit') {
        $pid = (int)($_POST['property_id'] ?? 0);
        $vDate = $_POST['visit_date'] ?? '';
        $slot = $_POST['time_slot'] ?? '';
        $notes = trim($_POST['visitor_notes'] ?? '');

        // Overlap check for confirmed visits
        $ov = $pdo->prepare("SELECT id FROM property_visits WHERE property_id = ? AND visit_date = ? AND time_slot = ? AND status = 'approved' LIMIT 1");
        $ov->execute([$pid, $vDate, $slot]);
        if ($ov->fetch()) {
            flash_set('danger', 'This time slot is already booked. Please choose another slot.');
        } else {
            $pdo->prepare('INSERT INTO property_visits (property_id, tenant_id, visit_date, time_slot, visitor_notes) VALUES (?, ?, ?, ?, ?)')
                ->execute([$pid, $uid, $vDate, $slot, $notes]);
            $oStmt = $pdo->prepare('SELECT owner_id, title FROM properties WHERE id = ?');
            $oStmt->execute([$pid]);
            if ($pr = $oStmt->fetch()) {
                add_notification($pdo, (int)$pr['owner_id'], 'visit', 'New Visit Request', $user['full_name'] . ' requested a visit for ' . $pr['title'] . ' on ' . $vDate, 'owner/visits.php');
            }
            flash_set('success', 'Visit request submitted!');
        }
        redirect('tenant/visits.php');
    }

    if ($action === 'cancel_visit') {
        $vid = (int)($_POST['visit_id'] ?? 0);
        $pdo->prepare("UPDATE property_visits SET status = 'cancelled' WHERE id = ? AND tenant_id = ?")->execute([$vid, $uid]);
        flash_set('info', 'Visit cancelled.');
        redirect('tenant/visits.php');
    }

    if ($action === 'submit_feedback') {
        $vid = (int)($_POST['visit_id'] ?? 0);
        $pdo->prepare('UPDATE property_visits SET visit_feedback = ?, rating = ? WHERE id = ? AND tenant_id = ?')
            ->execute([trim($_POST['visit_feedback'] ?? ''), (int)($_POST['rating'] ?? 5), $vid, $uid]);
        flash_set('success', 'Visit feedback recorded.');
        redirect('tenant/visits.php');
    }
}

$props = $pdo->query("SELECT id, title, district, visiting_hours FROM properties WHERE lifecycle_status IN ('AVAILABLE','VISIT_SCHEDULED','AVAILABLE_SOON') AND is_expired_hidden=0")->fetchAll();
$visits = $pdo->prepare('SELECT pv.*, p.title AS property_title, p.district, p.locality FROM property_visits pv JOIN properties p ON p.id = pv.property_id WHERE pv.tenant_id = ? ORDER BY pv.visit_date DESC');
$visits->execute([$uid]);
$list = $visits->fetchAll();

$dashSection = 'tenant';
$activeMenu = 'visits';
$pageTitle = 'My Property Visits – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Property Visits</h2>
    <div class="grid grid-3">
      <div class="card">
        <h3 style="margin-top:0;">Schedule a Visit</h3>
        <form method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="book_visit">
          <div class="form-group">
            <label class="form-label">Property</label>
            <select name="property_id" class="form-control" required>
              <?php foreach ($props as $pr): ?>
                <option value="<?= (int)$pr['id'] ?>" <?= $bookPropId===(int)$pr['id']?'selected':'' ?>><?= e($pr['title']) ?> (<?= e($pr['district']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group"><label class="form-label">Preferred Date</label><input type="date" name="visit_date" class="form-control" min="<?= date('Y-m-d') ?>" required></div>
          <div class="form-group">
            <label class="form-label">Time Slot</label>
            <select name="time_slot" class="form-control">
              <option>10:00 AM - 11:00 AM</option>
              <option>11:00 AM - 12:00 PM</option>
              <option>02:00 PM - 03:00 PM</option>
              <option>04:00 PM - 05:00 PM</option>
              <option>05:00 PM - 06:00 PM</option>
            </select>
          </div>
          <div class="form-group"><label class="form-label">Notes</label><textarea name="visitor_notes" class="form-control" rows="2"></textarea></div>
          <button type="submit" class="btn btn-primary" style="width:100%;">Request Visit</button>
        </form>
      </div>

      <div class="card" style="grid-column:span 2;">
        <h3 style="margin-top:0;">My Scheduled Visits</h3>
        <div class="table-wrap">
          <table class="data-table">
            <thead><tr><th>Property</th><th>Date &amp; Slot</th><th>Status</th><th>Action / Feedback</th></tr></thead>
            <tbody>
              <?php foreach ($list as $v): ?>
                <tr>
                  <td><?= e($v['property_title']) ?><br><small style="color:var(--text-muted);"><?= e($v['locality']) ?>, <?= e($v['district']) ?></small></td>
                  <td><?= e($v['visit_date']) ?><br><small><?= e($v['time_slot']) ?></small></td>
                  <td><span class="badge badge-info"><?= e($v['status']) ?></span></td>
                  <td>
                    <?php if ($v['status'] === 'approved'):
                      $appChk = $pdo->prepare("SELECT status FROM rental_applications WHERE property_id = ? AND tenant_id = ? AND status IN ('pending','approved') LIMIT 1");
                      $appChk->execute([$v['property_id'], $uid]);
                      $existingAppStatus = $appChk->fetchColumn();
                    ?>
                      <?php if (!$existingAppStatus): ?>
                        <a href="<?= BASE_URL ?>/tenant/apply.php?property_id=<?= (int)$v['property_id'] ?>&visit_id=<?= (int)$v['id'] ?>" class="btn btn-primary btn-sm" style="margin-bottom:4px;">
                          <i class="fas fa-file-signature"></i> Apply for Rental
                        </a>
                      <?php else: ?>
                        <span class="badge badge-success">Application: <?= e($existingAppStatus) ?></span>
                      <?php endif; ?>
                    <?php endif; ?>
                    <?php if (in_array($v['status'], ['pending', 'approved'], true)): ?>
                      <form method="POST" style="display:inline;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="cancel_visit">
                        <input type="hidden" name="visit_id" value="<?= (int)$v['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
                      </form>
                    <?php endif; ?>
                    <?php if (in_array($v['status'], ['approved', 'completed'], true) && !$v['visit_feedback']): ?>
                      <form method="POST" style="margin-top:6px;display:flex;gap:4px;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="submit_feedback">
                        <input type="hidden" name="visit_id" value="<?= (int)$v['id'] ?>">
                        <input type="text" name="visit_feedback" class="form-control" placeholder="Visit feedback..." style="font-size:0.8rem;" required>
                        <button type="submit" class="btn btn-outline btn-sm">Save</button>
                      </form>
                    <?php elseif ($v['visit_feedback']): ?>
                      <small style="color:var(--text-muted);">Feedback: <?= e($v['visit_feedback']) ?></small>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

