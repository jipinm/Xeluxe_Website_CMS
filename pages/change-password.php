<?php
/**
 * Xeluxe Admin CMS - Change Password
 * PHP Version: 8.1+
 */

// Start output buffering for clean responses
ob_start();

// Define access constant
define('XELUXE_CMS_ACCESS', true);

// Include configuration and dependencies
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

// Start session and require authentication
$auth->startSession();
$auth->requireAuth();

// Get current user data
$user = $auth->getCurrentUser();

// Handle password change form submission
$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    // Check if this is an AJAX request
    $is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
    
    try {
        // Verify CSRF token
        if (!$auth->verifyCSRFToken($csrf_token)) {
            throw new Exception('Invalid security token. Please try again.');
        }
        
        // Validate inputs
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            throw new Exception('All password fields are required.');
        }
        
        if ($new_password !== $confirm_password) {
            throw new Exception('New passwords do not match.');
        }
        
        if (strlen($new_password) < 6) {
            throw new Exception('New password must be at least 6 characters long.');
        }
        
        // Verify current password
        $db = Database::getInstance();
        $sql = "SELECT password FROM users WHERE id = ? LIMIT 1";
        $user_data = $db->fetch($sql, [$user['id']]);
        
        if (!$user_data || !password_verify($current_password, $user_data['password'])) {
            throw new Exception('Current password is incorrect.');
        }
        
        // Update password
        $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $update_sql = "UPDATE users SET password = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
        $result = $db->query($update_sql, [$new_password_hash, $user['id']]);
        
        if ($result) {
            $success_message = 'Password changed successfully!';
            
            if ($is_ajax) {
                // Clean output buffer
                if (ob_get_level()) {
                    ob_clean();
                }
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => $success_message]);
                exit();
            }
        } else {
            throw new Exception('Failed to update password. Please try again.');
        }
        
    } catch (Exception $e) {
        $error_message = $e->getMessage();
        
        if ($is_ajax) {
            // Clean output buffer
            if (ob_get_level()) {
                ob_clean();
            }
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $error_message]);
            exit();
        }
    }
}

// Generate CSRF token for the form
$csrf_token = $auth->generateCSRFToken();

// Page title
$page_title = 'Change Password';
$page_description = 'Update your account password for security';

// Include header
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php include '../includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="col-md-9 col-lg-10 main-content">
            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-6">
                    <div class="stats-card">
                        <h4 class="mb-4">
                            <i class="fas fa-key text-primary me-2"></i>
                            Change Password
                        </h4>
                        
                        <!-- Alert Container -->
                        <div class="alert-container">
                            <?php if ($error_message): ?>
                                <div class="alert alert-danger">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    <?php echo htmlspecialchars($error_message); ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($success_message): ?>
                                <div class="alert alert-success">
                                    <i class="fas fa-check-circle me-2"></i>
                                    <?php echo htmlspecialchars($success_message); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Account Information -->
                        <div class="mb-4 p-3 bg-light rounded">
                            <h6 class="mb-2">
                                <i class="fas fa-user me-2"></i>
                                Account Information
                            </h6>
                            <div class="row">
                                <div class="col-sm-6">
                                    <small><strong>Username:</strong> <?php echo htmlspecialchars($user['username']); ?></small>
                                </div>
                                <div class="col-sm-6">
                                    <small><strong>Last Login:</strong> <?php echo date('M d, Y H:i', $user['login_time']); ?></small>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Change Password Form -->
                        <form id="changePasswordForm" method="POST" action="<?php echo BASE_URL; ?>/pages/change-password.php">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                            
                            <div class="mb-3">
                                <label for="current_password" class="form-label">
                                    <i class="fas fa-lock me-2"></i>
                                    Current Password
                                </label>
                                <input type="password" 
                                       class="form-control" 
                                       id="current_password"
                                       name="current_password" 
                                       required 
                                       autocomplete="current-password">
                            </div>
                            
                            <div class="mb-3">
                                <label for="new_password" class="form-label">
                                    <i class="fas fa-key me-2"></i>
                                    New Password
                                </label>
                                <input type="password" 
                                       class="form-control" 
                                       id="new_password"
                                       name="new_password" 
                                       required 
                                       minlength="6"
                                       autocomplete="new-password">
                                <div class="form-text">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Password must be at least 6 characters long.
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label for="confirm_password" class="form-label">
                                    <i class="fas fa-check-double me-2"></i>
                                    Confirm New Password
                                </label>
                                <input type="password" 
                                       class="form-control" 
                                       id="confirm_password"
                                       name="confirm_password" 
                                       required 
                                       minlength="6"
                                       autocomplete="new-password">
                            </div>
                            
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="<?php echo BASE_URL; ?>/dashboard.php" class="btn btn-secondary me-md-2">
                                    <i class="fas fa-arrow-left me-2"></i>
                                    Cancel
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>
                                    Change Password
                                </button>
                            </div>
                        </form>
                        
                        <!-- Security Tips -->
                        <div class="mt-4 p-3 border rounded">
                            <h6 class="text-muted mb-2">
                                <i class="fas fa-shield-alt me-2"></i>
                                Security Tips
                            </h6>
                            <ul class="list-unstyled mb-0 text-muted small">
                                <li><i class="fas fa-check text-success me-2"></i>Use a strong password with mixed characters</li>
                                <li><i class="fas fa-check text-success me-2"></i>Don't reuse passwords from other accounts</li>
                                <li><i class="fas fa-check text-success me-2"></i>Change your password regularly</li>
                                <li><i class="fas fa-check text-success me-2"></i>Keep your password confidential</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('changePasswordForm');
    const newPassword = document.getElementById('new_password');
    const confirmPassword = document.getElementById('confirm_password');
    
    // Real-time password confirmation validation
    confirmPassword.addEventListener('input', function() {
        if (newPassword.value && confirmPassword.value) {
            if (newPassword.value === confirmPassword.value) {
                confirmPassword.classList.remove('is-invalid');
                confirmPassword.classList.add('is-valid');
            } else {
                confirmPassword.classList.remove('is-valid');
                confirmPassword.classList.add('is-invalid');
            }
        } else {
            confirmPassword.classList.remove('is-valid', 'is-invalid');
        }
    });
    
    // Handle form submission
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(form);
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        
        // Show loading state
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Changing Password...';
        submitBtn.disabled = true;
        
        // Submit form
        fetch('<?php echo BASE_URL; ?>/pages/change-password.php', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                return response.text().then(text => {
                    console.error('Non-JSON response:', text);
                    throw new Error('Server returned non-JSON response');
                });
            }
            
            return response.json();
        })
        .then(data => {
            if (data.success) {
                XeluxeCMS.showAlert(data.message, 'success');
                form.reset();
                confirmPassword.classList.remove('is-valid', 'is-invalid');
            } else {
                XeluxeCMS.showAlert(data.message, 'danger');
            }
            
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        })
        .catch(error => {
            console.error('Change password error:', error);
            XeluxeCMS.showAlert('An error occurred. Please try again.', 'danger');
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>
