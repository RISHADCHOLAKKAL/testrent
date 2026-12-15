<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('tenant');
$pdo = getDB();
$uid = (int)$user['id'];

$agrStmt = $pdo->prepare("SELECT * FROM rental_agreements WHERE tenant_id = ? AND status IN ('active','notice_period') ORDER BY created_at DESC LIMIT 1");
$agrStmt->execute([$uid]);
$agr = $agrStmt->fetch();

if ($agr && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    $agrId = (int)$agr['id'];

    if ($action === 'add_roommate') {
        $pdo->prepare("INSERT INTO roommate_ledger (entry_type, agreement_id, name_or_title, email, phone, rent_share_percent) VALUES ('member', ?, ?, ?, ?, ?)")
            ->execute([$agrId, trim($_POST['name']), trim($_POST['email'] ?? ''), trim($_POST['phone'] ?? ''), (float)($_POST['share_percent'] ?? 50)]);
        flash_set('success', 'Roommate added.');
    } elseif ($action === 'add_expense') {
        $title = trim($_POST['expense_title']);
        $cat = $_POST['category'] ?? 'KSEB Electricity';
        $month = $_POST['billing_month'] ?? date('Y-m');
        $total = (float)($_POST['total_amount'] ?? 0);
        $splitMode = $_POST['split_mode'] ?? 'equal';

        $rmStmt = $pdo->prepare("SELECT * FROM roommate_ledger WHERE agreement_id = ? AND entry_type = 'member'");
        $rmStmt->execute([$agrId]);
        $rms = $rmStmt->fetchAll();
        if ($rms && $total > 0) {
            $ins = $pdo->prepare("INSERT INTO roommate_ledger (entry_type, agreement_id, roommate_id, name_or_title, category, billing_month, total_amount, share_amount) VALUES ('expense', ?, ?, ?, ?, ?, ?, ?)");
            foreach ($rms as $r) {
                $share = ($splitMode === 'percent') ? round($total * ((float)$r['rent_share_percent'] / 100), 2) : round($total / count($rms), 2);
                $ins->execute([$agrId, $r['id'], $title, $cat, $month, $total, $share]);
            }
            flash_set('success', 'Shared expense split among ' . count($rms) . ' roommates.');
        }
    } elseif ($action === 'mark_paid') {
        $eid = (int)($_POST['expense_id'] ?? 0);
        $pdo->prepare("UPDATE roommate_ledger SET is_paid = 1, paid_at = NOW() WHERE id = ? AND agreement_id = ? AND entry_type = 'expense'")->execute([$eid, $agrId]);
        flash_set('success', 'Marked as paid.');
    }
    redirect('tenant/roommates.php');
}

$roommates = [];
$expenses = [];
$summary = [];
if ($agr) {
    $rStmt = $pdo->prepare("SELECT id, agreement_id, name_or_title AS name, email, phone, rent_share_percent, created_at FROM roommate_ledger WHERE agreement_id = ? AND entry_type = 'member'");
    $rStmt->execute([$agr['id']]);
    $roommates = $rStmt->fetchAll();

    $eStmt = $pdo->prepare("SELECT re.*, re.name_or_title AS expense_title, r.name_or_title AS roommate_name FROM roommate_ledger re JOIN roommate_ledger r ON r.id = re.roommate_id AND r.entry_type = 'member' WHERE re.agreement_id = ? AND re.entry_type = 'expense' ORDER BY re.billing_month DESC, re.id DESC");
    $eStmt->execute([$agr['id']]);
    $expenses = $eStmt->fetchAll();

    $sStmt = $pdo->prepare("SELECT r.name_or_title AS name, SUM(CASE WHEN re.is_paid=1 THEN re.share_amount ELSE 0 END) AS paid_amt, SUM(CASE WHEN re.is_paid=0 THEN re.share_amount ELSE 0 END) AS pending_amt FROM roommate_ledger r LEFT JOIN roommate_ledger re ON re.roommate_id = r.id AND re.entry_type = 'expense' WHERE r.agreement_id = ? AND r.entry_type = 'member' GROUP BY r.id");
    $sStmt->execute([$agr['id']]);
    $summary = $sStmt->fetchAll();
}

$dashSection = 'tenant';
$activeMenu = 'roommates';
$pageTitle = 'Roommate Rent & Utility Split – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Roommate Rent &amp; Utility Expense Split</h2>
    <?php if (!$agr): ?>
      <div class="card"><p>You need an active rental agreement to manage roommate expenses.</p></div>
    <?php else: ?>
      <div class="grid grid-2" style="margin-bottom:22px;">
        <div class="card">
          <h3 style="margin-top:0;">Add Roommate</h3>
          <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_roommate">
            <div class="grid grid-2">
              <div class="form-group"><label class="form-label">Name *</label><input type="text" name="name" class="form-control" required></div>
              <div class="form-group"><label class="form-label">Share %</label><input type="number" name="share_percent" class="form-control" value="50" step="0.5" required></div>
              <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" class="form-control"></div>
              <div class="form-group"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control"></div>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Add Roommate</button>
          </form>
        </div>

        <div class="card">
          <h3 style="margin-top:0;">Split Rent / KSEB / Utility Bill</h3>
          <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_expense">
            <div class="grid grid-2">
              <div class="form-group"><label class="form-label">Title *</label><input type="text" name="expense_title" class="form-control" placeholder="e.g. KSEB Bill" required></div>
              <div class="form-group">
                <label class="form-label">Category</label>
                <select name="category" class="form-control"><option>Rent</option><option>KSEB Electricity</option><option>Water</option><option>Internet</option><option>Groceries</option><option>Other</option></select>
              </div>
              <div class="form-group"><label class="form-label">Total Amount (₹)</label><input type="number" name="total_amount" class="form-control" required></div>
              <div class="form-group">
                <label class="form-label">Split Mode</label>
                <select name="split_mode" class="form-control"><option value="equal">Equal Split</option><option value="percent">Custom % Share</option></select>
              </div>
            </div>
            <button type="submit" class="btn btn-accent btn-sm">Split Expense</button>
          </form>
        </div>
      </div>

      <div class="card" style="margin-bottom:22px;">
        <h3 style="margin-top:0;">Roommate Settlement Summary</h3>
        <div class="grid grid-3">
          <?php foreach ($summary as $sm): ?>
            <div style="padding:12px;border:1px solid var(--border);border-radius:8px;">
              <strong><?= e($sm['name']) ?></strong>
              <div style="font-size:0.86rem;color:var(--success);">Paid: <?= format_inr($sm['paid_amt']) ?></div>
              <div style="font-size:0.86rem;color:var(--danger);">Pending: <?= format_inr($sm['pending_amt']) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="card table-wrap">
        <h3 style="margin-top:0;">Expense Breakdown</h3>
        <table class="data-table">
          <thead><tr><th>Month</th><th>Title</th><th>Category</th><th>Roommate</th><th>Share</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($expenses as $ex): ?>
              <tr>
                <td><?= e($ex['billing_month']) ?></td>
                <td><?= e($ex['expense_title']) ?></td>
                <td><?= e($ex['category']) ?></td>
                <td><?= e($ex['roommate_name']) ?></td>
                <td><?= format_inr($ex['share_amount']) ?></td>
                <td>
                  <?php if ($ex['is_paid']): ?>
                    <span class="badge badge-success">Paid</span>
                  <?php else: ?>
                    <form method="POST" style="display:inline;">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="mark_paid">
                      <input type="hidden" name="expense_id" value="<?= (int)$ex['id'] ?>">
                      <button type="submit" class="btn btn-outline btn-sm">Mark Paid</button>
                    </form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

