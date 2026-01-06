<?php
/**
 * Public API - Featured Project Categories (Sectors)
 * Returns all featured and active project categories/sectors with complete details
 */

// Define access constant
define('XELUXE_CMS_ACCESS', true);

// Include configuration and dependencies
require_once '../config/config.php';
require_once '../config/cors.php';
require_once '../config/database.php';

// Set headers for JSON response
header('Content-Type: application/json');
header('Cache-Control: public, max-age=300'); // Cache for 5 minutes

try {
    // Get database connection
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // Get all featured and active project categories with all fields ordered by view_order
    $query = "SELECT 
                id,
                category_name,
                slug,
                short_description,
                description,
                featured_image,
                view_order,
                is_active,
                is_featured,
                created_at,
                updated_at
              FROM cms_project_categories 
              WHERE is_featured = 1 AND is_active = 1 
              ORDER BY view_order ASC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $categories = $stmt->fetchAll();
    
    // Format the response
    $result = array_map(function($category) {
        return [
            'id' => (int)$category['id'],
            'category_name' => $category['category_name'],
            'slug' => $category['slug'],
            'short_description' => $category['short_description'],
            'description' => $category['description'],
            'featured_image' => $category['featured_image']
        ];
    }, $categories);
    
    // Return success response
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'data' => $result,
        'count' => count($result)
    ], JSON_PRETTY_PRINT);
    
} catch (PDOException $e) {
    // Database error
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error',
        'message' => $e->getMessage()
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    // General error
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Server error',
        'message' => $e->getMessage()
    ], JSON_PRETTY_PRINT);
}
