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
  .l3d-scroll-track { min-height: 380vh; }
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
</style>

<div class="l3d-progress-bar" id="l3dProgress"></div>

<!-- FULL-STAGE FLOATING KERALA ISLAND 3D DIORAMA -->
<section class="l3d-scroll-track" id="l3dTrack">
  <div class="l3d-sticky-stage" id="l3dStickyStage">
    <div class="l3d-fullscreen-canvas" id="l3dCanvasBox">
      <div class="l3d-tilt-shift"></div>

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
          Scroll down or press Auto-Walk — watch the character walk forward along the stone path past the waterfall, climb the porch steps, and open your Kerala home.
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
        <span style="font-size:0.75rem;color:var(--text-muted);padding-left:6px;"><i class="fas fa-hand-pointer"></i> Drag to orbit</span>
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
          <select id="estDistrict" class="form-control" style="max-width:210px;background:#fff;color:#1D3B2F;">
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
const stepDots = Array.from(document.querySelectorAll('.l3d-step-dot'));
const islandPriceTag = document.getElementById('islandPriceTag');

const isDark = () => document.documentElement.getAttribute('data-theme') === 'dark';

// --- THREE.JS CLAY-DIORAMA FLOATING KERALA ISLAND (RIGHT-SIDE FRAMED) ---
const scene = new THREE.Scene();
scene.fog = new THREE.FogExp2(isDark() ? 0x112530 : 0xd3eaf7, 0.0055);

const camera = new THREE.PerspectiveCamera(38, box.clientWidth / box.clientHeight, 0.1, 180);
camera.position.set(-6.2, 8.2, 26.5);

const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
renderer.shadowMap.enabled = true;
renderer.shadowMap.type = THREE.PCFSoftShadowMap;
renderer.toneMapping = THREE.ACESFilmicToneMapping;
renderer.toneMappingExposure = 1.12;
box.prepend(renderer.domElement);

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

// Warm Polished Teak Floor & Ceiling
const roomFloor = new THREE.Mesh(new THREE.BoxGeometry(4.42, 0.04, 2.94), woodFloorMat);
roomFloor.position.set(0, 0.495, -0.22);
roomFloor.receiveShadow = true;
houseGroup.add(roomFloor);

const roomCeiling = new THREE.Mesh(new THREE.BoxGeometry(4.48, 0.1, 2.98), interiorWallMat);
roomCeiling.position.set(0, 2.34, -0.22);
houseGroup.add(roomCeiling);

// Back Wall (with sunlit rear window panels) & Left/Right Hollow Walls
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

// Front Wall Split Left & Right Leaving Open Pass-Through Doorway (x: -0.44..+0.44)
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

// Detailed Furnished 3D Kerala Living Room Interior (revealed smoothly on entry!)
const interiorGroup = new THREE.Group();
houseGroup.add(interiorGroup);

const interiorLight = new THREE.PointLight(0xffcf88, 2.6, 8.5);
interiorLight.position.set(0, 1.95, -0.35);
interiorGroup.add(interiorLight);

// Handwoven Kerala Rug
const rugOuter = new THREE.Mesh(new THREE.BoxGeometry(1.95, 0.018, 1.35), clayMat(0xc55434, 0.92));
rugOuter.position.set(-0.08, 0.52, -0.35);
const rugInner = new THREE.Mesh(new THREE.BoxGeometry(1.65, 0.02, 1.05), clayMat(0xf4ead2, 0.94));
rugInner.position.set(-0.08, 0.523, -0.35);
interiorGroup.add(rugOuter, rugInner);

// Cozy Teak Sofa + Cream Cushions + Coral Throw Pillows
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

// Low Clay & Teak Coffee Table + Tea Set
const cTableTop = new THREE.Mesh(new THREE.BoxGeometry(0.84, 0.06, 0.52), teakWoodMat);
cTableTop.position.set(-0.35, 0.78, -0.45);
const cTableBase = new THREE.Mesh(new THREE.BoxGeometry(0.66, 0.24, 0.36), teakWoodMat);
cTableBase.position.set(-0.35, 0.64, -0.45);
const teapot = new THREE.Mesh(new THREE.SphereGeometry(0.08, 10, 10), clayMat(0xc55434, 0.4));
teapot.position.set(-0.44, 0.86, -0.44);
const teacup = new THREE.Mesh(new THREE.CylinderGeometry(0.04, 0.03, 0.06, 8), clayMat(0xffffff, 0.3));
teacup.position.set(-0.22, 0.84, -0.48);
interiorGroup.add(cTableTop, cTableBase, teapot, teacup);

