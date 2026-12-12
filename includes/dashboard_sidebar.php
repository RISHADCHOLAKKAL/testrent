<?php
/**
 * Role-Based Dashboard Sidebar (v3.0 with Service Provider, Q&A, Complaints, Unified Verification)
 */
$dashSection = $dashSection ?? 'tenant';
$activeMenu = $activeMenu ?? 'dashboard';
$u = current_user();
?>
<aside class="dash-sidebar" id="dashSidebar">
  <?php
    $uName = trim((string)($u['full_name'] ?? 'User'));
    $uParts = preg_split('/\s+/', $uName);
    $uInit = strtoupper(substr($uParts[0] ?? 'U', 0, 1) . substr($uParts[1] ?? '', 0, 1));
    $curScript = $_SERVER['PHP_SELF'] ?? '';
  ?>
  <div class="dash-user-card">
    <div class="dash-avatar"><?= e($uInit) ?></div>
    <div style="min-width:0;flex:1;">
      <div class="dash-user-name"><?= e($u['full_name']) ?></div>
      <div class="dash-user-meta">
        <span><?= str_replace('_', ' ', strtoupper(e($dashSection))) ?></span>
        <?php if (($u['verification_status'] ?? '') === 'verified' || (int)$u['is_verified_owner'] === 1): ?>
          <span class="badge badge-success" style="padding:2px 8px;font-size:0.68rem;">Verified</span>
        <?php elseif (($u['verification_status'] ?? '') === 'pending'): ?>
          <span class="badge badge-warning" style="padding:2px 8px;font-size:0.68rem;">Pending</span>
        <?php endif; ?>
      </div>
    </div>
    <button type="button" id="sideCloseBtn" class="side-close-btn no-print" aria-label="Close Menu"><i class="fas fa-times"></i></button>
  </div>

  <?php if ($dashSection === 'admin'): ?>
    <div class="side-title">Administration</div>
    <ul class="dash-nav">
      <li><a href="<?= BASE_URL ?>/admin/index.php" class="<?= $activeMenu==='dashboard'?'active':'' ?>"><i class="fas fa-chart-line"></i> Dashboard &amp; Analytics</a></li>
      <li><a href="<?= BASE_URL ?>/admin/users.php" class="<?= $activeMenu==='users'?'active':'' ?>"><i class="fas fa-users"></i> User Management</a></li>
      <li><a href="<?= BASE_URL ?>/admin/verifications.php" class="<?= $activeMenu==='verifications'?'active':'' ?>"><i class="fas fa-id-card"></i> ID Verifications</a></li>
      <li><a href="<?= BASE_URL ?>/admin/service_providers.php" class="<?= $activeMenu==='service_providers'?'active':'' ?>"><i class="fas fa-hard-hat"></i> Service Providers</a></li>
      <li><a href="<?= BASE_URL ?>/admin/complaints.php" class="<?= $activeMenu==='complaints'?'active':'' ?>"><i class="fas fa-tools"></i> Owner Complaints</a></li>
      <li><a href="<?= BASE_URL ?>/admin/properties.php" class="<?= $activeMenu==='properties'?'active':'' ?>"><i class="fas fa-building"></i> Property Moderation</a></li>
      <li><a href="<?= BASE_URL ?>/admin/reports.php" class="<?= $activeMenu==='reports'?'active':'' ?>"><i class="fas fa-flag"></i> Reports &amp; Duplicates</a></li>
      <li><a href="<?= BASE_URL ?>/admin/locality.php" class="<?= $activeMenu==='locality'?'active':'' ?>"><i class="fas fa-map-marked-alt"></i> Locality &amp; Risk Data</a></li>
      <li><a href="<?= BASE_URL ?>/admin/audit_logs.php" class="<?= $activeMenu==='audit'?'active':'' ?>"><i class="fas fa-shield-alt"></i> Audit Logs &amp; Settings</a></li>
    </ul>
  <?php elseif ($dashSection === 'service_provider'): ?>
    <div class="side-title">Service Provider</div>
    <ul class="dash-nav">
      <li><a href="<?= BASE_URL ?>/service_provider/index.php" class="<?= $activeMenu==='dashboard'?'active':'' ?>"><i class="fas fa-tachometer-alt"></i> Provider Dashboard</a></li>
      <li><a href="<?= BASE_URL ?>/service_provider/jobs.php" class="<?= $activeMenu==='jobs'?'active':'' ?>"><i class="fas fa-briefcase"></i> Requests &amp; Jobs</a></li>
      <li><a href="<?= BASE_URL ?>/service_provider/earnings.php" class="<?= $activeMenu==='earnings'?'active':'' ?>"><i class="fas fa-rupee-sign"></i> Earnings &amp; Payments</a></li>
      <li><a href="<?= BASE_URL ?>/service_provider/reviews.php" class="<?= $activeMenu==='reviews'?'active':'' ?>"><i class="fas fa-star"></i> Reviews &amp; Ratings</a></li>
      <li><a href="<?= BASE_URL ?>/service_provider/profile.php" class="<?= $activeMenu==='sp_profile'?'active':'' ?>"><i class="fas fa-id-badge"></i> Service Profile</a></li>
    </ul>
  <?php elseif ($dashSection === 'owner'): ?>
    <div class="side-title">Owner Portfolio</div>
    <ul class="dash-nav">
      <li><a href="<?= BASE_URL ?>/owner/index.php" class="<?= $activeMenu==='dashboard'?'active':'' ?>"><i class="fas fa-tachometer-alt"></i> Owner Dashboard</a></li>
      <li><a href="<?= BASE_URL ?>/owner/properties.php" class="<?= $activeMenu==='properties'?'active':'' ?>"><i class="fas fa-home"></i> My Properties</a></li>
      <li><a href="<?= BASE_URL ?>/owner/add_property.php" class="<?= $activeMenu==='add_property'?'active':'' ?>"><i class="fas fa-plus-circle"></i> Add Property</a></li>
      <li><a href="<?= BASE_URL ?>/owner/visits.php" class="<?= $activeMenu==='visits'?'active':'' ?>"><i class="fas fa-calendar-check"></i> Visit Requests</a></li>
      <li><a href="<?= BASE_URL ?>/public/rental_flow.php?portal=owner" class="<?= $activeMenu==='rental_flow'?'active':'' ?>"><i class="fas fa-folder-open"></i> Applications &amp; Docs</a></li>
      <li><a href="<?= BASE_URL ?>/owner/complaints.php" class="<?= in_array($activeMenu, ['complaints','maintenance'], true)?'active':'' ?>"><i class="fas fa-tools"></i> Maintenance &amp; Complaints</a></li>
      <li><a href="<?= BASE_URL ?>/owner/questions.php" class="<?= $activeMenu==='questions'?'active':'' ?>"><i class="fas fa-question-circle"></i> Property Q&amp;A</a></li>
      <li><a href="<?= BASE_URL ?>/owner/notice_board.php" class="<?= $activeMenu==='notices'?'active':'' ?>"><i class="fas fa-bullhorn"></i> Notice Board</a></li>
      <li><a href="<?= BASE_URL ?>/owner/messages.php" class="<?= $activeMenu==='messages'?'active':'' ?>"><i class="fas fa-comments"></i> Messages</a></li>
      <li><a href="<?= BASE_URL ?>/auth/verification.php" class="<?= $activeMenu==='verification'?'active':'' ?>"><i class="fas fa-user-check"></i> ID Verification</a></li>
    </ul>
  <?php else: ?>
    <div class="side-title">Tenant &amp; Seeker</div>
    <ul class="dash-nav">
      <li><a href="<?= BASE_URL ?>/tenant/index.php" class="<?= $activeMenu==='dashboard'?'active':'' ?>"><i class="fas fa-tachometer-alt"></i> Tenant Dashboard</a></li>
      <li><a href="<?= BASE_URL ?>/tenant/favorites.php" class="<?= $activeMenu==='favorites'?'active':'' ?>"><i class="fas fa-heart"></i> Favorites &amp; Watchlist</a></li>
      <li><a href="<?= BASE_URL ?>/tenant/visits.php" class="<?= $activeMenu==='visits'?'active':'' ?>"><i class="fas fa-calendar-alt"></i> My Visits</a></li>
      <li><a href="<?= BASE_URL ?>/public/rental_flow.php?portal=tenant" class="<?= $activeMenu==='rental_flow'?'active':'' ?>"><i class="fas fa-folder-open"></i> Applications &amp; Docs</a></li>
      <li><a href="<?= BASE_URL ?>/tenant/roommates.php" class="<?= $activeMenu==='roommates'?'active':'' ?>"><i class="fas fa-user-friends"></i> Roommate Split</a></li>
      <li><a href="<?= BASE_URL ?>/tenant/maintenance.php" class="<?= $activeMenu==='maintenance'?'active':'' ?>"><i class="fas fa-wrench"></i> Maintenance</a></li>
      <li><a href="<?= BASE_URL ?>/tenant/notice_board.php" class="<?= $activeMenu==='notices'?'active':'' ?>"><i class="fas fa-bullhorn"></i> Notice Board</a></li>
      <li><a href="<?= BASE_URL ?>/tenant/messages.php" class="<?= $activeMenu==='messages'?'active':'' ?>"><i class="fas fa-comments"></i> Messages</a></li>
      <li><a href="<?= BASE_URL ?>/auth/verification.php" class="<?= $activeMenu==='verification'?'active':'' ?>"><i class="fas fa-id-card"></i> ID Verification</a></li>
    </ul>
  <?php endif; ?>

  <div class="side-title">Account</div>
  <ul class="dash-nav">
    <li><a href="<?= BASE_URL ?>/auth/profile.php" class="<?= $activeMenu==='profile'?'active':'' ?>"><i class="fas fa-user-cog"></i> Profile &amp; Security</a></li>
    <li><a href="<?= BASE_URL ?>/auth/notifications.php" class="<?= $activeMenu==='notifications'?'active':'' ?>"><i class="fas fa-bell"></i> Notifications <?php if (!empty($unreadNotif)): ?><span class="badge badge-danger" style="margin-left:auto;"><?= (int)$unreadNotif ?></span><?php endif; ?></a></li>
    <li><a href="<?= BASE_URL ?>/public/services.php"><i class="fas fa-hard-hat"></i> Service Directory</a></li>
    <?php if (user_can_act_as($u, 'owner') && $dashSection !== 'owner' && $u['role'] !== 'service_provider'): ?>
      <li><a href="<?= BASE_URL ?>/owner/index.php"><i class="fas fa-exchange-alt"></i> Switch to Owner</a></li>
    <?php endif; ?>
    <?php if (user_can_act_as($u, 'tenant') && $dashSection !== 'tenant' && $u['role'] !== 'service_provider'): ?>
      <li><a href="<?= BASE_URL ?>/tenant/index.php"><i class="fas fa-exchange-alt"></i> Switch to Tenant</a></li>
    <?php endif; ?>
  </ul>

  <div class="mobile-site-nav">
    <div class="side-title">Explore Site</div>
    <ul class="dash-nav">
      <li><a href="<?= BASE_URL ?>/index.php"><i class="fas fa-home"></i> Home</a></li>
      <li><a href="<?= BASE_URL ?>/public/browse.php" class="<?= str_contains($curScript, '/browse.php') ? 'active' : '' ?>"><i class="fas fa-search"></i> Properties</a></li>
      <li><a href="<?= BASE_URL ?>/public/compare.php" class="<?= str_contains($curScript, '/compare.php') ? 'active' : '' ?>"><i class="fas fa-columns"></i> Compare</a></li>
      <li><a href="<?= BASE_URL ?>/public/calculators.php" class="<?= str_contains($curScript, '/calculators.php') ? 'active' : '' ?>"><i class="fas fa-calculator"></i> Calculators &amp; AI</a></li>
    </ul>
  </div>
</aside>
