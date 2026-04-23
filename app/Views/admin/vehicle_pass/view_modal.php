<?php 
// Helper function for status badge classes
function getVehiclePassStatusBadgeClass($status) {
    $classes = [
        'pending' => 'bg-warning text-dark',
        'under_review' => 'bg-info',
        'approved' => 'bg-success',
        'rejected' => 'bg-danger',
        'cancelled' => 'bg-secondary',
        'expired' => 'bg-secondary',
        'invalid' => 'bg-danger'
    ];
    return $classes[$status] ?? 'bg-secondary';
}

// Helper function for status icons
function getVehiclePassStatusIcon($status) {
    $icons = [
        'pending' => 'clock',
        'under_review' => 'magnify',
        'approved' => 'check-circle',
        'rejected' => 'close-circle',
        'cancelled' => 'cancel',
        'expired' => 'calendar-remove',
        'invalid' => 'alert-triangle'
    ];
    return $icons[$status] ?? 'help-circle';
}

// Helper function for document icons
function getDocumentIcon($docType) {
    $icons = [
        'or_document' => ['file-pdf', 'text-danger'],
        'cr_document' => ['file-pdf', 'text-danger'],
        'id_document' => ['card-account-details', 'text-info'],
        'student_id_scan' => ['card-account-details', 'text-success']
    ];
    return $icons[$docType] ?? ['file-document', 'text-muted'];
}

// Helper function for document names
function getDocumentName($docType) {
    $names = [
        'or_document' => 'Official Receipt (OR)',
        'cr_document' => 'Certificate of Registration (CR)',
        'id_document' => 'Driver\'s License',
        'student_id_scan' => 'Valid ID'
    ];
    return $names[$docType] ?? 'Document';
}

// Load photo helper for student photos
helper('photo');
?>

