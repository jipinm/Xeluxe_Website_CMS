<?php
/**
 * Xeluxe CMS - Public Settings API (No Authentication)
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
    
    // Fetch all settings with their groups
    $stmt = $pdo->query("SELECT setting_group, setting_key, setting_value FROM cms_settings ORDER BY setting_group, setting_key");
    $settings_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Group settings by setting_group
    $settings = [];
    foreach ($settings_raw as $row) {
        $group = $row['setting_group'];
        $key = $row['setting_key'];
        $value = $row['setting_value'];
        
        // Initialize group if it doesn't exist
        if (!isset($settings[$group])) {
            $settings[$group] = [];
        }
        
        // Add setting to the group
        $settings[$group][$key] = $value;
    }
    
    echo json_encode([
        'success' => true,
        'settings' => $settings
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching settings'
    ]);
}
