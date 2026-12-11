<?php
require_once __DIR__ . '/../config/config.php';
$pageTitle = 'About Us – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="container" style="margin-top:28px;max-width:960px;">
  <div class="page-banner">
    <div>
      <span class="badge" style="background:rgba(255,255,255,0.16);color:#fff;margin-bottom:8px;"><i class="fas fa-leaf"></i> About Smart Home</span>
      <h1 style="font-size:1.95rem;">Intelligent Kerala Property Rental &amp; Management</h1>
      <p>Eliminating fake listings, protecting deposits, and simplifying end-to-end tenancy workflows.</p>
    </div>
    <a href="<?= BASE_URL ?>/public/browse.php" class="btn btn-primary btn-sm">Explore Homes &rarr;</a>
  </div>
  <div class="card">
    <h2 style="margin-top:0;">Why Smart Home?</h2>
    <p style="color:var(--text-muted);">Smart Home is an intelligent Property Rental &amp; Management Platform designed to eliminate fake listings, protect tenant deposits, and streamline property operations for owners and tenants.</p>
    <h3>Key Innovations</h3>
    <div class="grid grid-2" style="margin-top:14px;">
      <div class="code-box-soft"><strong>KSEB 13-Digit Duplicate Blocker</strong><div style="font-size:0.86rem;color:var(--text-muted);margin-top:4px;">Prevents duplicate property registrations while masking consumer numbers publicly.</div></div>
      <div class="code-box-soft"><strong>4-Stage Property Lifecycle</strong><div style="font-size:0.86rem;color:var(--text-muted);margin-top:4px;">Real-time tracking from Available &rarr; Visit Scheduled &rarr; Occupied &rarr; Notice Period.</div></div>
      <div class="code-box-soft"><strong>15-Day Freshness Guarantee</strong><div style="font-size:0.86rem;color:var(--text-muted);margin-top:4px;">Owners reconfirm active listings every 15 days so stale listings are automatically hidden.</div></div>
      <div class="code-box-soft"><strong>AI Fair Rent &amp; Recommendations</strong><div style="font-size:0.86rem;color:var(--text-muted);margin-top:4px;">Powered by Python, Pandas, and Scikit-learn across 25,000+ Kerala listings.</div></div>
    </div>
  </div>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

