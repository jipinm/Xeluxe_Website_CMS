<?php
// Robust image list API
// Define access constant
define('XELUXE_CMS_ACCESS', true);

// Include configuration and dependencies
require_once '../config/config.php';
require_once '../config/cors.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

// Use the proper auth system
$auth->startSession();
if (!$auth->isLoggedIn()) {
    echo json_encode([
        'success' => false, 
        'message' => 'Not authenticated',
        'debug' => [
            'session_status' => session_status(),
            'auth_check' => 'Failed $auth->isLoggedIn()'
        ]
    ]);
    exit;
}

$images = [];

// Try multiple directory paths
$possiblePaths = [
    '../uploads/images/',
    dirname(__DIR__) . '/uploads/images/',
    __DIR__ . '/../uploads/images/'
];

$workingPath = null;
$debug = ['attempted_paths' => []];

foreach ($possiblePaths as $path) {
    $debug['attempted_paths'][] = [
        'path' => $path,
        'realpath' => realpath($path),
        'exists' => is_dir($path),
        'readable' => is_readable($path)
    ];
    
    if (is_dir($path) && is_readable($path)) {
        $workingPath = $path;
        break;
    }
}

if ($workingPath) {
    $files = glob($workingPath . '*.{jpg,jpeg,png,gif,svg,avif,webp}', GLOB_BRACE);
    $debug['found_files'] = count($files);
    $debug['sample_files'] = array_slice($files, 0, 3);
    
    foreach ($files as $file) {
        $filename = basename($file);
        
        // Build URL more reliably
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        
        // Get the base path (remove /api/images-list.php to get base)
        $scriptPath = $_SERVER['REQUEST_URI'];
        $basePath = dirname(dirname($scriptPath)); // Remove /api/images-list.php
        
        $imageUrl = $protocol . '://' . $host . $basePath . '/uploads/images/' . $filename;
        
        $images[] = [
            'name' => $filename,
            'url' => $imageUrl,
            'thumbnail' => $imageUrl
        ];
    }
} else {
    $debug['error'] = 'No readable image directory found';
}

echo json_encode([
    'success' => true,
    'images' => $images,
    'count' => count($images),
    'debug' => $debug
]);
?>