<?php
/**
 * Xeluxe CMS - Public Recognitions API (No Authentication)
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

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // Fetch settings (page title and subtitle)
    $settingsStmt = $pdo->query("SELECT page_title, page_subtitle FROM cms_recognization_settings LIMIT 1");
    $settings = $settingsStmt->fetch(PDO::FETCH_ASSOC);
    
    // Fetch recognitions
    $recognitionsStmt = $pdo->query("
        SELECT 
            id,
            certificate_image,
            recognition_title,
            organization_name
        FROM cms_recognizations 
        WHERE is_active = 1 
        ORDER BY view_order ASC
    ");
    $recognitions = $recognitionsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'settings' => $settings ?: null,
        'recognitions' => $recognitions,
        'count' => count($recognitions)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching recognitions'
    ]);
}
