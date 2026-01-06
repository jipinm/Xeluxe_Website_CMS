/**
 * Xeluxe Admin CMS - Recognization Management JavaScript
 */

class RecognizationManager {
    constructor() {
        this.baseUrl = '';
        this.recognitions = [];
        this.currentRecognitionId = null;
        this._selectedFile = null;
        this._mediaTarget = null;
        this.init();
    }
    
    init() {
        // Set base URL
        const baseUrlMeta = document.querySelector('meta[name="base-url"]');
        this.baseUrl = baseUrlMeta ? baseUrlMeta.getAttribute('content') : window.location.origin;
        
        this.bindEvents();
        this.loadPageSettings();
        this.loadRecognitions();
    }
    
    bindEvents() {
        // Page settings form
        document.getElementById('pageSettingsForm')?.addEventListener('submit', (e) => this.savePageSettings(e));
        
        // Recognition management
        document.getElementById('addRecognitionBtn')?.addEventListener('click', () => this.openRecognitionModal());
        document.getElementById('saveRecognitionBtn')?.addEventListener('click', () => this.saveRecognition());
        
        // Media library
        document.getElementById('browseCertificateImage')?.addEventListener('click', () => this.openMediaLibrary('certificate_image'));
        
        // Image preview on change
        document.getElementById('certificate_image')?.addEventListener('change', (e) => this.updateImagePreview(e.target.value));
    }
    
