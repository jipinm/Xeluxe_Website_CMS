<?php
/**
 * Xeluxe Admin CMS - Departments API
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
            // Get all departments
            $sql = "SELECT * FROM cms_departments ORDER BY name ASC";
            $departments = $db->fetchAll($sql);
            
            ob_clean();
            echo json_encode(['success' => true, 'departments' => $departments]);
            break;
            
        case 'get':
            // Get single department
            $id = $_GET['id'] ?? 0;
            
            if (!$id) {
                throw new Exception('Department ID is required');
            }
            
            $department = $db->fetch("SELECT * FROM cms_departments WHERE id = ?", [$id]);
            
            if (!$department) {
                throw new Exception('Department not found');
            }
            
            ob_clean();
            echo json_encode(['success' => true, 'department' => $department]);
            break;
            
        case 'create':
            // Create new department
            $name = trim($_POST['name'] ?? '');
            
            if (empty($name)) {
                throw new Exception('Department name is required');
            }
            
            // Check if name already exists
            $existing = $db->fetch("SELECT id FROM cms_departments WHERE name = ?", [$name]);
            if ($existing) {
                throw new Exception('A department with this name already exists');
            }
            
            $sql = "INSERT INTO cms_departments (name) VALUES (?)";
            $db->execute($sql, [$name]);
            $newId = $db->lastInsertId();
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'create_department', "Created department: {$name}");
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Department created successfully', 'id' => $newId]);
            break;
            
        case 'update':
            // Update existing department
            $id = $_POST['id'] ?? 0;
            $name = trim($_POST['name'] ?? '');
            
            if (!$id) {
                throw new Exception('Department ID is required');
            }
            
            if (empty($name)) {
                throw new Exception('Department name is required');
            }
            
            // Check if name already exists (excluding current record)
            $existing = $db->fetch("SELECT id FROM cms_departments WHERE name = ? AND id != ?", [$name, $id]);
            if ($existing) {
                throw new Exception('A department with this name already exists');
            }
            
            $sql = "UPDATE cms_departments SET name = ? WHERE id = ?";
            $db->execute($sql, [$name, $id]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'update_department', "Updated department: {$name}");
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Department updated successfully']);
            break;
            
        case 'delete':
            // Delete department
            $id = $_POST['id'] ?? 0;
            
            if (!$id) {
                throw new Exception('Department ID is required');
            }
            
            // Get department name before deletion
            $department = $db->fetch("SELECT name FROM cms_departments WHERE id = ?", [$id]);
            
            if (!$department) {
                throw new Exception('Department not found');
            }
            
            // Check if department is being used by any careers
            $inUse = $db->fetch("SELECT COUNT(*) as count FROM cms_careers WHERE department_id = ?", [$id]);
            if ($inUse['count'] > 0) {
                throw new Exception('Cannot delete department. It is being used by ' . $inUse['count'] . ' career posting(s)');
            }
            
            $db->execute("DELETE FROM cms_departments WHERE id = ?", [$id]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'delete_department', "Deleted department: {$department['name']}");
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Department deleted successfully']);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

ob_end_flush();
