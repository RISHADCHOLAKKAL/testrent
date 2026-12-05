<?php
require_once __DIR__ . '/../config/config.php';
$user = require_login();
$pdo = getDB();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'mark_all_read') {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$uid]);
        flash_set('success', 'All notifications marked as read.');
    } elseif ($act === 'save_prefs') {
        $pdo->prepare('
            UPDATE notification_preferences
            SET notify_messages=?, notify_visits=?, notify_applications=?, notify_rent=?, notify_maintenance=?, notify_watchlist=?, notify_expiry=?
            WHERE user_id = ?
        ')->execute([
            isset($_POST['notify_messages']) ? 1 : 0,
            isset($_POST['notify_visits']) ? 1 : 0,
            isset($_POST['notify_applications']) ? 1 : 0,
            isset($_POST['notify_rent']) ? 1 : 0,
            isset($_POST['notify_maintenance']) ? 1 : 0,
            isset($_POST['notify_watchlist']) ? 1 : 0,
            isset($_POST['notify_expiry']) ? 1 : 0,
            $uid
        ]);
        flash_set('success', 'Notification preferences updated.');
    }
    redirect('auth/notifications.php');
}

$notifs = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50');
$notifs->execute([$uid]);
$list = $notifs->fetchAll();

$prefsStmt = $pdo->prepare('SELECT * FROM notification_preferences WHERE user_id = ?');
$prefsStmt->execute([$uid]);
$prefs = $prefsStmt->fetch() ?: [];

$dashSection = $user['role'] === 'admin' ? 'admin' : (user_can_act_as($user, 'owner') ? 'owner' : 'tenant');
$activeMenu = 'notifications';
$pageTitle = 'Notifications – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
      <h2 style="margin:0;">Notification Center</h2>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="mark_all_read">
        <button type="submit" class="btn btn-outline btn-sm">Mark All Read</button>
      </form>
    </div>

    <div class="grid grid-3">
      <div class="card" style="grid-column:span 2;">
        <h3 style="margin-top:0;">Recent Alerts</h3>
        <?php if (!$list): ?>
          <p style="color:var(--text-muted);">No notifications yet.</p>
        <?php else: ?>
          <?php foreach ($list as $n): ?>
            <div style="padding:12px;border-bottom:1px solid var(--border);background:<?= $n['is_read']?'transparent':'#f0f9ff' ?>;">
              <div style="display:flex;justify-content:space-between;">
                <strong><?= e($n['title']) ?></strong>
                <small style="color:var(--text-muted);"><?= e($n['created_at']) ?></small>
              </div>
              <p style="margin:4px 0;font-size:0.9rem;"><?= e($n['message']) ?></p>
              <?php if ($n['link']): ?>
                <a href="<?= BASE_URL . '/' . ltrim(e($n['link']), '/') ?>" style="font-size:0.84rem;">View Details &rarr;</a>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <div class="card">
        <h3 style="margin-top:0;">Preferences</h3>
        <form method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save_prefs">
          <?php
          $items = [
            'notify_messages' => 'Direct Messages',
            'notify_visits' => 'Visit Requests & Approvals',
            'notify_applications' => 'Rental Applications',
            'notify_rent' => 'Rent Due & Overdue Alerts',
            'notify_maintenance' => 'Maintenance Updates',
            'notify_watchlist' => 'Watchlist & Price Drops',
            'notify_expiry' => '15-Day Listing Expiry'
          ];
          foreach ($items as $k => $lbl):
          ?>
            <div style="margin-bottom:10px;">
              <label><input type="checkbox" name="<?= $k ?>" <?= !isset($prefs[$k]) || $prefs[$k] ? 'checked' : '' ?>> <?= e($lbl) ?></label>
            </div>
          <?php endforeach; ?>
          <button type="submit" class="btn btn-primary btn-sm" style="margin-top:8px;">Save Preferences</button>
        </form>
      </div>
    </div>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

