<?php
require_once __DIR__ . '/../config/config.php';
$admin = require_role('admin');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $pid = (int)($_POST['property_id'] ?? 0);
    $act = $_POST['action'] ?? '';
    if (in_array($act, ['approved', 'rejected', 'flagged'], true)) {
        $pdo->prepare('UPDATE properties SET approval_status = ? WHERE id = ?')->execute([$act, $pid]);
        $pInfo = $pdo->prepare('SELECT owner_id, title FROM properties WHERE id = ? LIMIT 1');
        $pInfo->execute([$pid]);
        if ($pi = $pInfo->fetch()) {
            add_notification($pdo, (int)$pi['owner_id'], 'property', 'Property ' . ucfirst($act), 'Your property "' . $pi['title'] . '" was ' . $act . ' by Admin.', 'owner/properties.php');
        }
        log_audit($pdo, (int)$admin['id'], 'property_moderation_' . $act, 'property', $pid, 'Approval status set to ' . $act);
    } elseif ($act === 'verify_kseb') {
        $pdo->prepare('UPDATE properties SET kseb_verified = 1 WHERE id = ?')->execute([$pid]);
        log_audit($pdo, (int)$admin['id'], 'kseb_verified', 'property', $pid, 'Admin verified KSEB consumer number');
    }
    flash_set('success', 'Property updated.');
    redirect('admin/properties.php');
}

$props = $pdo->query("SELECT p.*, u.full_name AS owner_name FROM properties p JOIN users u ON u.id = p.owner_id ORDER BY FIELD(p.approval_status, 'pending', 'flagged', 'approved', 'rejected'), p.created_at DESC")->fetchAll();
$dashSection = 'admin';
$activeMenu = 'properties';
$pageTitle = 'Property Moderation – Admin';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Property &amp; KSEB Moderation</h2>
    <div class="card table-wrap">
      <table class="data-table">
        <thead><tr><th>Property</th><th>Owner</th><th>KSEB (Masked)</th><th>Flags</th><th>Approval</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($props as $p): ?>
            <tr>
              <td><a href="<?= BASE_URL ?>/public/property_details.php?id=<?= (int)$p['id'] ?>"><?= e($p['title']) ?></a><br><small><?= e($p['district']) ?></small></td>
              <td><?= e($p['owner_name']) ?></td>
              <td><?= e(mask_kseb($p['kseb_consumer_number'])) ?> <?= $p['kseb_verified']?'<span class="badge badge-success">Verified</span>':'' ?></td>
              <td>
                <?php if ($p['is_suspicious']): ?><span class="badge badge-danger">Suspicious: <?= e($p['suspicious_reason']) ?></span><?php endif; ?>
                <?php if ($p['is_duplicate_flagged']): ?><span class="badge badge-warning">Possible Duplicate</span><?php endif; ?>
              </td>
              <td><span class="badge badge-info"><?= e($p['approval_status']) ?></span></td>
              <td>
                <form method="POST" style="display:flex;gap:4px;flex-wrap:wrap;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="property_id" value="<?= (int)$p['id'] ?>">
                  <button name="action" value="approved" class="btn btn-success btn-sm">Approve</button>
                  <button name="action" value="rejected" class="btn btn-danger btn-sm">Reject</button>
                  <?php if (!$p['kseb_verified']): ?><button name="action" value="verify_kseb" class="btn btn-outline btn-sm">Verify KSEB</button><?php endif; ?>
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

