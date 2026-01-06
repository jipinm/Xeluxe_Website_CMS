/**
 * Xeluxe Admin CMS - Blog Management JavaScript
 */

class BlogManager {
    constructor() {
        this.baseUrl = '';
        this.posts = [];
        this.sectors = [];
        this.services = [];
        this.currentPostId = null;
        this._selectedFile = null;
        this._mediaTarget = null;
        this._allMediaFiles = null;
        this.tinyMceInitialized = false;
        this.init();
    }
    
    init() {
        // Set base URL
        const baseUrlMeta = document.querySelector('meta[name="base-url"]');
        this.baseUrl = baseUrlMeta ? baseUrlMeta.getAttribute('content') : window.location.origin;
        
        this.initTinyMCE();
        this.bindEvents();
        this.loadPageSettings();
        this.loadSectors();
        this.loadServices();
        this.loadPosts();
    }
    
    bindEvents() {
        // Page settings form
        document.getElementById('pageSettingsForm')?.addEventListener('submit', (e) => this.savePageSettings(e));
        
        // Post management
        document.getElementById('addPostBtn')?.addEventListener('click', () => this.openPostModal());
        document.getElementById('savePostBtn')?.addEventListener('click', () => this.savePost());
        
        // Media library
        document.getElementById('browseFeaturedImage')?.addEventListener('click', () => this.openMediaLibrary('featured_image'));
        
        // Slug generation
        document.getElementById('generateSlugBtn')?.addEventListener('click', () => this.generateSlug());
        
        // Auto-generate slug on title change
        document.getElementById('title')?.addEventListener('input', (e) => {
            if (!document.getElementById('post_id').value) {
                this.generateSlug();
            }
        });
    }
    
    async loadPageSettings() {
        try {
            const response = await fetch(`${this.baseUrl}/api/blog-settings.php?action=get`);
            const data = await response.json();
            
            if (data.success && data.settings) {
                document.getElementById('page_title').value = data.settings.page_title || '';
                document.getElementById('page_subtitle').value = data.settings.page_subtitle || '';
            }
        } catch (error) {
            console.error('Error loading page settings:', error);
            this.showAlert('Error loading page settings: ' + error.message, 'danger');
        }
    }
    
