<?php
/**
 * Career Details API
 * 
 * Returns full details of a single career posting by slug.
 * 
 * @endpoint GET /public-api/career.php?slug=career-slug
 * @param slug (required) - Career slug
 */

define('XELUXE_CMS_ACCESS', true);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    // Get slug parameter
    $slug = isset($_GET['slug']) ? trim($_GET['slug']) : null;
    
    if (!$slug) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'Slug parameter is required'
        ], JSON_PRETTY_PRINT);
        exit;
    }
    
    // Get database instance
    $db = Database::getInstance()->getConnection();
    
    // Fetch career details with related data
    $query = "
        SELECT 
            c.id,
            c.title,
            c.slug,
            c.short_description,
            c.featured_image,
            c.content,
            c.key_responsibilities,
            c.requirements,
            c.benefits_perks,
            c.employment_type,
            c.status,
            c.is_active,
            c.view_order,
            c.created_at,
            c.updated_at,
            d.id as department_id,
            d.name as department_name,
            l.id as location_id,
            l.name as location_name,
            e.id as experience_level_id,
            e.name as experience_level_name,
            s.id as salary_range_id,
            s.name as salary_range_name
        FROM cms_careers c
        LEFT JOIN cms_departments d ON c.department_id = d.id
        LEFT JOIN cms_locations l ON c.location_id = l.id
        LEFT JOIN cms_experience_levels e ON c.experience_level_id = e.id
        LEFT JOIN cms_salary_ranges s ON c.salary_range_id = s.id
        WHERE c.slug = :slug AND c.is_active = 1
        LIMIT 1
    ";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':slug', $slug, PDO::PARAM_STR);
    $stmt->execute();
    
    $career = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$career) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'error' => 'Career not found'
        ], JSON_PRETTY_PRINT);
        exit;
    }
    
    // Format career data with proper type conversions
    $careerData = [
        'id' => (int)$career['id'],
        'title' => $career['title'],
        'slug' => $career['slug'],
        'short_description' => $career['short_description'],
        'featured_image' => $career['featured_image'],
        'content' => $career['content'],
        'key_responsibilities' => $career['key_responsibilities'],
        'requirements' => $career['requirements'],
        'benefits_perks' => $career['benefits_perks'],
        'employment_type' => $career['employment_type'],
        'status' => $career['status'],
        'is_active' => (bool)$career['is_active'],
        'view_order' => (int)$career['view_order'],
        'created_at' => $career['created_at'],
        'updated_at' => $career['updated_at'],
        'department' => $career['department_id'] ? [
            'id' => (int)$career['department_id'],
            'name' => $career['department_name']
        ] : null,
        'location' => $career['location_id'] ? [
            'id' => (int)$career['location_id'],
            'name' => $career['location_name']
        ] : null,
        'experience_level' => $career['experience_level_id'] ? [
            'id' => (int)$career['experience_level_id'],
            'name' => $career['experience_level_name']
        ] : null,
        'salary_range' => $career['salary_range_id'] ? [
            'id' => (int)$career['salary_range_id'],
            'name' => $career['salary_range_name']
        ] : null,
        'seo' => [
            'meta_title' => $career['meta_title'],
            'meta_description' => $career['meta_description'],
            'meta_keywords' => $career['meta_keywords'],
            'canonical_url' => $career['canonical_url'],
            'robots_index' => (bool)$career['robots_index'],
            'robots_follow' => (bool)$career['robots_follow'],
            'og_title' => $career['og_title'],
            'og_description' => $career['og_description'],
            'og_image' => $career['og_image'],
            'twitter_card' => $career['twitter_card'],
            'twitter_title' => $career['twitter_title'],
            'twitter_description' => $career['twitter_description']
        ]
    ];
    
    echo json_encode([
        'success' => true,
        'data' => $careerData
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error occurred'
    ], JSON_PRETTY_PRINT);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'An unexpected error occurred'
    ], JSON_PRETTY_PRINT);
}
