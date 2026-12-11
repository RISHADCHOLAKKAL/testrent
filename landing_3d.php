<?php
require_once __DIR__ . '/config/config.php';
require_once ROOT_PATH . '/classes/MLClient.php';

$pdo = getDB();
$user = current_user();

$featured = $pdo->query("
    SELECT p.*,
           (SELECT image_path FROM property_images WHERE property_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) AS primary_image,
           u.is_verified_owner
    FROM properties p
    JOIN users u ON u.id = p.owner_id
    WHERE p.is_expired_hidden = 0 AND p.approval_status = 'approved'
      AND p.lifecycle_status IN ('AVAILABLE', 'VISIT_SCHEDULED', 'AVAILABLE_SOON')
    ORDER BY p.created_at DESC
    LIMIT 12
")->fetchAll();

$stats = $pdo->query("
    SELECT
      (SELECT COUNT(*) FROM properties WHERE approval_status = 'approved' AND is_expired_hidden = 0) AS total_props,
      (SELECT COUNT(*) FROM properties WHERE listing_type = 'rent' AND approval_status = 'approved' AND is_expired_hidden = 0) AS rent_props,
      (SELECT COUNT(*) FROM properties WHERE listing_type = 'sale' AND approval_status = 'approved' AND is_expired_hidden = 0) AS sale_props,
      (SELECT COUNT(*) FROM users WHERE status = 'active') AS total_users
")->fetch();

$pageTitle = 'Smart Home 3D Diorama – Kerala Floating Island Experience';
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
  min-height: 520vh;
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
  touch-action: pan-y;
  isolation: isolate;
}
.l3d-fullscreen-canvas:active { cursor: grabbing; }
.l3d-fullscreen-canvas canvas {
  display: block;
  width: 100% !important;
  height: 100% !important;
  position: relative;
  z-index: 1;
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

.l3d-hud-bottom {
  position: absolute;
  left: 50%;
  bottom: 20px;
  transform: translateX(-50%);
  z-index: 10;
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
  justify-content: center;
  background: rgba(255, 252, 246, 0.9);
  backdrop-filter: blur(10px);
  border: 1px solid rgba(255, 255, 255, 0.65);
  border-radius: 999px;
  padding: 8px 16px;
  box-shadow: 0 12px 30px rgba(15, 27, 22, 0.16);
  max-width: 94vw;
}
[data-theme="dark"] .l3d-hud-bottom {
  background: rgba(18, 32, 26, 0.88);
  border-color: rgba(124, 196, 160, 0.25);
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

.l3d-step-dot {
  padding: 4px 10px;
  border-radius: 999px;
  font-size: 0.74rem;
  font-weight: 700;
  border: 1px solid var(--border);
  background: var(--surface);
  color: var(--text-muted);
  cursor: pointer;
}
.l3d-step-dot.active {
  background: var(--coral);
  color: #fff;
  border-color: var(--coral);
}

@media (max-width: 768px) {
  .l3d-scroll-track { min-height: 390vh; }
  .l3d-hud-left { max-width: calc(100% - 28px); left: 14px; top: 12px; padding: 12px 14px; }
  .l3d-hud-bottom { bottom: 10px; padding: 6px 10px; }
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
.l3d-model-loader {
  position: absolute;
  right: 18%;
  top: 50%;
  transform: translateY(-50%);
  z-index: 12;
  background: rgba(255, 252, 246, 0.92);
  backdrop-filter: blur(12px);
  border: 1px solid rgba(255, 255, 255, 0.75);
  border-radius: 16px;
  padding: 14px 20px;
  box-shadow: 0 14px 34px rgba(15, 27, 22, 0.16);
  display: flex;
  align-items: center;
  gap: 12px;
  font-size: 0.86rem;
  font-weight: 700;
  color: var(--primary);
  transition: opacity 0.45s ease, visibility 0.45s ease;
}
[data-theme="dark"] .l3d-model-loader {
  background: rgba(18, 32, 26, 0.9);
  border-color: rgba(124, 196, 160, 0.25);
  color: #9DE0BC;
}
.l3d-model-loader.is-ready {
  opacity: 0;
  visibility: hidden;
  pointer-events: none;
}
@media (max-width: 991px) {
  .l3d-model-loader { right: 50%; transform: translate(50%, -50%); }
}
</style>

<div class="l3d-progress-bar" id="l3dProgress"></div>

<!-- FULL-STAGE FLOATING KERALA ISLAND 3D DIORAMA -->
<section class="l3d-scroll-track" id="l3dTrack">
  <div class="l3d-sticky-stage" id="l3dStickyStage">
    <div class="l3d-fullscreen-canvas" id="l3dCanvasBox">
      <div class="l3d-tilt-shift"></div>
      <div class="l3d-model-loader" id="l3dModelLoader">
        <i class="fas fa-cube fa-spin" style="color:var(--coral);font-size:1.15rem;"></i>
        <div>
          <div>Loading 3D Floating Island...</div>
          <div id="l3dLoadPct" style="font-size:0.74rem;color:var(--text-muted);font-weight:600;">Initializing scene</div>
        </div>
      </div>

      <!-- Left Narrative Card -->
      <div class="l3d-hud-left l3d-parallax-wrap" data-hud-parallax="0.8">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
          <span class="badge badge-success" id="storyBadge"><i class="fas fa-home"></i> Smart Kerala Living</span>
          <div style="display:flex;gap:6px;align-items:center;">
            <span class="badge badge-info" id="storyPct">0%</span>
            <a href="<?= BASE_URL ?>/index.php" class="btn btn-outline btn-sm" style="padding:2px 8px;font-size:0.72rem;">Standard</a>
          </div>
        </div>
        <h1 id="storyTitle">Welcome to Your Floating <span style="color:var(--coral);">Kerala Home</span></h1>
        <p id="storyDesc">
          Move your mouse to look around, then scroll to follow the path. The camera glides from the floating island through the open doorway and into your Kerala home.
        </p>

        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:10px;">
          <div class="l3d-mode-switch" role="group" aria-label="Rent or Sale">
            <button type="button" class="l3d-mode-btn active" data-mode="rent"><i class="fas fa-key"></i> Rent</button>
            <button type="button" class="l3d-mode-btn" data-mode="sale"><i class="fas fa-tag"></i> Sale</button>
          </div>
          <span style="font-weight:800;font-size:0.95rem;color:var(--primary);" id="islandPriceTag">₹24,000 / mo</span>
        </div>

        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <button type="button" id="playWalkBtn" class="btn btn-primary btn-sm"><i class="fas fa-play"></i> Auto-Walk</button>
          <a href="<?= BASE_URL ?>/public/browse.php" class="btn btn-outline btn-sm">Explore Properties &rarr;</a>
        </div>
      </div>

      <!-- Bottom Chapter & Controls Pill -->
      <div class="l3d-hud-bottom">
        <button type="button" class="l3d-step-dot active" data-p="0.02">1. Meadow Path</button>
        <button type="button" class="l3d-step-dot" data-p="0.28">2. Stone Steps</button>
        <button type="button" class="l3d-step-dot" data-p="0.52">3. Enter Home</button>
        <button type="button" class="l3d-step-dot" data-p="0.88">4. Inside Living Room</button>
        <span style="font-size:0.75rem;color:var(--text-muted);padding-left:6px;"><i class="fas fa-mouse"></i> Move to orbit · Scroll to enter</span>
      </div>
    </div>
  </div>
  <div class="l3d-track-seam"></div>
</section>

<!-- MULTI-LAYER PARALLAX ARCHITECTURE & RENT/SALE DEPTH BAND -->
<section class="l3d-parallax-band" id="l3dParallaxBand">
  <!-- Background Slow Parallax Clouds & Kerala Hills -->
  <div class="l3d-p-bg-cloud l3d-parallax-wrap" data-parallax="-0.22" style="width:260px;height:78px;top:14px;left:4%;"></div>
  <div class="l3d-p-bg-cloud l3d-parallax-wrap" data-parallax="-0.16" style="width:320px;height:90px;top:38px;right:6%;"></div>
  <div class="l3d-p-bg-cloud l3d-parallax-wrap" data-parallax="0.18" style="width:190px;height:62px;bottom:24px;left:42%;"></div>
  <div class="l3d-p-hills l3d-parallax-wrap" data-parallax="-0.10"></div>

  <div class="container" style="position:relative;z-index:2;">
    <div class="l3d-parallax-wrap anim-3d-rise" data-parallax="-0.06" style="text-align:center;max-width:660px;margin:0 auto 32px;">
      <span class="badge badge-coral" style="margin-bottom:8px;">Parallax Depth Layer</span>
      <h2 style="margin:0 0 8px;">Scroll Through Building, Rent &amp; Ownership</h2>
      <p style="margin:0;color:var(--text-muted);font-size:0.94rem;">
        Every scroll layer moves across near, mid, and far depth planes — connecting Kerala's floating diorama directly to live properties and AI valuations.
      </p>
    </div>

    <div class="l3d-p-grid">
      <div class="l3d-parallax-wrap" data-parallax="0.14">
        <div class="l3d-p-card anim-3d-rise">
          <div class="l3d-p-card-icon" style="background:rgba(33,78,61,0.12);color:var(--primary);"><i class="fas fa-home"></i></div>
          <h3 style="margin:0 0 6px;font-size:1.05rem;">Smart Kerala Rentals</h3>
          <p style="margin:0 0 12px;color:var(--text-muted);font-size:0.86rem;">Book physical visits, e-sign agreements, and pay monthly rent seamlessly across <?= (int)$stats['rent_props'] ?> active rental homes.</p>
          <a href="<?= BASE_URL ?>/public/browse.php?listing_type=rent" class="btn btn-outline btn-sm">Explore Rentals &rarr;</a>
        </div>
      </div>

      <div class="l3d-parallax-wrap" data-parallax="-0.08">
        <div class="l3d-p-card anim-3d-rise" style="transition-delay:90ms;">
          <div class="l3d-p-card-icon" style="background:rgba(240,106,78,0.14);color:var(--coral);"><i class="fas fa-building"></i></div>
          <h3 style="margin:0 0 6px;font-size:1.05rem;">Verified Building Sales</h3>
          <p style="margin:0 0 12px;color:var(--text-muted);font-size:0.86rem;">Compare residential houses and plots for outright purchase with AI fair-price estimates across <?= (int)$stats['sale_props'] ?> sale listings.</p>
          <a href="<?= BASE_URL ?>/public/browse.php?listing_type=sale" class="btn btn-outline btn-sm">Explore Sales &rarr;</a>
        </div>
      </div>

      <div class="l3d-parallax-wrap" data-parallax="0.18">
        <div class="l3d-p-card anim-3d-rise" style="transition-delay:180ms;">
          <div class="l3d-p-card-icon" style="background:rgba(245,158,11,0.15);color:#d97706;"><i class="fas fa-brain"></i></div>
          <h3 style="margin:0 0 6px;font-size:1.05rem;">25k Dataset AI Estimator</h3>
          <p style="margin:0 0 12px;color:var(--text-muted);font-size:0.86rem;">ML-powered rent &amp; hazard evaluation tuned for all 14 Kerala districts before you commit.</p>
          <a href="<?= BASE_URL ?>/public/calculators.php" class="btn btn-outline btn-sm">Open AI Tools &rarr;</a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- LIVE 3D RENT & SALE PROPERTY SHOWCASE -->
<section class="container" style="margin-top:52px;" id="l3dListings">
  <div class="anim-3d-rise" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
    <div>
      <span style="font-size:0.78rem;font-weight:800;color:var(--coral);text-transform:uppercase;letter-spacing:0.06em;">Verified Marketplace</span>
      <h2 style="margin:2px 0 0;">Live Properties for Rent &amp; Sale (<?= (int)$stats['total_props'] ?>)</h2>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <button type="button" class="btn btn-primary btn-sm l3d-filter-btn" data-filter="all">All (<?= count($featured) ?>)</button>
      <button type="button" class="btn btn-outline btn-sm l3d-filter-btn" data-filter="rent">For Rent (<?= (int)$stats['rent_props'] ?>)</button>
      <button type="button" class="btn btn-outline btn-sm l3d-filter-btn" data-filter="sale">For Sale (<?= (int)$stats['sale_props'] ?>)</button>
    </div>
  </div>

  <?php if (!$featured): ?>
    <div class="card anim-3d-rise"><p style="color:var(--text-muted);margin:0;">No approved properties found yet. <a href="<?= BASE_URL ?>/owner/add_property.php">List a property</a> to preview it here.</p></div>
  <?php else: ?>
    <div class="grid grid-4" id="l3dCardGrid">
      <?php foreach ($featured as $idx => $prop):
        $lType = ($prop['listing_type'] ?? 'rent') === 'sale' ? 'sale' : 'rent';
        $colParity = $idx % 4;
        $pSpeed = ($colParity === 0 || $colParity === 3) ? '0.09' : '-0.07';
      ?>
        <div class="l3d-parallax-wrap" data-parallax="<?= $pSpeed ?>" data-parallax-desktop="1" data-listing="<?= e($lType) ?>">
        <article class="l3d-prop-card anim-3d-rise" style="transition-delay:<?= min(280, ($idx % 4) * 70) ?>ms;" data-listing="<?= e($lType) ?>">
          <div class="l3d-prop-img-wrap">
            <img src="<?= e(property_image_url($prop['primary_image'])) ?>" alt="<?= e($prop['title']) ?>">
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
              <?= e($prop['locality']) ?>, <?= e($prop['district']) ?> &bull; <?= (int)$prop['bedrooms'] ?> BHK &bull; <?= (int)$prop['built_up_area'] ?> sqft
            </div>
            <a href="<?= BASE_URL ?>/public/property_details.php?id=<?= (int)$prop['id'] ?>" class="btn btn-outline btn-sm" style="width:100%;">
              Inspect Property &rarr;
            </a>
          </div>
        </article>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<!-- INTERACTIVE 3D RENT & SALE VALUATION PREVIEW -->
<section class="container" style="margin-top:52px;margin-bottom:64px;position:relative;">
  <div class="l3d-parallax-wrap" data-parallax="0.06">
  <div class="l3d-est-card anim-3d-rise" id="l3dEstCard">
    <div style="display:grid;grid-template-columns:1.2fr 1fr;gap:24px;align-items:center;">
      <div class="l3d-parallax-wrap" data-parallax="-0.04" data-parallax-desktop="1">
        <span class="badge badge-coral" style="margin-bottom:8px;">3D Interactive Estimator</span>
        <h2 style="margin:0 0 8px;color:#fff;">Instant Rent &amp; Building Sale Estimator</h2>
        <p style="margin:0 0 18px;color:#D5E2DB;font-size:0.92rem;">
          Slide built-up area and pick a Kerala district to compare estimated monthly rent vs. outright building sale value before opening the full AI 25k ML predictor.
        </p>
        <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
          <select id="estDistrict" class="form-control" style="max-width:210px;">
            <?php foreach (KERALA_DISTRICTS as $d): ?>
              <option value="<?= e($d) ?>" <?= $d === 'Ernakulam' ? 'selected' : '' ?>><?= e($d) ?></option>
            <?php endforeach; ?>
          </select>
          <label style="display:flex;align-items:center;gap:10px;font-size:0.88rem;">
            <span>Area: <strong id="estAreaLabel">1,200</strong> sq.ft</span>
            <input type="range" id="estAreaSlider" min="450" max="3500" step="50" value="1200">
          </label>
        </div>
      </div>
      <div class="l3d-parallax-wrap" data-parallax="0.05" data-parallax-desktop="1" style="background:rgba(255,255,255,0.1);border:1px solid rgba(255,255,255,0.2);border-radius:16px;padding:18px;">
        <div style="display:flex;justify-content:space-between;margin-bottom:10px;">
          <span>Est. Monthly Rent</span>
          <strong style="font-size:1.3rem;color:#FDE68A;" id="estRentVal">₹21,500/mo</strong>
        </div>
        <div style="display:flex;justify-content:space-between;margin-bottom:14px;">
          <span>Est. Sale Value</span>
          <strong style="font-size:1.3rem;color:#FDBA74;" id="estSaleVal">₹64.8 Lakhs</strong>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <a href="<?= BASE_URL ?>/public/calculators.php" class="btn btn-primary btn-sm">Open AI ML Predictor</a>
          <a href="<?= BASE_URL ?>/owner/add_property.php" class="btn btn-outline btn-sm" style="color:#fff !important;border-color:rgba(255,255,255,0.4);">List Property</a>
        </div>
      </div>
    </div>
  </div>
  </div>
</section>

<script type="importmap">
{
  "imports": {
    "three": "https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.module.js",
    "three/addons/": "https://cdn.jsdelivr.net/npm/three@0.160.0/examples/jsm/"
  }
}
</script>
<script type="module">
import * as THREE from 'three';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';

const box = document.getElementById('l3dCanvasBox');
const track = document.getElementById('l3dTrack');
const progressBar = document.getElementById('l3dProgress');
const storyTitle = document.getElementById('storyTitle');
const storyDesc = document.getElementById('storyDesc');
const storyBadge = document.getElementById('storyBadge');
const storyPct = document.getElementById('storyPct');
const playWalkBtn = document.getElementById('playWalkBtn');
const stepDots = Array.from(document.querySelectorAll('.l3d-step-dot'));
const islandPriceTag = document.getElementById('islandPriceTag');
const modelLoaderEl = document.getElementById('l3dModelLoader');
const loadPctEl = document.getElementById('l3dLoadPct');

const isDark = () => document.documentElement.getAttribute('data-theme') === 'dark';

// --- THREE.JS HYPER-REALISTIC MODEL.GLB FLOATING KERALA DIORAMA ---
const scene = new THREE.Scene();
scene.fog = new THREE.FogExp2(isDark() ? 0x112530 : 0xd9edf5, 0.0036);

const camera = new THREE.PerspectiveCamera(38, box.clientWidth / box.clientHeight, 0.1, 220);
camera.position.set(-8.5, 10.5, 34.5);

const renderer = new THREE.WebGLRenderer({
  antialias: true,
  alpha: true,
  powerPreference: 'high-performance'
});
renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
renderer.outputColorSpace = THREE.SRGBColorSpace;
renderer.shadowMap.enabled = true;
renderer.shadowMap.type = THREE.PCFSoftShadowMap;
renderer.toneMapping = THREE.ACESFilmicToneMapping;
renderer.toneMappingExposure = 1.06;
renderer.domElement.setAttribute('aria-label', 'Interactive 3D Kerala home diorama. Move your pointer to look around and scroll to walk inside.');
box.prepend(renderer.domElement);

// Physically-Based Global Illumination Environment (RoomEnvironment IBL)
const pmremGenerator = new THREE.PMREMGenerator(renderer);
scene.environment = pmremGenerator.fromScene(new RoomEnvironment(renderer), 0.04).texture;
scene.environmentIntensity = 0.68;

let lastOffsetFrac = -99;
let lastFovDeg = 38;
function setCameraFraming(offsetFrac = 0.14, fovDeg = 38) {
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

// Realistic Daylight Sun, Sky Bounce & Warm Architectural Fill
const hemiLight = new THREE.HemisphereLight(0xf2f8ff, 0x765d43, 0.95);
scene.add(hemiLight);

const sunLight = new THREE.DirectionalLight(0xfff0d4, 2.45);
sunLight.position.set(14, 22, 16);
sunLight.castShadow = true;
sunLight.shadow.mapSize.set(2048, 2048);
sunLight.shadow.camera.near = 2;
sunLight.shadow.camera.far = 75;
const sd = 14;
sunLight.shadow.camera.left = -sd;
sunLight.shadow.camera.right = sd;
sunLight.shadow.camera.top = sd;
sunLight.shadow.camera.bottom = -sd;
sunLight.shadow.bias = -0.0004;
scene.add(sunLight);

const fillLight = new THREE.DirectionalLight(0xc7e6ff, 0.55);
fillLight.position.set(-16, 9, 10);
scene.add(fillLight);

const skyRim = new THREE.DirectionalLight(0xd9f0ff, 0.42);
skyRim.position.set(-8, 12, -16);
scene.add(skyRim);

// Procedural PBR Textures (Floor Planks, Lime Plaster, Meadow Grass, Cliff Stone)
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

const grassTex = makeCanvasTex(256, (ctx, s) => {
  ctx.fillStyle = '#6c953c';
  ctx.fillRect(0, 0, s, s);
  for (let i = 0; i < 1400; i++) {
    ctx.fillStyle = i % 3 === 0 ? '#5c8332' : (i % 2 ? '#7ea749' : '#8ab453');
    ctx.fillRect((i * 73) % s, (i * 137) % s, 2, 4);
  }
}, 2, 2);

const rockTex = makeCanvasTex(256, (ctx, s) => {
  ctx.fillStyle = '#6c4d38';
  ctx.fillRect(0, 0, s, s);
  for (let i = 0; i < 300; i++) {
    ctx.fillStyle = i % 2 ? 'rgba(35,24,18,0.16)' : 'rgba(205,168,125,0.12)';
    ctx.fillRect((i * 61) % s, (i * 97) % s, 6 + (i % 8), 6 + (i % 6));
  }
}, 2, 2);

const stoneTex = makeCanvasTex(256, (ctx, s) => {
  ctx.fillStyle = '#b9b1a2'; ctx.fillRect(0, 0, s, s);
  for (let i = 0; i < 900; i++) {
    ctx.fillStyle = i % 2 ? 'rgba(255,255,255,0.16)' : 'rgba(65,55,45,0.12)';
    ctx.fillRect((i * 41) % s, (i * 53) % s, 2, 2);
  }
}, 1, 1);

const plasterTex = makeCanvasTex(512, (ctx, s) => {
  ctx.fillStyle = '#efe5d3'; ctx.fillRect(0, 0, s, s);
  for (let i = 0; i < 4200; i++) {
    const a = 0.02 + (i % 6) * 0.006;
    ctx.fillStyle = i % 2 ? `rgba(255,255,255,${a})` : `rgba(116,91,62,${a})`;
    ctx.fillRect((i * 79) % s, (i * 131) % s, 2, 2);
  }
}, 2, 2);

const woodTex = makeCanvasTex(512, (ctx, s) => {
  const g = ctx.createLinearGradient(0, 0, 0, s);
  g.addColorStop(0, '#784e2e'); g.addColorStop(0.5, '#5b3920'); g.addColorStop(1, '#855836');
  ctx.fillStyle = g; ctx.fillRect(0, 0, s, s);
  for (let i = 0; i < 160; i++) {
    const y = (i * 37) % s;
    ctx.strokeStyle = i % 3 ? 'rgba(32,16,8,0.18)' : 'rgba(231,184,128,0.13)';
    ctx.lineWidth = 0.8 + (i % 3) * 0.4;
    ctx.beginPath(); ctx.moveTo(0, y); ctx.bezierCurveTo(s * 0.3, y - 5, s * 0.7, y + 5, s, y - 2); ctx.stroke();
  }
  ctx.strokeStyle = 'rgba(28, 14, 6, 0.32)';
  ctx.lineWidth = 2;
  for (let r = 1; r < 6; r++) {
    ctx.beginPath(); ctx.moveTo(0, (r * s) / 6); ctx.lineTo(s, (r * s) / 6); ctx.stroke();
  }
}, 3, 2);

const clayMat = (color, roughness = 0.82) => new THREE.MeshStandardMaterial({ color, roughness, metalness: 0.02 });
const grassMat = new THREE.MeshStandardMaterial({ map: grassTex, bumpMap: grassTex, bumpScale: 0.04, roughness: 0.96, metalness: 0 });
const stoneMat = new THREE.MeshStandardMaterial({ map: stoneTex, bumpMap: stoneTex, bumpScale: 0.03, roughness: 0.9, metalness: 0.02 });
const farRockMat = new THREE.MeshStandardMaterial({ map: rockTex, bumpMap: rockTex, bumpScale: 0.1, roughness: 0.96, metalness: 0 });
const wallCreamMat = new THREE.MeshStandardMaterial({ color: 0xffffff, map: plasterTex, bumpMap: plasterTex, bumpScale: 0.015, roughness: 0.88, metalness: 0 });
const teakWoodMat = new THREE.MeshStandardMaterial({ map: woodTex, bumpMap: woodTex, bumpScale: 0.025, roughness: 0.62, metalness: 0.04 });
const woodFloorMat = new THREE.MeshStandardMaterial({ map: woodTex, bumpMap: woodTex, bumpScale: 0.02, roughness: 0.44, metalness: 0.05 });
const potMat = clayMat(0xa84e35, 0.82);
const shrubMat = clayMat(0x3f7835, 0.92);
const winGlowMat = new THREE.MeshStandardMaterial({ color: 0xffe6a3, emissive: 0xffa838, emissiveIntensity: 0.55, roughness: 0.45 });

// Master Floating Island Group (houses model.glb + animated character + interior)
const islandGroup = new THREE.Group();
scene.add(islandGroup);
const M_SCALE = 10.0;

// 1. Load the user's high-resolution model.glb floating island & open its doorway + interior
const gltfLoader = new GLTFLoader();
const maxAniso = renderer.capabilities.getMaxAnisotropy();

gltfLoader.load(
  `${window.APP_BASE_URL}/model.glb`,
  (gltf) => {
    const root = gltf.scene;
    root.traverse((obj) => {
      if (!obj.isMesh || !obj.geometry) return;
      const geom = obj.geometry;
      const posAttr = geom.attributes.position;
      const idxAttr = geom.index;

      // Single fast index pass: remove static baked statue, carve open the doorway & hollow stray room artifacts
      if (idxAttr && posAttr) {
        const idxArr = idxAttr.array;
        const posArr = posAttr.array;
        const kept = new Uint32Array(idxArr.length);
        let writePos = 0;

        for (let i = 0; i < idxArr.length; i += 3) {
          const ia = idxArr[i], ib = idxArr[i + 1], ic = idxArr[i + 2];
          const cx = (posArr[ia * 3] + posArr[ib * 3] + posArr[ic * 3]) / 3;
          const cy = (posArr[ia * 3 + 1] + posArr[ib * 3 + 1] + posArr[ic * 3 + 1]) / 3;
          const cz = (posArr[ia * 3 + 2] + posArr[ib * 3 + 2] + posArr[ic * 3 + 2]) / 3;

          const inBakedBoy = (cx >= -0.345 && cx <= -0.152 && cy >= 0.025 && cy <= 0.355 && cz >= 0.415 && cz <= 0.635);
          const inDoorway = (cx >= -0.015 && cx <= 0.138 && cy >= 0.062 && cy <= 0.228 && cz >= -0.045 && cz <= 0.055);
          const inInteriorVoid = (cx >= -0.25 && cx <= 0.37 && cy >= 0.072 && cy <= 0.255 && cz >= -0.43 && cz <= -0.025);

          if (!inBakedBoy && !inDoorway && !inInteriorVoid) {
            kept[writePos++] = ia;
            kept[writePos++] = ib;
            kept[writePos++] = ic;
          }
        }
        geom.setIndex(new THREE.BufferAttribute(kept.subarray(0, writePos), 1));
      }

      if (obj.material) {
        obj.material.roughness = 0.84;
        obj.material.metalness = 0.02;
        if (obj.material.map) {
          obj.material.map.anisotropy = maxAniso;
          obj.material.map.needsUpdate = true;
        }
      }
      obj.castShadow = true;
      obj.receiveShadow = true;
    });

    root.scale.setScalar(M_SCALE);
    islandGroup.add(root);
    if (modelLoaderEl) modelLoaderEl.classList.add('is-ready');
  },
  (xhr) => {
    if (!loadPctEl) return;
    if (xhr.total > 0) {
      const pct = Math.min(99, Math.round((xhr.loaded / xhr.total) * 100));
      loadPctEl.textContent = `${pct}% (${(xhr.loaded / 1048576).toFixed(1)} MB)`;
    } else if (xhr.loaded > 0) {
      loadPctEl.textContent = `${(xhr.loaded / 1048576).toFixed(1)} MB loaded`;
    }
  },
  (err) => {
    console.warn('Could not load model.glb:', err);
    if (loadPctEl) loadPctEl.textContent = '3D model load failed';
  }
);

// Ground stepping pad cleanly blending the removed static statue footprint under the live character
const startStonePad = new THREE.Mesh(new THREE.CylinderGeometry(0.95, 1.05, 0.06, 18), grassMat);
startStonePad.position.set(-2.45, 0.08, 5.10);
startStonePad.receiveShadow = true;
islandGroup.add(startStonePad);

const startPaver = new THREE.Mesh(new THREE.CylinderGeometry(0.42, 0.45, 0.05, 9), stoneMat);
startPaver.position.set(-2.45, 0.11, 5.10);
startPaver.receiveShadow = true;
islandGroup.add(startPaver);

// 2. Real Hinged Wooden Teak Front Door mounted inside the carved doorway of model.glb (X=-0.15..+1.35, Z=+0.16)
const doorJambL = new THREE.Mesh(new THREE.BoxGeometry(0.10, 1.66, 0.22), teakWoodMat);
doorJambL.position.set(-0.15, 1.45, 0.16);
const doorJambR = new THREE.Mesh(new THREE.BoxGeometry(0.10, 1.66, 0.22), teakWoodMat);
doorJambR.position.set(1.35, 1.45, 0.16);
const doorHeaderBeam = new THREE.Mesh(new THREE.BoxGeometry(1.60, 0.10, 0.22), teakWoodMat);
doorHeaderBeam.position.set(0.60, 2.28, 0.16);
islandGroup.add(doorJambL, doorJambR, doorHeaderBeam);

const doorPivot = new THREE.Group();
doorPivot.position.set(-0.10, 0.62, 0.16);
const doorLeaf = new THREE.Mesh(new THREE.BoxGeometry(1.42, 1.63, 0.075), teakWoodMat);
doorLeaf.position.set(0.71, 0.815, 0);
doorLeaf.castShadow = true;
const doorPanelInset = new THREE.Mesh(new THREE.BoxGeometry(1.06, 1.24, 0.095), clayMat(0x52311a, 0.65));
doorPanelInset.position.set(0.71, 0.82, 0);
const doorKnobF = new THREE.Mesh(new THREE.SphereGeometry(0.05, 12, 12), clayMat(0xfbbf24, 0.25));
doorKnobF.position.set(1.26, 0.80, 0.06);
const doorKnobB = new THREE.Mesh(new THREE.SphereGeometry(0.05, 12, 12), clayMat(0xfbbf24, 0.25));
doorKnobB.position.set(1.26, 0.80, -0.06);
doorPivot.add(doorLeaf, doorPanelInset, doorKnobF, doorKnobB);
islandGroup.add(doorPivot);

const verandaLight = new THREE.PointLight(0xffbe6b, 1.4, 8);
verandaLight.position.set(0.60, 2.05, 1.45);
islandGroup.add(verandaLight);

// 3. Hyper-Realistic Furnished Kerala Living Room strictly inside model.glb house shell (X: -2.75..+3.80, Y: 0.62..2.58, Z: -4.40..-0.06)
const interiorGroup = new THREE.Group();
islandGroup.add(interiorGroup);

const interiorLight = new THREE.PointLight(0xffcf88, 2.8, 12);
interiorLight.position.set(0.55, 2.25, -2.0);
interiorLight.castShadow = false;
interiorGroup.add(interiorLight);

const roomFillLight = new THREE.PointLight(0xfff1d6, 1.2, 10);
roomFillLight.position.set(-1.5, 2.1, -3.2);
interiorGroup.add(roomFillLight);

// Polished Teak Floor & Exposed-Beam Plaster Ceiling
const roomFloor = new THREE.Mesh(new THREE.BoxGeometry(6.55, 0.06, 4.34), woodFloorMat);
roomFloor.position.set(0.525, 0.59, -2.23);
roomFloor.receiveShadow = true;
interiorGroup.add(roomFloor);

const roomCeiling = new THREE.Mesh(new THREE.BoxGeometry(6.58, 0.12, 4.38), wallCreamMat);
roomCeiling.position.set(0.525, 2.62, -2.23);
interiorGroup.add(roomCeiling);
for (let bz = -3.8; bz <= -0.5; bz += 0.82) {
  const beam = new THREE.Mesh(new THREE.BoxGeometry(6.48, 0.08, 0.10), teakWoodMat);
  beam.position.set(0.525, 2.52, bz);
  interiorGroup.add(beam);
}

// Interior Lime-Plaster Perimeter Walls (Front Wall split around Open Doorway X=-0.15..+1.35)
const iBackWallL = new THREE.Mesh(new THREE.BoxGeometry(2.55, 2.0, 0.12), wallCreamMat);
iBackWallL.position.set(-1.48, 1.60, -4.38);
const iBackWallR = new THREE.Mesh(new THREE.BoxGeometry(2.55, 2.0, 0.12), wallCreamMat);
iBackWallR.position.set(2.52, 1.60, -4.38);
const iBackLow = new THREE.Mesh(new THREE.BoxGeometry(1.5, 0.72, 0.12), wallCreamMat);
iBackLow.position.set(0.52, 0.96, -4.38);
const iBackTop = new THREE.Mesh(new THREE.BoxGeometry(1.5, 0.40, 0.12), wallCreamMat);
iBackTop.position.set(0.52, 2.40, -4.38);
const backGardenWindow = new THREE.Mesh(
  new THREE.PlaneGeometry(1.42, 0.92),
  new THREE.MeshBasicMaterial({ color: 0xfff7dc, transparent: true, opacity: 0.76, side: THREE.DoubleSide })
);
backGardenWindow.position.set(0.52, 1.76, -4.37);
interiorGroup.add(iBackWallL, iBackWallR, iBackLow, iBackTop, backGardenWindow);

const iLeftWall = new THREE.Mesh(new THREE.BoxGeometry(0.12, 2.0, 4.36), wallCreamMat);
iLeftWall.position.set(-2.74, 1.60, -2.23);
const iRightWall = new THREE.Mesh(new THREE.BoxGeometry(0.12, 2.0, 4.36), wallCreamMat);
iRightWall.position.set(3.78, 1.60, -2.23);
const rightSideGlowWin = new THREE.Mesh(
  new THREE.PlaneGeometry(1.25, 0.85),
  new THREE.MeshBasicMaterial({ color: 0xfff4d4, transparent: true, opacity: 0.72 })
);
rightSideGlowWin.rotation.y = -Math.PI / 2;
rightSideGlowWin.position.set(3.71, 1.68, -2.15);
interiorGroup.add(iLeftWall, iRightWall, rightSideGlowWin);

// Interior Front Wall Split Around Doorway (X=-0.15..+1.35)
const iFrontL = new THREE.Mesh(new THREE.BoxGeometry(2.62, 2.0, 0.12), wallCreamMat);
iFrontL.position.set(-1.46, 1.60, -0.06);
const iFrontR = new THREE.Mesh(new THREE.BoxGeometry(2.45, 2.0, 0.12), wallCreamMat);
iFrontR.position.set(2.58, 1.60, -0.06);
const iFrontHeader = new THREE.Mesh(new THREE.BoxGeometry(1.56, 0.34, 0.12), wallCreamMat);
iFrontHeader.position.set(0.60, 2.43, -0.06);
interiorGroup.add(iFrontL, iFrontR, iFrontHeader);

// Living Room Furniture: Woven Rug, Plush Sofa, Coffee Table, Lamp, Plants & Stairs
const rugMat = clayMat(0xb94d32, 0.94);
const rugCenterMat = clayMat(0xf3ead4, 0.95);
const rugOuter = new THREE.Mesh(new THREE.BoxGeometry(2.9, 0.02, 2.05), rugMat);
rugOuter.position.set(0.35, 0.63, -2.25);
const rugInner = new THREE.Mesh(new THREE.BoxGeometry(2.45, 0.025, 1.65), rugCenterMat);
rugInner.position.set(0.35, 0.633, -2.25);
interiorGroup.add(rugOuter, rugInner);

const cushionMat = new THREE.MeshPhysicalMaterial({ color: 0xf7f0df, roughness: 0.88, sheen: 0.5, sheenColor: 0xffffff });
const sofaFrame = new THREE.Mesh(new THREE.BoxGeometry(2.25, 0.28, 0.88), teakWoodMat);
sofaFrame.position.set(-1.05, 0.76, -3.55);
const sofaBack = new THREE.Mesh(new THREE.BoxGeometry(2.25, 0.65, 0.18), cushionMat);
sofaBack.position.set(-1.05, 1.15, -3.90);
const sofaSeatL = new THREE.Mesh(new THREE.BoxGeometry(1.02, 0.18, 0.74), cushionMat);
sofaSeatL.position.set(-1.58, 0.95, -3.50);
const sofaSeatR = new THREE.Mesh(new THREE.BoxGeometry(1.02, 0.18, 0.74), cushionMat);
sofaSeatR.position.set(-0.52, 0.95, -3.50);
const pillow1 = new THREE.Mesh(new THREE.BoxGeometry(0.34, 0.30, 0.14), clayMat(0xd96443, 0.82));
pillow1.position.set(-1.72, 1.16, -3.70); pillow1.rotation.z = 0.2;
const pillow2 = new THREE.Mesh(new THREE.BoxGeometry(0.34, 0.30, 0.14), clayMat(0x217a4b, 0.82));
pillow2.position.set(-0.38, 1.16, -3.70); pillow2.rotation.z = -0.2;
interiorGroup.add(sofaFrame, sofaBack, sofaSeatL, sofaSeatR, pillow1, pillow2);

// Coffee Table & Ceramic Tea Set
const tableTop = new THREE.Mesh(new THREE.BoxGeometry(1.25, 0.07, 0.74), teakWoodMat);
tableTop.position.set(-0.15, 0.96, -2.35);
const tableBase = new THREE.Mesh(new THREE.BoxGeometry(0.95, 0.32, 0.52), teakWoodMat);
tableBase.position.set(-0.15, 0.78, -2.35);
const kettle = new THREE.Mesh(new THREE.SphereGeometry(0.095, 12, 12), clayMat(0xc55434, 0.35));
kettle.position.set(-0.26, 1.06, -2.32);
const cup = new THREE.Mesh(new THREE.CylinderGeometry(0.05, 0.038, 0.075, 10), clayMat(0xffffff, 0.25));
cup.position.set(0.02, 1.03, -2.40);
interiorGroup.add(tableTop, tableBase, kettle, cup);

// Credenza + Wall Painting + Brass Hanging Pendant Lamp + Corner Floor Lamp
const credenza = new THREE.Mesh(new THREE.BoxGeometry(1.55, 0.52, 0.46), teakWoodMat);
credenza.position.set(1.65, 0.88, -4.06);
const artFrame = new THREE.Mesh(new THREE.BoxGeometry(1.12, 0.72, 0.06), teakWoodMat);
artFrame.position.set(-1.05, 1.88, -4.29);
const artCanvas = new THREE.Mesh(new THREE.PlaneGeometry(0.96, 0.56), clayMat(0xea9a3d, 0.65));
artCanvas.position.set(-1.05, 1.88, -4.25);
const pCord = new THREE.Mesh(new THREE.CylinderGeometry(0.015, 0.015, 0.56, 6), teakWoodMat);
pCord.position.set(0.45, 2.34, -2.15);
const pShade = new THREE.Mesh(new THREE.ConeGeometry(0.30, 0.22, 16), winGlowMat);
pShade.position.set(0.45, 2.06, -2.15);
interiorGroup.add(credenza, artFrame, artCanvas, pCord, pShade);

// Ascending Wooden Staircase on Right-Back Wall
for (let st = 0; st < 7; st++) {
  const sStep = new THREE.Mesh(new THREE.BoxGeometry(0.86, 0.16, 0.34), teakWoodMat);
  sStep.position.set(3.15, 0.72 + st * 0.26, -1.65 - st * 0.34);
  interiorGroup.add(sStep);
}

// Indoor Potted Tropical Plants
for (const [px, pz] of [[-2.25, -0.85], [-2.25, -3.75], [3.15, -0.75]]) {
  const iPot = new THREE.Mesh(new THREE.CylinderGeometry(0.20, 0.14, 0.34, 10), potMat);
  iPot.position.set(px, 0.78, pz);
  const iPlant = new THREE.Mesh(new THREE.SphereGeometry(0.30, 10, 10), shrubMat);
  iPlant.scale.set(1.1, 1.25, 1.1);
  iPlant.position.set(px, 1.12, pz);
  interiorGroup.add(iPot, iPlant);
}

// 4. Curved Walk Path Aligned Exactly to model.glb Stone Walkway, 3 Porch Steps & Open Doorway
const pathCurve = new THREE.CatmullRomCurve3([
  new THREE.Vector3(-2.45, 0.09, 5.10),
  new THREE.Vector3(-1.10, 0.09, 4.45),
  new THREE.Vector3(0.52, 0.10, 3.55),
  new THREE.Vector3(0.60, 0.28, 2.78),
  new THREE.Vector3(0.60, 0.48, 2.00),
  new THREE.Vector3(0.60, 0.61, 1.25),
  new THREE.Vector3(0.60, 0.62, 0.15),
  new THREE.Vector3(0.55, 0.63, -1.65),
  new THREE.Vector3(0.25, 0.63, -2.35)
]);

// 5. Shimmering Waterfall Droplets & Mist over model.glb's Front-Left Cliff Waterfall
const fallParticles = [];
const foamMat = new THREE.MeshBasicMaterial({ color: 0xecfeff, transparent: true, opacity: 0.72 });
for (let i = 0; i < 32; i++) {
  const drop = new THREE.Mesh(new THREE.SphereGeometry(0.04 + (i % 4) * 0.022, 8, 8), foamMat);
  drop.userData = {
    baseX: -0.75 + ((i % 7) - 3) * 0.24,
    baseZ: 6.28 + (i % 3) * 0.16,
    phase: i * 0.17
  };
  islandGroup.add(drop);
  fallParticles.push(drop);
}

// 6. HYPER-REALISTIC ARTICULATED 3D WALKING CHARACTER (Anatomical Knee/Elbow/Spine Rig + PBR Skin & Cloth)
const boyGroup = new THREE.Group();
islandGroup.add(boyGroup);

const skinMat = new THREE.MeshPhysicalMaterial({
  color: 0xf1bfa0, roughness: 0.56, metalness: 0.01, clearcoat: 0.14, clearcoatRoughness: 0.65, sheen: 0.35, sheenColor: 0xffd1b8
});
const cheekMat = new THREE.MeshPhysicalMaterial({ color: 0xea857e, roughness: 0.68, sheen: 0.3 });
const hairMat = new THREE.MeshStandardMaterial({ color: 0x1c1512, roughness: 0.62, metalness: 0.04 });
const jacketMat = new THREE.MeshPhysicalMaterial({ color: 0xd99b26, roughness: 0.78, sheen: 0.55, sheenColor: 0xfde68a });
const shirtMat = new THREE.MeshPhysicalMaterial({ color: 0xf6f0e2, roughness: 0.84, sheen: 0.4 });
const jeansMat = new THREE.MeshPhysicalMaterial({ color: 0x223e68, roughness: 0.88, sheen: 0.35 });
const sneakerMat = new THREE.MeshStandardMaterial({ color: 0xf8fafc, roughness: 0.42, metalness: 0.02 });
const soleMat = new THREE.MeshStandardMaterial({ color: 0xd6d3cd, roughness: 0.75 });

// Pelvis Root (height ~ 0.62 above ground for natural ~1.36 unit human proportion)
const pelvisGroup = new THREE.Group();
pelvisGroup.position.set(0, 0.60, 0);
boyGroup.add(pelvisGroup);

const pelvisMesh = new THREE.Mesh(new THREE.SphereGeometry(0.14, 16, 14), jeansMat);
pelvisMesh.scale.set(1.18, 0.85, 0.92);
pelvisMesh.castShadow = true;
pelvisGroup.add(pelvisMesh);

// Articulated Spine / Torso (counter-rotates against hips for natural gait!)
const torsoGroup = new THREE.Group();
torsoGroup.position.set(0, 0.06, 0);
pelvisGroup.add(torsoGroup);

const innerShirt = new THREE.Mesh(new THREE.CapsuleGeometry(0.145, 0.22, 8, 16), shirtMat);
innerShirt.scale.set(1.05, 1.0, 0.82);
innerShirt.position.set(0, 0.19, 0);
innerShirt.castShadow = true;
torsoGroup.add(innerShirt);

const jacketShell = new THREE.Mesh(new THREE.CylinderGeometry(0.155, 0.175, 0.36, 18, 1, false, 0.42, Math.PI * 1.72), jacketMat);
jacketShell.position.set(0, 0.19, -0.015);
jacketShell.rotation.y = Math.PI * 0.64;
jacketShell.castShadow = true;
torsoGroup.add(jacketShell);

for (const side of [-1, 1]) {
  const lapel = new THREE.Mesh(new THREE.BoxGeometry(0.055, 0.18, 0.04), jacketMat);
  lapel.position.set(side * 0.085, 0.28, 0.11);
  lapel.rotation.z = side * -0.18;
  torsoGroup.add(lapel);
}

// Neck & Expressive Head (Corneal Gloss Eyes, Eyelids, Nose Bridge, Ears, Layered Hair)
const neckGroup = new THREE.Group();
neckGroup.position.set(0, 0.37, 0.01);
torsoGroup.add(neckGroup);

const neckMesh = new THREE.Mesh(new THREE.CylinderGeometry(0.055, 0.065, 0.09, 12), skinMat);
neckMesh.position.y = 0.03;
neckGroup.add(neckMesh);

const headGroup = new THREE.Group();
headGroup.position.set(0, 0.16, 0.01);
neckGroup.add(headGroup);

const cranium = new THREE.Mesh(new THREE.SphereGeometry(0.165, 22, 20), skinMat);
cranium.scale.set(0.98, 1.06, 0.98);
cranium.castShadow = true;
headGroup.add(cranium);

const chin = new THREE.Mesh(new THREE.SphereGeometry(0.085, 14, 12), skinMat);
chin.position.set(0, -0.085, 0.08);
headGroup.add(chin);

for (const side of [-1, 1]) {
  const ear = new THREE.Mesh(new THREE.SphereGeometry(0.035, 10, 10), skinMat);
  ear.scale.set(0.55, 1.0, 0.75);
  ear.position.set(side * 0.16, -0.01, -0.01);
  headGroup.add(ear);

  const cheek = new THREE.Mesh(new THREE.SphereGeometry(0.048, 10, 10), cheekMat);
  cheek.scale.set(1.1, 0.75, 0.65);
  cheek.position.set(side * 0.09, -0.04, 0.125);
  headGroup.add(cheek);

  const sclera = new THREE.Mesh(new THREE.SphereGeometry(0.028, 12, 12), clayMat(0xfefefe, 0.25));
  sclera.position.set(side * 0.058, 0.015, 0.142);
  headGroup.add(sclera);

  const iris = new THREE.Mesh(new THREE.SphereGeometry(0.017, 10, 10), new THREE.MeshPhysicalMaterial({ color: 0x1b1410, roughness: 0.08, clearcoat: 1.0 }));
  iris.position.set(side * 0.058, 0.015, 0.158);
  headGroup.add(iris);

  const brow = new THREE.Mesh(new THREE.BoxGeometry(0.048, 0.012, 0.015), hairMat);
  brow.position.set(side * 0.058, 0.054, 0.155);
  brow.rotation.z = side * -0.08;
  headGroup.add(brow);
}

const noseBridge = new THREE.Mesh(new THREE.SphereGeometry(0.023, 10, 10), skinMat);
noseBridge.scale.set(0.85, 1.1, 1.15);
noseBridge.position.set(0, -0.015, 0.166);
headGroup.add(noseBridge);

const hairDome = new THREE.Mesh(new THREE.SphereGeometry(0.172, 18, 16), hairMat);
hairDome.position.set(0, 0.038, -0.022);
hairDome.scale.set(1.03, 0.96, 1.04);
hairDome.castShadow = true;
headGroup.add(hairDome);

[
  [-0.08, 0.14, 0.09, 0.068], [0.02, 0.16, 0.10, 0.072], [0.09, 0.13, 0.07, 0.062],
  [-0.13, 0.08, 0.02, 0.064], [0.13, 0.08, 0.01, 0.062], [-0.04, 0.13, -0.11, 0.072], [0.06, 0.12, -0.11, 0.068]
].forEach(([hx, hy, hz, hr]) => {
  const curl = new THREE.Mesh(new THREE.SphereGeometry(hr, 10, 10), hairMat);
  curl.position.set(hx, hy, hz);
  headGroup.add(curl);
});

// Articulated Arms (Shoulder -> Upper Arm -> Elbow Joint -> Forearm -> Hand + Smartphone/Smart-Key)
function buildArm(side) {
  const shoulder = new THREE.Group();
  shoulder.position.set(side * 0.195, 0.31, 0);
  const upperArm = new THREE.Mesh(new THREE.CapsuleGeometry(0.052, 0.16, 6, 12), jacketMat);
  upperArm.position.y = -0.10;
  upperArm.castShadow = true;
  shoulder.add(upperArm);

  const elbow = new THREE.Group();
  elbow.position.set(0, -0.20, 0);
  shoulder.add(elbow);

  const forearm = new THREE.Mesh(new THREE.CapsuleGeometry(0.044, 0.15, 6, 12), jacketMat);
  forearm.position.y = -0.09;
  forearm.castShadow = true;
  const hand = new THREE.Mesh(new THREE.SphereGeometry(0.042, 12, 10), skinMat);
  hand.scale.set(0.9, 1.15, 0.8);
  hand.position.y = -0.19;
  elbow.add(forearm, hand);

  if (side > 0) {
    const phone = new THREE.Mesh(
      new THREE.BoxGeometry(0.038, 0.07, 0.012),
      new THREE.MeshStandardMaterial({ color: 0x0f172a, emissive: 0x38bdf8, emissiveIntensity: 0.9, roughness: 0.2 })
    );
    phone.position.set(0, -0.20, 0.036);
    phone.rotation.x = -0.5;
    elbow.add(phone);
  }
  torsoGroup.add(shoulder);
  return { shoulder, elbow };
}
const armL = buildArm(-1);
const armR = buildArm(1);

// Articulated Legs (Hip -> Thigh -> Knee Joint -> Calf -> Ankle Joint -> Sculpted Sneaker)
function buildLeg(side) {
  const hip = new THREE.Group();
  hip.position.set(side * 0.088, -0.02, 0);
  const thigh = new THREE.Mesh(new THREE.CapsuleGeometry(0.064, 0.17, 6, 12), jeansMat);
  thigh.position.y = -0.11;
  thigh.castShadow = true;
  hip.add(thigh);

  const knee = new THREE.Group();
  knee.position.set(0, -0.23, 0);
  hip.add(knee);

  const calf = new THREE.Mesh(new THREE.CapsuleGeometry(0.052, 0.17, 6, 12), jeansMat);
  calf.position.y = -0.11;
  calf.castShadow = true;
  const cuff = new THREE.Mesh(new THREE.CylinderGeometry(0.056, 0.056, 0.035, 12), clayMat(0x1b3254, 0.9));
  cuff.position.y = -0.21;
  knee.add(calf, cuff);

  const ankle = new THREE.Group();
  ankle.position.set(0, -0.24, 0);
  knee.add(ankle);

  const shoeUpper = new THREE.Mesh(new THREE.BoxGeometry(0.095, 0.065, 0.165), sneakerMat);
  shoeUpper.position.set(0, -0.035, 0.035);
  shoeUpper.castShadow = true;
  const shoeSole = new THREE.Mesh(new THREE.BoxGeometry(0.10, 0.025, 0.175), soleMat);
  shoeSole.position.set(0, -0.072, 0.035);
  ankle.add(shoeUpper, shoeSole);

  pelvisGroup.add(hip);
  return { hip, knee, ankle };
}
const legL = buildLeg(-1);
const legR = buildLeg(1);

// 7. Multi-Depth Soft Pastel Sky Clouds & Distant Mini-Islets for Parallax Scrolling
const cloudGroups = [];
const cloudMat = clayMat(0xffffff, 0.96);
cloudMat.transparent = true;
cloudMat.opacity = 0.85;
// Tucked around lower sky & far horizon framing the zoomed-out island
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
  const bot = new THREE.Mesh(new THREE.ConeGeometry(2.0, 2.4, 8), farRockMat);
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
let lastStoryStep = -1;

// Pointer parallax is measured against the 3D stage, not the whole browser window.
// That keeps the island's response subtle and predictable while the page scrolls.
box.addEventListener('pointermove', (e) => {
  if (e.pointerType === 'touch') return;
  const rect = box.getBoundingClientRect();
  pointerNormX = THREE.MathUtils.clamp(((e.clientX - rect.left) / Math.max(1, rect.width) - 0.5) * 2, -1, 1);
  pointerNormY = THREE.MathUtils.clamp(((e.clientY - rect.top) / Math.max(1, rect.height) - 0.5) * 2, -1, 1);
}, { passive: true });

box.addEventListener('pointerleave', () => {
  pointerNormX = 0;
  pointerNormY = 0;
}, { passive: true });

function updateStoryUI(p) {
  const pct = Math.round(p * 100);
  storyPct.textContent = `${pct}%`;
  progressBar.style.width = `${pct}%`;

  const step = p < 0.25 ? 0 : (p < 0.48 ? 1 : (p < 0.72 ? 2 : 3));
  if (step === lastStoryStep) return;
  lastStoryStep = step;
  stepDots.forEach((d, i) => d.classList.toggle('active', i === step));

  const chapters = [
    ['<i class="fas fa-walking"></i> Act 1 • Floating Island', 'Walking Along the <span style="color:var(--coral);">Meadow Path</span>', 'Scroll to follow the stone path beside the waterfall on your floating Kerala island.'],
    ['<i class="fas fa-shoe-prints"></i> Porch Approach', 'Climbing the <span style="color:var(--coral);">Stone Porch Steps</span>', 'The camera moves closer to the wooden veranda as the front door begins to open.'],
    ['<i class="fas fa-door-open"></i> Seamless Entry', 'Stepping <span style="color:var(--coral);">Inside Your Home</span>', 'The view passes through the open teak doorway into the warm, sunlit interior.'],
    ['<i class="fas fa-couch"></i> Inside the Home', 'Your <span style="color:var(--coral);">Kerala Living Room</span>', 'Continue scrolling to explore the living room, then move on to the live Rent & Sale listings.']
  ];
  storyBadge.innerHTML = chapters[step][0];
  storyTitle.innerHTML = chapters[step][1];
  storyDesc.textContent = chapters[step][2];
}

function updateScroll() {
  if (autoPlayWalk) return;
  const rect = track.getBoundingClientRect();
  const stickyTop = 74;
  const total = Math.max(1, track.offsetHeight - window.innerHeight + stickyTop);
  const scrolled = Math.max(0, stickyTop - rect.top);
  targetProgress = Math.max(0.01, Math.min(0.99, scrolled / total));
}
window.addEventListener('scroll', updateScroll, { passive: true });

playWalkBtn.addEventListener('click', () => {
  autoPlayWalk = !autoPlayWalk;
  if (autoPlayWalk && walkProgress >= 0.96) {
    targetProgress = 0.01;
    walkProgress = 0.01;
  }
  playWalkBtn.innerHTML = autoPlayWalk
    ? '<i class="fas fa-pause"></i> Pause Walk'
    : '<i class="fas fa-play"></i> Auto-Walk';
});

stepDots.forEach(dot => {
  dot.addEventListener('click', () => {
    autoPlayWalk = false;
    playWalkBtn.innerHTML = '<i class="fas fa-play"></i> Auto-Walk';
    const p = Number(dot.dataset.p);
    targetProgress = p;
    const total = Math.max(1, track.offsetHeight - window.innerHeight + 74);
    window.scrollTo({ top: Math.max(0, track.offsetTop - 74 + total * p), behavior: 'smooth' });
  });
});

document.querySelectorAll('.l3d-mode-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    activeMode = btn.dataset.mode;
    document.querySelectorAll('.l3d-mode-btn').forEach(b => b.classList.toggle('active', b === btn));
    if (activeMode === 'sale') {
      islandPriceTag.textContent = '₹68.0 Lakhs (Sale)';
      winGlowMat.emissive.setHex(0xff7d3b);
    } else {
      islandPriceTag.textContent = '₹24,000 / mo (Rent)';
      winGlowMat.emissive.setHex(0xffa73b);
    }
  });
});

box.addEventListener('pointerdown', (e) => {
  if (e.pointerType === 'touch' || e.target.closest('button, a')) return;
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
box.addEventListener('pointercancel', () => { isDragging = false; });
window.addEventListener('blur', () => { isDragging = false; });

window.addEventListener('resize', handleResize);

// --- SMOOTH CONTINUOUS ANIMATION LOOP ---
const clock = new THREE.Clock();
const camLookTarget = new THREE.Vector3(0.0, 0.2, 0.0);
const desiredLook = new THREE.Vector3();

function animate() {
  requestAnimationFrame(animate);
  const dt = Math.min(0.05, clock.getDelta());
  const t = clock.elapsedTime;

  scene.fog.color.setHex(isDark() ? 0x112530 : 0xd3eaf7);

  if (autoPlayWalk) {
    targetProgress += dt * 0.068;
    if (targetProgress >= 1.0) {
      targetProgress = 1.0;
      autoPlayWalk = false;
      playWalkBtn.innerHTML = '<i class="fas fa-redo"></i> Replay Walk';
    }
  }

  // Exponential damping makes the scroll and camera motion feel equally smooth at 30/60/120 FPS.
  const progressEase = 1 - Math.exp(-dt * 5.2);
  const pointerEase = 1 - Math.exp(-dt * 5.8);
  const cameraEase = 1 - Math.exp(-dt * 5.0);
  walkProgress += (targetProgress - walkProgress) * progressEase;
  dragYaw += (targetDragYaw - dragYaw) * (1 - Math.exp(-dt * 8.0));
  dragPitch += (targetDragPitch - dragPitch) * (1 - Math.exp(-dt * 8.0));
  updateStoryUI(walkProgress);

  // 1. Floating island: slow two-frequency bob, restrained mouse tilt and a tiny depth drift.
  smoothPointerX += (pointerNormX - smoothPointerX) * pointerEase;
  smoothPointerY += (pointerNormY - smoothPointerY) * pointerEase;

  const insideRatio = Math.max(0, Math.min(1, (walkProgress - 0.48) / 0.22));
  const insideSmooth = insideRatio * insideRatio * (3 - 2 * insideRatio);
  const floatWeight = 1 - insideSmooth * 0.94;
  const floatBob = Math.sin(t * 0.46) * 0.105 + Math.sin(t * 0.23 + 0.8) * 0.028;

  islandGroup.position.set(
    smoothPointerX * 0.16 * floatWeight,
    floatBob * floatWeight,
    -smoothPointerY * 0.07 * floatWeight
  );
  islandGroup.rotation.y = smoothPointerX * 0.16 * floatWeight;
  islandGroup.rotation.z = (Math.sin(t * 0.42) * 0.009 - smoothPointerX * 0.018) * floatWeight;
  islandGroup.rotation.x = (Math.cos(t * 0.38) * 0.007 + smoothPointerY * 0.032) * floatWeight;
  islandGroup.updateMatrixWorld(true);

  // 2. Shimmering Waterfall Spray over model.glb's Front-Left Cliff Cascade
  fallParticles.forEach(fp => {
    const fProg = ((t * 0.92 + fp.userData.phase) % 1);
    fp.position.set(
      fp.userData.baseX + Math.sin(t * 2.2 + fp.userData.phase * 6) * 0.08,
      0.15 - fProg * 4.75,
      fp.userData.baseZ + fProg * 0.22
    );
    fp.scale.setScalar(1.25 - fProg * 0.65);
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

  // 4. Hyper-Realistic Anatomical Walking Gait Along model.glb Path -> Inside Living Room
  const pos = pathCurve.getPointAt(walkProgress);
  const pRef = Math.min(0.95, walkProgress);
  const lookFrom = pathCurve.getPointAt(pRef);
  const lookAhead = pathCurve.getPointAt(Math.min(1, pRef + 0.025));
  boyGroup.position.copy(pos);

  const pathYaw = Math.atan2(lookAhead.x - lookFrom.x, lookAhead.z - lookFrom.z);
  const settleTurn = walkProgress > 0.88 ? Math.min(1, (walkProgress - 0.88) / 0.10) : 0;
  boyGroup.rotation.y = pathYaw + settleTurn * 2.45;

  const isWalking = walkProgress > 0.025 && walkProgress < 0.93;
  const stridePhase = walkProgress * 54.0;
  if (isWalking) {
    const swing = Math.sin(stridePhase);
    const cosPhase = Math.cos(stridePhase);

    // Biomechanical gait: pelvis bob + hip yaw + spinal counter-rotation
    pelvisGroup.position.y = 0.60 + Math.abs(cosPhase) * 0.042;
    pelvisGroup.rotation.y = swing * 0.095;
    pelvisGroup.rotation.z = swing * 0.032;
    torsoGroup.rotation.y = -swing * 0.115;

    // Articulated Hip -> Knee -> Ankle flexion
    legL.hip.rotation.x = swing * 0.52;
    legR.hip.rotation.x = -swing * 0.52;
    legL.knee.rotation.x = Math.max(0.05, -cosPhase * 0.68 + 0.14);
    legR.knee.rotation.x = Math.max(0.05, cosPhase * 0.68 + 0.14);
    legL.ankle.rotation.x = -swing * 0.22;
    legR.ankle.rotation.x = swing * 0.22;

    // Natural Shoulder -> Elbow opposite swing
    armL.shoulder.rotation.x = -swing * 0.42;
    armL.elbow.rotation.x = -0.34 - Math.max(0, swing) * 0.25;
    armR.shoulder.rotation.x = swing * 0.36 - 0.08;
    armR.elbow.rotation.x = -0.45 + Math.min(0, swing) * 0.2;

    headGroup.rotation.x = -0.04 + Math.sin(stridePhase * 2) * 0.025;
    headGroup.rotation.y = Math.sin(stridePhase) * 0.035;
  } else {
    const idleMix = 1 - Math.exp(-dt * 8.0);
    pelvisGroup.position.y += (0.60 - pelvisGroup.position.y) * idleMix;
    pelvisGroup.rotation.y *= 0.85;
    pelvisGroup.rotation.z *= 0.85;
    torsoGroup.rotation.y *= 0.85;
    legL.hip.rotation.x *= 0.85;
    legR.hip.rotation.x *= 0.85;
    legL.knee.rotation.x *= 0.85;
    legR.knee.rotation.x *= 0.85;
    legL.ankle.rotation.x *= 0.85;
    legR.ankle.rotation.x *= 0.85;
    armL.shoulder.rotation.x *= 0.85;
    armL.elbow.rotation.x += (-0.18 - armL.elbow.rotation.x) * idleMix;
    armR.shoulder.rotation.x += ((walkProgress >= 0.93 ? -0.32 : -0.06) - armR.shoulder.rotation.x) * idleMix;
    armR.elbow.rotation.x += (-0.55 - armR.elbow.rotation.x) * idleMix;
    headGroup.rotation.x = -0.03 + Math.sin(t * 1.6) * 0.02;
    headGroup.rotation.y = Math.sin(t * 0.8) * 0.08;
  }

  // 5. Hinged Teak Door Swings Smoothly Open Inside Carved model.glb Doorway
  const doorRaw = Math.max(0, Math.min(1, (walkProgress - 0.34) / 0.18));
  const doorOpenAmt = doorRaw * doorRaw * (3 - 2 * doorRaw);
  doorPivot.rotation.y = doorOpenAmt * 1.48;
  verandaLight.intensity = 1.4 + doorOpenAmt * 1.4;
  interiorLight.intensity = 2.4 + doorOpenAmt * 1.4;

  // 6. Seamless Camera Fly-Through: Full Zoomed-Out model.glb Island -> Doorway -> Interior Room
  const offsetFrac = 0.14 * (1 - insideSmooth);
  const fovDeg = 38 + insideSmooth * 14;
  setCameraFraming(offsetFrac, fovDeg);

  let desiredCamPos;
  if (walkProgress <= 0.52) {
    const a1 = Math.max(0, Math.min(1, walkProgress / 0.52));
    const s1 = a1 * a1 * (3 - 2 * a1);
    const rotAngle = dragYaw * (1 - s1 * 0.6) + smoothPointerX * 0.14 * (1 - s1 * 0.5);
    const extOffset = new THREE.Vector3(-8.5, 10.5, 34.5);
    const rx = extOffset.x * Math.cos(rotAngle) - extOffset.z * Math.sin(rotAngle);
    const rz = extOffset.x * Math.sin(rotAngle) + extOffset.z * Math.cos(rotAngle);
    const extCam = new THREE.Vector3(
      rx + smoothPointerX * 0.72,
      10.5 + dragPitch * 6.0 - smoothPointerY * 0.75,
      rz - smoothPointerY * 0.40
    );

    const porchCamWorld = new THREE.Vector3(0.60, 1.48, 3.05).applyMatrix4(islandGroup.matrixWorld);
    desiredCamPos = extCam.lerp(porchCamWorld, Math.pow(s1, 1.25));

    const extLook = new THREE.Vector3(0.0, 0.2, 0.0);
    const porchLookWorld = new THREE.Vector3(0.60, 1.25, -1.6).applyMatrix4(islandGroup.matrixWorld);
    desiredLook.copy(extLook).lerp(porchLookWorld, s1);
  } else {
    const a2 = Math.max(0, Math.min(1, (walkProgress - 0.52) / 0.48));
    const s2 = a2 * a2 * (3 - 2 * a2);
    const camLocalZ = 3.05 - s2 * 3.60;
    const rPanRaw = Math.max(0, Math.min(1, (0.05 - camLocalZ) / 0.65));
    const rPan = rPanRaw * rPanRaw * (3 - 2 * rPanRaw);
    const camLocalX = 0.60 + rPan * (0.45 + smoothPointerX * 0.48);
    const camLocalY = 1.48 - s2 * 0.10 - smoothPointerY * 0.22 * rPan;
    desiredCamPos = new THREE.Vector3(camLocalX, camLocalY, camLocalZ).applyMatrix4(islandGroup.matrixWorld);

    const lookLocalX = 0.60 - rPan * (0.75 + smoothPointerX * 0.28);
    const lookLocalY = 1.25 - s2 * 0.10 + smoothPointerY * 0.14 * rPan;
    const lookLocalZ = -1.6 - s2 * 1.25;
    desiredLook.copy(new THREE.Vector3(lookLocalX, lookLocalY, lookLocalZ).applyMatrix4(islandGroup.matrixWorld));
  }

  camera.position.lerp(desiredCamPos, cameraEase);
  camLookTarget.lerp(desiredLook, 1 - Math.exp(-dt * 5.8));
  camera.lookAt(camLookTarget);

  renderer.render(scene, camera);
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

document.querySelectorAll('.l3d-filter-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    const f = btn.dataset.filter;
    document.querySelectorAll('.l3d-filter-btn').forEach(b => {
      b.classList.toggle('btn-primary', b === btn);
      b.classList.toggle('btn-outline', b !== btn);
    });
    document.querySelectorAll('#l3dCardGrid .l3d-parallax-wrap[data-listing]').forEach(wrap => {
      wrap.style.display = (f === 'all' || wrap.dataset.listing === f) ? '' : 'none';
    });
  });
});

document.querySelectorAll('.l3d-prop-card, #l3dEstCard').forEach(card => {
  card.addEventListener('mousemove', (e) => {
    const r = card.getBoundingClientRect();
    const x = ((e.clientX - r.left) / r.width - 0.5) * 8;
    const y = ((e.clientY - r.top) / r.height - 0.5) * -8;
    card.style.transform = `perspective(900px) rotateX(${y.toFixed(2)}deg) rotateY(${x.toFixed(2)}deg) translateY(-4px)`;
  });
  card.addEventListener('mouseleave', () => { card.style.transform = ''; });
});

const distMult = {
  Ernakulam: 1.25, Thiruvananthapuram: 1.18, Kozhikode: 1.12, Thrissur: 1.05,
  Kottayam: 1.00, Kannur: 0.96, Kollam: 0.95, Alappuzha: 0.94,
  Palakkad: 0.90, Malappuram: 0.92, Pathanamthitta: 0.88, Idukki: 0.86,
  Wayanad: 0.88, Kasaragod: 0.85
};
function updateEstimator() {
  const dist = document.getElementById('estDistrict').value;
  const area = Number(document.getElementById('estAreaSlider').value);
  const mult = distMult[dist] || 1.0;
  const rent = Math.round((4500 + area * 11.5) * mult / 100) * 100;
  const saleLakhs = ((area * 4400 * mult) / 100000).toFixed(1);
  document.getElementById('estAreaLabel').textContent = area.toLocaleString('en-IN');
  document.getElementById('estRentVal').textContent = '₹' + rent.toLocaleString('en-IN') + '/mo';
  document.getElementById('estSaleVal').textContent = '₹' + saleLakhs + ' Lakhs';
}
document.getElementById('estDistrict')?.addEventListener('change', updateEstimator);
document.getElementById('estAreaSlider')?.addEventListener('input', updateEstimator);
updateEstimator();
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
      const centerDelta = (rect.top + rect.height * 0.5) - vh * 0.5;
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
