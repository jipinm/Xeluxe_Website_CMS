<?php
/**
 * Xeluxe Admin CMS - Main Configuration
 * PHP Version: 8.1+
 */

// Enable error display temporarily for debugging
error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');

// Prevent direct access
if (!defined('XELUXE_CMS_ACCESS')) {
    die('Direct access forbidden');
}

// Load environment variables
function loadEnv($filePath) {
    if (!file_exists($filePath)) {
        // .env file not found, use defaults (will be set below)
        return false;
    }
    
    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '#') === 0 || strpos($line, '=') === false) {
            continue;
        }
        list($key, $value) = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        $_ENV[$key] = $value;
        putenv("$key=$value");
    }
    return true;
}

// Load environment variables (if .env exists)
loadEnv(__DIR__ . '/../.env');

// Application configuration - All values loaded from .env file
if (!isset($_ENV['APP_NAME'])) {
    die('Configuration Error: APP_NAME not set in .env file');
}
if (!isset($_ENV['BASE_URL'])) {
    die('Configuration Error: BASE_URL not set in .env file');
}

define('APP_NAME', $_ENV['APP_NAME']);
define('APP_VERSION', $_ENV['APP_VERSION'] ?? '1.0.0');
define('APP_ENV', $_ENV['APP_ENV'] ?? 'production');
define('BASE_URL', rtrim($_ENV['BASE_URL'], '/'));

// Database configuration - Must be set in .env file
if (!isset($_ENV['DB_HOST']) || !isset($_ENV['DB_NAME']) || !isset($_ENV['DB_USER'])) {
    die('Configuration Error: Database credentials not set in .env file. Please check DB_HOST, DB_NAME, DB_USER, DB_PASS');
}

define('DB_HOST', $_ENV['DB_HOST']);
define('DB_NAME', $_ENV['DB_NAME']);
define('DB_USER', $_ENV['DB_USER']);
define('DB_PASS', $_ENV['DB_PASS'] ?? '');

// Security configuration
if (!isset($_ENV['SECRET_KEY'])) {
    die('Configuration Error: SECRET_KEY not set in .env file. This is required for security.');
}
define('SECRET_KEY', $_ENV['SECRET_KEY']);

// File upload configuration
define('MAX_FILE_SIZE', (int)($_ENV['MAX_FILE_SIZE'] ?? 10485760)); // 10MB
define('UPLOAD_PATH', $_ENV['UPLOAD_PATH'] ?? 'uploads/');

// Session configuration
define('SESSION_LIFETIME', (int)($_ENV['SESSION_LIFETIME'] ?? 3600)); // 1 hour
define('SESSION_NAME', $_ENV['SESSION_NAME'] ?? 'xeluxe_cms_session');

// Error reporting
if (APP_ENV === 'development') {
    // Convert string constants to actual constants
    $error_level = E_ALL; // Default
    if (isset($_ENV['ERROR_REPORTING'])) {
        $error_string = $_ENV['ERROR_REPORTING'];
        if ($error_string === 'E_ALL') {
            $error_level = E_ALL;
        } elseif ($error_string === 'E_ERROR') {
            $error_level = E_ERROR;
        } elseif ($error_string === 'E_WARNING') {
            $error_level = E_WARNING;
        } elseif (is_numeric($error_string)) {
            $error_level = (int)$error_string;
        }
    }
    error_reporting($error_level);
    ini_set('display_errors', $_ENV['DISPLAY_ERRORS'] ?? '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

// Timezone
date_default_timezone_set($_ENV['TIMEZONE'] ?? 'Asia/Kolkata');

// Application paths
define('ROOT_PATH', dirname(__DIR__));
define('CONFIG_PATH', ROOT_PATH . '/config');
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('PAGES_PATH', ROOT_PATH . '/pages');
define('ASSETS_PATH', ROOT_PATH . '/assets');
define('UPLOAD_FULL_PATH', ROOT_PATH . '/' . UPLOAD_PATH);

// Application URLs
define('ASSETS_URL', BASE_URL . '/assets');
define('UPLOAD_URL', BASE_URL . '/' . UPLOAD_PATH);

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');

// Session security
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 0); // Set to 1 in production with HTTPS
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Strict');

// Set session name and lifetime
session_name(SESSION_NAME);
ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
?>