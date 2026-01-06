<?php
/**
 * Xeluxe Admin CMS - Addresses API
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
            // Get all addresses
            $sql = "SELECT * FROM cms_addresses ORDER BY display_order ASC, id ASC";
            $addresses = $db->fetchAll($sql);
            echo json_encode(['success' => true, 'addresses' => $addresses]);
            break;
            
        case 'get':
            // Get single address
            $id = $_GET['id'] ?? 0;
            if (!$id) {
                throw new Exception('Address ID is required');
            }
            
            $sql = "SELECT * FROM cms_addresses WHERE id = ?";
            $address = $db->fetch($sql, [$id]);
            
            if (!$address) {
                throw new Exception('Address not found');
            }
            
            echo json_encode(['success' => true, 'address' => $address]);
            break;
            
        case 'create':
            // Create new address
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $location = trim($_POST['location'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $display_order = intval($_POST['display_order'] ?? 0);
            $is_active = isset($_POST['is_active']) ? intval($_POST['is_active']) : 1;
            
            // Validation
            if (empty($location)) {
                throw new Exception('Location is required');
            }
            if (empty($address)) {
                throw new Exception('Address is required');
            }
            
            // If display_order is 0, set it to max + 1
            if ($display_order == 0) {
                $max = $db->fetch("SELECT MAX(display_order) as max_order FROM cms_addresses");
                $display_order = ($max['max_order'] ?? 0) + 1;
            }
            
            $sql = "INSERT INTO cms_addresses (location, address, display_order, is_active) VALUES (?, ?, ?, ?)";
            $db->execute($sql, [$location, $address, $display_order, $is_active]);
            
            $id = $db->lastInsertId();
            
            echo json_encode(['success' => true, 'message' => 'Address created successfully', 'id' => $id]);
            break;
            
        case 'update':
            // Update address
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $id = intval($_POST['id'] ?? 0);
            if (!$id) {
                throw new Exception('Address ID is required');
            }
            
            $location = trim($_POST['location'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $display_order = intval($_POST['display_order'] ?? 0);
            $is_active = isset($_POST['is_active']) ? intval($_POST['is_active']) : 1;
            
            // Validation
            if (empty($location)) {
                throw new Exception('Location is required');
            }
            if (empty($address)) {
                throw new Exception('Address is required');
            }
            
            // Check if address exists
            $existing = $db->fetch("SELECT id FROM cms_addresses WHERE id = ?", [$id]);
            if (!$existing) {
                throw new Exception('Address not found');
            }
            
            $sql = "UPDATE cms_addresses SET location = ?, address = ?, display_order = ?, is_active = ?, updated_at = NOW() WHERE id = ?";
            $db->execute($sql, [$location, $address, $display_order, $is_active, $id]);
            
            echo json_encode(['success' => true, 'message' => 'Address updated successfully']);
            break;
            
        case 'delete':
            // Delete address
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $id = intval($_POST['id'] ?? 0);
            if (!$id) {
                throw new Exception('Address ID is required');
            }
            
            // Check if address exists
            $existing = $db->fetch("SELECT id FROM cms_addresses WHERE id = ?", [$id]);
            if (!$existing) {
                throw new Exception('Address not found');
            }
            
            $sql = "DELETE FROM cms_addresses WHERE id = ?";
            $db->execute($sql, [$id]);
            
            echo json_encode(['success' => true, 'message' => 'Address deleted successfully']);
            break;
            
        case 'reorder':
            // Reorder addresses
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $order = $_POST['order'] ?? [];
            if (!is_array($order) || empty($order)) {
                throw new Exception('Invalid order data');
            }
            
            $db->beginTransaction();
            
            foreach ($order as $index => $id) {
                $sql = "UPDATE cms_addresses SET display_order = ? WHERE id = ?";
                $db->execute($sql, [$index + 1, $id]);
            }
            
            $db->commit();
            
            echo json_encode(['success' => true, 'message' => 'Addresses reordered successfully']);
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
