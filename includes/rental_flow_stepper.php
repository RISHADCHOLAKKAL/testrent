<?php
/**
 * Unified 3-Step Rental Flow Stepper
 * Expects $flowStep (1, 2, or 3) and $flowRole ('owner' | 'tenant')
 */
$flowStep = $flowStep ?? 1;
$flowRole = $flowRole ?? 'tenant';
$step1Url = BASE_URL . '/' . ($flowRole === 'owner' ? 'owner/applications.php' : 'tenant/applications.php');
$step2Url = BASE_URL . '/' . ($flowRole === 'owner' ? 'owner/agreements.php' : 'tenant/agreements.php');
$step3Url = BASE_URL . '/' . ($flowRole === 'owner' ? 'owner/rent.php' : 'tenant/rent.php');
$stepsList = [
    1 => ['label' => '1. Application', 'url' => $step1Url, 'icon' => 'fa-file-signature'],
    2 => ['label' => '2. Agreement & E-Sign', 'url' => $step2Url, 'icon' => 'fa-pen-nib'],
    3 => ['label' => '3. Advance & Rent Payment', 'url' => $step3Url, 'icon' => 'fa-rupee-sign'],
];
?>
<div class="card no-print" style="padding:14px 18px;margin-bottom:20px;">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
    <?php foreach ($stepsList as $num => $stInfo):
      $isDone = $num < $flowStep;
      $isCurr = $num === $flowStep;
      $cls = $isCurr ? 'btn-primary' : ($isDone ? 'btn-success' : 'btn-outline');
    ?>
      <a href="<?= e($stInfo['url']) ?>" class="btn <?= $cls ?> btn-sm" style="flex:1;min-width:170px;justify-content:center;">
        <i class="fas <?= $isDone ? 'fa-check-circle' : e($stInfo['icon']) ?>"></i>
        <span><?= e($stInfo['label']) ?></span>
      </a>
      <?php if ($num < 3): ?>
        <span style="color:var(--text-muted);font-weight:800;">&rarr;</span>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
</div>

