<?php
/**
 * Xeluxe Admin CMS - Landing Page (Login)
 * PHP Version: 8.1+
 */

// Start output buffering to handle clean JSON responses
ob_start();

// Define access constant
define('XELUXE_CMS_ACCESS', true);

// Include configuration and dependencies
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/auth.php';

// Start session
$auth->startSession();

// If already logged in, redirect to dashboard
if ($auth->isLoggedIn()) {
    $auth->redirectToDashboard();
}

// Handle logout message
if (isset($_GET['logout']) && $_GET['logout'] == '1') {
    $success_message = 'You have been successfully logged out.';
}

// Handle login form submission
$error_message = '';
if (!isset($success_message)) {
    $success_message = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    // Verify CSRF token
    if (!$auth->verifyCSRFToken($csrf_token)) {
        $error_message = 'Invalid security token. Please try again.';
    } elseif (empty($username) || empty($password)) {
        $error_message = 'Please enter both username and password.';
    } else {
        // Check if this is an AJAX request
        $is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
        
        // Attempt login
        if ($auth->login($username, $password)) {
            if ($is_ajax) {
                // Clean output buffer to prevent any stray output
                if (ob_get_level()) {
                    ob_clean();
                }
                
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'message' => 'Login successful',
                    'redirect' => BASE_URL . '/dashboard.php'
                ]);
                exit();
            }
            
            // Regular form submission - redirect
            $auth->redirectToDashboard();
        } else {
            $error_message = 'Invalid username or password.';
            
            if ($is_ajax) {
                // Clean output buffer to prevent any stray output
                if (ob_get_level()) {
                    ob_clean();
                }
                
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'message' => $error_message
                ]);
                exit();
            }
        }
    }
}

// Generate CSRF token for the form
$csrf_token = $auth->generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="base-url" content="<?php echo BASE_URL; ?>">
    <title><?php echo APP_NAME; ?> - Login</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?php echo ASSETS_URL; ?>/images/favicon.ico">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link href="<?php echo ASSETS_URL; ?>/css/style.css" rel="stylesheet">
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <!-- Logo/Icon -->
            <div class="login-icon">
                <i class="fas fa-desktop"></i>
            </div>
            
            <!-- Title -->
            <h1 class="login-title">Xeluxe</h1>
            <h2 class="login-title">Admin CMS</h2>
            <p class="login-subtitle">Admin Control Panel</p>
            
            <!-- Alert Container -->
            <div class="alert-container">
                <?php if ($error_message): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i>
                        <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success_message): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?php echo htmlspecialchars($success_message); ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Login Form -->
            <form id="loginForm" method="POST" action="<?php echo BASE_URL; ?>/">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                
                <div class="form-group">
                    <input type="text" 
                           class="form-control" 
                           name="username" 
                           placeholder="Username" 
                           required 
                           autocomplete="username"
                           value="<?php echo htmlspecialchars($username ?? ''); ?>">
                    <i class="fas fa-user form-icon"></i>
                </div>
                
                <div class="form-group">
                    <input type="password" 
                           class="form-control" 
                           name="password" 
                           placeholder="Password" 
                           required 
                           autocomplete="current-password">
                    <i class="fas fa-lock form-icon"></i>
                </div>
                
                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i>
                    Sign In to Admin Panel
                </button>
            </form>
            
            <!-- Footer -->
            <div class="login-footer">
                <?php echo APP_NAME; ?> | Secure Login
            </div>
        </div>
    </div>
    
    <!-- Loading Overlay -->
    <div class="loading" style="display: none;">
        <div class="loading-content">
            <div class="loading-spinner"></div>
            <p>Signing in...</p>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script src="<?php echo ASSETS_URL; ?>/js/main.js"></script>
    
    <script>
        // Set focus on username field
        document.addEventListener('DOMContentLoaded', function() {
            const usernameField = document.querySelector('input[name="username"]');
            if (usernameField && !usernameField.value) {
                usernameField.focus();
            }
        });
    </script>
</body>
</html>