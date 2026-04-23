<?= $this->extend('layouts/admin/skydash_admin_layout') ?>

<?= $this->section('page_title') ?><?= $title ?><?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
<span class="breadcrumb-item active">Vehicle Pass Management</span>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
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
                            <button type="button" class="btn btn-outline-dark btn-sm" onclick="showFullPolicyModal()" title="View Parking Policy">
                                <i class="mdi mdi-file-document"></i> Policy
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
                        <div class="col-md-2">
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
                        <div class="col-md-2">
                            <div class="form-group">
                                <label class="form-label">Sticker Status</label>
                                <select class="form-control" id="sticker-filter">
                                    <option value="">All Stickers</option>
                                    <option value="assigned">With Sticker</option>
                                    <option value="unassigned">No Sticker</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label class="form-label">Date From</label>
                                <input type="date" class="form-control" id="date-from">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label class="form-label">Date To</label>
                                <input type="date" class="form-control" id="date-to">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="form-label">Search</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="search-input" placeholder="Search by name, app#, sticker#, plate...">
                                    <button class="btn btn-outline-secondary" type="button" onclick="clearFilters()" title="Clear all filters">
                                        <i class="mdi mdi-filter-remove"></i>
                                    </button>
                                </div>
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

<!-- Application Details Modal - Enhanced Comprehensive Design -->
<div class="modal fade" id="applicationDetailsModal" tabindex="-1" role="dialog" aria-labelledby="applicationDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-bottom: none;">
                <div class="d-flex align-items-center">
                    <div class="bg-white bg-opacity-20 rounded-circle p-3 me-3">
                        <i class="mdi mdi-qrcode-scan text-white" style="font-size: 32px;"></i>
                    </div>
                    <div>
                        <h4 class="modal-title mb-1 text-white" id="applicationDetailsModalLabel">
                            <i class="mdi mdi-car"></i> Vehicle Pass Details
                        </h4>
                        <p class="mb-0 text-white-50 small">Complete application and verification information</p>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body p-0" style="max-height: 80vh; overflow-y: auto;">
                <div id="application-details-content">
                    <div class="d-flex justify-content-center align-items-center py-5">
                        <div class="text-center">
                            <div class="spinner-border text-primary mb-3" role="status" style="width: 3rem; height: 3rem;">
                                <span class="sr-only">Loading...</span>
                            </div>
                            <p class="text-muted font-weight-medium">Loading application details...</p>
                            <p class="text-muted small">Please wait...</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer" style="background-color: #f8f9fa; border-top: 2px solid #e9ecef;">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="cleanupModalBackdrop()">
                    <i class="mdi mdi-close"></i> Close
                </button>
                <button type="button" class="btn btn-info" id="edit-sticker-btn" style="display: none;">
                    <i class="mdi mdi-pencil"></i> Edit Sticker
                </button>
                <button type="button" class="btn btn-warning" id="request-consent-btn" style="display: none;" onclick="showConsentReasonModal()">
                    <i class="mdi mdi-account-check"></i> Request Consent
                </button>
                <button type="button" class="btn btn-danger" id="cancel-consent-btn" style="display: none;" onclick="cancelConsentRequest()">
                    <i class="mdi mdi-close-circle"></i> Cancel Request
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Document View Modal - Compact -->
<div class="modal fade" id="documentViewModal" tabindex="-1" role="dialog" aria-labelledby="documentViewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white py-2">
                <h6 class="modal-title mb-0">
                    <i class="mdi mdi-file-image"></i> Document
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-2" style="max-height: 75vh; overflow-y: auto;">
                <img id="documentModalImage" src="" class="img-fluid rounded" alt="Document" style="max-width: 100%; height: auto;">
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close"></i> Close
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Edit sticker consent functionality moved to Sticker Numbers Management page -->

<!-- Consent Reason Modal -->
<div class="modal fade" id="consentReasonModal" tabindex="-1" role="dialog" aria-labelledby="consentReasonModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="consentReasonModalLabel">
                    <i class="mdi mdi-account-check"></i> Request Edit Consent
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="consent-application-id" value="">
                <div class="alert alert-info">
                    <i class="mdi mdi-information"></i> You are requesting permission from the student to edit their vehicle sticker number.
                </div>
                <div class="form-group">
                    <label for="consent-reason-input" class="form-label">Reason for Edit (Optional)</label>
                    <textarea class="form-control" id="consent-reason-input" rows="4" placeholder="Please explain why you need to edit the sticker number (optional)..."></textarea>
                    <small class="form-text text-muted">This message will be sent to the student along with your request.</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close"></i> Cancel
                </button>
                <button type="button" class="btn btn-info" onclick="submitConsentRequest()">
                    <i class="mdi mdi-send"></i> Send Request
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Assign/Edit Sticker Modal - Pre-Assigned Sticker Selection -->
<div class="modal fade" id="assignStickerModal" tabindex="-1" role="dialog" aria-labelledby="assignStickerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark py-2">
                <h6 class="modal-title mb-0" id="assignStickerModalLabel">
                    <i class="mdi mdi-sticker"></i> Assign Sticker Number
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body py-3">
                <!-- Compact Application Info -->
                <div class="bg-light rounded p-2 mb-3" style="font-size: 0.85rem;">
                    <div class="row g-1">
                        <div class="col-6">
                            <small class="text-muted">Application:</small>
                            <div class="fw-bold" id="sticker-app-number">-</div>
                        </div>
                        <div class="col-6">
                            <small class="text-muted">Student:</small>
                            <div class="fw-bold text-truncate" id="sticker-student-name" title="">-</div>
                        </div>
                    </div>
                    <div id="sticker-applicant-type-container" class="mt-1 pt-1 border-top">
                        <small class="text-muted">Applicant Type:</small>
                        <span id="sticker-applicant-type" class="badge ms-1">-</span>
                    </div>
                    <div id="sticker-vehicle-type-container" class="mt-1 pt-1 border-top" style="display: none;">
                        <small class="text-muted">Vehicle:</small>
                        <span id="sticker-vehicle-type" class="badge bg-secondary ms-1">-</span>
                    </div>
                </div>
                
                <!-- Pre-Assigned Sticker Selection -->
                <form id="assignStickerForm">
                    <input type="hidden" id="sticker-application-id" value="">
                    <input type="hidden" id="sticker-applicant-type-value" value="">
                    <div class="mb-2">
                        <label class="form-label small mb-2">
                            <i class="mdi mdi-sticker-text"></i> Select Pre-Assigned Sticker <span class="text-danger">*</span>
                        </label>
                        
                        <!-- Loading State -->
                        <div id="sticker-loading" class="text-center py-4" style="display: none;">
                            <div class="spinner-border spinner-border-sm text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <small class="d-block text-muted mt-2">Loading available stickers...</small>
                        </div>
                        
                        <!-- Sticker Grid Selection -->
                        <div id="sticker-grid-container">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <small class="text-muted">
                                    <i class="mdi mdi-information-outline"></i> 
                                    <span id="available-count">0</span> stickers available
                                </small>
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-outline-secondary btn-sm" id="prev-page-btn" onclick="changeStickerPage(-1)" disabled>
                                        <i class="mdi mdi-chevron-left"></i>
                                    </button>
                                    <span class="btn btn-outline-secondary btn-sm disabled" id="page-indicator">1/1</span>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" id="next-page-btn" onclick="changeStickerPage(1)" disabled>
                                        <i class="mdi mdi-chevron-right"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <!-- 4x4 Grid of Sticker Radio Buttons -->
                            <div id="sticker-grid" class="row g-2">
                                <!-- Stickers will be populated here dynamically -->
                            </div>
                        </div>
                        
                        <!-- No Stickers Available Warning -->
                        <div id="no-stickers-warning" class="alert alert-warning py-2 mt-2" style="display: none;">
                            <i class="mdi mdi-alert"></i> 
                            <strong>No stickers available!</strong>
                            <p class="mb-0 small">Please add more stickers to the inventory from the <a href="<?= base_url('admin/sticker-numbers') ?>" target="_blank">Sticker Numbers Management</a> page.</p>
                        </div>
                    </div>
                    
                    <!-- Selected Sticker Display -->
                    <div id="selected-sticker-display" class="alert alert-success py-2 mb-2" style="display: none;">
                        <i class="mdi mdi-check-circle"></i> Selected: <strong id="selected-sticker-number">-</strong>
                    </div>
                    
                    <!-- Current Sticker (edit mode) -->
                    <div id="current-sticker-display" class="small" style="display: none;">
                        <span class="text-muted">Current:</span> <code id="current-sticker-value" class="text-warning">-</code>
                        <br><small class="text-danger"><i class="mdi mdi-alert"></i> Editing sticker requires student consent</small>
                    </div>
                </form>
            </div>
            
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close"></i> Cancel
                </button>
                <button type="button" class="btn btn-sm btn-warning" id="assign-sticker-btn" onclick="submitPreAssignedSticker()" disabled>
                    <i class="mdi mdi-check"></i> <span id="sticker-submit-text">Assign Sticker</span>
                </button>
            </div>
        </div>
    </div>
</div>

<style>
/* Sticker Grid Radio Button Styling */
.sticker-radio-box {
    position: relative;
    cursor: pointer;
    transition: all 0.2s ease;
}

.sticker-radio-box input[type="radio"] {
    position: absolute;
    opacity: 0;
    width: 0;
    height: 0;
}

.sticker-radio-box .sticker-label {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 10px 8px;
    border: 2px solid #dee2e6;
    border-radius: 8px;
    background: #fff;
    transition: all 0.2s ease;
    min-height: 70px;
}

.sticker-radio-box .sticker-label:hover {
    border-color: #ffc107;
    background: #fffbeb;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.sticker-radio-box input[type="radio"]:checked + .sticker-label {
    border-color: #28a745;
    background: #d4edda;
    box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.25);
}

.sticker-radio-box input[type="radio"]:checked + .sticker-label .sticker-number {
    color: #155724;
    font-weight: 700;
}

.sticker-radio-box .sticker-number {
    font-size: 0.9rem;
    font-weight: 600;
    color: #495057;
    font-family: 'Courier New', monospace;
}

.sticker-radio-box .sticker-icon {
    font-size: 1.2rem;
    color: #6c757d;
    margin-bottom: 4px;
}

.sticker-radio-box input[type="radio"]:checked + .sticker-label .sticker-icon {
    color: #28a745;
}

/* Animation for selection */
@keyframes stickerPulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.05); }
    100% { transform: scale(1); }
}

.sticker-radio-box input[type="radio"]:checked + .sticker-label {
    animation: stickerPulse 0.3s ease;
}
</style>

