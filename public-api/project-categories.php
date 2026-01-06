<?php
/**
 * Public API - Project Categories with Projects
 * Returns all project categories with their associated projects for menu navigation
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
    
    // Get all active project categories ordered by view_order
    $categoriesQuery = "SELECT id, category_name, slug, description 
                        FROM cms_project_categories 
                        WHERE is_active = 1 
                        ORDER BY view_order ASC";
    
    $stmt = $pdo->prepare($categoriesQuery);
    $stmt->execute();
    $categories = $stmt->fetchAll();
    
    // For each category, get its projects
    $projectsQuery = "SELECT id, category_id, title, slug 
                      FROM cms_projects 
                      WHERE category_id = ? AND is_active = 1 
                      ORDER BY view_order ASC, title ASC";
    
    $projectsStmt = $pdo->prepare($projectsQuery);
    
    $result = [];
    foreach ($categories as $category) {
        $projectsStmt->execute([$category['id']]);
        $projects = $projectsStmt->fetchAll();
        
        $result[] = [
            'id' => (int)$category['id'],
            'category_name' => $category['category_name'],
            'slug' => $category['slug'],
            'description' => $category['description'],
            'projects' => array_map(function($project) {
                return [
                    'id' => (int)$project['id'],
                    'category_id' => (int)$project['category_id'],
                    'title' => $project['title'],
                    'slug' => $project['slug']
                ];
            }, $projects)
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
