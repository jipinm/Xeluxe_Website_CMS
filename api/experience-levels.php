<?php
/**
 * Xeluxe Admin CMS - Experience Levels API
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
            // Get all experience levels
            $sql = "SELECT * FROM cms_experience_levels ORDER BY name ASC";
            $levels = $db->fetchAll($sql);
            
            ob_clean();
            echo json_encode(['success' => true, 'levels' => $levels]);
            break;
            
        case 'get':
            // Get single experience level
            $id = $_GET['id'] ?? 0;
            
            if (!$id) {
                throw new Exception('Experience level ID is required');
            }
            
            $level = $db->fetch("SELECT * FROM cms_experience_levels WHERE id = ?", [$id]);
            
            if (!$level) {
                throw new Exception('Experience level not found');
            }
            
            ob_clean();
            echo json_encode(['success' => true, 'level' => $level]);
            break;
            
        case 'create':
            // Create new experience level
            $name = trim($_POST['name'] ?? '');
            
            if (empty($name)) {
                throw new Exception('Experience level name is required');
            }
            
            // Check if name already exists
            $existing = $db->fetch("SELECT id FROM cms_experience_levels WHERE name = ?", [$name]);
            if ($existing) {
                throw new Exception('An experience level with this name already exists');
            }
            
            $sql = "INSERT INTO cms_experience_levels (name) VALUES (?)";
            $db->execute($sql, [$name]);
            $newId = $db->lastInsertId();
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'create_experience_level', "Created experience level: {$name}");
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Experience level created successfully', 'id' => $newId]);
            break;
            
        case 'update':
            // Update existing experience level
            $id = $_POST['id'] ?? 0;
            $name = trim($_POST['name'] ?? '');
            
            if (!$id) {
                throw new Exception('Experience level ID is required');
            }
            
            if (empty($name)) {
                throw new Exception('Experience level name is required');
            }
            
            // Check if name already exists (excluding current record)
            $existing = $db->fetch("SELECT id FROM cms_experience_levels WHERE name = ? AND id != ?", [$name, $id]);
            if ($existing) {
                throw new Exception('An experience level with this name already exists');
            }
            
            $sql = "UPDATE cms_experience_levels SET name = ? WHERE id = ?";
            $db->execute($sql, [$name, $id]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'update_experience_level', "Updated experience level: {$name}");
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Experience level updated successfully']);
            break;
            
        case 'delete':
            // Delete experience level
            $id = $_POST['id'] ?? 0;
            
            if (!$id) {
                throw new Exception('Experience level ID is required');
            }
            
            // Get experience level name before deletion
            $level = $db->fetch("SELECT name FROM cms_experience_levels WHERE id = ?", [$id]);
            
            if (!$level) {
                throw new Exception('Experience level not found');
            }
            
            // Check if experience level is being used by any careers
            $inUse = $db->fetch("SELECT COUNT(*) as count FROM cms_careers WHERE experience_level_id = ?", [$id]);
            if ($inUse['count'] > 0) {
                throw new Exception('Cannot delete experience level. It is being used by ' . $inUse['count'] . ' career posting(s)');
            }
            
            $db->execute("DELETE FROM cms_experience_levels WHERE id = ?", [$id]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'delete_experience_level', "Deleted experience level: {$level['name']}");
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Experience level deleted successfully']);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

ob_end_flush();