<!-- Full Parking Policy Modal -->
<div class="modal fade" id="fullPolicyModal" tabindex="-1" role="dialog" aria-labelledby="fullPolicyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2">
                <h6 class="modal-title mb-0" id="fullPolicyModalLabel">
                    <i class="mdi mdi-file-document-outline"></i> CSPC Vehicle Parking Policy & Guidelines
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" style="font-size: 0.85rem; max-height: 70vh; overflow-y: auto;">
                <!-- Policy Header -->
                <div class="text-center mb-4 pb-3 border-bottom">
                    <h5 class="fw-bold text-primary mb-1">INTERNAL POLICY AND GUIDELINES</h5>
                    <h6 class="text-muted">For the Use of Parking Spaces and Vehicle Stickers within the College Premises</h6>
                </div>
                
                <!-- Rationale -->
                <div class="mb-4">
                    <h6 class="fw-bold text-dark border-bottom pb-1"><i class="mdi mdi-information"></i> RATIONALE</h6>
                    <p class="small text-muted mb-0">
                        Relative to Rule VII, Section 701 (Item 4.6 of Table VII-6.4) from the 2004 Revised IRR of P.D. No. 1096, 
                        otherwise known as the National Building Code of the Philippines, 2005 Revised Edition, on the Minimum Required 
                        Parking Slot, Parking Area, and Loading Space Requirements with regards to Public Colleges and Universities. 
                        The General Services Unit (GSU) is responsible for the security and safety of college personnel, students, visitors, 
                        and guests, as well as the college properties, and regulating the entry and exit of vehicles within the campus.
                    </p>
                </div>
                
                <!-- Section 1: Purpose -->
                <div class="mb-3">
                    <h6 class="fw-bold text-primary"><span class="badge bg-primary me-1">§1</span> PURPOSE</h6>
                    <p class="small mb-0">To set a clear-cut policy regarding parking privileges for CSPC Employees, Students, Visitors, and Guests in the CSPC-designated parking areas/spaces.</p>
                </div>
                
                <!-- Section 2: Coverage -->
                <div class="mb-3">
                    <h6 class="fw-bold text-primary"><span class="badge bg-primary me-1">§2</span> COVERAGE</h6>
                    <ul class="small mb-0 ps-4">
                        <li>This parking privilege shall be <strong>exclusive to CSPC employees, students, visitors, and guests</strong></li>
                        <li>CSPC employees and students <strong>must register their vehicles</strong> to secure a parking sticker</li>
                        <li>Any vehicle without a CSPC parking sticker shall be directed to the <strong>Visitor's parking area</strong></li>
                        <li>A vehicle can be registered at any time of the year</li>
                        <li>Guests and visitors will be required to leave a valid ID at the Guard Station in exchange for a Visitor's ID/pass</li>
                    </ul>
                </div>
                
                <!-- Section 3: Requirements -->
                <div class="mb-3">
                    <h6 class="fw-bold text-primary"><span class="badge bg-primary me-1">§3</span> REQUIREMENTS FOR SECURING VEHICLE PARKING STICKER</h6>
                    <div class="bg-light rounded p-2 small">
                        <strong>Required Documents:</strong>
                        <ol class="mb-0 ps-4">
                            <li>Photocopy of LTO Registration and OR of the vehicle</li>
                            <li>Photocopy of valid Driver's License of Employee/Student</li>
                            <li>Photocopy of School ID or any government-issued IDs</li>
                            <li>Photocopy of the OAR of the Parking Sticker</li>
                        </ol>
                        <p class="mb-0 mt-2 text-muted"><i class="mdi mdi-information"></i> Vehicle Sticker Form available at Guard Station, GSU and PAXSO; must be submitted to PAXSO for evaluation, validation, approval, and payment.</p>
                    </div>
                </div>
                
                <!-- Section 4: Issuance -->
                <div class="mb-3">
                    <h6 class="fw-bold text-primary"><span class="badge bg-primary me-1">§4</span> ISSUANCE OF VEHICLE PARKING STICKER</h6>
                    <ul class="small mb-0 ps-4">
                        <li>Upon submission and validation, PAXSO shall immediately issue a Vehicle Parking Sticker</li>
                        <li>Stickers are <strong>specific to the CSPC employee/student and their registered vehicles</strong></li>
                        <li><strong class="text-danger">Vehicle parking stickers cannot be transferred or duplicated</strong></li>
                        <li>Additional stickers may be issued up to a <strong>maximum of 3 vehicles only</strong></li>
                        <li>Each employee/student is allowed to park only <strong>ONE vehicle</strong> in CSPC parking slots at any given time</li>
                    </ul>
                </div>
                
                <!-- Section 5: Sticker Display -->
                <div class="mb-3">
                    <h6 class="fw-bold text-primary"><span class="badge bg-primary me-1">§5</span> VEHICLE STICKER DISPLAY</h6>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <div class="bg-info bg-opacity-10 rounded p-2 h-100">
                                <strong><i class="mdi mdi-motorbike"></i> Motorcycles:</strong>
                                <p class="small mb-0">Sticker must be <strong>visible in front</strong> of the motorcycle</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="bg-warning bg-opacity-10 rounded p-2 h-100">
                                <strong><i class="mdi mdi-car"></i> Automobiles:</strong>
                                <p class="small mb-0">Sticker must be placed on the <strong>windshield, lower left-hand side (driver side)</strong></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Section 6: Validity -->
                <div class="mb-3">
                    <h6 class="fw-bold text-primary"><span class="badge bg-primary me-1">§6</span> VALIDITY OF VEHICLE PARKING STICKER</h6>
                    <div class="alert alert-success py-2 small mb-0">
                        <i class="mdi mdi-calendar-check"></i> Vehicle parking stickers are valid for <strong>TWO (2) YEARS</strong>. 
                        Stickers may be renewed as early as one month before their expiration date.
                    </div>
                </div>
                
                <!-- Section 7: Damaged/Lost -->
                <div class="mb-3">
                    <h6 class="fw-bold text-primary"><span class="badge bg-primary me-1">§7</span> DAMAGED OR LOST STICKERS</h6>
                    <ul class="small mb-0 ps-4">
                        <li>If a sticker is damaged or lost, report to the GSU Office <strong>immediately</strong></li>
                        <li>Required document: <strong>Notarized Affidavit of Loss</strong></li>
                        <li>Vehicle will temporarily be directed to Visitor's Parking Area until new sticker is issued</li>
                    </ul>
                </div>
                
                <!-- Section 8: Color Classification -->
                <div class="mb-3">
                    <h6 class="fw-bold text-primary"><span class="badge bg-primary me-1">§8</span> PARKING SPACES AND STICKER COLOR CLASSIFICATIONS</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0 small">
                            <thead class="table-dark">
                                <tr>
                                    <th style="width: 25%;">Color</th>
                                    <th>Classification</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><span class="badge text-dark" style="background: #fff; border: 2px solid #000;"><i class="mdi mdi-checkbox-blank"></i> WHITE</span></td>
                                    <td>Reserved - College Officials (President, Vice-Presidents, CSO, SBO, Campus Directors, Unit Heads) and CSPC service vehicles</td>
                                </tr>
                                <tr>
                                    <td><span class="badge" style="background: #ffc107; color: #000;"><i class="mdi mdi-checkbox-blank"></i> YELLOW</span></td>
                                    <td>CSPC Employees</td>
                                </tr>
                                <tr>
                                    <td><span class="badge" style="background: #0d6efd;"><i class="mdi mdi-checkbox-blank"></i> BLUE</span></td>
                                    <td>Students</td>
                                </tr>
                                <tr>
                                    <td><span class="badge" style="background: #6f42c1;"><i class="mdi mdi-checkbox-blank"></i> VIOLET</span></td>
                                    <td>Commuter/Outsiders - Visitors, Guests, Service Providers, CSPC faculty and other outsiders</td>
                                </tr>
                                <tr>
                                    <td><span class="badge" style="background: #198754;"><i class="mdi mdi-checkbox-blank"></i> GREEN</span></td>
                                    <td>PWD/Senior Citizens</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Section 9: General Information -->
                <div class="mb-3">
                    <h6 class="fw-bold text-primary"><span class="badge bg-primary me-1">§9</span> GENERAL INFORMATION</h6>
                    <ul class="small mb-0 ps-4">
                        <li>CSPC-designated parking areas are on a <strong>"first come, first served"</strong> basis</li>
                        <li>Having a parking sticker <strong>does not guarantee</strong> a parking space</li>
                        <li>Parking is authorized <strong>only in designated parking areas</strong></li>
                        <li>Owners of vehicles parked in non-designated spaces shall be at their own risk</li>
                        <li>Vehicles must be <strong>properly parked</strong> at designated parking spaces</li>
                        <li><strong class="text-danger">Overnight parking is prohibited</strong> unless approved by GSU</li>
                        <li>Speed restriction: <strong>15 kph</strong> within compound</li>
                        <li>Give right-of-way to pedestrians</li>
                        <li>No blowing of horns</li>
                        <li>No maintenance or repair jobs while parked, except in emergencies</li>
                        <li><strong>Strictly no idling</strong> while parked on premises</li>
                    </ul>
                </div>
                
                <!-- Section 10: Stalled Vehicles -->
                <div class="mb-3">
                    <h6 class="fw-bold text-primary"><span class="badge bg-primary me-1">§10</span> STALLED VEHICLES</h6>
                    <ul class="small mb-0 ps-4">
                        <li>Stalled vehicle owners must notify GSU through the Security Station immediately</li>
                        <li>A grace period of up to <strong>12 hours</strong> may be allowed. No extensions granted.</li>
                        <li>A lost/broken vehicle key is considered a stalled vehicle</li>
                        <li>If unable within specified time, must contact a towing company at their own expense within 3 hours</li>
                    </ul>
                </div>
                
                <!-- Section 11: Violations -->
                <div class="mb-3">
                    <h6 class="fw-bold text-danger"><span class="badge bg-danger me-1">§11</span> PARKING AND TRAFFIC RULE VIOLATIONS</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-2 small">
                            <thead class="table-danger">
                                <tr>
                                    <th>Offense</th>
                                    <th>Penalty</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><span class="badge bg-warning text-dark">1st Offense</span></td>
                                    <td>Issuance of a "Warning Ticket" by Security Guards</td>
                                </tr>
                                <tr>
                                    <td><span class="badge" style="background: #fd7e14;">2nd Offense</span></td>
                                    <td>Suspension of Parking Permit for <strong>Six (6) Months</strong> by endorsement of Security Guards to GSU</td>
                                </tr>
                                <tr>
                                    <td><span class="badge bg-danger">3rd Offense</span></td>
                                    <td><strong>Revocation of Parking Privileges</strong> by endorsement of GSU to VPAF</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="bg-light rounded p-2 small">
                        <strong>List of Traffic Violations:</strong>
                        <ol class="mb-0 ps-4">
                            <li><strong>Wrong Parking</strong> - Vehicles not parked at designated parking area</li>
                            <li><strong>Over Speeding</strong> - Violating the 15 kph speed limit within campus</li>
                            <li><strong>Use of Motorcycle Mufflers</strong> - Strictly prohibited inside college premises</li>
                            <li><strong>Etc.</strong> - Non-compliance to Security Personnel instructions</li>
                        </ol>
                    </div>
                </div>
                
                <!-- Sections 12-15 -->
                <div class="mb-3">
                    <h6 class="fw-bold text-primary"><span class="badge bg-primary me-1">§12</span> GENERAL PROVISION (SECURITY MEASURES)</h6>
                    <p class="small mb-0">All CSPC employees, students, visitors, and guests are hereby encouraged to extend full support and compliance with this Policy.</p>
                </div>
                
                <div class="mb-3">
                    <h6 class="fw-bold text-primary"><span class="badge bg-primary me-1">§13</span> SEPARABILITY CLAUSE</h6>
                    <p class="small mb-0">In case any provision in this Internal Policy and Guidelines shall be invalid, illegal or unenforceable, the validity, legality, and enforceability of the remaining provisions shall not in any way be affected or impaired thereby.</p>
                </div>
                
                <div class="mb-3">
                    <h6 class="fw-bold text-primary"><span class="badge bg-primary me-1">§14</span> REPEALING CLAUSE</h6>
                    <p class="small mb-0">All guidelines, sections, and sub-sections thereof inconsistent with the provisions of this Policy are hereby repealed or modified accordingly.</p>
                </div>
                
                <div class="mb-0">
                    <h6 class="fw-bold text-primary"><span class="badge bg-primary me-1">§15</span> EFFECTIVITY</h6>
                    <p class="small mb-0">To provide ample time for orientation and dissemination, this Policy shall take effect 15 days after the date of approval of the SUC President III, as duly recommended by the Administrative Council.</p>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close"></i> Close
                </button>
                <button type="button" class="btn btn-sm btn-primary" onclick="printPolicy()">
                    <i class="mdi mdi-printer"></i> Print
                </button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script>
// Define base URL for use in JavaScript
const BASE_URL = '<?= base_url() ?>';

// Auto-refresh functionality
let autoRefreshInterval;
let countdownInterval;
let isAutoRefreshEnabled = true;
let refreshCountdown = 30;

// Update countdown display
function updateCountdown() {
    const counterElement = document.getElementById('refresh-counter');
    if (counterElement && isAutoRefreshEnabled) {
        counterElement.textContent = refreshCountdown;
        
        if (refreshCountdown <= 0) {
            refreshCountdown = 30;
            // Only refresh if no modals are open
            const openModals = document.querySelectorAll('.modal.show');
            if (openModals.length === 0) {
                loadApplications();
                console.log('🔄 [AUTO-REFRESH] Applications data refreshed');
            }
        } else {
            refreshCountdown--;
        }
    }
}

