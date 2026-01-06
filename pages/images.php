<?php
/**
 * Xeluxe Admin CMS - Media Library (File Management)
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
$page_title = 'Media Library';
$page_description = 'Upload, browse, search, and manage your files (Images & PDFs)';

// Additional CSS and JS for file management
$additional_css = [
    'https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/dropzone.min.css'
];

$additional_js = [
    'https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/min/dropzone.min.js'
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
            
            <!-- Header Actions -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <h4>
                        <i class="fas fa-folder-open text-primary me-2"></i>
                        Media Library
                    </h4>
                </div>
                <div class="col-md-6 text-end">
                    <button class="btn btn-primary" id="uploadBtn">
                        <i class="fas fa-upload me-2"></i>
                        Upload Files
                    </button>
                    <button class="btn btn-outline-secondary ms-2" id="refreshBtn">
                        <i class="fas fa-sync-alt"></i>
                    </button>
                </div>
            </div>
            
            <!-- Search and Filter Bar -->
            <div class="stats-card mb-4">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-search"></i>
                            </span>
                            <input type="text" 
                                   class="form-control" 
                                   id="searchFiles" 
                                   placeholder="Search files by name or keywords...">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" id="filterType">
                            <option value="">All Files</option>
                            <option value="images">Images Only</option>
                            <option value="documents">PDFs Only</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <div class="btn-group w-100" role="group">
                            <input type="radio" class="btn-check" name="viewMode" id="gridView" checked>
                            <label class="btn btn-outline-secondary" for="gridView">
                                <i class="fas fa-th"></i>
                            </label>
                            <input type="radio" class="btn-check" name="viewMode" id="listView">
                            <label class="btn btn-outline-secondary" for="listView">
                                <i class="fas fa-list"></i>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Upload Area (Hidden by default) -->
            <div class="stats-card mb-4" id="uploadArea" style="display: none;">
                <h5 class="mb-3">
                    <i class="fas fa-cloud-upload-alt me-2"></i>
                    Upload Files
                </h5>
                <div class="upload-zone" id="uploadZone">
                    <div class="upload-placeholder text-center py-5" id="uploadPlaceholder">
                        <i class="fas fa-cloud-upload-alt" style="font-size: 3rem; color: var(--primary-color); opacity: 0.7;"></i>
                        <h6 class="mt-3">Drag & Drop Files Here</h6>
                        <p class="text-muted mb-3">or click to browse and select files</p>
                        <p class="small text-muted">
                            Supported formats: JPG, PNG, GIF, SVG, AVIF, PDF<br>
                            Maximum file size: <?php echo round(MAX_FILE_SIZE / 1048576, 1); ?>MB
                        </p>
                    </div>
                    <div class="upload-previews" id="uploadPreviews" style="display: none;">
                        <!-- Upload previews will appear here -->
                    </div>
                </div>
                <div class="text-end mt-3">
                    <button class="btn btn-secondary" id="cancelUpload">
                        <i class="fas fa-times me-2"></i>
                        Cancel
                    </button>
                </div>
            </div>
            
            <!-- File Statistics -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="stats-mini">
                        <div class="stats-icon bg-primary">
                            <i class="fas fa-files"></i>
                        </div>
                        <div class="stats-content">
                            <h6 class="mb-1">Total Files</h6>
                            <h4 class="mb-0" id="totalFiles">0</h4>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-mini">
                        <div class="stats-icon bg-success">
                            <i class="fas fa-images"></i>
                        </div>
                        <div class="stats-content">
                            <h6 class="mb-1">Images</h6>
                            <h4 class="mb-0" id="totalImages">0</h4>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-mini">
                        <div class="stats-icon bg-info">
                            <i class="fas fa-file-pdf"></i>
                        </div>
                        <div class="stats-content">
                            <h6 class="mb-1">Documents</h6>
                            <h4 class="mb-0" id="totalDocs">0</h4>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-mini">
                        <div class="stats-icon bg-warning">
                            <i class="fas fa-hdd"></i>
                        </div>
                        <div class="stats-content">
                            <h6 class="mb-1">Storage</h6>
                            <h4 class="mb-0" id="totalSize">0MB</h4>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- File Browser -->
            <div class="stats-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="mb-0">
                        <i class="fas fa-folder me-2"></i>
                        File Browser
                        <span class="badge bg-secondary ms-2" id="fileCount">0 files</span>
                    </h6>
                    <div class="btn-group" role="group">
                        <button class="btn btn-sm btn-outline-secondary" id="selectAllBtn">
                            <i class="fas fa-check-square me-1"></i>
                            Select All
                        </button>
                        <button class="btn btn-sm btn-outline-danger" id="deleteSelectedBtn" disabled>
                            <i class="fas fa-trash me-1"></i>
                            Delete Selected
                        </button>
                    </div>
                </div>
                
                <!-- Loading State -->
                <div class="text-center py-5" id="loadingFiles">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2 text-muted">Loading files...</p>
                </div>
                
                <!-- Empty State -->
                <div class="text-center py-5" id="emptyState" style="display: none;">
                    <i class="fas fa-folder-open" style="font-size: 4rem; opacity: 0.3; color: var(--gray-400);"></i>
                    <h6 class="mt-3 text-muted">No Files Found</h6>
                    <p class="text-muted">Upload some files to get started</p>
                    <button class="btn btn-primary" onclick="document.getElementById('uploadBtn').click()">
                        <i class="fas fa-upload me-2"></i>
                        Upload Your First File
                    </button>
                </div>
                
                <!-- Files Views Container -->
                <div class="files-views-container">
                    <!-- Files Grid View -->
                    <div id="filesGrid" class="files-grid" style="display: none;">
                        <!-- Files will be loaded here dynamically -->
                    </div>
                    
                    <!-- Files List View -->
                    <div id="filesList" class="files-list" style="display: none;">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th width="40">
                                            <input type="checkbox" id="selectAllCheckbox">
                                        </th>
                                        <th>Preview</th>
                                        <th>Name</th>
                                        <th>Type</th>
                                    <th>Size</th>
                                    <th>Modified</th>
                                    <th width="100">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="filesTableBody">
                                <!-- Files will be loaded here dynamically -->
                            </tbody>
                        </table>
                    </div>
                </div>
                </div> <!-- End files-views-container -->
            </div>
        </div>
    </div>
</div>

<!-- File Context Menu -->
<div class="context-menu" id="fileContextMenu" style="display: none;">
    <div class="context-menu-item" data-action="view">
        <i class="fas fa-eye me-2"></i>View
    </div>
    <div class="context-menu-item" data-action="download">
        <i class="fas fa-download me-2"></i>Download
    </div>
    <div class="context-menu-item" data-action="copy-url">
        <i class="fas fa-link me-2"></i>Copy URL
    </div>
    <div class="context-menu-divider"></div>
    <div class="context-menu-item text-danger" data-action="delete">
        <i class="fas fa-trash me-2"></i>Delete
    </div>
</div>

<!-- File Preview Modal -->
<div class="modal fade" id="filePreviewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="previewModalTitle">File Preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="previewModalBody">
                <!-- Preview content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <a href="#" class="btn btn-primary" id="downloadFileBtn" target="_blank">
                    <i class="fas fa-download me-2"></i>Download
                </a>
            </div>
        </div>
    </div>
</div>

<!-- CSS Styles -->
<style>
.upload-zone {
    border: 3px dashed var(--gray-300);
    border-radius: 10px;
    background: var(--gray-100);
    transition: all 0.3s ease;
    cursor: pointer;
}

.upload-placeholder {
    cursor: pointer;
    user-select: none;
}

.upload-zone:hover,
.upload-zone.dragover {
    border-color: var(--primary-color);
    background: rgba(239, 108, 0, 0.05);
}

/* Force view switching with highest priority */
.view-container {
    position: relative;
}

