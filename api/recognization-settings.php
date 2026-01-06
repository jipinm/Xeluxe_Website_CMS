<?php
/**
 * Xeluxe Admin CMS - Recognization Settings API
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

// Start session and require authentication
$auth->startSession();
$auth->requireAuth();

// Get database instance
$db = Database::getInstance();

// Get action from request
$action = $_REQUEST['action'] ?? '';

try {
    switch ($action) {
        case 'get':
            // Get page settings
            $sql = "SELECT * FROM cms_recognization_settings WHERE id = 1";
            $settings = $db->fetch($sql);
            
            if (!$settings) {
                // Create default settings if not exists
                $insertSql = "INSERT INTO cms_recognization_settings (id, page_title, page_subtitle) 
                              VALUES (1, 'Our Recognitions', 'Awards and certifications that demonstrate our commitment to excellence')";
                $db->execute($insertSql);
                $settings = $db->fetch($sql);
            }
            
            // Clear any output before JSON
            ob_clean();
            echo json_encode(['success' => true, 'settings' => $settings]);
            break;
            
        case 'save':
            // Save page settings
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            // Use INSERT ON DUPLICATE KEY UPDATE to handle both insert and update
            $sql = "INSERT INTO cms_recognization_settings (id, page_title, page_subtitle) 
                    VALUES (1, ?, ?)
                    ON DUPLICATE KEY UPDATE page_title = VALUES(page_title), page_subtitle = VALUES(page_subtitle)";
            
            $db->execute($sql, [
                $_POST['page_title'] ?? '',
                $_POST['page_subtitle'] ?? ''
            ]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'update_recognization_settings', 'Updated recognization page settings');
            
            // Clear any output before JSON
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Settings saved successfully']);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    // Clear any output before JSON
    ob_clean();
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

// End output buffer
ob_end_flush();