// Start auto-refresh
function startAutoRefresh() {
    if (autoRefreshInterval) {
        clearInterval(autoRefreshInterval);
    }
    if (countdownInterval) {
        clearInterval(countdownInterval);
    }
    
    refreshCountdown = 30;
    
    // Update countdown every second
    countdownInterval = setInterval(updateCountdown, 1000);
    
    console.log('✅ [AUTO-REFRESH] Started - refreshing every 30 seconds');
}

// Stop auto-refresh
function stopAutoRefresh() {
    if (autoRefreshInterval) {
        clearInterval(autoRefreshInterval);
        autoRefreshInterval = null;
    }
    if (countdownInterval) {
        clearInterval(countdownInterval);
        countdownInterval = null;
    }
    
    // Reset counter display
    const counterElement = document.getElementById('refresh-counter');
    if (counterElement) {
        counterElement.textContent = '--';
    }
    
    console.log('⏹️ [AUTO-REFRESH] Stopped');
}

// Toggle auto-refresh
function toggleAutoRefresh() {
    isAutoRefreshEnabled = !isAutoRefreshEnabled;
    const refreshBtn = document.getElementById('refresh-btn');
    const statusIndicator = document.getElementById('auto-refresh-status');
    
    if (isAutoRefreshEnabled) {
        startAutoRefresh();
        if (refreshBtn) {
            refreshBtn.innerHTML = '<i class="mdi mdi-pause"></i> Pause Auto-Refresh';
            refreshBtn.className = 'btn btn-warning btn-sm';
            refreshBtn.title = 'Click to pause auto-refresh (currently ON)';
        }
        if (statusIndicator) {
            statusIndicator.innerHTML = '<i class="mdi mdi-autorenew"></i> Auto-refresh ON';
            statusIndicator.className = 'badge bg-success';
        }
    } else {
        stopAutoRefresh();
        if (refreshBtn) {
            refreshBtn.innerHTML = '<i class="mdi mdi-play"></i> Resume Auto-Refresh';
            refreshBtn.className = 'btn btn-outline-primary btn-sm';
            refreshBtn.title = 'Click to resume auto-refresh (currently OFF)';
        }
        if (statusIndicator) {
            statusIndicator.innerHTML = '<i class="mdi mdi-pause"></i> Auto-refresh OFF';
            statusIndicator.className = 'badge bg-secondary';
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    loadApplications();
    setupEventListeners();
    
    // Start auto-refresh after initial load
    setTimeout(() => {
        startAutoRefresh();
        
        // Update refresh button to show auto-refresh controls
        const refreshBtn = document.getElementById('refresh-btn');
        if (refreshBtn) {
            refreshBtn.innerHTML = '<i class="mdi mdi-pause"></i> Pause Auto-Refresh';
            refreshBtn.className = 'btn btn-warning btn-sm';
            refreshBtn.onclick = toggleAutoRefresh;
            refreshBtn.title = 'Auto-refreshing every 30 seconds - click to pause';
        }
    }, 1000);
    
    // Pause auto-refresh when modals are opened
    document.addEventListener('show.bs.modal', function() {
        isAutoRefreshEnabled = false;
        console.log('⏸️ [AUTO-REFRESH] Paused - modal opened');
    });
    
    // Resume auto-refresh when modals are closed
    document.addEventListener('hidden.bs.modal', function() {
        const openModals = document.querySelectorAll('.modal.show');
        if (openModals.length === 0) {
            isAutoRefreshEnabled = true;
            console.log('▶️ [AUTO-REFRESH] Resumed - all modals closed');
        }
    });
});

function setupEventListeners() {
    // Filter events
    document.getElementById('status-filter').addEventListener('change', loadApplications);
    document.getElementById('sticker-filter').addEventListener('change', loadApplications);
    document.getElementById('date-from').addEventListener('change', loadApplications);
    document.getElementById('date-to').addEventListener('change', loadApplications);
    
    // Search with debounce
    let searchTimeout;
    document.getElementById('search-input').addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(loadApplications, 500);
    });
}

function clearFilters() {
    document.getElementById('status-filter').value = '';
    document.getElementById('sticker-filter').value = '';
    document.getElementById('date-from').value = '';
    document.getElementById('date-to').value = '';
    document.getElementById('search-input').value = '';
    loadApplications();
    
    if (typeof toastr !== 'undefined') {
        toastr.info('Filters cleared');
    }
}

function loadApplications(page = 1) {
    const tbody = document.getElementById('applications-tbody');
    tbody.innerHTML = `
        <tr>
            <td colspan="7" class="text-center py-5">
                <div class="d-flex flex-column align-items-center">
                    <div class="spinner-border text-primary mb-3" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    <p class="text-muted font-weight-medium">Loading applications...</p>
                </div>
            </td>
        </tr>
    `;
    
    // Get filter values
    const status = document.getElementById('status-filter')?.value || '';
    const stickerFilter = document.getElementById('sticker-filter')?.value || '';
    const dateFrom = document.getElementById('date-from')?.value || '';
    const dateTo = document.getElementById('date-to')?.value || '';
    const search = document.getElementById('search-input')?.value || '';
    
    // Build query parameters
    const params = new URLSearchParams({
        page: page,
        status: status,
        sticker_status: stickerFilter,
        date_from: dateFrom,
        date_to: dateTo,
        search: search
    });
    
    // Return promise for better async handling
    return fetch(BASE_URL + '/admin/vehicle-passes/data?' + params, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            renderApplications(data.data);
            updatePagination(data.pagination);
            updateStats(data.stats);
            return data; // Return data for promise chain
        } else {
            showError(data.error || 'Failed to load applications');
            throw new Error(data.error || 'Failed to load applications');
        }
    })
    .catch(error => {
        console.error('Error loading applications:', error);
        showError('Network error: ' + error.message);
        throw error; // Re-throw for promise chain
    });
}

