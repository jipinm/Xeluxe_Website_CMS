/**
 * Job Applications Management JavaScript
 */

document.addEventListener('DOMContentLoaded', function() {
    // View Application Details
    document.querySelectorAll('.view-application').forEach(button => {
        button.addEventListener('click', function() {
            const applicationId = this.getAttribute('data-id');
            viewApplicationDetails(applicationId);
        });
    });
    
    // Update Status
    document.querySelectorAll('.update-status').forEach(button => {
        button.addEventListener('click', function() {
            const applicationId = this.getAttribute('data-id');
            const currentStatus = this.getAttribute('data-status');
            openUpdateStatusModal(applicationId, currentStatus);
        });
    });
    
    // Delete Application
    document.querySelectorAll('.delete-application').forEach(button => {
        button.addEventListener('click', function() {
            const applicationId = this.getAttribute('data-id');
            deleteApplication(applicationId);
        });
    });
    
    // Save Status Button
    document.getElementById('saveStatusBtn')?.addEventListener('click', function() {
        updateApplicationStatus();
    });
});

// View Application Details
function viewApplicationDetails(applicationId) {
    fetch(`../api/job-applications.php?action=get&id=${applicationId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const app = data.application;
                const content = `
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-muted">Applicant Information</h6>
                            <table class="table table-sm">
                                <tr>
                                    <th width="40%">Full Name:</th>
                                    <td>${app.full_name}</td>
                                </tr>
                                <tr>
                                    <th>Email:</th>
                                    <td><a href="mailto:${app.email}">${app.email}</a></td>
                                </tr>
                                <tr>
                                    <th>Phone:</th>
                                    <td><a href="tel:${app.phone}">${app.phone}</a></td>
                                </tr>
                                <tr>
                                    <th>Applied Date:</th>
                                    <td>${new Date(app.created_at).toLocaleString()}</td>
                                </tr>
                                <tr>
                                    <th>Status:</th>
                                    <td><span class="badge bg-primary">${app.application_status}</span></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Job Information</h6>
                            <table class="table table-sm">
                                <tr>
                                    <th width="40%">Position:</th>
                                    <td>${app.job_title}</td>
                                </tr>
                                <tr>
                                    <th>Department:</th>
                                    <td>${app.department_name || '-'}</td>
                                </tr>
                                <tr>
                                    <th>Location:</th>
                                    <td>${app.location_name || '-'}</td>
                                </tr>
                                <tr>
                                    <th>Resume:</th>
                                    <td><a href="../${app.resume_file}" target="_blank" class="btn btn-sm btn-success"><i class="fas fa-download me-1"></i>Download</a></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    ${app.cover_letter ? `
                    <div class="mt-3">
                        <h6 class="text-muted">Cover Letter</h6>
                        <div class="p-3 bg-light rounded">
                            ${app.cover_letter.replace(/\n/g, '<br>')}
                        </div>
                    </div>
                    ` : ''}
                    <div class="mt-3">
                        <h6 class="text-muted">Additional Information</h6>
                        <table class="table table-sm">
                            <tr>
                                <th width="20%">IP Address:</th>
                                <td>${app.ip_address || '-'}</td>
                            </tr>
                            <tr>
                                <th>User Agent:</th>
                                <td><small>${app.user_agent || '-'}</small></td>
                            </tr>
                        </table>
                    </div>
                `;
                
                document.getElementById('applicationDetailsContent').innerHTML = content;
                const modal = new bootstrap.Modal(document.getElementById('viewApplicationModal'));
                modal.show();
            } else {
                showAlert('error', data.message || 'Failed to load application details');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('error', 'An error occurred while loading application details');
        });
}

// Open Update Status Modal
function openUpdateStatusModal(applicationId, currentStatus) {
    document.getElementById('statusApplicationId').value = applicationId;
    document.getElementById('applicationStatus').value = currentStatus;
    
    const modal = new bootstrap.Modal(document.getElementById('updateStatusModal'));
    modal.show();
}

// Update Application Status
function updateApplicationStatus() {
    const applicationId = document.getElementById('statusApplicationId').value;
    const status = document.getElementById('applicationStatus').value;
    
    const formData = new FormData();
    formData.append('action', 'update_status');
    formData.append('id', applicationId);
    formData.append('status', status);
    
    fetch('../api/job-applications.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('success', 'Status updated successfully');
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            showAlert('error', data.message || 'Failed to update status');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('error', 'An error occurred while updating status');
    });
}

// Delete Application
function deleteApplication(applicationId) {
    if (!confirm('Are you sure you want to delete this application? This action cannot be undone.')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('id', applicationId);
    
    fetch('../api/job-applications.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('success', 'Application deleted successfully');
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            showAlert('error', data.message || 'Failed to delete application');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('error', 'An error occurred while deleting application');
    });
}

// Show Alert
function showAlert(type, message) {
    const alertContainer = document.getElementById('applicationsAlertContainer');
    const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
    
    const alertHTML = `
        <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    alertContainer.innerHTML = alertHTML;
    
    // Auto dismiss after 5 seconds
    setTimeout(() => {
        const alert = alertContainer.querySelector('.alert');
        if (alert) {
            alert.classList.remove('show');
            setTimeout(() => alert.remove(), 150);
        }
    }, 5000);
}
