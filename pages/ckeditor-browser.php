<?php
/**
 * Xeluxe Admin CMS - CKEditor File Browser
 * PHP Version: 8.1+
 * This page is specifically for CKEditor's image browser integration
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

// Get CKEditor callback function
$funcNum = $_GET['CKEditorFuncNum'] ?? '';
$langCode = $_GET['langCode'] ?? 'en';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="base-url" content="<?php echo BASE_URL; ?>">
    <title>Select Image - Xeluxe CMS</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css">
    
    <style>
        body {
            background: #f8f9fa;
            padding: 20px;
        }
        .media-item {
            cursor: pointer;
            transition: all 0.2s;
            height: 100%;
        }
        .media-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .media-item.selected {
            border-color: var(--primary-color) !important;
            background-color: var(--primary-light) !important;
        }
        .media-item img {
            width: 100%;
            height: 120px;
            object-fit: cover;
            border-radius: 4px;
        }
        #filesGrid {
            max-height: calc(100vh - 200px);
            overflow-y: auto;
            display: flex;
            flex-wrap: wrap;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row mb-3">
            <div class="col-md-8">
                <h5 class="mb-0">
                    <i class="fas fa-images text-primary me-2"></i>
                    Select Image
                </h5>
            </div>
            <div class="col-md-4">
                <input type="text" class="form-control" id="searchFiles" placeholder="Search images...">
            </div>
        </div>
        
        <div id="loadingFiles" class="text-center py-5" style="display: none;">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-3 text-muted">Loading images...</p>
        </div>
        
        <div id="filesGrid" class="row g-3"></div>
        
        <div id="emptyState" class="text-center py-5 text-muted" style="display: none;">
            <i class="fas fa-folder-open fa-3x mb-3"></i>
            <p>No images found</p>
        </div>
        
        <div class="row mt-3">
            <div class="col-12 text-end">
                <button type="button" class="btn btn-secondary" onclick="window.close()">
                    <i class="fas fa-times me-2"></i>Cancel
                </button>
                <button type="button" class="btn btn-primary" id="selectImageBtn" disabled>
                    <i class="fas fa-check me-2"></i>Select Image
                </button>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        const CKEditorFuncNum = <?php echo json_encode($funcNum); ?>;
        const baseUrl = document.querySelector('meta[name="base-url"]').getAttribute('content');
        let selectedFile = null;
        let allFiles = [];
        
        // Load images on page load
        document.addEventListener('DOMContentLoaded', () => {
            loadImages();
            
            // Search functionality
            document.getElementById('searchFiles').addEventListener('input', (e) => {
                filterImages(e.target.value);
            });
            
            // Select button
            document.getElementById('selectImageBtn').addEventListener('click', () => {
                if (selectedFile) {
                    // Path is already normalized in renderImages, just use it directly
                    const fileUrl = baseUrl + '/' + selectedFile.path;
                    window.opener.CKEDITOR.tools.callFunction(CKEditorFuncNum, fileUrl);
                    window.close();
                }
            });
        });
        
        async function loadImages() {
            const loadingIndicator = document.getElementById('loadingFiles');
            const filesGrid = document.getElementById('filesGrid');
            const emptyState = document.getElementById('emptyState');
            
            loadingIndicator.style.display = 'block';
            filesGrid.style.display = 'none';
            emptyState.style.display = 'none';
            
            try {
                const response = await fetch(`${baseUrl}/api/list-files.php?type=images`);
                const data = await response.json();
                
                loadingIndicator.style.display = 'none';
                
                if (data.success && data.files && data.files.length > 0) {
                    // Filter only image files
                    allFiles = data.files.filter(file => {
                        const ext = file.name.split('.').pop().toLowerCase();
                        return ['jpg', 'jpeg', 'png', 'gif', 'svg', 'avif', 'webp', 'bmp', 'ico'].includes(ext);
                    });
                    
                    if (allFiles.length > 0) {
                        renderImages(allFiles);
                    } else {
                        emptyState.style.display = 'block';
                    }
                } else {
                    emptyState.style.display = 'block';
                }
            } catch (error) {
                console.error('Error loading images:', error);
                loadingIndicator.style.display = 'none';
                emptyState.style.display = 'block';
                emptyState.innerHTML = '<i class="fas fa-exclamation-triangle fa-3x mb-3 text-danger"></i><p>Error loading images</p>';
            }
        }
        
        function renderImages(files) {
            const filesGrid = document.getElementById('filesGrid');
            filesGrid.style.display = 'flex';
            
            filesGrid.innerHTML = files.map(file => {
                // Normalize path before rendering
                let normalizedPath = file.path.replace(/\\/g, '/');
                if (normalizedPath.includes(':')) {
                    const parts = normalizedPath.split('/');
                    const uploadsIndex = parts.indexOf('uploads');
                    if (uploadsIndex !== -1) {
                        normalizedPath = parts.slice(uploadsIndex).join('/');
                    }
                }
                
                return `
                    <div class="col-lg-2 col-md-3 col-sm-4 col-6">
                        <div class="media-item card h-100" data-path="${escapeHtml(normalizedPath)}" data-name="${escapeHtml(file.name)}">
                            <div class="card-body p-2 text-center">
                                <img src="${baseUrl}/${normalizedPath}" alt="${escapeHtml(file.name)}" class="mb-2">
                                <small class="d-block text-truncate" title="${escapeHtml(file.name)}">${escapeHtml(file.name)}</small>
                                <small class="text-muted d-block">${formatFileSize(file.size)}</small>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
            
            // Add click handlers
            filesGrid.querySelectorAll('.media-item').forEach(item => {
                item.addEventListener('click', () => {
                    // Remove selection from all items
                    filesGrid.querySelectorAll('.media-item').forEach(i => i.classList.remove('selected'));
                    
                    // Select clicked item
                    item.classList.add('selected');
                    
                    // Store the original path from dataset
                    selectedFile = { 
                        path: item.dataset.path,
                        name: item.dataset.name 
                    };
                    
                    document.getElementById('selectImageBtn').disabled = false;
                });
                
                // Double-click to select immediately
                item.addEventListener('dblclick', () => {
                    item.click();
                    document.getElementById('selectImageBtn').click();
                });
            });
        }
        
        function filterImages(searchTerm) {
            if (!searchTerm.trim()) {
                renderImages(allFiles);
                return;
            }
            
            const filtered = allFiles.filter(file => 
                file.name.toLowerCase().includes(searchTerm.toLowerCase())
            );
            
            if (filtered.length > 0) {
                renderImages(filtered);
                document.getElementById('emptyState').style.display = 'none';
            } else {
                document.getElementById('filesGrid').style.display = 'none';
                document.getElementById('emptyState').style.display = 'block';
            }
        }
        
        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
        }
        
        function escapeHtml(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return text ? String(text).replace(/[&<>"']/g, m => map[m]) : '';
        }
    </script>
</body>
</html>
