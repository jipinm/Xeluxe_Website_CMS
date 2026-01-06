/**
 * Xeluxe Admin CMS - Careers Management JavaScript
 */

class CareersManager {
    constructor() {
        this.baseUrl = '';
        this.careers = [];
        this.departments = [];
        this.locations = [];
        this.experienceLevels = [];
        this.salaryRanges = [];
        this.currentCareerId = null;
        this.currentMasterType = null;
        this.currentMasterId = null;
        this._selectedFile = null;
        this._mediaTarget = null;
        this._allMediaFiles = null;
        this.init();
    }
    
    init() {
        // Set base URL
        const baseUrlMeta = document.querySelector('meta[name="base-url"]');
        this.baseUrl = baseUrlMeta ? baseUrlMeta.getAttribute('content') : window.location.origin;
        
        this.initTinyMCE();
        this.bindEvents();
        this.loadAllData();
    }
    
    initTinyMCE() {
        const self = this;
        
        // Initialize full editor for main content with media library
        if (document.getElementById('content')) {
            TinyMCEConfig.initFull('#content', 500, self, (editor) => {
                self.contentEditor = editor;
            });
        }
        
        // Initialize simple editors for detail fields (after modal opens)
        setTimeout(() => {
            const detailFields = ['key_responsibilities', 'requirements', 'benefits_perks'];
            detailFields.forEach(fieldId => {
                if (document.getElementById(fieldId)) {
                    TinyMCEConfig.initSimple(`#${fieldId}`, 300);
                }
            });
        }, 500);
    }
    
    bindEvents() {
        // Career events
        document.getElementById('addCareerBtn')?.addEventListener('click', () => this.openCareerModal());
        document.getElementById('saveCareerBtn')?.addEventListener('click', () => this.saveCareer());
        document.getElementById('generateSlugBtn')?.addEventListener('click', () => this.generateSlug());
        document.getElementById('browseFeaturedImageBtn')?.addEventListener('click', () => this.openMediaLibrary('featured_image'));
        
        // Auto-generate slug when title changes
        const titleInput = document.getElementById('title');
        if (titleInput) {
            titleInput.addEventListener('input', (e) => {
                // Auto-generate slug based on current modal state
                const careerIdField = document.getElementById('career_id');
                const isNewCareer = !careerIdField || !careerIdField.value;
                
                if (isNewCareer && e.target.value) {
                    this.generateSlug();
                }
            });
        }
        
        // Master data events
        document.getElementById('addDepartmentBtn')?.addEventListener('click', () => this.openMasterDataModal('department'));
        document.getElementById('addLocationBtn')?.addEventListener('click', () => this.openMasterDataModal('location'));
        document.getElementById('addExperienceLevelBtn')?.addEventListener('click', () => this.openMasterDataModal('experience'));
        document.getElementById('addSalaryRangeBtn')?.addEventListener('click', () => this.openMasterDataModal('salary'));
        document.getElementById('saveMasterDataBtn')?.addEventListener('click', () => this.saveMasterData());
        
        // Media library search
        const mediaSearch = document.getElementById('mediaSearchInput');
        if (mediaSearch) {
            mediaSearch.addEventListener('input', (e) => this.filterMediaLibraryFiles(e.target.value));
        }
        
        // Tab change events to refresh data
        document.querySelectorAll('#masterDataTabs button[data-bs-toggle="tab"]').forEach(button => {
            button.addEventListener('shown.bs.tab', () => {
                const target = button.getAttribute('data-bs-target');
                if (target === '#departments') this.loadDepartments();
                else if (target === '#locations') this.loadLocations();
                else if (target === '#experience') this.loadExperienceLevels();
                else if (target === '#salary') this.loadSalaryRanges();
            });
        });
        
        // Modal cleanup
        document.getElementById('careerModal')?.addEventListener('hidden.bs.modal', () => {
            document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
            document.body.classList.remove('modal-open');
            document.body.style.overflow = '';
            document.body.style.paddingRight = '';
        });
        
        document.getElementById('mediaLibraryModal')?.addEventListener('hidden.bs.modal', () => {
            document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
            document.body.classList.remove('modal-open');
            document.body.style.overflow = '';
            document.body.style.paddingRight = '';
        });
    }
    
