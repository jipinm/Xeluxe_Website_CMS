<?php
/**
 * Public API: Get Project Data by Slug
 * 
 * Fetches a single project record from cms_projects table by slug
 * Returns all content data, SEO metadata, gallery images, and category information
 * 
 * Usage: /public-api/project.php?slug=hospitality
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
    $pdo = $db->getConnection();

    // Fetch project with category information
    $sql = "SELECT 
                p.id,
                p.category_id,
                p.title,
                p.slug,
                p.short_description,
                p.location,
                p.featured_image,
                p.content,
                p.gallery_images,
                p.view_order,
                p.is_featured,
                p.is_active,
                p.created_at,
                p.updated_at,
                pc.category_name,
                pc.slug as category_slug
            FROM cms_projects p
            LEFT JOIN cms_project_categories pc ON p.category_id = pc.id
            WHERE p.slug = :slug AND p.is_active = 1
            LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':slug', $slug, PDO::PARAM_STR);
    $stmt->execute();

    $project = $stmt->fetch();

    if (!$project) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'error' => 'Project not found'
        ]);
        exit;
    }

    // Convert string values to appropriate types
    $project['id'] = (int) $project['id'];
    $project['category_id'] = $project['category_id'] ? (int) $project['category_id'] : null;
    $project['view_order'] = (int) $project['view_order'];
    $project['is_featured'] = (bool) $project['is_featured'];
    $project['is_active'] = (bool) $project['is_active'];

    // Parse gallery_images from comma-separated string to array
    if (!empty($project['gallery_images'])) {
        $project['gallery_images'] = array_filter(
            array_map('trim', explode(',', $project['gallery_images']))
        );
    } else {
        $project['gallery_images'] = [];
    }

    // Parse schema_data JSON if present
    if (!empty($project['schema_data'])) {
        $decoded = json_decode($project['schema_data'], true);
        $project['schema_data'] = $decoded !== null ? $decoded : $project['schema_data'];
    }

    // Fetch related projects from the same category
    $related_sql = "SELECT 
                        id,
                        title,
                        slug,
                        short_description,
                        location,
                        featured_image,
                        view_order,
                        is_featured
                    FROM cms_projects
                    WHERE category_id = :category_id 
                    AND id != :current_id
                    AND is_active = 1
                    ORDER BY is_featured DESC, view_order ASC, id DESC
                    LIMIT 6";

    $related_stmt = $pdo->prepare($related_sql);
    $related_stmt->bindParam(':category_id', $project['category_id'], PDO::PARAM_INT);
    $related_stmt->bindParam(':current_id', $project['id'], PDO::PARAM_INT);
    $related_stmt->execute();

    $related_projects = $related_stmt->fetchAll();

    // Convert numeric fields for related projects
    foreach ($related_projects as &$related) {
        $related['id'] = (int) $related['id'];
        $related['view_order'] = (int) $related['view_order'];
        $related['is_featured'] = (bool) $related['is_featured'];
    }

    // Return successful response with related projects
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'data' => [
            'project' => $project,
            'related_projects' => $related_projects,
            'related_count' => count($related_projects)
        ]
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error occurred'
    ]);
    exit;
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'An error occurred'
    ]);
    exit;
}