// Wooden Staircase Ascending to 2nd Floor along Right-Back Wall
for (let st = 0; st < 6; st++) {
  const stepMesh = new THREE.Mesh(new THREE.BoxGeometry(0.68, 0.14, 0.26), teakWoodMat);
  stepMesh.position.set(1.62, 0.58 + st * 0.22, 0.18 - st * 0.26);
  interiorGroup.add(stepMesh);
}

// Media Console + Framed Wall Art + Hanging Golden Brass Pendant Chandelier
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

// Indoor Potted Plants in Living Room Corners
for (const [px, pz] of [[-1.85, 0.78], [1.72, 0.85], [-1.85, -1.25]]) {
  const iPot = new THREE.Mesh(new THREE.CylinderGeometry(0.16, 0.11, 0.26, 8), potMat);
  iPot.position.set(px, 0.64, pz);
  const iLeaf = new THREE.Mesh(new THREE.SphereGeometry(0.22, 8, 8), shrubMat);
  iLeaf.position.set(px, 0.88, pz);
  interiorGroup.add(iPot, iLeaf);
}

// Ground Wooden Veranda Pillars + Balustrade Railings Left & Right of Steps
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

// Cozy Veranda Chair on Left Porch
const chairSeat = new THREE.Mesh(new THREE.BoxGeometry(0.55, 0.34, 0.45), clayMat(0x82502f, 0.78));
chairSeat.position.set(-1.55, 0.65, 1.65);
const chairBack = new THREE.Mesh(new THREE.BoxGeometry(0.55, 0.45, 0.1), clayMat(0x82502f, 0.78));
chairBack.position.set(-1.55, 0.92, 1.46);
houseGroup.add(chairSeat, chairBack);

const verandaLight = new THREE.PointLight(0xffbe6b, 1.5, 6);
verandaLight.position.set(0, 1.8, 1.9);
houseGroup.add(verandaLight);

// Ground Front Windows + Side Wall Window with Terracotta Rain Awning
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

// Side Wall Terracotta Window Awning Hood (signature detail on right wall!)
const sideAwning = new THREE.Mesh(new THREE.BoxGeometry(0.52, 0.14, 1.25), terracottaMat);
sideAwning.position.set(2.48, 1.88, -0.25);
sideAwning.rotation.z = -0.48;
sideAwning.castShadow = true;
houseGroup.add(sideAwning);

// Open Pass-Through Wooden Doorframe (Left Jamb, Right Jamb, Header)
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

// First-Tier Forward-Sloping Corrugated Terracotta Porch Roof
const porchRoof = new THREE.Mesh(new THREE.BoxGeometry(5.1, 0.15, 1.85), terracottaMat);
porchRoof.position.set(0, 2.25, 1.72);
porchRoof.rotation.x = 0.42;
porchRoof.castShadow = true;
houseGroup.add(porchRoof);

const sideSkirtRoof = new THREE.Mesh(new THREE.BoxGeometry(0.55, 0.14, 3.3), terracottaMat);
sideSkirtRoof.position.set(2.42, 2.15, -0.2);
sideSkirtRoof.rotation.z = -0.44;
houseGroup.add(sideSkirtRoof);

// Upper Floor + Left Wooden Balcony Veranda + Right Planter Ledge with Trailing Vines
const upperFloor = new THREE.Mesh(new THREE.BoxGeometry(3.95, 1.48, 2.75), wallCreamMat);
upperFloor.position.set(0.25, 3.22, -0.25);
upperFloor.castShadow = true;
upperFloor.receiveShadow = true;
houseGroup.add(upperFloor);

