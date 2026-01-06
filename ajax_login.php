<?php
/**
 * Xeluxe Admin CMS - Login Handler (AJAX)
 * PHP Version: 8.1+
 */

// Start output buffering
ob_start();

// Define access constant
define('XELUXE_CMS_ACCESS', true);

// Include configuration and dependencies
require_once 'config/config.php';
require_once 'config/cors.php';
require_once 'config/database.php';
require_once 'includes/auth.php';

// Set headers for JSON response
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Start session
$auth->startSession();

// Only handle POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Check for AJAX or CORS requests
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
$isCors = !empty($_SERVER['HTTP_ORIGIN']);

if (!$isAjax && !$isCors) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

try {
    // Clean any previous output
    ob_clean();
    
    // Handle both JSON and form data
    $data = [];
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (strpos($contentType, 'application/json') !== false) {
        $json = file_get_contents('php://input');
        $data = json_decode($json, true) ?? [];
    } else {
        $data = $_POST;
    }
    
    // Log the incoming request for debugging
    if (APP_ENV === 'development') {
        error_log('AJAX Login attempt - Username: ' . ($data['username'] ?? 'not set'));
        error_log('AJAX Login - Data: ' . print_r($data, true));
    }
    
    $username = trim($data['username'] ?? '');
    $password = $data['password'] ?? '';
    $csrf_token = $data['csrf_token'] ?? '';
    
    // Validate inputs
    if (empty($username) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Please enter both username and password.']);
        exit();
    }
    
    // Verify CSRF token only if provided (for same-origin requests)
    // CORS requests from frontend don't need CSRF token as they have CORS protection
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $isCorsRequest = !empty($origin);
    
    if (!$isCorsRequest && !$auth->verifyCSRFToken($csrf_token)) {
        echo json_encode(['success' => false, 'message' => 'Invalid security token. Please try again.']);
        exit();
    }
    
    // Attempt login
    $login_result = $auth->login($username, $password);
    
    if (APP_ENV === 'development') {
        error_log('AJAX Login result: ' . ($login_result ? 'SUCCESS' : 'FAILED'));
    }
    
    if ($login_result) {
        echo json_encode([
            'success' => true,
            'message' => 'Login successful',
            'redirect' => BASE_URL . '/dashboard.php'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid username or password.']);
    }
    
} catch (Exception $e) {
    error_log('Login AJAX error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
}

exit();
?>