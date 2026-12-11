<?= $this->extend('layouts/student/main_layout') ?>

<?= $this->section('title') ?>Vehicle Pass Application Details - PRODAXSYS<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- Toast Notification Container -->
<div id="toastContainer" class="fixed top-4 right-4 z-[60] space-y-2"></div>

<!-- Sticker Proof Upload Modal -->
<div id="proofUploadModal" class="fixed inset-0 bg-black bg-opacity-75 z-50 flex items-center justify-center hidden overflow-y-auto">
    <div class="relative w-full max-w-2xl mx-auto p-4 my-8">
        <div class="bg-white rounded-lg shadow-2xl overflow-hidden">
            <!-- Modal Header -->
            <div class="bg-gradient-to-r from-blue-600 to-blue-800 text-white px-6 py-4 flex items-center justify-between">
                <div class="flex items-center">
                    <i class="fas fa-camera text-2xl mr-3"></i>
                    <h3 class="font-bold text-lg">Upload Sticker Placement Proof</h3>
                </div>
                <button onclick="closeProofUploadModal()" 
                        class="text-white hover:text-gray-200 transition-colors duration-200">
                    <i class="fas fa-times text-2xl"></i>
                </button>
            </div>
            
            <!-- Modal Body -->
            <div class="bg-gray-50 p-6">
                <!-- IMPORTANT: Sticker Display Requirements (§5) -->
                <div class="mb-5 p-4 bg-amber-50 border-2 border-amber-400 rounded-lg">
                    <h4 class="font-bold text-amber-800 mb-3 flex items-center">
                        <i class="fas fa-exclamation-triangle text-amber-600 mr-2"></i>
                        §5 VEHICLE STICKER DISPLAY REQUIREMENTS
                    </h4>
                    <div class="grid md:grid-cols-2 gap-3">
                        <div class="bg-white p-3 rounded-lg border border-amber-200">
                            <div class="flex items-center mb-2">
                                <i class="fas fa-motorcycle text-blue-600 text-xl mr-2"></i>
                                <span class="font-bold text-gray-800">Motorcycles</span>
                            </div>
                            <p class="text-sm text-gray-700">
                                Sticker must be <strong class="text-amber-700">visible in front</strong> of the motorcycle.
                            </p>
                        </div>
                        <div class="bg-white p-3 rounded-lg border border-amber-200">
                            <div class="flex items-center mb-2">
                                <i class="fas fa-car text-blue-600 text-xl mr-2"></i>
                                <span class="font-bold text-gray-800">Automobiles (4-Wheel)</span>
                            </div>
                            <p class="text-sm text-gray-700">
                                Sticker must be placed on the <strong class="text-amber-700">windshield, lower left-hand side</strong> (driver side).
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Validity Notice (§6) -->
                <div class="mb-5 p-4 bg-green-50 border-2 border-green-400 rounded-lg">
                    <h4 class="font-bold text-green-800 mb-2 flex items-center">
                        <i class="fas fa-calendar-check text-green-600 mr-2"></i>
                        §6 VALIDITY OF VEHICLE PARKING STICKER
                    </h4>
                    <p class="text-sm text-gray-700">
                        Vehicle parking stickers are valid for <strong class="text-green-700">TWO (2) YEARS</strong>. 
                        Stickers may be renewed as early as <strong>one (1) month before their expiration date</strong>.
                    </p>
                </div>

                <form id="proofUploadForm" enctype="multipart/form-data" class="space-y-4">
                    <div>
                        <label for="sticker_proof_modal" class="block text-sm font-medium text-gray-900 mb-2">
                            <i class="fas fa-image mr-2"></i>Sticker Placement Photo <span class="text-red-600">*</span>
                        </label>
                        <div class="relative">
                            <input type="file" 
                                   id="sticker_proof_modal" 
                                   name="sticker_proof" 
                                   accept="image/*" 
                                   capture="environment"
                                   onchange="handleProofFileSelect(this)"
                                   required
                                   class="w-full px-4 py-3 border-2 border-blue-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent bg-white cursor-pointer">
                            <div id="proofPreviewModal" class="mt-3 hidden">
                                <img src="" alt="Proof preview" class="max-w-full rounded-lg border-2 border-blue-200">
                            </div>
                        </div>
                        <p class="mt-2 text-xs text-gray-600">
                            <i class="fas fa-info-circle mr-1"></i>
                            Accepted formats: JPG, PNG, GIF. Max size: 5MB. Photo should clearly show the sticker on your vehicle.
                        </p>
                    </div>
                </form>

                <!-- Reminder Box -->
                <div class="mt-4 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                    <p class="text-xs text-blue-800">
                        <i class="fas fa-lightbulb text-blue-600 mr-1"></i>
                        <strong>Tip:</strong> Take a clear photo showing the sticker properly placed on your vehicle according to the requirements above. 
                        Failure to comply may result in rejection of your proof.
                    </p>
                </div>
            </div>
            
            <!-- Modal Footer -->
            <div class="bg-gray-100 px-6 py-4 flex justify-end items-center gap-3 border-t border-gray-300">
                <button onclick="closeProofUploadModal()" 
                        class="px-6 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors duration-200">
                    <i class="fas fa-times mr-2"></i>Cancel
                </button>
                <button onclick="submitProofUpload()" 
                        id="uploadProofBtnModal"
                        class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors duration-200">
                    <i class="fas fa-upload mr-2"></i>Upload Proof
                </button>
            </div>
        </div>
    </div>
</div>

