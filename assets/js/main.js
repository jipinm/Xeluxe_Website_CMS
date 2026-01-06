/**
 * Xeluxe Admin CMS - Main JavaScript
 */

// Global variables
const XeluxeCMS = {
    baseUrl: '',
    
    // Initialize application
    init: function() {
        this.setBaseUrl();
        this.bindEvents();
        this.initComponents();
    },
    
    // Set base URL from meta tag or current location
    setBaseUrl: function() {
        const baseUrlMeta = document.querySelector('meta[name="base-url"]');
        this.baseUrl = baseUrlMeta ? baseUrlMeta.getAttribute('content') : window.location.origin;
    },
    
    // Bind global events
    bindEvents: function() {
        // Login form
        const loginForm = document.getElementById('loginForm');
        if (loginForm) {
            loginForm.addEventListener('submit', this.handleLogin.bind(this));
        }
        
        // Logout links
        const logoutLinks = document.querySelectorAll('.logout-link');
        logoutLinks.forEach(link => {
            link.addEventListener('click', this.handleLogout.bind(this));
        });
        
        // Sidebar toggle for mobile
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebar = document.querySelector('.sidebar');
        if (sidebarToggle && sidebar) {
            sidebarToggle.addEventListener('click', () => {
                sidebar.classList.toggle('show');
            });
        }
    },
    
    // Initialize components
    initComponents: function() {
        // Initialize tooltips
        if (typeof bootstrap !== 'undefined') {
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        }
        
        // Auto-hide alerts after 5 seconds
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            }, 5000);
        });
    },
    
    // Handle login form submission
    handleLogin: function(e) {
        e.preventDefault();
        
        const form = e.target;
        const formData = new FormData(form);
        const submitBtn = form.querySelector('.btn-login');
        const originalText = submitBtn.innerHTML;
        
        // Show loading state
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Signing In...';
        submitBtn.disabled = true;
        


        
        // Submit form to AJAX endpoint
        fetch(this.baseUrl + '/ajax_login.php', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => {
            // Check if response is ok
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            // Check if response is JSON
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                // If not JSON, it might be a redirect or HTML error
                return response.text().then(text => {
                    console.error('Non-JSON response:', text);
                    throw new Error('Server returned non-JSON response');
                });
            }
            
            return response.json();
        })
        .then(data => {
            if (data.success) {
                this.showAlert('Login successful! Redirecting...', 'success');
                setTimeout(() => {
                    window.location.href = data.redirect || this.baseUrl + '/dashboard.php';
                }, 1000);
            } else {
                this.showAlert(data.message || 'Login failed. Please try again.', 'danger');
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        })
        .catch(error => {
            console.error('Login error:', error);

            
            // More specific error messages  
            let errorMessage = 'An error occurred during login. Please try again.';
            if (error.message.includes('JSON')) {
                errorMessage = 'Server response error. Please refresh and try again.';
            } else if (error.message.includes('HTTP')) {
                errorMessage = 'Server error. Please contact administrator.';
            } else if (error.message.includes('Failed to fetch')) {
                errorMessage = 'Network error. Please check your connection.';
            }
            
            this.showAlert(errorMessage, 'danger');
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        });
    },
    
    // Handle logout
    handleLogout: function(e) {
        e.preventDefault();
        
        if (confirm('Are you sure you want to logout?')) {
            window.location.href = this.baseUrl + '/logout.php';
        }
    },
    
    // Show alert message
    showAlert: function(message, type = 'info') {
        const alertContainer = document.querySelector('.alert-container') || document.body;
        
        const alert = document.createElement('div');
        alert.className = `alert alert-${type}`;
        alert.innerHTML = `
            <i class="fas fa-${this.getAlertIcon(type)}"></i>
            ${message}
        `;
        
        // Insert at the beginning of container
        alertContainer.insertBefore(alert, alertContainer.firstChild);
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    },
    
    // Get alert icon based on type
    getAlertIcon: function(type) {
        const icons = {
            success: 'check-circle',
            danger: 'exclamation-triangle',
            warning: 'exclamation-circle',
            info: 'info-circle'
        };
        return icons[type] || 'info-circle';
    },
    
    // Show loading overlay
    showLoading: function() {
        let loading = document.querySelector('.loading');
        if (!loading) {
            loading = document.createElement('div');
            loading.className = 'loading';
            loading.innerHTML = `
                <div class="loading-content">
                    <div class="loading-spinner"></div>
                    <p>Loading...</p>
                </div>
            `;
            document.body.appendChild(loading);
        }
        loading.style.display = 'block';
    },
    
    // Hide loading overlay
    hideLoading: function() {
        const loading = document.querySelector('.loading');
        if (loading) {
            loading.style.display = 'none';
        }
    },
    
    // AJAX helper function
    ajax: function(url, options = {}) {
        const defaults = {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        };
        
        const config = Object.assign(defaults, options);
        
        return fetch(url, config)
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            });
    },
    
    // Utility functions
    utils: {
        // Format date
        formatDate: function(date, format = 'Y-m-d H:i:s') {
            const d = new Date(date);
            const formats = {
                'Y': d.getFullYear(),
                'm': String(d.getMonth() + 1).padStart(2, '0'),
                'd': String(d.getDate()).padStart(2, '0'),
                'H': String(d.getHours()).padStart(2, '0'),
                'i': String(d.getMinutes()).padStart(2, '0'),
                's': String(d.getSeconds()).padStart(2, '0')
            };
            
            return format.replace(/[YmdHis]/g, match => formats[match]);
        },
        
        // Format file size
        formatFileSize: function(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        },
        
        // Debounce function
        debounce: function(func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        }
    }
};

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    XeluxeCMS.init();
});

// Global error handler
window.addEventListener('error', function(e) {
    console.error('JavaScript error:', e.error);
    // In production, you might want to send errors to a logging service
});

// Export for use in other scripts
window.XeluxeCMS = XeluxeCMS;