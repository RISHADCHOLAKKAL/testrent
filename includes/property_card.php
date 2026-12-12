<?php
/**
 * Reusable Property Card Component (GreenNest v2.0 Aesthetic + Animations)
 */
$st = LIFECYCLE_STATUSES[$prop['lifecycle_status']] ?? ['label' => $prop['lifecycle_status'], 'badge' => 'secondary'];
$isFav = in_array((int)$prop['id'], $userFavIds ?? [], true);
$isSale = ($prop['listing_type'] ?? 'rent') === 'sale';
?>
<div class="prop-card reveal">
  <div class="prop-img-wrap">
    <a href="<?= BASE_URL ?>/public/property_details.php?id=<?= (int)$prop['id'] ?>">
      <img src="<?= e(property_image_url($prop['primary_image'] ?? null)) ?>" alt="<?= e($prop['title']) ?>" loading="lazy">
    </a>
    <span class="badge badge-<?= e($st['badge']) ?> prop-status-tag"><?= e($st['label']) ?></span>
    <span class="prop-type-tag"><?= e($prop['property_type']) ?> &bull; <?= $isSale ? 'Sale' : 'Rent' ?></span>
    <button class="prop-fav-btn <?= $isFav ? 'active' : '' ?>" onclick="SmartHome.toggleFavorite(<?= (int)$prop['id'] ?>, this)" title="Save to Watchlist">
      <i class="fas fa-heart"></i>
    </button>
  </div>
  <div class="prop-body">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;">
      <div class="prop-price">
        <?= format_inr($prop['monthly_rent']) ?><span><?= $isSale ? ' (Sale)' : '/mo' ?></span>
      </div>
      <?php if (!empty($prop['is_verified_owner'])): ?>
        <span class="badge badge-success" title="Verified Owner"><i class="fas fa-check-circle"></i> Verified</span>
      <?php endif; ?>
    </div>
    <a href="<?= BASE_URL ?>/public/property_details.php?id=<?= (int)$prop['id'] ?>" class="prop-title">
      <?= e($prop['title']) ?>
    </a>
    <div class="prop-loc">
      <i class="fas fa-map-marker-alt" style="color:var(--coral);"></i> <?= e($prop['locality']) ?>, <?= e($prop['district']) ?>
    </div>
    <?php if (!empty($prop['match_score'])): ?>
      <div style="margin-bottom:8px;font-size:0.78rem;color:var(--accent);font-weight:700;">
        <i class="fas fa-magic"></i> <?= (int)$prop['match_score'] ?>% Match &bull; <?= e($prop['match_reason'] ?? '') ?>
      </div>
    <?php endif; ?>
    <div class="prop-meta">
      <span><i class="fas fa-bed"></i> <?= (int)$prop['bedrooms'] ?> BHK</span>
      <span><i class="fas fa-bath"></i> <?= (int)$prop['bathrooms'] ?> Bath</span>
      <span><i class="fas fa-ruler-combined"></i> <?= (int)$prop['built_up_area'] ?> sqft</span>
      <button type="button" onclick="SmartHome.toggleCompare(<?= (int)$prop['id'] ?>)" class="btn btn-outline btn-sm" style="margin-left:auto;padding:3px 9px;font-size:0.74rem;">
        + Compare
      </button>
    </div>
    <a href="<?= BASE_URL ?>/public/property_details.php?id=<?= (int)$prop['id'] ?>" class="btn btn-primary btn-sm" style="width:100%;">
      <?= e(t('view_details')) ?> &rarr;
    </a>
  </div>
</div>
