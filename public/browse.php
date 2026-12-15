<?php
require_once __DIR__ . '/../config/config.php';
$pdo = getDB();
$user = current_user();

// Handle Save Search Filter
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_search_name'])) {
    require_login();
    require_csrf();
    $name = trim($_POST['save_search_name']);
    $filtersJson = $_POST['filters_json'] ?? '{}';
    if ($name !== '') {
        $pdo->prepare("INSERT INTO user_bookmarks (user_id, bookmark_type, title, filters_json) VALUES (?, 'saved_search', ?, ?)")
            ->execute([$user['id'], $name, $filtersJson]);
        flash_set('success', 'Search filter saved.');
    }
    redirect('public/browse.php?' . ($_POST['query_string'] ?? ''));
}

$savedSearches = [];
$recentlyViewed = [];
if ($user) {
    $ss = $pdo->prepare("SELECT id, user_id, title AS search_name, filters_json, created_at FROM user_bookmarks WHERE user_id = ? AND bookmark_type = 'saved_search' ORDER BY created_at DESC LIMIT 5");
    $ss->execute([$user['id']]);
    $savedSearches = $ss->fetchAll();

    $rv = $pdo->prepare("
        SELECT DISTINCT p.id, p.title, p.district, p.monthly_rent
        FROM activity_logs pv
        JOIN properties p ON p.id = pv.property_id
        WHERE pv.log_domain = 'analytics' AND pv.event_type = 'property_view' AND pv.actor_id = ?
        ORDER BY pv.created_at DESC LIMIT 4
    ");
    $rv->execute([$user['id']]);
    $recentlyViewed = $rv->fetchAll();
}

$loadLeaflet = true;
$pageTitle = 'Browse Properties – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="container" style="margin-top:28px;">
  <div class="page-banner">
    <div>
      <span class="badge" style="background:rgba(255,255,255,0.16);color:#fff;margin-bottom:8px;"><i class="fas fa-compass"></i> Verified Discovery</span>
      <h1 style="font-size:1.85rem;">Browse Verified Kerala Properties</h1>
      <p id="resultCountText" style="margin-top:4px;">Loading properties...</p>
    </div>
    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
      <button type="button" class="btn btn-outline btn-sm" id="toggleMapBtn" style="background:rgba(255,255,255,0.12);color:#fff !important;border-color:rgba(255,255,255,0.3);"><i class="fas fa-map-marked-alt"></i> Map View</button>
      <select id="sortSelect" class="form-control" style="width:auto;min-width:170px;">
        <option value="newest" <?= ($_GET['sort']??'')==='newest'?'selected':'' ?>>Recently Added</option>
        <option value="rent_asc" <?= ($_GET['sort']??'')==='rent_asc'?'selected':'' ?>>Lowest Rent</option>
        <option value="rent_desc" <?= ($_GET['sort']??'')==='rent_desc'?'selected':'' ?>>Highest Rent</option>
        <option value="most_viewed" <?= ($_GET['sort']??'')==='most_viewed'?'selected':'' ?>>Most Viewed</option>
      </select>
    </div>
  </div>

  <div class="browse-split-grid">
    <!-- Mobile Filter Toggle (Hidden on Desktop) -->
    <div style="grid-column:1 / -1;display:contents;">
      <button type="button" id="mobileFilterToggle" class="btn btn-outline btn-sm mobile-filter-toggle">
        <span><i class="fas fa-sliders-h"></i> Search Filters &amp; Saved Searches</span>
        <i class="fas fa-chevron-down" id="mobileFilterIcon"></i>
      </button>
    </div>
    <!-- Filters Sidebar -->
    <aside class="card browse-filters-aside mobile-collapsed" id="browseFiltersAside">
      <h3 style="margin-top:0;">Advanced Filters</h3>
      <form id="filterForm">
        <div class="form-group">
          <label class="form-label">District</label>
          <select name="district" class="form-control">
            <option value="">All Districts</option>
            <?php foreach (KERALA_DISTRICTS as $d): ?>
              <option value="<?= e($d) ?>" <?= ($_GET['district']??'')===$d?'selected':'' ?>><?= e($d) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Locality</label>
          <input type="text" name="locality" class="form-control" placeholder="e.g. Kakkanad" value="<?= e($_GET['locality'] ?? '') ?>">
        </div>
        <div class="grid grid-2">
          <div class="form-group">
            <label class="form-label">Min Rent (₹)</label>
            <input type="number" name="min_rent" class="form-control" value="<?= e($_GET['min_rent'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Max Rent (₹)</label>
            <input type="number" name="max_rent" class="form-control" value="<?= e($_GET['max_rent'] ?? '') ?>">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Max Advance (₹)</label>
          <input type="number" name="max_advance" class="form-control" value="<?= e($_GET['max_advance'] ?? '') ?>">
        </div>
        <div class="grid grid-2">
          <div class="form-group">
            <label class="form-label">Type</label>
            <select name="property_type" class="form-control">
              <option value="">Any</option>
              <?php foreach (PROPERTY_TYPES as $t): ?>
                <option value="<?= e($t) ?>" <?= ($_GET['property_type']??'')===$t?'selected':'' ?>><?= e($t) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">BHK</label>
            <select name="bedrooms" class="form-control">
              <option value="">Any</option>
              <option value="1" <?= ($_GET['bedrooms']??'')==='1'?'selected':'' ?>>1 BHK</option>
              <option value="2" <?= ($_GET['bedrooms']??'')==='2'?'selected':'' ?>>2 BHK</option>
              <option value="3" <?= ($_GET['bedrooms']??'')==='3'?'selected':'' ?>>3 BHK</option>
              <option value="4" <?= ($_GET['bedrooms']??'')==='4'?'selected':'' ?>>4+ BHK</option>
            </select>
          </div>
        </div>
        <div class="grid grid-2">
          <div class="form-group">
            <label class="form-label">Furnishing</label>
            <select name="furnishing_status" class="form-control">
              <option value="">Any</option>
              <option value="Unfurnished">Unfurnished</option>
              <option value="Semi-Furnished">Semi-Furnished</option>
              <option value="Fully-Furnished">Fully-Furnished</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Parking</label>
            <select name="parking_availability" class="form-control">
              <option value="">Any</option>
              <option value="Two-Wheeler">Two-Wheeler</option>
              <option value="Car">Car</option>
              <option value="Both">Both</option>
            </select>
          </div>
        </div>
        <div class="grid grid-2">
          <div class="form-group">
            <label class="form-label">Water Source</label>
            <select name="water_source" class="form-control">
              <option value="">Any</option>
              <option value="Well">Well</option>
              <option value="Borewell">Borewell</option>
              <option value="Pipeline">Pipeline</option>
              <option value="Multiple">Multiple</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Availability</label>
            <select name="availability" class="form-control">
              <option value="">All Active</option>
              <option value="now">Available Now</option>
              <option value="soon">Available Soon</option>
            </select>
          </div>
        </div>
        <div class="grid grid-2">
          <div class="form-group">
            <label class="form-label">Flood Risk</label>
            <select name="flood_risk" class="form-control">
              <option value="">Any</option>
              <option value="Low">Low</option>
              <option value="Moderate">Moderate</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Landslide Risk</label>
            <select name="landslide_risk" class="form-control">
              <option value="">Any</option>
              <option value="Low">Low</option>
              <option value="Moderate">Moderate</option>
            </select>
          </div>
        </div>

        <div style="display:grid;gap:6px;font-size:0.86rem;margin-bottom:14px;">
          <label><input type="checkbox" name="pet_policy" value="1"> Pet-Friendly</label>
          <label><input type="checkbox" name="family_only" value="1"> Family-Only</label>
          <label><input type="checkbox" name="bachelor_policy" value="1"> Bachelor-Friendly</label>
          <label><input type="checkbox" name="student_policy" value="1"> Student-Friendly</label>
          <label><input type="checkbox" name="internet" value="1"> Internet Available</label>
          <label><input type="checkbox" name="verified_owner" value="1"> Verified Owner Only</label>
          <label><input type="checkbox" name="newly_listed" value="1"> Newly Listed (7 days)</label>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;">Apply Filters</button>
        <button type="button" id="resetFiltersBtn" class="btn btn-outline btn-sm" style="width:100%;margin-top:8px;">Reset</button>
      </form>

      <?php if ($user): ?>
        <hr style="border:none;border-top:1px solid var(--border);margin:18px 0;">
        <form method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="filters_json" id="saveFiltersJson">
          <input type="hidden" name="query_string" id="saveQueryStr">
          <div class="form-group">
            <label class="form-label">Save This Search</label>
            <div style="display:flex;gap:6px;">
              <input type="text" name="save_search_name" class="form-control" placeholder="e.g. Kochi 2BHK" required>
              <button type="submit" class="btn btn-accent btn-sm">Save</button>
            </div>
          </div>
        </form>
        <?php if ($savedSearches): ?>
          <div style="font-size:0.82rem;">
            <strong>Saved Searches:</strong>
            <?php foreach ($savedSearches as $ss): ?>
              <div><a href="<?= BASE_URL ?>/public/browse.php?<?= http_build_query(json_decode($ss['filters_json'], true) ?: []) ?>"><?= e($ss['search_name']) ?></a></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>

      <?php if ($recentlyViewed): ?>
        <hr style="border:none;border-top:1px solid var(--border);margin:18px 0;">
        <div style="font-size:0.82rem;">
          <strong>Recently Viewed:</strong>
          <?php foreach ($recentlyViewed as $rv): ?>
            <div style="margin-top:4px;"><a href="<?= BASE_URL ?>/public/property_details.php?id=<?= (int)$rv['id'] ?>"><?= e($rv['title']) ?></a> (<?= format_inr($rv['monthly_rent']) ?>)</div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </aside>

    <!-- Results + Map -->
    <div>
      <!-- AI Natural Language Search Bar -->
      <form id="browseNlForm" class="ai-nl-bar" style="margin-top:0;margin-bottom:18px;">
        <i class="fas fa-sparkles" style="color:var(--coral);"></i>
        <input type="text" id="browseNlInput" value="<?= e($_GET['nl'] ?? '') ?>" placeholder="<?= e(t('ai_search_ph')) ?>">
        <button type="submit" class="btn btn-primary btn-sm"><?= e(t('ai_search_btn')) ?></button>
      </form>

      <div id="mapContainer" class="card" style="display:none;margin-bottom:20px;padding:10px;">
        <div id="browseMap" style="height:380px;border-radius:8px;"></div>
      </div>

      <div id="resultsGrid" class="grid grid-3"></div>
      <div id="paginationBar" style="display:flex;justify-content:center;gap:8px;margin-top:26px;"></div>
    </div>
  </div>
</div>

<script>
let currentPage = 1;
let mapInstance = null;
let mapMarkers = [];

async function loadProperties(page = 1) {
  currentPage = page;
  const grid = document.getElementById('resultsGrid');
  grid.innerHTML = '<div class="skeleton-card"></div><div class="skeleton-card"></div><div class="skeleton-card"></div>';

  const form = document.getElementById('filterForm');
  const fd = new FormData(form);
  const params = new URLSearchParams();
  for (const [k, v] of fd.entries()) {
    if (v !== '') params.append(k, v);
  }
  // Carry URL params from NL search if form fields aren't set yet
  const urlParams = new URLSearchParams(window.location.search);
  for (const [k, v] of urlParams.entries()) {
    if (!params.has(k) && k !== 'nl' && v !== '') params.set(k, v);
  }
  params.set('sort', document.getElementById('sortSelect').value);
  params.set('page', page);

  const jsonObj = Object.fromEntries(params.entries());
  const sf = document.getElementById('saveFiltersJson');
  const sq = document.getElementById('saveQueryStr');
  if (sf) sf.value = JSON.stringify(jsonObj);
  if (sq) sq.value = params.toString();

  const res = await fetch(`${SmartHome.baseUrl}/api/search.php?${params.toString()}`);
  const data = await res.json();
  renderResults(data);
  updateMap(data.properties || []);
}

function renderResults(data) {
  const grid = document.getElementById('resultsGrid');
  const countEl = document.getElementById('resultCountText');
  const pagEl = document.getElementById('paginationBar');

  countEl.textContent = `${data.total} matching propert${data.total === 1 ? 'y' : 'ies'} found`;
  if (!data.properties || data.properties.length === 0) {
    grid.innerHTML = '<div class="card" style="grid-column:1/-1;text-align:center;"><h3>No properties matched your filters</h3><p>Try adjusting your rent range or district.</p></div>';
    pagEl.innerHTML = '';
    return;
  }

  grid.innerHTML = data.properties.map(p => `
    <div class="prop-card reveal visible">
      <div class="prop-img-wrap">
        <a href="${SmartHome.baseUrl}/public/property_details.php?id=${p.id}">
          <img src="${p.image_url}" alt="${p.title}">
        </a>
        <span class="badge badge-${p.status_meta.badge} prop-status-tag">${p.status_meta.label}</span>
        <span class="prop-type-tag">${p.property_type}</span>
      </div>
      <div class="prop-body">
        <div style="display:flex;justify-content:space-between;align-items:center;">
          <div class="prop-price">₹${Number(p.monthly_rent).toLocaleString('en-IN')}<span>/mo</span></div>
          ${p.is_verified_owner == 1 ? '<span class="badge badge-success">Verified</span>' : ''}
        </div>
        <a href="${SmartHome.baseUrl}/public/property_details.php?id=${p.id}" class="prop-title">${p.title}</a>
        <div class="prop-loc"><i class="fas fa-map-marker-alt" style="color:var(--coral);"></i> ${p.locality}, ${p.district}</div>
        <div class="prop-meta">
          <span><i class="fas fa-bed"></i> ${p.bedrooms} BHK</span>
          <span><i class="fas fa-bath"></i> ${p.bathrooms} Bath</span>
          <span><i class="fas fa-ruler-combined"></i> ${p.built_up_area} sqft</span>
          <button type="button" onclick="SmartHome.toggleCompare(${p.id})" class="btn btn-outline btn-sm" style="margin-left:auto;padding:3px 9px;font-size:0.74rem;">+ Compare</button>
        </div>
        <a href="${SmartHome.baseUrl}/public/property_details.php?id=${p.id}" class="btn btn-primary btn-sm" style="width:100%;">View Details &rarr;</a>
      </div>
    </div>
  `).join('');
  SmartHome.initCardTilt();

  let pagHtml = '';
  for (let i = 1; i <= data.total_pages; i++) {
    pagHtml += `<button class="btn btn-sm ${i === data.page ? 'btn-primary' : 'btn-outline'}" onclick="loadProperties(${i})">${i}</button>`;
  }
  pagEl.innerHTML = pagHtml;
}

function updateMap(props) {
  if (!mapInstance) return;
  mapMarkers.forEach(m => mapInstance.removeLayer(m));
  mapMarkers = [];
  const bounds = [];
  props.forEach(p => {
    if (p.latitude && p.longitude) {
      const m = L.marker([Number(p.latitude), Number(p.longitude)]).addTo(mapInstance)
        .bindPopup(`<strong>${p.title}</strong><br>₹${Number(p.monthly_rent).toLocaleString('en-IN')}/mo<br><a href="${SmartHome.baseUrl}/public/property_details.php?id=${p.id}">View Details</a>`);
      mapMarkers.push(m);
      bounds.push([Number(p.latitude), Number(p.longitude)]);
    }
  });
  if (bounds.length) mapInstance.fitBounds(bounds, { padding: [30, 30] });
}

document.getElementById('filterForm').addEventListener('submit', e => {
  e.preventDefault();
  loadProperties(1);
});
document.getElementById('sortSelect').addEventListener('change', () => loadProperties(1));
document.getElementById('resetFiltersBtn').addEventListener('click', () => {
  document.getElementById('filterForm').reset();
  loadProperties(1);
});
document.getElementById('mobileFilterToggle')?.addEventListener('click', () => {
  const aside = document.getElementById('browseFiltersAside');
  const icon = document.getElementById('mobileFilterIcon');
  if (!aside) return;
  const collapsed = aside.classList.toggle('mobile-collapsed');
  if (icon) icon.className = collapsed ? 'fas fa-chevron-down' : 'fas fa-chevron-up';
});

document.getElementById('toggleMapBtn').addEventListener('click', () => {
  const mc = document.getElementById('mapContainer');
  const show = mc.style.display === 'none';
  mc.style.display = show ? 'block' : 'none';
  if (show && !mapInstance) {
    mapInstance = L.map('browseMap').setView([10.0159, 76.3419], 7);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' }).addTo(mapInstance);
    loadProperties(currentPage);
  }
  if (show && mapInstance) {
    setTimeout(() => mapInstance.invalidateSize(), 120);
  }
});

document.getElementById('browseNlForm')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const q = document.getElementById('browseNlInput').value.trim();
  if (!q) return;
  const res = await fetch(`${SmartHome.baseUrl}/api/ai_tools.php?action=nl_search&query=${encodeURIComponent(q)}`);
  const data = await res.json();
  if (data.ok && data.filters) {
    const qs = new URLSearchParams(data.filters).toString();
    window.location.href = `${SmartHome.baseUrl}/public/browse.php?${qs}&nl=${encodeURIComponent(q)}`;
  }
});

document.addEventListener('DOMContentLoaded', () => loadProperties(1));
</script>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

