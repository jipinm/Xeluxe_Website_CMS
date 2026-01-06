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
    BASE_URL . '/assets/ckeditor/ckeditor.js',
    'https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/min/dropzone.min.js',
    BASE_URL . '/assets/js/media-library.js',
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
                        <button class="nav-link" id="subcategories-tab" data-bs-toggle="tab" data-bs-target="#subcategories" type="button" role="tab">
                            <i class="fas fa-folder-open me-2"></i>Sub-categories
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
                                        <th>Category Name</th>
                                        <th width="100">Status</th>
                                        <th width="150">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="categoriesTableBody">
                                    <tr>
                                        <td colspan="4" class="text-center text-muted">
                                            <i class="fas fa-spinner fa-spin me-2"></i>Loading categories...
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Sub-categories Tab -->
                    <div class="tab-pane fade" id="subcategories" role="tabpanel">
                        <div class="mb-3 d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Service Sub-categories</h5>
                            <button type="button" class="btn btn-primary" id="addSubcategoryBtn">
                                <i class="fas fa-plus me-2"></i>Add Sub-category
                            </button>
                        </div>
                        
                        <div id="subcategoriesTableContainer">
                            <table class="table table-hover" id="subcategoriesTable">
                                <thead>
                                    <tr>
                                        <th width="50">Order</th>
                                        <th>Sub-category Name</th>
                                        <th>Parent Category</th>
                                        <th width="100">Status</th>
                                        <th width="150">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="subcategoriesTableBody">
                                    <tr>
                                        <td colspan="5" class="text-center text-muted">
                                            <i class="fas fa-spinner fa-spin me-2"></i>Loading sub-categories...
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
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="category_is_active" name="is_active" value="1" checked>
                        <label class="form-check-label" for="category_is_active">Active</label>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveCategoryBtn">Save Category</button>
            </div>
        </div>
    </div>
</div>

<!-- Sub-category Modal -->
<div class="modal fade" id="subcategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="subcategoryModalTitle">Add Sub-category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="subcategoryForm">
                    <input type="hidden" id="subcategory_id" name="id">
                    <div class="mb-3">
                        <label for="parent_category_id" class="form-label">Parent Category</label>
                        <select class="form-select" id="parent_category_id" name="parent_category_id" required>
                            <option value="">Select Category</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="subcategory_name" class="form-label">Sub-category Name</label>
                        <input type="text" class="form-control" id="subcategory_name" name="subcategory_name" required maxlength="255">
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="subcategory_is_active" name="is_active" value="1" checked>
                        <label class="form-check-label" for="subcategory_is_active">Active</label>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveSubcategoryBtn">Save Sub-category</button>
            </div>
        </div>
    </div>
</div>