function renderApplications(applications) {
    const tbody = document.getElementById('applications-tbody');
    
    if (!applications || applications.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="7" class="text-center py-5">
                    <div class="d-flex flex-column align-items-center">
                        <div class="bg-light rounded-circle d-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px;">
                            <i class="mdi mdi-car text-muted" style="font-size: 32px;"></i>
                        </div>
                        <p class="text-muted font-weight-medium">No applications found</p>
                        <p class="text-muted small">Vehicle pass applications will appear here</p>
                    </div>
                </td>
            </tr>
        `;
        return;
    }
    
    let html = '';
    applications.forEach(app => {
        const statusBadge = getStatusBadge(app.status);
        const stickerDisplay = app.sticker_number ? `<code class="text-primary">${app.sticker_number}</code>` : '<span class="text-muted">Not assigned</span>';
        const appliedDate = new Date(app.created_at).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
        
        // Generate fallback avatar URL using UI Avatars
        const fallbackAvatarUrl = generateAvatarUrl(app.student_name || '', app.student_email || '', 40);
        
        // Determine student photo URL with proper fallback chain
        let studentPhotoUrl = fallbackAvatarUrl;
        
        if (app.profile_photo) {
            studentPhotoUrl = BASE_URL + '/profile-photo/' + app.profile_photo;
        } else if (app.photo) {
            studentPhotoUrl = BASE_URL + '/profile-photo/' + app.photo;
        } else if (app.google_photo) {
            studentPhotoUrl = app.google_photo;
        }
        
        // Determine action buttons based on payment and sticker status
        // New workflow:
        // 1. Approved + No OR number = Show "Send to Cashier" or "Awaiting OR" badge
        // 2. Approved + Has OR number + No sticker = Show "Assign Sticker" button
        // 3. Approved + Has sticker = Display sticker number only
        let actionButtons = '';
        if (app.status === 'approved') {
            if (app.or_number) {
                // Payment completed - can now assign sticker
                if (!app.sticker_number) {
                    actionButtons = `
                        <button type="button" class="btn btn-sm btn-warning ms-1" onclick="openAssignStickerModal(${app.id}, '${app.application_number}', '${escapeHtml(app.student_name || 'Student')}', null, '${escapeHtml((app.vehicle_make || '') + ' ' + (app.vehicle_model || '') + (app.vehicle_year ? ' (' + app.vehicle_year + ')' : '') + ' - ' + (app.plate_number || 'No plate'))}', '${escapeHtml(app.applicant_type || '')}')">
                            <i class="mdi mdi-sticker"></i> Assign Sticker
                        </button>
                    `;
                }
                // If sticker is already assigned, no button needed (displays in Sticker # column)
            } else {
                // No OR number yet - show awaiting payment status or send to cashier button
                // Check if payment_completed_at exists (indicates sent to cashier)
                if (app.payment_completed_at || app.approval_stage === 'payment_completed') {
                    // This shouldn't happen (has payment_completed_at but no or_number), but handle it
                    actionButtons = `<span class="badge badge-info"><i class="mdi mdi-check"></i> Payment Recorded</span>`;
                } else {
                    // Show both: Send to Cashier button and Awaiting Payment badge
                    actionButtons = `
                        <span class="badge badge-warning"><i class="mdi mdi-clock-outline"></i> Awaiting OR #</span>
                        <button type="button" class="btn btn-sm btn-info ms-1" onclick="sendToCashier(${app.id})" title="Send to cashier for payment">
                            <i class="mdi mdi-cash-register"></i> Send to Cashier
                        </button>
                    `;
                }
            }
        }
        
        html += `
            <tr class="clickable-row" data-application-id="${app.id}" onclick="viewApplication(${app.id})" style="cursor: pointer;">
                <td><strong>${app.application_number}</strong></td>
                <td>
                    <div class="d-flex align-items-center">
                        <img src="${studentPhotoUrl}" 
                             alt="${app.student_name || 'Student'}" 
                             class="rounded-circle me-2" 
                             style="width: 40px; height: 40px; object-fit: cover;"
                             onerror="this.onerror=null; this.src='${fallbackAvatarUrl}';">
                        <div>
                            <div>${app.student_name || 'N/A'}</div>
                            <small class="text-muted">${app.student_id_number || ''}</small>
                        </div>
                    </div>
                </td>
                <td>
                    <div>${app.vehicle_make} ${app.vehicle_model}</div>
                    <small class="text-muted">${app.plate_number || 'No plate'}</small>
                </td>
                <td>${statusBadge}</td>
                <td>${stickerDisplay}</td>
                <td>${appliedDate}</td>
                <td onclick="event.stopPropagation()">
                    ${actionButtons}
                </td>
            </tr>
        `;
    });
    
    tbody.innerHTML = html;
}

function getStatusBadge(status) {
    const badges = {
        'pending': '<span class="badge badge-warning">Pending</span>',
        'under_review': '<span class="badge badge-info">Under Review</span>',
        'approved': '<span class="badge badge-success">Approved</span>',
        'rejected': '<span class="badge badge-danger">Rejected</span>',
        'cancelled': '<span class="badge badge-secondary">Cancelled</span>'
    };
    return badges[status] || `<span class="badge badge-secondary">${status}</span>`;
}

function updatePagination(pagination) {
    document.getElementById('showing-from').textContent = pagination.from || 0;
    document.getElementById('showing-to').textContent = pagination.to || 0;
    document.getElementById('total-records').textContent = pagination.total_records || 0;
    
    // Generate pagination controls
    const paginationControls = document.getElementById('pagination-controls');
    if (pagination.total_pages <= 1) {
        paginationControls.innerHTML = '';
        return;
    }
    
    let html = '';
    
    // Previous button
    html += `
        <button class="btn btn-sm btn-outline-primary" 
                onclick="loadApplications(${pagination.current_page - 1})" 
                ${pagination.current_page === 1 ? 'disabled' : ''}>
            <i class="mdi mdi-chevron-left"></i>
        </button>
    `;
    
    // Page numbers
    for (let i = 1; i <= pagination.total_pages; i++) {
        if (i === pagination.current_page) {
            html += `<button class="btn btn-sm btn-primary">${i}</button>`;
        } else if (i === 1 || i === pagination.total_pages || Math.abs(i - pagination.current_page) <= 1) {
            html += `<button class="btn btn-sm btn-outline-primary" onclick="loadApplications(${i})">${i}</button>`;
        } else if (i === pagination.current_page - 2 || i === pagination.current_page + 2) {
            html += `<span class="px-2">...</span>`;
        }
    }
    
    // Next button
    html += `
        <button class="btn btn-sm btn-outline-primary" 
                onclick="loadApplications(${pagination.current_page + 1})" 
                ${pagination.current_page === pagination.total_pages ? 'disabled' : ''}>
            <i class="mdi mdi-chevron-right"></i>
        </button>
    `;
    
    paginationControls.innerHTML = html;
}

function updateStats(stats) {
    document.getElementById('total-applications').textContent = stats.total || 0;
    document.getElementById('pending-applications').textContent = stats.pending || 0;
    document.getElementById('approved-applications').textContent = stats.approved || 0;
    document.getElementById('stickers-assigned').textContent = stats.stickers_assigned || 0;
}

function showError(message) {
    const tbody = document.getElementById('applications-tbody');
    tbody.innerHTML = `
        <tr>
            <td colspan="7" class="text-center py-5">
                <div class="alert alert-danger" role="alert">
                    <i class="mdi mdi-alert-circle mr-2"></i>
                    ${message}
                </div>
                <button type="button" class="btn btn-primary btn-sm" onclick="loadApplications()">
                    <i class="mdi mdi-refresh"></i> Retry
                </button>
            </td>
        </tr>
    `;
}



function refreshData() {
    // Manual refresh function (legacy support)
    loadApplications().then(() => {
        if (typeof toastr !== 'undefined') {
            toastr.info('Data refreshed manually!');
        }
    }).catch((error) => {
        if (typeof toastr !== 'undefined') {
            toastr.error('Failed to refresh data');
        }
    });
}

// Manual refresh function for when auto-refresh is disabled
function manualRefresh() {
    // Temporarily disable auto-refresh to prevent conflicts
    const wasEnabled = isAutoRefreshEnabled;
    isAutoRefreshEnabled = false;
    
    loadApplications().then(() => {
        if (typeof toastr !== 'undefined') {
            toastr.info('Data refreshed manually!');
        }
        
        // Re-enable auto-refresh if it was enabled
        setTimeout(() => {
            isAutoRefreshEnabled = wasEnabled;
        }, 1000);
    }).catch(() => {
        // Re-enable auto-refresh even if refresh failed
        isAutoRefreshEnabled = wasEnabled;
        if (typeof toastr !== 'undefined') {
            toastr.error('Failed to refresh data');
        }
    });
}

function exportData() {
    // TODO: Implement export functionality
    if (typeof toastr !== 'undefined') {
        toastr.info('Export functionality will be implemented');
    }
}

function viewApplication(applicationId) {
    // Open modal
    const modal = new bootstrap.Modal(document.getElementById('applicationDetailsModal'));
    modal.show();
    
    // Show loading state
    const modalContent = document.getElementById('application-details-content');
    modalContent.innerHTML = `
        <div class="d-flex justify-content-center align-items-center py-5">
            <div class="text-center">
                <div class="spinner-border text-primary mb-3" role="status">
                    <span class="sr-only">Loading...</span>
                </div>
                <p class="text-muted font-weight-medium">Loading application details...</p>
            </div>
        </div>
    `;
    
    // Hide all action buttons initially
    const editStickerBtn = document.getElementById('edit-sticker-btn');
    if (editStickerBtn) {
        editStickerBtn.style.display = 'none';
    }
    // Note: Approve/Reject buttons removed - GSU admin only functionality
    
    // Fetch application details
    fetch(BASE_URL + '/admin/vehicle-passes/details/' + applicationId, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            renderApplicationDetailsModal(data.application);
        } else {
            showModalError(data.error || 'Failed to load application details');
        }
    })
    .catch(error => {
        console.error('Error loading application details:', error);
        showModalError('Network error: ' + error.message);
    });
}

function renderApplicationDetailsModal(app) {
    const modalContent = document.getElementById('application-details-content');
    const statusBadge = getStatusBadge(app.status);
    const stickerDisplay = app.sticker_number 
        ? `<code class="text-primary">${app.sticker_number}</code>` 
        : '<span class="text-muted">Not assigned</span>';
    
    // Generate fallback avatar URL using UI Avatars
    const fallbackAvatarUrl = generateAvatarUrl(app.student_name || '', app.student_email || '', 120);
    
    // Determine student photo URL with proper fallback chain
    let studentPhotoUrl = fallbackAvatarUrl;
    
    if (app.profile_photo) {
        studentPhotoUrl = BASE_URL + '/profile-photo/' + app.profile_photo;
    } else if (app.photo) {
        studentPhotoUrl = BASE_URL + '/profile-photo/' + app.photo;
    } else if (app.google_photo) {
        studentPhotoUrl = app.google_photo;
    }
    
    // Consent status badge logic
    let consentBadgeHtml = '';
    if (app.edit_consent_status) {
        const consentStatusMap = {
            'pending': '<span class="badge bg-warning text-dark"><i class="mdi mdi-clock-outline"></i> Edit Consent Pending</span>',
            'granted': '<span class="badge bg-success"><i class="mdi mdi-check"></i> Edit Consent Granted</span>',
            'denied': '<span class="badge bg-danger"><i class="mdi mdi-close"></i> Edit Consent Denied</span>'
        };
        consentBadgeHtml = `
            <div class="mb-2">
                ${consentStatusMap[app.edit_consent_status] || ''}
                ${app.edit_consent_reason ? `<small class="d-block text-muted mt-1"><i class="mdi mdi-information"></i> Reason: ${app.edit_consent_reason}</small>` : ''}
            </div>
        `;
    }
    
    // Highlight sticker number if assigned
    const highlightedStickerDisplay = app.sticker_number 
        ? `<div class="alert alert-success d-flex align-items-center" style="font-size: 1.1rem;">
             <i class="mdi mdi-check-circle text-success me-2" style="font-size: 2rem;"></i>
             <div class="flex-grow-1">
                 <strong>Sticker Assigned:</strong>
                 <div class="mt-1">
                     <span class="badge bg-success text-white px-3 py-2" style="font-size: 1.2rem; letter-spacing: 1px;">
                         <i class="mdi mdi-sticker"></i> ${app.sticker_number}
                     </span>
                 </div>
                 ${app.formatted_sticker_assigned_at ? `<small class="text-muted d-block mt-2"><i class="mdi mdi-clock-outline"></i> Assigned on ${app.formatted_sticker_assigned_at}</small>` : ''}
                 ${consentBadgeHtml}
             </div>
           </div>`
        : `<div class="alert alert-warning d-flex align-items-center">
             <i class="mdi mdi-alert text-warning me-2" style="font-size: 2rem;"></i>
             <div>
                 <strong>No Sticker Assigned</strong>
                 <p class="mb-0 small text-muted">Please assign a sticker number to this application</p>
             </div>
           </div>`;
    
    let html = `
        <!-- SECTION 1: STUDENT PROFILE (SUBMITTER) -->
        <div class="card border-0 shadow-sm mb-4" style="border-left: 4px solid #4a90e2 !important;">
            <div class="card-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <h5 class="mb-0 text-white"><i class="mdi mdi-account-circle"></i> Student Profile</h5>
                <p class="mb-0 small text-white-50">Account and academic information</p>
            </div>
            <div class="card-body">
                <div class="row">
                    <!-- Profile Photo & Basic Info -->
                    <div class="col-md-4 text-center">
                        <div class="position-relative d-inline-block mb-3">
                            <img src="${studentPhotoUrl}" 
                                 alt="${app.student_name || 'Student'}" 
                                 class="rounded-circle shadow"
                                 style="width: 150px; height: 150px; object-fit: cover; border: 4px solid #fff;"
                                 onerror="this.onerror=null; this.src='${fallbackAvatarUrl}';">
                            <span class="badge bg-primary position-absolute" style="bottom: 10px; right: 10px; border-radius: 50%; padding: 8px;">
                                <i class="mdi mdi-account" style="font-size: 20px;"></i>
                            </span>
                        </div>
                        <h4 class="mb-1">${app.student_name || 'N/A'}</h4>
                        <p class="text-muted mb-2">${app.student_id_number || 'No ID'}</p>
                        <span class="badge bg-info text-white px-3 py-1">${app.applicant_type ? app.applicant_type.toUpperCase() : 'VISITOR'}</span>
                    </div>
                    
                    <!-- Contact & Academic Info -->
                    <div class="col-md-8">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <small class="text-muted d-block"><i class="mdi mdi-email"></i> Email Address</small>
                                <strong>${app.student_email || 'N/A'}</strong>
                            </div>
                            <div class="col-md-6 mb-3">
                                <small class="text-muted d-block"><i class="mdi mdi-phone"></i> Phone Number</small>
                                <strong>${app.student_phone || 'N/A'}</strong>
                            </div>
                            <div class="col-md-6 mb-3">
                                <small class="text-muted d-block"><i class="mdi mdi-school"></i> College/Department</small>
                                <strong>${app.college || 'N/A'}</strong>
                            </div>
                            <div class="col-md-6 mb-3">
                                <small class="text-muted d-block"><i class="mdi mdi-book-open-variant"></i> Program</small>
                                <strong>${app.program || 'N/A'}</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- SECTION 2: APPLICANT INFORMATION (VEHICLE OWNER) -->
        ${app.applicant_name ? `
        <div class="card border-0 shadow-sm mb-4" style="border-left: 4px solid #28a745 !important;">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="mdi mdi-account"></i> Applicant Information</h5>
                <p class="mb-0 small">OCR scanned data from submitted driver's license</p>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 text-center mb-3 mb-md-0">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success text-white" 
                             style="width: 100px; height: 100px; font-size: 3rem; font-weight: bold;">
                            ${app.applicant_name ? app.applicant_name.charAt(0).toUpperCase() : 'A'}
                        </div>
                        <h5 class="mt-2 mb-0">${app.applicant_name || 'N/A'}</h5>
                        <span class="badge bg-success mt-2">${app.applicant_type ? app.applicant_type.toUpperCase() : 'VISITOR'}</span>
                    </div>
                    <div class="col-md-5">
                        ${app.applicant_dob ? `
                        <div class="mb-3">
                            <small class="text-muted d-block"><i class="mdi mdi-cake"></i> Date of Birth</small>
                            <strong>${new Date(app.applicant_dob).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' })}</strong>
                        </div>
                        ` : ''}
                        ${app.address ? `
                        <div class="mb-0">
                            <small class="text-muted d-block"><i class="mdi mdi-map-marker"></i> Address (OCR Scanned)</small>
                            <strong>${app.address}</strong>
                        </div>
                        ` : ''}
                    </div>
                    <div class="col-md-4">
                        ${app.license_number ? `
                        <div class="mb-3">
                            <small class="text-muted d-block"><i class="mdi mdi-card-account-details"></i> License Number</small>
                            <strong>${app.license_number}</strong>
                        </div>
                        ` : ''}
                        ${app.id_expiry ? `
                        <div class="mb-0">
                            <small class="text-muted d-block"><i class="mdi mdi-calendar-clock"></i> ID Expiration</small>
                            <strong>${new Date(app.id_expiry).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' })}</strong>
                        </div>
                        ` : ''}
                    </div>
                </div>
            </div>
        </div>
        ` : ''}
        
        <!-- SECTION 3: APPLICATION INFORMATION -->
        <div class="card border-0 shadow-sm mb-4" style="border-left: 4px solid #28a745 !important;">
            <div class="card-header bg-gradient-success text-white">
                <h5 class="mb-0"><i class="mdi mdi-file-document"></i> Application Information</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <!-- Sticker Status Highlight -->
                    <div class="col-md-12 mb-3">
                        ${highlightedStickerDisplay}
                    </div>
                    
                    <!-- Application Details -->
                    <div class="col-md-6 mb-3">
                        <small class="text-muted d-block"><i class="mdi mdi-tag"></i> Application Number</small>
                        <strong class="text-primary" style="font-size: 1.1rem;">${app.application_number}</strong>
                    </div>
                    <div class="col-md-6 mb-3">
                        <small class="text-muted d-block"><i class="mdi mdi-flag"></i> Status</small>
                        ${statusBadge}
                    </div>
                    <div class="col-md-6 mb-3">
                        <small class="text-muted d-block"><i class="mdi mdi-calendar"></i> Applied Date</small>
                        <strong>${app.formatted_created_at || 'N/A'}</strong>
                    </div>
                    <div class="col-md-6 mb-3">
                        <small class="text-muted d-block"><i class="mdi mdi-calendar-check"></i> Valid Until</small>
                        <strong>${app.formatted_valid_until || 'Not set'}</strong>
                    </div>
                    
                    <!-- Approval Information -->
                    ${app.approved_by_name ? `
                    <div class="col-md-6 mb-3">
                        <small class="text-muted d-block"><i class="mdi mdi-account-check"></i> Approved By</small>
                        <strong>${app.approved_by_name}</strong>
                        ${app.formatted_approved_at ? `<br><small class="text-muted">${app.formatted_approved_at}</small>` : ''}
                    </div>
                    ` : ''}
                    
                    <!-- Review Information -->
                    ${app.reviewed_by_name ? `
                    <div class="col-md-6 mb-3">
                        <small class="text-muted d-block"><i class="mdi mdi-eye"></i> Reviewed By</small>
                        <strong>${app.reviewed_by_name}</strong>
                        ${app.formatted_reviewed_at ? `<br><small class="text-muted">${app.formatted_reviewed_at}</small>` : ''}
                    </div>
                    ` : ''}
                    
                    <!-- Sticker Assignment Information -->
                    ${app.sticker_assigned_by_name ? `
                    <div class="col-md-6 mb-3">
                        <small class="text-muted d-block"><i class="mdi mdi-account-star"></i> Sticker Assigned By</small>
                        <strong>${app.sticker_assigned_by_name}</strong>
                    </div>
                    ` : ''}
                    
                    <!-- OR Number (Payment Reference) -->
                    ${app.or_number ? `
                    <div class="col-md-6 mb-3">
                        <small class="text-muted d-block"><i class="mdi mdi-receipt"></i> OR Number</small>
                        <strong><code class="bg-success text-white px-2 py-1 rounded">${app.or_number}</code></strong>
                        ${app.or_number_entered_at ? `<br><small class="text-muted">Entered: ${new Date(app.or_number_entered_at).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' })}</small>` : ''}
                    </div>
                    ` : ''}
                    
                    <!-- Payment Status -->
                    ${app.payment_completed_at ? `
                    <div class="col-md-6 mb-3">
                        <small class="text-muted d-block"><i class="mdi mdi-check-circle"></i> Payment Completed</small>
                        <strong class="text-success">${new Date(app.payment_completed_at).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric', hour: 'numeric', minute: '2-digit' })}</strong>
                    </div>
                    ` : ''}
                    
                    <!-- Price -->
                    ${app.price ? `
                    <div class="col-md-6 mb-3">
                        <small class="text-muted d-block"><i class="mdi mdi-currency-php"></i> Price</small>
                        <strong class="text-primary" style="font-size: 1.2rem;">₱${parseFloat(app.price).toFixed(2)}</strong>
                    </div>
                    ` : ''}
                    
                    <!-- QR Code Expiration -->
                    ${app.qr_expires_at ? `
                    <div class="col-md-6 mb-3">
                        <small class="text-muted d-block"><i class="mdi mdi-qrcode-scan"></i> QR Code Expires</small>
                        <strong>${new Date(app.qr_expires_at).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric', hour: 'numeric', minute: '2-digit' })}</strong>
                    </div>
                    ` : ''}
                    
                    <!-- Approval Stage -->
                    ${app.approval_stage ? `
                    <div class="col-md-6 mb-3">
                        <small class="text-muted d-block"><i class="mdi mdi-progress-check"></i> Approval Stage</small>
                        <span class="badge ${app.approval_stage === 'fully_approved' ? 'bg-success' : app.approval_stage === 'partially_approved' ? 'bg-warning' : 'bg-secondary'}">\n                            ${app.approval_stage.replace('_', ' ').toUpperCase()}\n                        </span>
                    </div>
                    ` : ''}
                    
                    <!-- Sticker Notes -->
                    ${app.sticker_notes ? `
                    <div class="col-md-12 mb-3">
                        <small class="text-muted d-block"><i class="mdi mdi-note-text"></i> Sticker Notes</small>
                        <div class="alert alert-info mb-0">${app.sticker_notes}</div>
                    </div>
                    ` : ''}
                </div>
            </div>
        </div>
            
        <!-- SECTION 4: VEHICLE INFORMATION -->
        <div class="card border-0 shadow-sm mb-4" style="border-left: 4px solid #ff9800 !important;">
            <div class="card-header bg-gradient-warning text-white">
                <h5 class="mb-0"><i class="mdi mdi-car"></i> Vehicle Information</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <small class="text-muted d-block"><i class="mdi mdi-car-side"></i> Manufacturer</small>
                        <strong>${app.vehicle_make || 'N/A'}</strong>
                    </div>
                    <div class="col-md-3 mb-3">
                        <small class="text-muted d-block"><i class="mdi mdi-car-info"></i> Model</small>
                        <strong>${app.vehicle_model || 'N/A'}</strong>
                    </div>
                    <div class="col-md-2 mb-3">
                        <small class="text-muted d-block"><i class="mdi mdi-calendar-range"></i> Year</small>
                        <strong>${app.vehicle_year || 'N/A'}</strong>
                    </div>
                    <div class="col-md-2 mb-3">
                        <small class="text-muted d-block"><i class="mdi mdi-palette"></i> Color</small>
                        <strong>${app.vehicle_color || 'N/A'}</strong>
                    </div>
                    <div class="col-md-2 mb-3">
                        <small class="text-muted d-block"><i class="mdi mdi-license"></i> Plate Number</small>
                        <strong><code class="bg-dark text-white px-2 py-1 rounded">${app.plate_number || 'N/A'}</code></strong>
                    </div>
                </div>
            </div>
        </div>
            
        <!-- SECTION 5: SUPPORTING DOCUMENTS -->
        <div class="card border-0 shadow-sm mb-4" style="border-left: 4px solid #9c27b0 !important;">
            <div class="card-header" style="background: linear-gradient(135deg, #9c27b0 0%, #ba68c8 100%);">
                <h5 class="mb-0 text-white"><i class="mdi mdi-file-multiple"></i> Supporting Documents</h5>
            </div>
            <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 text-center mb-3">
                                <strong class="d-block mb-2">Valid ID</strong>
                                ${app.id_document_url ? `
                                    <div class="mb-2">
                                        <img src="${app.id_document_url}" 
                                             class="img-thumbnail cursor-pointer shadow-sm" 
                                             style="max-height: 120px; cursor: pointer;" 
                                             onclick="viewDocumentModal('${app.id_document_url}')" 
                                             alt="Valid ID"
                                             onerror="this.parentElement.innerHTML='<i class=\\'mdi mdi-file-alert text-danger\\' style=\\'font-size:48px\\'></i><br><small class=\\'text-muted\\'>Failed to load</small>'">
                                    </div>
                                    <button type="button" onclick="viewDocumentModal('${app.id_document_url}')" class="btn btn-sm btn-outline-primary">
                                        <i class="mdi mdi-eye"></i> View
                                    </button>
                                ` : '<div class="text-muted"><i class="mdi mdi-file-remove" style="font-size:48px;"></i><br><small>Not uploaded</small></div>'}
                            </div>
                            <div class="col-md-3 text-center mb-3">
                                <strong class="d-block mb-2">Official Receipt (OR)</strong>
                                ${app.or_document_url ? `
                                    <div class="mb-2">
                                        <img src="${app.or_document_url}" 
                                             class="img-thumbnail cursor-pointer shadow-sm" 
                                             style="max-height: 120px; cursor: pointer;" 
                                             onclick="viewDocumentModal('${app.or_document_url}')" 
                                             alt="OR Document"
                                             onerror="this.parentElement.innerHTML='<i class=\\'mdi mdi-file-alert text-danger\\' style=\\'font-size:48px\\'></i><br><small class=\\'text-muted\\'>Failed to load</small>'">
                                    </div>
                                    <button type="button" onclick="viewDocumentModal('${app.or_document_url}')" class="btn btn-sm btn-outline-primary">
                                        <i class="mdi mdi-eye"></i> View
                                    </button>
                                ` : '<div class="text-muted"><i class="mdi mdi-file-remove" style="font-size:48px;"></i><br><small>Not uploaded</small></div>'}
                            </div>
                            <div class="col-md-3 text-center mb-3">
                                <strong class="d-block mb-2">Certificate of Registration (CR)</strong>
                                ${app.cr_document_url ? `
                                    <div class="mb-2">
                                        <img src="${app.cr_document_url}" 
                                             class="img-thumbnail cursor-pointer shadow-sm" 
                                             style="max-height: 120px; cursor: pointer;" 
                                             onclick="viewDocumentModal('${app.cr_document_url}')" 
                                             alt="CR Document"
                                             onerror="this.parentElement.innerHTML='<i class=\\'mdi mdi-file-alert text-danger\\' style=\\'font-size:48px\\'></i><br><small class=\\'text-muted\\'>Failed to load</small>'">
                                    </div>
                                    <button type="button" onclick="viewDocumentModal('${app.cr_document_url}')" class="btn btn-sm btn-outline-primary">
                                        <i class="mdi mdi-eye"></i> View
                                    </button>
                                ` : '<div class="text-muted"><i class="mdi mdi-file-remove" style="font-size:48px;"></i><br><small>Not uploaded</small></div>'}
                            </div>
                            <div class="col-md-3 text-center mb-3">
                                <strong class="d-block mb-2">Student ID Scan</strong>
                                ${app.student_id_scan_url ? `
                                    <div class="mb-2">
                                        <img src="${app.student_id_scan_url}" 
                                             class="img-thumbnail cursor-pointer shadow-sm" 
                                             style="max-height: 120px; cursor: pointer;" 
                                             onclick="viewDocumentModal('${app.student_id_scan_url}')" 
                                             alt="Student ID"
                                             onerror="this.parentElement.innerHTML='<i class=\\'mdi mdi-file-alert text-danger\\' style=\\'font-size:48px\\'></i><br><small class=\\'text-muted\\'>Failed to load</small>'">
                                    </div>
                                    <button type="button" onclick="viewDocumentModal('${app.student_id_scan_url}')" class="btn btn-sm btn-outline-primary">
                                        <i class="mdi mdi-eye"></i> View
                                    </button>
                                ` : '<div class="text-muted"><i class="mdi mdi-file-remove" style="font-size:48px;"></i><br><small>Not uploaded</small></div>'}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
        <!-- SECTION 7: STICKER PLACEMENT VERIFICATION -->
        ${app.sticker_placement_proof || app.sticker_placement_verified ? `
        <div class="card border-0 shadow-sm mb-4" style="border-left: 4px solid #4caf50 !important;">
            <div class="card-header" style="background: linear-gradient(135deg, #4caf50 0%, #66bb6a 100%);">
                <h5 class="mb-0 text-white"><i class="mdi mdi-checkbox-marked-circle"></i> Sticker Placement Verification</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    ${app.sticker_placement_verified ? `
                    <div class="col-md-12 mb-3">
                        <div class="alert alert-success d-flex align-items-center">
                            <i class="mdi mdi-check-circle text-success me-2" style="font-size: 2rem;"></i>
                            <div class="flex-grow-1">
                                <strong>Sticker Placement Verified</strong>
                                ${app.sticker_placement_verified_at ? `<br><small class="text-muted">Verified on ${new Date(app.sticker_placement_verified_at).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric', hour: 'numeric', minute: '2-digit' })}</small>` : ''}
                            </div>
                        </div>
                    </div>
                    ` : ''}
                    ${app.sticker_placement_proof ? `
                    <div class="col-md-6 text-center mb-3">
                        <strong class="d-block mb-2">Placement Proof Photo</strong>
                        <div class="mb-2">
                            <img src="${BASE_URL}/serve-sticker-proof/${app.sticker_placement_proof}" 
                                 class="img-thumbnail cursor-pointer shadow-sm" 
                                 style="max-height: 200px; cursor: pointer;" 
                                 onclick="viewDocumentModal('${BASE_URL}/serve-sticker-proof/${app.sticker_placement_proof}')" 
                                 alt="Sticker Placement Proof"
                                 onerror="this.parentElement.innerHTML='<i class=\\'mdi mdi-file-alert text-danger\\' style=\\'font-size:48px\\'></i><br><small class=\\'text-muted\\'>Failed to load</small>'">
                        </div>
                        <button type="button" onclick="viewDocumentModal('${BASE_URL}/serve-sticker-proof/${app.sticker_placement_proof}')" class="btn btn-sm btn-outline-primary">
                            <i class="mdi mdi-eye"></i> View
                        </button>
                    </div>
                    ` : ''}
                    ${app.sticker_placement_notes ? `
                    <div class="col-md-12">
                        <small class="text-muted d-block"><i class="mdi mdi-note-text"></i> Verification Notes</small>
                        <div class="alert alert-info mb-0">${app.sticker_placement_notes}</div>
                    </div>
                    ` : ''}
                </div>
            </div>
        </div>
        ` : ''}
        
        <!-- SECTION 8: PENDING STICKER PROOF UPLOAD (Partially Approved) -->
        ${app.approval_stage === 'partially_approved' && !app.sticker_placement_proof ? `
        <div class="card border-0 shadow-sm mb-4" style="border-left: 4px solid #ffc107 !important;">
            <div class="card-header" style="background: linear-gradient(135deg, #ffc107 0%, #ffb300 100%);">
                <h5 class="mb-0 text-white"><i class="mdi mdi-camera-plus"></i> Awaiting Sticker Proof Upload</h5>
            </div>
            <div class="card-body">
                <div class="alert alert-warning d-flex align-items-start">
                    <i class="mdi mdi-information text-warning me-3" style="font-size: 2.5rem;"></i>
                    <div class="flex-grow-1">
                        <h6 class="mb-2"><strong>Application Partially Approved - Next Step Required</strong></h6>
                        <p class="mb-2">This application has been approved and a sticker has been assigned. The member needs to:</p>
                        <ol class="mb-2 ps-3">
                            <li>Pick up the assigned sticker <strong>(${app.sticker_number || 'N/A'})</strong></li>
                            <li>Place the sticker on their vehicle</li>
                            <li>Take a clear photo showing the sticker properly placed on the vehicle</li>
                            <li>Upload the photo as proof of sticker placement</li>
                        </ol>
                        <p class="mb-0"><i class="mdi mdi-alert-circle"></i> <strong>Note:</strong> The application will be fully approved once GSU verifies the sticker placement proof.</p>
                    </div>
                </div>
                <div class="text-center mt-3">
                    <i class="mdi mdi-clock-outline text-muted" style="font-size: 3rem;"></i>
                    <p class="text-muted mb-0 mt-2">Waiting for member to upload sticker placement proof...</p>
                </div>
            </div>
        </div>
        ` : ''}
        
        <!-- SECTION 9 & 10: Two-column layout for Resubmission and Remarks -->
        <div class="row">
            <!-- SECTION 9: RESUBMISSION REQUIREMENTS (Only shown when GSU requests resubmission) -->
            ${app.requires_resubmission && app.requires_resubmission == 1 ? `
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm mb-4 h-100" style="border-left: 4px solid #ff5722 !important;">
                    <div class="card-header" style="background: linear-gradient(135deg, #ff5722 0%, #ff6f00 100%);">
                        <h5 class="mb-0 text-white"><i class="mdi mdi-alert-circle"></i> Resubmission Required</h5>
                    </div>
                    <div class="card-body">
                        ${app.reupload_reason ? `
                        <div class="alert alert-warning mb-3">
                            <strong><i class="mdi mdi-information"></i> Reason for Resubmission:</strong>
                            <p class="mb-0 mt-2">${app.reupload_reason}</p>
                        </div>
                        ` : ''}
                        ${app.reupload_required_documents ? `
                        <div>
                            <strong><i class="mdi mdi-file-document-multiple"></i> Documents to Reupload:</strong>
                            <p class="mb-0 mt-2">${app.reupload_required_documents}</p>
                        </div>
                        ` : ''}
                        <div class="mt-3 alert alert-info">
                            <small><i class="mdi mdi-information-outline"></i> Member must resubmit the requested documents for review.</small>
                        </div>
                    </div>
                </div>
            </div>
            ` : ''}
            
            <!-- SECTION 10: REMARKS -->
            ${app.remarks ? `
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm mb-4 h-100" style="border-left: 4px solid #f44336 !important;">
                    <div class="card-header bg-gradient-danger text-white">
                        <h5 class="mb-0"><i class="mdi mdi-comment-text"></i> Remarks</h5>
                    </div>
                    <div class="card-body">
                        <p class="mb-0">${app.remarks}</p>
                    </div>
                </div>
            </div>
            ` : ''}
        </div>
    `;
    
    modalContent.innerHTML = html;
    
    // Get button elements
    const editStickerBtn = document.getElementById('edit-sticker-btn');
    const requestConsentBtn = document.getElementById('request-consent-btn');
    const cancelConsentBtn = document.getElementById('cancel-consent-btn');
    
    // Only show sticker-related buttons for approved applications
    if (app.status === 'approved') {
        if (!editStickerBtn) {
            console.error('ERROR: edit-sticker-btn element not found!');
            return;
        }
        
        // NEW WORKFLOW: Only allow sticker assignment AFTER OR number is entered (payment completed)
        // If no OR number yet, hide all sticker buttons - they need to complete payment first
        if (!app.or_number) {
            // Payment not completed - hide all sticker buttons
            if (editStickerBtn) editStickerBtn.style.display = 'none';
            if (requestConsentBtn) requestConsentBtn.style.display = 'none';
            if (cancelConsentBtn) cancelConsentBtn.style.display = 'none';
            console.log('📋 [MODAL] Sticker buttons hidden - awaiting OR number (payment not completed)');
        } else {
            // Payment completed (OR number exists) - apply normal sticker button logic
            const hasSticker = app.sticker_number;
            const consentStatus = app.edit_consent_status;
            
            // Logic for button display:
            // 1. If sticker assigned and NO consent request: Show "Request Consent" button
            // 2. If consent is PENDING: Show "Cancel Consent Request" button
            // 3. If consent is GRANTED or NO sticker assigned: Show "Edit/Assign Sticker" button
            // 4. If consent is DENIED: Show "Request Consent" button again
            
            if (hasSticker && !consentStatus) {
                // Sticker assigned but no consent request yet - show request button
                requestConsentBtn.style.display = 'inline-block';
                editStickerBtn.style.display = 'none';
                cancelConsentBtn.style.display = 'none';
            } else if (consentStatus === 'pending') {
                // Consent request pending - show cancel button only
                requestConsentBtn.style.display = 'none';
                editStickerBtn.style.display = 'none';
                cancelConsentBtn.style.display = 'inline-block';
            } else if (consentStatus === 'granted' || !hasSticker) {
                // Consent granted or no sticker assigned - allow editing
                requestConsentBtn.style.display = 'none';
                cancelConsentBtn.style.display = 'none';
                editStickerBtn.style.display = 'inline-block';
                
                // Update button text based on whether sticker is assigned
                if (hasSticker) {
                    editStickerBtn.innerHTML = '<i class="mdi mdi-pencil"></i> Edit Sticker';
                    editStickerBtn.className = 'btn btn-warning';
                } else {
                    editStickerBtn.innerHTML = '<i class="mdi mdi-sticker"></i> Assign Sticker';
                    editStickerBtn.className = 'btn btn-info';
                }
            } else if (consentStatus === 'denied') {
                // Consent denied - can request again
                requestConsentBtn.style.display = 'inline-block';
                editStickerBtn.style.display = 'none';
                cancelConsentBtn.style.display = 'none';
            }
            
            // Set onclick handler for edit sticker button - include vehicle type
            const vehicleTypeInfo = `${app.vehicle_make || ''} ${app.vehicle_model || ''} ${app.vehicle_year ? '(' + app.vehicle_year + ')' : ''} - ${app.plate_number || 'No plate'}`.trim();
            
            editStickerBtn.onclick = function() {
                // Open the assign/edit sticker modal - details modal will be closed inside
                openAssignStickerModal(
                    app.id, 
                    app.application_number, 
                    app.student_name || 'Student', 
                    app.sticker_number || null,
                    vehicleTypeInfo,
                    app.applicant_type || null
                );
            };
            
            // Store current application ID for consent functions
            window.currentApplicationId = app.id;
        }
    } else {
        // Hide all sticker-related buttons for non-approved applications
        if (editStickerBtn) {
            editStickerBtn.style.display = 'none';
        }
        if (requestConsentBtn) {
            requestConsentBtn.style.display = 'none';
        }
        if (cancelConsentBtn) {
            cancelConsentBtn.style.display = 'none';
        }
        
        // Note: Approve/Reject functionality is only available to GSU administrators
        // Admin users should use the GSU portal at /gsu-admin/vehicle-passes for approval actions
    }
}

function showModalError(message) {
    const modalContent = document.getElementById('application-details-content');
    modalContent.innerHTML = `
        <div class="alert alert-danger m-4" role="alert">
            <i class="mdi mdi-alert-circle mr-2"></i>
            ${message}
        </div>
    `;
}

function viewDocumentModal(url) {
    document.getElementById('documentModalImage').src = url;
    const documentModal = new bootstrap.Modal(document.getElementById('documentViewModal'));
    documentModal.show();
}

// Sticker Grid Pagination Variables
let allAvailableStickers = [];
let currentStickerPage = 0;
const stickersPerPage = 16; // 4x4 grid

/**
 * Load available pre-assigned stickers into the grid
 * Filters by the applicant type stored in the hidden input
 */
function loadAvailableStickers() {
    const gridElement = document.getElementById('sticker-grid');
    const loadingElement = document.getElementById('sticker-loading');
    const gridContainer = document.getElementById('sticker-grid-container');
    const noStickersWarning = document.getElementById('no-stickers-warning');
    const availableCountSpan = document.getElementById('available-count');
    const assignBtn = document.getElementById('assign-sticker-btn');
    const selectedDisplay = document.getElementById('selected-sticker-display');
    
    // Get the applicant type from the hidden input
    const applicantType = document.getElementById('sticker-applicant-type-value')?.value || '';
    
    // Reset state
    allAvailableStickers = [];
    currentStickerPage = 0;
    selectedDisplay.style.display = 'none';
    
    // Show loading, hide grid
    loadingElement.style.display = 'block';
    gridContainer.style.display = 'none';
    noStickersWarning.style.display = 'none';
    assignBtn.disabled = true;
    
    // Build URL with applicant type filter
    let url = BASE_URL + '/admin/sticker-numbers/pre-assigned?status=available';
    if (applicantType) {
        url += '&applicant_type=' + encodeURIComponent(applicantType);
        console.log('🎯 [STICKER-FILTER] Filtering stickers by applicant type:', applicantType);
    }
    
    // Fetch available pre-assigned stickers
    fetch(url, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        // Hide loading
        loadingElement.style.display = 'none';
        
        if (data.success && data.stickers && data.stickers.length > 0) {
            // Filter only available stickers
            allAvailableStickers = data.stickers.filter(s => s.status === 'available');
            
            // Update count and show grid
            availableCountSpan.textContent = allAvailableStickers.length;
            gridContainer.style.display = 'block';
            
            if (allAvailableStickers.length === 0) {
                // Update warning message to show filtered type
                const warningMsg = applicantType 
                    ? `No ${applicantType} stickers available! Please add more ${applicantType} type stickers.`
                    : 'No stickers available!';
                noStickersWarning.innerHTML = `
                    <i class="mdi mdi-alert"></i> 
                    <strong>${warningMsg}</strong>
                    <p class="mb-0 small">Please add more stickers to the inventory from the <a href="${BASE_URL}/admin/sticker-numbers" target="_blank">Sticker Numbers Management</a> page.</p>
                `;
                noStickersWarning.style.display = 'block';
                assignBtn.disabled = true;
            } else {
                // Render the grid
                renderStickerGrid();
            }
        } else {
            // No stickers available
            gridContainer.style.display = 'block';
            const warningMsg = applicantType 
                ? `No ${applicantType} stickers available! Please add more ${applicantType} type stickers.`
                : 'No stickers available!';
            noStickersWarning.innerHTML = `
                <i class="mdi mdi-alert"></i> 
                <strong>${warningMsg}</strong>
                <p class="mb-0 small">Please add more stickers to the inventory from the <a href="${BASE_URL}/admin/sticker-numbers" target="_blank">Sticker Numbers Management</a> page.</p>
            `;
            noStickersWarning.style.display = 'block';
            availableCountSpan.textContent = '0';
            gridElement.innerHTML = '';
            assignBtn.disabled = true;
        }
    })
    .catch(error => {
        console.error('Error loading stickers:', error);
        loadingElement.style.display = 'none';
        gridContainer.style.display = 'block';
        
        if (typeof toastr !== 'undefined') {
            toastr.error('Failed to load available stickers');
        }
    });
}

/**
 * Render the sticker grid for current page
 */
function renderStickerGrid() {
    const gridElement = document.getElementById('sticker-grid');
    const totalPages = Math.ceil(allAvailableStickers.length / stickersPerPage);
    const startIndex = currentStickerPage * stickersPerPage;
    const endIndex = Math.min(startIndex + stickersPerPage, allAvailableStickers.length);
    const pageStickers = allAvailableStickers.slice(startIndex, endIndex);
    
    // Update pagination
    document.getElementById('page-indicator').textContent = `${currentStickerPage + 1}/${totalPages}`;
    document.getElementById('prev-page-btn').disabled = currentStickerPage === 0;
    document.getElementById('next-page-btn').disabled = currentStickerPage >= totalPages - 1;
    
    // Build grid HTML
    let gridHtml = '';
    pageStickers.forEach((sticker, index) => {
        gridHtml += `
            <div class="col-3">
                <label class="sticker-radio-box w-100">
                    <input type="radio" name="sticker-selection" value="${sticker.id}" 
                           data-sticker-number="${sticker.sticker_number}"
                           onchange="onStickerSelected(this)">
                    <div class="sticker-label">
                        <i class="mdi mdi-sticker sticker-icon"></i>
                        <span class="sticker-number">${sticker.sticker_number}</span>
                    </div>
                </label>
            </div>
        `;
    });
    
    gridElement.innerHTML = gridHtml;
}

/**
 * Change sticker page
 */
function changeStickerPage(direction) {
    const totalPages = Math.ceil(allAvailableStickers.length / stickersPerPage);
    const newPage = currentStickerPage + direction;
    
    if (newPage >= 0 && newPage < totalPages) {
        currentStickerPage = newPage;
        renderStickerGrid();
    }
}

/**
 * Handle sticker selection
 */
function onStickerSelected(radio) {
    const stickerNumber = radio.dataset.stickerNumber;
    const selectedDisplay = document.getElementById('selected-sticker-display');
    const selectedNumberSpan = document.getElementById('selected-sticker-number');
    const assignBtn = document.getElementById('assign-sticker-btn');
    
    // Show selected sticker
    selectedNumberSpan.textContent = stickerNumber;
    selectedDisplay.style.display = 'block';
    assignBtn.disabled = false;
}

// Type styles for applicant type badge coloring
const typeStyles = {
    employee: { bg: '#ff9800', color: '#fff', label: 'Employee' },
    student: { bg: '#2196F3', color: '#fff', label: 'Student' },
    visitor: { bg: '#9c27b0', color: '#fff', label: 'Visitor' }
};

function openAssignStickerModal(applicationId, applicationNumber, studentName, currentSticker, vehicleType = null, applicantType = null) {
    console.log('🔧 Opening assign sticker modal for:', applicationId, applicationNumber, studentName, currentSticker, vehicleType, 'applicantType:', applicantType);
    
    // FIRST: Close the details modal if it's open
    const detailsModalElement = document.getElementById('applicationDetailsModal');
    const detailsModal = bootstrap.Modal.getInstance(detailsModalElement);
    if (detailsModal && detailsModalElement.classList.contains('show')) {
        console.log('📋 Closing details modal first...');
        detailsModal.hide();
        // Clean up any lingering backdrops
        cleanupModalBackdrop();
    }
    
    // Small delay to ensure details modal is fully closed
    setTimeout(() => {
        // Set application data
        document.getElementById('sticker-application-id').value = applicationId;
        document.getElementById('sticker-app-number').textContent = applicationNumber;
        document.getElementById('sticker-student-name').textContent = studentName;
        
        // Store and display applicant type
        const applicantTypeInput = document.getElementById('sticker-applicant-type-value');
        const applicantTypeContainer = document.getElementById('sticker-applicant-type-container');
        const applicantTypeDisplay = document.getElementById('sticker-applicant-type');
        
        if (applicantTypeInput) {
            applicantTypeInput.value = applicantType || '';
        }
        
        if (applicantTypeContainer && applicantTypeDisplay && applicantType) {
            const style = typeStyles[applicantType] || { bg: '#6c757d', color: '#fff', label: applicantType };
            applicantTypeDisplay.textContent = style.label;
            applicantTypeDisplay.style.backgroundColor = style.bg;
            applicantTypeDisplay.style.color = style.color;
            applicantTypeContainer.style.display = 'block';
        } else if (applicantTypeContainer) {
            applicantTypeContainer.style.display = 'none';
        }
        
        // Display vehicle type if available
        const vehicleTypeContainer = document.getElementById('sticker-vehicle-type-container');
        const vehicleTypeDisplay = document.getElementById('sticker-vehicle-type');
        if (vehicleTypeContainer && vehicleTypeDisplay && vehicleType) {
            vehicleTypeDisplay.textContent = vehicleType;
            vehicleTypeContainer.style.display = 'block';
        } else if (vehicleTypeContainer) {
            vehicleTypeContainer.style.display = 'none';
        }
        
        // Configure modal for assign or edit mode
        const isEditMode = currentSticker !== null && currentSticker !== '';
        
        if (isEditMode) {
            // Edit mode - show current sticker info
            document.getElementById('assignStickerModalLabel').innerHTML = '<i class="mdi mdi-pencil"></i> Edit Sticker Number';
            document.getElementById('sticker-submit-text').textContent = 'Update Sticker';
            document.getElementById('current-sticker-display').style.display = 'block';
            document.getElementById('current-sticker-value').textContent = currentSticker;
        } else {
            // Assign mode
            document.getElementById('assignStickerModalLabel').innerHTML = '<i class="mdi mdi-sticker"></i> Assign Sticker Number';
            document.getElementById('sticker-submit-text').textContent = 'Assign Sticker';
            document.getElementById('current-sticker-display').style.display = 'none';
        }
        
        // Reset selection
        const radios = document.querySelectorAll('input[name="sticker-selection"]');
        radios.forEach(r => r.checked = false);
        document.getElementById('selected-sticker-display').style.display = 'none';
        
        // Load available stickers from pre_assigned_stickers table, filtered by applicant type
        loadAvailableStickers();
        
        // Open the modal
        const stickerModal = new bootstrap.Modal(document.getElementById('assignStickerModal'));
        stickerModal.show();
        
        // Focus on first sticker after modal is shown
        document.getElementById('assignStickerModal').addEventListener('shown.bs.modal', function () {
            const firstSticker = document.querySelector('input[name="sticker-selection"]');
            if (firstSticker) firstSticker.focus();
        }, { once: true });
        
        console.log('✅ Assign sticker modal opened');
    }, 350); // Wait for details modal to close
}

/**
 * Submit the pre-assigned sticker assignment or update
 * Handles both new assignment and edit (update) of existing sticker
 */
function submitPreAssignedSticker() {
    const applicationId = document.getElementById('sticker-application-id').value;
    const selectedRadio = document.querySelector('input[name="sticker-selection"]:checked');
    
    // Validate selection
    if (!selectedRadio) {
        if (typeof toastr !== 'undefined') {
            toastr.error('Please select a sticker number');
        } else {
            alert('Please select a sticker number');
        }
        return;
    }
    
    const selectedStickerId = selectedRadio.value;
    const stickerNumber = selectedRadio.dataset.stickerNumber;
    
    // Check if we're in edit mode (current sticker exists)
    const currentStickerDisplay = document.getElementById('current-sticker-display');
    const isEditMode = currentStickerDisplay && currentStickerDisplay.style.display !== 'none';
    
    // Show loading state
    const submitBtn = document.getElementById('assign-sticker-btn');
    const originalBtnText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Processing...';
    
    if (typeof toastr !== 'undefined') {
        toastr.info(isEditMode ? 'Updating sticker...' : 'Assigning sticker...');
    }
    
    // Determine endpoint and parameters based on mode
    let endpoint;
    let bodyParams;
    
    if (isEditMode) {
        // EDIT MODE: Call edit-sticker endpoint with the sticker number
        // The editSticker() method expects 'new_sticker_number' (the actual sticker number string)
        endpoint = BASE_URL + '/admin/sticker-numbers/edit-sticker';
        bodyParams = new URLSearchParams({
            vehicle_pass_id: applicationId,
            new_sticker_number: stickerNumber  // editSticker expects the sticker number, not ID
        });
        console.log('🔧 [STICKER-EDIT] Updating sticker to:', stickerNumber, 'for vehicle pass:', applicationId);
    } else {
        // ASSIGN MODE: Call assign-pre-assigned endpoint with sticker ID
        endpoint = BASE_URL + '/admin/sticker-numbers/assign-pre-assigned';
        bodyParams = new URLSearchParams({
            vehicle_pass_id: applicationId,
            sticker_id: selectedStickerId
        });
        console.log('🆕 [STICKER-ASSIGN] Assigning sticker ID:', selectedStickerId, 'to vehicle pass:', applicationId);
    }
    
    // Send request
    fetch(endpoint, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        },
        body: bodyParams
    })
    .then(response => response.json())
    .then(data => {
        // Restore button state
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnText;
        
        if (data.success) {
            // Close the sticker modal
            const stickerModal = bootstrap.Modal.getInstance(document.getElementById('assignStickerModal'));
            stickerModal.hide();
            
            // Show success message
            if (typeof toastr !== 'undefined') {
                toastr.success(data.message || 'Sticker ' + stickerNumber + (isEditMode ? ' updated' : ' assigned') + ' successfully!');
            } else {
                alert(data.message || 'Sticker ' + stickerNumber + (isEditMode ? ' updated' : ' assigned') + ' successfully!');
            }
            
            // Reload the applications table
            loadApplications();
            
            // If the details modal was open, refresh it
            const detailsModalElement = document.getElementById('applicationDetailsModal');
            const detailsModal = bootstrap.Modal.getInstance(detailsModalElement);
            if (detailsModal && detailsModalElement.classList.contains('show')) {
                setTimeout(() => {
                    viewApplication(applicationId);
                }, 400);
            }
        } else {
            if (typeof toastr !== 'undefined') {
                toastr.error(data.message || 'Failed to ' + (isEditMode ? 'update' : 'assign') + ' sticker');
            } else {
                alert(data.message || 'Failed to ' + (isEditMode ? 'update' : 'assign') + ' sticker');
            }
        }
    })
    .catch(error => {
        // Restore button state
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnText;
        
        console.error('Error ' + (isEditMode ? 'updating' : 'assigning') + ' sticker:', error);
        if (typeof toastr !== 'undefined') {
            toastr.error('Network error: ' + error.message);
        } else {
            alert('Network error: ' + error.message);
        }
    });
}

/**
 * Generate avatar URL using UI Avatars API
 * This function matches the PHP ImageService->generateAvatarUrl() method
 * to ensure consistent avatar generation across the application
 * 
 * @param {string} name - Student full name
 * @param {string} email - Student email (used for color consistency)
 * @param {number} size - Avatar size in pixels (default: 150)
 * @returns {string} - UI Avatars API URL
 */
function generateAvatarUrl(name = '', email = '', size = 150) {
    // Extract initials from name
    let initials = 'NA';
    if (name && name.trim()) {
        const nameParts = name.trim().split(/\s+/);
        if (nameParts.length >= 2) {
            // First name initial + Last name initial
            initials = nameParts[0].charAt(0).toUpperCase() + nameParts[nameParts.length - 1].charAt(0).toUpperCase();
        } else if (nameParts.length === 1) {
            // Single name - use first two letters
            initials = nameParts[0].substring(0, 2).toUpperCase();
        }
    } else if (email && email.trim()) {
        // Fallback to email if no name
        initials = email.substring(0, 2).toUpperCase();
    }
    
    // Generate consistent color based on name/email hash
    // Using the same 8-color palette as ImageService.php
    const colors = ['4285f4', '34a853', 'fbbc05', 'ea4335', '9c27b0', '00bcd4', 'ff9800', '795548'];
    
    // Simple string hash function (matches PHP crc32 behavior)
    function stringHash(str) {
        let hash = 0;
        for (let i = 0; i < str.length; i++) {
            const char = str.charCodeAt(i);
            hash = ((hash << 5) - hash) + char;
            hash = hash & hash; // Convert to 32bit integer
        }
        return Math.abs(hash);
    }
    
    const colorIndex = stringHash(name + email) % colors.length;
    const backgroundColor = colors[colorIndex];
    
    // Build UI Avatars API URL
    const params = new URLSearchParams({
        'name': initials,
        'background': backgroundColor,
        'color': 'ffffff',
        'size': size,
        'font-size': '0.6',
        'rounded': 'true',
        'bold': 'true'
    });
    
    return `https://ui-avatars.com/api/?${params.toString()}`;
}

/**
 * Helper function to escape HTML entities for use in template literals
 * Prevents XSS attacks and ensures special characters are properly displayed
 * 
 * @param {string} str - String to escape
 * @returns {string} - Escaped string safe for HTML insertion
 */
function escapeHtml(str) {
    if (str === null || str === undefined) {
        return '';
    }
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML.replace(/'/g, "\\'").replace(/"/g, '&quot;');
}

// Handle Enter key in sticker grid
document.addEventListener('DOMContentLoaded', function() {
    const assignModal = document.getElementById('assignStickerModal');
    if (assignModal) {
        assignModal.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                const selectedRadio = document.querySelector('input[name="sticker-selection"]:checked');
                if (selectedRadio) {
                    e.preventDefault();
                    submitPreAssignedSticker();
                }
            }
        });
    }
});

/**
 * Show consent reason modal
 */
function showConsentReasonModal() {
    const applicationId = window.currentApplicationId;
    if (!applicationId) {
        if (typeof toastr !== 'undefined') {
            toastr.error('No application selected');
        }
        return;
    }
    
    // Set application ID and clear previous reason
    document.getElementById('consent-application-id').value = applicationId;
    document.getElementById('consent-reason-input').value = '';
    
    // Get the consent modal element
    const consentModalEl = document.getElementById('consentReasonModal');
    
    // Create or get the modal instance with proper configuration
    let consentModal = bootstrap.Modal.getInstance(consentModalEl);
    if (!consentModal) {
        consentModal = new bootstrap.Modal(consentModalEl, {
            backdrop: 'static',
            keyboard: true
        });
    }
    
    // Adjust z-index to be higher than the application details modal
    consentModalEl.style.zIndex = '1060';
    
    // Show the consent reason modal
    consentModal.show();
    
    // Adjust backdrop z-index after modal is shown
    consentModalEl.addEventListener('shown.bs.modal', function () {
        // Find the backdrop and adjust its z-index
        const backdrops = document.querySelectorAll('.modal-backdrop');
        if (backdrops.length > 0) {
            const lastBackdrop = backdrops[backdrops.length - 1];
            lastBackdrop.style.zIndex = '1055';
        }
        
        // Focus on textarea
        document.getElementById('consent-reason-input').focus();
    }, { once: true });
}

/**
 * Submit consent request
 */
function submitConsentRequest() {
    const applicationId = document.getElementById('consent-application-id').value;
    const reason = document.getElementById('consent-reason-input').value.trim();
    
    // Reason is now optional - no validation needed
    
    // Show loading state
    const submitBtn = document.querySelector('#consentReasonModal .btn-info');
    const originalBtnText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Sending Request...';
    
    if (typeof toastr !== 'undefined') {
        toastr.info('Sending consent request...');
    }
    
    // Send request to backend
    fetch(BASE_URL + '/admin/vehicle-passes/request-edit-consent/' + applicationId, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            reason: reason
        })
    })
    .then(response => response.json())
    .then(data => {
        // Restore button state
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnText;
        
        if (data.success) {
            // Close the consent reason modal
            const consentModal = bootstrap.Modal.getInstance(document.getElementById('consentReasonModal'));
            consentModal.hide();
            
            // Show success message
            if (typeof toastr !== 'undefined') {
                toastr.success(data.message || 'Consent request sent successfully!');
            } else {
                alert(data.message || 'Consent request sent successfully!');
            }
            
            // Reload the applications table
            loadApplications();
            
            // Refresh the details modal if open
            const detailsModalElement = document.getElementById('applicationDetailsModal');
            const detailsModal = bootstrap.Modal.getInstance(detailsModalElement);
            if (detailsModal && detailsModalElement.classList.contains('show')) {
                setTimeout(() => {
                    viewApplication(applicationId);
                }, 400);
            }
        } else {
            if (typeof toastr !== 'undefined') {
                toastr.error(data.error || 'Failed to send consent request');
            } else {
                alert(data.error || 'Failed to send consent request');
            }
        }
    })
    .catch(error => {
        // Restore button state
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnText;
        
        console.error('Error sending consent request:', error);
        if (typeof toastr !== 'undefined') {
            toastr.error('Network error: ' + error.message);
        } else {
            alert('Network error: ' + error.message);
        }
    });
}

/**
 * Cancel consent request
 */
function cancelConsentRequest() {
    const applicationId = window.currentApplicationId;
    if (!applicationId) {
        if (typeof toastr !== 'undefined') {
            toastr.error('No application selected');
        }
        return;
    }
    
    // Confirm cancellation
    if (!confirm('Are you sure you want to cancel the consent request? The student will not be notified.')) {
        return;
    }
    
    // Show loading state
    const cancelBtn = document.getElementById('cancel-consent-btn');
    const originalBtnText = cancelBtn.innerHTML;
    cancelBtn.disabled = true;
    cancelBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Cancelling...';
    
    if (typeof toastr !== 'undefined') {
        toastr.info('Cancelling consent request...');
    }
    
    // Send request to backend
    fetch(BASE_URL + '/admin/vehicle-passes/cancel-consent-request/' + applicationId, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        // Restore button state
        cancelBtn.disabled = false;
        cancelBtn.innerHTML = originalBtnText;
        
        if (data.success) {
            // Show success message
            if (typeof toastr !== 'undefined') {
                toastr.success(data.message || 'Consent request cancelled successfully!');
            } else {
                alert(data.message || 'Consent request cancelled successfully!');
            }
            
            // Reload the applications table
            loadApplications();
            
            // Refresh the details modal if open
            const detailsModalElement = document.getElementById('applicationDetailsModal');
            const detailsModal = bootstrap.Modal.getInstance(detailsModalElement);
            if (detailsModal && detailsModalElement.classList.contains('show')) {
                setTimeout(() => {
                    viewApplication(applicationId);
                }, 400);
            }
        } else {
            if (typeof toastr !== 'undefined') {
                toastr.error(data.error || 'Failed to cancel consent request');
            } else {
                alert(data.error || 'Failed to cancel consent request');
            }
        }
    })
    .catch(error => {
        // Restore button state
        cancelBtn.disabled = false;
        cancelBtn.innerHTML = originalBtnText;
        
        console.error('Error cancelling consent request:', error);
        if (typeof toastr !== 'undefined') {
            toastr.error('Network error: ' + error.message);
        } else {
            alert('Network error: ' + error.message);
        }
    });
}

/**
 * Send vehicle pass to cashier for payment processing
 * Called from the table action buttons when OR number is not yet entered
 * 
 * @param {number} applicationId - The vehicle pass application ID
 */
function sendToCashier(applicationId) {
    if (!applicationId) {
        if (typeof toastr !== 'undefined') {
            toastr.error('No application selected');
        }
        return;
    }
    
    // Confirm action
    if (!confirm('Send this vehicle pass to cashier for payment processing?')) {
        return;
    }
    
    // Show loading toast
    if (typeof toastr !== 'undefined') {
        toastr.info('Sending to cashier...');
    }
    
    // Send request to backend
    fetch(BASE_URL + '/admin/vehicle-passes/send-to-cashier', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            application_id: applicationId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (typeof toastr !== 'undefined') {
                toastr.success(data.message || 'Vehicle pass sent to cashier successfully!');
            } else {
                alert(data.message || 'Vehicle pass sent to cashier successfully!');
            }
            
            // Reload the applications table
            loadApplications();
        } else {
            if (typeof toastr !== 'undefined') {
                toastr.error(data.message || 'Failed to send to cashier');
            } else {
                alert(data.message || 'Failed to send to cashier');
            }
        }
    })
    .catch(error => {
        console.error('Error sending to cashier:', error);
        if (typeof toastr !== 'undefined') {
            toastr.error('Network error: ' + error.message);
        } else {
            alert('Network error: ' + error.message);
        }
    });
}

