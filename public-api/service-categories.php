<?php
/**
 * Public API - Service Categories with Services
 * Returns all service categories with their associated services for menu navigation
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
    
    // Get all active service categories ordered by view_order
    $categoriesQuery = "SELECT id, category_name, slug, short_description, featured_image 
                        FROM cms_service_categories 
                        WHERE is_active = 1 
                        ORDER BY view_order ASC";
    
    $stmt = $pdo->prepare($categoriesQuery);
    $stmt->execute();
    $categories = $stmt->fetchAll();
    
    // For each category, get its services
    $servicesQuery = "SELECT id, category_id, title, slug 
                      FROM cms_services 
                      WHERE category_id = ? AND is_active = 1 
                      ORDER BY display_order ASC, title ASC";
    
    $servicesStmt = $pdo->prepare($servicesQuery);
    
    $result = [];
    foreach ($categories as $category) {
        $servicesStmt->execute([$category['id']]);
        $services = $servicesStmt->fetchAll();
        
        $result[] = [
            'id' => (int)$category['id'],
            'category_name' => $category['category_name'],
            'slug' => $category['slug'],
            'short_description' => $category['short_description'],
            'featured_image' => $category['featured_image'],
            'services' => array_map(function($service) {
                return [
                    'id' => (int)$service['id'],
                    'category_id' => (int)$service['category_id'],
                    'title' => $service['title'],
                    'slug' => $service['slug']
                ];
            }, $services)
        ];
    }
    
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
