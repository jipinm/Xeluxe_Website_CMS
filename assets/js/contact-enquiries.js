/**
 * Contact Enquiries Management JavaScript
 */

document.addEventListener('DOMContentLoaded', function() {
    // View Enquiry Details
    document.querySelectorAll('.view-enquiry').forEach(button => {
        button.addEventListener('click', function() {
            const enquiryId = this.getAttribute('data-id');
            viewEnquiryDetails(enquiryId);
        });
    });
    
    // Update Status
    document.querySelectorAll('.update-status').forEach(button => {
        button.addEventListener('click', function() {
            const enquiryId = this.getAttribute('data-id');
            const currentStatus = this.getAttribute('data-status');
            openUpdateStatusModal(enquiryId, currentStatus);
        });
    });
    
    // Delete Enquiry
    document.querySelectorAll('.delete-enquiry').forEach(button => {
        button.addEventListener('click', function() {
            const enquiryId = this.getAttribute('data-id');
            deleteEnquiry(enquiryId);
        });
    });
    
    // Save Status Button
    document.getElementById('saveStatusBtn')?.addEventListener('click', function() {
        updateEnquiryStatus();
    });
});

// View Enquiry Details
function viewEnquiryDetails(enquiryId) {
    fetch(`../api/contact-enquiries.php?action=get&id=${enquiryId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const enq = data.enquiry;
                const content = `
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-muted">Contact Information</h6>
                            <table class="table table-sm">
                                <tr>
                                    <th width="40%">Name:</th>
                                    <td>${enq.name}</td>
                                </tr>
                                <tr>
                                    <th>Email:</th>
                                    <td><a href="mailto:${enq.email}">${enq.email}</a></td>
                                </tr>
                                <tr>
                                    <th>Phone:</th>
                                    <td><a href="tel:${enq.phone}">${enq.phone}</a></td>
                                </tr>
                                <tr>
                                    <th>Company:</th>
                                    <td>${enq.company || '-'}</td>
                                </tr>
                                <tr>
                                    <th>Service:</th>
                                    <td>${enq.service || '-'}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Submission Information</h6>
                            <table class="table table-sm">
                                <tr>
                                    <th width="40%">Status:</th>
                                    <td><span class="badge bg-primary">${enq.status}</span></td>
                                </tr>
                                <tr>
                                    <th>Submitted:</th>
                                    <td>${new Date(enq.created_at).toLocaleString()}</td>
                                </tr>
                                <tr>
                                    <th>Last Updated:</th>
                                    <td>${new Date(enq.updated_at).toLocaleString()}</td>
                                </tr>
                                <tr>
                                    <th>IP Address:</th>
                                    <td>${enq.ip_address || '-'}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    <div class="mt-3">
                        <h6 class="text-muted">Message</h6>
                        <div class="p-3 bg-light rounded">
                            ${enq.message.replace(/\n/g, '<br>')}
                        </div>
                    </div>
                    ${enq.user_agent ? `
                    <div class="mt-3">
                        <h6 class="text-muted">User Agent</h6>
                        <small class="text-muted">${enq.user_agent}</small>
                    </div>
                    ` : ''}
                `;
                
                document.getElementById('enquiryDetailsContent').innerHTML = content;
                const modal = new bootstrap.Modal(document.getElementById('viewEnquiryModal'));
                modal.show();
                
                // Mark as read if status is New
                if (enq.status === 'New') {
                    markAsRead(enquiryId);
                }
            } else {
                showAlert('error', data.message || 'Failed to load enquiry details');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('error', 'An error occurred while loading enquiry details');
        });
}

// Mark as Read
function markAsRead(enquiryId) {
    const formData = new FormData();
    formData.append('action', 'update_status');
    formData.append('id', enquiryId);
    formData.append('status', 'Read');
    
    fetch('../api/contact-enquiries.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update the badge in the table
            const row = document.querySelector(`button[data-id="${enquiryId}"]`).closest('tr');
            const badge = row.querySelector('.badge');
            badge.className = 'badge bg-info';
            badge.textContent = 'Read';
        }
    });
}

// Open Update Status Modal
function openUpdateStatusModal(enquiryId, currentStatus) {
    document.getElementById('statusEnquiryId').value = enquiryId;
    document.getElementById('enquiryStatus').value = currentStatus;
    
    const modal = new bootstrap.Modal(document.getElementById('updateStatusModal'));
    modal.show();
}

// Update Enquiry Status
function updateEnquiryStatus() {
    const enquiryId = document.getElementById('statusEnquiryId').value;
    const status = document.getElementById('enquiryStatus').value;
    
    const formData = new FormData();
    formData.append('action', 'update_status');
    formData.append('id', enquiryId);
    formData.append('status', status);
    
    fetch('../api/contact-enquiries.php', {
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

// Delete Enquiry
function deleteEnquiry(enquiryId) {
    if (!confirm('Are you sure you want to delete this enquiry? This action cannot be undone.')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('id', enquiryId);
    
    fetch('../api/contact-enquiries.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('success', 'Enquiry deleted successfully');
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            showAlert('error', data.message || 'Failed to delete enquiry');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('error', 'An error occurred while deleting enquiry');
    });
}

// Show Alert
function showAlert(type, message) {
    const alertContainer = document.getElementById('enquiriesAlertContainer');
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
