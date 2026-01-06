<?php
/**
 * Public API Endpoint: SEO Data by Page Identifier
 * Returns SEO-related data for a specific page
 * 
 * Usage: /public-api/seo-data.php?page_identifier=home
 */

// Define access constant
define('XELUXE_CMS_ACCESS', true);

// Include configuration and dependencies
require_once '../config/config.php';
require_once '../config/cors.php';
require_once '../config/database.php';

// Set headers for JSON response
header('Content-Type: application/json');
header('Cache-Control: public, max-age=300'); // Cache for 5 minutes

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed. Use GET request.'
    ]);
    exit;
}

try {
    $db = Database::getInstance();
    $conn = $db->getConnection();

    // Get page_identifier from query parameter
    $page_identifier = isset($_GET['page_identifier']) ? trim($_GET['page_identifier']) : '';

    if (empty($page_identifier)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'page_identifier parameter is required'
        ]);
        exit;
    }

    // Prepare SQL query
    $sql = "SELECT 
                id,
                page_identifier,
                page_name,
                meta_title,
                meta_description,
                meta_keywords,
                canonical_url,
                robots_index,
                robots_follow,
                og_title,
                og_description,
                og_image,
                og_type,
                twitter_card,
                twitter_title,
                twitter_description,
                twitter_image,
                schema_type,
                schema_data,
                hreflang_tags,
                custom_head_tags
            FROM cms_seo_pages
            WHERE page_identifier = :page_identifier
            LIMIT 1";

    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':page_identifier', $page_identifier, PDO::PARAM_STR);
    $stmt->execute();

    $seo_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($seo_data) {
        // Convert boolean fields to actual booleans
        $seo_data['robots_index'] = (bool)$seo_data['robots_index'];
        $seo_data['robots_follow'] = (bool)$seo_data['robots_follow'];

        // Decode JSON fields if they exist
        if (!empty($seo_data['schema_data'])) {
            $seo_data['schema_data'] = json_decode($seo_data['schema_data'], true);
        }
        if (!empty($seo_data['hreflang_tags'])) {
            $seo_data['hreflang_tags'] = json_decode($seo_data['hreflang_tags'], true);
        }

        // Success response
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'data' => $seo_data
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } else {
        // Page not found
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Page not found for the given page_identifier'
        ]);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
