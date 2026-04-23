<?= $this->extend('layouts/admin/skydash_admin_layout') ?>

<?= $this->section('page_title') ?>Sticker Numbers Management<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
<li class="breadcrumb-item active">Sticker Numbers</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<style>
/* Applicant Type Tab Styling */
#applicantTypeTabs .nav-link {
    border: 1px solid #e2e8f0;
    margin-right: 5px;
    border-radius: 20px;
    font-size: 0.85rem;
    transition: all 0.2s ease;
}
#applicantTypeTabs .nav-link:hover {
    background-color: #f8f9fa;
    transform: translateY(-1px);
}
#applicantTypeTabs .nav-link.active {
    background-color: #4b49ac !important;
    border-color: #4b49ac !important;
    color: white !important;
}
#applicantTypeTabs .nav-link.active i {
    color: white !important;
}
</style>
<div class="row">
    <div class="col-md-12 grid-margin">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="card-title mb-0">Sticker Numbers Management</h4>
                        <p class="text-muted mt-1">View and manage all assigned vehicle pass stickers</p>
                    </div>
                    <div>
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="exportStickers()">
                            <i class="mdi mdi-download"></i> Export
                        </button>
                    </div>
                </div>
                
            </div>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row">
    <div class="col-xl-2 col-sm-6 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="mb-1">Total Stickers Assigned</h6>
                        <h3 class="text-primary mb-0" id="total-stickers">0</h3>
                    </div>
                    <div class="icon icon-box-primary">
                        <span class="mdi mdi-sticker icon-item"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-sm-6 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="mb-1">Active</h6>
                        <h3 class="text-success mb-0" id="active-stickers">0</h3>
                    </div>
                    <div class="icon icon-box-success">
                        <span class="mdi mdi-check-circle icon-item"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-sm-6 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="mb-1">Expired</h6>
                        <h3 class="text-warning mb-0" id="expired-stickers">0</h3>
                    </div>
                    <div class="icon icon-box-warning">
                        <span class="mdi mdi-alert icon-item"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-sm-6 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="mb-1">Students</h6>
                        <h3 class="text-info mb-0" id="student-stickers">0</h3>
                    </div>
                    <div class="icon icon-box-info">
                        <span class="mdi mdi-school icon-item"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-sm-6 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="mb-1">Employees</h6>
                        <h3 class="text-secondary mb-0" id="employee-stickers">0</h3>
                    </div>
                    <div class="icon icon-box-secondary">
                        <span class="mdi mdi-briefcase icon-item"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-sm-6 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="mb-1">Visitors</h6>
                        <h3 class="text-dark mb-0" id="visitor-stickers">0</h3>
                    </div>
                    <div class="icon icon-box-dark">
                        <span class="mdi mdi-account-multiple icon-item"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Pre-Assigned Sticker Inventory Section -->
<div class="row">
    <div class="col-md-12 grid-margin">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h4 class="card-title mb-0"><i class="mdi mdi-sticker-plus"></i> Pre-Assigned Sticker Inventory</h4>
                        <p class="text-muted mt-1">Manage sticker pool (SN00001 to SN99999)</p>
                    </div>
                    <div>
                        <button type="button" class="btn btn-info btn-sm" id="bulkPrintQRBtn" onclick="bulkPrintSelectedQR()" style="display: none;">
                            <i class="mdi mdi-printer"></i> Print Selected (<span id="selectedCount">0</span>)
                        </button>
                        <button type="button" class="btn btn-primary btn-sm" onclick="$('#addSingleStickerModal').modal('show')">
                            <i class="mdi mdi-plus"></i> Add Single
                        </button>
                        <button type="button" class="btn btn-success btn-sm" onclick="$('#addBulkStickersModal').modal('show')">
                            <i class="mdi mdi-plus-box-multiple"></i> Add Bulk
                        </button>
                    </div>
                </div>
                
                <!-- Pre-Assigned Stats Cards -->
                <div class="row mb-3">
                    <div class="col-md-2">
                        <div class="p-3 bg-light rounded text-center">
                            <h5 class="mb-1 text-primary" id="pre-total">0</h5>
                            <small class="text-muted">Total Pool</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="p-3 bg-success bg-opacity-10 rounded text-center">
                            <h5 class="mb-1 text-success" id="pre-available">0</h5>
                            <small class="text-muted">Available</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="p-3 bg-info bg-opacity-10 rounded text-center">
                            <h5 class="mb-1 text-info" id="pre-assigned">0</h5>
                            <small class="text-muted">Assigned</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="p-3 bg-warning bg-opacity-10 rounded text-center">
                            <h5 class="mb-1 text-warning" id="pre-returned">0</h5>
                            <small class="text-muted">Returned</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="p-3 bg-danger bg-opacity-10 rounded text-center">
                            <h5 class="mb-1 text-danger" id="pre-damaged">0</h5>
                            <small class="text-muted">Damaged</small>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="p-3 bg-dark bg-opacity-10 rounded text-center">
                            <h5 class="mb-1 text-dark" id="pre-lost">0</h5>
                            <small class="text-muted">Lost</small>
                        </div>
                    </div>
                </div>
                
                <!-- Applicant Type Stats -->
                <div class="row mb-3">
                    <div class="col-12">
                        <div class="d-flex justify-content-center gap-4">
                            <div class="text-center px-4 py-2 border rounded bg-white">
                                <span class="badge badge-primary mb-1">Employee</span>
                                <div><strong id="pre-employee-available">0</strong> / <span id="pre-employee-total">0</span></div>
                                <small class="text-muted">Available / Total</small>
                            </div>
                            <div class="text-center px-4 py-2 border rounded bg-white">
                                <span class="badge badge-info mb-1">Student</span>
                                <div><strong id="pre-student-available">0</strong> / <span id="pre-student-total">0</span></div>
                                <small class="text-muted">Available / Total</small>
                            </div>
                            <div class="text-center px-4 py-2 border rounded bg-white">
                                <span class="badge badge-secondary mb-1">Visitor</span>
                                <div><strong id="pre-visitor-available">0</strong> / <span id="pre-visitor-total">0</span></div>
                                <small class="text-muted">Available / Total</small>
                            </div>
                            <div class="text-center px-4 py-2 border rounded bg-white" id="pre-unassigned-container" style="display: none;">
                                <span class="badge badge-warning mb-1">Unassigned Type</span>
                                <div><strong id="pre-unassigned-total">0</strong></div>
                                <small class="text-muted">Legacy</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Filter Tabs -->
                <div class="row mb-3">
                    <div class="col-12">
                        <!-- Status Filter Tabs -->
                        <ul class="nav nav-tabs mb-3" id="preAssignedTabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" href="javascript:void(0);" onclick="filterPreAssigned('all')">All</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="javascript:void(0);" onclick="filterPreAssigned('available')">Available</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="javascript:void(0);" onclick="filterPreAssigned('assigned')">Assigned</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="javascript:void(0);" onclick="filterPreAssigned('returned')">Returned</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="javascript:void(0);" onclick="filterPreAssigned('damaged')">Damaged/Lost</a>
                            </li>
                        </ul>
                        
                        <!-- Applicant Type Filter Tabs -->
                        <div class="d-flex align-items-center">
                            <span class="text-muted mr-2"><small>Filter by Type:</small></span>
                            <ul class="nav nav-pills" id="applicantTypeTabs" role="tablist">
                                <li class="nav-item">
                                    <a class="nav-link active py-1 px-3" href="javascript:void(0);" onclick="filterByApplicantTypeTab('all')">
                                        <i class="mdi mdi-account-group-outline"></i> All Types
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link py-1 px-3" href="javascript:void(0);" onclick="filterByApplicantTypeTab('employee')" style="color: #ff9800;">
                                        <i class="mdi mdi-briefcase"></i> Employee
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link py-1 px-3" href="javascript:void(0);" onclick="filterByApplicantTypeTab('student')" style="color: #2196F3;">
                                        <i class="mdi mdi-school"></i> Student
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link py-1 px-3" href="javascript:void(0);" onclick="filterByApplicantTypeTab('visitor')" style="color: #9c27b0;">
                                        <i class="mdi mdi-account-multiple"></i> Visitor
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link py-1 px-3 text-muted" href="javascript:void(0);" onclick="filterByApplicantTypeTab('unassigned')">
                                        <i class="mdi mdi-help-circle"></i> Unassigned
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <!-- Pre-Assigned Stickers Table -->
                <div class="table-responsive">
                    <table class="table table-hover table-sm">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 40px;"><input type="checkbox" id="selectAllStickers" onclick="toggleSelectAll(this)" title="Select All"></th>
                                <th>Sticker #</th>
                                <th>For Type</th>
                                <th>QR Code</th>
                                <th>Status</th>
                                <th>Assigned To</th>
                                <th>Application #</th>
                                <th>Assigned Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="pre-assigned-tbody">
                            <tr>
                                <td colspan="9" class="text-center py-4">
                                    <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                                    <span class="ms-2 text-muted">Loading pre-assigned stickers...</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination Controls -->
                <div class="d-flex justify-content-between align-items-center mt-3" id="pagination-controls" style="display: none !important;">
                    <div>
                        <span class="text-muted" id="pagination-info">Showing 0 of 0 stickers</span>
                    </div>
                    <div>
                        <nav>
                            <ul class="pagination pagination-sm mb-0">
                                <li class="page-item" id="page-first">
                                    <a class="page-link" href="#" onclick="goToPage(1); return false;">First</a>
                                </li>
                                <li class="page-item" id="page-prev">
                                    <a class="page-link" href="#" onclick="goToPage(currentPage - 1); return false;">Previous</a>
                                </li>
                                <li class="page-item disabled">
                                    <span class="page-link" id="page-current">Page 1 of 1</span>
                                </li>
                                <li class="page-item" id="page-next">
                                    <a class="page-link" href="#" onclick="goToPage(currentPage + 1); return false;">Next</a>
                                </li>
                                <li class="page-item" id="page-last">
                                    <a class="page-link" href="#" onclick="goToPage(totalPages); return false;">Last</a>
                                </li>
                            </ul>
                        </nav>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Stickers Table -->
<div class="row">
    <div class="col-md-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">Assigned Stickers</h4>
                
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Sticker Number</th>
                                <th>Application Number</th>
                                <th>Applicant Name</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Assigned Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="stickers-tbody">
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="sr-only">Loading...</span>
                                    </div>
                                    <p class="text-muted mt-2">Loading stickers...</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>


