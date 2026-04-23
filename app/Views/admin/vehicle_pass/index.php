<?= $this->extend('layouts/admin/skydash_admin_layout') ?>

<?= $this->section('page_title') ?>Vehicle Pass Management<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
<li class="breadcrumb-item active">Vehicle Pass Management</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- Enhanced Vehicle Pass Management with Skydash UI -->
<div class="row">
    <!-- MODAL SIZE TEST BUTTON -->
    <div class="col-md-12 grid-margin">
        <div class="alert alert-warning text-center">
            <h5>🔧 MODAL SIZE DEBUGGING</h5>
            <button type="button" class="btn btn-warning me-2" onclick="testModalSize()">
                🧪 Test Modal Size (Should be VERY SMALL - modal-sm)
            </button>
            <button type="button" class="btn btn-info" onclick="openDocumentModal(73, 'student_id_scan', 'Student ID Scan')">
                📄 Test Document Modal (Real ID: 73)
            </button>
            <p class="mt-2 mb-0">If modal is still too big, the override isn't working properly.</p>
        </div>
    </div>
    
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
                            <h4 class="card-title mb-0">Vehicle Pass Management</h4>
                            <p class="text-muted mt-1">View approved vehicle passes and assign sticker numbers</p>
                        </div>
                    </div>
                    <div class="d-flex align-items-center">
                        <div class="alert alert-info py-2 px-3 mb-0">
                            <div class="d-flex align-items-center">
                                <i class="mdi mdi-information text-info me-2"></i>
                                <small><strong>Admin Role:</strong> You can view vehicle passes and assign sticker numbers. GSU approval is required for status changes.</small>
                            </div>
                        </div>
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
                        <h6 class="mb-1">Total Applications</h6>
                        <h3 class="text-dark mb-0"><?= $statistics['total_applications'] ?></h3>
                        <p class="text-muted mb-0 small">All submissions</p>
                    </div>
                    <div class="icon icon-box-secondary">
                        <span class="mdi mdi-clipboard-text icon-item"></span>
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
                        <h6 class="mb-1">Approved</h6>
                        <h3 class="text-success mb-0"><?= $statistics['approved'] ?></h3>
                        <p class="text-muted mb-0 small">Ready for stickers</p>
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
                        <h6 class="mb-1">Sticker Assigned</h6>
                        <h3 class="text-primary mb-0">
                            <?php 
                            $stickerAssigned = 0;
                            foreach($applications as $app) {
                                if (!empty($app['sticker_number'])) $stickerAssigned++;
                            }
                            echo $stickerAssigned;
                            ?>
                        </h3>
                        <p class="text-muted mb-0 small">With stickers</p>
                    </div>
                    <div class="icon icon-box-primary">
                        <span class="mdi mdi-card-account-details icon-item"></span>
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
                        <h6 class="mb-1">Pending GSU</h6>
                        <h3 class="text-warning mb-0"><?= $statistics['pending'] + $statistics['under_review'] ?></h3>
                        <p class="text-muted mb-0 small">Awaiting approval</p>
                    </div>
                    <div class="icon icon-box-warning">
                        <span class="mdi mdi-clock icon-item"></span>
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
                        <h6 class="mb-1">Rejected</h6>
                        <h3 class="text-danger mb-0"><?= $statistics['rejected'] ?></h3>
                        <p class="text-muted mb-0 small">Not approved</p>
                    </div>
                    <div class="icon icon-box-danger">
                        <span class="mdi mdi-close-circle icon-item"></span>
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
                        <h6 class="mb-1">Invalid</h6>
                        <h3 class="text-info mb-0"><?= $statistics['invalid'] ?></h3>
                        <p class="text-muted mb-0 small">Invalid passes</p>
                    </div>
                    <div class="icon icon-box-info">
                        <span class="mdi mdi-alert-triangle icon-item"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Status Tabs and Search Section -->
