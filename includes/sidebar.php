<?php
/**
 * Xeluxe Admin CMS - Sidebar Navigation
 */

// Prevent direct access
if (!defined('XELUXE_CMS_ACCESS')) {
    die('Direct access forbidden');
}

// Get current page for active menu highlighting
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));

// Helper function to check if menu item is active
function isMenuActive($page, $current_page, $current_dir = '') {
    if (is_array($page)) {
        return in_array($current_page, $page) || in_array($current_dir . '/' . $current_page, $page);
    }
    return $page === $current_page || $page === $current_dir . '/' . $current_page;
}
?>

<!-- Sidebar -->
<div class="col-md-3 col-lg-2 sidebar">
    <ul class="sidebar-menu">
        <!-- Dashboard -->
        <li>
            <a href="<?php echo BASE_URL; ?>/dashboard.php" 
               class="<?php echo isMenuActive('dashboard.php', $current_page) ? 'active' : ''; ?>">
                <i class="fas fa-tachometer-alt me-3"></i>
                Dashboard
            </a>
        </li>
        
        <!-- Media Library -->
        <li>
            <a href="<?php echo BASE_URL; ?>/pages/images.php" 
               class="<?php echo isMenuActive(['images.php', 'pages/images.php'], $current_page, $current_dir) ? 'active' : ''; ?>">
                <i class="fas fa-folder-open me-3"></i>
                Media Library
            </a>
        </li>
        
        <!-- About Us -->
        <li>
            <a href="<?php echo BASE_URL; ?>/pages/about-us.php" 
               class="<?php echo isMenuActive(['about-us.php', 'pages/about-us.php'], $current_page, $current_dir) ? 'active' : ''; ?>">
                <i class="fas fa-info-circle me-3"></i>
                About Us
            </a>
        </li>
        
        <!-- Services -->
        <li>
            <a href="<?php echo BASE_URL; ?>/pages/services.php" 
               class="<?php echo isMenuActive(['services.php', 'pages/services.php'], $current_page, $current_dir) ? 'active' : ''; ?>">
                <i class="fas fa-concierge-bell me-3"></i>
                Services
            </a>
        </li>
        
        <!-- Projects -->
        <li>
            <a href="<?php echo BASE_URL; ?>/pages/projects.php" 
               class="<?php echo isMenuActive(['projects.php', 'pages/projects.php'], $current_page, $current_dir) ? 'active' : ''; ?>">
                <i class="fas fa-project-diagram me-3"></i>
                Projects
            </a>
        </li>
        
        <!-- Recognization -->
        <li>
            <a href="<?php echo BASE_URL; ?>/pages/recognization.php" 
               class="<?php echo isMenuActive(['recognization.php', 'pages/recognization.php'], $current_page, $current_dir) ? 'active' : ''; ?>">
                <i class="fas fa-award me-3"></i>
                Recognization
            </a>
        </li>
        
        <!-- Clients -->
        <li>
            <a href="<?php echo BASE_URL; ?>/pages/clients.php" 
               class="<?php echo isMenuActive(['clients.php', 'pages/clients.php'], $current_page, $current_dir) ? 'active' : ''; ?>">
                <i class="fas fa-handshake me-3"></i>
                Clients
            </a>
        </li>
        
        <!-- Blog (Insights) -->
        <li>
            <a href="<?php echo BASE_URL; ?>/pages/blog.php" 
               class="<?php echo isMenuActive(['blog.php', 'pages/blog.php'], $current_page, $current_dir) ? 'active' : ''; ?>">
                <i class="fas fa-blog me-3"></i>
                Blog (Insights)
            </a>
        </li>
        
        <!-- Careers -->
        <li>
            <a href="<?php echo BASE_URL; ?>/pages/careers.php" 
               class="<?php echo isMenuActive(['careers.php', 'pages/careers.php'], $current_page, $current_dir) ? 'active' : ''; ?>">
                <i class="fas fa-briefcase me-3"></i>
                Careers
            </a>
        </li>
        
        <!-- Job Applications -->
        <li>
            <a href="<?php echo BASE_URL; ?>/pages/job-applications.php" 
               class="<?php echo isMenuActive(['job-applications.php', 'pages/job-applications.php'], $current_page, $current_dir) ? 'active' : ''; ?>">
                <i class="fas fa-file-alt me-3"></i>
                Job Applications
            </a>
        </li>
        
        <!-- Contact Enquiries -->
        <li>
            <a href="<?php echo BASE_URL; ?>/pages/contact-enquiries.php" 
               class="<?php echo isMenuActive(['contact-enquiries.php', 'pages/contact-enquiries.php'], $current_page, $current_dir) ? 'active' : ''; ?>">
                <i class="fas fa-envelope me-3"></i>
                Contact Enquiries
            </a>
        </li>
        
        <!-- Divider -->
        <li style="border-bottom: 2px solid var(--gray-300); margin: 10px 0;"></li>
        
        <!-- SEO Management -->
        <li>
            <a href="<?php echo BASE_URL; ?>/pages/seo-pages.php" 
               class="<?php echo isMenuActive(['seo-pages.php', 'pages/seo-pages.php'], $current_page, $current_dir) ? 'active' : ''; ?>">
                <i class="fas fa-search me-3"></i>
                SEO Management
            </a>
        </li>
        
        <!-- Settings -->
        <li>
            <a href="<?php echo BASE_URL; ?>/pages/settings.php" 
               class="<?php echo isMenuActive(['settings.php', 'pages/settings.php'], $current_page, $current_dir) ? 'active' : ''; ?>">
                <i class="fas fa-cog me-3"></i>
                Settings
            </a>
        </li>
        
        <!-- Change Password -->
        <li>
            <a href="<?php echo BASE_URL; ?>/pages/change-password.php" 
               class="<?php echo isMenuActive(['change-password.php', 'pages/change-password.php'], $current_page, $current_dir) ? 'active' : ''; ?>">
                <i class="fas fa-key me-3"></i>
                Change Password
            </a>
        </li>
        
        <!-- Logout -->
        <li>
            <a href="<?php echo BASE_URL; ?>/logout.php" class="logout-link">
                <i class="fas fa-sign-out-alt me-3"></i>
                Logout
            </a>
        </li>
    </ul>
</div>