    async loadAllData() {
        await Promise.all([
            this.loadCareers(),
            this.loadDepartments(),
            this.loadLocations(),
            this.loadExperienceLevels(),
            this.loadSalaryRanges()
        ]);
    }
    
    async loadCareers() {
        try {
            const response = await fetch(`${this.baseUrl}/api/careers.php?action=list`);
            const data = await response.json();
            
            if (data.success) {
                this.careers = data.careers || [];
                this.renderCareersTable();
            }
        } catch (error) {
            console.error('Error loading careers:', error);
            this.showAlert('Error loading careers: ' + error.message, 'danger');
        }
    }
    
    renderCareersTable() {
        const tbody = document.getElementById('careersTableBody');
        
        if (this.careers.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="9" class="text-center text-muted">No careers found. Click "Add Career" to create one.</td>
                </tr>
            `;
            return;
        }
        
        tbody.innerHTML = this.careers.map(career => {
            const imageHtml = career.featured_image 
                ? `<img src="${this.baseUrl}/${career.featured_image}" alt="${this.escapeHtml(career.title)}" style="max-width: 60px; max-height: 60px; object-fit: cover; border-radius: 4px;">`
                : '<span class="text-muted"><i class="fas fa-image"></i></span>';
            
            const statusBadgeClass = career.status === 'Open' ? 'success' : (career.status === 'Closed' ? 'danger' : 'secondary');
            const activeBadgeClass = career.is_active ? 'success' : 'secondary';
            
            return `
            <tr>
                <td>${career.view_order}</td>
                <td class="text-center">${imageHtml}</td>
                <td>${this.escapeHtml(career.title)}</td>
                <td>${this.escapeHtml(career.department_name || '-')}</td>
                <td>${this.escapeHtml(career.location_name || '-')}</td>
                <td><span class="badge bg-info">${this.escapeHtml(career.employment_type)}</span></td>
                <td><span class="badge bg-${statusBadgeClass}">${this.escapeHtml(career.status)}</span></td>
                <td><span class="badge bg-${activeBadgeClass}">${career.is_active ? 'Active' : 'Inactive'}</span></td>
                <td>
                    <button class="btn btn-sm btn-outline-primary" onclick="careersManager.editCareer(${career.id})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" onclick="careersManager.deleteCareer(${career.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>`;
        }).join('');
    }
    
    async loadDepartments() {
        try {
            const response = await fetch(`${this.baseUrl}/api/departments.php?action=list`);
            const data = await response.json();
            
            if (data.success) {
                this.departments = data.departments || [];
                this.renderDepartmentsTable();
                this.renderDepartmentsDropdown();
            }
        } catch (error) {
            console.error('Error loading departments:', error);
        }
    }
    
    renderDepartmentsTable() {
        const tbody = document.getElementById('departmentsTableBody');
        
        if (this.departments.length === 0) {
            tbody.innerHTML = `<tr><td colspan="3" class="text-center text-muted">No departments found.</td></tr>`;
            return;
        }
        
        tbody.innerHTML = this.departments.map(dept => `
            <tr>
                <td>${dept.id}</td>
                <td>${this.escapeHtml(dept.name)}</td>
                <td>
                    <button class="btn btn-sm btn-outline-primary" onclick="careersManager.editMasterData('department', ${dept.id}, '${this.escapeHtml(dept.name)}')">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" onclick="careersManager.deleteMasterData('department', ${dept.id}, '${this.escapeHtml(dept.name)}')">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `).join('');
    }
    
    renderDepartmentsDropdown() {
        const select = document.getElementById('department_id');
        if (select) {
            const currentValue = select.value;
            select.innerHTML = '<option value="">-- Select Department --</option>' +
                this.departments.map(d => `<option value="${d.id}">${this.escapeHtml(d.name)}</option>`).join('');
            if (currentValue) select.value = currentValue;
        }
    }
    
    async loadLocations() {
        try {
            const response = await fetch(`${this.baseUrl}/api/locations.php?action=list`);
            const data = await response.json();
            
            if (data.success) {
                this.locations = data.locations || [];
                this.renderLocationsTable();
                this.renderLocationsDropdown();
            }
        } catch (error) {
            console.error('Error loading locations:', error);
        }
    }
    
    renderLocationsTable() {
        const tbody = document.getElementById('locationsTableBody');
        
        if (this.locations.length === 0) {
            tbody.innerHTML = `<tr><td colspan="3" class="text-center text-muted">No locations found.</td></tr>`;
            return;
        }
        
        tbody.innerHTML = this.locations.map(loc => `
            <tr>
                <td>${loc.id}</td>
                <td>${this.escapeHtml(loc.name)}</td>
                <td>
                    <button class="btn btn-sm btn-outline-primary" onclick="careersManager.editMasterData('location', ${loc.id}, '${this.escapeHtml(loc.name)}')">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" onclick="careersManager.deleteMasterData('location', ${loc.id}, '${this.escapeHtml(loc.name)}')">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `).join('');
    }
    
    renderLocationsDropdown() {
        const select = document.getElementById('location_id');
        if (select) {
            const currentValue = select.value;
            select.innerHTML = '<option value="">-- Select Location --</option>' +
                this.locations.map(l => `<option value="${l.id}">${this.escapeHtml(l.name)}</option>`).join('');
            if (currentValue) select.value = currentValue;
        }
    }
    
    async loadExperienceLevels() {
        try {
            const response = await fetch(`${this.baseUrl}/api/experience-levels.php?action=list`);
            const data = await response.json();
            
            if (data.success) {
                this.experienceLevels = data.levels || [];
                this.renderExperienceLevelsTable();
                this.renderExperienceLevelsDropdown();
            }
        } catch (error) {
            console.error('Error loading experience levels:', error);
        }
    }
    
    renderExperienceLevelsTable() {
        const tbody = document.getElementById('experienceLevelsTableBody');
        
        if (this.experienceLevels.length === 0) {
            tbody.innerHTML = `<tr><td colspan="3" class="text-center text-muted">No experience levels found.</td></tr>`;
            return;
        }
        
        tbody.innerHTML = this.experienceLevels.map(level => `
            <tr>
                <td>${level.id}</td>
                <td>${this.escapeHtml(level.name)}</td>
                <td>
                    <button class="btn btn-sm btn-outline-primary" onclick="careersManager.editMasterData('experience', ${level.id}, '${this.escapeHtml(level.name)}')">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" onclick="careersManager.deleteMasterData('experience', ${level.id}, '${this.escapeHtml(level.name)}')">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `).join('');
    }
    
    renderExperienceLevelsDropdown() {
        const select = document.getElementById('experience_level_id');
        if (select) {
            const currentValue = select.value;
            select.innerHTML = '<option value="">-- Select Experience Level --</option>' +
                this.experienceLevels.map(e => `<option value="${e.id}">${this.escapeHtml(e.name)}</option>`).join('');
            if (currentValue) select.value = currentValue;
        }
    }
    
    async loadSalaryRanges() {
        try {
            const response = await fetch(`${this.baseUrl}/api/salary-ranges.php?action=list`);
            const data = await response.json();
            
            if (data.success) {
                this.salaryRanges = data.ranges || [];
                this.renderSalaryRangesTable();
                this.renderSalaryRangesDropdown();
            }
        } catch (error) {
            console.error('Error loading salary ranges:', error);
        }
    }
    
    renderSalaryRangesTable() {
        const tbody = document.getElementById('salaryRangesTableBody');
        
        if (this.salaryRanges.length === 0) {
            tbody.innerHTML = `<tr><td colspan="3" class="text-center text-muted">No salary ranges found.</td></tr>`;
            return;
        }
        
        tbody.innerHTML = this.salaryRanges.map(range => `
            <tr>
                <td>${range.id}</td>
                <td>${this.escapeHtml(range.name)}</td>
                <td>
                    <button class="btn btn-sm btn-outline-primary" onclick="careersManager.editMasterData('salary', ${range.id}, '${this.escapeHtml(range.name)}')">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" onclick="careersManager.deleteMasterData('salary', ${range.id}, '${this.escapeHtml(range.name)}')">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `).join('');
    }
    
    renderSalaryRangesDropdown() {
        const select = document.getElementById('salary_range_id');
        if (select) {
            const currentValue = select.value;
            select.innerHTML = '<option value="">-- Select Salary Range --</option>' +
                this.salaryRanges.map(s => `<option value="${s.id}">${this.escapeHtml(s.name)}</option>`).join('');
            if (currentValue) select.value = currentValue;
        }
    }
    
    openCareerModal(careerId = null) {
        this.currentCareerId = careerId;
        const modal = new bootstrap.Modal(document.getElementById('careerModal'), {
            backdrop: 'static',
            keyboard: false,
            focus: false  // Disable focus enforcement for TinyMCE compatibility
        });
        const form = document.getElementById('careerForm');
        form.reset();
        
        if (careerId) {
            document.getElementById('careerModalTitle').textContent = 'Edit Career';
            const career = this.careers.find(c => c.id == careerId);
            if (career) {
                document.getElementById('career_id').value = career.id;
                document.getElementById('title').value = career.title;
                document.getElementById('slug').value = career.slug;
                document.getElementById('short_description').value = career.short_description || '';
                document.getElementById('featured_image').value = career.featured_image || '';
                document.getElementById('featured_image_display').value = career.featured_image || '';
                document.getElementById('view_order').value = career.view_order;
                document.getElementById('is_active').checked = career.is_active == 1;
                
                // Details tab
                document.getElementById('department_id').value = career.department_id || '';
                document.getElementById('location_id').value = career.location_id || '';
                document.getElementById('experience_level_id').value = career.experience_level_id || '';
                document.getElementById('salary_range_id').value = career.salary_range_id || '';
                document.getElementById('employment_type').value = career.employment_type;
                document.getElementById('status').value = career.status;
                
                // SEO fields removed - manage via SEO Manager page
                
                // Set TinyMCE content
                setTimeout(() => {
                    if (tinymce.get('content')) tinymce.get('content').setContent(career.content || '');
                    if (tinymce.get('key_responsibilities')) tinymce.get('key_responsibilities').setContent(career.key_responsibilities || '');
                    if (tinymce.get('requirements')) tinymce.get('requirements').setContent(career.requirements || '');
                    if (tinymce.get('benefits_perks')) tinymce.get('benefits_perks').setContent(career.benefits_perks || '');
                }, 100);
            }
        } else {
            document.getElementById('careerModalTitle').textContent = 'Add Career';
            document.getElementById('career_id').value = '';
            document.getElementById('is_active').checked = true;
            
            setTimeout(() => {
                if (tinymce.get('content')) tinymce.get('content').setContent('');
                if (tinymce.get('key_responsibilities')) tinymce.get('key_responsibilities').setContent('');
                if (tinymce.get('requirements')) tinymce.get('requirements').setContent('');
                if (tinymce.get('benefits_perks')) tinymce.get('benefits_perks').setContent('');
            }, 100);
        }
        
        modal.show();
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
    
    async saveCareer() {
        // Get TinyMCE content
        if (tinymce.get('content')) {
            document.getElementById('content').value = tinymce.get('content').getContent();
        }
        if (tinymce.get('key_responsibilities')) {
            document.getElementById('key_responsibilities').value = tinymce.get('key_responsibilities').getContent();
        }
        if (tinymce.get('requirements')) {
            document.getElementById('requirements').value = tinymce.get('requirements').getContent();
        }
        if (tinymce.get('benefits_perks')) {
            document.getElementById('benefits_perks').value = tinymce.get('benefits_perks').getContent();
        }
        
        const form = document.getElementById('careerForm');
        const formData = new FormData(form);
        
        const careerId = document.getElementById('career_id').value;
        formData.append('action', careerId ? 'update' : 'create');
        
        try {
            const response = await fetch(`${this.baseUrl}/api/careers.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message || 'Career saved successfully', 'success');
                bootstrap.Modal.getInstance(document.getElementById('careerModal')).hide();
                this.loadCareers();
            } else {
                this.showAlert(data.message || 'Error saving career', 'danger');
            }
        } catch (error) {
            console.error('Error saving career:', error);
            this.showAlert('Error saving career: ' + error.message, 'danger');
        }
    }
    
    async editCareer(id) {
        this.openCareerModal(id);
    }
    
    async deleteCareer(id) {
        const career = this.careers.find(c => c.id == id);
        if (!career) return;
        
        if (!confirm(`Are you sure you want to delete the career "${career.title}"?`)) {
            return;
        }
        
        try {
            const formData = new FormData();
            formData.append('action', 'delete');
            formData.append('id', id);
            
            const response = await fetch(`${this.baseUrl}/api/careers.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message || 'Career deleted successfully', 'success');
                this.loadCareers();
            } else {
                this.showAlert(data.message || 'Error deleting career', 'danger');
            }
        } catch (error) {
            console.error('Error deleting career:', error);
            this.showAlert('Error deleting career: ' + error.message, 'danger');
        }
    }
    
    openMasterDataModal(type, id = null, name = '') {
        this.currentMasterType = type;
        this.currentMasterId = id;
        
        const modal = new bootstrap.Modal(document.getElementById('masterDataModal'));
        const form = document.getElementById('masterDataForm');
        form.reset();
        
        const titles = {
            'department': 'Department',
            'location': 'Location',
            'experience': 'Experience Level',
            'salary': 'Salary Range'
        };
        
        document.getElementById('masterDataModalTitle').textContent = id ? `Edit ${titles[type]}` : `Add ${titles[type]}`;
        document.getElementById('master_id').value = id || '';
        document.getElementById('master_type').value = type;
        document.getElementById('master_name').value = name;
        
        modal.show();
    }
    
    async saveMasterData() {
        const type = document.getElementById('master_type').value;
        const id = document.getElementById('master_id').value;
        const name = document.getElementById('master_name').value.trim();
        
        if (!name) {
            this.showAlert('Name is required', 'danger');
            return;
        }
        
        const endpoints = {
            'department': 'departments',
            'location': 'locations',
            'experience': 'experience-levels',
            'salary': 'salary-ranges'
        };
        
        const formData = new FormData();
        formData.append('action', id ? 'update' : 'create');
        formData.append('name', name);
        if (id) formData.append('id', id);
        
        try {
            const response = await fetch(`${this.baseUrl}/api/${endpoints[type]}.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message, 'success');
                bootstrap.Modal.getInstance(document.getElementById('masterDataModal')).hide();
                
                // Reload appropriate data
                if (type === 'department') this.loadDepartments();
                else if (type === 'location') this.loadLocations();
                else if (type === 'experience') this.loadExperienceLevels();
                else if (type === 'salary') this.loadSalaryRanges();
            } else {
                this.showAlert(data.message || 'Error saving data', 'danger');
            }
        } catch (error) {
            console.error('Error saving master data:', error);
            this.showAlert('Error saving data: ' + error.message, 'danger');
        }
    }
    
    editMasterData(type, id, name) {
        this.openMasterDataModal(type, id, name);
    }
    
    async deleteMasterData(type, id, name) {
        if (!confirm(`Are you sure you want to delete "${name}"?`)) {
            return;
        }
        
        const endpoints = {
            'department': 'departments',
            'location': 'locations',
            'experience': 'experience-levels',
            'salary': 'salary-ranges'
        };
        
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);
        
        try {
            const response = await fetch(`${this.baseUrl}/api/${endpoints[type]}.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message, 'success');
                
                // Reload appropriate data
                if (type === 'department') this.loadDepartments();
                else if (type === 'location') this.loadLocations();
                else if (type === 'experience') this.loadExperienceLevels();
                else if (type === 'salary') this.loadSalaryRanges();
            } else {
                this.showAlert(data.message || 'Error deleting data', 'danger');
            }
        } catch (error) {
            console.error('Error deleting master data:', error);
            this.showAlert('Error deleting data: ' + error.message, 'danger');
        }
    }
    
    openMediaLibrary(targetOrCallback) {
        this._mediaTarget = targetOrCallback;
        this._selectedFile = null;
        
        const modal = new bootstrap.Modal(document.getElementById('mediaLibraryModal'));
        modal.show();
        
        this.loadMediaLibraryFiles();
    }
    
    async loadMediaLibraryFiles() {
        try {
            const response = await fetch(`${this.baseUrl}/api/list-files.php`);
            const data = await response.json();
            
            if (data.success) {
                this._allMediaFiles = data.files || [];
                this.renderMediaLibraryFiles(this._allMediaFiles);
            }
        } catch (error) {
            console.error('Error loading media files:', error);
        }
    }
    
    renderMediaLibraryFiles(files) {
        const grid = document.getElementById('mediaLibraryGrid');
        
        if (files.length === 0) {
            grid.innerHTML = '<div class="col-12 text-center text-muted">No images found</div>';
            return;
        }
        
        grid.innerHTML = files.map(file => `
            <div class="col-md-2 col-sm-3 col-4">
                <div class="card media-item" style="cursor: pointer;" onclick="careersManager.selectMediaFile('${file.path}')">
                    <img src="${this.baseUrl}/${file.path}" class="card-img-top" alt="${file.name}" style="height: 150px; object-fit: cover;">
                    <div class="card-body p-2">
                        <small class="text-truncate d-block">${file.name}</small>
                    </div>
                </div>
            </div>
        `).join('');
    }
    
    filterMediaLibraryFiles(query) {
        if (!this._allMediaFiles) return;
        
        const filtered = this._allMediaFiles.filter(file => 
            file.name.toLowerCase().includes(query.toLowerCase()) ||
            file.path.toLowerCase().includes(query.toLowerCase())
        );
        
        this.renderMediaLibraryFiles(filtered);
    }
    
    selectMediaFile(path) {
        const target = this._mediaTarget;
        
        if (typeof target === 'function') {
            // TinyMCE callback
            target(this.baseUrl + '/' + path, { alt: 'Image' });
        } else if (typeof target === 'string') {
            // Form field
            document.getElementById(target).value = path;
            document.getElementById(target + '_display').value = path;
        }
        
        bootstrap.Modal.getInstance(document.getElementById('mediaLibraryModal')).hide();
    }
    
    showAlert(message, type = 'info') {
        const container = document.getElementById('careersAlertContainer');
        const alertHtml = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        `;
        
        container.innerHTML = alertHtml;
        
        setTimeout(() => {
            const alert = container.querySelector('.alert');
            if (alert) {
                alert.classList.remove('show');
                setTimeout(() => alert.remove(), 150);
            }
        }, 5000);
    }
    
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
}

// Initialize on page load
let careersManager;
document.addEventListener('DOMContentLoaded', function() {
    careersManager = new CareersManager();
});
