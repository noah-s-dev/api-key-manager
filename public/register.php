<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Check if registration is allowed
if (!isRegistrationAllowed()) {
    redirectWithMessage('login.php', 'Registration is currently disabled.', 'error');
}

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$success = '';
$formData = [
    'username' => '',
    'email' => '',
    'first_name' => '',
    'last_name' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData['username'] = sanitizeInput($_POST['username'] ?? '');
    $formData['email'] = sanitizeInput($_POST['email'] ?? '');
    $formData['first_name'] = sanitizeInput($_POST['first_name'] ?? '');
    $formData['last_name'] = sanitizeInput($_POST['last_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';

    // Validate CSRF token
    if (!validateCSRF($csrfToken)) {
        $error = 'Invalid request. Please try again.';
    } else {
        // Validate input
        $validationErrors = [];

        if (empty($formData['username'])) {
            $validationErrors[] = 'Username is required';
        } else if (!isValidUsername($formData['username'])) {
            $validationErrors[] = 'Username must be 3-50 characters and contain only letters, numbers, and underscores';
        }

        if (empty($formData['email'])) {
            $validationErrors[] = 'Email is required';
        } else if (!isValidEmail($formData['email'])) {
            $validationErrors[] = 'Please enter a valid email address';
        }

        if (empty($password)) {
            $validationErrors[] = 'Password is required';
        } else {
            $passwordErrors = validatePassword($password);
            $validationErrors = array_merge($validationErrors, $passwordErrors);
        }

        if ($password !== $confirmPassword) {
            $validationErrors[] = 'Passwords do not match';
        }

        if (!empty($validationErrors)) {
            $error = implode('<br>', $validationErrors);
        } else {
            try {
                $userId = registerUser(
                    $formData['username'],
                    $formData['email'],
                    $password,
                    $formData['first_name'],
                    $formData['last_name']
                );

                if ($userId) {
                    $success = 'Account created successfully! You can now log in.';
                    $formData = [
                        'username' => '',
                        'email' => '',
                        'first_name' => '',
                        'last_name' => ''
                    ];
                }
            } catch (Exception $e) {
                $error = $e->getMessage();
            }
        }
    }
}

// Page variables
$pageTitle = 'Register';
$pageDescription = 'Create a new account';
$hideHeader = true;
$hideFooter = true;

// Start output buffering for content
ob_start();
?>

<div class="container-sm" style="padding-top: var(--spacing-16);">
    <div class="card" style="max-width: 500px; margin: 0 auto;">
        <div class="card-header text-center">
            <h1 class="card-title" style="margin-bottom: var(--spacing-2);">
                Create Account
            </h1>
            <p class="card-subtitle">Join <?php echo APP_NAME; ?> to manage your API keys</p>
        </div>
        
        <div class="card-body">
            <?php if ($error): ?>
            <div class="alert alert-error">
                <?php echo $error; ?>
            </div>
            <?php endif; ?>

            <?php if ($success): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($success); ?>
                <div class="mt-4">
                    <a href="login.php" class="btn btn-primary">
                        Go to Login
                    </a>
                </div>
            </div>
            <?php else: ?>

            <form method="POST" action="register.php" id="registerForm" data-validate>
                <input type="hidden" name="csrf_token" value="<?php echo getCSRFToken(); ?>">
                
                <div class="grid grid-cols-2 gap-4">
                    <div class="form-group">
                        <label for="first_name" class="form-label">First Name</label>
                        <input 
                            type="text" 
                            id="first_name" 
                            name="first_name" 
                            class="form-input" 
                            value="<?php echo htmlspecialchars($formData['first_name']); ?>"
                            maxlength="50"
                        >
                    </div>

                    <div class="form-group">
                        <label for="last_name" class="form-label">Last Name</label>
                        <input 
                            type="text" 
                            id="last_name" 
                            name="last_name" 
                            class="form-input" 
                            value="<?php echo htmlspecialchars($formData['last_name']); ?>"
                            maxlength="50"
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="username" class="form-label required">Username</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        class="form-input" 
                        value="<?php echo htmlspecialchars($formData['username']); ?>"
                        required
                        maxlength="50"
                        pattern="[a-zA-Z0-9_]{3,50}"
                        data-validate
                    >
                    <div class="form-help">3-50 characters, letters, numbers, and underscores only</div>
                </div>

                <div class="form-group">
                    <label for="email" class="form-label required">Email Address</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        class="form-input" 
                        value="<?php echo htmlspecialchars($formData['email']); ?>"
                        required
                        maxlength="100"
                        data-validate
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
                        minlength="8"
                        data-validate="password"
                    >
                    <div class="form-help">
                        Must be at least 8 characters with uppercase, lowercase, number, and special character
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password" class="form-label required">Confirm Password</label>
                    <input 
                        type="password" 
                        id="confirm_password" 
                        name="confirm_password" 
                        class="form-input" 
                        required
                        data-validate="confirm"
                    >
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-lg" style="width: 100%;">
                        <span class="btn-text">Create Account</span>
                        <span class="spinner hidden"></span>
                    </button>
                </div>
            </form>
            <?php endif; ?>
        </div>

        <div class="card-footer text-center">
            <p class="text-sm text-gray-600">
                Already have an account? 
                <a href="login.php" class="font-medium">Sign in here</a>
            </p>
        </div>
    </div>
</div>

<script>
document.getElementById('registerForm').addEventListener('submit', function(e) {
    const button = this.querySelector('button[type="submit"]');
    const btnText = button.querySelector('.btn-text');
    const spinner = button.querySelector('.spinner');
    
    button.disabled = true;
    btnText.textContent = 'Creating Account...';
    spinner.classList.remove('hidden');
});

// Password confirmation validation
document.getElementById('confirm_password').addEventListener('input', function() {
    const password = document.getElementById('password').value;
    const confirmPassword = this.value;
    
    if (confirmPassword && password !== confirmPassword) {
        showFieldError(this, 'Passwords do not match');
    } else {
        clearFieldError(this);
    }
});

// Real-time password strength indicator
document.getElementById('password').addEventListener('input', function() {
    const password = this.value;
    const strengthIndicator = document.getElementById('password-strength');
    
    if (!strengthIndicator) {
        const indicator = document.createElement('div');
        indicator.id = 'password-strength';
        indicator.className = 'password-strength mt-2';
        this.parentNode.appendChild(indicator);
    }
    
    updatePasswordStrength(password);
});

function updatePasswordStrength(password) {
    const indicator = document.getElementById('password-strength');
    if (!indicator) return;
    
    const checks = [
        { test: password.length >= 8, label: 'At least 8 characters' },
        { test: /[A-Z]/.test(password), label: 'Uppercase letter' },
        { test: /[a-z]/.test(password), label: 'Lowercase letter' },
        { test: /[0-9]/.test(password), label: 'Number' },
        { test: /[^A-Za-z0-9]/.test(password), label: 'Special character' }
    ];
    
    const passedChecks = checks.filter(check => check.test).length;
    const strength = passedChecks / checks.length;
    
    let strengthText = '';
    let strengthClass = '';
    
    if (strength < 0.4) {
        strengthText = 'Weak';
        strengthClass = 'text-red-600';
    } else if (strength < 0.8) {
        strengthText = 'Medium';
        strengthClass = 'text-yellow-600';
    } else {
        strengthText = 'Strong';
        strengthClass = 'text-green-600';
    }
    
    indicator.innerHTML = `
        <div class="flex justify-between items-center">
            <span class="text-sm">Password strength:</span>
            <span class="text-sm font-medium ${strengthClass}">${strengthText}</span>
        </div>
        <div class="w-full bg-gray-200 rounded-full h-2 mt-1">
            <div class="h-2 rounded-full transition-all duration-300" style="width: ${strength * 100}%; background-color: ${strength < 0.4 ? '#ef4444' : strength < 0.8 ? '#f59e0b' : '#10b981'};"></div>
        </div>
    `;
}

// Helper functions for validation (if not already defined in app.js)
function showFieldError(field, message) {
    field.classList.add('error');
    
    let errorElement = field.parentNode.querySelector('.form-error');
    if (!errorElement) {
        errorElement = document.createElement('div');
        errorElement.className = 'form-error';
        field.parentNode.appendChild(errorElement);
    }
    
    errorElement.textContent = message;
}

function clearFieldError(field) {
    field.classList.remove('error');
    
    const errorElement = field.parentNode.querySelector('.form-error');
    if (errorElement) {
        errorElement.remove();
    }
}
</script>

<style>
.password-strength {
    margin-top: var(--spacing-2);
}

.text-red-600 { color: #dc2626; }
.text-yellow-600 { color: #d97706; }
.text-green-600 { color: #059669; }

.bg-gray-200 { background-color: var(--gray-200); }
.rounded-full { border-radius: 9999px; }
.h-2 { height: 0.5rem; }
.transition-all { transition: all 0.3s ease; }
.duration-300 { transition-duration: 300ms; }
</style>

<?php
$content = ob_get_clean();
include __DIR__ . '/../templates/base.php';
?>

