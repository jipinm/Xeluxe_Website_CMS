<?php
/**
 * Xeluxe Admin CMS - Clients Management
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
$page_title = 'Clients Management';
$page_description = 'Manage clients and partners';

// Additional CSS and JS files
$additional_js = [
    BASE_URL . '/assets/js/clients.js'
];

// Include header
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php include '../includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="col-md-9 col-lg-10 main-content">
            <div class="stats-card">
                <h4 class="mb-4">
                    <i class="fas fa-handshake text-secondary me-2"></i>
                    Clients Management
                </h4>
                
                <!-- Alert Container -->
                <div id="clientsAlertContainer"></div>
                
                <!-- Page Settings Section -->
                <div class="card mb-4">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="fas fa-cog me-2"></i>Page Settings</h5>
                    </div>
                    <div class="card-body">
                        <form id="pageSettingsForm">
                            <div class="mb-3">
                                <label for="page_title" class="form-label">Page Title</label>
                                <input type="text" class="form-control" id="page_title" name="page_title" placeholder="Our Clients">
                            </div>
                            
                            <div class="mb-3">
                                <label for="page_subtitle" class="form-label">Page Subtitle</label>
                                <textarea class="form-control" id="page_subtitle" name="page_subtitle" rows="2" placeholder="Trusted partners who believe in our vision"></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Save Settings
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Clients List Section -->
                <div class="card">
                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-users me-2"></i>Clients</h5>
                        <button type="button" class="btn btn-primary btn-sm" id="addClientBtn">
                            <i class="fas fa-plus me-2"></i>Add Client
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Order</th>
                                        <th>Logo</th>
                                        <th>Client Name</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="clientsTableBody">
                                    <tr>
                                        <td colspan="5" class="text-center">
                                            <div class="spinner-border text-primary" role="status">
                                                <span class="visually-hidden">Loading...</span>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Client Modal -->
<div class="modal fade" id="clientModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="clientModalTitle">Add Client</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="clientForm">
                    <input type="hidden" id="client_id" name="id">
                    
                    <div class="mb-3">
                        <label for="client_image" class="form-label">Client Logo <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="client_image" name="client_image" readonly required>
                            <button type="button" class="btn btn-outline-secondary" id="browseClientImage">
                                <i class="fas fa-folder-open"></i> Browse
                            </button>
                        </div>
                        <div id="imagePreview" class="mt-2" style="display: none;">
                            <img id="previewImg" src="" alt="Preview" class="img-thumbnail" style="max-width: 200px; max-height: 200px;">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="client_name" class="form-label">Client Name</label>
                        <input type="text" class="form-control" id="client_name" name="client_name">
                    </div>
                    
                    <div class="mb-3">
                        <label for="view_order" class="form-label">Display Order</label>
                        <input type="number" class="form-control" id="view_order" name="view_order" value="0">
                    </div>
                    
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="is_active" name="is_active" value="1" checked>
                        <label class="form-check-label" for="is_active">Active</label>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveClientBtn">Save Client</button>
            </div>
        </div>
    </div>
</div>

<!-- Media Library Modal -->
<div class="modal fade" id="mediaLibraryModal" tabindex="-1" style="z-index: 100000;">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Media Library</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <input type="text" class="form-control" id="modalSearchFiles" placeholder="Search files...">
                </div>
                
                <div id="modalLoadingFiles" class="text-center py-5" style="display: none;">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
                
                <div id="modalFilesGrid" class="row g-3" style="display: none; flex-wrap: wrap; max-height: 500px; overflow-y: auto;"></div>
                
                <div id="modalEmptyState" class="text-center py-5 text-muted" style="display: none;">
                    <i class="fas fa-folder-open fa-3x mb-3"></i>
                    <p>No files found</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="selectImageBtn" disabled>
                    <i class="fas fa-check me-2"></i>Select Image
                </button>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
