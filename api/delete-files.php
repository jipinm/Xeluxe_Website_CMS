<?php
/**
 * Xeluxe Admin CMS - Delete Files API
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

// Only handle POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

try {
    // Clean any previous output
    ob_clean();
    
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['files']) || !is_array($input['files'])) {
        throw new Exception('No files specified for deletion');
    }
    
    $filesToDelete = $input['files'];
    $deletedCount = 0;
    $errors = [];
    
    foreach ($filesToDelete as $fileName) {
        try {
            // Sanitize filename
            $fileName = basename($fileName);
            
            // Determine file type and location
            $imageFile = UPLOAD_FULL_PATH . 'images/' . $fileName;
            $docFile = UPLOAD_FULL_PATH . 'documents/' . $fileName;
            $thumbnailFile = UPLOAD_FULL_PATH . 'thumbnails/' . $fileName;
            
            $fileDeleted = false;
            
            // Try to delete from images directory
            if (file_exists($imageFile)) {
                if (unlink($imageFile)) {
                    $fileDeleted = true;
                    
                    // Also delete thumbnail if it exists
                    if (file_exists($thumbnailFile)) {
                        unlink($thumbnailFile);
                    }
                } else {
                    throw new Exception("Failed to delete image file: $fileName");
                }
            }
            
            // Try to delete from documents directory
            if (!$fileDeleted && file_exists($docFile)) {
                if (unlink($docFile)) {
                    $fileDeleted = true;
                } else {
                    throw new Exception("Failed to delete document file: $fileName");
                }
            }
            
            if (!$fileDeleted) {
                throw new Exception("File not found: $fileName");
            }
            
            $deletedCount++;
            
        } catch (Exception $e) {
            $errors[] = "Error deleting '$fileName': " . $e->getMessage();
            error_log('File deletion error: ' . $e->getMessage());
        }
    }
    
    // Prepare response
    $response = [
        'success' => true,
        'deleted' => $deletedCount,
        'requested' => count($filesToDelete)
    ];
    
    if (!empty($errors)) {
        $response['errors'] = $errors;
        $response['message'] = "Deleted $deletedCount of " . count($filesToDelete) . " files. Some errors occurred.";
    } else {
        $response['message'] = "Successfully deleted $deletedCount file" . ($deletedCount !== 1 ? 's' : '');
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    error_log('Delete files API error: ' . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage()
    ]);
}

exit();
?>