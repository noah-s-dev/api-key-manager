<?php
/**
 * Main Application Configuration
 * API Key Manager CMS
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Application settings
define('APP_NAME', 'API Key Manager');
define('APP_VERSION', '1.0.0');

// Dynamically detect the base URL
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

// Remove port number from host (especially :8080) to ensure clean URLs
if (strpos($host, ':') !== false) {
    $host = explode(':', $host)[0];
}

// For XAMPP setup, detect the project path
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$projectName = 'api-key-manager';

if (strpos($scriptName, $projectName) !== false) {
    $basePath = '/' . $projectName;
} else {
    $basePath = '';
}

define('APP_URL', $protocol . '://' . $host . $basePath);

define('APP_TIMEZONE', 'UTC');

// Security settings
define('SESSION_LIFETIME', 3600); // 1 hour
define('API_KEY_LENGTH', 32);
define('SESSION_TOKEN_LENGTH', 64);
define('PASSWORD_MIN_LENGTH', 8);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 minutes

// API Key settings
define('API_KEY_PREFIX', 'ak_');
define('API_KEY_EXPIRY_DAYS', 365); // Default expiry: 1 year
define('MAX_KEYS_PER_USER', 10);

// Logging settings
define('LOG_ACCESS', true);
define('LOG_ERRORS', true);
define('LOG_FILE', __DIR__ . '/../logs/app.log');
define('ACCESS_LOG_RETENTION_DAYS', 90);

// File paths
define('ROOT_PATH', dirname(__DIR__));
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('TEMPLATES_PATH', ROOT_PATH . '/templates');
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('ASSETS_PATH', ROOT_PATH . '/assets');
define('LOGS_PATH', ROOT_PATH . '/logs');

// Create logs directory if it doesn't exist
if (!is_dir(LOGS_PATH)) {
    mkdir(LOGS_PATH, 0755, true);
}

// Set timezone
date_default_timezone_set(APP_TIMEZONE);

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');

// CSRF token generation
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// CSRF token validation
function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Generate secure random string
function generateSecureToken($length = 32) {
    return bin2hex(random_bytes($length));
}

// Generate API key
function generateAPIKey() {
    return API_KEY_PREFIX . generateSecureToken(API_KEY_LENGTH);
}

// Hash API key for storage
function hashAPIKey($apiKey) {
    return hash('sha256', $apiKey);
}

// Validate API key format
function isValidAPIKeyFormat($apiKey) {
    return preg_match('/^' . preg_quote(API_KEY_PREFIX) . '[a-f0-9]{' . (API_KEY_LENGTH * 2) . '}$/', $apiKey);
}

// Sanitize input
function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Validate email
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Validate username
function isValidUsername($username) {
    return preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username);
}

// Log function
function logMessage($message, $level = 'INFO') {
    if (LOG_ERRORS || $level !== 'ERROR') {
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[$timestamp] [$level] $message" . PHP_EOL;
        file_put_contents(LOG_FILE, $logEntry, FILE_APPEND | LOCK_EX);
    }
}

// Get client IP address
function getClientIP() {
    $ipKeys = ['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];
    
    foreach ($ipKeys as $key) {
        if (!empty($_SERVER[$key])) {
            $ips = explode(',', $_SERVER[$key]);
            $ip = trim($ips[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return $ip;
            }
        }
    }
    
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

// Get user agent
function getUserAgent() {
    return $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
}

// Format bytes
function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}

// Time ago function
function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'just now';
    if ($time < 3600) return floor($time/60) . ' minutes ago';
    if ($time < 86400) return floor($time/3600) . ' hours ago';
    if ($time < 2592000) return floor($time/86400) . ' days ago';
    if ($time < 31536000) return floor($time/2592000) . ' months ago';
    
    return floor($time/31536000) . ' years ago';
}

// Include database configuration
require_once __DIR__ . '/database.php';

// Auto-cleanup expired sessions and old logs (run occasionally)
if (rand(1, 100) === 1) {
    try {
        $pdo->exec("CALL CleanExpiredSessions()");
        $pdo->exec("CALL CleanOldAccessLogs()");
    } catch (Exception $e) {
        logMessage("Cleanup error: " . $e->getMessage(), 'ERROR');
    }
}
?>

