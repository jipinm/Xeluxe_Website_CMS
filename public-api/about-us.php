<?php
/**
 * Xeluxe CMS - Public About Us API (No Authentication)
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

try {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    // Initialize response array
    $response = [
        'success' => true,
        'data' => []
    ];
    
    // 1. Fetch About Us main content
    $aboutStmt = $conn->query("
        SELECT 
            page_title,
            page_subtitle,
            quote_text,
            quote_subtext,
            about_content
        FROM cms_about_us
        WHERE id = 1
        LIMIT 1
    ");
    $response['data']['about_us'] = $aboutStmt->fetch(PDO::FETCH_ASSOC);
    
    // 2. Fetch Vision & Mission
    $visionStmt = $conn->query("
        SELECT 
            section_title,
            section_subtitle,
            vision_content,
            mission_content
        FROM cms_vision_mission
        WHERE id = 1
        LIMIT 1
    ");
    $response['data']['vision_mission'] = $visionStmt->fetch(PDO::FETCH_ASSOC);
    
    // 3. Fetch Leadership section
    $leadershipStmt = $conn->query("
        SELECT 
            leadership_title,
            leadership_subtitle
        FROM cms_leadership
        WHERE id = 1
        LIMIT 1
    ");
    $response['data']['leadership'] = $leadershipStmt->fetch(PDO::FETCH_ASSOC);
    
    // 4. Fetch Values (only active, ordered by view_order)
    $valuesStmt = $conn->query("
        SELECT 
            id,
            title,
            subtitle,
            icon_path,
            view_order
        FROM cms_values
        WHERE is_active = 1
        ORDER BY view_order ASC, id ASC
    ");
    $response['data']['values'] = $valuesStmt->fetchAll(PDO::FETCH_ASSOC);
    $response['data']['values_count'] = count($response['data']['values']);
    
    // 5. Fetch Team Members (only active, ordered by view_order)
    $teamStmt = $conn->query("
        SELECT 
            id,
            name,
            designation,
            description,
            photo_path,
            view_order
        FROM cms_team_members
        WHERE is_active = 1
        ORDER BY view_order ASC, id ASC
    ");
    $response['data']['team_members'] = $teamStmt->fetchAll(PDO::FETCH_ASSOC);
    $response['data']['team_members_count'] = count($response['data']['team_members']);
    
    // Success response
    http_response_code(200);
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}