<?php
/**
 * Addresses API
 * 
 * Returns a list of all active addresses ordered by display_order.
 * 
 * @endpoint GET /public-api/addresses.php
 */

define('XELUXE_CMS_ACCESS', true);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    $db = Database::getInstance()->getConnection();
    
    $query = "
        SELECT 
            id,
            location,
            address,
            display_order,
            created_at,
            updated_at
        FROM cms_addresses
        WHERE is_active = 1
        ORDER BY display_order ASC
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    $addresses = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $addresses[] = [
            'id' => (int)$row['id'],
            'location' => $row['location'],
            'address' => $row['address'],
            'display_order' => (int)$row['display_order'],
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'data' => $addresses,
        'count' => count($addresses)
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
