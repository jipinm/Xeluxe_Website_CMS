<?php
require_once 'config/config.php';

// Check if GD extension is loaded
if (!extension_loaded('gd')) {
    die('GD extension is not loaded. Please install php-gd extension.');
}

echo "<h2>Regenerating Thumbnails</h2>";

$imagesDir = UPLOAD_FULL_PATH . 'images/';
$thumbnailDir = UPLOAD_FULL_PATH . 'thumbnails/';

// Ensure thumbnail directory exists
if (!is_dir($thumbnailDir)) {
    mkdir($thumbnailDir, 0755, true);
    echo "Created thumbnails directory<br>";
}

if (is_dir($imagesDir)) {
    $images = scandir($imagesDir);
    foreach ($images as $image) {
        if ($image === '.' || $image === '..') continue;
        
        $imagePath = $imagesDir . $image;
        $extension = strtolower(pathinfo($image, PATHINFO_EXTENSION));
        
        if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif'])) {
            echo "Processing: $image<br>";
            
            $success = generateThumbnail($imagePath, $image, $extension);
            
            if ($success) {
                echo "  ✅ Thumbnail generated successfully<br>";
            } else {
                echo "  ❌ Failed to generate thumbnail<br>";
            }
        }
    }
} else {
    echo "Images directory not found!";
}

echo "<br><a href='images'>Go to Media Library</a>";

/**
 * Generate thumbnail for images
 */
function generateThumbnail($sourcePath, $fileName, $extension) {
    try {
        $thumbnailDir = UPLOAD_FULL_PATH . 'thumbnails/';
        $thumbnailPath = $thumbnailDir . $fileName;
        $thumbnailSize = 200;
        
        echo "  - Source: $sourcePath<br>";
        echo "  - Thumbnail: $thumbnailPath<br>";
        
        // Create image resource based on file type
        switch ($extension) {
            case 'jpg':
            case 'jpeg':
                $sourceImage = @imagecreatefromjpeg($sourcePath);
                break;
            case 'png':
                $sourceImage = @imagecreatefrompng($sourcePath);
                break;
            case 'gif':
                $sourceImage = @imagecreatefromgif($sourcePath);
                break;
            default:
                echo "  - Unsupported format: $extension<br>";
                return false;
        }
        
        if (!$sourceImage) {
            echo "  - Failed to create image resource from source<br>";
            $error = error_get_last();
            if ($error) {
                echo "  - Error: " . $error['message'] . "<br>";
            }
            return false;
        }
        
        echo "  - Source image resource created<br>";
        
        // Get original dimensions
        $originalWidth = imagesx($sourceImage);
        $originalHeight = imagesy($sourceImage);
        
        echo "  - Original dimensions: {$originalWidth}x{$originalHeight}<br>";
        
        // Calculate thumbnail dimensions
        if ($originalWidth > $originalHeight) {
            $thumbnailWidth = $thumbnailSize;
            $thumbnailHeight = intval(($originalHeight / $originalWidth) * $thumbnailSize);
        } else {
            $thumbnailHeight = $thumbnailSize;
            $thumbnailWidth = intval(($originalWidth / $originalHeight) * $thumbnailSize);
        }
        
        echo "  - Thumbnail dimensions: {$thumbnailWidth}x{$thumbnailHeight}<br>";
        
        // Create thumbnail
        $thumbnailImage = imagecreatetruecolor($thumbnailWidth, $thumbnailHeight);
        
        if (!$thumbnailImage) {
            echo "  - Failed to create thumbnail canvas<br>";
            imagedestroy($sourceImage);
            return false;
        }
        
        // Preserve transparency for PNG and GIF
        if ($extension === 'png' || $extension === 'gif') {
            imagecolortransparent($thumbnailImage, imagecolorallocatealpha($thumbnailImage, 0, 0, 0, 127));
            imagealphablending($thumbnailImage, false);
            imagesavealpha($thumbnailImage, true);
        }
        
        // Resize image
        $resizeResult = imagecopyresampled(
            $thumbnailImage, $sourceImage,
            0, 0, 0, 0,
            $thumbnailWidth, $thumbnailHeight,
            $originalWidth, $originalHeight
        );
        
        if (!$resizeResult) {
            echo "  - Failed to resize image<br>";
            imagedestroy($sourceImage);
            imagedestroy($thumbnailImage);
            return false;
        }
        
        // Save thumbnail based on original format
        $saveResult = false;
        switch ($extension) {
            case 'jpg':
            case 'jpeg':
                $saveResult = imagejpeg($thumbnailImage, $thumbnailPath, 85);
                break;
            case 'png':
                $saveResult = imagepng($thumbnailImage, $thumbnailPath, 8);
                break;
            case 'gif':
                $saveResult = imagegif($thumbnailImage, $thumbnailPath);
                break;
        }
        
        if (!$saveResult) {
            echo "  - Failed to save thumbnail<br>";
            imagedestroy($sourceImage);
            imagedestroy($thumbnailImage);
            return false;
        }
        
        echo "  - Thumbnail saved successfully<br>";
        
        // Set proper permissions
        chmod($thumbnailPath, 0644);
        
        // Clean up memory
        imagedestroy($sourceImage);
        imagedestroy($thumbnailImage);
        
        return true;
        
    } catch (Exception $e) {
        echo "  - Exception: " . $e->getMessage() . "<br>";
        return false;
    }
}
?>