<!-- Admin Remove Sticker Modal -->
<div class="modal fade" id="adminRemoveStickerModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">
                    <i class="mdi mdi-alert-circle"></i> Remove Vehicle Pass Sticker
                </h5>
                <button type="button" class="close text-white" onclick="$('#adminRemoveStickerModal').modal('hide')" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <i class="mdi mdi-information"></i>
                    <strong>Warning:</strong> This sticker will be removed and returned to inventory.
                </div>
                
                <div class="card mb-3">
                    <div class="card-body p-3">
                        <div class="row">
                            <div class="col-6">
                                <small class="text-muted">Sticker Number</small>
                                <p class="mb-1"><strong id="modalAdminStickerNumber">-</strong></p>
                            </div>
                            <div class="col-6">
                                <small class="text-muted">Application #</small>
                                <p class="mb-1"><strong id="modalAdminAppNumber">-</strong></p>
                            </div>
                        </div>
                        <hr class="my-2">
                        <div class="row">
                            <div class="col-12">
                                <small class="text-muted">Student</small>
                                <p class="mb-1" id="modalAdminStudentName">-</p>
                            </div>
                            <div class="col-12">
                                <small class="text-muted">Vehicle</small>
                                <p class="mb-0" id="modalAdminVehicleInfo">-</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <form id="adminRemoveStickerForm">
                    <input type="hidden" id="adminRemoveVehiclePassId" name="vehicle_pass_id">
                    <div class="form-group">
                        <label for="adminRemovalReason">Reason for Removal <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="adminRemovalReason" name="removal_reason" rows="3" 
                                  required minlength="10" 
                                  placeholder="Provide detailed reason for removing this sticker (minimum 10 characters)..."></textarea>
                        <small class="form-text text-muted">Minimum 10 characters required</small>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" onclick="$('#adminRemoveStickerModal').modal('hide')">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmAdminRemoveBtn" onclick="confirmAdminRemoveSticker()">
                    <i class="mdi mdi-check"></i> Confirm Removal
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Request Edit Consent Modal -->
<div class="modal fade" id="consentReasonModal" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <div class="d-flex align-items-center">
                    <div class="bg-white bg-opacity-20 rounded p-2 me-3">
                        <i class="mdi mdi-account-check text-white"></i>
                    </div>
                    <div>
                        <h5 class="modal-title mb-0" id="consentReasonModalLabel">Request Edit Consent</h5>
                        <p class="small mb-0 text-white-50">Explain why you need to edit the sticker number</p>
                    </div>
                </div>
                <button type="button" class="close text-white" onclick="$('#consentReasonModal').modal('hide')" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            
            <div class="modal-body">
                <div class="alert alert-info mb-3">
                    <i class="mdi mdi-information-outline me-2"></i>
                    The student will receive a notification and must approve before you can edit the sticker number.
                </div>
                
                <form id="consentReasonForm">
                    <input type="hidden" id="consent-vehicle-pass-id" value="">
                    <div class="form-group">
                        <label for="consent-reason-input" class="form-label">
                            <i class="mdi mdi-text"></i> Reason for Edit
                            <span class="text-muted">(Optional)</span>
                        </label>
                        <textarea 
                            class="form-control" 
                            id="consent-reason-input" 
                            rows="4" 
                            placeholder="Optionally explain why the sticker number needs to be edited..."
                            maxlength="500"></textarea>
                        <small class="form-text text-muted">
                            <i class="mdi mdi-information"></i> Optional: Provide additional context for the student.
                        </small>
                    </div>
                </form>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-light" onclick="$('#consentReasonModal').modal('hide')">
                    <i class="mdi mdi-close"></i> Cancel
                </button>
                <button type="button" class="btn btn-info" onclick="submitConsentRequest()">
                    <i class="mdi mdi-send"></i> Send Request
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Sticker Modal -->
<div class="modal fade" id="editStickerModal" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header" id="editStickerModalHeader" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                <div class="d-flex align-items-center w-100">
                    <div class="rounded-circle d-flex align-items-center justify-content-center mr-3" style="width: 50px; height: 50px; background: rgba(255,255,255,0.2);">
                        <i class="mdi mdi-sticker-emoji text-white" style="font-size: 24px;" id="editStickerTypeIcon"></i>
                    </div>
                    <div class="flex-grow-1">
                        <h5 class="modal-title mb-0 text-white font-weight-bold">Edit Sticker Number</h5>
                        <p class="small mb-0 text-white-50" id="editStickerSubtitle">Select a new sticker from available pool</p>
                    </div>
                    <div id="editStickerTypeBadge" class="mr-3">
                        <!-- Type badge will be inserted here -->
                    </div>
                </div>
                <button type="button" class="close text-white" onclick="$('#editStickerModal').modal('hide')" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            
            <div class="modal-body">
                <!-- Application Info Card -->
                <div class="card mb-3" id="editStickerAppInfo" style="border-left: 4px solid #f59e0b;">
                    <div class="card-body py-3">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center mr-3" style="width: 40px; height: 40px; background: #f3f4f6;">
                                        <i class="mdi mdi-file-document text-primary"></i>
                                    </div>
                                    <div>
                                        <small class="text-muted d-block">Application</small>
                                        <strong id="edit-app-number" class="text-dark">-</strong>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center mr-3" style="width: 40px; height: 40px; background: #f3f4f6;">
                                        <i class="mdi mdi-account text-info" id="editApplicantIcon"></i>
                                    </div>
                                    <div>
                                        <small class="text-muted d-block" id="editApplicantTypeLabel">Applicant</small>
                                        <strong id="edit-student-name" class="text-dark">-</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <form id="editStickerForm">
                    <input type="hidden" id="edit-vehicle-pass-id" value="">
                    <input type="hidden" id="edit-sticker-input" value="">
                    
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label class="form-label text-muted small mb-2">Current Sticker Number</label>
                            <div class="position-relative">
                                <input type="text" class="form-control form-control-lg text-center font-weight-bold" id="current-sticker-number" readonly style="background-color: #fee2e2; border-color: #fca5a5; color: #dc2626; letter-spacing: 2px;">
                                <div class="position-absolute" style="top: 50%; right: 15px; transform: translateY(-50%);">
                                    <i class="mdi mdi-close-circle text-danger"></i>
                                </div>
                            </div>
                            <small class="text-muted">This sticker will be returned to pool</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small mb-2">New Sticker Number <span class="text-danger">*</span></label>
                            <div class="position-relative">
                                <input type="text" class="form-control form-control-lg text-center font-weight-bold" id="selected-new-sticker" readonly placeholder="Select from below" style="background-color: #dcfce7; border-color: #86efac; color: #16a34a; letter-spacing: 2px;">
                                <div class="position-absolute" style="top: 50%; right: 15px; transform: translateY(-50%);">
                                    <i class="mdi mdi-check-circle text-success" id="newStickerCheckIcon" style="display: none;"></i>
                                </div>
                            </div>
                            <small class="text-muted">Click a sticker below to select</small>
                        </div>
                    </div>
                </form>
                
                <!-- Available Stickers Grid -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-light py-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center">
                                <i class="mdi mdi-sticker-check-outline mr-2" style="font-size: 20px;" id="availableStickersIcon"></i>
                                <h6 class="mb-0 font-weight-bold">Available Stickers</h6>
                                <span class="badge ml-2" id="edit-available-badge" style="background: #f59e0b; color: white;">Loading...</span>
                            </div>
                            <small class="text-muted" id="edit-available-count">Loading...</small>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- 4x4 Grid of Available Stickers -->
                        <div id="edit-sticker-grid" class="row">
                            <div class="col-12 text-center py-4">
                                <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                                <span class="ml-2 text-muted">Loading available stickers...</span>
                            </div>
                        </div>
                        
                        <!-- Pagination -->
                        <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top" id="edit-sticker-pagination">
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="edit-prev-page" onclick="editStickerPrevPage()" disabled>
                                <i class="mdi mdi-chevron-left"></i> Previous
                            </button>
                            <span class="badge badge-light px-3 py-2" id="edit-page-info">Page 1</span>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="edit-next-page" onclick="editStickerNextPage()">
                                Next <i class="mdi mdi-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-light px-4" onclick="$('#editStickerModal').modal('hide')">
                    <i class="mdi mdi-close"></i> Cancel
                </button>
                <button type="button" class="btn px-4" id="edit-submit-btn" onclick="submitEditSticker()" disabled style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white;">
                    <i class="mdi mdi-check"></i> Update Sticker
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Renew Sticker Modal -->
<div class="modal fade" id="renewStickerModal" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <div class="d-flex align-items-center">
                    <div class="bg-white bg-opacity-20 rounded p-2 me-3">
                        <i class="mdi mdi-autorenew text-white"></i>
                    </div>
                    <div>
                        <h5 class="modal-title mb-0">Renew Vehicle Pass Sticker</h5>
                        <p class="small mb-0 text-white-50">Update validity dates for the sticker</p>
                    </div>
                </div>
                <button type="button" class="close text-white" onclick="$('#renewStickerModal').modal('hide')" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            
            <div class="modal-body">
                <div class="card mb-3">
                    <div class="card-body p-3">
                        <div class="row">
                            <div class="col-6">
                                <small class="text-muted">Sticker Number</small>
                                <p class="mb-1"><strong id="renewStickerNumber">-</strong></p>
                            </div>
                            <div class="col-6">
                                <small class="text-muted">Application #</small>
                                <p class="mb-1"><strong id="renewAppNumber">-</strong></p>
                            </div>
                        </div>
                        <hr class="my-2">
                        <div class="row">
                            <div class="col-12">
                                <small class="text-muted">Student</small>
                                <p class="mb-1" id="renewStudentName">-</p>
                            </div>
                            <div class="col-12">
                                <small class="text-muted">Current Validity</small>
                                <p class="mb-0" id="renewCurrentValidity">-</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <form id="renewStickerForm">
                    <input type="hidden" id="renew-vehicle-pass-id" value="">
                    
                    <div class="form-group">
                        <label for="renew-valid-from">
                            <i class="mdi mdi-calendar-start"></i> Valid From <span class="text-danger">*</span>
                        </label>
                        <input 
                            type="date" 
                            class="form-control" 
                            id="renew-valid-from" 
                            name="valid_from"
                            required>
                        <small class="form-text text-muted">Start date of the renewed validity period</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="renew-valid-until">
                            <i class="mdi mdi-calendar-end"></i> Valid Until <span class="text-danger">*</span>
                        </label>
                        <input 
                            type="date" 
                            class="form-control" 
                            id="renew-valid-until" 
                            name="valid_until"
                            required>
                        <small class="form-text text-muted">End date of the renewed validity period</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="renew-notes">
                            <i class="mdi mdi-note-text"></i> Renewal Notes
                            <span class="text-muted">(Optional)</span>
                        </label>
                        <textarea 
                            class="form-control" 
                            id="renew-notes" 
                            name="renewal_notes"
                            rows="2"
                            placeholder="Optional notes about this renewal..."
                            maxlength="255"></textarea>
                    </div>
                </form>
                
                <div class="alert alert-info mb-0">
                    <i class="mdi mdi-information"></i>
                    <strong>Note:</strong> The student will be notified about the sticker renewal via email and in-app notification.
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-light" onclick="$('#renewStickerModal').modal('hide')">
                    <i class="mdi mdi-close"></i> Cancel
                </button>
                <button type="button" class="btn btn-success" id="confirmRenewBtn" onclick="submitRenewSticker()">
                    <i class="mdi mdi-check"></i> Renew Sticker
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Add Single Sticker Modal -->
<div class="modal fade" id="addSingleStickerModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="mdi mdi-plus"></i> Add Single Sticker</h5>
                <button type="button" class="close text-white" onclick="$('#addSingleStickerModal').modal('hide')" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="addSingleStickerForm">
                    <!-- Applicant Type Selection with Logos -->
                    <div class="form-group">
                        <label class="form-label mb-3">Select Applicant Type <span class="text-danger">*</span></label>
                        <div class="row">
                            <div class="col-4">
                                <div class="card type-card border-2" id="single-type-employee" onclick="selectSingleType('employee')" style="cursor: pointer; transition: all 0.3s ease;">
                                    <div class="card-body text-center py-3 px-2">
                                        <div class="rounded-circle mx-auto d-flex align-items-center justify-content-center mb-2" style="width: 55px; height: 55px; background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%); box-shadow: 0 4px 12px rgba(255, 152, 0, 0.3);">
                                            <i class="mdi mdi-briefcase text-white" style="font-size: 26px;"></i>
                                        </div>
                                        <h6 class="mb-1 font-weight-bold" style="font-size: 0.85rem;">Employee</h6>
                                        <small class="text-muted d-block" style="font-size: 0.65rem;">@cspc.edu.ph</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="card type-card border-2" id="single-type-student" onclick="selectSingleType('student')" style="cursor: pointer; transition: all 0.3s ease;">
                                    <div class="card-body text-center py-3 px-2">
                                        <div class="rounded-circle mx-auto d-flex align-items-center justify-content-center mb-2" style="width: 55px; height: 55px; background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%); box-shadow: 0 4px 12px rgba(33, 150, 243, 0.3);">
                                            <i class="mdi mdi-school text-white" style="font-size: 26px;"></i>
                                        </div>
                                        <h6 class="mb-1 font-weight-bold" style="font-size: 0.85rem;">Student</h6>
                                        <small class="text-muted d-block" style="font-size: 0.65rem;">@my.cspc.edu.ph</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="card type-card border-2" id="single-type-visitor" onclick="selectSingleType('visitor')" style="cursor: pointer; transition: all 0.3s ease;">
                                    <div class="card-body text-center py-3 px-2">
                                        <div class="rounded-circle mx-auto d-flex align-items-center justify-content-center mb-2" style="width: 55px; height: 55px; background: linear-gradient(135deg, #9c27b0 0%, #7b1fa2 100%); box-shadow: 0 4px 12px rgba(156, 39, 176, 0.3);">
                                            <i class="mdi mdi-account-group text-white" style="font-size: 26px;"></i>
                                        </div>
                                        <h6 class="mb-1 font-weight-bold" style="font-size: 0.85rem;">Visitor</h6>
                                        <small class="text-muted d-block" style="font-size: 0.65rem;">Other emails</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" id="single-applicant-type" required>
                        <div class="text-center mt-2">
                            <small class="text-danger" id="single-type-error" style="display: none;">Please select an applicant type</small>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="form-group">
                        <label for="single-sticker-number"><i class="mdi mdi-sticker"></i> Sticker Number <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-lg text-center font-weight-bold" id="single-sticker-number" 
                               placeholder="SN00001" pattern="^SN[0-9]{5}$" required
                               style="text-transform: uppercase; letter-spacing: 2px; font-size: 1.25rem;">
                        <small class="form-text text-muted">Format: SN followed by 5 digits (SN00001 to SN99999)</small>
                    </div>
                    <div class="form-group">
                        <label for="single-sticker-notes"><i class="mdi mdi-note-text"></i> Notes (Optional)</label>
                        <textarea class="form-control" id="single-sticker-notes" rows="2" 
                                  placeholder="Optional notes..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" onclick="$('#addSingleStickerModal').modal('hide')">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="addSingleSticker()">
                    <i class="mdi mdi-plus"></i> Add Sticker
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Add Bulk Stickers Modal -->
<div class="modal fade" id="addBulkStickersModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="mdi mdi-plus-box-multiple"></i> Add Bulk Stickers</h5>
                <button type="button" class="close text-white" onclick="$('#addBulkStickersModal').modal('hide')" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info mb-4">
                    <i class="mdi mdi-information"></i> Add multiple stickers at once. Maximum 1000 stickers per batch.
                    <br><small><strong>Note:</strong> If a sticker number already exists in another type pool, it will be skipped automatically.</small>
                </div>
                <form id="addBulkStickersForm">
                    <!-- Applicant Type Selection with Logos -->
                    <div class="form-group">
                        <label class="form-label mb-3"><i class="mdi mdi-account-circle"></i> Select Applicant Type <span class="text-danger">*</span></label>
                        <div class="row justify-content-center">
                            <div class="col-md-4 col-sm-4 mb-3">
                                <div class="card type-card h-100 border-2" id="bulk-type-employee" onclick="selectBulkType('employee')" style="cursor: pointer; transition: all 0.3s ease;">
                                    <div class="card-body text-center py-4">
                                        <div class="rounded-circle mx-auto d-flex align-items-center justify-content-center mb-3" style="width: 70px; height: 70px; background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%); box-shadow: 0 6px 20px rgba(255, 152, 0, 0.35);">
                                            <i class="mdi mdi-briefcase text-white" style="font-size: 32px;"></i>
                                        </div>
                                        <h5 class="mb-2 font-weight-bold">Employee</h5>
                                        <span class="badge badge-warning px-3 py-1">@cspc.edu.ph</span>
                                        <p class="text-muted mb-0 mt-2" style="font-size: 0.8rem;">Faculty & Staff</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 col-sm-4 mb-3">
                                <div class="card type-card h-100 border-2" id="bulk-type-student" onclick="selectBulkType('student')" style="cursor: pointer; transition: all 0.3s ease;">
                                    <div class="card-body text-center py-4">
                                        <div class="rounded-circle mx-auto d-flex align-items-center justify-content-center mb-3" style="width: 70px; height: 70px; background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%); box-shadow: 0 6px 20px rgba(33, 150, 243, 0.35);">
                                            <i class="mdi mdi-school text-white" style="font-size: 32px;"></i>
                                        </div>
                                        <h5 class="mb-2 font-weight-bold">Student</h5>
                                        <span class="badge badge-info px-3 py-1">@my.cspc.edu.ph</span>
                                        <p class="text-muted mb-0 mt-2" style="font-size: 0.8rem;">Enrolled Students</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 col-sm-4 mb-3">
                                <div class="card type-card h-100 border-2" id="bulk-type-visitor" onclick="selectBulkType('visitor')" style="cursor: pointer; transition: all 0.3s ease;">
                                    <div class="card-body text-center py-4">
                                        <div class="rounded-circle mx-auto d-flex align-items-center justify-content-center mb-3" style="width: 70px; height: 70px; background: linear-gradient(135deg, #9c27b0 0%, #7b1fa2 100%); box-shadow: 0 6px 20px rgba(156, 39, 176, 0.35);">
                                            <i class="mdi mdi-account-group text-white" style="font-size: 32px;"></i>
                                        </div>
                                        <h5 class="mb-2 font-weight-bold">Visitor</h5>
                                        <span class="badge badge-secondary px-3 py-1">Other emails</span>
                                        <p class="text-muted mb-0 mt-2" style="font-size: 0.8rem;">External Guests</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" id="bulk-applicant-type" required>
                        <div class="text-center mt-2">
                            <small class="text-danger" id="bulk-type-error" style="display: none;">Please select an applicant type</small>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="bulk-start-number"><i class="mdi mdi-ray-start"></i> Start Number <span class="text-danger">*</span></label>
                                <div class="input-group input-group-lg">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text font-weight-bold">SN</span>
                                    </div>
                                    <input type="number" class="form-control text-center font-weight-bold" id="bulk-start-number" 
                                           min="1" max="99999" placeholder="00001" required style="font-size: 1.1rem;">
                                </div>
                                <small class="form-text text-muted">e.g., 1 for SN00001</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="bulk-end-number"><i class="mdi mdi-ray-end"></i> End Number <span class="text-danger">*</span></label>
                                <div class="input-group input-group-lg">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text font-weight-bold">SN</span>
                                    </div>
                                    <input type="number" class="form-control text-center font-weight-bold" id="bulk-end-number" 
                                           min="1" max="99999" placeholder="00100" required style="font-size: 1.1rem;">
                                </div>
                                <small class="form-text text-muted">e.g., 100 for SN00100</small>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label><i class="mdi mdi-eye"></i> Range Preview</label>
                        <div class="p-3 bg-light rounded text-center border" id="bulk-range-preview" style="font-size: 1.1rem;">
                            <span class="text-muted">Enter numbers to preview range</span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="bulk-sticker-notes"><i class="mdi mdi-note-text"></i> Notes (Optional)</label>
                        <textarea class="form-control" id="bulk-sticker-notes" rows="2" 
                                  placeholder="Optional notes for all stickers in this batch..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" onclick="$('#addBulkStickersModal').modal('hide')">Cancel</button>
                <button type="button" class="btn btn-success btn-lg" onclick="addBulkStickers()">
                    <i class="mdi mdi-plus-box-multiple"></i> Add Stickers
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Mark Sticker Status Modal -->
<div class="modal fade" id="markStatusModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title"><i class="mdi mdi-alert-circle"></i> Update Sticker Status</h5>
                <button type="button" class="close" onclick="$('#markStatusModal').modal('hide')" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Change status for sticker: <strong id="mark-sticker-number"></strong></p>
                <input type="hidden" id="mark-sticker-id">
                <div class="form-group">
                    <label>New Status <span class="text-danger">*</span></label>
                    <select class="form-control" id="mark-new-status">
                        <option value="available">Available</option>
                        <option value="damaged">Damaged</option>
                        <option value="lost">Lost</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Reason (Optional)</label>
                    <textarea class="form-control" id="mark-reason" rows="2" placeholder="Reason for status change..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" onclick="$('#markStatusModal').modal('hide')">Cancel</button>
                <button type="button" class="btn btn-warning" onclick="submitMarkStatus()">
                    <i class="mdi mdi-check"></i> Update Status
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Universal Alert Modal -->
<div class="modal fade" id="alertModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header" id="alertModalHeader">
                <h5 class="modal-title" id="alertModalTitle">
                    <i class="mdi" id="alertModalIcon"></i> <span id="alertModalTitleText">Alert</span>
                </h5>
                <button type="button" class="close" onclick="$('#alertModal').modal('hide')" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="text-center py-3">
                    <div id="alertModalIconLarge" class="mb-3">
                        <i class="mdi mdi-check-circle text-success" style="font-size: 64px;"></i>
                    </div>
                    <p class="mb-0" id="alertModalMessage" style="font-size: 1.1rem;">Message here</p>
                </div>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-primary px-4" id="alertModalOkBtn" onclick="$('#alertModal').modal('hide')">OK</button>
            </div>
        </div>
    </div>
