<?= $this->extend('layouts/admin/skydash_admin_layout') ?>

<?= $this->section('page_title') ?><?= $title ?><?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
<span class="breadcrumb-item active">Vehicle Pass Management</span>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<style>
/* Compact modal styles */
.compact-section-header {
    font-size: 0.875rem;
    font-weight: 600;
    background-color: #f8f9fa;
    padding: 0.25rem 0.5rem;
    border-left: 3px solid #007bff;
}

.compact-info-row {
    font-size: 0.813rem;
}

.compact-info-row strong {
    font-weight: 600;
}

.modal-body.compact-modal-body {
    padding: 0.5rem !important;
}

.compact-document-thumb {
    max-height: 50px;
    cursor: pointer;
    border-radius: 4px;
}
</style>

<div class="content-wrapper">
    <div class="row">
        <div class="col-md-12 grid-margin">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h4 class="card-title mb-0">Vehicle Pass Management <small class="text-muted">(<span id="refresh-counter">30</span>s)</small></h4>
                            <p class="text-muted mt-1">Manage student vehicle pass applications and sticker assignments</p>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="refreshData()" id="refresh-btn">
                                <i class="mdi mdi-refresh"></i> Refresh
                            </button>
                            <div class="btn-group">
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="exportData()">
                                    <i class="mdi mdi-download"></i> Export
                                </button>
                            </div>
                            <div class="auto-refresh-indicator d-flex align-items-center ms-2">
                                <span class="badge bg-success" id="auto-refresh-status">
                                    <i class="mdi mdi-autorenew"></i> Auto-refresh ON
                                </span>
                            </div>
                </div>
            </div>
        </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row">
        <div class="col-xl-3 col-sm-6 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h6 class="mb-1">Total Applications</h6>
                            <h3 class="text-primary mb-0" id="total-applications">0</h3>
                            <p class="text-muted mb-0">All time</p>
                        </div>
                        <div class="icon icon-box-primary">
                            <span class="mdi mdi-car icon-item"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-sm-6 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h6 class="mb-1">Pending Review</h6>
                            <h3 class="text-warning mb-0" id="pending-applications">0</h3>
                            <p class="text-muted mb-0">Awaiting approval</p>
                        </div>
                        <div class="icon icon-box-warning">
                            <span class="mdi mdi-clock-outline icon-item"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-sm-6 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h6 class="mb-1">Approved</h6>
                            <h3 class="text-success mb-0" id="approved-applications">0</h3>
                            <p class="text-muted mb-0">Active passes</p>
                        </div>
                        <div class="icon icon-box-success">
                            <span class="mdi mdi-check-circle icon-item"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-sm-6 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h6 class="mb-1">Stickers Assigned</h6>
                            <h3 class="text-info mb-0" id="stickers-assigned">0</h3>
                            <p class="text-muted mb-0">With sticker numbers</p>
                        </div>
                        <div class="icon icon-box-info">
                            <span class="mdi mdi-sticker icon-item"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Search -->
    <div class="row">
        <div class="col-md-12 grid-margin">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="form-label">Status Filter</label>
                                <select class="form-control" id="status-filter">
                                    <option value="">All Status</option>
                                    <option value="pending">Pending</option>
                                    <option value="approved">Approved</option>
                                    <option value="rejected">Rejected</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="form-label">Date From</label>
                                <input type="date" class="form-control" id="date-from">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="form-label">Date To</label>
                                <input type="date" class="form-control" id="date-to">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="form-label">Search</label>
                                <input type="text" class="form-control" id="search-input" placeholder="Search applications...">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Applications Table -->
    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Vehicle Pass Applications</h4>
                    
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Application #</th>
                                    <th>Student</th>
                                    <th>Vehicle Info</th>
                                    <th>Status</th>
                                    <th>Sticker #</th>
                                    <th>Applied Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="applications-tbody">
                                <tr>
                                    <td colspan="7" class="text-center py-5">
                                        <div class="d-flex flex-column align-items-center">
                                            <div class="spinner-border text-primary mb-3" role="status">
                                                <span class="sr-only">Loading...</span>
                                            </div>
                                            <p class="text-muted font-weight-medium">Loading applications...</p>
                                            <p class="text-muted small">Please wait while we fetch the latest data</p>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <div class="text-muted small">
                            Showing <span id="showing-from">0</span> to <span id="showing-to">0</span> of <span id="total-records">0</span> entries
                        </div>
                        <div id="pagination-controls" class="d-flex gap-1">
                            <!-- Pagination controls will be generated here -->
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Application Details Modal - Compact Design -->
<div class="modal fade" id="applicationDetailsModal" tabindex="-1" role="dialog" aria-labelledby="applicationDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white py-2">
                <h6 class="modal-title mb-0"><i class="mdi mdi-car"></i> Vehicle Pass Application</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body compact-modal-body" style="max-height: 75vh; overflow-y: auto;">
                <div id="application-details-content">
                    <div class="d-flex justify-content-center align-items-center py-4">
                        <div class="text-center">
                            <div class="spinner-border text-primary spinner-border-sm mb-2" role="status">
                                <span class="sr-only">Loading...</span>
                            </div>
                            <p class="text-muted small mb-0">Loading...</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer py-1">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close"></i> Close
                </button>
                <button type="button" class="btn btn-sm btn-info" id="edit-sticker-btn" style="display: none;">
                    <i class="mdi mdi-pencil"></i> Edit Sticker
                </button>
                <button type="button" class="btn btn-sm btn-warning" id="request-consent-btn" style="display: none;" onclick="showConsentReasonModal()">
                    <i class="mdi mdi-account-check"></i> Request Consent
                </button>
                <button type="button" class="btn btn-sm btn-danger" id="cancel-consent-btn" style="display: none;" onclick="cancelConsentRequest()">
                    <i class="mdi mdi-close-circle"></i> Cancel
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Document View Modal - Compact -->
<div class="modal fade" id="documentViewModal" tabindex="-1" role="dialog" aria-labelledby="documentViewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white py-1">
                <h6 class="modal-title mb-0 small">
                    <i class="mdi mdi-file-image"></i> Document
                </h6>
                <button type="button" class="btn-close btn-close-white btn-sm" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-1" style="max-height: 75vh; overflow-y: auto;">
                <img id="documentModalImage" src="" class="img-fluid rounded" alt="Document" style="max-width: 100%; height: auto;">
            </div>
            <div class="modal-footer py-1">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close"></i> Close
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Consent Reason Modal -->
<div class="modal fade" id="consentReasonModal" tabindex="-1" role="dialog" aria-labelledby="consentReasonModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white py-2">
                <h6 class="modal-title" id="consentReasonModalLabel">
                    <i class="mdi mdi-account-check"></i> Request Edit Consent
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-2">
                <input type="hidden" id="consent-application-id" value="">
                <div class="alert alert-info py-2 mb-2 small">
                    <i class="mdi mdi-information"></i> You are requesting permission from the student to edit their vehicle sticker number.
                </div>
                <div class="form-group">
                    <label for="consent-reason-input" class="form-label small">Reason for Edit (Optional)</label>
                    <textarea class="form-control form-control-sm" id="consent-reason-input" rows="3" placeholder="Reason..."></textarea>
                </div>
            </div>
            <div class="modal-footer py-1">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close"></i> Cancel
                </button>
                <button type="button" class="btn btn-sm btn-info" onclick="submitConsentRequest()">
                    <i class="mdi mdi-send"></i> Send
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Assign/Edit Sticker Modal -->
<div class="modal fade" id="assignStickerModal" tabindex="-1" role="dialog" aria-labelledby="assignStickerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning text-white py-2">
                <h6 class="modal-title mb-0" id="assignStickerModalLabel">
                    <i class="mdi mdi-sticker"></i> Assign Sticker Number
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body p-2">
                <div class="alert alert-info py-2 mb-2 small">
                    <strong>App:</strong> <span id="sticker-app-number">-</span> | 
                    <strong>Student:</strong> <span id="sticker-student-name">-</span>
                </div>
                
                <form id="assignStickerForm">
                    <input type="hidden" id="sticker-application-id" value="">
                    <div class="form-group">
                        <label for="sticker-number-input" class="form-label small">
                            <i class="mdi mdi-sticker-text"></i> Sticker Number <span class="text-danger">*</span>
                        </label>
                        <div class="input-group input-group-sm">
                            <input type="text" 
                                   class="form-control" 
                                   id="sticker-number-input" 
                                   placeholder="Enter or click Auto-Generate" 
                                   maxlength="20"
                                   pattern="[A-Z0-9\-]+"
                                   style="text-transform: uppercase;">
                            <button type="button" 
                                    class="btn btn-info btn-sm" 
                                    id="auto-generate-btn" 
                                    onclick="autoGenerateStickerNumber()">
                                <i class="mdi mdi-auto-fix"></i>
                            </button>
                        </div>
                        <small class="form-text text-muted">
                            Auto: STD-Year-####, EMP-Year-####, VST-Year-####
                        </small>
                    </div>
                    
                    <div id="current-sticker-display" style="display: none;" class="alert alert-warning py-1 small">
                        <strong>Current:</strong> <code id="current-sticker-value">-</code>
                    </div>
                </form>
            </div>
            
            <div class="modal-footer py-1">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close"></i> Cancel
                </button>
                <button type="button" class="btn btn-sm btn-warning" onclick="submitStickerAssignment()">
                    <i class="mdi mdi-check"></i> <span id="sticker-submit-text">Assign</span>
                </button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script src="<?= base_url('app/Views/admin/vehicle_passes/index.js') ?>"></script>
<?= $this->endSection() ?>
