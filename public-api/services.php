<?php
/**
 * Xeluxe CMS - Public Services API (No Authentication)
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

// Support direct slug access: /public-api/services.php/slug-name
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
            // Get all active services with categories
            $stmt = $pdo->query("
                SELECT 
                    s.*,
                    c.category_name,
                    c.slug as category_slug
                FROM cms_services s
                LEFT JOIN cms_service_categories c ON s.category_id = c.id
                WHERE s.is_active = 1
                ORDER BY c.view_order, s.display_order
            ");
            $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'services' => $services
            ]);
            break;
            
        case 'categories':
            // Get all service categories
            $stmt = $pdo->query("
                SELECT * FROM cms_service_categories 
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
                    s.*,
                    c.category_name,
                    c.slug as category_slug
                FROM cms_services s
                LEFT JOIN cms_service_categories c ON s.category_id = c.id
                WHERE s.slug = ? AND s.is_active = 1
                LIMIT 1
            ");
            $stmt->execute([$slug]);
            $service = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($service) {
                echo json_encode([
                    'success' => true,
                    'service' => $service
                ]);
            } else {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Service not found']);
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
                    s.*,
                    c.category_name,
                    c.slug as category_slug
                FROM cms_services s
                LEFT JOIN cms_service_categories c ON s.category_id = c.id
                WHERE c.slug = ? AND s.is_active = 1
                ORDER BY s.display_order
            ");
            $stmt->execute([$categorySlug]);
            $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'services' => $services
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
        'message' => 'Error fetching services'
    ]);
}
