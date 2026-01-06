<?php
/**
 * Contact Form API
 * 
 * Handles contact form submissions from the website.
 * 
 * @endpoint POST /public-api/contact-form.php
 * @method POST
 * @content-type application/json
 * 
 * @param name (required) - Full name
 * @param email (required) - Email address
 * @param phone (required) - Phone number
 * @param company (optional) - Company name
 * @param service (optional) - Service interested in
 * @param message (required) - Message text
 */

define('XELUXE_CMS_ACCESS', true);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed. Use POST request.'
    ], JSON_PRETTY_PRINT);
    exit;
}

try {
    // Get JSON input
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid JSON format'
        ], JSON_PRETTY_PRINT);
        exit;
    }
    
    // Validate required fields
    $required_fields = ['name', 'email', 'phone', 'message'];
    $missing_fields = [];
    
    foreach ($required_fields as $field) {
        if (!isset($data[$field]) || empty(trim($data[$field]))) {
            $missing_fields[] = $field;
        }
    }
    
    if (!empty($missing_fields)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Missing required fields: ' . implode(', ', $missing_fields)
        ], JSON_PRETTY_PRINT);
        exit;
    }
    
    // Sanitize input data
    $name = trim($data['name']);
    $email = trim($data['email']);
    $phone = trim($data['phone']);
    $company = isset($data['company']) ? trim($data['company']) : null;
    $service = isset($data['service']) ? trim($data['service']) : null;
    $message = trim($data['message']);
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid email address'
        ], JSON_PRETTY_PRINT);
        exit;
    }
    
    // Validate name length
    if (strlen($name) < 2 || strlen($name) > 255) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Name must be between 2 and 255 characters'
        ], JSON_PRETTY_PRINT);
        exit;
    }
    
    // Validate message length
    if (strlen($message) < 10) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Message must be at least 10 characters long'
        ], JSON_PRETTY_PRINT);
        exit;
    }
    
    // Get client information
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
    
    // Get database instance
    $db = Database::getInstance()->getConnection();
    
    // Check for duplicate submissions (same email and message within 1 hour)
    $duplicateCheckQuery = "
        SELECT id FROM cms_contact_submissions 
        WHERE email = :email 
        AND message = :message 
        AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
        LIMIT 1
    ";
    
    $duplicateStmt = $db->prepare($duplicateCheckQuery);
    $duplicateStmt->bindValue(':email', $email, PDO::PARAM_STR);
    $duplicateStmt->bindValue(':message', $message, PDO::PARAM_STR);
    $duplicateStmt->execute();
    
    if ($duplicateStmt->fetch()) {
        http_response_code(429);
        echo json_encode([
            'success' => false,
            'message' => 'Duplicate submission detected. Please wait before submitting again.'
        ], JSON_PRETTY_PRINT);
        exit;
    }
    
    // Insert submission into database
    $insertQuery = "
        INSERT INTO cms_contact_submissions 
        (name, email, phone, company, service, message, ip_address, user_agent, created_at)
        VALUES 
        (:name, :email, :phone, :company, :service, :message, :ip_address, :user_agent, NOW())
    ";
    
    $stmt = $db->prepare($insertQuery);
    $stmt->bindValue(':name', $name, PDO::PARAM_STR);
    $stmt->bindValue(':email', $email, PDO::PARAM_STR);
    $stmt->bindValue(':phone', $phone, PDO::PARAM_STR);
    $stmt->bindValue(':company', $company, PDO::PARAM_STR);
    $stmt->bindValue(':service', $service, PDO::PARAM_STR);
    $stmt->bindValue(':message', $message, PDO::PARAM_STR);
    $stmt->bindValue(':ip_address', $ip_address, PDO::PARAM_STR);
    $stmt->bindValue(':user_agent', $user_agent, PDO::PARAM_STR);
    
    if ($stmt->execute()) {
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'Contact form submitted successfully'
        ], JSON_PRETTY_PRINT);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Failed to submit contact form'
        ], JSON_PRETTY_PRINT);
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ], JSON_PRETTY_PRINT);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An unexpected error occurred'
    ], JSON_PRETTY_PRINT);
}