// Upper Left Balcony Floor + Pillar + Railing
const upBalcFloor = new THREE.Mesh(new THREE.BoxGeometry(2.15, 0.12, 1.15), teakWoodMat);
upBalcFloor.position.set(-1.35, 2.55, 1.25);
houseGroup.add(upBalcFloor);
const upBalcPillar = new THREE.Mesh(new THREE.BoxGeometry(0.13, 1.38, 0.13), teakWoodMat);
upBalcPillar.position.set(-2.32, 3.24, 1.72);
houseGroup.add(upBalcPillar);
addRailing(-2.32, 1.72, -0.35, 1.72, 2.58);

// Upper Right Planter Box Ledge with Greenery & Trailing Vines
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

// Upper Pitched Terracotta Kerala Roof (Front Gable + Cross Ridge Matching Reference Image)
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

// Left Front Projecting Cross-Gable Roof & Wooden Gable Triangle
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

// Terracotta Flower Pots Flanking Steps & Porch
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
  houseToIsland(0.08, 0.53, 0.48),
  houseToIsland(-0.08, 0.53, -0.05)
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

// 4. Front-Left Waterfall Pouring Over Rocky Edge beside Walkway (matching reference image!)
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

// 5. 3 Iconic Coconut Palms (2 behind-left, 1 tall right) + Flowering Garden Bushes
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

// Lush Clay Bushes & White/Pink Blossoms around Island Rim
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

// 6. CHUBBY 3D CARTOON BOY (Open Mustard Jacket, Cream Shirt, Cuffed Blue Jeans, White Sneakers)
const boyGroup = new THREE.Group();
islandGroup.add(boyGroup);

const skinMat = clayMat(0xf4c29f, 0.72);
const cheekMat = clayMat(0xf48b8b, 0.75);
const hairMat = clayMat(0x231a16, 0.82);
const jacketMat = clayMat(0xdba028, 0.74);
const shirtMat = clayMat(0xf8f3e6, 0.82);
const jeansMat = clayMat(0x23426d, 0.82);
const sneakerMat = clayMat(0xf8fafc, 0.65);

const boyBodyRoot = new THREE.Group();
boyGroup.add(boyBodyRoot);

const shirtTorso = new THREE.Mesh(new THREE.SphereGeometry(0.31, 16, 16), shirtMat);
shirtTorso.scale.set(1.0, 1.08, 0.9);
shirtTorso.position.set(0, 0.56, 0);
shirtTorso.castShadow = true;
boyBodyRoot.add(shirtTorso);

const jacketBody = new THREE.Mesh(new THREE.CylinderGeometry(0.295, 0.335, 0.48, 16, 1, false, 0.4, Math.PI * 1.72), jacketMat);
jacketBody.position.set(0, 0.54, -0.02);
jacketBody.rotation.y = Math.PI * 0.64;
jacketBody.castShadow = true;
boyBodyRoot.add(jacketBody);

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
leftArm.position.set(-0.34, 0.72, 0);
const lSleeve = new THREE.Mesh(new THREE.CapsuleGeometry(0.085, 0.22, 6, 10), jacketMat);
lSleeve.position.y = -0.14;
lSleeve.castShadow = true;
const lHand = new THREE.Mesh(new THREE.SphereGeometry(0.075, 10, 10), skinMat);
lHand.position.y = -0.30;
leftArm.add(lSleeve, lHand);
boyBodyRoot.add(leftArm);

const rightArm = new THREE.Group();
rightArm.position.set(0.34, 0.72, 0);
const rSleeve = new THREE.Mesh(new THREE.CapsuleGeometry(0.085, 0.22, 6, 10), jacketMat);
rSleeve.position.y = -0.14;
rSleeve.castShadow = true;
const rHand = new THREE.Mesh(new THREE.SphereGeometry(0.075, 10, 10), skinMat);
rHand.position.y = -0.30;
const smartKey = new THREE.Mesh(
  new THREE.BoxGeometry(0.06, 0.1, 0.02),
  new THREE.MeshStandardMaterial({ color: 0x1e293b, emissive: 0x38bdf8, emissiveIntensity: 0.9, roughness: 0.25 })
);
smartKey.position.set(0, -0.31, 0.06);
rightArm.add(rSleeve, rHand, smartKey);
boyBodyRoot.add(rightArm);

