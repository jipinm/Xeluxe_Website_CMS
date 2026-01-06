<?php
/**
 * Xeluxe Admin CMS - Project Categories API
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
require_once '../includes/SEOManager.php';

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
            $sql = "SELECT * FROM cms_project_categories ORDER BY view_order ASC, id ASC";
            $categories = $db->fetchAll($sql);
            
            echo json_encode(['success' => true, 'categories' => $categories]);
            break;
            
        case 'get':
            // Get single category
            $id = $_GET['id'] ?? 0;
            if (!$id) {
                throw new Exception('Category ID is required');
            }
            
            $sql = "SELECT * FROM cms_project_categories WHERE id = ?";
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
                $maxOrder = $db->fetch("SELECT MAX(view_order) as max_order FROM cms_project_categories");
                $viewOrder = ($maxOrder['max_order'] ?? 0) + 1;
            }
            
            // Generate slug if not provided
            $slug = $_POST['slug'] ?? '';
            if (empty($slug)) {
                $slug = generateSlug($_POST['category_name'] ?? '');
            }
            
            $sql = "INSERT INTO cms_project_categories (category_name, slug, short_description, description, featured_image, view_order, is_active) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            
            $db->execute($sql, [
                $_POST['category_name'] ?? '',
                $slug,
                $_POST['short_description'] ?? '',
                $_POST['description'] ?? '',
                $_POST['featured_image'] ?? '',
                (int)$viewOrder,
                isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1
            ]);
            
            $newId = $db->lastInsertId();
            
            // Auto-create SEO entry
            $seoManager = new SEOManager($db->getConnection());
            $seoManager->createDefaultSEO(
                'sector',
                $slug,
                $_POST['category_name'] ?? '',
                $_POST['short_description'] ?? '',
                $_POST['featured_image'] ?? ''
            );
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'create_project_category', 'Created project category: ' . $_POST['category_name']);
            
            echo json_encode(['success' => true, 'message' => 'Category created successfully', 'id' => $newId]);
            break;
            
        case 'update':
            // Update existing category
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $id = $_POST['id'] ?? 0;
            $categoryName = $_POST['category_name'] ?? '';
            
            if (!$id) {
                throw new Exception('Category ID is required');
            }
            if (empty($categoryName)) {
                throw new Exception('Category name is required');
            }
            
            // Generate or validate slug
            $slug = !empty($_POST['slug']) ? $_POST['slug'] : generateSlug($categoryName);
            
            // Get old slug for SEO update
            $oldCategory = $db->fetch("SELECT slug FROM cms_project_categories WHERE id = ?", [$id]);
            $oldSlug = $oldCategory['slug'] ?? '';
            
            // Validate slug uniqueness
            $existing = $db->fetch("SELECT id FROM cms_project_categories WHERE slug = ? AND id != ?", [$slug, $id]);
            if ($existing) {
                $slug = generateSlug($categoryName);
            }
            
            $sql = "UPDATE cms_project_categories 
                    SET category_name = ?, slug = ?, short_description = ?, description = ?, featured_image = ?, view_order = ?, is_active = ?
                    WHERE id = ?";
            
            $db->execute($sql, [
                $categoryName,
                $slug,
                $_POST['short_description'] ?? '',
                $_POST['description'] ?? '',
                $_POST['featured_image'] ?? '',
                (int)($_POST['view_order'] ?? 0),
                isset($_POST['is_active']) ? (int)$_POST['is_active'] : 0,
                (int)$id
            ]);
            
            // Update SEO entry
            $seoManager = new SEOManager($db->getConnection());
            
            // If slug changed, update page_identifier
            if ($oldSlug !== $slug) {
                $seoManager->updatePageIdentifier('sector/' . $oldSlug, 'sector/' . $slug);
            }
            
            // Update basic SEO data from content fields (only updates provided fields)
            $seoManager->upsertSEO('sector/' . $slug, [
                'page_name' => $categoryName,
                'meta_title' => $categoryName,
                'meta_description' => $_POST['short_description'] ?? '',
                'og_title' => $categoryName,
                'og_description' => $_POST['short_description'] ?? '',
                'og_image' => $_POST['featured_image'] ?? ''
            ]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'update_project_category', 'Updated project category: ' . $categoryName);
            
            echo json_encode(['success' => true, 'message' => 'Category updated successfully', 'slug' => $slug]);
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
            
            // Check if category has projects
            $checkSql = "SELECT COUNT(*) as count FROM cms_projects WHERE category_id = ?";
            $result = $db->fetch($checkSql, [$id]);
            
            if ($result['count'] > 0) {
                throw new Exception('Cannot delete category. It has ' . $result['count'] . ' project(s) assigned.');
            }
            
            $sql = "DELETE FROM cms_project_categories WHERE id = ?";
            $db->execute($sql, [$id]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'delete_project_category', 'Deleted project category ID: ' . $id);
            
            echo json_encode(['success' => true, 'message' => 'Category deleted successfully']);
            break;
            
        case 'toggle_featured':
            // Toggle featured status
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $id = $_POST['id'] ?? 0;
            $isFeatured = isset($_POST['is_featured']) ? (int)$_POST['is_featured'] : 0;
            
            if (!$id) {
                throw new Exception('Category ID is required');
            }
            
            $sql = "UPDATE cms_project_categories SET is_featured = ? WHERE id = ?";
            $db->execute($sql, [$isFeatured, $id]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'update_project_category', 'Toggled featured status for category ID: ' . $id);
            
            echo json_encode(['success' => true, 'message' => 'Featured status updated successfully']);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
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

// Clean output buffer
ob_end_flush();
