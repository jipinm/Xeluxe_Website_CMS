/**
 * Xeluxe Admin CMS - Settings Page JavaScript
 */

class SettingsManager {
    constructor() {
        this.baseUrl = '';
        this.addresses = [];
        this.currentAddressId = null;
        this.currentImageField = null;
        this.init();
    }
    
    init() {
        // Set base URL
        const baseUrlMeta = document.querySelector('meta[name="base-url"]');
        this.baseUrl = baseUrlMeta ? baseUrlMeta.getAttribute('content') : window.location.origin;
        
        this.bindEvents();
        this.loadSettings();
        this.loadAddresses();
        this.handleTabChanges();
    }
    
    bindEvents() {
        // Settings form submission
        const settingsForm = document.getElementById('settingsForm');
        if (settingsForm) {
            settingsForm.addEventListener('submit', (e) => this.saveSettings(e));
        }
        
        // Reset button
        const resetBtn = document.getElementById('resetBtn');
        if (resetBtn) {
            resetBtn.addEventListener('click', () => this.loadSettings());
        }
        
        // Logo browse button
        const browseLogo = document.getElementById('browseLogo');
        if (browseLogo) {
            browseLogo.addEventListener('click', () => this.browseForImage('logo_url'));
        }
        
        // Favicon browse button
        const browseFavicon = document.getElementById('browseFavicon');
        if (browseFavicon) {
            browseFavicon.addEventListener('click', () => this.browseForImage('favicon_url'));
        }
        
        // Footer logo browse button
        const browseFooterLogo = document.getElementById('browseFooterLogo');
        if (browseFooterLogo) {
            browseFooterLogo.addEventListener('click', () => this.browseForImage('footer_logo_url'));
        }
        
        // Image URL input changes
        const logoUrl = document.getElementById('logo_url');
        if (logoUrl) {
            logoUrl.addEventListener('input', () => this.updateImagePreview('logo_url', 'logoPreviewImg', 'logoPreviewPlaceholder'));
        }
        
        const faviconUrl = document.getElementById('favicon_url');
        if (faviconUrl) {
            faviconUrl.addEventListener('input', () => this.updateImagePreview('favicon_url', 'faviconPreviewImg', 'faviconPreviewPlaceholder'));
        }
        
        const footerLogoUrl = document.getElementById('footer_logo_url');
        if (footerLogoUrl) {
            footerLogoUrl.addEventListener('input', () => this.updateImagePreview('footer_logo_url', 'footerLogoPreviewImg', 'footerLogoPreviewPlaceholder'));
        }
        
        // Address buttons
        const addAddressBtn = document.getElementById('addAddressBtn');
        if (addAddressBtn) {
            addAddressBtn.addEventListener('click', () => this.showAddressModal());
        }
        
        const saveAddressBtn = document.getElementById('saveAddressBtn');
        if (saveAddressBtn) {
            saveAddressBtn.addEventListener('click', () => this.saveAddress());
        }
        
        const confirmDeleteAddressBtn = document.getElementById('confirmDeleteAddressBtn');
        if (confirmDeleteAddressBtn) {
            confirmDeleteAddressBtn.addEventListener('click', () => this.deleteAddress());
        }
    }
    
    handleTabChanges() {
        const tabs = document.querySelectorAll('#settingsTabs button[data-bs-toggle="tab"]');
        const saveButtonContainer = document.getElementById('saveButtonContainer');
        
        tabs.forEach(tab => {
            tab.addEventListener('shown.bs.tab', (e) => {
                // Hide save button on addresses tab
                if (e.target.id === 'addresses-tab') {
                    saveButtonContainer.style.display = 'none';
                } else {
                    saveButtonContainer.style.display = 'block';
                }
            });
        });
    }
    
    async loadSettings() {
        try {
            const response = await fetch(`${this.baseUrl}/api/settings.php?action=get`);
            const data = await response.json();
            
            console.log('Load settings response:', data);
            
            if (data.success && data.raw) {
                // Populate form fields
                data.raw.forEach(setting => {
                    const input = document.getElementById(setting.setting_key);
                    if (input) {
                        input.value = setting.setting_value || '';
                        console.log(`Loaded setting: ${setting.setting_key} = ${setting.setting_value}`);
                    }
                });
                
                // Update image previews
                this.updateImagePreview('logo_url', 'logoPreviewImg', 'logoPreviewPlaceholder');
                this.updateImagePreview('favicon_url', 'faviconPreviewImg', 'faviconPreviewPlaceholder');
                this.updateImagePreview('footer_logo_url', 'footerLogoPreviewImg', 'footerLogoPreviewPlaceholder');
            } else {
                console.error('Invalid response format:', data);
                this.showAlert('Error loading settings: Invalid response', 'danger');
            }
        } catch (error) {
            console.error('Error loading settings:', error);
            this.showAlert('Error loading settings: ' + error.message, 'danger');
        }
    }
    
