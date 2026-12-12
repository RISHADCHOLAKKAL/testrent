<?php
/**
 * Unified 4-Step Rental Flow Stepper
 * 1. Application -> 2. Final Visit & Quality Check -> 3. Agreement & E-Sign -> 4. Advance & Rent Payment
 * Expects $flowStep (1, 2, 3, or 4) and $flowRole ('owner' | 'tenant')
 */
$flowStep = $flowStep ?? 1;
$flowRole = $flowRole ?? 'tenant';
$step1Url = BASE_URL . '/public/rental_flow.php?portal=' . urlencode($flowRole) . '&tab=sec-applications#sec-applications';
$step2Url = BASE_URL . '/public/final_quality_check.php?portal=' . urlencode($flowRole);
$step3Url = BASE_URL . '/public/rental_flow.php?portal=' . urlencode($flowRole) . '&tab=sec-agreements#sec-agreements';
$step4Url = BASE_URL . '/public/rental_flow.php?portal=' . urlencode($flowRole) . '&tab=sec-rent#sec-rent';
$stepsList = [
    1 => ['label' => '1. Application', 'url' => $step1Url, 'icon' => 'fa-file-signature'],
    2 => ['label' => '2. Final Quality Check', 'url' => $step2Url, 'icon' => 'fa-clipboard-check'],
    3 => ['label' => '3. Agreement & E-Sign', 'url' => $step3Url, 'icon' => 'fa-pen-nib'],
    4 => ['label' => '4. Advance & Rent', 'url' => $step4Url, 'icon' => 'fa-rupee-sign'],
];
?>
<div class="card no-print" style="padding:14px 18px;margin-bottom:20px;">
  <div class="rf-stepper" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
    <?php foreach ($stepsList as $num => $stInfo):
      $isDone = $num < $flowStep;
      $isCurr = $num === $flowStep;
      $cls = $isCurr ? 'btn-primary' : ($isDone ? 'btn-success' : 'btn-outline');
    ?>
      <a href="<?= e($stInfo['url']) ?>" class="btn <?= $cls ?> btn-sm" style="flex:1;min-width:150px;justify-content:center;">
        <i class="fas <?= $isDone ? 'fa-check-circle' : e($stInfo['icon']) ?>"></i>
        <span><?= e($stInfo['label']) ?></span>
      </a>
      <?php if ($num < 4): ?>
        <span class="rf-stepper-arrow" style="color:var(--text-muted);font-weight:800;">&rarr;</span>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
</div>
