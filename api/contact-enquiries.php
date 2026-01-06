<?php
/**
 * Contact Enquiries API
 * Handles CRUD operations for contact enquiries
 */

define('XELUXE_CMS_ACCESS', true);

require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

$auth->startSession();
$auth->requireAuth();

header('Content-Type: application/json');

$db = Database::getInstance()->getConnection();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'get':
            // Get single enquiry details
            $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
            
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid enquiry ID']);
                exit;
            }
            
            $query = "SELECT * FROM cms_contact_submissions WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $enquiry = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($enquiry) {
                echo json_encode([
                    'success' => true,
                    'enquiry' => $enquiry
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Enquiry not found']);
            }
            break;
            
        case 'update_status':
            // Update enquiry status
            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            $status = isset($_POST['status']) ? trim($_POST['status']) : '';
            
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid enquiry ID']);
                exit;
            }
            
            $validStatuses = ['New', 'Read', 'Replied', 'Archived'];
            if (!in_array($status, $validStatuses)) {
                echo json_encode(['success' => false, 'message' => 'Invalid status']);
                exit;
            }
            
            $query = "UPDATE cms_contact_submissions SET status = :status, updated_at = NOW() WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindValue(':status', $status, PDO::PARAM_STR);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to update status']);
            }
            break;
            
        case 'delete':
            // Delete enquiry
            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid enquiry ID']);
                exit;
            }
            
            $query = "DELETE FROM cms_contact_submissions WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Enquiry deleted successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to delete enquiry']);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An error occurred']);
}
