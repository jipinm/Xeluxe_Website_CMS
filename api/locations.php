<?php
/**
 * Xeluxe Admin CMS - Locations API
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
            // Get all locations
            $sql = "SELECT * FROM cms_locations ORDER BY name ASC";
            $locations = $db->fetchAll($sql);
            
            ob_clean();
            echo json_encode(['success' => true, 'locations' => $locations]);
            break;
            
        case 'get':
            // Get single location
            $id = $_GET['id'] ?? 0;
            
            if (!$id) {
                throw new Exception('Location ID is required');
            }
            
            $location = $db->fetch("SELECT * FROM cms_locations WHERE id = ?", [$id]);
            
            if (!$location) {
                throw new Exception('Location not found');
            }
            
            ob_clean();
            echo json_encode(['success' => true, 'location' => $location]);
            break;
            
        case 'create':
            // Create new location
            $name = trim($_POST['name'] ?? '');
            
            if (empty($name)) {
                throw new Exception('Location name is required');
            }
            
            // Check if name already exists
            $existing = $db->fetch("SELECT id FROM cms_locations WHERE name = ?", [$name]);
            if ($existing) {
                throw new Exception('A location with this name already exists');
            }
            
            $sql = "INSERT INTO cms_locations (name) VALUES (?)";
            $db->execute($sql, [$name]);
            $newId = $db->lastInsertId();
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'create_location', "Created location: {$name}");
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Location created successfully', 'id' => $newId]);
            break;
            
        case 'update':
            // Update existing location
            $id = $_POST['id'] ?? 0;
            $name = trim($_POST['name'] ?? '');
            
            if (!$id) {
                throw new Exception('Location ID is required');
            }
            
            if (empty($name)) {
                throw new Exception('Location name is required');
            }
            
            // Check if name already exists (excluding current record)
            $existing = $db->fetch("SELECT id FROM cms_locations WHERE name = ? AND id != ?", [$name, $id]);
            if ($existing) {
                throw new Exception('A location with this name already exists');
            }
            
            $sql = "UPDATE cms_locations SET name = ? WHERE id = ?";
            $db->execute($sql, [$name, $id]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'update_location', "Updated location: {$name}");
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Location updated successfully']);
            break;
            
        case 'delete':
            // Delete location
            $id = $_POST['id'] ?? 0;
            
            if (!$id) {
                throw new Exception('Location ID is required');
            }
            
            // Get location name before deletion
            $location = $db->fetch("SELECT name FROM cms_locations WHERE id = ?", [$id]);
            
            if (!$location) {
                throw new Exception('Location not found');
            }
            
            // Check if location is being used by any careers
            $inUse = $db->fetch("SELECT COUNT(*) as count FROM cms_careers WHERE location_id = ?", [$id]);
            if ($inUse['count'] > 0) {
                throw new Exception('Cannot delete location. It is being used by ' . $inUse['count'] . ' career posting(s)');
            }
            
            $db->execute("DELETE FROM cms_locations WHERE id = ?", [$id]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'delete_location', "Deleted location: {$location['name']}");
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Location deleted successfully']);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

ob_end_flush();
