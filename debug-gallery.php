<?php
// Define access constant
define('XELUXE_CMS_ACCESS', true);

require_once 'config/config.php';
require_once 'config/database.php';

echo "Debugging Gallery Table\n";
echo "=======================\n\n";

try {
    $db = Database::getInstance();
    
    // Check if table exists
    $tables = $db->fetchAll("SHOW TABLES LIKE 'vehicle_gallery'");
    if (empty($tables)) {
        echo "ERROR: vehicle_gallery table does not exist!\n";
        exit;
    }
    echo "✓ vehicle_gallery table exists\n\n";
    
    // Check table structure
    echo "Table Structure:\n";
    $structure = $db->fetchAll("DESCRIBE vehicle_gallery");
    foreach ($structure as $column) {
        echo "  - {$column['Field']} ({$column['Type']})\n";
    }
    echo "\n";
    
    // Check all data in table
    echo "All Gallery Data:\n";
    $allData = $db->fetchAll("SELECT * FROM vehicle_gallery ORDER BY vehicle_id, display_order");
    if (empty($allData)) {
        echo "  No data found in vehicle_gallery table\n";
    } else {
        foreach ($allData as $row) {
            echo "  ID: {$row['id']}, Vehicle: {$row['vehicle_id']}, Image: {$row['image_url']}, Order: {$row['display_order']}\n";
        }
    }
    echo "\n";
    
    // Check vehicles that have gallery data
    echo "Vehicles with Gallery Data:\n";
    $vehiclesWithGallery = $db->fetchAll("
        SELECT v.id, v.name_en, COUNT(vg.id) as gallery_count 
        FROM vehicles v 
        LEFT JOIN vehicle_gallery vg ON v.id = vg.vehicle_id 
        GROUP BY v.id, v.name_en 
        HAVING gallery_count > 0
        ORDER BY v.id
    ");
    
    if (empty($vehiclesWithGallery)) {
        echo "  No vehicles have gallery data\n";
    } else {
        foreach ($vehiclesWithGallery as $vehicle) {
            echo "  Vehicle ID: {$vehicle['id']}, Name: {$vehicle['name_en']}, Gallery Images: {$vehicle['gallery_count']}\n";
        }
    }
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>