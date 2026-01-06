<?php
/**
 * Xeluxe Admin CMS - Dashboard
 * PHP Version: 8.1+
 */

// Define access constant
define('XELUXE_CMS_ACCESS', true);

// Include configuration and dependencies
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/auth.php';

// Start session and require authentication
$auth->startSession();
$auth->requireAuth();

// Get current user data
$user = $auth->getCurrentUser();

// Get database connection
$db = Database::getInstance();
$pdo = $db->getConnection();

// Get counts for stats cards
$stats = [
    'services' => 0,
    'projects' => 0,
    'blog' => 0,
    'recognitions' => 0,
    'clients' => 0,
    'careers' => 0
];

try {
    // Services count (count all rows, not just active)
    $stmt = $pdo->query("SELECT COUNT(*) FROM cms_services");
    $stats['services'] = $stmt->fetchColumn();
} catch (Exception $e) {}

try {
    // Projects count (count all rows, not just published)
    $stmt = $pdo->query("SELECT COUNT(*) FROM cms_projects");
    $stats['projects'] = $stmt->fetchColumn();
} catch (Exception $e) {}

try {
    // Blog posts count (count all rows, not just published)
    $stmt = $pdo->query("SELECT COUNT(*) FROM cms_blog_posts");
    $stats['blog'] = $stmt->fetchColumn();
} catch (Exception $e) {}

try {
    // Recognitions count (count all rows)
    $stmt = $pdo->query("SELECT COUNT(*) FROM cms_recognizations");
    $stats['recognitions'] = $stmt->fetchColumn();
} catch (Exception $e) {}

try {
    // Clients count (count all rows)
    $stmt = $pdo->query("SELECT COUNT(*) FROM cms_clients");
    $stats['clients'] = $stmt->fetchColumn();
} catch (Exception $e) {}

try {
    // Careers count (count all rows)
    $stmt = $pdo->query("SELECT COUNT(*) FROM cms_careers");
    $stats['careers'] = $stmt->fetchColumn();
} catch (Exception $e) {}

// Page title
$page_title = 'Dashboard';
$page_description = 'Welcome to the Xeluxe Admin Control Panel';

