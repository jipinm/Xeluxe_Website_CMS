<?php
/**
 * Xeluxe Admin CMS - Clients API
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
            // Get all clients ordered by view_order
            $sql = "SELECT * FROM cms_clients ORDER BY view_order ASC, id DESC";
            $clients = $db->fetchAll($sql);
            
            ob_clean();
            echo json_encode(['success' => true, 'clients' => $clients]);
            break;
            
        case 'get':
            // Get single client
            $id = $_GET['id'] ?? 0;
            if (!$id) {
                throw new Exception('Client ID is required');
            }
            
            $sql = "SELECT * FROM cms_clients WHERE id = ?";
            $client = $db->fetch($sql, [$id]);
            
            if (!$client) {
                throw new Exception('Client not found');
            }
            
            ob_clean();
            echo json_encode(['success' => true, 'client' => $client]);
            break;
            
        case 'create':
            // Create new client
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $image = $_POST['client_image'] ?? '';
            if (empty($image)) {
                throw new Exception('Client logo is required');
            }
            
            // Get view_order from POST or auto-assign
            $viewOrder = $_POST['view_order'] ?? null;
            if ($viewOrder === null || $viewOrder === '') {
                $maxOrder = $db->fetch("SELECT MAX(view_order) as max_order FROM cms_clients");
                $viewOrder = ($maxOrder['max_order'] ?? 0) + 1;
            }
            
            $sql = "INSERT INTO cms_clients (client_image, client_name, view_order, is_active) 
                    VALUES (?, ?, ?, ?)";
            
            $db->execute($sql, [
                $image,
                $_POST['client_name'] ?? '',
                (int)$viewOrder,
                isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1
            ]);
            
            $newId = $db->lastInsertId();
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'create_client', 'Created client: ' . ($_POST['client_name'] ?? 'ID ' . $newId));
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Client created successfully', 'id' => $newId]);
            break;
            
        case 'update':
            // Update existing client
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $id = $_POST['id'] ?? 0;
            $image = $_POST['client_image'] ?? '';
            
            if (!$id) {
                throw new Exception('Client ID is required');
            }
            if (empty($image)) {
                throw new Exception('Client logo is required');
            }
            
            $sql = "UPDATE cms_clients 
                    SET client_image = ?, client_name = ?, view_order = ?, is_active = ?
                    WHERE id = ?";
            
            $db->execute($sql, [
                $image,
                $_POST['client_name'] ?? '',
                (int)($_POST['view_order'] ?? 0),
                isset($_POST['is_active']) ? (int)$_POST['is_active'] : 0,
                (int)$id
            ]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'update_client', 'Updated client: ' . ($_POST['client_name'] ?? 'ID ' . $id));
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Client updated successfully']);
            break;
            
        case 'delete':
            // Delete client
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $id = $_POST['id'] ?? 0;
            if (!$id) {
                throw new Exception('Client ID is required');
            }
            
            // Get client name for logging
            $client = $db->fetch("SELECT client_name FROM cms_clients WHERE id = ?", [$id]);
            
            $sql = "DELETE FROM cms_clients WHERE id = ?";
            $db->execute($sql, [$id]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'delete_client', 'Deleted client: ' . ($client['client_name'] ?? 'ID ' . $id));
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Client deleted successfully']);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    ob_clean();
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

// End output buffer
ob_end_flush();
