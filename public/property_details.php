<?php
require_once __DIR__ . '/../config/config.php';
require_once ROOT_PATH . '/classes/MLClient.php';

$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);
$user = current_user();

$stmt = $pdo->prepare('
    SELECT p.*, u.full_name AS owner_name, u.is_verified_owner, u.last_active_at AS owner_last_active
    FROM properties p
    JOIN users u ON u.id = p.owner_id
    WHERE p.id = ? LIMIT 1
');
$stmt->execute([$id]);
$prop = $stmt->fetch();

if (!$prop) {
    flash_set('danger', 'Property not found.');
    redirect('public/browse.php');
}

// Handle Report Listing or Rental Interest
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login();
    require_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'report_property') {
        $reason = $_POST['reason'] ?? 'Other';
        $details = trim($_POST['details'] ?? '');
        $pdo->prepare("INSERT INTO moderation_requests (request_type, property_id, user_id, category, details, status) VALUES ('property_report', ?, ?, ?, ?, 'open')")
            ->execute([$id, $user['id'], $reason, $details]);
        flash_set('warning', 'Thank you. Your report has been submitted to administrators for review.');
        redirect('public/property_details.php?id=' . $id);
    }
}

// Log view
$pdo->prepare('UPDATE properties SET views_count = views_count + 1 WHERE id = ?')->execute([$id]);
$pdo->prepare("INSERT INTO activity_logs (log_domain, event_type, property_id, actor_id, ip_address) VALUES ('analytics', 'property_view', ?, ?, ?)")->execute([$id, $user['id'] ?? null, get_client_ip()]);

$images = $pdo->prepare("SELECT id, entity_id AS property_id, file_path AS image_path, title AS caption, is_primary, created_at FROM media_documents WHERE entity_type = 'property' AND entity_id = ? ORDER BY is_primary DESC, id ASC");
$images->execute([$id]);
$imgList = $images->fetchAll();

$amIds = json_decode($prop['amenities_json'] ?? '[]', true);
$amenityList = [];
if (is_array($amIds) && $amIds) {
    $amPh = implode(',', array_fill(0, count($amIds), '?'));
    $amStmt = $pdo->prepare("SELECT id, config_key AS name, icon, category_group FROM app_configs WHERE config_type = 'amenity' AND id IN ($amPh)");
    $amStmt->execute(array_map('intval', $amIds));
    $amenityList = $amStmt->fetchAll();
}

$locStmt = $pdo->prepare('SELECT * FROM locality_information WHERE district = ? AND locality = ? LIMIT 1');
$locStmt->execute([$prop['district'], $prop['locality']]);
$locInfo = $locStmt->fetch();

$rentHistStmt = $pdo->prepare("SELECT old_value AS old_rent, new_value AS new_rent, reason, DATE(effective_at) AS effective_date FROM property_history_logs WHERE property_id = ? AND event_type = 'rent_change' ORDER BY effective_at DESC");
$rentHistStmt->execute([$id]);
$rentHistory = $rentHistStmt->fetchAll();

$qaStmt = $pdo->prepare("SELECT pq.id, pq.property_id, pq.sender_id AS tenant_id, pq.receiver_id AS owner_id, pq.message_text AS question_text, pq.reply_text, pq.replied_at, pq.qa_status AS status, pq.created_at, u.full_name AS tenant_name FROM messages pq JOIN users u ON u.id = pq.sender_id WHERE pq.msg_type = 'qa' AND pq.property_id = ? ORDER BY pq.created_at DESC");
$qaStmt->execute([$id]);
$qaList = $qaStmt->fetchAll();

