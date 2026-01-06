<?php
/**
 * Xeluxe Admin CMS - Team Members API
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
            // Get all team members ordered by view_order
            $sql = "SELECT * FROM cms_team_members ORDER BY view_order ASC, id ASC";
            $members = $db->fetchAll($sql);
            
            echo json_encode(['success' => true, 'members' => $members]);
            break;
            
        case 'get':
            // Get single team member
            $id = $_GET['id'] ?? 0;
            if (!$id) {
                throw new Exception('Team member ID is required');
            }
            
            $sql = "SELECT * FROM cms_team_members WHERE id = ?";
            $member = $db->fetch($sql, [$id]);
            
            if (!$member) {
                throw new Exception('Team member not found');
            }
            
            echo json_encode(['success' => true, 'member' => $member]);
            break;
            
        case 'create':
            // Create new team member
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            // Get max order
            $maxOrder = $db->fetch("SELECT MAX(view_order) as max_order FROM cms_team_members");
            $newOrder = ($maxOrder['max_order'] ?? 0) + 1;
            
            $sql = "INSERT INTO cms_team_members (name, designation, description, photo_path, view_order, is_active) 
                    VALUES (?, ?, ?, ?, ?, ?)";
            
            $db->execute($sql, [
                $_POST['name'] ?? '',
                $_POST['designation'] ?? '',
                $_POST['description'] ?? '',
                $_POST['photo_path'] ?? '',
                $newOrder,
                isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1
            ]);
            
            $newId = $db->lastInsertId();
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'create_team_member', 'Created team member: ' . $_POST['name']);
            
            echo json_encode(['success' => true, 'message' => 'Team member created successfully', 'id' => $newId]);
            break;
            
        case 'update':
            // Update existing team member
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $id = $_POST['id'] ?? 0;
            if (!$id) {
                throw new Exception('Team member ID is required');
            }
            
            $sql = "UPDATE cms_team_members SET 
                    name = ?,
                    designation = ?,
                    description = ?,
                    photo_path = ?,
                    is_active = ?
                    WHERE id = ?";
            
            $db->execute($sql, [
                $_POST['name'] ?? '',
                $_POST['designation'] ?? '',
                $_POST['description'] ?? '',
                $_POST['photo_path'] ?? '',
                isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1,
                $id
            ]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'update_team_member', 'Updated team member ID: ' . $id);
            
            echo json_encode(['success' => true, 'message' => 'Team member updated successfully']);
            break;
            
        case 'delete':
            // Delete team member
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $id = $_POST['id'] ?? 0;
            if (!$id) {
                throw new Exception('Team member ID is required');
            }
            
            $sql = "DELETE FROM cms_team_members WHERE id = ?";
            $db->execute($sql, [$id]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'delete_team_member', 'Deleted team member ID: ' . $id);
            
            echo json_encode(['success' => true, 'message' => 'Team member deleted successfully']);
            break;
            
        case 'reorder':
            // Reorder team members
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $orders = $_POST['orders'] ?? [];
            if (empty($orders)) {
                throw new Exception('No order data provided');
            }
            
            $db->beginTransaction();
            
            foreach ($orders as $id => $order) {
                $sql = "UPDATE cms_team_members SET view_order = ? WHERE id = ?";
                $db->execute($sql, [(int)$order, (int)$id]);
            }
            
            $db->commit();
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'reorder_team_members', 'Reordered team members');
            
            echo json_encode(['success' => true, 'message' => 'Team members reordered successfully']);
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
