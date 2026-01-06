<?php
/**
 * Xeluxe Admin CMS - Recognizations API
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
        case 'list':
            // Get all recognitions ordered by view_order
            $sql = "SELECT * FROM cms_recognizations ORDER BY view_order ASC, id DESC";
            $recognitions = $db->fetchAll($sql);
            
            ob_clean();
            echo json_encode(['success' => true, 'recognitions' => $recognitions]);
            break;
            
        case 'get':
            // Get single recognition
            $id = $_GET['id'] ?? 0;
            if (!$id) {
                throw new Exception('Recognition ID is required');
            }
            
            $sql = "SELECT * FROM cms_recognizations WHERE id = ?";
            $recognition = $db->fetch($sql, [$id]);
            
            if (!$recognition) {
                throw new Exception('Recognition not found');
            }
            
            ob_clean();
            echo json_encode(['success' => true, 'recognition' => $recognition]);
            break;
            
        case 'create':
            // Create new recognition
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $image = $_POST['certificate_image'] ?? '';
            if (empty($image)) {
                throw new Exception('Certificate image is required');
            }
            
            // Get view_order from POST or auto-assign
            $viewOrder = $_POST['view_order'] ?? null;
            if ($viewOrder === null || $viewOrder === '') {
                $maxOrder = $db->fetch("SELECT MAX(view_order) as max_order FROM cms_recognizations");
                $viewOrder = ($maxOrder['max_order'] ?? 0) + 1;
            }
            
            $sql = "INSERT INTO cms_recognizations (certificate_image, recognition_title, organization_name, view_order, is_active) 
                    VALUES (?, ?, ?, ?, ?)";
            
            $db->execute($sql, [
                $image,
                $_POST['recognition_title'] ?? '',
                $_POST['organization_name'] ?? '',
                (int)$viewOrder,
                isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1
            ]);
            
            $newId = $db->lastInsertId();
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'create_recognition', 'Created recognition with image: ' . $image);
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Recognition created successfully', 'id' => $newId]);
            break;
            
        case 'update':
            // Update existing recognition
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $id = $_POST['id'] ?? 0;
            $image = $_POST['certificate_image'] ?? '';
            
            if (!$id) {
                throw new Exception('Recognition ID is required');
            }
            if (empty($image)) {
                throw new Exception('Certificate image is required');
            }
            
            $sql = "UPDATE cms_recognizations 
                    SET certificate_image = ?, recognition_title = ?, organization_name = ?, view_order = ?, is_active = ?
                    WHERE id = ?";
            
            $db->execute($sql, [
                $image,
                $_POST['recognition_title'] ?? '',
                $_POST['organization_name'] ?? '',
                (int)($_POST['view_order'] ?? 0),
                isset($_POST['is_active']) ? (int)$_POST['is_active'] : 0,
                (int)$id
            ]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'update_recognition', 'Updated recognition ID: ' . $id);
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Recognition updated successfully']);
            break;
            
        case 'delete':
            // Delete recognition
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $id = $_POST['id'] ?? 0;
            if (!$id) {
                throw new Exception('Recognition ID is required');
            }
            
            // Get recognition title for logging
            $recognition = $db->fetch("SELECT recognition_title FROM cms_recognizations WHERE id = ?", [$id]);
            
            $sql = "DELETE FROM cms_recognizations WHERE id = ?";
            $db->execute($sql, [$id]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'delete_recognition', 'Deleted recognition: ' . ($recognition['recognition_title'] ?? 'ID ' . $id));
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Recognition deleted successfully']);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    ob_clean();
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

// End output buffer
ob_end_flush();
