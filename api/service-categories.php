<?php
/**
 * Xeluxe Admin CMS - Service Categories API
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
            // Get all categories ordered by view_order
            $sql = "SELECT * FROM cms_service_categories ORDER BY view_order ASC, id ASC";
            $categories = $db->fetchAll($sql);
            
            echo json_encode(['success' => true, 'categories' => $categories]);
            break;
            
        case 'get':
            // Get single category
            $id = $_GET['id'] ?? 0;
            if (!$id) {
                throw new Exception('Category ID is required');
            }
            
            $sql = "SELECT * FROM cms_service_categories WHERE id = ?";
            $category = $db->fetch($sql, [$id]);
            
            if (!$category) {
                throw new Exception('Category not found');
            }
            
            echo json_encode(['success' => true, 'category' => $category]);
            break;
            
        case 'create':
            // Create new category
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            // Get view_order from POST or auto-assign
            $viewOrder = $_POST['view_order'] ?? null;
            if ($viewOrder === null || $viewOrder === '') {
                $maxOrder = $db->fetch("SELECT MAX(view_order) as max_order FROM cms_service_categories");
                $viewOrder = ($maxOrder['max_order'] ?? 0) + 1;
            }
            
            // Generate slug if not provided
            $slug = $_POST['slug'] ?? '';
            if (empty($slug)) {
                $slug = generateSlug($_POST['category_name'] ?? '');
            }
            
            $sql = "INSERT INTO cms_service_categories (category_name, slug, short_description, featured_image, view_order, is_active) 
                    VALUES (?, ?, ?, ?, ?, ?)";
            
            $db->execute($sql, [
                $_POST['category_name'] ?? '',
                $slug,
                $_POST['short_description'] ?? '',
                $_POST['featured_image'] ?? '',
                (int)$viewOrder,
                isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1
            ]);
            
            $newId = $db->lastInsertId();
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'create_service_category', 'Created service category: ' . $_POST['category_name']);
            
            echo json_encode(['success' => true, 'message' => 'Category created successfully', 'id' => $newId]);
            break;
            
        case 'update':
            // Update existing category
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $id = $_POST['id'] ?? 0;
            if (!$id) {
                throw new Exception('Category ID is required');
            }
            
            // Generate slug if not provided
            $slug = $_POST['slug'] ?? '';
            if (empty($slug)) {
                $slug = generateSlug($_POST['category_name'] ?? '');
            }
            
            $sql = "UPDATE cms_service_categories SET 
                    category_name = ?,
                    slug = ?,
                    short_description = ?,
                    featured_image = ?,
                    view_order = ?,
                    is_active = ?
                    WHERE id = ?";
            
            $db->execute($sql, [
                $_POST['category_name'] ?? '',
                $slug,
                $_POST['short_description'] ?? '',
                $_POST['featured_image'] ?? '',
                isset($_POST['view_order']) ? (int)$_POST['view_order'] : 0,
                isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1,
                $id
            ]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'update_service_category', 'Updated service category ID: ' . $id);
            
            echo json_encode(['success' => true, 'message' => 'Category updated successfully']);
            break;
            
        case 'delete':
            // Delete category
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $id = $_POST['id'] ?? 0;
            if (!$id) {
                throw new Exception('Category ID is required');
            }
            
            // Check if category has services
            $serviceCount = $db->fetch("SELECT COUNT(*) as count FROM cms_services WHERE category_id = ?", [$id]);
            if ($serviceCount['count'] > 0) {
                throw new Exception('Cannot delete category with existing services');
            }
            
            $sql = "DELETE FROM cms_service_categories WHERE id = ?";
            $db->execute($sql, [$id]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'delete_service_category', 'Deleted service category ID: ' . $id);
            
            echo json_encode(['success' => true, 'message' => 'Category deleted successfully']);
            break;
            
        case 'reorder':
            // Reorder categories
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $orders = $_POST['orders'] ?? [];
            if (empty($orders)) {
                throw new Exception('No order data provided');
            }
            
            $db->beginTransaction();
            
            foreach ($orders as $id => $order) {
                $sql = "UPDATE cms_service_categories SET view_order = ? WHERE id = ?";
                $db->execute($sql, [(int)$order, (int)$id]);
            }
            
            $db->commit();
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'reorder_service_categories', 'Reordered service categories');
            
            echo json_encode(['success' => true, 'message' => 'Categories reordered successfully']);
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

/**
 * Generate URL-friendly slug from string
 */
function generateSlug($string) {
    $slug = strtolower(trim($string));
    $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    $slug = trim($slug, '-');
    return $slug;
}

exit();
?>
