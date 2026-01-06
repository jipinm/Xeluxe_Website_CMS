<?php
/**
 * Public API: Get Sector (Project Category) Data by Slug with Related Projects
 * 
 * Fetches a single sector record from cms_project_categories table by slug
 * along with all related featured projects from cms_projects table
 * 
 * Usage: /public-api/sector.php?slug=hospitality
 */

// Define access constant to allow file inclusion
define('XELUXE_CMS_ACCESS', true);

// Include required files
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';

// Set JSON response header
header('Content-Type: application/json');
header('Cache-Control: public, max-age=300'); // Cache for 5 minutes

try {
    // Get slug parameter from query string
    if (!isset($_GET['slug']) || empty(trim($_GET['slug']))) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'Missing required parameter: slug'
        ]);
        exit;
    }

    $slug = trim($_GET['slug']);

    // Get database instance
    $db = Database::getInstance();
    $conn = $db->getConnection();

    // 1. Fetch sector/category by slug
    $sectorStmt = $conn->prepare("
        SELECT 
            id,
            category_name,
            slug,
            featured_image,
            short_description,
            description,
            view_order,
            is_active,
            is_featured,
            created_at,
            updated_at
        FROM cms_project_categories
        WHERE slug = :slug
        LIMIT 1
    ");

    $sectorStmt->bindParam(':slug', $slug, PDO::PARAM_STR);
    $sectorStmt->execute();

    $sector = $sectorStmt->fetch(PDO::FETCH_ASSOC);

    if (!$sector) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'error' => 'Sector not found'
        ]);
        exit;
    }

    // Convert boolean fields
    $sector['is_active'] = (bool) $sector['is_active'];
    $sector['is_featured'] = (bool) $sector['is_featured'];
    
    // Convert numeric fields
    $sector['id'] = (int) $sector['id'];
    $sector['view_order'] = (int) $sector['view_order'];

    // 2. Fetch related featured projects for this sector
    $projectsStmt = $conn->prepare("
        SELECT 
            id,
            title,
            slug,
            short_description,
            location,
            featured_image,
            gallery_images,
            view_order,
            is_featured,
            is_active,
            seo_title,
            meta_description,
            og_image,
            created_at,
            updated_at
        FROM cms_projects
        WHERE category_id = :category_id
            AND is_active = 1
            AND is_featured = 1
        ORDER BY view_order ASC, id DESC
    ");

    $projectsStmt->bindParam(':category_id', $sector['id'], PDO::PARAM_INT);
    $projectsStmt->execute();

    $projects = $projectsStmt->fetchAll(PDO::FETCH_ASSOC);

    // Process projects data
    foreach ($projects as &$project) {
        // Convert boolean fields
        $project['is_featured'] = (bool) $project['is_featured'];
        $project['is_active'] = (bool) $project['is_active'];
        
        // Convert numeric fields
        $project['id'] = (int) $project['id'];
        $project['view_order'] = (int) $project['view_order'];
        
        // Parse gallery_images if it's a JSON string
        if (!empty($project['gallery_images'])) {
            $gallery = explode(',', $project['gallery_images']);
            $project['gallery_images'] = array_map('trim', $gallery);
        } else {
            $project['gallery_images'] = [];
        }
    }

    // Build response
    $response = [
        'success' => true,
        'data' => [
            'sector' => $sector,
            'featured_projects' => $projects,
            'projects_count' => count($projects)
        ]
    ];

    // Return successful response
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Server error: ' . $e->getMessage()
    ]);
}
