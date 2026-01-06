<?php
/**
 * Public API: Get Blog Posts List
 * 
 * Fetches blog posts from cms_blog_posts table with optional filtering and sorting
 * Returns list of blog posts with related sector and service information
 * 
 * Usage: 
 * - All blogs: /public-api/blogs.php
 * - Filter by type: /public-api/blogs.php?type=Article
 * - Filter by sector: /public-api/blogs.php?sector_id=1
 * - Filter by service: /public-api/blogs.php?service_id=4
 * - Sort options: /public-api/blogs.php?sort=latest
 *   Available: default, latest, oldest, title_asc, title_desc, type, sector, service
 * - Pagination: /public-api/blogs.php?page=1&limit=10
 * - Combined: /public-api/blogs.php?type=Article&sector_id=1&sort=latest&page=1&limit=6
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
    // Get database instance
    $db = Database::getInstance();
    $pdo = $db->getConnection();

    // Get query parameters
    $blog_type = isset($_GET['type']) ? trim($_GET['type']) : null;
    $sector_id = isset($_GET['sector_id']) ? (int)$_GET['sector_id'] : null;
    $service_id = isset($_GET['service_id']) ? (int)$_GET['service_id'] : null;
    $sort_by = isset($_GET['sort']) ? trim($_GET['sort']) : 'default';
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $limit = isset($_GET['limit']) ? min(100, max(1, (int)$_GET['limit'])) : 20;
    $offset = ($page - 1) * $limit;

    // Build WHERE clause
    $where_conditions = ['b.is_active = 1'];
    $params = [];

    if ($blog_type) {
        $where_conditions[] = 'b.blog_type = :blog_type';
        $params[':blog_type'] = $blog_type;
    }

    if ($sector_id) {
        $where_conditions[] = 'b.sector_id = :sector_id';
        $params[':sector_id'] = $sector_id;
    }

    if ($service_id) {
        $where_conditions[] = 'b.service_id = :service_id';
        $params[':service_id'] = $service_id;
    }

    $where_clause = implode(' AND ', $where_conditions);

    // Determine sort order
    $order_by = 'b.view_order ASC, b.created_at DESC'; // default
    switch ($sort_by) {
        case 'latest':
            $order_by = 'b.created_at DESC, b.id DESC';
            break;
        case 'oldest':
            $order_by = 'b.created_at ASC, b.id ASC';
            break;
        case 'title_asc':
            $order_by = 'b.title ASC';
            break;
        case 'title_desc':
            $order_by = 'b.title DESC';
            break;
        case 'type':
            $order_by = 'b.blog_type ASC, b.created_at DESC';
            break;
        case 'sector':
            $order_by = 'pc.category_name ASC, b.created_at DESC';
            break;
        case 'service':
            $order_by = 'sc.category_name ASC, b.created_at DESC';
            break;
        default:
            $order_by = 'b.view_order ASC, b.created_at DESC';
            break;
    }

    // Get total count
    $count_sql = "SELECT COUNT(*) as total 
                  FROM cms_blog_posts b 
                  WHERE " . $where_clause;
    
    $count_stmt = $pdo->prepare($count_sql);
    $count_stmt->execute($params);
    $total_count = (int)$count_stmt->fetch()['total'];

    // Fetch blog posts with related data
    $sql = "SELECT 
                b.id,
                b.sector_id,
                b.service_id,
                b.blog_type,
                b.title,
                b.slug,
                b.short_description,
                b.featured_image,
                b.is_active,
                b.view_order,
                b.meta_title,
                b.meta_description,
                b.meta_keywords,
                b.og_image,
                b.created_at,
                b.updated_at,
                pc.category_name as sector_name,
                pc.slug as sector_slug,
                sc.category_name as service_name,
                sc.slug as service_slug
            FROM cms_blog_posts b
            LEFT JOIN cms_project_categories pc ON b.sector_id = pc.id
            LEFT JOIN cms_service_categories sc ON b.service_id = sc.id
            WHERE " . $where_clause . "
            ORDER BY " . $order_by . "
            LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    
    // Bind all parameters
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $blogs = $stmt->fetchAll();

    // Convert data types
    foreach ($blogs as &$blog) {
        $blog['id'] = (int) $blog['id'];
        $blog['sector_id'] = $blog['sector_id'] ? (int) $blog['sector_id'] : null;
        $blog['service_id'] = $blog['service_id'] ? (int) $blog['service_id'] : null;
        $blog['view_order'] = (int) $blog['view_order'];
        $blog['is_active'] = (bool) $blog['is_active'];
    }

    // Calculate pagination info
    $total_pages = ceil($total_count / $limit);

    // Return successful response
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'data' => $blogs,
        'pagination' => [
            'current_page' => $page,
            'per_page' => $limit,
            'total_items' => $total_count,
            'total_pages' => $total_pages,
            'has_next' => $page < $total_pages,
            'has_prev' => $page > 1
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
