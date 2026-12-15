<?php
/**
 * Shared Move-In & Move-Out Condition Log + Damage Comparison Report
 * Expects $dashSection ('owner' | 'tenant')
 */
$pdo = getDB();
$uid = (int)$user['id'];
$checklistItems = ['Walls', 'Doors', 'Windows', 'Fans', 'Lights', 'Switches', 'Taps', 'Bathroom', 'Kitchen', 'Electrical Equipment', 'Furniture', 'Other Damages'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_inspection') {
    require_csrf();
    $agrId = (int)($_POST['agreement_id'] ?? 0);
    $type = $_POST['inspection_type'] ?? 'move_in';
    $date = $_POST['inspection_date'] ?? date('Y-m-d');
    $notes = trim($_POST['summary_notes'] ?? '');
    $deductAmt = (float)($_POST['deduction_amount'] ?? 0);
    $deductNotes = trim($_POST['deduction_notes'] ?? '');

    $agrStmt = $pdo->prepare('SELECT * FROM rental_agreements WHERE id = ? AND (owner_id = ? OR tenant_id = ?) LIMIT 1');
    $agrStmt->execute([$agrId, $uid, $uid]);
    if ($agr = $agrStmt->fetch()) {
        $pdo->beginTransaction();
        $itemsData = [];
        foreach ($checklistItems as $idx => $itemName) {
            $itemsData[] = [
                'item_name' => $itemName,
                'condition_status' => $_POST['cond'][$idx] ?? 'Good',
                'remarks' => trim($_POST['rem'][$idx] ?? ''),
                'estimated_repair_cost' => (float)($_POST['cost'][$idx] ?? 0),
            ];
        }
        $curInsps = json_decode($agr['inspections_json'] ?? '[]', true) ?: [];
        $inspId = ($agrId * 1000) + count($curInsps) + 1;
        $curInsps[] = [
            'id' => $inspId,
            'inspection_type' => $type,
            'conducted_by' => $uid,
            'inspector_role' => $dashSection,
            'inspection_date' => $date,
            'summary_notes' => $notes,
            'deduction_amount' => $deductAmt,
            'deduction_notes' => $deductNotes,
            'items' => $itemsData,
        ];
        $pdo->prepare('UPDATE rental_agreements SET inspections_json = ? WHERE id = ?')
            ->execute([json_encode($curInsps, JSON_UNESCAPED_UNICODE), $agrId]);

        if (!empty($_FILES['photos']['name'][0])) {
            $imgStmt = $pdo->prepare("INSERT INTO media_documents (entity_type, entity_id, file_path) VALUES ('inspection', ?, ?)");
            foreach ($_FILES['photos']['name'] as $i => $nm) {
                if ($nm === '') continue;
                $file = ['name'=>$_FILES['photos']['name'][$i], 'type'=>$_FILES['photos']['type'][$i], 'tmp_name'=>$_FILES['photos']['tmp_name'][$i], 'error'=>$_FILES['photos']['error'][$i], 'size'=>$_FILES['photos']['size'][$i]];
                $up = upload_file($file, 'inspections', ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'], 5242880);
                if ($up['ok']) $imgStmt->execute([$inspId, $up['path']]);
            }
        }
        $pdo->commit();
        flash_set('success', 'Condition inspection log saved.');
    }
    redirect($dashSection . '/inspections.php');
}

$col = ($dashSection === 'owner') ? 'ra.owner_id' : 'ra.tenant_id';
$agreements = $pdo->prepare("SELECT ra.id, ra.agreement_code, p.title AS property_title FROM rental_agreements ra JOIN properties p ON p.id = ra.property_id WHERE $col = ?");
$agreements->execute([$uid]);
$agrList = $agreements->fetchAll();

$inspectionsStmt = $pdo->prepare("
    SELECT ra.id AS agreement_id, ra.agreement_code, ra.inspections_json, p.title AS property_title
    FROM rental_agreements ra
    JOIN properties p ON p.id = ra.property_id
    WHERE $col = ? AND ra.inspections_json IS NOT NULL
    ORDER BY ra.created_at DESC
");
$inspectionsStmt->execute([$uid]);
$inspList = [];
$userNamesCache = [];
foreach ($inspectionsStmt->fetchAll() as $raRow) {
    foreach (json_decode($raRow['inspections_json'] ?? '[]', true) ?: [] as $ins) {
        $cUid = (int)($ins['conducted_by'] ?? 0);
        if (!isset($userNamesCache[$cUid])) {
            $uSt = $pdo->prepare('SELECT full_name FROM users WHERE id = ? LIMIT 1');
            $uSt->execute([$cUid]);
            $userNamesCache[$cUid] = $uSt->fetchColumn() ?: 'User';
        }
        $ins['agreement_id'] = $raRow['agreement_id'];
        $ins['agreement_code'] = $raRow['agreement_code'];
        $ins['property_title'] = $raRow['property_title'];
        $ins['inspector_name'] = $userNamesCache[$cUid];
        $ins['items_json'] = json_encode($ins['items'] ?? []);
        $inspList[] = $ins;
    }
}
usort($inspList, fn($a, $b) => strcmp(($b['inspection_date'] ?? ''), ($a['inspection_date'] ?? '')));

$activeMenu = 'inspections';
$pageTitle = 'Move-In & Move-Out Condition Logs – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Move-In &amp; Move-Out Condition Logs</h2>

    <?php if ($agrList): ?>
    <form method="POST" enctype="multipart/form-data" class="card" style="margin-bottom:24px;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_inspection">
      <h3 style="margin-top:0;">Record New Inspection</h3>
      <div class="grid grid-3">
        <div class="form-group">
          <label class="form-label">Agreement / Property</label>
          <select name="agreement_id" class="form-control" required>
            <?php foreach ($agrList as $a): ?><option value="<?= (int)$a['id'] ?>"><?= e($a['agreement_code']) ?> – <?= e($a['property_title']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Inspection Type</label>
          <select name="inspection_type" class="form-control"><option value="move_in">Move-In Inspection</option><option value="move_out">Move-Out Inspection</option></select>
        </div>
        <div class="form-group"><label class="form-label">Date</label><input type="date" name="inspection_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
      </div>

      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Item</th><th>Condition</th><th>Remarks</th><th>Est. Repair Cost (₹)</th></tr></thead>
          <tbody>
            <?php foreach ($checklistItems as $idx => $item): ?>
              <tr>
                <td><strong><?= e($item) ?></strong></td>
                <td>
                  <select name="cond[<?= $idx ?>]" class="form-control" style="padding:5px;">
                    <option value="Good">Good</option><option value="Fair">Fair</option><option value="Damaged">Damaged</option><option value="Missing">Missing</option>
                  </select>
                </td>
                <td><input type="text" name="rem[<?= $idx ?>]" class="form-control" style="padding:5px;" placeholder="Notes..."></td>
                <td><input type="number" name="cost[<?= $idx ?>]" class="form-control" style="padding:5px;width:100px;" value="0"></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="grid grid-2" style="margin-top:14px;">
        <div class="form-group"><label class="form-label">Summary / Maintenance Discussion</label><textarea name="summary_notes" class="form-control" rows="2"></textarea></div>
        <div class="form-group"><label class="form-label">Upload Inspection Photos</label><input type="file" name="photos[]" multiple accept="image/*" class="form-control"></div>
      </div>
      <button type="submit" class="btn btn-primary">Save Inspection Record</button>
    </form>
    <?php endif; ?>

    <h3>Security Deposit Settlement Calculator</h3>
    <?php
    $settleStmt = $pdo->prepare("
        SELECT ra.id, ra.agreement_code, ra.security_deposit, ra.inspections_json, p.title AS property_title,
               COALESCE((SELECT SUM(rp.amount + rp.late_fee)
                         FROM rent_payments rp
                         WHERE rp.agreement_id = ra.id AND rp.status IN ('pending', 'overdue')), 0) AS unpaid_rent
        FROM rental_agreements ra
        JOIN properties p ON p.id = ra.property_id
        WHERE $col = ?
        ORDER BY ra.created_at DESC
    ");
    $settleStmt->execute([$uid]);
    $settlements = $settleStmt->fetchAll();
    ?>
    <div class="grid grid-2" style="margin-bottom:24px;">
      <?php foreach ($settlements as $stRow):
        $dep = (float)$stRow['security_deposit'];
        $rep = 0.0;
        foreach (json_decode($stRow['inspections_json'] ?? '[]', true) ?: [] as $insObj) {
            if (($insObj['inspection_type'] ?? '') !== 'move_out') continue;
            foreach ($insObj['items'] ?? [] as $it) {
                $rep += (float)($it['estimated_repair_cost'] ?? 0);
            }
        }
        $unp = (float)$stRow['unpaid_rent'];
        $refundable = max(0, $dep - $rep - $unp);
      ?>
        <div class="card" style="border-left:4px solid var(--coral);">
          <strong><?= e($stRow['agreement_code']) ?> &bull; <?= e($stRow['property_title']) ?></strong>
          <div style="margin-top:10px;font-size:0.9rem;display:grid;gap:4px;">
            <div>Initial Security Deposit: <strong><?= format_inr($dep) ?></strong></div>
            <div style="color:var(--danger);">Move-Out Repair Deductions: - <?= format_inr($rep) ?></div>
            <div style="color:var(--warning);">Unpaid Rent / Late Fees: - <?= format_inr($unp) ?></div>
            <hr style="border:none;border-top:1px solid var(--border);margin:6px 0;">
            <div style="font-size:1.1rem;font-weight:800;color:var(--success);">Refundable Balance: <?= format_inr($refundable) ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <h3>Recorded Inspections &amp; Damage Reports</h3>
    <?php foreach ($inspList as $in):
      $itemRows = json_decode($in['items_json'] ?? '[]', true) ?: [];
      $imgs = $pdo->prepare("SELECT id, file_path AS image_path, title AS caption FROM media_documents WHERE entity_type = 'inspection' AND entity_id = ?");
      $imgs->execute([$in['id']]);
      $imgRows = $imgs->fetchAll();
    ?>
      <div class="card" style="margin-bottom:16px;">
        <div style="display:flex;justify-content:space-between;">
          <div>
            <span class="badge badge-<?= $in['inspection_type']==='move_in'?'success':'warning' ?>"><?= strtoupper(str_replace('_', ' ', e($in['inspection_type']))) ?></span>
            <strong><?= e($in['agreement_code']) ?></strong> – <?= e($in['property_title']) ?>
          </div>
          <small style="color:var(--text-muted);"><?= e($in['inspection_date']) ?> by <?= e($in['inspector_name']) ?> (<?= e($in['inspector_role']) ?>)</small>
        </div>
        <p style="font-size:0.88rem;margin:8px 0;"><?= e($in['summary_notes']) ?></p>
        <div style="display:flex;flex-wrap:wrap;gap:6px;">
          <?php foreach ($itemRows as $ir): ?>
            <span class="badge badge-<?= $ir['condition_status']==='Good'?'success':($ir['condition_status']==='Fair'?'info':'danger') ?>">
              <?= e($ir['item_name']) ?>: <?= e($ir['condition_status']) ?> <?= $ir['estimated_repair_cost']>0 ? '(₹'.(int)$ir['estimated_repair_cost'].')' : '' ?>
            </span>
          <?php endforeach; ?>
        </div>
        <?php if ($imgRows): ?>
          <div style="display:flex;gap:8px;margin-top:10px;flex-wrap:wrap;">
            <?php foreach ($imgRows as $im): ?>
              <a href="<?= BASE_URL . '/' . e($im['image_path']) ?>" target="_blank"><img src="<?= BASE_URL . '/' . e($im['image_path']) ?>" style="width:80px;height:60px;object-fit:cover;border-radius:6px;"></a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