<!-- Service Modal -->
<div class="modal fade" id="serviceModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="serviceModalTitle">Add Service</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="serviceForm">
                    <input type="hidden" id="service_id" name="id">
                    
                    <ul class="nav nav-pills mb-3" id="serviceFormTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="basic-info-tab" data-bs-toggle="pill" data-bs-target="#basic-info" type="button" role="tab">Basic Info</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="seo-info-tab" data-bs-toggle="pill" data-bs-target="#seo-info" type="button" role="tab">SEO Settings</button>
                        </li>
                    </ul>
                    
                    <div class="tab-content" id="serviceFormTabContent">
                        <!-- Basic Info Tab -->
                        <div class="tab-pane fade show active" id="basic-info" role="tabpanel">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="service_category_id" class="form-label">Category</label>
                                        <select class="form-select" id="service_category_id" name="category_id">
                                            <option value="">None</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="service_subcategory_id" class="form-label">Sub-category</label>
                                        <select class="form-select" id="service_subcategory_id" name="subcategory_id">
                                            <option value="">None</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="mb-3">
                                        <label for="service_title" class="form-label">Title</label>
                                        <input type="text" class="form-control" id="service_title" name="title" required maxlength="255">
                                    </div>
                                </div>
                                <div class="col-md-4">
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
                                <label for="service_subtitle" class="form-label">Subtitle</label>
                                <input type="text" class="form-control" id="service_subtitle" name="subtitle" maxlength="255">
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
                        </div>
                        
                        <!-- SEO Settings Tab -->
                        <div class="tab-pane fade" id="seo-info" role="tabpanel">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                Configure SEO settings for better search engine visibility.
                            </div>
                            
                            <h6 class="fw-bold mb-3">Meta Tags</h6>
                            <div class="mb-3">
                                <label for="service_meta_title" class="form-label">Meta Title</label>
                                <input type="text" class="form-control" id="service_meta_title" name="meta_title" maxlength="255">
                                <small class="text-muted">Recommended: 50-60 characters</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="service_meta_description" class="form-label">Meta Description</label>
                                <textarea class="form-control" id="service_meta_description" name="meta_description" rows="3"></textarea>
                                <small class="text-muted">Recommended: 150-160 characters</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="service_meta_keywords" class="form-label">Meta Keywords</label>
                                <input type="text" class="form-control" id="service_meta_keywords" name="meta_keywords">
                                <small class="text-muted">Comma-separated keywords</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="service_canonical_url" class="form-label">Canonical URL</label>
                                <input type="url" class="form-control" id="service_canonical_url" name="canonical_url">
                                <small class="text-muted">Full URL for canonical tag</small>
                            </div>
                            
                            <h6 class="fw-bold mb-3 mt-4">Robots Meta</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3 form-check">
                                        <input type="checkbox" class="form-check-input" id="service_robots_index" name="robots_index" value="1" checked>
                                        <label class="form-check-label" for="service_robots_index">Allow Index</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3 form-check">
                                        <input type="checkbox" class="form-check-input" id="service_robots_follow" name="robots_follow" value="1" checked>
                                        <label class="form-check-label" for="service_robots_follow">Allow Follow</label>
                                    </div>
                                </div>
                            </div>
                            
                            <h6 class="fw-bold mb-3 mt-4">Open Graph (Facebook)</h6>
                            <div class="mb-3">
                                <label for="service_og_title" class="form-label">OG Title</label>
                                <input type="text" class="form-control" id="service_og_title" name="og_title" maxlength="255">
                            </div>
                            
                            <div class="mb-3">
                                <label for="service_og_description" class="form-label">OG Description</label>
                                <textarea class="form-control" id="service_og_description" name="og_description" rows="3"></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="service_og_image" class="form-label">OG Image</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="service_og_image" name="og_image" readonly>
                                    <button type="button" class="btn btn-outline-secondary" id="browseOgImage">
                                        <i class="fas fa-folder-open"></i> Browse
                                    </button>
                                </div>
                                <small class="text-muted">Recommended: 1200x630px</small>
                            </div>
                            
                            <h6 class="fw-bold mb-3 mt-4">Twitter Card</h6>
                            <div class="mb-3">
                                <label for="service_twitter_card" class="form-label">Card Type</label>
                                <select class="form-select" id="service_twitter_card" name="twitter_card">
                                    <option value="summary">Summary</option>
                                    <option value="summary_large_image" selected>Summary Large Image</option>
                                    <option value="app">App</option>
                                    <option value="player">Player</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="service_twitter_title" class="form-label">Twitter Title</label>
                                <input type="text" class="form-control" id="service_twitter_title" name="twitter_title" maxlength="255">
                            </div>
                            
                            <div class="mb-3">
                                <label for="service_twitter_description" class="form-label">Twitter Description</label>
                                <textarea class="form-control" id="service_twitter_description" name="twitter_description" rows="3"></textarea>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveServiceBtn">Save Service</button>
            </div>
        </div>
    </div>
</div>

<!-- Media Library Modal -->
<div class="modal fade" id="mediaLibraryModal" tabindex="-1">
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