<div class="row">
    <div class="col-md-12 grid-margin">
        <div class="card">
            <div class="card-header bg-light">
                <!-- Status Tabs -->
                <ul class="nav nav-pills" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="all-tab" data-bs-toggle="pill" href="#" role="tab" onclick="filterApplications('all', 'status')">
                            <i class="mdi mdi-view-list me-1"></i>All Applications
                            <span class="badge badge-secondary ms-2"><?= $statistics['total_applications'] ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="approved-tab" data-bs-toggle="pill" href="#" role="tab" onclick="filterApplications('approved', 'status')">
                            <i class="mdi mdi-check-circle me-1"></i>Approved
                            <span class="badge badge-success ms-2"><?= $statistics['approved'] ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="pending-tab" data-bs-toggle="pill" href="#" role="tab" onclick="filterApplications('pending', 'status')">
                            <i class="mdi mdi-clock me-1"></i>Pending GSU
                            <span class="badge badge-warning ms-2"><?= $statistics['pending'] ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="under_review-tab" data-bs-toggle="pill" href="#" role="tab" onclick="filterApplications('under_review', 'status')">
                            <i class="mdi mdi-magnify me-1"></i>Under Review
                            <span class="badge badge-info ms-2"><?= $statistics['under_review'] ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="invalid-tab" data-bs-toggle="pill" href="#" role="tab" onclick="filterApplications('invalid', 'status')">
                            <i class="mdi mdi-alert-triangle me-1"></i>Invalid
                            <span class="badge badge-danger ms-2"><?= $statistics['invalid'] ?></span>
                        </a>
                    </li>
                </ul>
            </div>
            
            <div class="card-body">
                <!-- Search Section -->
                <div class="row">
                    <div class="col-md-10">
                        <div class="form-group">
                            <label class="form-label">Search Vehicle Passes</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="mdi mdi-magnify"></i>
                                </span>
                                <input type="text" 
                                       id="searchInput"
                                       oninput="applySearchFilter()" 
                                       class="form-control" 
                                       placeholder="Search by name, email, application number, plate number, sticker number...">
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="button" 
                                onclick="clearSearch()"
                                class="btn btn-outline-secondary w-100">
                            <i class="mdi mdi-close me-1"></i>Clear
                        </button>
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
                                <th>Application</th>
                                <th>Student</th>
                                <th>Vehicle Details</th>
                                <th>Sticker Number</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($applications)): ?>
                                <tr id="empty-state-row">
                                    <td colspan="6" class="text-center py-5">
                                        <div class="d-flex flex-column align-items-center">
                                            <div class="bg-light rounded-circle d-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px;">
                                                <i class="mdi mdi-inbox text-muted" style="font-size: 32px;"></i>
                                            </div>
                                            <h5 class="font-weight-medium">No Applications Found</h5>
                                            <p class="text-muted">No vehicle pass applications match your current filters</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($applications as $app): ?>
                                    <tr class="application-row hover-row" 
                                        data-status="<?= esc($app['status']) ?>" 
                                        data-type="<?= esc($app['applicant_type']) ?>"
                                        data-searchable="<?= esc(strtolower($app['name'] . ' ' . $app['email'] . ' ' . $app['application_number'] . ' ' . $app['plate_number'] . ' ' . ($app['sticker_number'] ?? ''))) ?>">
                                        <td>
                                            <div class="d-flex flex-column">
                                                <span class="font-weight-bold text-primary"><?= esc($app['application_number']) ?></span>
                                                <small class="text-muted">Applied: <?= date('M j, Y', strtotime($app['created_at'])) ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column">
                                                <span class="font-weight-medium"><?= esc($app['name']) ?></span>
                                                <small class="text-muted"><?= esc($app['email']) ?></small>
                                                <?php if (!empty($app['student_id_number'])): ?>
                                                    <small class="text-primary">ID: <?= esc($app['student_id_number']) ?></small>
                                                <?php endif; ?>
                                                <span class="badge badge-primary badge-sm mt-1" style="width: fit-content;">
                                                    <?= ucfirst($app['applicant_type']) ?>
                                                </span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column">
                                                <?php 
                                                $vType = $app['vehicle_type'] ?? 'motorcycle';
                                                $vTypeIcon = $vType === '4_wheel' ? 'mdi-car' : 'mdi-motorbike';
                                                $vTypeDisplay = $vType === '4_wheel' ? '4W' : 'MC';
                                                $vTypeBadge = $vType === '4_wheel' ? 'badge-info' : 'badge-warning';
                                                ?>
                                                <span class="font-weight-medium">
                                                    <span class="badge <?= $vTypeBadge ?> badge-sm me-1" title="<?= $vType === '4_wheel' ? '4-Wheel Vehicle' : 'Motorcycle' ?>">
                                                        <i class="mdi <?= $vTypeIcon ?>"></i> <?= $vTypeDisplay ?>
                                                    </span>
                                                    <?= esc($app['vehicle_make']) ?> <?= esc($app['vehicle_model']) ?>
                                                </span>
                                                <small class="text-muted"><?= esc($app['vehicle_year']) ?> • <?= esc($app['vehicle_color']) ?></small>
                                                <span class="badge badge-dark badge-sm mt-1" style="width: fit-content;">
                                                    <?= esc($app['plate_number']) ?>
                                                </span>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if (!empty($app['sticker_number'])): ?>
                                                <?php if ($app['status'] === 'invalid'): ?>
                                                    <span class="badge badge-danger">
                                                        <i class="mdi mdi-alert-triangle me-1"></i>
                                                        <span style="text-decoration: line-through;"><?= esc($app['sticker_number']) ?></span>
                                                    </span>
                                                    <div class="small text-warning mt-1">
                                                        Invalid: <?= !empty($app['invalidated_at']) ? date('M j, Y', strtotime($app['invalidated_at'])) : 'N/A' ?>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="d-flex align-items-center justify-content-between">
                                                        <div>
                                                            <span class="badge badge-success">
                                                                <i class="mdi mdi-check-circle me-1"></i>
                                                                <?= esc($app['sticker_number']) ?>
                                                            </span>
                                                            <?php if (!empty($app['sticker_assigned_at'])): ?>
                                                                <div class="small text-muted mt-1">
                                                                    Assigned: <?= date('M j, Y', strtotime($app['sticker_assigned_at'])) ?>
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                        <?php if ($app['edit_consent_status'] === 'pending'): ?>
                                                            <button type="button" 
                                                                    class="btn btn-warning btn-sm ms-2" 
                                                                    disabled
                                                                    title="Edit consent request pending student approval">
                                                                <i class="mdi mdi-clock-alert"></i> Pending Consent
                                                            </button>
                                                        <?php elseif ($app['edit_consent_status'] === 'granted'): ?>
                                                            <button type="button" 
                                                                    class="btn btn-success btn-sm ms-2" 
                                                                    onclick="openEditStickerModal(<?= $app['id'] ?>, '<?= esc($app['name']) ?>', '<?= esc($app['application_number']) ?>', '<?= esc($app['sticker_number']) ?>')"
                                                                    title="Student granted consent - Click to edit sticker">
                                                                <i class="mdi mdi-check-circle"></i> Edit Sticker
                                                            </button>
                                                        <?php elseif ($app['edit_consent_status'] === 'denied'): ?>
                                                            <button type="button" 
                                                                    class="btn btn-danger btn-sm ms-2" 
                                                                    disabled
                                                                    title="Student denied edit request">
                                                                <i class="mdi mdi-close-circle"></i> Consent Denied
                                                            </button>
                                                        <?php else: ?>
                                                            <button type="button" 
                                                                    class="btn btn-outline-info btn-sm ms-2" 
                                                                    onclick="showEditConsentRequest(<?= $app['id'] ?>)"
                                                                    title="Request student consent to edit sticker">
                                                                <i class="mdi mdi-account-check"></i> Request Edit
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endif; ?>
                                            <?php elseif ($app['status'] === 'approved'): ?>
                                                <button type="button" 
                                                        class="btn btn-success btn-sm mb-2" 
                                                        onclick="openStickerAssignmentModal(<?= $app['id'] ?>, '<?= esc($app['name']) ?>', '<?= esc($app['application_number']) ?>', '<?= esc($app['applicant_type'] ?? 'visitor') ?>')"
                                                        title="Assign Sticker Number">
                                                    <i class="mdi mdi-qrcode me-1"></i>
                                                    Assign Sticker
                                                </button>
                                                <div class="small text-muted">
                                                    Click to assign manually
                                                </div>
                                            <?php else: ?>
                                                <span class="badge badge-secondary">
                                                    <i class="mdi mdi-minus me-1"></i>
                                                    N/A
                                                </span>
                                                <div class="small text-muted mt-1">
                                                    <?= $app['status'] === 'invalid' ? 'Invalid pass' : 'Awaiting approval' ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php
                                            $statusConfig = match($app['status']) {
                                                'pending' => ['badge-warning', 'clock'],
                                                'under_review' => ['badge-info', 'magnify'],
                                                'approved' => ['badge-success', 'check-circle'],
                                                'rejected' => ['badge-danger', 'close-circle'],
                                                'cancelled' => ['badge-secondary', 'cancel'],
                                                'expired' => ['badge-secondary', 'calendar-remove'],
                                                'invalid' => ['badge-danger', 'alert-triangle'],
                                                default => ['badge-secondary', 'help-circle']
                                            };
                                            ?>
                                            <div class="d-flex flex-column gap-1">
                                                <span class="badge <?= $statusConfig[0] ?>">
                                                    <i class="mdi mdi-<?= $statusConfig[1] ?> me-1"></i>
                                                    <?= ucfirst(str_replace('_', ' ', $app['status'])) ?>
                                                </span>
                                                <?php if ($app['status'] === 'approved' && isset($app['approval_stage'])): ?>
                                                    <?php 
                                                    $approvalStageConfig = match($app['approval_stage']) {
                                                        'partially_approved' => ['badge-warning', 'clock-fast'],
                                                        'fully_approved' => ['badge-success', 'check-all'],
                                                        default => ['badge-secondary', 'help-circle']
                                                    };
                                                    ?>
                                                    <span class="badge <?= $approvalStageConfig[0] ?>" style="width: fit-content;">
                                                        <i class="mdi mdi-<?= $approvalStageConfig[1] ?> me-1"></i>
                                                        <?= ucfirst(str_replace('_', ' ', $app['approval_stage'])) ?>
                                                    </span>
                                                <?php endif; ?>
                                                <span class="badge badge-primary" style="width: fit-content;">
                                                    <i class="mdi mdi-currency-php me-1"></i>₱<?= number_format($app['price'] ?? 0, 2) ?>
                                                </span>
                                            </div>
                                            
                                            <?php if ($app['status'] === 'invalid' && !empty($app['invalidation_reason'])): ?>
                                                <div class="small text-warning mt-1" title="<?= esc($app['invalidation_reason']) ?>">
                                                    <i class="mdi mdi-information me-1"></i><?= esc(substr($app['invalidation_reason'], 0, 30)) ?>...
                                                </div>
                                            <?php elseif ($app['status'] !== 'approved'): ?>
                                                <div class="small text-muted mt-1">
                                                    <i class="mdi mdi-information me-1"></i>GSU approval required
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <button type="button" 
                                                        class="btn btn-primary btn-sm"
                                                        onclick="openVehiclePassModal(<?= $app['id'] ?>)"
                                                        title="View Details">
                                                    <i class="mdi mdi-eye"></i>
                                                </button>
                                                
                                                <?php if (!empty($app['or_document']) || !empty($app['cr_document']) || !empty($app['id_document']) || !empty($app['student_id_scan'])): ?>
                                                    <button type="button" 
                                                            class="btn btn-outline-info btn-sm" 
                                                            title="View Documents"
                                                            onclick="viewDocuments(<?= $app['id'] ?>)">
                                                        <i class="mdi mdi-file-document"></i>
                                                    </button>
                                                <?php endif; ?>
                                                
                                                <?php 
                                                // Only show if sticker is assigned and no pending consent request
                                                if (!empty($app['sticker_number']) && (empty($app['edit_consent_requested']) || $app['edit_consent_status'] !== 'pending')): 
                                                ?>
                                                    <button type="button" 
                                                            class="btn btn-outline-warning btn-sm" 
                                                            onclick="showEditConsentRequest(<?= $app['id'] ?>)"
                                                            title="Request edit consent">
                                                        <i class="mdi mdi-pencil"></i>
                                                    </button>
                                                <?php endif; ?>
                                                
                                                <?php 
                                                // Show consent status badge if there's a request
                                                if (!empty($app['edit_consent_requested'])): 
                                                    if ($app['edit_consent_status'] === 'pending'): 
                                                ?>
                                                    <span class="badge bg-warning text-dark ms-1">
                                                        <i class="mdi mdi-clock-alert"></i> Consent Pending
                                                    </span>
                                                <?php 
                                                    elseif ($app['edit_consent_status'] === 'granted'): 
                                                ?>
                                                    <span class="badge bg-success ms-1">
                                                        <i class="mdi mdi-check"></i> Granted
                                                    </span>
                                                <?php 
                                                    elseif ($app['edit_consent_status'] === 'denied'): 
                                                ?>
                                                    <span class="badge bg-danger ms-1">
                                                        <i class="mdi mdi-close"></i> Denied
                                                    </span>
                                                <?php 
                                                    endif;
                                                endif; 
                                                ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Sticker Assignment Modal -->
