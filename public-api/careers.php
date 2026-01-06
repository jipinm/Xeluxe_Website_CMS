<?php
/**
 * Careers List API
 * 
 * Returns a paginated list of active career opportunities with filtering options.
 * Supports filtering by department, location, experience level, employment type, and status.
 * 
 * @endpoint GET /public-api/careers.php
 * @params department_id (optional) - Filter by department ID
 * @params location_id (optional) - Filter by location ID
 * @params experience_level_id (optional) - Filter by experience level ID
 * @params employment_type (optional) - Filter by employment type (Full-time, Part-time, Contract, Internship)
 * @params status (optional) - Filter by status (Open, Closed, Draft)
 * @params page (optional, default: 1) - Page number for pagination
 * @params limit (optional, default: 20, max: 100) - Number of items per page
 */

define('XELUXE_CMS_ACCESS', true);

// Ensure config.php is loaded before database.php
require_once __DIR__ . '/../config/config.php';
// Include CORS headers
require_once __DIR__ . '/../config/cors.php';

// Include database configuration
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    // Get database instance
    $db = Database::getInstance()->getConnection();
    
    // Get query parameters
    $department_id = isset($_GET['department_id']) ? intval($_GET['department_id']) : null;
    $location_id = isset($_GET['location_id']) ? intval($_GET['location_id']) : null;
    $experience_level_id = isset($_GET['experience_level_id']) ? intval($_GET['experience_level_id']) : null;
    $employment_type = isset($_GET['employment_type']) ? trim($_GET['employment_type']) : null;
    $status = isset($_GET['status']) ? trim($_GET['status']) : null;
    
    // Pagination parameters
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = isset($_GET['limit']) ? min(100, max(1, intval($_GET['limit']))) : 20;
    $offset = ($page - 1) * $limit;
    
    // Build WHERE clause
    $whereConditions = ['c.is_active = 1'];
    $params = [];
    
    if ($department_id !== null && $department_id > 0) {
        $whereConditions[] = 'c.department_id = :department_id';
        $params[':department_id'] = $department_id;
    }
    
    if ($location_id !== null && $location_id > 0) {
        $whereConditions[] = 'c.location_id = :location_id';
        $params[':location_id'] = $location_id;
    }
    
    if ($experience_level_id !== null && $experience_level_id > 0) {
        $whereConditions[] = 'c.experience_level_id = :experience_level_id';
        $params[':experience_level_id'] = $experience_level_id;
    }
    
    if ($employment_type !== null && $employment_type !== '') {
        $whereConditions[] = 'c.employment_type = :employment_type';
        $params[':employment_type'] = $employment_type;
    }
    
    if ($status !== null && $status !== '') {
        $whereConditions[] = 'c.status = :status';
        $params[':status'] = $status;
    }
    
    $whereClause = implode(' AND ', $whereConditions);
    
    // Get total count for pagination
    $countQuery = "SELECT COUNT(*) as total FROM cms_careers c WHERE {$whereClause}";
    $countStmt = $db->prepare($countQuery);
    foreach ($params as $key => $value) {
        $countStmt->bindValue($key, $value);
    }
    $countStmt->execute();
    $totalItems = (int)$countStmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Calculate pagination metadata
    $totalPages = ceil($totalItems / $limit);
    $hasNext = $page < $totalPages;
    $hasPrev = $page > 1;
    
    // Fetch careers with related data
    $query = "
        SELECT 
            c.id,
            c.title,
            c.slug,
            c.short_description,
            c.featured_image,
            c.employment_type,
            c.status,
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
        WHERE {$whereClause}
        ORDER BY c.view_order ASC, c.created_at DESC
        LIMIT :limit OFFSET :offset
    ";
    
    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    $careers = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $careers[] = [
            'id' => (int)$row['id'],
            'title' => $row['title'],
            'slug' => $row['slug'],
            'short_description' => $row['short_description'],
            'featured_image' => $row['featured_image'],
            'employment_type' => $row['employment_type'],
            'status' => $row['status'],
            'view_order' => (int)$row['view_order'],
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at'],
            'department' => $row['department_id'] ? [
                'id' => (int)$row['department_id'],
                'name' => $row['department_name']
            ] : null,
            'location' => $row['location_id'] ? [
                'id' => (int)$row['location_id'],
                'name' => $row['location_name']
            ] : null,
            'experience_level' => $row['experience_level_id'] ? [
                'id' => (int)$row['experience_level_id'],
                'name' => $row['experience_level_name']
            ] : null,
            'salary_range' => $row['salary_range_id'] ? [
                'id' => (int)$row['salary_range_id'],
                'name' => $row['salary_range_name']
            ] : null
        ];
    }
    
    echo json_encode([
        'success' => true,
        'data' => $careers,
        'pagination' => [
            'current_page' => $page,
            'per_page' => $limit,
            'total_items' => $totalItems,
            'total_pages' => $totalPages,
            'has_next' => $hasNext,
            'has_prev' => $hasPrev
        ]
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
