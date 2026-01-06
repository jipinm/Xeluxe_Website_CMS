<?php
/**
 * Centralized SEO Management API
 * Handles all SEO CRUD operations for cms_seo_pages
 */

define('XELUXE_CMS_ACCESS', true);

require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/SEOManager.php';

$auth->startSession();
$auth->requireAuth();

header('Content-Type: application/json');

$db = Database::getInstance()->getConnection();
$seoManager = new SEOManager($db);

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'list':
            // List all SEO entries with optional filtering
            $type = $_GET['type'] ?? null; // service, project, blog-details, career-details, static, or null for all
            $search = isset($_GET['search']) ? trim($_GET['search']) : '';
            
            $entries = $seoManager->listSEO($type);
            
            // Apply search filter if provided
            if (!empty($search)) {
                $entries = array_filter($entries, function($entry) use ($search) {
                    $searchLower = strtolower($search);
                    return strpos(strtolower($entry['page_identifier']), $searchLower) !== false ||
                           strpos(strtolower($entry['page_name']), $searchLower) !== false ||
                           strpos(strtolower($entry['meta_title'] ?? ''), $searchLower) !== false;
                });
                $entries = array_values($entries); // Re-index array
            }
            
            echo json_encode([
                'success' => true,
                'entries' => $entries,
                'count' => count($entries)
            ]);
            break;
            
        case 'get':
            // Get single SEO entry
            $pageIdentifier = $_GET['page_identifier'] ?? '';
            
            if (empty($pageIdentifier)) {
                echo json_encode(['success' => false, 'message' => 'Page identifier is required']);
                exit;
            }
            
            $entry = $seoManager->getSEO($pageIdentifier);
            
            if ($entry) {
                echo json_encode([
                    'success' => true,
                    'entry' => $entry
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'SEO entry not found']);
            }
            break;
            
        case 'update':
            // Update SEO entry
            $pageIdentifier = $_POST['page_identifier'] ?? '';
            
            if (empty($pageIdentifier)) {
                echo json_encode(['success' => false, 'message' => 'Page identifier is required']);
                exit;
            }
            
            $seoData = [
                'page_name' => $_POST['page_name'] ?? '',
                'meta_title' => $_POST['meta_title'] ?? null,
                'meta_description' => $_POST['meta_description'] ?? null,
                'meta_keywords' => $_POST['meta_keywords'] ?? null,
                'canonical_url' => $_POST['canonical_url'] ?? null,
                'robots_index' => isset($_POST['robots_index']) ? 1 : 0,
                'robots_follow' => isset($_POST['robots_follow']) ? 1 : 0,
                'og_title' => $_POST['og_title'] ?? null,
                'og_description' => $_POST['og_description'] ?? null,
                'og_image' => $_POST['og_image'] ?? null,
                'og_type' => $_POST['og_type'] ?? 'website',
                'twitter_card' => $_POST['twitter_card'] ?? 'summary_large_image',
                'twitter_title' => $_POST['twitter_title'] ?? null,
                'twitter_description' => $_POST['twitter_description'] ?? null,
                'schema_type' => $_POST['schema_type'] ?? 'WebPage'
            ];
            
            if ($seoManager->upsertSEO($pageIdentifier, $seoData)) {
                echo json_encode([
                    'success' => true,
                    'message' => 'SEO data updated successfully'
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update SEO data']);
            }
            break;
            
        case 'delete':
            // Delete SEO entry (only for dynamic pages, not static)
            $pageIdentifier = $_POST['page_identifier'] ?? '';
            
            if (empty($pageIdentifier)) {
                echo json_encode(['success' => false, 'message' => 'Page identifier is required']);
                exit;
            }
            
            // Prevent deletion of static pages
            $staticPages = ['home', 'services', 'sectors', 'blog', 'careers', 'contact-us', 'about-us'];
            if (in_array($pageIdentifier, $staticPages)) {
                echo json_encode(['success' => false, 'message' => 'Cannot delete static page SEO entries']);
                exit;
            }
            
            if ($seoManager->deleteSEO($pageIdentifier)) {
                echo json_encode([
                    'success' => true,
                    'message' => 'SEO entry deleted successfully'
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to delete SEO entry']);
            }
            break;
            
        case 'stats':
            // Get SEO statistics
            $query = "
                SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN page_identifier NOT LIKE '%/%' THEN 1 ELSE 0 END) as static_pages,
                    SUM(CASE WHEN page_identifier LIKE 'service/%' THEN 1 ELSE 0 END) as services,
                    SUM(CASE WHEN page_identifier LIKE 'project/%' THEN 1 ELSE 0 END) as projects,
                    SUM(CASE WHEN page_identifier LIKE 'blog-details/%' THEN 1 ELSE 0 END) as blog_posts,
                    SUM(CASE WHEN page_identifier LIKE 'career-details/%' THEN 1 ELSE 0 END) as careers
                FROM cms_seo_pages
            ";
            
            $stmt = $db->prepare($query);
            $stmt->execute();
            $stats = $stmt->fetch(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'stats' => $stats
            ]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ]);
    error_log("SEO Manager API Error: " . $e->getMessage());
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred'
    ]);
    error_log("SEO Manager API Error: " . $e->getMessage());
}
