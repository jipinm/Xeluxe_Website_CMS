<?php
/**
 * Experience Levels List API
 * 
 * Returns a list of all experience levels for filtering/dropdown options.
 * 
 * @endpoint GET /public-api/experience-levels.php
 */

define('XELUXE_CMS_ACCESS', true);

// Ensure config.php is loaded before database.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    // Get database instance
    $db = Database::getInstance()->getConnection();
    
    // Fetch all experience levels
    $query = "
        SELECT 
            id,
            name,
            created_at,
            updated_at
        FROM cms_experience_levels
        ORDER BY name ASC
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    $experienceLevels = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $experienceLevels[] = [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'data' => $experienceLevels,
        'count' => count($experienceLevels)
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
