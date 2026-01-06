<?php
/**
 * Xeluxe Admin CMS - Job Applications Management
 * PHP Version: 8.1+
 */

// Define access constant
define('XELUXE_CMS_ACCESS', true);

// Include configuration and dependencies
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';

// Start session and require authentication
$auth->startSession();
$auth->requireAuth();

// Page title
$page_title = 'Job Applications';
$page_description = 'View and manage job applications';

// Additional JS files
$additional_js = [
    BASE_URL . '/assets/js/job-applications.js'
];

// Include header
include '../includes/header.php';

// Get database instance
$db = Database::getInstance()->getConnection();

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$job_filter = isset($_GET['job_id']) ? intval($_GET['job_id']) : 0;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build WHERE clause
$whereConditions = [];
$params = [];

if ($status_filter !== 'all') {
    $whereConditions[] = 'ja.application_status = :status';
    $params[':status'] = $status_filter;
}

if ($job_filter > 0) {
    $whereConditions[] = 'ja.job_id = :job_id';
    $params[':job_id'] = $job_filter;
}

if (!empty($search)) {
    $whereConditions[] = '(ja.full_name LIKE :search OR ja.email LIKE :search OR ja.phone LIKE :search)';
    $params[':search'] = '%' . $search . '%';
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Fetch applications
$query = "
    SELECT 
        ja.*,
        c.title as job_title,
        c.slug as job_slug,
        d.name as department_name,
        l.name as location_name
    FROM cms_job_applications ja
    LEFT JOIN cms_careers c ON ja.job_id = c.id
    LEFT JOIN cms_departments d ON c.department_id = d.id
    LEFT JOIN cms_locations l ON c.location_id = l.id
    {$whereClause}
    ORDER BY ja.created_at DESC
";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all jobs for filter dropdown
$jobsQuery = "SELECT id, title FROM cms_careers WHERE is_active = 1 ORDER BY title ASC";
$jobsStmt = $db->prepare($jobsQuery);
$jobsStmt->execute();
$jobs = $jobsStmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$statsQuery = "
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN application_status = 'Pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN application_status = 'Reviewed' THEN 1 ELSE 0 END) as reviewed,
        SUM(CASE WHEN application_status = 'Shortlisted' THEN 1 ELSE 0 END) as shortlisted,
        SUM(CASE WHEN application_status = 'Rejected' THEN 1 ELSE 0 END) as rejected,
        SUM(CASE WHEN application_status = 'Hired' THEN 1 ELSE 0 END) as hired
    FROM cms_job_applications
";
$statsStmt = $db->prepare($statsQuery);
$statsStmt->execute();
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php include '../includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="col-md-9 col-lg-10 main-content">
            <div class="stats-card">
                <h4 class="mb-4">
                    <i class="fas fa-file-alt text-secondary me-2"></i>
                    Job Applications
                </h4>
                
                <!-- Alert Container -->
                <div id="applicationsAlertContainer"></div>
                
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-2">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="text-primary"><?php echo $stats['total']; ?></h5>
                                <small class="text-muted">Total</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="text-warning"><?php echo $stats['pending']; ?></h5>
                                <small class="text-muted">Pending</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="text-info"><?php echo $stats['reviewed']; ?></h5>
                                <small class="text-muted">Reviewed</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="text-success"><?php echo $stats['shortlisted']; ?></h5>
                                <small class="text-muted">Shortlisted</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="text-danger"><?php echo $stats['rejected']; ?></h5>
                                <small class="text-muted">Rejected</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="text-dark"><?php echo $stats['hired']; ?></h5>
                                <small class="text-muted">Hired</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" action="" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select">
                                    <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                                    <option value="Pending" <?php echo $status_filter === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="Reviewed" <?php echo $status_filter === 'Reviewed' ? 'selected' : ''; ?>>Reviewed</option>
                                    <option value="Shortlisted" <?php echo $status_filter === 'Shortlisted' ? 'selected' : ''; ?>>Shortlisted</option>
                                    <option value="Rejected" <?php echo $status_filter === 'Rejected' ? 'selected' : ''; ?>>Rejected</option>
                                    <option value="Hired" <?php echo $status_filter === 'Hired' ? 'selected' : ''; ?>>Hired</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Job Position</label>
                                <select name="job_id" class="form-select">
                                    <option value="0">All Positions</option>
                                    <?php foreach ($jobs as $job): ?>
                                        <option value="<?php echo $job['id']; ?>" <?php echo $job_filter === $job['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($job['title']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Search</label>
                                <input type="text" name="search" class="form-control" placeholder="Name, Email, or Phone" value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-filter me-2"></i>Filter
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Applications Table -->
                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Applications (<?php echo count($applications); ?>)</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover" id="applicationsTable">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Applicant</th>
                                        <th>Contact</th>
                                        <th>Job Position</th>
                                        <th>Department</th>
                                        <th>Location</th>
                                        <th>Status</th>
                                        <th>Applied Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($applications)): ?>
                                        <tr>
                                            <td colspan="9" class="text-center text-muted py-4">
                                                <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                                No applications found
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($applications as $app): ?>
                                            <tr>
                                                <td><?php echo $app['id']; ?></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($app['full_name']); ?></strong>
                                                </td>
                                                <td>
                                                    <small class="d-block"><?php echo htmlspecialchars($app['email']); ?></small>
                                                    <small class="text-muted"><?php echo htmlspecialchars($app['phone']); ?></small>
                                                </td>
                                                <td><?php echo htmlspecialchars($app['job_title']); ?></td>
                                                <td><?php echo htmlspecialchars($app['department_name'] ?? '-'); ?></td>
                                                <td><?php echo htmlspecialchars($app['location_name'] ?? '-'); ?></td>
                                                <td>
                                                    <?php
                                                    $statusColors = [
                                                        'Pending' => 'warning',
                                                        'Reviewed' => 'info',
                                                        'Shortlisted' => 'success',
                                                        'Rejected' => 'danger',
                                                        'Hired' => 'dark'
                                                    ];
                                                    $statusColor = $statusColors[$app['application_status']] ?? 'secondary';
                                                    ?>
                                                    <span class="badge bg-<?php echo $statusColor; ?>">
                                                        <?php echo $app['application_status']; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <small><?php echo date('M d, Y', strtotime($app['created_at'])); ?></small><br>
                                                    <small class="text-muted"><?php echo date('h:i A', strtotime($app['created_at'])); ?></small>
                                                </td>
                                                <td>
                                                    <button class="btn btn-sm btn-primary view-application" 
                                                            data-id="<?php echo $app['id']; ?>"
                                                            title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-info update-status" 
                                                            data-id="<?php echo $app['id']; ?>"
                                                            data-status="<?php echo $app['application_status']; ?>"
                                                            title="Update Status">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <a href="<?php echo BASE_URL . '/' . $app['resume_file']; ?>" 
                                                       class="btn btn-sm btn-success" 
                                                       target="_blank"
                                                       title="Download Resume">
                                                        <i class="fas fa-download"></i>
                                                    </a>
                                                    <button class="btn btn-sm btn-danger delete-application" 
                                                            data-id="<?php echo $app['id']; ?>"
                                                            title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- View Application Modal -->
<div class="modal fade" id="viewApplicationModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Application Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="applicationDetailsContent">
                <!-- Content will be loaded via JavaScript -->
            </div>
        </div>
    </div>
</div>

<!-- Update Status Modal -->
<div class="modal fade" id="updateStatusModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Application Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="updateStatusForm">
                    <input type="hidden" id="statusApplicationId" name="application_id">
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" id="applicationStatus" name="status" required>
                            <option value="Pending">Pending</option>
                            <option value="Reviewed">Reviewed</option>
                            <option value="Shortlisted">Shortlisted</option>
                            <option value="Rejected">Rejected</option>
                            <option value="Hired">Hired</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveStatusBtn">Update Status</button>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
