/**
 * Xeluxe Admin CMS - About Us Management JavaScript
 */

class AboutUsManager {
    constructor() {
        this.baseUrl = '';
        this.editors = {};
        this.values = [];
        this.teamMembers = [];
        this.currentValueId = null;
        this.currentTeamMemberId = null;
        this.mediaLibraryTarget = null;
        this._selectedFile = null;
        this.init();
    }
    
    init() {
        // Set base URL
        const baseUrlMeta = document.querySelector('meta[name="base-url"]');
        this.baseUrl = baseUrlMeta ? baseUrlMeta.getAttribute('content') : window.location.origin;
        
        this.initTinyMCE();
        this.bindEvents();
        // loadAboutUsContent is now called after TinyMCE editors are initialized (see init_instance_callback)
        this.handleTabChanges();
    }
    
    initTinyMCE() {
        const self = this;
        
        // Initialize full editors with different heights
        const editorConfigs = {
            about_content: { height: 400 },
            vision_content: { height: 300 },
            mission_content: { height: 300 }
        };
        
        let initCount = 0;
        const totalEditors = Object.keys(editorConfigs).length;
        
        Object.keys(editorConfigs).forEach(id => {
            if (document.getElementById(id)) {
                TinyMCEConfig.initFull(`#${id}`, editorConfigs[id].height, self, (editor) => {
                    self.editors[id] = editor;
                    initCount++;
                    
                    // Load content after last editor is initialized
                    if (initCount === totalEditors) {
                        setTimeout(() => {
                            self.loadAboutUsContent();
                        }, 50);
                    }
                });
            }
        });
    }
    
