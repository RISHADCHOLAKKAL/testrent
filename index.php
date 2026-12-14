<?php
require_once __DIR__ . '/config/config.php';
require_once ROOT_PATH . '/classes/MLClient.php';

$pdo = getDB();
$user = current_user();
if (!$user) {
    redirect('landing.php');
}
$userFavIds = [];
if ($user) {
    $fStmt = $pdo->prepare("SELECT property_id FROM user_bookmarks WHERE user_id = ? AND bookmark_type = 'favorite'");
    $fStmt->execute([$user['id']]);
    $userFavIds = array_map('intval', $fStmt->fetchAll(PDO::FETCH_COLUMN));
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
    LIMIT 8
")->fetchAll();

$recommended = MLClient::getRecommendations($pdo, $user ? (int)$user['id'] : null, 3);

$stats = $pdo->query("
    SELECT
      (SELECT COUNT(*) FROM properties WHERE approval_status = 'approved' AND is_expired_hidden = 0) AS total_props,
      (SELECT COUNT(*) FROM properties WHERE lifecycle_status = 'AVAILABLE' AND is_expired_hidden = 0) AS avail_props,
      (SELECT COUNT(*) FROM users WHERE status = 'active') AS total_users,
      (SELECT COUNT(*) FROM service_providers WHERE is_verified = 1) AS total_services
")->fetch();

$pageTitle = 'Smart Home – AI-Powered Property Rental & Management';
require_once ROOT_PATH . '/includes/header.php';
?>
<section class="hero-gn">
  <div class="container">
    <div class="hero-gn-grid">
      <div>
        <div class="hero-pill"><i class="fas fa-leaf"></i> <?= e(t('hero_badge')) ?></div>
        <h1>
          <?= e(t('hero_title_1')) ?>
          <span class="coral-text"><?= e(t('hero_title_2')) ?></span>
        </h1>
        <p><?= e(t('hero_sub')) ?></p>
        <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
          <a href="<?= BASE_URL ?>/public/browse.php" class="btn btn-primary btn-lg"><?= e(t('btn_explore')) ?> &rarr;</a>
          <a href="<?= BASE_URL ?>/tenant/visits.php" class="btn btn-outline btn-lg"><i class="fas fa-calendar-check"></i> <?= e(t('btn_book_tour')) ?></a>
        </div>
        <div style="display:flex;gap:18px;flex-wrap:wrap;margin-top:22px;font-size:0.82rem;color:var(--text-muted);font-weight:600;">
          <span><i class="fas fa-check-circle" style="color:var(--success);"></i> KSEB Duplicate Guard</span>
          <span><i class="fas fa-check-circle" style="color:var(--success);"></i> 25k ML Fair Rent</span>
          <span><i class="fas fa-check-circle" style="color:var(--success);"></i> 14 Kerala Districts</span>
        </div>
      </div>

      <div class="hero-visual-card reveal">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;flex-wrap:wrap;gap:8px;">
          <span class="badge badge-success"><i class="fas fa-shield-alt"></i> KSEB Verified Marketplace</span>
          <span class="badge badge-coral">AI Fair Rent Ready</span>
        </div>
        <div style="background:linear-gradient(135deg,#173A2C 0%,#214E3D 55%,#3B6E59 100%);color:#fff;border-radius:20px;padding:24px;position:relative;overflow:hidden;">
          <div style="font-size:0.8rem;opacity:0.86;text-transform:uppercase;letter-spacing:0.06em;font-weight:700;">Live Kerala Intelligence</div>
          <div style="font-size:1.72rem;font-weight:800;margin:6px 0 8px;letter-spacing:-0.02em;">Zero Duplicate Listings</div>
          <p style="font-size:0.87rem;color:#D5E2DB;margin:0 0 18px;max-width:none;">Every property is validated with a unique 13-digit KSEB consumer number and availability-confirmed every 15 days.</p>
          <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <span class="badge" style="background:rgba(255,255,255,0.16);color:#fff;">360° Tours</span>
            <span class="badge" style="background:rgba(255,255,255,0.16);color:#fff;">E-Sign PDF</span>
            <span class="badge" style="background:rgba(255,255,255,0.16);color:#fff;">HRA Receipts</span>
          </div>
        </div>
        <div class="hero-bento-mini">
          <a href="<?= BASE_URL ?>/public/calculators.php" class="bento-tile">
            <div style="font-size:0.74rem;font-weight:800;color:var(--coral);text-transform:uppercase;">ML Predictor</div>
            <div style="font-weight:700;color:var(--secondary);font-size:0.94rem;margin-top:2px;">Estimate Fair Rent &rarr;</div>
          </a>
          <a href="<?= BASE_URL ?>/public/services.php" class="bento-tile">
            <div style="font-size:0.74rem;font-weight:800;color:var(--primary);text-transform:uppercase;">Technicians</div>
            <div style="font-weight:700;color:var(--secondary);font-size:0.94rem;margin-top:2px;"><?= (int)$stats['total_services'] ?>+ Verified Pros &rarr;</div>
          </a>
        </div>
      </div>
    </div>

    <!-- Floating Pill Search -->
    <form action="<?= BASE_URL ?>/public/browse.php" method="GET" class="hero-search-pill">
      <select name="district" class="form-control">
        <option value="">All Districts</option>
        <?php foreach (KERALA_DISTRICTS as $d): ?>
          <option value="<?= e($d) ?>"><?= e($d) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="property_type" class="form-control">
        <option value="">Property Type</option>
        <?php foreach (PROPERTY_TYPES as $t): ?>
          <option value="<?= e($t) ?>"><?= e($t) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="bedrooms" class="form-control">
        <option value="">Any BHK</option>
        <option value="1">1 BHK</option>
        <option value="2">2 BHK</option>
        <option value="3">3 BHK</option>
        <option value="4">4+ BHK</option>
      </select>
      <input type="number" name="max_rent" class="form-control" placeholder="Max Rent (₹)">
      <button type="submit" class="btn btn-forest"><i class="fas fa-search"></i> <?= e(t('btn_search')) ?></button>
    </form>

    <!-- AI Natural Language Search Bar -->
    <form id="heroNlForm" class="ai-nl-bar">
      <i class="fas fa-sparkles" style="color:var(--coral);"></i>
      <input type="text" id="heroNlInput" placeholder="<?= e(t('ai_search_ph')) ?>">
      <button type="submit" class="btn btn-primary btn-sm"><?= e(t('ai_search_btn')) ?></button>
    </form>

    <!-- 4-Card KPI Strip -->
    <div class="grid grid-4" style="margin-top:28px;">
      <div class="kpi-strip-card reveal">
        <div class="kpi-circle"><i class="fas fa-home"></i></div>
        <div><div style="font-size:1.35rem;font-weight:800;" data-count="<?= (int)$stats['total_props'] ?>">0</div><div style="font-size:0.8rem;color:var(--text-muted);font-weight:600;">Active Listings</div></div>
      </div>
      <div class="kpi-strip-card reveal">
        <div class="kpi-circle"><i class="fas fa-key"></i></div>
        <div><div style="font-size:1.35rem;font-weight:800;" data-count="<?= (int)$stats['avail_props'] ?>">0</div><div style="font-size:0.8rem;color:var(--text-muted);font-weight:600;">Available Now</div></div>
      </div>
      <div class="kpi-strip-card reveal">
        <div class="kpi-circle"><i class="fas fa-users"></i></div>
        <div><div style="font-size:1.35rem;font-weight:800;" data-count="<?= (int)$stats['total_users'] ?>">0</div><div style="font-size:0.8rem;color:var(--text-muted);font-weight:600;">Verified Members</div></div>
      </div>
      <div class="kpi-strip-card reveal">
        <div class="kpi-circle"><i class="fas fa-tools"></i></div>
        <div><div style="font-size:1.35rem;font-weight:800;" data-count="<?= (int)$stats['total_services'] ?>">0</div><div style="font-size:0.8rem;color:var(--text-muted);font-weight:600;">Verified Technicians</div></div>
      </div>
    </div>
  </div>
</section>

<section class="container" style="margin-top:52px;">
  <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
    <div>
      <span class="section-kicker"><i class="fas fa-star"></i> Featured Properties</span>
      <h2 style="margin:4px 0 0;font-size:1.75rem;"><?= e(t('popular_props')) ?></h2>
    </div>
    <a href="<?= BASE_URL ?>/public/browse.php" class="btn btn-outline btn-sm"><?= e(t('view_all')) ?> &rarr;</a>
  </div>
  <div class="grid grid-4">
    <?php foreach ($featured as $prop): ?>
      <?php include ROOT_PATH . '/includes/property_card.php'; ?>
    <?php endforeach; ?>
  </div>
</section>

<section class="container" style="margin-top:58px;">
  <div style="text-align:center;max-width:620px;margin:0 auto 28px;">
    <span class="section-kicker">End-to-End Rental OS</span>
    <h2 style="margin:6px 0 6px;font-size:1.75rem;">From First Tour to Signed Keys in Three Clear Steps</h2>
    <p style="margin:0;color:var(--text-muted);font-size:0.93rem;">Structured verification and automated tenancy agreements protect both property owners and tenants.</p>
  </div>
  <div class="step-journey">
    <div class="step-journey-card reveal">
      <div class="step-num-pill">01</div>
      <h3 style="margin:0 0 8px;font-size:1.08rem;">Inspect &amp; Book Physical Tours</h3>
      <p style="margin:0;color:var(--text-muted);font-size:0.88rem;">Browse 360° virtual tours, flood/landslide risk ratings, and book time-slotted visits with verified owners.</p>
    </div>
    <div class="step-journey-card reveal">
      <div class="step-num-pill">02</div>
      <h3 style="margin:0 0 8px;font-size:1.08rem;">E-Sign &amp; Police Verification</h3>
      <p style="margin:0;color:var(--text-muted);font-size:0.88rem;">Submit your rental application, digitally sign binding agreements, and log Kerala Police verification docs in one vault.</p>
    </div>
    <div class="step-journey-card reveal">
      <div class="step-num-pill">03</div>
      <h3 style="margin:0 0 8px;font-size:1.08rem;">Automated Rent &amp; Maintenance</h3>
      <p style="margin:0;color:var(--text-muted);font-size:0.88rem;">Pay via UPI/Razorpay with instant HRA tax receipts, roommate bill splits, and verified local technicians.</p>
    </div>
  </div>
</section>

<section class="container" style="margin-top:58px;">
  <div class="about-banner reveal">
    <div>
      <span class="badge" style="background:rgba(255,255,255,0.16);color:#fff;margin-bottom:12px;">About Smart Home</span>
      <h2 style="margin:0 0 12px;font-size:2.1rem;color:#fff;">More Than Property,<br>It's a Home</h2>
      <p style="color:#D5E2DB;font-size:0.95rem;">We combine transparent Kerala-ready property verification, digital e-signatures, move-in/out deposit protection, and Scikit-learn rent intelligence in one seamless platform.</p>
      <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:14px;">
        <a href="<?= BASE_URL ?>/public/about.php" class="btn btn-primary">Learn More &rarr;</a>
        <a href="<?= BASE_URL ?>/public/calculators.php" class="btn btn-outline" style="background:rgba(255,255,255,0.1);color:#fff !important;border-color:rgba(255,255,255,0.28);">AI Fair Rent &amp; Tools</a>
      </div>
    </div>
    <div style="display:grid;gap:12px;">
      <div class="about-feature-item">
        <div class="kpi-circle"><i class="fas fa-bolt"></i></div>
        <div><strong style="color:var(--secondary);">KSEB 13-Digit Duplicate Blocker</strong><div style="font-size:0.83rem;color:var(--text-muted);">Prevents duplicate registrations while keeping consumer numbers masked.</div></div>
      </div>
      <div class="about-feature-item">
        <div class="kpi-circle"><i class="fas fa-file-signature"></i></div>
        <div><strong style="color:var(--secondary);">Digital E-Sign &amp; Police Verification</strong><div style="font-size:0.83rem;color:var(--text-muted);">Built-in Canvas signature pad and one-click Kerala Police form.</div></div>
      </div>
      <div class="about-feature-item">
        <div class="kpi-circle"><i class="fas fa-receipt"></i></div>
        <div><strong style="color:var(--secondary);">Razorpay/UPI &amp; HRA Receipts</strong><div style="font-size:0.83rem;color:var(--text-muted);">Instant online rent payment and downloadable HRA tax receipts.</div></div>
      </div>
      <div class="about-feature-item">
        <div class="kpi-circle"><i class="fas fa-robot"></i></div>
        <div><strong style="color:var(--secondary);">AI Fair Rent &amp; Natural Search</strong><div style="font-size:0.83rem;color:var(--text-muted);">Python Scikit-learn 25k rent predictor and smart NLP search bar.</div></div>
      </div>
    </div>
  </div>
</section>

<section class="container" style="margin-top:58px;">
  <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:12px;margin-bottom:22px;">
    <div>
      <span class="section-kicker"><i class="fas fa-magic"></i> Personalized AI Matching</span>
      <h2 style="margin:4px 0 0;font-size:1.75rem;">Smart AI Recommendations</h2>
      <p style="margin:4px 0 0;color:var(--text-muted);font-size:0.92rem;">Curated matches based on your search activity, locality demand, and fair rent pricing.</p>
    </div>
    <a href="<?= BASE_URL ?>/public/smart_recommend.php" class="btn btn-outline btn-sm">Open Match Finder &rarr;</a>
  </div>
  <div class="grid grid-3">
    <?php foreach ($recommended as $prop): ?>
      <?php include ROOT_PATH . '/includes/property_card.php'; ?>
    <?php endforeach; ?>
  </div>
</section>

<script>
document.getElementById('heroNlForm')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const q = document.getElementById('heroNlInput').value.trim();
  if (!q) return;
  const res = await fetch(`${SmartHome.baseUrl}/api/ai_tools.php?action=nl_search&query=${encodeURIComponent(q)}`);
  const data = await res.json();
  if (data.ok && data.filters) {
    const qs = new URLSearchParams(data.filters).toString();
    window.location.href = `${SmartHome.baseUrl}/public/browse.php?${qs}&nl=${encodeURIComponent(q)}`;
  }
});
</script>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
