<?= $this->extend('layouts/student/main_layout') ?>

<?= $this->section('title') ?>Vehicle Pass Applications - PRODAXSYS<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="max-w-280 mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
            <div class="mb-4 sm:mb-0">
                <h1 class="text-title-lg font-bold text-black mb-2">
                    <i class="fas fa-car text-primary mr-3"></i>Vehicle Pass Applications
                </h1>
                <p class="text-bodydark">Apply for and manage your vehicle pass applications for CSPC campus.</p>
            </div>
            
            <div class="flex flex-wrap gap-3">
                <?php if ($canApply): ?>
                    <a href="<?= base_url('student/vehicle-pass/create') ?>" 
                       class="inline-flex items-center px-6 py-3 bg-primary text-white font-medium rounded-lg hover:bg-primary/90 transition-colors duration-200 shadow-card">
                        <i class="fas fa-plus mr-2"></i>
                        New Application
                    </a>
                <?php endif; ?>
                <button type="button" onclick="showParkingPolicyModal()" 
                        class="inline-flex items-center px-4 py-2 bg-gray-2 text-bodydark font-medium rounded-lg hover:bg-stroke transition-colors duration-200">
                    <i class="fas fa-file-alt mr-2"></i>
                    Parking Policy
                </button>
            </div>
        </div>
    </div>

    <!-- Alert Messages -->
    <?php if (session()->getFlashdata('success')): ?>
        <div class="mb-6 p-4 bg-meta-3 text-white rounded-lg shadow-card">
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-3"></i>
                <span><?= esc(session()->getFlashdata('success')) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="mb-6 p-4 bg-meta-1 text-white rounded-lg shadow-card">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle mr-3"></i>
                <span><?= esc(session()->getFlashdata('error')) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <!-- Current Active Applications Notice -->
    <?php if (!empty($activeApplications)): ?>
        <div class="mb-6 p-6 bg-white border-l-4 border-primary rounded-lg shadow-card">
            <div class="flex items-start">
                <div class="flex-shrink-0">
                    <i class="fas fa-info-circle text-primary text-lg"></i>
                </div>
                <div class="ml-3 flex-1">
                    <h3 class="text-lg font-semibold text-black mb-2">
                        Active Applications (<?= count($activeApplications) ?>/<?= $maxApplications ?>)
                    </h3>
                    <p class="text-bodydark mb-3">
                        You currently have <?= count($activeApplications) ?> active vehicle pass application(s). 
                        <?php if (count($activeApplications) < $maxApplications): ?>
                            You can submit <?= $maxApplications - count($activeApplications) ?> more application(s).
                        <?php else: ?>
                            You have reached the maximum limit. Please wait for processing or cancel an application to submit a new one.
                        <?php endif; ?>
                    </p>
                    <div class="space-y-2">
                        <?php foreach ($activeApplications as $app): ?>
                            <div class="flex flex-wrap items-center gap-4 text-sm p-3 bg-gray-2 rounded-lg">
                                <span class="text-bodydark">
                                    <strong>Application #:</strong> <?= esc($app['application_number']) ?>
                                </span>
                                <span class="text-bodydark">
                                    <strong>Vehicle:</strong> <?= esc($app['vehicle_make']) ?> <?= esc($app['vehicle_model']) ?> (<?= esc($app['plate_number']) ?>)
                                </span>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium
                                    <?= match($app['status']) {
                                        'pending' => 'bg-meta-6 text-black',
                                        'under_review' => 'bg-meta-5 text-white',
                                        'approved' => 'bg-meta-3 text-white',
                                        default => 'bg-gray text-black'
                                    } ?>">
                                    <?= ucfirst(str_replace('_', ' ', $app['status'])) ?>
                                </span>
                                <?php if ($app['status'] === 'approved' && isset($app['approval_stage'])): ?>
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium
                                        <?= match($app['approval_stage']) {
                                            'gsu_approved' => 'bg-blue-100 text-blue-800',
                                            'sticker_assigned' => 'bg-purple-100 text-purple-800',
                                            'payment_completed' => 'bg-orange-100 text-orange-800',
                                            'partially_approved' => 'bg-yellow-100 text-yellow-800',
                                            'fully_approved' => 'bg-green-100 text-green-800',
                                            default => 'bg-gray-100 text-gray-800'
                                        } ?>">
                                        <i class="fas fa-<?= match($app['approval_stage']) {
                                            'gsu_approved' => 'building',
                                            'sticker_assigned' => 'tag',
                                            'payment_completed' => 'coins',
                                            'partially_approved' => 'hourglass-half',
                                            'fully_approved' => 'check-double',
                                            default => 'question'
                                        } ?> mr-1"></i>
                                        <?= ucfirst(str_replace('_', ' ', $app['approval_stage'])) ?>
                                    </span>
                                <?php endif; ?>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                    <i class="fas fa-peso-sign mr-1"></i>₱<?= number_format($app['price'] ?? 0, 2) ?>
                                </span>
                                <span class="text-bodydark">
                                    <strong>Submitted:</strong> <?= date('M j, Y', strtotime($app['created_at'])) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Pending Consent Requests -->
    <?php 
    $pendingConsentRequests = array_filter($applications ?? [], function($app) {
        return $app['edit_consent_status'] === 'pending';
    });
    ?>
    <?php if (!empty($pendingConsentRequests)): ?>
        <div class="mb-6 p-6 bg-gradient-to-r from-amber-50 to-orange-50 border-l-4 border-amber-500 rounded-lg shadow-card">
            <div class="flex items-start">
                <div class="flex-shrink-0">
                    <i class="fas fa-user-check text-amber-600 text-2xl"></i>
                </div>
                <div class="ml-4 flex-1">
                    <h3 class="text-lg font-semibold text-black mb-2">
                        <i class="fas fa-exclamation-triangle text-amber-600 mr-2"></i>
                        Edit Consent Requests Pending (<?= count($pendingConsentRequests) ?>)
                    </h3>
                    <p class="text-bodydark mb-4">
                        The admin has requested your permission to edit the sticker number on the following application(s). Please review and respond.
                    </p>
                    <div class="space-y-4">
                        <?php foreach ($pendingConsentRequests as $app): ?>
                            <div class="bg-white p-4 rounded-lg border-2 border-amber-200 shadow-sm">
                                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                                    <div class="flex-1">
                                        <div class="flex flex-wrap items-center gap-3 mb-2">
                                            <span class="text-sm font-semibold text-black">
                                                Application #: <?= esc($app['application_number']) ?>
                                            </span>
                                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                <i class="fas fa-check-circle mr-1"></i> Approved
                                            </span>
                                            <?php if ($app['sticker_number']): ?>
                                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                    <i class="fas fa-sticker mr-1"></i> Sticker: <?= esc($app['sticker_number']) ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-sm text-bodydark mb-2">
                                            <strong>Vehicle:</strong> <?= esc($app['vehicle_make']) ?> <?= esc($app['vehicle_model']) ?> (<?= esc($app['plate_number']) ?>)
                                        </div>
                                        <?php if ($app['edit_consent_reason']): ?>
                                            <div class="mt-3 p-3 bg-amber-50 border border-amber-200 rounded-lg">
                                                <p class="text-sm text-black">
                                                    <i class="fas fa-comment text-amber-600 mr-2"></i>
                                                    <strong>Reason for Edit:</strong>
                                                </p>
                                                <p class="text-sm text-bodydark mt-1"><?= nl2br(esc($app['edit_consent_reason'])) ?></p>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($app['edit_consent_requested_at']): ?>
                                            <div class="mt-2 text-xs text-bodydark">
                                                <i class="fas fa-clock mr-1"></i>
                                                Requested: <?= date('M j, Y \\a\\t g:i A', strtotime($app['edit_consent_requested_at'])) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex flex-col sm:flex-row gap-2 lg:flex-col">
                                        <button onclick="openReviewModal(<?= $app['id'] ?>, '<?= esc($app['application_number']) ?>', '<?= esc($app['edit_consent_reason'] ?? '') ?>', '<?= esc($app['edit_consent_requested_at'] ?? '') ?>')" 
                                                class="inline-flex items-center justify-center px-4 py-2 bg-primary hover:bg-primary/90 text-white font-medium rounded-lg transition-colors duration-200 shadow-sm">
                                            <i class="fas fa-eye mr-2"></i>
                                            Review Request
                                        </button>
                                        <button onclick="approveConsent(<?= $app['id'] ?>, '<?= esc($app['application_number']) ?>', event)" style="display:none;"
                                                class="inline-flex items-center justify-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg transition-colors duration-200 shadow-sm">
                                            <i class="fas fa-check mr-2"></i>
                                            Approve
                                        </button>
                                        <button onclick="denyConsent(<?= $app['id'] ?>, '<?= esc($app['application_number']) ?>', event)"
                                                class="inline-flex items-center justify-center px-4 py-2 bg-red-100 hover:bg-red-200 text-red-700 font-medium rounded-lg transition-colors duration-200 shadow-sm border-2 border-red-300">
                                            <i class="fas fa-times mr-2"></i>
                                            Deny
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Application Guidelines -->
    <div class="mb-8 p-6 bg-white rounded-lg shadow-card border border-stroke">
        <h2 class="text-title-sm font-semibold text-black mb-4">
            <i class="fas fa-list-check text-primary mr-2"></i>Application Requirements & Limits
        </h2>
        
        <!-- Application Limit Notice -->
        <div class="mb-6 p-4 bg-gradient-to-r from-primary/5 to-secondary/5 border border-primary/20 rounded-lg">
            <div class="flex items-center mb-2">
                <i class="fas fa-exclamation-circle text-primary mr-2"></i>
                <h3 class="font-semibold text-black">Application Limits</h3>
            </div>
            <p class="text-bodydark text-sm">
                <strong>Maximum <?= $maxApplications ?> vehicle passes per applicant.</strong> You can have up to 2 active applications (pending, under review, or approved) at any time. 
                To submit a new application when at the limit, please cancel one of your existing applications.
            </p>
        </div>
        
        <div class="grid md:grid-cols-2 gap-6">
            <div>
                <h3 class="font-semibold text-black mb-3">Required Documents:</h3>
                <ul class="space-y-2 text-bodydark">
                    <li class="flex items-center">
                        <i class="fas fa-check text-meta-3 mr-2"></i>
                        <span>Official Receipt (OR) - Max 5MB</span>
                    </li>
                    <li class="flex items-center">
                        <i class="fas fa-check text-meta-3 mr-2"></i>
                        <span>Certificate of Registration (CR) - Max 5MB</span>
                    </li>
                    <li class="flex items-center">
                        <i class="fas fa-check text-meta-3 mr-2"></i>
                        <span>Valid ID (Driver's License/ID) - Max 5MB</span>
                    </li>
                    <li class="flex items-center">
                        <i class="fas fa-check text-meta-3 mr-2"></i>
                        <span>Scanned Copy of Valid ID</span>
                    </li>
                </ul>
            </div>
            <div>
                <h3 class="font-semibold text-black mb-3">File Formats Accepted:</h3>
                <div class="space-y-2 text-bodydark">
                    <div class="flex items-center">
                        <i class="fas fa-file-image text-meta-5 mr-2"></i>
                        <span>Images: JPG, JPEG, PNG</span>
                    </div>
                    <div class="flex items-center">
                        <i class="fas fa-file-pdf text-meta-1 mr-2"></i>
                        <span>Documents: PDF (for OR, CR, ID only)</span>
                    </div>
                </div>
                <div class="mt-4 p-3 bg-meta-2 rounded-lg">
                    <p class="text-sm text-bodydark">
                        <i class="fas fa-lightbulb text-meta-6 mr-2"></i>
                        <strong>Tip:</strong> Ensure all documents are clear and readable before uploading.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Applications History -->
    <div class="bg-white rounded-lg shadow-card border border-stroke">
        <div class="p-6 border-b border-stroke">
            <h2 class="text-title-sm font-semibold text-black">
                <i class="fas fa-history text-primary mr-2"></i>Application History
            </h2>
        </div>
        
        <div class="p-6">
            <?php if (empty($applications)): ?>
                <div class="text-center py-12">
                    <div class="mb-4">
                        <i class="fas fa-clipboard-list text-6xl text-bodydark2"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-black mb-2">No Applications Yet</h3>
                    <p class="text-bodydark mb-6">You haven't submitted any vehicle pass applications yet. You can submit up to <?= $maxApplications ?> applications.</p>
                    <?php if ($canApply): ?>
                        <a href="<?= base_url('student/vehicle-pass/create') ?>" 
                           class="inline-flex items-center px-6 py-3 bg-primary text-white font-medium rounded-lg hover:bg-primary/90 transition-colors duration-200">
                            <i class="fas fa-plus mr-2"></i>
                            Submit Your First Application
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($applications as $application): ?>
                        <div class="border border-stroke rounded-lg p-4 hover:shadow-card transition-shadow duration-200">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex-1">
                                    <div class="flex items-center mb-2">
                                        <h3 class="font-semibold text-black mr-3">
                                            Application Number: <?= esc($application['application_number']) ?>
                                        </h3>
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium
                                            <?= match($application['status']) {
                                                'pending' => 'bg-meta-6 text-black',
                                                'under_review' => 'bg-meta-5 text-white',
                                                'approved' => 'bg-meta-3 text-white',
                                                'rejected' => 'bg-meta-1 text-white',
                                                'cancelled' => 'bg-orange-500 text-white',
                                                'expired' => 'bg-bodydark2 text-white',
                                                default => 'bg-gray text-black'
                                            } ?>">
                                            <?= ucfirst(str_replace('_', ' ', $application['status'])) ?>
                                        </span>
                                        <?php if ($application['status'] === 'approved' && isset($application['approval_stage'])): ?>
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium ml-2
                                                <?= match($application['approval_stage']) {
                                                    'gsu_approved' => 'bg-blue-100 text-blue-800',
                                                    'sticker_assigned' => 'bg-purple-100 text-purple-800',
                                                    'payment_completed' => 'bg-orange-100 text-orange-800',
                                                    'partially_approved' => 'bg-yellow-100 text-yellow-800',
                                                    'fully_approved' => 'bg-green-100 text-green-800',
                                                    default => 'bg-gray-100 text-gray-800'
                                                } ?>">
                                                <i class="fas fa-<?= match($application['approval_stage']) {
                                                    'gsu_approved' => 'building',
                                                    'sticker_assigned' => 'tag',
                                                    'payment_completed' => 'coins',
                                                    'partially_approved' => 'hourglass-half',
                                                    'fully_approved' => 'check-double',
                                                    default => 'question'
                                                } ?> mr-1"></i>
                                                <?= ucfirst(str_replace('_', ' ', $application['approval_stage'])) ?>
                                            </span>
                                        <?php endif; ?>
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium ml-2 bg-purple-100 text-purple-800">
                                            <i class="fas fa-peso-sign mr-1"></i>₱<?= number_format($application['price'] ?? 0, 2) ?>
                                        </span>
                                    </div>
                                    
                                    <div class="grid sm:grid-cols-2 gap-2 text-sm text-bodydark">
                                        <div>
                                            <?php 
                                            $vType = $application['vehicle_type'] ?? 'motorcycle';
                                            $vTypeIcon = $vType === '4_wheel' ? 'fa-car' : 'fa-motorcycle';
                                            $vTypeDisplay = $vType === '4_wheel' ? '4-Wheel' : 'Motorcycle';
                                            ?>
                                            <i class="fas <?= $vTypeIcon ?> mr-2"></i>
                                            <span class="font-medium"><?= $vTypeDisplay ?>:</span> <?= esc($application['vehicle_make']) ?> <?= esc($application['vehicle_model']) ?> (<?= esc($application['vehicle_year']) ?>)
                                        </div>
                                        <div>
                                            <i class="fas fa-palette mr-2"></i>
                                            <?= esc($application['vehicle_color']) ?>
                                        </div>
                                        <div>
                                            <i class="fas fa-id-card mr-2"></i>
                                            <?= esc($application['plate_number']) ?>
                                        </div>
                                        <div>
                                            <i class="fas fa-calendar mr-2"></i>
                                            <?= date('M j, Y', strtotime($application['created_at'])) ?>
                                        </div>
                                    </div>

                                    <?php if (isset($application['vehicle_pass_number']) && $application['vehicle_pass_number']): ?>
                                        <div class="mt-2 p-2 bg-meta-3 bg-opacity-10 rounded text-sm">
                                            <i class="fas fa-id-badge text-meta-3 mr-2"></i>
                                            <strong>Vehicle Pass No.:</strong> <?= esc($application['vehicle_pass_number']) ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (isset($application['sticker_number']) && $application['sticker_number']): ?>
                                    <div class="mt-2 p-2 bg-blue-50 border border-blue-200 rounded text-sm">
                                    <div class="flex items-center">
                                    <i class="fas fa-tag text-blue-600 mr-2"></i>
                                    <strong>Sticker Number:</strong> <span class="font-mono text-blue-800 ml-2"><?= esc($application['sticker_number']) ?></span>
                                    </div>
                                    <?php 
                                    // Calculate validity (2 years from assignment per §6 policy)
                                    $studentIndexValidUntil = null;
                                    if (!empty($application['sticker_valid_until'])) {
                                        $studentIndexValidUntil = $application['sticker_valid_until'];
                                    } elseif (!empty($application['sticker_assigned_at'])) {
                                        $studentIndexValidUntil = date('Y-m-d', strtotime($application['sticker_assigned_at'] . ' +2 years'));
                                    }
                                    if ($studentIndexValidUntil):
                                        $isStudentIndexExpired = strtotime($studentIndexValidUntil) < time();
                                        $studentIndexDaysLeft = ceil((strtotime($studentIndexValidUntil) - time()) / 86400);
                                    ?>
                                    <div class="mt-1 text-xs">
                                        <?php if ($isStudentIndexExpired): ?>
                                            <span class="text-red-600"><i class="fas fa-exclamation-triangle mr-1"></i>Expired on <?= date('M j, Y', strtotime($studentIndexValidUntil)) ?></span>
                                        <?php elseif ($studentIndexDaysLeft <= 30): ?>
                                            <span class="text-amber-600"><i class="fas fa-clock mr-1"></i>Expires in <?= $studentIndexDaysLeft ?> days (<?= date('M j, Y', strtotime($studentIndexValidUntil)) ?>)</span>
                                        <?php else: ?>
                                            <span class="text-green-600"><i class="fas fa-check-circle mr-1"></i>Valid until <?= date('M j, Y', strtotime($studentIndexValidUntil)) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php endif; ?>
                                    </div>
                                    <?php endif; ?>

                                    <!-- QR Code Status for Approved Applications -->
                                    <?php if ($application['status'] === 'approved' && isset($application['qr_code']) && $application['qr_code']): ?>
                                        <div class="mt-2 p-2 bg-green-50 border border-green-200 rounded text-sm">
                                            <div class="flex items-center justify-between">
                                                <div class="flex items-center">
                                                    <i class="fas fa-qrcode text-green-600 mr-2"></i>
                                                    <span class="text-green-700 font-medium">QR Code Available</span>
                                                </div>
                                                <div class="flex space-x-2">
                                                    <a href="<?= base_url('student/vehicle-pass/view/' . $application['id']) ?>" 
                                                       class="text-green-600 hover:text-green-800 text-xs">
                                                        <i class="fas fa-eye mr-1"></i>View
                                                    </a>
                                                    <a href="<?= base_url('student/vehicle-pass/download-qr/' . $application['id']) ?>" 
                                                       class="text-blue-600 hover:text-blue-800 text-xs">
                                                        <i class="fas fa-download mr-1"></i>Download
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Payment Status for Approved Applications -->
                                    <?php if ($application['status'] === 'approved'): ?>
                                        <?php 
                                        $hasOrNumber = !empty($application['or_number']);
                                        $paymentCompleted = !empty($application['payment_completed_at']);
                                        $hasStickerNumber = !empty($application['sticker_number']);
                                        $hasProofUploaded = !empty($application['sticker_placement_proof']);
                                        $proofVerified = !empty($application['sticker_placement_verified']) && $application['sticker_placement_verified'] == 1;
                                        ?>
                                        
                                        <!-- Payment Status Card -->
                                        <div class="mt-2 p-3 rounded-lg text-sm <?= $paymentCompleted ? 'bg-gradient-to-r from-green-50 to-green-100 border-2 border-green-300' : 'bg-gradient-to-r from-orange-50 to-orange-100 border-2 border-orange-300' ?>">
                                            <div class="flex items-center justify-between mb-2">
                                                <div class="flex items-center">
                                                    <i class="fas <?= $paymentCompleted ? 'fa-check-circle text-green-600 text-xl' : 'fa-hourglass-half text-orange-600 text-xl' ?> mr-3"></i>
                                                    <div>
                                                        <?php if ($paymentCompleted): ?>
                                                            <div class="font-bold text-green-800">✓ Payment Completed</div>
                                                            <?php if ($hasOrNumber): ?>
                                                                <div class="text-green-700 text-xs mt-1">
                                                                    OR Number: <span class="font-mono font-semibold"><?= esc($application['or_number']) ?></span>
                                                                </div>
                                                            <?php endif; ?>
                                                        <?php else: ?>
                                                            <div class="font-bold text-orange-800">⏳ Awaiting Payment</div>
                                                            <div class="text-orange-700 text-xs mt-1">
                                                                Amount: <span class="font-semibold">₱<?= number_format($application['price'] ?? 0, 2) ?></span>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <?php if ($paymentCompleted && !empty($application['payment_completed_at'])): ?>
                                                    <span class="text-green-700 text-xs font-medium px-2 py-1 bg-green-200 rounded">
                                                        <i class="fas fa-calendar-check mr-1"></i>
                                                        <?= date('M j, Y', strtotime($application['payment_completed_at'])) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        
                                        <!-- Sticker Placement Proof Status (Only show if payment completed AND sticker assigned) -->
                                        <?php if ($paymentCompleted && $hasStickerNumber): ?>
                                            <div class="mt-2 p-3 rounded-lg border-2 <?= $hasProofUploaded ? ($proofVerified ? 'bg-green-50 border-green-400' : 'bg-blue-50 border-blue-400') : 'bg-yellow-50 border-yellow-400' ?>">
                                                <div class="flex items-start">
                                                    <div class="flex-shrink-0">
                                                        <?php if ($proofVerified): ?>
                                                            <i class="fas fa-check-double text-green-600 text-xl"></i>
                                                        <?php elseif ($hasProofUploaded): ?>
                                                            <i class="fas fa-clock text-blue-600 text-xl"></i>
                                                        <?php else: ?>
                                                            <i class="fas fa-info-circle text-yellow-600 text-xl"></i>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="ml-3 flex-1">
                                                        <?php if ($proofVerified): ?>
                                                            <!-- Proof Verified -->
                                                            <div class="font-bold text-green-800 text-sm">
                                                                <i class="fas fa-badge-check mr-1"></i>Sticker Placement Verified
                                                            </div>
                                                            <p class="text-green-700 text-xs mt-1">
                                                                Your sticker placement proof has been verified by admin.
                                                            </p>
                                                        <?php elseif ($hasProofUploaded): ?>
                                                            <!-- Proof Uploaded, Awaiting Verification -->
                                                            <div class="font-bold text-blue-800 text-sm">
                                                                <i class="fas fa-hourglass-half mr-1"></i>Proof Uploaded - Awaiting Verification
                                                            </div>
                                                            <p class="text-blue-700 text-xs mt-1">
                                                                Your proof has been uploaded and is pending admin verification.
                                                            </p>
                                                        <?php else: ?>
                                                            <!-- Upload Required - View Details to Upload -->
                                                            <div class="font-bold text-yellow-800 text-sm">
                                                                <i class="fas fa-exclamation-triangle mr-1"></i>Sticker Proof Upload Required
                                                            </div>
                                                            <p class="text-yellow-800 text-xs mt-1">
                                                                Please upload sticker placement proof. Click "View Details" below to upload.
                                                            </p>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <?php if (isset($application['remarks']) && $application['remarks']): ?>
                                        <div class="mt-2 p-2 bg-meta-2 rounded text-sm">
                                            <i class="fas fa-comment text-bodydark mr-2"></i>
                                            <strong>Remarks:</strong> <?= esc($application['remarks']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="mt-4 sm:mt-0 sm:ml-4 flex-shrink-0">
                                    <div class="flex flex-col sm:flex-row gap-2">
                                        <a href="<?= base_url('student/vehicle-pass/view/' . $application['id']) ?>" 
                                           class="inline-flex items-center px-4 py-2 bg-gray-2 text-black hover:bg-stroke rounded-lg transition-colors duration-200">
                                            <i class="fas fa-eye mr-2"></i>
                                            View Details
                                        </a>
                                        
                                        <?php if (in_array($application['status'], ['pending', 'under_review'])): ?>
                                            <button onclick="showCancelModal('<?= $application['id'] ?>', '<?= esc($application['application_number']) ?>')"
                                                    class="inline-flex items-center px-4 py-2 bg-red-500 text-white hover:bg-red-600 rounded-lg transition-colors duration-200">
                                                <i class="fas fa-times mr-2"></i>
                                                Cancel
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Cancel Application Modal -->
<div id="cancelModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-lg p-6 max-w-md mx-4 shadow-xl">
        <div class="flex items-center mb-4">
            <i class="fas fa-exclamation-triangle text-red-500 text-2xl mr-3"></i>
            <h3 class="text-lg font-semibold text-gray-900">Cancel Application</h3>
        </div>
        
        <p class="text-gray-700 mb-6">
            Are you sure you want to cancel Application Number: <span id="modalApplicationNumber"></span>?
            <br><br>
            <strong>This action cannot be undone.</strong> You will need to submit a new application if you wish to apply again.
        </p>
        
        <div class="flex justify-end space-x-3">
            <button onclick="hideCancelModal()" 
                    class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition-colors">
                Keep Application
            </button>
            <button onclick="confirmCancel()" 
                    class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors">
                Yes, Cancel Application
            </button>
        </div>
    </div>
</div>



<!-- CSPC Parking Policy Modal -->
<div id="parkingPolicyModal" class="fixed inset-0 bg-black bg-opacity-50 z-[60] hidden overflow-y-auto">
    <div class="flex items-start justify-center min-h-screen px-4 py-8">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-4xl my-4">
            <!-- Modal Header -->
            <div class="bg-gradient-to-r from-primary to-primary/80 text-white px-6 py-4 rounded-t-xl">
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <i class="fas fa-file-contract text-2xl mr-3"></i>
                        <div>
                            <h3 class="text-lg font-bold">CSPC Vehicle Parking Policy & Guidelines</h3>
                            <p class="text-sm text-white/70">Internal Policy for Parking Spaces and Vehicle Stickers</p>
                        </div>
                    </div>
                    <button onclick="hideParkingPolicyModal()" class="text-white/80 hover:text-white transition-colors">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>
            
            <!-- Modal Body -->
            <div class="px-6 py-4 max-h-[70vh] overflow-y-auto">
                <!-- Sticker Color Classification Quick Reference -->
                <div class="bg-gray-50 rounded-lg p-4 mb-6">
                    <h4 class="font-bold text-black mb-3 flex items-center">
                        <i class="fas fa-palette text-primary mr-2"></i>
                        Sticker Color Classification
                    </h4>
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2">
                        <div class="flex items-center p-2 bg-white rounded border">
                            <span class="w-6 h-6 rounded border-2 border-black bg-white mr-2"></span>
                            <span class="text-sm"><strong>WHITE</strong> - Officials</span>
                        </div>
                        <div class="flex items-center p-2 bg-white rounded border">
                            <span class="w-6 h-6 rounded bg-yellow-400 mr-2"></span>
                            <span class="text-sm"><strong>YELLOW</strong> - Employees</span>
                        </div>
                        <div class="flex items-center p-2 bg-white rounded border">
                            <span class="w-6 h-6 rounded bg-blue-500 mr-2"></span>
                            <span class="text-sm"><strong>BLUE</strong> - Students</span>
                        </div>
                        <div class="flex items-center p-2 bg-white rounded border">
                            <span class="w-6 h-6 rounded bg-purple-500 mr-2"></span>
                            <span class="text-sm"><strong>VIOLET</strong> - Visitors</span>
                        </div>
                        <div class="flex items-center p-2 bg-white rounded border">
                            <span class="w-6 h-6 rounded bg-green-500 mr-2"></span>
                            <span class="text-sm"><strong>GREEN</strong> - PWD/Senior</span>
                        </div>
                    </div>
                </div>
                
                <!-- Key Policy Sections -->
                <div class="space-y-4">
                    <!-- Section 1-2: Purpose & Coverage -->
                    <div class="border border-stroke rounded-lg overflow-hidden">
                        <button onclick="togglePolicySection('section1')" class="w-full px-4 py-3 bg-gray-50 text-left font-semibold text-black flex items-center justify-between hover:bg-gray-100 transition-colors">
                            <span><i class="fas fa-bullseye text-primary mr-2"></i>Purpose & Coverage</span>
                            <i class="fas fa-chevron-down text-bodydark" id="section1-icon"></i>
                        </button>
                        <div id="section1" class="hidden px-4 py-3 text-sm text-bodydark space-y-2">
                            <p><strong>Purpose:</strong> To set a clear-cut policy regarding parking privileges for CSPC Employees, Students, Visitors, and Guests in CSPC-designated parking areas.</p>
                            <ul class="list-disc pl-5 space-y-1">
                                <li>Parking privilege is <strong>exclusive to CSPC employees, students, visitors, and guests</strong></li>
                                <li>CSPC employees and students <strong>must register their vehicles</strong> to secure a parking sticker</li>
                                <li>Vehicles without CSPC parking sticker will be directed to <strong>Visitor's parking area</strong></li>
                                <li>Guests and visitors must leave a valid ID at the Guard Station for a Visitor's ID/pass</li>
                            </ul>
                        </div>
                    </div>
                    
                    <!-- Section 3: Requirements -->
                    <div class="border border-stroke rounded-lg overflow-hidden">
                        <button onclick="togglePolicySection('section3')" class="w-full px-4 py-3 bg-gray-50 text-left font-semibold text-black flex items-center justify-between hover:bg-gray-100 transition-colors">
                            <span><i class="fas fa-clipboard-list text-primary mr-2"></i>Requirements for Securing Sticker</span>
                            <i class="fas fa-chevron-down text-bodydark" id="section3-icon"></i>
                        </button>
                        <div id="section3" class="hidden px-4 py-3 text-sm text-bodydark">
                            <p class="mb-2"><strong>Required Documents:</strong></p>
                            <ol class="list-decimal pl-5 space-y-1">
                                <li>Photocopy of LTO Registration and OR of the vehicle</li>
                                <li>Photocopy of valid Driver's License</li>
                                <li>Photocopy of School ID or government-issued ID</li>
                                <li>Photocopy of the OAR of the Parking Sticker</li>
                            </ol>
                            <p class="mt-3 text-xs bg-blue-50 p-2 rounded"><i class="fas fa-info-circle mr-1"></i> Submit documents to PAXSO for evaluation, validation, approval, and payment.</p>
                        </div>
                    </div>
                    
                    <!-- Section 4-5: Issuance & Display -->
                    <div class="border border-stroke rounded-lg overflow-hidden">
                        <button onclick="togglePolicySection('section4')" class="w-full px-4 py-3 bg-gray-50 text-left font-semibold text-black flex items-center justify-between hover:bg-gray-100 transition-colors">
                            <span><i class="fas fa-sticker text-primary mr-2"></i>Sticker Issuance & Display</span>
                            <i class="fas fa-chevron-down text-bodydark" id="section4-icon"></i>
                        </button>
                        <div id="section4" class="hidden px-4 py-3 text-sm text-bodydark space-y-3">
                            <div>
                                <p class="font-semibold mb-1">Issuance Rules:</p>
                                <ul class="list-disc pl-5 space-y-1">
                                    <li>Stickers are <strong>specific to the person and their registered vehicles</strong></li>
                                    <li class="text-red-600 font-medium">Stickers CANNOT be transferred or duplicated</li>
                                    <li>Maximum of <strong>3 vehicles</strong> per employee/student</li>
                                    <li>Only <strong>ONE vehicle</strong> can be parked in CSPC lots at any time</li>
                                </ul>
                            </div>
                            <div class="grid md:grid-cols-2 gap-3">
                                <div class="bg-amber-50 p-3 rounded">
                                    <p class="font-semibold"><i class="fas fa-motorcycle mr-1"></i> Motorcycles:</p>
                                    <p>Sticker must be <strong>visible in front</strong></p>
                                </div>
                                <div class="bg-blue-50 p-3 rounded">
                                    <p class="font-semibold"><i class="fas fa-car mr-1"></i> Automobiles:</p>
                                    <p>Sticker on <strong>windshield, lower left (driver side)</strong></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Section 6: Validity -->
                    <div class="border border-stroke rounded-lg overflow-hidden">
                        <button onclick="togglePolicySection('section6')" class="w-full px-4 py-3 bg-gray-50 text-left font-semibold text-black flex items-center justify-between hover:bg-gray-100 transition-colors">
                            <span><i class="fas fa-calendar-check text-primary mr-2"></i>Validity Period</span>
                            <i class="fas fa-chevron-down text-bodydark" id="section6-icon"></i>
                        </button>
                        <div id="section6" class="hidden px-4 py-3">
                            <div class="bg-green-50 border border-green-200 rounded-lg p-4 text-center">
                                <i class="fas fa-calendar-alt text-green-600 text-3xl mb-2"></i>
                                <p class="text-lg font-bold text-green-700">Valid for TWO (2) YEARS</p>
                                <p class="text-sm text-green-600">Stickers may be renewed one month before expiration</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Section 9: General Rules -->
                    <div class="border border-stroke rounded-lg overflow-hidden">
                        <button onclick="togglePolicySection('section9')" class="w-full px-4 py-3 bg-gray-50 text-left font-semibold text-black flex items-center justify-between hover:bg-gray-100 transition-colors">
                            <span><i class="fas fa-info-circle text-primary mr-2"></i>General Parking Rules</span>
                            <i class="fas fa-chevron-down text-bodydark" id="section9-icon"></i>
                        </button>
                        <div id="section9" class="hidden px-4 py-3 text-sm text-bodydark">
                            <ul class="list-disc pl-5 space-y-1">
                                <li>Parking areas operate on <strong>"first come, first served"</strong> basis</li>
                                <li>Having a sticker <strong>does NOT guarantee</strong> a parking space</li>
                                <li>Parking authorized <strong>only in designated areas</strong></li>
                                <li>Speed limit: <strong>15 kph</strong> within campus</li>
                                <li>Give right-of-way to pedestrians</li>
                                <li><strong class="text-red-600">Overnight parking is PROHIBITED</strong> unless approved by GSU</li>
                                <li>No idling while parked on premises</li>
                                <li>No blowing of horns</li>
                                <li>No maintenance/repair jobs while parked (except emergencies)</li>
                            </ul>
                        </div>
                    </div>
                    
                    <!-- Section 11: Violations -->
                    <div class="border border-red-200 rounded-lg overflow-hidden">
                        <button onclick="togglePolicySection('section11')" class="w-full px-4 py-3 bg-red-50 text-left font-semibold text-red-700 flex items-center justify-between hover:bg-red-100 transition-colors">
                            <span><i class="fas fa-exclamation-triangle mr-2"></i>Violations & Penalties</span>
                            <i class="fas fa-chevron-down text-red-400" id="section11-icon"></i>
                        </button>
                        <div id="section11" class="hidden px-4 py-3">
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm">
                                    <thead class="bg-red-100">
                                        <tr>
                                            <th class="px-3 py-2 text-left text-red-800">Offense</th>
                                            <th class="px-3 py-2 text-left text-red-800">Penalty</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-red-100">
                                        <tr>
                                            <td class="px-3 py-2"><span class="bg-yellow-400 text-black px-2 py-1 rounded text-xs font-medium">1st Offense</span></td>
                                            <td class="px-3 py-2">Warning Ticket by Security Guards</td>
                                        </tr>
                                        <tr>
                                            <td class="px-3 py-2"><span class="bg-orange-500 text-white px-2 py-1 rounded text-xs font-medium">2nd Offense</span></td>
                                            <td class="px-3 py-2"><strong>6-Month Suspension</strong> of Parking Permit</td>
                                        </tr>
                                        <tr>
                                            <td class="px-3 py-2"><span class="bg-red-600 text-white px-2 py-1 rounded text-xs font-medium">3rd Offense</span></td>
                                            <td class="px-3 py-2"><strong class="text-red-600">REVOCATION</strong> of Parking Privileges</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="mt-3 text-xs text-bodydark">
                                <p class="font-semibold mb-1">Traffic Violations Include:</p>
                                <ul class="list-disc pl-5">
                                    <li>Wrong Parking - not parked at designated area</li>
                                    <li>Over Speeding - violating 15 kph limit</li>
                                    <li>Use of Motorcycle Mufflers - strictly prohibited</li>
                                    <li>Non-compliance to Security Personnel instructions</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Modal Footer -->
            <div class="px-6 py-4 bg-gray-50 rounded-b-xl flex justify-between items-center">
                <p class="text-xs text-bodydark"><i class="fas fa-info-circle mr-1"></i> GSU Internal Policy - Effective 15 days after SUC President III approval</p>
                <button onclick="hideParkingPolicyModal()" 
                        class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors">
                    <i class="fas fa-check mr-2"></i>I Understand
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Cancel Form (hidden) -->
<form id="cancelForm" method="POST" style="display: none;">
    <?= csrf_field() ?>
</form>

<!-- Consent Review Modal -->
<div id="consentReviewModal" class="fixed inset-0 z-[70] hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <!-- Background overlay -->
        <div class="fixed inset-0 transition-opacity bg-gray-500 bg-opacity-75" aria-hidden="true" onclick="closeReviewModal()"></div>

        <!-- Modal panel -->
        <div class="inline-block overflow-hidden text-left align-bottom transition-all transform bg-white rounded-lg shadow-xl sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <div class="px-4 pt-5 pb-4 bg-white sm:p-6 sm:pb-4">
                <div class="sm:flex sm:items-start">
                    <div class="flex items-center justify-center flex-shrink-0 w-12 h-12 mx-auto bg-amber-100 rounded-full sm:mx-0 sm:h-10 sm:w-10">
                        <i class="fas fa-edit text-amber-600 text-xl"></i>
                    </div>
                    <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left flex-1">
                        <h3 class="text-lg font-medium leading-6 text-gray-900" id="modal-title">
                            Edit Consent Request
                        </h3>
                        <div class="mt-4">
                            <div class="mb-4">
                                <p class="text-sm text-gray-600 mb-2"><strong>Application:</strong> <span id="modalAppNumber"></span></p>
                                <p class="text-sm text-gray-600 mb-2"><strong>Requested:</strong> <span id="modalRequestedAt"></span></p>
                            </div>
                            <div class="mb-4 p-3 bg-amber-50 border border-amber-200 rounded-lg">
                                <p class="text-sm font-semibold text-gray-900 mb-2">
                                    <i class="fas fa-comment text-amber-600 mr-2"></i>Reason for Edit:
                                </p>
                                <p class="text-sm text-gray-700" id="modalReason"></p>
                            </div>
                            <div class="p-3 bg-blue-50 border border-blue-200 rounded-lg">
                                <p class="text-sm text-blue-800">
                                    <i class="fas fa-info-circle mr-2"></i>
                                    By approving, you give permission for the admin to edit your sticker number. By denying, the request will be rejected.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="px-4 py-3 bg-gray-50 sm:px-6 sm:flex sm:flex-row-reverse gap-3">
                <button type="button" onclick="approveFromModal()" 
                        class="inline-flex justify-center w-full px-4 py-2 text-base font-medium text-white bg-green-600 border border-transparent rounded-md shadow-sm hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 sm:ml-3 sm:w-auto sm:text-sm">
                    <i class="fas fa-check mr-2"></i>Approve
                </button>
                <button type="button" onclick="denyFromModal()" 
                        class="inline-flex justify-center w-full px-4 py-2 text-base font-medium text-white bg-red-600 border border-transparent rounded-md shadow-sm hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 sm:mt-0 sm:w-auto sm:text-sm">
                    <i class="fas fa-times mr-2"></i>Deny
                </button>
                <button type="button" onclick="closeReviewModal()" 
                        class="inline-flex justify-center w-full px-4 py-2 mt-3 text-base font-medium text-gray-700 bg-white border border-gray-300 rounded-md shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary sm:mt-0 sm:w-auto sm:text-sm">
                    Cancel
                </button>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
let currentApplicationId = null;

document.addEventListener('DOMContentLoaded', function() {
    console.log('Vehicle Pass page loaded');
    
    // Auto-hide success/error messages after 5 seconds
    const alerts = document.querySelectorAll('.bg-meta-3, .bg-meta-1');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s ease-out';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    });
    
    // Close modals when clicking outside
    const cancelModal = document.getElementById('cancelModal');
    if (cancelModal) {
        cancelModal.addEventListener('click', function(e) {
            if (e.target === cancelModal) {
                hideCancelModal();
            }
        });
    }
    
    // Close parking policy modal when clicking outside
    const policyModal = document.getElementById('parkingPolicyModal');
    if (policyModal) {
        policyModal.addEventListener('click', function(e) {
            if (e.target === policyModal) {
                hideParkingPolicyModal();
            }
        });
    }
    
    // Close modals with Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            hideCancelModal();
            hideParkingPolicyModal();
        }
    });
});

