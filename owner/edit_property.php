<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('owner');
$pdo = getDB();
$uid = (int)$user['id'];
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM properties WHERE id = ? AND owner_id = ? LIMIT 1');
$stmt->execute([$id, $uid]);
$prop = $stmt->fetch();
if (!$prop) {
    flash_set('danger', 'Property not found.');
    redirect('owner/properties.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $newRent = (float)($_POST['monthly_rent'] ?? $prop['monthly_rent']);
    $oldRent = (float)$prop['monthly_rent'];

    $pdo->prepare('
        UPDATE properties SET title=?, description=?, monthly_rent=?, advance_amount=?, furnishing_status=?, available_date=?, property_rules=?, visiting_hours=?
        WHERE id=? AND owner_id=?
    ')->execute([
        trim($_POST['title'] ?? $prop['title']),
        trim($_POST['description'] ?? $prop['description']),
        $newRent,
        (float)($_POST['advance_amount'] ?? $prop['advance_amount']),
        $_POST['furnishing_status'] ?? $prop['furnishing_status'],
        $_POST['available_date'] ?: $prop['available_date'],
        trim($_POST['property_rules'] ?? ''),
        trim($_POST['visiting_hours'] ?? ''),
        $id, $uid
    ]);

    if (abs($newRent - $oldRent) > 0.01) {
        $reason = trim($_POST['rent_change_reason'] ?? 'Owner updated rent');
        $pdo->prepare('INSERT INTO rent_increase_history (property_id, old_rent, new_rent, reason, effective_date, changed_by) VALUES (?, ?, ?, ?, CURDATE(), ?)')
            ->execute([$id, $oldRent, $newRent, $reason, $uid]);

        // Notify watchlist users if rent decreased
        if ($newRent < $oldRent) {
            $favs = $pdo->prepare('SELECT user_id FROM favorites WHERE property_id = ?');
            $favs->execute([$id]);
            foreach ($favs->fetchAll(PDO::FETCH_COLUMN) as $favUid) {
                add_notification($pdo, (int)$favUid, 'watchlist', 'Price Drop Alert!', $prop['title'] . ' rent dropped to ' . format_inr($newRent), 'public/property_details.php?id=' . $id);
            }
        }
        // Notify active tenant if occupied
        $ten = $pdo->prepare("SELECT tenant_id FROM rental_agreements WHERE property_id = ? AND status = 'active' LIMIT 1");
        $ten->execute([$id]);
        if ($tid = $ten->fetchColumn()) {
            add_notification($pdo, (int)$tid, 'rent', 'Proposed Rent Update', 'Owner updated rent for ' . $prop['title'] . ' to ' . format_inr($newRent) . ' (' . $reason . ')', 'tenant/agreements.php');
        }
    }

    flash_set('success', 'Property updated successfully.');
    redirect('owner/properties.php');
}

$dashSection = 'owner';
$activeMenu = 'properties';
$pageTitle = 'Edit Property – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Edit Property: <?= e($prop['title']) ?></h2>
    <form method="POST" class="card">
      <?= csrf_field() ?>
      <div class="form-group"><label class="form-label">Title</label><input type="text" name="title" class="form-control" value="<?= e($prop['title']) ?>" required></div>
      <div class="grid grid-3">
        <div class="form-group"><label class="form-label">Monthly Rent (₹)</label><input type="number" name="monthly_rent" class="form-control" value="<?= e((string)$prop['monthly_rent']) ?>" required></div>
        <div class="form-group"><label class="form-label">Advance Amount (₹)</label><input type="number" name="advance_amount" class="form-control" value="<?= e((string)$prop['advance_amount']) ?>"></div>
        <div class="form-group"><label class="form-label">Reason for Rent Change (if changed)</label><input type="text" name="rent_change_reason" class="form-control" placeholder="e.g. Annual revision"></div>
      </div>
      <div class="grid grid-3">
        <div class="form-group">
          <label class="form-label">Furnishing</label>
          <select name="furnishing_status" class="form-control">
            <?php foreach (['Unfurnished','Semi-Furnished','Fully-Furnished'] as $f): ?>
              <option <?= $prop['furnishing_status']===$f?'selected':'' ?>><?= e($f) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label class="form-label">Available Date</label><input type="date" name="available_date" class="form-control" value="<?= e($prop['available_date']) ?>"></div>
        <div class="form-group"><label class="form-label">Visiting Hours</label><input type="text" name="visiting_hours" class="form-control" value="<?= e($prop['visiting_hours']) ?>"></div>
      </div>
      <div class="form-group"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="4" required><?= e($prop['description']) ?></textarea></div>
      <div class="form-group"><label class="form-label">Property Rules</label><textarea name="property_rules" class="form-control" rows="2"><?= e($prop['property_rules']) ?></textarea></div>
      <button type="submit" class="btn btn-primary">Save Changes</button>
      <a href="<?= BASE_URL ?>/owner/properties.php" class="btn btn-outline">Cancel</a>
    </form>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

