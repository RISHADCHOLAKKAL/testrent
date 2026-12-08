<?php
/**
 * Security, Validation, Formatting & Utility Helpers
 */
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token = null): bool
{
    $token = $token ?? ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], (string)$token);
}

function require_csrf(): void
{
    if (!verify_csrf()) {
        http_response_code(403);
        die('Invalid or expired CSRF token. Please refresh the page and try again.');
    }
}

function flash_set(string $type, string $message): void
{
    $_SESSION['flash_messages'][] = ['type' => $type, 'message' => $message];
}

function flash_get(): array
{
    $msgs = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $msgs;
}

function redirect(string $path): void
{
    $url = (str_starts_with($path, 'http') || str_starts_with($path, BASE_URL))
        ? $path
        : BASE_URL . '/' . ltrim($path, '/');
    header('Location: ' . $url);
    exit;
}

function format_inr(float|int|string|null $amount): string
{
    $num = (float)($amount ?? 0);
    return '₹' . number_format($num, 0, '.', ',');
}

function validate_kseb(string $kseb): bool
{
    return (bool)preg_match('/^\d{13}$/', trim($kseb));
}

function mask_kseb(?string $kseb): string
{
    $kseb = trim((string)$kseb);
    if (strlen($kseb) !== 13) {
        return 'XXXX-XXXX-XXXXX';
    }
    return 'XXXX-XXXX-X' . substr($kseb, -4);
}

function get_client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

function upload_file(array $file, string $subdir, array $allowedMimes, int $maxBytes = 5242880): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'File upload failed or no file selected.'];
    }
    if (($file['size'] ?? 0) > $maxBytes) {
        return ['ok' => false, 'error' => 'File exceeds maximum allowed size (' . round($maxBytes / 1048576, 1) . ' MB).'];
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!isset($allowedMimes[$mime])) {
        return ['ok' => false, 'error' => 'Unsupported file format (' . $mime . ').'];
    }
    $ext = $allowedMimes[$mime];
    $targetDir = UPLOAD_PATH . DIRECTORY_SEPARATOR . trim($subdir, '/\\');
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $dest = $targetDir . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'error' => 'Failed to save uploaded file.'];
    }
    return ['ok' => true, 'path' => 'uploads/' . trim($subdir, '/\\') . '/' . $filename];
}

function add_notification(PDO $pdo, int $userId, string $type, string $title, string $message, ?string $link = null): void
{
    try {
        // Prevent duplicate unread notification spam within 5 minutes
        $dup = $pdo->prepare('SELECT id FROM notifications WHERE user_id = ? AND type = ? AND title = ? AND is_read = 0 AND created_at > DATE_SUB(NOW(), INTERVAL 5 MINUTE) LIMIT 1');
        $dup->execute([$userId, $type, $title]);
        if ($dup->fetch()) {
            return;
        }
        $stmt = $pdo->prepare('INSERT INTO notifications (user_id, type, title, message, link) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$userId, $type, $title, $message, $link]);
    } catch (Throwable $e) {
        error_log('Notification error: ' . $e->getMessage());
    }
}

function log_audit(PDO $pdo, ?int $adminId, string $action, ?string $targetType = null, ?int $targetId = null, ?string $details = null): void
{
    try {
        $stmt = $pdo->prepare('INSERT INTO admin_audit_logs (admin_id, action, target_type, target_id, details, ip_address) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$adminId, $action, $targetType, $targetId, $details, get_client_ip()]);
    } catch (Throwable $e) {
        error_log('Audit log error: ' . $e->getMessage());
    }
}

function property_image_url(?string $path): string
{
    if (empty($path)) {
        return BASE_URL . '/assets/images/no-property.svg';
    }
    if (str_starts_with($path, 'http')) {
        return $path;
    }
    return BASE_URL . '/' . ltrim($path, '/');
}

