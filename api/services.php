<?php
/**
 * Xeluxe Admin CMS - Services API (Restructured)
 * PHP Version: 8.1+
 * Structure: Category -> Services (no sub-category)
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
require_once '../includes/SEOManager.php';

// Set headers for JSON response
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Start session and require authentication
$auth->startSession();
$auth->requireAuth();

// Get database instance
$db = Database::getInstance();
$dbConnection = $db->getConnection();

// Initialize SEO Manager
$seoManager = new SEOManager($dbConnection);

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
            // Get all services with category names
            $categoryId = isset($_GET['category_id']) ? intval($_GET['category_id']) : 0;
            
            $sql = "SELECT s.*, c.category_name 
                    FROM cms_services s 
                    LEFT JOIN cms_service_categories c ON s.category_id = c.id 
                    WHERE 1=1";
            
            if ($categoryId > 0) {
                $sql .= " AND s.category_id = " . $categoryId;
            }
            
            $sql .= " ORDER BY s.display_order ASC, s.id ASC";
            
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
            $categoryId = $_POST['category_id'] ?? 0;
            
            if (empty($title)) {
                throw new Exception('Title is required');
            }
            if (empty($categoryId)) {
                throw new Exception('Category is required');
            }
            
            // Generate slug if not provided or empty
            $slug = !empty($_POST['slug']) ? $_POST['slug'] : generateSlug($title, null, $db);
            
            // Validate slug uniqueness
            $existing = $db->fetch("SELECT id FROM cms_services WHERE slug = ?", [$slug]);
            if ($existing) {
                $slug = generateSlug($title, null, $db);
            }
            
            // Get display_order from POST or auto-assign
            $displayOrder = $_POST['display_order'] ?? null;
            if ($displayOrder === null || $displayOrder === '') {
                $maxOrder = $db->fetch("SELECT MAX(display_order) as max_order FROM cms_services WHERE category_id = ?", [$categoryId]);
                $displayOrder = ($maxOrder['max_order'] ?? 0) + 1;
            }
            
            $sql = "INSERT INTO cms_services (
                        category_id, title, slug, short_description, featured_image, content, 
                        display_order, is_active
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            
            $db->execute($sql, [
                (int)$categoryId,
                $title,
                $slug,
                $_POST['short_description'] ?? '',
                $_POST['featured_image'] ?? '',
                $_POST['content'] ?? '',
                (int)$displayOrder,
                isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1
            ]);
            
            $newId = $db->lastInsertId();
            
            // Auto-create SEO entry
            $seoManager->createDefaultSEO(
                'service',
                $slug,
                $title,
                $_POST['short_description'] ?? '',
                $_POST['featured_image'] ?? ''
            );
            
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
            $title = $_POST['title'] ?? '';
            $categoryId = $_POST['category_id'] ?? 0;
            
            if (!$id) {
                throw new Exception('Service ID is required');
            }
            if (empty($title)) {
                throw new Exception('Title is required');
            }
            if (empty($categoryId)) {
                throw new Exception('Category is required');
            }
            
            // Get old slug for SEO update
            $oldService = $db->fetch("SELECT slug FROM cms_services WHERE id = ?", [$id]);
            $oldSlug = $oldService['slug'] ?? '';
            
            // Generate or validate slug
            $slug = !empty($_POST['slug']) ? $_POST['slug'] : generateSlug($title, $id, $db);
            
            // Validate slug uniqueness
            $existing = $db->fetch("SELECT id FROM cms_services WHERE slug = ? AND id != ?", [$slug, $id]);
            if ($existing) {
                $slug = generateSlug($title, $id, $db);
            }
            
            $sql = "UPDATE cms_services SET 
                    category_id = ?,
                    title = ?,
                    slug = ?,
                    short_description = ?,
                    featured_image = ?,
                    content = ?,
                    display_order = ?,
                    is_active = ?
                    WHERE id = ?";
            
            $db->execute($sql, [
                (int)$categoryId,
                $title,
                $slug,
                $_POST['short_description'] ?? '',
                $_POST['featured_image'] ?? '',
                $_POST['content'] ?? '',
                isset($_POST['display_order']) ? (int)$_POST['display_order'] : 0,
                isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1,
                $id
            ]);
            
            // Update SEO entry if slug changed
            if ($oldSlug !== $slug) {
                $seoManager->updatePageIdentifier('service/' . $oldSlug, 'service/' . $slug);
            }
            
            // Update SEO with new title/description
            $seoManager->upsertSEO('service/' . $slug, [
                'page_name' => $title,
                'meta_title' => $title,
                'meta_description' => $_POST['short_description'] ?? '',
                'robots_index' => 1,
                'robots_follow' => 1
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
            
            // Get service info for logging and SEO deletion
            $service = $db->fetch("SELECT title, slug FROM cms_services WHERE id = ?", [$id]);
            
            $sql = "DELETE FROM cms_services WHERE id = ?";
            $db->execute($sql, [$id]);
            
            // Delete SEO entry
            if ($service && !empty($service['slug'])) {
                $seoManager->deleteSEO('service/' . $service['slug']);
            }
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'delete_service', 'Deleted service: ' . ($service['title'] ?? 'ID ' . $id));
            
            echo json_encode(['success' => true, 'message' => 'Service deleted successfully']);
            break;
            
        case 'reorder':
            // Update display order
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $orders = json_decode(file_get_contents('php://input'), true);
            
            if (!is_array($orders)) {
                throw new Exception('Invalid order data');
            }
            
            foreach ($orders as $item) {
                $id = $item['id'] ?? 0;
                $order = $item['order'] ?? 0;
                
                if ($id > 0) {
                    $db->execute("UPDATE cms_services SET display_order = ? WHERE id = ?", [$order, $id]);
                }
            }
            
            echo json_encode(['success' => true, 'message' => 'Services reordered successfully']);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

// Flush output buffer
ob_end_flush();
