/**
 * Xeluxe Admin CMS - Projects Management JavaScript
 */

class ProjectsManager {
    constructor() {
        this.baseUrl = '';
        this.categories = [];
        this.projects = [];
        this.currentCategoryId = null;
        this.currentProjectId = null;
        this.mediaLibraryTarget = null;
        this._selectedFile = null;
        this.contentEditor = null;
        this.init();
    }
    
    init() {
        // Set base URL
        const baseUrlMeta = document.querySelector('meta[name="base-url"]');
        this.baseUrl = baseUrlMeta ? baseUrlMeta.getAttribute('content') : window.location.origin;
        
        this.initTinyMCE();
        this.bindEvents();
        this.loadCategories();
        this.handleTabChanges();
    }
    
    initTinyMCE() {
        const self = this;
        
        // Initialize simple editor for category short description
        if (document.getElementById('category_short_description')) {
            TinyMCEConfig.initSimple('#category_short_description', 200, (editor) => {
                self.categoryDescEditor = editor;
            });
        }
        
        // Initialize full editor for category description with media library
        if (document.getElementById('category_description')) {
            TinyMCEConfig.initFull('#category_description', 400, self, (editor) => {
                self.categoryFullDescEditor = editor;
            });
        }
        
        // Initialize full editor for project content with media library
        if (document.getElementById('project_content')) {
            TinyMCEConfig.initFull('#project_content', 500, self, (editor) => {
                self.contentEditor = editor;
            });
        }
    }
    
    bindEvents() {
        // Category management
        document.getElementById('addCategoryBtn')?.addEventListener('click', () => this.openCategoryModal());
        document.getElementById('saveCategoryBtn')?.addEventListener('click', () => this.saveCategory());
        
        // Project management
        document.getElementById('addProjectBtn')?.addEventListener('click', () => this.openProjectModal());
        document.getElementById('saveProjectBtn')?.addEventListener('click', () => this.saveProject());
        document.getElementById('generateSlugBtn')?.addEventListener('click', () => this.generateSlug());
        
        // Auto-generate slug on title change
        document.getElementById('project_title')?.addEventListener('blur', () => {
            const slugInput = document.getElementById('project_slug');
            if (!slugInput.value) {
                this.generateSlug();
            }
        });
        
        // Media library
        document.getElementById('browseCategoryImage')?.addEventListener('click', () => this.openMediaLibrary('category_featured_image'));
        document.getElementById('browseFeaturedImage')?.addEventListener('click', () => this.openMediaLibrary('project_featured_image'));
        document.getElementById('browseGalleryImages')?.addEventListener('click', () => this.openMediaLibraryMultiple('project_gallery_images'));
    }
    
    handleTabChanges() {
        const tabs = document.querySelectorAll('#projectsTabs button[data-bs-toggle="tab"]');
        tabs.forEach(tab => {
            tab.addEventListener('shown.bs.tab', (e) => {
                const tabId = e.target.getAttribute('data-bs-target').substring(1);
                
                if (tabId === 'projects-list') {
                    this.loadProjects();
                }
            });
        });
    }
    
    // Categories Management (Sectors)
    async loadCategories() {
        try {
            const response = await fetch(`${this.baseUrl}/api/project-categories.php?action=list`);
            const data = await response.json();
            
            if (data.success) {
                this.categories = data.categories || [];
                this.renderCategoriesTable();
                this.populateCategoryDropdowns();
            }
        } catch (error) {
            console.error('Error loading categories:', error);
            this.showAlert('Error loading categories: ' + error.message, 'danger');
        }
    }
    
