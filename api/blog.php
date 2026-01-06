<?php
/**
 * Xeluxe Admin CMS - Blog Posts API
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

// Helper function to generate slug
function generateSlug($title, $db, $excludeId = null) {
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    $originalSlug = $slug;
    $counter = 1;
    
    while (true) {
        $sql = "SELECT id FROM cms_blog_posts WHERE slug = ?";
        $params = [$slug];
        
        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        
        $existing = $db->fetch($sql, $params);
        
        if (!$existing) {
            break;
        }
        
        $slug = $originalSlug . '-' . $counter;
        $counter++;
    }
    
    return $slug;
}

try {
    switch ($action) {
        case 'list':
            // Get all blog posts ordered by view_order
            $sql = "SELECT 
                        bp.*,
                        pc.category_name as sector_name,
                        pc.slug as sector_slug,
                        sc.category_name as service_name,
                        sc.slug as service_slug
                    FROM cms_blog_posts bp
                    LEFT JOIN cms_project_categories pc ON bp.sector_id = pc.id
                    LEFT JOIN cms_service_categories sc ON bp.service_id = sc.id
                    ORDER BY bp.view_order ASC, bp.created_at DESC";
            $posts = $db->fetchAll($sql);
            
            ob_clean();
            echo json_encode(['success' => true, 'posts' => $posts]);
            break;
            
        case 'get':
            // Get single blog post
            $id = $_GET['id'] ?? 0;
            if (!$id) {
                throw new Exception('Blog post ID is required');
            }
            
            $sql = "SELECT * FROM cms_blog_posts WHERE id = ?";
            $post = $db->fetch($sql, [$id]);
            
            if (!$post) {
                throw new Exception('Blog post not found');
            }
            
            ob_clean();
            echo json_encode(['success' => true, 'post' => $post]);
            break;
            
        case 'create':
            // Create new blog post
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $title = $_POST['title'] ?? '';
            if (empty($title)) {
                throw new Exception('Title is required');
            }
            
            // Generate slug if not provided
            $slug = !empty($_POST['slug']) ? $_POST['slug'] : generateSlug($title, $db);
            $slug = generateSlug($slug, $db); // Ensure uniqueness
            
            // Get view_order from POST or auto-assign
            $viewOrder = $_POST['view_order'] ?? null;
            if ($viewOrder === null || $viewOrder === '') {
                $maxOrder = $db->fetch("SELECT MAX(view_order) as max_order FROM cms_blog_posts");
                $viewOrder = ($maxOrder['max_order'] ?? 0) + 1;
            }
            
            $sql = "INSERT INTO cms_blog_posts (
                        sector_id, service_id, blog_type, title, slug, 
                        short_description, featured_image, content, 
                        is_active, view_order
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $db->execute($sql, [
                $_POST['sector_id'] ? (int)$_POST['sector_id'] : null,
                $_POST['service_id'] ? (int)$_POST['service_id'] : null,
                $_POST['blog_type'] ?? 'Article',
                $title,
                $slug,
                $_POST['short_description'] ?? '',
                $_POST['featured_image'] ?? '',
                $_POST['content'] ?? '',
                isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1,
                (int)$viewOrder
            ]);
            
            $newId = $db->lastInsertId();
            
            // Auto-create SEO entry (use short_description as excerpt for blog)
            $seoManager = new SEOManager($db->getConnection());
            $seoManager->createDefaultSEO(
                'blog-details',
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
            $logActivity->invoke($auth, $user['id'], 'create_blog_post', 'Created blog post: ' . $title);
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Blog post created successfully', 'id' => $newId]);
            break;
            
        case 'update':
            // Update existing blog post
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $id = $_POST['id'] ?? 0;
            $title = $_POST['title'] ?? '';
            
            if (!$id) {
                throw new Exception('Blog post ID is required');
            }
            if (empty($title)) {
                throw new Exception('Title is required');
            }
            
            // Get old slug for SEO update
            $oldPost = $db->fetch("SELECT slug FROM cms_blog_posts WHERE id = ?", [$id]);
            $oldSlug = $oldPost['slug'] ?? '';
            
            // Generate slug if not provided
            $slug = !empty($_POST['slug']) ? $_POST['slug'] : generateSlug($title, $db, $id);
            $slug = generateSlug($slug, $db, $id); // Ensure uniqueness
            
            $sql = "UPDATE cms_blog_posts SET
                        sector_id = ?, 
                        service_id = ?, 
                        blog_type = ?, 
                        title = ?, 
                        slug = ?, 
                        short_description = ?, 
                        featured_image = ?, 
                        content = ?, 
                        is_active = ?, 
                        view_order = ?
                    WHERE id = ?";
            
            $db->execute($sql, [
                $_POST['sector_id'] ? (int)$_POST['sector_id'] : null,
                $_POST['service_id'] ? (int)$_POST['service_id'] : null,
                $_POST['blog_type'] ?? 'Article',
                $title,
                $slug,
                $_POST['short_description'] ?? '',
                $_POST['featured_image'] ?? '',
                $_POST['content'] ?? '',
                isset($_POST['is_active']) ? (int)$_POST['is_active'] : 0,
                (int)($_POST['view_order'] ?? 0),
                (int)$id
            ]);
            
            // Update SEO entry
            $seoManager = new SEOManager($db->getConnection());
            
            // If slug changed, update page_identifier
            if ($oldSlug !== $slug) {
                $seoManager->updatePageIdentifier('blog-details/' . $oldSlug, 'blog-details/' . $slug);
            }
            
            // Update basic SEO data from content fields (only updates provided fields)
            $seoManager->upsertSEO('blog-details/' . $slug, [
                'page_name' => $title,
                'meta_title' => $title,
                'meta_description' => $_POST['short_description'] ?? '',
                'og_title' => $title,
                'og_description' => $_POST['short_description'] ?? '',
                'og_image' => $_POST['featured_image'] ?? ''
            ]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'update_blog_post', 'Updated blog post: ' . $title);
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Blog post updated successfully']);
            break;
            
        case 'delete':
            // Delete blog post
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $id = $_POST['id'] ?? 0;
            if (!$id) {
                throw new Exception('Blog post ID is required');
            }
            
            // Get post data for logging and SEO cleanup
            $post = $db->fetch("SELECT title, slug FROM cms_blog_posts WHERE id = ?", [$id]);
            
            $sql = "DELETE FROM cms_blog_posts WHERE id = ?";
            $db->execute($sql, [$id]);
            
            // Delete SEO entry
            if ($post && !empty($post['slug'])) {
                $seoManager = new SEOManager($db->getConnection());
                $seoManager->deleteSEO('blog-details/' . $post['slug']);
            }
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'delete_blog_post', 'Deleted blog post: ' . ($post['title'] ?? 'ID ' . $id));
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Blog post deleted successfully']);
            break;
            
        case 'get_sectors':
            // Get all sectors for dropdown
            $sql = "SELECT id, category_name FROM cms_project_categories ORDER BY view_order ASC";
            $sectors = $db->fetchAll($sql);
            
            ob_clean();
            echo json_encode(['success' => true, 'sectors' => $sectors]);
            break;
            
        case 'get_services':
            // Get all services for dropdown
            $sql = "SELECT id, category_name FROM cms_service_categories ORDER BY category_name ASC";
            $services = $db->fetchAll($sql);
            
            ob_clean();
            echo json_encode(['success' => true, 'services' => $services]);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    ob_clean();
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

ob_end_flush();
