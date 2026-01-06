<?php
/**
 * Xeluxe Admin CMS - SEO Settings API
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
        case 'get':
            // Get SEO settings for a page
            $pageId = $_GET['page_id'] ?? 'about-us';
            
            $sql = "SELECT * FROM cms_page_seo WHERE page_identifier = ?";
            $seo = $db->fetch($sql, [$pageId]);
            
            if (!$seo) {
                // Return default values if not found
                $seo = [
                    'page_identifier' => $pageId,
                    'seo_title' => '',
                    'meta_description' => '',
                    'meta_robots' => 'index,follow',
                    'canonical_url' => '',
                    'og_title' => '',
                    'og_description' => '',
                    'og_image' => '',
                    'twitter_card' => 'summary_large_image',
                    'twitter_title' => '',
                    'twitter_description' => '',
                    'twitter_image' => '',
                    'json_ld' => '',
                    'schema_type' => 'WebPage',
                    'hreflang_entries' => '',
                    'redirect_to' => '',
                    'redirect_type' => '',
                    'noindex_on_staging' => 1,
                    'published_at' => null,
                    'unpublished_at' => null,
                    'sitemap_priority' => 0.5,
                    'sitemap_changefreq' => 'monthly',
                    'meta_canonical_params' => ''
                ];
            }
            
            echo json_encode(['success' => true, 'seo' => $seo]);
            break;
            
        case 'save':
            // Save SEO settings
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $pageId = $_POST['page_identifier'] ?? 'about-us';
            
            // Check if SEO record exists
            $existing = $db->fetch("SELECT id FROM cms_page_seo WHERE page_identifier = ?", [$pageId]);
            
            if ($existing) {
                // Update existing record
                $sql = "UPDATE cms_page_seo SET
                        seo_title = ?,
                        meta_description = ?,
                        meta_robots = ?,
                        canonical_url = ?,
                        og_title = ?,
                        og_description = ?,
                        og_image = ?,
                        twitter_card = ?,
                        twitter_title = ?,
                        twitter_description = ?,
                        twitter_image = ?,
                        json_ld = ?,
                        schema_type = ?,
                        hreflang_entries = ?,
                        redirect_to = ?,
                        redirect_type = ?,
                        noindex_on_staging = ?,
                        published_at = ?,
                        unpublished_at = ?,
                        sitemap_priority = ?,
                        sitemap_changefreq = ?,
                        meta_canonical_params = ?
                        WHERE page_identifier = ?";
                
                $db->execute($sql, [
                    $_POST['seo_title'] ?? '',
                    $_POST['meta_description'] ?? '',
                    $_POST['meta_robots'] ?? 'index,follow',
                    $_POST['canonical_url'] ?? '',
                    $_POST['og_title'] ?? '',
                    $_POST['og_description'] ?? '',
                    $_POST['og_image'] ?? '',
                    $_POST['twitter_card'] ?? 'summary_large_image',
                    $_POST['twitter_title'] ?? '',
                    $_POST['twitter_description'] ?? '',
                    $_POST['twitter_image'] ?? '',
                    $_POST['json_ld'] ?? '',
                    $_POST['schema_type'] ?? 'WebPage',
                    $_POST['hreflang_entries'] ?? '',
                    $_POST['redirect_to'] ?? '',
                    $_POST['redirect_type'] ?? '',
                    isset($_POST['noindex_on_staging']) ? (int)$_POST['noindex_on_staging'] : 1,
                    $_POST['published_at'] ?: null,
                    $_POST['unpublished_at'] ?: null,
                    $_POST['sitemap_priority'] ?? 0.5,
                    $_POST['sitemap_changefreq'] ?? 'monthly',
                    $_POST['meta_canonical_params'] ?? '',
                    $pageId
                ]);
            } else {
                // Insert new record
                $sql = "INSERT INTO cms_page_seo (
                        page_identifier, seo_title, meta_description, meta_robots, canonical_url,
                        og_title, og_description, og_image,
                        twitter_card, twitter_title, twitter_description, twitter_image,
                        json_ld, schema_type, hreflang_entries,
                        redirect_to, redirect_type, noindex_on_staging,
                        published_at, unpublished_at,
                        sitemap_priority, sitemap_changefreq, meta_canonical_params
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $db->execute($sql, [
                    $pageId,
                    $_POST['seo_title'] ?? '',
                    $_POST['meta_description'] ?? '',
                    $_POST['meta_robots'] ?? 'index,follow',
                    $_POST['canonical_url'] ?? '',
                    $_POST['og_title'] ?? '',
                    $_POST['og_description'] ?? '',
                    $_POST['og_image'] ?? '',
                    $_POST['twitter_card'] ?? 'summary_large_image',
                    $_POST['twitter_title'] ?? '',
                    $_POST['twitter_description'] ?? '',
                    $_POST['twitter_image'] ?? '',
                    $_POST['json_ld'] ?? '',
                    $_POST['schema_type'] ?? 'WebPage',
                    $_POST['hreflang_entries'] ?? '',
                    $_POST['redirect_to'] ?? '',
                    $_POST['redirect_type'] ?? '',
                    isset($_POST['noindex_on_staging']) ? (int)$_POST['noindex_on_staging'] : 1,
                    $_POST['published_at'] ?: null,
                    $_POST['unpublished_at'] ?: null,
                    $_POST['sitemap_priority'] ?? 0.5,
                    $_POST['sitemap_changefreq'] ?? 'monthly',
                    $_POST['meta_canonical_params'] ?? ''
                ]);
            }
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'update_seo', 'Updated SEO settings for: ' . $pageId);
            
            echo json_encode(['success' => true, 'message' => 'SEO settings saved successfully']);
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
