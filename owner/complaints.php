<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('owner');
$pdo = getDB();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $act = $_POST['action'] ?? '';

    if ($act === 'submit_complaint') {
        $pid = (int)($_POST['property_id'] ?? 0);
        $cat = trim($_POST['category'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $phone = trim($_POST['contact_phone'] ?? $user['mobile']);
        $spId = (int)($_POST['provider_id'] ?? 0);

        $pChk = $pdo->prepare('SELECT id FROM properties WHERE id = ? AND owner_id = ? LIMIT 1');
        $pChk->execute([$pid, $uid]);
        if (!$pChk->fetch()) {
            flash_set('danger', 'Invalid property selected.');
            redirect('owner/complaints.php');
        }

        $imgPath = null;
        if (!empty($_FILES['image']['name'])) {
            $up = upload_file($_FILES['image'], 'maintenance', ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'], 5242880);
            if ($up['ok']) $imgPath = $up['path'];
        }

        $sp = null;
        if ($spId > 0) {
            $spStmt = $pdo->prepare("SELECT id, name, user_id FROM service_providers WHERE id = ? AND approval_status = 'approved' AND is_active = 1 LIMIT 1");
            $spStmt->execute([$spId]);
            $sp = $spStmt->fetch() ?: null;
        }

        $code = 'CMP-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(2)));
        $pdo->prepare("INSERT INTO service_tickets (ticket_code, ticket_source, requester_id, property_id, category, description, image_path, contact_phone, assigned_provider_id, job_status) VALUES (?, 'owner_complaint', ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$code, $uid, $pid, $cat, $desc, $imgPath, $phone, $sp ? (int)$sp['id'] : null, $sp ? 'Assigned' : 'Pending']);

        if ($sp) {
            if (!empty($sp['user_id'])) {
                add_notification($pdo, (int)$sp['user_id'], 'service', 'New Service Assignment', $user['full_name'] . ' forwarded complaint ' . $code . ' (' . $cat . ') to you.', 'service_provider/jobs.php');
            }
            flash_set('success', 'Complaint ' . $code . ' forwarded directly to ' . $sp['name'] . '.');
        } else {
            $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($admins as $aid) {
                add_notification($pdo, (int)$aid, 'complaint', 'New Owner Complaint ' . $code, $user['full_name'] . ' submitted a ' . $cat . ' complaint.', 'admin/complaints.php');
            }
            flash_set('success', 'Complaint ' . $code . ' submitted to Admin for service provider assignment.');
        }
    } elseif ($act === 'forward_provider') {
        $cid = (int)($_POST['complaint_id'] ?? 0);
        $spId = (int)($_POST['provider_id'] ?? 0);
        $cStmt = $pdo->prepare("SELECT *, ticket_code AS complaint_code, requester_id AS owner_id FROM service_tickets WHERE id = ? AND ticket_source = 'owner_complaint' AND requester_id = ? LIMIT 1");
        $cStmt->execute([$cid, $uid]);
        $spStmt = $pdo->prepare("SELECT id, name, user_id FROM service_providers WHERE id = ? AND approval_status = 'approved' AND is_active = 1 LIMIT 1");
        $spStmt->execute([$spId]);
        if (($comp = $cStmt->fetch()) && ($sp = $spStmt->fetch())) {
            $pdo->prepare("UPDATE service_tickets SET assigned_provider_id = ?, job_status = 'Assigned' WHERE id = ?")->execute([$spId, $cid]);
            if (!empty($sp['user_id'])) {
                add_notification($pdo, (int)$sp['user_id'], 'service', 'New Service Assignment', $user['full_name'] . ' forwarded complaint ' . $comp['complaint_code'] . ' (' . $comp['category'] . ') to you.', 'service_provider/jobs.php');
            }
            flash_set('success', 'Complaint ' . $comp['complaint_code'] . ' forwarded to ' . $sp['name'] . '.');
        } else {
            flash_set('danger', 'Please select a valid approved service provider.');
        }
    } elseif ($act === 'quote_decision') {
        $qid = (int)($_POST['quotation_id'] ?? 0);
        $decision = $_POST['decision'] === 'approved' ? 'approved' : 'rejected';
        $qStmt = $pdo->prepare("SELECT st.id, st.ticket_code AS complaint_code, st.assigned_provider_id AS provider_id, sp.user_id AS prov_uid FROM service_tickets st JOIN service_providers sp ON sp.id = st.assigned_provider_id WHERE st.id = ? AND st.ticket_source = 'owner_complaint' AND st.requester_id = ?");
        $qStmt->execute([$qid, $uid]);
        if ($q = $qStmt->fetch()) {
            $pdo->prepare('UPDATE service_tickets SET quote_status = ? WHERE id = ?')->execute([$decision, $qid]);
            if ($q['prov_uid']) {
                add_notification($pdo, (int)$q['prov_uid'], 'service', 'Quotation ' . ucfirst($decision), 'Your quote for ' . $q['complaint_code'] . ' was ' . $decision, 'service_provider/jobs.php');
            }
            flash_set('success', 'Quotation ' . $decision . '.');
        }
    } elseif ($act === 'accept_completion') {
        $cid = (int)($_POST['complaint_id'] ?? 0);
        $cStmt = $pdo->prepare("SELECT *, ticket_code AS complaint_code, requester_id AS owner_id FROM service_tickets WHERE id = ? AND ticket_source = 'owner_complaint' AND requester_id = ? AND job_status = 'Completed' LIMIT 1");
        $cStmt->execute([$cid, $uid]);
        if ($c = $cStmt->fetch()) {
            $res = accept_completed_service($pdo, $c);
            flash_set('success', 'Completed service accepted' . ($res['updated_ticket'] ? ' and customer ticket updated to Resolved!' : '!'));
        }
    } elseif ($act === 'submit_review') {
        $cid = (int)($_POST['complaint_id'] ?? 0);
        $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
        $revText = trim($_POST['review_text'] ?? '');
        $cStmt = $pdo->prepare("SELECT *, ticket_code AS complaint_code, requester_id AS owner_id FROM service_tickets WHERE id = ? AND ticket_source = 'owner_complaint' AND requester_id = ? AND job_status = 'Completed' LIMIT 1");
        $cStmt->execute([$cid, $uid]);
        if ($c = $cStmt->fetch()) {
            accept_completed_service($pdo, $c);
            $pdo->prepare('UPDATE service_tickets SET rating = ?, review_text = ?, reviewed_at = NOW() WHERE id = ? AND requester_id = ?')
                ->execute([$rating, $revText, $cid, $uid]);
            $pdo->prepare("UPDATE service_providers SET rating = (SELECT COALESCE(AVG(rating), 4.5) FROM service_tickets WHERE ticket_source = 'owner_complaint' AND assigned_provider_id = ? AND rating IS NOT NULL) WHERE id = ?")
                ->execute([$c['assigned_provider_id'], $c['assigned_provider_id']]);
            flash_set('success', 'Completion accepted and review saved!');
        }
    }
    redirect('owner/complaints.php');
}

$myProps = $pdo->prepare('SELECT id, title FROM properties WHERE owner_id = ?');
$myProps->execute([$uid]);
$props = $myProps->fetchAll();

$cats = $pdo->query("SELECT config_key FROM app_configs WHERE config_type = 'service_category' AND is_active = 1 ORDER BY config_key ASC")->fetchAll(PDO::FETCH_COLUMN);
$activeProviders = $pdo->query("SELECT id, name, category, district, locality, phone, user_id FROM service_providers WHERE approval_status = 'approved' AND is_active = 1 ORDER BY user_id IS NOT NULL DESC, category ASC, name ASC")->fetchAll();

$ticketsStmt = $pdo->prepare("SELECT mt.*, mt.ticket_code AS ticket_number, mt.requester_id AS tenant_id, mt.image_path AS photo_path, mt.job_status AS status, mt.review_text AS tenant_feedback, mt.rating AS tenant_rating, p.title AS property_title, u.full_name AS tenant_name FROM service_tickets mt JOIN properties p ON p.id = mt.property_id JOIN users u ON u.id = mt.requester_id WHERE mt.ticket_source = 'tenant_maintenance' AND p.owner_id = ? ORDER BY mt.is_emergency DESC, mt.created_at DESC");
$ticketsStmt->execute([$uid]);
$ticketList = $ticketsStmt->fetchAll();

$complaints = $pdo->prepare("
    SELECT oc.*, oc.ticket_code AS complaint_code, oc.requester_id AS owner_id, oc.rating AS owner_rating, oc.review_text AS owner_review,
           p.title AS property_title, sp.name AS provider_name, sp.phone AS provider_phone
    FROM service_tickets oc
    JOIN properties p ON p.id = oc.property_id
    LEFT JOIN service_providers sp ON sp.id = oc.assigned_provider_id
    WHERE oc.ticket_source = 'owner_complaint' AND oc.requester_id = ?
    ORDER BY oc.created_at DESC
");
$complaints->execute([$uid]);
$list = $complaints->fetchAll();

$dashSection = 'owner';
$activeMenu = 'complaints';
$pageTitle = 'Maintenance Tickets & Service Complaints – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:18px;">
      <h2 style="margin:0;">Maintenance Tickets &amp; Service Complaints</h2>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <button type="button" class="btn btn-primary btn-sm maint-tab-btn" data-target="all">All Sections</button>
        <button type="button" class="btn btn-outline btn-sm maint-tab-btn" data-target="sec-tickets">Tenant Maintenance Tickets (<?= count($ticketList) ?>)</button>
        <button type="button" class="btn btn-outline btn-sm maint-tab-btn" data-target="sec-complaints">Service Complaints &amp; Payments (<?= count($list) ?>)</button>
      </div>
    </div>

    <!-- SECTION 1: PROPERTY MAINTENANCE TICKETS -->
    <section id="sec-tickets" class="maint-section" style="margin-bottom:28px;">
      <h3 style="margin:0 0 12px;"><i class="fas fa-tools" style="color:var(--primary);"></i> Property Maintenance Tickets</h3>
      <?php if (!$ticketList): ?>
        <div class="card"><p style="color:var(--text-muted);margin:0;">No tenant maintenance tickets yet.</p></div>
      <?php else: ?>
        <?php foreach ($ticketList as $t):
          $lcStmt = $pdo->prepare("SELECT oc.*, oc.ticket_code AS complaint_code, sp.name AS provider_name, oc.estimated_amount AS quote_amount FROM service_tickets oc LEFT JOIN service_providers sp ON sp.id = oc.assigned_provider_id WHERE oc.ticket_source = 'owner_complaint' AND oc.requester_id = ? AND oc.property_id = ? AND oc.description LIKE ? ORDER BY oc.id DESC LIMIT 1");
          $lcStmt->execute([$uid, $t['property_id'], '[Tenant Ticket ' . $t['ticket_number'] . ']%']);
          $linkedComp = $lcStmt->fetch();
          $compMeta = $linkedComp ? parse_provider_completion($linkedComp['provider_notes'] ?? null) : null;
          $providerCost = $compMeta ? ($compMeta['actual_cost'] ?? ($linkedComp['quote_amount'] !== null ? (float)$linkedComp['quote_amount'] : null)) : null;
        ?>
          <div class="card" style="margin-bottom:16px;">
            <div style="display:flex;justify-content:space-between;flex-wrap:wrap;">
              <div>
                <strong><?= e($t['ticket_number']) ?>: <?= e($t['title']) ?></strong>
                <?php if ($t['is_emergency']): ?><span class="badge badge-danger">EMERGENCY</span><?php endif; ?>
                <div style="font-size:0.85rem;color:var(--text-muted);"><?= e($t['property_title']) ?> &bull; Tenant: <?= e($t['tenant_name']) ?> &bull; <?= e($t['category']) ?></div>
              </div>
              <span class="badge badge-info"><?= e($t['status']) ?></span>
            </div>
            <p style="font-size:0.9rem;margin:8px 0;"><?= e($t['description']) ?></p>

            <?php if ($linkedComp): ?>
              <div class="alert alert-<?= $linkedComp['job_status'] === 'Completed' ? ($compMeta['owner_accepted'] ? 'success' : 'warning') : 'info' ?>" style="margin:8px 0;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                <span>
                  <strong>Service Job <?= e($linkedComp['complaint_code']) ?>:</strong> <?= e($linkedComp['job_status']) ?>
                  <?php if ($linkedComp['provider_name']): ?> &bull; Provider: <?= e($linkedComp['provider_name']) ?><?php endif; ?>
                  <?php if ($providerCost !== null): ?> &bull; Provider Actual Cost: <strong><?= format_inr($providerCost) ?></strong><?php endif; ?>
                  <?php if ($compMeta && $compMeta['notes'] !== ''): ?> &bull; <?= e($compMeta['notes']) ?><?php endif; ?>
                </span>
                <?php if ($linkedComp['job_status'] === 'Completed' && !$compMeta['owner_accepted']): ?>
                  <form method="POST" action="<?= BASE_URL ?>/owner/maintenance.php" style="margin:0;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="return_to" value="owner/complaints.php#sec-tickets">
                    <input type="hidden" name="action" value="accept_provider_completion">
                    <input type="hidden" name="ticket_id" value="<?= (int)$t['id'] ?>">
                    <input type="hidden" name="complaint_id" value="<?= (int)$linkedComp['id'] ?>">
                    <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check"></i> Accept &amp; Update Customer</button>
                  </form>
                <?php endif; ?>
              </div>
            <?php endif; ?>

            <form method="POST" action="<?= BASE_URL ?>/owner/maintenance.php" class="grid grid-4" style="align-items:end;gap:10px;">
              <?= csrf_field() ?>
              <input type="hidden" name="return_to" value="owner/complaints.php#sec-tickets">
              <input type="hidden" name="ticket_id" value="<?= (int)$t['id'] ?>">
              <div>
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                  <?php foreach (['Open','In Progress','Resolved','Rejected'] as $s): ?><option <?= $t['status']===$s?'selected':'' ?>><?= e($s) ?></option><?php endforeach; ?>
                </select>
              </div>
              <div>
                <label class="form-label">Technician Name</label>
                <input type="text" name="technician_name" class="form-control" list="providerList" value="<?= e($t['technician_name']) ?>" placeholder="Type or pick verified tech">
                <datalist id="providerList">
                  <?php foreach ($activeProviders as $sp): ?>
                    <option value="<?= e($sp['name']) ?> (<?= e($sp['phone']) ?>)"><?= e($sp['category']) ?></option>
                  <?php endforeach; ?>
                </datalist>
              </div>
              <div>
                <label class="form-label">Actual Cost (₹) (From Provider)</label>
                <input type="text" class="form-control" value="<?= (float)$t['actual_cost'] > 0 ? format_inr($t['actual_cost']) : ($providerCost !== null ? format_inr($providerCost) . ' (Pending Acceptance)' : 'Pending from Provider') ?>" readonly>
              </div>
              <div><label class="form-label">Resolution Notes</label><input type="text" name="resolution_notes" class="form-control" value="<?= e($t['resolution_notes']) ?>"></div>
              <button type="submit" class="btn btn-primary btn-sm">Update Ticket</button>
            </form>
            <?php if (!in_array($t['status'], ['Resolved', 'Rejected'], true)): ?>
              <form method="POST" action="<?= BASE_URL ?>/owner/maintenance.php" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:12px;padding-top:12px;border-top:1px solid var(--border);">
                <?= csrf_field() ?>
                <input type="hidden" name="return_to" value="owner/complaints.php#sec-tickets">
                <input type="hidden" name="action" value="forward_to_provider">
                <input type="hidden" name="ticket_id" value="<?= (int)$t['id'] ?>">
                <select name="provider_id" class="form-control" style="flex:1;min-width:220px;font-size:0.84rem;" required>
                  <option value="">-- Forward Ticket to Service Provider --</option>
                  <?php foreach ($activeProviders as $sp): ?>
                    <option value="<?= (int)$sp['id'] ?>">
                      <?= e($sp['category']) ?>: <?= e($sp['name']) ?> (<?= e($sp['district']) ?>)<?= $sp['user_id'] ? '' : ' [Directory]' ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-forest btn-sm"><i class="fas fa-share"></i> Forward to Provider</button>
              </form>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>

    <!-- SECTION 2: OWNER PROPERTY COMPLAINTS & SERVICE PAYMENTS -->
    <section id="sec-complaints" class="maint-section">
      <h3 style="margin:0 0 12px;"><i class="fas fa-exclamation-circle" style="color:var(--primary);"></i> Owner Property Complaints &amp; Service Payments</h3>

      <div class="grid grid-3">
      <form method="POST" enctype="multipart/form-data" class="card">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="submit_complaint">
        <h3 style="margin-top:0;">Submit Property Complaint</h3>
        <div class="form-group">
          <label class="form-label">Property *</label>
          <select name="property_id" class="form-control" required>
            <?php foreach ($props as $pr): ?><option value="<?= (int)$pr['id'] ?>"><?= e($pr['title']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Service Category *</label>
          <select name="category" class="form-control" required>
            <?php foreach ($cats as $ct): ?><option value="<?= e($ct) ?>"><?= e($ct) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label class="form-label">Contact Phone *</label><input type="text" name="contact_phone" class="form-control" value="<?= e($user['mobile']) ?>" required></div>
        <div class="form-group">
          <label class="form-label">Forward to Service Provider (Optional)</label>
          <select name="provider_id" class="form-control">
            <option value="">-- Let Admin Assign --</option>
            <?php foreach ($activeProviders as $ap): ?>
              <option value="<?= (int)$ap['id'] ?>">
                <?= e($ap['category']) ?>: <?= e($ap['name']) ?> (<?= e($ap['district']) ?>)<?= $ap['user_id'] ? '' : ' [Directory]' ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label class="form-label">Issue Description *</label><textarea name="description" class="form-control" rows="3" required></textarea></div>
        <div class="form-group"><label class="form-label">Photo Attachment</label><input type="file" name="image" accept="image/*" class="form-control"></div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Submit Complaint</button>
      </form>

      <div style="grid-column:span 2;display:grid;gap:16px;">
        <?php foreach ($list as $c):
          $quote = ($c['quote_status'] !== 'none' && $c['estimated_amount'] !== null)
            ? ['id' => $c['id'], 'estimated_amount' => $c['estimated_amount'], 'notes' => $c['quote_notes'], 'status' => $c['quote_status']]
            : null;
          $paid = ($c['payment_status'] === 'paid')
            ? ['id' => $c['id'], 'amount' => $c['estimated_amount'], 'receipt_number' => $c['receipt_number'], 'payment_status' => $c['payment_status']]
            : null;

          $rev = !empty($c['owner_rating']) ? ['rating' => $c['owner_rating'], 'review_text' => $c['owner_review']] : null;
        ?>
          <div class="card">
            <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;">
              <div>
                <strong><?= e($c['complaint_code']) ?></strong> &bull; <span class="badge badge-primary"><?= e($c['category']) ?></span>
                <div style="font-size:0.86rem;color:var(--text-muted);"><?= e($c['property_title']) ?> <?= $c['provider_name'] ? ' • Provider: ' . e($c['provider_name']) . ' (' . e($c['provider_phone']) . ')' : '' ?></div>
              </div>
              <span class="badge badge-info"><?= e($c['job_status']) ?></span>
            </div>
            <p style="margin:8px 0;font-size:0.9rem;"><?= nl2br(e($c['description'])) ?></p>

            <?php if (empty($c['assigned_provider_id']) || in_array($c['job_status'], ['Pending', 'Rejected'], true)): ?>
              <form method="POST" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:10px 0;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="forward_provider">
                <input type="hidden" name="complaint_id" value="<?= (int)$c['id'] ?>">
                <select name="provider_id" class="form-control" style="flex:1;min-width:220px;font-size:0.84rem;" required>
                  <option value="">-- Select Service Provider to Forward --</option>
                  <?php foreach ($activeProviders as $ap): ?>
                    <option value="<?= (int)$ap['id'] ?>" <?= (int)$c['assigned_provider_id']===(int)$ap['id']?'selected':'' ?>>
                      <?= e($ap['category']) ?>: <?= e($ap['name']) ?> (<?= e($ap['district']) ?>)<?= $ap['user_id'] ? '' : ' [Directory]' ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-forest btn-sm"><i class="fas fa-share"></i> Forward to Provider</button>
              </form>
            <?php endif; ?>

            <?php if ($quote): ?>
              <div class="code-box-soft" style="margin-top:8px;">
                <strong>Quotation:</strong> <?= format_inr($quote['estimated_amount']) ?> (<?= e($quote['status']) ?>)
                <?php if ($quote['notes']): ?><div style="font-size:0.82rem;color:var(--text-muted);"><?= e($quote['notes']) ?></div><?php endif; ?>

                <?php if ($quote['status'] === 'pending'): ?>
                  <form method="POST" style="display:flex;gap:6px;margin-top:8px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="quote_decision">
                    <input type="hidden" name="quotation_id" value="<?= (int)$quote['id'] ?>">
                    <button name="decision" value="approved" class="btn btn-success btn-sm">Approve Quotation</button>
                    <button name="decision" value="rejected" class="btn btn-danger btn-sm">Reject</button>
                  </form>
                <?php elseif ($quote['status'] === 'approved' && !$paid): ?>
                  <div style="margin-top:8px;">
                    <button type="button" class="btn btn-primary btn-sm" onclick="startRazorpayServicePay(<?= (int)$quote['id'] ?>, <?= (float)$quote['estimated_amount'] ?>, '<?= e($c['complaint_code']) ?>')">
                      <i class="fas fa-credit-card"></i> Pay <?= format_inr($quote['estimated_amount']) ?> (Razorpay Test)
                    </button>
                  </div>
                <?php elseif ($paid): ?>
                  <div style="margin-top:8px;">
                    <span class="badge badge-success">Paid: <?= e($paid['receipt_number']) ?></span>
                    <a href="<?= BASE_URL ?>/owner/service_receipt.php?id=<?= (int)$paid['id'] ?>" class="btn btn-outline btn-sm">View Receipt</a>
                  </div>
                <?php endif; ?>
              </div>
            <?php endif; ?>

            <?php if ($c['job_status'] === 'Completed'):
              $compMeta = parse_provider_completion($c['provider_notes'] ?? null);
              $displayActualCost = $compMeta['actual_cost'] ?? ($quote ? (float)$quote['estimated_amount'] : null);
            ?>
              <div class="alert alert-<?= $compMeta['owner_accepted'] ? 'success' : 'warning' ?>" style="margin-top:10px;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                <span>
                  <strong>Provider Marked Completed</strong>
                  <?php if ($displayActualCost !== null): ?> &bull; Actual Cost: <strong><?= format_inr($displayActualCost) ?></strong><?php endif; ?>
                  <?php if ($compMeta['notes'] !== ''): ?> &bull; <?= e($compMeta['notes']) ?><?php endif; ?>
                  <?php if ($compMeta['owner_accepted']): ?> &bull; <span class="badge badge-success">Accepted &amp; Updated to Customer</span><?php endif; ?>
                </span>
                <?php if (!$compMeta['owner_accepted']): ?>
                  <form method="POST" style="margin:0;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="accept_completion">
                    <input type="hidden" name="complaint_id" value="<?= (int)$c['id'] ?>">
                    <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check"></i> Accept Completion &amp; Update Customer</button>
                  </form>
                <?php endif; ?>
              </div>
            <?php endif; ?>

            <?php if ($c['job_status'] === 'Completed' && !$rev && $c['assigned_provider_id']): ?>
              <form method="POST" style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px;align-items:center;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="submit_review">
                <input type="hidden" name="complaint_id" value="<?= (int)$c['id'] ?>">
                <select name="rating" class="form-control" style="width:auto;font-size:0.84rem;">
                  <option value="5">★★★★★ (5)</option><option value="4">★★★★ (4)</option><option value="3">★★★ (3)</option><option value="2">★★ (2)</option><option value="1">★ (1)</option>
                </select>
                <input type="text" name="review_text" class="form-control" style="flex:1;" placeholder="Write a review for the service provider..." required>
                <button type="submit" class="btn btn-forest btn-sm">Confirm &amp; Review</button>
              </form>
            <?php elseif ($rev): ?>
              <div style="margin-top:8px;font-size:0.84rem;color:var(--success);">Your Rating: ★ <?= (int)$rev['rating'] ?>/5 — <?= e($rev['review_text']) ?></div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
      </div>
      </div>
    </section>
  </main>
</div>

<script>
document.querySelectorAll('.maint-tab-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    const target = btn.dataset.target;
    document.querySelectorAll('.maint-tab-btn').forEach(b => {
      b.classList.toggle('btn-primary', b === btn);
      b.classList.toggle('btn-outline', b !== btn);
    });
    document.querySelectorAll('.maint-section').forEach(sec => {
      sec.style.display = (target === 'all' || sec.id === target) ? '' : 'none';
    });
  });
});

window.addEventListener('hashchange', () => {
  const id = location.hash.replace('#', '');
  if (!id) return;
  const el = document.getElementById(id);
  if (el && el.style.display === 'none') {
    document.querySelector('.maint-tab-btn[data-target="all"]')?.click();
    el.scrollIntoView();
  }
});
async function startRazorpayServicePay(quotationId, amount, code) {
  const res = await fetch(`${SmartHome.baseUrl}/api/razorpay_verify.php`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': SmartHome.csrfToken },
    body: JSON.stringify({ action: 'create_order', quotation_id: quotationId })
  });
  const order = await res.json();
  if (!order.ok) {
    SmartHome.toast(order.error || 'Could not create payment order.');
    return;
  }

  // Test-mode Razorpay verification flow
  const fakePayId = 'pay_test_' + Math.random().toString(36).substring(2, 10);
  const confirmPay = confirm(`Razorpay Test Checkout\nComplaint: ${code}\nOrder: ${order.order_id}\nAmount: ₹${Number(amount).toLocaleString('en-IN')}\n\nClick OK to complete verified test payment.`);
  if (!confirmPay) return;

  const vRes = await fetch(`${SmartHome.baseUrl}/api/razorpay_verify.php`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': SmartHome.csrfToken },
    body: JSON.stringify({
      action: 'verify_payment',
      payment_row_id: order.payment_row_id,
      razorpay_order_id: order.order_id,
      razorpay_payment_id: fakePayId,
      razorpay_signature: order.server_hmac_preview
    })
  });
  const vData = await vRes.json();
  if (vData.ok) {
    SmartHome.confetti();
    SmartHome.toast('Payment verified! Receipt ' + vData.receipt_number);
    setTimeout(() => location.reload(), 900);
  } else {
    SmartHome.toast(vData.error || 'Payment verification failed.');
  }
}
</script>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

