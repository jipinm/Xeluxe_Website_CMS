/**
 * Xeluxe Admin CMS - SEO Pages Management JavaScript
 */

class SeoManager {
    constructor() {
        this.baseUrl = '';
        this.pages = [];
        this.currentPageId = null;
        this.init();
    }
    
    init() {
        // Set base URL
        const baseUrlMeta = document.querySelector('meta[name="base-url"]');
        this.baseUrl = baseUrlMeta ? baseUrlMeta.getAttribute('content') : window.location.origin;
        
        this.bindEvents();
        this.loadPages();
    }
    
    bindEvents() {
        // Save button
        document.getElementById('saveSeoPageBtn')?.addEventListener('click', () => this.savePage());
        
        // Character counters
        document.getElementById('meta_title')?.addEventListener('input', (e) => {
            document.getElementById('metaTitleCount').textContent = e.target.value.length;
        });
        
        document.getElementById('meta_description')?.addEventListener('input', (e) => {
            document.getElementById('metaDescCount').textContent = e.target.value.length;
        });
        
        // Modal cleanup
        document.getElementById('seoPageModal')?.addEventListener('hidden.bs.modal', () => {
            document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
            document.body.classList.remove('modal-open');
            document.body.style.overflow = '';
            document.body.style.paddingRight = '';
        });
    }
    
    async loadPages() {
        try {
            const response = await fetch(`${this.baseUrl}/api/seo-pages.php?action=list`);
            const data = await response.json();
            
            if (data.success) {
                this.pages = data.pages || [];
                this.renderPagesTable();
            }
        } catch (error) {
            console.error('Error loading pages:', error);
            this.showAlert('Error loading pages: ' + error.message, 'danger');
        }
    }
    
    renderPagesTable() {
        const tbody = document.getElementById('seoPagesTableBody');
        
        if (this.pages.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5" class="text-center text-muted">No pages found.</td>
                </tr>
            `;
            return;
        }
        
        tbody.innerHTML = this.pages.map(page => {
            const metaTitle = page.meta_title ? this.escapeHtml(page.meta_title) : '<span class="text-muted fst-italic">Not set</span>';
            const metaDesc = page.meta_description 
                ? this.escapeHtml(page.meta_description.substring(0, 100) + (page.meta_description.length > 100 ? '...' : ''))
                : '<span class="text-muted fst-italic">Not set</span>';
            
            const updatedDate = new Date(page.updated_at).toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            });
            
            return `
            <tr>
                <td>
                    <strong>${this.escapeHtml(page.page_name)}</strong>
                    <br>
                    <small class="text-muted">${this.escapeHtml(page.page_identifier)}</small>
                </td>
                <td>${metaTitle}</td>
                <td>${metaDesc}</td>
                <td>${updatedDate}</td>
                <td>
                    <button class="btn btn-sm btn-outline-primary" onclick="seoManager.editPage(${page.id})">
                        <i class="fas fa-edit"></i> Edit SEO
                    </button>
                </td>
            </tr>`;
        }).join('');
    }
    
    async editPage(id) {
        this.currentPageId = id;
        const page = this.pages.find(p => p.id == id);
        
        if (!page) {
            this.showAlert('Page not found', 'danger');
            return;
        }
        
        const modal = new bootstrap.Modal(document.getElementById('seoPageModal'));
        const form = document.getElementById('seoPageForm');
        form.reset();
        
        document.getElementById('seoPageModalTitle').textContent = `Edit SEO - ${page.page_name}`;
        
        // Basic fields
        document.getElementById('page_id').value = page.id;
        document.getElementById('page_identifier').value = page.page_identifier;
        document.getElementById('page_name').value = page.page_name;
        
        // Meta tags
        document.getElementById('meta_title').value = page.meta_title || '';
        document.getElementById('meta_description').value = page.meta_description || '';
        document.getElementById('meta_keywords').value = page.meta_keywords || '';
        document.getElementById('canonical_url').value = page.canonical_url || '';
        document.getElementById('robots_index').checked = page.robots_index == 1;
        document.getElementById('robots_follow').checked = page.robots_follow == 1;
        
        // Update character counts
        document.getElementById('metaTitleCount').textContent = (page.meta_title || '').length;
        document.getElementById('metaDescCount').textContent = (page.meta_description || '').length;
        
        // Open Graph
        document.getElementById('og_title').value = page.og_title || '';
        document.getElementById('og_description').value = page.og_description || '';
        document.getElementById('og_image').value = page.og_image || '';
        document.getElementById('og_type').value = page.og_type || 'website';
        
        // Twitter Card
        document.getElementById('twitter_card').value = page.twitter_card || 'summary_large_image';
        document.getElementById('twitter_title').value = page.twitter_title || '';
        document.getElementById('twitter_description').value = page.twitter_description || '';
        document.getElementById('twitter_image').value = page.twitter_image || '';
        
        // Schema.org
        document.getElementById('schema_type').value = page.schema_type || 'WebPage';
        document.getElementById('schema_data').value = page.schema_data || '';
        
        // Advanced
        document.getElementById('hreflang_tags').value = page.hreflang_tags || '';
        document.getElementById('custom_head_tags').value = page.custom_head_tags || '';
        
        modal.show();
    }
    
    async savePage() {
        const form = document.getElementById('seoPageForm');
        const formData = new FormData(form);
        formData.append('action', 'update');
        
        // Validate JSON fields
        const schemaData = document.getElementById('schema_data').value.trim();
        if (schemaData) {
            try {
                JSON.parse(schemaData);
            } catch (e) {
                this.showAlert('Invalid JSON in Schema Data field', 'danger');
                return;
            }
        }
        
        const hreflangTags = document.getElementById('hreflang_tags').value.trim();
        if (hreflangTags) {
            try {
                JSON.parse(hreflangTags);
            } catch (e) {
                this.showAlert('Invalid JSON in Hreflang Tags field', 'danger');
                return;
            }
        }
        
        try {
            const response = await fetch(`${this.baseUrl}/api/seo-pages.php`, {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert(data.message || 'SEO settings saved successfully', 'success');
                bootstrap.Modal.getInstance(document.getElementById('seoPageModal')).hide();
                this.loadPages();
            } else {
                this.showAlert(data.message || 'Error saving SEO settings', 'danger');
            }
        } catch (error) {
            console.error('Error saving page:', error);
            this.showAlert('Error saving SEO settings: ' + error.message, 'danger');
        }
    }
    
    showAlert(message, type = 'info') {
        const container = document.getElementById('seoAlertContainer');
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
let seoManager;
document.addEventListener('DOMContentLoaded', function() {
    seoManager = new SeoManager();
});