<div class="modal fade" id="stickerAssignmentModal" tabindex="-1" aria-labelledby="stickerAssignmentModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="stickerAssignmentModalLabel">Assign Sticker Number</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="stickerAssignmentForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label"><strong>Student Name:</strong></label>
                        <div id="assignmentStudentName" class="form-control-plaintext"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><strong>Application Number:</strong></label>
                        <div id="assignmentApplicationNumber" class="form-control-plaintext"></div>
                    </div>
                    <hr>
                    <div class="mb-3">
                        <label for="stickerNumber" class="form-label"><strong>Sticker Number:</strong></label>
                        <input type="text" 
                               class="form-control" 
                               id="stickerNumber" 
                               name="sticker_number" 
                               placeholder="Enter sticker number (e.g., ST2024-001)" 
                               pattern="[A-Z0-9-]+"
                               maxlength="20"
                               title="Please enter a valid sticker number (letters, numbers, and hyphens only)"
                               required>
                        <div class="form-text">This number will be printed on the vehicle pass sticker</div>
                    </div>
                    <input type="hidden" id="assignmentPassId" name="pass_id">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success" id="assignStickerBtn">
                        <i class="mdi mdi-qrcode me-1"></i>
                        Assign Sticker
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Sticker Modal -->
<div class="modal fade" id="editStickerModal" tabindex="-1" aria-labelledby="editStickerModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editStickerModalLabel">Edit Sticker Number</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editStickerForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label"><strong>Student Name:</strong></label>
                        <div id="editStudentName" class="form-control-plaintext"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><strong>Application Number:</strong></label>
                        <div id="editApplicationNumber" class="form-control-plaintext"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><strong>Current Sticker Number:</strong></label>
                        <div id="currentStickerNumber" class="form-control-plaintext text-primary fw-bold"></div>
                    </div>
                    <hr>
                    <div class="mb-3">
                        <label for="newStickerNumber" class="form-label"><strong>New Sticker Number:</strong></label>
                        <input type="text" 
                               class="form-control" 
                               id="newStickerNumber" 
                               name="sticker_number" 
                               placeholder="Enter new sticker number (e.g., ST2024-002)" 
                               pattern="[A-Z0-9-]+"
                               maxlength="20"
                               title="Please enter a valid sticker number (letters, numbers, and hyphens only)"
                               required>
                        <div class="form-text">This will replace the current sticker number</div>
                    </div>
                    <div class="alert alert-warning">
                        <i class="mdi mdi-alert-triangle me-2"></i>
                        <strong>Warning:</strong> Changing the sticker number will notify the student and update their vehicle pass.
                    </div>
                    <input type="hidden" id="editPassId" name="pass_id">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="updateStickerBtn">
                        <i class="mdi mdi-pencil me-1"></i>
                        Update Sticker
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Vehicle Pass Details Modal -->
<div class="modal fade" id="vehiclePassDetailsModal" tabindex="-1" aria-labelledby="vehiclePassDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="vehiclePassDetailsModalLabel">
                    <i class="mdi mdi-car me-2"></i>
                    Vehicle Pass Application Details
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div id="vehiclePassModalContent">
                    <div class="d-flex justify-content-center align-items-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <span class="ms-3">Loading application details...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close me-1"></i>Close
                </button>
                <button type="button" class="btn btn-primary" id="refreshModalBtn" onclick="refreshVehiclePassModal()">
                    <i class="mdi mdi-refresh me-1"></i>Refresh
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Document Viewer Modal - NOW SMALL SIZE -->
<div class="modal fade" id="documentModal" tabindex="-1" aria-labelledby="documentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-scrollable modal-dialog-centered" style="max-width: 400px !important;">
        <div class="modal-content" style="max-width: 400px !important; max-height: 70vh; border-radius: 0.75rem; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);">
            <!-- Modal Header -->
            <div class="modal-header" style="background: linear-gradient(to right, #2563eb, #1e40af); padding: 1rem; border-bottom: none;">
                <div class="d-flex align-items-center flex-grow-1">
                    <i class="fas fa-file-image" style="font-size: 1rem; color: white; margin-right: 0.5rem;"></i>
                    <h6 id="documentModalTitle" class="text-white mb-0 fw-bold" style="font-size: 0.875rem;">Document Viewer</h6>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <!-- Modal Body - Scrollable -->
            <div class="modal-body" style="background-color: #f9fafb; padding: 0.5rem; overflow-y: auto; max-height: calc(60vh - 120px);">
                <div id="documentModalContent">
                    <!-- Content will be loaded here -->
                </div>
            </div>
            
            <!-- Modal Footer -->
            <div class="modal-footer" style="background-color: #e5e7eb; padding: 0.5rem 1rem; border-top: 1px solid #d1d5db;">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i>Close
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Consent Request Modal -->
<div class="modal fade" id="editConsentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title">
                    <i class="mdi mdi-pencil"></i> Request Sticker Edit Consent
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="consentApplicationId">
                <div class="alert alert-info">
                    <i class="mdi mdi-information"></i>
                    You are requesting permission from the student to edit their vehicle sticker number.
                </div>
                <div class="mb-3">
                    <label class="form-label">Reason for Edit <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="consentReason" rows="4" 
                              placeholder="Please explain why you need to edit the sticker number..." 
                              required minlength="10"></textarea>
                    <small class="text-muted">Minimum 10 characters</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-warning" onclick="submitConsentRequest()">
                    <i class="mdi mdi-send"></i> Send Request
                </button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script>
