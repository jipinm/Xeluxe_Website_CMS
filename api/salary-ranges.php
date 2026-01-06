<?php
/**
 * Xeluxe Admin CMS - Salary Ranges API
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
            // Get all salary ranges
            $sql = "SELECT * FROM cms_salary_ranges ORDER BY name ASC";
            $ranges = $db->fetchAll($sql);
            
            ob_clean();
            echo json_encode(['success' => true, 'ranges' => $ranges]);
            break;
            
        case 'get':
            // Get single salary range
            $id = $_GET['id'] ?? 0;
            
            if (!$id) {
                throw new Exception('Salary range ID is required');
            }
            
            $range = $db->fetch("SELECT * FROM cms_salary_ranges WHERE id = ?", [$id]);
            
            if (!$range) {
                throw new Exception('Salary range not found');
            }
            
            ob_clean();
            echo json_encode(['success' => true, 'range' => $range]);
            break;
            
        case 'create':
            // Create new salary range
            $name = trim($_POST['name'] ?? '');
            
            if (empty($name)) {
                throw new Exception('Salary range name is required');
            }
            
            // Check if name already exists
            $existing = $db->fetch("SELECT id FROM cms_salary_ranges WHERE name = ?", [$name]);
            if ($existing) {
                throw new Exception('A salary range with this name already exists');
            }
            
            $sql = "INSERT INTO cms_salary_ranges (name) VALUES (?)";
            $db->execute($sql, [$name]);
            $newId = $db->lastInsertId();
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'create_salary_range', "Created salary range: {$name}");
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Salary range created successfully', 'id' => $newId]);
            break;
            
        case 'update':
            // Update existing salary range
            $id = $_POST['id'] ?? 0;
            $name = trim($_POST['name'] ?? '');
            
            if (!$id) {
                throw new Exception('Salary range ID is required');
            }
            
            if (empty($name)) {
                throw new Exception('Salary range name is required');
            }
            
            // Check if name already exists (excluding current record)
            $existing = $db->fetch("SELECT id FROM cms_salary_ranges WHERE name = ? AND id != ?", [$name, $id]);
            if ($existing) {
                throw new Exception('A salary range with this name already exists');
            }
            
            $sql = "UPDATE cms_salary_ranges SET name = ? WHERE id = ?";
            $db->execute($sql, [$name, $id]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'update_salary_range', "Updated salary range: {$name}");
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Salary range updated successfully']);
            break;
            
        case 'delete':
            // Delete salary range
            $id = $_POST['id'] ?? 0;
            
            if (!$id) {
                throw new Exception('Salary range ID is required');
            }
            
            // Get salary range name before deletion
            $range = $db->fetch("SELECT name FROM cms_salary_ranges WHERE id = ?", [$id]);
            
            if (!$range) {
                throw new Exception('Salary range not found');
            }
            
            // Check if salary range is being used by any careers
            $inUse = $db->fetch("SELECT COUNT(*) as count FROM cms_careers WHERE salary_range_id = ?", [$id]);
            if ($inUse['count'] > 0) {
                throw new Exception('Cannot delete salary range. It is being used by ' . $inUse['count'] . ' career posting(s)');
            }
            
            $db->execute("DELETE FROM cms_salary_ranges WHERE id = ?", [$id]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'delete_salary_range', "Deleted salary range: {$range['name']}");
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Salary range deleted successfully']);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

ob_end_flush();
