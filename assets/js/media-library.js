/**
 * Xeluxe Admin CMS - Media Library JavaScript
 */

class MediaLibrary {
    constructor() {
        this.baseUrl = '';
        this.files = [];
        this.selectedFiles = [];
        this.currentView = 'grid';
        this.searchQuery = '';
        this.filterType = '';
        this.dropzone = null;
        
        this.init();
    }
    
    init() {
        // Set base URL
        const baseUrlMeta = document.querySelector('meta[name="base-url"]');
        this.baseUrl = baseUrlMeta ? baseUrlMeta.getAttribute('content') : window.location.origin;
        
        // Initialize view states
        this.initializeViewState();
        
        this.bindEvents();
        this.initDropzone();
        this.loadFiles();
    }
    
    initializeViewState() {
        const gridContainer = document.getElementById('filesGrid');
        const listContainer = document.getElementById('filesList');
        
        // Set initial view state (grid is default) with inline styles
        if (this.currentView === 'grid') {
            gridContainer.style.display = 'block';
            listContainer.style.display = 'none';
        } else {
            listContainer.style.display = 'block';
            gridContainer.style.display = 'none';
        }
        

    }
    
    bindEvents() {
        // Upload button
        document.getElementById('uploadBtn').addEventListener('click', () => {
            this.toggleUploadArea();
        });
        
        // Cancel upload
        document.getElementById('cancelUpload').addEventListener('click', () => {
            this.hideUploadArea();
        });
        
        // Refresh button
        document.getElementById('refreshBtn').addEventListener('click', () => {
            this.loadFiles();
        });
        
        // Search input
        document.getElementById('searchFiles').addEventListener('input', (e) => {
            this.searchQuery = e.target.value.toLowerCase();
            this.filterFiles();
        });
        
        // Filter type
        document.getElementById('filterType').addEventListener('change', (e) => {
            this.filterType = e.target.value;
            this.filterFiles();
        });
        
        // View mode toggles
        document.getElementById('gridView').addEventListener('change', (e) => {
            if (e.target.checked) {

                this.currentView = 'grid';
                this.renderFiles();
            }
        });
        
        document.getElementById('listView').addEventListener('change', (e) => {
            if (e.target.checked) {

                this.currentView = 'list';
                this.renderFiles();
            }
        });
        
        // Select all
        document.getElementById('selectAllBtn').addEventListener('click', () => {
            this.selectAllFiles();
        });
        
        // Delete selected
        document.getElementById('deleteSelectedBtn').addEventListener('click', () => {
            this.deleteSelectedFiles();
        });
        
        // Select all checkbox in table
        document.getElementById('selectAllCheckbox').addEventListener('change', (e) => {
            this.toggleAllSelection(e.target.checked);
        });
        
        // Hide context menu on click outside
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.context-menu')) {
                this.hideContextMenu();
            }
        });
        
        // Prevent default drag behaviors
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            document.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
            });
        });
    }
    
    initDropzone() {
        // Disable Dropzone auto-discover
        Dropzone.autoDiscover = false;
        
        this.dropzone = new Dropzone('#uploadZone', {
            url: this.baseUrl + '/api/upload-files.php',
            maxFilesize: Math.round((window.MAX_FILE_SIZE || 10485760) / 1048576), // Convert to MB
            acceptedFiles: '.jpg,.jpeg,.png,.gif,.svg,.avif,.pdf',
            addRemoveLinks: true,
            dictDefaultMessage: '',
            clickable: '#uploadZone',
            maxFiles: 20,
            parallelUploads: 3,
            uploadMultiple: false,
            previewsContainer: '#uploadPreviews',
            previewTemplate: `
                <div class="dz-preview dz-file-preview" style="display: inline-block; margin: 0.5rem; padding: 1rem; border: 1px solid #ddd; border-radius: 8px; text-align: center; min-width: 150px;">
                    <div class="dz-image" style="width: 80px; height: 80px; margin: 0 auto 0.5rem; overflow: hidden; border-radius: 4px;">
                        <img data-dz-thumbnail style="max-width: 100%; max-height: 100%; object-fit: cover;" />
                    </div>
                    <div class="dz-details">
                        <div class="dz-filename" style="font-size: 0.9rem; font-weight: 600; margin-bottom: 0.25rem;"><span data-dz-name></span></div>
                        <div class="dz-size" style="font-size: 0.8rem; color: #666;" data-dz-size></div>
                    </div>
                    <div class="dz-progress" style="margin: 0.5rem 0; height: 8px; background: #f0f0f0; border-radius: 4px; overflow: hidden;">
                        <span class="dz-upload" style="display: block; height: 100%; background: #007bff; width: 0%; border-radius: 4px; transition: width 0.3s ease;" data-dz-uploadprogress></span>
                    </div>
                    <div class="dz-success-mark" style="display: none; color: #28a745;">✓</div>
                    <div class="dz-error-mark" style="display: none; color: #dc3545;">✗</div>
                    <div class="dz-error-message" style="color: #dc3545; font-size: 0.8rem;" data-dz-errormessage></div>
                    <div class="dz-remove" data-dz-remove style="cursor: pointer; color: #dc3545; font-size: 0.8rem; margin-top: 0.5rem;">Remove</div>
                </div>
            `,
            
            init: function() {
                // Force grid layout for upload previews
                const uploadZone = document.getElementById('uploadZone');
                
                this.on('addedfile', (file) => {

                    // Hide placeholder and show previews
                    document.getElementById('uploadPlaceholder').style.display = 'none';
                    document.getElementById('uploadPreviews').style.display = 'block';
                    // Add class to trigger CSS grid layout
                    document.getElementById('uploadPreviews').classList.add('dz-started');
                });
                
                this.on('uploadprogress', (file, progress) => {

                });
                
                this.on('success', (file, response) => {

                    mediaLibrary.onUploadSuccess(file, response);
                });
                
                this.on('error', (file, errorMessage) => {
                    console.error('Upload error:', errorMessage);
                    mediaLibrary.onUploadError(file, errorMessage);
                });
                
                this.on('complete', (file) => {
                    if (this.getUploadingFiles().length === 0 && this.getQueuedFiles().length === 0) {
                        // All uploads completed, reload file list
                        setTimeout(() => {
                            // Reset upload zone layout
                            document.getElementById('uploadPreviews').classList.remove('dz-started');
                            document.getElementById('uploadPreviews').style.display = 'none';
                            document.getElementById('uploadPreviews').innerHTML = '';
                            document.getElementById('uploadPlaceholder').style.display = 'block';
                            
                            mediaLibrary.loadFiles();
                        }, 1500);
                    }
                });
                
                this.on('removedfile', (file) => {
                    // If no files left, show placeholder again
                    if (this.files.length === 0) {
                        document.getElementById('uploadPreviews').classList.remove('dz-started');
                        document.getElementById('uploadPreviews').style.display = 'none';
                        document.getElementById('uploadPlaceholder').style.display = 'block';
                    }
                });
            }
        });
        
        // Add manual click handler as backup
        document.getElementById('uploadZone').addEventListener('click', (e) => {
            // Only trigger if clicking on the placeholder area, not on file previews
            if (e.target.closest('#uploadPlaceholder')) {
                this.dropzone.hiddenFileInput.click();
            }
        });
    }
    
    toggleUploadArea() {
        const uploadArea = document.getElementById('uploadArea');
        if (uploadArea.style.display === 'none') {
            uploadArea.style.display = 'block';
        } else {
            uploadArea.style.display = 'none';
        }
    }
    
    hideUploadArea() {
        document.getElementById('uploadArea').style.display = 'none';
        if (this.dropzone) {
            this.dropzone.removeAllFiles();
        }
    }
    
    async loadFiles() {
        try {
            document.getElementById('loadingFiles').style.display = 'block';
            document.getElementById('emptyState').style.display = 'none';
            document.getElementById('filesGrid').style.display = 'none';
            document.getElementById('filesList').style.display = 'none';
            
            const response = await fetch(this.baseUrl + '/api/list-files.php');
            const data = await response.json();
            
            if (data.success) {
                this.files = data.files || [];
                this.updateStatistics();
                this.renderFiles();
            } else {
                throw new Error(data.message || 'Failed to load files');
            }
        } catch (error) {
            console.error('Error loading files:', error);
            XeluxeCMS.showAlert('Error loading files: ' + error.message, 'danger');
        } finally {
            document.getElementById('loadingFiles').style.display = 'none';
        }
    }
    
    filterFiles() {
        let filteredFiles = [...this.files];
        
        // Apply search filter
        if (this.searchQuery) {
            filteredFiles = filteredFiles.filter(file => 
                file.name.toLowerCase().includes(this.searchQuery)
            );
        }
        
        // Apply type filter
        if (this.filterType === 'images') {
            filteredFiles = filteredFiles.filter(file => 
                ['jpg', 'jpeg', 'png', 'gif', 'svg', 'avif'].includes(file.extension.toLowerCase())
            );
        } else if (this.filterType === 'documents') {
            filteredFiles = filteredFiles.filter(file => 
                file.extension.toLowerCase() === 'pdf'
            );
        }
        
        this.renderFiles(filteredFiles);
    }
    
    renderFiles(filesToRender = null) {
        const files = filesToRender || this.files;
        
        // FORCE hide both views first
        const gridContainer = document.getElementById('filesGrid');
        const listContainer = document.getElementById('filesList');
        
        gridContainer.style.display = 'none';
        listContainer.style.display = 'none';
        
        if (files.length === 0) {
            document.getElementById('emptyState').style.display = 'block';
            document.getElementById('fileCount').textContent = '0 files';
            return;
        }
        
        document.getElementById('emptyState').style.display = 'none';
        document.getElementById('fileCount').textContent = `${files.length} file${files.length !== 1 ? 's' : ''}`;
        
        // Small delay to ensure DOM updates, then show the correct view
        setTimeout(() => {
            if (this.currentView === 'grid') {
                this.renderGridView(files);
            } else {
                this.renderListView(files);
            }
        }, 50);
    }
    
    renderGridView(files) {
        const container = document.getElementById('filesGrid');
        const listContainer = document.getElementById('filesList');
        
        // FORCE hide list view first and remove any space
        listContainer.style.display = 'none';
        
        container.innerHTML = '';
        
        files.forEach(file => {
            const fileCard = this.createFileCard(file);
            container.appendChild(fileCard);
        });
        
        // Force grid layout with JavaScript as fallback
        container.style.display = 'grid';
        container.style.gridTemplateColumns = 'repeat(auto-fill, minmax(180px, 1fr))';
        container.style.gap = '1rem';
        container.style.width = '100%';
        

    }
    
    renderListView(files) {
        const tbody = document.getElementById('filesTableBody');
        const gridContainer = document.getElementById('filesGrid');
        const listContainer = document.getElementById('filesList');
        
        // FORCE hide grid view first and remove any space
        gridContainer.style.display = 'none';
        
        tbody.innerHTML = '';
        
        files.forEach(file => {
            const row = this.createFileRow(file);
            tbody.appendChild(row);
        });
        
        // Show list view
        listContainer.style.display = 'block';
        

    }
    
    createFileCard(file) {
        const div = document.createElement('div');
        div.className = 'file-card';
        div.dataset.filename = file.name;
        
        const isImage = ['jpg', 'jpeg', 'png', 'gif', 'svg', 'avif'].includes(file.extension.toLowerCase());
        // Force using original image URL for now (bypassing thumbnail issues)
        const previewUrl = isImage ? file.url : null;
        

        
        div.innerHTML = `
            <input type="checkbox" class="file-checkbox form-check-input" data-filename="${file.name}">
            <div class="file-preview">
                ${previewUrl ? 
                    `<img src="${previewUrl}" alt="${file.name}" loading="lazy" 
                          onerror="console.error('Failed to load image:', '${previewUrl}'); this.style.display='none'; this.nextElementSibling.style.display='flex';" 
                          onload="">
                     <i class="file-icon fas fa-image" style="display: none;"></i>` :
                    `<i class="file-icon fas fa-file-pdf"></i>`
                }
            </div>
            <div class="file-name">${this.truncateFileName(file.name)}</div>
            <div class="file-info">
                ${this.formatFileSize(file.size)} • ${file.extension.toUpperCase()}
            </div>
        `;
        
        // Add event listeners
        div.addEventListener('click', (e) => {
            if (!e.target.classList.contains('file-checkbox')) {
                this.selectFile(file.name, !div.classList.contains('selected'));
            }
        });
        
        div.addEventListener('dblclick', () => {
            this.previewFile(file);
        });
        
        div.addEventListener('contextmenu', (e) => {
            e.preventDefault();
            this.showContextMenu(e, file);
        });
        
        const checkbox = div.querySelector('.file-checkbox');
        checkbox.addEventListener('change', (e) => {
            this.selectFile(file.name, e.target.checked);
        });
        
        return div;
    }
    
    createFileRow(file) {
        const tr = document.createElement('tr');
        tr.dataset.filename = file.name;
        
        const isImage = ['jpg', 'jpeg', 'png', 'gif', 'svg', 'avif'].includes(file.extension.toLowerCase());
        // Use thumbnail if available, otherwise use original file URL
        const previewUrl = isImage ? (file.thumbnail || file.url) : null;
        
        tr.innerHTML = `
            <td>
                <input type="checkbox" class="form-check-input file-checkbox" data-filename="${file.name}">
            </td>
            <td>
                <div class="d-flex align-items-center">
                    <div class="file-preview me-2" style="width: 40px; height: 40px;">
                        ${previewUrl ? 
                            `<img src="${previewUrl}" alt="${file.name}" style="width: 100%; height: 100%; object-fit: cover; border-radius: 4px;" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                             <i class="fas fa-image text-muted" style="font-size: 1.5rem; display: none;"></i>` :
                            `<i class="fas fa-file-pdf text-danger" style="font-size: 1.5rem;"></i>`
                        }
                    </div>
                </div>
            </td>
            <td>
                <strong>${file.name}</strong>
            </td>
            <td>
                <span class="badge bg-secondary">${file.extension.toUpperCase()}</span>
            </td>
            <td>${this.formatFileSize(file.size)}</td>
            <td>${this.formatDate(file.modified)}</td>
            <td>
                <div class="btn-group btn-group-sm">
                    <button class="btn btn-outline-primary" onclick="mediaLibrary.previewFile(${JSON.stringify(file).replace(/"/g, '&quot;')})">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button class="btn btn-outline-danger" onclick="mediaLibrary.deleteFile('${file.name}')">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </td>
        `;
        
        // Add event listeners
        const checkbox = tr.querySelector('.file-checkbox');
        checkbox.addEventListener('change', (e) => {
            this.selectFile(file.name, e.target.checked);
        });
        
        tr.addEventListener('dblclick', () => {
            this.previewFile(file);
        });
        
        return tr;
    }
    
    selectFile(filename, selected) {
        const index = this.selectedFiles.indexOf(filename);
        
        if (selected && index === -1) {
            this.selectedFiles.push(filename);
        } else if (!selected && index > -1) {
            this.selectedFiles.splice(index, 1);
        }
        
        // Update UI
        this.updateSelectionUI();
        this.updateDeleteButton();
    }
    
    updateSelectionUI() {
        // Update checkboxes
        document.querySelectorAll('.file-checkbox').forEach(checkbox => {
            const filename = checkbox.dataset.filename;
            checkbox.checked = this.selectedFiles.includes(filename);
        });
        
        // Update file cards
        document.querySelectorAll('.file-card').forEach(card => {
            const filename = card.dataset.filename;
            if (this.selectedFiles.includes(filename)) {
                card.classList.add('selected');
            } else {
                card.classList.remove('selected');
            }
        });
        
        // Update select all checkbox
        const selectAllCheckbox = document.getElementById('selectAllCheckbox');
        if (selectAllCheckbox) {
            selectAllCheckbox.checked = this.selectedFiles.length === this.files.length && this.files.length > 0;
            selectAllCheckbox.indeterminate = this.selectedFiles.length > 0 && this.selectedFiles.length < this.files.length;
        }
    }
    
    updateDeleteButton() {
        const deleteBtn = document.getElementById('deleteSelectedBtn');
        deleteBtn.disabled = this.selectedFiles.length === 0;
        
        if (this.selectedFiles.length > 0) {
            deleteBtn.innerHTML = `<i class="fas fa-trash me-1"></i>Delete Selected (${this.selectedFiles.length})`;
        } else {
            deleteBtn.innerHTML = '<i class="fas fa-trash me-1"></i>Delete Selected';
        }
    }
    
    selectAllFiles() {
        const allSelected = this.selectedFiles.length === this.files.length;
        
        if (allSelected) {
            this.selectedFiles = [];
        } else {
            this.selectedFiles = this.files.map(file => file.name);
        }
        
        this.updateSelectionUI();
        this.updateDeleteButton();
    }
    
    toggleAllSelection(selectAll) {
        if (selectAll) {
            this.selectedFiles = this.files.map(file => file.name);
        } else {
            this.selectedFiles = [];
        }
        
        this.updateSelectionUI();
        this.updateDeleteButton();
    }
    
    async deleteSelectedFiles() {
        if (this.selectedFiles.length === 0) return;
        
        const confirmed = confirm(`Are you sure you want to delete ${this.selectedFiles.length} file${this.selectedFiles.length !== 1 ? 's' : ''}? This action cannot be undone.`);
        
        if (!confirmed) return;
        
        try {
            const response = await fetch(this.baseUrl + '/api/delete-files.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    files: this.selectedFiles
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                XeluxeCMS.showAlert(`${data.deleted} file${data.deleted !== 1 ? 's' : ''} deleted successfully.`, 'success');
                this.selectedFiles = [];
                this.loadFiles();
            } else {
                throw new Error(data.message || 'Failed to delete files');
            }
        } catch (error) {
            console.error('Error deleting files:', error);
            XeluxeCMS.showAlert('Error deleting files: ' + error.message, 'danger');
        }
    }
    
    async deleteFile(filename) {
        const confirmed = confirm(`Are you sure you want to delete "${filename}"? This action cannot be undone.`);
        
        if (!confirmed) return;
        
        try {
            const response = await fetch(this.baseUrl + '/api/delete-files.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    files: [filename]
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                XeluxeCMS.showAlert('File deleted successfully.', 'success');
                this.loadFiles();
            } else {
                throw new Error(data.message || 'Failed to delete file');
            }
        } catch (error) {
            console.error('Error deleting file:', error);
            XeluxeCMS.showAlert('Error deleting file: ' + error.message, 'danger');
        }
    }
    
    previewFile(file) {
        const modal = new bootstrap.Modal(document.getElementById('filePreviewModal'));
        const modalTitle = document.getElementById('previewModalTitle');
        const modalBody = document.getElementById('previewModalBody');
        const downloadBtn = document.getElementById('downloadFileBtn');
        
        modalTitle.textContent = file.name;
        downloadBtn.href = file.url;
        
        const isImage = ['jpg', 'jpeg', 'png', 'gif', 'svg', 'avif'].includes(file.extension.toLowerCase());
        
        if (isImage) {
            modalBody.innerHTML = `
                <div class="text-center">
                    <img src="${file.url}" alt="${file.name}" class="preview-image">
                </div>
                <div class="mt-3">
                    <strong>File Info:</strong><br>
                    Size: ${this.formatFileSize(file.size)}<br>
                    Type: ${file.extension.toUpperCase()}<br>
                    Modified: ${this.formatDate(file.modified)}
                </div>
            `;
        } else {
            modalBody.innerHTML = `
                <div class="pdf-preview">
                    <i class="fas fa-file-pdf"></i>
                    <h5>PDF Document</h5>
                    <p>Click download to view this PDF file.</p>
                    <div class="mt-3">
                        <strong>File Info:</strong><br>
                        Size: ${this.formatFileSize(file.size)}<br>
                        Modified: ${this.formatDate(file.modified)}
                    </div>
                </div>
            `;
        }
        
        modal.show();
    }
    
    showContextMenu(event, file) {
        const contextMenu = document.getElementById('fileContextMenu');
        contextMenu.style.display = 'block';
        
        // Calculate position with boundary checking
        const menuWidth = 200; // Approximate context menu width
        const menuHeight = 160; // Approximate context menu height
        const viewportWidth = window.innerWidth;
        const viewportHeight = window.innerHeight;
        
        let left = event.clientX;
        let top = event.clientY;
        
        // Adjust horizontal position if menu would go off-screen
        if (left + menuWidth > viewportWidth) {
            left = viewportWidth - menuWidth - 10;
        }
        
        // Adjust vertical position if menu would go off-screen
        if (top + menuHeight > viewportHeight) {
            top = viewportHeight - menuHeight - 10;
        }
        
        contextMenu.style.left = left + 'px';
        contextMenu.style.top = top + 'px';
        
        // Remove existing event listeners
        contextMenu.querySelectorAll('.context-menu-item').forEach(item => {
            item.replaceWith(item.cloneNode(true));
        });
        
        // Add new event listeners
        contextMenu.querySelector('[data-action="view"]').addEventListener('click', () => {
            this.previewFile(file);
            this.hideContextMenu();
        });
        
        contextMenu.querySelector('[data-action="download"]').addEventListener('click', () => {
            window.open(file.url, '_blank');
            this.hideContextMenu();
        });
        
        contextMenu.querySelector('[data-action="copy-url"]').addEventListener('click', () => {
            navigator.clipboard.writeText(file.url).then(() => {
                XeluxeCMS.showAlert('File URL copied to clipboard!', 'success');
            });
            this.hideContextMenu();
        });
        
        contextMenu.querySelector('[data-action="delete"]').addEventListener('click', () => {
            this.deleteFile(file.name);
            this.hideContextMenu();
        });
    }
    
    hideContextMenu() {
        document.getElementById('fileContextMenu').style.display = 'none';
    }
    
    updateStatistics() {
        const totalFiles = this.files.length;
        const totalImages = this.files.filter(f => ['jpg', 'jpeg', 'png', 'gif', 'svg', 'avif'].includes(f.extension.toLowerCase())).length;
        const totalDocs = this.files.filter(f => f.extension.toLowerCase() === 'pdf').length;
        const totalSize = this.files.reduce((sum, f) => sum + f.size, 0);
        
        document.getElementById('totalFiles').textContent = totalFiles;
        document.getElementById('totalImages').textContent = totalImages;
        document.getElementById('totalDocs').textContent = totalDocs;
        document.getElementById('totalSize').textContent = this.formatFileSize(totalSize);
    }
    
    onUploadSuccess(file, response) {
        if (typeof response === 'string') {
            try {
                response = JSON.parse(response);
            } catch (e) {
                console.error('Invalid JSON response:', response);
                return;
            }
        }
        
        if (response.success) {
            XeluxeCMS.showAlert(`File "${file.name}" uploaded successfully!`, 'success');
        } else {
            XeluxeCMS.showAlert(`Upload failed: ${response.message || 'Unknown error'}`, 'danger');
        }
    }
    
    onUploadError(file, errorMessage) {
        XeluxeCMS.showAlert(`Upload failed: ${errorMessage}`, 'danger');
    }
    
    // Utility functions
    formatFileSize(bytes) {
        if (bytes === 0) return '0 B';
        const k = 1024;
        const sizes = ['B', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
    }
    
    formatDate(timestamp) {
        return new Date(timestamp * 1000).toLocaleDateString() + ' ' + new Date(timestamp * 1000).toLocaleTimeString();
    }
    
    truncateFileName(filename, maxLength = 25) {
        if (filename.length <= maxLength) return filename;
        const extension = filename.split('.').pop();
        const name = filename.substring(0, filename.lastIndexOf('.'));
        const truncatedName = name.substring(0, maxLength - extension.length - 4) + '...';
        return truncatedName + '.' + extension;
    }
}

// Initialize media library when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    window.mediaLibrary = new MediaLibrary();
});