</div>

<!-- Universal Confirm Modal -->
<div class="modal fade" id="confirmModal" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header" id="confirmModalHeader">
                <h5 class="modal-title" id="confirmModalTitle">
                    <i class="mdi mdi-help-circle"></i> <span id="confirmModalTitleText">Confirm</span>
                </h5>
                <button type="button" class="close" onclick="$('#confirmModal').modal('hide')" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="text-center py-3">
                    <div id="confirmModalIconLarge" class="mb-3">
                        <i class="mdi mdi-help-circle text-warning" style="font-size: 64px;"></i>
                    </div>
                    <p class="mb-0" id="confirmModalMessage" style="font-size: 1.1rem;">Are you sure?</p>
                </div>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-light px-4" id="confirmModalCancelBtn">Cancel</button>
                <button type="button" class="btn btn-primary px-4" id="confirmModalOkBtn">Confirm</button>
            </div>
        </div>
    </div>
</div>

<!-- Universal Prompt Modal -->
<div class="modal fade" id="promptModal" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="promptModalTitle">
                    <i class="mdi mdi-pencil"></i> <span id="promptModalTitleText">Input Required</span>
                </h5>
                <button type="button" class="close text-white" onclick="$('#promptModal').modal('hide')" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p id="promptModalMessage" class="mb-3">Please enter a value:</p>
                <textarea class="form-control" id="promptModalInput" rows="3" placeholder="Enter your response..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" id="promptModalCancelBtn">Cancel</button>
                <button type="button" class="btn btn-info" id="promptModalOkBtn">Submit</button>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script>
let currentPreAssignedFilter = 'all';
let currentApplicantTypeFilter = 'all';

// Selected type variables
let selectedSingleType = '';
let selectedBulkType = '';

// Next available sticker numbers by type
let nextStickerNumbers = {
    employee: { next_number: 1, last_sticker: null },
    student: { next_number: 1, last_sticker: null },
    visitor: { next_number: 1, last_sticker: null }
};

// ==========================================
// MODAL ALERT/CONFIRM/PROMPT SYSTEM
// ==========================================

/**
 * Show a beautiful modal alert (replaces native alert())
 * @param {string} message - The message to display
 * @param {string} type - 'success', 'error', 'warning', 'info'
 * @param {string} title - Optional custom title
 * @param {function} callback - Optional callback after modal closes
 */
function showAlert(message, type = 'info', title = null, callback = null) {
    const modal = $('#alertModal');
    const header = document.getElementById('alertModalHeader');
    const icon = document.getElementById('alertModalIcon');
    const iconLarge = document.getElementById('alertModalIconLarge');
    const titleText = document.getElementById('alertModalTitleText');
    const messageEl = document.getElementById('alertModalMessage');
    const okBtn = document.getElementById('alertModalOkBtn');
    
    // Configure based on type
    const configs = {
        success: {
            headerClass: 'bg-success text-white',
            icon: 'mdi-check-circle',
            iconColor: 'text-success',
            title: title || 'Success',
            btnClass: 'btn-success'
        },
        error: {
            headerClass: 'bg-danger text-white',
            icon: 'mdi-alert-circle',
            iconColor: 'text-danger',
            title: title || 'Error',
            btnClass: 'btn-danger'
        },
        warning: {
            headerClass: 'bg-warning text-dark',
            icon: 'mdi-alert',
            iconColor: 'text-warning',
            title: title || 'Warning',
            btnClass: 'btn-warning'
        },
        info: {
            headerClass: 'bg-info text-white',
            icon: 'mdi-information',
            iconColor: 'text-info',
            title: title || 'Information',
            btnClass: 'btn-info'
        }
    };
    
    const config = configs[type] || configs.info;
    
    // Apply styles
    header.className = 'modal-header ' + config.headerClass;
    icon.className = 'mdi ' + config.icon;
    iconLarge.innerHTML = `<i class="mdi ${config.icon} ${config.iconColor}" style="font-size: 64px;"></i>`;
    titleText.textContent = config.title;
    messageEl.innerHTML = message;
    okBtn.className = 'btn px-4 ' + config.btnClass;
    
    // Store callback for use when modal closes
    window._alertModalCallback = callback;
    
    // Remove old handlers and set new one
    modal.off('hidden.bs.modal').on('hidden.bs.modal', function() {
        if (window._alertModalCallback) {
            window._alertModalCallback();
            window._alertModalCallback = null;
        }
    });
    
    modal.modal('show');
}

/**
 * Show a beautiful modal confirm (replaces native confirm())
 * @param {string} message - The message to display
 * @param {function} onConfirm - Callback when confirmed
 * @param {function} onCancel - Optional callback when cancelled
 * @param {object} options - Optional settings {title, type, confirmText, cancelText}
 */
function showConfirm(message, onConfirm, onCancel = null, options = {}) {
    const modal = $('#confirmModal');
    const header = document.getElementById('confirmModalHeader');
    const iconLarge = document.getElementById('confirmModalIconLarge');
    const titleText = document.getElementById('confirmModalTitleText');
    const messageEl = document.getElementById('confirmModalMessage');
    const okBtn = document.getElementById('confirmModalOkBtn');
    const cancelBtn = document.getElementById('confirmModalCancelBtn');
    
    const type = options.type || 'warning';
    
    // Configure based on type
    const configs = {
        warning: {
            headerClass: 'bg-warning text-dark',
            icon: 'mdi-help-circle',
            iconColor: 'text-warning',
            title: options.title || 'Confirm Action',
            btnClass: 'btn-warning'
        },
        danger: {
            headerClass: 'bg-danger text-white',
            icon: 'mdi-alert-circle',
            iconColor: 'text-danger',
            title: options.title || 'Are You Sure?',
            btnClass: 'btn-danger'
        },
        info: {
            headerClass: 'bg-info text-white',
            icon: 'mdi-help-circle',
            iconColor: 'text-info',
            title: options.title || 'Confirm',
            btnClass: 'btn-info'
        },
        success: {
            headerClass: 'bg-success text-white',
            icon: 'mdi-check-circle',
            iconColor: 'text-success',
            title: options.title || 'Confirm',
            btnClass: 'btn-success'
        }
    };
    
    const config = configs[type] || configs.warning;
    
    // Apply styles
    header.className = 'modal-header ' + config.headerClass;
    iconLarge.innerHTML = `<i class="mdi ${config.icon} ${config.iconColor}" style="font-size: 64px;"></i>`;
    titleText.textContent = config.title;
    messageEl.innerHTML = message;
    okBtn.className = 'btn px-4 ' + config.btnClass;
    okBtn.textContent = options.confirmText || 'Confirm';
    cancelBtn.textContent = options.cancelText || 'Cancel';
    
    // Store callbacks
    window._confirmModalOnConfirm = onConfirm;
    window._confirmModalOnCancel = onCancel;
    window._confirmModalConfirmed = false;
    
    // Remove old handlers and add new ones
    $(okBtn).off('click').on('click', function() {
        window._confirmModalConfirmed = true;
        modal.modal('hide');
    });
    
    $(cancelBtn).off('click').on('click', function() {
        window._confirmModalConfirmed = false;
        modal.modal('hide');
    });
    
    modal.off('hidden.bs.modal').on('hidden.bs.modal', function() {
        if (window._confirmModalConfirmed && window._confirmModalOnConfirm) {
            window._confirmModalOnConfirm();
        } else if (!window._confirmModalConfirmed && window._confirmModalOnCancel) {
            window._confirmModalOnCancel();
        }
        // Clean up
        window._confirmModalOnConfirm = null;
        window._confirmModalOnCancel = null;
    });
    
    modal.modal('show');
}