/**
 * Clean up modal backdrop when closing modals
 * Fixes issue where black overlay remains after closing modal
 */
function cleanupModalBackdrop() {
    console.log('🧹 Cleaning up modal backdrops...');
    
    // Remove all modal backdrops
    const backdrops = document.querySelectorAll('.modal-backdrop');
    backdrops.forEach(backdrop => {
        backdrop.remove();
        console.log('✅ Removed modal backdrop');
    });
    
    // Remove modal-open class from body
    document.body.classList.remove('modal-open');
    
    // Reset body styles
    document.body.style.overflow = '';
    document.body.style.paddingRight = '';
    
    console.log('✅ Modal cleanup complete');
}

/**
 * Show full parking policy modal
 */
function showFullPolicyModal() {
    // Close the sticker modal if open
    const stickerModalEl = document.getElementById('assignStickerModal');
    const stickerModal = bootstrap.Modal.getInstance(stickerModalEl);
    if (stickerModal && stickerModalEl.classList.contains('show')) {
        stickerModal.hide();
    }
    
    // Small delay then show policy modal
    setTimeout(() => {
        const policyModal = new bootstrap.Modal(document.getElementById('fullPolicyModal'));
        policyModal.show();
    }, 300);
}

/**
 * Print the parking policy document
 */
function printPolicy() {
    const policyContent = document.querySelector('#fullPolicyModal .modal-body').innerHTML;
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>CSPC Vehicle Parking Policy & Guidelines</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
            <style>
                body { padding: 20px; font-size: 12px; }
                .badge { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
                @media print {
                    .badge { border: 1px solid #333 !important; }
                }
            </style>
        </head>
        <body>
            <div class="container">
                ${policyContent}
            </div>
            <script>window.onload = function() { window.print(); }<\/script>
        </body>
        </html>
    `);
    printWindow.document.close();
}

// Add event listener to all modals to cleanup on hide
document.addEventListener('DOMContentLoaded', function() {
    // Listen for all modal hide events
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        modal.addEventListener('hidden.bs.modal', function() {
            // Small delay to ensure Bootstrap cleanup is done first
            setTimeout(cleanupModalBackdrop, 100);
        });
    });
    
    console.log('✅ Modal cleanup listeners attached to', modals.length, 'modals');
});

console.log('Vehicle Pass Management scripts loaded successfully');
</script>
<?= $this->endSection() ?>