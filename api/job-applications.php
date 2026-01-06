<?php
/**
 * Job Applications API
 * Handles CRUD operations for job applications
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
            // Get single application details
            $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
            
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid application ID']);
                exit;
            }
            
            $query = "
                SELECT 
                    ja.*,
                    c.title as job_title,
                    c.slug as job_slug,
                    d.name as department_name,
                    l.name as location_name
                FROM cms_job_applications ja
                LEFT JOIN cms_careers c ON ja.job_id = c.id
                LEFT JOIN cms_departments d ON c.department_id = d.id
                LEFT JOIN cms_locations l ON c.location_id = l.id
                WHERE ja.id = :id
            ";
            
            $stmt = $db->prepare($query);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $application = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($application) {
                echo json_encode([
                    'success' => true,
                    'application' => $application
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Application not found']);
            }
            break;
            
        case 'update_status':
            // Update application status
            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            $status = isset($_POST['status']) ? trim($_POST['status']) : '';
            
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid application ID']);
                exit;
            }
            
            $validStatuses = ['Pending', 'Reviewed', 'Shortlisted', 'Rejected', 'Hired'];
            if (!in_array($status, $validStatuses)) {
                echo json_encode(['success' => false, 'message' => 'Invalid status']);
                exit;
            }
            
            $query = "UPDATE cms_job_applications SET application_status = :status, updated_at = NOW() WHERE id = :id";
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
            // Delete application
            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid application ID']);
                exit;
            }
            
            // Get resume file path before deleting
            $fileQuery = "SELECT resume_file FROM cms_job_applications WHERE id = :id";
            $fileStmt = $db->prepare($fileQuery);
            $fileStmt->bindValue(':id', $id, PDO::PARAM_INT);
            $fileStmt->execute();
            $application = $fileStmt->fetch(PDO::FETCH_ASSOC);
            
            // Delete from database
            $query = "DELETE FROM cms_job_applications WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                // Delete resume file if exists
                if ($application && !empty($application['resume_file'])) {
                    $filePath = __DIR__ . '/../' . $application['resume_file'];
                    if (file_exists($filePath)) {
                        unlink($filePath);
                    }
                }
                
                echo json_encode(['success' => true, 'message' => 'Application deleted successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to delete application']);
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
