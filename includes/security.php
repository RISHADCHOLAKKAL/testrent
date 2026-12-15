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
        // Prevent exact duplicate unread notification spam within 5 minutes
        $dup = $pdo->prepare('SELECT id FROM notifications WHERE user_id = ? AND is_notice = 0 AND type = ? AND title = ? AND message = ? AND is_read = 0 AND created_at > DATE_SUB(NOW(), INTERVAL 5 MINUTE) LIMIT 1');
        $dup->execute([$userId, $type, $title, $message]);
        if ($dup->fetch()) {
            return;
        }
        $stmt = $pdo->prepare('INSERT INTO notifications (user_id, is_notice, type, title, message, link) VALUES (?, 0, ?, ?, ?, ?)');
        $stmt->execute([$userId, $type, $title, $message, $link]);
    } catch (Throwable $e) {
        error_log('Notification error: ' . $e->getMessage());
    }
}

function log_audit(PDO $pdo, ?int $adminId, string $action, ?string $targetType = null, ?int $targetId = null, ?string $details = null): void
{
    try {
        $stmt = $pdo->prepare("INSERT INTO activity_logs (log_domain, event_type, actor_id, action_or_status, target_type, target_id, details, ip_address) VALUES ('security', 'admin_action', ?, ?, ?, ?, ?, ?)");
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

function parse_provider_completion(?string $notes): array
{
    if (empty($notes)) {
        return ['actual_cost' => null, 'notes' => '', 'owner_accepted' => false];
    }
    $decoded = json_decode($notes, true);
    if (is_array($decoded) && array_key_exists('actual_cost', $decoded)) {
        return [
            'actual_cost' => $decoded['actual_cost'] !== null ? (float)$decoded['actual_cost'] : null,
            'notes' => (string)($decoded['notes'] ?? ''),
            'owner_accepted' => !empty($decoded['owner_accepted']),
        ];
    }
    return ['actual_cost' => null, 'notes' => $notes, 'owner_accepted' => false];
}

function accept_completed_service(PDO $pdo, array $comp): array
{
    $parsed = parse_provider_completion($comp['provider_notes'] ?? null);
    $actualCost = $parsed['actual_cost'];
    if ($actualCost === null) {
        $actualCost = !empty($comp['estimated_amount']) ? (float)$comp['estimated_amount'] : 0.0;
    }

    if (!$parsed['owner_accepted']) {
        $updatedNotes = json_encode([
            'actual_cost' => $actualCost,
            'notes' => $parsed['notes'],
            'owner_accepted' => true,
        ], JSON_UNESCAPED_UNICODE);
        $pdo->prepare('UPDATE service_tickets SET provider_notes = ? WHERE id = ?')
            ->execute([$updatedNotes, $comp['id']]);
    }

    $sp = null;
    if (!empty($comp['assigned_provider_id'])) {
        $spStmt = $pdo->prepare('SELECT name, phone, user_id FROM service_providers WHERE id = ? LIMIT 1');
        $spStmt->execute([$comp['assigned_provider_id']]);
        $sp = $spStmt->fetch() ?: null;
    }

    $updatedTicket = false;
    if (preg_match('/\[Tenant Ticket (TKT-[A-Z0-9-]+)\]/', (string)($comp['description'] ?? ''), $m)) {
        $tStmt = $pdo->prepare("SELECT * FROM service_tickets WHERE ticket_source = 'tenant_maintenance' AND ticket_code = ? AND property_id = ? LIMIT 1");
        $tStmt->execute([$m[1], $comp['property_id']]);
        if ($tk = $tStmt->fetch()) {
            $resNotes = $parsed['notes'] !== '' ? $parsed['notes'] : ($tk['resolution_notes'] ?: 'Service completed and accepted by owner.');
            $pdo->prepare("UPDATE service_tickets SET job_status = 'Resolved', actual_cost = ?, technician_name = COALESCE(NULLIF(?, ''), technician_name), technician_phone = COALESCE(NULLIF(?, ''), technician_phone), resolution_notes = ? WHERE id = ?")
                ->execute([
                    $actualCost,
                    $sp['name'] ?? '',
                    $sp['phone'] ?? '',
                    $resNotes,
                    $tk['id']
                ]);
            add_notification(
                $pdo,
                (int)$tk['requester_id'],
                'maintenance',
                'Maintenance Ticket ' . $tk['ticket_code'] . ' Resolved',
                'Service for "' . $tk['title'] . '" has been completed and accepted. Actual Cost: ' . format_inr($actualCost) . '.',
                'tenant/maintenance.php'
            );
            $updatedTicket = true;
        }
    }

    if ($sp && !empty($sp['user_id']) && !$parsed['owner_accepted']) {
        add_notification(
            $pdo,
            (int)$sp['user_id'],
            'service',
            'Service Completion Accepted',
            'Owner accepted completion of ' . $comp['complaint_code'] . ' (Actual Cost: ' . format_inr($actualCost) . ').',
            'service_provider/jobs.php'
        );
    }

    return ['actual_cost' => $actualCost, 'updated_ticket' => $updatedTicket];
}

function get_system_setting(PDO $pdo, string $key, string $default = ''): string
{
    try {
        $stmt = $pdo->prepare("SELECT config_value FROM app_configs WHERE config_type = 'setting' AND config_key = ? LIMIT 1");
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();
        return ($val !== false && $val !== null) ? (string)$val : $default;
    } catch (Throwable $e) {
        return $default;
    }
}

function send_property_taken_messages(
    PDO $pdo,
    int $propertyId,
    int $ownerId,
    int $tenantId,
    string $propertyTitle,
    string $agreementCode = '',
    string $statusLabel = 'OCCUPIED',
    ?string $moveInDate = null
): void {
    if ($propertyId <= 0 || $ownerId <= 0 || $tenantId <= 0 || $ownerId === $tenantId) {
        return;
    }

    $cStmt = $pdo->prepare("SELECT id, is_blocked FROM messages WHERE msg_type = 'thread' AND property_id = ? AND receiver_id = ? LIMIT 1");
    $cStmt->execute([$propertyId, $tenantId]);
    $conv = $cStmt->fetch();

    if (!$conv) {
        $pdo->prepare("INSERT INTO messages (msg_type, property_id, sender_id, receiver_id, message_text, replied_at) VALUES ('thread', ?, ?, ?, 'THREAD', NOW())")
            ->execute([$propertyId, $ownerId, $tenantId]);
        $convId = (int)$pdo->lastInsertId();
        $isBlocked = 0;
    } else {
        $convId = (int)$conv['id'];
        $isBlocked = (int)$conv['is_blocked'];
    }

    $marker = $agreementCode !== '' ? $agreementCode : $propertyTitle;
    $dupChk = $pdo->prepare("SELECT id FROM messages WHERE msg_type = 'chat' AND conversation_id = ? AND message_text LIKE ? LIMIT 1");
    $dupChk->execute([$convId, '[Auto-Message]%' . $marker . '%']);
    if ($dupChk->fetch()) {
        return;
    }

    $refPart = $agreementCode !== '' ? " (Agreement: {$agreementCode})" : '';
    $movePart = $moveInDate ? " Move-in Date: {$moveInDate}." : '';

    $msgToTenant = "[Auto-Message] Property \"{$propertyTitle}\" is now marked as {$statusLabel}{$refPart}.{$movePart} Please review the agreement, complete E-Sign, and proceed with payment.";
    $msgToOwner  = "[Auto-Message] Property \"{$propertyTitle}\" has been taken ({$statusLabel}){$refPart}.{$movePart} Tenancy confirmation has been sent to the tenant.";

    if ($isBlocked === 0) {
        $insMsg = $pdo->prepare("INSERT INTO messages (msg_type, conversation_id, sender_id, message_text) VALUES ('chat', ?, ?, ?)");
        $insMsg->execute([$convId, $ownerId, $msgToTenant]);
        $insMsg->execute([$convId, $tenantId, $msgToOwner]);
        $pdo->prepare("UPDATE messages SET replied_at = NOW() WHERE id = ? AND msg_type = 'thread'")->execute([$convId]);
    }

    add_notification(
        $pdo,
        $tenantId,
        'message',
        'Property Confirmed – Auto Message',
        $msgToTenant,
        'tenant/messages.php?conv_id=' . $convId
    );
    add_notification(
        $pdo,
        $ownerId,
        'message',
        'Property Taken – Auto Message',
        $msgToOwner,
        'owner/messages.php?conv_id=' . $convId
    );
}



