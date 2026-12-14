<?php
require_once __DIR__ . '/config/config.php';
require_once ROOT_PATH . '/classes/MLClient.php';

$pdo = getDB();
$user = current_user();
if ($user) {
    redirect('index.php');
}

$qSearch = trim($_GET['q'] ?? '');
$qDistrict = trim($_GET['district'] ?? '');
$qListing = trim($_GET['listing_type'] ?? '');
if (!in_array($qListing, ['', 'rent', 'sale'], true)) {
    $qListing = '';
}

$featured = $pdo->query("
    SELECT p.*,
           (SELECT file_path FROM media_documents WHERE entity_type = 'property' AND entity_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) AS primary_image,
           u.is_verified_owner
    FROM properties p
    JOIN users u ON u.id = p.owner_id
    WHERE p.is_expired_hidden = 0 AND p.approval_status = 'approved'
      AND p.lifecycle_status IN ('AVAILABLE', 'VISIT_SCHEDULED', 'AVAILABLE_SOON')
    ORDER BY p.created_at DESC
    LIMIT 48
")->fetchAll();

$stats = $pdo->query("
    SELECT
      (SELECT COUNT(*) FROM properties WHERE approval_status = 'approved' AND is_expired_hidden = 0 AND lifecycle_status IN ('AVAILABLE', 'VISIT_SCHEDULED', 'AVAILABLE_SOON')) AS total_props,
      (SELECT COUNT(*) FROM properties WHERE listing_type = 'rent' AND approval_status = 'approved' AND is_expired_hidden = 0 AND lifecycle_status IN ('AVAILABLE', 'VISIT_SCHEDULED', 'AVAILABLE_SOON')) AS rent_props,
      (SELECT COUNT(*) FROM properties WHERE listing_type = 'sale' AND approval_status = 'approved' AND is_expired_hidden = 0 AND lifecycle_status IN ('AVAILABLE', 'VISIT_SCHEDULED', 'AVAILABLE_SOON')) AS sale_props,
      (SELECT COUNT(*) FROM users WHERE status = 'active') AS total_users
")->fetch();

$pageTitle = 'Smart Home – Verified Rentals & Homes Across Kerala';
require_once ROOT_PATH . '/includes/header.php';
?>
<style>
/* Crucial: overflow-x: hidden on html/body in style.css disables position:sticky.
   clip preserves no horizontal scrollbar while keeping the 3D diorama pinned! */
html, body {
  overflow-x: clip !important;
}

.l3d-progress-bar {
  position: fixed;
  top: 74px;
  left: 0;
  height: 3px;
  width: 0%;
  background: linear-gradient(90deg, #214E3D, #F06A4E, #F59E0B);
  z-index: 999;
}

/* Sticky Cinematic 3D Diorama Track */
.l3d-scroll-track {
  position: relative;
  min-height: 540vh;
  background: linear-gradient(180deg, #c5e0f0 0%, #d8ecf6 58%, #edf6fb 100%);
}
[data-theme="dark"] .l3d-scroll-track {
  background: linear-gradient(180deg, #0b1b2b 0%, #132c3d 55%, #162925 100%);
}
.l3d-track-seam {
  position: absolute;
  left: 0;
  right: 0;
  bottom: 0;
  height: 180px;
  pointer-events: none;
  z-index: 3;
  background: linear-gradient(180deg, rgba(237, 246, 251, 0) 0%, rgba(237, 246, 251, 0.85) 65%, #edf6fb 100%);
}
[data-theme="dark"] .l3d-track-seam {
  background: linear-gradient(180deg, rgba(22, 41, 37, 0) 0%, rgba(22, 41, 37, 0.85) 65%, #162925 100%);
}
.l3d-sticky-stage {
  position: sticky;
  top: 74px;
  height: calc(100vh - 74px);
  min-height: 540px;
  overflow: hidden;
  display: flex;
  align-items: stretch;
}
.l3d-fullscreen-canvas {
  position: relative;
  width: 100%;
  height: 100%;
  cursor: grab;
}
.l3d-fullscreen-canvas:active { cursor: grabbing; }
.l3d-fullscreen-canvas canvas {
  display: block;
  width: 100% !important;
  height: 100% !important;
}

/* Tilt-Shift Miniature Depth-of-Field Edge Blur */
.l3d-tilt-shift {
  position: absolute;
  inset: 0;
  pointer-events: none;
  backdrop-filter: blur(1.3px);
  -webkit-backdrop-filter: blur(1.3px);
  mask-image: linear-gradient(
    to bottom,
    rgba(0, 0, 0, 0.45) 0%,
    rgba(0, 0, 0, 0) 14%,
    rgba(0, 0, 0, 0) 84%,
    rgba(0, 0, 0, 0.55) 100%
  );
  -webkit-mask-image: linear-gradient(
    to bottom,
    rgba(0, 0, 0, 0.45) 0%,
    rgba(0, 0, 0, 0) 14%,
    rgba(0, 0, 0, 0) 84%,
    rgba(0, 0, 0, 0.55) 100%
  );
}

/* Floating Story Overlay HUD (Pinned cleanly on Left while Island floats on Right) */
.l3d-hud-left {
  position: absolute;
  left: max(22px, 3.5vw);
  top: clamp(22px, 14vh, 110px);
  max-width: 385px;
  z-index: 10;
  background: rgba(255, 252, 246, 0.88);
  backdrop-filter: blur(14px);
  border: 1px solid rgba(255, 255, 255, 0.72);
  border-radius: 22px;
  padding: 20px 22px;
  box-shadow: 0 20px 44px rgba(15, 27, 22, 0.14);
  transition: opacity 0.4s ease, transform 0.25s ease;
}
.l3d-website-anchor {
  position: relative;
  z-index: 8;
  margin-top: calc(-100vh + 74px);
}
.l3d-website-stage {
  position: relative;
  background: var(--bg);
  transform-origin: 50% 50%;
}
.l3d-website-inner {
  display: flow-root;
  width: 100%;
}
/* While .is-phone is set, the website itself is the phone: screen + bezel scale together */
.l3d-website-stage.is-phone::after {
  content: '';
  position: absolute;
  top: 9px;
  left: 50%;
  width: var(--notch-w, 96px);
  height: var(--notch-h, 24px);
  margin-left: calc(var(--notch-w, 96px) / -2);
  border-radius: 999px;
  background: #0f172a;
  opacity: var(--notch, 1);
  z-index: 20;
}
/* The tall phone screen shows the page further down than the browser window, so reveal it all */
.l3d-website-stage.is-phone .anim-3d-rise {
  opacity: 1;
  transform: none;
}
.l3d-dim {
  position: absolute;
  inset: 0;
  background: #07140f;
  opacity: 0;
  pointer-events: none;
}
[data-theme="dark"] .l3d-hud-left {
  background: rgba(18, 32, 26, 0.84);
  border-color: rgba(124, 196, 160, 0.22);
}
.l3d-hud-left h1 {
  margin: 6px 0 8px;
  font-size: clamp(1.35rem, 2.2vw, 1.85rem);
  line-height: 1.18;
}
.l3d-hud-left p {
  margin: 0 0 12px;
  font-size: 0.88rem;
  color: var(--text-muted);
}

.l3d-mode-switch {
  display: inline-flex;
  padding: 3px;
  background: var(--bg-soft);
  border: 1px solid var(--border);
  border-radius: 999px;
  gap: 3px;
}
.l3d-mode-btn {
  border: none;
  background: transparent;
  color: var(--text-muted);
  font-weight: 700;
  font-size: 0.78rem;
  padding: 5px 12px;
  border-radius: 999px;
  cursor: pointer;
  transition: all 0.2s ease;
}
.l3d-mode-btn.active[data-mode="rent"] { background: var(--primary); color: #fff; }
.l3d-mode-btn.active[data-mode="sale"] { background: var(--coral); color: #fff; }

.l3d-features-grid {
  position: relative;
  z-index: 2;
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 18px;
}
.l3d-search-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  padding: 18px 20px;
  box-shadow: var(--shadow);
  margin-bottom: 24px;
}
.l3d-search-grid {
  display: grid;
  grid-template-columns: 1.4fr 1fr auto;
  gap: 12px;
  align-items: center;
}
.l3d-cta-card {
  background: linear-gradient(135deg, var(--primary-dark), #214E3D);
  color: #fff;
  border-radius: 24px;
  padding: 34px 30px;
  box-shadow: var(--shadow-lg);
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 20px;
}

@media (max-width: 991px) {
  .l3d-sticky-stage { top: 0; height: 100dvh; min-height: 480px; }
  .l3d-hud-left { max-width: 360px; left: 16px; top: 14px; padding: 15px 16px; }
  .l3d-features-grid, #l3dCardGrid.grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .l3d-search-grid { grid-template-columns: 1fr 1fr; }
  .l3d-search-actions { grid-column: span 2; justify-content: flex-start; }
}

@media (max-width: 768px) {
  .l3d-scroll-track { min-height: 430vh; }
  .l3d-hud-left {
    left: 12px;
    right: 12px;
    max-width: none;
    top: 10px;
    padding: 12px 14px;
    border-radius: 16px;
  }
  .l3d-hud-left h1 { font-size: 1.2rem; margin: 4px 0 6px; }
  .l3d-hud-left p { font-size: 0.8rem; margin-bottom: 8px; line-height: 1.4; }
  .l3d-website-anchor { margin-top: -100dvh; }
  .l3d-parallax-band { margin-top: 0; padding: 56px 0 42px; }
  .l3d-p-bg-cloud { opacity: 0.65; }
  .l3d-search-card { padding: 14px; border-radius: 16px; }
  .l3d-search-grid { grid-template-columns: 1fr; }
  .l3d-search-actions { grid-column: auto; width: 100%; }
  .l3d-cta-card { padding: 22px 18px; border-radius: 18px; }
}

@media (max-width: 640px) {
  .l3d-features-grid, #l3dCardGrid.grid-4 { grid-template-columns: 1fr; }
}

@media (max-width: 480px) {
  .l3d-sticky-stage { min-height: 440px; }
  .l3d-hud-left p {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
  }
  .l3d-hud-left .btn-sm { padding: 5px 10px; font-size: 0.76rem; min-height: 32px; }
  .l3d-mode-btn { padding: 4px 9px; font-size: 0.74rem; }
}

/* Scroll-Triggered 3D Rise Animations */
.anim-3d-rise {
  opacity: 0;
  transform: perspective(900px) translateY(44px) rotateX(10deg) scale(0.96);
  transition: opacity 0.7s cubic-bezier(0.22, 1, 0.36, 1), transform 0.75s cubic-bezier(0.22, 1, 0.36, 1);
}
.anim-3d-rise.in-view {
  opacity: 1;
  transform: perspective(900px) translateY(0) rotateX(0deg) scale(1);
}

.l3d-prop-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 18px;
  overflow: hidden;
  box-shadow: var(--shadow);
  transform-style: preserve-3d;
  transition: transform 0.22s ease, box-shadow 0.22s ease, opacity 0.65s ease;
}
.l3d-prop-card:hover { box-shadow: var(--shadow-lg); }

/* Multi-Depth DOM Parallax Layers */
.l3d-parallax-wrap {
  will-change: transform;
  transform: translate3d(0, 0, 0);
}
.l3d-parallax-band {
  position: relative;
  z-index: 4;
  margin-top: -110px;
  overflow: hidden;
  padding: 118px 0 64px;
  background: linear-gradient(180deg, rgba(237, 246, 251, 0) 0%, rgba(255, 252, 246, 0.94) 24%, var(--bg) 100%);
  border-bottom: 1px solid var(--border);
}
[data-theme="dark"] .l3d-parallax-band {
  background: linear-gradient(180deg, rgba(22, 41, 37, 0) 0%, rgba(16, 28, 23, 0.94) 24%, var(--bg) 100%);
}
.l3d-p-bg-cloud {
  position: absolute;
  border-radius: 999px;
  background: radial-gradient(circle at 40% 35%, rgba(255,255,255,0.92), rgba(255,255,255,0.18));
  filter: blur(2px);
  pointer-events: none;
  z-index: 0;
}
[data-theme="dark"] .l3d-p-bg-cloud {
  background: radial-gradient(circle at 40% 35%, rgba(124,196,160,0.16), rgba(124,196,160,0.02));
}
.l3d-p-hills {
  position: absolute;
  left: -5%;
  right: -5%;
  bottom: -18px;
  height: 150px;
  background:
    radial-gradient(ellipse 38% 95% at 18% 100%, rgba(33, 78, 61, 0.14) 68%, transparent 70%),
    radial-gradient(ellipse 46% 110% at 54% 100%, rgba(33, 78, 61, 0.19) 68%, transparent 70%),
    radial-gradient(ellipse 36% 90% at 86% 100%, rgba(240, 106, 78, 0.13) 68%, transparent 70%);
  pointer-events: none;
  z-index: 0;
}
.l3d-p-grid {
  position: relative;
  z-index: 2;
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 22px;
}
.l3d-p-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 20px;
  padding: 22px;
  box-shadow: var(--shadow);
  position: relative;
}
.l3d-p-card-icon {
  width: 46px;
  height: 46px;
  border-radius: 14px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 1.15rem;
  margin-bottom: 12px;
}
@media (max-width: 900px) {
  .l3d-p-grid { grid-template-columns: 1fr; }
}
@media (prefers-reduced-motion: reduce) {
  .l3d-parallax-wrap { transform: none !important; }
}
.l3d-prop-img-wrap {
  position: relative;
  height: 185px;
  overflow: hidden;
}
.l3d-prop-img-wrap img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.4s ease;
}
.l3d-prop-card:hover .l3d-prop-img-wrap img { transform: scale(1.07); }

.l3d-est-card {
  background: linear-gradient(135deg, var(--primary-dark), #214E3D);
  color: #fff;
  border-radius: 22px;
  padding: 28px;
  box-shadow: var(--shadow-lg);
  transform-style: preserve-3d;
  transition: transform 0.22s ease, opacity 0.7s ease;
}
</style>

<div class="l3d-progress-bar" id="l3dProgress"></div>

<!-- FULL-STAGE FLOATING KERALA ISLAND 3D DIORAMA -->
<section class="l3d-scroll-track" id="l3dTrack">
  <div class="l3d-sticky-stage" id="l3dStickyStage">
    <div class="l3d-fullscreen-canvas" id="l3dCanvasBox">
      <div class="l3d-tilt-shift"></div>
      <div class="l3d-dim" id="l3dDim"></div>

      <!-- Left Narrative Card -->
      <div class="l3d-hud-left l3d-parallax-wrap" data-hud-parallax="0.8">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
          <span class="badge badge-success" id="storyBadge"><i class="fas fa-shield-alt"></i> Smart Home • Kerala</span>
          <span class="badge badge-info" id="storyPct">0%</span>
        </div>
        <h1 id="storyTitle">Verified Rentals &amp; Homes Across <span style="color:var(--coral);">Kerala</span></h1>
        <p id="storyDesc">
          Discover KSEB &amp; KYC-verified houses, flats, and villas for rent or sale with transparent owner-direct listings.
        </p>

        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
          <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-primary btn-sm"><i class="fas fa-rocket"></i> Get Started</a>
          <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-outline btn-sm"><i class="fas fa-sign-in-alt"></i> Sign In</a>
          <button type="button" id="playWalkBtn" class="btn btn-forest btn-sm"><i class="fas fa-play"></i> Auto-Walk</button>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- REAL WEBSITE STRICTLY INSIDE THE ZOOMING 3D PHONE SCREEN -->
<div class="l3d-website-anchor" id="l3dWebsiteAnchor">
<div class="l3d-website-stage" id="l3dWebsiteStage">
<div class="l3d-website-inner" id="l3dWebsiteInner">
<!-- PLATFORM OVERVIEW: BRIEF OF FUNCTIONS & FEATURES -->
<section class="l3d-parallax-band" id="l3dParallaxBand" style="margin-top:0;padding:74px 0 56px;background:var(--bg);">
  <!-- Background Slow Parallax Clouds & Kerala Hills -->
  <div class="l3d-p-bg-cloud l3d-parallax-wrap" data-parallax="-0.22" style="width:260px;height:78px;top:14px;left:4%;"></div>
  <div class="l3d-p-bg-cloud l3d-parallax-wrap" data-parallax="-0.16" style="width:320px;height:90px;top:38px;right:6%;"></div>
  <div class="l3d-p-bg-cloud l3d-parallax-wrap" data-parallax="0.18" style="width:190px;height:62px;bottom:24px;left:42%;"></div>
  <div class="l3d-p-hills l3d-parallax-wrap" data-parallax="-0.10"></div>

  <div class="container" style="position:relative;z-index:2;">
    <div class="l3d-parallax-wrap anim-3d-rise" data-parallax="-0.06" style="text-align:center;max-width:680px;margin:0 auto 30px;">
      <span class="badge badge-coral" style="margin-bottom:8px;">Platform Overview</span>
      <h2 style="margin:0 0 8px;">What You Can Do on Smart Home</h2>
      <p style="margin:0;color:var(--text-muted);font-size:0.94rem;">
        A trusted rental &amp; property ecosystem across all 14 Kerala districts for tenants, buyers, owners, and local service providers.
      </p>
    </div>

    <div class="l3d-features-grid">
      <div class="l3d-parallax-wrap" data-parallax="0.10">
        <div class="l3d-p-card anim-3d-rise" style="height:100%;">
          <div class="l3d-p-card-icon" style="background:rgba(33,78,61,0.12);color:var(--primary);"><i class="fas fa-shield-alt"></i></div>
          <h3 style="margin:0 0 6px;font-size:1rem;">KSEB &amp; KYC Verified</h3>
          <p style="margin:0;color:var(--text-muted);font-size:0.85rem;">13-digit KSEB consumer protection and owner KYC verification prevent duplicate or fake listings.</p>
        </div>
      </div>

      <div class="l3d-parallax-wrap" data-parallax="-0.06">
        <div class="l3d-p-card anim-3d-rise" style="height:100%;transition-delay:60ms;">
          <div class="l3d-p-card-icon" style="background:rgba(240,106,78,0.14);color:var(--coral);"><i class="fas fa-calendar-check"></i></div>
          <h3 style="margin:0 0 6px;font-size:1rem;">Rent, Buy &amp; Visit</h3>
          <p style="margin:0;color:var(--text-muted);font-size:0.85rem;">Search <?= (int)$stats['rent_props'] ?> rental homes and <?= (int)$stats['sale_props'] ?> sale properties, compare specs, and book scheduled visits.</p>
        </div>
      </div>

      <div class="l3d-parallax-wrap" data-parallax="0.10">
        <div class="l3d-p-card anim-3d-rise" style="height:100%;transition-delay:120ms;">
          <div class="l3d-p-card-icon" style="background:rgba(13,148,136,0.14);color:var(--teal);"><i class="fas fa-file-signature"></i></div>
          <h3 style="margin:0 0 6px;font-size:1rem;">E-Sign &amp; Rent Receipts</h3>
          <p style="margin:0;color:var(--text-muted);font-size:0.85rem;">Digital lease signing, encrypted KYC vault, monthly rent payments, HRA receipts, and police forms.</p>
        </div>
      </div>

      <div class="l3d-parallax-wrap" data-parallax="-0.06">
        <div class="l3d-p-card anim-3d-rise" style="height:100%;transition-delay:180ms;">
          <div class="l3d-p-card-icon" style="background:rgba(245,158,11,0.15);color:#d97706;"><i class="fas fa-brain"></i></div>
          <h3 style="margin:0 0 6px;font-size:1rem;">AI Pricing &amp; Trades</h3>
          <p style="margin:0;color:var(--text-muted);font-size:0.85rem;">25k-dataset ML rent &amp; hazard evaluation plus verified plumbers, electricians, and maintenance tracking.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- AVAILABLE PROPERTIES WITH SEARCH & LOCATION / NAME FILTER -->
<section class="container" style="margin-top:48px;" id="l3dListings">
  <div class="anim-3d-rise" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
    <div>
      <span style="font-size:0.78rem;font-weight:800;color:var(--coral);text-transform:uppercase;letter-spacing:0.06em;">Available Listings</span>
      <h2 style="margin:2px 0 0;">Explore Available Properties (<?= (int)$stats['total_props'] ?>)</h2>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <button type="button" class="btn <?= $qListing === '' ? 'btn-primary' : 'btn-outline' ?> btn-sm l3d-filter-btn" data-filter="all">All (<?= count($featured) ?>)</button>
      <button type="button" class="btn <?= $qListing === 'rent' ? 'btn-primary' : 'btn-outline' ?> btn-sm l3d-filter-btn" data-filter="rent">For Rent (<?= (int)$stats['rent_props'] ?>)</button>
      <button type="button" class="btn <?= $qListing === 'sale' ? 'btn-primary' : 'btn-outline' ?> btn-sm l3d-filter-btn" data-filter="sale">For Sale (<?= (int)$stats['sale_props'] ?>)</button>
    </div>
  </div>

  <!-- Search by Property Name & Filter by Location -->
  <div class="l3d-search-card anim-3d-rise">
    <div class="l3d-search-grid">
      <div style="position:relative;">
        <i class="fas fa-search" style="position:absolute;left:13px;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:0.85rem;"></i>
        <input type="text" id="l3dSearchInput" class="form-control" style="padding-left:36px;" placeholder="Search by property name, locality, or type..." value="<?= e($qSearch) ?>">
      </div>
      <div>
        <select id="l3dDistrictFilter" class="form-control">
          <option value="">All Locations (Kerala Districts)</option>
          <?php foreach (KERALA_DISTRICTS as $d): ?>
            <option value="<?= e(strtolower($d)) ?>" <?= strtolower($qDistrict) === strtolower($d) ? 'selected' : '' ?>><?= e($d) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="l3d-search-actions" style="display:flex;gap:8px;align-items:center;">
        <button type="button" id="l3dResetFilters" class="btn btn-outline btn-sm"><i class="fas fa-undo"></i> Reset</button>
        <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-primary btn-sm">Get Started</a>
      </div>
    </div>
    <div id="l3dMatchCount" style="margin-top:10px;font-size:0.82rem;color:var(--text-muted);font-weight:600;">
      Showing <?= count($featured) ?> available properties
    </div>
  </div>

  <?php if (!$featured): ?>
    <div class="card anim-3d-rise">
      <p style="color:var(--text-muted);margin:0;">No approved properties are currently listed. <a href="<?= BASE_URL ?>/auth/register.php">Get started</a> to create an owner account and list a property.</p>
    </div>
  <?php else: ?>
    <div class="grid grid-4" id="l3dCardGrid">
      <?php foreach ($featured as $idx => $prop):
        $lType = ($prop['listing_type'] ?? 'rent') === 'sale' ? 'sale' : 'rent';
        $colParity = $idx % 4;
        $pSpeed = ($colParity === 0 || $colParity === 3) ? '0.09' : '-0.07';
        $searchBlob = strtolower(trim(($prop['title'] ?? '') . ' ' . ($prop['locality'] ?? '') . ' ' . ($prop['district'] ?? '') . ' ' . ($prop['property_type'] ?? '')));
      ?>
        <div class="l3d-parallax-wrap l3d-prop-item"
             data-parallax="<?= $pSpeed ?>"
             data-parallax-desktop="1"
             data-listing="<?= e($lType) ?>"
             data-district="<?= e(strtolower($prop['district'] ?? '')) ?>"
             data-search="<?= e($searchBlob) ?>">
        <article class="l3d-prop-card anim-3d-rise" style="transition-delay:<?= min(240, ($idx % 4) * 60) ?>ms;">
          <div class="l3d-prop-img-wrap">
            <img src="<?= e(property_image_url($prop['primary_image'])) ?>" alt="<?= e($prop['title']) ?>" loading="lazy">
            <span class="badge badge-<?= $lType === 'sale' ? 'coral' : 'success' ?>" style="position:absolute;top:10px;left:10px;">
              <?= $lType === 'sale' ? 'For Sale' : 'For Rent' ?>
            </span>
            <?php if (!empty($prop['is_verified_owner'])): ?>
              <span class="badge badge-info" style="position:absolute;top:10px;right:10px;">Verified</span>
            <?php endif; ?>
          </div>
          <div style="padding:14px 16px;">
            <div style="font-weight:800;font-size:1.1rem;color:var(--primary);">
              <?= format_inr($prop['monthly_rent']) ?><span style="font-size:0.78rem;font-weight:500;color:var(--text-muted);"><?= $lType === 'sale' ? ' (Asking)' : '/mo' ?></span>
            </div>
            <h3 style="margin:4px 0;font-size:0.98rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
              <a href="<?= BASE_URL ?>/public/property_details.php?id=<?= (int)$prop['id'] ?>"><?= e($prop['title']) ?></a>
            </h3>
            <div style="font-size:0.82rem;color:var(--text-muted);margin-bottom:10px;">
              <i class="fas fa-map-marker-alt" style="color:var(--coral);"></i> <?= e($prop['locality']) ?>, <?= e($prop['district']) ?> &bull; <?= (int)$prop['bedrooms'] ?> BHK &bull; <?= (int)$prop['built_up_area'] ?> sqft
            </div>
            <a href="<?= BASE_URL ?>/public/property_details.php?id=<?= (int)$prop['id'] ?>" class="btn btn-outline btn-sm" style="width:100%;">
              View Details &rarr;
            </a>
          </div>
        </article>
        </div>
      <?php endforeach; ?>
    </div>
    <div id="l3dNoResults" class="card" style="display:none;text-align:center;margin-top:14px;">
      <p style="margin:0 0 10px;color:var(--text-muted);">No available properties match that name or location filter.</p>
      <button type="button" id="l3dClearEmpty" class="btn btn-outline btn-sm">Clear Search &amp; Filters</button>
    </div>
  <?php endif; ?>
</section>

<!-- PRE-LOGIN GET STARTED CTA -->
<section class="container" style="margin-top:46px;margin-bottom:58px;">
  <div class="l3d-cta-card anim-3d-rise">
    <div style="max-width:600px;">
      <span class="badge" style="background:rgba(255,255,255,0.16);color:#fff;margin-bottom:8px;">Ready to Begin?</span>
      <h2 style="margin:0 0 6px;color:#fff;">Get Started with Smart Home Today</h2>
      <p style="margin:0;color:#D5E2DB;font-size:0.92rem;">
        Create a free account to schedule property visits, sign digital agreements, or list your Kerala property with KSEB verification.
      </p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-primary"><i class="fas fa-user-plus"></i> Get Started Free</a>
      <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-outline" style="background:rgba(255,255,255,0.12);color:#fff !important;border-color:rgba(255,255,255,0.34);">Sign In</a>
    </div>
  </div>
</section>
</div>
</div>
</div>

<script type="module">
import * as THREE from 'https://cdn.jsdelivr.net/npm/three@0.160.0/+esm';

const box = document.getElementById('l3dCanvasBox');
const track = document.getElementById('l3dTrack');
const progressBar = document.getElementById('l3dProgress');
const storyTitle = document.getElementById('storyTitle');
const storyDesc = document.getElementById('storyDesc');
const storyBadge = document.getElementById('storyBadge');
const storyPct = document.getElementById('storyPct');
const playWalkBtn = document.getElementById('playWalkBtn');

const isDark = () => document.documentElement.getAttribute('data-theme') === 'dark';

// --- THREE.JS CLAY-DIORAMA FLOATING KERALA ISLAND (RIGHT-SIDE FRAMED) ---
const scene = new THREE.Scene();
scene.fog = new THREE.FogExp2(isDark() ? 0x112530 : 0xd3eaf7, 0.0055);

const camera = new THREE.PerspectiveCamera(34, box.clientWidth / box.clientHeight, 0.008, 180);
camera.position.set(-3.4, 4.6, 14.8);

const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
renderer.shadowMap.enabled = true;
renderer.shadowMap.type = THREE.PCFSoftShadowMap;
renderer.toneMapping = THREE.ACESFilmicToneMapping;
renderer.toneMappingExposure = 1.12;
box.prepend(renderer.domElement);

let lastOffsetFrac = -99;
let lastFovDeg = 34;
function setCameraFraming(offsetFrac = 0.14, fovDeg = 34) {
  const w = box.clientWidth || 1;
  const h = box.clientHeight || 1;
  const targetOffset = w >= 992 ? offsetFrac : 0;
  if (Math.abs(targetOffset - lastOffsetFrac) < 0.0008 && Math.abs(fovDeg - lastFovDeg) < 0.05) return;
  lastOffsetFrac = targetOffset;
  lastFovDeg = fovDeg;
  camera.fov = fovDeg;
  camera.aspect = w / h;
  if (targetOffset > 0.001) {
    camera.setViewOffset(w, h, -Math.round(w * targetOffset), 0, w, h);
  } else {
    camera.clearViewOffset();
  }
  camera.updateProjectionMatrix();
}
function handleResize() {
  const w = box.clientWidth || 1;
  const h = box.clientHeight || 1;
  lastOffsetFrac = -99;
  renderer.setSize(w, h);
  setCameraFraming(0.14, lastFovDeg);
}
handleResize();

// Soft Pixar-Style Daylight & Rim Fill
const hemiLight = new THREE.HemisphereLight(0xeef8ff, 0x8a6445, 1.15);
scene.add(hemiLight);

const sunLight = new THREE.DirectionalLight(0xfff1d6, 2.2);
sunLight.position.set(12, 18, 14);
sunLight.castShadow = true;
sunLight.shadow.mapSize.set(2048, 2048);
sunLight.shadow.camera.near = 2;
sunLight.shadow.camera.far = 55;
const sd = 12;
sunLight.shadow.camera.left = -sd;
sunLight.shadow.camera.right = sd;
sunLight.shadow.camera.top = sd;
sunLight.shadow.camera.bottom = -sd;
sunLight.shadow.bias = -0.0004;
scene.add(sunLight);

const fillLight = new THREE.DirectionalLight(0xbbe6ff, 0.72);
fillLight.position.set(-14, 7, 8);
scene.add(fillLight);

// Procedural Claymation Canvas Textures (Roof Tiles, Meadow Grass, Earth Cliff, Teak Wood, Stones)
function makeCanvasTex(size, drawFn, repeatX = 1, repeatY = 1) {
  const c = document.createElement('canvas');
  c.width = c.height = size;
  drawFn(c.getContext('2d'), size);
  const tex = new THREE.CanvasTexture(c);
  tex.wrapS = tex.wrapT = THREE.RepeatWrapping;
  tex.repeat.set(repeatX, repeatY);
  tex.colorSpace = THREE.SRGBColorSpace;
  return tex;
}

const tileMapTex = makeCanvasTex(256, (ctx, s) => {
  ctx.fillStyle = '#c45434';
  ctx.fillRect(0, 0, s, s);
  const cols = 12, rows = 10, cw = s / cols, rh = s / rows;
  for (let r = 0; r < rows; r++) {
    for (let c = 0; c < cols; c++) {
      const x = c * cw + (r % 2 ? 0 : 0);
      const y = r * rh;
      const g = ctx.createLinearGradient(x, y, x + cw, y + rh);
      g.addColorStop(0, '#df744f');
      g.addColorStop(0.55, '#c45232');
      g.addColorStop(1, '#8f331b');
      ctx.fillStyle = g;
      ctx.beginPath();
      ctx.roundRect(x + 1, y + 1, cw - 2, rh - 1.5, [2, 2, 7, 7]);
      ctx.fill();
      ctx.strokeStyle = 'rgba(72, 20, 10, 0.35)';
      ctx.lineWidth = 1.2;
      ctx.stroke();
    }
  }
}, 2.4, 2.0);

const grassTex = makeCanvasTex(256, (ctx, s) => {
  ctx.fillStyle = '#73a53e';
  ctx.fillRect(0, 0, s, s);
  const shades = ['#629231', '#82b649', '#8dc354', '#58852b'];
  for (let i = 0; i < 1600; i++) {
    ctx.fillStyle = shades[i % shades.length];
    ctx.fillRect((i * 73) % s, (i * 137) % s, 3, 5);
  }
}, 3, 3);

const rockTex = makeCanvasTex(256, (ctx, s) => {
  ctx.fillStyle = '#744c33';
  ctx.fillRect(0, 0, s, s);
  const tones = ['#5a3924', '#865b40', '#6a442c', '#986c4d'];
  for (let i = 0; i < 420; i++) {
    ctx.fillStyle = tones[i % tones.length];
    ctx.beginPath();
    ctx.arc((i * 61) % s, (i * 97) % s, 5 + (i % 10), 0, Math.PI * 2);
    ctx.fill();
  }
}, 2, 2);

const stoneTex = makeCanvasTex(128, (ctx, s) => {
  ctx.fillStyle = '#c2b9ab';
  ctx.fillRect(0, 0, s, s);
  for (let i = 0; i < 220; i++) {
    ctx.fillStyle = i % 2 ? 'rgba(255,255,255,0.14)' : 'rgba(70,60,50,0.12)';
    ctx.fillRect((i * 41) % s, (i * 53) % s, 3, 3);
  }
}, 1, 1);

// Tactile Clay Materials
const clayMat = (color, roughness = 0.82) => new THREE.MeshStandardMaterial({ color, roughness, metalness: 0.02 });
const grassMat = new THREE.MeshStandardMaterial({ map: grassTex, roughness: 0.9, metalness: 0.01 });
const soilMat = clayMat(0x8c603d, 0.92);
const stoneMat = new THREE.MeshStandardMaterial({ map: stoneTex, roughness: 0.85, metalness: 0.02 });
const rockDarkMat = new THREE.MeshStandardMaterial({ map: rockTex, bumpMap: rockTex, bumpScale: 0.08, roughness: 0.92 });
const wallCreamMat = clayMat(0xf5ead5, 0.8);
const terracottaMat = new THREE.MeshStandardMaterial({ map: tileMapTex, bumpMap: tileMapTex, bumpScale: 0.055, roughness: 0.68, metalness: 0.03 });
const terracottaSolidMat = clayMat(0xc55434, 0.72);
const teakWoodMat = clayMat(0x6e4123, 0.72);
const rootMat = clayMat(0x523421, 0.9);
const palmTrunkMat = clayMat(0x7c583c, 0.88);
const palmLeafMat = clayMat(0x4b9441, 0.74);
const shrubMat = clayMat(0x4d923d, 0.86);
const potMat = clayMat(0xb95333, 0.75);
const waterMat = new THREE.MeshPhysicalMaterial({
  color: 0x7dd3fc, roughness: 0.14, metalness: 0.05, transparent: true, opacity: 0.86
});
const winGlowMat = new THREE.MeshStandardMaterial({
  color: 0xffe6a3, emissive: 0xffa838, emissiveIntensity: 0.75, roughness: 0.35
});

// Master Floating Island Group (gently hovers in the sky on right side)
const islandGroup = new THREE.Group();
scene.add(islandGroup);

// 1. Lush Grass Meadow Top + Irregular Sculpted Cliff Underside + Hanging Roots
const grassTop = new THREE.Mesh(new THREE.CylinderGeometry(6.45, 6.25, 0.65, 36), grassMat);
grassTop.position.y = -0.3;
grassTop.receiveShadow = true;
islandGroup.add(grassTop);

// Overhanging grass tufts around the edge for organic clay silhouette
for (let i = 0; i < 24; i++) {
  const a = (i / 24) * Math.PI * 2;
  const r = 6.05 + (i % 3) * 0.22;
  const tuft = new THREE.Mesh(new THREE.SphereGeometry(0.58 + (i % 2) * 0.2, 10, 8), grassMat);
  tuft.scale.set(1.25, 0.55, 1.15);
  tuft.position.set(Math.cos(a) * r, -0.22, Math.sin(a) * r);
  tuft.receiveShadow = true;
  islandGroup.add(tuft);
}

const rockCore = new THREE.Mesh(new THREE.ConeGeometry(5.6, 4.9, 12), rockDarkMat);
rockCore.rotation.x = Math.PI;
rockCore.position.y = -3.0;
rockCore.castShadow = true;
islandGroup.add(rockCore);

// Chunky Layered Clay Cliff Boulders forming jagged underside
const cliffCrags = [
  [-4.4, -1.35, 2.2, 1.35], [-2.8, -2.0, 3.8, 1.55], [0.4, -2.2, 4.3, 1.6],
  [3.4, -1.8, 3.1, 1.5], [4.9, -1.25, 0.7, 1.35], [4.1, -1.65, -2.4, 1.4],
  [1.2, -2.1, -4.1, 1.55], [-2.5, -1.9, -3.7, 1.5], [-4.9, -1.2, -0.7, 1.3],
  [-1.9, -3.5, 1.6, 1.5], [1.8, -3.4, 1.5, 1.55], [0.0, -4.6, -0.4, 1.45],
  [-2.6, -2.9, -1.2, 1.35], [2.9, -2.8, -1.3, 1.3], [0.2, -5.5, 0.2, 1.0]
];
cliffCrags.forEach(([bx, by, bz, bs], idx) => {
  const b = new THREE.Mesh(new THREE.DodecahedronGeometry(bs, 1), rockDarkMat);
  b.position.set(bx, by, bz);
  b.scale.set(1.05, 1.25 + (idx % 3) * 0.14, 0.98);
  b.rotation.set(idx * 0.4, idx * 0.9, idx * 0.3);
  islandGroup.add(b);
});

// Hanging Gnarled Clay Roots Beneath Cliff Underside (matching reference image)
function createHangingRoot(x, y, z, len, bend) {
  const rg = new THREE.Group();
  rg.position.set(x, y, z);
  const seg1 = new THREE.Mesh(new THREE.CylinderGeometry(0.065, 0.032, len, 6), rootMat);
  seg1.position.y = -len * 0.5;
  seg1.rotation.z = bend;
  rg.add(seg1);
  const twig = new THREE.Mesh(new THREE.CylinderGeometry(0.03, 0.01, len * 0.65, 5), rootMat);
  twig.position.set(bend * 0.35, -len * 0.78, 0.04);
  twig.rotation.z = -bend * 1.4;
  rg.add(twig);
  islandGroup.add(rg);
}
[
  [-4.6, -1.7, 1.6, 1.5, 0.18], [-3.8, -2.4, 2.8, 1.7, -0.14], [-1.3, -3.7, 2.6, 1.4, 0.2],
  [2.5, -2.8, 2.9, 1.6, -0.18], [4.3, -2.0, 1.4, 1.8, 0.15], [3.5, -2.4, -1.8, 1.5, -0.12],
  [0.2, -5.2, 0.4, 1.4, 0.1], [-2.8, -2.8, -2.4, 1.6, 0.16], [5.1, -1.6, -0.5, 1.35, -0.2]
].forEach(args => createHangingRoot(...args));

// 2. Two-Story Kerala House Positioned at 3/4 Angle (matching reference layout)
const houseYaw = -0.46;
const housePos = new THREE.Vector3(0.55, 0.0, -0.65);
const houseGroup = new THREE.Group();
houseGroup.position.copy(housePos);
houseGroup.rotation.y = houseYaw;
islandGroup.add(houseGroup);

const houseToIsland = (x, y, z) =>
  new THREE.Vector3(x, y, z).applyAxisAngle(new THREE.Vector3(0, 1, 0), houseYaw).add(housePos);

// Stone Plinth & 3 Front Grey Stone Porch Steps
const plinth = new THREE.Mesh(new THREE.BoxGeometry(5.1, 0.48, 4.35), stoneMat);
plinth.position.set(0, 0.24, 0.25);
plinth.castShadow = true;
plinth.receiveShadow = true;
houseGroup.add(plinth);

for (let s = 0; s < 3; s++) {
  const step = new THREE.Mesh(new THREE.BoxGeometry(1.38 + (2 - s) * 0.06, 0.15, 0.34), stoneMat);
  step.position.set(0, 0.08 + s * 0.15, 2.65 - s * 0.26);
  step.castShadow = true;
  step.receiveShadow = true;
  houseGroup.add(step);
}

// Ground Floor Hollow Walls + Full Furnished Kerala Living Interior
const interiorWallMat = clayMat(0xfdf5e6, 0.82);
const woodFloorMat = clayMat(0x8b5630, 0.58);
const wallHeight = 1.82;
const wallY = 0.48 + wallHeight / 2;

const roomFloor = new THREE.Mesh(new THREE.BoxGeometry(4.42, 0.04, 2.94), woodFloorMat);
roomFloor.position.set(0, 0.495, -0.22);
roomFloor.receiveShadow = true;
houseGroup.add(roomFloor);

const roomCeiling = new THREE.Mesh(new THREE.BoxGeometry(4.48, 0.1, 2.98), interiorWallMat);
roomCeiling.position.set(0, 2.34, -0.22);
houseGroup.add(roomCeiling);

const backWallL = new THREE.Mesh(new THREE.BoxGeometry(1.75, wallHeight, 0.14), wallCreamMat);
backWallL.position.set(-1.38, wallY, -1.68);
backWallL.castShadow = true;
backWallL.receiveShadow = true;
const backWallR = new THREE.Mesh(new THREE.BoxGeometry(1.75, wallHeight, 0.14), wallCreamMat);
backWallR.position.set(1.38, wallY, -1.68);
backWallR.castShadow = true;
backWallR.receiveShadow = true;
const backWallMidLow = new THREE.Mesh(new THREE.BoxGeometry(1.1, 0.65, 0.14), wallCreamMat);
backWallMidLow.position.set(0, 0.8, -1.68);
const backWallMidTop = new THREE.Mesh(new THREE.BoxGeometry(1.1, 0.45, 0.14), wallCreamMat);
backWallMidTop.position.set(0, 2.08, -1.68);
const backSunWindow = new THREE.Mesh(
  new THREE.PlaneGeometry(1.05, 0.78),
  new THREE.MeshBasicMaterial({ color: 0xfff5d6, transparent: true, opacity: 0.72, side: THREE.DoubleSide })
);
backSunWindow.position.set(0, 1.48, -1.68);
houseGroup.add(backWallL, backWallR, backWallMidLow, backWallMidTop, backSunWindow);

const leftWall = new THREE.Mesh(new THREE.BoxGeometry(0.14, wallHeight, 3.04), wallCreamMat);
leftWall.position.set(-2.22, wallY, -0.22);
leftWall.castShadow = true;
leftWall.receiveShadow = true;
houseGroup.add(leftWall);

const rightWallF = new THREE.Mesh(new THREE.BoxGeometry(0.14, wallHeight, 1.15), wallCreamMat);
rightWallF.position.set(2.22, wallY, 0.72);
rightWallF.castShadow = true;
const rightWallB = new THREE.Mesh(new THREE.BoxGeometry(0.14, wallHeight, 1.15), wallCreamMat);
rightWallB.position.set(2.22, wallY, -1.16);
rightWallB.castShadow = true;
const rightWallLow = new THREE.Mesh(new THREE.BoxGeometry(0.14, 0.52, 0.9), wallCreamMat);
rightWallLow.position.set(2.22, 0.74, -0.22);
const rightWallTop = new THREE.Mesh(new THREE.BoxGeometry(0.14, 0.42, 0.9), wallCreamMat);
rightWallTop.position.set(2.22, 2.09, -0.22);
houseGroup.add(rightWallF, rightWallB, rightWallLow, rightWallTop);

const frontWallL = new THREE.Mesh(new THREE.BoxGeometry(1.86, wallHeight, 0.14), wallCreamMat);
frontWallL.position.set(-1.36, wallY, 1.24);
frontWallL.castShadow = true;
frontWallL.receiveShadow = true;
const frontWallR = new THREE.Mesh(new THREE.BoxGeometry(1.86, wallHeight, 0.14), wallCreamMat);
frontWallR.position.set(1.36, wallY, 1.24);
frontWallR.castShadow = true;
frontWallR.receiveShadow = true;
const frontHeader = new THREE.Mesh(new THREE.BoxGeometry(0.92, 0.48, 0.14), wallCreamMat);
frontHeader.position.set(0, 2.06, 1.24);
houseGroup.add(frontWallL, frontWallR, frontHeader);

// Detailed Furnished 3D Kerala Living Room Interior
const interiorGroup = new THREE.Group();
houseGroup.add(interiorGroup);

const interiorLight = new THREE.PointLight(0xffcf88, 2.6, 8.5);
interiorLight.position.set(0, 1.95, -0.35);
interiorGroup.add(interiorLight);

const rugOuter = new THREE.Mesh(new THREE.BoxGeometry(1.95, 0.018, 1.35), clayMat(0xc55434, 0.92));
rugOuter.position.set(-0.08, 0.52, -0.35);
const rugInner = new THREE.Mesh(new THREE.BoxGeometry(1.65, 0.02, 1.05), clayMat(0xf4ead2, 0.94));
rugInner.position.set(-0.08, 0.523, -0.35);
interiorGroup.add(rugOuter, rugInner);

const sofaBase = new THREE.Mesh(new THREE.BoxGeometry(1.48, 0.24, 0.62), teakWoodMat);
sofaBase.position.set(-0.95, 0.64, -1.25);
const sofaBack = new THREE.Mesh(new THREE.BoxGeometry(1.48, 0.48, 0.14), clayMat(0xebe0ca, 0.85));
sofaBack.position.set(-0.95, 0.92, -1.48);
const sofaSeat = new THREE.Mesh(new THREE.BoxGeometry(1.36, 0.14, 0.52), clayMat(0xfaf3e3, 0.88));
sofaSeat.position.set(-0.95, 0.78, -1.23);
const pillowL = new THREE.Mesh(new THREE.BoxGeometry(0.24, 0.22, 0.12), clayMat(0xf06a4e, 0.8));
pillowL.position.set(-1.38, 0.92, -1.33);
pillowL.rotation.z = 0.18;
const pillowR = new THREE.Mesh(new THREE.BoxGeometry(0.24, 0.22, 0.12), clayMat(0x217a4b, 0.8));
pillowR.position.set(-0.52, 0.92, -1.33);
pillowR.rotation.z = -0.18;
interiorGroup.add(sofaBase, sofaBack, sofaSeat, pillowL, pillowR);

const cTableTop = new THREE.Mesh(new THREE.BoxGeometry(0.84, 0.06, 0.52), teakWoodMat);
cTableTop.position.set(-0.35, 0.78, -0.45);
const cTableBase = new THREE.Mesh(new THREE.BoxGeometry(0.66, 0.24, 0.36), teakWoodMat);
cTableBase.position.set(-0.35, 0.64, -0.45);
const teapot = new THREE.Mesh(new THREE.SphereGeometry(0.08, 10, 10), clayMat(0xc55434, 0.4));
teapot.position.set(-0.44, 0.86, -0.44);
const teacup = new THREE.Mesh(new THREE.CylinderGeometry(0.04, 0.03, 0.06, 8), clayMat(0xffffff, 0.3));
teacup.position.set(-0.22, 0.84, -0.48);
interiorGroup.add(cTableTop, cTableBase, teapot, teacup);

for (let st = 0; st < 6; st++) {
  const stepMesh = new THREE.Mesh(new THREE.BoxGeometry(0.68, 0.14, 0.26), teakWoodMat);
  stepMesh.position.set(1.62, 0.58 + st * 0.22, 0.18 - st * 0.26);
  interiorGroup.add(stepMesh);
}

const consoleCab = new THREE.Mesh(new THREE.BoxGeometry(1.1, 0.42, 0.36), teakWoodMat);
consoleCab.position.set(0.75, 0.72, -1.42);
const wallArtFrame = new THREE.Mesh(new THREE.BoxGeometry(0.78, 0.52, 0.05), teakWoodMat);
wallArtFrame.position.set(-0.95, 1.52, -1.59);
const wallArtCanvas = new THREE.Mesh(new THREE.PlaneGeometry(0.64, 0.38), clayMat(0xf59e0b, 0.65));
wallArtCanvas.position.set(-0.95, 1.52, -1.56);
const lampCord = new THREE.Mesh(new THREE.CylinderGeometry(0.015, 0.015, 0.45, 6), teakWoodMat);
lampCord.position.set(-0.1, 2.08, -0.42);
const lampShade = new THREE.Mesh(new THREE.ConeGeometry(0.24, 0.2, 12), winGlowMat);
lampShade.position.set(-0.1, 1.85, -0.42);
interiorGroup.add(consoleCab, wallArtFrame, wallArtCanvas, lampCord, lampShade);

for (const [px, pz] of [[-1.85, 0.78], [1.72, 0.85], [-1.85, -1.25]]) {
  const iPot = new THREE.Mesh(new THREE.CylinderGeometry(0.16, 0.11, 0.26, 8), potMat);
  iPot.position.set(px, 0.64, pz);
  const iLeaf = new THREE.Mesh(new THREE.SphereGeometry(0.22, 8, 8), shrubMat);
  iLeaf.position.set(px, 0.88, pz);
  interiorGroup.add(iPot, iLeaf);
}

for (const px of [-2.35, -0.82, 0.82, 2.35]) {
  const p = new THREE.Mesh(new THREE.BoxGeometry(0.14, 1.56, 0.14), teakWoodMat);
  p.position.set(px, 1.26, 2.22);
  p.castShadow = true;
  houseGroup.add(p);
}
const sidePillarL = new THREE.Mesh(new THREE.BoxGeometry(0.14, 1.56, 0.14), teakWoodMat);
sidePillarL.position.set(-2.35, 1.26, 1.25);
houseGroup.add(sidePillarL);

function addRailing(x1, z1, x2, z2, yBase = 0.48) {
  const dx = x2 - x1, dz = z2 - z1;
  const len = Math.hypot(dx, dz);
  const rg = new THREE.Group();
  rg.position.set((x1 + x2) / 2, yBase, (z1 + z2) / 2);
  rg.rotation.y = -Math.atan2(dz, dx);
  const topRail = new THREE.Mesh(new THREE.BoxGeometry(len, 0.08, 0.09), teakWoodMat);
  topRail.position.y = 0.56;
  const botRail = new THREE.Mesh(new THREE.BoxGeometry(len, 0.06, 0.08), teakWoodMat);
  botRail.position.y = 0.1;
  rg.add(topRail, botRail);
  const count = Math.max(3, Math.floor(len / 0.2));
  for (let i = 1; i < count; i++) {
    const sp = new THREE.Mesh(new THREE.BoxGeometry(0.05, 0.44, 0.05), teakWoodMat);
    sp.position.set(-len / 2 + (i / count) * len, 0.33, 0);
    rg.add(sp);
  }
  houseGroup.add(rg);
}
addRailing(-2.35, 2.22, -0.82, 2.22);
addRailing(0.82, 2.22, 2.35, 2.22);
addRailing(-2.35, 1.25, -2.35, 2.22);

const chairSeat = new THREE.Mesh(new THREE.BoxGeometry(0.55, 0.34, 0.45), clayMat(0x82502f, 0.78));
chairSeat.position.set(-1.55, 0.65, 1.65);
const chairBack = new THREE.Mesh(new THREE.BoxGeometry(0.55, 0.45, 0.1), clayMat(0x82502f, 0.78));
chairBack.position.set(-1.55, 0.92, 1.46);
houseGroup.add(chairSeat, chairBack);

const verandaLight = new THREE.PointLight(0xffbe6b, 1.5, 6);
verandaLight.position.set(0, 1.8, 1.9);
houseGroup.add(verandaLight);

function addFramedWindow(x, y, z, w = 0.85, h = 0.82, rotY = 0) {
  const wg = new THREE.Group();
  wg.position.set(x, y, z);
  wg.rotation.y = rotY;
  const frame = new THREE.Mesh(new THREE.BoxGeometry(w, h, 0.1), teakWoodMat);
  const pane = new THREE.Mesh(new THREE.BoxGeometry(w * 0.78, h * 0.78, 0.12), winGlowMat);
  const mullion = new THREE.Mesh(new THREE.BoxGeometry(0.05, h * 0.8, 0.14), teakWoodMat);
  wg.add(frame, pane, mullion);
  houseGroup.add(wg);
}
addFramedWindow(-1.42, 1.38, 1.26, 0.86, 0.8);
addFramedWindow(1.42, 1.38, 1.26, 0.86, 0.8);
addFramedWindow(2.26, 1.36, -0.25, 0.85, 0.8, Math.PI / 2);

const sideAwning = new THREE.Mesh(new THREE.BoxGeometry(0.52, 0.14, 1.25), terracottaMat);
sideAwning.position.set(2.48, 1.88, -0.25);
sideAwning.rotation.z = -0.48;
sideAwning.castShadow = true;
houseGroup.add(sideAwning);

const jambL = new THREE.Mesh(new THREE.BoxGeometry(0.09, 1.34, 0.18), teakWoodMat);
jambL.position.set(-0.44, 1.16, 1.24);
const jambR = new THREE.Mesh(new THREE.BoxGeometry(0.09, 1.34, 0.18), teakWoodMat);
jambR.position.set(0.44, 1.16, 1.24);
const doorHeader = new THREE.Mesh(new THREE.BoxGeometry(0.96, 0.09, 0.18), teakWoodMat);
doorHeader.position.set(0, 1.83, 1.24);
houseGroup.add(jambL, jambR, doorHeader);

const doorPivot = new THREE.Group();
doorPivot.position.set(-0.40, 0.51, 1.22);
const doorLeaf = new THREE.Mesh(new THREE.BoxGeometry(0.79, 1.28, 0.07), clayMat(0x7c4121, 0.65));
doorLeaf.position.set(0.395, 0.64, 0);
doorLeaf.castShadow = true;
const doorKnob = new THREE.Mesh(new THREE.SphereGeometry(0.048, 10, 10), clayMat(0xfbbf24, 0.3));
doorKnob.position.set(0.71, 0.62, 0.05);
doorPivot.add(doorLeaf, doorKnob);
houseGroup.add(doorPivot);

const porchRoof = new THREE.Mesh(new THREE.BoxGeometry(5.1, 0.15, 1.85), terracottaMat);
porchRoof.position.set(0, 2.25, 1.72);
porchRoof.rotation.x = 0.42;
porchRoof.castShadow = true;
houseGroup.add(porchRoof);

const sideSkirtRoof = new THREE.Mesh(new THREE.BoxGeometry(0.55, 0.14, 3.3), terracottaMat);
sideSkirtRoof.position.set(2.42, 2.15, -0.2);
sideSkirtRoof.rotation.z = -0.44;
houseGroup.add(sideSkirtRoof);

const upperFloor = new THREE.Mesh(new THREE.BoxGeometry(3.95, 1.48, 2.75), wallCreamMat);
upperFloor.position.set(0.25, 3.22, -0.25);
upperFloor.castShadow = true;
upperFloor.receiveShadow = true;
houseGroup.add(upperFloor);

const upBalcFloor = new THREE.Mesh(new THREE.BoxGeometry(2.15, 0.12, 1.15), teakWoodMat);
upBalcFloor.position.set(-1.35, 2.55, 1.25);
houseGroup.add(upBalcFloor);
const upBalcPillar = new THREE.Mesh(new THREE.BoxGeometry(0.13, 1.38, 0.13), teakWoodMat);
upBalcPillar.position.set(-2.32, 3.24, 1.72);
houseGroup.add(upBalcPillar);
addRailing(-2.32, 1.72, -0.35, 1.72, 2.58);

const planterBox = new THREE.Mesh(new THREE.BoxGeometry(2.1, 0.34, 0.55), wallCreamMat);
planterBox.position.set(1.22, 2.75, 1.32);
houseGroup.add(planterBox);
for (let v = 0; v < 8; v++) {
  const vx = 0.35 + v * 0.25;
  const leaf = new THREE.Mesh(new THREE.SphereGeometry(0.18 + (v % 2) * 0.06, 8, 8), shrubMat);
  leaf.position.set(vx, 3.02, 1.38);
  houseGroup.add(leaf);
  if (v % 2 === 0) {
    const vine = new THREE.Mesh(new THREE.ConeGeometry(0.09, 0.42, 6), shrubMat);
    vine.rotation.x = Math.PI;
    vine.position.set(vx, 2.72, 1.6);
    houseGroup.add(vine);
  }
  if (v % 3 === 0) {
    const fl = new THREE.Mesh(new THREE.SphereGeometry(0.06, 6, 6), clayMat(0xffffff, 0.6));
    fl.position.set(vx + 0.06, 3.16, 1.44);
    houseGroup.add(fl);
  }
}

addFramedWindow(-1.15, 3.3, 1.13, 0.68, 0.68);
addFramedWindow(0.15, 3.3, 1.13, 0.68, 0.68);
addFramedWindow(2.23, 3.3, -0.25, 0.68, 0.68, Math.PI / 2);

const mainRoofSlopeF = new THREE.Mesh(new THREE.BoxGeometry(4.65, 0.16, 2.25), terracottaMat);
mainRoofSlopeF.position.set(0.22, 4.38, 0.62);
mainRoofSlopeF.rotation.x = 0.52;
mainRoofSlopeF.castShadow = true;
houseGroup.add(mainRoofSlopeF);

const mainRoofSlopeB = new THREE.Mesh(new THREE.BoxGeometry(4.65, 0.16, 2.25), terracottaMat);
mainRoofSlopeB.position.set(0.22, 4.38, -1.12);
mainRoofSlopeB.rotation.x = -0.52;
mainRoofSlopeB.castShadow = true;
houseGroup.add(mainRoofSlopeB);

const topRidgeCap = new THREE.Mesh(new THREE.CylinderGeometry(0.11, 0.11, 4.72, 8), terracottaSolidMat);
topRidgeCap.rotation.z = Math.PI / 2;
topRidgeCap.position.set(0.22, 4.94, -0.25);
houseGroup.add(topRidgeCap);

const gableRoofL = new THREE.Mesh(new THREE.BoxGeometry(1.55, 0.15, 2.15), terracottaMat);
gableRoofL.position.set(-1.9, 4.38, 0.72);
gableRoofL.rotation.z = 0.56;
gableRoofL.castShadow = true;
houseGroup.add(gableRoofL);

const gableRoofR = new THREE.Mesh(new THREE.BoxGeometry(1.55, 0.15, 2.15), terracottaMat);
gableRoofR.position.set(-0.78, 4.38, 0.72);
gableRoofR.rotation.z = -0.56;
gableRoofR.castShadow = true;
houseGroup.add(gableRoofR);

const gableShape = new THREE.Shape();
gableShape.moveTo(-1.15, 0);
gableShape.lineTo(1.15, 0);
gableShape.lineTo(0, 0.92);
gableShape.closePath();
const gableTri = new THREE.Mesh(new THREE.ExtrudeGeometry(gableShape, { depth: 0.1, bevelEnabled: false }), teakWoodMat);
gableTri.position.set(-1.34, 3.92, 1.66);
houseGroup.add(gableTri);

function addFlowerPot(x, y, z, flowerColor = 0xf43f5e) {
  const pg = new THREE.Group();
  pg.position.set(x, y, z);
  const pot = new THREE.Mesh(new THREE.CylinderGeometry(0.2, 0.13, 0.3, 10), potMat);
  pot.position.y = 0.15;
  pot.castShadow = true;
  const bush = new THREE.Mesh(new THREE.SphereGeometry(0.24, 9, 9), shrubMat);
  bush.position.y = 0.38;
  bush.scale.set(1.1, 0.95, 1.1);
  pg.add(pot, bush);
  for (let f = 0; f < 3; f++) {
    const fl = new THREE.Mesh(new THREE.SphereGeometry(0.055, 6, 6), clayMat(flowerColor, 0.6));
    fl.position.set(Math.cos(f * 2.1) * 0.16, 0.46 + (f % 2) * 0.06, Math.sin(f * 2.1) * 0.16);
    pg.add(fl);
  }
  houseGroup.add(pg);
}
addFlowerPot(-0.98, 0.0, 2.55, 0xfb7185);
addFlowerPot(0.98, 0.0, 2.55, 0xffffff);
addFlowerPot(2.25, 0.0, 2.38, 0xfbbf24);

// 3. Curved Warm Stepping-Stone Walkway Continuing Seamlessly Inside Through the Doorway
const pathCurve = new THREE.CatmullRomCurve3([
  new THREE.Vector3(-3.85, 0.06, 3.15),
  new THREE.Vector3(-2.65, 0.06, 3.45),
  new THREE.Vector3(-1.45, 0.06, 3.2),
  houseToIsland(0.0, 0.08, 2.75),
  houseToIsland(0.0, 0.36, 2.25),
  houseToIsland(0.0, 0.52, 1.80),
  houseToIsland(0.0, 0.53, 1.22),
  houseToIsland(0.0, 0.53, 0.52),
  houseToIsland(0.0, 0.53, -0.08)
]);

const entryCamCurve = new THREE.CatmullRomCurve3([
  houseToIsland(0.10, 1.56, 2.85),
  houseToIsland(0.14, 1.56, 1.48),
  houseToIsland(0.76, 1.68, 0.32),
  houseToIsland(0.58, 1.44, -0.36)
]);
const entryLookCurve = new THREE.CatmullRomCurve3([
  houseToIsland(0.0, 1.24, -0.15),
  houseToIsland(-0.04, 1.22, -0.32),
  houseToIsland(-0.10, 1.18, -0.50),
  houseToIsland(-0.16, 1.16, -0.62)
]);

for (let i = 0; i <= 14; i++) {
  const u = i / 34;
  if (u > 0.36) break;
  const pt = pathCurve.getPoint(u);
  const dirt = new THREE.Mesh(new THREE.CylinderGeometry(0.42, 0.48, 0.05, 12), soilMat);
  dirt.position.set(pt.x, 0.02, pt.z);
  dirt.receiveShadow = true;
  islandGroup.add(dirt);
  if (i % 2 === 0) {
    const stone = new THREE.Mesh(new THREE.CylinderGeometry(0.28, 0.31, 0.07, 8), stoneMat);
    stone.position.set(pt.x + (i % 4 === 0 ? 0.1 : -0.09), 0.045, pt.z + (i % 4 === 0 ? -0.06 : 0.07));
    stone.rotation.y = i * 0.55;
    stone.receiveShadow = true;
    islandGroup.add(stone);
  }
}

// 4. Front-Left Waterfall Pouring Over Rocky Edge beside Walkway
const fallParticles = [];
const wfGroup = new THREE.Group();
const wfPos = new THREE.Vector3(-1.75, 0.0, 4.95);
wfGroup.position.copy(wfPos);
wfGroup.rotation.y = -0.28;
const wfLip = new THREE.Mesh(new THREE.BoxGeometry(1.1, 0.18, 0.9), waterMat);
wfLip.position.set(0, 0.0, 0.1);
const wfFall = new THREE.Mesh(new THREE.CylinderGeometry(0.48, 0.34, 4.4, 12), waterMat);
wfFall.scale.set(1.2, 1, 0.38);
wfFall.position.set(0, -2.15, 0.58);
wfGroup.add(wfLip, wfFall);
islandGroup.add(wfGroup);

const foamMat = clayMat(0xf0f9ff, 0.35);
for (let i = 0; i < 18; i++) {
  const drop = new THREE.Mesh(new THREE.SphereGeometry(0.11 + (i % 3) * 0.05, 8, 8), foamMat);
  drop.userData = { baseX: wfPos.x, baseZ: wfPos.z, rotY: wfGroup.rotation.y, phase: i * 0.29, spreadX: ((i % 5) - 2) * 0.14 };
  islandGroup.add(drop);
  fallParticles.push(drop);
}

// 5. 3 Iconic Coconut Palms + Flowering Garden Bushes
const palmCrowns = [];
function createCoconutPalm(x, z, scale = 1, lean = 0.2) {
  const pg = new THREE.Group();
  pg.position.set(x, 0, z);
  let curY = 0;
  let curX = 0;
  for (let s = 0; s < 6; s++) {
    const seg = new THREE.Mesh(new THREE.CylinderGeometry(0.105 * scale, 0.145 * scale, 0.62 * scale, 8), palmTrunkMat);
    curY += 0.53 * scale;
    curX += lean * (s * 0.14) * scale;
    seg.position.set(curX, curY - 0.25 * scale, 0);
    seg.rotation.z = -lean * (s * 0.11);
    seg.castShadow = true;
    pg.add(seg);
  }
  const crown = new THREE.Group();
  crown.position.set(curX + 0.08 * scale, curY + 0.05 * scale, 0);
  for (let f = 0; f < 9; f++) {
    const ang = (f / 9) * Math.PI * 2;
    const frondPivot = new THREE.Group();
    frondPivot.rotation.y = ang;
    const f1 = new THREE.Mesh(new THREE.BoxGeometry(1.05 * scale, 0.06 * scale, 0.34 * scale), palmLeafMat);
    f1.position.set(0.55 * scale, 0.06 * scale, 0);
    f1.rotation.z = 0.12;
    f1.castShadow = true;
    const f2 = new THREE.Mesh(new THREE.ConeGeometry(0.24 * scale, 1.05 * scale, 4), palmLeafMat);
    f2.rotation.z = -Math.PI / 2 - 0.55;
    f2.scale.set(0.25, 1, 1);
    f2.position.set(1.38 * scale, -0.22 * scale, 0);
    f2.castShadow = true;
    frondPivot.add(f1, f2);
    crown.add(frondPivot);
  }
  for (let c = 0; c < 3; c++) {
    const nut = new THREE.Mesh(new THREE.SphereGeometry(0.13 * scale, 8, 8), clayMat(0x52341d, 0.8));
    nut.position.set(Math.cos(c * 2.1) * 0.16 * scale, -0.14 * scale, Math.sin(c * 2.1) * 0.16 * scale);
    crown.add(nut);
  }
  pg.add(crown);
  islandGroup.add(pg);
  palmCrowns.push({ group: crown, phase: x + z });
}

createCoconutPalm(-3.4, -2.5, 1.18, -0.22);
createCoconutPalm(-4.6, -0.4, 0.96, -0.24);
createCoconutPalm(4.75, -0.65, 1.22, 0.24);

[
  [-4.4, 1.2, 0.44], [-3.1, 4.1, 0.4], [-0.4, 4.4, 0.42],
  [2.5, 3.6, 0.48], [4.2, 1.8, 0.46], [3.6, -2.8, 0.5], [-1.8, -3.9, 0.5]
].forEach(([sx, sz, ss], i) => {
  const bush = new THREE.Mesh(new THREE.SphereGeometry(ss, 10, 10), shrubMat);
  bush.scale.set(1.25, 0.85, 1.1);
  bush.position.set(sx, ss * 0.45, sz);
  bush.castShadow = true;
  islandGroup.add(bush);

  for (let fl = 0; fl < 3; fl++) {
    const flower = new THREE.Mesh(new THREE.SphereGeometry(0.08, 7, 7), clayMat(i % 2 === 0 ? 0xffffff : 0xf472b6, 0.55));
    flower.position.set(sx + (fl - 1) * 0.16, ss * 0.96, sz + (fl % 2) * 0.14);
    islandGroup.add(flower);
  }
});

// 6. CHUBBY 3D CARTOON BOY HOLDING PHONE
const boyGroup = new THREE.Group();
islandGroup.add(boyGroup);

const skinMat = clayMat(0xf4c29f, 0.72);
const cheekMat = clayMat(0xf48b8b, 0.75);
const hairMat = clayMat(0x231a16, 0.82);
const jacketMat = clayMat(0xdba028, 0.72);
jacketMat.side = THREE.DoubleSide;
const jacketTrimMat = clayMat(0xb87b16, 0.76);
const shirtMat = clayMat(0xf8f3e6, 0.84);
const jeansMat = clayMat(0x23426d, 0.82);
const jeansCuffMat = clayMat(0x5b82b8, 0.84);
const beltMat = clayMat(0x52311b, 0.68);
const sneakerMat = clayMat(0xf8fafc, 0.62);
const soleMat = clayMat(0xe2e8f0, 0.75);

const boyBodyRoot = new THREE.Group();
boyGroup.add(boyBodyRoot);

const boyNeck = new THREE.Mesh(new THREE.CylinderGeometry(0.088, 0.102, 0.14, 12), skinMat);
boyNeck.position.set(0, 0.85, 0.01);
boyBodyRoot.add(boyNeck);

const shirtTorso = new THREE.Mesh(new THREE.CapsuleGeometry(0.245, 0.22, 10, 18), shirtMat);
shirtTorso.scale.set(1.06, 1.0, 0.86);
shirtTorso.position.set(0, 0.56, 0.01);
shirtTorso.castShadow = true;
boyBodyRoot.add(shirtTorso);

const shirtCollar = new THREE.Mesh(new THREE.TorusGeometry(0.115, 0.026, 8, 16), clayMat(0xede4d0, 0.85));
shirtCollar.rotation.x = Math.PI / 2;
shirtCollar.position.set(0, 0.79, 0.02);
boyBodyRoot.add(shirtCollar);

const jacketBody = new THREE.Mesh(new THREE.CylinderGeometry(0.272, 0.312, 0.46, 24, 1, false, 0.34, Math.PI * 2 - 0.68), jacketMat);
jacketBody.scale.set(1.05, 1.0, 0.92);
jacketBody.position.set(0, 0.55, -0.015);
jacketBody.rotation.y = 0;
jacketBody.castShadow = true;
boyBodyRoot.add(jacketBody);

const jacketCollar = new THREE.Mesh(new THREE.TorusGeometry(0.168, 0.044, 10, 18, Math.PI * 1.4), jacketTrimMat);
jacketCollar.rotation.x = Math.PI / 2;
jacketCollar.rotation.z = Math.PI * 0.8;
jacketCollar.position.set(0, 0.78, -0.02);
boyBodyRoot.add(jacketCollar);

for (const side of [-1, 1]) {
  const lapel = new THREE.Mesh(new THREE.BoxGeometry(0.064, 0.45, 0.048), jacketTrimMat);
  lapel.position.set(side * 0.118, 0.55, 0.245);
  lapel.rotation.y = side * -0.22;
  lapel.castShadow = true;
  const pocket = new THREE.Mesh(new THREE.BoxGeometry(0.09, 0.09, 0.03), jacketTrimMat);
  pocket.position.set(side * 0.225, 0.41, 0.16);
  pocket.rotation.y = side * 0.55;
  const shoulderBridge = new THREE.Mesh(new THREE.CapsuleGeometry(0.088, 0.16, 6, 12), jacketMat);
  shoulderBridge.rotation.z = side * (Math.PI / 2 - 0.18);
  shoulderBridge.position.set(side * 0.22, 0.755, -0.015);
  const shoulderCap = new THREE.Mesh(new THREE.SphereGeometry(0.104, 12, 12), jacketMat);
  shoulderCap.position.set(side * 0.31, 0.72, -0.01);
  boyBodyRoot.add(lapel, pocket, shoulderBridge, shoulderCap);
}

const jeansPelvis = new THREE.Mesh(new THREE.CylinderGeometry(0.258, 0.275, 0.16, 18), jeansMat);
jeansPelvis.scale.set(1.04, 1.0, 0.88);
jeansPelvis.position.set(0, 0.33, 0);
jeansPelvis.castShadow = true;
const beltBand = new THREE.Mesh(new THREE.CylinderGeometry(0.264, 0.266, 0.045, 18), beltMat);
beltBand.scale.set(1.04, 1.0, 0.88);
beltBand.position.set(0, 0.39, 0);
const beltBuckle = new THREE.Mesh(new THREE.BoxGeometry(0.068, 0.052, 0.028), clayMat(0xf59e0b, 0.35));
beltBuckle.position.set(0, 0.39, 0.235);
boyBodyRoot.add(jeansPelvis, beltBand, beltBuckle);

const boyHead = new THREE.Group();
boyHead.position.set(0, 0.98, 0.02);
boyBodyRoot.add(boyHead);

const headSphere = new THREE.Mesh(new THREE.SphereGeometry(0.28, 18, 18), skinMat);
headSphere.scale.set(1.06, 0.98, 1.02);
headSphere.castShadow = true;
boyHead.add(headSphere);

for (const side of [-1, 1]) {
  const cheek = new THREE.Mesh(new THREE.SphereGeometry(0.085, 10, 10), cheekMat);
  cheek.position.set(side * 0.16, -0.04, 0.21);
  boyHead.add(cheek);

  const eye = new THREE.Mesh(new THREE.SphereGeometry(0.036, 10, 10), clayMat(0x111827, 0.2));
  eye.position.set(side * 0.10, 0.04, 0.25);
  boyHead.add(eye);

  const glint = new THREE.Mesh(new THREE.SphereGeometry(0.013, 6, 6), clayMat(0xffffff, 0.1));
  glint.position.set(side * 0.11, 0.055, 0.28);
  boyHead.add(glint);
}
const nose = new THREE.Mesh(new THREE.SphereGeometry(0.038, 10, 10), clayMat(0xe5a47e, 0.7));
nose.position.set(0, 0.0, 0.28);
boyHead.add(nose);

const hairCrown = new THREE.Mesh(new THREE.SphereGeometry(0.29, 14, 14), hairMat);
hairCrown.position.set(0, 0.08, -0.04);
hairCrown.scale.set(1.06, 0.93, 1.03);
boyHead.add(hairCrown);
[
  [-0.14, 0.24, 0.14, 0.11], [0.02, 0.27, 0.16, 0.12], [0.16, 0.23, 0.12, 0.10],
  [-0.22, 0.14, 0.04, 0.11], [0.22, 0.14, 0.02, 0.10], [-0.08, 0.22, -0.18, 0.12],
  [0.10, 0.20, -0.18, 0.11]
].forEach(([hx, hy, hz, hr]) => {
  const curl = new THREE.Mesh(new THREE.SphereGeometry(hr, 10, 10), hairMat);
  curl.position.set(hx, hy, hz);
  boyHead.add(curl);
});

const leftArm = new THREE.Group();
leftArm.position.set(-0.33, 0.72, 0);
const lSleeve = new THREE.Mesh(new THREE.CapsuleGeometry(0.082, 0.21, 6, 12), jacketMat);
lSleeve.position.y = -0.13;
lSleeve.castShadow = true;
const lCuff = new THREE.Mesh(new THREE.CylinderGeometry(0.086, 0.086, 0.042, 12), jacketTrimMat);
lCuff.position.y = -0.235;
const lHand = new THREE.Mesh(new THREE.SphereGeometry(0.072, 10, 10), skinMat);
lHand.position.y = -0.305;
leftArm.add(lSleeve, lCuff, lHand);
boyBodyRoot.add(leftArm);

const rightArm = new THREE.Group();
rightArm.position.set(0.33, 0.72, 0);
const rSleeve = new THREE.Mesh(new THREE.CapsuleGeometry(0.082, 0.21, 6, 12), jacketMat);
rSleeve.position.y = -0.13;
rSleeve.castShadow = true;
const rCuff = new THREE.Mesh(new THREE.CylinderGeometry(0.086, 0.086, 0.042, 12), jacketTrimMat);
rCuff.position.y = -0.235;
const rHand = new THREE.Mesh(new THREE.SphereGeometry(0.072, 10, 10), skinMat);
rHand.position.y = -0.305;

// Smartphone with Live Smart Home Screen UI Texture
const phoneTexCanvas = document.createElement('canvas');
phoneTexCanvas.width = 512;
phoneTexCanvas.height = 920;
const pCtx = phoneTexCanvas.getContext('2d');
pCtx.fillStyle = '#FAF6F0';
pCtx.fillRect(0, 0, 512, 920);
pCtx.fillStyle = '#FFE8E2';
pCtx.beginPath();
pCtx.roundRect(142, 46, 228, 42, 21);
pCtx.fill();
pCtx.fillStyle = '#C24126';
pCtx.font = 'bold 20px sans-serif';
pCtx.fillText('PLATFORM OVERVIEW', 156, 74);
pCtx.fillStyle = '#1D3B2F';
pCtx.font = 'bold 34px sans-serif';
pCtx.fillText('What You Can Do', 112, 134);
pCtx.fillText('on Smart Home', 132, 174);
pCtx.fillStyle = '#FFFFFF';
pCtx.strokeStyle = '#E8E0D2';
pCtx.lineWidth = 4;
const pTiles = [
  [26, 214, '#214E3D', 'KSEB & KYC Verified'],
  [266, 214, '#F06A4E', 'Rent, Buy & Visit'],
  [26, 404, '#0D9488', 'E-Sign & Receipts'],
  [266, 404, '#D97706', 'AI Pricing & Trades']
];
pTiles.forEach(([tx, ty, col, lbl]) => {
  pCtx.fillStyle = '#FFFFFF';
  pCtx.beginPath();
  pCtx.roundRect(tx, ty, 220, 168, 22);
  pCtx.fill();
  pCtx.stroke();
  pCtx.fillStyle = col;
  pCtx.beginPath();
  pCtx.roundRect(tx + 18, ty + 20, 44, 44, 12);
  pCtx.fill();
  pCtx.fillStyle = '#1D3B2F';
  pCtx.font = 'bold 20px sans-serif';
  pCtx.fillText(lbl, tx + 18, ty + 106);
  pCtx.fillStyle = '#64746B';
  pCtx.font = '16px sans-serif';
  pCtx.fillText('Kerala Verified', tx + 18, ty + 134);
});
pCtx.fillStyle = '#FFFFFF';
pCtx.beginPath();
pCtx.roundRect(26, 598, 460, 160, 22);
pCtx.fill();
pCtx.stroke();
pCtx.fillStyle = '#173A2C';
pCtx.font = 'bold 24px sans-serif';
pCtx.fillText('Explore Available Properties', 48, 652);
pCtx.fillStyle = '#E9EFEA';
pCtx.beginPath();
pCtx.roundRect(48, 676, 416, 56, 14);
pCtx.fill();
pCtx.fillStyle = '#64746B';
pCtx.font = '19px sans-serif';
pCtx.fillText('Search property name or district...', 68, 711);
pCtx.fillStyle = '#F06A4E';
pCtx.beginPath();
pCtx.roundRect(26, 790, 460, 82, 41);
pCtx.fill();
pCtx.fillStyle = '#FFFFFF';
pCtx.font = 'bold 26px sans-serif';
pCtx.fillText('Scroll to Enter Website  ↓', 96, 840);

const phoneScreenTex = new THREE.CanvasTexture(phoneTexCanvas);
phoneScreenTex.colorSpace = THREE.SRGBColorSpace;

const phoneGroup = new THREE.Group();
const phoneBody = new THREE.Mesh(
  new THREE.BoxGeometry(0.115, 0.21, 0.015),
  new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.25, metalness: 0.55 })
);
const phoneScreenMesh = new THREE.Mesh(
  new THREE.PlaneGeometry(0.102, 0.19),
  new THREE.MeshBasicMaterial({ map: phoneScreenTex })
);
phoneScreenMesh.position.z = 0.0085;
const phoneGlowLight = new THREE.PointLight(0x9be7ff, 0, 1.6);
phoneGlowLight.position.set(0, 0.02, 0.12);
phoneGroup.add(phoneBody, phoneScreenMesh, phoneGlowLight);
phoneGroup.position.set(-0.08, -0.33, 0.08);
phoneGroup.rotation.order = 'YXZ';
phoneGroup.rotation.set(-Math.PI / 2 + 0.32, Math.PI, 0);
rightArm.add(rSleeve, rCuff, rHand, phoneGroup);
boyBodyRoot.add(rightArm);

function makeLeg(xOffset) {
  const lg = new THREE.Group();
  lg.position.set(xOffset, 0.32, 0);
  const leg = new THREE.Mesh(new THREE.CylinderGeometry(0.106, 0.094, 0.22, 12), jeansMat);
  leg.position.y = -0.12;
  leg.castShadow = true;
  const cuff = new THREE.Mesh(new THREE.CylinderGeometry(0.102, 0.102, 0.048, 12), jeansCuffMat);
  cuff.position.y = -0.23;
  const shoeBody = new THREE.Mesh(new THREE.CapsuleGeometry(0.072, 0.11, 6, 12), sneakerMat);
  shoeBody.rotation.x = Math.PI / 2;
  shoeBody.scale.set(1.08, 1.0, 0.84);
  shoeBody.position.set(0, -0.285, 0.048);
  shoeBody.castShadow = true;
  const shoeSole = new THREE.Mesh(new THREE.CapsuleGeometry(0.075, 0.115, 6, 12), soleMat);
  shoeSole.rotation.x = Math.PI / 2;
  shoeSole.scale.set(1.12, 1.0, 0.42);
  shoeSole.position.set(0, -0.325, 0.048);
  const shoeStripe = new THREE.Mesh(new THREE.BoxGeometry(0.155, 0.025, 0.06), clayMat(0xf06a4e, 0.65));
  shoeStripe.position.set(0, -0.295, 0.03);
  lg.add(leg, cuff, shoeBody, shoeSole, shoeStripe);
  boyBodyRoot.add(lg);
  return lg;
}
const leftLeg = makeLeg(-0.14);
const rightLeg = makeLeg(0.14);

// 7. Multi-Depth Soft Pastel Sky Clouds & Distant Mini-Islets for Parallax Scrolling
const cloudGroups = [];
const cloudMat = clayMat(0xffffff, 0.96);
cloudMat.transparent = true;
cloudMat.opacity = 0.85;
const cloudSpots = [
  [-15, -7.2, -5, 2.0, 1.5], [14, -7.4, -4, 2.1, 1.7], [-6, -8.8, 5, 1.7, 2.6],
  [9, -8.5, 6, 1.8, 2.8], [-20, -3.2, -16, 2.8, 0.55], [21, -2.5, -17, 2.9, 0.5]
];
cloudSpots.forEach(([cx, cy, cz, cs, pDepth], idx) => {
  const cg = new THREE.Group();
  [[-0.95, 0, 0, 0.9], [0, 0.35, 0.1, 1.2], [0.95, 0.05, -0.1, 0.85], [0.25, -0.1, 0.65, 0.72]].forEach(([px, py, pz, pr]) => {
    const p = new THREE.Mesh(new THREE.SphereGeometry(pr * cs, 14, 14), cloudMat);
    p.position.set(px * cs, py * cs, pz * cs);
    cg.add(p);
  });
  cg.position.set(cx, cy, cz);
  scene.add(cg);
  cloudGroups.push({ group: cg, baseX: cx, baseY: cy, speed: 0.16 + (idx % 3) * 0.06, phase: idx, pDepth });
});

const farIslets = [];
[
  [-19, 2.8, -22, 0.42, 0.5],
  [18, 1.8, -25, 0.48, 0.4]
].forEach(([ix, iy, iz, iscale, pDepth], idx) => {
  const fg = new THREE.Group();
  const top = new THREE.Mesh(new THREE.CylinderGeometry(2.4, 2.0, 0.45, 14), grassMat);
  const bot = new THREE.Mesh(new THREE.ConeGeometry(2.0, 2.4, 8), rockDarkMat);
  bot.rotation.x = Math.PI;
  bot.position.y = -1.4;
  fg.add(top, bot);
  fg.scale.setScalar(iscale);
  fg.position.set(ix, iy, iz);
  scene.add(fg);
  farIslets.push({ group: fg, baseX: ix, baseY: iy, pDepth, phase: idx * 1.9 });
});

const skyMotes = [];
const moteGeo = new THREE.SphereGeometry(0.045, 6, 6);
const moteMat = new THREE.MeshBasicMaterial({ color: 0xfff7cc, transparent: true, opacity: 0.65 });
for (let m = 0; m < 18; m++) {
  const mote = new THREE.Mesh(moteGeo, moteMat);
  const mx = (Math.random() - 0.5) * 15;
  const my = 0.5 + Math.random() * 5.8;
  const mz = -2 + Math.random() * 11;
  mote.position.set(mx, my, mz);
  scene.add(mote);
  skyMotes.push({ mesh: mote, baseX: mx, baseY: my, pDepth: 2.0 + (m % 4) * 0.65, phase: m * 0.7 });
}

// Story & Walk State
let targetProgress = 0.02;
let walkProgress = 0.02;
let autoPlayWalk = false;
let activeMode = 'rent';
let dragYaw = 0;
let dragPitch = 0;
let targetDragYaw = 0;
let targetDragPitch = 0;
let isDragging = false;
let lastX = 0;
let lastY = 0;
let pointerNormX = 0;
let pointerNormY = 0;
let smoothPointerX = 0;
let smoothPointerY = 0;

window.addEventListener('pointermove', (e) => {
  pointerNormX = (e.clientX / Math.max(1, window.innerWidth) - 0.5) * 2;
  pointerNormY = (e.clientY / Math.max(1, window.innerHeight) - 0.5) * 2;
}, { passive: true });

const hudLeftCard = document.querySelector('.l3d-hud-left');
const websiteAnchor = document.getElementById('l3dWebsiteAnchor');
const websiteStage = document.getElementById('l3dWebsiteStage');
const websiteInner = document.getElementById('l3dWebsiteInner');
const stickyStage = document.getElementById('l3dStickyStage');
const dimLayer = document.getElementById('l3dDim');
const phoneUpVec = new THREE.Vector3();
const worldUpVec = new THREE.Vector3(0, 1, 0);
const originVec = new THREE.Vector3();
const eyeDir = new THREE.Vector3();
const phoneFaceMat = new THREE.Matrix4();
const phoneFaceQuat = new THREE.Quaternion();
const armQuat = new THREE.Quaternion();
const boyWorldQuat = new THREE.Quaternion();
const gripPos = new THREE.Vector3();
const boyGuardPos = new THREE.Vector3();
const guardDiff = new THREE.Vector3();
const guardRight = new THREE.Vector3();

function enforceBoyClearance(camVec) {
  if (typeof boyBodyRoot === 'undefined') return;
  const guards = [
    { localY: 0.58, localZ: -0.02, minR: 0.42 },
    { localY: 0.98, localZ: 0.0, minR: 0.34 }
  ];
  for (let i = 0; i < guards.length; i++) {
    boyGuardPos.set(0, guards[i].localY, guards[i].localZ).applyMatrix4(boyBodyRoot.matrixWorld);
    guardDiff.subVectors(camVec, boyGuardPos);
    const dist = guardDiff.length();
    if (dist < guards[i].minR) {
      if (dist < 0.001) {
        guardRight.set(-1, 0.25, 0).applyQuaternion(boyWorldQuat).normalize();
        camVec.copy(boyGuardPos).addScaledVector(guardRight, guards[i].minR);
      } else {
        camVec.copy(boyGuardPos).addScaledVector(guardDiff.divideScalar(dist), guards[i].minR);
      }
    }
  }
}

// Scroll position (0..1 of the 3D track) where the phone starts growing into the website
const ZOOM_START = 0.70;
let zoomAmt = 0;

const clamp01 = (v) => Math.max(0, Math.min(1, v));
const smooth = (v) => { const c = clamp01(v); return c * c * (3 - 2 * c); };
const getStickyTop = () => (window.innerWidth < 992 ? 0 : 74);
const getTrackTotal = () => Math.max(1, track.offsetHeight - stickyStage.offsetHeight);

// Where the 3D phone currently appears on screen
function projectPhone() {
  const r = box.getBoundingClientRect();
  const pt = (x, y) => {
    const v = new THREE.Vector3(x, y, 0.0085).applyMatrix4(phoneGroup.matrixWorld).project(camera);
    return { x: r.left + (v.x * 0.5 + 0.5) * r.width, y: r.top + (-v.y * 0.5 + 0.5) * r.height };
  };
  const top = pt(0, 0.105);
  const bottom = pt(0, -0.105);
  return {
    x: (top.x + bottom.x) / 2,
    y: (top.y + bottom.y) / 2,
    height: Math.hypot(bottom.x - top.x, bottom.y - top.y)
  };
}

function releaseWebsite() {
  websiteStage.classList.remove('is-phone');
  websiteStage.style.cssText = '';
  websiteAnchor.style.minHeight = '';
}

function updateWebsiteInPhone(p) {
  if (!websiteStage || !websiteInner || !websiteAnchor) return;
  websiteAnchor.style.marginTop = `-${stickyStage.offsetHeight}px`;

  const stickyTop = getStickyTop();
  const anchorRect = websiteAnchor.getBoundingClientRect();
  const remaining = anchorRect.top - stickyTop;           // scroll distance left until the website is in place
  const zoomDistance = getTrackTotal() * (1 - ZOOM_START);
  zoomAmt = clamp01(1 - remaining / zoomDistance);
  dimLayer.style.opacity = (smooth(zoomAmt) * 0.6).toFixed(3);

  // Arrived: the website is now a completely normal page and scrolls as usual
  if (remaining <= 1) {
    releaseWebsite();
    websiteAnchor.style.pointerEvents = 'auto';
    phoneGroup.visible = true;
    return;
  }
  websiteAnchor.style.pointerEvents = 'none';

  const w = box.clientWidth || window.innerWidth || 1;
  const h = stickyStage.offsetHeight || window.innerHeight || 1;
  // The phone always stays upright. Its screen is as wide as the browser and phone-shaped, so on
  // wide screens it is taller than the window and you zoom in until the width fits.
  const screenH = Math.max(h, Math.round(w * 1.9));

  // The website appears on the phone as soon as he looks at it
  const opacity = Math.max(smooth((p - 0.66) / 0.04), smooth(zoomAmt / 0.14));

  if (opacity <= 0.001) {
    releaseWebsite();
    websiteStage.style.visibility = 'hidden';
    phoneGroup.visible = true;
    return;
  }

  websiteAnchor.style.minHeight = websiteInner.offsetHeight + 'px';

  const phone = projectPhone();
  const bezel = Math.round(Math.min(w, screenH) * 0.035);
  const startScale = Math.max(0.05, Math.min(0.75, phone.height / (screenH + bezel * 2)));

  // Geometric growth feels like a steady approach
  const grow = smooth(zoomAmt);
  const scale = Math.pow(startScale, 1 - grow);
  const move = smooth(zoomAmt / 0.75);

  // Centred while it fits in the window; once taller, its top settles where the page begins
  const topGap = (bezel * scale + 10) * (1 - grow);
  const endX = anchorRect.left + w / 2;
  const endY = stickyTop + Math.max(h / 2, (screenH * scale) / 2 + topGap);
  const startX = Math.max(0, Math.min(window.innerWidth, phone.x));
  const startY = Math.max(0, Math.min(window.innerHeight, phone.y));
  const centerX = startX + (endX - startX) * move;
  // never let the phone's top edge slip above the window while it grows
  const centerY = Math.max(startY + (endY - startY) * move, stickyTop + (screenH * scale) / 2 + topGap);
  const dx = centerX - (anchorRect.left + w / 2);
  const dy = centerY - (stickyTop + screenH / 2);
  const radius = Math.min(w, screenH) * 0.11 * (1 - smooth((zoomAmt - 0.6) / 0.4));

  websiteStage.classList.add('is-phone');
  Object.assign(websiteStage.style, {
    position: 'fixed',
    top: stickyTop + 'px',
    left: anchorRect.left + 'px',
    width: w + 'px',
    height: screenH + 'px',
    zIndex: '11',
    overflow: 'hidden',
    visibility: 'visible',
    pointerEvents: 'none',
    opacity: opacity.toFixed(3),
    borderRadius: radius.toFixed(1) + 'px',
    boxShadow: `0 0 0 ${bezel}px #0f172a, 0 0 0 ${bezel + 4}px #475569, 0 30px 90px ${bezel}px rgba(0,0,0,0.45)`,
    transform: `translate3d(${dx.toFixed(2)}px, ${dy.toFixed(2)}px, 0) scale(${scale.toFixed(5)})`
  });
  websiteStage.style.setProperty('--notch-w', `${Math.round(w * 0.25)}px`);
  websiteStage.style.setProperty('--notch-h', `${Math.round(w * 0.062)}px`);
  websiteStage.style.setProperty('--notch', (1 - smooth((zoomAmt - 0.55) / 0.3)).toFixed(3));
  phoneGroup.visible = opacity < 0.98;
}

function updateStoryUI(p) {
  const pct = Math.round(p * 100);
  storyPct.textContent = `${pct}%`;
  progressBar.style.width = `${pct}%`;

  const step = zoomAmt > 0 ? 3 : (p < 0.28 ? 0 : (p < 0.56 ? 1 : 2));

  const chapters = [
    ['<i class="fas fa-shield-alt"></i> Smart Home • Kerala', 'Verified Rentals &amp; Homes Across <span style="color:var(--coral);">Kerala</span>', 'Discover KSEB & KYC-verified houses, flats, and villas for rent or sale with transparent owner-direct listings.'],
    ['<i class="fas fa-chart-line"></i> AI Fair Pricing &amp; Safety', 'ML-Powered Rent &amp; <span style="color:var(--coral);">Hazard Insights</span>', 'Compare fair market rent estimates trained on 25,000+ Kerala listings alongside flood, landslide, and air-quality risk checks.'],
    ['<i class="fas fa-file-signature"></i> Seamless Rental Flow', 'Visits, E-Sign &amp; <span style="color:var(--coral);">Digital Renting</span>', 'Schedule property tours, apply online, sign digital agreements, split rent with roommates, and download monthly receipts.'],
    ['<i class="fas fa-compass"></i> Explore Smart Home', 'Browse Available <span style="color:var(--coral);">Properties Now</span>', 'Search verified Kerala homes by district or name, compare listings side-by-side, or book trusted maintenance services.']
  ];
  storyBadge.innerHTML = chapters[step][0];
  storyTitle.innerHTML = chapters[step][1];
  storyDesc.textContent = chapters[step][2];

  if (hudLeftCard) {
    // On small screens the card sits where the phone appears, so it leaves a little earlier
    const hudFade = window.innerWidth < 992
      ? 1 - Math.max(clamp01((p - 0.62) / 0.05), clamp01(zoomAmt / 0.1))
      : 1 - clamp01(zoomAmt / 0.22);
    hudLeftCard.style.opacity = hudFade.toFixed(2);
    hudLeftCard.style.pointerEvents = hudFade > 0.15 ? 'auto' : 'none';
  }
}

function updateScroll() {
  const rect = track.getBoundingClientRect();
  const scrolled = Math.max(0, getStickyTop() - rect.top);
  targetProgress = Math.max(0.01, Math.min(1.0, scrolled / getTrackTotal()));
}
window.addEventListener('scroll', () => {
  updateScroll();
  updateWebsiteInPhone(walkProgress);
}, { passive: true });

let autoY = 0;
const trackStartY = () => track.getBoundingClientRect().top + window.scrollY - getStickyTop();

function stopAutoWalk(label) {
  autoPlayWalk = false;
  playWalkBtn.innerHTML = label || '<i class="fas fa-play"></i> Auto-Walk';
}

playWalkBtn.addEventListener('click', () => {
  if (autoPlayWalk) { stopAutoWalk(); return; }
  autoY = window.scrollY;
  if (autoY >= trackStartY() + getTrackTotal() - 4) autoY = trackStartY();
  autoPlayWalk = true;
  playWalkBtn.innerHTML = '<i class="fas fa-pause"></i> Pause Walk';
});

// Any manual scroll takes over from the auto walk
['wheel', 'touchstart', 'keydown'].forEach(type => {
  window.addEventListener(type, (e) => {
    const onButton = e.type !== 'wheel' && e.target.closest && e.target.closest('#playWalkBtn');
    if (autoPlayWalk && !onButton) stopAutoWalk();
  }, { passive: true });
});

document.querySelectorAll('.l3d-mode-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    activeMode = btn.dataset.mode;
    document.querySelectorAll('.l3d-mode-btn').forEach(b => b.classList.toggle('active', b === btn));
    winGlowMat.emissive.setHex(activeMode === 'sale' ? 0xff7d3b : 0xffa73b);
  });
});

box.addEventListener('pointerdown', (e) => {
  if (e.target.closest('button, a')) return;
  isDragging = true;
  lastX = e.clientX;
  lastY = e.clientY;
  box.setPointerCapture(e.pointerId);
});
box.addEventListener('pointermove', (e) => {
  if (!isDragging) return;
  targetDragYaw += (e.clientX - lastX) * 0.007;
  targetDragPitch = Math.max(-0.35, Math.min(0.45, targetDragPitch + (e.clientY - lastY) * 0.004));
  lastX = e.clientX;
  lastY = e.clientY;
});
box.addEventListener('pointerup', () => { isDragging = false; });

window.addEventListener('resize', handleResize);

// --- SMOOTH CONTINUOUS ANIMATION LOOP ---
const clock = new THREE.Clock();
const camLookTarget = new THREE.Vector3(0.0, 0.75, -0.1);
const desiredLook = new THREE.Vector3();
const phoneWorldPos = new THREE.Vector3();
const phoneWorldQuat = new THREE.Quaternion();
const phoneScreenNormal = new THREE.Vector3();

function animate() {
  requestAnimationFrame(animate);
  const dt = Math.min(0.05, clock.getDelta());
  const t = clock.elapsedTime;

  scene.fog.color.setHex(isDark() ? 0x112530 : 0xd3eaf7);

  if (autoPlayWalk) {
    const endY = trackStartY() + getTrackTotal() + 2;
    autoY = Math.min(endY, autoY + dt * 0.085 * getTrackTotal());
    window.scrollTo({ top: autoY, behavior: 'instant' });
    if (autoY >= endY) stopAutoWalk('<i class="fas fa-redo"></i> Replay Walk');
  }

  // Hold the 3D story at the phone moment while the phone grows
  const sceneTarget = Math.min(targetProgress, ZOOM_START);
  walkProgress += (sceneTarget - walkProgress) * (zoomAmt > 0 ? 0.2 : 0.075);
  dragYaw += (targetDragYaw - dragYaw) * 0.1;
  dragPitch += (targetDragPitch - dragPitch) * 0.1;
  updateStoryUI(Math.max(walkProgress, targetProgress > ZOOM_START ? targetProgress : 0));

  // 1. Floating Island Gentle Hover & Responsive Mouse Tilt
  smoothPointerX += (pointerNormX - smoothPointerX) * 0.065;
  smoothPointerY += (pointerNormY - smoothPointerY) * 0.065;

  const insideRatio = Math.max(0, Math.min(1, (walkProgress - 0.48) / 0.22));
  const insideSmooth = insideRatio * insideRatio * (3 - 2 * insideRatio);

  islandGroup.position.y = Math.sin(t * 0.85) * (0.18 * (1 - insideSmooth));
  islandGroup.rotation.y = smoothPointerX * 0.14 * (1 - insideSmooth * 0.9);
  islandGroup.rotation.z = (Math.sin(t * 0.55) * 0.012 - smoothPointerX * 0.025) * (1 - insideSmooth * 0.85);
  islandGroup.rotation.x = (Math.cos(t * 0.45) * 0.009 + smoothPointerY * 0.055) * (1 - insideSmooth * 0.85);
  islandGroup.updateMatrixWorld(true);

  // 2. Palm Fronds Gentle Breeze & Front-Left Cliff Waterfall
  palmCrowns.forEach(pc => {
    pc.group.rotation.z = Math.sin(t * 1.45 + pc.phase) * 0.055;
    pc.group.rotation.x = Math.cos(t * 1.15 + pc.phase) * 0.035;
  });
  fallParticles.forEach(fp => {
    const fProg = ((t * 1.35 + fp.userData.phase) % 1);
    const cosR = Math.cos(fp.userData.rotY);
    const sinR = Math.sin(fp.userData.rotY);
    const localZ = 0.56 + fProg * 0.26;
    const sx = fp.userData.spreadX || 0;
    fp.position.set(
      fp.userData.baseX + sinR * localZ + cosR * sx,
      -0.08 - fProg * 4.35,
      fp.userData.baseZ + cosR * localZ - sinR * sx
    );
    fp.scale.setScalar(1.0 - fProg * 0.35);
  });

  // 3. Multi-Depth Parallax Clouds, Distant Mini-Islets & Motes
  cloudGroups.forEach(cl => {
    cl.group.position.x = cl.baseX + Math.sin(t * 0.14 * cl.speed + cl.phase) * 1.4 - walkProgress * cl.pDepth * 1.45 + smoothPointerX * cl.pDepth * 0.25;
    cl.group.position.y = cl.baseY + Math.cos(t * 0.4 + cl.phase) * 0.16 + walkProgress * cl.pDepth * 0.95 - smoothPointerY * cl.pDepth * 0.15;
  });

  farIslets.forEach(fi => {
    fi.group.position.x = fi.baseX - walkProgress * fi.pDepth * 2.1 + smoothPointerX * 0.35;
    fi.group.position.y = fi.baseY + Math.sin(t * 0.55 + fi.phase) * 0.24 + walkProgress * fi.pDepth * 1.35;
  });

  skyMotes.forEach(sm => {
    sm.mesh.position.x = sm.baseX + Math.sin(t * 0.6 + sm.phase) * 0.35 - walkProgress * sm.pDepth * 0.6 + smoothPointerX * 0.45;
    sm.mesh.position.y = sm.baseY + Math.cos(t * 0.7 + sm.phase) * 0.22 + walkProgress * sm.pDepth * 1.1;
  });

  // 4. Boy Steps Into House & Raises His Phone
  const walkPathProgress = Math.min(1, walkProgress / 0.58);
  const pos = pathCurve.getPointAt(walkPathProgress);
  const pRef = Math.min(0.95, walkPathProgress);
  const lookFrom = pathCurve.getPointAt(pRef);
  const lookAhead = pathCurve.getPointAt(Math.min(1, pRef + 0.025));
  boyGroup.position.copy(pos);

  const pathYaw = Math.atan2(lookAhead.x - lookFrom.x, lookAhead.z - lookFrom.z);
  const settleRaw = walkProgress < 0.48 ? 0 : Math.min(1, (walkProgress - 0.48) / 0.14);
  const settleEase = settleRaw * settleRaw * (3 - 2 * settleRaw);
  const targetBoyYaw = Math.PI + houseYaw;
  let yawDelta = targetBoyYaw - pathYaw;
  while (yawDelta > Math.PI) yawDelta -= Math.PI * 2;
  while (yawDelta < -Math.PI) yawDelta += Math.PI * 2;
  boyGroup.rotation.y = pathYaw + yawDelta * settleEase;

  const walkFade = walkProgress < 0.48 ? 1 : Math.max(0, 1 - (walkProgress - 0.48) / 0.10);
  const walkWeight = walkProgress < 0.02 ? 0 : walkFade * walkFade * (3 - 2 * walkFade);
  const stridePhase = walkPathProgress * 28.0;
  const phoneDrawAmt = Math.max(0, Math.min(1, (walkProgress - 0.50) / 0.18));
  const phoneEase = phoneDrawAmt * phoneDrawAmt * (3 - 2 * phoneDrawAmt);
  // Camera glides past his shoulder first (0.42..0.58), then arcs cleanly in front to look at the phone (0.58..0.70)
  const povAmt = smooth((walkProgress - 0.58) / 0.12);

  const swing = Math.sin(stridePhase) * walkWeight;
  leftLeg.rotation.x = swing * 0.54;
  rightLeg.rotation.x = -swing * 0.54;

  const targetLeftArmX = (swing * -0.46) * walkWeight + (-0.82 * phoneEase) * (1 - walkWeight);
  const targetLeftArmZ = (-0.22 * phoneEase) * (1 - walkWeight);
  leftArm.rotation.x += (targetLeftArmX - leftArm.rotation.x) * 0.15;
  leftArm.rotation.z += (targetLeftArmZ - leftArm.rotation.z) * 0.15;

  const drawDip = Math.sin(phoneDrawAmt * Math.PI) * 0.22;
  const targetRightArmX = (swing * 0.46 - 0.12) * walkWeight + (-1.48 * phoneEase + drawDip) * (1 - walkWeight);
  const targetRightArmZ = (0.22 * phoneEase) * (1 - walkWeight);
  rightArm.rotation.x += (targetRightArmX - rightArm.rotation.x) * 0.15;
  rightArm.rotation.z += (targetRightArmZ - rightArm.rotation.z) * 0.15;
  rightArm.position.z = 0.05 * phoneEase;

  boyBodyRoot.position.y = Math.abs(Math.cos(stridePhase)) * 0.065 * walkWeight + Math.sin(t * 2.1) * 0.008 * (1 - walkWeight);
  boyBodyRoot.rotation.z = swing * 0.075;

  const idleHeadPitch = -0.04 + Math.sin(t * 1.8) * 0.02;
  const walkHeadPitch = -0.06 + Math.sin(stridePhase * 2) * 0.035;
  const phoneHeadPitch = 0.28 + Math.sin(t * 2.6) * 0.02;
  const desiredHeadX = walkHeadPitch * walkWeight + (idleHeadPitch * (1 - phoneEase) + phoneHeadPitch * phoneEase) * (1 - walkWeight);
  boyHead.rotation.x += (desiredHeadX - boyHead.rotation.x) * 0.14;
  boyHead.rotation.y += ((0.06 * phoneEase) - boyHead.rotation.y) * 0.12;
  boyHead.rotation.z += ((-0.04 * phoneEase) - boyHead.rotation.z) * 0.12;

  phoneGroup.position.set(-0.08 * phoneEase, -0.32 - 0.06 * phoneEase, 0.02 + 0.10 * phoneEase);
  phoneGroup.rotation.set(-Math.PI / 2 + 0.20, Math.PI, 0);
  phoneGlowLight.intensity = 1.25 * phoneEase * (1 - 0.85 * povAmt);
  // Keep full character visible while camera arcs around him; hide only once website fills the phone screen
  const bodyVisible = zoomAmt < 0.08;
  boyBodyRoot.children.forEach(o => { if (o !== leftArm && o !== rightArm) o.visible = bodyVisible; });
  [leftArm, rightArm].forEach(arm => arm.children.forEach(o => {
    if (o !== phoneGroup && o !== rHand && o !== lHand) o.visible = bodyVisible;
  }));
  rHand.visible = bodyVisible && povAmt < 0.72;
  lHand.visible = bodyVisible && povAmt < 0.72;
  boyGroup.updateMatrixWorld(true);
  boyGroup.getWorldQuaternion(boyWorldQuat);
  if (phoneEase > 0) {
    // Tilt phone screen cleanly back toward the boy's face along his facing axis (-Z in boy local space)
    eyeDir.set(0, 0.48, -0.88).normalize().applyQuaternion(boyWorldQuat);
    phoneFaceQuat.setFromRotationMatrix(phoneFaceMat.lookAt(eyeDir, originVec, worldUpVec));
    rightArm.getWorldQuaternion(armQuat).invert();
    phoneGroup.quaternion.slerp(armQuat.multiply(phoneFaceQuat), phoneEase);
    // Rest the lower edge of the phone just ahead of his hand
    gripPos.set(0, 0.055, -0.05).applyQuaternion(phoneGroup.quaternion).add(rHand.position);
    phoneGroup.position.lerp(gripPos, phoneEase);
    boyGroup.updateMatrixWorld(true);
  }

  // 5. Front Door Swings Smoothly Open Inward
  const doorOpenAmt = walkProgress < 0.22 ? 0 : Math.min(1, (walkProgress - 0.22) / 0.16);
  doorPivot.rotation.y = doorOpenAmt * 1.48;
  verandaLight.intensity = 1.5 + doorOpenAmt * 1.5;
  interiorLight.intensity = 2.2 + doorOpenAmt * 1.3;

  // 6. Seamless POV Camera: Zoom Into Phone Screen Until Screen Fills Viewport
  const isCompactView = (box.clientWidth || 1200) < 992;
  const aspectRatio = (box.clientWidth || 1200) / Math.max(1, box.clientHeight || 700);
  const portraitZoomOut = isCompactView && aspectRatio < 1.0 ? Math.min(1.22, 0.92 / Math.max(0.65, aspectRatio)) : 1.0;
  const offsetFrac = (isCompactView ? 0 : 0.14) * (1 - insideSmooth);
  const fovDeg = (isCompactView ? 40 : 34) + insideSmooth * 10;
  setCameraFraming(offsetFrac, fovDeg);

  let desiredCamPos;
  if (walkProgress <= 0.42) {
    const a1 = Math.max(0, Math.min(1, walkProgress / 0.42));
    const s1 = a1 * a1 * (3 - 2 * a1);
    const rotAngle = dragYaw * (1 - s1 * 0.6) + smoothPointerX * 0.14 * (1 - s1 * 0.5);
    const extOffset = new THREE.Vector3(-3.4 * portraitZoomOut, 4.6 * (isCompactView ? 1.06 : 1.0), 14.8 * portraitZoomOut);
    const rx = extOffset.x * Math.cos(rotAngle) - extOffset.z * Math.sin(rotAngle);
    const rz = extOffset.x * Math.sin(rotAngle) + extOffset.z * Math.cos(rotAngle);
    const extCam = new THREE.Vector3(rx, 4.6 + dragPitch * 4.5 - smoothPointerY * 0.65, rz);

    const porchCamWorld = entryCamCurve.getPoint(0).applyMatrix4(islandGroup.matrixWorld);
    desiredCamPos = extCam.lerp(porchCamWorld, Math.pow(s1, 1.18));

    const extLook = new THREE.Vector3(0.0, 0.75, -0.1);
    const porchLookWorld = entryLookCurve.getPoint(0).applyMatrix4(islandGroup.matrixWorld);
    desiredLook.copy(extLook).lerp(porchLookWorld, s1);
  } else {
    const a2 = Math.max(0, Math.min(1, (walkProgress - 0.42) / 0.30));
    const s2 = a2 * a2 * (3 - 2 * a2);
    const camLocal = entryCamCurve.getPointAt(s2);
    camLocal.x += smoothPointerX * 0.10 * s2;
    camLocal.y -= smoothPointerY * 0.06 * s2;
    desiredCamPos = camLocal.applyMatrix4(islandGroup.matrixWorld);

    const lookLocal = entryLookCurve.getPointAt(s2);
    desiredLook.copy(lookLocal.applyMatrix4(islandGroup.matrixWorld));
  }

  camera.up.set(0, 1, 0);
  if (povAmt > 0) {
    phoneScreenMesh.getWorldPosition(phoneWorldPos);
    phoneScreenMesh.getWorldQuaternion(phoneWorldQuat);
    phoneScreenNormal.set(0, 0, 1).applyQuaternion(phoneWorldQuat).normalize();
    phoneUpVec.set(0, 1, 0).applyQuaternion(phoneWorldQuat).normalize();

    const povCam = phoneWorldPos.clone().addScaledVector(phoneScreenNormal, 0.28);
    desiredCamPos.lerp(povCam, povAmt);
    desiredLook.lerp(phoneWorldPos, povAmt);
    camera.up.lerp(phoneUpVec, povAmt).normalize();
  }

  enforceBoyClearance(desiredCamPos);
  const follow = povAmt > 0 ? 0.22 : (walkProgress > 0.42 ? 0.16 : 0.09);
  camera.position.lerp(desiredCamPos, follow);
  enforceBoyClearance(camera.position);
  camLookTarget.lerp(desiredLook, povAmt > 0 ? follow : (walkProgress > 0.42 ? 0.16 : 0.10));
  camera.lookAt(camLookTarget);

  renderer.render(scene, camera);
  updateWebsiteInPhone(walkProgress);
}

updateScroll();
animate();

// Lower Section Scroll Reveal & Card Tilt
const riseEls = document.querySelectorAll('.anim-3d-rise');
const io = new IntersectionObserver((entries) => {
  entries.forEach(entry => {
    if (entry.isIntersecting) {
      entry.target.classList.add('in-view');
      io.unobserve(entry.target);
    }
  });
}, { threshold: 0.12 });
riseEls.forEach(el => io.observe(el));

let activeListingFilter = <?= json_encode($qListing ?: 'all') ?>;
const l3dSearchInput = document.getElementById('l3dSearchInput');
const l3dDistrictFilter = document.getElementById('l3dDistrictFilter');
const l3dMatchCount = document.getElementById('l3dMatchCount');
const l3dNoResults = document.getElementById('l3dNoResults');
const l3dPropItems = Array.from(document.querySelectorAll('#l3dCardGrid .l3d-prop-item'));

function applyLandingFilters() {
  const q = (l3dSearchInput?.value || '').trim().toLowerCase();
  const dist = (l3dDistrictFilter?.value || '').trim().toLowerCase();
  let shown = 0;

  l3dPropItems.forEach(item => {
    const matchType = activeListingFilter === 'all' || item.dataset.listing === activeListingFilter;
    const matchDist = !dist || item.dataset.district === dist;
    const matchName = !q || (item.dataset.search || '').includes(q);
    const ok = matchType && matchDist && matchName;
    item.style.display = ok ? '' : 'none';
    if (ok) shown++;
  });

  if (l3dMatchCount) {
    l3dMatchCount.textContent = `Showing ${shown} of ${l3dPropItems.length} available properties`;
  }
  if (l3dNoResults) {
    l3dNoResults.style.display = (l3dPropItems.length > 0 && shown === 0) ? 'block' : 'none';
  }
}

document.querySelectorAll('.l3d-filter-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    activeListingFilter = btn.dataset.filter || 'all';
    document.querySelectorAll('.l3d-filter-btn').forEach(b => {
      b.classList.toggle('btn-primary', b === btn);
      b.classList.toggle('btn-outline', b !== btn);
    });
    applyLandingFilters();
  });
});

