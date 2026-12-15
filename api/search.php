<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');

$pdo = getDB();
$user = current_user();

$where = ["p.is_expired_hidden = 0", "p.approval_status = 'approved'"];
$params = [];

$district = trim($_GET['district'] ?? '');
$locality = trim($_GET['locality'] ?? '');
$minRent = $_GET['min_rent'] ?? '';
$maxRent = $_GET['max_rent'] ?? '';
$maxAdvance = $_GET['max_advance'] ?? '';
$propType = trim($_GET['property_type'] ?? '');
$bedrooms = $_GET['bedrooms'] ?? '';
$bathrooms = $_GET['bathrooms'] ?? '';
$furnishing = trim($_GET['furnishing_status'] ?? '');
$parking = trim($_GET['parking_availability'] ?? '');
$waterSource = trim($_GET['water_source'] ?? '');
$floodRisk = trim($_GET['flood_risk'] ?? '');
$landslideRisk = trim($_GET['landslide_risk'] ?? '');
$roadAccess = trim($_GET['road_accessibility'] ?? '');
$availFilter = trim($_GET['availability'] ?? '');
$sort = trim($_GET['sort'] ?? 'newest');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 9;

if ($district !== '') { $where[] = 'p.district = ?'; $params[] = $district; }
if ($locality !== '') { $where[] = 'p.locality LIKE ?'; $params[] = '%' . $locality . '%'; }
if ($minRent !== '' && is_numeric($minRent)) { $where[] = 'p.monthly_rent >= ?'; $params[] = (float)$minRent; }
if ($maxRent !== '' && is_numeric($maxRent)) { $where[] = 'p.monthly_rent <= ?'; $params[] = (float)$maxRent; }
if ($maxAdvance !== '' && is_numeric($maxAdvance)) { $where[] = 'p.advance_amount <= ?'; $params[] = (float)$maxAdvance; }
if ($propType !== '') { $where[] = 'p.property_type = ?'; $params[] = $propType; }
if ($bedrooms !== '' && is_numeric($bedrooms)) {
    if ((int)$bedrooms >= 4) { $where[] = 'p.bedrooms >= 4'; }
    else { $where[] = 'p.bedrooms = ?'; $params[] = (int)$bedrooms; }
}
if ($bathrooms !== '' && is_numeric($bathrooms)) { $where[] = 'p.bathrooms >= ?'; $params[] = (int)$bathrooms; }
if ($furnishing !== '') { $where[] = 'p.furnishing_status = ?'; $params[] = $furnishing; }
if ($parking !== '') { $where[] = 'p.parking_availability = ?'; $params[] = $parking; }
if ($waterSource !== '') { $where[] = 'p.water_source = ?'; $params[] = $waterSource; }
if ($floodRisk !== '') { $where[] = 'p.flood_risk = ?'; $params[] = $floodRisk; }
if ($landslideRisk !== '') { $where[] = 'p.landslide_risk = ?'; $params[] = $landslideRisk; }
if ($roadAccess !== '') { $where[] = 'p.road_accessibility = ?'; $params[] = $roadAccess; }

if (!empty($_GET['pet_policy'])) { $where[] = 'p.pet_policy = 1'; }
if (!empty($_GET['family_only'])) { $where[] = 'p.family_only_policy = 1'; }
if (!empty($_GET['bachelor_policy'])) { $where[] = 'p.bachelor_policy = 1'; }
if (!empty($_GET['student_policy'])) { $where[] = 'p.student_policy = 1'; }
if (!empty($_GET['internet'])) { $where[] = 'p.internet_availability = 1'; }
if (!empty($_GET['verified_owner'])) { $where[] = 'u.is_verified_owner = 1'; }
if (!empty($_GET['newly_listed'])) { $where[] = 'p.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)'; }

if ($availFilter === 'now') {
    $where[] = "p.lifecycle_status IN ('AVAILABLE', 'VISIT_SCHEDULED')";
} elseif ($availFilter === 'soon') {
    $where[] = "p.lifecycle_status IN ('AVAILABLE_SOON', 'NOTICE_PERIOD')";
} else {
    $where[] = "p.lifecycle_status IN ('AVAILABLE', 'VISIT_SCHEDULED', 'AVAILABLE_SOON', 'NOTICE_PERIOD')";
}

$orderBy = match ($sort) {
    'rent_asc'    => 'p.monthly_rent ASC',
    'rent_desc'   => 'p.monthly_rent DESC',
    'most_viewed' => 'p.views_count DESC',
    default       => 'p.created_at DESC',
};

$whereSql = implode(' AND ', $where);

// Log search for ML & Demand Analytics when filters are applied
if ($district !== '' || $locality !== '' || $maxRent !== '' || $propType !== '') {
    try {
        $pdo->prepare("INSERT INTO activity_logs (log_domain, event_type, actor_id, district, locality, payload_json) VALUES ('analytics', 'search', ?, ?, ?, ?)")
            ->execute([
                $user['id'] ?? null,
                $district ?: null,
                $locality ?: null,
                json_encode(array_merge($_GET, [
                    'property_type' => $propType ?: null,
                    'min_rent' => is_numeric($minRent) ? (float)$minRent : null,
                    'max_rent' => is_numeric($maxRent) ? (float)$maxRent : null,
                    'bhk' => is_numeric($bedrooms) ? (int)$bedrooms : null,
                ]))
            ]);
    } catch (Throwable $e) {}
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM properties p JOIN users u ON u.id = p.owner_id WHERE $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$offset = ($page - 1) * $perPage;
$sql = "
    SELECT p.id, p.title, p.property_type, p.district, p.locality, p.monthly_rent, p.advance_amount,
           p.bedrooms, p.bathrooms, p.built_up_area, p.furnishing_status, p.lifecycle_status,
           p.latitude, p.longitude, p.views_count, u.is_verified_owner,
           (SELECT file_path FROM media_documents WHERE entity_type = 'property' AND entity_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) AS primary_image
    FROM properties p
    JOIN users u ON u.id = p.owner_id
    WHERE $whereSql
    ORDER BY $orderBy
    LIMIT $perPage OFFSET $offset
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

foreach ($rows as &$r) {
    $r['image_url'] = property_image_url($r['primary_image']);
    $r['status_meta'] = LIFECYCLE_STATUSES[$r['lifecycle_status']] ?? ['label' => $r['lifecycle_status'], 'badge' => 'secondary'];
}

echo json_encode([
    'ok' => true,
    'total' => $total,
    'page' => $page,
    'total_pages' => max(1, (int)ceil($total / $perPage)),
    'properties' => $rows,
]);

