<?php
/**
 * Public API - Featured Projects
 * Returns all featured and active projects with category information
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
    
    // Get all featured and active projects with category information
    $query = "SELECT 
                p.id,
                p.title,
                p.slug,
                p.short_description,
                p.featured_image,
                p.location,
                c.category_name,
                c.slug as category_slug
              FROM cms_projects p
              LEFT JOIN cms_project_categories c ON p.category_id = c.id
              WHERE p.is_featured = 1 AND p.is_active = 1
              ORDER BY p.view_order ASC, p.created_at DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $projects = $stmt->fetchAll();
    
    // Format the response
    $result = array_map(function($project) {
        return [
            'id' => (int)$project['id'],
            'title' => $project['title'],
            'slug' => $project['slug'],
            'short_description' => $project['short_description'],
            'featured_image' => $project['featured_image'],
            'location' => $project['location'],
            'category_name' => $project['category_name'],
            'category_slug' => $project['category_slug']
        ];
    }, $projects);
    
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