l3dSearchInput?.addEventListener('input', applyLandingFilters);
l3dDistrictFilter?.addEventListener('change', applyLandingFilters);

function resetLandingFilters() {
  activeListingFilter = 'all';
  if (l3dSearchInput) l3dSearchInput.value = '';
  if (l3dDistrictFilter) l3dDistrictFilter.value = '';
  document.querySelectorAll('.l3d-filter-btn').forEach(b => {
    const isAll = (b.dataset.filter || '') === 'all';
    b.classList.toggle('btn-primary', isAll);
    b.classList.toggle('btn-outline', !isAll);
  });
  applyLandingFilters();
}
document.getElementById('l3dResetFilters')?.addEventListener('click', resetLandingFilters);
document.getElementById('l3dClearEmpty')?.addEventListener('click', resetLandingFilters);
applyLandingFilters();

if (!window.matchMedia || !window.matchMedia('(pointer: coarse)').matches) {
  document.querySelectorAll('.l3d-prop-card, .l3d-cta-card').forEach(card => {
    card.addEventListener('mousemove', (e) => {
      const r = card.getBoundingClientRect();
      const x = ((e.clientX - r.left) / r.width - 0.5) * 8;
      const y = ((e.clientY - r.top) / r.height - 0.5) * -8;
      card.style.transform = `perspective(900px) rotateX(${y.toFixed(2)}deg) rotateY(${x.toFixed(2)}deg) translateY(-4px)`;
    });
    card.addEventListener('mouseleave', () => { card.style.transform = ''; });
  });
}
// --- SMOOTH MULTI-LAYER DOM PARALLAX SCROLL ENGINE ---
const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const parallaxNodes = Array.from(document.querySelectorAll('[data-parallax]')).map(el => ({
  el,
  speed: parseFloat(el.dataset.parallax || '0'),
  desktopOnly: el.dataset.parallaxDesktop === '1',
  currentY: 0
}));
const hudParallaxCard = document.querySelector('[data-hud-parallax]');

