<?php
/**
 * Secure Document Viewer/Downloader for Protected Verification Files
 * Prevents unauthorized access and directory traversal.
 */
require_once __DIR__ . '/../config/config.php';
$user = require_login();
$pdo = getDB();

$relPath = str_replace('\\', '/', ltrim($_GET['path'] ?? '', '/\\'));
if (!str_starts_with($relPath, 'storage/verifications/') || str_contains($relPath, '..')) {
    http_response_code(403);
    die('Access denied.');
}

// Check authorization: Admin OR owner of this document
if ($user['role'] !== 'admin') {
    $chk1 = $pdo->prepare("SELECT id FROM moderation_requests WHERE request_type = 'kyc' AND user_id = ? AND (primary_doc_path = ? OR secondary_doc_path = ?) LIMIT 1");
    $chk1->execute([$user['id'], $relPath, $relPath]);
    $chk2 = $pdo->prepare('SELECT id FROM service_providers WHERE user_id = ? AND document_path = ? LIMIT 1');
    $chk2->execute([$user['id'], $relPath]);
    if (!$chk1->fetch() && !$chk2->fetch()) {
        http_response_code(403);
        die('You are not authorized to view this document.');
    }
}

$fullPath = realpath(ROOT_PATH . DIRECTORY_SEPARATOR . $relPath);
$baseDir = realpath(ROOT_PATH . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'verifications');
if (!$fullPath || !$baseDir || !str_starts_with($fullPath, $baseDir) || !is_file($fullPath)) {
    http_response_code(404);
    die('Document not found.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($fullPath) ?: 'application/octet-stream';
header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="' . basename($fullPath) . '"');
header('X-Content-Type-Options: nosniff');
readfile($fullPath);
exit;