<div class="max-w-280 mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center mb-4">
            <a href="<?= base_url('student/vehicle-pass') ?>" 
               class="mr-4 p-2 bg-gray-2 text-black hover:bg-stroke rounded-lg transition-colors duration-200">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="text-title-lg font-bold text-black mb-1">
                    <i class="fas fa-eye text-primary mr-3"></i>Application Details
                </h1>
                <p class="text-bodydark">View your vehicle pass application information and status.</p>
            </div>
        </div>
    </div>

    <!-- Application Status Card -->
    <div class="mb-6 p-6 bg-white rounded-lg shadow-card border-l-4 
        <?= match($application['status']) {
            'pending' => 'border-meta-6',
            'under_review' => 'border-meta-5',
            'approved' => 'border-meta-3',
            'rejected' => 'border-meta-1',
            'expired' => 'border-bodydark2',
            default => 'border-stroke'
        } ?>">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
            <div class="flex-1">
                <div class="flex items-center mb-2">
                    <h2 class="text-title-sm font-semibold text-black mr-4">
                        Application Number: <?= esc($application['application_number']) ?>
                    </h2>
                    
                    <?php if ($application['status'] === 'approved'): ?>
                        <?php 
                        $approvalStage = $application['approval_stage'] ?? 'pending';
                        $approvalStageClass = match($approvalStage) {
                            'pending' => 'bg-gray-100 text-gray-800',
                            'gsu_approved' => 'bg-blue-100 text-blue-800',
                            'sticker_assigned' => 'bg-purple-100 text-purple-800',
                            'payment_completed' => 'bg-orange-100 text-orange-800',
                            'partially_approved' => 'bg-yellow-100 text-yellow-800',
                            'fully_approved' => 'bg-green-100 text-green-800',
                            default => 'bg-gray-100 text-gray-800'
                        };
                        $approvalStageIcon = match($approvalStage) {
                            'pending' => 'hourglass-start',
                            'gsu_approved' => 'building',
                            'sticker_assigned' => 'tag',
                            'payment_completed' => 'coins',
                            'partially_approved' => 'hourglass-half',
                            'fully_approved' => 'check-double',
                            default => 'question'
                        };
                        ?>
                        <span class="inline-flex items-center px-4 py-2 rounded-full text-sm font-medium <?= $approvalStageClass ?>">
                            <i class="fas fa-<?= $approvalStageIcon ?> mr-2"></i>
                            <?= ucfirst(str_replace('_', ' ', $approvalStage)) ?>
                        </span>
                    <?php else: ?>
                        <span class="inline-flex items-center px-4 py-2 rounded-full text-sm font-medium
                            <?= match($application['status']) {
                                'pending' => 'bg-meta-6 text-black',
                                'under_review' => 'bg-meta-5 text-white',
                                'rejected' => 'bg-meta-1 text-white',
                                'expired' => 'bg-bodydark2 text-white',
                                'cancelled' => 'bg-gray text-black',
                                default => 'bg-gray text-black'
                            } ?>">
                            <i class="fas fa-<?= match($application['status']) {
                                'pending' => 'clock',
                                'under_review' => 'search',
                                'rejected' => 'times-circle',
                                'expired' => 'calendar-times',
                                'cancelled' => 'ban',
                                default => 'question-circle'
                            } ?> mr-2"></i>
                            <?= ucfirst(str_replace('_', ' ', $application['status'])) ?>
                        </span>
                    <?php endif; ?>
                    
                    <span class="inline-flex items-center px-4 py-2 rounded-full text-sm font-medium ml-2 bg-purple-100 text-purple-800">
                        <i class="fas fa-peso-sign mr-2"></i>
                        ₱<?= number_format($application['price'] ?? 0, 2) ?>
                    </span>
                </div>
                
                <div class="text-sm text-bodydark">
                    <span class="mr-6">
                        <i class="fas fa-calendar mr-2"></i>
                        Applied: <?= date('M j, Y \a\t g:i A', strtotime($application['created_at'])) ?>
                    </span>
                    <?php if ($application['reviewed_at']): ?>
                        <span>
                            <i class="fas fa-user-check mr-2"></i>
                            Reviewed: <?= date('M j, Y \a\t g:i A', strtotime($application['reviewed_at'])) ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Payment Information Section -->
        <?php if ($application['status'] === 'approved'): ?>
            <?php 
            $hasOrNumber = !empty($application['or_number']);
            $paymentCompleted = !empty($application['payment_completed_at']);
            $approvalStage = $application['approval_stage'] ?? 'pending';
            ?>
            <div class="mt-3 p-4 rounded-lg border-2 <?= $paymentCompleted ? 'bg-green-50 border-green-300' : 'bg-orange-50 border-orange-300' ?>">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 w-12 h-12 rounded-full flex items-center justify-center <?= $paymentCompleted ? 'bg-green-100' : 'bg-orange-100' ?>">
                            <i class="fas <?= $paymentCompleted ? 'fa-receipt text-green-600' : 'fa-hourglass-half text-orange-600' ?> text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <h4 class="font-bold <?= $paymentCompleted ? 'text-green-800' : 'text-orange-800' ?> text-sm">Payment Status</h4>
                            <?php if ($paymentCompleted): ?>
                                <p class="text-sm text-green-700">
                                    <i class="fas fa-check-circle mr-1"></i>Payment Completed
                                </p>
                            <?php else: ?>
                                <p class="text-sm text-orange-700">
                                    <i class="fas fa-clock mr-1"></i>Awaiting Payment at Cashier
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <?php if ($hasOrNumber): ?>
                        <div class="flex items-center bg-white px-4 py-3 rounded-lg border <?= $paymentCompleted ? 'border-green-300' : 'border-orange-300' ?> shadow-sm">
                            <div class="text-center">
                                <p class="text-xs <?= $paymentCompleted ? 'text-green-600' : 'text-orange-600' ?> font-medium uppercase tracking-wide">Official Receipt</p>
                                <p class="text-lg font-bold <?= $paymentCompleted ? 'text-green-800' : 'text-orange-800' ?>"><?= esc($application['or_number']) ?></p>
                                <?php if ($paymentCompleted): ?>
                                    <p class="text-xs text-green-600">
                                        <i class="fas fa-calendar-check mr-1"></i>
                                        <?= date('M j, Y g:i A', strtotime($application['payment_completed_at'])) ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="flex items-center bg-white px-4 py-3 rounded-lg border border-orange-300">
                            <div class="text-center">
                                <p class="text-xs text-orange-600 font-medium">Amount Due</p>
                                <p class="text-xl font-bold text-orange-800">₱<?= number_format($application['price'] ?? 0, 2) ?></p>
                                <p class="text-xs text-orange-600">Present QR code at Cashier</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <?php if (!$paymentCompleted): ?>
                    <div class="mt-3 p-3 bg-orange-100 rounded-lg border border-orange-200">
                        <p class="text-sm text-orange-800">
                            <i class="fas fa-info-circle mr-2"></i>
                            <strong>Next Step:</strong> Present your QR code at the Production and Auxiliary Services cashier window to complete payment and receive your sticker.
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($application['sticker_number']) && $application['sticker_number'] !== 'None'): ?>
            <?php 
            // Calculate sticker validity (2 years from assignment per §6 policy)
            $stickerValidFrom = !empty($application['sticker_assigned_at']) ? date('Y-m-d', strtotime($application['sticker_assigned_at'])) : null;
            $stickerValidUntil = null;
            if (!empty($application['sticker_valid_until'])) {
                $stickerValidUntil = $application['sticker_valid_until'];
            } elseif (!empty($application['sticker_assigned_at'])) {
                $stickerValidUntil = date('Y-m-d', strtotime($application['sticker_assigned_at'] . ' +2 years'));
            }
            $isExpired = $stickerValidUntil && strtotime($stickerValidUntil) < time();
            $daysUntilExpiry = $stickerValidUntil ? ceil((strtotime($stickerValidUntil) - time()) / 86400) : null;
            $isNearExpiry = !$isExpired && $daysUntilExpiry !== null && $daysUntilExpiry <= 30;
            $wasRenewed = !empty($application['sticker_notes']) && strpos($application['sticker_notes'], 'renewed') !== false;
            ?>
            
            <!-- Sticker Information Card -->
            <div class="mt-4 p-4 rounded-lg border-2 <?= $isExpired ? 'bg-red-50 border-red-300' : ($isNearExpiry ? 'bg-amber-50 border-amber-300' : 'bg-green-50 border-green-300') ?>">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex items-center">
                        <div class="flex-shrink-0 w-12 h-12 rounded-full flex items-center justify-center <?= $isExpired ? 'bg-red-100' : ($isNearExpiry ? 'bg-amber-100' : 'bg-green-100') ?>">
                            <i class="fas fa-id-badge <?= $isExpired ? 'text-red-600' : ($isNearExpiry ? 'text-amber-600' : 'text-green-600') ?> text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <h4 class="font-bold <?= $isExpired ? 'text-red-800' : ($isNearExpiry ? 'text-amber-800' : 'text-green-800') ?> text-sm">Vehicle Pass Sticker</h4>
                            <p class="text-2xl font-bold <?= $isExpired ? 'text-red-900' : ($isNearExpiry ? 'text-amber-900' : 'text-green-900') ?>">
                                <?= esc($application['sticker_number']) ?>
                            </p>
                        </div>
                    </div>
                    
                    <div class="flex items-center bg-white px-4 py-3 rounded-lg border <?= $isExpired ? 'border-red-300' : ($isNearExpiry ? 'border-amber-300' : 'border-green-300') ?> shadow-sm">
                        <div class="text-center">
                            <?php if ($isExpired): ?>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-semibold bg-red-100 text-red-800">
                                    <i class="fas fa-exclamation-triangle mr-2"></i>EXPIRED
                                </span>
                                <p class="text-xs text-red-600 mt-1">Contact GSU for renewal</p>
                            <?php elseif ($isNearExpiry): ?>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-semibold bg-amber-100 text-amber-800">
                                    <i class="fas fa-clock mr-2"></i><?= $daysUntilExpiry ?> days left
                                </span>
                                <p class="text-xs text-amber-600 mt-1">Eligible for renewal</p>
                            <?php else: ?>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-semibold bg-green-100 text-green-800">
                                    <i class="fas fa-check-circle mr-2"></i>ACTIVE
                                </span>
                                <p class="text-xs text-green-600 mt-1"><?= $daysUntilExpiry ?> days remaining</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Validity Period Details -->
                <?php if ($stickerValidFrom || $stickerValidUntil): ?>
                <div class="mt-4 pt-4 border-t <?= $isExpired ? 'border-red-200' : ($isNearExpiry ? 'border-amber-200' : 'border-green-200') ?>">
                    <h5 class="text-sm font-semibold <?= $isExpired ? 'text-red-800' : ($isNearExpiry ? 'text-amber-800' : 'text-green-800') ?> mb-3 flex items-center">
                        <i class="fas fa-calendar-alt mr-2"></i>Validity Period (2-Year Policy per §6)
                    </h5>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="bg-white p-3 rounded-lg border <?= $isExpired ? 'border-red-200' : ($isNearExpiry ? 'border-amber-200' : 'border-green-200') ?>">
                            <p class="text-xs <?= $isExpired ? 'text-red-600' : ($isNearExpiry ? 'text-amber-600' : 'text-green-600') ?> font-medium uppercase tracking-wide">Valid From</p>
                            <p class="text-base font-semibold <?= $isExpired ? 'text-red-900' : ($isNearExpiry ? 'text-amber-900' : 'text-green-900') ?>">
                                <?= $stickerValidFrom ? date('F j, Y', strtotime($stickerValidFrom)) : 'N/A' ?>
                            </p>
                        </div>
                        <div class="bg-white p-3 rounded-lg border <?= $isExpired ? 'border-red-200' : ($isNearExpiry ? 'border-amber-200' : 'border-green-200') ?>">
                            <p class="text-xs <?= $isExpired ? 'text-red-600' : ($isNearExpiry ? 'text-amber-600' : 'text-green-600') ?> font-medium uppercase tracking-wide">Valid Until</p>
                            <p class="text-base font-semibold <?= $isExpired ? 'text-red-900' : ($isNearExpiry ? 'text-amber-900' : 'text-green-900') ?>">
                                <?= $stickerValidUntil ? date('F j, Y', strtotime($stickerValidUntil)) : 'N/A' ?>
                            </p>
                        </div>
                    </div>
                    
                    <?php if ($wasRenewed): ?>
                    <div class="mt-3 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                        <div class="flex items-start">
                            <i class="fas fa-sync-alt text-blue-600 mr-2 mt-0.5"></i>
                            <div>
                                <p class="text-sm font-semibold text-blue-800">Sticker Renewed</p>
                                <p class="text-xs text-blue-700">This sticker has been renewed. The validity dates above reflect the renewed period.</p>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($isExpired || $isNearExpiry): ?>
                    <div class="mt-3 p-3 <?= $isExpired ? 'bg-red-100 border border-red-200' : 'bg-amber-100 border border-amber-200' ?> rounded-lg">
                        <div class="flex items-start">
                            <i class="fas fa-info-circle <?= $isExpired ? 'text-red-600' : 'text-amber-600' ?> mr-2 mt-0.5"></i>
                            <div>
                                <p class="text-sm font-semibold <?= $isExpired ? 'text-red-800' : 'text-amber-800' ?>">
                                    <?= $isExpired ? 'Renewal Required' : 'Renewal Available' ?>
                                </p>
                                <p class="text-xs <?= $isExpired ? 'text-red-700' : 'text-amber-700' ?>">
                                    <?php if ($isExpired): ?>
                                        Your sticker has expired. Please visit <strong>PAxS (Production and Auxiliary Services)</strong> office to renew your vehicle pass sticker.
                                    <?php else: ?>
                                        Your sticker is expiring soon. Per §6 policy, stickers may be renewed as early as one (1) month before their expiration date. Please visit <strong>PAxS (Production and Auxiliary Services)</strong> office to renew.
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Edit Consent Request Section -->
        <?php if ($application['edit_consent_requested'] && $application['edit_consent_status'] === 'pending'): ?>
            <div class="mt-4 p-6 bg-gradient-to-r from-orange-50 to-yellow-50 border-l-4 border-orange-500 rounded-xl shadow-md">
                <!-- Requester Information -->
                <?php if (!empty($application['edit_consent_requested_by_name'])): ?>
                    <div class="mb-4 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                        <div class="flex items-start">
                            <i class="fas fa-user-shield text-blue-600 text-2xl mr-3"></i>
                            <div>
                                <p class="font-semibold text-blue-900 text-base">Requested by:</p>
                                <p class="text-blue-800 font-medium mt-1">
                                    <?= esc($application['edit_consent_requested_by_name']) ?>
                                    <span class="text-sm text-blue-600">
                                        (<?= $application['edit_consent_requested_by_type'] === 'admin' ? 'Admin' : 'GSU Admin' ?>)
                                    </span>
                                </p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <div class="flex items-start mb-4">
                    <i class="fas fa-edit text-orange-600 text-2xl mr-3 mt-1"></i>
                    <div class="flex-1">
                        <h3 class="text-lg font-bold text-orange-800 mb-2">
                            Sticker Edit Consent Request
                        </h3>
                        <p class="text-orange-700 text-sm mb-3">
                            Your consent is required to proceed with the sticker number modification.
                        </p>
                        
                        <?php if ($application['edit_consent_reason']): ?>
                            <div class="p-3 bg-white bg-opacity-60 rounded-lg border border-orange-200 mb-4">
                                <p class="font-semibold text-orange-800 text-sm mb-1">
                                    <i class="fas fa-comment mr-2"></i>Reason for Edit:
                                </p>
                                <p class="text-orange-900 text-sm"><?= esc($application['edit_consent_reason']) ?></p>
                            </div>
                        <?php endif; ?>
                        
                        <div class="flex items-center text-xs text-orange-600 mb-4">
                            <i class="fas fa-clock mr-2"></i>
                            Requested on <?= date('M j, Y \a\t g:i A', strtotime($application['edit_consent_requested_at'])) ?>
                        </div>
                    </div>
                </div>
                
                <div class="flex flex-col sm:flex-row gap-3">
                    <button onclick="console.log('[BUTTON-CLICK] Approve button clicked for ID: <?= $application['id'] ?>'); approveEditConsent(<?= $application['id'] ?>)" 
                            class="flex-1 inline-flex items-center justify-center px-6 py-3 bg-green-600 text-white font-medium rounded-lg hover:bg-green-700 transition-colors duration-200 shadow-lg">
                        <i class="fas fa-check-circle mr-2"></i>
                        Approve Edit Request
                    </button>
                    <button onclick="console.log('[BUTTON-CLICK] Deny button clicked for ID: <?= $application['id'] ?>'); denyEditConsent(<?= $application['id'] ?>)" 
                            class="flex-1 inline-flex items-center justify-center px-6 py-3 bg-red-600 text-white font-medium rounded-lg hover:bg-red-700 transition-colors duration-200 shadow-lg">
                        <i class="fas fa-times-circle mr-2"></i>
                        Deny Edit Request
                    </button>
                </div>
            </div>
        <?php endif; ?>

        <!-- Consent Approved Notice -->
        <?php if ($application['edit_consent_status'] === 'granted'): ?>
            <div class="mt-4 p-4 bg-green-50 border border-green-200 rounded-lg">
                <div class="flex items-center">
                    <i class="fas fa-check-circle text-green-600 text-xl mr-3"></i>
                    <div>
                        <p class="font-semibold text-green-800">Edit Consent Approved</p>
                        <p class="text-sm text-green-700 mt-1">
                            You approved the sticker edit request on <?= date('M j, Y \a\t g:i A', strtotime($application['edit_consent_decided_at'])) ?>
                        </p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Consent Denied Notice -->
        <?php if ($application['edit_consent_status'] === 'denied'): ?>
            <div class="mt-4 p-4 bg-red-50 border border-red-200 rounded-lg">
                <div class="flex items-center">
                    <i class="fas fa-times-circle text-red-600 text-xl mr-3"></i>
                    <div>
                        <p class="font-semibold text-red-800">Edit Consent Denied</p>
                        <p class="text-sm text-red-700 mt-1">
                            You denied the sticker edit request on <?= date('M j, Y \a\t g:i A', strtotime($application['edit_consent_decided_at'])) ?>
                        </p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Cancel Application Button (for pending/under_review) -->
        <?php if (in_array($application['status'], ['pending', 'under_review'])): ?>
            <div class="mt-4">
                <button onclick="showCancelModal('<?= $application['id'] ?>', '<?= esc($application['application_number']) ?>')" 
                        class="inline-flex items-center px-6 py-3 bg-red-500 text-white font-medium rounded-lg hover:bg-red-600 transition-colors duration-200 shadow-lg">
                    <i class="fas fa-times-circle mr-2"></i>
                    Cancel Application
                </button>
            </div>
        <?php endif; ?>

        

        <!-- QR Code Section for Approved Applications -->
        <?php if ($application['status'] === 'approved'): ?>
            <div class="mt-3 p-4 bg-gradient-to-r from-green-50 to-emerald-50 rounded-lg border border-green-200">
                <div class="flex items-center justify-between">
                    <div class="flex items-center flex-1">
                        <i class="fas fa-qrcode text-green-600 text-xl mr-3"></i>
                        <div>
                            <h3 class="font-bold text-green-800 text-sm">Vehicle Pass QR Code</h3>
                            <p class="text-xs text-green-700">Present at Production Services to assign sticker</p>
                            <?php if (!empty($application['qr_expires_at']) && $application['qr_expires_at'] !== '0000-00-00 00:00:00'): ?>
                            <p class="text-xs text-green-600 mt-1">
                                <i class="fas fa-calendar-check mr-1"></i>Expires: <?= date('M j, Y', strtotime($application['qr_expires_at'])) ?>
                            </p>
                            <?php else: ?>
                            <p class="text-xs text-yellow-600 mt-1">
                                <i class="fas fa-hourglass-half mr-1"></i>Expiration pending
                            </p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="flex gap-2">
                        <button onclick="viewQRCode(<?= $application['id'] ?>)" 
                                class="inline-flex items-center px-4 py-2 bg-green-600 text-white text-sm font-medium rounded-lg hover:bg-green-700 transition-colors">
                            <i class="fas fa-eye mr-2"></i>View QR
                        </button>
                        <a href="<?= base_url('student/vehicle-pass/download-qr/' . $application['id']) ?>" 
                           class="inline-flex items-center px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors">
                            <i class="fas fa-download mr-2"></i>Download
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Sticker Placement Proof Section -->
        <?php if ($application['status'] === 'approved' && !empty($application['sticker_assigned_at'])): ?>
            <?php 
            $approvalStage = $application['approval_stage'] ?? 'pending';
            $hasProof = !empty($application['sticker_placement_proof']);
            $canReupload = $application['edit_consent_status'] === 'granted';
            ?>
            
            <?php if ($approvalStage === 'fully_approved' && $hasProof): ?>
                <!-- Fully Approved - Show Verified Proof (View Only) -->
                <div class="mt-3 p-4 bg-gradient-to-r from-green-50 to-emerald-50 rounded-lg border border-green-300">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center flex-1">
                            <i class="fas fa-check-double text-green-600 text-xl mr-3"></i>
                            <div>
                                <h3 class="font-bold text-green-800 text-sm">Sticker Placement Verified</h3>
                                <p class="text-xs text-green-700">Your sticker proof has been verified by GSU Admin</p>
                                <p class="text-xs text-green-600 mt-1">Sticker assigned on <?= date('M j, Y \a\t g:i A', strtotime($application['sticker_assigned_at'])) ?></p>
                            </div>
                        </div>
                        <button type="button"
                                onclick="viewImage('<?= base_url('student/vehicle-pass/view-sticker-proof/' . $application['id']) ?>', 'Verified Sticker Placement Proof')" 
                                class="px-4 py-2 bg-green-600 text-white text-sm font-medium rounded-lg hover:bg-green-700 transition-colors">
                            <i class="fas fa-eye mr-2"></i>View Proof
                        </button>
                    </div>
                </div>
            <?php elseif (in_array($approvalStage, ['partially_approved', 'sticker_assigned', 'payment_completed']) && (!$hasProof || $canReupload)): ?>
                <!-- Sticker Assigned/Payment Completed - Need to Upload/Re-upload Proof -->
                <div class="mt-3 p-4 bg-gradient-to-r from-blue-50 to-cyan-50 rounded-lg border border-blue-300">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center flex-1">
                            <i class="fas fa-camera text-blue-600 text-xl mr-3"></i>
                            <div>
                                <h3 class="font-bold text-blue-900 text-sm"><?= $hasProof ? 'Re-upload' : 'Upload' ?> Sticker Placement Proof</h3>
                                <p class="text-xs text-blue-700">Payment: ₱<?= number_format($application['price'] ?? 0, 2) ?> | Sticker: <strong><?= esc($application['sticker_number'] ?? 'TBA') ?></strong></p>
                                <p class="text-xs text-blue-600 mt-1">Sticker assigned on <?= date('M j, Y \a\t g:i A', strtotime($application['sticker_assigned_at'])) ?></p>
                                <?php if ($approvalStage === 'sticker_assigned'): ?>
                                    <p class="text-xs text-orange-600 mt-1 font-semibold"><i class="fas fa-info-circle mr-1"></i>Proceed to Cashier for payment, then upload sticker proof</p>
                                <?php elseif ($hasProof && $canReupload): ?>
                                    <p class="text-xs text-orange-600 mt-1 font-semibold"><i class="fas fa-info-circle mr-1"></i>You can replace your sticker proof after approving edit request</p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <?php if ($hasProof): ?>
                                <button type="button"
                                        onclick="viewImage('<?= base_url('student/vehicle-pass/view-sticker-proof/' . $application['id']) ?>', 'Current Sticker Placement Proof')" 
                                        class="px-4 py-2 bg-green-600 text-white text-sm font-medium rounded-lg hover:bg-green-700 transition-colors">
                                    <i class="fas fa-eye mr-2"></i>View Current
                                </button>
                            <?php endif; ?>
                            <button type="button" 
                                    onclick="showProofUploadModal()"
                                    class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors">
                                <i class="fas fa-camera mr-2"></i><?= $hasProof ? 'Re-upload' : 'Upload' ?> Proof
                            </button>
                        </div>
                    </div>
                </div>
            <?php elseif (in_array($approvalStage, ['partially_approved', 'sticker_assigned', 'payment_completed']) && $hasProof && !$canReupload): ?>
                <!-- Proof Uploaded, Awaiting Verification -->
                <div class="mt-3 p-4 bg-gradient-to-r from-yellow-50 to-amber-50 rounded-lg border border-yellow-300">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center flex-1">
                            <i class="fas fa-hourglass-half text-yellow-600 text-xl mr-3"></i>
                            <div>
                                <h3 class="font-bold text-yellow-800 text-sm">Sticker Proof Uploaded</h3>
                                <p class="text-xs text-yellow-700">Awaiting verification by GSU Admin</p>
                                <p class="text-xs text-yellow-600 mt-1">Sticker assigned on <?= date('M j, Y \a\t g:i A', strtotime($application['sticker_assigned_at'])) ?></p>
                            </div>
                        </div>
                        <button type="button"
                                onclick="viewImage('<?= base_url('student/vehicle-pass/view-sticker-proof/' . $application['id']) ?>', 'Sticker Placement Proof')" 
                                class="px-4 py-2 bg-yellow-600 text-white text-sm font-medium rounded-lg hover:bg-yellow-700 transition-colors">
                            <i class="fas fa-eye mr-2"></i>View Proof
                        </button>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Reupload Request Section -->
        <?php if ($application['requires_resubmission'] && !empty($application['reupload_required_documents'])): ?>
            <?php 
            $requiredDocs = json_decode($application['reupload_required_documents'], true) ?? [];
            ?>
            <div class="mt-4 p-6 bg-gradient-to-r from-red-50 to-orange-50 rounded-xl border-2 border-red-300 shadow-lg">
                <div class="flex items-start mb-4">
                    <i class="fas fa-exclamation-triangle text-red-600 text-3xl mr-4 mt-1"></i>
                    <div class="flex-1">
                        <h3 class="text-lg font-bold text-red-900 mb-2">GSU Requested Document Reupload</h3>
                        <p class="text-sm text-red-700 mb-3">
                            The GSU Admin has reviewed your application and requires you to reupload the following documents:
                        </p>
                        
                        <?php if (!empty($application['reupload_reason'])): ?>
                            <div class="p-3 bg-white rounded-lg border border-red-200 mb-4">
                                <p class="text-sm text-gray-900">
                                    <strong class="text-red-800">Reason:</strong> <?= esc($application['reupload_reason']) ?>
                                </p>
                            </div>
                        <?php endif; ?>
                        
                        <div class="mb-4">
                            <p class="text-sm font-medium text-red-800 mb-2">Documents to reupload:</p>
                            <ul class="space-y-1">
                                <?php foreach ($requiredDocs as $doc): ?>
                                    <li class="flex items-center text-sm text-red-700">
                                        <i class="fas fa-file-upload mr-2"></i>
                                        <?= match($doc) {
                                            'or_document' => 'Official Receipt (OR)',
                                            'cr_document' => 'Certificate of Registration (CR)',
                                            'id_document' => 'Driver\'s License',
                                            'student_id_scan' => 'Valid ID',
                                            'sticker_placement_proof' => 'Sticker Placement Proof',
                                            default => ucfirst(str_replace('_', ' ', $doc))
                                        } ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        
                        <a href="<?= base_url('student/vehicle-pass/reupload/' . $application['id']) ?>" 
                           class="inline-flex items-center px-6 py-3 bg-red-600 text-white font-medium rounded-lg hover:bg-red-700 transition-colors duration-200 shadow-lg">
                            <i class="fas fa-redo mr-2"></i>
                            Reupload Documents
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>


    </div>

    <!-- Submission History Section -->
    <?php if (!empty($submissionHistory)): ?>
    <div class="mb-6 bg-white rounded-lg shadow-card border border-stroke">
        <div class="p-6 border-b border-stroke">
            <h3 class="text-title-sm font-semibold text-black">
                <i class="fas fa-history text-primary mr-2"></i>Submission History
            </h3>
            <p class="text-sm text-bodydark mt-1">Track your document submission attempts and review history.</p>
        </div>
        <div class="p-6">
            <div class="space-y-4">
                <?php foreach ($submissionHistory as $index => $submission): ?>
                    <div class="border border-gray-200 rounded-lg p-4 <?= $index === 0 ? 'bg-blue-50 border-blue-200' : 'bg-gray-50' ?>">
                        <div class="flex items-start justify-between mb-3">
                            <div class="flex items-center">
                                <div class="flex items-center justify-center w-8 h-8 
                                    <?= $index === 0 ? 'bg-blue-600' : 'bg-gray-500' ?> 
                                    text-white rounded-full mr-3">
                                    <span class="text-sm font-bold"><?= $submission['submission_number'] ?></span>
                                </div>
                                <div>
                                    <h4 class="font-semibold text-black">
                                        <?= $index === 0 ? 'Current Submission' : 'Previous Submission' ?> #<?= $submission['submission_number'] ?>
                                    </h4>
                                    <p class="text-sm text-bodydark">
                                        Submitted on <?= date('M j, Y \\a\\t g:i A', strtotime($submission['created_at'])) ?>
                                    </p>
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium
                                    <?= match($submission['status']) {
                                        'pending' => 'bg-meta-6 text-black',
                                        'under_review' => 'bg-meta-5 text-white',
                                        'approved' => 'bg-meta-3 text-white',
                                        'rejected' => 'bg-meta-1 text-white',
                                        default => 'bg-gray text-black'
                                    } ?>">
                                    <?= ucfirst(str_replace('_', ' ', $submission['status'])) ?>
                                </span>
                            </div>
                        </div>
                        
                        <!-- Document Status Grid -->
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-3">
                            <?php 
                            $documentLabels = [
                                'or_document' => ['label' => 'OR', 'icon' => 'fas fa-receipt'],
                                'cr_document' => ['label' => 'CR', 'icon' => 'fas fa-file-contract'],
                                'id_document' => ['label' => 'ID', 'icon' => 'fas fa-id-card'],
                                'student_id_scan' => ['label' => 'Valid ID', 'icon' => 'fas fa-id-card']
                            ];
                            
                            foreach ($documentLabels as $field => $doc):
                                $hasDoc = !empty($submission[$field]);
                            ?>
                                <div class="flex items-center px-3 py-2 rounded-lg border
                                    <?= $hasDoc ? 'bg-green-50 border-green-200 text-green-800' : 'bg-red-50 border-red-200 text-red-600' ?>">
                                    <i class="<?= $doc['icon'] ?> mr-2 text-sm"></i>
                                    <span class="text-xs font-medium"><?= $doc['label'] ?></span>
                                    <i class="fas fa-<?= $hasDoc ? 'check-circle' : 'times-circle' ?> ml-auto text-sm"></i>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Review Information -->
                        <?php if ($submission['reviewed_by'] || $submission['remarks']): ?>
                            <div class="mt-3 pt-3 border-t border-gray-200">
                                <?php if ($submission['reviewed_by']): ?>
                                    <p class="text-xs text-bodydark mb-1">
                                        <i class="fas fa-user-check mr-1"></i>
                                        Reviewed by: <?= esc($submission['reviewed_by']) ?> on <?= date('M j, Y \\a\\t g:i A', strtotime($submission['reviewed_at'])) ?>
                                    </p>
                                <?php endif; ?>
                                <?php if ($submission['remarks']): ?>
                                    <div class="mt-2 p-3 bg-yellow-50 border border-yellow-200 rounded-lg">
                                        <p class="text-xs font-semibold text-yellow-800 mb-1">
                                            <i class="fas fa-comment mr-1"></i>Admin Remarks:
                                        </p>
                                        <p class="text-xs text-yellow-700"><?= esc($submission['remarks']) ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Summary Statistics -->
            <div class="mt-6 pt-4 border-t border-stroke">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-center">
                    <div class="bg-blue-50 p-3 rounded-lg border border-blue-200">
                        <div class="text-2xl font-bold text-blue-600"><?= count($submissionHistory) ?></div>
                        <div class="text-xs text-blue-600 font-medium">Total Submissions</div>
                    </div>
                    <div class="bg-orange-50 p-3 rounded-lg border border-orange-200">
                        <div class="text-2xl font-bold text-orange-600">
                            <?= count(array_filter($submissionHistory, fn($s) => in_array($s['status'], ['under_review', 'rejected']))) ?>
                        </div>
                        <div class="text-xs text-orange-600 font-medium">Resubmissions</div>
                    </div>
                    <div class="bg-green-50 p-3 rounded-lg border border-green-200">
                        <div class="text-2xl font-bold text-green-600">
                            <?= $application['status'] === 'approved' ? '1' : '0' ?>
                        </div>
                        <div class="text-xs text-green-600 font-medium">Approvals</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="grid lg:grid-cols-2 gap-6">
        <!-- Personal & Vehicle Information -->
        <div class="bg-white rounded-lg shadow-card border border-stroke">
            <div class="p-6 border-b border-stroke">
                <h3 class="text-title-sm font-semibold text-black">
                    <i class="fas fa-info-circle text-primary mr-2"></i>Application Information
                </h3>
            </div>
            <div class="p-6 space-y-4">
                <!-- Personal Info (OCR-Scanned from Driver's License) -->
                <div>
                    <h4 class="font-semibold text-black mb-3">Personal Information (From Scanned ID)</h4>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-bodydark">Full Name:</span>
                            <span class="font-medium text-black"><?= esc($application['applicant_name'] ?? 'N/A') ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-bodydark">Date of Birth:</span>
                            <span class="font-medium text-black"><?= $application['applicant_dob'] ? date('F j, Y', strtotime($application['applicant_dob'])) : 'N/A' ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-bodydark">License Number:</span>
                            <span class="font-medium text-black font-mono"><?= esc($application['license_number'] ?? 'N/A') ?></span>
                        </div>
                        <?php if (!empty($application['address'])): ?>
                        <div class="flex justify-between">
                            <span class="text-bodydark">Address:</span>
                            <span class="font-medium text-black text-right"><?= esc($application['address']) ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="flex justify-between">
                            <span class="text-bodydark">ID Expiration Date:</span>
                            <span class="font-medium text-black"><?= $application['id_expiry'] ? date('F j, Y', strtotime($application['id_expiry'])) : 'N/A' ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-bodydark">Applicant Type:</span>
                            <span class="font-medium text-black capitalize"><?= esc($application['applicant_type']) ?></span>
                        </div>
                    </div>
                </div>

                <hr class="border-stroke">

                <!-- Vehicle Info -->
                <div>
                    <h4 class="font-semibold text-black mb-3">Vehicle Information</h4>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-bodydark">Vehicle Type:</span>
                            <span class="font-medium text-black">
                                <?php 
                                $vehicleType = $application['vehicle_type'] ?? 'motorcycle';
                                $vehicleTypeDisplay = $vehicleType === '4_wheel' ? '4-Wheel Vehicle' : 'Motorcycle';
                                $vehicleTypeIcon = $vehicleType === '4_wheel' ? 'fa-car' : 'fa-motorcycle';
                                ?>
                                <i class="fas <?= $vehicleTypeIcon ?> mr-2"></i><?= $vehicleTypeDisplay ?>
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-bodydark">Make:</span>
                            <span class="font-medium text-black"><?= esc($application['vehicle_make']) ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-bodydark">Model:</span>
                            <span class="font-medium text-black"><?= esc($application['vehicle_model']) ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-bodydark">Year:</span>
                            <span class="font-medium text-black"><?= esc($application['vehicle_year']) ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-bodydark">Color:</span>
                            <span class="font-medium text-black"><?= esc($application['vehicle_color']) ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-bodydark">Plate Number:</span>
                            <span class="font-medium text-black font-mono bg-gray-2 px-2 py-1 rounded"><?= esc($application['plate_number']) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Document Preview -->
        <div class="bg-white rounded-lg shadow-card border border-stroke">
            <div class="p-6 border-b border-stroke">
                <h3 class="text-title-sm font-semibold text-black">
                    <i class="fas fa-file-alt text-primary mr-2"></i>Uploaded Documents
                </h3>
            </div>
            <div class="p-6 space-y-4">
                <?php 
                $documents = [
                    'or_document' => ['name' => 'Official Receipt (OR)', 'icon' => 'fas fa-receipt'],
                    'cr_document' => ['name' => 'Certificate of Registration (CR)', 'icon' => 'fas fa-file-contract'],
                    'id_document' => ['name' => 'Driver\'s License', 'icon' => 'fas fa-id-card'],
                    'student_id_scan' => ['name' => 'Valid ID', 'icon' => 'fas fa-id-card']
                ];
                
                foreach ($documents as $key => $doc): 
                    if ($application[$key]):
                ?>
                    <div class="flex items-center justify-between p-3 bg-gray-2 rounded-lg">
                        <div class="flex items-center">
                            <i class="<?= $doc['icon'] ?> text-primary mr-3"></i>
                            <div>
                                <p class="font-medium text-black"><?= $doc['name'] ?></p>
                                <p class="text-xs text-bodydark"><?= esc($application[$key]) ?></p>
                            </div>
                        </div>
                        <div class="flex items-center space-x-2">
                            <?php if (in_array(strtolower(pathinfo($application[$key], PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png'])): ?>
                                <button type="button" onclick="viewImage(this.dataset.documentUrl, this.dataset.documentTitle)"
                                        data-document-url="<?= esc(base_url('student/vehicle-pass/view-document/' . $application['id'] . '/' . $key), 'attr') ?>"
                                        data-document-title="<?= esc($doc['name'], 'attr') ?>"
                                        class="p-2 bg-meta-5 text-white rounded hover:bg-meta-5/90 transition-colors duration-200">
                                    <i class="fas fa-eye text-sm"></i>
                                </button>
                            <?php endif; ?>
                            <a href="<?= base_url('student/vehicle-pass/download/' . $application['id'] . '/' . $key) ?>"
                               class="p-2 bg-primary text-white rounded hover:bg-primary/90 transition-colors duration-200">
                                <i class="fas fa-download text-sm"></i>
                            </a>
                        </div>
                    </div>
                <?php 
                    endif;
                endforeach; 
                ?>
            </div>
        </div>
    </div>

    <!-- Sticker Change History -->
    <?php if (!empty($stickerHistory)): ?>
    <div class="mt-6 bg-white rounded-lg shadow-card border border-stroke">
        <div class="p-6 border-b border-stroke">
            <h3 class="text-title-sm font-semibold text-black">
                <i class="fas fa-edit text-orange-600 mr-2"></i>Sticker Number Change History
            </h3>
            <p class="text-sm text-bodydark mt-1">Track all modifications made to your sticker number.</p>
        </div>
        <div class="p-6">
            <div class="space-y-4">
                <?php foreach ($stickerHistory as $index => $change): ?>
                    <div class="border border-orange-200 rounded-lg p-4 <?= $index === 0 ? 'bg-orange-50' : 'bg-gray-50' ?>">
                        <div class="flex items-start justify-between mb-3">
                            <div class="flex items-center">
                                <div class="flex items-center justify-center w-10 h-10 
                                    <?= $index === 0 ? 'bg-orange-600' : 'bg-gray-500' ?> 
                                    text-white rounded-full mr-3">
                                    <i class="fas fa-edit"></i>
                                </div>
                                <div>
                                    <h4 class="font-semibold text-black">
                                        <?= $index === 0 ? 'Most Recent Change' : 'Previous Change' ?>
                                    </h4>
                                    <p class="text-sm text-bodydark">
                                        <?= date('M j, Y \\a\\t g:i A', strtotime($change['changed_at'])) ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Sticker Change Details -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-3">
                            <div class="bg-white p-3 rounded-lg border border-gray-200">
                                <p class="text-xs text-bodydark mb-1">Previous Sticker</p>
                                <p class="font-bold text-lg text-red-600"><?= esc($change['old_sticker_number']) ?></p>
                            </div>
                            <div class="flex items-center justify-center">
                                <i class="fas fa-arrow-right text-2xl text-gray-400"></i>
                            </div>
                            <div class="bg-white p-3 rounded-lg border border-gray-200">
                                <p class="text-xs text-bodydark mb-1">New Sticker</p>
                                <p class="font-bold text-lg text-green-600"><?= esc($change['new_sticker_number']) ?></p>
                            </div>
                        </div>
                        
                        <!-- Change Information -->
                        <div class="mt-3 pt-3 border-t border-gray-200">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                                <div class="flex items-center">
                                    <i class="fas fa-user-shield text-blue-600 mr-2"></i>
                                    <span class="text-bodydark mr-1">Changed by:</span>
                                    <span class="font-medium text-black">
                                        <?= esc($change['changed_by_name']) ?>
                                        <span class="text-xs text-bodydark">
                                            (<?= $change['changed_by_type'] === 'admin' ? 'Admin' : 'GSU Admin' ?>)
                                        </span>
                                    </span>
                                </div>
                                <?php if ($change['consent_granted_at']): ?>
                                    <div class="flex items-center">
                                        <i class="fas fa-check-circle text-green-600 mr-2"></i>
                                        <span class="text-bodydark mr-1">Consent granted:</span>
                                        <span class="font-medium text-black">
                                            <?= date('M j, Y', strtotime($change['consent_granted_at'])) ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php if ($change['change_reason']): ?>
                                <div class="mt-3 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                                    <p class="text-xs font-semibold text-blue-800 mb-1">
                                        <i class="fas fa-comment mr-1"></i>Reason for Change:
                                    </p>
                                    <p class="text-sm text-blue-700"><?= esc($change['change_reason']) ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Summary -->
            <div class="mt-6 pt-4 border-t border-stroke">
                <div class="bg-blue-50 p-4 rounded-lg border border-blue-200">
                    <div class="flex items-center">
                        <i class="fas fa-info-circle text-blue-600 text-xl mr-3"></i>
                        <div>
                            <p class="font-semibold text-blue-800">Total Changes: <?= count($stickerHistory) ?></p>
                            <p class="text-sm text-blue-700 mt-1">
                                Current sticker number: <strong><?= esc($application['sticker_number']) ?></strong>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Application Timeline -->
    <div class="mt-6 bg-white rounded-lg shadow-card border border-stroke">
        <div class="p-6 border-b border-stroke">
            <h3 class="text-title-sm font-semibold text-black">
                <i class="fas fa-clock text-primary mr-2"></i>Complete Application Timeline
            </h3>
            <p class="text-sm text-bodydark mt-1">Chronological view of all events and actions on your application.</p>
        </div>
        <div class="p-6">
            <?php if (!empty($timeline)): ?>
            <div class="relative">
                <!-- Timeline line -->
                <div class="absolute left-4 top-0 bottom-0 w-0.5 bg-stroke"></div>
                
                <!-- Timeline items from buildApplicationTimeline() -->
                <div class="space-y-6">
                    <?php foreach ($timeline as $event): ?>
                        <div class="relative flex items-start">
                            <div class="flex items-center justify-center w-8 h-8 bg-<?= $event['color'] ?>-600 text-white rounded-full relative z-10">
                                <i class="<?= $event['icon'] ?> text-sm"></i>
                            </div>
                            <div class="ml-4 flex-1">
                                <h4 class="font-semibold text-black"><?= esc($event['title']) ?></h4>
                                <p class="text-sm text-bodydark">
                                    <?= date('M j, Y \\a\\t g:i A', strtotime($event['timestamp'])) ?>
                                </p>
                                <p class="text-sm text-bodydark mt-1"><?= $event['description'] ?></p>
                                
                                <?php if (isset($event['extra'])): ?>
                                    <div class="mt-2 p-3 bg-gray-50 border border-gray-200 rounded-lg">
                                        <?php if (isset($event['extra']['old_sticker'])): ?>
                                            <div class="grid grid-cols-3 gap-2 items-center">
                                                <div class="text-center">
                                                    <p class="text-xs text-bodydark mb-1">Old</p>
                                                    <p class="font-bold text-red-600"><?= esc($event['extra']['old_sticker']) ?></p>
                                                </div>
                                                <div class="text-center">
                                                    <i class="fas fa-arrow-right text-gray-400"></i>
                                                </div>
                                                <div class="text-center">
                                                    <p class="text-xs text-bodydark mb-1">New</p>
                                                    <p class="font-bold text-green-600"><?= esc($event['extra']['new_sticker']) ?></p>
                                                </div>
                                            </div>
                                            <?php if (!empty($event['extra']['reason'])): ?>
                                                <div class="mt-2 pt-2 border-t border-gray-300">
                                                    <p class="text-xs text-bodydark"><strong>Reason:</strong> <?= esc($event['extra']['reason']) ?></p>
                                                </div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php else: ?>
                <div class="text-center py-8 text-bodydark">
                    <i class="fas fa-clock text-4xl mb-3 opacity-50"></i>
                    <p>No timeline events available yet.</p>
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
            Are you sure you want to cancel Application Number: <span id="modalApplicationNumber" class="font-bold"></span>?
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

<!-- Cancel Form (hidden) -->
<form id="cancelForm" method="POST" style="display: none;">
    <?= csrf_field() ?>
</form>

<!-- QR Code Modal -->
<div id="qrModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-xl max-w-md w-full p-6 relative">
            <button onclick="closeQRModal()" 
                    class="absolute top-4 right-4 text-gray-500 hover:text-gray-700 text-2xl">
                <i class="fas fa-times"></i>
            </button>
            
            <div class="text-center">
                <h3 class="text-xl font-bold text-gray-800 mb-4">Vehicle Pass QR Code</h3>
                <div id="qrCodeContainer" class="flex justify-center mb-4">
                    <!-- QR Code will be loaded here -->
                </div>
                <p class="text-sm text-gray-600 mb-4">
                    Present this QR code at the Production and Auxiliary Services to assign your Sticker Number.
                </p>
                <button onclick="closeQRModal()" 
                        class="w-full py-3 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function viewQRCode(applicationId) {
    const modal = document.getElementById('qrModal');
    const container = document.getElementById('qrCodeContainer');
    
    // Show modal with loading
    container.innerHTML = '<div class="text-center py-8"><i class="fas fa-spinner fa-spin text-2xl text-gray-400"></i><p class="text-gray-500 mt-2">Loading QR Code...</p></div>';
    modal.classList.remove('hidden');
    
    // Create img element and set source to QR endpoint - same as orders
    const qrImg = document.createElement('img');
    qrImg.className = 'mx-auto border border-gray-200 rounded-lg shadow-sm';
    qrImg.style.maxWidth = '300px';
    qrImg.style.height = 'auto';
    qrImg.alt = 'Vehicle Pass QR Code';
    
    qrImg.onload = function() {
        container.innerHTML = '';
        container.appendChild(qrImg);
    };
    
    qrImg.onerror = function() {
        console.error('Error loading QR code image');
        container.innerHTML = '<div class="text-center py-8"><i class="fas fa-exclamation-circle text-2xl text-red-400"></i><p class="text-red-500 mt-2">Failed to load QR code</p></div>';
    };
    
    // Set the source - this will trigger the load
    qrImg.src = `<?= base_url('student/vehicle-pass/qr/') ?>${applicationId}`;
}

function closeQRModal() {
    const modal = document.getElementById('qrModal');
    modal.classList.add('hidden');
}

// Close modal when clicking outside
document.getElementById('qrModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeQRModal();
    }
});

// Close modal with Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeQRModal();
    }
});
</script>