#filesGrid[style*="display: none"],
#filesList[style*="display: none"] {
    display: none !important;
    height: 0 !important;
    min-height: 0 !important;
    padding: 0 !important;
    margin: 0 !important;
    overflow: hidden !important;
}

/* Ensure visible containers take proper space */
#filesGrid[style*="display: grid"],
#filesGrid[style*="display: block"],
#filesList[style*="display: block"] {
    height: auto !important;
    min-height: auto !important;
}

/* Upload previews grid layout when files are added */
.upload-previews.dz-started {
    display: grid !important;
    grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)) !important;
    gap: 1rem !important;
    padding: 1rem !important;
}

.upload-zone:has(.upload-previews:not([style*="display: none"])) {
    border: 2px solid var(--primary-color) !important;
}

/* Dropzone preview styling */
.dz-preview {
    display: inline-block !important;
    margin: 0.5rem !important;
    padding: 1rem !important;
    border: 1px solid #ddd !important;
    border-radius: 8px !important;
    text-align: center !important;
    min-width: 150px !important;
    background: var(--white-color) !important;
}

.dz-preview .dz-progress {
    margin: 0.5rem 0 !important;
    height: 8px !important;
    background: #f0f0f0 !important;
    border-radius: 4px !important;
    overflow: hidden !important;
}

