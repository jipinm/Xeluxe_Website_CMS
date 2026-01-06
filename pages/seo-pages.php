<?php
/**
 * Xeluxe Admin CMS - SEO Pages Management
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
$page_title = 'SEO Management';
$page_description = 'Manage SEO settings for all pages';

// Additional CSS and JS files
$additional_js = [
    BASE_URL . '/assets/js/seo-pages.js'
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
                    <i class="fas fa-search text-secondary me-2"></i>
                    SEO Management
                </h4>
                
                <!-- Alert Container -->
                <div id="seoAlertContainer"></div>
                
                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="fas fa-file-alt me-2"></i>Pages SEO Settings</h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted mb-4">
                            Manage SEO meta tags, Open Graph, Twitter Cards, and Schema.org data for all pages.
                        </p>
                        
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Page</th>
                                        <th>Meta Title</th>
                                        <th>Meta Description</th>
                                        <th>Last Updated</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="seoPagesTableBody">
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

<!-- SEO Page Modal -->
<div class="modal fade" id="seoPageModal" tabindex="-1" aria-labelledby="seoPageModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="seoPageModalTitle">Edit SEO Settings</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <!-- SEO Form Tabs -->
                <ul class="nav nav-tabs mb-3" id="seoFormTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="meta-tags-tab" data-bs-toggle="tab" data-bs-target="#meta-tags" type="button" role="tab">
                            <i class="fas fa-tags me-2"></i>Meta Tags
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="og-tab" data-bs-toggle="tab" data-bs-target="#og" type="button" role="tab">
                            <i class="fab fa-facebook me-2"></i>Open Graph
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="twitter-tab" data-bs-toggle="tab" data-bs-target="#twitter" type="button" role="tab">
                            <i class="fab fa-twitter me-2"></i>Twitter Card
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="schema-tab" data-bs-toggle="tab" data-bs-target="#schema" type="button" role="tab">
                            <i class="fas fa-code me-2"></i>Schema.org
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="advanced-tab" data-bs-toggle="tab" data-bs-target="#advanced" type="button" role="tab">
                            <i class="fas fa-cog me-2"></i>Advanced
                        </button>
                    </li>
                </ul>

                <form id="seoPageForm">
                    <input type="hidden" id="page_id" name="id">
                    <input type="hidden" id="page_identifier" name="page_identifier">
                    
                    <div class="tab-content" id="seoFormTabContent">
                        <!-- Meta Tags Tab -->
                        <div class="tab-pane fade show active" id="meta-tags" role="tabpanel">
                            <div class="mb-3">
                                <label for="page_name" class="form-label">Page Name</label>
                                <input type="text" class="form-control" id="page_name" readonly>
                            </div>

                            <div class="mb-3">
                                <label for="meta_title" class="form-label">
                                    Meta Title
                                    <small class="text-muted">(Recommended: 50-60 characters)</small>
                                </label>
                                <input type="text" class="form-control" id="meta_title" name="meta_title" maxlength="255">
                                <small class="text-muted">Character count: <span id="metaTitleCount">0</span>/60</small>
                            </div>

                            <div class="mb-3">
                                <label for="meta_description" class="form-label">
                                    Meta Description
                                    <small class="text-muted">(Recommended: 150-160 characters)</small>
                                </label>
                                <textarea class="form-control" id="meta_description" name="meta_description" rows="3" maxlength="500"></textarea>
                                <small class="text-muted">Character count: <span id="metaDescCount">0</span>/160</small>
                            </div>

                            <div class="mb-3">
                                <label for="meta_keywords" class="form-label">
                                    Meta Keywords
                                    <small class="text-muted">(Comma-separated)</small>
                                </label>
                                <input type="text" class="form-control" id="meta_keywords" name="meta_keywords" placeholder="keyword1, keyword2, keyword3">
                            </div>

                            <div class="mb-3">
                                <label for="canonical_url" class="form-label">Canonical URL</label>
                                <input type="url" class="form-control" id="canonical_url" name="canonical_url" placeholder="https://example.com/page">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Robots Meta</label>
                                <div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="checkbox" id="robots_index" name="robots_index" checked>
                                        <label class="form-check-label" for="robots_index">Index</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="checkbox" id="robots_follow" name="robots_follow" checked>
                                        <label class="form-check-label" for="robots_follow">Follow</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Open Graph Tab -->
                        <div class="tab-pane fade" id="og" role="tabpanel">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                Open Graph tags control how your page appears when shared on Facebook, LinkedIn, and other social platforms.
                            </div>

                            <div class="mb-3">
                                <label for="og_title" class="form-label">OG Title</label>
                                <input type="text" class="form-control" id="og_title" name="og_title" maxlength="255">
                            </div>

                            <div class="mb-3">
                                <label for="og_description" class="form-label">OG Description</label>
                                <textarea class="form-control" id="og_description" name="og_description" rows="3"></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="og_image" class="form-label">
                                    OG Image URL
                                    <small class="text-muted">(Recommended: 1200x630px)</small>
                                </label>
                                <input type="text" class="form-control" id="og_image" name="og_image" placeholder="https://example.com/image.jpg">
                            </div>

                            <div class="mb-3">
                                <label for="og_type" class="form-label">OG Type</label>
                                <select class="form-select" id="og_type" name="og_type">
                                    <option value="website">Website</option>
                                    <option value="article">Article</option>
                                    <option value="blog">Blog</option>
                                    <option value="profile">Profile</option>
                                </select>
                            </div>
                        </div>

                        <!-- Twitter Card Tab -->
                        <div class="tab-pane fade" id="twitter" role="tabpanel">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                Twitter Card tags control how your page appears when shared on Twitter.
                            </div>

                            <div class="mb-3">
                                <label for="twitter_card" class="form-label">Twitter Card Type</label>
                                <select class="form-select" id="twitter_card" name="twitter_card">
                                    <option value="summary">Summary</option>
                                    <option value="summary_large_image" selected>Summary Large Image</option>
                                    <option value="app">App</option>
                                    <option value="player">Player</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="twitter_title" class="form-label">Twitter Title</label>
                                <input type="text" class="form-control" id="twitter_title" name="twitter_title" maxlength="255">
                            </div>

                            <div class="mb-3">
                                <label for="twitter_description" class="form-label">Twitter Description</label>
                                <textarea class="form-control" id="twitter_description" name="twitter_description" rows="3"></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="twitter_image" class="form-label">
                                    Twitter Image URL
                                    <small class="text-muted">(Recommended: 1200x675px for large image)</small>
                                </label>
                                <input type="text" class="form-control" id="twitter_image" name="twitter_image" placeholder="https://example.com/image.jpg">
                            </div>
                        </div>

                        <!-- Schema.org Tab -->
                        <div class="tab-pane fade" id="schema" role="tabpanel">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                Schema.org structured data helps search engines understand your content better.
                            </div>

                            <div class="mb-3">
                                <label for="schema_type" class="form-label">Schema Type</label>
                                <select class="form-select" id="schema_type" name="schema_type">
                                    <option value="WebPage">WebPage</option>
                                    <option value="WebSite">WebSite</option>
                                    <option value="CollectionPage">CollectionPage</option>
                                    <option value="ContactPage">ContactPage</option>
                                    <option value="AboutPage">AboutPage</option>
                                    <option value="Blog">Blog</option>
                                    <option value="Article">Article</option>
                                    <option value="Organization">Organization</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="schema_data" class="form-label">
                                    Schema JSON-LD Data
                                    <small class="text-muted">(Optional: Custom JSON-LD structured data)</small>
                                </label>
                                <textarea class="form-control font-monospace" id="schema_data" name="schema_data" rows="8" placeholder='{"@context": "https://schema.org", "@type": "WebPage"}'></textarea>
                                <small class="text-muted">Enter valid JSON-LD format. Leave empty to use default schema based on type.</small>
                            </div>
                        </div>

                        <!-- Advanced Tab -->
                        <div class="tab-pane fade" id="advanced" role="tabpanel">
                            <div class="mb-3">
                                <label for="hreflang_tags" class="form-label">
                                    Hreflang Tags
                                    <small class="text-muted">(For multilingual sites - JSON format)</small>
                                </label>
                                <textarea class="form-control font-monospace" id="hreflang_tags" name="hreflang_tags" rows="4" placeholder='[{"lang": "en", "url": "https://example.com"}, {"lang": "es", "url": "https://example.com/es"}]'></textarea>
                                <small class="text-muted">Enter JSON array of language alternatives.</small>
                            </div>

                            <div class="mb-3">
                                <label for="custom_head_tags" class="form-label">
                                    Custom Head Tags
                                    <small class="text-muted">(Advanced: Custom HTML for &lt;head&gt; section)</small>
                                </label>
                                <textarea class="form-control font-monospace" id="custom_head_tags" name="custom_head_tags" rows="6" placeholder='<link rel="..." href="...">'></textarea>
                                <small class="text-muted">Any custom meta tags, links, or scripts to add to the page head.</small>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveSeoPageBtn">
                    <i class="fas fa-save me-2"></i>Save SEO Settings
                </button>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