// Parking Policy Modal Functions
function showParkingPolicyModal() {
    const modal = document.getElementById('parkingPolicyModal');
    if (modal) {
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }
}

function hideParkingPolicyModal() {
    const modal = document.getElementById('parkingPolicyModal');
    if (modal) {
        modal.classList.add('hidden');
        document.body.style.overflow = 'auto';
    }
}

function togglePolicySection(sectionId) {
    const section = document.getElementById(sectionId);
    const icon = document.getElementById(sectionId + '-icon');
    
    if (section) {
        section.classList.toggle('hidden');
        if (icon) {
            icon.classList.toggle('rotate-180');
        }
    }
}

// Show cancel confirmation modal
function showCancelModal(applicationId, applicationNumber) {
    currentApplicationId = applicationId;
    document.getElementById('modalApplicationNumber').textContent = applicationNumber;
    const modal = document.getElementById('cancelModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    
    // Prevent body scrolling
    document.body.style.overflow = 'hidden';
}

// Hide cancel modal
function hideCancelModal() {
    const modal = document.getElementById('cancelModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    currentApplicationId = null;
    
    // Restore body scrolling
    document.body.style.overflow = 'auto';
}

// Confirm cancellation and submit form
function confirmCancel() {
    if (!currentApplicationId) {
        console.error('No application ID set');
        return;
    }
    
    console.log('Attempting to cancel application ID:', currentApplicationId);
    const form = document.getElementById('cancelForm');
    const actionUrl = `<?= base_url('student/vehicle-pass/cancel-application') ?>/${currentApplicationId}`;
    console.log('Form action URL:', actionUrl);
    
    form.action = actionUrl;
    form.submit();
}


// Approve consent request
function approveConsent(applicationId, applicationNumber, event) {
    if (!applicationId) {
        console.error('No application ID provided');
        return;
    }
    
    // Confirm approval
    if (!confirm(`Are you sure you want to APPROVE the edit consent request for Application #${applicationNumber}?\n\nThe admin will be allowed to edit the sticker number on your approved vehicle pass.`)) {
        return;
    }
    
    // Show loading state if event is provided (direct button click)
    let approveButton = null;
    let originalContent = '';
    if (event) {
        approveButton = event.target.closest('button');
        if (approveButton) {
            originalContent = approveButton.innerHTML;
            approveButton.disabled = true;
            approveButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Processing...';
        }
    }
    
    // Get CSRF token
    const csrfToken = document.querySelector('input[name="<?= csrf_token() ?>"]').value;
    
    // Send approval request
    fetch(`<?= base_url('student/vehicle-pass/approve-consent') ?>/${applicationId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken
        },
        body: JSON.stringify({
            notes: 'Approved by student'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success message
            showToast('success', data.message || 'Consent approved successfully!');
            
            // Reload page after short delay
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            // Show error message
            showToast('error', data.message || 'Failed to approve consent request.');
            
            // Restore button
            if (approveButton) {
                approveButton.disabled = false;
                approveButton.innerHTML = originalContent;
            }
        }
    })
    .catch(error => {
        console.error('Error approving consent:', error);
        showToast('error', 'An error occurred while processing your request.');
        
        // Restore button
        if (approveButton) {
            approveButton.disabled = false;
            approveButton.innerHTML = originalContent;
        }
    });
}

// Deny consent request
function denyConsent(applicationId, applicationNumber, event) {
    if (!applicationId) {
        console.error('No application ID provided');
        return;
    }
    
    // Confirm denial with reason
    const reason = prompt(`You are about to DENY the edit consent request for Application #${applicationNumber}.\n\nOptional: Enter a reason for denial (or leave blank):`);
    
    // User cancelled
    if (reason === null) {
        return;
    }
    
    // Show loading state if event is provided (direct button click)
    let denyButton = null;
    let originalContent = '';
    if (event) {
        denyButton = event.target.closest('button');
        if (denyButton) {
            originalContent = denyButton.innerHTML;
            denyButton.disabled = true;
            denyButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Processing...';
        }
    }
    
    // Get CSRF token
    const csrfToken = document.querySelector('input[name="<?= csrf_token() ?>"]').value;
    
    // Send denial request
    fetch(`<?= base_url('student/vehicle-pass/deny-consent') ?>/${applicationId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken
        },
        body: JSON.stringify({
            notes: reason || 'Denied by student'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success message
            showToast('success', data.message || 'Consent denied successfully.');
            
            // Reload page after short delay
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            // Show error message
            showToast('error', data.message || 'Failed to deny consent request.');
            
            // Restore button
            if (denyButton) {
                denyButton.disabled = false;
                denyButton.innerHTML = originalContent;
            }
        }
    })
    .catch(error => {
        console.error('Error denying consent:', error);
        showToast('error', 'An error occurred while processing your request.');
        
        // Restore button
        if (denyButton) {
            denyButton.disabled = false;
            denyButton.innerHTML = originalContent;
        }
    });
}

// Show toast notification
function showToast(type, message) {
    // Create toast element
    const toast = document.createElement('div');
    toast.className = `fixed top-4 right-4 z-50 px-6 py-4 rounded-lg shadow-lg text-white transform transition-all duration-300 translate-x-full`;
    
    // Set color based on type
    if (type === 'success') {
        toast.classList.add('bg-green-600');
        toast.innerHTML = `<i class="fas fa-check-circle mr-2"></i>${message}`;
    } else {
        toast.classList.add('bg-red-600');
        toast.innerHTML = `<i class="fas fa-exclamation-circle mr-2"></i>${message}`;
    }
    
    // Add to document
    document.body.appendChild(toast);
    
    // Animate in
    setTimeout(() => {
        toast.classList.remove('translate-x-full');
    }, 100);
    
    // Remove after 3 seconds
    setTimeout(() => {
        toast.classList.add('translate-x-full');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Modal functions for consent review
let currentReviewAppId = null;
let currentReviewAppNumber = null;

function openReviewModal(appId, appNumber, reason, requestedAt) {
    console.log('[REVIEW-MODAL] Opening modal');
    console.log('[REVIEW-MODAL] appId:', appId);
    console.log('[REVIEW-MODAL] appNumber:', appNumber);
    console.log('[REVIEW-MODAL] reason:', reason);
    console.log('[REVIEW-MODAL] requestedAt:', requestedAt);
    
    currentReviewAppId = appId;
    currentReviewAppNumber = appNumber;
    
    console.log('[REVIEW-MODAL] Set currentReviewAppId to:', currentReviewAppId);
    console.log('[REVIEW-MODAL] Set currentReviewAppNumber to:', currentReviewAppNumber);
    
    const modalAppNumberEl = document.getElementById('modalAppNumber');
    const modalReasonEl = document.getElementById('modalReason');
    const modalRequestedAtEl = document.getElementById('modalRequestedAt');
    
    console.log('[REVIEW-MODAL] Modal elements found:', {
        appNumber: modalAppNumberEl,
        reason: modalReasonEl,
        requestedAt: modalRequestedAtEl
    });
    
    if (modalAppNumberEl) modalAppNumberEl.textContent = appNumber;
    if (modalReasonEl) modalReasonEl.textContent = reason || 'No reason provided';
    if (modalRequestedAtEl) modalRequestedAtEl.textContent = requestedAt ? new Date(requestedAt).toLocaleString() : 'N/A';
    
    const modal = document.getElementById('consentReviewModal');
    console.log('[REVIEW-MODAL] Modal element:', modal);
    
    if (modal) {
        modal.classList.remove('hidden');
        console.log('[REVIEW-MODAL] Modal shown successfully');
    } else {
        console.error('[REVIEW-MODAL] Modal element not found!');
    }
}

function closeReviewModal() {
    console.log('[REVIEW-MODAL] Closing modal');
    const modal = document.getElementById('consentReviewModal');
    if (modal) {
        modal.classList.add('hidden');
        console.log('[REVIEW-MODAL] Modal hidden');
    } else {
        console.error('[REVIEW-MODAL] Modal element not found when closing!');
    }
    console.log('[REVIEW-MODAL] Clearing current review IDs');
    currentReviewAppId = null;
    currentReviewAppNumber = null;
    console.log('[REVIEW-MODAL] currentReviewAppId now:', currentReviewAppId);
    console.log('[REVIEW-MODAL] currentReviewAppNumber now:', currentReviewAppNumber);
}

function approveFromModal() {
    console.log('[APPROVE-MODAL] Function called');
    console.log('[APPROVE-MODAL] currentReviewAppId:', currentReviewAppId);
    console.log('[APPROVE-MODAL] currentReviewAppNumber:', currentReviewAppNumber);
    
    if (currentReviewAppId) {
        // IMPORTANT: Save the IDs BEFORE closing modal (which clears them)
        const appId = currentReviewAppId;
        const appNumber = currentReviewAppNumber;
        
        console.log('[APPROVE-MODAL] Saved appId:', appId);
        console.log('[APPROVE-MODAL] Saved appNumber:', appNumber);
        console.log('[APPROVE-MODAL] Application ID exists, closing modal');
        closeReviewModal();
        
        // Confirm approval
        console.log('[APPROVE-MODAL] Showing confirmation dialog');
        if (!confirm(`Are you sure you want to APPROVE the edit consent request for Application #${appNumber}?\n\nThe admin will be allowed to edit the sticker number on your approved vehicle pass.`)) {
            console.log('[APPROVE-MODAL] User cancelled confirmation');
            return;
        }
        console.log('[APPROVE-MODAL] User confirmed approval');
        
        // Get CSRF token
        console.log('[APPROVE-MODAL] Getting CSRF token');
        const csrfTokenInput = document.querySelector('input[name="<?= csrf_token() ?>"]');
        console.log('[APPROVE-MODAL] CSRF input element:', csrfTokenInput);
        
        if (!csrfTokenInput) {
            console.error('[APPROVE-MODAL] CSRF token input not found!');
            showToast('error', 'Security token not found. Please refresh the page.');
            return;
        }
        
        const csrfToken = csrfTokenInput.value;
        console.log('[APPROVE-MODAL] CSRF token:', csrfToken);
        
        // Build URL with SAVED appId (not currentReviewAppId which is now null)
        const apiUrl = `<?= base_url('student/vehicle-pass/approve-consent') ?>/${appId}`;
        console.log('[APPROVE-MODAL] API URL:', apiUrl);
        
        // Build request body
        const requestBody = {
            notes: 'Approved by student'
        };
        console.log('[APPROVE-MODAL] Request body:', requestBody);
        
        // Send approval request
        console.log('[APPROVE-MODAL] Sending fetch request...');
        fetch(apiUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify(requestBody)
        })
        .then(response => {
            console.log('[APPROVE-MODAL] Fetch response received:', response);
            console.log('[APPROVE-MODAL] Response status:', response.status);
            console.log('[APPROVE-MODAL] Response ok:', response.ok);
            return response.json();
        })
        .then(data => {
            console.log('[APPROVE-MODAL] Response data:', data);
            if (data.success) {
                console.log('[APPROVE-MODAL] Success! Message:', data.message);
                showToast('success', data.message || 'Consent approved successfully!');
                setTimeout(() => {
                    console.log('[APPROVE-MODAL] Reloading page...');
                    window.location.reload();
                }, 1500);
            } else {
                console.error('[APPROVE-MODAL] Request failed:', data.message);
                showToast('error', data.message || 'Failed to approve consent request.');
            }
        })
        .catch(error => {
            console.error('[APPROVE-MODAL] Fetch error:', error);
            console.error('[APPROVE-MODAL] Error stack:', error.stack);
            showToast('error', 'An error occurred while processing your request.');
        });
    } else {
        console.error('[APPROVE-MODAL] No application ID available!');
    }
}

function denyFromModal() {
    console.log('[DENY-MODAL] Function called');
    console.log('[DENY-MODAL] currentReviewAppId:', currentReviewAppId);
    console.log('[DENY-MODAL] currentReviewAppNumber:', currentReviewAppNumber);
    
    if (currentReviewAppId) {
        // IMPORTANT: Save the IDs BEFORE closing modal (which clears them)
        const appId = currentReviewAppId;
        const appNumber = currentReviewAppNumber;
        
        console.log('[DENY-MODAL] Saved appId:', appId);
        console.log('[DENY-MODAL] Saved appNumber:', appNumber);
        console.log('[DENY-MODAL] Application ID exists, closing modal');
        closeReviewModal();
        
        // Confirm denial with reason
        console.log('[DENY-MODAL] Showing reason prompt');
        const reason = prompt(`You are about to DENY the edit consent request for Application #${appNumber}.\n\nOptional: Enter a reason for denial (or leave blank):`);
        
        // User cancelled
        if (reason === null) {
            console.log('[DENY-MODAL] User cancelled prompt');
            return;
        }
        console.log('[DENY-MODAL] User provided reason:', reason || '(empty)');
        
        // Get CSRF token
        console.log('[DENY-MODAL] Getting CSRF token');
        const csrfTokenInput = document.querySelector('input[name="<?= csrf_token() ?>"]');
        console.log('[DENY-MODAL] CSRF input element:', csrfTokenInput);
        
        if (!csrfTokenInput) {
            console.error('[DENY-MODAL] CSRF token input not found!');
            showToast('error', 'Security token not found. Please refresh the page.');
            return;
        }
        
        const csrfToken = csrfTokenInput.value;
        console.log('[DENY-MODAL] CSRF token:', csrfToken);
        
        // Build URL with SAVED appId (not currentReviewAppId which is now null)
        const apiUrl = `<?= base_url('student/vehicle-pass/deny-consent') ?>/${appId}`;
        console.log('[DENY-MODAL] API URL:', apiUrl);
        
        // Build request body
        const requestBody = {
            notes: reason || 'Denied by student'
        };
        console.log('[DENY-MODAL] Request body:', requestBody);
        
        // Send denial request
        console.log('[DENY-MODAL] Sending fetch request...');
        fetch(apiUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify(requestBody)
        })
        .then(response => {
            console.log('[DENY-MODAL] Fetch response received:', response);
            console.log('[DENY-MODAL] Response status:', response.status);
            console.log('[DENY-MODAL] Response ok:', response.ok);
            return response.json();
        })
        .then(data => {
            console.log('[DENY-MODAL] Response data:', data);
            if (data.success) {
                console.log('[DENY-MODAL] Success! Message:', data.message);
                showToast('success', data.message || 'Consent denied successfully.');
                setTimeout(() => {
                    console.log('[DENY-MODAL] Reloading page...');
                    window.location.reload();
                }, 1500);
            } else {
                console.error('[DENY-MODAL] Request failed:', data.message);
                showToast('error', data.message || 'Failed to deny consent request.');
            }
        })
        .catch(error => {
            console.error('[DENY-MODAL] Fetch error:', error);
            console.error('[DENY-MODAL] Error stack:', error.stack);
            showToast('error', 'An error occurred while processing your request.');
        });
    } else {
        console.error('[DENY-MODAL] No application ID available!');
    }
}
</script>

<?= $this->endSection() ?>