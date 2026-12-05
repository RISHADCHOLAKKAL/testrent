<?php
/**
 * Authentication & Role-Based Access Control (RBAC)
 */
declare(strict_types=1);

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function current_user(): ?array
{
    static $cached = null;
    if (!is_logged_in()) {
        return null;
    }
    if ($cached !== null && (int)$cached['id'] === (int)$_SESSION['user_id']) {
        return $cached;
    }
    $pdo = getDB();
    $stmt = $pdo->prepare('
        SELECT u.*, up.profile_photo, up.district, up.locality, up.occupation
        FROM users u
        LEFT JOIN user_profiles up ON up.user_id = u.id
        WHERE u.id = ? LIMIT 1
    ');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || $user['status'] === 'suspended' || $user['status'] === 'deleted') {
        session_unset();
        session_destroy();
        return null;
    }

    // Check if current session was revoked
    $sid = session_id();
    $sStmt = $pdo->prepare('SELECT is_revoked FROM user_sessions WHERE session_id = ? AND user_id = ? LIMIT 1');
    $sStmt->execute([$sid, $user['id']]);
    $sess = $sStmt->fetch();
    if ($sess && (int)$sess['is_revoked'] === 1) {
        session_unset();
        session_destroy();
        return null;
    }

    // Update activity timestamp
    $pdo->prepare('UPDATE users SET last_active_at = NOW() WHERE id = ?')->execute([$user['id']]);
    $pdo->prepare('UPDATE user_sessions SET last_activity = NOW() WHERE session_id = ?')->execute([$sid]);

    $cached = $user;
    return $cached;
}

function user_can_act_as(array $user, string $role): bool
{
    if ($user['role'] === 'admin') {
        return true;
    }
    if ($role === 'owner') {
        return $user['role'] === 'owner' || (int)$user['can_be_owner'] === 1;
    }
    if ($role === 'tenant') {
        return $user['role'] === 'tenant' || (int)$user['can_be_tenant'] === 1;
    }
    return $user['role'] === $role;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash_set('warning', 'Please sign in to continue.');
        redirect('auth/login.php');
    }
    return $user;
}

function require_role(string $role): array
{
    $user = require_login();
    if (!user_can_act_as($user, $role)) {
        flash_set('danger', 'You do not have permission to access that section.');
        redirect('index.php');
    }
    return $user;
}

function get_unread_notifications_count(int $userId): int
{
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

