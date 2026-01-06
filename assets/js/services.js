/**
 * Xeluxe Admin CMS - Services Management JavaScript
 */

class ServicesManager {
    constructor() {
        this.baseUrl = '';
        this.categories = [];
        this.subcategories = [];
        this.services = [];
        this.currentCategoryId = null;
        this.currentSubcategoryId = null;
        this.currentServiceId = null;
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
        
        // Initialize full editor for service content with media library
        if (document.getElementById('service_content')) {
            TinyMCEConfig.initFull('#service_content', 500, self, (editor) => {
                self.contentEditor = editor;
            });
        }
    }
    
    bindEvents() {
        // Category management
        document.getElementById('addCategoryBtn')?.addEventListener('click', () => this.openCategoryModal());
        document.getElementById('saveCategoryBtn')?.addEventListener('click', () => this.saveCategory());
        
        // Subcategory management
        document.getElementById('addSubcategoryBtn')?.addEventListener('click', () => this.openSubcategoryModal());
        document.getElementById('saveSubcategoryBtn')?.addEventListener('click', () => this.saveSubcategory());
        
        // Service management
        document.getElementById('addServiceBtn')?.addEventListener('click', () => this.openServiceModal());
        document.getElementById('saveServiceBtn')?.addEventListener('click', () => this.saveService());
        document.getElementById('generateSlugBtn')?.addEventListener('click', () => this.generateSlug());
        
        // Auto-generate slug on title change
        document.getElementById('service_title')?.addEventListener('blur', () => {
            const slugInput = document.getElementById('service_slug');
            if (!slugInput.value) {
                this.generateSlug();
            }
        });
        
        // Media library
        document.getElementById('browseCategoryImage')?.addEventListener('click', () => this.openMediaLibrary('category_featured_image'));
        document.getElementById('browseFeaturedImage')?.addEventListener('click', () => this.openMediaLibrary('featured_image'));
        document.getElementById('browseOgImage')?.addEventListener('click', () => this.openMediaLibrary('og_image'));
        
        // Category change event - filter subcategories
        document.getElementById('service_category_id')?.addEventListener('change', (e) => this.filterSubcategories(e.target.value));
    }
    
    handleTabChanges() {
        const tabs = document.querySelectorAll('#servicesTabs button[data-bs-toggle="tab"]');
        tabs.forEach(tab => {
            tab.addEventListener('shown.bs.tab', (e) => {
                const tabId = e.target.getAttribute('data-bs-target').substring(1);
                
                if (tabId === 'subcategories') {
                    this.loadSubcategories();
                } else if (tabId === 'services-list') {
                    this.loadServices();
                }
            });
        });
    }
    