/**
 * Show a beautiful modal prompt (replaces native prompt())
 * @param {string} message - The prompt message
 * @param {function} onSubmit - Callback with input value when submitted
 * @param {function} onCancel - Optional callback when cancelled
 * @param {object} options - Optional settings {title, placeholder, defaultValue}
 */
function showPrompt(message, onSubmit, onCancel = null, options = {}) {
    const modal = $('#promptModal');
    const titleText = document.getElementById('promptModalTitleText');
    const messageEl = document.getElementById('promptModalMessage');
    const inputEl = document.getElementById('promptModalInput');
    const okBtn = document.getElementById('promptModalOkBtn');
    const cancelBtn = document.getElementById('promptModalCancelBtn');
    
    titleText.textContent = options.title || 'Input Required';
    messageEl.textContent = message;
    inputEl.placeholder = options.placeholder || 'Enter your response...';
    inputEl.value = options.defaultValue || '';
    okBtn.textContent = options.submitText || 'Submit';
    
    // Store callbacks
    window._promptModalOnSubmit = onSubmit;
    window._promptModalOnCancel = onCancel;
    window._promptModalSubmitted = false;
    window._promptModalValue = '';
    
    // Remove old handlers and add new ones
    $(okBtn).off('click').on('click', function() {
        window._promptModalSubmitted = true;
        window._promptModalValue = inputEl.value.trim();
        modal.modal('hide');
    });
    
    $(cancelBtn).off('click').on('click', function() {
        window._promptModalSubmitted = false;
        modal.modal('hide');
    });
    
    modal.off('hidden.bs.modal').on('hidden.bs.modal', function() {
        if (window._promptModalSubmitted && window._promptModalOnSubmit) {
            window._promptModalOnSubmit(window._promptModalValue);
        } else if (!window._promptModalSubmitted && window._promptModalOnCancel) {
            window._promptModalOnCancel();
        }
        // Clean up
        window._promptModalOnSubmit = null;
        window._promptModalOnCancel = null;
    });
    
    modal.modal('show');
    
    // Focus input after modal shows
    modal.off('shown.bs.modal').on('shown.bs.modal', function() {
        inputEl.focus();
    });
}

// ==========================================
// END MODAL SYSTEM
// ==========================================

document.addEventListener('DOMContentLoaded', function() {
    console.log('[PRE-ASSIGNED] Page loaded, initializing...');
    loadStickers();
    loadStats();
    loadPreAssignedStickers();
    loadPreAssignedStats();
    loadNextStickerNumbers(); // Load next available numbers for each type
    
    // Bulk range preview
    document.getElementById('bulk-start-number').addEventListener('input', updateBulkPreview);
    document.getElementById('bulk-end-number').addEventListener('input', updateBulkPreview);
    
    // Reset type selection when modals are hidden
    $('#addSingleStickerModal').on('hidden.bs.modal', function() {
        resetSingleTypeSelection();
    });
    $('#addBulkStickersModal').on('hidden.bs.modal', function() {
        resetBulkTypeSelection();
    });
    
    // Reload next numbers when modals are shown
    $('#addSingleStickerModal').on('shown.bs.modal', function() {
        loadNextStickerNumbers();
    });
    $('#addBulkStickersModal').on('shown.bs.modal', function() {
        loadNextStickerNumbers();
    });
});

// ==========================================
// TYPE CARD SELECTION FUNCTIONS
// ==========================================

/**
 * Load next available sticker numbers for each type
 */
function loadNextStickerNumbers() {
    console.log('[NEXT-NUMBERS] Loading next available sticker numbers...');
    
    fetch('<?= base_url('admin/sticker-numbers/next-numbers') ?>', {
        method: 'GET',
        headers: { 'Content-Type': 'application/json' }
    })
    .then(response => response.json())
    .then(data => {
        console.log('[NEXT-NUMBERS] Received:', data);
        if (data.success && data.next_numbers) {
            nextStickerNumbers = data.next_numbers;
            updateTypeCardsWithNextNumbers();
        }
    })
    .catch(error => {
        console.error('[NEXT-NUMBERS] Error loading:', error);
    });
}

/**
 * Update type cards to show next available number and range info
 */
function updateTypeCardsWithNextNumbers() {
    // Update Single Sticker Modal cards
    ['employee', 'student', 'visitor'].forEach(type => {
        const info = nextStickerNumbers[type];
        if (!info) return;
        
        const singleCard = document.getElementById('single-type-' + type);
        const bulkCard = document.getElementById('bulk-type-' + type);
        
        // Create/update info badge for single card
        if (singleCard) {
            let infoEl = singleCard.querySelector('.next-number-info');
            if (!infoEl) {
                infoEl = document.createElement('div');
                infoEl.className = 'next-number-info mt-1';
                singleCard.querySelector('.card-body').appendChild(infoEl);
            }
            
            if (info.pool_exhausted) {
                infoEl.innerHTML = `<span class="badge badge-danger" style="font-size: 0.65rem;">Pool Full!</span>`;
            } else if (info.next_sticker) {
                infoEl.innerHTML = `<span class="badge badge-light" style="font-size: 0.65rem;">Next: ${info.next_sticker}</span>`;
            } else {
                infoEl.innerHTML = `<span class="badge badge-light" style="font-size: 0.65rem;">Start: SN00001</span>`;
            }
        }
        
        // Create/update info badge for bulk card
        if (bulkCard) {
            let infoEl = bulkCard.querySelector('.next-number-info');
            if (!infoEl) {
                infoEl = document.createElement('div');
                infoEl.className = 'next-number-info mt-2';
                bulkCard.querySelector('.card-body').appendChild(infoEl);
            }
            
            if (info.pool_exhausted) {
                infoEl.innerHTML = `<small class="text-danger"><i class="mdi mdi-alert-circle"></i> No available numbers!</small>`;
            } else if (info.last_sticker) {
                infoEl.innerHTML = `
                    <small class="d-block text-success"><i class="mdi mdi-arrow-right-bold"></i> Last: <strong>${info.last_sticker}</strong></small>
                    <small class="d-block text-primary"><i class="mdi mdi-plus-circle"></i> Start from: <strong>${info.next_number}</strong></small>
                `;
            } else {
                infoEl.innerHTML = `<small class="text-muted"><i class="mdi mdi-information"></i> No stickers yet - Start from 1</small>`;
            }
        }
    });
    
    // Update global info if available
    if (nextStickerNumbers._global) {
        const globalInfo = nextStickerNumbers._global;
        console.log('[NEXT-NUMBERS] Global stats - Used:', globalInfo.total_used, 'Available:', globalInfo.total_available);
    }
}

/**
 * Select applicant type for single sticker
 */
function selectSingleType(type) {
    selectedSingleType = type;
    document.getElementById('single-applicant-type').value = type;
    document.getElementById('single-type-error').style.display = 'none';
    
    // Reset all cards
    ['employee', 'student', 'visitor'].forEach(t => {
        const card = document.getElementById('single-type-' + t);
        if (card) {
            card.classList.remove('border-primary', 'border-info', 'border-secondary', 'shadow');
            card.style.transform = 'scale(1)';
            card.style.borderWidth = '1px';
        }
    });
    
    // Highlight selected card
    const selectedCard = document.getElementById('single-type-' + type);
    if (selectedCard) {
        const borderColor = type === 'employee' ? 'border-warning' : 
                           type === 'student' ? 'border-info' : 'border-secondary';
        selectedCard.classList.add(borderColor, 'shadow');
        selectedCard.style.transform = 'scale(1.05)';
        selectedCard.style.borderWidth = '3px';
    }
    
    // Auto-fill suggested sticker number
    const typeInfo = nextStickerNumbers[type];
    if (typeInfo && typeInfo.next_sticker) {
        document.getElementById('single-sticker-number').value = typeInfo.next_sticker;
        document.getElementById('single-sticker-number').focus();
    }
    
    console.log('[SINGLE-STICKER] Type selected:', type, 'Suggested:', typeInfo?.next_sticker);
}

/**
 * Reset single type selection
 */
function resetSingleTypeSelection() {
    selectedSingleType = '';
    document.getElementById('single-applicant-type').value = '';
    document.getElementById('single-sticker-number').value = '';
    document.getElementById('single-sticker-notes').value = '';
    document.getElementById('single-type-error').style.display = 'none';
    
    ['employee', 'student', 'visitor'].forEach(t => {
        const card = document.getElementById('single-type-' + t);
        if (card) {
            card.classList.remove('border-warning', 'border-info', 'border-secondary', 'shadow');
            card.style.transform = 'scale(1)';
            card.style.borderWidth = '1px';
        }
    });
}

/**
 * Select applicant type for bulk stickers
 */
function selectBulkType(type) {
    selectedBulkType = type;
    document.getElementById('bulk-applicant-type').value = type;
    document.getElementById('bulk-type-error').style.display = 'none';
    
    // Reset all cards
    ['employee', 'student', 'visitor'].forEach(t => {
        const card = document.getElementById('bulk-type-' + t);
        if (card) {
            card.classList.remove('border-warning', 'border-info', 'border-secondary', 'shadow-lg');
            card.style.transform = 'scale(1)';
            card.style.borderWidth = '1px';
        }
    });
    
    // Highlight selected card
    const selectedCard = document.getElementById('bulk-type-' + type);
    if (selectedCard) {
        const borderColor = type === 'employee' ? 'border-warning' : 
                           type === 'student' ? 'border-info' : 'border-secondary';
        selectedCard.classList.add(borderColor, 'shadow-lg');
        selectedCard.style.transform = 'scale(1.03)';
        selectedCard.style.borderWidth = '3px';
    }
    
    // Auto-fill start number based on next available for this type
    const typeInfo = nextStickerNumbers[type];
    if (typeInfo && typeInfo.next_number) {
        document.getElementById('bulk-start-number').value = typeInfo.next_number;
        document.getElementById('bulk-start-number').focus();
        // Trigger preview update
        updateBulkPreview();
    }
    
    console.log('[BULK-STICKER] Type selected:', type, 'Start from:', typeInfo?.next_number);
}

/**
 * Reset bulk type selection
 */
function resetBulkTypeSelection() {
    selectedBulkType = '';
    document.getElementById('bulk-applicant-type').value = '';
    document.getElementById('bulk-start-number').value = '';
    document.getElementById('bulk-end-number').value = '';
    document.getElementById('bulk-sticker-notes').value = '';
    document.getElementById('bulk-type-error').style.display = 'none';
    updateBulkPreview();
    
    ['employee', 'student', 'visitor'].forEach(t => {
        const card = document.getElementById('bulk-type-' + t);
        if (card) {
            card.classList.remove('border-warning', 'border-info', 'border-secondary', 'shadow-lg');
            card.style.transform = 'scale(1)';
            card.style.borderWidth = '1px';
        }
    });
}

// ==========================================
// PRE-ASSIGNED STICKER FUNCTIONS
// ==========================================

// Pagination variables
let currentPage = 1;
let totalPages = 1;

function loadPreAssignedStickers(status = '', page = 1, applicantType = '') {
    console.log('[PRE-ASSIGNED] Loading pre-assigned stickers, filter:', status || 'all', 'applicantType:', applicantType || 'all', 'page:', page);
    
    // Show loading in table
    const tbody = document.getElementById('pre-assigned-tbody');
    tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4"><div class="spinner-border spinner-border-sm text-primary" role="status"></div><span class="ms-2 text-muted">Loading...</span></td></tr>';
    
    let url = '<?= base_url('admin/sticker-numbers/pre-assigned') ?>?';
    if (status && status !== 'all') {
        url += 'status=' + status + '&';
    }
    if (applicantType && applicantType !== 'all') {
        url += 'applicant_type=' + applicantType + '&';
    }
    url += 'page=' + page;
    
    fetch(url, {
        method: 'GET',
        headers: { 'Content-Type': 'application/json' }
    })
    .then(response => response.json())
    .then(data => {
        console.log('[PRE-ASSIGNED] Data received:', data);
        if (data.success) {
            currentPage = data.pagination.page;
            totalPages = data.pagination.totalPages;
            renderPreAssignedTable(data.stickers);
            updatePaginationControls(data.pagination);
        } else {
            console.error('[PRE-ASSIGNED] Error:', data.message);
            tbody.innerHTML = '<tr><td colspan="9" class="text-center text-danger py-4">Error loading stickers</td></tr>';
        }
    })
    .catch(error => {
        console.error('[PRE-ASSIGNED] Fetch error:', error);
        tbody.innerHTML = '<tr><td colspan="9" class="text-center text-danger py-4">Error loading stickers</td></tr>';
    });
}

