<?php
/**
 * Global Application Configuration
 */
declare(strict_types=1);

date_default_timezone_set('Asia/Kolkata');

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

define('APP_NAME', 'Smart Home');
define('APP_TAGLINE', 'AI-Powered Property Rental & Management');

// Auto-detect BASE_URL for both XAMPP (/rental_project) and InfinityFree root (/)
$docRoot = str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/\\'));
$appRoot = str_replace('\\', '/', dirname(__DIR__));
$detectedBase = ($docRoot && str_starts_with($appRoot, $docRoot))
    ? substr($appRoot, strlen($docRoot))
    : '/rental_project';
define('BASE_URL', rtrim($detectedBase, '/'));

define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads');
define('ML_API_URL', 'http://127.0.0.1:5001');
define('LISTING_EXPIRY_DAYS', 15);
define('MAX_COMPARE_PROPERTIES', 4);

const KERALA_DISTRICTS = [
    'Thiruvananthapuram', 'Kollam', 'Pathanamthitta', 'Alappuzha',
    'Kottayam', 'Idukki', 'Ernakulam', 'Thrissur',
    'Palakkad', 'Malappuram', 'Kozhikode', 'Wayanad',
    'Kannur', 'Kasaragod'
];

const PROPERTY_TYPES = ['House', 'Apartment', 'Villa', 'Flat', 'Room', 'PG', 'Hostel'];

const LIFECYCLE_STATUSES = [
    'AVAILABLE'               => ['label' => 'Available', 'badge' => 'success'],
    'VISIT_SCHEDULED'         => ['label' => 'Visit Scheduled', 'badge' => 'info'],
    'OCCUPIED'                => ['label' => 'Occupied / Rented', 'badge' => 'primary'],
    'NOTICE_PERIOD'           => ['label' => 'Notice Period', 'badge' => 'warning'],
    'AVAILABLE_SOON'          => ['label' => 'Available Soon', 'badge' => 'teal'],
    'TEMPORARILY_UNAVAILABLE' => ['label' => 'Temporarily Unavailable', 'badge' => 'secondary'],
    'SOLD_OUT'                => ['label' => 'Sold Out', 'badge' => 'danger'],
];

require_once __DIR__ . '/database.php';
require_once ROOT_PATH . '/includes/security.php';
require_once ROOT_PATH . '/includes/auth_guard.php';
require_once ROOT_PATH . '/includes/i18n.php';