<div class="container-fluid p-4" style="background: linear-gradient(to bottom, #f8f9fa 0%, #ffffff 100%);">
    <!-- ENHANCED HEADER SECTION with Gradient -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-lg" style="border-left: 5px solid #667eea !important;">
                <div class="card-body p-4" style="background: linear-gradient(135deg, #667eea15 0%, #764ba215 100%);">
                    <div class="row align-items-center">
                        <!-- Student Photo with Border -->
                        <div class="col-auto">
                            <?php 
                            $photoUrl = getStudentPhotoSafe($application);
                            ?>
                            <div class="position-relative">
                                <img src="<?= $photoUrl ?>" 
                                     alt="<?= esc($application['name']) ?>" 
                                     class="rounded-circle shadow-lg" 
                                     style="width: 100px; height: 100px; object-fit: cover; border: 4px solid #fff;"
                                     onerror="this.src='<?= generateAvatar($application['name'], $application['email'], 100) ?>'">
                                <span class="position-absolute bottom-0 end-0 badge rounded-pill bg-primary" style="font-size: 0.7rem;">
                                    <i class="mdi mdi-account"></i>
                                </span>
                            </div>
                        </div>
                        <!-- Student Info -->
                        <div class="col">
                            <h3 class="mb-2 fw-bold"><?= esc($application['name'] ?? 'Unknown Student') ?></h3>
                            <p class="text-muted mb-2 fs-6">
                                <i class="mdi mdi-email me-1"></i><?= esc($application['email'] ?? 'No Email') ?>
                            </p>
                            <div class="d-flex gap-2 flex-wrap">
                                <span class="badge bg-primary px-3 py-2">
                                    <i class="mdi mdi-account-circle me-1"></i>
                                    <?= ucfirst($application['applicant_type'] ?? 'student') ?>
                                </span>
                                <?php if (!empty($application['student_id_number'])): ?>
                                <span class="badge bg-secondary px-3 py-2">
                                    <i class="mdi mdi-card-account-details me-1"></i>
                                    <?= $application['student_id_number'] ?>
                                </span>
                                <?php endif; ?>
                                <?php if (!empty($application['college'])): ?>
                                <span class="badge bg-info px-3 py-2">
                                    <i class="mdi mdi-school me-1"></i>
                                    <?= esc($application['college']) ?>
                                </span>
                                <?php endif; ?>
                                <?php if (!empty($application['program'])): ?>
                                <span class="badge bg-success px-3 py-2">
                                    <i class="mdi mdi-book-open-variant me-1"></i>
                                    <?= esc($application['program']) ?>
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <!-- Application Status with Icon -->
                        <div class="col-auto text-end">
                            <div class="mb-2">
                                <span class="badge <?= getVehiclePassStatusBadgeClass($application['status']) ?>" style="font-size: 1.2rem; padding: 0.75rem 1.5rem;">
                                    <i class="mdi mdi-<?= getVehiclePassStatusIcon($application['status']) ?> me-2"></i>
                                    <?= ucfirst(str_replace('_', ' ', $application['status'])) ?>
                                </span>
                            </div>
                            <p class="text-muted mb-1 fw-bold">
                                <i class="mdi mdi-tag me-1"></i><?= $application['application_number'] ?>
                            </p>
                            <?php if (!empty($application['qr_code'])): ?>
                            <p class="text-success small mb-0">
                                <i class="mdi mdi-qrcode-scan me-1"></i>QR Code Generated
                            </p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MAIN CONTENT GRID - Enhanced -->
    <div class="row g-4">
        <!-- Left Column -->
        <div class="col-lg-6">
            <!-- Sticker Information - HIGHLIGHTED IF ASSIGNED -->
            <?php if (!empty($application['sticker_number']) || $application['status'] === 'approved'): ?>
            <div class="card mb-4 shadow-sm border-0" style="border-left: 5px solid #28a745 !important;">
                <div class="card-header text-white py-3" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
                    <h5 class="mb-0">
                        <i class="mdi mdi-sticker me-2"></i>Sticker Assignment
                    </h5>
                </div>
                <div class="card-body p-4">
                    <?php if (!empty($application['sticker_number'])): ?>
                        <div class="text-center py-3">
                            <div class="alert alert-success mb-3" role="alert">
                                <i class="mdi mdi-check-circle fs-1"></i>
                                <h5 class="mt-2 mb-0">Sticker Already Assigned</h5>
                            </div>
                            <div class="bg-dark text-white rounded p-4 shadow">
                                <small class="text-white-50 d-block mb-2">STICKER NUMBER</small>
                                <h2 class="mb-0 fw-bold text-warning" style="letter-spacing: 3px; font-family: 'Courier New', monospace;">
                                    <?= esc($application['sticker_number']) ?>
                                </h2>
                            </div>
                            <?php if (!empty($application['sticker_assigned_at'])): ?>
                            <p class="text-muted mt-3 mb-0">
                                <i class="mdi mdi-clock-outline me-1"></i>
                                Assigned on <?= date('F j, Y \a\t g:i A', strtotime($application['sticker_assigned_at'])) ?>
                            </p>
                            <?php endif; ?>
                            <?php if (!empty($application['sticker_valid_until'])): ?>
                            <p class="mt-2 mb-0">
                                <i class="mdi mdi-calendar-check me-1"></i>
                                <span class="<?= strtotime($application['sticker_valid_until']) < time() ? 'text-danger fw-bold' : 'text-success' ?>">
                                    Valid until <?= date('F j, Y', strtotime($application['sticker_valid_until'])) ?>
                                    <?php if (strtotime($application['sticker_valid_until']) < time()): ?>
                                        <span class="badge bg-danger ms-2">EXPIRED</span>
                                    <?php endif; ?>
                                </span>
                            </p>
                            <?php else: ?>
                            <p class="text-success mt-2 mb-0">
                                <i class="mdi mdi-infinity me-1"></i>Valid permanently
                            </p>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info text-center py-4 mb-0" role="alert">
                            <i class="mdi mdi-information fs-1 d-block mb-3"></i>
                            <h5 class="mb-2">Ready for Sticker Assignment</h5>
                            <p class="mb-0 small">This approved application is ready to receive a sticker number.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Vehicle Information - Enhanced -->
            <div class="card mb-4 shadow-sm border-0" style="border-left: 5px solid #007bff !important;">
                <div class="card-header bg-primary text-white py-3">
                    <h5 class="mb-0">
                        <i class="mdi mdi-car me-2"></i>Vehicle Information
                    </h5>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="text-muted small mb-1">
                                <i class="mdi mdi-car-info me-1"></i>Vehicle Type
                            </label>
                            <?php 
                            $vehicleType = $application['vehicle_type'] ?? 'motorcycle';
                            $vehicleTypeDisplay = $vehicleType === '4_wheel' ? '4-Wheel Vehicle' : 'Motorcycle';
                            $vehicleTypeIcon = $vehicleType === '4_wheel' ? 'mdi-car' : 'mdi-motorbike';
                            $vehicleTypeBadge = $vehicleType === '4_wheel' ? 'bg-info' : 'bg-warning text-dark';
                            ?>
                            <p class="mb-0">
                                <span class="badge <?= $vehicleTypeBadge ?> px-3 py-2">
                                    <i class="mdi <?= $vehicleTypeIcon ?> me-1"></i><?= $vehicleTypeDisplay ?>
                                </span>
                            </p>
                        </div>
                        <div class="col-md-8">
                            <label class="text-muted small mb-1">
                                <i class="mdi mdi-car-side me-1"></i>Make & Model
                            </label>
                            <h5 class="mb-0 fw-bold"><?= esc($application['vehicle_make']) ?> <?= esc($application['vehicle_model']) ?></h5>
                        </div>
                        <div class="col-md-4">
                            <label class="text-muted small mb-1">
                                <i class="mdi mdi-calendar me-1"></i>Year
                            </label>
                            <h5 class="mb-0"><?= esc($application['vehicle_year']) ?></h5>
                        </div>
                        <div class="col-md-6">
                            <label class="text-muted small mb-1">
                                <i class="mdi mdi-palette me-1"></i>Color
                            </label>
                            <p class="mb-0 fw-medium"><?= esc($application['vehicle_color']) ?></p>
                        </div>
                        <div class="col-md-6">
                            <label class="text-muted small mb-1">
                                <i class="mdi mdi-license me-1"></i>Plate Number
                            </label>
                            <div>
                                <span class="badge bg-dark px-4 py-2" style="font-size: 1.2rem; letter-spacing: 2px; font-family: 'Courier New', monospace;">
                                    <?= esc($application['plate_number']) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Driver's License / ID Information -->
            <div class="card mb-4 shadow-sm border-0" style="border-left: 5px solid #17a2b8 !important;">
                <div class="card-header bg-info text-white py-3">
                    <h5 class="mb-0">
                        <i class="mdi mdi-card-account-details me-2"></i>Driver's License Information
                    </h5>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="text-muted small mb-1">
                                <i class="mdi mdi-account me-1"></i>Full Name (as per ID)
                            </label>
                            <h6 class="mb-0 fw-bold"><?= esc($application['applicant_name'] ?? 'N/A') ?></h6>
                        </div>
                        <div class="col-md-6">
                            <label class="text-muted small mb-1">
                                <i class="mdi mdi-identifier me-1"></i>License Number
                            </label>
                            <p class="mb-0 fw-medium"><?= esc($application['license_number'] ?? 'N/A') ?></p>
                        </div>
                        <div class="col-md-6">
                            <label class="text-muted small mb-1">
                                <i class="mdi mdi-cake-variant me-1"></i>Date of Birth
                            </label>
                            <p class="mb-0 text-info fw-medium">
                                <?= $application['applicant_dob'] ? date('F j, Y', strtotime($application['applicant_dob'])) : 'N/A' ?>
                            </p>
                        </div>
                        <div class="col-12">
                            <label class="text-muted small mb-1">
                                <i class="mdi mdi-calendar-clock me-1"></i>ID Expiration Date
                            </label>
                            <p class="mb-0 <?= $application['id_expiry'] && strtotime($application['id_expiry']) < time() ? 'text-danger' : 'text-success' ?> fw-bold">
                                <?= $application['id_expiry'] ? date('F j, Y', strtotime($application['id_expiry'])) : 'N/A' ?>
                                <?php if ($application['id_expiry'] && strtotime($application['id_expiry']) < time()): ?>
                                    <i class="mdi mdi-alert-circle ms-1"></i>EXPIRED
                                <?php endif; ?>
                            </p>
                        </div>
                        <?php if (!empty($application['address'])): ?>
                        <div class="col-12">
                            <label class="text-muted small mb-1">
                                <i class="mdi mdi-map-marker me-1"></i>Address
                            </label>
                            <p class="mb-0"><?= esc($application['address']) ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Contact Information -->
            <?php if (!empty($application['phone'])): ?>
            <div class="card mb-4 shadow-sm border-0" style="border-left: 5px solid #6c757d !important;">
                <div class="card-header bg-secondary text-white py-3">
                    <h5 class="mb-0">
                        <i class="mdi mdi-phone me-2"></i>Contact Information
                    </h5>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="text-muted small mb-1">
                                <i class="mdi mdi-cellphone me-1"></i>Phone Number
                            </label>
                            <p class="mb-0 fw-medium">
                                <a href="tel:<?= esc($application['phone']) ?>" class="text-decoration-none">
                                    <?= esc($application['phone']) ?>
                                </a>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <label class="text-muted small mb-1">
                                <i class="mdi mdi-email me-1"></i>Email Address
                            </label>
                            <p class="mb-0">
                                <a href="mailto:<?= esc($application['email']) ?>" class="text-decoration-none">
                                    <?= esc($application['email']) ?>
                                </a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Right Column -->
        <div class="col-lg-6">
            <!-- Application Timeline -->
            <div class="card mb-4 shadow-sm border-0" style="border-left: 5px solid #ffc107 !important;">
                <div class="card-header text-dark py-3" style="background: linear-gradient(135deg, #ffc107 0%, #ffed4e 100%);">
                    <h5 class="mb-0">
                        <i class="mdi mdi-calendar-clock me-2"></i>Application Timeline
                    </h5>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded">
                                <small class="text-muted d-block mb-1">
                                    <i class="mdi mdi-calendar-plus me-1"></i>Applied Date
                                </small>
                                <p class="mb-0 fw-bold"><?= date('F j, Y', strtotime($application['created_at'])) ?></p>
                                <small class="text-muted"><?= date('g:i A', strtotime($application['created_at'])) ?></small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded">
                                <small class="text-muted d-block mb-1">
                                    <i class="mdi mdi-update me-1"></i>Last Updated
                                </small>
                                <p class="mb-0 fw-bold"><?= date('F j, Y', strtotime($application['updated_at'])) ?></p>
                                <small class="text-muted"><?= date('g:i A', strtotime($application['updated_at'])) ?></small>
                            </div>
                        </div>
                        <?php if ($application['valid_from'] && $application['valid_until']): ?>
                        <div class="col-12">
                            <div class="p-3 bg-success bg-opacity-10 rounded border border-success">
                                <small class="text-success d-block mb-2 fw-bold">
                                    <i class="mdi mdi-calendar-check me-1"></i>Valid Period
                                </small>
                                <div class="row">
                                    <div class="col-6">
                                        <small class="text-muted d-block">From</small>
                                        <p class="mb-0 fw-medium"><?= date('M j, Y', strtotime($application['valid_from'])) ?></p>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted d-block">Until</small>
                                        <p class="mb-0 fw-medium"><?= date('M j, Y', strtotime($application['valid_until'])) ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($application['approved_at'])): ?>
                        <div class="col-md-6">
                            <div class="p-3 bg-success bg-opacity-10 rounded border border-success">
                                <small class="text-success d-block mb-1">
                                    <i class="mdi mdi-check-circle me-1"></i>Approved Date
                                </small>
                                <p class="mb-0 fw-bold"><?= date('M j, Y', strtotime($application['approved_at'])) ?></p>
                                <small class="text-muted"><?= date('g:i A', strtotime($application['approved_at'])) ?></small>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($application['rejected_at'])): ?>
                        <div class="col-md-6">
                            <div class="p-3 bg-danger bg-opacity-10 rounded border border-danger">
                                <small class="text-danger d-block mb-1">
                                    <i class="mdi mdi-close-circle me-1"></i>Rejected Date
                                </small>
                                <p class="mb-0 fw-bold"><?= date('M j, Y', strtotime($application['rejected_at'])) ?></p>
                                <small class="text-muted"><?= date('g:i A', strtotime($application['rejected_at'])) ?></small>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($application['sticker_assigned_at'])): ?>
                        <div class="col-12">
                            <div class="p-3 bg-warning bg-opacity-10 rounded border border-warning">
                                <small class="text-warning d-block mb-1">
                                    <i class="mdi mdi-sticker me-1"></i>Sticker Assigned
                                </small>
                                <p class="mb-0 fw-bold"><?= date('F j, Y \a\t g:i A', strtotime($application['sticker_assigned_at'])) ?></p>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($application['invalidated_at'])): ?>
                        <div class="col-12">
                            <div class="p-3 bg-danger bg-opacity-10 rounded border border-danger">
                                <small class="text-danger d-block mb-1">
                                    <i class="mdi mdi-alert-triangle me-1"></i>Invalidated
                                </small>
                                <p class="text-danger mb-0 fw-bold"><?= date('F j, Y \a\t g:i A', strtotime($application['invalidated_at'])) ?></p>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- QR Code Information -->
            <?php if (!empty($application['qr_code'])): ?>
            <div class="card mb-4 shadow-sm border-0" style="border-left: 5px solid #9c27b0 !important;">
                <div class="card-header text-white py-3" style="background: linear-gradient(135deg, #9c27b0 0%, #ba68c8 100%);">
                    <h5 class="mb-0">
                        <i class="mdi mdi-qrcode-scan me-2"></i>QR Code
                    </h5>
                </div>
                <div class="card-body p-4 text-center">
                    <div class="bg-white p-3 rounded shadow-sm d-inline-block">
                        <img src="<?= base_url($application['qr_code']) ?>" 
                             alt="QR Code" 
                             style="width: 200px; height: 200px;"
                             class="img-fluid">
                    </div>
                    <?php if (!empty($application['qr_expires_at'])): ?>
                    <p class="mt-3 mb-0">
                        <i class="mdi mdi-clock-outline me-1"></i>
                        Expires: <?= date('F j, Y \a\t g:i A', strtotime($application['qr_expires_at'])) ?>
                    </p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Remarks & Notes -->
            <?php if (!empty($application['remarks']) || !empty($application['invalidation_reason']) || !empty($application['rejection_reason'])): ?>
            <div class="card mb-4 shadow-sm border-0" style="border-left: 5px solid #dc3545 !important;">
                <div class="card-header bg-danger text-white py-3">
                    <h5 class="mb-0">
                        <i class="mdi mdi-note-text me-2"></i>Remarks & Notes
                    </h5>
                </div>
                <div class="card-body p-4">
                    <?php if (!empty($application['remarks'])): ?>
                    <div class="mb-3">
                        <label class="text-muted small mb-2 fw-bold">
                            <i class="mdi mdi-message-text me-1"></i>General Remarks
                        </label>
                        <div class="p-3 bg-light rounded border">
                            <p class="mb-0"><?= nl2br(htmlspecialchars($application['remarks'])) ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($application['rejection_reason'])): ?>
                    <div class="mb-3">
                        <label class="text-danger small mb-2 fw-bold">
                            <i class="mdi mdi-close-circle me-1"></i>Rejection Reason
                        </label>
                        <div class="p-3 bg-danger bg-opacity-10 rounded border border-danger">
                            <p class="text-danger mb-0"><?= nl2br(htmlspecialchars($application['rejection_reason'])) ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($application['invalidation_reason'])): ?>
                    <div>
                        <label class="text-danger small mb-2 fw-bold">
                            <i class="mdi mdi-alert-triangle me-1"></i>Invalidation Reason
                        </label>
                        <div class="p-3 bg-danger bg-opacity-10 rounded border border-danger">
                            <p class="text-danger mb-0"><?= nl2br(htmlspecialchars($application['invalidation_reason'])) ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Submitted Documents -->
            <?php 
            $documents = [];
            if (!empty($application['or_document'])) $documents['or_document'] = $application['or_document'];
            if (!empty($application['cr_document'])) $documents['cr_document'] = $application['cr_document'];
            if (!empty($application['id_document'])) $documents['id_document'] = $application['id_document'];
            if (!empty($application['student_id_scan'])) $documents['student_id_scan'] = $application['student_id_scan'];
            ?>
            
            <?php if (!empty($documents)): ?>
            <div class="card shadow-sm border-0" style="border-left: 5px solid #20c997 !important;">
                <div class="card-header text-white py-3" style="background: linear-gradient(135deg, #20c997 0%, #17a2b8 100%);">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="mdi mdi-file-multiple me-2"></i>Submitted Documents
                        </h5>
                        <span class="badge bg-white text-dark fw-bold">
                            <?= count($documents) ?>
                        </span>
                    </div>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <?php foreach ($documents as $docType => $docFile): ?>
                            <?php
                            $iconData = getDocumentIcon($docType);
                            $docName = getDocumentName($docType);
                            ?>
                            <div class="col-12">
                                <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded border shadow-sm">
                                    <div class="d-flex align-items-center flex-grow-1">
                                        <div class="bg-white rounded-circle p-2 me-3 shadow-sm" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                                            <i class="mdi mdi-<?= $iconData[0] ?> <?= $iconData[1] ?>" style="font-size: 24px;"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <p class="mb-0 fw-bold"><?= $docName ?></p>
                                            <small class="text-muted"><?= $docFile ?></small>
                                        </div>
                                    </div>
                                    <button type="button" 
                                            class="btn btn-primary btn-sm"
                                            onclick="openDocumentModal(<?= $application['id'] ?>, '<?= $docType ?>', '<?= $docName ?>')">
                                        <i class="mdi mdi-eye me-1"></i>View
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
