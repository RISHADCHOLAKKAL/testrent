<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');

$user = current_user();
if (!$user) {
    echo json_encode(['ok' => false, 'login_required' => true]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token']);
        exit;
    }
    $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $propId = (int)($data['property_id'] ?? 0);
    $pdo = getDB();

    $chk = $pdo->prepare("SELECT id FROM user_bookmarks WHERE user_id = ? AND bookmark_type = 'favorite' AND property_id = ?");
    $chk->execute([$user['id'], $propId]);
    if ($chk->fetch()) {
        $pdo->prepare("DELETE FROM user_bookmarks WHERE user_id = ? AND bookmark_type = 'favorite' AND property_id = ?")->execute([$user['id'], $propId]);
        echo json_encode(['ok' => true, 'favorited' => false]);
    } else {
        $pStmt = $pdo->prepare('SELECT monthly_rent FROM properties WHERE id = ?');
        $pStmt->execute([$propId]);
        $rent = (float)$pStmt->fetchColumn();
        $pdo->prepare("INSERT INTO user_bookmarks (user_id, bookmark_type, property_id, saved_rent) VALUES (?, 'favorite', ?, ?)")->execute([$user['id'], $propId, $rent]);
        echo json_encode(['ok' => true, 'favorited' => true]);
    }
    exit;
}
echo json_encode(['ok' => false]);

