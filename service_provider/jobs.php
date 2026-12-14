<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('service_provider');
$pdo = getDB();
$uid = (int)$user['id'];

$spStmt = $pdo->prepare('SELECT * FROM service_providers WHERE user_id = ? LIMIT 1');
$spStmt->execute([$uid]);
$sp = $spStmt->fetch();
$spId = (int)($sp['id'] ?? 0);

if ($spId && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $cid = (int)($_POST['complaint_id'] ?? 0);
    $act = $_POST['action'] ?? '';

    $cStmt = $pdo->prepare("SELECT *, ticket_code AS complaint_code, requester_id AS owner_id FROM service_tickets WHERE id = ? AND ticket_source = 'owner_complaint' AND assigned_provider_id = ? LIMIT 1");
    $cStmt->execute([$cid, $spId]);
    if ($comp = $cStmt->fetch()) {
        if ($act === 'accept') {
            $pdo->prepare("UPDATE service_tickets SET job_status = 'Accepted' WHERE id = ?")->execute([$cid]);
            add_notification($pdo, (int)$comp['owner_id'], 'service', 'Service Request Accepted', $sp['name'] . ' accepted complaint ' . $comp['complaint_code'], 'owner/complaints.php');
            flash_set('success', 'Job accepted! You can now submit a quotation.');
        } elseif ($act === 'reject') {
            $pdo->prepare("UPDATE service_tickets SET job_status = 'Rejected', provider_notes = ? WHERE id = ?")->execute([trim($_POST['reason'] ?? 'Provider unavailable'), $cid]);
            add_notification($pdo, (int)$comp['owner_id'], 'service', 'Service Request Rejected', $sp['name'] . ' could not accept ' . $comp['complaint_code'], 'owner/complaints.php');
            flash_set('info', 'Request rejected.');
        } elseif ($act === 'submit_quote') {
            $amt = max(1, (float)($_POST['estimated_amount'] ?? 0));
            $notes = trim($_POST['notes'] ?? '');
            $pdo->prepare("UPDATE service_tickets SET estimated_amount = ?, quote_notes = ?, quote_status = 'pending', quoted_at = NOW() WHERE id = ?")
                ->execute([$amt, $notes, $cid]);
            add_notification($pdo, (int)$comp['owner_id'], 'service', 'New Service Quotation', $sp['name'] . ' submitted a quote of ' . format_inr($amt) . ' for ' . $comp['complaint_code'], 'owner/complaints.php');
            flash_set('success', 'Quotation submitted to Owner.');
        } elseif ($act === 'update_status') {
            $newSt = $_POST['job_status'] ?? 'In Progress';
            if ($newSt === 'In Progress') {
                $pdo->prepare('UPDATE service_tickets SET job_status = ? WHERE id = ?')->execute([$newSt, $cid]);
                add_notification($pdo, (int)$comp['owner_id'], 'service', 'Job Status: In Progress', 'Complaint ' . $comp['complaint_code'] . ' marked as In Progress', 'owner/complaints.php');
                flash_set('success', 'Job status updated to In Progress.');
            } elseif ($newSt === 'Completed') {
                $actualCost = max(0, (float)($_POST['actual_cost'] ?? 0));
                $compNotes = trim($_POST['completion_notes'] ?? '');
                $payload = json_encode([
                    'actual_cost' => $actualCost,
                    'notes' => $compNotes,
                    'owner_accepted' => false,
                ], JSON_UNESCAPED_UNICODE);

                $pdo->prepare("UPDATE service_tickets SET job_status = 'Completed', provider_notes = ?, actual_cost = ? WHERE id = ?")
                    ->execute([$payload, $actualCost, $cid]);

                $lqStatus = $comp['quote_status'] ?? 'none';
                if (($lqStatus === 'none' || $lqStatus === 'rejected') && $actualCost > 0) {
                    $pdo->prepare("UPDATE service_tickets SET estimated_amount = ?, quote_notes = ?, quote_status = 'pending', quoted_at = NOW() WHERE id = ?")
                        ->execute([$actualCost, $compNotes ?: 'Final service charge', $cid]);
                } elseif ($lqStatus === 'pending' && $actualCost > 0) {
                    $pdo->prepare('UPDATE service_tickets SET estimated_amount = ?, quote_notes = COALESCE(NULLIF(?, ""), quote_notes) WHERE id = ?')
                        ->execute([$actualCost, $compNotes, $cid]);
                }

                add_notification($pdo, (int)$comp['owner_id'], 'service', 'Service Completed – Review & Accept', $sp['name'] . ' marked ' . $comp['complaint_code'] . ' as Completed (Actual Cost: ' . format_inr($actualCost) . '). Please review and accept.', 'owner/complaints.php');
                flash_set('success', 'Job marked as Completed with Actual Cost ' . format_inr($actualCost) . '. Waiting for owner acceptance.');
            }
        }
    }
    redirect('service_provider/jobs.php');
}

