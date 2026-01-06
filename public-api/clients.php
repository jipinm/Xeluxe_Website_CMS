<?php
/**
 * Xeluxe CMS - Public Clients API (No Authentication)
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
    $settingsStmt = $pdo->query("SELECT page_title, page_subtitle FROM cms_clients_settings LIMIT 1");
    $settings = $settingsStmt->fetch(PDO::FETCH_ASSOC);
    
    // Fetch clients
    $clientsStmt = $pdo->query("
        SELECT 
            id,
            client_image,
            client_name
        FROM cms_clients 
        WHERE is_active = 1 
        ORDER BY view_order ASC
    ");
    $clients = $clientsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'settings' => $settings ?: null,
        'clients' => $clients,
        'count' => count($clients)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching clients'
    ]);
}
