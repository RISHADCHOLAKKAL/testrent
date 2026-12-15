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
        $ov = $pdo->prepare("SELECT id FROM rental_requests WHERE request_type = 'visit' AND property_id = ? AND visit_date = ? AND time_slot = ? AND status = 'approved' LIMIT 1");
        $ov->execute([$pid, $vDate, $slot]);
        if ($ov->fetch()) {
            flash_set('danger', 'This time slot is already booked. Please choose another slot.');
        } else {
            $pdo->prepare("INSERT INTO rental_requests (request_type, property_id, tenant_id, visit_date, time_slot, visitor_notes) VALUES ('visit', ?, ?, ?, ?, ?)")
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
        $pdo->prepare("UPDATE rental_requests SET status = 'cancelled' WHERE id = ? AND request_type = 'visit' AND tenant_id = ?")->execute([$vid, $uid]);
        flash_set('info', 'Visit cancelled.');
        redirect('tenant/visits.php');
    }

    if ($action === 'submit_feedback') {
        $vid = (int)($_POST['visit_id'] ?? 0);
        $pdo->prepare("UPDATE rental_requests SET visit_feedback = ?, rating = ? WHERE id = ? AND request_type = 'visit' AND tenant_id = ?")
            ->execute([trim($_POST['visit_feedback'] ?? ''), (int)($_POST['rating'] ?? 5), $vid, $uid]);
        flash_set('success', 'Visit feedback recorded.');
        redirect('tenant/visits.php');
    }
}

$props = $pdo->query("SELECT id, title, district, visiting_hours FROM properties WHERE lifecycle_status IN ('AVAILABLE','VISIT_SCHEDULED','AVAILABLE_SOON') AND is_expired_hidden=0")->fetchAll();

$searchQ = trim($_GET['q'] ?? '');
$statusFilter = trim($_GET['status_filter'] ?? '');
$vSql = "SELECT pv.*, p.title AS property_title, p.district, p.locality, p.lifecycle_status, (SELECT COUNT(*) FROM rental_agreements ra WHERE ra.property_id = p.id AND ra.status IN ('active','notice_period')) AS active_agr_cnt FROM rental_requests pv JOIN properties p ON p.id = pv.property_id WHERE pv.request_type = 'visit' AND pv.tenant_id = ?";
$vParams = [$uid];
if ($searchQ !== '') {
    $vSql .= ' AND (p.title LIKE ? OR p.district LIKE ? OR p.locality LIKE ?)';
    $like = '%' . $searchQ . '%';
    $vParams[] = $like;
    $vParams[] = $like;
    $vParams[] = $like;
}
if ($statusFilter !== '') {
    $vSql .= ' AND pv.status = ?';
    $vParams[] = $statusFilter;
}
$vSql .= ' ORDER BY pv.visit_date DESC';
$visits = $pdo->prepare($vSql);
$visits->execute($vParams);
$list = $visits->fetchAll();

$dashSection = 'tenant';
$activeMenu = 'visits';
$pageTitle = 'My Property Visits – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <div class="page-banner">
      <div>
        <span class="badge" style="background:rgba(255,255,255,0.16);color:#fff;margin-bottom:8px;"><i class="fas fa-calendar-alt"></i> Physical Tours</span>
        <h2>Property Visits</h2>
        <p>Schedule time-slotted tours and apply right away once you inspect a home.</p>
      </div>
    </div>
    <div class="grid grid-3">
      <div class="card">
        <h3 style="margin-top:0;">Schedule a Visit</h3>
        <form method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="book_visit">
          <div class="form-group">
            <label class="form-label">Property</label>
            <input type="text" id="visitPropSearch" class="form-control" placeholder="Search property by name or district..." style="margin-bottom:6px;font-size:0.86rem;">
            <select name="property_id" id="visitPropSelect" class="form-control" required>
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
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
          <h3 style="margin:0;">My Scheduled Visits</h3>
          <form method="GET" style="display:flex;gap:6px;flex-wrap:wrap;margin:0;">
            <input type="text" name="q" class="form-control" placeholder="Search property, locality..." value="<?= e($searchQ) ?>" style="width:180px;font-size:0.84rem;padding:6px 10px;">
            <select name="status_filter" class="form-control" style="width:auto;font-size:0.84rem;padding:6px 10px;">
              <option value="">All Statuses</option>
              <?php foreach (['pending','approved','rejected','cancelled','completed'] as $stOpt): ?>
                <option value="<?= e($stOpt) ?>" <?= $statusFilter===$stOpt?'selected':'' ?>><?= ucfirst(e($stOpt)) ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i></button>
            <?php if ($searchQ !== '' || $statusFilter !== ''): ?>
              <a href="<?= BASE_URL ?>/tenant/visits.php" class="btn btn-outline btn-sm">Reset</a>
            <?php endif; ?>
          </form>
        </div>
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
                    <?php if (in_array($v['status'], ['approved', 'completed'], true)):
                      $isTaken = in_array($v['lifecycle_status'], ['OCCUPIED', 'SOLD_OUT'], true) || (int)$v['active_agr_cnt'] > 0;
                      $appChk = $pdo->prepare("SELECT status FROM rental_requests WHERE request_type = 'application' AND property_id = ? AND tenant_id = ? AND status IN ('pending','approved') LIMIT 1");
                      $appChk->execute([$v['property_id'], $uid]);
                      $existingAppStatus = $appChk->fetchColumn();
                    ?>
                      <?php if ($existingAppStatus): ?>
                        <span class="badge badge-success">Application: <?= e($existingAppStatus) ?></span>
                      <?php elseif ($isTaken): ?>
                        <button type="button" class="btn btn-outline btn-sm" style="margin-bottom:4px;color:var(--danger);border-color:var(--danger);" onclick="alert('The property has already been sold.')">
                          Already Occupied / Sold
                        </button>
                      <?php else: ?>
                        <a href="<?= BASE_URL ?>/tenant/apply.php?property_id=<?= (int)$v['property_id'] ?>&visit_id=<?= (int)$v['id'] ?>" class="btn btn-primary btn-sm" style="margin-bottom:4px;">
                          <i class="fas fa-file-signature"></i> Apply for Rental
                        </a>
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
<script>
document.getElementById('visitPropSearch')?.addEventListener('input', function() {
  const q = this.value.toLowerCase().trim();
  const sel = document.getElementById('visitPropSelect');
  let firstVisible = null;
  Array.from(sel.options).forEach(opt => {
    const match = opt.text.toLowerCase().includes(q);
    opt.style.display = match ? '' : 'none';
    if (match && !firstVisible) firstVisible = opt;
  });
  if (firstVisible && sel.selectedOptions[0]?.style.display === 'none') {
    sel.value = firstVisible.value;
  }
});
</script>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