    openMediaLibrary(targetOrCallback) {
        console.log('[AboutUs MediaLibrary] ========== openMediaLibrary START ==========');
        console.log('[AboutUs MediaLibrary] openMediaLibrary called with:', typeof targetOrCallback);
        console.log('[AboutUs MediaLibrary] this object:', this);
        this._mediaTarget = targetOrCallback;
        this._selectedFile = null;
        const modalElement = document.getElementById('mediaLibraryModal');
        console.log('[AboutUs MediaLibrary] Modal element found:', !!modalElement);
        const modal = new bootstrap.Modal(modalElement, {
            backdrop: true,
            keyboard: true
        });
        console.log('[AboutUs MediaLibrary] Bootstrap Modal instance created');
        
        // Clean up backdrop when modal is closed
        modalElement.addEventListener('hidden.bs.modal', function cleanupBackdrop() {
            document.querySelectorAll('.modal-backdrop').forEach(backdrop => backdrop.remove());
            document.body.classList.remove('modal-open');
            document.body.style.overflow = '';
            document.body.style.paddingRight = '';
            modalElement.removeEventListener('hidden.bs.modal', cleanupBackdrop);
        });
        
        this.loadMediaLibraryFiles();
        console.log('[AboutUs MediaLibrary] About to show modal...');
        modal.show();
        console.log('[AboutUs MediaLibrary] Modal.show() called');
        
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
            console.log('[AboutUs MediaLibrary] Select button clicked');
            console.log('[AboutUs MediaLibrary] _selectedFile:', this._selectedFile);
            console.log('[AboutUs MediaLibrary] _mediaTarget type:', typeof this._mediaTarget);
            
            if (this._selectedFile && this._mediaTarget) {
                const imageUrl = this.baseUrl + '/' + this._selectedFile;
                console.log('[AboutUs MediaLibrary] Full image URL:', imageUrl);
                
                // Check if it's a callback function (from TinyMCE) or a field name
                if (typeof this._mediaTarget === 'function') {
                    console.log('[AboutUs MediaLibrary] Calling TinyMCE callback function');
                    
                    // Call TinyMCE callback FIRST
                    this._mediaTarget(imageUrl);
                    console.log('[AboutUs MediaLibrary] TinyMCE callback completed');
                    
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
                    console.log('[AboutUs MediaLibrary] Setting form field:', this._mediaTarget);
                    // Form field - try different naming patterns
                    let field = document.getElementById(this._mediaTarget);
                    if (!field) {
                        // Try with common prefixes if not found
                        const prefixes = ['value_', 'team_member_', 'about_', 'seo_'];
                        for (const prefix of prefixes) {
                            field = document.getElementById(prefix + this._mediaTarget);
                            if (field) break;
                        }
                    }
                    
                    if (field) {
                        field.value = this._selectedFile;
                        console.log('[AboutUs MediaLibrary] Form field value set');
                    } else {
                        console.error('[AboutUs MediaLibrary] Form field not found:', this._mediaTarget);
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
                
                console.log('[AboutUs MediaLibrary] Modal closing initiated');
                this._selectedFile = null;
                this._mediaTarget = null;
                selectBtn.disabled = true;
            } else {
                console.error('[AboutUs MediaLibrary] Selection incomplete:', {
                    hasFile: !!this._selectedFile,
                    hasTarget: !!this._mediaTarget
                });
            }
        };
    }
    
    loadMediaLibraryFiles() {
        console.log('[AboutUs MediaLibrary] loadMediaLibraryFiles called');
        const grid = document.getElementById('modalFilesGrid');
        const loading = document.getElementById('modalLoadingFiles');
        const empty = document.getElementById('modalEmptyState');
        const searchInput = document.getElementById('modalSearchFiles');
        
        console.log('[AboutUs MediaLibrary] Grid element:', !!grid, 'Loading element:', !!loading);
        
        // Bind search
        if (searchInput) {
            searchInput.value = ''; // Clear previous search
            // Remove any existing listeners by cloning the element
            const newSearchInput = searchInput.cloneNode(true);
            searchInput.parentNode.replaceChild(newSearchInput, searchInput);
            newSearchInput.addEventListener('input', (e) => this.filterMediaLibraryFiles(e.target.value));
        }
        
        loading.style.display = 'block';
        grid.style.display = 'none';
        empty.style.display = 'none';
        
        console.log('[AboutUs MediaLibrary] Fetching files from API...');
        fetch(this.baseUrl + '/api/list-files.php?action=list&type=images')
            .then(response => response.json())
            .then(data => {
                console.log('[AboutUs MediaLibrary] API response received:', data);
                loading.style.display = 'none';
                
                if (data.success && data.files && data.files.length > 0) {
                    this._allMediaFiles = data.files;
                    console.log('[AboutUs MediaLibrary] Rendering ' + data.files.length + ' files');
                    this.renderMediaLibraryFiles(data.files);
                } else {
                    empty.style.display = 'block';
                }
            })
            .catch(error => {
                console.error('[AboutUs MediaLibrary] Error loading files:', error);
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
                    <div class="card h-100" style="cursor: pointer;" onclick="aboutUsManager.selectMediaFile('${file.path}')">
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
        console.log('[AboutUs MediaLibrary] selectMediaFile called with path:', path);
        this._selectedFile = path;
        const selectBtn = document.getElementById('selectImageBtn');
        selectBtn.disabled = false;
        console.log('[AboutUs MediaLibrary] File selected, button enabled');
        
        // Visual feedback
        document.querySelectorAll('#modalFilesGrid .card').forEach(card => {
            card.classList.remove('border-primary');
        });
        event.currentTarget.classList.add('border-primary');
    }
    
    bindEvents() {
        // Form submissions
        const mainForm = document.getElementById('mainContentForm');
        if (mainForm) {
            mainForm.addEventListener('submit', (e) => this.saveMainContent(e));
        }
        
        const visionForm = document.getElementById('visionMissionForm');
        if (visionForm) {
            visionForm.addEventListener('submit', (e) => this.saveVisionMission(e));
        }
        
        const leadershipForm = document.getElementById('leadershipForm');
        if (leadershipForm) {
            leadershipForm.addEventListener('submit', (e) => this.saveLeadership(e));
        }
        
        const seoForm = document.getElementById('seoForm');
        if (seoForm) {
            seoForm.addEventListener('submit', (e) => this.saveSEO(e));
        }
        
        // Reset buttons
        document.getElementById('resetMainBtn')?.addEventListener('click', () => this.loadAboutUsContent());
        document.getElementById('resetVisionBtn')?.addEventListener('click', () => this.loadAboutUsContent());
        document.getElementById('resetLeadershipBtn')?.addEventListener('click', () => this.loadAboutUsContent());
        document.getElementById('resetSeoBtn')?.addEventListener('click', () => this.loadSEOSettings());
        
        // Value management
        document.getElementById('addValueBtn')?.addEventListener('click', () => this.openValueModal());
        document.getElementById('saveValueBtn')?.addEventListener('click', () => this.saveValue());
        
        // Team member management
        document.getElementById('addTeamMemberBtn')?.addEventListener('click', () => this.openTeamMemberModal());
        document.getElementById('saveTeamMemberBtn')?.addEventListener('click', () => this.saveTeamMember());
        
        // Media library browse buttons
        document.getElementById('browseValueIcon')?.addEventListener('click', () => this.openMediaLibrary('icon_path'));
        document.getElementById('browseTeamPhoto')?.addEventListener('click', () => this.openMediaLibrary('photo_path'));
        document.getElementById('browseOgImage')?.addEventListener('click', () => this.openMediaLibrary('og_image'));
        document.getElementById('browseTwitterImage')?.addEventListener('click', () => this.openMediaLibrary('twitter_image'));
        
        // Character counters
        document.getElementById('seo_title')?.addEventListener('input', (e) => {
            document.getElementById('seoTitleCount').textContent = e.target.value.length;
        });
        document.getElementById('meta_description')?.addEventListener('input', (e) => {
            document.getElementById('metaDescCount').textContent = e.target.value.length;
        });
    }
    
    handleTabChanges() {
        const tabs = document.querySelectorAll('#aboutTabs button[data-bs-toggle="tab"]');
        tabs.forEach(tab => {
            tab.addEventListener('shown.bs.tab', (e) => {
                const tabId = e.target.getAttribute('data-bs-target').substring(1);
                
                // Load specific content based on tab
                if (tabId === 'values') {
                    this.loadValues();
                } else if (tabId === 'team') {
                    this.loadTeamMembers();
                } else if (tabId === 'seo') {
                    this.loadSEOSettings();
                }
            });
        });
    }
    
    async loadAboutUsContent() {
        try {
            const response = await fetch(`${this.baseUrl}/api/about-us.php?action=get`);
            const data = await response.json();
            
            if (data.success && data.data) {
                // Populate main content
                if (data.data.about_us) {
                    document.getElementById('page_title').value = data.data.about_us.page_title || '';
                    document.getElementById('page_subtitle').value = data.data.about_us.page_subtitle || '';
                    document.getElementById('quote_text').value = data.data.about_us.quote_text || '';
                    document.getElementById('quote_subtext').value = data.data.about_us.quote_subtext || '';
                    
                    // Wait for TinyMCE editor to be ready before setting content
                    const aboutContent = data.data.about_us.about_content || '';
                    if (this.editors.about_content) {
                        this.editors.about_content.setContent(aboutContent);
                    } else if (typeof tinymce !== 'undefined') {
                        tinymce.get('about_content')?.setContent(aboutContent);
                    }
                }
                
                // Populate vision & mission
                if (data.data.vision_mission) {
                    document.getElementById('section_title').value = data.data.vision_mission.section_title || '';
                    document.getElementById('section_subtitle').value = data.data.vision_mission.section_subtitle || '';
                    
                    const visionContent = data.data.vision_mission.vision_content || '';
                    const missionContent = data.data.vision_mission.mission_content || '';
                    
                    if (this.editors.vision_content) {
                        this.editors.vision_content.setContent(visionContent);
                    } else if (typeof tinymce !== 'undefined') {
                        tinymce.get('vision_content')?.setContent(visionContent);
                    }
                    
                    if (this.editors.mission_content) {
                        this.editors.mission_content.setContent(missionContent);
                    } else if (typeof tinymce !== 'undefined') {
                        tinymce.get('mission_content')?.setContent(missionContent);
                    }
                }
                
                // Populate leadership
                if (data.data.leadership) {
                    document.getElementById('leadership_title').value = data.data.leadership.leadership_title || '';
                    document.getElementById('leadership_subtitle').value = data.data.leadership.leadership_subtitle || '';
                }
            }
        } catch (error) {
            console.error('Error loading about us content:', error);
            this.showAlert('Error loading content: ' + error.message, 'danger');
        }
    }
    
    async saveMainContent(e) {
        e.preventDefault();
        
        const formData = new FormData();
        formData.append('action', 'save');
        formData.append('section', 'about_us');
        formData.append('page_title', document.getElementById('page_title').value);
        formData.append('page_subtitle', document.getElementById('page_subtitle').value);
        formData.append('quote_text', document.getElementById('quote_text').value);
        formData.append('quote_subtext', document.getElementById('quote_subtext').value);
        formData.append('about_content', this.editors.about_content ? this.editors.about_content.getContent() : '');
        
        try {
            const response = await fetch(`${this.baseUrl}/api/about-us.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message, 'success');
            } else {
                this.showAlert(data.message, 'danger');
            }
        } catch (error) {
            console.error('Error saving main content:', error);
            this.showAlert('Error saving content: ' + error.message, 'danger');
        }
    }
    
    async saveVisionMission(e) {
        e.preventDefault();
        
        const formData = new FormData();
        formData.append('action', 'save');
        formData.append('section', 'vision_mission');
        formData.append('section_title', document.getElementById('section_title').value);
        formData.append('section_subtitle', document.getElementById('section_subtitle').value);
        formData.append('vision_content', this.editors.vision_content ? this.editors.vision_content.getContent() : '');
        formData.append('mission_content', this.editors.mission_content ? this.editors.mission_content.getContent() : '');
        
        try {
            const response = await fetch(`${this.baseUrl}/api/about-us.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message, 'success');
            } else {
                this.showAlert(data.message, 'danger');
            }
        } catch (error) {
            console.error('Error saving vision & mission:', error);
            this.showAlert('Error saving content: ' + error.message, 'danger');
        }
    }
    
    async saveLeadership(e) {
        e.preventDefault();
        
        const formData = new FormData();
        formData.append('action', 'save');
        formData.append('section', 'leadership');
        formData.append('leadership_title', document.getElementById('leadership_title').value);
        formData.append('leadership_subtitle', document.getElementById('leadership_subtitle').value);
        
        try {
            const response = await fetch(`${this.baseUrl}/api/about-us.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message, 'success');
            } else {
                this.showAlert(data.message, 'danger');
            }
        } catch (error) {
            console.error('Error saving leadership:', error);
            this.showAlert('Error saving content: ' + error.message, 'danger');
        }
    }
    
    // Values Management
    async loadValues() {
        try {
            const response = await fetch(`${this.baseUrl}/api/values.php?action=list`);
            const data = await response.json();
            
            if (data.success) {
                this.values = data.values || [];
                this.renderValuesTable();
            }
        } catch (error) {
            console.error('Error loading values:', error);
            this.showAlert('Error loading values: ' + error.message, 'danger');
        }
    }
    
    renderValuesTable() {
        const tbody = document.getElementById('valuesTableBody');
        
        if (this.values.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="text-center text-muted">No values found. Click "Add Value" to create one.</td>
                </tr>
            `;
            return;
        }
        
        tbody.innerHTML = this.values.map(value => `
            <tr>
                <td>${value.view_order}</td>
                <td>${this.escapeHtml(value.title)}</td>
                <td>${this.escapeHtml(value.subtitle || '')}</td>
                <td>
                    ${value.icon_path ? `<img src="${this.baseUrl}/${value.icon_path}" alt="Icon" style="max-width: 40px; max-height: 40px;">` : '<span class="text-muted">No icon</span>'}
                </td>
                <td>
                    <span class="badge bg-${value.is_active ? 'success' : 'secondary'}">
                        ${value.is_active ? 'Active' : 'Inactive'}
                    </span>
                </td>
                <td>
                    <button class="btn btn-sm btn-outline-primary" onclick="aboutUsManager.editValue(${value.id})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" onclick="aboutUsManager.deleteValue(${value.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `).join('');
    }
    
    openValueModal(valueId = null) {
        this.currentValueId = valueId;
        const modal = new bootstrap.Modal(document.getElementById('valueModal'));
        const form = document.getElementById('valueForm');
        form.reset();
        
        if (valueId) {
            document.getElementById('valueModalTitle').textContent = 'Edit Value';
            const value = this.values.find(v => v.id == valueId);
            if (value) {
                document.getElementById('value_id').value = value.id;
                document.getElementById('value_title').value = value.title;
                document.getElementById('value_subtitle').value = value.subtitle || '';
                document.getElementById('value_icon_path').value = value.icon_path || '';
                document.getElementById('value_is_active').checked = value.is_active == 1;
            }
        } else {
            document.getElementById('valueModalTitle').textContent = 'Add Value';
            document.getElementById('value_id').value = '';
        }
        
        modal.show();
    }
    
    async saveValue() {
        const form = document.getElementById('valueForm');
        const formData = new FormData(form);
        
        const valueId = document.getElementById('value_id').value;
        formData.append('action', valueId ? 'update' : 'create');
        
        try {
            const response = await fetch(`${this.baseUrl}/api/values.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message, 'success');
                bootstrap.Modal.getInstance(document.getElementById('valueModal')).hide();
                this.loadValues();
            } else {
                this.showAlert(data.message, 'danger');
            }
        } catch (error) {
            console.error('Error saving value:', error);
            this.showAlert('Error saving value: ' + error.message, 'danger');
        }
    }
    
    editValue(id) {
        this.openValueModal(id);
    }
    
    async deleteValue(id) {
        if (!confirm('Are you sure you want to delete this value?')) {
            return;
        }
        
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);
        
        try {
            const response = await fetch(`${this.baseUrl}/api/values.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message, 'success');
                this.loadValues();
            } else {
                this.showAlert(data.message, 'danger');
            }
        } catch (error) {
            console.error('Error deleting value:', error);
            this.showAlert('Error deleting value: ' + error.message, 'danger');
        }
    }
    
    // Team Members Management
    async loadTeamMembers() {
        try {
            const response = await fetch(`${this.baseUrl}/api/team-members.php?action=list`);
            const data = await response.json();
            
            if (data.success) {
                this.teamMembers = data.members || [];
                this.renderTeamTable();
            }
        } catch (error) {
            console.error('Error loading team members:', error);
            this.showAlert('Error loading team members: ' + error.message, 'danger');
        }
    }
    
    renderTeamTable() {
        const tbody = document.getElementById('teamTableBody');
        
        if (this.teamMembers.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="text-center text-muted">No team members found. Click "Add Team Member" to create one.</td>
                </tr>
            `;
            return;
        }
        
        tbody.innerHTML = this.teamMembers.map(member => `
            <tr>
                <td>${member.view_order}</td>
                <td>${this.escapeHtml(member.name)}</td>
                <td>${this.escapeHtml(member.designation)}</td>
                <td>
                    ${member.photo_path ? `<img src="${this.baseUrl}/${member.photo_path}" alt="Photo" style="max-width: 40px; max-height: 40px; border-radius: 50%;">` : '<span class="text-muted">No photo</span>'}
                </td>
                <td>
                    <span class="badge bg-${member.is_active ? 'success' : 'secondary'}">
                        ${member.is_active ? 'Active' : 'Inactive'}
                    </span>
                </td>
                <td>
                    <button class="btn btn-sm btn-outline-primary" onclick="aboutUsManager.editTeamMember(${member.id})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-outline-danger" onclick="aboutUsManager.deleteTeamMember(${member.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `).join('');
    }
    
    openTeamMemberModal(memberId = null) {
        this.currentTeamMemberId = memberId;
        const modal = new bootstrap.Modal(document.getElementById('teamMemberModal'));
        const form = document.getElementById('teamMemberForm');
        form.reset();
        
        if (memberId) {
            document.getElementById('teamMemberModalTitle').textContent = 'Edit Team Member';
            const member = this.teamMembers.find(m => m.id == memberId);
            if (member) {
                document.getElementById('team_member_id').value = member.id;
                document.getElementById('team_member_name').value = member.name;
                document.getElementById('team_member_designation').value = member.designation;
                document.getElementById('team_member_description').value = member.description || '';
                document.getElementById('team_member_photo_path').value = member.photo_path || '';
                document.getElementById('team_member_is_active').checked = member.is_active == 1;
            }
        } else {
            document.getElementById('teamMemberModalTitle').textContent = 'Add Team Member';
            document.getElementById('team_member_id').value = '';
        }
        
        modal.show();
    }
    
    async saveTeamMember() {
        const form = document.getElementById('teamMemberForm');
        const formData = new FormData(form);
        
        const memberId = document.getElementById('team_member_id').value;
        formData.append('action', memberId ? 'update' : 'create');
        
        try {
            const response = await fetch(`${this.baseUrl}/api/team-members.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message, 'success');
                bootstrap.Modal.getInstance(document.getElementById('teamMemberModal')).hide();
                this.loadTeamMembers();
            } else {
                this.showAlert(data.message, 'danger');
            }
        } catch (error) {
            console.error('Error saving team member:', error);
            this.showAlert('Error saving team member: ' + error.message, 'danger');
        }
    }
    
    editTeamMember(id) {
        this.openTeamMemberModal(id);
    }
    
    async deleteTeamMember(id) {
        if (!confirm('Are you sure you want to delete this team member?')) {
            return;
        }
        
        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);
        
        try {
            const response = await fetch(`${this.baseUrl}/api/team-members.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message, 'success');
                this.loadTeamMembers();
            } else {
                this.showAlert(data.message, 'danger');
            }
        } catch (error) {
            console.error('Error deleting team member:', error);
            this.showAlert('Error deleting team member: ' + error.message, 'danger');
        }
    }
    
    // SEO Settings
    async loadSEOSettings() {
        try {
            const response = await fetch(`${this.baseUrl}/api/seo-settings.php?action=get&page_id=about-us`);
            const data = await response.json();
            
            if (data.success && data.seo) {
                const seo = data.seo;
                
                document.getElementById('seo_title').value = seo.seo_title || '';
                document.getElementById('meta_description').value = seo.meta_description || '';
                document.getElementById('meta_robots').value = seo.meta_robots || 'index,follow';
                document.getElementById('canonical_url').value = seo.canonical_url || '';
                
                document.getElementById('og_title').value = seo.og_title || '';
                document.getElementById('og_description').value = seo.og_description || '';
                document.getElementById('og_image').value = seo.og_image || '';
                
                document.getElementById('twitter_card').value = seo.twitter_card || 'summary_large_image';
                document.getElementById('twitter_title').value = seo.twitter_title || '';
                document.getElementById('twitter_description').value = seo.twitter_description || '';
                document.getElementById('twitter_image').value = seo.twitter_image || '';
                
                document.getElementById('json_ld').value = seo.json_ld || '';
                document.getElementById('schema_type').value = seo.schema_type || 'WebPage';
                
                document.getElementById('published_at').value = seo.published_at ? seo.published_at.replace(' ', 'T').substring(0, 16) : '';
                document.getElementById('unpublished_at').value = seo.unpublished_at ? seo.unpublished_at.replace(' ', 'T').substring(0, 16) : '';
                document.getElementById('sitemap_priority').value = seo.sitemap_priority || '0.5';
                document.getElementById('sitemap_changefreq').value = seo.sitemap_changefreq || 'monthly';
                document.getElementById('noindex_on_staging').checked = seo.noindex_on_staging == 1;
                
                // Update character counts
                document.getElementById('seoTitleCount').textContent = (seo.seo_title || '').length;
                document.getElementById('metaDescCount').textContent = (seo.meta_description || '').length;
            }
        } catch (error) {
            console.error('Error loading SEO settings:', error);
            this.showAlert('Error loading SEO settings: ' + error.message, 'danger');
        }
    }
    
    async saveSEO(e) {
        e.preventDefault();
        
        const formData = new FormData(document.getElementById('seoForm'));
        formData.append('action', 'save');
        formData.append('page_identifier', 'about-us');
        
        try {
            const response = await fetch(`${this.baseUrl}/api/seo-settings.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message, 'success');
            } else {
                this.showAlert(data.message, 'danger');
            }
        } catch (error) {
            console.error('Error saving SEO settings:', error);
            this.showAlert('Error saving SEO settings: ' + error.message, 'danger');
        }
    }
    
    // Utility functions
    showAlert(message, type = 'info') {
        const container = document.getElementById('aboutAlertContainer');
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
        return text ? text.replace(/[&<>"']/g, m => map[m]) : '';
    }
}

// Initialize on page load
let aboutUsManager;
document.addEventListener('DOMContentLoaded', () => {
    aboutUsManager = new AboutUsManager();
});
