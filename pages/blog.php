<?php
/**
 * Xeluxe Admin CMS - Blog (Insights) Management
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
$page_title = 'Blog Management';
$page_description = 'Manage blog posts and insights';

// Additional CSS and JS files
$additional_js = [
    BASE_URL . '/assets/tinymce/js/tinymce/tinymce.min.js',
    BASE_URL . '/assets/js/tinymce-config.js',
    BASE_URL . '/assets/js/tinymce-modal-fix.js',
    BASE_URL . '/assets/js/tinymce-bootstrap-plugins.js',
    BASE_URL . '/assets/js/blog.js'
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
                    <i class="fas fa-blog text-secondary me-2"></i>
                    Blog (Insights) Management
                </h4>
                
                <!-- Alert Container -->
                <div id="blogAlertContainer"></div>
                
                <!-- Page Settings Section -->
                <div class="card mb-4">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="fas fa-cog me-2"></i>Page Settings</h5>
                    </div>
                    <div class="card-body">
                        <form id="pageSettingsForm">
                            <div class="mb-3">
                                <label for="page_title" class="form-label">Page Title</label>
                                <input type="text" class="form-control" id="page_title" name="page_title" placeholder="Insights">
                            </div>
                            
                            <div class="mb-3">
                                <label for="page_subtitle" class="form-label">Page Subtitle</label>
                                <textarea class="form-control" id="page_subtitle" name="page_subtitle" rows="2" placeholder="Industry knowledge, case studies, and expert analysis"></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Save Settings
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Blog Posts List Section -->
                <div class="card">
                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-newspaper me-2"></i>Blog Posts</h5>
                        <button type="button" class="btn btn-primary btn-sm" id="addPostBtn">
                            <i class="fas fa-plus me-2"></i>Add Post
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Order</th>
                                        <th>Image</th>
                                        <th>Title</th>
                                        <th>Type</th>
                                        <th>Sector</th>
                                        <th>Service</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="postsTableBody">
                                    <tr>
                                        <td colspan="9" class="text-center">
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

<!-- Blog Post Modal -->
<div class="modal fade" id="blogModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="postModalTitle">Add Blog Post</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="postForm">
                    <input type="hidden" id="post_id" name="id">
                    
                    <!-- SEO tab removed - manage SEO via SEO Manager page -->
                    
                    <div class="tab-content">
                        <!-- Basic Info Tab -->
                        <div class="tab-pane fade show active" id="basic-info" role="tabpanel">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="sector_id" class="form-label">Sector</label>
                                        <select class="form-select" id="sector_id" name="sector_id">
                                            <option value="">-- Select Sector --</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="service_id" class="form-label">Service</label>
                                        <select class="form-select" id="service_id" name="service_id">
                                            <option value="">-- Select Service --</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="blog_type" class="form-label">Type <span class="text-danger">*</span></label>
                                        <select class="form-select" id="blog_type" name="blog_type" required>
                                            <option value="Article">Article</option>
                                            <option value="Case Study">Case Study</option>
                                            <option value="News">News</option>
                                            <option value="Guide">Guide</option>
                                            <option value="Analysis">Analysis</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="title" name="title" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="slug" class="form-label">Slug</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="slug" name="slug">
                                    <button type="button" class="btn btn-outline-secondary" id="generateSlugBtn">
                                        <i class="fas fa-sync-alt"></i> Generate
                                    </button>
                                </div>
                                <small class="text-muted">URL-friendly version of the title</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="short_description" class="form-label">Short Description</label>
                                <textarea class="form-control" id="short_description" name="short_description" rows="3"></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="featured_image" class="form-label">Featured Image</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="featured_image" name="featured_image" readonly>
                                    <button type="button" class="btn btn-outline-secondary" id="browseFeaturedImage">
                                        <i class="fas fa-folder-open"></i> Browse
                                    </button>
                                </div>
                                <div id="imagePreview" class="mt-2" style="display: none;">
                                    <img id="previewImg" src="" alt="Preview" class="img-thumbnail" style="max-width: 200px; max-height: 200px;">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="content" class="form-label">Content</label>
                                <textarea class="form-control" id="content" name="content" rows="15"></textarea>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="view_order" class="form-label">Display Order</label>
                                        <input type="number" class="form-control" id="view_order" name="view_order" value="0">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3 form-check mt-4">
                                        <input type="checkbox" class="form-check-input" id="is_active" name="is_active" value="1" checked>
                                        <label class="form-check-label" for="is_active">Active</label>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="savePostBtn">Save Post</button>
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