function makeLeg(xOffset) {
  const lg = new THREE.Group();
  lg.position.set(xOffset, 0.34, 0);
  const leg = new THREE.Mesh(new THREE.CapsuleGeometry(0.10, 0.18, 6, 10), jeansMat);
  leg.position.y = -0.14;
  leg.castShadow = true;
  const shoe = new THREE.Mesh(new THREE.BoxGeometry(0.17, 0.11, 0.25), sneakerMat);
  shoe.position.set(0, -0.30, 0.05);
  shoe.castShadow = true;
  lg.add(leg, shoe);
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

function updateStoryUI(p) {
  const pct = Math.round(p * 100);
  storyPct.textContent = `${pct}%`;
  progressBar.style.width = `${pct}%`;

  const step = p < 0.25 ? 0 : (p < 0.48 ? 1 : (p < 0.72 ? 2 : 3));
  stepDots.forEach((d, i) => d.classList.toggle('active', i === step));

  const chapters = [
    ['<i class="fas fa-walking"></i> Act 1 • Floating Island', 'Walking Along the <span style="color:var(--coral);">Meadow Path</span>', 'Scroll to walk forward across the sunlit stone path beside the waterfall on your floating Kerala island.'],
    ['<i class="fas fa-shoe-prints"></i> Porch Approach', 'Climbing the <span style="color:var(--coral);">Stone Porch Steps</span>', 'Approaching the wooden veranda beneath terracotta roof tiles as the front door begins to open.'],
    ['<i class="fas fa-door-open"></i> Seamless Entry', 'Stepping <span style="color:var(--coral);">Inside Your Home</span>', 'Gliding seamlessly through the open teak doorway from the floating island into warm sunlit interiors.'],
    ['<i class="fas fa-couch"></i> Act 2 • Interior Parallax', 'Inside Your <span style="color:var(--coral);">Kerala Living Room</span>', 'Move your mouse and keep scrolling — explore the furnished living room before transitioning smoothly to live Rent & Sale listings.']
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
const camLookTarget = new THREE.Vector3(0.0, 0.35, -0.2);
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

  walkProgress += (targetProgress - walkProgress) * 0.075;
  dragYaw += (targetDragYaw - dragYaw) * 0.1;
  dragPitch += (targetDragPitch - dragPitch) * 0.1;
  updateStoryUI(walkProgress);

  // 1. Floating Island Gentle Hover & Responsive Mouse Tilt (dampened smoothly inside house)
  smoothPointerX += (pointerNormX - smoothPointerX) * 0.065;
  smoothPointerY += (pointerNormY - smoothPointerY) * 0.065;

  const insideRatio = Math.max(0, Math.min(1, (walkProgress - 0.48) / 0.22));
  const insideSmooth = insideRatio * insideRatio * (3 - 2 * insideRatio);

  islandGroup.position.y = Math.sin(t * 0.85) * (0.18 * (1 - insideSmooth * 0.7));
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

  // 4. Boy Walking Forward Along Path & Stepping Inside the Living Room
  const pos = pathCurve.getPointAt(walkProgress);
  const pRef = Math.min(0.95, walkProgress);
  const lookFrom = pathCurve.getPointAt(pRef);
  const lookAhead = pathCurve.getPointAt(Math.min(1, pRef + 0.025));
  boyGroup.position.copy(pos);

  const pathYaw = Math.atan2(lookAhead.x - lookFrom.x, lookAhead.z - lookFrom.z);
  const settleTurn = walkProgress > 0.88 ? Math.min(1, (walkProgress - 0.88) / 0.10) : 0;
  boyGroup.rotation.y = pathYaw + settleTurn * 2.35;

  const isWalking = walkProgress > 0.025 && walkProgress < 0.92;
  const stridePhase = walkProgress * 46.0;
  if (isWalking) {
    const swing = Math.sin(stridePhase);
    leftLeg.rotation.x = swing * 0.54;
    rightLeg.rotation.x = -swing * 0.54;
    leftArm.rotation.x = -swing * 0.46;
    rightArm.rotation.x = swing * 0.46 - 0.12;
    boyBodyRoot.position.y = Math.abs(Math.cos(stridePhase)) * 0.065;
    boyBodyRoot.rotation.z = swing * 0.075;
    boyHead.rotation.x = -0.06 + Math.sin(stridePhase * 2) * 0.035;
  } else {
    leftLeg.rotation.x *= 0.85;
    rightLeg.rotation.x *= 0.85;
    leftArm.rotation.x *= 0.85;
    rightArm.rotation.x += ((walkProgress >= 0.92 ? -0.45 : -0.1) - rightArm.rotation.x) * 0.12;
    boyBodyRoot.position.y *= 0.85;
    boyBodyRoot.rotation.z *= 0.85;
    boyHead.rotation.x = -0.05 + Math.sin(t * 1.8) * 0.025;
  }

  // 5. Front Door Swings Smoothly Open Inward (clearing doorway before camera glides inside)
  const doorOpenAmt = walkProgress < 0.36 ? 0 : Math.min(1, (walkProgress - 0.36) / 0.16);
  doorPivot.rotation.y = doorOpenAmt * 1.48;
  verandaLight.intensity = 1.5 + doorOpenAmt * 1.5;
  interiorLight.intensity = 2.2 + doorOpenAmt * 1.2;

  // 6. Seamless Two-Act Camera Fly-Through: Full Zoomed-Out Island (Right) -> Doorway -> Living Room
  const offsetFrac = 0.14 * (1 - insideSmooth);
  const fovDeg = 38 + insideSmooth * 12;
  setCameraFraming(offsetFrac, fovDeg);

  let desiredCamPos;
  if (walkProgress <= 0.52) {
    const a1 = Math.max(0, Math.min(1, walkProgress / 0.52));
    const s1 = a1 * a1 * (3 - 2 * a1);
    const rotAngle = dragYaw * (1 - s1 * 0.6) + smoothPointerX * 0.14 * (1 - s1 * 0.5);
    const extOffset = new THREE.Vector3(-6.2, 8.2, 26.5);
    const rx = extOffset.x * Math.cos(rotAngle) - extOffset.z * Math.sin(rotAngle);
    const rz = extOffset.x * Math.sin(rotAngle) + extOffset.z * Math.cos(rotAngle);
    const extCam = new THREE.Vector3(rx, 8.2 + dragPitch * 6.5 - smoothPointerY * 0.9, rz);

    const porchCamLocal = houseToIsland(0.0, 1.42, 2.75);
    const porchCamWorld = porchCamLocal.clone().applyMatrix4(islandGroup.matrixWorld);

    desiredCamPos = extCam.lerp(porchCamWorld, Math.pow(s1, 1.18));

    const extLook = new THREE.Vector3(0.0, 0.35, -0.2);
    const porchLookWorld = houseToIsland(0.0, 1.18, -0.55).applyMatrix4(islandGroup.matrixWorld);
    desiredLook.copy(extLook).lerp(porchLookWorld, s1);
  } else {
    const a2 = Math.max(0, Math.min(1, (walkProgress - 0.52) / 0.48));
    const s2 = a2 * a2 * (3 - 2 * a2);
    const camLocalZ = 2.75 - s2 * 2.05;
    const rPanRaw = Math.max(0, Math.min(1, (1.15 - camLocalZ) / 0.45));
    const rPan = rPanRaw * rPanRaw * (3 - 2 * rPanRaw);
    const camLocalX = rPan * (0.45 + smoothPointerX * 0.42);
    const camLocalY = 1.42 - s2 * 0.08 - smoothPointerY * 0.20 * rPan;
    desiredCamPos = houseToIsland(camLocalX, camLocalY, camLocalZ).applyMatrix4(islandGroup.matrixWorld);

    const lookLocalX = -rPan * (0.35 + smoothPointerX * 0.25);
    const lookLocalY = 1.18 - s2 * 0.12 + smoothPointerY * 0.14 * rPan;
    const lookLocalZ = -0.55 - s2 * 0.52;
    desiredLook.copy(houseToIsland(lookLocalX, lookLocalY, lookLocalZ).applyMatrix4(islandGroup.matrixWorld));
  }

  camera.position.lerp(desiredCamPos, 0.09);
  camLookTarget.lerp(desiredLook, 0.10);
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
