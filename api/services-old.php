<?php
/**
 * Xeluxe Admin CMS - Services API
 * PHP Version: 8.1+
 */

// Start output buffering
ob_start();

// Define access constant
define('XELUXE_CMS_ACCESS', true);

// Include configuration and dependencies
require_once '../config/config.php';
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

// Helper function to generate slug
function generateSlug($title, $id = null, $db) {
    $slug = strtolower(trim($title));
    $slug = preg_replace('/[^a-z0-9-]+/', '-', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    $slug = trim($slug, '-');
    
    // Check if slug exists
    $sql = $id ? "SELECT COUNT(*) as count FROM cms_services WHERE slug = ? AND id != ?" : "SELECT COUNT(*) as count FROM cms_services WHERE slug = ?";
    $params = $id ? [$slug, $id] : [$slug];
    $result = $db->fetch($sql, $params);
    
    if ($result['count'] > 0) {
        $counter = 1;
        $originalSlug = $slug;
        while ($result['count'] > 0) {
            $slug = $originalSlug . '-' . $counter;
            $params = $id ? [$slug, $id] : [$slug];
            $result = $db->fetch($sql, $params);
            $counter++;
        }
    }
    
    return $slug;
}

try {
    switch ($action) {
        case 'list':
            // Get all services with category and subcategory names
            $sql = "SELECT s.*, 
                    c.category_name, 
                    sc.subcategory_name 
                    FROM cms_services s 
                    LEFT JOIN cms_service_categories c ON s.category_id = c.id 
                    LEFT JOIN cms_service_subcategories sc ON s.subcategory_id = sc.id 
                    ORDER BY s.view_order ASC, s.id ASC";
            $services = $db->fetchAll($sql);
            
            echo json_encode(['success' => true, 'services' => $services]);
            break;
            
        case 'get':
            // Get single service
            $id = $_GET['id'] ?? 0;
            if (!$id) {
                throw new Exception('Service ID is required');
            }
            
            $sql = "SELECT * FROM cms_services WHERE id = ?";
            $service = $db->fetch($sql, [$id]);
            
            if (!$service) {
                throw new Exception('Service not found');
            }
            
            echo json_encode(['success' => true, 'service' => $service]);
            break;
            
        case 'generate_slug':
            // Generate slug from title
            $title = $_GET['title'] ?? '';
            $id = $_GET['id'] ?? null;
            
            if (empty($title)) {
                throw new Exception('Title is required');
            }
            
            $slug = generateSlug($title, $id, $db);
            
            echo json_encode(['success' => true, 'slug' => $slug]);
            break;
            
        case 'create':
            // Create new service
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $title = $_POST['title'] ?? '';
            if (empty($title)) {
                throw new Exception('Title is required');
            }
            
            // Generate slug if not provided or empty
            $slug = !empty($_POST['slug']) ? $_POST['slug'] : generateSlug($title, null, $db);
            
            // Validate slug uniqueness
            $existing = $db->fetch("SELECT id FROM cms_services WHERE slug = ?", [$slug]);
            if ($existing) {
                $slug = generateSlug($title, null, $db);
            }
            
            // Get max order
            $maxOrder = $db->fetch("SELECT MAX(view_order) as max_order FROM cms_services");
            $newOrder = ($maxOrder['max_order'] ?? 0) + 1;
            
            $sql = "INSERT INTO cms_services (category_id, subcategory_id, title, slug, subtitle, featured_image, content, view_order, is_active,
                    meta_title, meta_description, meta_keywords, og_title, og_description, og_image, 
                    twitter_card, twitter_title, twitter_description, canonical_url, robots_index, robots_follow) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $db->execute($sql, [
                !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null,
                !empty($_POST['subcategory_id']) ? (int)$_POST['subcategory_id'] : null,
                $title,
                $slug,
                $_POST['subtitle'] ?? '',
                $_POST['featured_image'] ?? '',
                $_POST['content'] ?? '',
                $newOrder,
                isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1,
                $_POST['meta_title'] ?? null,
                $_POST['meta_description'] ?? null,
                $_POST['meta_keywords'] ?? null,
                $_POST['og_title'] ?? null,
                $_POST['og_description'] ?? null,
                $_POST['og_image'] ?? null,
                $_POST['twitter_card'] ?? 'summary_large_image',
                $_POST['twitter_title'] ?? null,
                $_POST['twitter_description'] ?? null,
                $_POST['canonical_url'] ?? null,
                isset($_POST['robots_index']) ? (int)$_POST['robots_index'] : 1,
                isset($_POST['robots_follow']) ? (int)$_POST['robots_follow'] : 1
            ]);
            
            $newId = $db->lastInsertId();
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'create_service', 'Created service: ' . $title);
            
            echo json_encode(['success' => true, 'message' => 'Service created successfully', 'id' => $newId, 'slug' => $slug]);
            break;
            
        case 'update':
            // Update existing service
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $id = $_POST['id'] ?? 0;
            if (!$id) {
                throw new Exception('Service ID is required');
            }
            
            $title = $_POST['title'] ?? '';
            if (empty($title)) {
                throw new Exception('Title is required');
            }
            
            // Generate or validate slug
            $slug = !empty($_POST['slug']) ? $_POST['slug'] : generateSlug($title, $id, $db);
            
            // Validate slug uniqueness
            $existing = $db->fetch("SELECT id FROM cms_services WHERE slug = ? AND id != ?", [$slug, $id]);
            if ($existing) {
                $slug = generateSlug($title, $id, $db);
            }
            
            $sql = "UPDATE cms_services SET 
                    category_id = ?,
                    subcategory_id = ?,
                    title = ?,
                    slug = ?,
                    subtitle = ?,
                    featured_image = ?,
                    content = ?,
                    is_active = ?,
                    meta_title = ?,
                    meta_description = ?,
                    meta_keywords = ?,
                    og_title = ?,
                    og_description = ?,
                    og_image = ?,
                    twitter_card = ?,
                    twitter_title = ?,
                    twitter_description = ?,
                    canonical_url = ?,
                    robots_index = ?,
                    robots_follow = ?
                    WHERE id = ?";
            
            $db->execute($sql, [
                !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null,
                !empty($_POST['subcategory_id']) ? (int)$_POST['subcategory_id'] : null,
                $title,
                $slug,
                $_POST['subtitle'] ?? '',
                $_POST['featured_image'] ?? '',
                $_POST['content'] ?? '',
                isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1,
                $_POST['meta_title'] ?? null,
                $_POST['meta_description'] ?? null,
                $_POST['meta_keywords'] ?? null,
                $_POST['og_title'] ?? null,
                $_POST['og_description'] ?? null,
                $_POST['og_image'] ?? null,
                $_POST['twitter_card'] ?? 'summary_large_image',
                $_POST['twitter_title'] ?? null,
                $_POST['twitter_description'] ?? null,
                $_POST['canonical_url'] ?? null,
                isset($_POST['robots_index']) ? (int)$_POST['robots_index'] : 1,
                isset($_POST['robots_follow']) ? (int)$_POST['robots_follow'] : 1,
                $id
            ]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'update_service', 'Updated service ID: ' . $id);
            
            echo json_encode(['success' => true, 'message' => 'Service updated successfully', 'slug' => $slug]);
            break;
            
        case 'delete':
            // Delete service
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $id = $_POST['id'] ?? 0;
            if (!$id) {
                throw new Exception('Service ID is required');
            }
            
            $sql = "DELETE FROM cms_services WHERE id = ?";
            $db->execute($sql, [$id]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'delete_service', 'Deleted service ID: ' . $id);
            
            echo json_encode(['success' => true, 'message' => 'Service deleted successfully']);
            break;
            
        case 'reorder':
            // Reorder services
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $orders = $_POST['orders'] ?? [];
            if (empty($orders)) {
                throw new Exception('No order data provided');
            }
            
            $db->beginTransaction();
            
            foreach ($orders as $id => $order) {
                $sql = "UPDATE cms_services SET view_order = ? WHERE id = ?";
                $db->execute($sql, [(int)$order, (int)$id]);
            }
            
            $db->commit();
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'reorder_services', 'Reordered services');
            
            echo json_encode(['success' => true, 'message' => 'Services reordered successfully']);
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
