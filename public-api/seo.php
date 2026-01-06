<?php
/**
 * Xeluxe CMS - Public SEO API (No Authentication)
 * For frontend website consumption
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

$page = $_GET['page'] ?? '';

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    if (empty($page)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Page identifier required']);
        exit;
    }
    
    $stmt = $pdo->prepare("SELECT * FROM cms_seo_pages WHERE page_identifier = ? LIMIT 1");
    $stmt->execute([$page]);
    $seo = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($seo) {
        echo json_encode([
            'success' => true,
            'seo' => $seo
        ]);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'SEO data not found']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching SEO data'
    ]);
}
