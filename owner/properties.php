<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('owner');
$pdo = getDB();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    $propId = (int)($_POST['property_id'] ?? 0);

    $chk = $pdo->prepare('SELECT * FROM properties WHERE id = ? AND owner_id = ? LIMIT 1');
    $chk->execute([$propId, $uid]);
    $prop = $chk->fetch();

    if ($prop) {
        if ($action === 'confirm_available') {
            $wasExpired = (int)$prop['is_expired_hidden'] === 1;
            $nextExp = date('Y-m-d H:i:s', strtotime('+' . LISTING_EXPIRY_DAYS . ' days'));
            $pdo->prepare('UPDATE properties SET last_confirmed_at = NOW(), expires_at = ?, is_expired_hidden = 0 WHERE id = ?')->execute([$nextExp, $propId]);
            $pdo->prepare("INSERT INTO property_history_logs (property_id, event_type, actor_id, old_value, new_value, reason, effective_at) VALUES (?, 'availability_confirm', ?, NULL, ?, ?, ?)")
                ->execute([$propId, $uid, $wasExpired ? 'reactivated' : 'confirmed', 'Owner confirmed 15-day availability', $nextExp]);
            flash_set('success', 'Listing availability confirmed for another 15 days!');
        } elseif ($action === 'change_status') {
            $newStatus = $_POST['lifecycle_status'] ?? 'AVAILABLE';
            if (isset(LIFECYCLE_STATUSES[$newStatus])) {
                $pdo->prepare('UPDATE properties SET lifecycle_status = ? WHERE id = ?')->execute([$newStatus, $propId]);
                $pdo->prepare("INSERT INTO property_history_logs (property_id, event_type, actor_id, old_value, new_value, reason, effective_at) VALUES (?, 'status_change', ?, ?, ?, ?, NOW())")
                    ->execute([$propId, $uid, $prop['lifecycle_status'], $newStatus, trim($_POST['reason'] ?? 'Owner updated status')]);

                $autoOn = isset($_POST['auto_message_option_present'])
                    ? !empty($_POST['auto_send_message'])
                    : (get_system_setting($pdo, 'auto_message_on_property_taken', '1') === '1');
                if ($autoOn && in_array($newStatus, ['OCCUPIED', 'SOLD_OUT'], true)) {
                    $agStmt = $pdo->prepare("SELECT agreement_code, tenant_id, start_date FROM rental_agreements WHERE property_id = ? AND owner_id = ? AND status IN ('active', 'notice_period') ORDER BY id DESC LIMIT 1");
                    $agStmt->execute([$propId, $uid]);
                    if ($ag = $agStmt->fetch()) {
                        send_property_taken_messages($pdo, $propId, $uid, (int)$ag['tenant_id'], $prop['title'], $ag['agreement_code'], $newStatus, $ag['start_date']);
                    } else {
                        add_notification($pdo, $uid, 'property', 'Property Marked ' . $newStatus, '"' . $prop['title'] . '" has been marked as ' . $newStatus . '.', 'owner/properties.php');
                    }
                }
                flash_set('success', 'Property status updated to ' . $newStatus);
            }
        } elseif ($action === 'delete_property') {
            $pdo->prepare('DELETE FROM properties WHERE id = ? AND owner_id = ?')->execute([$propId, $uid]);
            flash_set('info', 'Property deleted.');
        }
    }
    redirect('owner/properties.php');
}

