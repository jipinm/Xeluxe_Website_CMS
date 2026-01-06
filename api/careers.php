<?php
/**
 * Xeluxe Admin CMS - Careers API
 * PHP Version: 8.1+
 */

// Start output buffering
ob_start();

// Define access constant
define('XELUXE_CMS_ACCESS', true);

// Include configuration and dependencies
require_once '../config/config.php';
require_once '../config/cors.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/SEOManager.php';

// Set headers for JSON response
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Start session and require authentication
$auth->startSession();
$auth->requireAuth();

// Get database instance
$db = Database::getInstance();

// Get action from request
$action = $_REQUEST['action'] ?? '';

// Helper function to generate slug
function generateSlug($title, $db, $excludeId = null) {
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    $originalSlug = $slug;
    $counter = 1;
    
    while (true) {
        $sql = "SELECT id FROM cms_careers WHERE slug = ?";
        $params = [$slug];
        
        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        
        $existing = $db->fetch($sql, $params);
        
        if (!$existing) {
            break;
        }
        
        $slug = $originalSlug . '-' . $counter;
        $counter++;
    }
    
    return $slug;
}

try {
    switch ($action) {
        case 'list':
            // Get all careers ordered by view_order
            $sql = "SELECT 
                        c.*,
                        d.name as department_name,
                        l.name as location_name,
                        el.name as experience_level_name,
                        sr.name as salary_range_name
                    FROM cms_careers c
                    LEFT JOIN cms_departments d ON c.department_id = d.id
                    LEFT JOIN cms_locations l ON c.location_id = l.id
                    LEFT JOIN cms_experience_levels el ON c.experience_level_id = el.id
                    LEFT JOIN cms_salary_ranges sr ON c.salary_range_id = sr.id
                    ORDER BY c.view_order ASC, c.created_at DESC";
            $careers = $db->fetchAll($sql);
            
            ob_clean();
            echo json_encode(['success' => true, 'careers' => $careers]);
            break;
            
        case 'get':
            // Get single career
            $id = $_GET['id'] ?? 0;
            
            if (!$id) {
                throw new Exception('Career ID is required');
            }
            
            $sql = "SELECT * FROM cms_careers WHERE id = ?";
            $career = $db->fetch($sql, [$id]);
            
            if (!$career) {
                throw new Exception('Career not found');
            }
            
            ob_clean();
            echo json_encode(['success' => true, 'career' => $career]);
            break;
            
        case 'create':
            // Create new career
            $title = trim($_POST['title'] ?? '');
            $slug = trim($_POST['slug'] ?? '');
            
            if (empty($title)) {
                throw new Exception('Title is required');
            }
            
            // Generate slug if not provided
            if (empty($slug)) {
                $slug = generateSlug($title, $db);
            } else {
                // Validate custom slug
                $slug = generateSlug($slug, $db);
            }
            
            // Auto-assign view_order
            $maxOrder = $db->fetch("SELECT MAX(view_order) as max_order FROM cms_careers");
            $viewOrder = ($maxOrder['max_order'] ?? 0) + 1;
            
            $sql = "INSERT INTO cms_careers (
                        title, slug, short_description, featured_image, content,
                        key_responsibilities, requirements, benefits_perks,
                        department_id, location_id, experience_level_id, salary_range_id,
                        employment_type, status, is_active, view_order
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $params = [
                $title,
                $slug,
                $_POST['short_description'] ?? null,
                $_POST['featured_image'] ?? null,
                $_POST['content'] ?? null,
                $_POST['key_responsibilities'] ?? null,
                $_POST['requirements'] ?? null,
                $_POST['benefits_perks'] ?? null,
                $_POST['department_id'] ?: null,
                $_POST['location_id'] ?: null,
                $_POST['experience_level_id'] ?: null,
                $_POST['salary_range_id'] ?: null,
                $_POST['employment_type'] ?? 'Full-time',
                $_POST['status'] ?? 'Draft',
                isset($_POST['is_active']) ? 1 : 0,
                $_POST['view_order'] ?? $viewOrder
            ];
            
            $db->execute($sql, $params);
            $newId = $db->lastInsertId();
            
            // Auto-create SEO entry
            $seoManager = new SEOManager($db->getConnection());
            $seoManager->createDefaultSEO(
                'career-details',
                $slug,
                $title,
                $_POST['short_description'] ?? '',
                $_POST['featured_image'] ?? ''
            );
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'create_career', "Created career: {$title}");
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Career created successfully', 'id' => $newId]);
            break;
            
        case 'update':
            // Update existing career
            $id = $_POST['id'] ?? 0;
            $title = trim($_POST['title'] ?? '');
            $slug = trim($_POST['slug'] ?? '');
            
            if (!$id) {
                throw new Exception('Career ID is required');
            }
            
            if (empty($title)) {
                throw new Exception('Title is required');
            }
            
            // Get old slug for SEO update
            $oldCareer = $db->fetch("SELECT slug FROM cms_careers WHERE id = ?", [$id]);
            $oldSlug = $oldCareer['slug'] ?? '';
            
            // Validate slug
            if (empty($slug)) {
                $slug = generateSlug($title, $db, $id);
            } else {
                $slug = generateSlug($slug, $db, $id);
            }
            
            $sql = "UPDATE cms_careers SET
                        title = ?,
                        slug = ?,
                        short_description = ?,
                        featured_image = ?,
                        content = ?,
                        key_responsibilities = ?,
                        requirements = ?,
                        benefits_perks = ?,
                        department_id = ?,
                        location_id = ?,
                        experience_level_id = ?,
                        salary_range_id = ?,
                        employment_type = ?,
                        status = ?,
                        is_active = ?,
                        view_order = ?
                    WHERE id = ?";
            
            $params = [
                $title,
                $slug,
                $_POST['short_description'] ?? null,
                $_POST['featured_image'] ?? null,
                $_POST['content'] ?? null,
                $_POST['key_responsibilities'] ?? null,
                $_POST['requirements'] ?? null,
                $_POST['benefits_perks'] ?? null,
                $_POST['department_id'] ?: null,
                $_POST['location_id'] ?: null,
                $_POST['experience_level_id'] ?: null,
                $_POST['salary_range_id'] ?: null,
                $_POST['employment_type'] ?? 'Full-time',
                $_POST['status'] ?? 'Draft',
                isset($_POST['is_active']) ? 1 : 0,
                $_POST['view_order'] ?? 0,
                $id
            ];
            
            $db->execute($sql, $params);
            
            // Update SEO entry
            $seoManager = new SEOManager($db->getConnection());
            
            // If slug changed, update page_identifier
            if ($oldSlug !== $slug) {
                $seoManager->updatePageIdentifier('career-details/' . $oldSlug, 'career-details/' . $slug);
            }
            
            // Update basic SEO data from content fields (only updates provided fields)
            $seoManager->upsertSEO('career-details/' . $slug, [
                'page_name' => $title,
                'meta_title' => $title,
                'meta_description' => $_POST['short_description'] ?? '',
                'og_title' => $title,
                'og_description' => $_POST['short_description'] ?? '',
                'og_image' => $_POST['featured_image'] ?? ''
            ]);
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'update_career', "Updated career: {$title}");
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Career updated successfully']);
            break;
            
        case 'delete':
            // Delete career
            $id = $_POST['id'] ?? 0;
            
            if (!$id) {
                throw new Exception('Career ID is required');
            }
            
            // Get career data before deletion
            $career = $db->fetch("SELECT title, slug FROM cms_careers WHERE id = ?", [$id]);
            
            if (!$career) {
                throw new Exception('Career not found');
            }
            
            $db->execute("DELETE FROM cms_careers WHERE id = ?", [$id]);
            
            // Delete SEO entry
            if (!empty($career['slug'])) {
                $seoManager = new SEOManager($db->getConnection());
                $seoManager->deleteSEO('career-details/' . $career['slug']);
            }
            
            // Log activity
            $user = $auth->getCurrentUser();
            $auth_reflection = new ReflectionClass($auth);
            $logActivity = $auth_reflection->getMethod('logActivity');
            $logActivity->setAccessible(true);
            $logActivity->invoke($auth, $user['id'], 'delete_career', "Deleted career: {$career['title']}");
            
            ob_clean();
            echo json_encode(['success' => true, 'message' => 'Career deleted successfully']);
            break;
            
        case 'get_departments':
            // Get all departments for dropdown
            $departments = $db->fetchAll("SELECT id, name FROM cms_departments ORDER BY name ASC");
            ob_clean();
            echo json_encode(['success' => true, 'departments' => $departments]);
            break;
            
        case 'get_locations':
            // Get all locations for dropdown
            $locations = $db->fetchAll("SELECT id, name FROM cms_locations ORDER BY name ASC");
            ob_clean();
            echo json_encode(['success' => true, 'locations' => $locations]);
            break;
            
        case 'get_experience_levels':
            // Get all experience levels for dropdown
            $levels = $db->fetchAll("SELECT id, name FROM cms_experience_levels ORDER BY name ASC");
            ob_clean();
            echo json_encode(['success' => true, 'levels' => $levels]);
            break;
            
        case 'get_salary_ranges':
            // Get all salary ranges for dropdown
            $ranges = $db->fetchAll("SELECT id, name FROM cms_salary_ranges ORDER BY name ASC");
            ob_clean();
            echo json_encode(['success' => true, 'ranges' => $ranges]);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    ob_clean();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

ob_end_flush();
