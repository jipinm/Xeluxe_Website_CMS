<?php
/**
 * Xeluxe Admin CMS - Settings API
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
            // Get all settings or specific setting
            $setting_key = $_GET['key'] ?? null;
            
            if ($setting_key) {
                $sql = "SELECT * FROM cms_settings WHERE setting_key = ?";
                $setting = $db->fetch($sql, [$setting_key]);
                echo json_encode(['success' => true, 'setting' => $setting]);
            } else {
                $sql = "SELECT * FROM cms_settings ORDER BY setting_group, setting_key";
                $settings = $db->fetchAll($sql);
                
                // Group settings by setting_group
                $grouped = [];
                foreach ($settings as $setting) {
                    $group = $setting['setting_group'];
                    if (!isset($grouped[$group])) {
                        $grouped[$group] = [];
                    }
                    $grouped[$group][] = $setting;
                }
                
                echo json_encode(['success' => true, 'settings' => $grouped, 'raw' => $settings]);
            }
            break;
            
        case 'save':
            // Save/update settings
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            // Get POST data
            $settings = $_POST['settings'] ?? [];
            
            // Debug logging
            error_log('Settings API - POST data: ' . print_r($_POST, true));
            error_log('Settings API - Settings array: ' . print_r($settings, true));
            
            if (empty($settings)) {
                throw new Exception('No settings data provided');
            }
            
            // Start transaction
            $db->beginTransaction();
            
            $updated = 0;
            foreach ($settings as $key => $value) {
                // Check if setting exists
                $existing = $db->fetch("SELECT id FROM cms_settings WHERE setting_key = ?", [$key]);
                
                if ($existing) {
                    // Update existing setting
                    $sql = "UPDATE cms_settings SET setting_value = ?, updated_at = NOW() WHERE setting_key = ?";
                    $result = $db->execute($sql, [$value, $key]);
                    error_log("Updated setting: $key = $value (result: " . ($result ? 'success' : 'failed') . ")");
                } else {
                    // Insert new setting (shouldn't happen normally, but just in case)
                    $sql = "INSERT INTO cms_settings (setting_key, setting_value) VALUES (?, ?)";
                    $result = $db->execute($sql, [$key, $value]);
                    error_log("Inserted new setting: $key = $value (result: " . ($result ? 'success' : 'failed') . ")");
                }
                $updated++;
            }
            
            // Commit transaction
            $db->commit();
            
            // Log activity
            $user = $auth->getCurrentUser();
            $description = "Updated {$updated} settings";
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'update_settings', $description);
            
            echo json_encode(['success' => true, 'message' => 'Settings saved successfully', 'updated' => $updated]);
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