function goToPage(page) {
    if (page >= 1 && page <= totalPages) {
        loadPreAssignedStickers(
            currentPreAssignedFilter === 'all' ? '' : currentPreAssignedFilter, 
            page,
            currentApplicantTypeFilter === 'all' ? '' : currentApplicantTypeFilter
        );
    }
}

function updatePaginationControls(pagination) {
    const controls = document.getElementById('pagination-controls');
    const info = document.getElementById('pagination-info');
    const currentSpan = document.getElementById('page-current');
    const firstBtn = document.getElementById('page-first');
    const prevBtn = document.getElementById('page-prev');
    const nextBtn = document.getElementById('page-next');
    const lastBtn = document.getElementById('page-last');
    
    // Show pagination if there are items
    if (pagination.total > 0) {
        controls.style.display = 'flex';
        
        const start = ((pagination.page - 1) * pagination.perPage) + 1;
        const end = Math.min(pagination.page * pagination.perPage, pagination.total);
        
        info.textContent = `Showing ${start}-${end} of ${pagination.total} stickers`;
        currentSpan.textContent = `Page ${pagination.page} of ${pagination.totalPages}`;
        
        // Disable/enable buttons based on current page
        if (pagination.page <= 1) {
            firstBtn.classList.add('disabled');
            prevBtn.classList.add('disabled');
        } else {
            firstBtn.classList.remove('disabled');
            prevBtn.classList.remove('disabled');
        }
        
        if (pagination.page >= pagination.totalPages) {
            nextBtn.classList.add('disabled');
            lastBtn.classList.add('disabled');
        } else {
            nextBtn.classList.remove('disabled');
            lastBtn.classList.remove('disabled');
        }
    } else {
        controls.style.display = 'none';
    }
}

function loadPreAssignedStats() {
    console.log('[PRE-ASSIGNED] Loading pre-assigned stats...');
    
    fetch('<?= base_url('admin/sticker-numbers/pre-assigned-stats') ?>', {
        method: 'GET',
        headers: { 'Content-Type': 'application/json' }
    })
    .then(response => response.json())
    .then(data => {
        console.log('[PRE-ASSIGNED] Stats received:', data);
        if (data.success) {
            document.getElementById('pre-total').textContent = data.total || 0;
            document.getElementById('pre-available').textContent = data.available || 0;
            document.getElementById('pre-assigned').textContent = data.assigned || 0;
            document.getElementById('pre-returned').textContent = data.returned || 0;
            document.getElementById('pre-damaged').textContent = data.damaged || 0;
            document.getElementById('pre-lost').textContent = data.lost || 0;
            
            // Update type-specific stats
            if (data.by_type) {
                document.getElementById('pre-employee-total').textContent = data.by_type.employee?.total || 0;
                document.getElementById('pre-employee-available').textContent = data.by_type.employee?.available || 0;
                document.getElementById('pre-student-total').textContent = data.by_type.student?.total || 0;
                document.getElementById('pre-student-available').textContent = data.by_type.student?.available || 0;
                document.getElementById('pre-visitor-total').textContent = data.by_type.visitor?.total || 0;
                document.getElementById('pre-visitor-available').textContent = data.by_type.visitor?.available || 0;
                
                // Show unassigned container if there are legacy stickers
                const unassignedCount = data.by_type.unassigned || 0;
                document.getElementById('pre-unassigned-total').textContent = unassignedCount;
                document.getElementById('pre-unassigned-container').style.display = unassignedCount > 0 ? 'block' : 'none';
            }
        }
    })
    .catch(error => {
        console.error('[PRE-ASSIGNED] Stats error:', error);
    });
}

function renderPreAssignedTable(stickers) {
    const tbody = document.getElementById('pre-assigned-tbody');
    
    // Reset select all checkbox
    const selectAllCheckbox = document.getElementById('selectAllStickers');
    if (selectAllCheckbox) selectAllCheckbox.checked = false;
    updateBulkPrintButton();
    
    if (!stickers || stickers.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="9" class="text-center py-4">
                    <i class="mdi mdi-sticker-outline text-muted" style="font-size: 48px;"></i>
                    <p class="text-muted mt-2 mb-0">No pre-assigned stickers found</p>
                    <small class="text-muted">Click "Add Single" or "Add Bulk" to create stickers</small>
                </td>
            </tr>
        `;
        return;
    }
    
    let html = '';
    stickers.forEach(s => {
        const statusBadge = getPreAssignedStatusBadge(s.status);
        const typeBadge = getApplicantTypeBadge(s.applicant_type);
        const assignedTo = s.applicant_name || '-';
        const appNum = s.application_number || '-';
        const assignedDate = s.assigned_at ? formatDate(s.assigned_at) : '-';
        const qrUrl = '<?= base_url('admin/sticker-numbers/qr') ?>/' + s.sticker_number;
        
        html += `
            <tr>
                <td><input type="checkbox" class="sticker-checkbox" value="${s.sticker_number}" onclick="updateBulkPrintButton()"></td>
                <td><strong>${s.sticker_number}</strong></td>
                <td>${typeBadge}</td>
                <td>
                    <img src="${qrUrl}" alt="QR" style="width: 40px; height: 40px; cursor: pointer;" onclick="viewStickerQR('${s.sticker_number}')" title="Click to view/print QR code">
                </td>
                <td>${statusBadge}</td>
                <td>${assignedTo}</td>
                <td>${appNum}</td>
                <td>${assignedDate}</td>
                <td>${renderPreAssignedActions(s)}</td>
            </tr>
        `;
    });
    
    tbody.innerHTML = html;
}

function getApplicantTypeBadge(type) {
    const badges = {
        'employee': '<span class="badge badge-primary">Employee</span>',
        'student': '<span class="badge badge-info">Student</span>',
        'visitor': '<span class="badge badge-secondary">Visitor</span>'
    };
    return badges[type] || '<span class="badge badge-warning">Unassigned</span>';
}

function getPreAssignedStatusBadge(status) {
    const badges = {
        'available': '<span class="badge badge-success">Available</span>',
        'assigned': '<span class="badge badge-info">Assigned</span>',
        'returned': '<span class="badge badge-warning">Returned</span>',
        'damaged': '<span class="badge badge-danger">Damaged</span>',
        'lost': '<span class="badge badge-dark">Lost</span>'
    };
    return badges[status] || '<span class="badge badge-secondary">' + status + '</span>';
}

function renderPreAssignedActions(sticker) {
    let html = '';
    
    if (sticker.status === 'available') {
        html += `<button class="btn btn-sm btn-outline-warning" onclick="showMarkStatusModal(${sticker.id}, '${sticker.sticker_number}')"><i class="mdi mdi-alert"></i></button> `;
        html += `<button class="btn btn-sm btn-outline-danger" onclick="deletePreAssignedSticker(${sticker.id}, '${sticker.sticker_number}')"><i class="mdi mdi-delete"></i></button>`;
    } else if (sticker.status === 'assigned') {
        html += `<button class="btn btn-sm btn-outline-secondary" onclick="returnStickerToPool(${sticker.id}, '${sticker.sticker_number}')"><i class="mdi mdi-undo"></i> Return</button>`;
    } else if (sticker.status === 'returned' || sticker.status === 'damaged' || sticker.status === 'lost') {
        html += `<button class="btn btn-sm btn-outline-success" onclick="markStickerAvailable(${sticker.id}, '${sticker.sticker_number}')"><i class="mdi mdi-check"></i> Make Available</button>`;
    }
    
    return html;
}

function filterPreAssigned(status) {
    console.log('[PRE-ASSIGNED] Filtering by:', status);
    currentPreAssignedFilter = status;
    currentPage = 1; // Reset to page 1 when filtering
    
    // Update active tab
    document.querySelectorAll('#preAssignedTabs .nav-link').forEach(tab => {
        tab.classList.remove('active');
    });
    event.target.classList.add('active');
    
    loadPreAssignedStickers(
        status === 'all' ? '' : status, 
        1,
        currentApplicantTypeFilter === 'all' ? '' : currentApplicantTypeFilter
    );
}

function filterByApplicantTypeTab(type) {
    currentApplicantTypeFilter = type;
    currentPage = 1; // Reset to page 1 when filtering
    
    console.log('[PRE-ASSIGNED] Filtering by applicant type:', currentApplicantTypeFilter);
    
    // Update active tab
    document.querySelectorAll('#applicantTypeTabs .nav-link').forEach(tab => {
        tab.classList.remove('active');
    });
    event.target.closest('.nav-link').classList.add('active');
    
    loadPreAssignedStickers(
        currentPreAssignedFilter === 'all' ? '' : currentPreAssignedFilter, 
        1,
        currentApplicantTypeFilter === 'all' ? '' : currentApplicantTypeFilter
    );
}

function addSingleSticker() {
    const applicantType = document.getElementById('single-applicant-type').value;
    const stickerNumber = document.getElementById('single-sticker-number').value.trim().toUpperCase();
    const notes = document.getElementById('single-sticker-notes').value.trim();
    
    console.log('[PRE-ASSIGNED] Adding single sticker:', stickerNumber, 'type:', applicantType);
    
    if (!applicantType) {
        document.getElementById('single-type-error').style.display = 'block';
        return;
    }
    
    if (!stickerNumber.match(/^SN[0-9]{5}$/)) {
        showAlert('Invalid format. Use SN followed by 5 digits (e.g., SN00001)', 'error', 'Invalid Format');
        return;
    }
    
    fetch('<?= base_url('admin/sticker-numbers/add-single') ?>', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ 
            sticker_number: stickerNumber, 
            applicant_type: applicantType,
            notes: notes 
        })
    })
    .then(response => response.json())
    .then(data => {
        console.log('[PRE-ASSIGNED] Add single result:', data);
        if (data.success) {
            $('#addSingleStickerModal').modal('hide');
            resetSingleTypeSelection();
            loadPreAssignedStickers();
            loadPreAssignedStats();
            loadNextStickerNumbers(); // Reload next available numbers
            showAlert(data.message, 'success', 'Sticker Added');
        } else {
            showAlert(data.message || 'Failed to add sticker', 'error', 'Failed');
        }
    })
    .catch(error => {
        console.error('[PRE-ASSIGNED] Add single error:', error);
        showAlert('Error adding sticker. Please try again.', 'error', 'Error');
    });
}

function addBulkStickers() {
    const applicantType = document.getElementById('bulk-applicant-type').value;
    const startNumber = parseInt(document.getElementById('bulk-start-number').value);
    const endNumber = parseInt(document.getElementById('bulk-end-number').value);
    const notes = document.getElementById('bulk-sticker-notes').value.trim();
    
    console.log('[PRE-ASSIGNED] Adding bulk stickers:', startNumber, 'to', endNumber, 'type:', applicantType);
    
    if (!applicantType) {
        document.getElementById('bulk-type-error').style.display = 'block';
        return;
    }
    
    if (isNaN(startNumber) || isNaN(endNumber) || startNumber < 1 || endNumber > 99999) {
        showAlert('Please enter valid start and end numbers (1-99999)', 'error', 'Invalid Numbers');
        return;
    }
    
    if (startNumber > endNumber) {
        showAlert('Start number must be less than or equal to end number', 'error', 'Invalid Range');
        return;
    }
    
    const count = endNumber - startNumber + 1;
    if (count > 1000) {
        showAlert('Maximum 1000 stickers per batch. You selected ' + count + ' stickers.', 'warning', 'Too Many Stickers');
        return;
    }
    
    const typeLabel = applicantType.charAt(0).toUpperCase() + applicantType.slice(1);
    const confirmMessage = `
        <div class="text-left">
            <p><strong>Add ${count} stickers to ${typeLabel} pool?</strong></p>
            <div class="bg-light p-3 rounded mb-3">
                <div class="row">
                    <div class="col-6">
                        <small class="text-muted">Range Start</small>
                        <div><strong>SN${String(startNumber).padStart(5, '0')}</strong></div>
                    </div>
                    <div class="col-6">
                        <small class="text-muted">Range End</small>
                        <div><strong>SN${String(endNumber).padStart(5, '0')}</strong></div>
                    </div>
                </div>
            </div>
            <small class="text-muted"><i class="mdi mdi-information"></i> If any sticker number already exists, it will be skipped automatically.</small>
        </div>
    `;
    
    showConfirm(confirmMessage, function() {
        // Proceed with adding stickers
        fetch('<?= base_url('admin/sticker-numbers/add-bulk') ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ 
                start_number: startNumber, 
                end_number: endNumber, 
                applicant_type: applicantType,
                notes: notes 
            })
        })
        .then(response => response.json())
        .then(data => {
            console.log('[PRE-ASSIGNED] Add bulk result:', data);
            if (data.success) {
                $('#addBulkStickersModal').modal('hide');
                resetBulkTypeSelection();
                loadPreAssignedStickers();
                loadPreAssignedStats();
                loadNextStickerNumbers(); // Reload next available numbers
                
                // Show appropriate alert based on what happened
                if (data.added === 0 && data.skipped > 0) {
                    // All skipped - show warning
                    showAlert(data.message, 'warning', 'No Stickers Added');
                } else if (data.added > 0 && data.skipped > 0) {
                    // Some added, some skipped - show info
                    showAlert(data.message, 'info', 'Stickers Added');
                } else {
                    // All added successfully
                    showAlert(data.message, 'success', 'Stickers Added');
                }
            } else {
                showAlert(data.message || 'Failed to add stickers', 'error', 'Failed');
            }
        })
        .catch(error => {
            console.error('[PRE-ASSIGNED] Add bulk error:', error);
            showAlert('Error adding stickers. Please try again.', 'error', 'Error');
        });
    }, null, {
        title: 'Add Bulk Stickers',
        type: 'success',
        confirmText: 'Add Stickers',
        cancelText: 'Cancel'
    });
}

function updateBulkPreview() {
    const start = parseInt(document.getElementById('bulk-start-number').value) || 0;
    const end = parseInt(document.getElementById('bulk-end-number').value) || 0;
    const preview = document.getElementById('bulk-range-preview');
    
    if (start > 0 && end > 0 && start <= end) {
        const count = end - start + 1;
        preview.innerHTML = `<strong>SN${String(start).padStart(5, '0')}</strong> to <strong>SN${String(end).padStart(5, '0')}</strong> <span class="badge badge-primary ml-2">${count} stickers</span>`;
    } else {
        preview.innerHTML = '<span class="text-muted">Enter valid numbers to preview range</span>';
    }
}

function showMarkStatusModal(stickerId, stickerNumber) {
    document.getElementById('mark-sticker-id').value = stickerId;
    document.getElementById('mark-sticker-number').textContent = stickerNumber;
    document.getElementById('mark-new-status').value = 'damaged';
    document.getElementById('mark-reason').value = '';
    $('#markStatusModal').modal('show');
}

function submitMarkStatus() {
    const stickerId = document.getElementById('mark-sticker-id').value;
    const newStatus = document.getElementById('mark-new-status').value;
    const reason = document.getElementById('mark-reason').value.trim();
    
    console.log('[PRE-ASSIGNED] Marking sticker status:', stickerId, newStatus);
    
    fetch('<?= base_url('admin/sticker-numbers/mark-status') ?>', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ sticker_id: stickerId, status: newStatus, reason: reason })
    })
    .then(response => response.json())
    .then(data => {
        console.log('[PRE-ASSIGNED] Mark status result:', data);
        if (data.success) {
            $('#markStatusModal').modal('hide');
            loadPreAssignedStickers(currentPreAssignedFilter);
            loadPreAssignedStats();
            showAlert(data.message, 'success', 'Status Updated');
        } else {
            showAlert(data.message || 'Failed to update status', 'error', 'Update Failed');
        }
    })
    .catch(error => {
        console.error('[PRE-ASSIGNED] Mark status error:', error);
        showAlert('Error updating status. Please try again.', 'error', 'Error');
    });
}

function markStickerAvailable(stickerId, stickerNumber) {
    showConfirm(
        `Mark sticker <strong>${stickerNumber}</strong> as available?`,
        function() {
            fetch('<?= base_url('admin/sticker-numbers/mark-status') ?>', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ sticker_id: stickerId, status: 'available', reason: 'Restored to available pool' })
            })
            .then(response => response.json())
            .then(data => {
                console.log('[PRE-ASSIGNED] Mark available result:', data);
                if (data.success) {
                    loadPreAssignedStickers(currentPreAssignedFilter);
                    loadPreAssignedStats();
                    showAlert(data.message, 'success', 'Sticker Available');
                } else {
                    showAlert(data.message || 'Failed to update status', 'error', 'Update Failed');
                }
            })
            .catch(error => console.error('[PRE-ASSIGNED] Error:', error));
        },
        null,
        { title: 'Make Sticker Available', type: 'success', confirmText: 'Yes, Make Available' }
    );
}

function returnStickerToPool(stickerId, stickerNumber) {
    showPrompt(
        `Enter reason for returning sticker ${stickerNumber} to pool:`,
        function(reason) {
            fetch('<?= base_url('admin/sticker-numbers/return-to-pool') ?>', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ sticker_id: stickerId, reason: reason })
            })
            .then(response => response.json())
            .then(data => {
                console.log('[PRE-ASSIGNED] Return to pool result:', data);
                if (data.success) {
                    loadPreAssignedStickers(currentPreAssignedFilter);
                    loadPreAssignedStats();
                    loadStickers();
                    loadStats();
                    showAlert(data.message, 'success', 'Sticker Returned');
                } else {
                    showAlert(data.message || 'Failed to return sticker', 'error', 'Return Failed');
                }
            })
            .catch(error => console.error('[PRE-ASSIGNED] Error:', error));
        },
        null,
        { title: 'Return Sticker', placeholder: 'Reason for returning sticker...' }
    );
}

function deletePreAssignedSticker(stickerId, stickerNumber) {
    showConfirm(
        `<div class="text-center">
            <p>Delete sticker <strong>${stickerNumber}</strong> from inventory?</p>
            <div class="alert alert-danger py-2 mb-0">
                <small><i class="mdi mdi-alert"></i> This action cannot be undone!</small>
            </div>
        </div>`,
        function() {
            fetch('<?= base_url('admin/sticker-numbers/delete-pre-assigned') ?>', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ sticker_id: stickerId })
            })
            .then(response => response.json())
            .then(data => {
                console.log('[PRE-ASSIGNED] Delete result:', data);
                if (data.success) {
                    loadPreAssignedStickers(currentPreAssignedFilter);
                    loadPreAssignedStats();
                    showAlert(data.message, 'success', 'Sticker Deleted');
                } else {
                    showAlert(data.message || 'Failed to delete sticker', 'error', 'Delete Failed');
                }
            })
            .catch(error => console.error('[PRE-ASSIGNED] Error:', error));
        },
        null,
        { title: 'Delete Sticker', type: 'danger', confirmText: 'Yes, Delete It' }
    );
}

// ==========================================
// EXISTING STICKER FUNCTIONS
// ==========================================

function loadStickers() {
    fetch('<?= base_url('admin/sticker-numbers/data') ?>', {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            renderStickersTable(data.stickers);
        }
    })
    .catch(error => {
        console.error('Error loading stickers:', error);
    });
}

function renderStickersTable(stickers) {
    const tbody = document.getElementById('stickers-tbody');
    
    if (stickers.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="7" class="text-center py-5">
                    <p class="text-muted">No stickers assigned yet</p>
                </td>
            </tr>
        `;
        return;
    }
    
    let html = '';
    stickers.forEach(sticker => {
        const statusBadge = getStatusBadge(sticker.status);
        const applicantName = sticker.applicant_name || 'N/A';
        
        html += `
            <tr>
                <td><strong>${sticker.sticker_number}</strong></td>
                <td>${sticker.application_number}</td>
                <td>${applicantName}</td>
                <td><span class="badge badge-info">${sticker.applicant_type}</span></td>
                <td>${statusBadge}</td>
                <td>${formatDate(sticker.created_at)}</td>
                <td>
                    ${renderActionButtons(sticker)}
                </td>
            </tr>
        `;
    });
    
    tbody.innerHTML = html;
}

