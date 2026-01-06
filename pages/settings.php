<?php
/**
 * Xeluxe Admin CMS - Settings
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
$page_title = 'Website Settings';
$page_description = 'Configure website settings, branding, and contact information';

// Additional CSS and JS files
$additional_css = [
    'https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/dropzone.min.css'
];

$additional_js = [
    'https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/min/dropzone.min.js',
    BASE_URL . '/assets/js/media-library.js',
    BASE_URL . '/assets/js/settings.js'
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
                    <i class="fas fa-cog text-secondary me-2"></i>
                    Website Settings
                </h4>
                
                <!-- Alert Container -->
                <div id="settingsAlertContainer"></div>
                
                <!-- Tabs -->
                <ul class="nav nav-tabs mb-4" id="settingsTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="site-identity-tab" data-bs-toggle="tab" data-bs-target="#site-identity" type="button" role="tab">
                            <i class="fas fa-globe me-2"></i>Site Identity
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="home-page-tab" data-bs-toggle="tab" data-bs-target="#home-page" type="button" role="tab">
                            <i class="fas fa-home me-2"></i>Home Page
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="footer-tab" data-bs-toggle="tab" data-bs-target="#footer" type="button" role="tab">
                            <i class="fas fa-layer-group me-2"></i>Footer
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="logo-tab" data-bs-toggle="tab" data-bs-target="#logo" type="button" role="tab">
                            <i class="fas fa-tag me-2"></i>Tag Line
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="contact-tab" data-bs-toggle="tab" data-bs-target="#contact" type="button" role="tab">
                            <i class="fas fa-envelope me-2"></i>Contact Information
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="social-tab" data-bs-toggle="tab" data-bs-target="#social" type="button" role="tab">
                            <i class="fas fa-share-alt me-2"></i>Social Media
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="addresses-tab" data-bs-toggle="tab" data-bs-target="#addresses" type="button" role="tab">
                            <i class="fas fa-map-marker-alt me-2"></i>Addresses
                        </button>
                    </li>
                </ul>
                
                <!-- Settings Form -->
                <form id="settingsForm">
                    <div class="tab-content" id="settingsTabContent">
                        <!-- Site Identity Tab -->
                        <div class="tab-pane fade show active" id="site-identity" role="tabpanel">
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="mb-3">
                                        <label for="logo_url" class="form-label">Website Logo</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" id="logo_url" name="logo_url" placeholder="/uploads/images/logo.png" readonly>
                                            <button type="button" class="btn btn-outline-secondary" id="browseLogo">
                                                <i class="fas fa-folder-open"></i> Browse
                                            </button>
                                        </div>
                                        <small class="text-muted">Path to your website logo image</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="favicon_url" class="form-label">Favicon</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" id="favicon_url" name="favicon_url" placeholder="/uploads/images/favicon.ico" readonly>
                                            <button type="button" class="btn btn-outline-secondary" id="browseFavicon">
                                                <i class="fas fa-folder-open"></i> Browse
                                            </button>
                                        </div>
                                        <small class="text-muted">Favicon image (16x16 or 32x32 pixels, .ico or .png format)</small>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <label class="form-label">Logo Preview</label>
                                    <div id="logoPreview" class="border rounded p-3 text-center mb-3">
                                        <img src="" alt="Logo Preview" id="logoPreviewImg" class="img-fluid" style="max-height: 150px; display: none;">
                                        <p class="text-muted mb-0" id="logoPreviewPlaceholder">No logo selected</p>
                                    </div>
                                    
                                    <label class="form-label">Favicon Preview</label>
                                    <div id="faviconPreview" class="border rounded p-3 text-center">
                                        <img src="" alt="Favicon Preview" id="faviconPreviewImg" class="img-fluid" style="max-height: 32px; display: none;">
                                        <p class="text-muted mb-0" id="faviconPreviewPlaceholder">No favicon selected</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Home Page Tab -->
                        <div class="tab-pane fade" id="home-page" role="tabpanel">
                            <h6 class="mb-3"><i class="fas fa-video me-2"></i>Hero Section</h6>
                            <div class="mb-4">
                                <label for="hero_video_url" class="form-label">Hero Video Link (Vimeo)</label>
                                <input type="url" class="form-control" id="hero_video_url" name="hero_video_url" placeholder="https://vimeo.com/123456789">
                                <small class="text-muted">Vimeo video URL for the hero section</small>
                            </div>
                            
                            <hr class="my-4">
                            
                            <h6 class="mb-3"><i class="fas fa-tasks me-2"></i>What We Do Section</h6>
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="what_we_do_title" class="form-label">Title</label>
                                        <input type="text" class="form-control" id="what_we_do_title" name="what_we_do_title" placeholder="What We Do">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="what_we_do_subtitle" class="form-label">Subtitle</label>
                                        <input type="text" class="form-control" id="what_we_do_subtitle" name="what_we_do_subtitle">
                                    </div>
                                </div>
                            </div>
                            
                            <hr class="my-4">
                            
                            <h6 class="mb-3"><i class="fas fa-users me-2"></i>Who We Are Section</h6>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="who_we_are_title" class="form-label">Title</label>
                                        <input type="text" class="form-control" id="who_we_are_title" name="who_we_are_title" placeholder="Who We Are">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="who_we_are_subtitle" class="form-label">Subtitle</label>
                                        <input type="text" class="form-control" id="who_we_are_subtitle" name="who_we_are_subtitle">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Stat Card 1</label>
                                    <div class="input-group mb-2">
                                        <span class="input-group-text">Heading</span>
                                        <input type="text" class="form-control" id="who_we_are_stat1_heading" name="who_we_are_stat1_heading" placeholder="100+">
                                    </div>
                                    <div class="input-group">
                                        <span class="input-group-text">Text</span>
                                        <input type="text" class="form-control" id="who_we_are_stat1_text" name="who_we_are_stat1_text" placeholder="Projects Completed">
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Stat Card 2</label>
                                    <div class="input-group mb-2">
                                        <span class="input-group-text">Heading</span>
                                        <input type="text" class="form-control" id="who_we_are_stat2_heading" name="who_we_are_stat2_heading" placeholder="50+">
                                    </div>
                                    <div class="input-group">
                                        <span class="input-group-text">Text</span>
                                        <input type="text" class="form-control" id="who_we_are_stat2_text" name="who_we_are_stat2_text" placeholder="Happy Clients">
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Stat Card 3</label>
                                    <div class="input-group mb-2">
                                        <span class="input-group-text">Heading</span>
                                        <input type="text" class="form-control" id="who_we_are_stat3_heading" name="who_we_are_stat3_heading" placeholder="15+">
                                    </div>
                                    <div class="input-group">
                                        <span class="input-group-text">Text</span>
                                        <input type="text" class="form-control" id="who_we_are_stat3_text" name="who_we_are_stat3_text" placeholder="Years Experience">
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Stat Card 4</label>
                                    <div class="input-group mb-2">
                                        <span class="input-group-text">Heading</span>
                                        <input type="text" class="form-control" id="who_we_are_stat4_heading" name="who_we_are_stat4_heading" placeholder="25+">
                                    </div>
                                    <div class="input-group">
                                        <span class="input-group-text">Text</span>
                                        <input type="text" class="form-control" id="who_we_are_stat4_text" name="who_we_are_stat4_text" placeholder="Team Members">
                                    </div>
                                </div>
                            </div>
                            
                            <hr class="my-4">
                            
                            <h6 class="mb-3"><i class="fas fa-project-diagram me-2"></i>Featured Projects Section</h6>
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="featured_projects_title" class="form-label">Title</label>
                                        <input type="text" class="form-control" id="featured_projects_title" name="featured_projects_title" placeholder="Featured Projects">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="featured_projects_subtitle" class="form-label">Subtitle</label>
                                        <input type="text" class="form-control" id="featured_projects_subtitle" name="featured_projects_subtitle">
                                    </div>
                                </div>
                            </div>
                            
                            <hr class="my-4">
                            
                            <h6 class="mb-3"><i class="fas fa-industry me-2"></i>Sectors Section</h6>
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="sectors_title" class="form-label">Title</label>
                                        <input type="text" class="form-control" id="sectors_title" name="sectors_title" placeholder="Our Sectors">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="sectors_subtitle" class="form-label">Subtitle</label>
                                        <input type="text" class="form-control" id="sectors_subtitle" name="sectors_subtitle">
                                    </div>
                                </div>
                            </div>
                            
                            <hr class="my-4">
                            
                            <h6 class="mb-3"><i class="fas fa-envelope me-2"></i>Get In Touch Section</h6>
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="get_in_touch_title" class="form-label">Title</label>
                                        <input type="text" class="form-control" id="get_in_touch_title" name="get_in_touch_title" placeholder="Get In Touch">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="get_in_touch_subtitle" class="form-label">Subtitle</label>
                                        <input type="text" class="form-control" id="get_in_touch_subtitle" name="get_in_touch_subtitle">
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Footer Tab -->
                        <div class="tab-pane fade" id="footer" role="tabpanel">
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="mb-3">
                                        <label for="footer_logo_url" class="form-label">Footer Logo</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" id="footer_logo_url" name="footer_logo_url" placeholder="/uploads/images/footer-logo.png" readonly>
                                            <button type="button" class="btn btn-outline-secondary" id="browseFooterLogo">
                                                <i class="fas fa-folder-open"></i> Browse
                                            </button>
                                        </div>
                                        <small class="text-muted">Logo image displayed in footer</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="footer_text" class="form-label">Footer Text</label>
                                        <textarea class="form-control" id="footer_text" name="footer_text" rows="4" placeholder="Company description or about text for footer"></textarea>
                                        <small class="text-muted">Descriptive text displayed in footer</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="footer_copyright_text" class="form-label">Copyright Text</label>
                                        <input type="text" class="form-control" id="footer_copyright_text" name="footer_copyright_text" placeholder="© 2025 Company Name. All rights reserved.">
                                        <small class="text-muted">Copyright notice displayed in footer</small>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <label class="form-label">Footer Logo Preview</label>
                                    <div id="footerLogoPreview" class="border rounded p-3 text-center">
                                        <img src="" alt="Footer Logo Preview" id="footerLogoPreviewImg" class="img-fluid" style="max-height: 150px; display: none;">
                                        <p class="text-muted mb-0" id="footerLogoPreviewPlaceholder">No logo selected</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Tag Line Tab -->
                        <div class="tab-pane fade" id="logo" role="tabpanel">
                            <div class="mb-3">
                                <label for="logo_alt_text" class="form-label">Logo Alt Text</label>
                                <input type="text" class="form-control" id="logo_alt_text" name="logo_alt_text" maxlength="100" placeholder="Company Logo">
                                <small class="text-muted">Alternative text for logo image (SEO)</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="logo_tagline_1" class="form-label">Logo Tagline 1</label>
                                <input type="text" class="form-control" id="logo_tagline_1" name="logo_tagline_1" maxlength="100">
                                <small class="text-muted">First tagline displayed with logo</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="logo_tagline_2" class="form-label">Logo Tagline 2</label>
                                <input type="text" class="form-control" id="logo_tagline_2" name="logo_tagline_2" maxlength="100">
                                <small class="text-muted">Second tagline displayed with logo</small>
                            </div>
                        </div>
                        
                        <!-- Contact Information Tab -->
                        <div class="tab-pane fade" id="contact" role="tabpanel">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="mb-3">General Enquiry</h6>
                                    <div class="mb-3">
                                        <label for="general_enquiry_email" class="form-label">Email Address</label>
                                        <input type="email" class="form-control" id="general_enquiry_email" name="general_enquiry_email" placeholder="info@example.com">
                                    </div>
                                    <div class="mb-3">
                                        <label for="general_enquiry_person" class="form-label">Contact Person</label>
                                        <input type="text" class="form-control" id="general_enquiry_person" name="general_enquiry_person" placeholder="Customer Service">
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <h6 class="mb-3">Managing Partner</h6>
                                    <div class="mb-3">
                                        <label for="managing_partner_email" class="form-label">Email Address</label>
                                        <input type="email" class="form-control" id="managing_partner_email" name="managing_partner_email" placeholder="partner@example.com">
                                    </div>
                                    <div class="mb-3">
                                        <label for="managing_partner_person" class="form-label">Contact Person</label>
                                        <input type="text" class="form-control" id="managing_partner_person" name="managing_partner_person" placeholder="Managing Partner Name">
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Social Media Tab -->
                        <div class="tab-pane fade" id="social" role="tabpanel">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="social_facebook" class="form-label">
                                            <i class="fab fa-facebook text-primary"></i> Facebook URL
                                        </label>
                                        <input type="url" class="form-control" id="social_facebook" name="social_facebook" placeholder="https://facebook.com/yourpage">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="social_instagram" class="form-label">
                                            <i class="fab fa-instagram text-danger"></i> Instagram URL
                                        </label>
                                        <input type="url" class="form-control" id="social_instagram" name="social_instagram" placeholder="https://instagram.com/yourprofile">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="social_linkedin" class="form-label">
                                            <i class="fab fa-linkedin text-info"></i> LinkedIn URL
                                        </label>
                                        <input type="url" class="form-control" id="social_linkedin" name="social_linkedin" placeholder="https://linkedin.com/company/yourcompany">
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="social_youtube" class="form-label">
                                            <i class="fab fa-youtube text-danger"></i> YouTube URL
                                        </label>
                                        <input type="url" class="form-control" id="social_youtube" name="social_youtube" placeholder="https://youtube.com/@yourchannel">
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="social_twitter" class="form-label">
                                            <i class="fab fa-twitter text-info"></i> Twitter (X) URL
                                        </label>
                                        <input type="url" class="form-control" id="social_twitter" name="social_twitter" placeholder="https://twitter.com/yourprofile">
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Addresses Tab -->
                        <div class="tab-pane fade" id="addresses" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="mb-0">Manage Addresses</h6>
                                <button type="button" class="btn btn-primary btn-sm" id="addAddressBtn">
                                    <i class="fas fa-plus"></i> Add Address
                                </button>
                            </div>
                            
                            <div class="table-responsive">
                                <table class="table table-hover" id="addressesTable">
                                    <thead>
                                        <tr>
                                            <th width="30"><i class="fas fa-grip-vertical"></i></th>
                                            <th>Location</th>
                                            <th>Address</th>
                                            <th>Status</th>
                                            <th width="120">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="addressesTableBody">
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">
                                                <i class="fas fa-spinner fa-spin"></i> Loading addresses...
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Save Button (not for addresses tab) -->
                    <div class="mt-4" id="saveButtonContainer">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Settings
                        </button>
                        <button type="button" class="btn btn-secondary" id="resetBtn">
                            <i class="fas fa-undo"></i> Reset
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Address Modal -->
<div class="modal fade" id="addressModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addressModalTitle">Add Address</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addressForm">
                    <input type="hidden" id="address_id" name="id">
                    
                    <div class="mb-3">
                        <label for="address_location" class="form-label">Location Name *</label>
                        <input type="text" class="form-control" id="address_location" name="location" required placeholder="e.g., Head Office, Branch Office">
                    </div>
                    
                    <div class="mb-3">
                        <label for="address_address" class="form-label">Address *</label>
                        <textarea class="form-control" id="address_address" name="address" rows="4" required placeholder="Enter full address"></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="address_display_order" class="form-label">Display Order</label>
                                <input type="number" class="form-control" id="address_display_order" name="display_order" min="0" value="0">
                                <small class="text-muted">0 = auto assign</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label d-block">Status</label>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="address_is_active" name="is_active" checked>
                                    <label class="form-check-label" for="address_is_active">Active</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveAddressBtn">Save Address</button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteAddressModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Delete Address</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this address?</p>
                <div class="alert alert-warning">
                    <strong id="deleteAddressLocation"></strong><br>
                    <small id="deleteAddressAddress"></small>
                </div>
                <p class="text-danger mb-0"><i class="fas fa-exclamation-triangle"></i> This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteAddressBtn">Delete</button>
            </div>
        </div>
    </div>
</div>

<!-- Media Library Modal for Logo Selection -->
<div class="modal fade" id="mediaLibraryModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-folder-open me-2"></i>
                    Select Logo Image
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="min-height: 500px;">
                <!-- Search and Filter Bar -->
                <div class="row mb-3">
                    <div class="col-md-8">
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-search"></i>
                            </span>
                            <input type="text" 
                                   class="form-control" 
                                   id="modalSearchFiles" 
                                   placeholder="Search images...">
                        </div>
                    </div>
                    <div class="col-md-4 text-end">
                        <button class="btn btn-outline-secondary" id="modalRefreshBtn">
                            <i class="fas fa-sync-alt"></i> Refresh
                        </button>
                    </div>
                </div>
                
                <!-- Loading indicator -->
                <div id="modalLoadingFiles" class="text-center py-5">
                    <i class="fas fa-spinner fa-spin fa-3x text-primary"></i>
                    <p class="mt-3">Loading images...</p>
                </div>
                
                <!-- Files Grid -->
                <div id="modalFilesGrid" class="row g-3" style="max-height: 400px; overflow-y: auto; display: none; flex-wrap: wrap;">
                    <!-- Files will be loaded here -->
                </div>
                
                <!-- Empty State -->
                <div id="modalEmptyState" class="text-center py-5" style="display: none;">
                    <i class="fas fa-folder-open fa-3x text-muted"></i>
                    <p class="mt-3 text-muted">No images found</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="selectImageBtn" disabled>
                    <i class="fas fa-check"></i> Select Image
                </button>
            </div>
        </div>
    </div>
</div>

<style>
/* Media Library Modal Styles */
.modal-file-item {
    position: relative;
    cursor: pointer;
    border: 2px solid transparent;
    border-radius: 8px;
    transition: all 0.3s ease;
    padding: 8px;
}

.modal-file-item:hover {
    border-color: var(--primary-color);
    transform: translateY(-2px);
}

.modal-file-item.selected {
    border-color: var(--primary-color);
    background: rgba(239, 108, 0, 0.05);
}

.modal-file-item .file-thumbnail {
    width: 100%;
    height: 150px;
    object-fit: cover;
    border-radius: 4px;
}

.modal-file-item .file-name {
    font-size: 12px;
    margin-top: 5px;
    text-align: center;
    word-break: break-all;
}

.modal-file-item .selected-badge {
    position: absolute;
    top: 15px;
    right: 15px;
    background: var(--primary-color);
    color: white;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 12px;
    display: none;
}

.modal-file-item.selected .selected-badge {
    display: block;
}
</style>

<?php include '../includes/footer.php'; ?>