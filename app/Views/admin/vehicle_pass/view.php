<?= $this->extend('layouts/admin/skydash_admin_layout') ?>

<?= $this->section('page_title') ?>Vehicle Pass Details<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
<li class="breadcrumb-item"><a href="<?= base_url('admin/vehicle_pass') ?>">Vehicle Passes</a></li>
<li class="breadcrumb-item active"><?= esc($application['application_number']) ?></li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- Enhanced Vehicle Pass Details with Skydash UI -->
<div class="row">
    <div class="col-md-12 grid-margin">
        <!-- Page Header Card -->
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <div class="bg-primary text-white rounded p-3 me-3">
                            <i class="mdi mdi-car text-white" style="font-size: 24px;"></i>
                        </div>
                        <div>
                            <h4 class="card-title mb-0">Vehicle Pass Application Details</h4>
                            <p class="text-muted mt-1">Application: <?= esc($application['application_number']) ?> - Admin View (Read-only)</p>
                        </div>
                    </div>
                    <div class="d-flex align-items-center">
                        <a href="<?= base_url('admin/vehicle_pass') ?>" class="btn btn-outline-secondary">
                            <i class="mdi mdi-arrow-left me-2"></i>Back to List
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Status Alert -->
<div class="row mb-4">
    <div class="col-md-12">
        <?php if ($application['status'] !== 'approved'): ?>
            <div class="alert alert-warning d-flex align-items-center" role="alert">
                <i class="mdi mdi-alert-triangle me-3"></i>
                <div>
                    <h6 class="alert-heading mb-1">GSU Approval Required</h6>
                    <p class="mb-0">
                        This vehicle pass application requires GSU approval before sticker assignment. 
                        Current status: <strong><?= ucfirst(str_replace('_', ' ', $application['status'])) ?></strong>
                    </p>
                </div>
            </div>
        <?php elseif (empty($application['sticker_number'])): ?>
            <div class="alert alert-info d-flex align-items-center justify-content-between" role="alert">
                <div class="d-flex align-items-center">
                    <i class="mdi mdi-qrcode me-3"></i>
                    <div>
                        <h6 class="alert-heading mb-1">Ready for Sticker Assignment</h6>
                        <p class="mb-0">
                            This vehicle pass is approved and ready for sticker number assignment via QR scanner.
                        </p>
                    </div>
                </div>
                <button type="button" 
                        onclick="openQRScanner()"
                        class="btn btn-primary">
                    <i class="mdi mdi-qrcode me-2"></i>Scan QR
                </button>
            </div>
        <?php else: ?>
            <div class="alert alert-success d-flex align-items-center" role="alert">
                <i class="mdi mdi-check-circle me-3"></i>
                <div>
                    <h6 class="alert-heading mb-1">Sticker Assigned</h6>
                    <p class="mb-0">
                        Sticker number <strong><?= esc($application['sticker_number']) ?></strong> has been assigned to this vehicle pass.
                    </p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="row">
    <!-- Application Information -->
    <div class="col-lg-8">
        <div class="row">
            <!-- Basic Information -->
            <div class="col-md-12 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">
                            <i class="mdi mdi-information text-primary me-2"></i>Application Information
                        </h4>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Application Number</label>
                                    <p class="form-control-static text-primary font-weight-bold"><?= esc($application['application_number']) ?></p>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Application Date</label>
                                    <p class="form-control-static"><?= date('F j, Y g:i A', strtotime($application['created_at'])) ?></p>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Applicant Type</label>
                                    <span class="badge badge-primary"><?= ucfirst($application['applicant_type']) ?></span>
                                </div>
                            </div>
                            
                            <?php if ($application['valid_from'] && $application['valid_until']): ?>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Valid Period</label>
                                    <p class="form-control-static">
                                        <?= date('M j, Y', strtotime($application['valid_from'])) ?> - 
                                        <?= date('M j, Y', strtotime($application['valid_until'])) ?>
                                    </p>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Student Profile -->
            <div class="col-md-12 grid-margin stretch-card">
                <div class="card border-left-primary">
                    <div class="card-body">
                        <h4 class="card-title">
                            <i class="mdi mdi-account-circle text-primary me-2"></i>Student Profile
                        </h4>
                        <p class="text-muted mb-3">Account and academic information</p>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Applicant Type</label>
                                    <span class="badge badge-primary"><?= ucfirst($application['applicant_type'] ?? 'student') ?></span>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Email Address</label>
                                    <p class="form-control-static font-weight-medium"><?= esc($application['email'] ?? 'N/A') ?></p>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Phone Number</label>
                                    <p class="form-control-static"><?= $application['phone'] ? esc($application['phone']) : '<em class="text-muted">Not provided</em>' ?></p>
                                </div>
                            </div>
                            
                            <?php if ($application['student_id_number']): ?>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Student ID Number</label>
                                    <p class="form-control-static font-weight-bold"><?= esc($application['student_id_number']) ?></p>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($application['department']): ?>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Department</label>
                                    <p class="form-control-static"><?= esc($application['department']) ?></p>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Application Information (OCR-Scanned from Driver's License) -->
            <div class="col-md-12 grid-margin stretch-card">
                <div class="card border-left-success">
                    <div class="card-body">
                        <h4 class="card-title">
                            <i class="mdi mdi-card-account-details text-success me-2"></i>Application Information
                        </h4>
                        <p class="text-muted mb-3">OCR-scanned data from submitted driver's license</p>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label"><i class="mdi mdi-account me-1 text-muted"></i>Full Name (OCR Scanned)</label>
                                    <p class="form-control-static font-weight-bold"><?= esc($application['applicant_name'] ?? 'N/A') ?></p>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label"><i class="mdi mdi-cake me-1 text-muted"></i>Date of Birth (OCR Scanned)</label>
                                    <p class="form-control-static text-info font-weight-medium"><?= $application['applicant_dob'] ? date('F j, Y', strtotime($application['applicant_dob'])) : 'N/A' ?></p>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label"><i class="mdi mdi-credit-card me-1 text-muted"></i>License Number (OCR Scanned)</label>
                                    <p class="form-control-static font-weight-bold"><?= esc($application['license_number'] ?? 'N/A') ?></p>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label"><i class="mdi mdi-calendar-remove me-1 text-muted"></i>ID Expiration Date (OCR Scanned)</label>
                                    <p class="form-control-static text-danger font-weight-medium"><?= $application['id_expiry'] ? date('F j, Y', strtotime($application['id_expiry'])) : 'N/A' ?></p>
                                </div>
                            </div>
                            
                            <?php if (!empty($application['address'])): ?>
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label class="form-label"><i class="mdi mdi-map-marker me-1 text-muted"></i>Address (OCR Scanned)</label>
                                    <p class="form-control-static"><?= esc($application['address']) ?></p>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Vehicle Information -->
            <div class="col-md-12 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">
                            <i class="mdi mdi-car text-primary me-2"></i>Vehicle Information
                        </h4>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Vehicle Type</label>
                                    <?php 
                                    $vehicleType = $application['vehicle_type'] ?? 'motorcycle';
                                    $vehicleTypeDisplay = $vehicleType === '4_wheel' ? '4-Wheel Vehicle' : 'Motorcycle';
                                    $vehicleTypeIcon = $vehicleType === '4_wheel' ? 'mdi-car' : 'mdi-motorbike';
                                    $vehicleTypeBadge = $vehicleType === '4_wheel' ? 'badge-info' : 'badge-warning';
                                    ?>
                                    <p class="form-control-static">
                                        <span class="badge <?= $vehicleTypeBadge ?>">
                                            <i class="mdi <?= $vehicleTypeIcon ?> me-1"></i><?= $vehicleTypeDisplay ?>
                                        </span>
                                    </p>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Vehicle Manufacturer & Model</label>
                                    <p class="form-control-static font-weight-bold"><?= esc($application['vehicle_make']) ?> <?= esc($application['vehicle_model']) ?></p>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Year</label>
                                    <p class="form-control-static"><?= esc($application['vehicle_year']) ?></p>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Color</label>
                                    <p class="form-control-static"><?= esc($application['vehicle_color']) ?></p>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Plate Number</label>
                                    <span class="badge badge-dark badge-lg"><?= esc($application['plate_number']) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Documents -->
            <?php if (!empty($application['or_document']) || !empty($application['cr_document']) || !empty($application['id_document']) || !empty($application['student_id_scan'])): ?>
            <div class="col-md-12 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">
                            <i class="mdi mdi-file-document text-primary me-2"></i>Submitted Documents
                        </h4>
                        
                        <div class="row">
                            <?php if (!empty($application['or_document'])): ?>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded">
                                    <div class="d-flex align-items-center">
                                        <i class="mdi mdi-file-pdf text-danger me-3" style="font-size: 24px;"></i>
                                        <div>
                                            <p class="mb-0 font-weight-medium">Official Receipt (OR)</p>
                                            <small class="text-muted">Vehicle registration document</small>
                                        </div>
                                    </div>
                                    <a href="<?= base_url('admin/vehicle-passes/view-document/' . $application['id'] . '/or_document') ?>" 
                                       target="_blank"
                                       class="btn btn-primary btn-sm">
                                        View
                                    </a>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($application['cr_document'])): ?>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded">
                                    <div class="d-flex align-items-center">
                                        <i class="mdi mdi-file-pdf text-danger me-3" style="font-size: 24px;"></i>
                                        <div>
                                            <p class="mb-0 font-weight-medium">Certificate of Registration (CR)</p>
                                            <small class="text-muted">Vehicle ownership document</small>
                                        </div>
                                    </div>
                                    <a href="<?= base_url('admin/vehicle-passes/view-document/' . $application['id'] . '/cr_document') ?>" 
                                       target="_blank"
                                       class="btn btn-primary btn-sm">
                                        View
                                    </a>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($application['id_document'])): ?>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded">
                                    <div class="d-flex align-items-center">
                                        <i class="mdi mdi-card-account-details text-info me-3" style="font-size: 24px;"></i>
                                        <div>
                                            <p class="mb-0 font-weight-medium">Driver's License</p>
                                            <small class="text-muted">Government-issued driver's license</small>
                                        </div>
                                    </div>
                                    <a href="<?= base_url('admin/vehicle-passes/view-document/' . $application['id'] . '/id_document') ?>" 
                                       target="_blank"
                                       class="btn btn-primary btn-sm">
                                        View
                                    </a>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($application['student_id_scan'])): ?>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded">
                                    <div class="d-flex align-items-center">
                                        <i class="mdi mdi-card-account-details text-success me-3" style="font-size: 24px;"></i>
                                        <div>
                                            <p class="mb-0 font-weight-medium">Valid ID</p>
                                            <small class="text-muted">Valid identification card</small>
                                        </div>
                                    </div>
                                    <a href="<?= base_url('admin/vehicle-passes/view-document/' . $application['id'] . '/student_id_scan') ?>" 
                                       target="_blank"
                                       class="btn btn-primary btn-sm">
                                        View
                                    </a>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Status & Actions Sidebar -->
    <div class="col-lg-4">
        <div class="row">
            <!-- Current Status -->
            <div class="col-md-12 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">
                            <i class="mdi mdi-flag text-primary me-2"></i>Current Status
                        </h4>
                        
                        <?php
                        $statusConfig = match($application['status']) {
                            'pending' => ['badge-warning', 'clock', 'Pending Review'],
                            'under_review' => ['badge-info', 'magnify', 'Under Review'],
                            'approved' => ['badge-success', 'check-circle', 'Approved'],
                            'rejected' => ['badge-danger', 'close-circle', 'Rejected'],
                            'cancelled' => ['badge-secondary', 'cancel', 'Cancelled'],
                            'expired' => ['badge-secondary', 'calendar-remove', 'Expired'],
                            'invalid' => ['badge-danger', 'alert-triangle', 'Invalid'],
                            default => ['badge-secondary', 'help-circle', 'Unknown']
                        };
                        ?>
                        
                        <div class="text-center">
                            <div class="d-flex flex-column gap-2 align-items-center">
                                <span class="badge <?= $statusConfig[0] ?> badge-lg">
                                    <i class="mdi mdi-<?= $statusConfig[1] ?> me-1"></i>
                                    <?= $statusConfig[2] ?>
                                </span>
                                
                                <?php if ($application['status'] === 'approved' && isset($application['approval_stage'])): ?>
                                    <?php 
                                    $approvalStageConfig = match($application['approval_stage']) {
                                        'partially_approved' => ['badge-warning', 'clock-fast', 'Partially Approved'],
                                        'fully_approved' => ['badge-success', 'check-all', 'Fully Approved'],
                                        default => ['badge-secondary', 'help-circle', 'Pending']
                                    };
                                    ?>
                                    <span class="badge <?= $approvalStageConfig[0] ?> badge-lg">
                                        <i class="mdi mdi-<?= $approvalStageConfig[1] ?> me-1"></i>
                                        <?= $approvalStageConfig[2] ?>
                                    </span>
                                <?php endif; ?>
                                
                                <span class="badge badge-primary badge-lg">
                                    <i class="mdi mdi-currency-php me-1"></i>₱<?= number_format($application['price'] ?? 0, 2) ?>
                                </span>
                                
                                <span class="badge badge-info badge-lg">
                                    <i class="mdi mdi-account me-1"></i><?= ucfirst($application['applicant_type'] ?? 'N/A') ?>
                                </span>
                            </div>
                            
                            <?php if ($application['status'] !== 'approved'): ?>
                                <p class="text-muted mt-2 small">GSU approval required</p>
                            <?php endif; ?>
                        </div>
                        
                        <?php if (!empty($application['remarks'])): ?>
                            <div class="mt-3 p-3 bg-light rounded">
                                <p class="text-muted mb-1 small font-weight-medium">Remarks:</p>
                                <p class="text-dark small mb-0"><?= esc($application['remarks']) ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Sticker Information -->
            <div class="col-md-12 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">
                            <i class="mdi mdi-card-account-details text-primary me-2"></i>Sticker Assignment
                        </h4>
                        
                        <?php if (!empty($application['sticker_number'])): ?>
                            <div class="text-center">
                                <div class="mb-3">
                                    <span class="badge badge-success badge-lg">
                                        <i class="mdi mdi-check-circle me-1"></i>
                                        <?= esc($application['sticker_number']) ?>
                                    </span>
                                </div>
                                
                                <?php if (!empty($application['sticker_assigned_at'])): ?>
                                    <?php 
                                    // Calculate sticker validity (2 years from assignment per §6 policy)
                                    $adminStickerValidFrom = date('Y-m-d', strtotime($application['sticker_assigned_at']));
                                    $adminStickerValidUntil = null;
                                    if (!empty($application['sticker_valid_until'])) {
                                        $adminStickerValidUntil = $application['sticker_valid_until'];
                                    } else {
                                        $adminStickerValidUntil = date('Y-m-d', strtotime($application['sticker_assigned_at'] . ' +2 years'));
                                    }
                                    $isAdminStickerExpired = $adminStickerValidUntil && strtotime($adminStickerValidUntil) < time();
                                    $adminDaysUntilExpiry = $adminStickerValidUntil ? ceil((strtotime($adminStickerValidUntil) - time()) / 86400) : null;
                                    ?>
                                    
                                    <!-- Validity Period Card -->
                                    <div class="mb-3 p-3 rounded border <?= $isAdminStickerExpired ? 'bg-danger bg-opacity-10 border-danger' : ($adminDaysUntilExpiry !== null && $adminDaysUntilExpiry <= 30 ? 'bg-warning bg-opacity-10 border-warning' : 'bg-success bg-opacity-10 border-success') ?>">
                                        <p class="text-muted small mb-2 font-weight-medium">
                                            <i class="mdi mdi-calendar-clock me-1"></i>Validity Period (2 Years)
                                        </p>
                                        <div class="row">
                                            <div class="col-6">
                                                <small class="text-muted d-block">Valid From</small>
                                                <span class="font-weight-bold"><?= date('M j, Y', strtotime($adminStickerValidFrom)) ?></span>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted d-block">Valid Until</small>
                                                <span class="font-weight-bold <?= $isAdminStickerExpired ? 'text-danger' : ($adminDaysUntilExpiry !== null && $adminDaysUntilExpiry <= 30 ? 'text-warning' : '') ?>"><?= date('M j, Y', strtotime($adminStickerValidUntil)) ?></span>
                                            </div>
                                        </div>
                                        <?php if ($isAdminStickerExpired): ?>
                                            <div class="mt-2">
                                                <span class="badge badge-danger">
                                                    <i class="mdi mdi-alert me-1"></i>EXPIRED <?= abs($adminDaysUntilExpiry) ?> days ago
                                                </span>
                                            </div>
                                        <?php elseif ($adminDaysUntilExpiry !== null && $adminDaysUntilExpiry <= 30): ?>
                                            <div class="mt-2">
                                                <span class="badge badge-warning">
                                                    <i class="mdi mdi-clock-alert me-1"></i>Expires in <?= $adminDaysUntilExpiry ?> days
                                                </span>
                                            </div>
                                        <?php else: ?>
                                            <div class="mt-2">
                                                <span class="badge badge-success">
                                                    <i class="mdi mdi-check-circle me-1"></i>Active - <?= $adminDaysUntilExpiry ?> days remaining
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <p class="text-muted small">
                                        <i class="mdi mdi-calendar-check me-1"></i>
                                        Assigned: <?= date('M j, Y g:i A', strtotime($application['sticker_assigned_at'])) ?>
                                    </p>
                                <?php endif; ?>
                                
                                <?php if (!empty($application['sticker_assigned_by'])): ?>
                                    <p class="text-muted small">
                                        By Admin ID: <?= esc($application['sticker_assigned_by']) ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        <?php elseif ($application['status'] === 'approved'): ?>
                            <div class="text-center">
                                <div class="mb-3">
                                    <span class="badge badge-warning badge-lg">
                                        <i class="mdi mdi-alert-triangle me-1"></i>
                                        Not Assigned
                                    </span>
                                </div>
                                
                                <p class="text-muted small mb-3">
                                    Ready for sticker assignment via QR scanner
                                </p>
                                
                                <button type="button" 
                                        onclick="openQRScanner()"
                                        class="btn btn-primary btn-block">
                                    <i class="mdi mdi-qrcode me-2"></i>Scan QR to Assign
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="text-center">
                                <div class="mb-3">
                                    <span class="badge badge-secondary badge-lg">
                                        <i class="mdi mdi-minus me-1"></i>
                                        Not Available
                                    </span>
                                </div>
                                
                                <p class="text-muted small">
                                    Sticker assignment requires GSU approval first
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Review History -->
            <?php if ($reviewedBy || $approvedBy): ?>
            <div class="col-md-12 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">
                            <i class="mdi mdi-history text-primary me-2"></i>Review History
                        </h4>
                        
                        <div class="list-wrapper">
                            <?php if ($reviewedBy): ?>
                            <div class="d-flex align-items-center mb-2">
                                <i class="mdi mdi-account-check text-info me-2"></i>
                                <span class="text-muted small">Reviewed by:</span>
                                <span class="text-dark small ms-1"><?= esc($reviewedBy['username'] ?? 'Unknown') ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($approvedBy): ?>
                            <div class="d-flex align-items-center">
                                <i class="mdi mdi-stamp text-success me-2"></i>
                                <span class="text-muted small">Approved by:</span>
                                <span class="text-dark small ms-1"><?= esc($approvedBy['username'] ?? 'Unknown') ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Admin Actions -->
            <div class="col-md-12 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">
                            <i class="mdi mdi-tools text-primary me-2"></i>Admin Actions
                        </h4>
                        
                        <div class="d-grid gap-2">
                            <?php if ($application['status'] === 'approved' && empty($application['sticker_number'])): ?>
                                <button type="button" 
                                        onclick="openQRScanner()"
                                        class="btn btn-success">
                                    <i class="mdi mdi-qrcode me-2"></i>Assign Sticker via QR
                                </button>
                            <?php endif; ?>
                            
                            <a href="<?= base_url('admin/vehicle_pass') ?>" 
                               class="btn btn-secondary">
                                <i class="mdi mdi-arrow-left me-2"></i>Back to List
                            </a>
                        </div>
                        
                        <div class="mt-3 p-3 bg-info bg-opacity-10 rounded border border-info">
                            <p class="text-info small mb-0">
                                <i class="mdi mdi-information me-1"></i>
                                Only GSU administrators can approve/reject applications. 
                                Admins can assign sticker numbers to approved applications.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script>
// Open QR Scanner (using existing modal functionality)
function openQRScanner() {
    // Use the existing QR scanner modal from the main layout
    if (typeof openQRScannerModal === 'function') {
        openQRScannerModal();
        showToast('QR Scanner opened. Scan a sticker to assign.', 'info');
    } else {
        console.log('QR Scanner modal function not available');
        // Fallback: trigger the QR scanner button
        const qrButton = document.querySelector('[onclick*="openQRScannerModal"]');
        if (qrButton) {
            qrButton.click();
        } else {
            showToast('QR Scanner not available. Please use the main QR scanner button in the navbar.', 'warning');
        }
    }
}

// Show success/error messages
<?php if (session()->getFlashdata('success')): ?>
    showToast('<?= addslashes(session()->getFlashdata('success')) ?>', 'success');
<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>
    showToast('<?= addslashes(session()->getFlashdata('error')) ?>', 'error');
<?php endif; ?>

console.log('✅ Admin Vehicle Pass Details loaded with Skydash UI');
</script>
<?= $this->endSection() ?>