function loadStats() {
    fetch('<?= base_url('admin/sticker-numbers/stats') ?>', {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('total-stickers').textContent = data.total_stickers;
            document.getElementById('active-stickers').textContent = data.active_stickers;
            document.getElementById('expired-stickers').textContent = data.expired_stickers;
            document.getElementById('student-stickers').textContent = data.student_stickers;
            document.getElementById('employee-stickers').textContent = data.employee_stickers;
            document.getElementById('visitor-stickers').textContent = data.visitor_stickers;
        }
    })
    .catch(error => {
        console.error('Error loading stats:', error);
    });
}

function getStatusBadge(status) {
    const badges = {
        'approved': '<span class="badge badge-success">Approved</span>',
        'pending': '<span class="badge badge-warning">Pending</span>',
        'rejected': '<span class="badge badge-danger">Rejected</span>'
    };
    return badges[status] || '<span class="badge badge-secondary">' + status + '</span>';
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString() + ' ' + date.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
}

function exportStickers() {
    window.open('<?= base_url('admin/sticker-numbers/export') ?>', '_blank');
}



// Admin remove sticker modal functions
function showAdminRemoveModal(sticker) {
    document.getElementById('adminRemoveVehiclePassId').value = sticker.id;
    document.getElementById('modalAdminStickerNumber').textContent = sticker.sticker_number;
    document.getElementById('modalAdminAppNumber').textContent = sticker.application_number;
    document.getElementById('modalAdminStudentName').textContent = sticker.student_name || 'N/A';
    document.getElementById('modalAdminVehicleInfo').textContent = 
        `Application: ${sticker.application_number} (${sticker.applicant_type})`;
    document.getElementById('adminRemovalReason').value = '';
    
    $('#adminRemoveStickerModal').modal('show');
}

function confirmAdminRemoveSticker() {
    const vehiclePassId = document.getElementById('adminRemoveVehiclePassId').value;
    const removalReason = document.getElementById('adminRemovalReason').value.trim();
    
    if (removalReason.length < 10) {
        showAlert('Please provide a reason for removal (minimum 10 characters)', 'warning', 'Reason Required');
        return;
    }
    
    const confirmBtn = document.getElementById('confirmAdminRemoveBtn');
    const originalContent = confirmBtn.innerHTML;
    
    // Disable button and show loading
    confirmBtn.disabled = true;
    confirmBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Removing...';
    
    // Get CSRF token from meta tag or form
    const csrfToken = document.querySelector('meta[name="X-CSRF-TOKEN"]')?.content || '';
    
    // Send removal request
    fetch('<?= base_url('admin/sticker-numbers/remove') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: new URLSearchParams({
            'vehicle_pass_id': vehiclePassId,
            'removal_reason': removalReason
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            $('#adminRemoveStickerModal').modal('hide');
            
            // Show success message
            showAlert(data.message || 'Sticker removed successfully!', 'success', 'Sticker Removed');
            
            // Reload tables
            loadStickers();
            loadStats();
        } else {
            showAlert(data.message || 'Failed to remove sticker. Please try again.', 'error', 'Removal Failed');
            
            // Restore button
            confirmBtn.disabled = false;
            confirmBtn.innerHTML = originalContent;
        }
    })
    .catch(error => {
        console.error('Error removing sticker:', error);
        showAlert('An error occurred while removing the sticker. Please try again.', 'error', 'Error');
        
        // Restore button
        confirmBtn.disabled = false;
        confirmBtn.innerHTML = originalContent;
    });
}

// Edit sticker modal functions
function renderActionButtons(sticker) {
    const consentStatus = sticker.edit_consent_status;
    let buttonsHtml = '';
    
    // Always add Renew button first (available for all stickers with assigned numbers)
    buttonsHtml += `
        <button type="button" class="btn btn-sm btn-success me-1" 
                onclick='showRenewStickerModal(${JSON.stringify(sticker)})'>
            <i class="mdi mdi-autorenew"></i> Renew
        </button>
    `;
    
    if (!consentStatus || consentStatus === null) {
        // No consent request - show "Request Edit" button
        buttonsHtml += `
            <button type="button" class="btn btn-sm btn-primary me-1" 
                    onclick='requestEditConsent(${sticker.id}, "${sticker.application_number}")'>
                <i class="mdi mdi-shield-check"></i> Request Edit
            </button>
            <button type="button" class="btn btn-sm btn-danger" 
                    onclick='showAdminRemoveModal(${JSON.stringify(sticker)})'>
                <i class="mdi mdi-delete"></i> Remove
            </button>
        `;
    } else if (consentStatus === 'pending') {
        // Pending consent - show badge and cancel button, NO Remove button
        buttonsHtml += `
            <span class="badge badge-warning me-1">Pending Consent</span>
            <button type="button" class="btn btn-sm btn-secondary" 
                    onclick='cancelConsentRequest(${sticker.id}, "${sticker.application_number}")'>
                <i class="mdi mdi-close"></i> Cancel Request
            </button>
        `;
    } else if (consentStatus === 'granted') {
        // Consent granted - ALWAYS show "Edit Sticker" button
        // Admin can edit multiple times as long as consent is granted
        // Also show informational badge if sticker proof needs re-upload
        if (sticker.sticker_was_edited) {
            buttonsHtml += `<span class="badge badge-info me-1" title="Student needs to re-upload sticker placement proof">Awaiting Proof</span>`;
        }
        buttonsHtml += `
            <button type="button" class="btn btn-sm btn-warning me-1" 
                    onclick='showEditStickerModal(${JSON.stringify(sticker)})'>
                <i class="mdi mdi-pencil"></i> Edit Sticker
            </button>
            <button type="button" class="btn btn-sm btn-danger" 
                    onclick='showAdminRemoveModal(${JSON.stringify(sticker)})'>
                <i class="mdi mdi-delete"></i> Remove
            </button>
        `;
    } else if (consentStatus === 'denied') {
        // Consent denied - show "Request Again" button
        buttonsHtml += `
            <span class="badge badge-danger me-1">Denied</span>
            <button type="button" class="btn btn-sm btn-warning me-1" 
                    onclick='requestEditConsent(${sticker.id}, "${sticker.application_number}")'>
                <i class="mdi mdi-refresh"></i> Request Again
            </button>
            <button type="button" class="btn btn-sm btn-danger" 
                    onclick='showAdminRemoveModal(${JSON.stringify(sticker)})'>
                <i class="mdi mdi-delete"></i> Remove
            </button>
        `;
    }
    
    return buttonsHtml;
}



