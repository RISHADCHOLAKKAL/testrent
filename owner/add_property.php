<?php
require_once __DIR__ . '/../config/config.php';
$user = require_role('owner');
$pdo = getDB();
$uid = (int)$user['id'];

$amenitiesList = $pdo->query('SELECT * FROM amenities ORDER BY name ASC')->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $title = trim($_POST['title'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $kseb = preg_replace('/\D+/', '', trim($_POST['kseb_consumer_number'] ?? ''));
    $rent = (float)($_POST['monthly_rent'] ?? 0);
    $district = trim($_POST['district'] ?? '');
    $locality = trim($_POST['locality'] ?? '');
    $fullAddr = trim($_POST['full_address'] ?? '');

    if (strlen($title) < 5) $errors[] = 'Property title must be at least 5 characters.';
    if (strlen($desc) < 20) $errors[] = 'Please provide a detailed description (at least 20 characters).';
    if (!validate_kseb($kseb)) $errors[] = 'KSEB Consumer Number must be exactly 13 digits.';

    // KSEB Duplicate Blocker check
    if (empty($errors)) {
        $dupChk = $pdo->prepare('SELECT id, title, owner_id FROM properties WHERE kseb_consumer_number = ? LIMIT 1');
        $dupChk->execute([$kseb]);
        if ($existing = $dupChk->fetch()) {
            $errors[] = 'Duplicate Property Blocked: A property ("' . $existing['title'] . '") is already registered with this 13-digit KSEB Consumer Number. If you believe this is a shared meter or error, contact Administrator for exception review.';
        }
    }

    if (empty($errors)) {
        // Suspicious & Duplicate heuristics
        $isSuspicious = 0;
        $suspReason = null;
        if ($rent > 0 && ($rent < 1500 || $rent > 500000)) {
            $isSuspicious = 1;
            $suspReason = 'Unusually low or high monthly rent (' . format_inr($rent) . ')';
        }
        $repDesc = $pdo->prepare('SELECT id FROM properties WHERE description = ? LIMIT 1');
        $repDesc->execute([$desc]);
        if ($repDesc->fetch()) {
            $isSuspicious = 1;
            $suspReason = ($suspReason ? $suspReason . '; ' : '') . 'Repeated property description detected';
        }

        $isDupFlag = 0;
        $dupOfId = null;
        $addrChk = $pdo->prepare('SELECT id FROM properties WHERE district = ? AND locality = ? AND full_address = ? LIMIT 1');
        $addrChk->execute([$district, $locality, $fullAddr]);
        if ($ad = $addrChk->fetch()) {
            $isDupFlag = 1;
            $dupOfId = (int)$ad['id'];
        }

        $videoReelPath = null;
        if (!empty($_FILES['video_reel']['name'])) {
            $vUp = upload_file($_FILES['video_reel'], 'properties', ['video/mp4' => 'mp4', 'video/webm' => 'webm'], 20971520);
            if ($vUp['ok']) $videoReelPath = $vUp['path'];
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('
                INSERT INTO properties (
                    owner_id, title, description, listing_type, property_type,
                    full_address, district, municipality, panchayat, locality, pincode,
                    latitude, longitude, monthly_rent, advance_amount, bedrooms, bathrooms, balconies,
                    floor_number, total_floors, built_up_area, land_area, furnishing_status, parking_availability,
                    car_parking_accessible, video_tour_url, panorama_360_url, video_reel_path, available_date, property_rules, contact_preference, visiting_hours,
                    kseb_consumer_number, water_source, summer_water_availability, flood_risk, landslide_risk,
                    road_accessibility, electricity_backup, internet_availability, waste_management, solar_power,
                    pet_policy, bachelor_policy, family_only_policy, student_policy, gate_closing_time, security_facilities,
                    lifecycle_status, approval_status, is_suspicious, suspicious_reason, is_duplicate_flagged, duplicate_of_id,
                    last_confirmed_at, expires_at
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL ? DAY)
                )
            ');
            $stmt->execute([
                $uid, $title, $desc, $_POST['listing_type'] ?? 'rent', $_POST['property_type'] ?? 'House',
                $fullAddr, $district, trim($_POST['municipality'] ?? ''), trim($_POST['panchayat'] ?? ''), $locality, trim($_POST['pincode'] ?? ''),
                $_POST['latitude'] !== '' ? (float)$_POST['latitude'] : null,
                $_POST['longitude'] !== '' ? (float)$_POST['longitude'] : null,
                $rent, (float)($_POST['advance_amount'] ?? 0), (int)($_POST['bedrooms'] ?? 1), (int)($_POST['bathrooms'] ?? 1), (int)($_POST['balconies'] ?? 0),
                (int)($_POST['floor_number'] ?? 0), (int)($_POST['total_floors'] ?? 1), (int)($_POST['built_up_area'] ?? 500),
                $_POST['land_area'] !== '' ? (float)$_POST['land_area'] : null,
                $_POST['furnishing_status'] ?? 'Unfurnished', $_POST['parking_availability'] ?? 'None',
                isset($_POST['car_parking_accessible']) ? 1 : 0, trim($_POST['video_tour_url'] ?? ''),
                trim($_POST['panorama_360_url'] ?? ''), $videoReelPath,
                $_POST['available_date'] ?: date('Y-m-d'), trim($_POST['property_rules'] ?? ''),
                $_POST['contact_preference'] ?? 'Chat & Phone', trim($_POST['visiting_hours'] ?? '10:00 AM - 6:00 PM'),
                $kseb, $_POST['water_source'] ?? 'Pipeline', $_POST['summer_water_availability'] ?? 'Adequate',
                $_POST['flood_risk'] ?? 'Unknown', $_POST['landslide_risk'] ?? 'Unknown',
                $_POST['road_accessibility'] ?? 'Tar Road', $_POST['electricity_backup'] ?? 'None',
                isset($_POST['internet_availability']) ? 1 : 0, trim($_POST['waste_management'] ?? ''),
                isset($_POST['solar_power']) ? 1 : 0, isset($_POST['pet_policy']) ? 1 : 0,
                isset($_POST['bachelor_policy']) ? 1 : 0, isset($_POST['family_only_policy']) ? 1 : 0,
                isset($_POST['student_policy']) ? 1 : 0, trim($_POST['gate_closing_time'] ?? ''), trim($_POST['security_facilities'] ?? ''),
                $_POST['lifecycle_status'] ?? 'AVAILABLE',
                ($isSuspicious || $isDupFlag) ? 'flagged' : 'pending',
                $isSuspicious, $suspReason, $isDupFlag, $dupOfId,
                LISTING_EXPIRY_DAYS
            ]);
            $propId = (int)$pdo->lastInsertId();

            // Amenities
            if (!empty($_POST['amenities']) && is_array($_POST['amenities'])) {
                $amStmt = $pdo->prepare('INSERT INTO property_amenities (property_id, amenity_id) VALUES (?, ?)');
                foreach ($_POST['amenities'] as $amId) {
                    $amStmt->execute([$propId, (int)$amId]);
                }
            }

            // Images (supports Primary/Cover selection)
            if (!empty($_FILES['images']['name'][0])) {
                $primaryChoice = $_POST['primary_choice'] ?? 'new_0';
                $primaryIdx = str_starts_with($primaryChoice, 'new_') ? (int)substr($primaryChoice, 4) : 0;
                $imgStmt = $pdo->prepare('INSERT INTO property_images (property_id, image_path, is_primary) VALUES (?, ?, ?)');
                $savedCount = 0;
                foreach ($_FILES['images']['name'] as $idx => $name) {
                    if ($name === '') continue;
                    $file = [
                        'name'     => $_FILES['images']['name'][$idx],
                        'type'     => $_FILES['images']['type'][$idx],
                        'tmp_name' => $_FILES['images']['tmp_name'][$idx],
                        'error'    => $_FILES['images']['error'][$idx],
                        'size'     => $_FILES['images']['size'][$idx],
                    ];
                    $up = upload_file($file, 'properties', ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'], 5242880);
                    if ($up['ok']) {
                        $isPrim = ($idx === $primaryIdx) ? 1 : 0;
                        $imgStmt->execute([$propId, $up['path'], $isPrim]);
                        $savedCount++;
                    }
                }
                if ($savedCount > 0) {
                    $chkPrim = $pdo->prepare('SELECT COUNT(*) FROM property_images WHERE property_id = ? AND is_primary = 1');
                    $chkPrim->execute([$propId]);
                    if ((int)$chkPrim->fetchColumn() === 0) {
                        $pdo->prepare('UPDATE property_images SET is_primary = 1 WHERE property_id = ? ORDER BY id ASC LIMIT 1')->execute([$propId]);
                    }
                }
            }

            $pdo->prepare('INSERT INTO property_status_history (property_id, old_status, new_status, changed_by, reason) VALUES (?, NULL, ?, ?, ?)')
                ->execute([$propId, $_POST['lifecycle_status'] ?? 'AVAILABLE', $uid, 'Initial listing submitted for admin review']);

            $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($admins as $aid) {
                add_notification($pdo, (int)$aid, 'property', 'New Property Pending Review', $title . ' submitted by ' . $user['full_name'] . ' awaits approval.', 'admin/properties.php');
            }

            $pdo->commit();
            flash_set('success', ($isSuspicious || $isDupFlag) ? 'Property submitted and flagged for admin review.' : 'Property submitted for Admin review! It will appear on the site once approved.');
            redirect('owner/properties.php');
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'Error saving property: ' . $e->getMessage();
        }
    }
}

$dashSection = 'owner';
$activeMenu = 'add_property';
$loadLeaflet = true;
$pageTitle = 'Add Property – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="dash-layout">
  <?php require_once ROOT_PATH . '/includes/dashboard_sidebar.php'; ?>
  <main class="dash-main">
    <h2 style="margin-top:0;">Add New Property</h2>
    <?php if ($errors): ?>
      <div class="alert alert-danger"><div><?php foreach ($errors as $er) echo '<div>• ' . e($er) . '</div>'; ?></div></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="card" id="addPropForm">
      <?= csrf_field() ?>
      <h3 style="margin-top:0;">Basic Information</h3>
      <div class="grid grid-2">
        <div class="form-group"><label class="form-label">Property Title *</label><input type="text" name="title" class="form-control" required></div>
        <div class="form-group">
          <label class="form-label">13-Digit KSEB Consumer Number * (Duplicate Blocker)</label>
          <input type="text" name="kseb_consumer_number" class="form-control" maxlength="13" pattern="\d{13}" placeholder="e.g. 1156789012349" required>
          <small style="color:var(--text-muted);">Strictly unique; masked publicly as XXXX-XXXX-X1234.</small>
        </div>
      </div>
      <div class="grid grid-4">
        <div class="form-group">
          <label class="form-label">Listing Type</label>
          <select name="listing_type" class="form-control"><option value="rent">For Rent</option><option value="sale">For Sale</option></select>
        </div>
        <div class="form-group">
          <label class="form-label">Property Type</label>
          <select name="property_type" class="form-control">
            <?php foreach (PROPERTY_TYPES as $t): ?><option value="<?= e($t) ?>"><?= e($t) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label class="form-label">Monthly Rent (₹) *</label><input type="number" name="monthly_rent" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Advance Amount (₹)</label><input type="number" name="advance_amount" class="form-control" value="0"></div>
      </div>
      <div class="form-group">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
          <label class="form-label" style="margin:0;">Description *</label>
          <button type="button" id="aiWriteDescBtn" class="btn btn-accent btn-sm"><i class="fas fa-magic"></i> AI Auto-Write Description</button>
        </div>
        <textarea name="description" id="propDescField" class="form-control" rows="3" required></textarea>
      </div>

      <h3>Location &amp; Automatic Map Detection</h3>
      <div class="form-group">
        <label class="form-label">Search Location / Landmark / Address (Auto-detects coordinates) *</label>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <input type="text" id="locationSearchInput" class="form-control" style="flex:1;min-width:220px;" placeholder="Type locality, landmark, or address e.g. Infopark Kakkanad Kochi">
          <button type="button" id="geocodeBtn" class="btn btn-forest btn-sm"><i class="fas fa-map-marker-alt"></i> Detect Location</button>
        </div>
        <div id="geocodeResults" style="margin-top:6px;"></div>
        <div id="geocodeStatus" style="font-size:0.82rem;color:var(--text-muted);margin-top:4px;"></div>
        <input type="hidden" name="latitude" id="latField">
        <input type="hidden" name="longitude" id="lngField">
      </div>
      <div id="addPropMap" style="height:240px;border-radius:12px;margin-bottom:16px;border:1px solid var(--border);"></div>

      <div class="grid grid-4">
        <div class="form-group">
          <label class="form-label">District *</label>
          <select name="district" id="districtField" class="form-control" required>
            <?php foreach (KERALA_DISTRICTS as $d): ?><option value="<?= e($d) ?>"><?= e($d) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label class="form-label">Locality *</label><input type="text" name="locality" id="localityField" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Municipality / Corp</label><input type="text" name="municipality" class="form-control"></div>
        <div class="form-group"><label class="form-label">Panchayat</label><input type="text" name="panchayat" class="form-control"></div>
        <div class="form-group"><label class="form-label">PIN Code *</label><input type="text" name="pincode" id="pincodeField" class="form-control" required></div>
        <div class="form-group"><label class="form-label">Available Date *</label><input type="date" name="available_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
      </div>
      <div class="form-group"><label class="form-label">Full Address *</label><textarea name="full_address" id="fullAddressField" class="form-control" rows="2" required></textarea></div>

      <h3>Specifications &amp; Regional Attributes</h3>
      <div class="grid grid-4">
        <div class="form-group"><label class="form-label">Bedrooms</label><input type="number" name="bedrooms" class="form-control" value="2" min="0"></div>
        <div class="form-group"><label class="form-label">Bathrooms</label><input type="number" name="bathrooms" class="form-control" value="2" min="1"></div>
        <div class="form-group"><label class="form-label">Balconies</label><input type="number" name="balconies" class="form-control" value="1" min="0"></div>
        <div class="form-group"><label class="form-label">Built-up Area (sqft)</label><input type="number" name="built_up_area" class="form-control" value="1000"></div>
        <div class="form-group"><label class="form-label">Floor No.</label><input type="number" name="floor_number" class="form-control" value="0"></div>
        <div class="form-group"><label class="form-label">Total Floors</label><input type="number" name="total_floors" class="form-control" value="1"></div>
        <div class="form-group"><label class="form-label">Land Area (cents)</label><input type="text" name="land_area" class="form-control"></div>
        <div class="form-group">
          <label class="form-label">Furnishing</label>
          <select name="furnishing_status" class="form-control"><option>Unfurnished</option><option>Semi-Furnished</option><option>Fully-Furnished</option></select>
        </div>
        <div class="form-group">
          <label class="form-label">Parking</label>
          <select name="parking_availability" class="form-control"><option>None</option><option>Two-Wheeler</option><option>Car</option><option>Both</option></select>
        </div>
        <div class="form-group">
          <label class="form-label">Water Source</label>
          <select name="water_source" class="form-control"><option>Pipeline</option><option>Well</option><option>Borewell</option><option>Multiple</option></select>
        </div>
        <div class="form-group">
          <label class="form-label">Summer Water</label>
          <select name="summer_water_availability" class="form-control"><option>Adequate</option><option>Moderate</option><option>Scarce</option></select>
        </div>
        <div class="form-group">
          <label class="form-label">Road Access</label>
          <select name="road_accessibility" class="form-control"><option>Tar Road</option><option>Concrete Road</option><option>Mud Road</option><option>Narrow Lane</option></select>
        </div>
        <div class="form-group">
          <label class="form-label">Flood Risk</label>
          <select name="flood_risk" class="form-control"><option>Unknown</option><option>Low</option><option>Moderate</option><option>High</option></select>
        </div>
        <div class="form-group">
          <label class="form-label">Landslide Risk</label>
          <select name="landslide_risk" class="form-control"><option>Unknown</option><option>Low</option><option>Moderate</option><option>High</option></select>
        </div>
        <div class="form-group">
          <label class="form-label">Power Backup</label>
          <select name="electricity_backup" class="form-control"><option>None</option><option>Inverter</option><option>Generator</option><option>Solar + Inverter</option></select>
        </div>
        <div class="form-group">
          <label class="form-label">Initial Status</label>
          <select name="lifecycle_status" class="form-control"><option value="AVAILABLE">Available</option><option value="AVAILABLE_SOON">Available Soon</option></select>
        </div>
      </div>

      <div class="grid grid-3">
        <div class="form-group"><label class="form-label">Gate Closing Time</label><input type="text" name="gate_closing_time" class="form-control" placeholder="e.g. 10:30 PM"></div>
        <div class="form-group"><label class="form-label">Visiting Hours</label><input type="text" name="visiting_hours" class="form-control" value="10:00 AM - 6:00 PM"></div>
        <div class="form-group"><label class="form-label">Video Tour URL</label><input type="url" name="video_tour_url" class="form-control"></div>
      </div>

      <div style="display:flex;flex-wrap:wrap;gap:16px;margin-bottom:16px;">
        <label><input type="checkbox" name="car_parking_accessible" checked> Car Parking Accessible</label>
        <label><input type="checkbox" name="internet_availability" checked> Internet Available</label>
        <label><input type="checkbox" name="solar_power"> Solar Power</label>
        <label><input type="checkbox" name="pet_policy"> Pet Friendly</label>
        <label><input type="checkbox" name="bachelor_policy" checked> Bachelors Allowed</label>
        <label><input type="checkbox" name="family_only_policy"> Family Only</label>
        <label><input type="checkbox" name="student_policy" checked> Students Allowed</label>
      </div>

      <div class="form-group">
        <label class="form-label">Amenities</label>
        <div style="display:flex;flex-wrap:wrap;gap:12px;">
          <?php foreach ($amenitiesList as $am): ?>
            <label><input type="checkbox" name="amenities[]" value="<?= (int)$am['id'] ?>"> <?= e($am['name']) ?></label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="grid grid-2">
        <div class="form-group"><label class="form-label">360° Panorama Image URL (Pannellum)</label><input type="url" name="panorama_360_url" class="form-control" placeholder="https://pannellum.org/images/alma.jpg"></div>
        <div class="form-group"><label class="form-label">Short Vertical Video Reel (MP4/WebM)</label><input type="file" name="video_reel" accept="video/mp4,video/webm" class="form-control"></div>
      </div>
      <div class="form-group"><label class="form-label">Property Rules</label><textarea name="property_rules" class="form-control" rows="2"></textarea></div>
      <div class="form-group">
        <label class="form-label">Property Images (Multiple JPG, PNG, WEBP — Drag &amp; Drop or Click)</label>
        <div id="addDropzone" class="img-dropzone">
          <i class="fas fa-cloud-upload-alt" style="font-size:2rem;color:var(--coral);"></i>
          <div style="font-weight:700;margin-top:6px;">Drag &amp; drop multiple property photos here or click to browse</div>
          <div style="font-size:0.8rem;color:var(--text-muted);">Supports JPG, JPEG, PNG, WEBP (Max 5MB each). Click "Set Primary" to choose cover photo.</div>
        </div>
        <input type="file" id="addImgInput" name="images[]" multiple accept="image/jpeg,image/png,image/webp" style="display:none;">
        <input type="hidden" name="primary_choice" id="addPrimaryChoice" value="new_0">
        <div id="addNewImgGrid" class="img-preview-grid"></div>
        <div id="addProgressWrap" class="upload-progress-wrap"><div id="addProgressBar" class="upload-progress-bar"></div></div>
      </div>

      <button type="submit" class="btn btn-primary">Publish Property</button>
    </form>
  </main>
</div>
<script>
document.getElementById('aiWriteDescBtn')?.addEventListener('click', async () => {
  const form = document.querySelector('form');
  const payload = {
    property_type: form.property_type.value,
    bedrooms: form.bedrooms.value,
    built_up_area: form.built_up_area.value,
    locality: form.locality.value,
    district: form.district.value,
    furnishing_status: form.furnishing_status.value,
    water_source: form.water_source.value,
    parking_availability: form.parking_availability.value
  };
  const res = await fetch(`${SmartHome.baseUrl}/api/ai_tools.php?action=generate_description`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  });
  const data = await res.json();
  if (data.ok && data.description) {
    document.getElementById('propDescField').value = data.description;
    SmartHome.toast('AI description generated!');
  }
});

// Automatic Location Detection via OpenStreetMap Nominatim Geocoding
document.addEventListener('DOMContentLoaded', () => {
  const map = L.map('addPropMap').setView([10.0159, 76.3419], 8);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' }).addTo(map);
  let marker = null;

  function setPin(lat, lng, label) {
    document.getElementById('latField').value = Number(lat).toFixed(7);
    document.getElementById('lngField').value = Number(lng).toFixed(7);
    if (marker) map.removeLayer(marker);
    marker = L.marker([lat, lng], { draggable: true }).addTo(map);
    if (label) marker.bindPopup(label).openPopup();
    marker.on('dragend', () => {
      const pos = marker.getLatLng();
      document.getElementById('latField').value = pos.lat.toFixed(7);
      document.getElementById('lngField').value = pos.lng.toFixed(7);
      document.getElementById('geocodeStatus').textContent = `Confirmed pin: ${pos.lat.toFixed(5)}, ${pos.lng.toFixed(5)}`;
    });
    map.setView([lat, lng], 14);
    document.getElementById('geocodeStatus').innerHTML = `<span style="color:var(--success);font-weight:600;">✓ Location detected (${Number(lat).toFixed(5)}, ${Number(lng).toFixed(5)}). Drag pin to fine-tune.</span>`;
  }

  async function runGeocode() {
    const q = document.getElementById('locationSearchInput').value.trim();
    const statusEl = document.getElementById('geocodeStatus');
    const resBox = document.getElementById('geocodeResults');
    if (q.length < 3) {
      statusEl.innerHTML = '<span style="color:var(--danger);">Please enter at least 3 characters to search a location.</span>';
      return;
    }
    statusEl.textContent = 'Searching location...';
    resBox.innerHTML = '';
    try {
      const r = await fetch(`https://nominatim.openstreetmap.org/search?format=json&addressdetails=1&limit=5&countrycodes=in&q=${encodeURIComponent(q)}`);
      if (!r.ok) throw new Error('Geocoding error');
      const items = await r.json();
      if (!items.length) {
        statusEl.innerHTML = '<span style="color:var(--danger);">No matching location found. Try adding town or district name (e.g. Kakkanad, Ernakulam).</span>';
        return;
      }
      resBox.innerHTML = items.map((it, idx) => `
        <button type="button" class="btn btn-outline btn-sm" style="margin:3px;text-align:left;" data-idx="${idx}">
          <i class="fas fa-map-pin"></i> ${it.display_name}
        </button>
      `).join('');
      resBox.querySelectorAll('button').forEach(btn => {
        btn.addEventListener('click', () => {
          const item = items[Number(btn.dataset.idx)];
          setPin(item.lat, item.lon, item.display_name);
          const addr = item.address || {};
          if (!document.getElementById('localityField').value) {
            document.getElementById('localityField').value = addr.suburb || addr.town || addr.village || addr.city || '';
          }
          if (!document.getElementById('pincodeField').value && addr.postcode) {
            document.getElementById('pincodeField').value = addr.postcode;
          }
          if (!document.getElementById('fullAddressField').value) {
            document.getElementById('fullAddressField').value = item.display_name;
          }
          resBox.innerHTML = '';
        });
      });
      // Auto-select first result immediately
      setPin(items[0].lat, items[0].lon, items[0].display_name);
    } catch (err) {
      statusEl.innerHTML = '<span style="color:var(--danger);">Unable to reach geocoding service. Check internet connection and try again.</span>';
    }
  }

  document.getElementById('geocodeBtn')?.addEventListener('click', runGeocode);
});
</script>
<script src="<?= BASE_URL ?>/assets/js/property_images.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  new PropertyImageManager({
    dropzoneId: 'addDropzone',
    inputId: 'addImgInput',
    newGridId: 'addNewImgGrid',
    primaryInputId: 'addPrimaryChoice',
    formId: 'addPropForm',
    progressWrapId: 'addProgressWrap',
    progressBarId: 'addProgressBar'
  });
});
</script>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