    // Categories Management
    async loadCategories() {
        try {
            const response = await fetch(`${this.baseUrl}/api/service-categories.php?action=list`);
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
                    <td colspan="6" class="text-center text-muted">No categories found. Click "Add Category" to create one.</td>
                </tr>
            `;
            return;
        }
        
        tbody.innerHTML = this.categories.map(cat => {
            // Handle image
            const imageHtml = cat.featured_image 
                ? `<img src="${this.baseUrl}/${cat.featured_image}" alt="${this.escapeHtml(cat.category_name)}" style="max-width: 60px; max-height: 60px; object-fit: cover; border-radius: 4px;">`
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
                    <span class="badge bg-${cat.is_active ? 'success' : 'secondary'}">
                        ${cat.is_active ? 'Active' : 'Inactive'}
                    </span>
                </td>
                <td>
                    <button class="btn btn-sm btn-outline-primary" onclick="servicesManager.editCategory(${cat.id})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" onclick="servicesManager.deleteCategory(${cat.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>`;
        }).join('');
    }
    
    populateCategoryDropdowns() {
        const parentSelect = document.getElementById('parent_category_id');
        const serviceSelect = document.getElementById('service_category_id');
        
        const options = this.categories
            .filter(cat => cat.is_active)
            .map(cat => `<option value="${cat.id}">${this.escapeHtml(cat.category_name)}</option>`)
            .join('');
        
        if (parentSelect) {
            parentSelect.innerHTML = '<option value="">Select Category</option>' + options;
        }
        
        if (serviceSelect) {
            serviceSelect.innerHTML = '<option value="">Select</option>' + options;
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
                slugInput.value = category.slug || '';
                // Don't mark as manually edited - allow auto-generation on edit too
                delete slugInput.dataset.manuallyEdited;
                document.getElementById('category_featured_image').value = category.featured_image || '';
                document.getElementById('category_view_order').value = category.view_order || 0;
                document.getElementById('category_is_active').checked = category.is_active == 1;
                
                // Set TinyMCE content
                if (this.categoryDescEditor) {
                    this.categoryDescEditor.setContent(category.short_description || '');
                }
            }
        } else {
            document.getElementById('categoryModalTitle').textContent = 'Add Category';
            document.getElementById('category_id').value = '';
            document.getElementById('category_slug').value = '';
            delete document.getElementById('category_slug').dataset.manuallyEdited;
            document.getElementById('category_featured_image').value = '';
            
            // Clear TinyMCE content
            if (this.categoryDescEditor) {
                this.categoryDescEditor.setContent('');
            }
        }
        
        // Setup slug auto-generation event listeners
        this.setupCategorySlugListeners();
        
        modal.show();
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
    
    async saveCategory() {
        const form = document.getElementById('categoryForm');
        const formData = new FormData(form);
        
        const categoryId = document.getElementById('category_id').value;
        formData.append('action', categoryId ? 'update' : 'create');
        
        // Get content from TinyMCE editor
        if (this.categoryDescEditor) {
            formData.set('short_description', this.categoryDescEditor.getContent());
        }
        
        try {
            const response = await fetch(`${this.baseUrl}/api/service-categories.php`, {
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
    
    editCategory(id) {
        this.openCategoryModal(id);
    }
    
    async deleteCategory(id) {
        if (!confirm('Are you sure you want to delete this category?')) {
            return;
        }
        
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);
        
        try {
            const response = await fetch(`${this.baseUrl}/api/service-categories.php`, {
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
    
    // Sub-categories Management
    async loadSubcategories() {
        try {
            const response = await fetch(`${this.baseUrl}/api/service-subcategories.php?action=list`);
            const data = await response.json();
            
            if (data.success) {
                this.subcategories = data.subcategories || [];
                this.renderSubcategoriesTable();
                this.populateSubcategoryDropdowns();
            }
        } catch (error) {
            console.error('Error loading sub-categories:', error);
            this.showAlert('Error loading sub-categories: ' + error.message, 'danger');
        }
    }
    
    renderSubcategoriesTable() {
        const tbody = document.getElementById('subcategoriesTableBody');
        
        if (this.subcategories.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5" class="text-center text-muted">No sub-categories found. Click "Add Sub-category" to create one.</td>
                </tr>
            `;
            return;
        }
        
        tbody.innerHTML = this.subcategories.map(sub => `
            <tr>
                <td>${sub.view_order}</td>
                <td>${this.escapeHtml(sub.subcategory_name)}</td>
                <td>${this.escapeHtml(sub.parent_name || 'N/A')}</td>
                <td>
                    <span class="badge bg-${sub.is_active ? 'success' : 'secondary'}">
                        ${sub.is_active ? 'Active' : 'Inactive'}
                    </span>
                </td>
                <td>
                    <button class="btn btn-sm btn-outline-primary" onclick="servicesManager.editSubcategory(${sub.id})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" onclick="servicesManager.deleteSubcategory(${sub.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `).join('');
    }
    
    async populateSubcategoryDropdowns(categoryId = null) {
        const serviceSelect = document.getElementById('service_subcategory_id');
        
        if (!serviceSelect) return;
        
        // If no category selected, clear the dropdown
        if (!categoryId) {
            serviceSelect.innerHTML = '<option value="">Select a category first</option>';
            serviceSelect.disabled = true;
            return;
        }
        
        serviceSelect.disabled = false;
        
        try {
            // Fetch subcategories filtered by category from API
            const response = await fetch(`${this.baseUrl}/api/service-subcategories.php?action=list`);
            const data = await response.json();
            
            if (data.success) {
                // Filter by selected category and active status
                const filteredSubcategories = (data.subcategories || [])
                    .filter(sub => sub.is_active && sub.parent_category_id == categoryId);
                
                const options = filteredSubcategories
                    .map(sub => `<option value="${sub.id}">${this.escapeHtml(sub.subcategory_name)}</option>`)
                    .join('');
                
                serviceSelect.innerHTML = '<option value="">Select</option>' + options;
            }
        } catch (error) {
            console.error('Error loading subcategories:', error);
            serviceSelect.innerHTML = '<option value="">Error loading subcategories</option>';
        }
    }
    
    async filterSubcategories(categoryId) {
        await this.populateSubcategoryDropdowns(categoryId);
    }
    
    openSubcategoryModal(subcategoryId = null) {
        this.currentSubcategoryId = subcategoryId;
        const modal = new bootstrap.Modal(document.getElementById('subcategoryModal'));
        const form = document.getElementById('subcategoryForm');
        form.reset();
        
        if (subcategoryId) {
            document.getElementById('subcategoryModalTitle').textContent = 'Edit Sub-category';
            const subcategory = this.subcategories.find(s => s.id == subcategoryId);
            if (subcategory) {
                document.getElementById('subcategory_id').value = subcategory.id;
                document.getElementById('parent_category_id').value = subcategory.parent_category_id;
                document.getElementById('subcategory_name').value = subcategory.subcategory_name;
                document.getElementById('subcategory_is_active').checked = subcategory.is_active == 1;
            }
        } else {
            document.getElementById('subcategoryModalTitle').textContent = 'Add Sub-category';
            document.getElementById('subcategory_id').value = '';
        }
        
        modal.show();
    }
    
    async saveSubcategory() {
        const form = document.getElementById('subcategoryForm');
        const formData = new FormData(form);
        
        const subcategoryId = document.getElementById('subcategory_id').value;
        formData.append('action', subcategoryId ? 'update' : 'create');
        
        try {
            const response = await fetch(`${this.baseUrl}/api/service-subcategories.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message, 'success');
                bootstrap.Modal.getInstance(document.getElementById('subcategoryModal')).hide();
                this.loadSubcategories();
            } else {
                this.showAlert(data.message, 'danger');
            }
        } catch (error) {
            console.error('Error saving sub-category:', error);
            this.showAlert('Error saving sub-category: ' + error.message, 'danger');
        }
    }
    
    editSubcategory(id) {
        this.openSubcategoryModal(id);
    }
    
    async deleteSubcategory(id) {
        if (!confirm('Are you sure you want to delete this sub-category?')) {
            return;
        }
        
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);
        
        try {
            const response = await fetch(`${this.baseUrl}/api/service-subcategories.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message, 'success');
                this.loadSubcategories();
            } else {
                this.showAlert(data.message, 'danger');
            }
        } catch (error) {
            console.error('Error deleting sub-category:', error);
            this.showAlert('Error deleting sub-category: ' + error.message, 'danger');
        }
    }
    
    // Services Management
    async loadServices() {
        try {
            const response = await fetch(`${this.baseUrl}/api/services.php?action=list`);
            const data = await response.json();
            
            if (data.success) {
                this.services = data.services || [];
                this.renderServicesTable();
            }
        } catch (error) {
            console.error('Error loading services:', error);
            this.showAlert('Error loading services: ' + error.message, 'danger');
        }
    }
    
    renderServicesTable() {
        const tbody = document.getElementById('servicesTableBody');
        
        if (this.services.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center text-muted">No services found. Click "Add Service" to create one.</td>
                </tr>
            `;
            return;
        }
        
        tbody.innerHTML = this.services.map(service => `
            <tr>
                <td>${service.display_order || 0}</td>
                <td>${this.escapeHtml(service.title)}</td>
                <td><small class="text-muted">${this.escapeHtml(service.slug)}</small></td>
                <td>${this.escapeHtml(service.category_name || 'N/A')}</td>
                <td>
                    ${service.featured_image ? 
                        `<img src="${this.baseUrl}/${service.featured_image}" alt="Image" style="max-width: 40px; max-height: 40px; object-fit: cover;">` : 
                        '<span class="text-muted">No image</span>'}
                </td>
                <td>
                    <span class="badge bg-${service.is_active ? 'success' : 'secondary'}">
                        ${service.is_active ? 'Active' : 'Inactive'}
                    </span>
                </td>
                <td>
                    <button class="btn btn-sm btn-outline-primary" onclick="servicesManager.editService(${service.id})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" onclick="servicesManager.deleteService(${service.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `).join('');
    }
    
    openServiceModal(serviceId = null) {
        this.currentServiceId = serviceId;
        const modal = new bootstrap.Modal(document.getElementById('serviceModal'), {
            backdrop: 'static',
            keyboard: false,
            focus: false  // Disable focus enforcement for TinyMCE compatibility
        });
        const form = document.getElementById('serviceForm');
        form.reset();
        
        if (serviceId) {
            document.getElementById('serviceModalTitle').textContent = 'Edit Service';
            this.loadServiceData(serviceId);
        } else {
            document.getElementById('serviceModalTitle').textContent = 'Add Service';
            document.getElementById('service_id').value = '';
            
            if (this.contentEditor) {
                this.contentEditor.setContent('');
            }
        }
        
        modal.show();
    }
    
    async loadServiceData(id) {
        try {
            const response = await fetch(`${this.baseUrl}/api/services.php?action=get&id=${id}`);
            const data = await response.json();
            
            if (data.success && data.service) {
                const service = data.service;
                document.getElementById('service_id').value = service.id;
                document.getElementById('service_category_id').value = service.category_id || '';
                document.getElementById('service_title').value = service.title || '';
                document.getElementById('service_slug').value = service.slug || '';
                document.getElementById('service_short_description').value = service.short_description || '';
                document.getElementById('service_featured_image').value = service.featured_image || '';
                document.getElementById('service_display_order').value = service.display_order || 0;
                document.getElementById('service_is_active').checked = service.is_active == 1;
                
                // SEO Fields removed - manage via SEO Manager page
                
                if (this.contentEditor) {
                    this.contentEditor.setContent(service.content || '');
                }
            }
        } catch (error) {
            console.error('Error loading service data:', error);
            this.showAlert('Error loading service data: ' + error.message, 'danger');
        }
    }
    
    openMediaLibrary(targetOrCallback) {
        console.log('[MediaLibrary] ========== openMediaLibrary START ==========');
        console.log('[MediaLibrary] openMediaLibrary called with:', typeof targetOrCallback);
        console.log('[MediaLibrary] this object:', this);
        this._mediaTarget = targetOrCallback;
        this._selectedFile = null;
        
        // Clear search input
        const searchInput = document.getElementById('modalSearchFiles');
        if (searchInput) {
            searchInput.value = '';
        }
        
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
                        // Try with service_ prefix
                        field = document.getElementById('service_' + this._mediaTarget);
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
    
    loadMediaLibraryFiles() {
        console.log('[MediaLibrary] loadMediaLibraryFiles called');
        const grid = document.getElementById('modalFilesGrid');
        const loading = document.getElementById('modalLoadingFiles');
        const empty = document.getElementById('modalEmptyState');
        const searchInput = document.getElementById('modalSearchFiles');
        
        console.log('[MediaLibrary] Grid element:', !!grid, 'Loading element:', !!loading);
        
        // Bind search
        if (searchInput) {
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
                    this._allMediaFiles = data.files; // Store for filtering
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
                    <div class="card h-100" style="cursor: pointer;" onclick="servicesManager.selectMediaFile('${file.path}')">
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
        console.log('[MediaLibrary] selectMediaFile called with path:', path);
        this._selectedFile = path;
        const selectBtn = document.getElementById('selectImageBtn');
        selectBtn.disabled = false;
        console.log('[MediaLibrary] File selected, button enabled');
        
        // Visual feedback
        document.querySelectorAll('#modalFilesGrid .card').forEach(card => {
            card.classList.remove('border-primary');
        });
        event.currentTarget.classList.add('border-primary');
    }
    
    async generateSlug() {
        const title = document.getElementById('service_title').value;
        const serviceId = document.getElementById('service_id').value;
        
        if (!title) {
            this.showAlert('Please enter a title first', 'warning');
            return;
        }
        
        try {
            const url = `${this.baseUrl}/api/services.php?action=generate_slug&title=${encodeURIComponent(title)}${serviceId ? '&id=' + serviceId : ''}`;
            const response = await fetch(url);
            const data = await response.json();
            
            if (data.success) {
                document.getElementById('service_slug').value = data.slug;
            } else {
                this.showAlert(data.message, 'danger');
            }
        } catch (error) {
            console.error('Error generating slug:', error);
            this.showAlert('Error generating slug: ' + error.message, 'danger');
        }
    }
    
    generateSlugFromText(text) {
        return text
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9\s-]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-');
    }
    
    async saveService() {
        const form = document.getElementById('serviceForm');
        const formData = new FormData(form);
        
        const serviceId = document.getElementById('service_id').value;
        formData.append('action', serviceId ? 'update' : 'create');
        
        // Get TinyMCE content
        if (this.contentEditor) {
            formData.set('content', this.contentEditor.getContent());
        }
        
        try {
            const response = await fetch(`${this.baseUrl}/api/services.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message, 'success');
                bootstrap.Modal.getInstance(document.getElementById('serviceModal')).hide();
                this.loadServices();
            } else {
                this.showAlert(data.message, 'danger');
            }
        } catch (error) {
            console.error('Error saving service:', error);
            this.showAlert('Error saving service: ' + error.message, 'danger');
        }
    }
    
    editService(id) {
        this.openServiceModal(id);
    }
    
    async deleteService(id) {
        if (!confirm('Are you sure you want to delete this service?')) {
            return;
        }
        
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);
        
        try {
            const response = await fetch(`${this.baseUrl}/api/services.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message, 'success');
                this.loadServices();
            } else {
                this.showAlert(data.message, 'danger');
            }
        } catch (error) {
            console.error('Error deleting service:', error);
            this.showAlert('Error deleting service: ' + error.message, 'danger');
        }
    }
    
    // Utility functions
    showAlert(message, type = 'info') {
        const container = document.getElementById('servicesAlertContainer');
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
let servicesManager;
document.addEventListener('DOMContentLoaded', () => {
    servicesManager = new ServicesManager();
});
