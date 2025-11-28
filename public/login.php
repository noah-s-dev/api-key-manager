<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitizeInput($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';

    // Validate CSRF token
    if (!validateCSRF($csrfToken)) {
        $error = 'Invalid request. Please try again.';
    } else if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else if (!checkRateLimit($username)) {
        $error = 'Too many failed login attempts. Please try again later.';
    } else {
        try {
            $user = loginUser($username, $password);
            if ($user) {
                clearRateLimit($username);
                // Clear any output buffers before redirect
                while (ob_get_level()) {
                    ob_end_clean();
                }
                header('Location: dashboard.php');
                exit;
            } else {
                recordFailedAttempt($username);
                $error = 'Invalid credentials. Please try again.';
            }
        } catch (Exception $e) {
            recordFailedAttempt($username);
            $error = $e->getMessage();
        }
    }
}

// Page variables
$pageTitle = 'Login';
$pageDescription = 'Sign in to your account';
$hideHeader = true;
$hideFooter = true;

// Start output buffering for content
ob_start();
?>

<div class="container-sm" style="padding-top: var(--spacing-16);">
    <div class="card" style="max-width: 400px; margin: 0 auto;">
        <div class="card-header text-center">
            <h1 class="card-title" style="margin-bottom: var(--spacing-2);">
                <?php echo APP_NAME; ?>
            </h1>
            <p class="card-subtitle">Sign in to your account</p>
        </div>
        
        <div class="card-body">
            <?php if ($error): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="login.php" id="loginForm">
                <input type="hidden" name="csrf_token" value="<?php echo getCSRFToken(); ?>">
                
                <div class="form-group">
                    <label for="username" class="form-label required">Username or Email</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        class="form-input" 
                        value="<?php echo htmlspecialchars($username); ?>"
                        required
                        autocomplete="username"
                        autofocus
                    >
                </div>

                <div class="form-group">
                    <label for="password" class="form-label required">Password</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        class="form-input" 
                        required
                        autocomplete="current-password"
                    >
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;">
                        <span class="btn-text">Sign In</span>
                        <span class="btn-spinner hidden"></span>
                    </button>
                </div>
            </form>
        </div>

        <?php if (isRegistrationAllowed()): ?>
        <div class="card-footer text-center">
            <p class="text-sm text-gray-600">
                Don't have an account? 
                <a href="register.php" class="font-medium">Create one here</a>
            </p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Copyright notice -->
    <div class="text-center my-2" style="margin-top: var(--spacing-8);">
        <div>
            <span>© <?php echo date('Y'); ?> <?php echo APP_NAME; ?>.  </span>
            <span class="text-gray-500">Developed by </span>
            <a href="https://rivertheme.com" class="fw-bold text-decoration-none" target="_blank" rel="noopener">RiverTheme</a>
        </div>
    </div>
</div>

<script>
// Reset form state when page loads
document.addEventListener('DOMContentLoaded', function() {
    const button = document.querySelector('button[type="submit"]');
    const btnText = button.querySelector('.btn-text');
    const spinner = button.querySelector('.btn-spinner');
    
    // Reset button state
    button.disabled = false;
    btnText.textContent = 'Sign In';
    spinner.classList.add('hidden');
    
    const usernameField = document.getElementById('username');
    const passwordField = document.getElementById('password');
    

});

// Handle form submission
document.getElementById('loginForm').addEventListener('submit', function(e) {
    const button = this.querySelector('button[type="submit"]');
    const btnText = button.querySelector('.btn-text');
    const spinner = button.querySelector('.btn-spinner');
    
    button.disabled = true;
    btnText.textContent = 'Signing In...';
    spinner.classList.remove('hidden');
});
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../templates/base.php';
?>

