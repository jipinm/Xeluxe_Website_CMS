<?php
/**
 * Xeluxe Admin CMS - Authentication API
 * PHP Version: 8.1+
 */

// Start output buffering
ob_start();

// Define access constant
define('XELUXE_CMS_ACCESS', true);

// Include configuration and dependencies
require_once '../config/config.php';
require_once '../config/cors.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

// Set headers for JSON response
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Start session
$auth->startSession();

// Get action from request
$action = $_REQUEST['action'] ?? '';

try {
    // Clean any previous output
    ob_clean();

    switch ($action) {
        case 'check':
            // Check if user is logged in
            if ($auth->isLoggedIn()) {
                $user = $auth->getCurrentUser();
                echo json_encode([
                    'success' => true,
                    'authenticated' => true,
                    'user' => [
                        'id' => $user['id'],
                        'username' => $user['username'],
                        'email' => $user['email']
                    ]
                ]);
            } else {
                echo json_encode([
                    'success' => true,
                    'authenticated' => false
                ]);
            }
            break;

        case 'login':
            // Handle login request
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit();
            }

            // Handle both JSON and form data
            $data = [];
            $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
            if (strpos($contentType, 'application/json') !== false) {
                $json = file_get_contents('php://input');
                $data = json_decode($json, true) ?? [];
            } else {
                $data = $_POST;
            }

            $username = trim($data['username'] ?? '');
            $password = $data['password'] ?? '';

            // Validate inputs
            if (empty($username) || empty($password)) {
                echo json_encode(['success' => false, 'message' => 'Please enter both username and password.']);
                exit();
            }

            // Attempt login
            $login_result = $auth->login($username, $password);

            if ($login_result) {
                $user = $auth->getCurrentUser();
                echo json_encode([
                    'success' => true,
                    'message' => 'Login successful',
                    'user' => [
                        'id' => $user['id'],
                        'username' => $user['username'],
                        'email' => $user['email']
                    ]
                ]);
            } else {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Invalid username or password.']);
            }
            break;

        case 'logout':
            // Logout user
            $auth->logout();
            echo json_encode([
                'success' => true,
                'message' => 'Logged out successfully'
            ]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error occurred',
        'error' => APP_ENV === 'development' ? $e->getMessage() : 'Internal server error'
    ]);
}
