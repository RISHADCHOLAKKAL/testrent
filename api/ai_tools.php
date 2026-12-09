<?php
require_once __DIR__ . '/../config/config.php';
require_once ROOT_PATH . '/classes/MLClient.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'nl_search') {
    $q = trim($_POST['query'] ?? $_GET['query'] ?? '');
    $filters = MLClient::parseNaturalLanguageSearch($q);
    echo json_encode(['ok' => true, 'filters' => $filters]);
    exit;
}

if ($action === 'generate_description') {
    $user = current_user();
    if (!$user) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
        exit;
    }
    $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $desc = MLClient::generatePropertyDescription($data);
    echo json_encode(['ok' => true, 'description' => $desc]);
    exit;
}

if ($action === 'predict_rent') {
    $user = current_user();
    if (!$user) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
        exit;
    }
    $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $pdo = getDB();
    $res = MLClient::predictFairRent($pdo, $data, null, (int)$user['id']);
    echo json_encode(array_merge(['ok' => true], $res));
    exit;
}

echo json_encode(['ok' => false, 'error' => 'Unknown action']);