    async saveSettings(e) {
        e.preventDefault();
        
        const form = e.target;
        const formData = new FormData(form);
        
        // Build URL-encoded body with action and individual setting fields
        const body = new URLSearchParams();
        body.append('action', 'save');
        
        console.log('Saving settings...');
        for (let [key, value] of formData.entries()) {
            body.append(`settings[${key}]`, value);
            console.log(`Setting to save: ${key} = ${value}`);
        }
        
        try {
            const response = await fetch(`${this.baseUrl}/api/settings.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: body.toString()
            });
            
            console.log('Response status:', response.status);
            const data = await response.json();
            console.log('Save response:', data);
            
            if (data.success) {
                this.showAlert(data.message || 'Settings saved successfully', 'success');
                // Reload settings to confirm save
                await this.loadSettings();
            } else {
                this.showAlert(data.message || 'Error saving settings', 'danger');
            }
        } catch (error) {
            console.error('Error saving settings:', error);
            this.showAlert('Error saving settings: ' + error.message, 'danger');
        }
    }
    
    browseForImage(fieldId) {
        // Store current field ID for callback
        this.currentImageField = fieldId;
        // Open media library modal
        this.openMediaLibraryModal();
    }
    
    updateImagePreview(inputId, previewImgId, previewPlaceholderId) {
        const input = document.getElementById(inputId);
        const previewImg = document.getElementById(previewImgId);
        const previewPlaceholder = document.getElementById(previewPlaceholderId);
        
        if (!input || !previewImg || !previewPlaceholder) return;
        
        const imageUrl = input.value;
        
        if (imageUrl && imageUrl.trim() !== '') {
            // Normalize path - convert backslashes to forward slashes
            let normalizedPath = imageUrl.replace(/\\/g, '/');
            
            // Remove absolute path if present (e.g., E:/Xeluxe-Admin-Dev/)
            if (normalizedPath.includes(':')) {
                const parts = normalizedPath.split('/');
                const uploadsIndex = parts.indexOf('uploads');
                if (uploadsIndex !== -1) {
                    normalizedPath = parts.slice(uploadsIndex).join('/');
                }
            }
            
            // Build full URL using BASE_URL
            let fullUrl = normalizedPath;
            if (!normalizedPath.startsWith('http')) {
                fullUrl = this.baseUrl + '/' + normalizedPath.replace(/^\//, '');
            }
            
            previewImg.src = fullUrl;
            previewImg.style.display = 'block';
            previewPlaceholder.style.display = 'none';
            
            // Handle image load error
            previewImg.onerror = () => {
                previewImg.style.display = 'none';
                previewPlaceholder.style.display = 'block';
                previewPlaceholder.textContent = 'Image not found';
            };
        } else {
            previewImg.style.display = 'none';
            previewPlaceholder.style.display = 'block';
            previewPlaceholder.textContent = 'No image selected';
        }
    }
    
    // Media Library Modal
    async openMediaLibraryModal() {
        const modal = new bootstrap.Modal(document.getElementById('mediaLibraryModal'));
        
        // Reset modal state
        document.getElementById('selectImageBtn').disabled = true;
        document.getElementById('modalSearchFiles').value = '';
        
        modal.show();
        
        // Load images when modal opens
        await this.loadMediaLibraryImages();
    }
    
    async loadMediaLibraryImages() {
        const loadingIndicator = document.getElementById('modalLoadingFiles');
        const filesGrid = document.getElementById('modalFilesGrid');
        const emptyState = document.getElementById('modalEmptyState');
        const searchInput = document.getElementById('modalSearchFiles');
        
        loadingIndicator.style.display = 'block';
        filesGrid.style.display = 'none';
        emptyState.style.display = 'none';
        
        try {
            const response = await fetch(`${this.baseUrl}/api/list-files.php?type=images`);
            const data = await response.json();
            
            loadingIndicator.style.display = 'none';
            
            if (data.success && data.files && data.files.length > 0) {
                // Filter only image files
                const imageFiles = data.files.filter(file => {
                    const ext = file.name.split('.').pop().toLowerCase();
                    return ['jpg', 'jpeg', 'png', 'gif', 'svg', 'avif', 'webp'].includes(ext);
                });
                
                if (imageFiles.length > 0) {
                    this.renderMediaLibraryImages(imageFiles);
                    filesGrid.style.display = 'flex';
                    
                    // Setup listeners after rendering
                    this.setupMediaLibraryListeners();
                    
                    // Setup search
                    searchInput.removeEventListener('input', this._searchHandler);
                    this._searchHandler = () => {
                        const query = searchInput.value.toLowerCase();
                        const filtered = imageFiles.filter(file => 
                            file.name.toLowerCase().includes(query)
                        );
                        this.renderMediaLibraryImages(filtered);
                        this.setupMediaLibraryListeners();
                    };
                    searchInput.addEventListener('input', this._searchHandler);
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
        }
    }
    
    renderMediaLibraryImages(files) {
        const filesGrid = document.getElementById('modalFilesGrid');
        
        filesGrid.innerHTML = files.map(file => `
            <div class="col-md-3 col-sm-4 col-6">
                <div class="modal-file-item" data-file-path="${file.path}" data-file-url="${file.url}">
                    <span class="selected-badge">
                        <i class="fas fa-check"></i> Selected
                    </span>
                    <img src="${file.url}" 
                         alt="${this.escapeHtml(file.name)}" 
                         class="file-thumbnail"
                         onerror="this.src='${this.baseUrl}/assets/images/no-image.png'">
                    <div class="file-name">${this.escapeHtml(file.name)}</div>
                </div>
            </div>
        `).join('');
    }
    
    setupMediaLibraryListeners() {
        const filesGrid = document.getElementById('modalFilesGrid');
        const selectBtn = document.getElementById('selectImageBtn');
        const refreshBtn = document.getElementById('modalRefreshBtn');
        
        // File selection using event delegation
        filesGrid.querySelectorAll('.modal-file-item').forEach(item => {
            item.addEventListener('click', () => {
                // Remove previous selection
                filesGrid.querySelectorAll('.modal-file-item').forEach(i => {
                    i.classList.remove('selected');
                });
                
                // Add selection to clicked item
                item.classList.add('selected');
                
                // Store selected file data
                this._selectedFile = {
                    path: item.dataset.filePath,
                    url: item.dataset.fileUrl
                };
                
                // Enable select button
                selectBtn.disabled = false;
            });
        });
        
        // Select button - setup once
        if (!this._selectBtnSetup) {
            selectBtn.addEventListener('click', () => {
                if (this._selectedFile && this.currentImageField) {
                    // Normalize the path - convert backslashes to forward slashes
                    let normalizedPath = this._selectedFile.path.replace(/\\/g, '/');
                    
                    // Remove absolute path if present
                    if (normalizedPath.includes(':')) {
                        const parts = normalizedPath.split('/');
                        const uploadsIndex = parts.indexOf('uploads');
                        if (uploadsIndex !== -1) {
                            normalizedPath = parts.slice(uploadsIndex).join('/');
                        }
                    }
                    
                    // Update the current image field
                    const fieldInput = document.getElementById(this.currentImageField);
                    if (fieldInput) {
                        fieldInput.value = normalizedPath;
                        
                        // Update corresponding preview
                        if (this.currentImageField === 'logo_url') {
                            this.updateImagePreview('logo_url', 'logoPreviewImg', 'logoPreviewPlaceholder');
                        } else if (this.currentImageField === 'favicon_url') {
                            this.updateImagePreview('favicon_url', 'faviconPreviewImg', 'faviconPreviewPlaceholder');
                        } else if (this.currentImageField === 'footer_logo_url') {
                            this.updateImagePreview('footer_logo_url', 'footerLogoPreviewImg', 'footerLogoPreviewPlaceholder');
                        }
                    }
                    
                    // Close modal
                    const modal = bootstrap.Modal.getInstance(document.getElementById('mediaLibraryModal'));
                    modal.hide();
                    
                    // Reset selection
                    this._selectedFile = null;
                    this.currentImageField = null;
                    selectBtn.disabled = true;
                }
            });
            this._selectBtnSetup = true;
        }
        
        // Refresh button - setup once
        if (!this._refreshBtnSetup) {
            refreshBtn.addEventListener('click', () => {
                this.loadMediaLibraryImages();
            });
            this._refreshBtnSetup = true;
        }
    }
    
    // Address Management
    async loadAddresses() {
        try {
            const response = await fetch(`${this.baseUrl}/api/addresses.php?action=list`);
            const data = await response.json();
            
            if (data.success) {
                this.addresses = data.addresses;
                this.renderAddresses();
            }
        } catch (error) {
            console.error('Error loading addresses:', error);
            this.showAlert('Error loading addresses', 'danger');
        }
    }
    
    renderAddresses() {
        const tbody = document.getElementById('addressesTableBody');
        
        if (this.addresses.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5" class="text-center text-muted">
                        No addresses found. Click "Add Address" to create one.
                    </td>
                </tr>
            `;
            return;
        }
        
        tbody.innerHTML = this.addresses.map(address => `
            <tr data-address-id="${address.id}">
                <td><i class="fas fa-grip-vertical text-muted" style="cursor: move;"></i></td>
                <td><strong>${this.escapeHtml(address.location)}</strong></td>
                <td>${this.truncate(this.escapeHtml(address.address), 80)}</td>
                <td>
                    <span class="badge bg-${address.is_active == 1 ? 'success' : 'secondary'}">
                        ${address.is_active == 1 ? 'Active' : 'Inactive'}
                    </span>
                </td>
                <td>
                    <button class="btn btn-sm btn-outline-primary" onclick="settingsManager.editAddress(${address.id})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" onclick="settingsManager.confirmDeleteAddress(${address.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `).join('');
        
        // Initialize sortable (if needed in future)
        // this.initSortable();
    }
    
    showAddressModal(addressId = null) {
        const modal = new bootstrap.Modal(document.getElementById('addressModal'));
        const form = document.getElementById('addressForm');
        const title = document.getElementById('addressModalTitle');
        
        // Reset form
        form.reset();
        document.getElementById('address_id').value = '';
        
        if (addressId) {
            // Edit mode
            const address = this.addresses.find(a => a.id == addressId);
            if (address) {
                title.textContent = 'Edit Address';
                document.getElementById('address_id').value = address.id;
                document.getElementById('address_location').value = address.location;
                document.getElementById('address_address').value = address.address;
                document.getElementById('address_display_order').value = address.display_order;
                document.getElementById('address_is_active').checked = address.is_active == 1;
            }
        } else {
            // Add mode
            title.textContent = 'Add Address';
            document.getElementById('address_is_active').checked = true;
        }
        
        modal.show();
    }
    
    editAddress(addressId) {
        this.showAddressModal(addressId);
    }
    
    async saveAddress() {
        const form = document.getElementById('addressForm');
        const formData = new FormData(form);
        
        const addressId = document.getElementById('address_id').value;
        const action = addressId ? 'update' : 'create';
        
        // Add action to form data
        formData.append('action', action);
        
        // Convert checkbox to 1/0
        formData.set('is_active', document.getElementById('address_is_active').checked ? '1' : '0');
        
        try {
            const response = await fetch(`${this.baseUrl}/api/addresses.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message, 'success');
                
                // Close modal
                const modal = bootstrap.Modal.getInstance(document.getElementById('addressModal'));
                modal.hide();
                
                // Reload addresses
                this.loadAddresses();
            } else {
                this.showAlert(data.message, 'danger');
            }
        } catch (error) {
            console.error('Error saving address:', error);
            this.showAlert('Error saving address', 'danger');
        }
    }
    
    confirmDeleteAddress(addressId) {
        const address = this.addresses.find(a => a.id == addressId);
        if (!address) return;
        
        this.currentAddressId = addressId;
        
        document.getElementById('deleteAddressLocation').textContent = address.location;
        document.getElementById('deleteAddressAddress').textContent = address.address;
        
        const modal = new bootstrap.Modal(document.getElementById('deleteAddressModal'));
        modal.show();
    }
    
    async deleteAddress() {
        if (!this.currentAddressId) return;
        
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', this.currentAddressId);
        
        try {
            const response = await fetch(`${this.baseUrl}/api/addresses.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message, 'success');
                
                // Close modal
                const modal = bootstrap.Modal.getInstance(document.getElementById('deleteAddressModal'));
                modal.hide();
                
                // Reload addresses
                this.loadAddresses();
                
                this.currentAddressId = null;
            } else {
                this.showAlert(data.message, 'danger');
            }
        } catch (error) {
            console.error('Error deleting address:', error);
            this.showAlert('Error deleting address', 'danger');
        }
    }
    
    // Utility functions
    showAlert(message, type = 'info') {
        const container = document.getElementById('settingsAlertContainer');
        
        const alert = document.createElement('div');
        alert.className = `alert alert-${type} alert-dismissible fade show`;
        alert.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        container.appendChild(alert);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            alert.remove();
        }, 5000);
    }
    
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    truncate(text, length) {
        if (text.length <= length) return text;
        return text.substring(0, length) + '...';
    }
}

// Initialize settings manager when DOM is ready
let settingsManager;
document.addEventListener('DOMContentLoaded', function() {
    settingsManager = new SettingsManager();
});
