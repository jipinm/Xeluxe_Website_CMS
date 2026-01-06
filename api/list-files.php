<?php
/**
 * Xeluxe Admin CMS - List Files API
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
require_once '../includes/logger.php';

// Set headers for JSON response
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Start session and require authentication
$auth->startSession();
$auth->requireAuth();

// Only handle GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

try {
    // Clean any previous output
    ob_clean();
    
    logDebug('[list-files.php] Request received from: ' . $_SERVER['REMOTE_ADDR']);
    
    $files = [];
    
    // Scan images directory
    $imageDir = UPLOAD_FULL_PATH . 'images/';
    logDebug('[list-files.php] Scanning image directory: ' . $imageDir);
    if (is_dir($imageDir)) {
        $imageFiles = scanDirectory($imageDir, 'images');
        $files = array_merge($files, $imageFiles);
        logDebug('[list-files.php] Found ' . count($imageFiles) . ' images');
    }
    
    // Scan documents directory
    $docDir = UPLOAD_FULL_PATH . 'documents/';
    if (is_dir($docDir)) {
        $docFiles = scanDirectory($docDir, 'documents');
        $files = array_merge($files, $docFiles);
    }
    
    // Sort files by modification date (newest first)
    usort($files, function($a, $b) {
        return $b['modified'] - $a['modified'];
    });
    
    logDebug('[list-files.php] Returning ' . count($files) . ' total files');
    
    echo json_encode([
        'success' => true,
        'files' => $files,
        'count' => count($files)
    ]);
    
} catch (Exception $e) {
    error_log('List files error: ' . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage()
    ]);
}

/**
 * Scan directory for files
 */
function scanDirectory($directory, $type) {
    $files = [];
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'svg', 'avif', 'pdf'];
    
    if (!is_dir($directory)) {
        return $files;
    }
    
    $directoryIterator = new DirectoryIterator($directory);
    
    foreach ($directoryIterator as $fileInfo) {
        if ($fileInfo->isDot() || $fileInfo->isDir()) {
            continue;
        }
        
        $fileName = $fileInfo->getFilename();
        $extension = strtolower($fileInfo->getExtension());
        
        // Skip files that are not in allowed extensions
        if (!in_array($extension, $allowedExtensions)) {
            continue;
        }
        
        $filePath = $fileInfo->getPathname();
        $fileSize = $fileInfo->getSize();
        $modifiedTime = $fileInfo->getMTime();
        
        // Generate relative path and URL
        $relativeDir = $type === 'images' ? 'uploads/images/' : 'uploads/documents/';
        $relativePath = $relativeDir . $fileName;
        
        // Generate file URL (handle trailing slash in BASE_URL)
        $baseUrl = rtrim(BASE_URL, '/');
        $fileUrl = $baseUrl . '/' . $relativePath;
        
        // Check if thumbnail exists for images
        $thumbnailUrl = null;
        if ($type === 'images' && in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'avif'])) {
            $thumbnailPath = UPLOAD_FULL_PATH . 'thumbnails/' . $fileName;
            if (file_exists($thumbnailPath)) {
                $thumbnailUrl = $baseUrl . '/uploads/thumbnails/' . $fileName;
            }
        }
        
        $files[] = [
            'name' => $fileName,
            'size' => $fileSize,
            'extension' => $extension,
            'type' => $type,
            'modified' => $modifiedTime,
            'url' => $fileUrl,
            'thumbnail' => $thumbnailUrl,
            'path' => $relativePath
        ];
    }
    
    return $files;
}

exit();
?>