// Enhanced Vehicle Pass Management with Skydash UI integration
console.log('🚗 Vehicle Pass Management with Skydash UI loaded');

// Current filter state
let currentFilters = {
    status: 'all',
    search: ''
};

// Current modal application ID
let currentModalApplicationId = null;

document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Vehicle Pass Management initialized');
    
    // Initialize with all applications visible
    applyAllFilters();
    
    // Check if we need to open a modal from redirect
    <?php if (session()->getFlashdata('openModal')): ?>
        const applicationId = <?= session()->getFlashdata('openModal') ?>;
        setTimeout(() => {
            openVehiclePassModal(applicationId);
        }, 500);
    <?php endif; ?>
});

// Open vehicle pass details modal
function openVehiclePassModal(applicationId) {
    currentModalApplicationId = applicationId;
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('vehiclePassDetailsModal'));
    modal.show();
    
    // Load content
    loadVehiclePassModalContent(applicationId);
}

// Load modal content via AJAX
function loadVehiclePassModalContent(applicationId) {
    const modalContent = document.getElementById('vehiclePassModalContent');
    
    // Show loading state
    modalContent.innerHTML = `
        <div class="d-flex justify-content-center align-items-center py-5">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <span class="ms-3">Loading application details...</span>
        </div>
    `;
    
    // Fetch modal content
    fetch(`<?= base_url('admin/vehicle-passes/modal/') ?>${applicationId}`, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            modalContent.innerHTML = data.html;
            console.log('✅ Vehicle pass modal content loaded');
        } else {
            modalContent.innerHTML = `
                <div class="alert alert-danger m-4">
                    <div class="d-flex align-items-center">
                        <i class="mdi mdi-alert-triangle me-2"></i>
                        <div>
                            <strong>Error Loading Application</strong>
                            <p class="mb-0">${data.error || 'An unexpected error occurred'}</p>
                        </div>
                    </div>
                </div>
            `;
            console.error('❌ Failed to load vehicle pass modal:', data.error);
        }
    })
    .catch(error => {
        modalContent.innerHTML = `
            <div class="alert alert-danger m-4">
                <div class="d-flex align-items-center">
                    <i class="mdi mdi-alert-triangle me-2"></i>
                    <div>
                        <strong>Network Error</strong>
                        <p class="mb-0">Failed to load application details. Please try again.</p>
                    </div>
                </div>
            </div>
        `;
        console.error('❌ Network error loading vehicle pass modal:', error);
    });
}

// Refresh document in modal
function refreshDocument() {
    if (currentModalApplicationId) {
        const documentModalTitle = document.getElementById('documentModalTitle');
        if (documentModalTitle && documentModalTitle.textContent) {
            const documentName = documentModalTitle.textContent.replace('Document Viewer', '').trim();
            const documentType = currentDocumentType || 'student_id_scan'; // fallback
            openDocumentModal(currentModalApplicationId, documentType, documentName);
            showToast('Refreshing document...', 'info');
        }
    }
}

// Global variables for document modal state
let currentDocumentType = null;

// Refresh modal content
function refreshVehiclePassModal() {
    if (currentModalApplicationId) {
        loadVehiclePassModalContent(currentModalApplicationId);
        showToast('Refreshing application details...', 'info');
    }
}

