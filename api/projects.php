<?php
/**
 * Xeluxe Admin CMS - Projects API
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
function generateSlug($title, $id = null, $db) {
    $slug = strtolower(trim($title));
    $slug = preg_replace('/[^a-z0-9-]+/', '-', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    $slug = trim($slug, '-');
    
    // Check if slug exists
    $sql = $id ? "SELECT COUNT(*) as count FROM cms_projects WHERE slug = ? AND id != ?" : "SELECT COUNT(*) as count FROM cms_projects WHERE slug = ?";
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
            // Get all projects with category names
            $categoryId = isset($_GET['category_id']) ? intval($_GET['category_id']) : 0;
            
            $sql = "SELECT p.*, c.category_name 
                    FROM cms_projects p 
                    LEFT JOIN cms_project_categories c ON p.category_id = c.id 
                    WHERE 1=1";
            
            if ($categoryId > 0) {
                $sql .= " AND p.category_id = " . $categoryId;
            }
            
            $sql .= " ORDER BY p.view_order ASC, p.id DESC";
            
            $projects = $db->fetchAll($sql);
            
            echo json_encode(['success' => true, 'projects' => $projects]);
            break;
            
        case 'get':
            // Get single project
            $id = $_GET['id'] ?? 0;
            if (!$id) {
                throw new Exception('Project ID is required');
            }
            
            $sql = "SELECT * FROM cms_projects WHERE id = ?";
            $project = $db->fetch($sql, [$id]);
            
            if (!$project) {
                throw new Exception('Project not found');
            }
            
            echo json_encode(['success' => true, 'project' => $project]);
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
            // Create new project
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
            $existing = $db->fetch("SELECT id FROM cms_projects WHERE slug = ?", [$slug]);
            if ($existing) {
                $slug = generateSlug($title, null, $db);
            }
            
            // Get view_order from POST or auto-assign
            $viewOrder = $_POST['view_order'] ?? null;
            if ($viewOrder === null || $viewOrder === '') {
                $maxOrder = $db->fetch("SELECT MAX(view_order) as max_order FROM cms_projects");
                $viewOrder = ($maxOrder['max_order'] ?? 0) + 1;
            }
            
            // Convert datetime-local format to MySQL format
            $publishedAt = !empty($_POST['published_at']) ? date('Y-m-d H:i:s', strtotime($_POST['published_at'])) : null;
            $unpublishedAt = !empty($_POST['unpublished_at']) ? date('Y-m-d H:i:s', strtotime($_POST['unpublished_at'])) : null;
            
            $sql = "INSERT INTO cms_projects (
                        category_id, title, slug, short_description, location, featured_image, content, 
                        gallery_images, view_order, is_featured, is_active
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $db->execute($sql, [
                $_POST['category_id'] ?? null,
                $title,
                $slug,
                $_POST['short_description'] ?? '',
                $_POST['location'] ?? null,
                $_POST['featured_image'] ?? '',
                $_POST['content'] ?? '',
                $_POST['gallery_images'] ?? '',
                (int)$viewOrder,
                isset($_POST['is_featured']) ? (int)$_POST['is_featured'] : 0,
                isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1
            ]);
            
            $newId = $db->lastInsertId();
            
            // Auto-create SEO entry
            $seoManager = new SEOManager($db->getConnection());
            $seoManager->createDefaultSEO(
                'project',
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
            $logActivity->invoke($auth, $user['id'], 'create_project', 'Created project: ' . $title);
            
            echo json_encode(['success' => true, 'message' => 'Project created successfully', 'id' => $newId, 'slug' => $slug]);
            break;
            
        case 'update':
            // Update existing project
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $id = $_POST['id'] ?? 0;
            $title = $_POST['title'] ?? '';
            
            if (!$id) {
                throw new Exception('Project ID is required');
            }
            if (empty($title)) {
                throw new Exception('Title is required');
            }
            
            // Generate or validate slug
            $slug = !empty($_POST['slug']) ? $_POST['slug'] : generateSlug($title, $id, $db);
            
            // Get old slug for SEO update
            $oldProject = $db->fetch("SELECT slug FROM cms_projects WHERE id = ?", [$id]);
            $oldSlug = $oldProject['slug'] ?? '';
            
            // Validate slug uniqueness
            $existing = $db->fetch("SELECT id FROM cms_projects WHERE slug = ? AND id != ?", [$slug, $id]);
            if ($existing) {
                $slug = generateSlug($title, $id, $db);
            }
            
            $sql = "UPDATE cms_projects SET
                        category_id = ?, title = ?, slug = ?, short_description = ?, location = ?, featured_image = ?, content = ?,
                        gallery_images = ?, view_order = ?, is_featured = ?, is_active = ?
                    WHERE id = ?";
            
            $db->execute($sql, [
                $_POST['category_id'] ?? null,
                $title,
                $slug,
                $_POST['short_description'] ?? '',
                $_POST['location'] ?? null,
                $_POST['featured_image'] ?? '',
                $_POST['content'] ?? '',
                $_POST['gallery_images'] ?? '',
                (int)($_POST['view_order'] ?? 0),
                isset($_POST['is_featured']) ? (int)$_POST['is_featured'] : 0,
                isset($_POST['is_active']) ? (int)$_POST['is_active'] : 0,
                (int)$id
            ]);
            
            // Update SEO entry
            $seoManager = new SEOManager($db->getConnection());
            
            // If slug changed, update page_identifier
            if ($oldSlug !== $slug) {
                $seoManager->updatePageIdentifier('project/' . $oldSlug, 'project/' . $slug);
            }
            
            // Update basic SEO data from content fields (only updates provided fields)
            $seoManager->upsertSEO('project/' . $slug, [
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
            $logActivity->invoke($auth, $user['id'], 'update_project', 'Updated project: ' . $title);
            
            echo json_encode(['success' => true, 'message' => 'Project updated successfully', 'slug' => $slug]);
            break;
            
        case 'delete':
            // Delete project
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $id = $_POST['id'] ?? 0;
            if (!$id) {
                throw new Exception('Project ID is required');
            }
            
            // Get project data for logging and SEO cleanup
            $project = $db->fetch("SELECT title, slug FROM cms_projects WHERE id = ?", [$id]);
            
            $sql = "DELETE FROM cms_projects WHERE id = ?";
            $db->execute($sql, [$id]);
            
            // Delete SEO entry
            if ($project && !empty($project['slug'])) {
                $seoManager = new SEOManager($db->getConnection());
                $seoManager->deleteSEO('project/' . $project['slug']);
            }
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'delete_project', 'Deleted project: ' . ($project['title'] ?? 'ID ' . $id));
            
            echo json_encode(['success' => true, 'message' => 'Project deleted successfully']);
            break;
            
        case 'toggle_featured':
            // Toggle featured status
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $id = $_POST['id'] ?? 0;
            $isFeatured = isset($_POST['is_featured']) ? (int)$_POST['is_featured'] : 0;
            
            if (!$id) {
                throw new Exception('Project ID is required');
            }
            
            $sql = "UPDATE cms_projects SET is_featured = ? WHERE id = ?";
            $db->execute($sql, [$isFeatured, $id]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'update_project', 'Toggled featured status for project ID: ' . $id);
            
            echo json_encode(['success' => true, 'message' => 'Featured status updated successfully']);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

// Clean output buffer
ob_end_flush();
