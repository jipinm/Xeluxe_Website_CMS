<?php
/**
 * Public API: Get Blog Post Details by Slug
 * 
 * Fetches a single blog post from cms_blog_posts table by slug
 * Returns full content, SEO metadata, and other blogs
 * 
 * Usage: /public-api/blog.php?slug=sample-test-blog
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

    // Fetch blog post with related data
    $sql = "SELECT 
                b.id,
                b.sector_id,
                b.service_id,
                b.blog_type,
                b.title,
                b.slug,
                b.short_description,
                b.featured_image,
                b.content,
                b.is_active,
                b.view_order,
                b.created_at,
                b.updated_at,
                pc.category_name as sector_name,
                pc.slug as sector_slug,
                sc.category_name as service_name,
                sc.slug as service_slug
            FROM cms_blog_posts b
            LEFT JOIN cms_project_categories pc ON b.sector_id = pc.id
            LEFT JOIN cms_service_categories sc ON b.service_id = sc.id
            WHERE b.slug = :slug AND b.is_active = 1
            LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':slug', $slug, PDO::PARAM_STR);
    $stmt->execute();

    $blog = $stmt->fetch();

    if (!$blog) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'error' => 'Blog post not found'
        ]);
        exit;
    }

    // Convert data types
    $blog['id'] = (int) $blog['id'];
    $blog['sector_id'] = $blog['sector_id'] ? (int) $blog['sector_id'] : null;
    $blog['service_id'] = $blog['service_id'] ? (int) $blog['service_id'] : null;
    $blog['view_order'] = (int) $blog['view_order'];
    $blog['is_active'] = (bool) $blog['is_active'];
    $blog['robots_index'] = (bool) $blog['robots_index'];
    $blog['robots_follow'] = (bool) $blog['robots_follow'];

    // Fetch other blogs (excluding current blog)
    $related_sql = "SELECT 
                        id,
                        blog_type,
                        title,
                        slug,
                        short_description,
                        featured_image,
                        view_order,
                        created_at
                    FROM cms_blog_posts
                    WHERE id != :current_id AND is_active = 1
                    ORDER BY view_order ASC, created_at DESC
                    LIMIT 6";

    $related_stmt = $pdo->prepare($related_sql);
    $related_stmt->bindParam(':current_id', $blog['id'], PDO::PARAM_INT);
    $related_stmt->execute();

    $other_blogs = $related_stmt->fetchAll();

    // Convert numeric fields for other blogs
    foreach ($other_blogs as &$other) {
        $other['id'] = (int) $other['id'];
        $other['view_order'] = (int) $other['view_order'];
    }

    // Return successful response with other blogs
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'data' => [
            'blog' => $blog,
            'other_blogs' => $other_blogs,
            'other_blogs_count' => count($other_blogs)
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
