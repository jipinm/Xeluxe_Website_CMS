<?php
/**
 * Xeluxe Admin CMS - Logout
 * PHP Version: 8.1+
 */

// Define access constant
define('XELUXE_CMS_ACCESS', true);

// Include configuration and dependencies
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/auth.php';

// Start session
$auth->startSession();

// Logout user
$auth->logout();

// Redirect to login page with logout message
header('Location: ' . BASE_URL . '/?logout=1');
exit();
?>