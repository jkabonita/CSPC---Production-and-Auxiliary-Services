<?php
/**
 * Application Lookup Modal Component
 * Simple modal for quick application number lookups
 */
?>

<!-- Application Lookup Modal -->
<div class="modal fade" id="applicationLookupModal" tabindex="-1" aria-labelledby="applicationLookupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <!-- Modal Header -->
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title d-flex align-items-center" id="applicationLookupModalLabel">
                    <i class="mdi mdi-magnify me-2"></i>
                    Application Lookup
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <!-- Modal Body -->
            <div class="modal-body">
                <!-- Search Form -->
                <div class="row mb-4">
                    <div class="col-12">
                        <form id="applicationLookupForm" class="d-flex gap-2">
                            <div class="flex-grow-1">
                                <label for="application-number-input" class="form-label text-muted small">Enter Vehicle Pass Application Number</label>
                                <input type="text" 
                                       id="application-number-input" 
                                       name="application_number" 
                                       class="form-control form-control-lg" 
                                       placeholder="e.g., VP20250003"
                                       required>
                            </div>
                            <div class="align-self-end">
                                <button type="submit" class="btn btn-success btn-lg">
                                    <i class="mdi mdi-magnify me-1"></i>
                                    Lookup
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Loading State -->
                <div id="lookup-loading" class="text-center py-4" style="display: none;">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="text-muted mt-2">Searching for application...</p>
                </div>

                <!-- Results Container -->
                <div id="lookup-results" style="display: none;">
                    <!-- Application details will be loaded here -->
                </div>

                <!-- Error State -->
                <div id="lookup-error" class="alert alert-danger" role="alert" style="display: none;">
                    <i class="mdi mdi-alert-circle me-2"></i>
                    <span id="error-message">Application not found</span>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close me-1"></i>
                    Close
                </button>
                <button type="button" id="assign-sticker-btn" class="btn btn-primary" style="display: none;" onclick="showAssignStickerModal()">
                    <i class="mdi mdi-sticker-plus-outline me-1"></i>
                    Assign Sticker
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Application Results Template -->
<div id="application-result-template" style="display: none;">
    <div class="row">
        <!-- Application Header -->
        <div class="col-12 mb-3">
            <div class="d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center">
                    <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center me-3" 
                         style="width: 48px; height: 48px;">
                        <i class="mdi mdi-car"></i>
                    </div>
                    <div>
                        <h4 class="mb-1 font-weight-bold" id="app-number-display">#APPLICATION</h4>
                        <p class="text-muted mb-0">Vehicle Pass Application</p>
                    </div>
                </div>
                <div class="text-right">
                    <span id="app-status-badge" class="badge badge-lg px-3 py-2 font-size-12 font-weight-bold">
                        STATUS
                    </span>
                    <div class="mt-2">
                        <small class="text-muted" id="app-created-date">
                            Created: --
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Student Information -->
        <div class="col-md-6 mb-3">
            <div class="card">
                <div class="card-header bg-light">
                    <h6 class="card-title mb-0"><i class="mdi mdi-account me-2"></i>Student Information</h6>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" 
                             style="width: 56px; height: 56px; font-size: 20px; font-weight: bold;" id="student-avatar">
                            S
                        </div>
                        <div>
                            <h6 class="mb-1 font-weight-bold" id="student-name">Student Name</h6>
                            <p class="text-primary mb-0 font-weight-medium" id="student-id">ID: --</p>
                        </div>
                    </div>
                    
                    <div class="row g-2">
                        <div class="col-12" id="student-email-row">
                            <div class="d-flex align-items-center">
                                <i class="mdi mdi-email text-muted me-2"></i>
                                <span class="text-muted small">Email:</span>
                                <span class="ms-2" id="student-email">--</span>
                            </div>
                        </div>
                        <div class="col-12" id="student-phone-row" style="display: none;">
                            <div class="d-flex align-items-center">
                                <i class="mdi mdi-phone text-muted me-2"></i>
                                <span class="text-muted small">Phone:</span>
                                <span class="ms-2" id="student-phone">--</span>
                            </div>
                        </div>
                        <div class="col-12" id="student-department-row" style="display: none;">
                            <div class="d-flex align-items-center">
                                <i class="mdi mdi-school text-muted me-2"></i>
                                <span class="text-muted small">Department:</span>
                                <span class="ms-2" id="student-department">--</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Application Details -->
        <div class="col-md-6 mb-3">
            <div class="card">
                <div class="card-header bg-light">
                    <h6 class="card-title mb-0"><i class="mdi mdi-clipboard-text me-2"></i>Application Details</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted small">Type:</span>
                                <span class="font-weight-medium" id="app-type">Vehicle Pass</span>
                            </div>
                        </div>
                        <div class="col-12" id="sticker-info-row">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted small">Sticker:</span>
                                <span id="sticker-status">
                                    <span class="badge badge-warning">Not Assigned</span>
                                </span>
                            </div>
                        </div>
                        <div class="col-12" id="expires-row" style="display: none;">
                            <div class="d-flex justify-content-between">
                                <span class="text-muted small">Expires:</span>
                                <span class="font-weight-medium" id="app-expires">--</span>
                            </div>
                        </div>
                    </div>

                    <hr class="my-3">

                    <!-- Vehicle Information -->
                    <div id="vehicle-info" style="display: none;">
                        <h6 class="text-muted mb-2">Vehicle Information</h6>
                        <div class="row g-2">
                            <div class="col-12" id="vehicle-make-row" style="display: none;">
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted small">Make:</span>
                                    <span class="font-weight-medium" id="vehicle-make">--</span>
                                </div>
                            </div>
                            <div class="col-12" id="vehicle-model-row" style="display: none;">
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted small">Model:</span>
                                    <span class="font-weight-medium" id="vehicle-model">--</span>
                                </div>
                            </div>
                            <div class="col-12" id="vehicle-year-row" style="display: none;">
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted small">Year:</span>
                                    <span class="font-weight-medium" id="vehicle-year">--</span>
                                </div>
                            </div>
                            <div class="col-12" id="plate-number-row" style="display: none;">
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted small">Plate:</span>
                                    <span class="font-weight-medium" id="plate-number">--</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('applicationLookupForm');
    const input = document.getElementById('application-number-input');
    const loadingDiv = document.getElementById('lookup-loading');
    const resultsDiv = document.getElementById('lookup-results');
    const errorDiv = document.getElementById('lookup-error');
    const assignStickerBtn = document.getElementById('assign-sticker-btn');

    // Handle form submission
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        const applicationNumber = input.value.trim();
        
        if (!applicationNumber) {
            showError('Please enter an application number');
            return;
        }

        lookupApplication(applicationNumber);
    });

    // Focus on input when modal opens
    document.getElementById('applicationLookupModal').addEventListener('shown.bs.modal', function() {
        input.focus();
    });

    // Clear form when modal closes
    document.getElementById('applicationLookupModal').addEventListener('hidden.bs.modal', function() {
        resetForm();
    });

    function lookupApplication(applicationNumber) {
        // Show loading state
        loadingDiv.style.display = 'block';
        resultsDiv.style.display = 'none';
        errorDiv.style.display = 'none';
        assignStickerBtn.style.display = 'none';

        // Make AJAX request
        fetch('/admin/orders/lookup', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                application_number: applicationNumber,
                source: 'application_lookup_modal'
            })
        })
        .then(response => response.json())
        .then(data => {
            loadingDiv.style.display = 'none';
            
            if (data.success) {
                displayApplication(data.data);
                resultsDiv.style.display = 'block';
                assignStickerBtn.style.display = 'inline-block';
            } else {
                showError(data.message || 'Application not found');
            }
        })
        .catch(error => {
            console.error('Lookup error:', error);
            loadingDiv.style.display = 'none';
            showError('Error searching for application. Please try again.');
        });
    }

    function displayApplication(app) {
        // Clone template
        const template = document.getElementById('application-result-template');
        const clone = template.cloneNode(true);
        clone.style.display = 'block';
        clone.id = '';

        // Fill in application data
        clone.querySelector('#app-number-display').textContent = app.application_number || '#APPLICATION';
        clone.querySelector('#app-created-date').textContent = 'Created: ' + (app.formatted_created_at || '--');
        
        // Status badge
        const statusBadge = clone.querySelector('#app-status-badge');
        statusBadge.textContent = (app.status || 'UNKNOWN').toUpperCase();
        statusBadge.className = 'badge badge-lg px-3 py-2 font-size-12 font-weight-bold ' + getStatusBadgeClass(app.status);

        // Student information
        clone.querySelector('#student-name').textContent = app.student_name || 'Unknown Student';
        clone.querySelector('#student-id').textContent = 'ID: ' + (app.student_id_number || '--');
        clone.querySelector('#student-email').textContent = app.student_email || '--';
        
        // Student avatar (first letter of name)
        const avatar = clone.querySelector('#student-avatar');
        if (app.student_name) {
            avatar.textContent = app.student_name.charAt(0).toUpperCase();
        }

        // Optional fields
        if (app.phone) {
            clone.querySelector('#student-phone').textContent = app.phone;
            clone.querySelector('#student-phone-row').style.display = 'block';
        }
        if (app.department) {
            clone.querySelector('#student-department').textContent = app.department;
            clone.querySelector('#student-department-row').style.display = 'block';
        }

        // Application details
        clone.querySelector('#app-type').textContent = app.type || 'Vehicle Pass';
        
        // Sticker status
        const stickerStatus = clone.querySelector('#sticker-status');
        if (app.sticker_assigned && app.sticker_number) {
            stickerStatus.innerHTML = '<span class="badge badge-success">Assigned: ' + app.sticker_number + '</span>';
        } else {
            stickerStatus.innerHTML = '<span class="badge badge-warning">Not Assigned</span>';
        }

        // Expiration date
        if (app.formatted_expires_at) {
            clone.querySelector('#app-expires').textContent = app.formatted_expires_at;
            clone.querySelector('#expires-row').style.display = 'block';
        }

        // Vehicle information
        let hasVehicleInfo = false;
        if (app.vehicle_make) {
            clone.querySelector('#vehicle-make').textContent = app.vehicle_make;
            clone.querySelector('#vehicle-make-row').style.display = 'block';
            hasVehicleInfo = true;
        }
        if (app.vehicle_model) {
            clone.querySelector('#vehicle-model').textContent = app.vehicle_model;
            clone.querySelector('#vehicle-model-row').style.display = 'block';
            hasVehicleInfo = true;
        }
        if (app.vehicle_year) {
            clone.querySelector('#vehicle-year').textContent = app.vehicle_year;
            clone.querySelector('#vehicle-year-row').style.display = 'block';
            hasVehicleInfo = true;
        }
        if (app.plate_number) {
            clone.querySelector('#plate-number').textContent = app.plate_number;
            clone.querySelector('#plate-number-row').style.display = 'block';
            hasVehicleInfo = true;
        }

        if (hasVehicleInfo) {
            clone.querySelector('#vehicle-info').style.display = 'block';
        }

        // Clear and add to results
        resultsDiv.innerHTML = '';
        resultsDiv.appendChild(clone);

        // Store application data for sticker assignment
        window.currentApplication = app;
    }

    function getStatusBadgeClass(status) {
        const classes = {
            'pending': 'badge-warning',
            'under_review': 'badge-info',
            'approved': 'badge-success',
            'rejected': 'badge-danger',
            'cancelled': 'badge-secondary',
            'expired': 'badge-secondary'
        };
        return classes[status] || 'badge-secondary';
    }

    function showError(message) {
        errorDiv.style.display = 'block';
        document.getElementById('error-message').textContent = message;
        resultsDiv.style.display = 'none';
        assignStickerBtn.style.display = 'none';
    }

    function resetForm() {
        form.reset();
        loadingDiv.style.display = 'none';
        resultsDiv.style.display = 'none';
        errorDiv.style.display = 'none';
        assignStickerBtn.style.display = 'none';
        window.currentApplication = null;
    }
});

// Function to open application lookup modal (for external calls)
function openApplicationLookupModal() {
    const modal = new bootstrap.Modal(document.getElementById('applicationLookupModal'));
    modal.show();
}

// Function to show assign sticker modal (placeholder - implement as needed)
function showAssignStickerModal() {
    if (window.currentApplication) {
        console.log('Assign sticker for application:', window.currentApplication);
        // Implement sticker assignment modal here
        alert('Sticker assignment feature will be implemented here');
    }
}
</script>