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

function safe_unlink_property_image(?string $relPath): void
{
    if (empty($relPath) || str_starts_with($relPath, 'http')) {
        return;
    }
    $clean = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($relPath, '/\\'));
    $full = realpath(ROOT_PATH . DIRECTORY_SEPARATOR . $clean);
    $allowedBase = realpath(UPLOAD_PATH . DIRECTORY_SEPARATOR . 'properties');
    if ($full && $allowedBase && str_starts_with($full, $allowedBase) && is_file($full)) {
        @unlink($full);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $newRent = (float)($_POST['monthly_rent'] ?? $prop['monthly_rent']);
    $oldRent = (float)$prop['monthly_rent'];
    $allowedMimes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    $pdo->beginTransaction();
    try {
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

        // 1. Delete selected existing images
        $deleteIds = array_values(array_unique(array_filter(array_map('intval', $_POST['delete_image_ids'] ?? []))));
        if ($deleteIds) {
            $ph = implode(',', array_fill(0, count($deleteIds), '?'));
            $fStmt = $pdo->prepare("SELECT id, file_path AS image_path FROM media_documents WHERE entity_type = 'property' AND entity_id = ? AND id IN ($ph)");
            $fStmt->execute(array_merge([$id], $deleteIds));
            $toDelete = $fStmt->fetchAll();

            $dStmt = $pdo->prepare("DELETE FROM media_documents WHERE entity_type = 'property' AND entity_id = ? AND id IN ($ph)");
            $dStmt->execute(array_merge([$id], $deleteIds));

            foreach ($toDelete as $td) {
                safe_unlink_property_image($td['image_path']);
            }
        }

        // 2. Replace individual existing images
        if (!empty($_FILES['replace_images']['name']) && is_array($_FILES['replace_images']['name'])) {
            foreach ($_FILES['replace_images']['name'] as $imgIdKey => $rName) {
                $imgId = (int)$imgIdKey;
                if ($rName === '' || in_array($imgId, $deleteIds, true)) continue;

                $chkImg = $pdo->prepare("SELECT id, file_path AS image_path FROM media_documents WHERE id = ? AND entity_type = 'property' AND entity_id = ? LIMIT 1");
                $chkImg->execute([$imgId, $id]);
                if ($oldRow = $chkImg->fetch()) {
                    $file = [
                        'name'     => $_FILES['replace_images']['name'][$imgIdKey],
                        'type'     => $_FILES['replace_images']['type'][$imgIdKey],
                        'tmp_name' => $_FILES['replace_images']['tmp_name'][$imgIdKey],
                        'error'    => $_FILES['replace_images']['error'][$imgIdKey],
                        'size'     => $_FILES['replace_images']['size'][$imgIdKey],
                    ];
                    $up = upload_file($file, 'properties', $allowedMimes, 5242880);
                    if ($up['ok']) {
                        $pdo->prepare("UPDATE media_documents SET file_path = ? WHERE id = ? AND entity_type = 'property' AND entity_id = ?")
                            ->execute([$up['path'], $imgId, $id]);
                        safe_unlink_property_image($oldRow['image_path']);
                    }
                }
            }
        }

        // 3. Upload additional new images
        $newInsertedIds = [];
        if (!empty($_FILES['images']['name'][0])) {
            $insImg = $pdo->prepare("INSERT INTO media_documents (entity_type, entity_id, file_path, is_primary) VALUES ('property', ?, ?, 0)");
            foreach ($_FILES['images']['name'] as $idx => $name) {
                if ($name === '') continue;
                $file = [
                    'name'     => $_FILES['images']['name'][$idx],
                    'type'     => $_FILES['images']['type'][$idx],
                    'tmp_name' => $_FILES['images']['tmp_name'][$idx],
                    'error'    => $_FILES['images']['error'][$idx],
                    'size'     => $_FILES['images']['size'][$idx],
                ];
                $up = upload_file($file, 'properties', $allowedMimes, 5242880);
                if ($up['ok']) {
                    $insImg->execute([$id, $up['path']]);
                    $newInsertedIds[$idx] = (int)$pdo->lastInsertId();
                }
            }
        }

        // 4. Update Primary / Cover Image choice (preserve existing unless changed)
        $primaryChoice = trim($_POST['primary_choice'] ?? '');
        if (str_starts_with($primaryChoice, 'existing_')) {
            $chosenId = (int)substr($primaryChoice, 9);
            if (!in_array($chosenId, $deleteIds, true)) {
                $pdo->prepare("UPDATE media_documents SET is_primary = 0 WHERE entity_type = 'property' AND entity_id = ?")->execute([$id]);
                $pdo->prepare("UPDATE media_documents SET is_primary = 1 WHERE id = ? AND entity_type = 'property' AND entity_id = ?")->execute([$chosenId, $id]);
            }
        } elseif (str_starts_with($primaryChoice, 'new_')) {
            $newIdx = (int)substr($primaryChoice, 4);
            if (isset($newInsertedIds[$newIdx])) {
                $pdo->prepare("UPDATE media_documents SET is_primary = 0 WHERE entity_type = 'property' AND entity_id = ?")->execute([$id]);
                $pdo->prepare("UPDATE media_documents SET is_primary = 1 WHERE id = ? AND entity_type = 'property' AND entity_id = ?")->execute([$newInsertedIds[$newIdx], $id]);
            }
        }

        // Ensure at least one remaining image is primary if any images exist
        $primChk = $pdo->prepare("SELECT COUNT(*) FROM media_documents WHERE entity_type = 'property' AND entity_id = ? AND is_primary = 1");
        $primChk->execute([$id]);
        if ((int)$primChk->fetchColumn() === 0) {
            $pdo->prepare("UPDATE media_documents SET is_primary = 1 WHERE entity_type = 'property' AND entity_id = ? ORDER BY id ASC LIMIT 1")->execute([$id]);
        }

        if (abs($newRent - $oldRent) > 0.01) {
            $reason = trim($_POST['rent_change_reason'] ?? 'Owner updated rent');
            $pdo->prepare("INSERT INTO property_history_logs (property_id, event_type, actor_id, old_value, new_value, reason, effective_at) VALUES (?, 'rent_change', ?, ?, ?, ?, NOW())")
                ->execute([$id, $uid, (string)$oldRent, (string)$newRent, $reason]);

            if ($newRent < $oldRent) {
                $favs = $pdo->prepare("SELECT user_id FROM user_bookmarks WHERE bookmark_type = 'favorite' AND property_id = ?");
                $favs->execute([$id]);
                foreach ($favs->fetchAll(PDO::FETCH_COLUMN) as $favUid) {
                    add_notification($pdo, (int)$favUid, 'watchlist', 'Price Drop Alert!', $prop['title'] . ' rent dropped to ' . format_inr($newRent), 'public/property_details.php?id=' . $id);
                }
            }
            $ten = $pdo->prepare("SELECT tenant_id FROM rental_agreements WHERE property_id = ? AND status = 'active' LIMIT 1");
            $ten->execute([$id]);
            if ($tid = $ten->fetchColumn()) {
                add_notification($pdo, (int)$tid, 'rent', 'Proposed Rent Update', 'Owner updated rent for ' . $prop['title'] . ' to ' . format_inr($newRent) . ' (' . $reason . ')', 'tenant/agreements.php');
            }
        }

        $pdo->commit();
        flash_set('success', 'Property and photos updated successfully.');
        redirect('owner/edit_property.php?id=' . $id);
    } catch (Throwable $e) {
        $pdo->rollBack();
        flash_set('danger', 'Failed to update property: ' . $e->getMessage());
        redirect('owner/edit_property.php?id=' . $id);
    }
}

