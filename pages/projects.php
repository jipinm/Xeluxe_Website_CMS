<?php
/**
 * Xeluxe Admin CMS - Projects Management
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
$page_title = 'Projects Management';
$page_description = 'Manage project categories (sectors) and projects';

// Additional CSS and JS files
$additional_css = [
    'https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/dropzone.min.css'
];

$additional_js = [
    BASE_URL . '/assets/tinymce/js/tinymce/tinymce.min.js',
    BASE_URL . '/assets/js/tinymce-config.js',
    BASE_URL . '/assets/js/tinymce-modal-fix.js',
    'https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/min/dropzone.min.js',
    BASE_URL . '/assets/js/projects.js'
];

// Include header
include '../includes/header.php';
?>

<style>
.gallery-item {
    transition: all 0.3s ease;
}
.gallery-item:hover {
    transform: translateY(-5px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.2);
}
.gallery-item img {
    border-radius: 0.25rem 0.25rem 0 0;
}
[draggable="true"] {
    user-select: none;
}
[draggable="true"]:active {
    cursor: grabbing !important;
}
</style>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php include '../includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="col-md-9 col-lg-10 main-content">
            <div class="stats-card">
                <h4 class="mb-4">
                    <i class="fas fa-project-diagram text-secondary me-2"></i>
                    Projects Management
                </h4>
                
                <!-- Alert Container -->
                <div id="projectsAlertContainer"></div>
                
                <!-- Tabs -->
                <ul class="nav nav-tabs mb-4" id="projectsTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="categories-tab" data-bs-toggle="tab" data-bs-target="#categories" type="button" role="tab">
                            <i class="fas fa-layer-group me-2"></i>Sectors
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="projects-list-tab" data-bs-toggle="tab" data-bs-target="#projects-list" type="button" role="tab">
                            <i class="fas fa-project-diagram me-2"></i>Projects
                        </button>
                    </li>
                </ul>
                
                <div class="tab-content" id="projectsTabContent">
                    <!-- Categories (Sectors) Tab -->
                    <div class="tab-pane fade show active" id="categories" role="tabpanel">
                        <div class="mb-3 d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Project Categories (Sectors)</h5>
                            <button type="button" class="btn btn-primary" id="addCategoryBtn">
                                <i class="fas fa-plus me-2"></i>Add Sector
                            </button>
                        </div>
                        
                        <div id="categoriesTableContainer">
                            <table class="table table-hover" id="categoriesTable">
                                <thead>
                                    <tr>
                                        <th width="50">Order</th>
                                        <th width="100">Image</th>
                                        <th>Sector Name</th>
                                        <th width="250">Description</th>
                                        <th width="100">Featured</th>
                                        <th width="100">Status</th>
                                        <th width="150">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="categoriesTableBody">
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">
                                            <i class="fas fa-spinner fa-spin me-2"></i>Loading sectors...
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Projects Tab -->
                    <div class="tab-pane fade" id="projects-list" role="tabpanel">
                        <div class="mb-3 d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Projects</h5>
                            <button type="button" class="btn btn-primary" id="addProjectBtn">
                                <i class="fas fa-plus me-2"></i>Add Project
                            </button>
                        </div>
                        
                        <div id="projectsTableContainer">
                            <table class="table table-hover" id="projectsTable">
                                <thead>
                                    <tr>
                                        <th width="50">Order</th>
                                        <th>Title</th>
                                        <th width="150">Slug</th>
                                        <th width="150">Sector</th>
                                        <th width="80">Image</th>
                                        <th width="80">Featured</th>
                                        <th width="100">Status</th>
                                        <th width="150">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="projectsTableBody">
                                    <tr>
                                        <td colspan="8" class="text-center text-muted">
                                            <i class="fas fa-spinner fa-spin me-2"></i>Loading projects...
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

<!-- Category Modal -->
<div class="modal fade" id="categoryModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="categoryModalTitle">Add Sector</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="categoryForm">
                    <input type="hidden" id="category_id" name="id">
                    
                    <div class="mb-3">
                        <label for="category_name" class="form-label">Sector Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="category_name" name="category_name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="category_slug" class="form-label">Slug</label>
                        <input type="text" class="form-control" id="category_slug" name="slug" maxlength="255" pattern="[a-z0-9-]+" placeholder="auto-generated-from-name">
                        <small class="text-muted">Auto-generated from name, but editable. Use lowercase letters, numbers, and hyphens only.</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="category_featured_image" class="form-label">Featured Image</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="category_featured_image" name="featured_image" readonly>
                            <button type="button" class="btn btn-outline-secondary" id="browseCategoryImage">
                                <i class="fas fa-folder-open"></i> Browse
                            </button>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="category_short_description" class="form-label">Short Description</label>
                        <textarea class="form-control" id="category_short_description" name="short_description" rows="4"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="category_description" class="form-label">Full Description</label>
                        <textarea class="form-control" id="category_description" name="description" rows="10"></textarea>
                        <small class="text-muted">Detailed description with rich text formatting</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="category_view_order" class="form-label">Display Order</label>
                        <input type="number" class="form-control" id="category_view_order" name="view_order" value="0">
                    </div>
                    
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="category_is_active" name="is_active" value="1" checked>
                        <label class="form-check-label" for="category_is_active">Active</label>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveCategoryBtn">Save Sector</button>
            </div>
        </div>
    </div>
</div>

<!-- Project Modal -->
<div class="modal fade" id="projectModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="projectModalTitle">Add Project</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <ul class="nav nav-tabs mb-3" id="projectTabList" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="basic-tab" data-bs-toggle="tab" data-bs-target="#basic" type="button" role="tab">
                            Basic Info
                        </button>
                    </li>
                </ul>
                <!-- SEO tab removed - manage SEO via SEO Manager page -->
                
                <div class="tab-content" id="projectTabContent">
                    <!-- Basic Info Tab -->
                    <div class="tab-pane fade show active" id="basic" role="tabpanel">
                        <form id="projectForm">
                            <input type="hidden" id="project_id" name="id">
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="project_category_id" class="form-label">Sector</label>
                                        <select class="form-select" id="project_category_id" name="category_id">
                                            <option value="">Select</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="project_view_order" class="form-label">Display Order</label>
                                        <input type="number" class="form-control" id="project_view_order" name="view_order" value="0">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="project_title" class="form-label">Title <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="project_title" name="title" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="project_slug" class="form-label">Slug <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="project_slug" name="slug" required>
                                    <button type="button" class="btn btn-outline-secondary" id="generateSlugBtn">
                                        <i class="fas fa-magic"></i> Generate
                                    </button>
                                </div>
                                <small class="text-muted">URL-friendly version of the title</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="project_short_description" class="form-label">Short Description</label>
                                <textarea class="form-control" id="project_short_description" name="short_description" rows="3" maxlength="500"></textarea>
                                <small class="text-muted">Brief summary of the project (max 500 characters)</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="project_location" class="form-label">Project Location</label>
                                <input type="text" class="form-control" id="project_location" name="location" placeholder="e.g., Dubai, UAE">
                                <small class="text-muted">City, Country or specific location</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="project_featured_image" class="form-label">Featured Image</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="project_featured_image" name="featured_image" readonly>
                                    <button type="button" class="btn btn-outline-secondary" id="browseFeaturedImage">
                                        <i class="fas fa-folder-open"></i> Browse
                                    </button>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="project_content" class="form-label">Content</label>
                                <textarea class="form-control" id="project_content" name="content" rows="12"></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="project_gallery_images" class="form-label">Project Gallery</label>
                                <div class="input-group mb-2">
                                    <input type="hidden" id="project_gallery_images" name="gallery_images">
                                    <button type="button" class="btn btn-outline-primary" id="browseGalleryImages">
                                        <i class="fas fa-images me-2"></i>Browse Gallery Images
                                    </button>
                                </div>
                                <small class="text-muted">Click to select multiple images. Drag to reorder, click × to remove.</small>
                                
                                <!-- Gallery Preview Grid -->
                                <div id="galleryPreviewContainer" class="mt-3" style="display: none;">
                                    <div id="galleryPreviewGrid" class="row g-2"></div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-check mb-3">
                                        <input type="checkbox" class="form-check-input" id="project_is_featured" name="is_featured" value="1">
                                        <label class="form-check-label" for="project_is_featured">
                                            <i class="fas fa-star text-warning me-1"></i>Featured Project
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check mb-3">
                                        <input type="checkbox" class="form-check-input" id="project_is_active" name="is_active" value="1" checked>
                                        <label class="form-check-label" for="project_is_active">Active</label>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                    
                    <!-- SEO Settings Tab removed - manage SEO via SEO Manager page -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveProjectBtn">Save Project</button>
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
