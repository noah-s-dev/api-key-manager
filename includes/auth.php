<?php
/**
 * Authentication Helper Functions
 * API Key Manager CMS
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/User.php';

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['session_token']);
}

/**
 * Get current user
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }

    try {
        $user = new User($GLOBALS['pdo']);
        $session = $user->validateSession($_SESSION['session_token']);
        
        if ($session && $session['user_id'] == $_SESSION['user_id']) {
            return $session;
        }
    } catch (Exception $e) {
        logMessage("Error getting current user: " . $e->getMessage(), 'ERROR');
    }

    // Invalid session, clear it
    logout();
    return null;
}

/**
 * Require authentication
 */
function requireAuth() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }

    $user = getCurrentUser();
    if (!$user) {
        header('Location: login.php');
        exit;
    }

    return $user;
}

/**
 * Login user
 */
function loginUser($username, $password) {
    try {
        $user = new User($GLOBALS['pdo']);
        $result = $user->login($username, $password);
        
        if ($result) {
            $_SESSION['user_id'] = $result['user']['id'];
            $_SESSION['session_token'] = $result['session_token'];
            $_SESSION['username'] = $result['user']['username'];
            $_SESSION['email'] = $result['user']['email'];
            
            return $result['user'];
        }
    } catch (Exception $e) {
        throw $e;
    }

    return false;
}

/**
 * Logout user
 */
function logout() {
    if (isset($_SESSION['session_token'])) {
        try {
            $user = new User($GLOBALS['pdo']);
            $user->logout($_SESSION['session_token']);
        } catch (Exception $e) {
            logMessage("Logout error: " . $e->getMessage(), 'ERROR');
        }
    }

    // Clear session
    $_SESSION = array();
    
    // Destroy session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
}

/**
 * Register new user
 */
function registerUser($username, $email, $password, $firstName = '', $lastName = '') {
    try {
        $user = new User($GLOBALS['pdo']);
        return $user->register($username, $email, $password, $firstName, $lastName);
    } catch (Exception $e) {
        throw $e;
    }
}

/**
 * Check if registration is allowed
 */
function isRegistrationAllowed() {
    // For security, you might want to disable registration in production
    // or require an invitation code
    return true;
}

/**
 * Generate and validate CSRF tokens for forms
 */
function getCSRFToken() {
    return generateCSRFToken();
}

/**
 * Validate CSRF token from form
 */
function validateCSRF($token) {
    return validateCSRFToken($token);
}

/**
 * Redirect with message
 */
function redirectWithMessage($url, $message, $type = 'info') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
    header("Location: $url");
    exit;
}

/**
 * Get and clear flash message
 */
function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        $type = $_SESSION['flash_type'] ?? 'info';
        
        unset($_SESSION['flash_message']);
        unset($_SESSION['flash_type']);
        
        return ['message' => $message, 'type' => $type];
    }
    
    return null;
}

/**
 * Check user permissions (for future use)
 */
function hasPermission($permission) {
    $user = getCurrentUser();
    if (!$user) {
        return false;
    }

    // For now, all authenticated users have all permissions
    // This can be extended to support role-based access control
    return true;
}

/**
 * Rate limiting for login attempts
 */
function checkRateLimit($identifier, $maxAttempts = 5, $timeWindow = 900) {
    if (!isset($_SESSION['rate_limit'])) {
        $_SESSION['rate_limit'] = [];
    }

    $now = time();
    $key = 'login_' . $identifier;

    // Clean old attempts
    if (isset($_SESSION['rate_limit'][$key])) {
        $_SESSION['rate_limit'][$key] = array_filter(
            $_SESSION['rate_limit'][$key],
            function($timestamp) use ($now, $timeWindow) {
                return ($now - $timestamp) < $timeWindow;
            }
        );
    } else {
        $_SESSION['rate_limit'][$key] = [];
    }

    // Check if limit exceeded
    if (count($_SESSION['rate_limit'][$key]) >= $maxAttempts) {
        return false;
    }

    return true;
}

/**
 * Record failed login attempt
 */
function recordFailedAttempt($identifier) {
    if (!isset($_SESSION['rate_limit'])) {
        $_SESSION['rate_limit'] = [];
    }

    $key = 'login_' . $identifier;
    if (!isset($_SESSION['rate_limit'][$key])) {
        $_SESSION['rate_limit'][$key] = [];
    }

    $_SESSION['rate_limit'][$key][] = time();
}

/**
 * Clear rate limit for successful login
 */
function clearRateLimit($identifier) {
    $key = 'login_' . $identifier;
    if (isset($_SESSION['rate_limit'][$key])) {
        unset($_SESSION['rate_limit'][$key]);
    }
}

/**
 * Secure password validation
 */
function validatePassword($password) {
    $errors = [];

    if (strlen($password) < PASSWORD_MIN_LENGTH) {
        $errors[] = "Password must be at least " . PASSWORD_MIN_LENGTH . " characters long";
    }

    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter";
    }

    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Password must contain at least one lowercase letter";
    }

    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number";
    }

    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = "Password must contain at least one special character";
    }

    return $errors;
}
?>