$imgStmt = $pdo->prepare("SELECT id, entity_id AS property_id, file_path AS image_path, title AS caption, is_primary, created_at FROM media_documents WHERE entity_type = 'property' AND entity_id = ? ORDER BY is_primary DESC, id ASC");
$imgStmt->execute([$id]);
$existingImages = $imgStmt->fetchAll();

$currentPrimaryChoice = '';
foreach ($existingImages as $im) {
    if ((int)$im['is_primary'] === 1) {
        $currentPrimaryChoice = 'existing_' . (int)$im['id'];
        break;
    }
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
    <form method="POST" enctype="multipart/form-data" class="card" id="editPropForm">
      <?= csrf_field() ?>
      <input type="hidden" name="primary_choice" id="editPrimaryChoice" value="<?= e($currentPrimaryChoice) ?>">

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

      <hr style="border:none;border-top:1px solid var(--border);margin:20px 0;">
      <h3 style="margin-top:0;"><i class="fas fa-images" style="color:var(--coral);"></i> Manage Property Photos</h3>

      <?php if ($existingImages): ?>
        <div style="font-size:0.86rem;color:var(--text-muted);margin-bottom:8px;">Existing Photos (Replace, Delete, or Set Primary Cover):</div>
        <div class="img-preview-grid" style="margin-bottom:18px;">
          <?php foreach ($existingImages as $im):
            $choiceKey = 'existing_' . (int)$im['id'];
            $isPrim = (int)$im['is_primary'] === 1;
          ?>
            <div class="img-preview-card <?= $isPrim ? 'is-primary' : '' ?>" data-choice="<?= e($choiceKey) ?>" id="existingCard_<?= (int)$im['id'] ?>">
              <img src="<?= e(property_image_url($im['image_path'])) ?>" alt="Property Photo" id="existingThumb_<?= (int)$im['id'] ?>">
              <button type="button" class="img-del-btn" onclick="toggleDeleteExisting(<?= (int)$im['id'] ?>)" title="Mark for deletion">
                <i class="fas fa-trash"></i>
              </button>
              <input type="checkbox" name="delete_image_ids[]" value="<?= (int)$im['id'] ?>" id="delChk_<?= (int)$im['id'] ?>" style="display:none;">
              <div style="display:flex;justify-content:space-between;align-items:center;gap:4px;">
                <span class="badge badge-secondary" style="font-size:0.68rem;">Existing</span>
                <button type="button" class="btn btn-outline btn-sm existing-prim-btn" style="padding:2px 7px;font-size:0.7rem;" onclick="imgMgr.setPrimary('<?= e($choiceKey) ?>')">
                  <?= $isPrim ? '★ Primary' : 'Set Primary' ?>
                </button>
              </div>
              <label class="btn btn-outline btn-sm" style="padding:3px 6px;font-size:0.7rem;width:100%;margin-top:2px;">
                <i class="fas fa-sync-alt"></i> Replace
                <input type="file" name="replace_images[<?= (int)$im['id'] ?>]" accept="image/jpeg,image/png,image/webp" style="display:none;" onchange="previewReplacement(<?= (int)$im['id'] ?>, this)">
              </label>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="form-group">
        <label class="form-label">Add Additional Photos (Drag &amp; Drop or Click)</label>
        <div id="editDropzone" class="img-dropzone">
          <i class="fas fa-cloud-upload-alt" style="font-size:1.8rem;color:var(--coral);"></i>
          <div style="font-weight:700;margin-top:4px;">Drop new photos here or click to add</div>
          <div style="font-size:0.78rem;color:var(--text-muted);">JPG, JPEG, PNG, WEBP (Max 5MB each)</div>
        </div>
        <input type="file" id="editImgInput" name="images[]" multiple accept="image/jpeg,image/png,image/webp" style="display:none;">
        <div id="editNewImgGrid" class="img-preview-grid"></div>
        <div id="editProgressWrap" class="upload-progress-wrap"><div id="editProgressBar" class="upload-progress-bar"></div></div>
      </div>

      <button type="submit" class="btn btn-primary">Save Changes</button>
      <a href="<?= BASE_URL ?>/owner/properties.php" class="btn btn-outline">Back to Properties</a>
    </form>
  </main>
</div>

<script src="<?= BASE_URL ?>/assets/js/property_images.js"></script>
<script>
let imgMgr;
document.addEventListener('DOMContentLoaded', () => {
  imgMgr = new PropertyImageManager({
    dropzoneId: 'editDropzone',
    inputId: 'editImgInput',
    newGridId: 'editNewImgGrid',
    primaryInputId: 'editPrimaryChoice',
    formId: 'editPropForm',
    progressWrapId: 'editProgressWrap',
    progressBarId: 'editProgressBar'
  });
});

function toggleDeleteExisting(id) {
  const chk = document.getElementById('delChk_' + id);
  const card = document.getElementById('existingCard_' + id);
  chk.checked = !chk.checked;
  card.style.opacity = chk.checked ? '0.4' : '1';
  card.style.borderColor = chk.checked ? 'var(--danger)' : '';
  SmartHome.toast(chk.checked ? 'Marked for deletion (will delete on Save)' : 'Deletion cancelled');
}

function previewReplacement(id, input) {
  const file = input.files && input.files[0];
  if (!file) return;
  document.getElementById('existingThumb_' + id).src = URL.createObjectURL(file);
  SmartHome.toast('Replacement photo selected (will update on Save)');
}
</script>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
