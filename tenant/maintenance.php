<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('tenant');
$pdo = getDB();
$uid = (int)$user['id'];

$agrStmt = $pdo->prepare("SELECT ra.property_id, p.title, p.owner_id FROM rental_agreements ra JOIN properties p ON p.id = ra.property_id WHERE ra.tenant_id = ? AND ra.status IN ('active','notice_period')");
$agrStmt->execute([$uid]);
$myProps = $agrStmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'create_ticket') {
        $pid = (int)($_POST['property_id'] ?? 0);
        $photo = null;
        if (!empty($_FILES['photo']['name'])) {
            $up = upload_file($_FILES['photo'], 'maintenance', ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'], 5242880);
            if ($up['ok']) $photo = $up['path'];
        }
        $tNum = 'TKT-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(2)));
        $pdo->prepare("INSERT INTO service_tickets (ticket_code, ticket_source, property_id, requester_id, category, priority, is_emergency, title, description, image_path, job_status) VALUES (?, 'tenant_maintenance', ?, ?, ?, ?, ?, ?, ?, ?, 'Open')")
            ->execute([
                $tNum, $pid, $uid,
                $_POST['category'] ?? 'Other',
                $_POST['priority'] ?? 'Medium',
                isset($_POST['is_emergency']) ? 1 : 0,
                trim($_POST['title']),
                trim($_POST['description']),
                $photo
            ]);
        $oStmt = $pdo->prepare('SELECT owner_id, title FROM properties WHERE id = ?');
        $oStmt->execute([$pid]);
        if ($pr = $oStmt->fetch()) {
            add_notification($pdo, (int)$pr['owner_id'], 'maintenance', 'New Maintenance Ticket ' . $tNum, $_POST['title'] . ' (' . $pr['title'] . ')', 'owner/maintenance.php');
        }
        flash_set('success', 'Maintenance ticket ' . $tNum . ' created.');
    } elseif ($action === 'feedback') {
        $tid = (int)($_POST['ticket_id'] ?? 0);
        $pdo->prepare("UPDATE service_tickets SET review_text = ?, rating = ? WHERE id = ? AND ticket_source = 'tenant_maintenance' AND requester_id = ?")
            ->execute([trim($_POST['tenant_feedback'] ?? ''), (int)($_POST['tenant_rating'] ?? 5), $tid, $uid]);
        flash_set('success', 'Feedback submitted.');
    }
    redirect('tenant/maintenance.php');
}

$tickets = $pdo->prepare("SELECT mt.*, mt.ticket_code AS ticket_number, mt.job_status AS status, mt.image_path AS photo_path, mt.review_text AS tenant_feedback, mt.rating AS tenant_rating, p.title AS property_title FROM service_tickets mt JOIN properties p ON p.id = mt.property_id WHERE mt.ticket_source = 'tenant_maintenance' AND mt.requester_id = ? ORDER BY mt.created_at DESC");
$tickets->execute([$uid]);
$list = $tickets->fetchAll();

$dashSection = 'tenant';
$activeMenu = 'maintenance';
$pageTitle = 'Maintenance & Complaints – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Maintenance &amp; Complaint Tracker</h2>
    <div class="grid grid-3">
      <div class="card">
        <h3 style="margin-top:0;">Raise New Ticket</h3>
        <?php if (!$myProps): ?>
          <p style="color:var(--text-muted);">No active rented property found.</p>
        <?php else: ?>
          <form method="POST" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create_ticket">
            <div class="form-group">
              <label class="form-label">Property</label>
              <select name="property_id" class="form-control">
                <?php foreach ($myProps as $mp): ?><option value="<?= (int)$mp['property_id'] ?>"><?= e($mp['title']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="grid grid-2">
              <div class="form-group">
                <label class="form-label">Category</label>
                <select name="category" class="form-control"><option>Electrical</option><option>Plumbing</option><option>Water supply</option><option>Internet</option><option>Structural damage</option><option>Cleaning</option><option>Security</option><option>Other</option></select>
              </div>
              <div class="form-group">
                <label class="form-label">Priority</label>
                <select name="priority" class="form-control"><option>Low</option><option selected>Medium</option><option>High</option></select>
              </div>
            </div>
            <div class="form-group"><label><input type="checkbox" name="is_emergency"> Emergency Complaint</label></div>
            <div class="form-group"><label class="form-label">Issue Title *</label><input type="text" name="title" class="form-control" required></div>
            <div class="form-group"><label class="form-label">Description *</label><textarea name="description" class="form-control" rows="3" required></textarea></div>
            <div class="form-group"><label class="form-label">Photo (Optional)</label><input type="file" name="photo" accept="image/*" class="form-control"></div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Submit Ticket</button>
          </form>
        <?php endif; ?>
      </div>

      <div class="card" style="grid-column:span 2;">
        <h3 style="margin-top:0;">My Tickets</h3>
        <?php foreach ($list as $t): ?>
          <div style="padding:12px 0;border-bottom:1px solid var(--border);">
            <div style="display:flex;justify-content:space-between;">
              <strong><?= e($t['ticket_number']) ?>: <?= e($t['title']) ?></strong>
              <span class="badge badge-<?= $t['status']==='Resolved'?'success':($t['is_emergency']?'danger':'info') ?>"><?= e($t['status']) ?></span>
            </div>
            <div style="font-size:0.84rem;color:var(--text-muted);"><?= e($t['category']) ?> &bull; Priority: <?= e($t['priority']) ?> <?= $t['technician_name'] ? ' &bull; Tech: '.e($t['technician_name']) : '' ?></div>
            <p style="font-size:0.88rem;margin:6px 0;"><?= e($t['description']) ?></p>
            <?php if ((float)$t['actual_cost'] > 0): ?><div style="font-size:0.84rem;"><strong>Actual Cost:</strong> <?= format_inr($t['actual_cost']) ?></div><?php endif; ?>
            <?php if ($t['resolution_notes']): ?><div style="font-size:0.84rem;color:var(--success);">Resolution: <?= e($t['resolution_notes']) ?></div><?php endif; ?>
            <?php if ($t['status'] === 'Resolved' && !$t['tenant_feedback']): ?>
              <form method="POST" style="display:flex;gap:6px;margin-top:6px;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="feedback">
                <input type="hidden" name="ticket_id" value="<?= (int)$t['id'] ?>">
                <input type="text" name="tenant_feedback" class="form-control" placeholder="Rate resolution..." style="font-size:0.8rem;" required>
                <button type="submit" class="btn btn-outline btn-sm">Send Feedback</button>
              </form>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

