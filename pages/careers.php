<?php
/**
 * Xeluxe Admin CMS - Careers Management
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
$page_title = 'Careers Management';
$page_description = 'Manage job postings and career opportunities';

// Additional CSS and JS files
$additional_js = [
    BASE_URL . '/assets/tinymce/js/tinymce/tinymce.min.js',
    BASE_URL . '/assets/js/tinymce-config.js',
    BASE_URL . '/assets/js/tinymce-modal-fix.js',
    BASE_URL . '/assets/js/tinymce-bootstrap-plugins.js',
    BASE_URL . '/assets/js/careers.js'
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
                    <i class="fas fa-briefcase text-secondary me-2"></i>
                    Careers Management
                </h4>
                
                <!-- Alert Container -->
                <div id="careersAlertContainer"></div>
                
                <!-- Master Data Management -->
                <ul class="nav nav-tabs mb-4" id="masterDataTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="careers-tab" data-bs-toggle="tab" data-bs-target="#careers" type="button" role="tab">
                            <i class="fas fa-briefcase me-2"></i>Careers
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="departments-tab" data-bs-toggle="tab" data-bs-target="#departments" type="button" role="tab">
                            <i class="fas fa-building me-2"></i>Departments
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="locations-tab" data-bs-toggle="tab" data-bs-target="#locations" type="button" role="tab">
                            <i class="fas fa-map-marker-alt me-2"></i>Locations
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="experience-tab" data-bs-toggle="tab" data-bs-target="#experience" type="button" role="tab">
                            <i class="fas fa-chart-line me-2"></i>Experience Levels
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="salary-tab" data-bs-toggle="tab" data-bs-target="#salary" type="button" role="tab">
                            <i class="fas fa-dollar-sign me-2"></i>Salary Ranges
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="masterDataTabContent">
                    <!-- Careers Tab -->
                    <div class="tab-pane fade show active" id="careers" role="tabpanel">
                        <div class="card">
                            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fas fa-briefcase me-2"></i>Job Postings</h5>
                                <button type="button" class="btn btn-primary btn-sm" id="addCareerBtn">
                                    <i class="fas fa-plus me-2"></i>Add Career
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
                                                <th>Department</th>
                                                <th>Location</th>
                                                <th>Type</th>
                                                <th>Status</th>
                                                <th>Active</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="careersTableBody">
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

                    <!-- Departments Tab -->
                    <div class="tab-pane fade" id="departments" role="tabpanel">
                        <div class="card">
                            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fas fa-building me-2"></i>Departments</h5>
                                <button type="button" class="btn btn-primary btn-sm" id="addDepartmentBtn">
                                    <i class="fas fa-plus me-2"></i>Add Department
                                </button>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Name</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="departmentsTableBody">
                                            <tr>
                                                <td colspan="3" class="text-center">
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

                    <!-- Locations Tab -->
                    <div class="tab-pane fade" id="locations" role="tabpanel">
                        <div class="card">
                            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fas fa-map-marker-alt me-2"></i>Locations</h5>
                                <button type="button" class="btn btn-primary btn-sm" id="addLocationBtn">
                                    <i class="fas fa-plus me-2"></i>Add Location
                                </button>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Name</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="locationsTableBody">
                                            <tr>
                                                <td colspan="3" class="text-center">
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

                    <!-- Experience Levels Tab -->
                    <div class="tab-pane fade" id="experience" role="tabpanel">
                        <div class="card">
                            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Experience Levels</h5>
                                <button type="button" class="btn btn-primary btn-sm" id="addExperienceLevelBtn">
                                    <i class="fas fa-plus me-2"></i>Add Experience Level
                                </button>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Name</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="experienceLevelsTableBody">
                                            <tr>
                                                <td colspan="3" class="text-center">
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

                    <!-- Salary Ranges Tab -->
                    <div class="tab-pane fade" id="salary" role="tabpanel">
                        <div class="card">
                            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fas fa-dollar-sign me-2"></i>Salary Ranges</h5>
                                <button type="button" class="btn btn-primary btn-sm" id="addSalaryRangeBtn">
                                    <i class="fas fa-plus me-2"></i>Add Salary Range
                                </button>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Name</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="salaryRangesTableBody">
                                            <tr>
                                                <td colspan="3" class="text-center">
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
    </div>
</div>

<!-- Career Modal -->
<div class="modal fade" id="careerModal" tabindex="-1" aria-labelledby="careerModalTitle" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="careerModalTitle">Add Career</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <!-- Career Form Tabs -->
                <ul class="nav nav-tabs mb-3" id="careerFormTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="basic-info-tab" data-bs-toggle="tab" data-bs-target="#basic-info" type="button" role="tab">
                            Basic Information
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="details-tab" data-bs-toggle="tab" data-bs-target="#details" type="button" role="tab">
                            Details
                        </button>
                    </li>
                </ul>
                <!-- SEO tab removed - manage SEO via SEO Manager page -->

                <form id="careerForm">
                    <input type="hidden" id="career_id" name="id">
                    
                    <div class="tab-content" id="careerFormTabContent">
                        <!-- Basic Information Tab -->
                        <div class="tab-pane fade show active" id="basic-info" role="tabpanel">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="title" name="title" required>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="slug" class="form-label">
                                        Slug
                                        <button type="button" class="btn btn-sm btn-outline-secondary ms-2" id="generateSlugBtn">
                                            <i class="fas fa-sync-alt"></i> Generate
                                        </button>
                                    </label>
                                    <input type="text" class="form-control" id="slug" name="slug">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="short_description" class="form-label">Short Description</label>
                                <textarea class="form-control" id="short_description" name="short_description" rows="3"></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="featured_image_display" class="form-label">Featured Image</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="featured_image_display" readonly>
                                    <input type="hidden" id="featured_image" name="featured_image">
                                    <button class="btn btn-outline-secondary" type="button" id="browseFeaturedImageBtn">
                                        <i class="fas fa-folder-open me-2"></i>Browse
                                    </button>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="content" class="form-label">Content</label>
                                <textarea class="form-control" id="content" name="content" rows="10"></textarea>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="view_order" class="form-label">Display Order</label>
                                    <input type="number" class="form-control" id="view_order" name="view_order" value="0">
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <div class="form-check mt-4">
                                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" checked>
                                        <label class="form-check-label" for="is_active">
                                            Active
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Details Tab -->
                        <div class="tab-pane fade" id="details" role="tabpanel">
                            <div class="mb-3">
                                <label for="key_responsibilities" class="form-label">Key Responsibilities</label>
                                <textarea class="form-control tinymce-editor" id="key_responsibilities" name="key_responsibilities" rows="8"></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="requirements" class="form-label">Requirements</label>
                                <textarea class="form-control tinymce-editor" id="requirements" name="requirements" rows="8"></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="benefits_perks" class="form-label">Benefits & Perks</label>
                                <textarea class="form-control tinymce-editor" id="benefits_perks" name="benefits_perks" rows="8"></textarea>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="department_id" class="form-label">Department</label>
                                    <select class="form-select" id="department_id" name="department_id">
                                        <option value="">-- Select Department --</option>
                                    </select>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="location_id" class="form-label">Location</label>
                                    <select class="form-select" id="location_id" name="location_id">
                                        <option value="">-- Select Location --</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="experience_level_id" class="form-label">Experience Level</label>
                                    <select class="form-select" id="experience_level_id" name="experience_level_id">
                                        <option value="">-- Select Experience Level --</option>
                                    </select>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="salary_range_id" class="form-label">Salary Range</label>
                                    <select class="form-select" id="salary_range_id" name="salary_range_id">
                                        <option value="">-- Select Salary Range --</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="employment_type" class="form-label">Employment Type</label>
                                    <select class="form-select" id="employment_type" name="employment_type">
                                        <option value="Full-time">Full-time</option>
                                        <option value="Part-time">Part-time</option>
                                        <option value="Contract">Contract</option>
                                        <option value="Internship">Internship</option>
                                    </select>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="Draft">Draft</option>
                                        <option value="Open">Open</option>
                                        <option value="Closed">Closed</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveCareerBtn">
                    <i class="fas fa-save me-2"></i>Save Career
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Master Data Modal (Generic for Departments, Locations, etc.) -->
<div class="modal fade" id="masterDataModal" tabindex="-1" aria-labelledby="masterDataModalTitle" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="masterDataModalTitle">Add Item</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="masterDataForm">
                    <input type="hidden" id="master_id" name="id">
                    <input type="hidden" id="master_type" name="type">
                    
                    <div class="mb-3">
                        <label for="master_name" class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="master_name" name="name" required>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveMasterDataBtn">
                    <i class="fas fa-save me-2"></i>Save
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Media Library Modal -->
<div class="modal fade" id="mediaLibraryModal" tabindex="-1" aria-labelledby="mediaLibraryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="mediaLibraryModalLabel">
                    <i class="fas fa-images me-2"></i>Media Library
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <input type="text" class="form-control" id="mediaSearchInput" placeholder="Search images...">
                </div>
                <div id="mediaLibraryGrid" class="row g-3">
                    <div class="col-12 text-center">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