$jobs = [];
if ($spId) {
    $jStmt = $pdo->prepare("
        SELECT oc.*, oc.ticket_code AS complaint_code, oc.requester_id AS owner_id,
               p.title AS property_title, p.full_address, p.district, p.locality,
               u.full_name AS owner_name, u.email AS owner_email
        FROM service_tickets oc
        JOIN properties p ON p.id = oc.property_id
        JOIN users u ON u.id = oc.requester_id
        WHERE oc.ticket_source = 'owner_complaint' AND oc.assigned_provider_id = ?
        ORDER BY oc.updated_at DESC
    ");
    $jStmt->execute([$spId]);
    $jobs = $jStmt->fetchAll();
}

$dashSection = 'service_provider';
$activeMenu = 'jobs';
$pageTitle = 'Assigned Jobs & Quotations – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Incoming Requests &amp; Assigned Jobs</h2>
    <?php if (!$jobs): ?>
      <div class="card"><p style="color:var(--text-muted);">No assigned service requests yet.</p></div>
    <?php else: ?>
      <?php foreach ($jobs as $j):
        $quote = ($j['quote_status'] !== 'none' && $j['estimated_amount'] !== null)
          ? ['id' => $j['id'], 'estimated_amount' => $j['estimated_amount'], 'notes' => $j['quote_notes'], 'status' => $j['quote_status']]
          : null;
      ?>
        <div class="card" style="margin-bottom:18px;">
          <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;">
            <div>
              <strong><?= e($j['complaint_code']) ?></strong> &bull; <span class="badge badge-primary"><?= e($j['category']) ?></span>
              <div style="font-size:0.86rem;color:var(--text-muted);"><?= e($j['property_title']) ?> (<?= e($j['locality']) ?>, <?= e($j['district']) ?>)</div>
              <div style="font-size:0.86rem;">Customer/Owner: <strong><?= e($j['owner_name']) ?></strong> &bull; Phone: <a href="tel:<?= e($j['contact_phone']) ?>"><?= e($j['contact_phone']) ?></a></div>
            </div>
            <span class="badge badge-info"><?= e($j['job_status']) ?></span>
          </div>
          <p style="margin:10px 0;font-size:0.92rem;"><?= nl2br(e($j['description'])) ?></p>

          <?php if ($j['job_status'] === 'Assigned'): ?>
            <form method="POST" style="display:flex;gap:8px;flex-wrap:wrap;">
              <?= csrf_field() ?>
              <input type="hidden" name="complaint_id" value="<?= (int)$j['id'] ?>">
              <button name="action" value="accept" class="btn btn-success btn-sm">Accept Job</button>
              <button name="action" value="reject" class="btn btn-danger btn-sm">Reject Job</button>
            </form>
          <?php elseif (in_array($j['job_status'], ['Accepted', 'In Progress'], true)): ?>
            <?php if (!$quote || $quote['status'] === 'rejected'): ?>
              <form method="POST" class="grid grid-3" style="align-items:end;margin-top:10px;">
                <?= csrf_field() ?>
                <input type="hidden" name="complaint_id" value="<?= (int)$j['id'] ?>">
                <input type="hidden" name="action" value="submit_quote">
                <div><label class="form-label">Estimated Charge (₹)</label><input type="number" name="estimated_amount" class="form-control" required min="50"></div>
                <div><label class="form-label">Work &amp; Parts Notes</label><input type="text" name="notes" class="form-control" placeholder="Details..."></div>
                <div><button type="submit" class="btn btn-primary btn-sm">Submit Quotation</button></div>
              </form>
            <?php else: ?>
              <div class="alert alert-info" style="margin-top:10px;">
                Quotation: <strong><?= format_inr($quote['estimated_amount']) ?></strong> (Status: <strong><?= e($quote['status']) ?></strong>)
              </div>
            <?php endif; ?>

            <?php if ($j['job_status'] === 'Accepted'): ?>
              <form method="POST" style="margin-top:10px;">
                <?= csrf_field() ?>
                <input type="hidden" name="complaint_id" value="<?= (int)$j['id'] ?>">
                <input type="hidden" name="action" value="update_status">
                <button name="job_status" value="In Progress" class="btn btn-outline btn-sm">Mark In Progress</button>
              </form>
            <?php endif; ?>

            <form method="POST" class="grid grid-3" style="align-items:end;margin-top:10px;padding-top:10px;border-top:1px solid var(--border);">
              <?= csrf_field() ?>
              <input type="hidden" name="complaint_id" value="<?= (int)$j['id'] ?>">
              <input type="hidden" name="action" value="update_status">
              <input type="hidden" name="job_status" value="Completed">
              <div>
                <label class="form-label">Actual Cost (₹) *</label>
                <input type="number" name="actual_cost" class="form-control" min="0" step="0.01" value="<?= $quote ? e((string)$quote['estimated_amount']) : '' ?>" placeholder="e.g. 850" required>
              </div>
              <div>
                <label class="form-label">Completion / Resolution Notes</label>
                <input type="text" name="completion_notes" class="form-control" placeholder="Work completed details...">
              </div>
              <div>
                <button type="submit" class="btn btn-success btn-sm">Mark Completed</button>
              </div>
            </form>
          <?php elseif ($j['job_status'] === 'Completed'):
            $compMeta = parse_provider_completion($j['provider_notes'] ?? null);
          ?>
            <div class="alert alert-<?= $compMeta['owner_accepted'] ? 'success' : 'info' ?>" style="margin-top:10px;">
              <span>
                <strong>Completed</strong>
                <?php if ($compMeta['actual_cost'] !== null): ?> &bull; Actual Cost: <strong><?= format_inr($compMeta['actual_cost']) ?></strong><?php endif; ?>
                <?php if ($compMeta['notes'] !== ''): ?> &bull; <?= e($compMeta['notes']) ?><?php endif; ?>
                &bull; <?= $compMeta['owner_accepted'] ? 'Accepted by Owner' : 'Awaiting Owner Acceptance' ?>
              </span>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

