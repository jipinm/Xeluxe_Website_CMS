<?php
/**
 * Xeluxe Admin CMS - CORS Configuration
 * Cross-Origin Resource Sharing settings for frontend applications
 */

// Prevent direct access
if (!defined('XELUXE_CMS_ACCESS')) {
    die('Direct access not permitted');
}

/**
 * Allowed origins for CORS requests
 * Add your frontend development and production domains here
 */
$allowedOrigins = [
    'http://localhost:5173',
    'http://localhost:5174',
    'http://localhost:5175',
    'https://xeluxefiresafety.com',
    'https://xeluxe.myprojectdemo.live'
];

/**
 * Check if request is to public API (no authentication required)
 */
function isPublicApiRequest() {
    $requestUri = $_SERVER['REQUEST_URI'] ?? '';
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    
    // Check if the request is from /public-api/ directory
    return (strpos($requestUri, '/public-api/') !== false || strpos($scriptName, '/public-api/') !== false);
}

/**
 * Apply CORS headers
 */
function applyCorsHeaders($allowedOrigins = []) {
    // Get the origin of the request
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    
    // Public APIs: Allow all origins (no credentials needed)
    if (isPublicApiRequest()) {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Accept, Origin');
        header('Access-Control-Max-Age: 86400'); // Cache preflight for 24 hours
    } else {
        // Admin APIs: Whitelist specific origins with credentials
        if (in_array($origin, $allowedOrigins)) {
            header("Access-Control-Allow-Origin: $origin");
            header('Access-Control-Allow-Credentials: true');
            header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept, Origin');
            header('Access-Control-Max-Age: 86400');
        }
    }
    
    // Handle preflight OPTIONS request
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit();
    }
}

// Apply CORS headers immediately
applyCorsHeaders($allowedOrigins);
