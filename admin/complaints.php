<?php
require_once __DIR__ . '/../config/config.php';
$admin = require_role('admin');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'assign_provider') {
    require_csrf();
    $cid = (int)($_POST['complaint_id'] ?? 0);
    $spId = (int)($_POST['provider_id'] ?? 0);

    $cStmt = $pdo->prepare("SELECT *, ticket_code AS complaint_code, requester_id AS owner_id FROM service_tickets WHERE id = ? AND ticket_source = 'owner_complaint' LIMIT 1");
    $cStmt->execute([$cid]);
    $spStmt = $pdo->prepare('SELECT * FROM service_providers WHERE id = ? LIMIT 1');
    $spStmt->execute([$spId]);

    if (($comp = $cStmt->fetch()) && ($sp = $spStmt->fetch())) {
        $pdo->prepare("UPDATE service_tickets SET assigned_provider_id = ?, job_status = 'Assigned' WHERE id = ?")->execute([$spId, $cid]);
        if ($sp['user_id']) {
            add_notification($pdo, (int)$sp['user_id'], 'service', 'New Service Assignment', 'Admin assigned complaint ' . $comp['complaint_code'] . ' (' . $comp['category'] . ') to you.', 'service_provider/jobs.php');
        }
        add_notification($pdo, (int)$comp['owner_id'], 'service', 'Provider Assigned', $sp['name'] . ' was assigned to your complaint ' . $comp['complaint_code'], 'owner/complaints.php');
        log_audit($pdo, (int)$admin['id'], 'assign_service_provider', 'owner_complaint', $cid, 'Assigned provider #' . $spId);
        flash_set('success', 'Service provider assigned and notified.');
    }
    redirect('admin/complaints.php');
}

$complaints = $pdo->query("
    SELECT oc.*, oc.ticket_code AS complaint_code, oc.requester_id AS owner_id,
           p.title AS property_title, p.district, p.locality, u.full_name AS owner_name,
           sp.name AS provider_name,
           oc.estimated_amount AS latest_quote,
           IF(oc.payment_status = 'unpaid', NULL, oc.payment_status) AS pay_status
    FROM service_tickets oc
    JOIN properties p ON p.id = oc.property_id
    JOIN users u ON u.id = oc.requester_id
    LEFT JOIN service_providers sp ON sp.id = oc.assigned_provider_id
    WHERE oc.ticket_source = 'owner_complaint'
    ORDER BY oc.created_at DESC
")->fetchAll();

$activeProviders = $pdo->query("SELECT id, name, category, district, locality FROM service_providers WHERE approval_status='approved' AND is_active=1 ORDER BY category ASC, district ASC")->fetchAll();

$dashSection = 'admin';
$activeMenu = 'complaints';
$pageTitle = 'Owner Complaints & Provider Assignment – Admin';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Owner Complaints &amp; Service Provider Assignment</h2>
    <div class="card table-wrap">
      <table class="data-table">
        <thead><tr><th>Code &amp; Property</th><th>Owner</th><th>Category &amp; Issue</th><th>Status / Quote / Pay</th><th>Assign Provider</th></tr></thead>
        <tbody>
          <?php foreach ($complaints as $c): ?>
            <tr>
              <td><strong><?= e($c['complaint_code']) ?></strong><br><?= e($c['property_title']) ?><br><small><?= e($c['locality']) ?>, <?= e($c['district']) ?></small></td>
              <td><?= e($c['owner_name']) ?><br><small><?= e($c['contact_phone']) ?></small></td>
              <td><span class="badge badge-primary"><?= e($c['category']) ?></span><br><small><?= e($c['description']) ?></small></td>
              <td>
                <span class="badge badge-info"><?= e($c['job_status']) ?></span>
                <?php if ($c['provider_name']): ?><div style="font-size:0.8rem;">Tech: <?= e($c['provider_name']) ?></div><?php endif; ?>
                <?php if ($c['latest_quote']): ?><div style="font-size:0.8rem;">Quote: <?= format_inr($c['latest_quote']) ?> (<?= e($c['pay_status'] ?: 'unpaid') ?>)</div><?php endif; ?>
              </td>
              <td>
                <form method="POST" style="display:flex;gap:6px;flex-wrap:wrap;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="assign_provider">
                  <input type="hidden" name="complaint_id" value="<?= (int)$c['id'] ?>">
                  <select name="provider_id" class="form-control" style="max-width:220px;font-size:0.8rem;" required>
                    <option value="">-- Select Provider --</option>
                    <?php foreach ($activeProviders as $ap): ?>
                      <option value="<?= (int)$ap['id'] ?>" <?= (int)$c['assigned_provider_id']===(int)$ap['id']?'selected':'' ?>>
                        <?= e($ap['category']) ?>: <?= e($ap['name']) ?> (<?= e($ap['district']) ?>)
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" class="btn btn-primary btn-sm">Assign</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

