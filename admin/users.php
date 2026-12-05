<?php
require_once __DIR__ . '/../config/config.php';
$admin = require_role('admin');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $targetId = (int)($_POST['user_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    if ($targetId !== (int)$admin['id'] && in_array($status, ['active', 'suspended', 'deleted'], true)) {
        $pdo->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$status, $targetId]);
        log_audit($pdo, (int)$admin['id'], 'user_status_' . $status, 'user', $targetId, 'Admin changed user status to ' . $status);
        flash_set('success', 'User status updated.');
    }
    redirect('admin/users.php');
}

$users = $pdo->query('SELECT * FROM users ORDER BY created_at DESC')->fetchAll();
$dashSection = 'admin';
$activeMenu = 'users';
$pageTitle = 'User Management – Admin';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">User Management</h2>
    <div class="card table-wrap">
      <table class="data-table">
        <thead><tr><th>ID</th><th>Name</th><th>Email / Mobile</th><th>Role</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td><?= (int)$u['id'] ?></td>
              <td><?= e($u['full_name']) ?></td>
              <td><?= e($u['email']) ?><br><small><?= e($u['mobile']) ?></small></td>
              <td><?= e($u['role']) ?> <?= $u['can_be_owner']?'(Owner)':'' ?> <?= $u['can_be_tenant']?'(Tenant)':'' ?></td>
              <td><span class="badge badge-<?= $u['status']==='active'?'success':'danger' ?>"><?= e($u['status']) ?></span></td>
              <td>
                <?php if ((int)$u['id'] !== (int)$admin['id']): ?>
                  <form method="POST" style="display:flex;gap:4px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                    <button name="status" value="active" class="btn btn-success btn-sm">Activate</button>
                    <button name="status" value="suspended" class="btn btn-warning btn-sm">Suspend</button>
                  </form>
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

