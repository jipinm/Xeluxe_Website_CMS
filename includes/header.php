<?php
/**
 * Xeluxe Admin CMS - Header Template
 */

// Prevent direct access
if (!defined('XELUXE_CMS_ACCESS')) {
    die('Direct access forbidden');
}

// Get current user data
$user = $auth->getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="base-url" content="<?php echo BASE_URL; ?>">
    <title><?php echo isset($page_title) ? $page_title . ' - ' . APP_NAME : APP_NAME; ?></title>
    
    <?php if (isset($page_description)): ?>
    <meta name="description" content="<?php echo htmlspecialchars($page_description); ?>">
    <?php endif; ?>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?php echo ASSETS_URL; ?>/images/favicon.ico">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link href="<?php echo ASSETS_URL; ?>/css/style.css" rel="stylesheet">
    
    <?php if (isset($additional_css)): ?>
        <?php foreach ($additional_css as $css): ?>
            <link href="<?php echo $css; ?>" rel="stylesheet">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body class="dashboard-body">
    <!-- Navigation Header -->
    <nav class="navbar navbar-expand-lg">
        <div class="container-fluid">
            <!-- Brand -->
            <a class="navbar-brand" href="<?php echo BASE_URL; ?>/dashboard.php">
                <i class="fas fa-desktop me-2"></i>
                <?php echo APP_NAME; ?>
            </a>
            
            <!-- Mobile Sidebar Toggle -->
            <button class="btn btn-link text-white d-md-none" id="sidebarToggle" type="button">
                <i class="fas fa-bars"></i>
            </button>
            
            <!-- Navigation Items -->
            <div class="navbar-nav ms-auto">
                <!-- User Dropdown -->
                <div class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-user-circle me-1"></i>
                        <?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <h6 class="dropdown-header">
                                <i class="fas fa-info-circle me-2"></i>
                                Account Information
                            </h6>
                        </li>
                        <li>
                            <span class="dropdown-item-text">
                                <small>
                                    <strong>Username:</strong> <?php echo htmlspecialchars($user['username']); ?><br>
                                    <strong>Email:</strong> <?php echo htmlspecialchars($user['email'] ?: 'Not set'); ?><br>
                                    <strong>Login:</strong> <?php echo date('H:i:s', $user['login_time']); ?>
                                </small>
                            </span>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="<?php echo BASE_URL; ?>/pages/change-password.php">
                                <i class="fas fa-key me-2"></i>
                                Change Password
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item logout-link" href="<?php echo BASE_URL; ?>/logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>
                                Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>
    
    <!-- Page Content Starts Here -->
    <?php if (isset($show_page_header) && $show_page_header): ?>
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="page-header">
                    <h1 class="page-title"><?php echo $page_title ?? 'Page'; ?></h1>
                    <?php if (isset($page_description)): ?>
                        <p class="page-description"><?php echo $page_description; ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>