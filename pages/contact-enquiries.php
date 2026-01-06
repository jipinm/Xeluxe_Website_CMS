<?php
/**
 * Xeluxe Admin CMS - Contact Enquiries Management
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
$page_title = 'Contact Enquiries';
$page_description = 'View and manage contact form submissions';

// Additional JS files
$additional_js = [
    BASE_URL . '/assets/js/contact-enquiries.js'
];

// Include header
include '../includes/header.php';

// Get database instance
$db = Database::getInstance()->getConnection();

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build WHERE clause
$whereConditions = [];
$params = [];

if ($status_filter !== 'all' && !empty($status_filter)) {
    $whereConditions[] = 'status = :status';
    $params[':status'] = $status_filter;
}

if (!empty($search)) {
    $whereConditions[] = '(name LIKE :search OR email LIKE :search OR phone LIKE :search OR COALESCE(company, "") LIKE :search)';
    $params[':search'] = '%' . $search . '%';
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

// Fetch submissions
$query = "
    SELECT *
    FROM cms_contact_submissions
    {$whereClause}
    ORDER BY created_at DESC
";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value, PDO::PARAM_STR);
}
$stmt->execute();
$submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$statsQuery = "
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'New' THEN 1 ELSE 0 END) as new_count,
        SUM(CASE WHEN status = 'Read' THEN 1 ELSE 0 END) as read_count,
        SUM(CASE WHEN status = 'Replied' THEN 1 ELSE 0 END) as replied_count,
        SUM(CASE WHEN status = 'Archived' THEN 1 ELSE 0 END) as archived_count
    FROM cms_contact_submissions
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
                    <i class="fas fa-envelope text-secondary me-2"></i>
                    Contact Enquiries
                </h4>
                
                <!-- Alert Container -->
                <div id="enquiriesAlertContainer"></div>
                
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="text-primary"><?php echo $stats['total']; ?></h5>
                                <small class="text-muted">Total</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="text-warning"><?php echo $stats['new_count']; ?></h5>
                                <small class="text-muted">New</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="text-info"><?php echo $stats['read_count']; ?></h5>
                                <small class="text-muted">Read</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="text-success"><?php echo $stats['replied_count']; ?></h5>
                                <small class="text-muted">Replied</small>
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
                                    <option value="New" <?php echo $status_filter === 'New' ? 'selected' : ''; ?>>New</option>
                                    <option value="Read" <?php echo $status_filter === 'Read' ? 'selected' : ''; ?>>Read</option>
                                    <option value="Replied" <?php echo $status_filter === 'Replied' ? 'selected' : ''; ?>>Replied</option>
                                    <option value="Archived" <?php echo $status_filter === 'Archived' ? 'selected' : ''; ?>>Archived</option>
                                </select>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label">Search</label>
                                <input type="text" name="search" class="form-control" placeholder="Name, Email, Phone, or Company" value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-filter me-2"></i>Filter
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Enquiries Table -->
                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="fas fa-list me-2"></i>Contact Submissions (<?php echo count($submissions); ?>)</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover" id="enquiriesTable">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Contact Info</th>
                                        <th>Company</th>
                                        <th>Service</th>
                                        <th>Status</th>
                                        <th>Submitted</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($submissions)): ?>
                                        <tr>
                                            <td colspan="8" class="text-center text-muted py-4">
                                                <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                                                No enquiries found
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($submissions as $sub): ?>
                                            <tr>
                                                <td><?php echo $sub['id']; ?></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($sub['name']); ?></strong>
                                                </td>
                                                <td>
                                                    <small class="d-block"><?php echo htmlspecialchars($sub['email']); ?></small>
                                                    <small class="text-muted"><?php echo htmlspecialchars($sub['phone']); ?></small>
                                                </td>
                                                <td><?php echo htmlspecialchars($sub['company'] ?? '-'); ?></td>
                                                <td><?php echo htmlspecialchars($sub['service'] ?? '-'); ?></td>
                                                <td>
                                                    <?php
                                                    $statusColors = [
                                                        'New' => 'warning',
                                                        'Read' => 'info',
                                                        'Replied' => 'success',
                                                        'Archived' => 'secondary'
                                                    ];
                                                    $statusColor = $statusColors[$sub['status']] ?? 'secondary';
                                                    ?>
                                                    <span class="badge bg-<?php echo $statusColor; ?>">
                                                        <?php echo $sub['status']; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <small><?php echo date('M d, Y', strtotime($sub['created_at'])); ?></small><br>
                                                    <small class="text-muted"><?php echo date('h:i A', strtotime($sub['created_at'])); ?></small>
                                                </td>
                                                <td>
                                                    <button class="btn btn-sm btn-primary view-enquiry" 
                                                            data-id="<?php echo $sub['id']; ?>"
                                                            title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-info update-status" 
                                                            data-id="<?php echo $sub['id']; ?>"
                                                            data-status="<?php echo $sub['status']; ?>"
                                                            title="Update Status">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-danger delete-enquiry" 
                                                            data-id="<?php echo $sub['id']; ?>"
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

<!-- View Enquiry Modal -->
<div class="modal fade" id="viewEnquiryModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Enquiry Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="enquiryDetailsContent">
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
                <h5 class="modal-title">Update Enquiry Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="updateStatusForm">
                    <input type="hidden" id="statusEnquiryId" name="enquiry_id">
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" id="enquiryStatus" name="status" required>
                            <option value="New">New</option>
                            <option value="Read">Read</option>
                            <option value="Replied">Replied</option>
                            <option value="Archived">Archived</option>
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
