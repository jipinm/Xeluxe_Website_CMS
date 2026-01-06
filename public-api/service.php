<?php
/**
 * Public API: Get Service Data by Slug
 * 
 * Fetches a single service record from cms_services table by slug
 * Returns all content data and SEO-related fields
 * 
 * Usage: /public-api/service.php?slug=master-planning-fire-life-safety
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

    // Prepare and execute query to fetch service by slug
    $stmt = $conn->prepare("
        SELECT 
            s.id,
            s.category_id,
            s.title,
            s.slug,
            s.short_description,
            s.content,
            s.featured_image,
            s.display_order,
            s.is_active,
            s.created_at,
            s.updated_at,
            sc.category_name,
            sc.slug AS category_slug
        FROM cms_services s
        LEFT JOIN cms_service_categories sc ON s.category_id = sc.id
        WHERE s.slug = :slug
        LIMIT 1
    ");

    $stmt->bindParam(':slug', $slug, PDO::PARAM_STR);
    $stmt->execute();

    $service = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$service) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'error' => 'Service not found'
        ]);
        exit;
    }

    // Convert boolean fields from tinyint to actual boolean
    $service['is_active'] = (bool) $service['is_active'];
    $service['robots_index'] = (bool) $service['robots_index'];
    $service['robots_follow'] = (bool) $service['robots_follow'];

    // Convert numeric fields
    $service['id'] = (int) $service['id'];
    $service['category_id'] = (int) $service['category_id'];
    $service['display_order'] = (int) $service['display_order'];

    // Fetch other services from the same category
    $related_stmt = $conn->prepare("
        SELECT 
            id,
            title,
            slug,
            short_description,
            featured_image,
            display_order
        FROM cms_services
        WHERE category_id = :category_id 
        AND id != :current_id
        AND is_active = 1
        ORDER BY display_order ASC, id ASC
        LIMIT 6
    ");

    $related_stmt->bindParam(':category_id', $service['category_id'], PDO::PARAM_INT);
    $related_stmt->bindParam(':current_id', $service['id'], PDO::PARAM_INT);
    $related_stmt->execute();

    $related_services = $related_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Convert numeric fields for related services
    foreach ($related_services as &$related) {
        $related['id'] = (int) $related['id'];
        $related['display_order'] = (int) $related['display_order'];
    }

    // Return successful response with related services
    echo json_encode([
        'success' => true,
        'data' => [
            'service' => $service,
            'related_services' => $related_services,
            'related_count' => count($related_services)
        ]
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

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