    async savePageSettings(e) {
        e.preventDefault();
        
        const formData = new FormData(document.getElementById('pageSettingsForm'));
        formData.append('action', 'save');
        
        try {
            const response = await fetch(`${this.baseUrl}/api/blog-settings.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert('Page settings saved successfully', 'success');
            } else {
                this.showAlert(data.message || 'Error saving page settings', 'danger');
            }
        } catch (error) {
            console.error('Error saving page settings:', error);
            this.showAlert('Error saving page settings: ' + error.message, 'danger');
        }
    }
    
    async loadSectors() {
        try {
            const response = await fetch(`${this.baseUrl}/api/blog.php?action=get_sectors`);
            const data = await response.json();
            
            if (data.success) {
                this.sectors = data.sectors || [];
                this.renderSectorsDropdown();
            }
        } catch (error) {
            console.error('Error loading sectors:', error);
        }
    }
    
    renderSectorsDropdown() {
        const select = document.getElementById('sector_id');
        if (select) {
            const currentValue = select.value;
            select.innerHTML = '<option value="">-- Select Sector --</option>' +
                this.sectors.map(s => `<option value="${s.id}">${this.escapeHtml(s.category_name)}</option>`).join('');
            if (currentValue) select.value = currentValue;
        }
    }
    
    async loadServices() {
        try {
            const response = await fetch(`${this.baseUrl}/api/blog.php?action=get_services`);
            const data = await response.json();
            
            if (data.success) {
                this.services = data.services || [];
                this.renderServicesDropdown();
            }
        } catch (error) {
            console.error('Error loading services:', error);
        }
    }
    
    renderServicesDropdown() {
        const select = document.getElementById('service_id');
        if (select) {
            const currentValue = select.value;
            select.innerHTML = '<option value="">-- Select Service --</option>' +
                this.services.map(s => `<option value="${s.id}">${this.escapeHtml(s.category_name)}</option>`).join('');
            if (currentValue) select.value = currentValue;
        }
    }
    
    async loadPosts() {
        try {
            const response = await fetch(`${this.baseUrl}/api/blog.php?action=list`);
            const data = await response.json();
            
            if (data.success) {
                this.posts = data.posts || [];
                this.renderPostsTable();
            }
        } catch (error) {
            console.error('Error loading posts:', error);
            this.showAlert('Error loading posts: ' + error.message, 'danger');
        }
    }
    
    renderPostsTable() {
        const tbody = document.getElementById('postsTableBody');
        
        if (this.posts.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="9" class="text-center text-muted">No posts found. Click "Add Post" to create one.</td>
                </tr>
            `;
            return;
        }
        
        const baseUrl = this.baseUrl;
        
        tbody.innerHTML = this.posts.map(post => {
            const imageHtml = post.featured_image 
                ? `<img src="${baseUrl}/${post.featured_image}" alt="${this.escapeHtml(post.title)}" style="max-width: 60px; max-height: 60px; object-fit: cover; border-radius: 4px;">`
                : '<span class="text-muted"><i class="fas fa-image"></i></span>';
            
            const createdDate = new Date(post.created_at).toLocaleDateString();
            
            return `
            <tr>
                <td>${post.view_order}</td>
                <td class="text-center">${imageHtml}</td>
                <td>${this.escapeHtml(post.title)}</td>
                <td><span class="badge bg-info">${this.escapeHtml(post.blog_type)}</span></td>
                <td>${post.sector_name ? this.escapeHtml(post.sector_name) : '-'}</td>
                <td>${post.service_name ? this.escapeHtml(post.service_name) : '-'}</td>
                <td>
                    <span class="badge bg-${post.is_active ? 'success' : 'secondary'}">
                        ${post.is_active ? 'Active' : 'Inactive'}
                    </span>
                </td>
                <td>${createdDate}</td>
                <td>
                    <button class="btn btn-sm btn-outline-primary" onclick="blogManager.editPost(${post.id})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" onclick="blogManager.deletePost(${post.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>`;
        }).join('');
    }
    
    openPostModal(postId = null) {
        this.currentPostId = postId;
        const modal = new bootstrap.Modal(document.getElementById('blogModal'), {
            backdrop: 'static',
            keyboard: false,
            focus: false  // Disable focus enforcement for TinyMCE compatibility
        });
        const form = document.getElementById('postForm');
        form.reset();
        
        if (postId) {
            document.getElementById('postModalTitle').textContent = 'Edit Blog Post';
            const post = this.posts.find(p => p.id == postId);
            if (post) {
                document.getElementById('post_id').value = post.id;
                document.getElementById('sector_id').value = post.sector_id || '';
                document.getElementById('service_id').value = post.service_id || '';
                document.getElementById('blog_type').value = post.blog_type || 'Article';
                document.getElementById('title').value = post.title || '';
                document.getElementById('slug').value = post.slug || '';
                document.getElementById('short_description').value = post.short_description || '';
                document.getElementById('featured_image').value = post.featured_image || '';
                document.getElementById('view_order').value = post.view_order || 0;
                document.getElementById('is_active').checked = post.is_active == 1;
                
                // SEO fields removed - manage via SEO Manager page
                
                // Set TinyMCE content after initialization
                setTimeout(() => {
                    if (tinymce.get('content')) {
                        tinymce.get('content').setContent(post.content || '');
                    }
                }, 100);
            }
        } else {
            document.getElementById('postModalTitle').textContent = 'Add Blog Post';
            document.getElementById('post_id').value = '';
            document.getElementById('is_active').checked = true;
            
            setTimeout(() => {
                if (tinymce.get('content')) {
                    tinymce.get('content').setContent('');
                }
            }, 100);
        }
        
        modal.show();
    }
    
    initTinyMCE() {
        const self = this;
        
        // Initialize full editor for post content with media library
        if (document.getElementById('content')) {
            TinyMCEConfig.initFull('#content', 500, self, (editor) => {
                self.contentEditor = editor;
            });
        }
    }
    
    generateSlug() {
        const title = document.getElementById('title').value;
        if (!title) return;
        
        const slug = title.toLowerCase()
            .replace(/[^\w\s-]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-')
            .trim();
        
        document.getElementById('slug').value = slug;
    }
    
    async savePost() {
        // Get TinyMCE content
        if (tinymce.get('content')) {
            document.getElementById('content').value = tinymce.get('content').getContent();
        }
        
        const form = document.getElementById('postForm');
        const formData = new FormData(form);
        
        const postId = document.getElementById('post_id').value;
        formData.append('action', postId ? 'update' : 'create');
        
        try {
            const response = await fetch(`${this.baseUrl}/api/blog.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message || 'Post saved successfully', 'success');
                bootstrap.Modal.getInstance(document.getElementById('blogModal')).hide();
                this.loadPosts();
            } else {
                this.showAlert(data.message || 'Error saving post', 'danger');
            }
        } catch (error) {
            console.error('Error saving post:', error);
            this.showAlert('Error saving post: ' + error.message, 'danger');
        }
    }
    
    editPost(id) {
        this.openPostModal(id);
    }
    
    async deletePost(id) {
        if (!confirm('Are you sure you want to delete this post?')) {
            return;
        }
        
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);
        
        try {
            const response = await fetch(`${this.baseUrl}/api/blog.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message || 'Post deleted successfully', 'success');
                this.loadPosts();
            } else {
                this.showAlert(data.message || 'Error deleting post', 'danger');
            }
        } catch (error) {
            console.error('Error deleting post:', error);
            this.showAlert('Error deleting post: ' + error.message, 'danger');
        }
    }
    
    openMediaLibrary(targetOrCallback) {
        console.log('[Blog MediaLibrary] Opening media library');
        this._mediaTarget = targetOrCallback;
        this._selectedFile = null;
        const modalElement = document.getElementById('mediaLibraryModal');
        const modal = new bootstrap.Modal(modalElement, {
            backdrop: true,
            keyboard: true
        });
        
        // Clean up backdrop when modal is closed
        modalElement.addEventListener('hidden.bs.modal', function cleanupBackdrop() {
            document.querySelectorAll('.modal-backdrop').forEach(backdrop => backdrop.remove());
            document.body.classList.remove('modal-open');
            document.body.style.overflow = '';
            document.body.style.paddingRight = '';
            modalElement.removeEventListener('hidden.bs.modal', cleanupBackdrop);
        });
        
        this.loadMediaLibraryFiles();
        modal.show();
        
        // Fix z-index for backdrop
        setTimeout(() => {
            const backdrop = document.querySelector('.modal-backdrop');
            if (backdrop) {
                backdrop.style.zIndex = '99999';
            }
        }, 10);
        
        // Reset select button
        const selectBtn = document.getElementById('selectImageBtn');
        selectBtn.disabled = true;
        
        // Setup select button handler
        selectBtn.onclick = () => {
            console.log('[Blog MediaLibrary] Select button clicked');
            
            if (this._selectedFile && this._mediaTarget) {
                if (typeof this._mediaTarget === 'function') {
                    // TinyMCE callback
                    this._mediaTarget(this._selectedFile);
                } else {
                    // Regular field
                    const field = document.getElementById(this._mediaTarget);
                    if (field) {
                        field.value = this._selectedFile;
                    }
                }
                
                // Close modal
                const modalInstance = bootstrap.Modal.getInstance(modalElement);
                if (modalInstance) {
                    modalInstance.hide();
                }
                
                // Remove backdrop manually after a short delay
                setTimeout(() => {
                    document.querySelectorAll('.modal-backdrop').forEach(backdrop => backdrop.remove());
                    document.body.classList.remove('modal-open');
                    document.body.style.overflow = '';
                    document.body.style.paddingRight = '';
                }, 300);
                
                this._selectedFile = null;
                this._mediaTarget = null;
                selectBtn.disabled = true;
            }
        };
    }
    
    loadMediaLibraryFiles() {
        console.log('[Blog MediaLibrary] Loading files...');
        const grid = document.getElementById('modalFilesGrid');
        const loading = document.getElementById('modalLoadingFiles');
        const empty = document.getElementById('modalEmptyState');
        const searchInput = document.getElementById('modalSearchFiles');
        
        // Bind search
        if (searchInput) {
            searchInput.value = '';
            const newSearchInput = searchInput.cloneNode(true);
            searchInput.parentNode.replaceChild(newSearchInput, searchInput);
            newSearchInput.addEventListener('input', (e) => this.filterMediaLibraryFiles(e.target.value));
        }
        
        loading.style.display = 'block';
        grid.style.display = 'none';
        empty.style.display = 'none';
        
        fetch(this.baseUrl + '/api/list-files.php?action=list&type=images')
            .then(response => response.json())
            .then(data => {
                console.log('[Blog MediaLibrary] Files loaded:', data);
                loading.style.display = 'none';
                
                if (data.success && data.files && data.files.length > 0) {
                    this._allMediaFiles = data.files;
                    this.renderMediaLibraryFiles(data.files);
                } else {
                    empty.style.display = 'block';
                }
            })
            .catch(error => {
                console.error('[Blog MediaLibrary] Error loading files:', error);
                loading.style.display = 'none';
                empty.style.display = 'block';
            });
    }
    
    renderMediaLibraryFiles(files) {
        const grid = document.getElementById('modalFilesGrid');
        const empty = document.getElementById('modalEmptyState');
        
        if (files.length > 0) {
            grid.style.display = 'flex';
            empty.style.display = 'none';
            grid.innerHTML = files.map(file => `
                <div class="col-md-2 col-sm-3 col-4">
                    <div class="card h-100" style="cursor: pointer;" onclick="blogManager.selectMediaFile('${file.path}')">
                        <img src="${this.baseUrl}/${file.path}" class="card-img-top" style="height: 150px; object-fit: cover;">
                        <div class="card-body p-2">
                            <small class="text-truncate d-block">${file.name}</small>
                        </div>
                    </div>
                </div>
            `).join('');
        } else {
            grid.style.display = 'none';
            empty.style.display = 'block';
        }
    }
    
    filterMediaLibraryFiles(query) {
        if (!this._allMediaFiles) return;
        
        const lowerQuery = query.toLowerCase().trim();
        if (!lowerQuery) {
            this.renderMediaLibraryFiles(this._allMediaFiles);
            return;
        }
        
        const filtered = this._allMediaFiles.filter(file => 
            file.name.toLowerCase().includes(lowerQuery) ||
            file.path.toLowerCase().includes(lowerQuery)
        );
        
        this.renderMediaLibraryFiles(filtered);
    }
    
    selectMediaFile(path) {
        console.log('[Blog MediaLibrary] File selected:', path);
        this._selectedFile = path;
        const selectBtn = document.getElementById('selectImageBtn');
        selectBtn.disabled = false;
        
        // Visual feedback
        document.querySelectorAll('#modalFilesGrid .card').forEach(card => {
            card.classList.remove('border-primary');
        });
        event.currentTarget.classList.add('border-primary');
    }
    
    showAlert(message, type = 'info') {
        const container = document.getElementById('blogAlertContainer');
        const alert = document.createElement('div');
        alert.className = `alert alert-${type} alert-dismissible fade show`;
        alert.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        container.appendChild(alert);
        
        setTimeout(() => {
            alert.remove();
        }, 5000);
    }
    
    escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text ? String(text).replace(/[&<>"']/g, m => map[m]) : '';
    }
}

// Initialize on page load
let blogManager;
document.addEventListener('DOMContentLoaded', () => {
    blogManager = new BlogManager();
});