// Function to open document in modal
function openDocumentModal(applicationId, docType, docName) {
    console.log('🔥 openDocumentModal called with:', applicationId, docType, docName);
    const documentUrl = `<?= base_url('admin/vehicle-passes/view-document/') ?>${applicationId}/${docType}`;
    
    // Create document modal HTML
    const modalHTML = `
        <div class="modal fade" id="documentViewerModal" tabindex="-1" aria-labelledby="documentViewerModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title" id="documentViewerModalLabel">
                            <i class="mdi mdi-file-document me-2"></i>
                            Document Preview - ${docName}
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-2" style="background-color: #f8f9fa;">
                        <div class="d-flex justify-content-center align-items-center py-3">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading document...</span>
                            </div>
                            <span class="ms-3">Loading document...</span>
                        </div>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
                            <i class="mdi mdi-close me-1"></i>Close
                        </button>
                        <a href="${documentUrl}" target="_blank" class="btn btn-primary btn-sm">
                            <i class="mdi mdi-open-in-new me-1"></i>Open in New Tab
                        </a>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Remove existing document modal if any
    const existingModal = document.getElementById('documentViewerModal');
    if (existingModal) {
        existingModal.remove();
    }
    
    // Add modal to DOM
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    
    // Show modal
    const documentModal = new bootstrap.Modal(document.getElementById('documentViewerModal'));
    console.log('🔥 Modal created with size modal-lg, showing now...');
    documentModal.show();
    
    // Load document content
    const modalBody = document.querySelector('#documentViewerModal .modal-body');
    
    // Create iframe for document viewing
    const iframe = document.createElement('iframe');
    iframe.src = documentUrl;
    iframe.style.width = '100%';
    iframe.style.height = '400px';
    iframe.style.border = 'none';
    iframe.onload = function() {
        modalBody.innerHTML = '';
        modalBody.appendChild(iframe);
    };
    iframe.onerror = function() {
        modalBody.innerHTML = `
            <div class="alert alert-danger m-4">
                <div class="d-flex align-items-center">
                    <i class="mdi mdi-alert-triangle me-2"></i>
                    <div>
                        <strong>Error Loading Document</strong>
                        <p class="mb-0">Unable to load the document. Please try opening it in a new tab.</p>
                    </div>
                </div>
            </div>
        `;
    };
    
    // Clean up modal when hidden
    document.getElementById('documentViewerModal').addEventListener('hidden.bs.modal', function () {
        this.remove();
    });
}

// Filter applications by status
function filterApplications(value, filterType) {
    currentFilters[filterType] = value;
    
    // Update tab appearance
    updateTabAppearance(value, filterType);
    
    // Apply all filters
    applyAllFilters();
}

// Update tab visual states
function updateTabAppearance(value, filterType) {
    if (filterType === 'status') {
        // Update status tabs
        document.querySelectorAll('.nav-link').forEach(tab => {
            tab.classList.remove('active');
        });
        
        // Activate selected tab
        const activeTab = document.getElementById(`${value}-tab`);
        if (activeTab) {
            activeTab.classList.add('active');
        }
    }
}

// Apply all filters (status and search)
function applyAllFilters() {
    const rows = document.querySelectorAll('.application-row');
    let visibleCount = 0;
    
    rows.forEach(row => {
        let showRow = true;
        
        // Status filter
        if (currentFilters.status !== 'all') {
            const rowStatus = row.getAttribute('data-status');
            if (rowStatus !== currentFilters.status) {
                showRow = false;
            }
        }
        
        // Search filter
        if (currentFilters.search !== '' && showRow) {
            const searchableText = row.getAttribute('data-searchable');
            if (!searchableText.includes(currentFilters.search.toLowerCase())) {
                showRow = false;
            }
        }
        
        // Show/hide row
        if (showRow) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });
    
    // Update empty state
    updateEmptyState(visibleCount);
}

// Apply search filter
function applySearchFilter() {
    const searchInput = document.getElementById('searchInput');
    currentFilters.search = searchInput.value.trim();
    applyAllFilters();
}

// Clear search
function clearSearch() {
    const searchInput = document.getElementById('searchInput');
    searchInput.value = '';
    currentFilters.search = '';
    applyAllFilters();
}

// Update empty state display
function updateEmptyState(visibleCount) {
    const tbody = document.querySelector('tbody');
    let emptyRow = document.getElementById('empty-state-row');
    
    if (visibleCount === 0) {
        // Show empty state
        if (!emptyRow) {
            emptyRow = document.createElement('tr');
            emptyRow.id = 'empty-state-row';
            emptyRow.innerHTML = `
                <td colspan="6" class="text-center py-5">
                    <div class="d-flex flex-column align-items-center">
                        <div class="bg-light rounded-circle d-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px;">
                            <i class="mdi mdi-inbox text-muted" style="font-size: 32px;"></i>
                        </div>
                        <h5 class="font-weight-medium">No Applications Found</h5>
                        <p class="text-muted">No vehicle pass applications match your current filters</p>
                        <p class="text-muted small">Try adjusting your filters to see more results</p>
                    </div>
                </td>
            `;
            tbody.appendChild(emptyRow);
        }
        emptyRow.style.display = '';
    } else {
        // Hide empty state
        if (emptyRow) {
            emptyRow.style.display = 'none';
        }
    }
}

// Open edit sticker modal
function openEditStickerModal(passId, studentName, applicationNumber, currentSticker) {
    console.log('📝 [EDIT-STICKER] Opening edit modal for pass ID:', passId);
    
    // Populate modal fields
    document.getElementById('editStudentName').textContent = studentName;
    document.getElementById('editApplicationNumber').textContent = applicationNumber;
    document.getElementById('currentStickerNumber').textContent = currentSticker;
    document.getElementById('editPassId').value = passId;
    document.getElementById('newStickerNumber').value = ''; // Clear input
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('editStickerModal'));
    modal.show();
    
    // Focus on the input field
    setTimeout(() => {
        document.getElementById('newStickerNumber').focus();
    }, 500);
}

// Handle edit sticker form submission
document.getElementById('editStickerForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const submitBtn = document.getElementById('updateStickerBtn');
    const originalBtnText = submitBtn.innerHTML;
    
    try {
        // Show loading state
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<div class="spinner-border spinner-border-sm me-2" role="status"></div>Updating...';
        
        const formData = new FormData(this);
        const passId = document.getElementById('editPassId').value;
        const newStickerNumber = document.getElementById('newStickerNumber').value.trim().toUpperCase();
        const currentSticker = document.getElementById('currentStickerNumber').textContent;
        
        console.log('📝 [EDIT-STICKER] Submitting update:', {
            pass_id: passId,
            old_sticker: currentSticker,
            new_sticker: newStickerNumber
        });
        
        // Validate sticker number format
        if (!/^[A-Z0-9-]{1,20}$/.test(newStickerNumber)) {
            throw new Error('Invalid sticker number format. Use uppercase letters, numbers, and hyphens only (max 20 characters)');
        }
        
        // Check if the new sticker is the same as current
        if (newStickerNumber === currentSticker) {
            throw new Error('New sticker number is the same as current sticker number');
        }
        
        // Prepare request data
        const requestData = {
            vehicle_pass_id: passId,
            sticker_number: newStickerNumber
        };
        
        // Submit update request
        const response = await fetch('<?= base_url('admin/vehicle-passes/update-sticker') ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(requestData)
        });
        
        const result = await response.json();
        
        if (result.success) {
            // Success - close modal and refresh page
            const modal = bootstrap.Modal.getInstance(document.getElementById('editStickerModal'));
            modal.hide();
            
            showToast(result.message || 'Sticker number updated successfully!', 'success');
            
            // Refresh page to show updated data
            setTimeout(() => {
                window.location.reload();
            }, 1500);
            
            console.log('✅ [EDIT-STICKER] Update successful:', result.data);
        } else {
            throw new Error(result.error || 'Failed to update sticker number');
        }
        
    } catch (error) {
        console.error('🚨 [EDIT-STICKER] Update error:', error);
        showToast('Error: ' + error.message, 'error');
        
        // Reset button
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnText;
    }
});

function openStickerAssignmentModal(passId, studentName, applicationNumber, applicantType = null) {
    // Use the global editStickerFromModal function from skydash_admin_layout.php
    // This function now supports filtering stickers by applicant type
    if (typeof window.editStickerFromModal === 'function') {
        console.log('🎫 Using editStickerFromModal with applicant type filtering:', applicantType);
        window.editStickerFromModal(passId, applicationNumber, studentName, null, applicantType);
    } else {
        // Fallback to basic modal if the new function is not available
        console.log('🎫 Fallback: Using basic stickerAssignmentModal');
        document.getElementById('assignmentStudentName').textContent = studentName;
        document.getElementById('assignmentApplicationNumber').textContent = applicationNumber;
        document.getElementById('assignmentPassId').value = passId;
        
        // Clear previous sticker number
        document.getElementById('stickerNumber').value = '';
        
        // Show modal
        const modal = new bootstrap.Modal(document.getElementById('stickerAssignmentModal'));
        modal.show();
    }
}

// Alias function for compatibility - in case any code calls showStickerAssignmentModal
function showStickerAssignmentModal(passId, studentName, applicationNumber, applicantType = null) {
    openStickerAssignmentModal(passId, studentName, applicationNumber, applicantType);
}

// Open QR Scanner for vehicle pass sticker assignment
function openVehiclePassQRScanner() {
    // Use the existing QR scanner modal from the main layout
    if (typeof window.openQRScanner === 'function') {
        window.openQRScanner();
        showToast('QR Scanner opened. Scan a sticker to assign.', 'info');
    } else {
        console.log('QR Scanner modal function not available');
        showToast('QR Scanner functionality not available', 'warning');
    }
}

// Handle sticker assignment form submission
document.addEventListener('DOMContentLoaded', function() {
    const stickerAssignmentForm = document.getElementById('stickerAssignmentForm');
    if (stickerAssignmentForm) {
        stickerAssignmentForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const passId = document.getElementById('assignmentPassId').value;
            const stickerNumber = document.getElementById('stickerNumber').value.trim().toUpperCase();
            const submitBtn = document.getElementById('assignStickerBtn');
            
            // Validate required fields
            if (!passId || !stickerNumber) {
                showToast('Please fill in all required fields', 'error');
                return;
            }
            
            // Validate sticker number format
            const stickerPattern = /^[A-Z0-9-]+$/;
            if (!stickerPattern.test(stickerNumber)) {
                showToast('Sticker number can only contain letters, numbers, and hyphens', 'error');
                return;
            }
            
            if (stickerNumber.length < 3) {
                showToast('Sticker number must be at least 3 characters long', 'error');
                return;
            }
            
            // Disable submit button and show loading
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin me-1"></i> Assigning...';
            
            // Create form data
            const formData = new FormData();
            formData.append('vehicle_pass_id', passId);
            formData.append('sticker_number', stickerNumber);
            
            // Make AJAX request using jQuery if available, otherwise use fetch
            if (typeof $ !== 'undefined') {
                // Use jQuery AJAX
                $.ajax({
                    url: '<?= base_url('admin/vehicle-passes/assign-sticker') ?>',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            showToast(response.message || 'Sticker number assigned successfully!', 'success');

                            // Close modal
                            $('#stickerAssignmentModal').modal('hide');

                            // Update the specific table row dynamically
                            const passId = $('#assignmentPassId').val();
                            const assignedStickerNumber = $('#stickerNumber').val();
                            updateTableRowAfterSticker(passId, assignedStickerNumber);

                            // Do not reload the page; UI updated dynamically
                        } else {
                            showToast(response.error || response.message || 'Failed to assign sticker number', 'error');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', xhr.responseText);
                        let errorMessage = 'An error occurred while assigning the sticker number';
                        
                        try {
                            const errorResponse = JSON.parse(xhr.responseText);
                            errorMessage = errorResponse.error || errorResponse.message || errorMessage;
                        } catch (e) {
                            // If not JSON, use default message
                        }
                        
                        showToast(errorMessage, 'error');
                    },
                    complete: function() {
                        // Re-enable submit button
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = '<i class="mdi mdi-qrcode me-1"></i> Assign Sticker';
                    }
                });
            } else {
                // Use fetch API as fallback
                fetch('<?= base_url('admin/vehicle-passes/assign-sticker') ?>', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        showToast(data.message || 'Sticker number assigned successfully!', 'success');
                        
                        // Close modal
                        const modal = bootstrap.Modal.getInstance(document.getElementById('stickerAssignmentModal'));
                        if (modal) {
                            modal.hide();
                        }

                        // Update table row dynamically (no full page reload)
                        updateTableRowAfterSticker(passId, stickerNumber);
                    } else {
                        showToast(data.error || data.message || 'Failed to assign sticker number', 'error');
                    }
                })
                .catch(error => {
                    console.error('Fetch Error:', error);
                    showToast('An error occurred while assigning the sticker number', 'error');
                })
                .finally(() => {
                    // Re-enable submit button
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="mdi mdi-qrcode me-1"></i> Assign Sticker';
                });
            }
        });
    }
});

// Update table row after successful sticker assignment
function updateTableRowAfterSticker(passId, stickerNumber) {
    // Find the table row for this vehicle pass
    const tableRows = document.querySelectorAll('tr.application-row');
    
    tableRows.forEach(row => {
        // Check if this row corresponds to the updated vehicle pass
        const assignButton = row.querySelector(`button[onclick*="openStickerAssignmentModal(${passId}"]`);
        if (assignButton) {
            // Find the sticker number cell (4th column - index 3)
            const stickerCell = row.cells[3]; // Sticker Number column
            if (stickerCell) {
                // Replace the assign button with success badge
                stickerCell.innerHTML = `
                    <span class="badge badge-success">
                        <i class="mdi mdi-check-circle me-1"></i>
                        ${stickerNumber}
                    </span>
                    <div class="small text-muted mt-1">
                        Assigned: ${new Date().toLocaleDateString()}
                    </div>
                `;
            }
            
            // Add a brief highlight animation
            row.style.backgroundColor = '#d4edda';
            setTimeout(() => {
                row.style.backgroundColor = '';
            }, 3000);
            
            return;
        }
    });
}

// Clear form when modal is hidden
$(document).on('hidden.bs.modal', '#stickerAssignmentModal', function() {
    $('#stickerNumber').val('');
    $('#assignmentStudentName').text('');
    $('#assignmentApplicationNumber').text('');
    $('#assignmentPassId').val('');
});

// View documents for an application
function viewDocuments(applicationId) {
    // Open the vehicle pass modal which contains document viewing functionality
    openVehiclePassModal(applicationId);
    showToast('Opening application details with documents...', 'info');
}

// Open document modal function
function openDocumentModal(applicationId, documentType, documentName) {
    console.log('📄 Opening document modal:', applicationId, documentType, documentName);
    
    // Store current document info for refresh functionality
    currentDocumentType = documentType;
    
    // Set modal title
    document.getElementById('documentModalTitle').textContent = documentName;
    
    // Show loading state
    const documentContent = document.getElementById('documentModalContent');
    documentContent.innerHTML = `
        <div style="padding: 1.5rem; display: flex; justify-content: center; align-items: center; min-height: 400px;">
            <div class="text-center">
                <div class="spinner-border text-primary mb-3" role="status">
                    <span class="sr-only">Loading...</span>
                </div>
                <p class="text-muted">Loading document...</p>
            </div>
        </div>
    `;
    
    // Show the modal
    const modal = new bootstrap.Modal(document.getElementById('documentModal'));
    modal.show();
    
    // Load document
    const documentUrl = `<?= base_url('admin/vehicle-passes/view-document') ?>/${applicationId}/${documentType}`;
    console.log('📄 Loading document from:', documentUrl);
    console.log('📄 Document URL debugging - URL should have vehicle-passes (plural)');
    
    // First, test admin authentication
    fetch('<?= base_url('admin/vehicle-passes/test-auth') ?>')
        .then(response => response.json())
        .then(authData => {
            console.log('Admin auth status:', authData);
            if (!authData.admin_logged_in) {
                console.error('❌ Admin not logged in!');
                documentContent.innerHTML = `
                    <div class="text-center py-5">
                        <div class="mb-4">
                            <i class="mdi mdi-alert-circle-outline text-danger" style="font-size: 48px;"></i>
                        </div>
                        <h5 class="text-danger">Authentication Error</h5>
                        <p class="text-muted mb-4">Admin session has expired. Please login again.</p>
                        <a href="<?= base_url('admin/login') ?>" class="btn btn-primary">
                            <i class="mdi mdi-login me-1"></i> Login
                        </a>
                    </div>
                `;
                return;
            }
            
            // Test if basic routing works first
            console.log('📄 Testing basic routing...');
            
            // Test 1: Direct PHP file (should always work)
            fetch('<?= base_url('test-simple-routing.php') ?>')
                .then(response => response.json())
                .then(directData => {
                    console.log('📄 Direct PHP file test:', directData);
                    
                    // Test 2: CodeIgniter route
                    return fetch('<?= base_url('test-direct-route') ?>');
                })
                .then(response => response.json())
                .then(testData => {
                    console.log('📄 CodeIgniter routing test:', testData);
                    // If basic routing works, try document loading
                    loadDocumentAfterAuth();
                })
                .catch(error => {
                    console.error('❌ Routing tests failed:', error);
                    console.log('📄 Trying document loading anyway...');
                    loadDocumentAfterAuth(); // Try anyway
                });
        })
        .catch(error => {
            console.error('🔐 Auth check failed:', error);
            loadDocumentAfterAuth(); // Try anyway
        });
    
    function loadDocumentAfterAuth() {
        // Use the verified working GSU route directly
        console.log('📄 Using confirmed working GSU admin route...');
        
        const gsuAdminUrl = `<?= base_url('gsu-admin/vehicle-pass/view-document') ?>/${applicationId}/${documentType}`;
        console.log('📄 GSU Admin route URL:', gsuAdminUrl);
        
        // Load the document directly using the GSU route that we know works
        const actualDocumentUrl = gsuAdminUrl;
        
        // Display document with same structure as student view
        documentContent.innerHTML = `
            <div style="padding: 1.5rem;">
                <div style="display: flex; justify-content: center; align-items: center;">
                    <img src="${actualDocumentUrl}" 
                         alt="${documentName}" 
                         class="img-fluid" 
                         style="width: 100%; height: auto; border-radius: 0.5rem; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05); max-width: 100%; object-fit: contain;" 
                         id="documentImage">
                </div>
            </div>
        `;
        
        // Add proper event listeners after DOM insertion
        const documentImage = document.getElementById('documentImage');
        
        if (documentImage) {
            documentImage.onload = function() {
                console.log('📄 GSU route image loaded successfully');
            };
            
            documentImage.onerror = function() {
                this.style.display = 'none';
                loadDocumentFallback();
            };
        }
    } // End of loadDocumentAfterAuth function
    
    // Fallback function if GSU route fails
    function loadDocumentFallback() {
        console.log('📄 GSU route failed, trying universal controller fallback...');
        
        const universalUrl = `<?= base_url('document-serve/vehicle-pass') ?>/${applicationId}/${documentType}`;
        console.log('📄 Trying universal controller:', universalUrl);
        
        documentContent.innerHTML = `
            <div style="padding: 1.5rem;">
                <div style="display: flex; justify-content: center; align-items: center;">
                    <img src="${universalUrl}" 
                         alt="${documentName}" 
                         class="img-fluid" 
                         style="width: 100%; height: auto; border-radius: 0.5rem; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05); max-width: 100%; object-fit: contain;" 
                         id="fallbackImage">
                </div>
            </div>
        `;
        
        // Add proper event listeners for fallback image
        const fallbackImage = document.getElementById('fallbackImage');
        
        if (fallbackImage) {
            fallbackImage.onload = function() {
                console.log('📄 Universal controller worked');
            };
            
            fallbackImage.onerror = function() {
                console.error('📄 Universal controller also failed');
                loadDocumentError();
            };
        }
    }
    
    // Final error state
    function loadDocumentError() {
        console.error('📄 All routes failed in modal');
        const gsuAdminUrl = `<?= base_url('gsu-admin/vehicle-pass/view-document') ?>/${applicationId}/${documentType}`;
        const universalUrl = `<?= base_url('document-serve/vehicle-pass') ?>/${applicationId}/${documentType}`;
        
        documentContent.innerHTML = `
            <div class="text-center py-5">
                <div class="mb-4">
                    <i class="mdi mdi-alert-circle-outline text-danger" style="font-size: 48px;"></i>
                </div>
                <h5 class="text-danger">Error Loading Document in Modal</h5>
                <p class="text-muted mb-4">
                    The document exists but failed to load in the modal viewer.
                </p>
                <div class="alert alert-info">
                    <strong>Known Working Route:</strong><br>
                    <a href="${gsuAdminUrl}" target="_blank">${gsuAdminUrl}</a>
                </div>
                <div class="alert alert-info">
                    <strong>Debug Info:</strong><br>
                    Application ID: ${applicationId}<br>
                    Document Type: ${documentType}
                </div>
                <div class="d-flex justify-content-center gap-2 flex-wrap">
                    <a href="${gsuAdminUrl}" target="_blank" class="btn btn-primary">
                        <i class="mdi mdi-open-in-new me-1"></i> Open GSU Route (New Tab)
                    </a>
                    <a href="${universalUrl}" target="_blank" class="btn btn-outline-primary">
                        <i class="mdi mdi-open-in-new me-1"></i> Try Universal Route (New Tab)
                    </a>
                    <button type="button" class="btn btn-secondary" onclick="openDocumentModal(${applicationId}, '${documentType}', '${documentName}')">
                        <i class="mdi mdi-refresh me-1"></i> Retry Modal
                    </button>
                </div>
            </div>
        `;
    }
} // End of openDocumentModal function

// Show success/error messages
<?php if (session()->getFlashdata('success')): ?>
    showToast('<?= addslashes(session()->getFlashdata('success')) ?>', 'success');
<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>
    showToast('<?= addslashes(session()->getFlashdata('error')) ?>', 'error');
<?php endif; ?>

console.log('✅ Skydash Vehicle Pass Management scripts loaded successfully');

// OVERRIDE: Force replace any existing openDocumentModal function
window.openDocumentModal = function(applicationId, docType, docName) {
    console.log('🔥 OVERRIDE openDocumentModal called with:', applicationId, docType, docName);
    const documentUrl = `<?= base_url('admin/vehicle-passes/view-document/') ?>${applicationId}/${docType}`;
    
    // Create document modal HTML with SMALLER size (modal-sm for SMALLEST possible)
    const modalHTML = `
        <div class="modal fade" id="documentViewerModal" tabindex="-1" aria-labelledby="documentViewerModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-sm modal-dialog-centered" style="max-width: 400px !important;">
                <div class="modal-content" style="max-width: 400px !important;">
                    <div class="modal-header bg-primary text-white">
                        <h6 class="modal-title" id="documentViewerModalLabel">
                            <i class="mdi mdi-file-document me-2"></i>
                            ${docName}
                        </h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-2" style="background-color: #f8f9fa;">
                        <div class="d-flex justify-content-center align-items-center py-3">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading document...</span>
                            </div>
                            <span class="ms-3">Loading...</span>
                        </div>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
                            <i class="mdi mdi-close me-1"></i>Close
                        </button>
                        <a href="${documentUrl}" target="_blank" class="btn btn-primary btn-sm">
                            <i class="mdi mdi-open-in-new me-1"></i>Open Full Size
                        </a>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Remove existing document modal if any
    const existingModal = document.getElementById('documentViewerModal');
    if (existingModal) {
        existingModal.remove();
    }
    
    // Add modal to DOM
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    
    // Show modal
    const documentModal = new bootstrap.Modal(document.getElementById('documentViewerModal'), {
        backdrop: true,
        keyboard: true,
        focus: true
    });
    console.log('🔥 Modal created with SMALLEST size (modal-sm + max-width 400px), showing now...');
    documentModal.show();
    
    // Load document content
    const modalBody = document.querySelector('#documentViewerModal .modal-body');
    
    // Create iframe for document viewing with SMALL dimensions
    const iframe = document.createElement('iframe');
    iframe.src = documentUrl;
    iframe.style.width = '100%';
    iframe.style.height = '250px'; // Very small height
    iframe.style.border = 'none';
    iframe.onload = function() {
        modalBody.innerHTML = '';
        modalBody.appendChild(iframe);
        console.log('📄 Document loaded in small iframe (250px height)');
    };
    iframe.onerror = function() {
        modalBody.innerHTML = `
            <div class="alert alert-danger m-2">
                <div class="d-flex align-items-center">
                    <i class="mdi mdi-alert-triangle me-2"></i>
                    <div>
                        <strong>Error Loading Document</strong>
                        <p class="mb-0">Unable to load the document. Please try opening it in a new tab.</p>
                    </div>
                </div>
            </div>
        `;
    };
    
    // Clean up modal when hidden
    document.getElementById('documentViewerModal').addEventListener('hidden.bs.modal', function () {
        this.remove();
    });
};

