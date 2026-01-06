<?php
/**
 * Xeluxe Admin CMS - SEO Pages API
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
            // Get all SEO pages
            $sql = "SELECT * FROM cms_seo_pages ORDER BY page_name ASC";
            $pages = $db->fetchAll($sql);
            
            ob_clean();
            echo json_encode(['success' => true, 'pages' => $pages]);
            break;
            
        case 'get':
            // Get single SEO page
            $id = $_GET['id'] ?? 0;
            
            if (!$id) {
                throw new Exception('Page ID is required');
            }
            
            $page = $db->fetch("SELECT * FROM cms_seo_pages WHERE id = ?", [$id]);
            
            if (!$page) {
                throw new Exception('Page not found');
            }
            
            ob_clean();
            echo json_encode(['success' => true, 'page' => $page]);
            break;
            
        case 'update':
            // Update SEO page
            $id = $_POST['id'] ?? 0;
            
            if (!$id) {
                throw new Exception('Page ID is required');
            }
            
            // Check if page exists
            $existingPage = $db->fetch("SELECT page_identifier, page_name FROM cms_seo_pages WHERE id = ?", [$id]);
            if (!$existingPage) {
                throw new Exception('Page not found');
            }
            
            $sql = "UPDATE cms_seo_pages SET
                        meta_title = ?,
                        meta_description = ?,
                        meta_keywords = ?,
                        canonical_url = ?,
                        robots_index = ?,
                        robots_follow = ?,
                        og_title = ?,
                        og_description = ?,
                        og_image = ?,
                        og_type = ?,
                        twitter_card = ?,
                        twitter_title = ?,
                        twitter_description = ?,
                        twitter_image = ?,
                        schema_type = ?,
                        schema_data = ?,
                        hreflang_tags = ?,
                        custom_head_tags = ?
                    WHERE id = ?";
            
            $params = [
                $_POST['meta_title'] ?? null,
                $_POST['meta_description'] ?? null,
                $_POST['meta_keywords'] ?? null,
                $_POST['canonical_url'] ?? null,
                isset($_POST['robots_index']) ? 1 : 0,
                isset($_POST['robots_follow']) ? 1 : 0,
                $_POST['og_title'] ?? null,
                $_POST['og_description'] ?? null,
                $_POST['og_image'] ?? null,
                $_POST['og_type'] ?? 'website',
                $_POST['twitter_card'] ?? 'summary_large_image',
                $_POST['twitter_title'] ?? null,
                $_POST['twitter_description'] ?? null,
                $_POST['twitter_image'] ?? null,
                $_POST['schema_type'] ?? 'WebPage',
                $_POST['schema_data'] ?? null,
                $_POST['hreflang_tags'] ?? null,
                $_POST['custom_head_tags'] ?? null,
                $id
            ];
            
            $db->execute($sql, $params);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'update_seo_page', "Updated SEO for page: {$existingPage['page_name']}");
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'SEO data updated successfully']);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

ob_end_flush();