function runDomParallax() {
  if (!reducedMotion) {
    const vh = window.innerHeight || 800;
    const isDesktop = window.innerWidth >= 992;

    if (hudParallaxCard && track) {
      const rect = track.getBoundingClientRect();
      const exitRatio = Math.max(0, Math.min(1, (-rect.bottom + vh) / vh));
      const hudShift = exitRatio * -55 * parseFloat(hudParallaxCard.dataset.hudParallax || '0.8');
      hudParallaxCard.style.transform = `translate3d(0, ${hudShift.toFixed(1)}px, 0)`;
    }

    parallaxNodes.forEach(item => {
      if (item.desktopOnly && !isDesktop) {
        if (item.currentY !== 0) {
          item.currentY = 0;
          item.el.style.transform = '';
        }
        return;
      }
      const rect = item.el.getBoundingClientRect();
      let top = rect.top;
      let height = rect.height;
      if (websiteStage.classList.contains('is-phone') && websiteStage.contains(item.el)) {
        top = getStickyTop();
        height = item.el.offsetHeight;
        for (let n = item.el; n && n !== websiteStage; n = n.offsetParent) top += n.offsetTop;
        top += item.currentY; // same basis as getBoundingClientRect after arrival, so nothing shifts
      }
      const centerDelta = (top + height * 0.5) - vh * 0.5;
      const targetY = Math.max(-72, Math.min(72, -centerDelta * item.speed));
      item.currentY += (targetY - item.currentY) * 0.14;
      item.el.style.transform = `translate3d(0, ${item.currentY.toFixed(2)}px, 0)`;
    });
  }
  requestAnimationFrame(runDomParallax);
}
requestAnimationFrame(runDomParallax);
</script>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>