// Include header
include 'includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="col-md-9 col-lg-10 main-content">
            <!-- Welcome Card -->
            <div class="welcome-card">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h2>Welcome back, <?php echo htmlspecialchars($user['username']); ?>!</h2>
                        <p class="mb-0">
                            Manage your Xeluxe website content from this control panel. 
                            You have full access to all sections including media library and settings.
                        </p>
                    </div>
                    <div class="col-md-4 text-end">
                        <i class="fas fa-tachometer-alt" style="font-size: 4rem; opacity: 0.3;"></i>
                    </div>
                </div>
            </div>
            
            <!-- Content Stats -->
            <div class="row">
                <div class="col-12">
                    <div class="stats-card">
                        <h4 class="mb-4">
                            <i class="fas fa-chart-bar text-primary me-2"></i>
                            Content Statistics
                        </h4>
                        <div class="row">
                            <div class="col-md-4 col-lg-2 mb-3">
                                <a href="<?php echo BASE_URL; ?>/pages/services.php" class="text-decoration-none">
                                    <div class="stat-box bg-primary">
                                        <div class="stat-icon">
                                            <i class="fas fa-concierge-bell"></i>
                                        </div>
                                        <div class="stat-content">
                                            <h3><?php echo number_format($stats['services']); ?></h3>
                                            <p>Services</p>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            
                            <div class="col-md-4 col-lg-2 mb-3">
                                <a href="<?php echo BASE_URL; ?>/pages/projects.php" class="text-decoration-none">
                                    <div class="stat-box bg-success">
                                        <div class="stat-icon">
                                            <i class="fas fa-project-diagram"></i>
                                        </div>
                                        <div class="stat-content">
                                            <h3><?php echo number_format($stats['projects']); ?></h3>
                                            <p>Projects</p>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            
                            <div class="col-md-4 col-lg-2 mb-3">
                                <a href="<?php echo BASE_URL; ?>/pages/blog.php" class="text-decoration-none">
                                    <div class="stat-box bg-info">
                                        <div class="stat-icon">
                                            <i class="fas fa-blog"></i>
                                        </div>
                                        <div class="stat-content">
                                            <h3><?php echo number_format($stats['blog']); ?></h3>
                                            <p>Blog Posts</p>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            
                            <div class="col-md-4 col-lg-2 mb-3">
                                <a href="<?php echo BASE_URL; ?>/pages/recognization.php" class="text-decoration-none">
                                    <div class="stat-box bg-warning">
                                        <div class="stat-icon">
                                            <i class="fas fa-award"></i>
                                        </div>
                                        <div class="stat-content">
                                            <h3><?php echo number_format($stats['recognitions']); ?></h3>
                                            <p>Recognitions</p>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            
                            <div class="col-md-4 col-lg-2 mb-3">
                                <a href="<?php echo BASE_URL; ?>/pages/clients.php" class="text-decoration-none">
                                    <div class="stat-box bg-danger">
                                        <div class="stat-icon">
                                            <i class="fas fa-handshake"></i>
                                        </div>
                                        <div class="stat-content">
                                            <h3><?php echo number_format($stats['clients']); ?></h3>
                                            <p>Clients</p>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            
                            <div class="col-md-4 col-lg-2 mb-3">
                                <a href="<?php echo BASE_URL; ?>/pages/careers.php" class="text-decoration-none">
                                    <div class="stat-box bg-secondary">
                                        <div class="stat-icon">
                                            <i class="fas fa-briefcase"></i>
                                        </div>
                                        <div class="stat-content">
                                            <h3><?php echo number_format($stats['careers']); ?></h3>
                                            <p>Careers</p>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="row">
                <div class="col-12">
                    <div class="stats-card">
                        <h4 class="mb-4">
                            <i class="fas fa-bolt text-warning me-2"></i>
                            Quick Links
                        </h4>
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <a href="<?php echo BASE_URL; ?>/pages/images.php" class="btn btn-outline-primary w-100 py-3">
                                    <i class="fas fa-folder-open d-block mb-2" style="font-size: 2rem;"></i>
                                    <strong>Media Library</strong><br>
                                    <small>Upload & manage files</small>
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="<?php echo BASE_URL; ?>/pages/about-us.php" class="btn btn-outline-secondary w-100 py-3">
                                    <i class="fas fa-info-circle d-block mb-2" style="font-size: 2rem;"></i>
                                    <strong>About Us</strong><br>
                                    <small>Manage about content</small>
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="<?php echo BASE_URL; ?>/pages/seo-pages.php" class="btn btn-outline-dark w-100 py-3">
                                    <i class="fas fa-search d-block mb-2" style="font-size: 2rem;"></i>
                                    <strong>SEO Management</strong><br>
                                    <small>Optimize page SEO</small>
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="<?php echo BASE_URL; ?>/pages/settings.php" class="btn btn-outline-success w-100 py-3">
                                    <i class="fas fa-cog d-block mb-2" style="font-size: 2rem;"></i>
                                    <strong>Settings</strong><br>
                                    <small>Manage site settings</small>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Activity -->
            <div class="row">
                
                <div class="col-md-12">
                    <div class="stats-card">
                        <h4 class="mb-4">
                            <i class="fas fa-user text-primary me-2"></i>
                            Session Information
                        </h4>
                        <div class="mb-3">
                            <strong>Username:</strong><br>
                            <span class="text-muted"><?php echo htmlspecialchars($user['username']); ?></span>
                        </div>
                        <div class="mb-3">
                            <strong>Email:</strong><br>
                            <span class="text-muted"><?php echo htmlspecialchars($user['email'] ?: 'Not set'); ?></span>
                        </div>
                        <div class="mb-3">
                            <strong>Login Time:</strong><br>
                            <span class="text-muted"><?php echo date('Y-m-d H:i:s', $user['login_time']); ?></span>
                        </div>
                        <div class="mb-3">
                            <strong>Last Activity:</strong><br>
                            <span class="text-muted"><?php echo date('Y-m-d H:i:s', $user['last_activity']); ?></span>
                        </div>
                        <div class="mb-0">
                            <strong>Session Duration:</strong><br>
                            <span class="text-muted" id="sessionDuration">Calculating...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Dashboard Stats Boxes */
.stat-box {
    display: flex;
    align-items: center;
    padding: 1.5rem;
    border-radius: 10px;
    color: white;
    transition: all 0.3s ease;
    min-height: 100px;
}

.stat-box:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.3);
}

.stat-icon {
    font-size: 2.5rem;
    margin-right: 1rem;
    opacity: 0.8;
}

.stat-content h3 {
    font-size: 2rem;
    font-weight: bold;
    margin: 0;
    color: white;
}

.stat-content p {
    margin: 0;
    font-size: 0.9rem;
    opacity: 0.9;
    color: white;
}

.bg-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
.bg-success { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); }
.bg-info { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
.bg-warning { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
.bg-danger { background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); }
.bg-secondary { background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%); }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Update session duration
    updateSessionDuration();
    setInterval(updateSessionDuration, 1000); // Update every second
});

function updateSessionDuration() {
    const loginTime = <?php echo $user['login_time']; ?>;
    const now = Math.floor(Date.now() / 1000);
    const duration = now - loginTime;
    
    const hours = Math.floor(duration / 3600);
    const minutes = Math.floor((duration % 3600) / 60);
    const seconds = duration % 60;
    
    const durationText = `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
    document.getElementById('sessionDuration').textContent = durationText;
}
</script>

<?php include 'includes/footer.php'; ?>