<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('owner');
$pdo = getDB();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $tid = (int)($_POST['ticket_id'] ?? 0);
    $chk = $pdo->prepare('SELECT mt.*, p.owner_id FROM maintenance_tickets mt JOIN properties p ON p.id = mt.property_id WHERE mt.id = ? AND p.owner_id = ?');
    $chk->execute([$tid, $uid]);
    if ($tk = $chk->fetch()) {
        $pdo->prepare('UPDATE maintenance_tickets SET status=?, technician_name=?, technician_phone=?, actual_cost=?, resolution_notes=? WHERE id=?')
            ->execute([
                $_POST['status'] ?? $tk['status'],
                trim($_POST['technician_name'] ?? ''),
                trim($_POST['technician_phone'] ?? ''),
                (float)($_POST['actual_cost'] ?? 0),
                trim($_POST['resolution_notes'] ?? ''),
                $tid
            ]);
        add_notification($pdo, (int)$tk['tenant_id'], 'maintenance', 'Ticket ' . $tk['ticket_number'] . ' Updated', 'Status changed to ' . ($_POST['status'] ?? $tk['status']), 'tenant/maintenance.php');
        flash_set('success', 'Ticket updated.');
    }
    redirect('owner/maintenance.php');
}

$tickets = $pdo->prepare('SELECT mt.*, p.title AS property_title, u.full_name AS tenant_name FROM maintenance_tickets mt JOIN properties p ON p.id = mt.property_id JOIN users u ON u.id = mt.tenant_id WHERE p.owner_id = ? ORDER BY mt.is_emergency DESC, mt.created_at DESC');
$tickets->execute([$uid]);
$list = $tickets->fetchAll();

$providers = $pdo->query('SELECT name, category, phone FROM service_providers ORDER BY is_verified DESC, rating DESC')->fetchAll();

$dashSection = 'owner';
$activeMenu = 'maintenance';
$pageTitle = 'Maintenance Tickets – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Property Maintenance Tickets</h2>
    <?php foreach ($list as $t): ?>
      <div class="card" style="margin-bottom:16px;">
        <div style="display:flex;justify-content:space-between;flex-wrap:wrap;">
          <div>
            <strong><?= e($t['ticket_number']) ?>: <?= e($t['title']) ?></strong>
            <?php if ($t['is_emergency']): ?><span class="badge badge-danger">EMERGENCY</span><?php endif; ?>
            <div style="font-size:0.85rem;color:var(--text-muted);"><?= e($t['property_title']) ?> &bull; Tenant: <?= e($t['tenant_name']) ?> &bull; <?= e($t['category']) ?></div>
          </div>
          <span class="badge badge-info"><?= e($t['status']) ?></span>
        </div>
        <p style="font-size:0.9rem;margin:8px 0;"><?= e($t['description']) ?></p>
        <form method="POST" class="grid grid-4" style="align-items:end;gap:10px;">
          <?= csrf_field() ?>
          <input type="hidden" name="ticket_id" value="<?= (int)$t['id'] ?>">
          <div>
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
              <?php foreach (['Open','In Progress','Resolved','Rejected'] as $s): ?><option <?= $t['status']===$s?'selected':'' ?>><?= e($s) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="form-label">Technician Name</label>
            <input type="text" name="technician_name" class="form-control" list="providerList" value="<?= e($t['technician_name']) ?>" placeholder="Type or pick verified tech">
            <datalist id="providerList">
              <?php foreach ($providers as $sp): ?>
                <option value="<?= e($sp['name']) ?> (<?= e($sp['phone']) ?>)"><?= e($sp['category']) ?></option>
              <?php endforeach; ?>
            </datalist>
          </div>
          <div><label class="form-label">Actual Cost (₹)</label><input type="number" name="actual_cost" class="form-control" value="<?= e((string)$t['actual_cost']) ?>"></div>
          <div><label class="form-label">Resolution Notes</label><input type="text" name="resolution_notes" class="form-control" value="<?= e($t['resolution_notes']) ?>"></div>
          <button type="submit" class="btn btn-primary btn-sm">Update Ticket</button>
        </form>
      </div>
    <?php endforeach; ?>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

