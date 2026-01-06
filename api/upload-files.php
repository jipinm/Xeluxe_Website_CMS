<?php
/**
 * Xeluxe Admin CMS - File Upload API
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
    
    // Check if file was uploaded
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('No file uploaded or upload error occurred');
    }
    
    $file = $_FILES['file'];
    $originalName = $file['name'];
    $fileSize = $file['size'];
    $fileTmpPath = $file['tmp_name'];
    $fileType = $file['type'];
    
    // Get file extension
    $fileExtension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    
    // Validate file type
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'svg', 'avif', 'pdf'];
    if (!in_array($fileExtension, $allowedExtensions)) {
        throw new Exception('File type not allowed. Allowed types: ' . implode(', ', $allowedExtensions));
    }
    
    // Validate MIME type for additional security
    $allowedMimeTypes = [
        'image/jpeg', 'image/jpg', 'image/png', 'image/gif', 
        'image/svg+xml', 'image/avif', 'application/pdf'
    ];
    if (!in_array($fileType, $allowedMimeTypes)) {
        throw new Exception('Invalid file type. MIME type not allowed: ' . $fileType);
    }
    
    // Validate file size
    if ($fileSize > MAX_FILE_SIZE) {
        throw new Exception('File size exceeds maximum limit of ' . round(MAX_FILE_SIZE / 1048576, 1) . 'MB');
    }
    
    // Determine target directory
    $isImage = in_array($fileExtension, ['jpg', 'jpeg', 'png', 'gif', 'svg', 'avif']);
    $targetDir = $isImage ? UPLOAD_FULL_PATH . 'images/' : UPLOAD_FULL_PATH . 'documents/';
    
    // Create directory if it doesn't exist
    if (!is_dir($targetDir)) {
        if (!mkdir($targetDir, 0755, true)) {
            throw new Exception('Failed to create upload directory');
        }
    }
    
    // Generate unique filename to prevent conflicts
    $fileName = pathinfo($originalName, PATHINFO_FILENAME);
    $fileName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $fileName);
    $fileName = trim($fileName, '_');
    if (empty($fileName)) {
        $fileName = 'file_' . time();
    }
    
    $finalFileName = $fileName . '.' . $fileExtension;
    $targetFilePath = $targetDir . $finalFileName;
    
    // Check if file already exists and generate unique name
    $counter = 1;
    while (file_exists($targetFilePath)) {
        $finalFileName = $fileName . '_' . $counter . '.' . $fileExtension;
        $targetFilePath = $targetDir . $finalFileName;
        $counter++;
    }
    
    // Move uploaded file to target directory
    if (!move_uploaded_file($fileTmpPath, $targetFilePath)) {
        throw new Exception('Failed to move uploaded file');
    }
    
    // Set proper file permissions
    chmod($targetFilePath, 0644);
    
    // Generate thumbnail for images (if needed)
    if ($isImage && !in_array($fileExtension, ['svg', 'avif'])) {
        generateThumbnail($targetFilePath, $finalFileName, $fileExtension);
    }
    
    // Return success response
    $baseUrl = rtrim(BASE_URL, '/');
    echo json_encode([
        'success' => true,
        'message' => 'File uploaded successfully',
        'file' => [
            'name' => $finalFileName,
            'original_name' => $originalName,
            'size' => $fileSize,
            'type' => $fileType,
            'extension' => $fileExtension,
            'url' => $baseUrl . '/' . ($isImage ? 'uploads/images/' : 'uploads/documents/') . $finalFileName
        ]
    ]);
    
} catch (Exception $e) {
    error_log('File upload error: ' . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage()
    ]);
}

/**
 * Generate thumbnail for images
 */
function generateThumbnail($sourcePath, $fileName, $extension) {
    try {
        $thumbnailDir = UPLOAD_FULL_PATH . 'thumbnails/';
        
        if (!is_dir($thumbnailDir)) {
            mkdir($thumbnailDir, 0755, true);
        }
        
        $thumbnailPath = $thumbnailDir . $fileName;
        $thumbnailSize = 200;
        
        // Create image resource based on file type
        switch ($extension) {
            case 'jpg':
            case 'jpeg':
                $sourceImage = imagecreatefromjpeg($sourcePath);
                break;
            case 'png':
                $sourceImage = imagecreatefrompng($sourcePath);
                break;
            case 'gif':
                $sourceImage = imagecreatefromgif($sourcePath);
                break;
            default:
                return false;
        }
        
        if (!$sourceImage) {
            return false;
        }
        
        // Get original dimensions
        $originalWidth = imagesx($sourceImage);
        $originalHeight = imagesy($sourceImage);
        
        // Calculate thumbnail dimensions
        if ($originalWidth > $originalHeight) {
            $thumbnailWidth = $thumbnailSize;
            $thumbnailHeight = ($originalHeight / $originalWidth) * $thumbnailSize;
        } else {
            $thumbnailHeight = $thumbnailSize;
            $thumbnailWidth = ($originalWidth / $originalHeight) * $thumbnailSize;
        }
        
        // Create thumbnail
        $thumbnailImage = imagecreatetruecolor($thumbnailWidth, $thumbnailHeight);
        
        // Preserve transparency for PNG and GIF
        if ($extension === 'png' || $extension === 'gif') {
            imagecolortransparent($thumbnailImage, imagecolorallocatealpha($thumbnailImage, 0, 0, 0, 127));
            imagealphablending($thumbnailImage, false);
            imagesavealpha($thumbnailImage, true);
        }
        
        // Resize image
        imagecopyresampled(
            $thumbnailImage, $sourceImage,
            0, 0, 0, 0,
            $thumbnailWidth, $thumbnailHeight,
            $originalWidth, $originalHeight
        );
        
        // Save thumbnail based on original format
        switch ($extension) {
            case 'jpg':
            case 'jpeg':
                imagejpeg($thumbnailImage, $thumbnailPath, 85);
                break;
            case 'png':
                imagepng($thumbnailImage, $thumbnailPath, 8);
                break;
            case 'gif':
                imagegif($thumbnailImage, $thumbnailPath);
                break;
        }
        
        // Clean up memory
        imagedestroy($sourceImage);
        imagedestroy($thumbnailImage);
        
        return true;
        
    } catch (Exception $e) {
        error_log('Thumbnail generation error: ' . $e->getMessage());
        return false;
    }
}

exit();
?>