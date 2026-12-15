<?php
require_once __DIR__ . '/../config/config.php';

if (is_logged_in()) {
    $pdo = getDB();
    $pdo->prepare("UPDATE activity_logs SET is_revoked = 1 WHERE log_domain = 'session' AND session_id = ?")->execute([session_id()]);
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();
session_start();
flash_set('info', 'You have been signed out.');
redirect('auth/login.php');