function cancelConsentRequest(vehiclePassId, applicationNumber) {
    showConfirm(
        `Cancel edit consent request for application <strong>${applicationNumber}</strong>?<br><br><small class="text-muted">This will remove the pending consent request.</small>`,
        function() {
            // Send cancel request
            fetch('<?= base_url('admin/sticker-numbers/cancel-consent-request/') ?>' + vehiclePassId, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert(data.message || 'Consent request cancelled successfully!', 'success', 'Request Cancelled');
                    // Reload stickers table to show updated status
                    loadStickers();
                } else {
                    showAlert(data.message || 'Failed to cancel consent request.', 'error', 'Cancel Failed');
                }
            })
            .catch(error => {
                console.error('Error canceling consent request:', error);
                showAlert('An error occurred while canceling the consent request.', 'error', 'Error');
            });
        },
        null,
        { title: 'Cancel Consent Request', type: 'warning', confirmText: 'Yes, Cancel It' }
    );
}

// Edit sticker grid variables
let editStickerCurrentPage = 1;
let editStickerPerPage = 16; // 4x4 grid
let editAvailableStickers = [];
let selectedNewSticker = null;
let editStickerApplicantType = null; // Track applicant type for filtering

// Type styling configurations
const typeStyles = {
    employee: {
        gradient: 'linear-gradient(135deg, #ff9800 0%, #f57c00 100%)',
        color: '#ff9800',
        bgColor: '#fff3e0',
        borderColor: '#ffcc80',
        icon: 'mdi-briefcase',
        label: 'Employee',
        badgeClass: 'badge-warning'
    },
    student: {
        gradient: 'linear-gradient(135deg, #2196F3 0%, #1976D2 100%)',
        color: '#2196F3',
        bgColor: '#e3f2fd',
        borderColor: '#90caf9',
        icon: 'mdi-school',
        label: 'Student',
        badgeClass: 'badge-info'
    },
    visitor: {
        gradient: 'linear-gradient(135deg, #9c27b0 0%, #7b1fa2 100%)',
        color: '#9c27b0',
        bgColor: '#f3e5f5',
        borderColor: '#ce93d8',
        icon: 'mdi-account-group',
        label: 'Visitor',
        badgeClass: 'badge-secondary'
    }
};

function showEditStickerModal(sticker) {
    // Verify consent is granted before showing modal (extra safety check)
    if (sticker.edit_consent_status !== 'granted') {
        alert('Student consent must be granted before editing sticker number.');
        return;
    }
    
    document.getElementById('edit-vehicle-pass-id').value = sticker.id;
    document.getElementById('edit-app-number').textContent = sticker.application_number;
    document.getElementById('edit-student-name').textContent = sticker.student_name || 'N/A';
    document.getElementById('current-sticker-number').value = sticker.sticker_number;
    document.getElementById('edit-sticker-input').value = '';
    document.getElementById('selected-new-sticker').value = '';
    document.getElementById('selected-new-sticker').placeholder = 'Select from below';
    document.getElementById('edit-submit-btn').disabled = true;
    document.getElementById('newStickerCheckIcon').style.display = 'none';
    
    // Reset pagination
    editStickerCurrentPage = 1;
    selectedNewSticker = null;
    
    // Store the applicant type to filter available stickers
    editStickerApplicantType = sticker.applicant_type;
    console.log('[EDIT-STICKER] Applicant type:', editStickerApplicantType);
    
    // Get type styling
    const typeStyle = typeStyles[editStickerApplicantType] || typeStyles.visitor;
    const typeLabel = typeStyle.label;
    
    // Update modal header styling based on type
    const modalHeader = document.getElementById('editStickerModalHeader');
    modalHeader.style.background = typeStyle.gradient;
    
    // Update header icon
    const headerIcon = document.getElementById('editStickerTypeIcon');
    headerIcon.className = 'mdi ' + typeStyle.icon + ' text-white';
    headerIcon.style.fontSize = '24px';
    
    // Update subtitle
    document.getElementById('editStickerSubtitle').textContent = 
        `Select a new ${typeLabel} sticker from available pool`;
    
    // Update type badge in header
    document.getElementById('editStickerTypeBadge').innerHTML = 
        `<span class="badge ${typeStyle.badgeClass} px-3 py-2" style="font-size: 14px;">
            <i class="mdi ${typeStyle.icon} mr-1"></i>${typeLabel}
        </span>`;
    
    // Update app info card styling
    document.getElementById('editStickerAppInfo').style.borderLeftColor = typeStyle.color;
    
    // Update applicant type label and icon
    document.getElementById('editApplicantTypeLabel').textContent = typeLabel;
    const applicantIcon = document.getElementById('editApplicantIcon');
    applicantIcon.className = 'mdi ' + typeStyle.icon;
    applicantIcon.style.color = typeStyle.color;
    
    // Update available stickers section styling
    const availableBadge = document.getElementById('edit-available-badge');
    availableBadge.style.background = typeStyle.color;
    availableBadge.textContent = typeLabel;
    
    const availableIcon = document.getElementById('availableStickersIcon');
    availableIcon.style.color = typeStyle.color;
    
    // Update submit button styling
    document.getElementById('edit-submit-btn').style.background = typeStyle.gradient;
    
    // Load available stickers filtered by applicant type
    loadEditAvailableStickers();
    
    $('#editStickerModal').modal('show');
}

function loadEditAvailableStickers() {
    const gridContainer = document.getElementById('edit-sticker-grid');
    const typeStyle = typeStyles[editStickerApplicantType] || typeStyles.visitor;
    
    gridContainer.innerHTML = `
        <div class="col-12 text-center py-4">
            <div class="spinner-border spinner-border-sm" role="status" style="color: ${typeStyle.color};"></div>
            <span class="ml-2 text-muted">Loading available ${typeStyle.label} stickers...</span>
        </div>
    `;
    
    // Build URL with applicant_type filter
    let url = '<?= base_url('admin/sticker-numbers/pre-assigned') ?>?status=available';
    if (editStickerApplicantType) {
        url += '&applicant_type=' + encodeURIComponent(editStickerApplicantType);
    }
    
    console.log('[EDIT-STICKER] Loading stickers from:', url);
    
    fetch(url, {
        method: 'GET',
        headers: { 'Content-Type': 'application/json' }
    })
    .then(response => response.json())
    .then(data => {
        console.log('[EDIT-STICKER] Available stickers loaded:', data);
        if (data.success) {
            editAvailableStickers = data.stickers || [];
            
            // Update count with type info
            const typeLabel = typeStyle.label;
            document.getElementById('edit-available-count').textContent = 
                editAvailableStickers.length + ' available';
            
            renderEditStickerGrid();
        } else {
            gridContainer.innerHTML = `
                <div class="col-12 text-center py-4">
                    <i class="mdi mdi-alert text-warning" style="font-size: 32px;"></i>
                    <p class="text-muted mt-2 mb-0">Failed to load available stickers</p>
                </div>
            `;
        }
    })
    .catch(error => {
        console.error('[EDIT-STICKER] Error loading stickers:', error);
        gridContainer.innerHTML = `
            <div class="col-12 text-center py-4">
                <i class="mdi mdi-alert-circle text-danger" style="font-size: 32px;"></i>
                <p class="text-muted mt-2 mb-0">Error loading stickers</p>
            </div>
        `;
    });
}

function renderEditStickerGrid() {
    const gridContainer = document.getElementById('edit-sticker-grid');
    const startIdx = (editStickerCurrentPage - 1) * editStickerPerPage;
    const endIdx = startIdx + editStickerPerPage;
    const pageStickers = editAvailableStickers.slice(startIdx, endIdx);
    const totalPages = Math.ceil(editAvailableStickers.length / editStickerPerPage);
    
    // Get type styling
    const typeStyle = typeStyles[editStickerApplicantType] || typeStyles.visitor;
    const typeLabel = typeStyle.label;
    
    if (pageStickers.length === 0) {
        gridContainer.innerHTML = `
            <div class="col-12 text-center py-4">
                <i class="mdi mdi-sticker-remove" style="font-size: 48px; color: ${typeStyle.color}; opacity: 0.5;"></i>
                <p class="text-muted mt-2 mb-0">No available ${typeLabel} stickers in pool</p>
                <small class="text-muted">Add ${typeLabel} stickers to the pre-assigned pool first</small>
            </div>
        `;
        document.getElementById('edit-sticker-pagination').style.display = 'none';
        return;
    }
    
    document.getElementById('edit-sticker-pagination').style.display = 'flex';
    
    // Render 4x4 grid with type-specific styling
    let html = '';
    pageStickers.forEach(sticker => {
        const isSelected = selectedNewSticker === sticker.sticker_number;
        let cardStyle, cardClass, checkIcon;
        
        if (isSelected) {
            // Selected state - use type color
            cardStyle = `background: ${typeStyle.gradient}; color: white; border: 2px solid ${typeStyle.color}; box-shadow: 0 4px 12px rgba(0,0,0,0.15);`;
            cardClass = '';
            checkIcon = '<i class="mdi mdi-check-circle text-white position-absolute" style="top: -5px; right: -5px; font-size: 18px; background: #16a34a; border-radius: 50%;"></i>';
        } else {
            // Unselected state
            cardStyle = `background: white; border: 1px solid #e5e7eb;`;
            cardClass = 'hover-card';
            checkIcon = '';
        }
        
        html += `
            <div class="col-3 mb-2">
                <div class="card sticker-select-card ${cardClass}" 
                     style="cursor: pointer; transition: all 0.2s; position: relative; ${cardStyle}"
                     onclick="selectNewSticker('${sticker.sticker_number}', ${sticker.id})"
                     onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 12px rgba(0,0,0,0.1)';"
                     onmouseout="this.style.transform='translateY(0)'; ${isSelected ? "this.style.boxShadow='0 4px 12px rgba(0,0,0,0.15)';" : "this.style.boxShadow='none';"}">
                    ${checkIcon}
                    <div class="card-body p-2 text-center">
                        <strong style="font-size: 0.85rem;">${sticker.sticker_number}</strong>
                    </div>
                </div>
            </div>
        `;
    });
    
    gridContainer.innerHTML = html;
    
    // Update pagination with type-specific styling
    document.getElementById('edit-page-info').textContent = `Page ${editStickerCurrentPage} of ${totalPages}`;
    document.getElementById('edit-page-info').style.background = typeStyle.bgColor;
    document.getElementById('edit-page-info').style.color = typeStyle.color;
    
    document.getElementById('edit-prev-page').disabled = editStickerCurrentPage <= 1;
    document.getElementById('edit-next-page').disabled = editStickerCurrentPage >= totalPages;
    
    // Style pagination buttons based on type
    if (!document.getElementById('edit-prev-page').disabled) {
        document.getElementById('edit-prev-page').style.borderColor = typeStyle.color;
        document.getElementById('edit-prev-page').style.color = typeStyle.color;
    }
    if (!document.getElementById('edit-next-page').disabled) {
        document.getElementById('edit-next-page').style.borderColor = typeStyle.color;
        document.getElementById('edit-next-page').style.color = typeStyle.color;
    }
}

function selectNewSticker(stickerNumber, stickerId) {
    selectedNewSticker = stickerNumber;
    document.getElementById('edit-sticker-input').value = stickerNumber;
    document.getElementById('selected-new-sticker').value = stickerNumber;
    document.getElementById('selected-new-sticker').placeholder = '';
    document.getElementById('edit-submit-btn').disabled = false;
    
    // Show check icon on new sticker input
    document.getElementById('newStickerCheckIcon').style.display = 'inline-block';
    
    // Re-render grid to show selection
    renderEditStickerGrid();
}

function editStickerPrevPage() {
    if (editStickerCurrentPage > 1) {
        editStickerCurrentPage--;
        renderEditStickerGrid();
    }
}

function editStickerNextPage() {
    const totalPages = Math.ceil(editAvailableStickers.length / editStickerPerPage);
    if (editStickerCurrentPage < totalPages) {
        editStickerCurrentPage++;
        renderEditStickerGrid();
    }
}

function submitEditSticker() {
    const vehiclePassId = document.getElementById('edit-vehicle-pass-id').value;
    const newStickerNumber = document.getElementById('edit-sticker-input').value.trim();
    
    if (!newStickerNumber) {
        showAlert('Please select a new sticker number from the grid', 'warning', 'Selection Required');
        return;
    }
    
    const submitBtn = document.getElementById('edit-submit-btn');
    const originalContent = submitBtn.innerHTML;
    
    // Disable button and show loading
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Updating...';
    
    // Send edit request
    fetch('<?= base_url('admin/sticker-numbers/edit-sticker') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: new URLSearchParams({
            'vehicle_pass_id': vehiclePassId,
            'new_sticker_number': newStickerNumber
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            $('#editStickerModal').modal('hide');
            
            // Show success message
            showAlert(data.message || 'Sticker updated successfully!', 'success', 'Sticker Updated');
            
            // Reload all tables
            loadStickers();
            loadStats();
            loadPreAssignedStickers();
            loadPreAssignedStats();
        } else {
            showAlert(data.message || 'Failed to update sticker. Please try again.', 'error', 'Update Failed');
            
            // Restore button
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalContent;
        }
    })
    .catch(error => {
        console.error('Error updating sticker:', error);
        showAlert('An error occurred while updating the sticker. Please try again.', 'error', 'Error');
        
        // Restore button
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalContent;
    });
}

