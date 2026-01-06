<?php
/**
 * Job Application API
 * 
 * Handles job applications submitted through the careers page.
 * Accepts multipart/form-data with job details and resume file.
 * 
 * @endpoint POST /public-api/apply-job.php
 * @method POST
 * @content-type multipart/form-data
 * 
 * @param job_id (required) - The ID of the job being applied for
 * @param full_name (required) - Applicant's full name
 * @param email (required) - Applicant's email address
 * @param phone (required) - Applicant's phone number
 * @param cover_letter (optional) - Cover letter text
 * @param resume (required) - Resume/CV file (PDF, DOC, DOCX, max 5MB)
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
    // Validate required fields
    $required_fields = ['job_id', 'full_name', 'email', 'phone'];
    $missing_fields = [];
    
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field]) || empty(trim($_POST[$field]))) {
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
    
    // Validate resume file
    if (!isset($_FILES['resume']) || $_FILES['resume']['error'] === UPLOAD_ERR_NO_FILE) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Resume file is required'
        ], JSON_PRETTY_PRINT);
        exit;
    }
    
    $resume = $_FILES['resume'];
    
    // Check for upload errors
    if ($resume['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'File upload error occurred'
        ], JSON_PRETTY_PRINT);
        exit;
    }
    
    // Validate file size (max 5MB)
    $max_file_size = 5 * 1024 * 1024; // 5MB in bytes
    if ($resume['size'] > $max_file_size) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Resume file size exceeds 5MB limit'
        ], JSON_PRETTY_PRINT);
        exit;
    }
    
    // Validate file type
    $allowed_extensions = ['pdf', 'doc', 'docx'];
    $file_extension = strtolower(pathinfo($resume['name'], PATHINFO_EXTENSION));
    
    if (!in_array($file_extension, $allowed_extensions)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid file type. Only PDF, DOC, and DOCX files are allowed'
        ], JSON_PRETTY_PRINT);
        exit;
    }
    
    // Validate MIME type
    $allowed_mime_types = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
    ];
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $resume['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime_type, $allowed_mime_types)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid file format'
        ], JSON_PRETTY_PRINT);
        exit;
    }
    
    // Sanitize input data
    $job_id = intval($_POST['job_id']);
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $cover_letter = isset($_POST['cover_letter']) ? trim($_POST['cover_letter']) : null;
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid email address'
        ], JSON_PRETTY_PRINT);
        exit;
    }
    
    // Get database instance
    $db = Database::getInstance()->getConnection();
    
    // Verify job exists and is active
    $jobCheckQuery = "SELECT id, title FROM cms_careers WHERE id = :job_id AND is_active = 1 AND status = 'Open'";
    $jobCheckStmt = $db->prepare($jobCheckQuery);
    $jobCheckStmt->bindValue(':job_id', $job_id, PDO::PARAM_INT);
    $jobCheckStmt->execute();
    $job = $jobCheckStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$job) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Job position not found or no longer accepting applications'
        ], JSON_PRETTY_PRINT);
        exit;
    }
    
    // Create upload directory if it doesn't exist
    $upload_dir = __DIR__ . '/../uploads/resumes/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Generate unique filename
    $unique_filename = uniqid('resume_', true) . '_' . time() . '.' . $file_extension;
    $upload_path = $upload_dir . $unique_filename;
    $relative_path = 'uploads/resumes/' . $unique_filename;
    
    // Move uploaded file
    if (!move_uploaded_file($resume['tmp_name'], $upload_path)) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Failed to save resume file'
        ], JSON_PRETTY_PRINT);
        exit;
    }
    
    // Get client information
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
    
    // Insert application into database
    $insertQuery = "
        INSERT INTO cms_job_applications 
        (job_id, full_name, email, phone, cover_letter, resume_file, ip_address, user_agent, created_at)
        VALUES 
        (:job_id, :full_name, :email, :phone, :cover_letter, :resume_file, :ip_address, :user_agent, NOW())
    ";
    
    $stmt = $db->prepare($insertQuery);
    $stmt->bindValue(':job_id', $job_id, PDO::PARAM_INT);
    $stmt->bindValue(':full_name', $full_name, PDO::PARAM_STR);
    $stmt->bindValue(':email', $email, PDO::PARAM_STR);
    $stmt->bindValue(':phone', $phone, PDO::PARAM_STR);
    $stmt->bindValue(':cover_letter', $cover_letter, PDO::PARAM_STR);
    $stmt->bindValue(':resume_file', $relative_path, PDO::PARAM_STR);
    $stmt->bindValue(':ip_address', $ip_address, PDO::PARAM_STR);
    $stmt->bindValue(':user_agent', $user_agent, PDO::PARAM_STR);
    
    if ($stmt->execute()) {
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'Application submitted successfully.',
            'data' => [
                'application_id' => (int)$db->lastInsertId(),
                'job_title' => $job['title']
            ]
        ], JSON_PRETTY_PRINT);
    } else {
        // If database insert fails, delete the uploaded file
        if (file_exists($upload_path)) {
            unlink($upload_path);
        }
        
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Failed to submit application'
        ], JSON_PRETTY_PRINT);
    }
    
} catch (PDOException $e) {
    // If database error occurs, clean up uploaded file
    if (isset($upload_path) && file_exists($upload_path)) {
        unlink($upload_path);
    }
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error occurred'
    ], JSON_PRETTY_PRINT);
} catch (Exception $e) {
    // If any error occurs, clean up uploaded file
    if (isset($upload_path) && file_exists($upload_path)) {
        unlink($upload_path);
    }
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An unexpected error occurred'
    ], JSON_PRETTY_PRINT);
}
