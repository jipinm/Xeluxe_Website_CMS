<?php
/**
 * Simple API to get images for slider media manager
 */

// Turn off error reporting for clean JSON
error_reporting(0);
ini_set('display_errors', 0);

// Prevent any output before JSON
ob_start();

// Define access constant
define('XELUXE_CMS_ACCESS', true);

// Include CORS configuration
require_once '../config/cors.php';

// Set headers for JSON response first
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

try {
    // Simple session check without includes
    session_start();
    if (!isset($_SESSION['user_id'])) {
        ob_clean();
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Authentication required']);
        exit();
    }

    // Clean any previous output
    ob_clean();

    $images = [];
    
    // Scan uploads/images directory
    $imageDir = __DIR__ . '/../uploads/images/';
    
    if (is_dir($imageDir)) {
        $files = scandir($imageDir);
        
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }
            
            // Check if it's an image file
            $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'svg', 'avif', 'webp'])) {
                $filePath = $imageDir . $file;
                
                // Generate URL using current request context
                $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
                $host = $_SERVER['HTTP_HOST'];
                $basePath = dirname(dirname($_SERVER['REQUEST_URI']));
                $baseUrl = $protocol . '://' . $host . $basePath;
                
                $imageUrl = $baseUrl . '/uploads/images/' . $file;
                
                // Check for thumbnail
                $thumbnailPath = __DIR__ . '/../uploads/thumbnails/' . $file;
                $thumbnailUrl = file_exists($thumbnailPath) ? 
                    $baseUrl . '/uploads/thumbnails/' . $file : 
                    $imageUrl;
                
                $images[] = [
                    'name' => $file,
                    'url' => $imageUrl,
                    'thumbnail' => $thumbnailUrl,
                    'size' => filesize($filePath),
                    'modified' => filemtime($filePath)
                ];
            }
        }
    }
    
    // Sort by modification date (newest first)
    usort($images, function($a, $b) {
        return $b['modified'] - $a['modified'];
    });
    
    echo json_encode([
        'success' => true,
        'images' => $images,
        'count' => count($images)
    ]);
    
} catch (Exception $e) {
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => 'Error loading images: ' . $e->getMessage()
    ]);
} catch (Error $e) {
    ob_clean();
    echo json_encode([
        'success' => false,
        'message' => 'Fatal error loading images'
    ]);
}

// Ensure clean output
ob_end_flush();
?>