// Request edit consent functions
function requestEditConsent(vehiclePassId, applicationNumber, studentName) {
    document.getElementById('consent-vehicle-pass-id').value = vehiclePassId;
    document.getElementById('consent-reason-input').value = '';
    
    $('#consentReasonModal').modal('show');
}

function submitConsentRequest() {
    const vehiclePassId = document.getElementById('consent-vehicle-pass-id').value;
    const reason = document.getElementById('consent-reason-input').value.trim();
    
    const submitBtn = event.target;
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Sending...';
    
    // Send request to backend with JSON (matching backend expectation)
    fetch(`<?= base_url('admin/vehicle-passes/request-edit-consent/') ?>${vehiclePassId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            reason: reason
        })
    })
    .then(response => response.json())
    .then(data => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
        
        if (data.success) {
            $('#consentReasonModal').modal('hide');
            showAlert(data.message || 'Edit consent request sent successfully', 'success', 'Request Sent');
            
            // Reload stickers
            loadStickers();
        } else {
            showAlert(data.message || 'Failed to send consent request', 'error', 'Request Failed');
        }
    })
    .catch(error => {
        console.error('Error sending consent request:', error);
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
        showAlert('Network error: ' + error.message, 'error', 'Network Error');
    });
}

// Renew sticker modal functions
function showRenewStickerModal(sticker) {
    // Populate modal with sticker data
    document.getElementById('renew-vehicle-pass-id').value = sticker.id;
    document.getElementById('renewStickerNumber').textContent = sticker.sticker_number;
    document.getElementById('renewAppNumber').textContent = sticker.application_number;
    document.getElementById('renewStudentName').textContent = sticker.student_name || 'N/A';
    
    // Calculate current validity info
    let validityText = 'Not set';
    if (sticker.sticker_assigned_at) {
        const assignedDate = new Date(sticker.sticker_assigned_at);
        validityText = `Assigned: ${assignedDate.toLocaleDateString()}`;
        
        if (sticker.sticker_valid_until) {
            const validUntil = new Date(sticker.sticker_valid_until);
            validityText += ` | Expires: ${validUntil.toLocaleDateString()}`;
            
            // Check if expired
            if (validUntil < new Date()) {
                validityText += ' <span class="badge badge-danger">EXPIRED</span>';
            }
        }
    }
    document.getElementById('renewCurrentValidity').innerHTML = validityText;
    
    // Set default dates
    const today = new Date();
    const todayStr = today.toISOString().split('T')[0];
    document.getElementById('renew-valid-from').value = todayStr;
    
    // Default valid_until to 2 years from today
    const twoYearsLater = new Date();
    twoYearsLater.setFullYear(twoYearsLater.getFullYear() + 2);
    document.getElementById('renew-valid-until').value = twoYearsLater.toISOString().split('T')[0];
    
    // Clear notes
    document.getElementById('renew-notes').value = '';
    
    $('#renewStickerModal').modal('show');
}

function submitRenewSticker() {
    const vehiclePassId = document.getElementById('renew-vehicle-pass-id').value;
    const validFrom = document.getElementById('renew-valid-from').value;
    const validUntil = document.getElementById('renew-valid-until').value;
    const notes = document.getElementById('renew-notes').value.trim();
    
    // Validation
    if (!validFrom || !validUntil) {
        showAlert('Please enter both Valid From and Valid Until dates', 'warning', 'Dates Required');
        return;
    }
    
    if (new Date(validFrom) >= new Date(validUntil)) {
        showAlert('Valid Until date must be after Valid From date', 'error', 'Invalid Dates');
        return;
    }
    
    const confirmBtn = document.getElementById('confirmRenewBtn');
    const originalContent = confirmBtn.innerHTML;
    
    // Disable button and show loading
    confirmBtn.disabled = true;
    confirmBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Renewing...';
    
    // Send renewal request
    fetch('<?= base_url('admin/sticker-numbers/renew') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: new URLSearchParams({
            'vehicle_pass_id': vehiclePassId,
            'valid_from': validFrom,
            'valid_until': validUntil,
            'renewal_notes': notes
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            $('#renewStickerModal').modal('hide');
            
            // Show success message then reload
            showAlert(data.message || 'Sticker renewed successfully!', 'success', 'Sticker Renewed', function() {
                // Reload the page to show updated data
                window.location.reload();
            });
        } else {
            showAlert(data.message || 'Failed to renew sticker. Please try again.', 'error', 'Renewal Failed');
            
            // Restore button
            confirmBtn.disabled = false;
            confirmBtn.innerHTML = originalContent;
        }
    })
    .catch(error => {
        console.error('Error renewing sticker:', error);
        showAlert('An error occurred while renewing the sticker. Please try again.', 'error', 'Error');
        
        // Restore button
        confirmBtn.disabled = false;
        confirmBtn.innerHTML = originalContent;
    });
}

// ==========================================
// QR CODE FUNCTIONS
// ==========================================

/**
 * View QR code for a sticker number
 * Opens a modal with the QR code image that can be printed
 */
function viewStickerQR(stickerNumber) {
    console.log('[STICKER-QR] Viewing QR for:', stickerNumber);
    
    // Create modal if it doesn't exist
    let modal = document.getElementById('stickerQRModal');
    if (!modal) {
        console.log('[STICKER-QR] Creating modal element...');
        modal = document.createElement('div');
        modal.id = 'stickerQRModal';
        modal.className = 'modal fade';
        modal.tabIndex = -1;
        modal.setAttribute('role', 'dialog');
        modal.setAttribute('aria-hidden', 'true');
        modal.innerHTML = `
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title"><i class="mdi mdi-qrcode"></i> Sticker QR Code</h5>
                        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body text-center">
                        <h4 class="mb-3 qr-sticker-number-display"></h4>
                        <div class="qr-loading-container py-4">
                            <div class="spinner-border text-primary" role="status"></div>
                            <p class="text-muted mt-2">Generating QR code...</p>
                        </div>
                        <div class="qr-image-display" style="display: none;">
                            <img class="qr-image-element img-fluid" src="" alt="QR Code" style="max-width: 250px; border: 2px solid #e2e8f0; border-radius: 8px; padding: 10px; background: white;">
                        </div>
                        <p class="text-muted mt-3 mb-0"><small>Scan this QR code to identify sticker <strong class="qr-sticker-label-display"></strong></small></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-dismiss="modal">Close</button>
                        <a href="#" class="print-qr-link btn btn-info" target="_blank">
                            <i class="mdi mdi-printer"></i> Print
                        </a>
                        <a href="#" class="download-qr-link btn btn-success" download>
                            <i class="mdi mdi-download"></i> Download
                        </a>
                    </div>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
        console.log('[STICKER-QR] Modal created and appended to body');
        
        // Initialize Bootstrap modal and bind close handlers
        $(modal).modal({show: false});
        
        // Bind close handlers for dynamically created modal
        modal.querySelectorAll('[data-dismiss="modal"]').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                console.log('[STICKER-QR] Close button clicked');
                $('#stickerQRModal').modal('hide');
            });
        });
        
        // Also allow clicking backdrop to close
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                console.log('[STICKER-QR] Backdrop clicked');
                $('#stickerQRModal').modal('hide');
            }
        });
    } else {
        console.log('[STICKER-QR] Modal already exists, reusing...');
    }
    
    // Get elements using querySelector within the modal (more reliable)
    const stickerNumberDisplay = modal.querySelector('.qr-sticker-number-display');
    const stickerLabelDisplay = modal.querySelector('.qr-sticker-label-display');
    const loadingContainer = modal.querySelector('.qr-loading-container');
    const imageDisplay = modal.querySelector('.qr-image-display');
    const qrImageElement = modal.querySelector('.qr-image-element');
    const printLink = modal.querySelector('.print-qr-link');
    const downloadLink = modal.querySelector('.download-qr-link');
    
    console.log('[STICKER-QR] Elements found:', {
        stickerNumberDisplay: !!stickerNumberDisplay,
        stickerLabelDisplay: !!stickerLabelDisplay,
        loadingContainer: !!loadingContainer,
        imageDisplay: !!imageDisplay,
        qrImageElement: !!qrImageElement,
        printLink: !!printLink,
        downloadLink: !!downloadLink
    });
    
    if (!stickerNumberDisplay || !loadingContainer || !imageDisplay || !qrImageElement) {
        console.error('[STICKER-QR] Required elements not found in modal!');
        alert('Error: Modal elements not found. Please refresh the page.');
        return;
    }
    
    // Set sticker number text
    stickerNumberDisplay.textContent = stickerNumber;
    if (stickerLabelDisplay) stickerLabelDisplay.textContent = stickerNumber;
    
    // Reset loading state
    loadingContainer.innerHTML = '<div class="spinner-border text-primary" role="status"></div><p class="text-muted mt-2">Generating QR code...</p>';
    loadingContainer.style.display = 'block';
    imageDisplay.style.display = 'none';
    
    console.log('[STICKER-QR] Loading state set, loading container visible');
    
    // Set print link
    printLink.href = '<?= base_url('admin/sticker-numbers/print-qr') ?>/' + stickerNumber;
    
    // Set QR image source with cache busting
    const qrUrl = '<?= base_url('admin/sticker-numbers/qr') ?>/' + stickerNumber + '?t=' + Date.now();
    console.log('[STICKER-QR] Loading QR from URL:', qrUrl);
    
    // Create a new image to preload
    const tempImg = new Image();
    tempImg.onload = function() {
        console.log('[STICKER-QR] QR image loaded successfully, updating display...');
        console.log('[STICKER-QR] Image dimensions:', this.width, 'x', this.height);
        
        // Set the image source
        qrImageElement.src = this.src;
        
        // Hide loading, show image
        loadingContainer.style.display = 'none';
        imageDisplay.style.display = 'block';
        
        console.log('[STICKER-QR] Display updated - loading hidden, image shown');
        console.log('[STICKER-QR] loadingContainer.style.display =', loadingContainer.style.display);
        console.log('[STICKER-QR] imageDisplay.style.display =', imageDisplay.style.display);
    };
    tempImg.onerror = function(e) {
        console.error('[STICKER-QR] QR image failed to load:', e);
        loadingContainer.innerHTML = '<p class="text-danger"><i class="mdi mdi-alert"></i> Failed to generate QR code</p>';
    };
    
    // Start loading
    console.log('[STICKER-QR] Starting image load...');
    tempImg.src = qrUrl;
    
    // Set download link (without cache busting for cleaner download)
    downloadLink.href = '<?= base_url('admin/sticker-numbers/qr') ?>/' + stickerNumber;
    downloadLink.download = 'sticker_' + stickerNumber + '_qr.png';
    
    // Show modal
    console.log('[STICKER-QR] Showing modal...');
    $(modal).modal('show');
}

// ==========================================
// BULK PRINT QR FUNCTIONS
// ==========================================

/**
 * Track selected stickers for bulk printing
 */
let selectedStickers = [];

/**
 * Toggle select all checkboxes
 */
function toggleSelectAll(checkbox) {
    const allCheckboxes = document.querySelectorAll('.sticker-checkbox');
    allCheckboxes.forEach(cb => {
        cb.checked = checkbox.checked;
    });
    updateBulkPrintButton();
}

/**
 * Update the bulk print button visibility and count
 */
function updateBulkPrintButton() {
    const checkedBoxes = document.querySelectorAll('.sticker-checkbox:checked');
    const bulkBtn = document.getElementById('bulkPrintQRBtn');
    const countSpan = document.getElementById('selectedCount');
    
    if (checkedBoxes.length > 0) {
        bulkBtn.style.display = 'inline-block';
        countSpan.textContent = checkedBoxes.length;
    } else {
        bulkBtn.style.display = 'none';
        countSpan.textContent = '0';
    }
    
    // Update select all checkbox state
    const allCheckboxes = document.querySelectorAll('.sticker-checkbox');
    const selectAllCheckbox = document.getElementById('selectAllStickers');
    if (selectAllCheckbox && allCheckboxes.length > 0) {
        selectAllCheckbox.checked = checkedBoxes.length === allCheckboxes.length;
        selectAllCheckbox.indeterminate = checkedBoxes.length > 0 && checkedBoxes.length < allCheckboxes.length;
    }
}

/**
 * Open bulk print page with selected stickers
 */
function bulkPrintSelectedQR() {
    const checkedBoxes = document.querySelectorAll('.sticker-checkbox:checked');
    const stickerNumbers = Array.from(checkedBoxes).map(cb => cb.value);
    
    if (stickerNumbers.length === 0) {
        showAlert('Please select at least one sticker to print.', 'warning', 'No Selection');
        return;
    }
    
    console.log('[BULK-PRINT] Printing', stickerNumbers.length, 'stickers:', stickerNumbers);
    
    // Open bulk print page in new window
    const url = '<?= base_url('admin/sticker-numbers/bulk-print-qr') ?>?stickers=' + encodeURIComponent(stickerNumbers.join(','));
    window.open(url, '_blank');
}

</script>
<?= $this->endSection() ?>
