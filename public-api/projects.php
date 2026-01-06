<?php
/**
 * Xeluxe CMS - Public Projects API (No Authentication)
 * For frontend website consumption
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

// Support direct slug access: /public-api/projects.php/slug-name
$requestUri = $_SERVER['REQUEST_URI'] ?? '';
$pathInfo = $_SERVER['PATH_INFO'] ?? '';

// Check if accessing via slug in URL path
if (!empty($pathInfo)) {
    $slug = trim($pathInfo, '/');
    $_GET['action'] = 'get';
    $_GET['slug'] = $slug;
}

$action = $_GET['action'] ?? 'list';

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    switch ($action) {
        case 'list':
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : null;
            $featured = isset($_GET['featured']) ? (int)$_GET['featured'] : null;
            
            $sql = "
                SELECT 
                    p.*,
                    c.category_name,
                    c.slug as category_slug
                FROM cms_projects p
                LEFT JOIN cms_project_categories c ON p.category_id = c.id
                WHERE p.is_active = 1
            ";
            
            if ($featured !== null) {
                $sql .= " AND p.is_featured = " . $featured;
            }
            
            $sql .= " ORDER BY p.display_order, p.created_at DESC";
            
            if ($limit) {
                $sql .= " LIMIT " . $limit;
            }
            
            $stmt = $pdo->query($sql);
            $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'projects' => $projects
            ]);
            break;
            
        case 'categories':
            $stmt = $pdo->query("
                SELECT * FROM cms_project_categories 
                WHERE is_active = 1 
                ORDER BY display_order
            ");
            $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'categories' => $categories
            ]);
            break;
            
        case 'get':
            $slug = $_GET['slug'] ?? '';
            if (empty($slug)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Slug required']);
                exit;
            }
            
            $stmt = $pdo->prepare("
                SELECT 
                    p.*,
                    c.category_name,
                    c.slug as category_slug
                FROM cms_projects p
                LEFT JOIN cms_project_categories c ON p.category_id = c.id
                WHERE p.slug = ? AND p.is_active = 1
                LIMIT 1
            ");
            $stmt->execute([$slug]);
            $project = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($project) {
                // Parse JSON fields
                if ($project['images']) {
                    $project['images'] = json_decode($project['images'], true);
                }
                if ($project['technologies']) {
                    $project['technologies'] = json_decode($project['technologies'], true);
                }
                if ($project['schema_data']) {
                    $project['schema_data'] = json_decode($project['schema_data'], true);
                }
                if ($project['hreflang_tags']) {
                    $project['hreflang_tags'] = json_decode($project['hreflang_tags'], true);
                }
                
                echo json_encode([
                    'success' => true,
                    'project' => $project
                ]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Project not found']);
            }
            break;
            
        case 'by-category':
            $categorySlug = $_GET['category'] ?? '';
            if (empty($categorySlug)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Category slug required']);
                exit;
            }
            
            $stmt = $pdo->prepare("
                SELECT 
                    p.*,
                    c.category_name,
                    c.slug as category_slug
                FROM cms_projects p
                LEFT JOIN cms_project_categories c ON p.category_id = c.id
                WHERE c.slug = ? AND p.is_active = 1
                ORDER BY p.view_order, p.created_at DESC
            ");
            $stmt->execute([$categorySlug]);
            $projects = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'projects' => $projects
            ]);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching projects'
    ]);
}