    renderCategoriesTable() {
        const tbody = document.getElementById('categoriesTableBody');
        
        if (this.categories.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center text-muted">No categories found. Click "Add Category" to create one.</td>
                </tr>
            `;
            return;
        }
        
        const baseUrl = this.baseUrl;
        
        tbody.innerHTML = this.categories.map(cat => {
            // Handle image
            const imageHtml = cat.featured_image 
                ? `<img src="${baseUrl}/${cat.featured_image}" alt="${this.escapeHtml(cat.category_name)}" style="max-width: 60px; max-height: 60px; object-fit: cover; border-radius: 4px;">`
                : '<span class="text-muted"><i class="fas fa-image"></i></span>';
            
            // Handle description - strip HTML and truncate
            let descriptionText = '';
            if (cat.short_description) {
                const tempDiv = document.createElement('div');
                tempDiv.innerHTML = cat.short_description;
                descriptionText = tempDiv.textContent || tempDiv.innerText || '';
                if (descriptionText.length > 100) {
                    descriptionText = descriptionText.substring(0, 100) + '...';
                }
            }
            const descriptionHtml = descriptionText 
                ? `<span class="text-muted">${this.escapeHtml(descriptionText)}</span>`
                : '<span class="text-muted fst-italic">No description</span>';
            
            return `
            <tr>
                <td>${cat.view_order}</td>
                <td class="text-center">${imageHtml}</td>
                <td>${this.escapeHtml(cat.category_name)}</td>
                <td>${descriptionHtml}</td>
                <td>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="featured_cat_${cat.id}" 
                               ${parseInt(cat.is_featured) === 1 ? 'checked' : ''} 
                               onchange="projectsManager.toggleCategoryFeatured(${cat.id}, this.checked)">
                        <label class="form-check-label" for="featured_cat_${cat.id}"></label>
                    </div>
                </td>
                <td>
                    <span class="badge bg-${cat.is_active ? 'success' : 'secondary'}">
                        ${cat.is_active ? 'Active' : 'Inactive'}
                    </span>
                </td>
                <td>
                    <button class="btn btn-sm btn-outline-primary" onclick="projectsManager.editCategory(${cat.id})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" onclick="projectsManager.deleteCategory(${cat.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>`;
        }).join('');
    }
    
    populateCategoryDropdowns() {
        const projectSelect = document.getElementById('project_category_id');
        
        const options = this.categories
            .filter(cat => cat.is_active)
            .map(cat => `<option value="${cat.id}">${this.escapeHtml(cat.category_name)}</option>`)
            .join('');
        
        if (projectSelect) {
            projectSelect.innerHTML = '<option value="">Select</option>' + options;
        }
    }
    
    openCategoryModal(categoryId = null) {
        this.currentCategoryId = categoryId;
        const modal = new bootstrap.Modal(document.getElementById('categoryModal'));
        const form = document.getElementById('categoryForm');
        form.reset();
        
        if (categoryId) {
            document.getElementById('categoryModalTitle').textContent = 'Edit Category';
            const category = this.categories.find(c => c.id == categoryId);
            if (category) {
                document.getElementById('category_id').value = category.id;
                document.getElementById('category_name').value = category.category_name;
                const slugInput = document.getElementById('category_slug');
                if (slugInput) {
                    slugInput.value = category.slug || '';
                    delete slugInput.dataset.manuallyEdited;
                }
                document.getElementById('category_featured_image').value = category.featured_image || '';
                document.getElementById('category_view_order').value = category.view_order || 0;
                document.getElementById('category_is_active').checked = category.is_active == 1;
                
                // Set TinyMCE content for short description
                if (this.categoryDescEditor) {
                    this.categoryDescEditor.setContent(category.short_description || '');
                }
                
                // Set TinyMCE content for full description
                if (this.categoryFullDescEditor) {
                    this.categoryFullDescEditor.setContent(category.description || '');
                }
            }
        } else {
            document.getElementById('categoryModalTitle').textContent = 'Add Category';
            document.getElementById('category_id').value = '';
            const slugInput = document.getElementById('category_slug');
            if (slugInput) {
                slugInput.value = '';
                delete slugInput.dataset.manuallyEdited;
            }
            document.getElementById('category_featured_image').value = '';
            
            // Clear TinyMCE content for short description
            if (this.categoryDescEditor) {
                this.categoryDescEditor.setContent('');
            }
            
            // Clear TinyMCE content for full description
            if (this.categoryFullDescEditor) {
                this.categoryFullDescEditor.setContent('');
            }
        }
        
        // Setup slug auto-generation event listeners
        this.setupCategorySlugListeners();
        
        modal.show();
    }
    
    async saveCategory() {
        const form = document.getElementById('categoryForm');
        const formData = new FormData(form);
        
        const categoryId = document.getElementById('category_id').value;
        formData.append('action', categoryId ? 'update' : 'create');
        
        // Get content from TinyMCE editors
        if (this.categoryDescEditor) {
            formData.set('short_description', this.categoryDescEditor.getContent());
        }
        
        if (this.categoryFullDescEditor) {
            formData.set('description', this.categoryFullDescEditor.getContent());
        }
        
        try {
            const response = await fetch(`${this.baseUrl}/api/project-categories.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message, 'success');
                bootstrap.Modal.getInstance(document.getElementById('categoryModal')).hide();
                this.loadCategories();
            } else {
                this.showAlert(data.message, 'danger');
            }
        } catch (error) {
            console.error('Error saving category:', error);
            this.showAlert('Error saving category: ' + error.message, 'danger');
        }
    }
    
    setupCategorySlugListeners() {
        const categoryNameInput = document.getElementById('category_name');
        const categorySlugInput = document.getElementById('category_slug');
        
        if (!categoryNameInput || !categorySlugInput) return;
        
        // Remove existing listeners to avoid duplicates
        const newCategoryName = categoryNameInput.cloneNode(true);
        const newCategorySlug = categorySlugInput.cloneNode(true);
        categoryNameInput.parentNode.replaceChild(newCategoryName, categoryNameInput);
        categorySlugInput.parentNode.replaceChild(newCategorySlug, categorySlugInput);
        
        // Add fresh listeners
        newCategoryName.addEventListener('input', (e) => {
            if (!newCategorySlug.dataset.manuallyEdited) {
                newCategorySlug.value = this.generateSlugFromText(e.target.value);
            }
        });
        
        newCategorySlug.addEventListener('input', (e) => {
            e.target.dataset.manuallyEdited = 'true';
        });
    }
    
    editCategory(id) {
        this.openCategoryModal(id);
    }
    
    async toggleCategoryFeatured(id, isFeatured) {
        const formData = new FormData();
        formData.append('action', 'toggle_featured');
        formData.append('id', id);
        formData.append('is_featured', isFeatured ? 1 : 0);
        
        try {
            const response = await fetch(`${this.baseUrl}/api/project-categories.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert('Featured status updated', 'success');
                this.loadCategories();
            } else {
                this.showAlert(data.message, 'danger');
                // Revert the checkbox
                document.getElementById(`featured_cat_${id}`).checked = !isFeatured;
            }
        } catch (error) {
            console.error('Error toggling featured status:', error);
            this.showAlert('Error updating featured status', 'danger');
            // Revert the checkbox
            document.getElementById(`featured_cat_${id}`).checked = !isFeatured;
        }
    }
    
    async deleteCategory(id) {
        if (!confirm('Are you sure you want to delete this category?')) {
            return;
        }
        
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);
        
        try {
            const response = await fetch(`${this.baseUrl}/api/project-categories.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message, 'success');
                this.loadCategories();
            } else {
                this.showAlert(data.message, 'danger');
            }
        } catch (error) {
            console.error('Error deleting category:', error);
            this.showAlert('Error deleting category: ' + error.message, 'danger');
        }
    }
    
    // Projects Management
    async loadProjects() {
        try {
            const response = await fetch(`${this.baseUrl}/api/projects.php?action=list`);
            const data = await response.json();
            
            if (data.success) {
                this.projects = data.projects || [];
                this.renderProjectsTable();
            }
        } catch (error) {
            console.error('Error loading projects:', error);
            this.showAlert('Error loading projects: ' + error.message, 'danger');
        }
    }
    
    renderProjectsTable() {
        const tbody = document.getElementById('projectsTableBody');
        
        if (this.projects.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="8" class="text-center text-muted">No projects found. Click "Add Project" to create one.</td>
                </tr>
            `;
            return;
        }
        
        tbody.innerHTML = this.projects.map(project => `
            <tr>
                <td>${project.view_order || 0}</td>
                <td>${this.escapeHtml(project.title)}</td>
                <td><small class="text-muted">${this.escapeHtml(project.slug)}</small></td>
                <td>${this.escapeHtml(project.category_name || 'N/A')}</td>
                <td>
                    ${project.featured_image ? 
                        `<img src="${this.baseUrl}/${project.featured_image}" alt="Image" style="max-width: 40px; max-height: 40px; object-fit: cover;">` : 
                        '<span class="text-muted">No image</span>'}
                </td>
                <td>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="featured_proj_${project.id}" 
                               ${parseInt(project.is_featured) === 1 ? 'checked' : ''} 
                               onchange="projectsManager.toggleProjectFeatured(${project.id}, this.checked)">
                        <label class="form-check-label" for="featured_proj_${project.id}"></label>
                    </div>
                </td>
                <td>
                    <span class="badge bg-${project.is_active ? 'success' : 'secondary'}">
                        ${project.is_active ? 'Active' : 'Inactive'}
                    </span>
                </td>
                <td>
                    <button class="btn btn-sm btn-outline-primary" onclick="projectsManager.editProject(${project.id})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" onclick="projectsManager.deleteProject(${project.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `).join('');
    }
    
    openProjectModal(projectId = null) {
        this.currentProjectId = projectId;
        const modal = new bootstrap.Modal(document.getElementById('projectModal'), {
            backdrop: 'static',
            keyboard: false,
            focus: false  // Disable focus enforcement for TinyMCE compatibility
        });
        const form = document.getElementById('projectForm');
        form.reset();
        
        if (projectId) {
            document.getElementById('projectModalTitle').textContent = 'Edit Project';
            this.loadProjectData(projectId);
        } else {
            document.getElementById('projectModalTitle').textContent = 'Add Project';
            document.getElementById('project_id').value = '';
            
            if (this.contentEditor) {
                this.contentEditor.setContent('');
            }
            
            // Clear gallery preview
            this.updateGalleryPreview([]);
        }
        
        modal.show();
    }
    
    async loadProjectData(id) {
        try {
            const response = await fetch(`${this.baseUrl}/api/projects.php?action=get&id=${id}`);
            const data = await response.json();
            
            if (data.success && data.project) {
                const project = data.project;
                console.log('Loading project data:', project);
                
                document.getElementById('project_id').value = project.id;
                document.getElementById('project_category_id').value = project.category_id || '';
                document.getElementById('project_title').value = project.title || '';
                document.getElementById('project_slug').value = project.slug || '';
                document.getElementById('project_short_description').value = project.short_description || '';
                document.getElementById('project_location').value = project.location || '';
                document.getElementById('project_featured_image').value = project.featured_image || '';
                
                // Set gallery images with null check
                const galleryField = document.getElementById('project_gallery_images');
                if (galleryField) {
                    galleryField.value = project.gallery_images || '';
                }
                
                document.getElementById('project_view_order').value = project.view_order || 0;
                document.getElementById('project_is_active').checked = project.is_active == 1;
                document.getElementById('project_is_featured').checked = project.is_featured == 1;
                
                // SEO Fields removed - manage via SEO Manager page
                
                if (this.contentEditor) {
                    this.contentEditor.setContent(project.content || '');
                }
                
                // Update gallery preview if there are gallery images
                if (project.gallery_images) {
                    const galleryImages = project.gallery_images.split(',').filter(img => img.trim());
                    this.updateGalleryPreview(galleryImages);
                }
            }
        } catch (error) {
            console.error('Error loading project data:', error);
            this.showAlert('Error loading project data: ' + error.message, 'danger');
        }
    }
    
    // Format date for datetime-local input
    formatDateTimeLocal(date) {
        if (!date) return '';
        const d = new Date(date);
        const year = d.getFullYear();
        const month = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        const hours = String(d.getHours()).padStart(2, '0');
        const minutes = String(d.getMinutes()).padStart(2, '0');
        return `${year}-${month}-${day}T${hours}:${minutes}`;
    }
    
    openMediaLibrary(targetOrCallback) {
        console.log('[MediaLibrary] ========== openMediaLibrary START ==========');
        console.log('[MediaLibrary] openMediaLibrary called with:', typeof targetOrCallback);
        console.log('[MediaLibrary] this object:', this);
        this._mediaTarget = targetOrCallback;
        this._selectedFile = null;
        this._multipleSelection = false;
        const modalElement = document.getElementById('mediaLibraryModal');
        console.log('[MediaLibrary] Modal element found:', !!modalElement);
        const modal = new bootstrap.Modal(modalElement, {
            backdrop: true,
            keyboard: true
        });
        console.log('[MediaLibrary] Bootstrap Modal instance created');
        
        // Clean up backdrop when modal is closed
        modalElement.addEventListener('hidden.bs.modal', function cleanupBackdrop() {
            document.querySelectorAll('.modal-backdrop').forEach(backdrop => backdrop.remove());
            document.body.classList.remove('modal-open');
            document.body.style.overflow = '';
            document.body.style.paddingRight = '';
            modalElement.removeEventListener('hidden.bs.modal', cleanupBackdrop);
        });
        
        this.loadMediaLibraryFiles();
        console.log('[MediaLibrary] About to show modal...');
        modal.show();
        console.log('[MediaLibrary] Modal.show() called');
        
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
            console.log('[MediaLibrary] Select button clicked');
            console.log('[MediaLibrary] _selectedFile:', this._selectedFile);
            console.log('[MediaLibrary] _mediaTarget type:', typeof this._mediaTarget);
            
            if (this._selectedFile && this._mediaTarget) {
                const imageUrl = this.baseUrl + '/' + this._selectedFile;
                console.log('[MediaLibrary] Full image URL:', imageUrl);
                
                // Check if it's a callback function (from TinyMCE) or a field name
                if (typeof this._mediaTarget === 'function') {
                    console.log('[MediaLibrary] Calling TinyMCE callback function');
                    
                    // Call TinyMCE callback FIRST
                    this._mediaTarget(imageUrl);
                    console.log('[MediaLibrary] TinyMCE callback completed');
                    
                    // Then close modal and cleanup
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
                    
                } else {
                    console.log('[MediaLibrary] Setting form field:', this._mediaTarget);
                    // Form field - try different naming patterns
                    let field = document.getElementById(this._mediaTarget);
                    if (!field) {
                        // Try with project_ prefix
                        field = document.getElementById('project_' + this._mediaTarget);
                    }
                    
                    if (field) {
                        field.value = this._selectedFile;
                        console.log('[MediaLibrary] Form field value set');
                    } else {
                        console.error('[MediaLibrary] Form field not found:', this._mediaTarget);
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
                }
                
                console.log('[MediaLibrary] Modal closing initiated');
                this._selectedFile = null;
                this._mediaTarget = null;
                selectBtn.disabled = true;
            } else {
                console.error('[MediaLibrary] Selection incomplete:', {
                    hasFile: !!this._selectedFile,
                    hasTarget: !!this._mediaTarget
                });
            }
        };
    }
    
    openMediaLibraryMultiple(target) {
        console.log('[MediaLibrary] ========== openMediaLibraryMultiple START ==========');
        console.log('[MediaLibrary] Target field:', target);
        this._mediaTarget = target;
        this._selectedFiles = [];
        this._multipleSelection = true;
        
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
        selectBtn.textContent = 'Select Images (0)';
        
        // Setup select button handler for multiple selection
        selectBtn.onclick = () => {
            console.log('[MediaLibrary] Multiple select button clicked');
            console.log('[MediaLibrary] Selected files:', this._selectedFiles);
            
            if (this._selectedFiles.length > 0 && this._mediaTarget) {
                let field = document.getElementById(this._mediaTarget);
                if (!field) {
                    field = document.getElementById('project_' + this._mediaTarget);
                }
                
                if (field) {
                    // For gallery images, append to existing images instead of replacing
                    if (this._mediaTarget === 'project_gallery_images') {
                        const existingImages = field.value ? field.value.split(',').filter(img => img.trim()) : [];
                        const newImages = this._selectedFiles.filter(img => !existingImages.includes(img));
                        const allImages = [...existingImages, ...newImages];
                        field.value = allImages.join(',');
                        console.log('[MediaLibrary] Gallery images updated:', field.value);
                        this.updateGalleryPreview(allImages);
                    } else {
                        // For single image fields, replace
                        field.value = this._selectedFiles.join(',');
                        console.log('[MediaLibrary] Field value set to:', field.value);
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
                
                this._selectedFiles = [];
                this._mediaTarget = null;
                this._multipleSelection = false;
                selectBtn.disabled = true;
                selectBtn.textContent = 'Select Image';
            }
        };
    }
    
    loadMediaLibraryFiles() {
        console.log('[MediaLibrary] loadMediaLibraryFiles called');
        const grid = document.getElementById('modalFilesGrid');
        const loading = document.getElementById('modalLoadingFiles');
        const empty = document.getElementById('modalEmptyState');
        const searchInput = document.getElementById('modalSearchFiles');
        
        console.log('[MediaLibrary] Grid element:', !!grid, 'Loading element:', !!loading);
        
        // Bind search
        if (searchInput) {
            searchInput.value = '';
            // Remove any existing listeners by cloning the element
            const newSearchInput = searchInput.cloneNode(true);
            searchInput.parentNode.replaceChild(newSearchInput, searchInput);
            newSearchInput.addEventListener('input', (e) => this.filterMediaLibraryFiles(e.target.value));
        }
        
        loading.style.display = 'block';
        grid.style.display = 'none';
        empty.style.display = 'none';
        
        console.log('[MediaLibrary] Fetching files from API...');
        fetch(this.baseUrl + '/api/list-files.php?action=list&type=images')
            .then(response => response.json())
            .then(data => {
                console.log('[MediaLibrary] API response received:', data);
                loading.style.display = 'none';
                
                if (data.success && data.files && data.files.length > 0) {
                    this._allMediaFiles = data.files;
                    console.log('[MediaLibrary] Rendering ' + data.files.length + ' files');
                    this.renderMediaLibraryFiles(data.files);
                } else {
                    empty.style.display = 'block';
                }
            })
            .catch(error => {
                console.error('[MediaLibrary] Error loading files:', error);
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
                    <div class="card h-100" style="cursor: pointer;" onclick="projectsManager.selectMediaFile('${file.path}', event)">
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
    
    selectMediaFile(path, event) {
        console.log('[MediaLibrary] selectMediaFile called with path:', path);
        const selectBtn = document.getElementById('selectImageBtn');
        
        if (this._multipleSelection) {
            // Multiple selection mode
            const index = this._selectedFiles.indexOf(path);
            if (index > -1) {
                // Deselect
                this._selectedFiles.splice(index, 1);
                event.currentTarget.classList.remove('border-primary');
            } else {
                // Select
                this._selectedFiles.push(path);
                event.currentTarget.classList.add('border-primary');
            }
            
            selectBtn.disabled = this._selectedFiles.length === 0;
            selectBtn.textContent = `Select Images (${this._selectedFiles.length})`;
            console.log('[MediaLibrary] Selected files:', this._selectedFiles);
        } else {
            // Single selection mode
            this._selectedFile = path;
            selectBtn.disabled = false;
            selectBtn.textContent = 'Select Image';
            console.log('[MediaLibrary] File selected, button enabled');
            
            // Visual feedback
            document.querySelectorAll('#modalFilesGrid .card').forEach(card => {
                card.classList.remove('border-primary');
            });
            event.currentTarget.classList.add('border-primary');
        }
    }
    
    async generateSlug() {
        const title = document.getElementById('project_title').value;
        const projectId = document.getElementById('project_id').value;
        
        if (!title) {
            this.showAlert('Please enter a title first', 'warning');
            return;
        }
        
        try {
            const url = `${this.baseUrl}/api/projects.php?action=generate_slug&title=${encodeURIComponent(title)}${projectId ? '&id=' + projectId : ''}`;
            const response = await fetch(url);
            const data = await response.json();
            
            if (data.success) {
                document.getElementById('project_slug').value = data.slug;
            } else {
                this.showAlert(data.message, 'danger');
            }
        } catch (error) {
            console.error('Error generating slug:', error);
            this.showAlert('Error generating slug: ' + error.message, 'danger');
        }
    }
    
    async saveProject() {
        const form = document.getElementById('projectForm');
        const formData = new FormData(form);
        
        const projectId = document.getElementById('project_id').value;
        formData.append('action', projectId ? 'update' : 'create');
        
        // Get TinyMCE content
        if (this.contentEditor) {
            formData.set('content', this.contentEditor.getContent());
        }
        
        try {
            const response = await fetch(`${this.baseUrl}/api/projects.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message, 'success');
                bootstrap.Modal.getInstance(document.getElementById('projectModal')).hide();
                this.loadProjects();
            } else {
                this.showAlert(data.message, 'danger');
            }
        } catch (error) {
            console.error('Error saving project:', error);
            this.showAlert('Error saving project: ' + error.message, 'danger');
        }
    }
    
    editProject(id) {
        this.openProjectModal(id);
    }
    
    async deleteProject(id) {
        if (!confirm('Are you sure you want to delete this project?')) {
            return;
        }
        
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);
        
        try {
            const response = await fetch(`${this.baseUrl}/api/projects.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message, 'success');
                this.loadProjects();
            } else {
                this.showAlert(data.message, 'danger');
            }
        } catch (error) {
            console.error('Error deleting project:', error);
            this.showAlert('Error deleting project: ' + error.message, 'danger');
        }
    }
    
    async toggleProjectFeatured(id, isFeatured) {
        const formData = new FormData();
        formData.append('action', 'toggle_featured');
        formData.append('id', id);
        formData.append('is_featured', isFeatured ? 1 : 0);
        
        try {
            const response = await fetch(`${this.baseUrl}/api/projects.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert('Featured status updated', 'success');
                this.loadProjects();
            } else {
                this.showAlert(data.message, 'danger');
                // Revert the checkbox
                document.getElementById(`featured_proj_${id}`).checked = !isFeatured;
            }
        } catch (error) {
            console.error('Error toggling featured status:', error);
            this.showAlert('Error updating featured status', 'danger');
            // Revert the checkbox
            document.getElementById(`featured_proj_${id}`).checked = !isFeatured;
        }
    }
    
    // Utility functions
    showAlert(message, type = 'info') {
        const container = document.getElementById('projectsAlertContainer');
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
    
    generateSlugFromText(text) {
        return text
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9\s-]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-');
    }
    
    // Gallery Management Functions
    updateGalleryPreview(images) {
        const container = document.getElementById('galleryPreviewContainer');
        const grid = document.getElementById('galleryPreviewGrid');
        
        // Ensure elements exist
        if (!container || !grid) {
            console.warn('Gallery preview elements not found');
            return;
        }
        
        if (!images || images.length === 0) {
            container.style.display = 'none';
            grid.innerHTML = '';
            return;
        }
        
        container.style.display = 'block';
        grid.innerHTML = images.map((imagePath, index) => `
            <div class="col-6 col-sm-4 col-md-3 col-lg-2" data-index="${index}" draggable="true">
                <div class="card position-relative gallery-item" style="cursor: move;">
                    <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 m-1" 
                            onclick="projectsManager.removeGalleryImage(${index})" 
                            style="z-index: 10; padding: 0.25rem 0.5rem;">
                        <i class="fas fa-times"></i>
                    </button>
                    <img src="${this.baseUrl}/${imagePath}" class="card-img-top" style="height: 120px; object-fit: cover;">
                    <div class="card-body p-2 text-center">
                        <small class="text-muted"><i class="fas fa-grip-vertical me-1"></i>${index + 1}</small>
                    </div>
                </div>
            </div>
        `).join('');
        
        // Initialize drag and drop
        this.initGalleryDragDrop();
    }
    
    initGalleryDragDrop() {
        const grid = document.getElementById('galleryPreviewGrid');
        let draggedElement = null;
        
        grid.querySelectorAll('[draggable="true"]').forEach(item => {
            item.addEventListener('dragstart', (e) => {
                draggedElement = item;
                item.style.opacity = '0.5';
                e.dataTransfer.effectAllowed = 'move';
            });
            
            item.addEventListener('dragend', (e) => {
                item.style.opacity = '1';
            });
            
            item.addEventListener('dragover', (e) => {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';
                
                if (item !== draggedElement) {
                    const rect = item.getBoundingClientRect();
                    const midpoint = rect.left + rect.width / 2;
                    
                    if (e.clientX < midpoint) {
                        item.parentNode.insertBefore(draggedElement, item);
                    } else {
                        item.parentNode.insertBefore(draggedElement, item.nextSibling);
                    }
                }
            });
            
            item.addEventListener('drop', (e) => {
                e.preventDefault();
                this.updateGalleryOrder();
            });
        });
    }
    
    updateGalleryOrder() {
        const grid = document.getElementById('galleryPreviewGrid');
        const field = document.getElementById('project_gallery_images');
        
        if (!grid || !field) return;
        
        const items = grid.querySelectorAll('[data-index]');
        
        const currentImages = field.value.split(',').filter(img => img.trim());
        const newOrder = [];
        
        items.forEach((item, newIndex) => {
            const oldIndex = parseInt(item.getAttribute('data-index'));
            newOrder.push(currentImages[oldIndex]);
            item.setAttribute('data-index', newIndex);
            
            // Update the number display
            const numberDisplay = item.querySelector('.card-body small');
            if (numberDisplay) {
                numberDisplay.innerHTML = `<i class="fas fa-grip-vertical me-1"></i>${newIndex + 1}`;
            }
        });
        
        field.value = newOrder.join(',');
    }
    
    removeGalleryImage(index) {
        const field = document.getElementById('project_gallery_images');
        if (!field) return;
        
        const images = field.value.split(',').filter(img => img.trim());
        images.splice(index, 1);
        
        field.value = images.join(',');
        this.updateGalleryPreview(images);
    }
}

// Initialize on page load
let projectsManager;
document.addEventListener('DOMContentLoaded', () => {
    projectsManager = new ProjectsManager();
});