$stmt = $pdo->prepare("
    SELECT p.*,
           (SELECT file_path FROM media_documents WHERE entity_type = 'property' AND entity_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) AS primary_image
    FROM properties p
    WHERE p.owner_id = ?
    ORDER BY p.created_at DESC
");
$stmt->execute([$uid]);
$props = $stmt->fetchAll();
$autoMsgDefaultOn = get_system_setting($pdo, 'auto_message_on_property_taken', '1') === '1';

$dashSection = 'owner';
$activeMenu = 'properties';
$pageTitle = 'My Properties – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <div class="page-banner">
      <div>
        <span class="badge" style="background:rgba(255,255,255,0.16);color:#fff;margin-bottom:8px;"><i class="fas fa-home"></i> Portfolio Manager</span>
        <h2>My Properties</h2>
        <p>Manage availability confirmations, status updates, and auto-notifications.</p>
      </div>
      <a href="<?= BASE_URL ?>/owner/add_property.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add Property</a>
    </div>

    <?php if (!$props): ?>
      <div class="card"><p>You haven't listed any properties yet. <a href="<?= BASE_URL ?>/owner/add_property.php">Add your first property</a>.</p></div>
    <?php else: ?>
      <div class="grid grid-2">
        <?php foreach ($props as $p):
          $st = LIFECYCLE_STATUSES[$p['lifecycle_status']] ?? ['label' => $p['lifecycle_status'], 'badge' => 'secondary'];
        ?>
          <div class="card">
            <div class="prop-manage-head">
              <img src="<?= e(property_image_url($p['primary_image'])) ?>" style="width:120px;height:95px;object-fit:cover;border-radius:8px;flex-shrink:0;">
              <div style="flex:1;min-width:0;">
                <span class="badge badge-<?= e($st['badge']) ?>"><?= e($st['label']) ?></span>
                <?php if ($p['approval_status'] !== 'approved'): ?><span class="badge badge-warning"><?= ucfirst(e($p['approval_status'])) ?> Admin Review</span><?php endif; ?>
                <?php if ($p['is_expired_hidden']): ?><span class="badge badge-danger">Expired / Hidden</span><?php endif; ?>
                <h3 style="margin:6px 0 4px;font-size:1.05rem;"><a href="<?= BASE_URL ?>/public/property_details.php?id=<?= (int)$p['id'] ?>"><?= e($p['title']) ?></a></h3>
                <div style="font-size:0.85rem;color:var(--text-muted);"><?= e($p['locality']) ?>, <?= e($p['district']) ?> &bull; <?= format_inr($p['monthly_rent']) ?>/mo</div>
                <div style="font-size:0.8rem;color:var(--text-muted);">KSEB: <?= e(mask_kseb($p['kseb_consumer_number'])) ?> &bull; Expires: <?= e(substr($p['expires_at'], 0, 10)) ?></div>
              </div>
            </div>

            <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:14px;padding-top:12px;border-top:1px solid var(--border);align-items:center;">
              <form method="POST" style="margin:0;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="confirm_available">
                <input type="hidden" name="property_id" value="<?= (int)$p['id'] ?>">
                <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check"></i> Still Available</button>
              </form>
              <a href="<?= BASE_URL ?>/owner/edit_property.php?id=<?= (int)$p['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
              <form method="POST" style="margin:0;display:flex;gap:4px;align-items:center;flex-wrap:wrap;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="change_status">
                <input type="hidden" name="auto_message_option_present" value="1">
                <input type="hidden" name="property_id" value="<?= (int)$p['id'] ?>">
                <select name="lifecycle_status" class="form-control" style="padding:4px 8px;font-size:0.8rem;width:auto;">
                  <?php foreach (LIFECYCLE_STATUSES as $k => $meta): ?>
                    <option value="<?= e($k) ?>" <?= $p['lifecycle_status']===$k?'selected':'' ?>><?= e($meta['label']) ?></option>
                  <?php endforeach; ?>
                </select>
                <label style="font-size:0.75rem;color:var(--text-muted);display:flex;align-items:center;gap:3px;">
                  <input type="checkbox" name="auto_send_message" value="1" <?= $autoMsgDefaultOn ? 'checked' : '' ?>> Auto-Msg
                </label>
                <button type="submit" class="btn btn-outline btn-sm">Set</button>
              </form>
              <form method="POST" style="margin:0;margin-left:auto;" onsubmit="return confirm('Delete this property permanently?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete_property">
                <input type="hidden" name="property_id" value="<?= (int)$p['id'] ?>">
                <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

