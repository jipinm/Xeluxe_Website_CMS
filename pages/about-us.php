<?php
/**
 * Xeluxe Admin CMS - About Us Management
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
$page_title = 'About Us Management';
$page_description = 'Manage About Us content, vision, mission, values, and team members';

// Additional CSS and JS files
$additional_css = [
    'https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/dropzone.min.css'
];

$additional_js = [
    BASE_URL . '/assets/tinymce/js/tinymce/tinymce.min.js',
    BASE_URL . '/assets/js/tinymce-config.js',
    'https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/min/dropzone.min.js',
    BASE_URL . '/assets/js/about-us.js'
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
                    <i class="fas fa-info-circle text-secondary me-2"></i>
                    About Us Management
                </h4>
                
                <!-- Alert Container -->
                <div id="aboutAlertContainer"></div>
                
                <!-- Tabs -->
                <ul class="nav nav-tabs mb-4" id="aboutTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="main-tab" data-bs-toggle="tab" data-bs-target="#main" type="button" role="tab">
                            <i class="fas fa-file-alt me-2"></i>Main Content
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="vision-tab" data-bs-toggle="tab" data-bs-target="#vision" type="button" role="tab">
                            <i class="fas fa-eye me-2"></i>Vision & Mission
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="values-tab" data-bs-toggle="tab" data-bs-target="#values" type="button" role="tab">
                            <i class="fas fa-heart me-2"></i>Values
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="team-tab" data-bs-toggle="tab" data-bs-target="#team" type="button" role="tab">
                            <i class="fas fa-users me-2"></i>Team Members
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="leadership-tab" data-bs-toggle="tab" data-bs-target="#leadership" type="button" role="tab">
                            <i class="fas fa-user-tie me-2"></i>Leadership
                        </button>
                    </li>
                </ul>
                
                <div class="tab-content" id="aboutTabContent">
                    <!-- Main Content Tab -->
                    <div class="tab-pane fade show active" id="main" role="tabpanel">
                        <form id="mainContentForm">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="page_title" class="form-label">Page Title</label>
                                        <input type="text" class="form-control" id="page_title" name="page_title" maxlength="255">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="page_subtitle" class="form-label">Page Subtitle</label>
                                        <input type="text" class="form-control" id="page_subtitle" name="page_subtitle" maxlength="255">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="quote_text" class="form-label">Quote Text</label>
                                        <textarea class="form-control" id="quote_text" name="quote_text" rows="3"></textarea>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="quote_subtext" class="form-label">Quote Sub-text</label>
                                        <textarea class="form-control" id="quote_subtext" name="quote_subtext" rows="3"></textarea>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="about_content" class="form-label">About Content</label>
                                <textarea class="form-control" id="about_content" name="about_content" rows="10" style="visibility: hidden;"></textarea>
                                <small class="text-muted">Rich text editor with media library integration</small>
                            </div>
                            
                            <div class="text-end">
                                <button type="button" class="btn btn-secondary" id="resetMainBtn">
                                    <i class="fas fa-undo me-2"></i>Reset
                                </button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Save Main Content
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Vision & Mission Tab -->
                    <div class="tab-pane fade" id="vision" role="tabpanel">
                        <form id="visionMissionForm">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="section_title" class="form-label">Section Title</label>
                                        <input type="text" class="form-control" id="section_title" name="section_title" maxlength="255">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="section_subtitle" class="form-label">Section Subtitle</label>
                                        <input type="text" class="form-control" id="section_subtitle" name="section_subtitle" maxlength="255">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="vision_content" class="form-label">Vision Content</label>
                                <textarea class="form-control" id="vision_content" name="vision_content" rows="8" style="visibility: hidden;"></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="mission_content" class="form-label">Mission Content</label>
                                <textarea class="form-control" id="mission_content" name="mission_content" rows="8" style="visibility: hidden;"></textarea>
                            </div>
                            
                            <div class="text-end">
                                <button type="button" class="btn btn-secondary" id="resetVisionBtn">
                                    <i class="fas fa-undo me-2"></i>Reset
                                </button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Save Vision & Mission
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Values Tab -->
                    <div class="tab-pane fade" id="values" role="tabpanel">
                        <div class="mb-3 d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Manage Values</h5>
                            <button type="button" class="btn btn-primary" id="addValueBtn">
                                <i class="fas fa-plus me-2"></i>Add Value
                            </button>
                        </div>
                        
                        <div id="valuesTableContainer">
                            <table class="table table-hover" id="valuesTable">
                                <thead>
                                    <tr>
                                        <th width="50">Order</th>
                                        <th>Title</th>
                                        <th>Subtitle</th>
                                        <th width="100">Icon</th>
                                        <th width="100">Status</th>
                                        <th width="150">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="valuesTableBody">
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">
                                            <i class="fas fa-spinner fa-spin me-2"></i>Loading values...
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Team Members Tab -->
                    <div class="tab-pane fade" id="team" role="tabpanel">
                        <div class="mb-3 d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Manage Team Members</h5>
                            <button type="button" class="btn btn-primary" id="addTeamMemberBtn">
                                <i class="fas fa-plus me-2"></i>Add Team Member
                            </button>
                        </div>
                        
                        <div id="teamTableContainer">
                            <table class="table table-hover" id="teamTable">
                                <thead>
                                    <tr>
                                        <th width="50">Order</th>
                                        <th>Name</th>
                                        <th>Designation</th>
                                        <th width="100">Photo</th>
                                        <th width="100">Status</th>
                                        <th width="150">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="teamTableBody">
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">
                                            <i class="fas fa-spinner fa-spin me-2"></i>Loading team members...
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Leadership Tab -->
                    <div class="tab-pane fade" id="leadership" role="tabpanel">
                        <form id="leadershipForm">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="leadership_title" class="form-label">Leadership Title</label>
                                        <input type="text" class="form-control" id="leadership_title" name="leadership_title" maxlength="255">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="leadership_subtitle" class="form-label">Leadership Subtitle</label>
                                        <input type="text" class="form-control" id="leadership_subtitle" name="leadership_subtitle" maxlength="255">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                Use the Team Members tab to add individual team members to the leadership section.
                            </div>
                            
                            <div class="text-end">
                                <button type="button" class="btn btn-secondary" id="resetLeadershipBtn">
                                    <i class="fas fa-undo me-2"></i>Reset
                                </button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Save Leadership Section
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Value Modal -->
<div class="modal fade" id="valueModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="valueModalTitle">Add Value</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="valueForm">
                    <input type="hidden" id="value_id" name="id">
                    <div class="mb-3">
                        <label for="value_title" class="form-label">Title</label>
                        <input type="text" class="form-control" id="value_title" name="title" required maxlength="255">
                    </div>
                    <div class="mb-3">
                        <label for="value_subtitle" class="form-label">Subtitle</label>
                        <input type="text" class="form-control" id="value_subtitle" name="subtitle" maxlength="255">
                    </div>
                    <div class="mb-3">
                        <label for="value_icon_path" class="form-label">Icon</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="value_icon_path" name="icon_path" readonly>
                            <button type="button" class="btn btn-outline-secondary" id="browseValueIcon">
                                <i class="fas fa-folder-open"></i> Browse
                            </button>
                        </div>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="value_is_active" name="is_active" value="1" checked>
                        <label class="form-check-label" for="value_is_active">Active</label>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveValueBtn">Save Value</button>
            </div>
        </div>
    </div>
</div>

<!-- Team Member Modal -->
<div class="modal fade" id="teamMemberModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="teamMemberModalTitle">Add Team Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="teamMemberForm">
                    <input type="hidden" id="team_member_id" name="id">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="team_member_name" class="form-label">Name</label>
                                <input type="text" class="form-control" id="team_member_name" name="name" required maxlength="255">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="team_member_designation" class="form-label">Designation</label>
                                <input type="text" class="form-control" id="team_member_designation" name="designation" required maxlength="255">
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="team_member_description" class="form-label">Description</label>
                        <textarea class="form-control" id="team_member_description" name="description" rows="4"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="team_member_photo_path" class="form-label">Photo</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="team_member_photo_path" name="photo_path" readonly>
                            <button type="button" class="btn btn-outline-secondary" id="browseTeamPhoto">
                                <i class="fas fa-folder-open"></i> Browse
                            </button>
                        </div>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="team_member_is_active" name="is_active" value="1" checked>
                        <label class="form-check-label" for="team_member_is_active">Active</label>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveTeamMemberBtn">Save Team Member</button>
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
