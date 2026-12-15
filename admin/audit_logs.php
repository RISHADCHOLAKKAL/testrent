<?php
require_once __DIR__ . '/../config/config.php';
$admin = require_role('admin');
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_settings') {
    require_csrf();
    foreach ($_POST['settings'] ?? [] as $k => $v) {
        $pdo->prepare("INSERT INTO app_configs (config_type, config_key, config_value) VALUES ('setting', ?, ?) ON DUPLICATE KEY UPDATE config_value = VALUES(config_value)")
            ->execute([$k, trim($v)]);
    }
    log_audit($pdo, (int)$admin['id'], 'settings_updated', 'system', 0, 'System settings updated');
    flash_set('success', 'System settings saved.');
    redirect('admin/audit_logs.php');
}

$settings = $pdo->query("SELECT id, config_key AS setting_key, config_value AS setting_value, updated_at FROM app_configs WHERE config_type = 'setting' ORDER BY config_key ASC")->fetchAll();
$autoMsgEnabled = get_system_setting($pdo, 'auto_message_on_property_taken', '1');
$audits = $pdo->query("SELECT al.*, al.action_or_status AS action, u.full_name AS admin_name FROM activity_logs al LEFT JOIN users u ON u.id = al.actor_id WHERE al.log_domain = 'security' AND al.event_type = 'admin_action' ORDER BY al.created_at DESC LIMIT 30")->fetchAll();
$mlLogs = $pdo->query("SELECT *, actor_id AS user_id, predicted_value AS predicted_rent FROM activity_logs WHERE log_domain = 'analytics' AND event_type = 'rent_prediction' ORDER BY created_at DESC LIMIT 15")->fetchAll();

$dashSection = 'admin';
$activeMenu = 'audit';
$pageTitle = 'Audit Logs & Settings – Admin';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Audit Logs, ML Statistics &amp; System Settings</h2>

    <div class="grid grid-2" style="margin-bottom:22px;">
      <form method="POST" class="card">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_settings">
        <h3 style="margin-top:0;">System Settings</h3>
        <?php foreach ($settings as $s):
          if ($s['setting_key'] === 'auto_message_on_property_taken') continue;
        ?>
          <div class="form-group">
            <label class="form-label"><?= e($s['setting_key']) ?></label>
            <input type="text" name="settings[<?= e($s['setting_key']) ?>]" class="form-control" value="<?= e($s['setting_value']) ?>">
          </div>
        <?php endforeach; ?>
        <div class="form-group">
          <label class="form-label">Auto-Send Messages to Owner &amp; Tenant When Property Is Taken</label>
          <select name="settings[auto_message_on_property_taken]" class="form-control">
            <option value="1" <?= $autoMsgEnabled === '1' ? 'selected' : '' ?>>Enabled (Automatically message Owner &amp; Tenant)</option>
            <option value="0" <?= $autoMsgEnabled === '0' ? 'selected' : '' ?>>Disabled</option>
          </select>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Save Settings</button>
      </form>

      <div class="card">
        <h3 style="margin-top:0;">Recent ML Rent Prediction Logs</h3>
        <div class="table-wrap">
          <table class="data-table">
            <thead><tr><th>Date</th><th>Predicted Rent</th><th>Source</th><th>Confidence</th></tr></thead>
            <tbody>
              <?php foreach ($mlLogs as $m): ?>
                <tr>
                  <td><?= e($m['created_at']) ?></td>
                  <td><?= format_inr($m['predicted_rent']) ?></td>
                  <td><code><?= e($m['model_source']) ?></code></td>
                  <td><?= e($m['confidence']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card table-wrap">
      <h3 style="margin-top:0;">Admin Audit Trail</h3>
      <table class="data-table">
        <thead><tr><th>Timestamp</th><th>Actor</th><th>Action</th><th>Target</th><th>Details</th><th>IP</th></tr></thead>
        <tbody>
          <?php foreach ($audits as $a): ?>
            <tr>
              <td><?= e($a['created_at']) ?></td>
              <td><?= e($a['admin_name'] ?: 'System') ?></td>
              <td><code><?= e($a['action']) ?></code></td>
              <td><?= e($a['target_type']) ?> #<?= (int)$a['target_id'] ?></td>
              <td><?= e($a['details']) ?></td>
              <td><?= e($a['ip_address']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