    async loadPageSettings() {
        try {
            const response = await fetch(`${this.baseUrl}/api/recognization-settings.php?action=get`);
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
            const response = await fetch(`${this.baseUrl}/api/recognization-settings.php`, {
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
    
    async loadRecognitions() {
        try {
            const response = await fetch(`${this.baseUrl}/api/recognizations.php?action=list`);
            const data = await response.json();
            
            if (data.success) {
                this.recognitions = data.recognitions || [];
                this.renderRecognitionsTable();
            }
        } catch (error) {
            console.error('Error loading recognitions:', error);
            this.showAlert('Error loading recognitions: ' + error.message, 'danger');
        }
    }
    
    renderRecognitionsTable() {
        const tbody = document.getElementById('recognitionsTableBody');
        
        if (this.recognitions.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="text-center text-muted">No recognitions found. Click "Add Recognition" to create one.</td>
                </tr>
            `;
            return;
        }
        
        const baseUrl = this.baseUrl;
        
        tbody.innerHTML = this.recognitions.map(rec => {
            const imageHtml = rec.certificate_image 
                ? `<img src="${baseUrl}/${rec.certificate_image}" alt="${this.escapeHtml(rec.recognition_title)}" style="max-width: 60px; max-height: 60px; object-fit: cover; border-radius: 4px;">`
                : '<span class="text-muted"><i class="fas fa-image"></i></span>';
            
            return `
            <tr>
                <td>${rec.view_order}</td>
                <td class="text-center">${imageHtml}</td>
                <td>${this.escapeHtml(rec.recognition_title)}</td>
                <td>${this.escapeHtml(rec.organization_name || '-')}</td>
                <td>
                    <span class="badge bg-${rec.is_active ? 'success' : 'secondary'}">
                        ${rec.is_active ? 'Active' : 'Inactive'}
                    </span>
                </td>
                <td>
                    <button class="btn btn-sm btn-outline-primary" onclick="recognizationManager.editRecognition(${rec.id})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" onclick="recognizationManager.deleteRecognition(${rec.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>`;
        }).join('');
    }
    
    openRecognitionModal(recognitionId = null) {
        this.currentRecognitionId = recognitionId;
        const modal = new bootstrap.Modal(document.getElementById('recognitionModal'));
        const form = document.getElementById('recognitionForm');
        form.reset();
        
        // Hide image preview
        document.getElementById('imagePreview').style.display = 'none';
        
        if (recognitionId) {
            document.getElementById('recognitionModalTitle').textContent = 'Edit Recognition';
            const recognition = this.recognitions.find(r => r.id == recognitionId);
            if (recognition) {
                document.getElementById('recognition_id').value = recognition.id;
                document.getElementById('certificate_image').value = recognition.certificate_image || '';
                document.getElementById('recognition_title').value = recognition.recognition_title || '';
                document.getElementById('organization_name').value = recognition.organization_name || '';
                document.getElementById('view_order').value = recognition.view_order || 0;
                document.getElementById('is_active').checked = recognition.is_active == 1;
                
                // Show image preview if image exists
                if (recognition.certificate_image) {
                    this.updateImagePreview(recognition.certificate_image);
                }
            }
        } else {
            document.getElementById('recognitionModalTitle').textContent = 'Add Recognition';
            document.getElementById('recognition_id').value = '';
            document.getElementById('is_active').checked = true;
        }
        
        modal.show();
    }
    
    async saveRecognition() {
        const form = document.getElementById('recognitionForm');
        const formData = new FormData(form);
        
        const recognitionId = document.getElementById('recognition_id').value;
        formData.append('action', recognitionId ? 'update' : 'create');
        
        try {
            const response = await fetch(`${this.baseUrl}/api/recognizations.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message || 'Recognition saved successfully', 'success');
                bootstrap.Modal.getInstance(document.getElementById('recognitionModal')).hide();
                this.loadRecognitions();
            } else {
                this.showAlert(data.message || 'Error saving recognition', 'danger');
            }
        } catch (error) {
            console.error('Error saving recognition:', error);
            this.showAlert('Error saving recognition: ' + error.message, 'danger');
        }
    }
    
    editRecognition(id) {
        this.openRecognitionModal(id);
    }
    
    async deleteRecognition(id) {
        if (!confirm('Are you sure you want to delete this recognition?')) {
            return;
        }
        
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);
        
        try {
            const response = await fetch(`${this.baseUrl}/api/recognizations.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message || 'Recognition deleted successfully', 'success');
                this.loadRecognitions();
            } else {
                this.showAlert(data.message || 'Error deleting recognition', 'danger');
            }
        } catch (error) {
            console.error('Error deleting recognition:', error);
            this.showAlert('Error deleting recognition: ' + error.message, 'danger');
        }
    }
    
    openMediaLibrary(targetField) {
        console.log('[Recognization MediaLibrary] Opening media library for:', targetField);
        this._mediaTarget = targetField;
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
            console.log('[Recognization MediaLibrary] Select button clicked');
            console.log('[Recognization MediaLibrary] Selected file:', this._selectedFile);
            console.log('[Recognization MediaLibrary] Target field:', this._mediaTarget);
            
            if (this._selectedFile && this._mediaTarget) {
                const field = document.getElementById(this._mediaTarget);
                
                if (field) {
                    field.value = this._selectedFile;
                    console.log('[Recognization MediaLibrary] Field value set');
                    
                    // Update image preview
                    this.updateImagePreview(this._selectedFile);
                } else {
                    console.error('[Recognization MediaLibrary] Field not found:', this._mediaTarget);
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
        console.log('[Recognization MediaLibrary] Loading files...');
        const grid = document.getElementById('modalFilesGrid');
        const loading = document.getElementById('modalLoadingFiles');
        const empty = document.getElementById('modalEmptyState');
        const searchInput = document.getElementById('modalSearchFiles');
        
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
        
        fetch(this.baseUrl + '/api/list-files.php?action=list&type=images')
            .then(response => response.json())
            .then(data => {
                console.log('[Recognization MediaLibrary] Files loaded:', data);
                loading.style.display = 'none';
                
                if (data.success && data.files && data.files.length > 0) {
                    this._allMediaFiles = data.files;
                    this.renderMediaLibraryFiles(data.files);
                } else {
                    empty.style.display = 'block';
                }
            })
            .catch(error => {
                console.error('[Recognization MediaLibrary] Error loading files:', error);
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
                    <div class="card h-100" style="cursor: pointer;" onclick="recognizationManager.selectMediaFile('${file.path}')">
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
        console.log('[Recognization MediaLibrary] File selected:', path);
        this._selectedFile = path;
        const selectBtn = document.getElementById('selectImageBtn');
        selectBtn.disabled = false;
        
        // Visual feedback
        document.querySelectorAll('#modalFilesGrid .card').forEach(card => {
            card.classList.remove('border-primary');
        });
        event.currentTarget.classList.add('border-primary');
    }
    
    updateImagePreview(imagePath) {
        const previewContainer = document.getElementById('imagePreview');
        const previewImg = document.getElementById('previewImg');
        
        if (imagePath) {
            previewImg.src = `${this.baseUrl}/${imagePath}`;
            previewContainer.style.display = 'block';
        } else {
            previewContainer.style.display = 'none';
        }
    }
    
    showAlert(message, type = 'info') {
        const container = document.getElementById('recognizationAlertContainer');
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
let recognizationManager;
document.addEventListener('DOMContentLoaded', () => {
    recognizationManager = new RecognizationManager();
});
