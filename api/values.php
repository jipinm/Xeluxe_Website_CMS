<?php
/**
 * Xeluxe Admin CMS - Values API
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
            // Get all values ordered by view_order
            $sql = "SELECT * FROM cms_values ORDER BY view_order ASC, id ASC";
            $values = $db->fetchAll($sql);
            
            echo json_encode(['success' => true, 'values' => $values]);
            break;
            
        case 'get':
            // Get single value
            $id = $_GET['id'] ?? 0;
            if (!$id) {
                throw new Exception('Value ID is required');
            }
            
            $sql = "SELECT * FROM cms_values WHERE id = ?";
            $value = $db->fetch($sql, [$id]);
            
            if (!$value) {
                throw new Exception('Value not found');
            }
            
            echo json_encode(['success' => true, 'value' => $value]);
            break;
            
        case 'create':
            // Create new value
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            // Get max order
            $maxOrder = $db->fetch("SELECT MAX(view_order) as max_order FROM cms_values");
            $newOrder = ($maxOrder['max_order'] ?? 0) + 1;
            
            $sql = "INSERT INTO cms_values (title, subtitle, icon_path, view_order, is_active) 
                    VALUES (?, ?, ?, ?, ?)";
            
            $db->execute($sql, [
                $_POST['title'] ?? '',
                $_POST['subtitle'] ?? '',
                $_POST['icon_path'] ?? '',
                $newOrder,
                isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1
            ]);
            
            $newId = $db->lastInsertId();
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'create_value', 'Created value: ' . $_POST['title']);
            
            echo json_encode(['success' => true, 'message' => 'Value created successfully', 'id' => $newId]);
            break;
            
        case 'update':
            // Update existing value
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $id = $_POST['id'] ?? 0;
            if (!$id) {
                throw new Exception('Value ID is required');
            }
            
            $sql = "UPDATE cms_values SET 
                    title = ?,
                    subtitle = ?,
                    icon_path = ?,
                    is_active = ?
                    WHERE id = ?";
            
            $db->execute($sql, [
                $_POST['title'] ?? '',
                $_POST['subtitle'] ?? '',
                $_POST['icon_path'] ?? '',
                isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1,
                $id
            ]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'update_value', 'Updated value ID: ' . $id);
            
            echo json_encode(['success' => true, 'message' => 'Value updated successfully']);
            break;
            
        case 'delete':
            // Delete value
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $id = $_POST['id'] ?? 0;
            if (!$id) {
                throw new Exception('Value ID is required');
            }
            
            $sql = "DELETE FROM cms_values WHERE id = ?";
            $db->execute($sql, [$id]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'delete_value', 'Deleted value ID: ' . $id);
            
            echo json_encode(['success' => true, 'message' => 'Value deleted successfully']);
            break;
            
        case 'reorder':
            // Reorder values
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $orders = $_POST['orders'] ?? [];
            if (empty($orders)) {
                throw new Exception('No order data provided');
            }
            
            $db->beginTransaction();
            
            foreach ($orders as $id => $order) {
                $sql = "UPDATE cms_values SET view_order = ? WHERE id = ?";
                $db->execute($sql, [(int)$order, (int)$id]);
            }
            
            $db->commit();
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'reorder_values', 'Reordered values');
            
            echo json_encode(['success' => true, 'message' => 'Values reordered successfully']);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
    
} catch (Exception $e) {
    if (isset($db) && $db->getConnection()->inTransaction()) {
        $db->rollback();
    }
    
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

exit();
?>
