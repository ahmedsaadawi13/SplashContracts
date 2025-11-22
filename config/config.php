<?php
// FILE: /config/config.php

/**
 * Application Configuration
 * Loads environment variables and defines application constants
 */

// Load environment variables from .env file
function loadEnv($filePath) {
    if (!file_exists($filePath)) {
        return;
    }

    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Skip comments
        if (strpos(trim($line), '#') === 0) {
            continue;
        }

        // Parse KEY=VALUE
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            // Set environment variable
            if (!array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $value;
                putenv("{$key}={$value}");
            }
        }
    }
}

// Load .env file
loadEnv(__DIR__ . '/../.env');

/**
 * Get environment variable
 * @param string $key
 * @param mixed $default
 * @return mixed
 */
function env($key, $default = null) {
    $value = getenv($key);
    if ($value === false) {
        return $default;
    }

    // Convert boolean strings
    if (strtolower($value) === 'true') {
        return true;
    }
    if (strtolower($value) === 'false') {
        return false;
    }
    if (strtolower($value) === 'null') {
        return null;
    }

    return $value;
}

// Define application constants
define('APP_NAME', env('APP_NAME', 'SplashContracts'));
define('APP_ENV', env('APP_ENV', 'production'));
define('APP_DEBUG', env('APP_DEBUG', false));
define('APP_URL', env('APP_URL', 'http://localhost'));
define('APP_TIMEZONE', env('APP_TIMEZONE', 'UTC'));

define('DB_HOST', env('DB_HOST', 'localhost'));
define('DB_PORT', env('DB_PORT', '3306'));
define('DB_DATABASE', env('DB_DATABASE', 'splashcontracts'));
define('DB_USERNAME', env('DB_USERNAME', 'root'));
define('DB_PASSWORD', env('DB_PASSWORD', ''));

define('SESSION_LIFETIME', env('SESSION_LIFETIME', 7200));
define('SESSION_NAME', env('SESSION_NAME', 'SPLASH_SESSION'));

define('UPLOAD_MAX_SIZE', env('UPLOAD_MAX_SIZE', 10485760)); // 10MB
define('UPLOAD_ALLOWED_TYPES', env('UPLOAD_ALLOWED_TYPES', 'pdf,docx,doc,odt,png,jpg,jpeg,zip,csv'));

define('ROOT_PATH', dirname(__DIR__));
define('STORAGE_PATH', ROOT_PATH . env('STORAGE_PATH', '/storage'));
define('UPLOADS_PATH', ROOT_PATH . env('UPLOADS_PATH', '/storage/uploads'));
define('LOGS_PATH', ROOT_PATH . env('LOGS_PATH', '/storage/logs'));

define('ITEMS_PER_PAGE', env('ITEMS_PER_PAGE', 20));

define('PASSWORD_MIN_LENGTH', env('PASSWORD_MIN_LENGTH', 8));

// Set timezone
date_default_timezone_set(APP_TIMEZONE);

// Error reporting based on environment
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', LOGS_PATH . '/error.log');
}

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.gc_maxlifetime', SESSION_LIFETIME);

// Database configuration array
$dbConfig = array(
    'host' => DB_HOST,
    'port' => DB_PORT,
    'database' => DB_DATABASE,
    'username' => DB_USERNAME,
    'password' => DB_PASSWORD
);

// Set database config
Database::setConfig($dbConfig);

return $dbConfig;
