<?php
/**
 * Xeluxe Admin CMS - About Us API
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
            // Get all about us content
            $aboutUs = $db->fetch("SELECT * FROM cms_about_us WHERE id = 1");
            $visionMission = $db->fetch("SELECT * FROM cms_vision_mission WHERE id = 1");
            $leadership = $db->fetch("SELECT * FROM cms_leadership WHERE id = 1");
            
            echo json_encode([
                'success' => true,
                'data' => [
                    'about_us' => $aboutUs,
                    'vision_mission' => $visionMission,
                    'leadership' => $leadership
                ]
            ]);
            break;
            
        case 'save':
            // Save/update about us content
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            
            $section = $_POST['section'] ?? '';
            
            switch ($section) {
                case 'about_us':
                    $sql = "UPDATE cms_about_us SET 
                            page_title = ?,
                            page_subtitle = ?,
                            quote_text = ?,
                            quote_subtext = ?,
                            about_content = ?
                            WHERE id = 1";
                    
                    $db->execute($sql, [
                        $_POST['page_title'] ?? '',
                        $_POST['page_subtitle'] ?? '',
                        $_POST['quote_text'] ?? '',
                        $_POST['quote_subtext'] ?? '',
                        $_POST['about_content'] ?? ''
                    ]);
                    
                    $message = 'About Us content updated successfully';
                    break;
                    
                case 'vision_mission':
                    $sql = "UPDATE cms_vision_mission SET 
                            section_title = ?,
                            section_subtitle = ?,
                            vision_content = ?,
                            mission_content = ?
                            WHERE id = 1";
                    
                    $db->execute($sql, [
                        $_POST['section_title'] ?? '',
                        $_POST['section_subtitle'] ?? '',
                        $_POST['vision_content'] ?? '',
                        $_POST['mission_content'] ?? ''
                    ]);
                    
                    $message = 'Vision & Mission content updated successfully';
                    break;
                    
                case 'leadership':
                    $sql = "UPDATE cms_leadership SET 
                            leadership_title = ?,
                            leadership_subtitle = ?
                            WHERE id = 1";
                    
                    $db->execute($sql, [
                        $_POST['leadership_title'] ?? '',
                        $_POST['leadership_subtitle'] ?? ''
                    ]);
                    
                    $message = 'Leadership section updated successfully';
                    break;
                    
                default:
                    throw new Exception('Invalid section specified');
            }
            
            // Log activity
            $user = $auth->getCurrentUser();
            $description = "Updated About Us - {$section}";
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'update_about_us', $description);
            
            echo json_encode(['success' => true, 'message' => $message]);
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
