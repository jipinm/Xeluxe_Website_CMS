<?php
/**
 * Xeluxe Admin CMS - Services Management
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
$page_title = 'Services Management';
$page_description = 'Manage service categories, sub-categories, and services';

// Additional CSS and JS files
$additional_css = [
    'https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/dropzone.min.css'
];

$additional_js = [
    BASE_URL . '/assets/tinymce/js/tinymce/tinymce.min.js',
    BASE_URL . '/assets/js/tinymce-config.js',
    BASE_URL . '/assets/js/tinymce-modal-fix.js',
    'https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/min/dropzone.min.js',
    BASE_URL . '/assets/js/services.js'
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
                    <i class="fas fa-concierge-bell text-secondary me-2"></i>
                    Services Management
                </h4>
                
                <!-- Alert Container -->
                <div id="servicesAlertContainer"></div>
                
                <!-- Tabs -->
                <ul class="nav nav-tabs mb-4" id="servicesTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="categories-tab" data-bs-toggle="tab" data-bs-target="#categories" type="button" role="tab">
                            <i class="fas fa-folder me-2"></i>Categories
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="services-list-tab" data-bs-toggle="tab" data-bs-target="#services-list" type="button" role="tab">
                            <i class="fas fa-concierge-bell me-2"></i>Services
                        </button>
                    </li>
                </ul>
                
                <div class="tab-content" id="servicesTabContent">
                    <!-- Categories Tab -->
                    <div class="tab-pane fade show active" id="categories" role="tabpanel">
                        <div class="mb-3 d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Service Categories</h5>
                            <button type="button" class="btn btn-primary" id="addCategoryBtn">
                                <i class="fas fa-plus me-2"></i>Add Category
                            </button>
                        </div>
                        
                        <div id="categoriesTableContainer">
                            <table class="table table-hover" id="categoriesTable">
                                <thead>
                                    <tr>
                                        <th width="50">Order</th>
                                        <th width="100">Image</th>
                                        <th>Category Name</th>
                                        <th width="250">Description</th>
                                        <th width="100">Status</th>
                                        <th width="150">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="categoriesTableBody">
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">
                                            <i class="fas fa-spinner fa-spin me-2"></i>Loading categories...
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Services Tab -->
                    <div class="tab-pane fade" id="services-list" role="tabpanel">
                        <div class="mb-3 d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Services</h5>
                            <button type="button" class="btn btn-primary" id="addServiceBtn">
                                <i class="fas fa-plus me-2"></i>Add Service
                            </button>
                        </div>
                        
                        <div id="servicesTableContainer">
                            <table class="table table-hover" id="servicesTable">
                                <thead>
                                    <tr>
                                        <th width="50">Order</th>
                                        <th>Title</th>
                                        <th>Slug</th>
                                        <th>Category</th>
                                        <th width="100">Image</th>
                                        <th width="100">Status</th>
                                        <th width="200">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="servicesTableBody">
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">
                                            <i class="fas fa-spinner fa-spin me-2"></i>Loading services...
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
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="categoryModalTitle">Add Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="categoryForm">
                    <input type="hidden" id="category_id" name="id">
                    <div class="mb-3">
                        <label for="category_name" class="form-label">Category Name</label>
                        <input type="text" class="form-control" id="category_name" name="category_name" required maxlength="255">
                    </div>
                    <div class="mb-3">
                        <label for="category_slug" class="form-label">Slug</label>
                        <input type="text" class="form-control" id="category_slug" name="slug" maxlength="255" pattern="[a-z0-9-]+" placeholder="auto-generated-from-title">
                        <small class="text-muted">Auto-generated from title, but editable. Use lowercase letters, numbers, and hyphens only.</small>
                    </div>
                    <div class="mb-3">
                        <label for="category_short_description" class="form-label">Short Description</label>
                        <textarea class="form-control" id="category_short_description" name="short_description" rows="4"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="category_featured_image" class="form-label">Featured Image</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="category_featured_image" name="featured_image" placeholder="uploads/images/example.jpg" readonly>
                            <button type="button" class="btn btn-outline-secondary" id="browseCategoryImage">
                                <i class="fas fa-folder-open me-2"></i>Browse
                            </button>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="category_view_order" class="form-label">Display Order</label>
                                <input type="number" class="form-control" id="category_view_order" name="view_order" min="0" value="0">
                                <small class="text-muted">Lower numbers appear first</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3 form-check mt-4">
                                <input type="checkbox" class="form-check-input" id="category_is_active" name="is_active" value="1" checked>
                                <label class="form-check-label" for="category_is_active">Active</label>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveCategoryBtn">Save Category</button>
            </div>
        </div>
    </div>
</div>

<!-- Service Modal -->
<div class="modal fade" id="serviceModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="serviceModalTitle">Add Service</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="serviceForm">
                    <input type="hidden" id="service_id" name="id">
                    
                    <!-- Removed SEO tab - manage SEO via SEO Manager page -->
                    
                    <div class="tab-content" id="serviceFormTabContent">
                        <!-- Basic Info Tab -->
                        <div class="tab-pane fade show active" id="basic-info" role="tabpanel">
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="mb-3">
                                        <label for="service_category_id" class="form-label">Category <span class="text-danger">*</span></label>
                                        <select class="form-select" id="service_category_id" name="category_id" required>
                                            <option value="">Select Category</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="service_title" class="form-label">Title</label>
                                        <input type="text" class="form-control" id="service_title" name="title" required maxlength="255">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label for="service_display_order" class="form-label">Display Order</label>
                                        <input type="number" class="form-control" id="service_display_order" name="display_order" min="0" value="0">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mb-3 form-check mt-4">
                                        <input type="checkbox" class="form-check-input" id="service_is_active" name="is_active" value="1" checked>
                                        <label class="form-check-label" for="service_is_active">Active</label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="service_slug" class="form-label">Slug</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="service_slug" name="slug" maxlength="255">
                                    <button type="button" class="btn btn-outline-secondary" id="generateSlugBtn">
                                        <i class="fas fa-sync-alt"></i> Generate
                                    </button>
                                </div>
                                <small class="text-muted">URL-friendly version of the title (auto-generated)</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="service_short_description" class="form-label">Short Description</label>
                                <textarea class="form-control" id="service_short_description" name="short_description" rows="3"></textarea>
                                <small class="text-muted">Brief summary of the service</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="service_featured_image" class="form-label">Featured Image</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="service_featured_image" name="featured_image" readonly>
                                    <button type="button" class="btn btn-outline-secondary" id="browseFeaturedImage">
                                        <i class="fas fa-folder-open"></i> Browse
                                    </button>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="service_content" class="form-label">Content</label>
                                <textarea class="form-control" id="service_content" name="content" rows="12"></textarea>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveServiceBtn">Save Service</button>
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
