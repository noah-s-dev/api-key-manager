<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' . APP_NAME : APP_NAME; ?></title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="/api-key-manager/assets/images/favicon.ico">
    
    <!-- CSS -->
    <link rel="stylesheet" href="/api-key-manager/assets/css/style.css">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Meta Tags -->
    <meta name="description" content="<?php echo isset($pageDescription) ? $pageDescription : 'Secure API Key Management System'; ?>">
    <meta name="robots" content="noindex, nofollow">
    
    <?php if (isset($additionalHead)): ?>
        <?php echo $additionalHead; ?>
    <?php endif; ?>
</head>
<body>
    <?php if (!isset($hideHeader) || !$hideHeader): ?>
    <header class="header">
        <div class="container">
            <div class="header-content">
                <a href="dashboard.php" class="logo">
                    <?php echo APP_NAME; ?>
                </a>
                
                <?php if (isLoggedIn()): ?>
                <nav class="nav">
                    <a href="dashboard.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>">
                        Dashboard
                    </a>
                    <a href="keys.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'keys.php' ? 'active' : ''; ?>">
                        API Keys
                    </a>
                    <a href="logs.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'logs.php' ? 'active' : ''; ?>">
                        Access Logs
                    </a>
                    <a href="profile.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'profile.php' ? 'active' : ''; ?>">
                        Profile
                    </a>
                    <a href="logout.php" class="nav-link">
                        Logout
                    </a>
                </nav>
                <?php else: ?>
                <nav class="nav">
                    <a href="login.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'login.php' ? 'active' : ''; ?>">
                        Login
                    </a>
                    <?php if (isRegistrationAllowed()): ?>
                    <a href="register.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'register.php' ? 'active' : ''; ?>">
                        Register
                    </a>
                    <?php endif; ?>
                </nav>
                <?php endif; ?>
            </div>
        </div>
    </header>
    <?php endif; ?>

    <main class="main">
        <div class="container">
            <?php
            // Display flash messages
            $flashMessage = getFlashMessage();
            if ($flashMessage):
            ?>
            <div class="alert alert-<?php echo $flashMessage['type'] === 'error' ? 'error' : $flashMessage['type']; ?>">
                <?php echo htmlspecialchars($flashMessage['message']); ?>
            </div>
            <?php endif; ?>

            <?php if (isset($pageHeader) && $pageHeader): ?>
            <div class="page-header">
                <h1 class="page-title"><?php echo $pageTitle; ?></h1>
                <?php if (isset($pageDescription)): ?>
                <p class="page-description"><?php echo $pageDescription; ?></p>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php echo $content; ?>
        </div>
    </main>

    <?php if (!isset($hideFooter) || !$hideFooter): ?>
    <footer class="footer" style="background: var(--white); border-top: 1px solid var(--gray-200); padding: var(--spacing-8) 0; margin-top: var(--spacing-16);">
        <div class="container">
            <div class="text-center my-2">
                <div>
                    <span>© <?php echo date('Y'); ?> <?php echo APP_NAME; ?>.  </span>
                    <span class="text-gray-500">Developed by </span>
                    <a href="https://rivertheme.com" class="fw-bold text-decoration-none" target="_blank" rel="noopener">RiverTheme</a>
                </div>
            </div>
            <div class="text-center text-gray-500 text-sm mt-2">
                <p>Version <?php echo APP_VERSION; ?></p>
            </div>
        </div>
    </footer>
    <?php endif; ?>

    <!-- JavaScript -->
    <script src="/api-key-manager/assets/js/app.js"></script>
    
    <?php if (isset($additionalScripts)): ?>
        <?php echo $additionalScripts; ?>
    <?php endif; ?>
</body>
</html>

