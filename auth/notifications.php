<?php
require_once __DIR__ . '/../config/config.php';
$user = require_login();
$pdo = getDB();
$uid = (int)$user['id'];

if (isset($_GET['open'])) {
    $nid = (int)$_GET['open'];
    $nStmt = $pdo->prepare('SELECT link FROM notifications WHERE id = ? AND user_id = ? LIMIT 1');
    $nStmt->execute([$nid, $uid]);
    if ($row = $nStmt->fetch()) {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?')->execute([$nid, $uid]);
        if (!empty($row['link'])) {
            redirect(ltrim($row['link'], '/'));
        }
    }
    redirect('auth/notifications.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'mark_all_read') {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$uid]);
        flash_set('success', 'All notifications marked as read.');
    } elseif ($act === 'dismiss_one') {
        $nid = (int)($_POST['notif_id'] ?? 0);
        if ($nid > 0) {
            $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?')->execute([$nid, $uid]);
        }
        if (!empty($_POST['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(['ok' => true]);
            exit;
        }
        $ret = trim($_POST['return_to'] ?? '');
        if ($ret !== '' && str_starts_with($ret, '/') && !str_starts_with($ret, '//')) {
            header('Location: ' . $ret);
            exit;
        }
    } elseif ($act === 'save_prefs') {
        $pdo->prepare('
            UPDATE users
            SET notify_messages=?, notify_visits=?, notify_applications=?, notify_rent=?, notify_maintenance=?, notify_watchlist=?, notify_expiry=?
            WHERE id = ?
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

$notifs = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? AND is_notice = 0 ORDER BY created_at DESC, id DESC LIMIT 50');
$notifs->execute([$uid]);
$list = $notifs->fetchAll();

$prefs = $user;

$dashSection = match ($user['role']) {
    'admin' => 'admin',
    'service_provider' => 'service_provider',
    default => user_can_act_as($user, 'owner') ? 'owner' : 'tenant',
};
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
            <div class="notif-item <?= $n['is_read'] ? '' : 'notif-unread' ?>">
              <div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                <strong><?= e($n['title']) ?></strong>
                <small style="color:var(--text-muted);"><?= e($n['created_at']) ?></small>
              </div>
              <p style="margin:4px 0;font-size:0.9rem;"><?= e($n['message']) ?></p>
              <?php if ($n['link']): ?>
                <a href="<?= BASE_URL ?>/auth/notifications.php?open=<?= (int)$n['id'] ?>" style="font-size:0.84rem;">View Details &rarr;</a>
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