.dz-preview .dz-upload {
    display: block !important;
    height: 100% !important;
    background: var(--primary-color) !important;
    width: 0% !important;
    border-radius: 4px !important;
    transition: width 0.3s ease !important;
}

.dz-preview.dz-success .dz-success-mark {
    display: block !important;
    color: #28a745 !important;
    font-weight: bold !important;
}

.dz-preview.dz-error .dz-error-mark {
    display: block !important;
    color: #dc3545 !important;
    font-weight: bold !important;
}

.stats-mini {
    background: var(--white-color);
    border-radius: 8px;
    padding: 1rem;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    display: flex;
    align-items: center;
}

.stats-mini .stats-icon {
    width: 50px;
    height: 50px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    margin-right: 1rem;
    font-size: 1.2rem;
}

.stats-mini .stats-content h6 {
    color: var(--gray-600);
    margin-bottom: 0.25rem;
}

.stats-mini .stats-content h4 {
    color: var(--gray-800);
    font-weight: 700;
}

.files-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 1rem;
    width: 100%;
    max-width: 100%;
}

/* When hidden, ensure no space is taken */
.files-grid[style*="display: none"] {
    display: none !important;
    height: 0 !important;
    min-height: 0 !important;
    padding: 0 !important;
    margin: 0 !important;
    gap: 0 !important;
}

/* Ensure container doesn't constrain the grid */
#filesGrid {
    overflow: visible;
    width: 100% !important;
}

#filesGrid.files-grid {
    display: grid !important;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)) !important;
    gap: 1rem !important;
    width: 100% !important;
    max-width: 100% !important;
}

/* Force grid layout with more specificity */
div#filesGrid.files-grid {
    display: grid !important;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)) !important;
    gap: 1rem !important;
}

/* Alternative: use flexbox if grid doesn't work */
.files-flex {
    display: flex !important;
    flex-wrap: wrap !important;
    gap: 1rem !important;
}

.files-flex .file-card {
    flex: 0 1 calc(25% - 0.75rem) !important;
    min-width: 180px !important;
}

/* Responsive grid adjustments */
@media (min-width: 768px) {
    .files-grid {
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    }
}

@media (min-width: 1200px) {
    .files-grid {
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    }
}

.file-card {
    background: var(--white-color);
    border: 2px solid var(--gray-200);
    border-radius: 8px;
    padding: 1rem;
    text-align: center;
    transition: all 0.3s ease;
    cursor: pointer;
    position: relative;
    min-height: 160px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    width: 100%;
    box-sizing: border-box;
}

.file-card:hover {
    border-color: var(--primary-color);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.file-card.selected {
    border-color: var(--primary-color);
    background: rgba(239, 108, 0, 0.05);
}

.file-card .file-checkbox {
    position: absolute;
    top: 8px;
    left: 8px;
}

.file-card .file-preview {
    width: 80px;
    height: 80px;
    margin: 0 auto 1rem;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 4px;
    overflow: hidden;
}

.file-card .file-preview img {
    max-width: 100%;
    max-height: 100%;
    object-fit: cover;
}

.file-card .file-icon {
    font-size: 3rem;
    color: var(--gray-400);
}

.file-card .file-name {
    font-weight: 600;
    font-size: 0.9rem;
    margin-bottom: 0.5rem;
    word-break: break-all;
}

.file-card .file-info {
    font-size: 0.8rem;
    color: var(--gray-600);
}

.context-menu {
    position: fixed;
    background: var(--white-color);
    border: 1px solid var(--gray-300);
    border-radius: 8px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
    z-index: 1000;
    min-width: 160px;
}

.context-menu-item {
    padding: 0.75rem 1rem;
    cursor: pointer;
    transition: all 0.2s ease;
    font-size: 0.9rem;
}

.context-menu-item:hover {
    background: var(--gray-100);
}

.context-menu-divider {
    height: 1px;
    background: var(--gray-200);
    margin: 0.25rem 0;
}

.preview-image {
    max-width: 100%;
    max-height: 400px;
    object-fit: contain;
    border-radius: 4px;
}

.pdf-preview {
    text-align: center;
    padding: 2rem;
}

.pdf-preview i {
    font-size: 4rem;
    color: var(--danger-color);
    margin-bottom: 1rem;
}
</style>

<?php include '../includes/footer.php'; ?>

<script>
// Media Library JavaScript will be loaded from external file
</script>
<script src="<?php echo ASSETS_URL; ?>/js/media-library.js"></script>