console.log('🔥 OVERRIDE: openDocumentModal function forcibly replaced');

// DEBUG: Test function immediately
console.log('🧪 Testing modal override - available modals:');
document.querySelectorAll('.modal').forEach((modal, index) => {
    console.log(`Modal ${index + 1}:`, modal.id, modal.className);
});
// Add test function for modal debugging
function testModalSize() {
    console.log('🧪 [TEST] Creating test modal with modal-sm size (SMALLEST)');
    
    const testModalHTML = `
        <div class="modal fade" id="testModalSize" tabindex="-1">
            <div class="modal-dialog modal-sm modal-dialog-centered" style="max-width: 400px !important;">
                <div class="modal-content" style="max-width: 400px !important;">
                    <div class="modal-header bg-success text-white">
                        <h6 class="modal-title">🧪 SMALL Test Modal</h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <h6>This modal uses "modal-sm" class</h6>
                        <p><strong>This should be VERY SMALL!</strong></p>
                        <p>If this modal is still large, then SkyDash CSS is overriding Bootstrap modal sizes.</p>
                        <div class="alert alert-info">
                            <small><strong>Expected:</strong> This should be a small modal (400px max width).</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Remove existing test modal
    const existing = document.getElementById('testModalSize');
    if (existing) existing.remove();
    
    // Add to DOM
    document.body.insertAdjacentHTML('beforeend', testModalHTML);
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('testModalSize'));
    modal.show();
    
    // Clean up
    document.getElementById('testModalSize').addEventListener('hidden.bs.modal', function () {
        this.remove();
    });
}

// Edit Consent Request Functions
function showEditConsentRequest(applicationId) {
    document.getElementById('consentApplicationId').value = applicationId;
    document.getElementById('consentReason').value = '';
    const modal = new bootstrap.Modal(document.getElementById('editConsentModal'));
    modal.show();
}

function submitConsentRequest() {
    const applicationId = document.getElementById('consentApplicationId').value;
    const reason = document.getElementById('consentReason').value.trim();
    
    if (!reason || reason.length < 10) {
        showToast('Please provide a reason (minimum 10 characters)', 'error');
        return;
    }
    
    fetch(`<?= base_url('admin/vehicle-pass/request-edit-consent') ?>/${applicationId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ reason: reason })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast(data.message, 'success');
            bootstrap.Modal.getInstance(document.getElementById('editConsentModal')).hide();
            // Reload table
            if (window.vehiclePassesTable) {
                window.vehiclePassesTable.ajax.reload(null, false);
            }
        } else {
            showToast(data.message || 'Failed to send consent request', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Network error occurred', 'error');
    });
}
</script>
<?= $this->endSection() ?>