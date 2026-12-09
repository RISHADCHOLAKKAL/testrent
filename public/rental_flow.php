<?php
require_once __DIR__ . '/../config/config.php';
$user = require_login();
$pdo = getDB();
$uid = (int)$user['id'];

$isOwner = user_can_act_as($user, 'owner') && !str_contains($_SERVER['HTTP_REFERER'] ?? '', '/tenant/');
$dashSection = $isOwner ? 'owner' : 'tenant';
$colUser = $isOwner ? 'p.owner_id' : 'ra.tenant_id';

// Latest Application
$appStmt = $pdo->prepare("
    SELECT ra.*, p.title AS property_title, p.monthly_rent, p.advance_amount,
           u.full_name AS other_name
    FROM rental_applications ra
    JOIN properties p ON p.id = ra.property_id
    JOIN users u ON u.id = " . ($isOwner ? 'ra.tenant_id' : 'p.owner_id') . "
    WHERE $colUser = ?
    ORDER BY ra.created_at DESC LIMIT 1
");
$appStmt->execute([$uid]);
$latestApp = $appStmt->fetch();

// Latest Active Agreement
$agrStmt = $pdo->prepare("
    SELECT ag.*, p.title AS property_title
    FROM rental_agreements ag
    JOIN properties p ON p.id = ag.property_id
    WHERE " . ($isOwner ? 'ag.owner_id' : 'ag.tenant_id') . " = ?
    ORDER BY ag.created_at DESC LIMIT 1
");
$agrStmt->execute([$uid]);
$latestAgr = $agrStmt->fetch();

// Advance & Rent Payments for latest agreement
$payments = [];
if ($latestAgr) {
    $pStmt = $pdo->prepare('SELECT * FROM rent_payments WHERE agreement_id = ? ORDER BY FIELD(billing_month, "ADVANCE") DESC, due_date ASC');
    $pStmt->execute([$latestAgr['id']]);
    $payments = $pStmt->fetchAll();
}

$bothSigned = $latestAgr && !empty($latestAgr['owner_signature_data']) && !empty($latestAgr['tenant_signature_data']);
$flowStep = $bothSigned ? 3 : ($latestAgr ? 2 : 1);
$flowRole = $dashSection;
$activeMenu = 'rental_flow';
$pageTitle = 'Unified Rental Flow (1→2→3) – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Unified Rental Journey (Application &rarr; Agreement &rarr; Advance &amp; Rent)</h2>
    <?php require ROOT_PATH . '/includes/rental_flow_stepper.php'; ?>

    <div class="grid grid-3">
      <!-- STEP 1: APPLICATION -->
      <div class="card" style="border-top:4px solid var(--<?= $latestApp ? ($latestApp['status']==='approved'?'success':'warning') : 'secondary' ?>);">
        <div style="display:flex;justify-content:space-between;align-items:center;">
          <h3 style="margin:0;">1. Application</h3>
          <span class="badge badge-<?= $latestApp && $latestApp['status']==='approved' ? 'success' : 'info' ?>">
            <?= $latestApp ? strtoupper(e($latestApp['status'])) : 'NOT STARTED' ?>
          </span>
        </div>
        <?php if ($latestApp): ?>
          <p style="font-size:0.9rem;margin:12px 0;">
            <strong><?= e($latestApp['property_title']) ?></strong><br>
            <?= $isOwner ? 'Applicant' : 'Owner' ?>: <?= e($latestApp['other_name']) ?><br>
            Move-in: <?= e($latestApp['expected_move_in_date']) ?>
          </p>
        <?php else: ?>
          <p style="font-size:0.88rem;color:var(--text-muted);margin:12px 0;">No rental application yet. Browse properties &amp; book a visit to apply.</p>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/<?= $isOwner ? 'owner/applications.php' : 'tenant/applications.php' ?>" class="btn btn-outline btn-sm" style="width:100%;">
          <?= $isOwner ? 'Review Applications' : 'View / Submit Application' ?> &rarr;
        </a>
      </div>

      <!-- STEP 2: AGREEMENT & E-SIGN -->
      <div class="card" style="border-top:4px solid var(--<?= $bothSigned ? 'success' : ($latestAgr ? 'coral' : 'secondary') ?>);">
        <div style="display:flex;justify-content:space-between;align-items:center;">
          <h3 style="margin:0;">2. Agreement &amp; E-Sign</h3>
          <span class="badge badge-<?= $bothSigned ? 'success' : ($latestAgr ? 'warning' : 'secondary') ?>">
            <?= $bothSigned ? 'BOTH SIGNED' : ($latestAgr ? 'SIGN PENDING' : 'WAITING APP') ?>
          </span>
        </div>
        <?php if ($latestAgr): ?>
          <p style="font-size:0.9rem;margin:12px 0;">
            Code: <strong><?= e($latestAgr['agreement_code']) ?></strong><br>
            Owner Sign: <?= !empty($latestAgr['owner_signature_data']) ? '<span class="badge badge-success">Signed</span>' : '<span class="badge badge-warning">Pending</span>' ?><br>
            Tenant Sign: <?= !empty($latestAgr['tenant_signature_data']) ? '<span class="badge badge-success">Signed</span>' : '<span class="badge badge-warning">Pending</span>' ?>
          </p>
          <a href="<?= BASE_URL ?>/public/agreement_esign.php?id=<?= (int)$latestAgr['id'] ?>" class="btn btn-primary btn-sm" style="width:100%;">
            <i class="fas fa-pen-nib"></i> <?= $bothSigned ? 'View Signed Agreement' : 'Sign Agreement Now' ?> &rarr;
          </a>
        <?php else: ?>
          <p style="font-size:0.88rem;color:var(--text-muted);margin:12px 0;">Agreement is automatically generated once the Owner approves an application.</p>
        <?php endif; ?>
      </div>

      <!-- STEP 3: ADVANCE & RENT PAYMENT -->
      <div class="card" style="border-top:4px solid var(--<?= $bothSigned ? 'primary' : 'secondary' ?>);">
        <div style="display:flex;justify-content:space-between;align-items:center;">
          <h3 style="margin:0;">3. Advance &amp; Rent</h3>
          <span class="badge badge-info"><?= count($payments) ?> Record(s)</span>
        </div>
        <?php if ($payments): ?>
          <div style="margin:12px 0;font-size:0.86rem;display:grid;gap:6px;">
            <?php foreach (array_slice($payments, 0, 4) as $py): ?>
              <div style="display:flex;justify-content:space-between;padding:6px 8px;background:var(--bg-soft);border-radius:8px;">
                <span><strong><?= $py['billing_month']==='ADVANCE' ? 'Advance Deposit' : 'Rent (' . e($py['billing_month']) . ')' ?></strong>: <?= format_inr($py['amount']) ?></span>
                <span class="badge badge-<?= $py['status']==='paid'?'success':'warning' ?>"><?= e($py['status']) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
          <a href="<?= BASE_URL ?>/<?= $isOwner ? 'owner/rent.php' : 'tenant/rent.php' ?>" class="btn btn-forest btn-sm" style="width:100%;">
            <?= $isOwner ? 'Manage Advance & Rent' : 'Pay Advance & Rent' ?> &rarr;
          </a>
        <?php else: ?>
          <p style="font-size:0.88rem;color:var(--text-muted);margin:12px 0;">Advance and first month's rent appear automatically once the agreement is active.</p>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