<!-- Image Modal - Scrollable and Responsive -->
<div id="imageModal" class="fixed inset-0 bg-black bg-opacity-75 z-50 flex items-center justify-center hidden overflow-y-auto">
    <div class="relative w-full max-w-6xl mx-auto p-4 my-8">
        <div class="bg-white rounded-lg shadow-2xl overflow-hidden">
            <!-- Modal Header -->
            <div class="bg-gradient-to-r from-blue-600 to-blue-800 text-white px-6 py-4 flex items-center justify-between">
                <div class="flex items-center">
                    <i class="fas fa-file-image text-2xl mr-3"></i>
                    <h3 id="modalImageTitle" class="font-bold text-lg">Document Viewer</h3>
                </div>
                <button onclick="closeImageModal()" 
                        class="text-white hover:text-gray-200 transition-colors duration-200">
                    <i class="fas fa-times text-2xl"></i>
                </button>
            </div>
            
            <!-- Modal Body - Scrollable -->
            <div class="bg-gray-50 p-6 max-h-[calc(100vh-200px)] overflow-y-auto">
                <div class="flex justify-center items-center">
                    <img id="modalImage" 
                         src="" 
                         alt="Document" 
                         class="w-full h-auto rounded-lg shadow-lg" 
                         style="max-width: 100%; object-fit: contain;">
                </div>
            </div>
            
            <!-- Modal Footer -->
            <div class="bg-gray-100 px-6 py-4 flex justify-between items-center border-t border-gray-300">
                <div class="text-sm text-gray-600">
                    <i class="fas fa-info-circle mr-2"></i>
                    <span>Click anywhere outside or press ESC to close</span>
                </div>
                <button onclick="closeImageModal()" 
                        class="px-6 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors duration-200">
                    <i class="fas fa-times mr-2"></i>Close
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Document Re-upload Modal -->
<div id="reuploadModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
            <div class="p-6 border-b border-stroke">
                <div class="flex items-center justify-between">
                    <h3 class="text-xl font-bold text-gray-800">
                        <i class="fas fa-upload text-orange-600 mr-2"></i>
                        <?= $application['status'] === 'rejected' ? 'Resubmit Documents' : 'Update Documents' ?>
                    </h3>
                    <button onclick="closeReuploadModal()" 
                            class="text-gray-500 hover:text-gray-700 text-2xl">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <p class="text-gray-600 mt-2">
                    Application #<?= esc($application['application_number']) ?> - 
                    <?php if ($application['status'] === 'rejected'): ?>
                        Upload new documents to resubmit your application with the same application number.
                    <?php else: ?>
                        Update any documents that need corrections based on the admin remarks.
                    <?php endif; ?>
                </p>
            </div>
            
            <form id="reuploadForm" action="<?= base_url('student/vehicle-pass/reupload/' . $application['id']) ?>" method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>
                
                <div class="p-6 space-y-6">
                    <!-- Admin Remarks Display -->
                    <?php if ($application['remarks']): ?>
                        <div class="p-4 bg-red-50 border border-red-200 rounded-lg">
                            <h4 class="font-semibold text-red-800 mb-2">
                                <i class="fas fa-comment mr-2"></i>Admin Remarks
                            </h4>
                            <p class="text-red-700 text-sm"><?= esc($application['remarks']) ?></p>
                        </div>
                    <?php endif; ?>
                    
                    <!-- File Upload Fields -->
                    <div class="grid md:grid-cols-1 gap-6">
                        <?php 
                        $documentFields = [
                            'or_document' => [
                                'name' => 'Official Receipt (OR)',
                                'icon' => 'fas fa-receipt',
                                'accept' => '.jpg,.jpeg,.png,.pdf',
                                'maxSize' => '5MB'
                            ],
                            'cr_document' => [
                                'name' => 'Certificate of Registration (CR)', 
                                'icon' => 'fas fa-file-contract',
                                'accept' => '.jpg,.jpeg,.png,.pdf',
                                'maxSize' => '5MB'
                            ],
                            'id_document' => [
                            'name' => 'Driver\'s License',
                            'icon' => 'fas fa-id-card',
                            'accept' => '.jpg,.jpeg,.png,.pdf', 
                            'maxSize' => '5MB'
                            ],
                            'student_id_scan' => [
                            'name' => 'Valid ID',
                            'icon' => 'fas fa-id-card',
                            'accept' => '.jpg,.jpeg,.png',
                            'maxSize' => '3MB'
                            ]
                        ];
                        
                        foreach ($documentFields as $fieldKey => $field):
                        ?>
                            <div class="border border-gray-200 rounded-lg p-4">
                                <label class="block text-sm font-medium text-gray-700 mb-3">
                                    <i class="<?= $field['icon'] ?> mr-2"></i><?= $field['name'] ?>
                                </label>
                                
                                <div class="grid md:grid-cols-2 gap-4">
                                    <!-- Current Document Display -->
                                    <div>
                                        <h5 class="text-xs font-medium text-gray-600 mb-2 uppercase tracking-wide">Current Document</h5>
                                        <?php if ($application[$fieldKey]): ?>
                                            <div class="flex items-center justify-between p-3 bg-green-50 border border-green-200 rounded-lg">
                                                <div class="flex items-center flex-1">
                                                    <i class="<?= $field['icon'] ?> text-green-600 mr-2"></i>
                                                    <div class="flex-1 min-w-0">
                                                        <p class="text-sm font-medium text-green-800 truncate"><?= esc(basename($application[$fieldKey])) ?></p>
                                                        <p class="text-xs text-green-600">Currently uploaded</p>
                                                    </div>
                                                </div>
                                                <div class="flex items-center space-x-1">
                                                    <?php if (in_array(strtolower(pathinfo($application[$fieldKey], PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png'])): ?>
                                                        <button type="button" onclick="viewImage(this.dataset.documentUrl, this.dataset.documentTitle)"
                                                                data-document-url="<?= esc(base_url('student/vehicle-pass/view-document/' . $application['id'] . '/' . $fieldKey), 'attr') ?>"
                                                                data-document-title="<?= esc($field['name'], 'attr') ?>"
                                                                class="p-1.5 bg-green-600 text-white rounded hover:bg-green-700 transition-colors text-xs">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                    <a href="<?= base_url('student/vehicle-pass/download/' . $application['id'] . '/' . $fieldKey) ?>"
                                                       class="p-1.5 bg-blue-600 text-white rounded hover:bg-blue-700 transition-colors text-xs">
                                                        <i class="fas fa-download"></i>
                                                    </a>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <div class="p-3 bg-gray-100 border border-gray-200 rounded-lg text-center">
                                                <i class="fas fa-times-circle text-gray-400 text-lg mb-1 block"></i>
                                                <p class="text-xs text-gray-500">No document uploaded</p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- New Document Upload -->
                                    <div>
                                        <h5 class="text-xs font-medium text-gray-600 mb-2 uppercase tracking-wide">Upload New Document</h5>
                                        <div class="border-2 border-dashed border-gray-300 rounded-lg p-4 text-center hover:border-primary transition-colors">
                                            <input type="file" name="<?= $fieldKey ?>" id="<?= $fieldKey ?>" 
                                                   class="hidden" accept="<?= $field['accept'] ?>" 
                                                   onchange="handleFileSelect(this, '<?= $fieldKey ?>_preview')">
                                            <label for="<?= $fieldKey ?>" class="cursor-pointer">
                                                <i class="fas fa-cloud-upload-alt text-2xl text-gray-400 mb-2 block"></i>
                                                <p class="text-sm text-gray-600 mb-1">Click to upload new <?= strtolower(explode('(', $field['name'])[0]) ?></p>
                                                <p class="text-xs text-gray-500"><?= str_replace('.', '', str_replace(',', ', ', $field['accept'])) ?> (max <?= $field['maxSize'] ?>)</p>
                                            </label>
                                            <div id="<?= $fieldKey ?>_preview" class="mt-2 hidden">
                                                <p class="text-sm text-green-600"></p>
                                            </div>
                                        </div>
                                        <p class="text-xs text-gray-500 mt-1 text-center">
                                            <?php if ($application[$fieldKey]): ?>
                                                Leave empty to keep current document
                                            <?php else: ?>
                                                Optional - upload if you have this document
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Important Notice -->
                    <div class="p-4 bg-blue-50 border border-blue-200 rounded-lg">
                        <div class="flex items-start">
                            <i class="fas fa-info-circle text-blue-600 mr-2 mt-0.5"></i>
                            <div class="text-sm text-blue-800">
                                <p class="font-semibold mb-1">Important Notes:</p>
                                <ul class="list-disc list-inside space-y-1 text-blue-700">
                                    <li>Only upload documents that need to be updated or corrected</li>
                                    <li>Documents not uploaded will remain unchanged</li>
                                    <?php if ($application['status'] === 'rejected'): ?>
                                        <li>Your application will be resubmitted with the same application number</li>
                                        <li>Status will change from "Rejected" to "Pending" after submission</li>
                                    <?php else: ?>
                                        <li>Your application will remain under review after document update</li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="p-6 border-t border-stroke bg-gray-50 flex justify-end space-x-3">
                    <button type="button" onclick="closeReuploadModal()" 
                            class="px-6 py-3 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition-colors">
                        Cancel
                    </button>
                    <button type="button" onclick="submitReupload()" id="submitReuploadBtn"
                            class="px-6 py-3 bg-orange-600 text-white rounded-lg hover:bg-orange-700 transition-colors">
                        <span class="submit-text">
                            <i class="fas fa-upload mr-2"></i>
                            <?= $application['status'] === 'rejected' ? 'Resubmit Application' : 'Update Documents' ?>
                        </span>
                        <span class="loading-text hidden">
                            <i class="fas fa-spinner fa-spin mr-2"></i>
                            Uploading...
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
// Edit Consent Functions
function approveEditConsent(applicationId) {
    if (!confirm('Are you sure you want to approve the sticker edit request? The admin/GSU will be able to modify your sticker number.')) {
        return;
    }
    
    const baseUrl = '<?= base_url() ?>';
    
    fetch(`${baseUrl}/student/vehicle-pass/approve-edit-consent/${applicationId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast(data.message, 'success');
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            showToast(data.message || 'Failed to approve consent', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Network error occurred', 'error');
    });
}

function denyEditConsent(applicationId) {
    if (!confirm('Are you sure you want to deny the sticker edit request? The admin/GSU will not be able to modify your sticker number.')) {
        return;
    }
    
    const baseUrl = '<?= base_url() ?>';
    
    fetch(`${baseUrl}/student/vehicle-pass/deny-edit-consent/${applicationId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast(data.message, 'success');
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            showToast(data.message || 'Failed to deny consent', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Network error occurred', 'error');
    });
}

// Toast notification function
function showToast(message, type = 'info', duration = 5000) {
    const toastContainer = document.getElementById('toastContainer');
    const toastId = 'toast_' + Date.now();
    
    const toastColors = {
        'success': 'bg-green-500',
        'error': 'bg-red-500',
        'warning': 'bg-yellow-500',
        'info': 'bg-blue-500'
    };
    
    const toastIcons = {
        'success': 'fas fa-check-circle',
        'error': 'fas fa-exclamation-circle',
        'warning': 'fas fa-exclamation-triangle',
        'info': 'fas fa-info-circle'
    };
    
    const toast = document.createElement('div');
    toast.id = toastId;
    toast.className = `${toastColors[type]} text-white px-6 py-4 rounded-lg shadow-lg transform transition-all duration-300 translate-x-full opacity-0 max-w-md`;
    toast.innerHTML = `
        <div class="flex items-center">
            <i class="${toastIcons[type]} mr-3"></i>
            <span>${message}</span>
            <button onclick="removeToast('${toastId}')" class="ml-4 text-white hover:text-gray-200">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    
    toastContainer.appendChild(toast);
    
    // Animate in
    setTimeout(() => {
        toast.classList.remove('translate-x-full', 'opacity-0');
    }, 100);
    
    // Auto remove
    setTimeout(() => {
        removeToast(toastId);
    }, duration);
}

function removeToast(toastId) {
    const toast = document.getElementById(toastId);
    if (toast) {
        toast.classList.add('translate-x-full', 'opacity-0');
        setTimeout(() => {
            toast.remove();
        }, 300);
    }
}

function viewImage(imageUrl, title) {
    const modal = document.getElementById('imageModal');
    const modalImage = document.getElementById('modalImage');
    const modalTitle = document.getElementById('modalImageTitle');
    
    modalImage.src = imageUrl;
    modalTitle.textContent = title;
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeImageModal() {
    const modal = document.getElementById('imageModal');
    modal.classList.add('hidden');
    document.body.style.overflow = 'auto';
}

// Document Re-upload Modal Functions
function showReuploadModal() {
    const modal = document.getElementById('reuploadModal');
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeReuploadModal() {
    const modal = document.getElementById('reuploadModal');
    modal.classList.add('hidden');
    document.body.style.overflow = 'auto';
    
    // Clear all file inputs
    const fileInputs = modal.querySelectorAll('input[type="file"]');
    fileInputs.forEach(input => {
        input.value = '';
        const preview = document.getElementById(input.getAttribute('onchange').match(/'([^']+)'/)[1]);
        if (preview) {
            preview.classList.add('hidden');
            preview.querySelector('p').textContent = '';
        }
    });
}

// Handle file selection and preview
function handleFileSelect(input, previewId) {
    const file = input.files[0];
    const preview = document.getElementById(previewId);
    const previewText = preview.querySelector('p');
    
    if (file) {
        // Validate file size
        const maxSize = input.name === 'student_id_scan' ? 3 : 5; // 3MB for student ID, 5MB for others
        const fileSizeMB = file.size / (1024 * 1024);
        
        if (fileSizeMB > maxSize) {
            alert(`File size too large. Maximum ${maxSize}MB allowed.`);
            input.value = '';
            preview.classList.add('hidden');
            return;
        }
        
        // Validate file type
        const allowedTypes = input.accept.split(',').map(type => type.trim().substring(1));
        const fileExtension = file.name.split('.').pop().toLowerCase();
        
        if (!allowedTypes.includes(fileExtension)) {
            alert(`Invalid file type. Allowed types: ${allowedTypes.join(', ')}`);
            input.value = '';
            preview.classList.add('hidden');
            return;
        }
        
        // Show preview
        previewText.textContent = `✓ ${file.name} (${fileSizeMB.toFixed(2)}MB)`;
        preview.classList.remove('hidden');
    } else {
        preview.classList.add('hidden');
        previewText.textContent = '';
    }
}

// Handle reupload form submission
function submitReupload() {
    const form = document.getElementById('reuploadForm');
    const formData = new FormData(form);
    const submitBtn = document.getElementById('submitReuploadBtn');
    const submitText = submitBtn.querySelector('.submit-text');
    const loadingText = submitBtn.querySelector('.loading-text');
    
    // Check if at least one file is selected
    let hasFiles = false;
    let fileCount = 0;
    const fileInputs = form.querySelectorAll('input[type="file"]');
    fileInputs.forEach(input => {
        if (input.files.length > 0) {
            hasFiles = true;
            fileCount++;
        }
    });
    
    // If no files selected, close modal and show toast
    if (!hasFiles) {
        closeReuploadModal();
        showToast('No documents were selected for upload. No changes made.', 'info');
        return;
    }
    
    // Show confirmation message
    const confirmMessage = `You are about to update ${fileCount} document(s). Documents not selected will remain unchanged. Continue?`;
    if (!confirm(confirmMessage)) {
        return;
    }
    
    // Show loading state
    submitBtn.disabled = true;
    submitText.classList.add('hidden');
    loadingText.classList.remove('hidden');
    
    // Submit via AJAX
    fetch(`<?= base_url('student/vehicle-pass/reupload/' . $application['id']) ?>`, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Check if this was a "no changes" case
            if (data.no_changes) {
                closeReuploadModal();
                showToast(data.message, 'info');
                return;
            }
            
            // Regular success case
            let message = data.message;
            if (data.uploaded_files && data.uploaded_files.length > 0) {
                message += `\n\nUpdated documents: ${data.uploaded_files.map(f => f.replace('_', ' ')).join(', ')}`;
            }
            alert(message);
            closeReuploadModal();
            
            // Refresh the page to show updated information
            if (data.status_changed) {
                alert('Your application status has been changed to "Pending" for re-review.');
            }
            window.location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while uploading. Please try again.');
    })
    .finally(() => {
        // Reset button state
        submitBtn.disabled = false;
        submitText.classList.remove('hidden');
        loadingText.classList.add('hidden');
    });
}

// Close modal on Escape key and click outside
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeImageModal();
        closeReuploadModal();
        closeProofUploadModal();
    }
});

// Close modal on click outside
document.getElementById('imageModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeImageModal();
    }
});

document.getElementById('reuploadModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeReuploadModal();
    }
});

const proofUploadModal = document.getElementById('proofUploadModal');
if (proofUploadModal) {
    proofUploadModal.addEventListener('click', function(e) {
        if (e.target === this) {
            closeProofUploadModal();
        }
    });
}

// Sticker Proof Upload Modal Functions
function showProofUploadModal() {
    const modal = document.getElementById('proofUploadModal');
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeProofUploadModal() {
    const modal = document.getElementById('proofUploadModal');
    modal.classList.add('hidden');
    document.body.style.overflow = 'auto';
    
    // Clear file input and preview
    const fileInput = document.getElementById('sticker_proof_modal');
    if (fileInput) {
        fileInput.value = '';
    }
    const preview = document.getElementById('proofPreviewModal');
    if (preview) {
        preview.classList.add('hidden');
        preview.querySelector('img').src = '';
    }
}

function handleProofFileSelect(input) {
    const file = input.files[0];
    const preview = document.getElementById('proofPreviewModal');
    
    if (file) {
        // Validate file size (5MB)
        const fileSizeMB = file.size / (1024 * 1024);
        if (fileSizeMB > 5) {
            showToast('error', 'File size exceeds 5MB limit');
            input.value = '';
            preview.classList.add('hidden');
            return;
        }
        
        // Validate file type
        const allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
        const fileExtension = file.name.split('.').pop().toLowerCase();
        
        if (!allowedTypes.includes(fileExtension)) {
            showToast('error', 'Invalid file type. Please upload JPG, PNG, or GIF');
            input.value = '';
            preview.classList.add('hidden');
            return;
        }
        
        // Show preview
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.querySelector('img').src = e.target.result;
            preview.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    } else {
        preview.classList.add('hidden');
    }
}

async function submitProofUpload() {
    const fileInput = document.getElementById('sticker_proof_modal');
    const file = fileInput.files[0];
    
    if (!file) {
        showToast('error', 'Please select a photo to upload');
        return;
    }
    
    const uploadBtn = document.getElementById('uploadProofBtnModal');
    const originalText = uploadBtn.innerHTML;
    uploadBtn.disabled = true;
    uploadBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Uploading...';
    
    try {
        const formData = new FormData();
        formData.append('sticker_proof', file);
        
        const response = await fetch('<?= base_url('student/vehicle-pass/upload-proof/' . $application['id']) ?>', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        
        const result = await response.json();
        
        if (result.success) {
            showToast('success', result.message || 'Proof uploaded successfully!');
            closeProofUploadModal();
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            showToast('error', result.message || 'Upload failed');
            uploadBtn.disabled = false;
            uploadBtn.innerHTML = originalText;
        }
    } catch (error) {
        console.error('Upload error:', error);
        showToast('error', 'An error occurred during upload');
        uploadBtn.disabled = false;
        uploadBtn.innerHTML = originalText;
    }
}

// Consent approval/denial functions
function approveEditConsent(applicationId) {
    console.log('[APPROVE-CONSENT] Starting approval for application ID:', applicationId);
    
    if (!confirm('Are you sure you want to approve this edit request? The admin will be able to modify your sticker number.')) {
        console.log('[APPROVE-CONSENT] User cancelled confirmation dialog');
        return;
    }
    
    const url = `<?= base_url('student/vehicle-pass/approve-consent/') ?>${applicationId}`;
    console.log('[APPROVE-CONSENT] Fetching URL:', url);
    
    fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({})
    })
    .then(response => {
        console.log('[APPROVE-CONSENT] Response status:', response.status);
        console.log('[APPROVE-CONSENT] Response headers:', response.headers);
        return response.text().then(text => {
            console.log('[APPROVE-CONSENT] Raw response text:', text);
            try {
                return JSON.parse(text);
            } catch (e) {
                console.error('[APPROVE-CONSENT] Failed to parse JSON:', e);
                throw new Error('Invalid JSON response: ' + text.substring(0, 100));
            }
        });
    })
    .then(data => {
        console.log('[APPROVE-CONSENT] Parsed data:', data);
        if (data.success) {
            showToast(data.message || 'Edit consent approved successfully!', 'success');
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            console.error('[APPROVE-CONSENT] Request failed:', data.error);
            showToast(data.error || 'Failed to approve edit consent', 'error');
        }
    })
    .catch(error => {
        console.error('[APPROVE-CONSENT] Exception:', error);
        showToast('Network error. Please try again. Check console for details.', 'error');
    });
}

function denyEditConsent(applicationId) {
    console.log('[DENY-CONSENT] Starting denial for application ID:', applicationId);
    
    if (!confirm('Are you sure you want to deny this edit request? The admin will NOT be able to modify your sticker number.')) {
        console.log('[DENY-CONSENT] User cancelled confirmation dialog');
        return;
    }
    
    const url = `<?= base_url('student/vehicle-pass/deny-consent/') ?>${applicationId}`;
    console.log('[DENY-CONSENT] Fetching URL:', url);
    
    fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({})
    })
    .then(response => {
        console.log('[DENY-CONSENT] Response status:', response.status);
        console.log('[DENY-CONSENT] Response headers:', response.headers);
        return response.text().then(text => {
            console.log('[DENY-CONSENT] Raw response text:', text);
            try {
                return JSON.parse(text);
            } catch (e) {
                console.error('[DENY-CONSENT] Failed to parse JSON:', e);
                throw new Error('Invalid JSON response: ' + text.substring(0, 100));
            }
        });
    })
    .then(data => {
        console.log('[DENY-CONSENT] Parsed data:', data);
        if (data.success) {
            showToast(data.message || 'Edit consent denied successfully!', 'success');
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            console.error('[DENY-CONSENT] Request failed:', data.error);
            showToast(data.error || 'Failed to deny edit consent', 'error');
        }
    })
    .catch(error => {
        console.error('[DENY-CONSENT] Exception:', error);
        showToast('Network error. Please try again. Check console for details.', 'error');
    });
}

// Page load verification
console.log('=== CONSENT FUNCTIONS DEBUG ===');
console.log('[PAGE-LOAD] approveEditConsent function exists:', typeof approveEditConsent === 'function');
console.log('[PAGE-LOAD] denyEditConsent function exists:', typeof denyEditConsent === 'function');
console.log('[PAGE-LOAD] Application ID on page:', <?= $application['id'] ?>);
console.log('[PAGE-LOAD] Edit consent status:', '<?= $application['edit_consent_status'] ?? 'N/A' ?>');
console.log('[PAGE-LOAD] Edit consent requested:', <?= $application['edit_consent_requested'] ? 'true' : 'false' ?>);
console.log('[PAGE-LOAD] Looking for consent buttons...');
const approveBtn = document.querySelector('button[onclick*="approveEditConsent"]');
const denyBtn = document.querySelector('button[onclick*="denyEditConsent"]');
console.log('[PAGE-LOAD] Approve button found:', approveBtn !== null);
console.log('[PAGE-LOAD] Deny button found:', denyBtn !== null);
if (approveBtn) {
    console.log('[PAGE-LOAD] Approve button onclick:', approveBtn.getAttribute('onclick'));
}
if (denyBtn) {
    console.log('[PAGE-LOAD] Deny button onclick:', denyBtn.getAttribute('onclick'));
}
console.log('=== END DEBUG ===');

// Cancel Application Modal Functions
let currentApplicationId = null;

function showCancelModal(applicationId, applicationNumber) {
    console.log('[CANCEL-MODAL] Opening cancel modal for application ID:', applicationId);
    currentApplicationId = applicationId;
    document.getElementById('modalApplicationNumber').textContent = applicationNumber;
    const modal = document.getElementById('cancelModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    
    // Prevent body scrolling
    document.body.style.overflow = 'hidden';
}

function hideCancelModal() {
    console.log('[CANCEL-MODAL] Closing cancel modal');
    const modal = document.getElementById('cancelModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    currentApplicationId = null;
    
    // Restore body scrolling
    document.body.style.overflow = 'auto';
}

function confirmCancel() {
    if (!currentApplicationId) {
        console.error('[CANCEL-MODAL] No application ID set');
        return;
    }
    
    console.log('[CANCEL-MODAL] Attempting to cancel application ID:', currentApplicationId);
    const form = document.getElementById('cancelForm');
    const actionUrl = `<?= base_url('student/vehicle-pass/cancel-application') ?>/${currentApplicationId}`;
    console.log('[CANCEL-MODAL] Form action URL:', actionUrl);
    
    form.action = actionUrl;
    form.submit();
}

// Close cancel modal on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        hideCancelModal();
    }
});

// Close cancel modal on click outside
const cancelModalElement = document.getElementById('cancelModal');
if (cancelModalElement) {
    cancelModalElement.addEventListener('click', function(e) {
        if (e.target === this) {
            hideCancelModal();
        }
    });
}

console.log('[PAGE-LOAD] Cancel modal functions initialized');
</script>
<?= $this->endSection() ?>