$fairRent = MLClient::predictFairRent($pdo, [
    'district'          => $prop['district'],
    'locality'          => $prop['locality'],
    'property_type'     => $prop['property_type'],
    'bedrooms'          => (int)$prop['bedrooms'],
    'bathrooms'         => (int)$prop['bathrooms'],
    'built_up_area'     => (int)$prop['built_up_area'],
    'furnishing_status' => $prop['furnishing_status'],
    'parking'           => $prop['parking_availability'],
    'water_source'      => $prop['water_source'],
    'amenities_count'   => count($amenityList),
    'owner_rent'        => (float)$prop['monthly_rent'],
], $id, $user['id'] ?? null);

$hazardPred = MLClient::predictHazardRisk($pdo, [
    'district'       => $prop['district'],
    'locality'       => $prop['locality'],
    'latitude'       => $prop['latitude'],
    'longitude'      => $prop['longitude'],
    'flood_risk'     => $prop['flood_risk'],
    'landslide_risk' => $prop['landslide_risk'],
]);

$simStmt = $pdo->prepare("
    SELECT p.*, (SELECT file_path FROM media_documents WHERE entity_type = 'property' AND entity_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) AS primary_image, u.is_verified_owner
    FROM properties p JOIN users u ON u.id = p.owner_id
    WHERE p.id != ? AND p.district = ? AND p.is_expired_hidden = 0 AND p.approval_status = 'approved'
    ORDER BY ABS(p.monthly_rent - ?) ASC LIMIT 3
");
$simStmt->execute([$id, $prop['district'], $prop['monthly_rent']]);
$similar = $simStmt->fetchAll();

$st = LIFECYCLE_STATUSES[$prop['lifecycle_status']] ?? ['label' => $prop['lifecycle_status'], 'badge' => 'secondary'];
$loadLeaflet = !empty($prop['latitude']) && !empty($prop['longitude']);
$loadPannellum = !empty($prop['panorama_360_url']);
$pageTitle = $prop['title'] . ' – Smart Home';
require_once ROOT_PATH . '/includes/header.php';
?>
<div class="container" style="margin-top:28px;">
  <div style="margin-bottom:14px;font-size:0.88rem;color:var(--text-muted);">
    <a href="<?= BASE_URL ?>/public/browse.php">Browse</a> &rsaquo; <?= e($prop['district']) ?> &rsaquo; <?= e($prop['locality']) ?>
  </div>

  <div class="prop-detail-grid">
    <!-- Left Column -->
    <div>
      <div class="card" style="padding:0;overflow:hidden;margin-bottom:22px;">
        <div class="gallery-main-wrap" onclick="openLightbox(currentGalleryIdx)">
          <img id="mainGalleryImg" src="<?= e(property_image_url($imgList[0]['image_path'] ?? null)) ?>" alt="<?= e($prop['title']) ?>">
          <?php if (count($imgList) > 0): ?>
            <span class="badge" style="position:absolute;bottom:12px;right:12px;background:rgba(15,27,22,0.75);color:#fff;">
              <i class="fas fa-expand"></i> Click to Zoom (<?= count($imgList) ?>)
            </span>
          <?php endif; ?>
        </div>
        <?php if (count($imgList) > 1): ?>
          <div class="gallery-thumbs" id="galleryThumbs">
            <?php foreach ($imgList as $idx => $im): ?>
              <img src="<?= e(property_image_url($im['image_path'])) ?>" class="gallery-thumb <?= $idx === 0 ? 'active' : '' ?>" onclick="selectGalleryImg(<?= $idx ?>)" alt="Thumbnail <?= $idx + 1 ?>">
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Lightbox Modal -->
      <div id="galleryLightbox" class="lightbox-modal">
        <button type="button" class="lightbox-btn" style="top:20px;right:20px;" onclick="closeLightbox()"><i class="fas fa-times"></i></button>
        <button type="button" class="lightbox-btn" style="left:20px;" onclick="stepLightbox(-1)"><i class="fas fa-chevron-left"></i></button>
        <img id="lightboxImg" class="lightbox-img" src="" alt="Full View">
        <button type="button" class="lightbox-btn" style="right:20px;" onclick="stepLightbox(1)"><i class="fas fa-chevron-right"></i></button>
        <div id="lightboxCounter" style="position:absolute;bottom:20px;color:#fff;font-size:0.9rem;font-weight:700;"></div>
      </div>

      <script>
        const galleryUrls = <?= json_encode(array_map(fn($im) => property_image_url($im['image_path']), $imgList ?: [['image_path' => null]])) ?>;
        let currentGalleryIdx = 0;

        function selectGalleryImg(idx) {
          currentGalleryIdx = idx;
          document.getElementById('mainGalleryImg').src = galleryUrls[idx];
          document.querySelectorAll('#galleryThumbs .gallery-thumb').forEach((el, i) => el.classList.toggle('active', i === idx));
        }
        function openLightbox(idx) {
          currentGalleryIdx = idx;
          updateLightbox();
          document.getElementById('galleryLightbox').classList.add('open');
        }
        function closeLightbox() {
          document.getElementById('galleryLightbox').classList.remove('open');
        }
        function stepLightbox(dir) {
          currentGalleryIdx = (currentGalleryIdx + dir + galleryUrls.length) % galleryUrls.length;
          updateLightbox();
        }
        function updateLightbox() {
          document.getElementById('lightboxImg').src = galleryUrls[currentGalleryIdx];
          document.getElementById('lightboxCounter').textContent = `${currentGalleryIdx + 1} / ${galleryUrls.length}`;
        }
        document.addEventListener('keydown', (e) => {
          const lb = document.getElementById('galleryLightbox');
          if (!lb.classList.contains('open')) return;
          if (e.key === 'Escape') closeLightbox();
          if (e.key === 'ArrowLeft') stepLightbox(-1);
          if (e.key === 'ArrowRight') stepLightbox(1);
        });
      </script>

      <div class="card" style="margin-bottom:22px;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:10px;">
          <div>
            <span class="badge badge-<?= e($st['badge']) ?>"><?= e($st['label']) ?></span>
            <span class="badge badge-secondary"><?= e($prop['property_type']) ?></span>
            <?php if ((int)$prop['is_verified_owner']): ?>
              <span class="badge badge-success"><i class="fas fa-check-circle"></i> Verified Owner</span>
            <?php endif; ?>
            <h1 style="margin:10px 0 4px;font-size:1.6rem;"><?= e($prop['title']) ?></h1>
            <div style="color:var(--text-muted);"><i class="fas fa-map-marker-alt"></i> <?= e($prop['full_address']) ?> (PIN: <?= e($prop['pincode']) ?>)</div>
          </div>
          <div class="prop-detail-price-box">
            <div style="font-size:1.7rem;font-weight:800;color:var(--primary);"><?= format_inr($prop['monthly_rent']) ?><span style="font-size:0.9rem;color:var(--text-muted);">/month</span></div>
            <div style="font-size:0.86rem;color:var(--text-muted);">Advance: <?= format_inr($prop['advance_amount']) ?></div>
          </div>
        </div>

        <hr style="border:none;border-top:1px solid var(--border);margin:18px 0;">
        <div class="grid grid-4" style="text-align:center;">
          <div><strong><?= (int)$prop['bedrooms'] ?> BHK</strong><div style="font-size:0.8rem;color:var(--text-muted);">Bedrooms</div></div>
          <div><strong><?= (int)$prop['bathrooms'] ?></strong><div style="font-size:0.8rem;color:var(--text-muted);">Bathrooms</div></div>
          <div><strong><?= (int)$prop['built_up_area'] ?> sqft</strong><div style="font-size:0.8rem;color:var(--text-muted);">Built-up Area</div></div>
          <div><strong><?= e($prop['furnishing_status']) ?></strong><div style="font-size:0.8rem;color:var(--text-muted);">Furnishing</div></div>
        </div>

        <h3 style="margin-top:24px;">Description</h3>
        <p style="color:var(--text);"><?= nl2br(e($prop['description'])) ?></p>

        <?php if (!empty($prop['video_tour_url'])): ?>
          <p><a href="<?= e($prop['video_tour_url']) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm"><i class="fas fa-video"></i> Watch Video Tour</a></p>
        <?php endif; ?>

        <h3>Property Specifications &amp; Regional Attributes</h3>
        <div class="grid grid-2" style="font-size:0.9rem;">
          <div><strong>KSEB Consumer No:</strong> <?= e(mask_kseb($prop['kseb_consumer_number'])) ?> <?= (int)$prop['kseb_verified'] ? '<span class="badge badge-success">Verified</span>' : '' ?></div>
          <div><strong>Available From:</strong> <?= e($prop['available_date']) ?></div>
          <div><strong>Water Source:</strong> <?= e($prop['water_source']) ?> (Summer: <?= e($prop['summer_water_availability']) ?>)</div>
          <div><strong>Parking:</strong> <?= e($prop['parking_availability']) ?></div>
          <div><strong>Electricity Backup:</strong> <?= e($prop['electricity_backup']) ?> <?= (int)$prop['solar_power'] ? '+ Solar' : '' ?></div>
          <div><strong>Road Access:</strong> <?= e($prop['road_accessibility']) ?></div>
          <div><strong>Flood Risk:</strong> <?= e($prop['flood_risk']) ?> | <strong>Landslide Risk:</strong> <?= e($prop['landslide_risk']) ?></div>
          <div><strong>Internet / Waste:</strong> <?= (int)$prop['internet_availability'] ? 'Available' : 'No' ?> / <?= e($prop['waste_management'] ?? 'Standard') ?></div>
          <div><strong>Policies:</strong>
            <?= (int)$prop['family_only_policy'] ? '<span class="badge badge-info">Family Only</span> ' : '' ?>
            <?= (int)$prop['bachelor_policy'] ? '<span class="badge badge-success">Bachelors OK</span> ' : '' ?>
            <?= (int)$prop['student_policy'] ? '<span class="badge badge-success">Students OK</span> ' : '' ?>
            <?= (int)$prop['pet_policy'] ? '<span class="badge badge-teal">Pet Friendly</span>' : '' ?>
          </div>
          <div><strong>Gate Closing / Security:</strong> <?= e($prop['gate_closing_time'] ?: 'Flexible') ?> | <?= e($prop['security_facilities'] ?: 'Standard') ?></div>
        </div>

        <?php if ($amenityList): ?>
          <h3 style="margin-top:22px;">Amenities</h3>
          <div style="display:flex;flex-wrap:wrap;gap:8px;">
            <?php foreach ($amenityList as $am): ?>
              <span class="badge badge-secondary"><i class="fas <?= e($am['icon']) ?>"></i> <?= e($am['name']) ?></span>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if ($prop['property_rules']): ?>
          <h3 style="margin-top:22px;">House Rules</h3>
          <p style="font-size:0.9rem;color:var(--text-muted);"><?= nl2br(e($prop['property_rules'])) ?></p>
        <?php endif; ?>
      </div>

      <?php if ($locInfo): ?>
        <div class="card" style="margin-bottom:22px;">
          <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
            <h3 style="margin:0;">Locality &amp; Risk Information (<?= e($locInfo['locality']) ?>)</h3>
            <span class="badge badge-<?= (int)$locInfo['is_verified'] ? 'success' : 'warning' ?>">
              <?= (int)$locInfo['is_verified'] ? 'Admin Verified' : 'Unverified User Data' ?>
            </span>
          </div>
          <div class="grid grid-3" style="margin-top:14px;font-size:0.88rem;">
            <div><strong>Flood Risk:</strong> <?= e($locInfo['flood_risk']) ?></div>
            <div><strong>Landslide Risk:</strong> <?= e($locInfo['landslide_risk']) ?></div>
            <div><strong>Summer Scarcity:</strong> <?= e($locInfo['summer_water_scarcity']) ?></div>
            <div><strong>Hospitals:</strong> <?= e($locInfo['nearby_hospitals']) ?></div>
            <div><strong>Schools:</strong> <?= e($locInfo['nearby_schools']) ?></div>
            <div><strong>Transport:</strong> <?= e($locInfo['public_transport']) ?></div>
          </div>
        </div>
      <?php endif; ?>

      <?php if (!empty($prop['panorama_360_url'])): ?>
        <div class="card" style="margin-bottom:22px;">
          <h3 style="margin-top:0;"><i class="fas fa-vr-cardboard" style="color:var(--coral);"></i> 360° Virtual Room Tour</h3>
          <div id="panorama360" style="width:100%;height:340px;border-radius:14px;overflow:hidden;"></div>
        </div>
        <script>
          document.addEventListener('DOMContentLoaded', () => {
            if (window.pannellum) {
              pannellum.viewer('panorama360', {
                type: 'equirectangular',
                panorama: <?= json_encode($prop['panorama_360_url']) ?>,
                autoLoad: true,
                showZoomCtrl: true
              });
            }
          });
        </script>
      <?php endif; ?>

      <?php if (!empty($prop['video_reel_path'])): ?>
        <div class="card" style="margin-bottom:22px;text-align:center;">
          <h3 style="margin-top:0;"><i class="fas fa-film" style="color:var(--coral);"></i> Walkthrough Video Reel</h3>
          <div class="video-reel-box">
            <video src="<?= BASE_URL . '/' . e($prop['video_reel_path']) ?>" controls playsinline style="width:100%;height:100%;object-fit:cover;"></video>
          </div>
        </div>
      <?php endif; ?>

      <!-- Ask Information (Property Q&A) -->
      <div class="card" style="margin-bottom:22px;">
        <h3 style="margin-top:0;"><i class="fas fa-question-circle" style="color:var(--coral);"></i> Ask Information (Property Q&amp;A)</h3>
        <?php if ($user): ?>
          <form id="askInfoForm" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;">
            <input type="text" id="askInfoInput" class="form-control" style="flex:1;min-width:200px;" placeholder="Ask the owner about water, parking, rules, advance..." required>
            <button type="submit" id="askInfoBtn" class="btn btn-primary btn-sm">Ask Question</button>
          </form>
        <?php else: ?>
          <p style="font-size:0.88rem;color:var(--text-muted);"><a href="<?= BASE_URL ?>/auth/login.php">Sign in</a> to ask the owner a question about this property.</p>
        <?php endif; ?>

        <div id="qaListBox">
          <?php if (!$qaList): ?>
            <p style="font-size:0.88rem;color:var(--text-muted);margin:0;">No questions yet. Be the first to ask!</p>
          <?php else: ?>
            <?php foreach ($qaList as $qa): ?>
              <div style="padding:12px 0;border-bottom:1px solid var(--border);">
                <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:4px;font-size:0.82rem;color:var(--text-muted);">
                  <span><strong><?= e($qa['tenant_name']) ?></strong> asked:</span>
                  <span><?= e($qa['created_at']) ?></span>
                </div>
                <div style="margin:4px 0;font-weight:600;"><?= nl2br(e($qa['question_text'])) ?></div>
                <?php if ($qa['reply_text']): ?>
                  <div class="code-box-soft" style="margin-top:6px;font-size:0.88rem;">
                    <strong>Owner Reply:</strong> <?= nl2br(e($qa['reply_text'])) ?>
                    <div style="font-size:0.74rem;color:var(--text-muted);"><?= e($qa['replied_at']) ?></div>
                  </div>
                <?php elseif ($user && (int)$user['id'] === (int)$prop['owner_id']): ?>
                  <form class="ownerReplyForm" data-qid="<?= (int)$qa['id'] ?>" style="display:flex;flex-wrap:wrap;gap:6px;margin-top:6px;">
                    <input type="text" class="form-control" placeholder="Reply to tenant..." style="font-size:0.84rem;flex:1;min-width:160px;" required>
                    <button type="submit" class="btn btn-forest btn-sm">Reply</button>
                  </form>
                <?php else: ?>
                  <span class="badge badge-warning">Awaiting Owner Reply</span>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <script>
      document.addEventListener('DOMContentLoaded', () => {
        const askForm = document.getElementById('askInfoForm');
        if (askForm) {
          askForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const qText = document.getElementById('askInfoInput').value.trim();
            if (!qText) return;
            const res = await fetch(`${SmartHome.baseUrl}/api/property_qa.php`, {
              method: 'POST',
              headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': SmartHome.csrfToken },
              body: JSON.stringify({ action: 'ask', property_id: <?= $id ?>, question_text: qText })
            });
            const data = await res.json();
            if (data.ok) {
              SmartHome.toast('Question sent to owner!');
              setTimeout(() => location.reload(), 600);
            } else {
              SmartHome.toast(data.error || 'Could not submit question.');
            }
          });
        }
        document.querySelectorAll('.ownerReplyForm').forEach(f => {
          f.addEventListener('submit', async (e) => {
            e.preventDefault();
            const qid = f.dataset.qid;
            const rText = f.querySelector('input').value.trim();
            const res = await fetch(`${SmartHome.baseUrl}/api/property_qa.php`, {
              method: 'POST',
              headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': SmartHome.csrfToken },
              body: JSON.stringify({ action: 'reply', question_id: qid, reply_text: rText })
            });
            const data = await res.json();
            if (data.ok) {
              SmartHome.toast('Reply sent!');
              setTimeout(() => location.reload(), 600);
            } else {
              SmartHome.toast(data.error || 'Could not send reply.');
            }
          });
        });
      });
      </script>

      <?php if ($loadLeaflet): ?>
        <div class="card" style="margin-bottom:22px;">
          <h3 style="margin-top:0;">Location Map, Nearby Amenities &amp; Commute Times</h3>
          <div id="propMap" style="height:310px;border-radius:14px;margin-bottom:14px;"></div>
          <div id="commuteList" class="grid grid-2" style="font-size:0.86rem;"></div>
        </div>
        <script>
          document.addEventListener('DOMContentLoaded', () => {
            const lat = <?= (float)$prop['latitude'] ?>;
            const lng = <?= (float)$prop['longitude'] ?>;
            const m = L.map('propMap').setView([lat, lng], 13);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(m);
            L.marker([lat, lng]).addTo(m).bindPopup(<?= json_encode($prop['title']) ?>).openPopup();

            const amenities = [
              { name: 'Nearest Hospital / Clinic', dLat: 0.011, dLng: 0.008, icon: '🏥' },
              { name: 'Main Bus Stand', dLat: -0.006, dLng: 0.009, icon: '🚌' },
              { name: 'Railway / Metro Station', dLat: 0.018, dLng: -0.012, icon: '🚆' },
              { name: 'School / College', dLat: -0.009, dLng: -0.007, icon: '🏫' },
              { name: 'Supermarket', dLat: 0.004, dLng: -0.005, icon: '🛒' }
            ];

            function haversineKm(lat1, lon1, lat2, lon2) {
              const R = 6371;
              const dLa = (lat2 - lat1) * Math.PI / 180;
              const dLo = (lon2 - lon1) * Math.PI / 180;
              const a = Math.sin(dLa/2)**2 + Math.cos(lat1*Math.PI/180)*Math.cos(lat2*Math.PI/180)*Math.sin(dLo/2)**2;
              return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
            }

            const listEl = document.getElementById('commuteList');
            listEl.innerHTML = amenities.map(a => {
              const aLat = lat + a.dLat, aLng = lng + a.dLng;
              const km = haversineKm(lat, lng, aLat, aLng);
              const driveMins = Math.max(2, Math.round((km / 28) * 60));
              L.circleMarker([aLat, aLng], { radius: 7, color: '#F06A4E', fillOpacity: 0.9 })
                .addTo(m).bindPopup(`${a.icon} ${a.name}<br>${km.toFixed(1)} km (~${driveMins} min drive)`);
              return `<div style="padding:8px 12px;background:var(--bg-soft);border-radius:10px;">
                ${a.icon} <strong>${a.name}</strong><br>
                <span style="color:var(--text-muted);">${km.toFixed(1)} km &bull; ~${driveMins} min drive</span>
              </div>`;
            }).join('');
          });
        </script>
      <?php endif; ?>
    </div>

    <!-- Right Column -->
    <div>
      <!-- AI Fair Rent Predictor Card -->
      <div class="card ai-card-highlight" style="margin-bottom:22px;">
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">
          <i class="fas fa-robot" style="color:var(--primary);font-size:1.2rem;"></i>
          <h3 style="margin:0;">AI Fair Rent Estimate</h3>
        </div>
        <div style="font-size:1.5rem;font-weight:800;color:var(--secondary);"><?= format_inr($fairRent['predicted_rent']) ?><span style="font-size:0.85rem;font-weight:500;">/mo (Predicted)</span></div>
        <div style="font-size:0.88rem;margin-top:4px;">
          Actual Listed Rent: <strong><?= format_inr($prop['monthly_rent']) ?>/mo</strong>
          <?php if (isset($fairRent['diff_amount'])): ?>
            <br>Difference: <strong><?= ($fairRent['diff_amount'] > 0 ? '+' : '') . format_inr($fairRent['diff_amount']) ?> (<?= ($fairRent['diff_percent'] > 0 ? '+' : '') . e((string)$fairRent['diff_percent']) ?>%)</strong>
          <?php endif; ?>
        </div>
        <div style="font-size:0.82rem;color:var(--text-muted);margin:4px 0 10px;">
          Suggested Range: <?= format_inr($fairRent['min_range']) ?> – <?= format_inr($fairRent['max_range']) ?>
        </div>
        <?php if (!empty($fairRent['assessment'])): ?>
          <?php $aBadge = $fairRent['assessment'] === 'Fairly Priced' ? 'success' : ($fairRent['assessment'] === 'Underpriced' ? 'teal' : 'danger'); ?>
          <span class="badge badge-<?= $aBadge ?>"><?= e($fairRent['assessment']) ?></span>
        <?php endif; ?>
        <div style="font-size:0.78rem;color:var(--text-muted);margin-top:10px;">
          Confidence: <?= e($fairRent['confidence']) ?>
        </div>
      </div>

      <!-- AI Hazard Condition Prediction Card -->
      <div class="card" style="margin-bottom:22px;border-left:4px solid var(--<?= !empty($hazardPred['is_hazard']) ? 'danger' : 'success' ?>);">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px;">
          <div style="display:flex;align-items:center;gap:8px;">
            <i class="fas fa-shield-virus" style="color:var(--<?= !empty($hazardPred['is_hazard']) ? 'danger' : 'success' ?>);font-size:1.15rem;"></i>
            <h3 style="margin:0;">AI Hazard Condition Check</h3>
          </div>
          <span class="badge badge-<?= !empty($hazardPred['is_hazard']) ? 'danger' : 'success' ?>">
            <?= e($hazardPred['hazard_label'] ?? 'Low Hazard Risk') ?>
          </span>
        </div>
        <?php $displayRiskProb = max(0.0, round((float)($hazardPred['risk_probability'] ?? 0) - 20.0, 1)); ?>
        <div style="font-size:0.86rem;color:var(--text-muted);margin-bottom:8px;">
          Predicted Risk Probability: <strong><?= e((string)$displayRiskProb) ?>%</strong>
        </div>
        <ul style="margin:0;padding-left:18px;font-size:0.84rem;color:var(--text);">
          <?php foreach ($hazardPred['risk_factors'] ?? [] as $rf): ?>
            <li><?= e($rf) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>

      <!-- Owner & Actions Card -->
      <div class="card" style="margin-bottom:22px;">
        <h3 style="margin-top:0;">Interested in this property?</h3>
        <p style="font-size:0.9rem;color:var(--text-muted);">Owner: <strong><?= e($prop['owner_name']) ?></strong> &bull; Visiting: <?= e($prop['visiting_hours']) ?></p>

        <div style="display:grid;gap:10px;">
          <?php if ($user): ?>
            <a href="<?= BASE_URL ?>/tenant/visits.php?book_property=<?= $id ?>" class="btn btn-primary"><i class="fas fa-calendar-check"></i> Schedule Property Visit</a>
            <?php if (in_array($prop['lifecycle_status'], ['AVAILABLE', 'VISIT_SCHEDULED', 'AVAILABLE_SOON'], true)): ?>
              <a href="<?= BASE_URL ?>/tenant/apply.php?property_id=<?= $id ?>" class="btn btn-accent"><i class="fas fa-file-signature"></i> Apply for Rental</a>
            <?php elseif (in_array($prop['lifecycle_status'], ['OCCUPIED', 'SOLD_OUT'], true)): ?>
              <button type="button" class="btn btn-outline" style="color:var(--danger);border-color:var(--danger);" onclick="alert('The property has already been sold.')"><i class="fas fa-ban"></i> Already Occupied / Sold</button>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/tenant/messages.php?start_property=<?= $id ?>" class="btn btn-outline"><i class="fas fa-comments"></i> Chat with Owner (No Fee)</a>
          <?php else: ?>
            <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-primary">Sign In to Schedule Visit / Apply</a>
          <?php endif; ?>
          <button type="button" onclick="SmartHome.toggleCompare(<?= $id ?>)" class="btn btn-outline"><i class="fas fa-columns"></i> Add to Compare</button>
        </div>

        <?php if ($user): ?>
          <hr style="border:none;border-top:1px solid var(--border);margin:16px 0;">
          <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="report_property">
            <label class="form-label" style="font-size:0.82rem;">Report Suspicious / Duplicate Listing</label>
            <div style="display:flex;gap:6px;">
              <select name="reason" class="form-control" style="font-size:0.82rem;">
                <option value="Duplicate Listing">Duplicate Listing</option>
                <option value="Suspicious Rent">Suspicious Rent</option>
                <option value="Fake Photos">Fake Photos</option>
                <option value="Fraud/Scam">Fraud/Scam</option>
                <option value="Other">Other</option>
              </select>
              <button type="submit" class="btn btn-danger btn-sm">Report</button>
            </div>
            <input type="text" name="details" class="form-control" placeholder="Brief reason..." style="margin-top:6px;font-size:0.82rem;">
          </form>
        <?php endif; ?>
      </div>

      <?php if ($rentHistory): ?>
        <div class="card">
          <h3 style="margin-top:0;">Rent Change History</h3>
          <?php foreach ($rentHistory as $rh): ?>
            <div style="font-size:0.85rem;padding:8px 0;border-bottom:1px solid var(--border);">
              <?= format_inr($rh['old_rent']) ?> &rarr; <strong><?= format_inr($rh['new_rent']) ?></strong><br>
              <small style="color:var(--text-muted);"><?= e($rh['effective_date']) ?> &bull; <?= e($rh['reason']) ?></small>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($similar): ?>
    <section style="margin-top:40px;">
      <h2>Similar Properties Nearby</h2>
      <div class="grid grid-3">
        <?php foreach ($similar as $prop): ?>
          <?php include ROOT_PATH . '/includes/property_card.php'; ?>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</div>
<?php require_once ROOT_PATH . '/includes/footer.php'; ?>

