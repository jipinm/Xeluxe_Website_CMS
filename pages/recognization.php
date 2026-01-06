<?php
/**
 * Xeluxe Admin CMS - Recognization Management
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
$page_title = 'Recognization Management';
$page_description = 'Manage recognitions and awards';

// Additional CSS and JS files
$additional_js = [
    BASE_URL . '/assets/js/recognization.js'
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
                    <i class="fas fa-award text-secondary me-2"></i>
                    Recognization Management
                </h4>
                
                <!-- Alert Container -->
                <div id="recognizationAlertContainer"></div>
                
                <!-- Page Settings Section -->
                <div class="card mb-4">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="fas fa-cog me-2"></i>Page Settings</h5>
                    </div>
                    <div class="card-body">
                        <form id="pageSettingsForm">
                            <div class="mb-3">
                                <label for="page_title" class="form-label">Page Title</label>
                                <input type="text" class="form-control" id="page_title" name="page_title" placeholder="Our Recognitions">
                            </div>
                            
                            <div class="mb-3">
                                <label for="page_subtitle" class="form-label">Page Subtitle</label>
                                <textarea class="form-control" id="page_subtitle" name="page_subtitle" rows="2" placeholder="Awards and certifications that demonstrate our commitment to excellence"></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Save Settings
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Recognitions List Section -->
                <div class="card">
                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-trophy me-2"></i>Recognitions</h5>
                        <button type="button" class="btn btn-primary btn-sm" id="addRecognitionBtn">
                            <i class="fas fa-plus me-2"></i>Add Recognition
                        </button>
                    </div>
                    <div class="card-body">
                        <div id="recognitionsTableContainer">
                            <table class="table table-hover" id="recognitionsTable">
                                <thead>
                                    <tr>
                                        <th width="50">Order</th>
                                        <th width="100">Image</th>
                                        <th>Recognition Title</th>
                                        <th width="200">Organization</th>
                                        <th width="100">Status</th>
                                        <th width="150">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="recognitionsTableBody">
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">
                                            <i class="fas fa-spinner fa-spin me-2"></i>Loading recognitions...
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

<!-- Recognition Modal -->
<div class="modal fade" id="recognitionModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="recognitionModalTitle">Add Recognition</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="recognitionForm">
                    <input type="hidden" id="recognition_id" name="id">
                    
                    <div class="mb-3">
                        <label for="certificate_image" class="form-label">Certificate Image <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="certificate_image" name="certificate_image" readonly required>
                            <button type="button" class="btn btn-outline-secondary" id="browseCertificateImage">
                                <i class="fas fa-folder-open"></i> Browse
                            </button>
                        </div>
                        <div id="imagePreview" class="mt-2" style="display: none;">
                            <img id="previewImg" src="" alt="Preview" class="img-thumbnail" style="max-width: 200px; max-height: 200px;">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="organization_name" class="form-label">Organization Name</label>
                        <input type="text" class="form-control" id="organization_name" name="organization_name">
                    </div>
                    
                    <div class="mb-3">
                        <label for="recognition_title" class="form-label">Recognition Title</label>
                        <input type="text" class="form-control" id="recognition_title" name="recognition_title">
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
                <button type="button" class="btn btn-primary" id="saveRecognitionBtn">Save Recognition</button>
            </div>
        </div>
    </div>
</div>

<!-- Media Library Modal -->
<div class="modal fade" id="mediaLibraryModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Select Image</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <input type="text" class="form-control" id="modalSearchFiles" placeholder="Search files...">
                </div>
                
                <div id="modalLoadingFiles" style="display: none;" class="text-center py-5">
                    <i class="fas fa-spinner fa-spin fa-3x text-secondary"></i>
                    <p class="mt-3 text-muted">Loading images...</p>
                </div>
                
                <div id="modalFilesGrid" class="row g-3" style="max-height: 500px; overflow-y: auto;">
                    <!-- Files will be loaded here -->
                </div>
                
                <div id="modalEmptyState" style="display: none;" class="text-center py-5">
                    <i class="fas fa-images fa-3x text-muted"></i>
                    <p class="mt-3 text-muted">No images found</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="selectImageBtn" disabled>Select Image</button>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
