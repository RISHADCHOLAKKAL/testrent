<?php
/**
 * Database Connection (PDO Singleton)
 * Auto-switches between Local XAMPP and InfinityFree Production
 */
declare(strict_types=1);

$hostName = $_SERVER['HTTP_HOST'] ?? 'localhost';
$isLocal = str_contains($hostName, 'localhost')
    || str_contains($hostName, '127.0.0.1')
    || str_contains($hostName, 'ngrok');

if ($isLocal) {
    // Local XAMPP Credentials
    define('DB_HOST', '127.0.0.1');
    define('DB_NAME', 'smart_home_db');
    define('DB_USER', 'root');
    define('DB_PASS', '');
} else {
    // InfinityFree Production Credentials (Update these from your InfinityFree Control Panel)
    define('DB_HOST', 'sqlXXX.infinityfree.com');
    define('DB_NAME', 'if0_XXXXXXXX_smarthome');
    define('DB_USER', 'if0_XXXXXXXX');
    define('DB_PASS', 'YOUR_INFINITYFREE_DB_PASSWORD');
}

define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            http_response_code(500);
            die('Database connection error. Please check config/database.php credentials.');
        }
    }
    return $pdo;
}
