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
        
        this.initCKEditor();
        this.bindEvents();
        this.loadCategories();
        this.handleTabChanges();
    }
    
    initCKEditor() {
        // Initialize CKEditor for service content
        const textarea = document.getElementById('service_content');
        if (textarea && typeof CKEDITOR !== 'undefined') {
            var editor = CKEDITOR.replace('service_content', {
                height: 400,
                extraPlugins: 'bootstrapdiv,bootstraptemplates',
                allowedContent: true,
                removeDialogTabs: '',
                image_previewText: ' ',
                disableNativeSpellChecker: false,
                contentsCss: [
                    'https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css',
                    'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'
                ],
                toolbar: [
                    { name: 'document', items: ['Source'] },
                    { name: 'clipboard', items: ['Cut', 'Copy', 'Paste', 'PasteText', 'PasteFromWord', '-', 'Undo', 'Redo'] },
                    { name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', '-', 'RemoveFormat'] },
                    { name: 'paragraph', items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-', 'Blockquote'] },
                    { name: 'links', items: ['Link', 'Unlink'] },
                    { name: 'insert', items: ['Image', 'Table', 'HorizontalRule', '-', 'CreateDiv', 'Templates'] },
                    { name: 'styles', items: ['Format', 'Font', 'FontSize'] },
                    { name: 'colors', items: ['TextColor', 'BGColor'] },
                    { name: 'tools', items: ['Maximize'] }
                ],
                filebrowserBrowseUrl: this.baseUrl + '/pages/ckeditor-browser.php',
                filebrowserImageBrowseUrl: this.baseUrl + '/pages/ckeditor-browser.php'
            });
            
            // Force enable all image dialog inputs
            editor.on('dialogShow', function(evt) {
                var dialog = evt.data;
                if (dialog.getName() === 'image') {
                    setTimeout(function() {
                        var dialogElement = dialog.getElement().$;
                        var inputs = dialogElement.querySelectorAll('input[type="text"], input[type="number"], select, textarea');
                        inputs.forEach(function(input) {
                            input.removeAttribute('disabled');
                            input.removeAttribute('readonly');
                            input.style.pointerEvents = 'auto';
                            input.style.opacity = '1';
                        });
                    }, 50);
                }
            });
            
            this.contentEditor = editor;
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
                    <td colspan="4" class="text-center text-muted">No categories found. Click "Add Category" to create one.</td>
                </tr>
            `;
            return;
        }
        
        tbody.innerHTML = this.categories.map(cat => `
            <tr>
                <td>${cat.view_order}</td>
                <td>${this.escapeHtml(cat.category_name)}</td>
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
            </tr>
        `).join('');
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
                document.getElementById('category_is_active').checked = category.is_active == 1;
            }
        } else {
            document.getElementById('categoryModalTitle').textContent = 'Add Category';
            document.getElementById('category_id').value = '';
        }
        
        modal.show();
    }
    
    async saveCategory() {
        const form = document.getElementById('categoryForm');
        const formData = new FormData(form);
        
        const categoryId = document.getElementById('category_id').value;
        formData.append('action', categoryId ? 'update' : 'create');
        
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
                <td>${service.view_order}</td>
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
        const modal = new bootstrap.Modal(document.getElementById('serviceModal'));
        const form = document.getElementById('serviceForm');
        form.reset();
        
        if (serviceId) {
            document.getElementById('serviceModalTitle').textContent = 'Edit Service';
            this.loadServiceData(serviceId);
        } else {
            document.getElementById('serviceModalTitle').textContent = 'Add Service';
            document.getElementById('service_id').value = '';
            
            // Reset subcategory dropdown to disabled state
            const subcategorySelect = document.getElementById('service_subcategory_id');
            if (subcategorySelect) {
                subcategorySelect.innerHTML = '<option value="">Select a category first</option>';
                subcategorySelect.disabled = true;
            }
            
            if (this.contentEditor) {
                this.contentEditor.setData('');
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
                
                // Filter and populate subcategories based on selected category
                await this.filterSubcategories(service.category_id);
                
                // Set subcategory value after the dropdown is populated
                setTimeout(() => {
                    document.getElementById('service_subcategory_id').value = service.subcategory_id || '';
                }, 100);
                
                document.getElementById('service_title').value = service.title;
                document.getElementById('service_slug').value = service.slug;
                document.getElementById('service_subtitle').value = service.subtitle || '';
                document.getElementById('service_featured_image').value = service.featured_image || '';
                document.getElementById('service_is_active').checked = service.is_active == 1;
                
                // SEO Fields
                document.getElementById('service_meta_title').value = service.meta_title || '';
                document.getElementById('service_meta_description').value = service.meta_description || '';
                document.getElementById('service_meta_keywords').value = service.meta_keywords || '';
                document.getElementById('service_canonical_url').value = service.canonical_url || '';
                document.getElementById('service_robots_index').checked = service.robots_index == 1;
                document.getElementById('service_robots_follow').checked = service.robots_follow == 1;
                document.getElementById('service_og_title').value = service.og_title || '';
                document.getElementById('service_og_description').value = service.og_description || '';
                document.getElementById('service_og_image').value = service.og_image || '';
                document.getElementById('service_twitter_card').value = service.twitter_card || 'summary_large_image';
                document.getElementById('service_twitter_title').value = service.twitter_title || '';
                document.getElementById('service_twitter_description').value = service.twitter_description || '';
                
                if (this.contentEditor) {
                    this.contentEditor.setData(service.content || '');
                }
            }
        } catch (error) {
            console.error('Error loading service data:', error);
            this.showAlert('Error loading service data: ' + error.message, 'danger');
        }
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
    
    async saveService() {
        const form = document.getElementById('serviceForm');
        const formData = new FormData(form);
        
        const serviceId = document.getElementById('service_id').value;
        formData.append('action', serviceId ? 'update' : 'create');
        
        // Get CKEditor content
        if (this.contentEditor) {
            formData.set('content', this.contentEditor.getData());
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
    
    // Media Library
    openMediaLibrary(target) {
        this.mediaLibraryTarget = target;
        const modal = new bootstrap.Modal(document.getElementById('mediaLibraryModal'));
        
        document.getElementById('selectImageBtn').disabled = true;
        document.getElementById('modalSearchFiles').value = '';
        this._selectedFile = null;
        
        modal.show();
        this.loadMediaLibraryImages();
    }
    
    async loadMediaLibraryImages() {
        const loadingIndicator = document.getElementById('modalLoadingFiles');
        const filesGrid = document.getElementById('modalFilesGrid');
        const emptyState = document.getElementById('modalEmptyState');
        
        loadingIndicator.style.display = 'block';
        filesGrid.style.display = 'none';
        emptyState.style.display = 'none';
        
        try {
            const response = await fetch(`${this.baseUrl}/api/list-files.php?type=images`);
            const data = await response.json();
            
            loadingIndicator.style.display = 'none';
            
            if (data.success && data.files && data.files.length > 0) {
                const imageFiles = data.files.filter(file => {
                    const ext = file.name.split('.').pop().toLowerCase();
                    return ['jpg', 'jpeg', 'png', 'gif', 'svg', 'avif', 'webp'].includes(ext);
                });
                
                if (imageFiles.length > 0) {
                    this.renderMediaLibraryImages(imageFiles);
                    filesGrid.style.display = 'flex';
                } else {
                    emptyState.style.display = 'block';
                }
            } else {
                emptyState.style.display = 'block';
            }
        } catch (error) {
            console.error('Error loading media library:', error);
            loadingIndicator.style.display = 'none';
            emptyState.style.display = 'block';
        }
    }
    
    renderMediaLibraryImages(files) {
        const filesGrid = document.getElementById('modalFilesGrid');
        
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
                <div class="col-md-2 col-sm-3 col-4">
                    <div class="media-item p-2 border rounded text-center" style="cursor: pointer;" data-path="${normalizedPath}">
                        <img src="${this.baseUrl}/${normalizedPath}" alt="${file.name}" class="img-fluid mb-2" style="max-height: 100px; object-fit: cover;">
                        <small class="d-block text-truncate">${file.name}</small>
                    </div>
                </div>
            `;
        }).join('');
        
        // Add click handlers
        filesGrid.querySelectorAll('.media-item').forEach(item => {
            item.addEventListener('click', () => {
                filesGrid.querySelectorAll('.media-item').forEach(i => i.classList.remove('border-primary', 'bg-light'));
                item.classList.add('border-primary', 'bg-light');
                
                this._selectedFile = { path: item.dataset.path };
                document.getElementById('selectImageBtn').disabled = false;
            });
        });
        
        // Select button handler
        const selectBtn = document.getElementById('selectImageBtn');
        selectBtn.replaceWith(selectBtn.cloneNode(true));
        document.getElementById('selectImageBtn').addEventListener('click', () => {
            if (this._selectedFile) {
                const normalizedPath = this._selectedFile.path;
                
                if (this.mediaLibraryTarget === 'featured_image') {
                    document.getElementById('service_featured_image').value = normalizedPath;
                } else if (this.mediaLibraryTarget === 'og_image') {
                    document.getElementById('service_og_image').value = normalizedPath;
                }
                
                bootstrap.Modal.getInstance(document.getElementById('mediaLibraryModal')).hide();
            }
        });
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
