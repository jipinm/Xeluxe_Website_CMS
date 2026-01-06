<?php
/**
 * Xeluxe Admin CMS - Service Sub-categories API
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
            // Get all subcategories with parent category names
            $sql = "SELECT s.*, c.category_name as parent_name 
                    FROM cms_service_subcategories s 
                    LEFT JOIN cms_service_categories c ON s.parent_category_id = c.id 
                    ORDER BY s.view_order ASC, s.id ASC";
            $subcategories = $db->fetchAll($sql);
            
            echo json_encode(['success' => true, 'subcategories' => $subcategories]);
            break;
            
        case 'get':
            // Get single subcategory
            $id = $_GET['id'] ?? 0;
            if (!$id) {
                throw new Exception('Sub-category ID is required');
            }
            
            $sql = "SELECT * FROM cms_service_subcategories WHERE id = ?";
            $subcategory = $db->fetch($sql, [$id]);
            
            if (!$subcategory) {
                throw new Exception('Sub-category not found');
            }
            
            echo json_encode(['success' => true, 'subcategory' => $subcategory]);
            break;
            
        case 'create':
            // Create new subcategory
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            // Get max order
            $maxOrder = $db->fetch("SELECT MAX(view_order) as max_order FROM cms_service_subcategories");
            $newOrder = ($maxOrder['max_order'] ?? 0) + 1;
            
            $sql = "INSERT INTO cms_service_subcategories (parent_category_id, subcategory_name, view_order, is_active) 
                    VALUES (?, ?, ?, ?)";
            
            $db->execute($sql, [
                $_POST['parent_category_id'] ?? 0,
                $_POST['subcategory_name'] ?? '',
                $newOrder,
                isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1
            ]);
            
            $newId = $db->lastInsertId();
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'create_service_subcategory', 'Created service sub-category: ' . $_POST['subcategory_name']);
            
            echo json_encode(['success' => true, 'message' => 'Sub-category created successfully', 'id' => $newId]);
            break;
            
        case 'update':
            // Update existing subcategory
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $id = $_POST['id'] ?? 0;
            if (!$id) {
                throw new Exception('Sub-category ID is required');
            }
            
            $sql = "UPDATE cms_service_subcategories SET 
                    parent_category_id = ?,
                    subcategory_name = ?,
                    is_active = ?
                    WHERE id = ?";
            
            $db->execute($sql, [
                $_POST['parent_category_id'] ?? 0,
                $_POST['subcategory_name'] ?? '',
                isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1,
                $id
            ]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'update_service_subcategory', 'Updated service sub-category ID: ' . $id);
            
            echo json_encode(['success' => true, 'message' => 'Sub-category updated successfully']);
            break;
            
        case 'delete':
            // Delete subcategory
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $id = $_POST['id'] ?? 0;
            if (!$id) {
                throw new Exception('Sub-category ID is required');
            }
            
            // Check if subcategory has services
            $serviceCount = $db->fetch("SELECT COUNT(*) as count FROM cms_services WHERE subcategory_id = ?", [$id]);
            if ($serviceCount['count'] > 0) {
                throw new Exception('Cannot delete sub-category with existing services');
            }
            
            $sql = "DELETE FROM cms_service_subcategories WHERE id = ?";
            $db->execute($sql, [$id]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'delete_service_subcategory', 'Deleted service sub-category ID: ' . $id);
            
            echo json_encode(['success' => true, 'message' => 'Sub-category deleted successfully']);
            break;
            
        case 'reorder':
            // Reorder subcategories
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $orders = $_POST['orders'] ?? [];
            if (empty($orders)) {
                throw new Exception('No order data provided');
            }
            
            $db->beginTransaction();
            
            foreach ($orders as $id => $order) {
                $sql = "UPDATE cms_service_subcategories SET view_order = ? WHERE id = ?";
                $db->execute($sql, [(int)$order, (int)$id]);
            }
            
            $db->commit();
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'reorder_service_subcategories', 'Reordered service sub-categories');
            
            echo json_encode(['success' => true, 'message' => 'Sub-categories reordered successfully']);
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
