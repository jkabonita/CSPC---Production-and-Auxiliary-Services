<?= $this->extend('layouts/gsu_admin/main_layout') ?>

<?= $this->section('page_title') ?>Vehicle Pass Application Details<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <!-- Back Navigation -->
    <div class="flex items-center space-x-4">
        <a href="<?= base_url('gsu/vehicle-pass') ?>" 
           class="inline-flex items-center px-4 py-2 text-sm font-medium text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 hover:text-slate-900 transition-colors duration-200">
            <i class="fas fa-arrow-left mr-2"></i>
            Back to Applications
        </a>
        
        <div class="text-sm text-slate-500">
            <span>Application</span>
            <span class="mx-2">/</span>
            <span class="font-medium text-slate-900"><?= esc($application['application_number']) ?></span>
        </div>
    </div>

    <!-- Application Header -->
    <div class="bg-white rounded-lg shadow-sm border border-slate-200 p-4">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
            <div class="flex-1">
                <div class="flex items-center space-x-3 mb-3">
                    <div class="h-10 w-10 rounded-lg bg-gradient-to-br from-blue-500 to-blue-600 flex items-center justify-center">
                        <i class="fas fa-car text-white text-lg"></i>
                    </div>
                    <div>
                        <h1 class="text-xl font-bold text-slate-900">Vehicle Pass Application</h1>
                        <p class="text-sm text-slate-600">Application #<?= esc($application['application_number']) ?></p>
                    </div>
                </div>
                
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-800">
                        <?= esc($application['application_number']) ?>
                    </span>
                    
                    <!-- Vehicle pass number removed as per requirements -->
                    
                    <?php if ($application['sticker_number']): ?>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                            <i class="fas fa-sticker mr-1.5 text-xs"></i>
                            Sticker: <?= esc($application['sticker_number']) ?>
                        </span>
                    <?php endif; ?>

            <!-- Awaiting Sticker Proof Upload Section (for stages where student needs to upload proof) -->
            <?php if ($application['status'] === 'approved' && in_array($application['approval_stage'], ['partially_approved', 'sticker_assigned', 'payment_completed']) && empty($application['sticker_placement_proof'])): ?>
            <div class="bg-gradient-to-r from-yellow-50 to-amber-50 rounded-xl shadow-sm border-2 border-yellow-300">
                <div class="px-6 py-4 border-b border-yellow-200 bg-gradient-to-r from-yellow-100 to-amber-100">
                    <h2 class="text-lg font-semibold text-yellow-900 flex items-center">
                        <i class="fas fa-hourglass-half mr-2"></i>
                        Awaiting Sticker Proof Upload
                    </h2>
                    <p class="text-sm text-yellow-700 mt-1">Application partially approved - waiting for member to upload sticker placement proof</p>
                </div>
                <div class="p-4">
                    <div class="bg-white rounded-lg p-5 border-2 border-yellow-200 space-y-4">
                        <div class="flex items-start space-x-3">
                            <div class="flex-shrink-0">
                                <div class="h-10 w-10 rounded-full bg-yellow-100 flex items-center justify-center">
                                    <i class="fas fa-info-circle text-yellow-600 text-lg"></i>
                                </div>
                            </div>
                            <div class="flex-1">
                                <h3 class="text-base font-semibold text-gray-900 mb-2">Application Partially Approved - Next Step Required</h3>
                                <p class="text-sm text-gray-700 mb-3">This application has been approved and a sticker has been assigned. The member needs to:</p>
                                <ol class="list-decimal list-inside space-y-2 text-sm text-gray-700 ml-2">
                                    <li>Pick up the assigned sticker <strong class="text-yellow-700">(<?= esc($application['sticker_number'] ?? 'Not assigned') ?>)</strong></li>
                                    <li>Place the sticker on their vehicle</li>
                                    <li>Take a clear photo showing the sticker properly placed on the vehicle</li>
                                    <li>Upload the photo as proof of sticker placement</li>
                                </ol>
                            </div>
                        </div>
                        
                        <div class="pt-4 border-t border-yellow-200">
                            <div class="flex items-center space-x-2 text-yellow-800">
                                <i class="fas fa-clock"></i>
                                <span class="text-sm font-medium">Waiting for member to upload sticker placement proof...</span>
                            </div>
                        </div>
                        
                        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                            <div class="flex items-start space-x-2">
                                <i class="fas fa-lightbulb text-blue-600 mt-0.5"></i>
                                <div class="text-sm text-blue-800">
                                    <strong>Note:</strong> Once the member uploads the proof photo, it will appear here for your verification. You can then approve it to mark the application as fully approved, or reject it to request document resubmission.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
                    
                    <?php if (!empty($application['edit_consent_status'])): ?>
                        <?php
                        $consentBadgeMap = [
                            'pending' => 'bg-amber-100 text-amber-800',
                            'granted' => 'bg-green-100 text-green-800',
                            'denied' => 'bg-red-100 text-red-800'
                        ];
                        $consentIconMap = [
                            'pending' => 'clock',
                            'granted' => 'check',
                            'denied' => 'times'
                        ];
                        $consentClass = $consentBadgeMap[$application['edit_consent_status']] ?? 'bg-slate-100 text-slate-800';
                        $consentIcon = $consentIconMap[$application['edit_consent_status']] ?? 'question';
                        ?>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $consentClass ?>">
                            <i class="fas fa-<?= $consentIcon ?> mr-1.5 text-xs"></i>
                            Edit Consent: <?= ucfirst($application['edit_consent_status']) ?>
                        </span>
                    <?php endif; ?>
                    
                    <?php
                    // For approved status, show ONLY approval stage (no generic "Approved")
                    if ($application['status'] === 'approved') {
                        $approvalStageClasses = [
                            'pending' => 'bg-gray-100 text-gray-800',
                            'gsu_approved' => 'bg-blue-500 text-white',
                            'partially_approved' => 'bg-yellow-500 text-white',
                            'sticker_assigned' => 'bg-orange-500 text-white',
                            'payment_completed' => 'bg-purple-500 text-white',
                            'fully_approved' => 'bg-green-600 text-white'
                        ];
                        
                        $approvalStageIcons = [
                            'pending' => 'clock',
                            'gsu_approved' => 'check',
                            'partially_approved' => 'hourglass-half',
                            'sticker_assigned' => 'tag',
                            'payment_completed' => 'receipt',
                            'fully_approved' => 'check-double'
                        ];
                        
                        $approvalStage = $application['approval_stage'] ?? 'pending';
                        $approvalStageClass = $approvalStageClasses[$approvalStage] ?? 'bg-slate-100 text-slate-800';
                        $approvalStageIcon = $approvalStageIcons[$approvalStage] ?? 'question';
                        $approvalStageText = match($approvalStage) {
                            'gsu_approved' => 'GSU Approved',
                            'partially_approved' => 'Partially Approved',
                            'sticker_assigned' => 'Sticker Assigned',
                            'payment_completed' => 'Payment Completed',
                            'fully_approved' => 'Fully Approved',
                            default => 'Approved (Pending Submission of Proof)'
                        };
                    } else {
                        // For other statuses, show regular status badge
                        $statusClasses = [
                            'pending' => 'bg-amber-100 text-amber-800',
                            'under_review' => 'bg-blue-100 text-blue-800',
                            'rejected' => 'bg-red-100 text-red-800',
                            'cancelled' => 'bg-gray-100 text-gray-800',
                            'expired' => 'bg-slate-100 text-slate-800'
                        ];
                        
                        $statusIcons = [
                            'pending' => 'clock',
                            'under_review' => 'search',
                            'rejected' => 'times-circle',
                            'cancelled' => 'ban',
                            'expired' => 'calendar-times'
                        ];
                        
                        $statusClass = $statusClasses[$application['status']] ?? 'bg-slate-100 text-slate-800';
                        $statusIcon = $statusIcons[$application['status']] ?? 'question-circle';
                    }
                    
                    // Price badge styling
                    $priceClass = 'bg-purple-100 text-purple-800';
                    ?>
                    
                    <?php if ($application['status'] === 'approved'): ?>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $approvalStageClass ?>">
                        <i class="fas fa-<?= $approvalStageIcon ?> mr-1.5 text-xs"></i>
                        <?= $approvalStageText ?>
                    </span>
                    <?php else: ?>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $statusClass ?>">
                        <i class="fas fa-<?= $statusIcon ?> mr-1.5 text-xs"></i>
                        <?= ucfirst(str_replace('_', ' ', $application['status'])) ?>
                    </span>
                    <?php endif; ?>
                    
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $priceClass ?>">
                        <i class="fas fa-peso-sign mr-1.5 text-xs"></i>
                        ₱<?= number_format($application['price'] ?? 0, 2) ?>
                    </span>
                    
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-indigo-100 text-indigo-800">
                        <i class="fas fa-user-tag mr-1.5 text-xs"></i>
                        <?= ucfirst($application['applicant_type'] ?? 'N/A') ?>
                    </span>
                </div>
            </div>
            
            <div class="mt-4 lg:mt-0 lg:ml-6">
                <div class="text-right">
                    <p class="text-sm text-slate-500">Applied on</p>
                    <p class="text-lg font-semibold text-slate-900">
                        <?= date('F j, Y', strtotime($application['created_at'])) ?>
                    </p>
                    <p class="text-sm text-slate-500">
                        <?= date('g:i A', strtotime($application['created_at'])) ?>
                    </p>
                </div>
            </div>

            <!-- Submission History -->            
            <?php if (!empty($submissionHistory)): ?>
            <div class="bg-white rounded-lg shadow-sm border border-slate-200">
                <div class="px-4 py-3 border-b border-slate-200 bg-gradient-to-r from-amber-50 to-orange-50">
                    <h2 class="text-base font-semibold text-slate-900 flex items-center">
                        <i class="fas fa-history mr-2 text-purple-600"></i>
                        Submission History
                    </h2>
                    <p class="text-sm text-slate-600 mt-1">Document resubmission attempts for this application</p>
                </div>
                <div class="p-4">
                    <div class="space-y-4">
                        <?php foreach ($submissionHistory as $index => $submission): ?>
                        <div class="border border-slate-200 rounded-lg p-4 <?= $submission['status'] === 'resubmission_required' ? 'bg-amber-50 border-amber-200' : 'bg-slate-50' ?>">
                            <div class="flex items-center justify-between mb-3">
                                <div class="flex items-center space-x-3">
                                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full <?= $submission['status'] === 'resubmission_required' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-800' ?> text-sm font-semibold">
                                        <?= $submission['submission_number'] ?>
                                    </span>
                                    <div>
                                        <h4 class="text-sm font-semibold text-slate-900">Submission #<?= $submission['submission_number'] ?></h4>
                                        <p class="text-xs text-slate-500">
                                            <?= date('M j, Y \\a\\t g:i A', strtotime($submission['created_at'])) ?>
                                        </p>
                                    </div>
                                </div>
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium 
                                    <?= $submission['status'] === 'resubmission_required' ? 'bg-amber-100 text-amber-800' :
                                        ($submission['status'] === 'approved' ? 'bg-green-100 text-green-800' :
                                        ($submission['status'] === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800')) ?>">
                                    <?= ucfirst(str_replace('_', ' ', $submission['status'])) ?>
                                </span>
                            </div>
                            
                            <?php if ($submission['remarks']): ?>
                            <div class="bg-white border border-slate-200 rounded-lg p-3 mb-3">
                                <p class="text-sm text-slate-600"><?= nl2br(esc($submission['remarks'])) ?></p>
                            </div>
                            <?php endif; ?>
                            
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                                <?php 
                                $docs = [
                                    'or_document' => 'OR Doc',
                                    'cr_document' => 'CR Doc', 
                                    'id_document' => 'Driver\'s License',
                                    'student_id_scan' => 'Valid ID'
                                ];
                                foreach ($docs as $docField => $docName): 
                                ?>
                                <div class="flex items-center space-x-1 <?= $submission[$docField] ? 'text-green-600' : 'text-slate-400' ?>">
                                    <i class="fas fa-<?= $submission[$docField] ? 'check-circle' : 'times-circle' ?>"></i>
                                    <span><?= $docName ?></span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <?php if ($submission['reviewed_by'] && $submission['reviewed_at']): ?>
                            <div class="mt-3 pt-3 border-t border-slate-200">
                                <p class="text-xs text-slate-500">
                                    Reviewed by <?= esc($submission['reviewed_by_name'] ?? 'Admin') ?> on 
                                    <?= date('M j, Y \\a\\t g:i A', strtotime($submission['reviewed_at'])) ?>
                                </p>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <!-- Left Column - Application Details -->
        <div class="lg:col-span-2 space-y-4">
            <!-- SECTION 1: MEMBER PROFILE -->
            <div class="bg-white rounded-lg shadow-sm border-l-4 border-blue-500">
                <div class="px-4 py-3 border-b border-slate-200 bg-gradient-to-r from-blue-50 to-indigo-50">
                    <h2 class="text-base font-semibold text-slate-900 flex items-center">
                        <i class="fas fa-user-circle mr-2 text-blue-600"></i>
                        Member Profile
                    </h2>
                    <p class="text-xs text-slate-600 mt-1">Account and affiliation information</p>
                </div>
                <div class="p-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-3">
                            <div>
                                <label class="text-sm font-medium text-slate-500">Applicant Type</label>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                    <?= ucfirst($application['applicant_type'] ?? 'student') ?>
                                </span>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-slate-500">Email Address</label>
                                <p class="text-base text-slate-700 font-medium"><?= esc($application['email']) ?></p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-slate-500">Phone Number</label>
                                <p class="text-base text-slate-700 font-medium"><?= $application['phone'] ? esc($application['phone']) : '<em class="text-slate-400">Not provided</em>' ?></p>
                            </div>
                        </div>
                        <div class="space-y-3">
                            <?php if ($application['student_id_number']): ?>
                            <div>
                                <label class="text-sm font-medium text-slate-500">Student ID Number</label>
                                <p class="text-lg font-semibold text-slate-900"><?= esc($application['student_id_number']) ?></p>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($application['college'])): ?>
                            <div>
                                <label class="text-sm font-medium text-slate-500">College/Department</label>
                                <p class="text-base text-slate-700 font-medium"><?= esc($application['college']) ?></p>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($application['program'])): ?>
                            <div>
                                <label class="text-sm font-medium text-slate-500">Program</label>
                                <p class="text-base text-slate-700 font-medium"><?= esc($application['program']) ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION 2: APPLICATION INFORMATION (OCR-Scanned from ID) -->
            <div class="bg-white rounded-lg shadow-sm border-l-4 border-green-500">
                <div class="px-4 py-3 border-b border-slate-200 bg-gradient-to-r from-green-50 to-emerald-50">
                    <h2 class="text-base font-semibold text-slate-900 flex items-center">
                        <i class="fas fa-id-card mr-2 text-green-600"></i>
                        Application Information
                    </h2>
                    <p class="text-xs text-slate-600 mt-1">OCR-scanned data from submitted driver's license</p>
                </div>
                <div class="p-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-4">
                            <div>
                                <label class="text-sm font-medium text-slate-500"><i class="fas fa-user mr-1.5 text-xs text-slate-400"></i>Full Name (OCR Scanned)</label>
                                <p class="text-lg font-semibold text-slate-900"><?= esc($application['applicant_name'] ?? 'N/A') ?></p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-slate-500"><i class="fas fa-birthday-cake mr-1.5 text-xs text-slate-400"></i>Date of Birth (OCR Scanned)</label>
                                <p class="text-base text-slate-700 font-medium"><?= $application['applicant_dob'] ? date('F j, Y', strtotime($application['applicant_dob'])) : '<em class="text-slate-400">N/A</em>' ?></p>
                            </div>
                            <div>
                                <label class="text-sm font-medium text-slate-500"><i class="fas fa-credit-card mr-1.5 text-xs text-slate-400"></i>License Number (OCR Scanned)</label>
                                <p class="text-base text-slate-700 font-mono font-semibold"><?= esc($application['license_number'] ?? 'N/A') ?></p>
                            </div>
                        </div>
                        <div class="space-y-4">
                            <?php if (!empty($application['address'])): ?>
                            <div>
                                <label class="text-sm font-medium text-slate-500"><i class="fas fa-map-marker-alt mr-1.5 text-xs text-slate-400"></i>Address (OCR Scanned)</label>
                                <p class="text-base text-slate-700 font-medium"><?= esc($application['address']) ?></p>
                            </div>
                            <?php endif; ?>
                            <div>
                                <label class="text-sm font-medium text-slate-500"><i class="fas fa-calendar-times mr-1.5 text-xs text-slate-400"></i>ID Expiration Date (OCR Scanned)</label>
                                <p class="text-base font-semibold <?= $application['id_expiry'] && strtotime($application['id_expiry']) < time() ? 'text-red-600' : 'text-slate-700' ?>"><?= $application['id_expiry'] ? date('F j, Y', strtotime($application['id_expiry'])) : '<em class="text-slate-400">N/A</em>' ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION 3: VEHICLE INFORMATION -->
            <div class="bg-white rounded-lg shadow-sm border-l-4 border-amber-500">
                <div class="px-4 py-3 border-b border-slate-200 bg-gradient-to-r from-green-50 to-emerald-50">
                    <h2 class="text-base font-semibold text-slate-900 flex items-center">
                        <i class="fas fa-car mr-2 text-amber-600"></i>
                        Vehicle Information
                    </h2>
                </div>
                <div class="p-4">
                    <div class="bg-gradient-to-r from-slate-50 to-slate-100 rounded-lg p-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="space-y-4">
                                <div>
                                    <label class="text-sm font-medium text-slate-500">Vehicle Type</label>
                                    <?php 
                                    $vehicleType = $application['vehicle_type'] ?? 'motorcycle';
                                    $vehicleTypeDisplay = $vehicleType === '4_wheel' ? '4-Wheel Vehicle' : 'Motorcycle';
                                    $vehicleTypeIcon = $vehicleType === '4_wheel' ? 'fa-car' : 'fa-motorcycle';
                                    $vehicleTypeBgClass = $vehicleType === '4_wheel' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800';
                                    ?>
                                    <p class="text-lg font-semibold text-slate-900">
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium <?= $vehicleTypeBgClass ?>">
                                            <i class="fas <?= $vehicleTypeIcon ?> mr-2"></i>
                                            <?= $vehicleTypeDisplay ?>
                                        </span>
                                    </p>
                                </div>
                                <div>
                                    <label class="text-sm font-medium text-slate-500">Vehicle Manufacturer</label>
                                    <p class="text-lg font-semibold text-slate-900"><?= esc($application['vehicle_make']) ?></p>
                                </div>
                                <div>
                                    <label class="text-sm font-medium text-slate-500">Vehicle Model</label>
                                    <p class="text-lg font-semibold text-slate-900"><?= esc($application['vehicle_model']) ?></p>
                                </div>
                                <div>
                                    <label class="text-sm font-medium text-slate-500">Year</label>
                                    <p class="text-slate-700"><?= esc($application['vehicle_year']) ?></p>
                                </div>
                            </div>
                            <div class="space-y-4">
                                <div>
                                    <label class="text-sm font-medium text-slate-500">Vehicle Color</label>
                                    <p class="text-slate-700"><?= esc($application['vehicle_color']) ?></p>
                                </div>
                                <div>
                                    <label class="text-sm font-medium text-slate-500">Plate Number</label>
                                    <span class="inline-flex items-center px-3 py-1 rounded-lg text-lg font-bold bg-slate-900 text-white">
                                        <?= esc($application['plate_number']) ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION 4: SUBMITTED DOCUMENTS -->
            <div class="bg-white rounded-lg shadow-sm border-l-4 border-purple-500">
                <div class="px-4 py-3 border-b border-slate-200 bg-gradient-to-r from-amber-50 to-orange-50">
                    <h2 class="text-base font-semibold text-slate-900 flex items-center">
                        <i class="fas fa-file-alt mr-2 text-purple-600"></i>
                        Submitted Documents
                    </h2>
                </div>
                <div class="p-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <?php 
                        $documents = [
                            ['type' => 'or_document', 'name' => 'Official Receipt (OR)', 'icon' => 'file-text'],
                            ['type' => 'cr_document', 'name' => 'Certificate of Registration (CR)', 'icon' => 'file-text'],
                            ['type' => 'id_document', 'name' => 'Driver\'s License', 'icon' => 'id-card'],
                            ['type' => 'student_id_scan', 'name' => 'Valid ID', 'icon' => 'id-badge']
                        ];
                        
                        foreach ($documents as $doc): 
                        ?>
                        <div class="border-2 border-dashed border-slate-200 rounded-lg p-4 hover:border-slate-300 transition-colors duration-200">
                            <div class="text-center">
                                <h3 class="text-sm font-medium text-slate-700 mb-3"><?= $doc['name'] ?></h3>
                                
                                <?php if ($application[$doc['type']]): ?>
                                    <div class="mb-3">
                                        <img src="<?= base_url('gsu/vehicle-pass/view-document/' . $application['id'] . '/' . $doc['type']) ?>" 
                                             class="mx-auto max-w-full max-h-32 rounded-lg shadow-sm cursor-pointer hover:shadow-md transition-shadow duration-200" 
                                             alt="<?= $doc['name'] ?>" 
                                             onclick="viewDocument('<?= base_url('gsu/vehicle-pass/view-document/' . $application['id'] . '/' . $doc['type']) ?>')">
                                    </div>
                                    <div class="flex justify-center space-x-2">
                                        <button onclick="viewDocument('<?= base_url('gsu/vehicle-pass/view-document/' . $application['id'] . '/' . $doc['type']) ?>')"
                                                class="inline-flex items-center px-3 py-1.5 text-xs font-medium text-blue-700 bg-blue-100 rounded-lg hover:bg-blue-200 transition-colors duration-200">
                                            <i class="fas fa-eye mr-1"></i>
                                            View
                                        </button>
                                        <a href="<?= base_url('gsu/vehicle-pass/download/' . $application['id'] . '/' . $doc['type']) ?>"
                                           class="inline-flex items-center px-3 py-1.5 text-xs font-medium text-green-700 bg-green-100 rounded-lg hover:bg-green-200 transition-colors duration-200">
                                            <i class="fas fa-download mr-1"></i>
                                            Download
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <div class="mb-3">
                                        <i class="fas fa-file-times text-4xl text-slate-300 mb-2"></i>
                                        <p class="text-sm text-slate-500">Not submitted</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column - Status & Actions -->
        <div class="space-y-4">
            <!-- Status Timeline -->
            <div class="bg-white rounded-lg shadow-sm border border-slate-200">
                <div class="px-4 py-3 border-b border-slate-200 bg-gradient-to-r from-indigo-50 to-purple-50">
                    <h2 class="text-base font-semibold text-slate-900 flex items-center">
                        <i class="fas fa-history mr-2 text-indigo-600"></i>
                        Application Timeline
                    </h2>
                </div>
                <div class="p-4">
                    <div class="relative">
                        <!-- Timeline line -->
                        <div class="absolute left-4 top-0 bottom-0 w-0.5 bg-slate-200"></div>
                        
                        <div class="space-y-4">
                            <!-- Application Submitted -->
                            <div class="relative flex items-start">
                                <div class="absolute left-0 h-8 w-8 rounded-full bg-green-500 flex items-center justify-center">
                                    <i class="fas fa-check text-white text-xs"></i>
                                </div>
                                <div class="ml-12">
                                    <h3 class="text-sm font-semibold text-slate-900">Application Submitted</h3>
                                    <p class="text-xs text-slate-500"><?= date('M j, Y \a\t g:i A', strtotime($application['created_at'])) ?></p>
                                </div>
                            </div>

                            <!-- Application Reviewed -->
                            <?php if ($application['reviewed_at']): ?>
                            <div class="relative flex items-start">
                                <div class="absolute left-0 h-8 w-8 rounded-full <?= $application['status'] == 'rejected' ? 'bg-red-500' : 'bg-green-500' ?> flex items-center justify-center">
                                    <i class="fas fa-<?= $application['status'] == 'rejected' ? 'times' : 'check' ?> text-white text-xs"></i>
                                </div>
                                <div class="ml-12">
                                    <h3 class="text-sm font-semibold text-slate-900">Application Reviewed</h3>
                                    <p class="text-xs text-slate-500"><?= date('M j, Y \a\t g:i A', strtotime($application['reviewed_at'])) ?></p>
                                    <?php if ($reviewedBy): ?>
                                        <p class="text-xs text-slate-400">by <?= esc($reviewedBy['full_name'] ?? $reviewedBy['name'] ?? 'Admin') ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="relative flex items-start">
                                <div class="absolute left-0 h-8 w-8 rounded-full bg-amber-500 flex items-center justify-center">
                                    <i class="fas fa-clock text-white text-xs"></i>
                                </div>
                                <div class="ml-12">
                                    <h3 class="text-sm font-semibold text-slate-900">Pending Review</h3>
                                    <p class="text-xs text-slate-500">Waiting for admin review</p>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- Application Approved -->
                            <?php if ($application['approved_at']): ?>
                            <div class="relative flex items-start">
                                <div class="absolute left-0 h-8 w-8 rounded-full bg-green-500 flex items-center justify-center">
                                    <i class="fas fa-check text-white text-xs"></i>
                                </div>
                                <div class="ml-12">
                                    <h3 class="text-sm font-semibold text-slate-900">Application Approved</h3>
                                    <p class="text-xs text-slate-500"><?= date('M j, Y \a\t g:i A', strtotime($application['approved_at'])) ?></p>
                                    <?php if ($approvedBy): ?>
                                        <p class="text-xs text-slate-400">by <?= esc($approvedBy['full_name'] ?? $approvedBy['name'] ?? 'Admin') ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php elseif ($application['status'] != 'rejected'): ?>
                            <div class="relative flex items-start">
                                <div class="absolute left-0 h-8 w-8 rounded-full bg-slate-300 flex items-center justify-center">
                                    <i class="fas fa-clock text-slate-500 text-xs"></i>
                                </div>
                                <div class="ml-12">
                                    <h3 class="text-sm font-semibold text-slate-900">Pending Approval</h3>
                                    <p class="text-xs text-slate-500">Awaiting final approval</p>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Payment Status Section -->
            <?php if ($application['status'] === 'approved'): ?>
            <?php 
            $hasOrNumber = !empty($application['or_number']);
            $paymentCompleted = !empty($application['payment_completed_at']);
            $paymentCardClass = $paymentCompleted ? 'border-green-300 bg-gradient-to-r from-green-50 to-emerald-50' : 'border-orange-300 bg-gradient-to-r from-orange-50 to-amber-50';
            $paymentHeaderClass = $paymentCompleted ? 'from-green-100 to-emerald-100' : 'from-orange-100 to-amber-100';
            $paymentIconClass = $paymentCompleted ? 'text-green-600' : 'text-orange-600';
            ?>
            <div class="bg-white rounded-lg shadow-sm border-2 <?= $paymentCardClass ?>">
                <div class="px-4 py-3 border-b bg-gradient-to-r <?= $paymentHeaderClass ?>">
                    <h2 class="text-base font-semibold text-slate-900 flex items-center">
                        <i class="fas fa-receipt mr-2 <?= $paymentIconClass ?>"></i>
                        Payment Status
                    </h2>
                </div>
                <div class="p-4">
                    <div class="text-center space-y-3">
                        <?php if ($paymentCompleted): ?>
                            <div class="bg-green-100 rounded-lg p-4 border-2 border-green-200">
                                <div class="flex items-center justify-center mb-2">
                                    <i class="fas fa-check-circle text-green-600 text-2xl"></i>
                                </div>
                                <p class="font-semibold text-green-800 mb-2">Payment Completed</p>
                                <?php if ($hasOrNumber): ?>
                                    <div class="bg-green-200 rounded-lg px-4 py-2 inline-block">
                                        <span class="text-sm text-green-700 font-medium">OR Number:</span>
                                        <span class="text-lg font-bold text-green-900 font-mono ml-2"><?= esc($application['or_number']) ?></span>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($application['payment_completed_at'])): ?>
                                    <p class="text-xs text-green-600 mt-2">
                                        <i class="fas fa-calendar-check mr-1"></i>
                                        Paid on <?= date('M j, Y \a\t g:i A', strtotime($application['payment_completed_at'])) ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="bg-orange-100 rounded-lg p-4 border-2 border-orange-200">
                                <div class="flex items-center justify-center mb-2">
                                    <i class="fas fa-hourglass-half text-orange-600 text-2xl"></i>
                                </div>
                                <p class="font-semibold text-orange-800 mb-2">Awaiting Payment</p>
                                <p class="text-lg font-bold text-orange-900">
                                    ₱<?= number_format($application['price'] ?? 0, 2) ?>
                                </p>
                                <p class="text-xs text-orange-600 mt-2">
                                    Student needs to pay at the cashier
                                </p>
                            </div>
                            
                            <!-- Send to Cashier Button - REMOVED: GSU Admin should not have access to cashier queue functions -->
                            <!-- This functionality is only available in Admin views -->
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Sticker Information -->
            <?php if ($application['sticker_number']): ?>
            <?php 
            // Check if sticker was renewed
            $wasRecentlyRenewed = !empty($application['sticker_notes']) && strpos($application['sticker_notes'], 'renewed') !== false;
            ?>
            <div class="bg-white rounded-lg shadow-sm border border-slate-200">
                <div class="px-4 py-3 border-b border-slate-200 bg-gradient-to-r from-green-50 to-emerald-50">
                    <h2 class="text-base font-semibold text-slate-900 flex items-center">
                        <i class="fas fa-sticker mr-2 text-green-600"></i>
                        Sticker Information
                        <?php if ($wasRecentlyRenewed): ?>
                        <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                            <i class="fas fa-sync-alt mr-1"></i>Renewed
                        </span>
                        <?php endif; ?>
                    </h2>
                </div>
                <div class="p-4">
                    <div class="text-center">
                        <?php if ($wasRecentlyRenewed): ?>
                        <div class="mb-3 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                            <div class="flex items-center justify-center">
                                <i class="fas fa-sync-alt text-blue-600 mr-2"></i>
                                <span class="text-sm font-semibold text-blue-800">This sticker has been renewed</span>
                            </div>
                            <p class="text-xs text-blue-700 mt-1">Validity dates updated to new renewal period</p>
                        </div>
                        <?php endif; ?>
                        
                        <div class="bg-gradient-to-br from-green-100 to-emerald-100 rounded-lg p-4 mb-3">
                            <div class="text-3xl font-bold text-green-800 mb-2">
                                <?= esc($application['sticker_number']) ?>
                            </div>
                            <p class="text-sm text-green-600 font-medium">Sticker Number</p>
                        </div>
                        
                        <?php if ($application['sticker_assigned_at']): ?>
                        <?php 
                        // Calculate sticker validity (2 years from assignment per §6 policy)
                        $stickerValidFrom = date('Y-m-d', strtotime($application['sticker_assigned_at']));
                        $stickerValidUntil = null;
                        if (!empty($application['sticker_valid_until'])) {
                            $stickerValidUntil = $application['sticker_valid_until'];
                        } else {
                            $stickerValidUntil = date('Y-m-d', strtotime($application['sticker_assigned_at'] . ' +2 years'));
                        }
                        $isStickerExpired = $stickerValidUntil && strtotime($stickerValidUntil) < time();
                        $daysUntilExpiry = $stickerValidUntil ? ceil((strtotime($stickerValidUntil) - time()) / 86400) : null;
                        ?>
                        
                        <!-- Validity Period Section -->
                        <div class="mb-4 p-4 rounded-lg border-2 <?= $isStickerExpired ? 'bg-red-50 border-red-300' : ($daysUntilExpiry !== null && $daysUntilExpiry <= 30 ? 'bg-amber-50 border-amber-300' : 'bg-blue-50 border-blue-200') ?>">
                            <h3 class="text-sm font-semibold <?= $isStickerExpired ? 'text-red-800' : ($daysUntilExpiry !== null && $daysUntilExpiry <= 30 ? 'text-amber-800' : 'text-blue-800') ?> mb-3 flex items-center justify-center">
                                <i class="fas fa-calendar-alt mr-2"></i>
                                Validity Period (2 Years)
                            </h3>
                            <div class="grid grid-cols-2 gap-3">
                                <div class="text-center">
                                    <p class="text-xs text-slate-500 mb-1">Valid From</p>
                                    <p class="font-semibold <?= $isStickerExpired ? 'text-red-700' : 'text-slate-900' ?>">
                                        <?= date('M j, Y', strtotime($stickerValidFrom)) ?>
                                    </p>
                                </div>
                                <div class="text-center">
                                    <p class="text-xs text-slate-500 mb-1">Valid Until</p>
                                    <p class="font-semibold <?= $isStickerExpired ? 'text-red-700' : ($daysUntilExpiry !== null && $daysUntilExpiry <= 30 ? 'text-amber-700' : 'text-slate-900') ?>">
                                        <?= date('M j, Y', strtotime($stickerValidUntil)) ?>
                                    </p>
                                </div>
                            </div>
                            <?php if ($isStickerExpired): ?>
                                <div class="mt-3 pt-3 border-t border-red-200">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-800">
                                        <i class="fas fa-exclamation-triangle mr-1"></i>
                                        EXPIRED <?= abs($daysUntilExpiry) ?> days ago
                                    </span>
                                </div>
                            <?php elseif ($daysUntilExpiry !== null && $daysUntilExpiry <= 30): ?>
                                <div class="mt-3 pt-3 border-t border-amber-200">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                        <i class="fas fa-clock mr-1"></i>
                                        Expires in <?= $daysUntilExpiry ?> days - Renewal recommended
                                    </span>
                                </div>
                            <?php else: ?>
                                <div class="mt-3 pt-3 border-t border-blue-200">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                        <i class="fas fa-check-circle mr-1"></i>
                                        Active - <?= $daysUntilExpiry ?> days remaining
                                    </span>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="grid grid-cols-1 gap-3 text-sm">
                            <div class="bg-slate-50 rounded-lg p-3">
                                <p class="text-slate-500 mb-1">Assigned Date</p>
                                <p class="font-semibold text-slate-900">
                                    <?= date('M j, Y \a\t g:i A', strtotime($application['sticker_assigned_at'])) ?>
                                </p>
                            </div>
                            
                            <?php if ($application['sticker_notes']): ?>
                            <div class="bg-slate-50 rounded-lg p-3">
                                <p class="text-slate-500 mb-1">Assignment Notes</p>
                                <p class="text-slate-900"><?= nl2br(esc($application['sticker_notes'])) ?></p>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($application['edit_consent_status'])): ?>
                            <div class="bg-<?= $application['edit_consent_status'] === 'pending' ? 'amber' : ($application['edit_consent_status'] === 'granted' ? 'green' : 'red') ?>-50 rounded-lg p-3 border border-<?= $application['edit_consent_status'] === 'pending' ? 'amber' : ($application['edit_consent_status'] === 'granted' ? 'green' : 'red') ?>-200">
                                <p class="text-<?= $application['edit_consent_status'] === 'pending' ? 'amber' : ($application['edit_consent_status'] === 'granted' ? 'green' : 'red') ?>-700 font-semibold mb-1">
                                    <i class="fas fa-<?= $application['edit_consent_status'] === 'pending' ? 'clock' : ($application['edit_consent_status'] === 'granted' ? 'check-circle' : 'times-circle') ?> mr-1"></i>
                                    Consent Status: <?= ucfirst($application['edit_consent_status']) ?>
                                </p>
                                <?php if ($application['edit_consent_reason']): ?>
                                    <p class="text-sm text-slate-600 mt-2">
                                        <strong>Reason:</strong> <?= esc($application['edit_consent_reason']) ?>
                                    </p>
                                <?php endif; ?>
                                <?php if ($application['edit_consent_requested_at']): ?>
                                    <p class="text-xs text-slate-500 mt-1">
                                        Requested: <?= date('M j, Y \a\t g:i A', strtotime($application['edit_consent_requested_at'])) ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>



            <!-- Remarks -->
            <?php if ($application['remarks']): ?>
            <div class="bg-white rounded-lg shadow-sm border border-slate-200">
                <div class="px-4 py-3 border-b border-slate-200 bg-gradient-to-r from-slate-50 to-gray-50">
                    <h2 class="text-base font-semibold text-slate-900 flex items-center">
                        <i class="fas fa-comment mr-2 text-slate-600"></i>
                        Remarks
                    </h2>
                </div>
                <div class="p-4">
                    <p class="text-slate-700 leading-relaxed"><?= nl2br(esc($application['remarks'])) ?></p>
                </div>
            </div>
            <?php endif; ?>

            <!-- Current Resubmission Request (if exists) -->
            <?php if ($application['requires_resubmission'] == 1 && !empty($application['reupload_required_documents'])): ?>
            <div class="bg-gradient-to-r from-amber-50 to-orange-50 rounded-lg shadow-sm border-2 border-amber-300">
                <div class="px-4 py-3 border-b border-amber-200 bg-gradient-to-r from-amber-100 to-orange-100">
                    <h2 class="text-base font-semibold text-amber-900 flex items-center">
                        <i class="fas fa-file-upload mr-2"></i>
                        Active Resubmission Request
                    </h2>
                    <p class="text-sm text-amber-700 mt-1">Student has been requested to reupload documents</p>
                </div>
                <div class="p-4 space-y-3">
                    <?php 
                    $requiredDocs = json_decode($application['reupload_required_documents'], true) ?? [];
                    $docNames = [
                        'or_document' => 'Official Receipt (OR)',
                        'cr_document' => 'Certificate of Registration (CR)',
                        'id_document' => 'Driver\'s License',
                        'student_id_scan' => 'Valid ID'
                    ];
                    ?>
                    
                    <div class="bg-white rounded-lg p-4 border-2 border-amber-200">
                        <h3 class="text-sm font-semibold text-amber-900 mb-3">
                            <i class="fas fa-list-check mr-1"></i> Requested Documents:
                        </h3>
                        <div class="space-y-2">
                            <?php foreach ($requiredDocs as $doc): ?>
                            <div class="flex items-center space-x-2 text-sm">
                                <i class="fas fa-check-circle text-amber-600"></i>
                                <span class="text-gray-900 font-medium"><?= $docNames[$doc] ?? $doc ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <?php if ($application['reupload_reason']): ?>
                    <div class="bg-white rounded-lg p-4 border-2 border-amber-200">
                        <h3 class="text-sm font-semibold text-amber-900 mb-2">
                            <i class="fas fa-comment-alt mr-1"></i> Reason:
                        </h3>
                        <p class="text-sm text-gray-700"><?= nl2br(esc($application['reupload_reason'])) ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <div class="pt-4 border-t border-amber-200">
                        <button onclick="updateResubmissionRequest(<?= $application['id'] ?>)"
                                class="w-full inline-flex items-center justify-center px-4 py-3 bg-amber-600 hover:bg-amber-700 text-white font-medium rounded-lg transition-colors duration-200">
                            <i class="fas fa-edit mr-2"></i>
                            Update Resubmission Request
                        </button>
                        <p class="text-xs text-amber-700 mt-2 text-center">
                            <i class="fas fa-info-circle mr-1"></i>Click to modify which documents to request or change the reason
                        </p>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Action Buttons -->
            <div class="bg-white rounded-lg shadow-sm border border-slate-200">
                <div class="px-4 py-3 border-b border-slate-200">
                    <h2 class="text-base font-semibold text-slate-900 flex items-center">
                        <i class="fas fa-cogs mr-2 text-slate-600"></i>
                        Actions
                    </h2>
                </div>
                <div class="p-4 space-y-3">
                    <?php if ($application['status'] == 'pending' || $application['status'] == 'under_review'): ?>
                        <button onclick="updateStatus(<?= $application['id'] ?>, 'approved')"
                                class="w-full inline-flex items-center justify-center px-4 py-3 bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg transition-colors duration-200">
                            <i class="fas fa-check-circle mr-2"></i>
                            Approve Application
                        </button>
                        
                        <button onclick="updateStatus(<?= $application['id'] ?>, 'rejected')"
                                class="w-full inline-flex items-center justify-center px-4 py-3 bg-red-600 hover:bg-red-700 text-white font-medium rounded-lg transition-colors duration-200">
                            <i class="fas fa-times-circle mr-2"></i>
                            Reject Application
                        </button>
                    <?php endif; ?>

                    <?php if ($application['status'] == 'pending'): ?>
                        <button onclick="updateStatus(<?= $application['id'] ?>, 'under_review')"
                                class="w-full inline-flex items-center justify-center px-4 py-3 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition-colors duration-200">
                            <i class="fas fa-search mr-2"></i>
                            Mark Under Review
                        </button>
                    <?php endif; ?>
                    
                    <!-- Request Edit Consent functionality REMOVED from GSU Admin - Only available for main Admin -->
                    <!-- GSU Admin can only view consent status but cannot request/edit stickers -->
                    

                    <button onclick="printApplication()"
                            class="w-full inline-flex items-center justify-center px-4 py-3 bg-slate-600 hover:bg-slate-700 text-white font-medium rounded-lg transition-colors duration-200">
                        <i class="fas fa-print mr-2"></i>
                        Print Details
                    </button>
                </div>
            </div>

            <!-- Sticker Proof Display Section (for any approved application with proof) -->
            <?php if ($application['status'] === 'approved' && !empty($application['sticker_placement_proof'])): ?>
            <?php 
            // Determine if this is a re-upload (auto-approved) or first upload (needs verification)
            $isReupload = ($application['approval_stage'] === 'fully_approved' && 
                          $application['edit_consent_status'] === 'granted');
            $needsVerification = (in_array($application['approval_stage'], ['partially_approved', 'sticker_assigned', 'payment_completed']) && 
                                 $application['sticker_placement_verified'] == 0);
            ?>
            <div class="bg-gradient-to-r from-blue-50 to-cyan-50 rounded-lg shadow-sm border-2 border-blue-300">
                <div class="px-4 py-3 border-b border-blue-200 bg-gradient-to-r from-blue-100 to-cyan-100">
                    <h2 class="text-base font-semibold text-blue-900 flex items-center">
                        <i class="fas fa-camera mr-2"></i>
                        <?php if ($isReupload): ?>
                            Sticker Placement Proof (Re-uploaded - Auto-Approved)
                        <?php else: ?>
                            Sticker Placement Proof Verification
                        <?php endif; ?>
                    </h2>
                    <p class="text-sm text-blue-700 mt-1">
                        <?php if ($isReupload): ?>
                            Proof automatically approved after consent-granted sticker edit
                        <?php else: ?>
                            Review the student's uploaded proof photo
                        <?php endif; ?>
                    </p>
                </div>
                <div class="p-4 space-y-3">
                    <?php if ($isReupload): ?>
                        <!-- Re-upload Display (Auto-Approved) - No Action Buttons -->
                        <div class="bg-green-50 border-2 border-green-300 rounded-lg p-4 mb-3">
                            <div class="flex items-start space-x-3">
                                <div class="flex-shrink-0">
                                    <div class="h-10 w-10 rounded-full bg-green-100 flex items-center justify-center">
                                        <i class="fas fa-check-circle text-green-600 text-xl"></i>
                                    </div>
                                </div>
                                <div class="flex-1">
                                    <h3 class="text-base font-semibold text-green-900 mb-1">Automatically Approved</h3>
                                    <p class="text-sm text-green-800">
                                        This proof was automatically approved because the student consented to the sticker number edit. 
                                        The application remains <strong>fully approved</strong> and no further action is needed.
                                    </p>
                                    <?php if ($application['sticker_placement_verified_at']): ?>
                                        <p class="text-xs text-green-700 mt-2">
                                            <i class="fas fa-clock mr-1"></i>
                                            Auto-approved on <?= date('M j, Y \a\t g:i A', strtotime($application['sticker_placement_verified_at'])) ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Proof Image Preview -->
                    <div class="bg-white rounded-lg p-4 border-2 border-blue-200">
                        <img src="<?= base_url('gsu/vehicle-pass/view-sticker-proof/' . $application['id']) ?>" 
                             alt="Sticker Placement Proof" 
                             class="w-full h-auto rounded-lg shadow-md cursor-pointer hover:opacity-90 transition-opacity"
                             onclick="viewDocument('<?= base_url('gsu/vehicle-pass/view-sticker-proof/' . $application['id']) ?>')">
                        <p class="text-center text-sm text-gray-600 mt-2">Click to enlarge</p>
                    </div>

                    <?php if ($needsVerification): ?>
                    <!-- Verification Actions (Only for first uploads) -->
                    <div class="space-y-3">
                        <button onclick="approveStickerProof(<?= $application['id'] ?>)"
                                class="w-full inline-flex items-center justify-center px-4 py-3 bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg transition-colors duration-200">
                            <i class="fas fa-check-double mr-2"></i>
                            Approve Proof & Fully Approve Application
                        </button>
                        
                        <button onclick="showRejectProofModal(<?= $application['id'] ?>)"
                                class="w-full inline-flex items-center justify-center px-4 py-3 bg-red-600 hover:bg-red-700 text-white font-medium rounded-lg transition-colors duration-200">
                            <i class="fas fa-times-circle mr-2"></i>
                            Reject Proof & Request Document Reupload
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Reject Proof & Reupload Request Modal -->
<div id="rejectProofModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-2xl mx-4 max-h-[90vh] overflow-auto">
        <div class="flex items-center justify-between p-4 border-b border-slate-200 bg-gradient-to-r from-red-50 to-orange-50">
            <div class="flex items-center space-x-3">
                <div class="h-10 w-10 rounded-lg bg-red-600 flex items-center justify-center">
                    <i class="fas fa-exclamation-triangle text-white"></i>
                </div>
                <div>
                    <h3 class="text-lg font-semibold text-red-900">Reject Proof & Request Reupload</h3>
                    <p class="text-sm text-red-700">Select documents for student to reupload</p>
                </div>
            </div>
            <button onclick="closeRejectProofModal()" class="text-slate-400 hover:text-slate-600 transition-colors duration-200">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <form id="rejectProofForm" class="p-4 space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-900 mb-3">
                    <i class="fas fa-file-upload mr-2"></i>Select Documents to Reupload <span class="text-red-600">*</span>
                </label>
                <div class="space-y-2">
                    <label class="flex items-center p-3 border-2 border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer transition-colors">
                        <input type="checkbox" name="reupload_documents[]" value="or_document" class="mr-3 h-5 w-5 text-red-600 rounded focus:ring-red-500">
                        <div>
                            <span class="font-medium text-gray-900">Official Receipt (OR)</span>
                            <p class="text-xs text-gray-600">Vehicle registration official receipt</p>
                        </div>
                    </label>
                    
                    <label class="flex items-center p-3 border-2 border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer transition-colors">
                        <input type="checkbox" name="reupload_documents[]" value="cr_document" class="mr-3 h-5 w-5 text-red-600 rounded focus:ring-red-500">
                        <div>
                            <span class="font-medium text-gray-900">Certificate of Registration (CR)</span>
                            <p class="text-xs text-gray-600">Vehicle registration certificate</p>
                        </div>
                    </label>
                    
                    <label class="flex items-center p-3 border-2 border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer transition-colors">
                        <input type="checkbox" name="reupload_documents[]" value="id_document" class="mr-3 h-5 w-5 text-red-600 rounded focus:ring-red-500">
                        <div>
                            <span class="font-medium text-gray-900">Driver's License</span>
                            <p class="text-xs text-gray-600">Government-issued driver's license</p>
                        </div>
                    </label>
                    
                    <label class="flex items-center p-3 border-2 border-gray-200 rounded-lg hover:bg-gray-50 cursor-pointer transition-colors">
                        <input type="checkbox" name="reupload_documents[]" value="student_id_scan" class="mr-3 h-5 w-5 text-red-600 rounded focus:ring-red-500">
                        <div>
                            <span class="font-medium text-gray-900">Valid ID</span>
                            <p class="text-xs text-gray-600">Valid identification card</p>
                        </div>
                    </label>
                    
                    <label class="flex items-center p-3 border-2 border-red-300 bg-red-50 rounded-lg hover:bg-red-100 cursor-pointer transition-colors">
                        <input type="checkbox" name="reupload_documents[]" value="sticker_placement_proof" class="mr-3 h-5 w-5 text-red-600 rounded focus:ring-red-500">
                        <div>
                            <span class="font-medium text-red-900">Sticker Placement Proof</span>
                            <p class="text-xs text-red-700">Photo of sticker on vehicle</p>
                        </div>
                    </label>
                </div>
            </div>

            <div>
                <label for="reuploadReason" class="block text-sm font-medium text-gray-900 mb-2">
                    <i class="fas fa-comment mr-2"></i>Reason for Reupload <span class="text-red-600">*</span>
                </label>
                <textarea id="reuploadReason" 
                          name="reupload_reason" 
                          rows="4" 
                          required
                          class="w-full px-4 py-3 border-2 border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500 focus:border-transparent"
                          placeholder="Explain why the selected documents need to be reuploaded..."></textarea>
            </div>

            <div class="flex gap-3">
                <button type="button" onclick="closeRejectProofModal()"
                        class="flex-1 px-4 py-3 bg-gray-200 text-gray-800 font-medium rounded-lg hover:bg-gray-300 transition-colors duration-200">
                    <i class="fas fa-times mr-2"></i>Cancel
                </button>
                <button type="submit" id="submitRejectProof"
                        class="flex-1 px-4 py-3 bg-red-600 text-white font-medium rounded-lg hover:bg-red-700 transition-colors duration-200">
                    <i class="fas fa-paper-plane mr-2"></i>Send Reupload Request
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Document View Modal -->
<div id="documentViewModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-4xl mx-4 max-h-[90vh] overflow-hidden">
        <div class="flex items-center justify-between p-4 border-b border-slate-200">
            <h3 class="text-lg font-semibold text-slate-900">Document Preview</h3>
            <button onclick="closeDocumentModal()" class="text-slate-400 hover:text-slate-600 transition-colors duration-200">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <div class="p-4 text-center overflow-auto max-h-[calc(90vh-8rem)]">
            <img id="documentImage" src="" class="max-w-full h-auto rounded-lg shadow-lg" alt="Document">
        </div>
        <div class="flex justify-end space-x-3 p-6 border-t border-slate-200 bg-slate-50">
            <button onclick="closeDocumentModal()" 
                    class="px-4 py-2 text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 transition-colors duration-200">
                Close
            </button>
        </div>
    </div>
</div>

<!-- Consent Request Modal REMOVED from GSU Admin - Only available for main Admin -->
<!-- Edit Sticker Number Modal REMOVED from GSU Admin - Only available for main Admin -->

<!-- Status Update Modal -->
<div id="statusUpdateModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-4xl mx-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between p-4 border-b border-slate-200">
            <h3 class="text-lg font-semibold text-slate-900" id="statusModalTitle">Update Application Status</h3>
            <button onclick="closeStatusModal()" class="text-slate-400 hover:text-slate-600 transition-colors duration-200">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <form id="statusUpdateForm" method="POST" action="<?= dynamic_site_url('gsu/vehicle-pass/update-status') ?>">
            <?= csrf_field() ?>
            <div class="p-4">
                <input type="hidden" name="application_id" id="statusApplicationId">
                <input type="hidden" name="status" id="statusValue">
                
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                    <div class="flex items-center">
                        <i class="fas fa-info-circle text-blue-600 mr-3"></i>
                        <p class="text-sm text-blue-800">
                            You are about to update the status of this vehicle pass application.
                        </p>
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Remarks (Optional)</label>
                    <textarea name="remarks" 
                              class="w-full px-3 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 resize-none" 
                              rows="4" 
                              placeholder="Add any remarks or notes about this status update..."></textarea>
                </div>
                
                <!-- Resubmission Checkbox (for Under Review and Reject actions) -->
                <div id="resubmissionSection" class="hidden">
                    <div class="bg-amber-50 border border-amber-200 rounded-lg p-4 mt-4">
                        <label class="flex items-center space-x-3 mb-4">
                            <input type="checkbox" id="requireResubmissionCheckbox" name="require_resubmission" value="1" 
                                   class="rounded border-amber-300 text-amber-600 focus:ring-amber-500 focus:ring-offset-0"
                                   onchange="toggleDocumentSelection()">
                            <div>
                                <span class="text-sm font-medium text-amber-800">Require Document Resubmission</span>
                                <p class="text-xs text-amber-700 mt-1">
                                    Check this if the student needs to upload new/corrected documents.
                                    This will create a submission history record and notify the student to resubmit.
                                </p>
                            </div>
                        </label>
                        
                        <!-- Document Selection Section (shown when resubmission checkbox is checked) -->
                        <div id="documentSelectionSection" class="hidden mt-4 pt-4 border-t border-amber-200">
                            <label class="block text-sm font-medium text-amber-900 mb-3">
                                <i class="fas fa-file-upload mr-2"></i>Select Documents to Resubmit <span class="text-red-600">*</span>
                            </label>
                            <div class="grid grid-cols-2 gap-3">
                                <label class="flex items-center p-3 border-2 border-amber-200 rounded-lg hover:bg-amber-100 cursor-pointer transition-colors">
                                    <input type="checkbox" name="resubmit_documents[]" value="or_document" class="mr-3 h-5 w-5 text-amber-600 rounded focus:ring-amber-500">
                                    <div>
                                        <span class="font-medium text-gray-900">Official Receipt (OR)</span>
                                        <p class="text-xs text-gray-600">Vehicle registration official receipt</p>
                                    </div>
                                </label>
                                
                                <label class="flex items-center p-3 border-2 border-amber-200 rounded-lg hover:bg-amber-100 cursor-pointer transition-colors">
                                    <input type="checkbox" name="resubmit_documents[]" value="cr_document" class="mr-3 h-5 w-5 text-amber-600 rounded focus:ring-amber-500">
                                    <div>
                                        <span class="font-medium text-gray-900">Certificate of Registration (CR)</span>
                                        <p class="text-xs text-gray-600">Vehicle registration certificate</p>
                                    </div>
                                </label>
                                
                                <label class="flex items-center p-3 border-2 border-amber-200 rounded-lg hover:bg-amber-100 cursor-pointer transition-colors">
                                    <input type="checkbox" name="resubmit_documents[]" value="id_document" class="mr-3 h-5 w-5 text-amber-600 rounded focus:ring-amber-500">
                                    <div>
                                        <span class="font-medium text-gray-900">Driver's License</span>
                                        <p class="text-xs text-gray-600">Government-issued driver's license</p>
                                    </div>
                                </label>
                                
                                <label class="flex items-center p-3 border-2 border-amber-200 rounded-lg hover:bg-amber-100 cursor-pointer transition-colors">
                                    <input type="checkbox" name="resubmit_documents[]" value="student_id_scan" class="mr-3 h-5 w-5 text-amber-600 rounded focus:ring-amber-500">
                                    <div>
                                        <span class="font-medium text-gray-900">Valid ID</span>
                                        <p class="text-xs text-gray-600">Valid identification card</p>
                                    </div>
                                </label>
                            </div>
                            <p class="text-xs text-amber-700 mt-3">
                                <i class="fas fa-info-circle mr-1"></i>Selected documents will be included in the rejection email sent to the student.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="flex space-x-3 p-6 border-t border-slate-200 bg-slate-50">
                <button type="button" onclick="closeStatusModal()" 
                        class="flex-1 px-4 py-3 text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 font-medium transition-colors duration-200">
                    Cancel
                </button>
                <button type="submit" 
                        class="flex-1 px-4 py-3 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded-lg transition-colors duration-200">
                    Update Status
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script>
function viewDocument(url) {
    document.getElementById('documentImage').src = url;
    document.getElementById('documentViewModal').classList.remove('hidden');
}

function closeDocumentModal() {
    document.getElementById('documentViewModal').classList.add('hidden');
}

function updateStatus(applicationId, status) {
    console.log('🔵 [GSU-DEBUG] updateStatus called');
    console.log('🔵 [GSU-DEBUG] Application ID:', applicationId);
    console.log('🔵 [GSU-DEBUG] New Status:', status);
    
    document.getElementById('statusApplicationId').value = applicationId;
    document.getElementById('statusValue').value = status;
    
    // Update modal title based on status
    const title = document.getElementById('statusModalTitle');
    const statusText = status.charAt(0).toUpperCase() + status.slice(1).replace('_', ' ');
    title.textContent = `${statusText} Application`;
    
    console.log('🔵 [GSU-DEBUG] Modal title updated to:', title.textContent);
    
    // Show/hide resubmission section based on status
    const resubmissionSection = document.getElementById('resubmissionSection');
    const resubmissionCheckbox = document.getElementById('requireResubmissionCheckbox');
    const documentSection = document.getElementById('documentSelectionSection');
    const remarksTextarea = document.querySelector('textarea[name="remarks"]');
    
    if (status === 'under_review' || status === 'rejected') {
        console.log('🔵 [GSU-DEBUG] Showing resubmission section');
        resubmissionSection.classList.remove('hidden');
        
        // Check if application already has resubmission requirement
        const requiresResubmission = <?= $application['requires_resubmission'] ? 'true' : 'false' ?>;
        const existingDocuments = <?= !empty($application['reupload_required_documents']) ? $application['reupload_required_documents'] : '[]' ?>;
        const existingReason = <?= !empty($application['reupload_reason']) ? json_encode($application['reupload_reason']) : '""' ?>;
        
        console.log('🔵 [GSU-DEBUG] Requires resubmission:', requiresResubmission);
        console.log('🔵 [GSU-DEBUG] Existing documents:', existingDocuments);
        console.log('🔵 [GSU-DEBUG] Existing reason:', existingReason);
        
        if (requiresResubmission) {
            // Pre-check the resubmission checkbox
            resubmissionCheckbox.checked = true;
            documentSection.classList.remove('hidden');
            
            // Pre-fill the reason textarea
            if (remarksTextarea && existingReason) {
                remarksTextarea.value = existingReason;
                console.log('✅ [GSU-DEBUG] Pre-filled reason textarea with:', existingReason);
            }
            
            // Pre-check the existing required documents
            if (Array.isArray(existingDocuments) && existingDocuments.length > 0) {
                console.log('🔵 [GSU-DEBUG] Pre-checking existing documents:', existingDocuments);
                existingDocuments.forEach(doc => {
                    const checkbox = document.querySelector(`input[name="resubmit_documents[]"][value="${doc}"]`);
                    if (checkbox) {
                        checkbox.checked = true;
                        console.log('✅ [GSU-DEBUG] Pre-checked:', doc);
                    }
                });
            }
        }
    } else {
        console.log('🔵 [GSU-DEBUG] Hiding resubmission section');
        resubmissionSection.classList.add('hidden');
        // Uncheck the checkbox when hidden
        resubmissionCheckbox.checked = false;
        // Hide document selection
        documentSection.classList.add('hidden');
        // Uncheck all document checkboxes
        document.querySelectorAll('input[name="resubmit_documents[]"]').forEach(cb => cb.checked = false);
        // Clear remarks textarea
        if (remarksTextarea) {
            remarksTextarea.value = '';
        }
    }
    
    // Show modal
    console.log('🔵 [GSU-DEBUG] Opening status update modal');
    document.getElementById('statusUpdateModal').classList.remove('hidden');
}

function toggleDocumentSelection() {
    const resubmissionCheckbox = document.getElementById('requireResubmissionCheckbox');
    const documentSection = document.getElementById('documentSelectionSection');
    
    if (resubmissionCheckbox.checked) {
        documentSection.classList.remove('hidden');
    } else {
        documentSection.classList.add('hidden');
        // Uncheck all document checkboxes when hiding
        document.querySelectorAll('input[name="resubmit_documents[]"]').forEach(cb => cb.checked = false);
    }
}

function closeStatusModal() {
    document.getElementById('statusUpdateModal').classList.add('hidden');
}

function printApplication() {
    // Create a new window with clean print layout
    const printWindow = window.open('', '_blank');
    
    <?php
    // Pre-calculate vehicle type display for print
    $printVehicleType = $application['vehicle_type'] ?? 'motorcycle';
    $printVehicleTypeDisplay = $printVehicleType === '4_wheel' ? '4-Wheel Vehicle' : 'Motorcycle';
    
    // Pre-calculate sticker expiration for print
    $printStickerExpiration = null;
    if (!empty($application['sticker_valid_until'])) {
        $printStickerExpiration = $application['sticker_valid_until'];
    } elseif (!empty($application['sticker_assigned_at'])) {
        $printStickerExpiration = date('Y-m-d', strtotime($application['sticker_assigned_at'] . ' +2 years'));
    }
    $isPrintStickerExpired = $printStickerExpiration && strtotime($printStickerExpiration) < time();
    ?>
    
    const printContent = `
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Vehicle Pass Application - <?= esc($application['application_number']) ?></title>
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body {
                    font-family: Arial, sans-serif;
                    font-size: 11pt;
                    line-height: 1.5;
                    padding: 15mm;
                    color: #000;
                    background: white;
                }
                .header {
                    text-align: center;
                    border-bottom: 3px solid #000;
                    padding-bottom: 12px;
                    margin-bottom: 15px;
                }
                .header h1 { font-size: 18pt; margin-bottom: 3px; }
                .header p { font-size: 10pt; color: #555; }
                .section {
                    margin-bottom: 15px;
                    page-break-inside: avoid;
                }
                .section-title {
                    background: #f0f0f0;
                    padding: 6px 10px;
                    font-size: 11pt;
                    font-weight: bold;
                    border-left: 4px solid #000;
                    margin-bottom: 8px;
                }
                .info-grid {
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 10px;
                }
                .info-grid-3 {
                    display: grid;
                    grid-template-columns: 1fr 1fr 1fr;
                    gap: 10px;
                }
                .info-item {
                    margin-bottom: 6px;
                }
                .info-label {
                    font-size: 8pt;
                    color: #666;
                    text-transform: uppercase;
                    font-weight: 600;
                    margin-bottom: 1px;
                }
                .info-value {
                    font-size: 10pt;
                    color: #000;
                    font-weight: 500;
                }
                .status-badge {
                    display: inline-block;
                    padding: 3px 10px;
                    background: #000;
                    color: white;
                    border-radius: 4px;
                    font-size: 9pt;
                    font-weight: bold;
                }
                .approval-badge {
                    display: inline-block;
                    padding: 3px 10px;
                    background: #059669;
                    color: white;
                    border-radius: 4px;
                    font-size: 9pt;
                    font-weight: bold;
                }
                .vehicle-type-badge {
                    display: inline-block;
                    padding: 4px 12px;
                    background: #f59e0b;
                    color: white;
                    border-radius: 4px;
                    font-size: 10pt;
                    font-weight: bold;
                }
                .vehicle-type-badge.four-wheel {
                    background: #3b82f6;
                }
                .plate-number {
                    display: inline-block;
                    padding: 6px 14px;
                    background: #000;
                    color: white;
                    font-weight: bold;
                    font-size: 14pt;
                    letter-spacing: 2px;
                    border-radius: 4px;
                }
                .sticker-number {
                    display: inline-block;
                    padding: 6px 14px;
                    background: #059669;
                    color: white;
                    font-weight: bold;
                    font-size: 12pt;
                    border-radius: 4px;
                }
                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-top: 8px;
                    font-size: 9pt;
                }
                table th, table td {
                    padding: 6px;
                    text-align: left;
                    border-bottom: 1px solid #ddd;
                }
                table th {
                    background: #f5f5f5;
                    font-weight: 600;
                }
                .footer {
                    margin-top: 25px;
                    padding-top: 12px;
                    border-top: 2px solid #000;
                    text-align: center;
                    font-size: 8pt;
                    color: #666;
                }
                .two-column-row {
                    display: flex;
                    justify-content: space-between;
                    margin-bottom: 5px;
                }
                .ocr-note {
                    font-size: 8pt;
                    color: #666;
                    font-style: italic;
                    margin-top: -5px;
                    margin-bottom: 8px;
                }
                @media print {
                    body { padding: 10mm; }
                    .section { page-break-inside: avoid; }
                }
            </style>
        </head>
        <body>
            <!-- Header -->
            <div class="header">
                <h1>VEHICLE PASS APPLICATION</h1>
                <p>Camarines Sur Polytechnic Colleges - GSU Office</p>
            </div>

            <!-- Application Info -->
            <div class="section">
                <div class="two-column-row">
                    <div><strong>Application Number:</strong> <?= esc($application['application_number']) ?></div>
                    <div style="text-align: right;">
                        <span class="status-badge"><?= strtoupper(str_replace('_', ' ', $application['status'])) ?></span>
                        <?php if ($application['status'] === 'approved' && !empty($application['approval_stage'])): ?>
                        <span class="approval-badge" style="margin-left: 5px;"><?= strtoupper(str_replace('_', ' ', $application['approval_stage'])) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="two-column-row">
                    <div><strong>Date Applied:</strong> <?= date('F j, Y', strtotime($application['created_at'])) ?></div>
                    <div style="text-align: right;"><strong>Time:</strong> <?= date('g:i A', strtotime($application['created_at'])) ?></div>
                </div>
                <div class="two-column-row">
                    <div><strong>Applicant Type:</strong> <?= ucfirst($application['applicant_type'] ?? 'student') ?></div>
                    <div style="text-align: right;"><strong>Price:</strong> ₱<?= number_format($application['price'] ?? 0, 2) ?></div>
                </div>
            </div>

            <!-- Member Profile (from student_profiles) -->
            <div class="section">
                <div class="section-title">MEMBER PROFILE</div>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Full Name (Account)</div>
                        <div class="info-value"><?= esc($application['name'] ?? 'N/A') ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Email Address</div>
                        <div class="info-value"><?= esc($application['email'] ?? 'N/A') ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Phone Number</div>
                        <div class="info-value"><?= esc($application['phone'] ?: 'Not provided') ?></div>
                    </div>
                    <?php if (!empty($application['student_id_number'])): ?>
                    <div class="info-item">
                        <div class="info-label">Student ID Number</div>
                        <div class="info-value"><?= esc($application['student_id_number']) ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($application['college'])): ?>
                    <div class="info-item">
                        <div class="info-label">College</div>
                        <div class="info-value"><?= esc($application['college']) ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($application['program'])): ?>
                    <div class="info-item">
                        <div class="info-label">Program</div>
                        <div class="info-value"><?= esc($application['program']) ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Application Information (OCR-Scanned from Driver's License) -->
            <div class="section">
                <div class="section-title">APPLICATION INFORMATION (OCR-SCANNED)</div>
                <p class="ocr-note">Data extracted from submitted driver's license</p>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Full Name (From License)</div>
                        <div class="info-value"><?= esc($application['applicant_name'] ?? 'N/A') ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Date of Birth</div>
                        <div class="info-value"><?= !empty($application['applicant_dob']) ? date('F j, Y', strtotime($application['applicant_dob'])) : 'N/A' ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">License Number</div>
                        <div class="info-value" style="font-family: monospace; font-weight: bold;"><?= esc($application['license_number'] ?? 'N/A') ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">ID Expiration Date</div>
                        <div class="info-value" style="<?= !empty($application['id_expiry']) && strtotime($application['id_expiry']) < time() ? 'color: #dc2626; font-weight: bold;' : '' ?>">
                            <?= !empty($application['id_expiry']) ? date('F j, Y', strtotime($application['id_expiry'])) : 'N/A' ?>
                            <?= !empty($application['id_expiry']) && strtotime($application['id_expiry']) < time() ? ' (EXPIRED)' : '' ?>
                        </div>
                    </div>
                    <?php if (!empty($application['address'])): ?>
                    <div class="info-item" style="grid-column: span 2;">
                        <div class="info-label">Address (From License)</div>
                        <div class="info-value"><?= esc($application['address']) ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Vehicle Information -->
            <div class="section">
                <div class="section-title">VEHICLE INFORMATION</div>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Vehicle Type</div>
                        <div class="info-value">
                            <span class="vehicle-type-badge <?= $printVehicleType === '4_wheel' ? 'four-wheel' : '' ?>">
                                <?= $printVehicleTypeDisplay ?>
                            </span>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Plate Number</div>
                        <div class="info-value"><span class="plate-number"><?= esc($application['plate_number']) ?></span></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Vehicle Manufacturer</div>
                        <div class="info-value"><?= esc($application['vehicle_make']) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Vehicle Model</div>
                        <div class="info-value"><?= esc($application['vehicle_model']) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Vehicle Year</div>
                        <div class="info-value"><?= esc($application['vehicle_year']) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Vehicle Color</div>
                        <div class="info-value"><?= esc($application['vehicle_color']) ?></div>
                    </div>
                    <?php if (!empty($application['sticker_number'])): ?>
                    <div class="info-item">
                        <div class="info-label">Sticker Number</div>
                        <div class="info-value"><span class="sticker-number"><?= esc($application['sticker_number']) ?></span></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Application Timeline -->
            <div class="section">
                <div class="section-title">APPLICATION TIMELINE</div>
                <table>
                    <thead>
                        <tr>
                            <th style="width: 35%;">Event</th>
                            <th style="width: 40%;">Date & Time</th>
                            <th style="width: 25%;">By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Application Submitted</td>
                            <td><?= date('M j, Y \\a\\t g:i A', strtotime($application['created_at'])) ?></td>
                            <td><?= esc($application['name'] ?? 'Applicant') ?></td>
                        </tr>
                        <?php if (!empty($application['reviewed_at'])): ?>
                        <tr>
                            <td>Application Reviewed</td>
                            <td><?= date('M j, Y \\a\\t g:i A', strtotime($application['reviewed_at'])) ?></td>
                            <td><?= esc($reviewedBy['full_name'] ?? $reviewedBy['name'] ?? 'Admin') ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if (!empty($application['approved_at'])): ?>
                        <tr>
                            <td>Application Approved</td>
                            <td><?= date('M j, Y \\a\\t g:i A', strtotime($application['approved_at'])) ?></td>
                            <td><?= esc($approvedBy['full_name'] ?? $approvedBy['name'] ?? 'Admin') ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if (!empty($application['sticker_assigned_at'])): ?>
                        <tr>
                            <td>Sticker Assigned</td>
                            <td><?= date('M j, Y \\a\\t g:i A', strtotime($application['sticker_assigned_at'])) ?></td>
                            <td>GSU Admin</td>
                        </tr>
                        <?php endif; ?>
                        <?php if (!empty($application['payment_completed_at'])): ?>
                        <tr>
                            <td>Payment Completed</td>
                            <td><?= date('M j, Y \\a\\t g:i A', strtotime($application['payment_completed_at'])) ?></td>
                            <td><?= !empty($application['or_number']) ? 'OR#: ' . esc($application['or_number']) : 'Cashier' ?></td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($application['status'] == 'approved' && !empty($application['sticker_number'])): ?>
            <!-- Vehicle Pass Validity -->
            <div class="section">
                <div class="section-title">VEHICLE PASS VALIDITY</div>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Sticker Valid From</div>
                        <div class="info-value">
                            <?= !empty($application['sticker_assigned_at']) ? date('F j, Y', strtotime($application['sticker_assigned_at'])) : 'N/A' ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Sticker Valid Until</div>
                        <div class="info-value" style="<?= $isPrintStickerExpired ? 'color: #dc2626; font-weight: bold;' : 'color: #059669; font-weight: bold;' ?>">
                            <?php if ($printStickerExpiration): ?>
                                <?= date('F j, Y', strtotime($printStickerExpiration)) ?>
                                <?= $isPrintStickerExpired ? ' (EXPIRED)' : '' ?>
                            <?php else: ?>
                                Pending sticker assignment
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Validity Status</div>
                        <div class="info-value">
                            <?php if ($printStickerExpiration): ?>
                                <?php if ($isPrintStickerExpired): ?>
                                    <span style="color: #dc2626; font-weight: bold;">⚠ EXPIRED</span>
                                <?php else: ?>
                                    <span style="color: #059669; font-weight: bold;">✓ ACTIVE (2-Year Policy)</span>
                                <?php endif; ?>
                            <?php else: ?>
                                Pending
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if (!empty($application['or_number'])): ?>
                    <div class="info-item">
                        <div class="info-label">OR Number</div>
                        <div class="info-value" style="font-family: monospace; font-weight: bold;"><?= esc($application['or_number']) ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($application['remarks'])): ?>
            <!-- Remarks -->
            <div class="section">
                <div class="section-title">REMARKS</div>
                <p style="padding: 8px 10px; background: #f9f9f9; border-left: 3px solid #666; font-size: 10pt;"><?= nl2br(esc($application['remarks'])) ?></p>
            </div>
            <?php endif; ?>

            <!-- Footer -->
            <div class="footer">
           
                <p>Printed on: <?= date('F j, Y \\a\\t g:i A') ?></p>
            </div>
        </body>
        </html>
    `;
    
    printWindow.document.write(printContent);
    printWindow.document.close();
    
    // Wait for content to load then print
    printWindow.onload = function() {
        setTimeout(() => {
            printWindow.print();
        }, 250);
    };
}

// Form submission with loading state and debug logging - PREVENT DEFAULT AND USE AJAX
document.getElementById('statusUpdateForm').addEventListener('submit', function(e) {
    e.preventDefault(); // PREVENT DEFAULT FORM SUBMISSION
    
    console.log('🔵 [GSU-DEBUG] Form submit triggered');
    
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    
    // Get form data for debugging
    const formData = new FormData(this);
    const formDataObj = {};
    formData.forEach((value, key) => {
        formDataObj[key] = value;
    });
    
    console.log('🔵 [GSU-DEBUG] Form Data:', JSON.stringify(formDataObj, null, 2));
    console.log('🔵 [GSU-DEBUG] Form Action URL:', this.action);
    console.log('🔵 [GSU-DEBUG] Form Method:', this.method);
    
    // Get CSRF token from meta tag
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const csrfTokenName = document.querySelector('meta[name="csrf-token-name"]').getAttribute('content');
    
    console.log('🔵 [GSU-DEBUG] CSRF Token Name:', csrfTokenName);
    console.log('🔵 [GSU-DEBUG] CSRF Token Value:', csrfToken);
    
    // Add CSRF token to FormData
    formData.append(csrfTokenName, csrfToken);
    
    console.log('🔵 [GSU-DEBUG] Disabling submit button and showing loading state');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Updating...';
    
    // Convert FormData to JSON for AJAX
    const jsonData = {};
    formData.forEach((value, key) => {
        // Handle array fields (resubmit_documents[])
        if (key.endsWith('[]')) {
            const cleanKey = key.replace('[]', '');
            if (!jsonData[cleanKey]) {
                jsonData[cleanKey] = [];
            }
            jsonData[cleanKey].push(value);
        } else {
            jsonData[key] = value;
        }
    });
    
    console.log('🔵 [GSU-DEBUG] Sending AJAX request...');
    
    // Send AJAX request
    fetch(this.action, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(jsonData)
    })
    .then(response => {
        console.log('🔵 [GSU-DEBUG] Response Status:', response.status);
        console.log('🔵 [GSU-DEBUG] Response OK:', response.ok);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        console.log('🔵 [GSU-DEBUG] Response Data:', JSON.stringify(data, null, 2));
        
        if (data.success) {
            console.log('✅ [GSU-DEBUG] Status update successful!');
            console.log('🔵 [GSU-DEBUG] Notification sent:', data.notification_sent || false);
            
            // ========== COMPREHENSIVE NOTIFICATION DEBUGGING ==========
            console.log('🔍 [GSU-DEBUG-NOTIFICATION] ========== ANALYZING NOTIFICATION RESULT ==========');
            console.log('🔍 [GSU-DEBUG-NOTIFICATION] notification_sent value:', data.notification_sent);
            console.log('🔍 [GSU-DEBUG-NOTIFICATION] notification_sent type:', typeof data.notification_sent);
            console.log('🔍 [GSU-DEBUG-NOTIFICATION] Is exactly false?', data.notification_sent === false);
            console.log('🔍 [GSU-DEBUG-NOTIFICATION] Is exactly true?', data.notification_sent === true);
            console.log('🔍 [GSU-DEBUG-NOTIFICATION] Is undefined?', data.notification_sent === undefined);
            console.log('🔍 [GSU-DEBUG-NOTIFICATION] Is null?', data.notification_sent === null);
            
            if (data.notification_sent === false) {
                console.error('❌ [GSU-DEBUG-NOTIFICATION] NOTIFICATION FAILED!');
                console.error('❌ [GSU-DEBUG-NOTIFICATION] Backend returned notification_sent: false');
                console.error('❌ [GSU-DEBUG-NOTIFICATION] This means ComprehensiveNotificationService->notifyStudentVehiclePassUpdate() returned FALSE');
                console.error('❌ [GSU-DEBUG-NOTIFICATION] Possible causes:');
                console.error('  1. SQL syntax error when inserting notification');
                console.error('  2. Model validation failed');
                console.error('  3. Exception thrown in service');
                console.error('  4. Database connection issue');
                console.error('❌ [GSU-DEBUG-NOTIFICATION] ACTION REQUIRED: Check server logs at writable/logs/log-' + new Date().toISOString().split('T')[0] + '.log');
                console.error('❌ [GSU-DEBUG-NOTIFICATION] Look for [COMPREHENSIVE-NOTIFICATION] or [GSU-UPDATE-STATUS] tags');
                console.error('❌ [GSU-DEBUG-NOTIFICATION] Also check database: SELECT * FROM notifications WHERE student_id=8 AND type="vehicle_pass_update"');
            } else if (data.notification_sent === true) {
                console.log('✅ [GSU-DEBUG-NOTIFICATION] NOTIFICATION SUCCESSFUL!');
                console.log('✅ [GSU-DEBUG-NOTIFICATION] Backend confirmed notification was created');
                console.log('✅ [GSU-DEBUG-NOTIFICATION] Verify in database: SELECT * FROM notifications WHERE student_id=8 AND type="vehicle_pass_update" ORDER BY created_at DESC LIMIT 1');
            } else {
                console.warn('⚠️ [GSU-DEBUG-NOTIFICATION] Unexpected notification_sent value:', data.notification_sent);
                console.warn('⚠️ [GSU-DEBUG-NOTIFICATION] Expected true or false, got:', typeof data.notification_sent);
            }
            
            if (data.notification_error) {
                console.error('❌ [GSU-DEBUG] Notification error:', data.notification_error);
            }
            
            // Show success message
            Utils.showToast(data.message || 'Status updated successfully', 'success');
            
            // Close modal
            closeStatusModal();
            
            // Reload page after short delay to show updated status
            setTimeout(() => {
                console.log('🔵 [GSU-DEBUG] Reloading page to show updated status...');
                window.location.reload();
            }, 1500);
        } else {
            console.log('❌ [GSU-DEBUG] Update failed:', data.message);
            Utils.showToast(data.message || 'Failed to update status', 'error');
            
            // Re-enable submit button
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    })
    .catch(error => {
        console.error('❌ [GSU-DEBUG] Error occurred:', error);
        console.error('❌ [GSU-DEBUG] Error stack:', error.stack);
        Utils.showToast('Failed to update status: ' + error.message, 'error');
        
        // Re-enable submit button
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
});

// Show success/error messages
<?php if (session()->getFlashdata('success')): ?>
    Utils.showToast('<?= addslashes(session()->getFlashdata('success')) ?>', 'success');
<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>
    Utils.showToast('<?= addslashes(session()->getFlashdata('error')) ?>', 'error');
<?php endif; ?>

// Close modals with Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeDocumentModal();
        closeStatusModal();
        closeConsentModal();
        closeEditStickerModal();
    }
});

/**
 * Show consent reason modal
 */
function showConsentReasonModal(applicationId) {
    if (!applicationId) {
        Utils.showToast('No application selected', 'error');
        return;
    }
    
    // Set application ID and clear previous reason
    document.getElementById('consentApplicationId').value = applicationId;
    document.getElementById('consentReasonInput').value = '';
    
    // Show the consent reason modal
    document.getElementById('consentReasonModal').classList.remove('hidden');
    
    // Focus on textarea
    setTimeout(() => {
        document.getElementById('consentReasonInput').focus();
    }, 100);
}

/**
 * Close consent modal
 */
function closeConsentModal() {
    document.getElementById('consentReasonModal').classList.add('hidden');
}

/**
 * Submit consent request
 */
function submitConsentRequest() {
    console.log('🔵 [GSU-CONSENT-DEBUG] ========== CONSENT REQUEST STARTED ==========');
    
    const applicationId = document.getElementById('consentApplicationId').value;
    const reason = document.getElementById('consentReasonInput').value.trim();
    
    console.log('🔵 [GSU-CONSENT-DEBUG] Application ID:', applicationId);
    console.log('🔵 [GSU-CONSENT-DEBUG] Reason:', reason);
    console.log('🔵 [GSU-CONSENT-DEBUG] Reason length:', reason.length);
    
    // Reason is now optional - no validation required
    console.log('✅ [GSU-CONSENT-DEBUG] Validation passed (reason is optional)');
    
    // Show loading state
    const submitBtn = document.getElementById('consentSubmitBtn');
    const originalBtnText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Sending Request...';
    
    Utils.showToast('Sending consent request...', 'info');
    
    const requestUrl = `<?= base_url('gsu/vehicle-pass/request-edit-consent') ?>/${applicationId}`;
    console.log('🔵 [GSU-CONSENT-DEBUG] Request URL:', requestUrl);
    
    const requestBody = JSON.stringify({ reason: reason });
    console.log('🔵 [GSU-CONSENT-DEBUG] Request Body:', requestBody);
    
    console.log('🔵 [GSU-CONSENT-DEBUG] Sending fetch request...');
    
    // Send request to backend
    fetch(requestUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        },
        body: requestBody
    })
    .then(response => {
        console.log('🔵 [GSU-CONSENT-DEBUG] Response received');
        console.log('🔵 [GSU-CONSENT-DEBUG] Response status:', response.status);
        console.log('🔵 [GSU-CONSENT-DEBUG] Response statusText:', response.statusText);
        console.log('🔵 [GSU-CONSENT-DEBUG] Response ok:', response.ok);
        console.log('🔵 [GSU-CONSENT-DEBUG] Response headers:', [...response.headers.entries()]);
        
        if (!response.ok) {
            console.error('❌ [GSU-CONSENT-DEBUG] HTTP Error:', response.status, response.statusText);
        }
        
        return response.json();
    })
    .then(data => {
        console.log('🔵 [GSU-CONSENT-DEBUG] ========== RESPONSE DATA RECEIVED ==========');
        console.log('🔵 [GSU-CONSENT-DEBUG] Full response:', JSON.stringify(data, null, 2));
        console.log('🔵 [GSU-CONSENT-DEBUG] Success:', data.success);
        console.log('🔵 [GSU-CONSENT-DEBUG] Message:', data.message);
        console.log('🔵 [GSU-CONSENT-DEBUG] Error:', data.error);
        
        // Restore button state
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnText;
        console.log('🔵 [GSU-CONSENT-DEBUG] Button state restored');
        
        if (data.success) {
            console.log('✅ [GSU-CONSENT-DEBUG] SUCCESS! Consent request sent');
            
            // Close the consent reason modal
            closeConsentModal();
            console.log('🔵 [GSU-CONSENT-DEBUG] Modal closed');
            
            // Show success message
            Utils.showToast(data.message || 'Consent request sent successfully!', 'success');
            console.log('🔵 [GSU-CONSENT-DEBUG] Success toast shown');
            
            // Reload page after short delay to show updated status
            console.log('🔵 [GSU-CONSENT-DEBUG] Scheduling page reload in 1.5s...');
            setTimeout(() => {
                console.log('🔵 [GSU-CONSENT-DEBUG] Reloading page now...');
                window.location.reload();
            }, 1500);
        } else {
            console.error('❌ [GSU-CONSENT-DEBUG] FAILED! Backend returned success=false');
            console.error('❌ [GSU-CONSENT-DEBUG] Error message:', data.error || data.message);
            
            Utils.showToast(data.error || data.message || 'Failed to send consent request', 'error');
            console.log('🔵 [GSU-CONSENT-DEBUG] Error toast shown');
        }
    })
    .catch(error => {
        console.error('❌ [GSU-CONSENT-DEBUG] ========== EXCEPTION CAUGHT ==========');
        console.error('❌ [GSU-CONSENT-DEBUG] Error type:', error.name);
        console.error('❌ [GSU-CONSENT-DEBUG] Error message:', error.message);
        console.error('❌ [GSU-CONSENT-DEBUG] Error stack:', error.stack);
        
        // Restore button state
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnText;
        
        Utils.showToast('Network error: ' + error.message, 'error');
        console.error('❌ [GSU-CONSENT-DEBUG] Network error toast shown');
    });
    
    console.log('🔵 [GSU-CONSENT-DEBUG] Fetch request initiated (waiting for response)...');
}

/**
 * Cancel consent request
 */
function cancelConsentRequest(applicationId) {
    if (!applicationId) {
        Utils.showToast('No application selected', 'error');
        return;
    }
    
    // Confirm cancellation
    if (!confirm('Are you sure you want to cancel the consent request? The student will not be notified of the cancellation.')) {
        return;
    }
    
    Utils.showToast('Cancelling consent request...', 'info');
    
    // Send request to backend
    fetch(`<?= base_url('gsu/vehicle-pass/cancel-consent-request') ?>/${applicationId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success message
            Utils.showToast(data.message || 'Consent request cancelled successfully!', 'success');
            
            // Reload page after short delay
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            Utils.showToast(data.error || 'Failed to cancel consent request', 'error');
        }
    })
    .catch(error => {
        console.error('Error cancelling consent request:', error);
        Utils.showToast('Network error: ' + error.message, 'error');
    });
}

// Sticker Proof Verification Functions
function showRejectProofModal(applicationId) {
    document.getElementById('rejectProofModal').classList.remove('hidden');
    document.getElementById('rejectProofForm').dataset.applicationId = applicationId;
}

function closeRejectProofModal() {
    document.getElementById('rejectProofModal').classList.add('hidden');
    document.getElementById('rejectProofForm').reset();
}

// Approve sticker proof
async function approveStickerProof(applicationId) {
    console.log('🟢 [APPROVE-PROOF] ========== FUNCTION CALLED ==========');
    console.log('🟢 [APPROVE-PROOF] Application ID:', applicationId);
    
    if (!confirm('Are you sure you want to approve this sticker placement proof? This will fully approve the application.')) {
        console.log('🟡 [APPROVE-PROOF] User cancelled confirmation');
        return;
    }
    
    console.log('✅ [APPROVE-PROOF] User confirmed approval');

    try {
        const url = '<?= base_url('gsu/vehicle-pass/verify-sticker-proof') ?>';
        const requestBody = {
            application_id: applicationId,
            action: 'approve',
            notes: 'Sticker placement verified and approved'
        };
        
        console.log('🟢 [APPROVE-PROOF] Request URL:', url);
        console.log('🟢 [APPROVE-PROOF] Request Body:', JSON.stringify(requestBody, null, 2));
        console.log('🟢 [APPROVE-PROOF] Sending fetch request...');
        
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(requestBody)
        });
        
        console.log('🟢 [APPROVE-PROOF] Response received');
        console.log('🟢 [APPROVE-PROOF] Response Status:', response.status);
        console.log('🟢 [APPROVE-PROOF] Response OK:', response.ok);
        console.log('🟢 [APPROVE-PROOF] Response Headers:', [...response.headers.entries()]);
        
        // Get raw response text first
        const responseText = await response.text();
        console.log('🟢 [APPROVE-PROOF] Raw Response Text:', responseText);
        console.log('🟢 [APPROVE-PROOF] Response Text Length:', responseText.length);
        console.log('🟢 [APPROVE-PROOF] First 200 chars:', responseText.substring(0, 200));
        
        // Try to parse as JSON
        console.log('🟢 [APPROVE-PROOF] Attempting to parse JSON...');
        let result;
        try {
            result = JSON.parse(responseText);
            console.log('✅ [APPROVE-PROOF] JSON parsed successfully');
            console.log('🟢 [APPROVE-PROOF] Parsed Result:', JSON.stringify(result, null, 2));
        } catch (jsonError) {
            console.error('❌ [APPROVE-PROOF] JSON PARSE ERROR!');
            console.error('❌ [APPROVE-PROOF] Error:', jsonError.message);
            console.error('❌ [APPROVE-PROOF] Error Stack:', jsonError.stack);
            console.error('❌ [APPROVE-PROOF] Response was NOT valid JSON');
            console.error('❌ [APPROVE-PROOF] This indicates server returned HTML error page');
            console.error('❌ [APPROVE-PROOF] Full response text:', responseText);
            throw new Error('Server returned invalid JSON. Response: ' + responseText.substring(0, 500));
        }

        if (result.success) {
            console.log('✅ [APPROVE-PROOF] SUCCESS! Proof approved');
            console.log('🟢 [APPROVE-PROOF] Success Message:', result.message);
            Utils.showToast(result.message || 'Proof approved successfully!', 'success');
            console.log('🟢 [APPROVE-PROOF] Reloading page in 1.5s...');
            setTimeout(() => {
                console.log('🟢 [APPROVE-PROOF] Reloading now...');
                window.location.reload();
            }, 1500);
        } else {
            console.error('❌ [APPROVE-PROOF] Backend returned success=false');
            console.error('❌ [APPROVE-PROOF] Error Message:', result.message);
            Utils.showToast(result.message || 'Failed to approve proof', 'error');
        }
    } catch (error) {
        console.error('❌ [APPROVE-PROOF] ========== EXCEPTION CAUGHT ==========');
        console.error('❌ [APPROVE-PROOF] Error Name:', error.name);
        console.error('❌ [APPROVE-PROOF] Error Message:', error.message);
        console.error('❌ [APPROVE-PROOF] Error Stack:', error.stack);
        console.error('❌ [APPROVE-PROOF] Full Error Object:', error);
        Utils.showToast('An error occurred: ' + error.message, 'error');
    }
    
    console.log('🟢 [APPROVE-PROOF] ========== FUNCTION ENDED ==========');
}

// Handle reject proof form submission
document.getElementById('rejectProofForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const applicationId = this.dataset.applicationId;
    const formData = new FormData(this);
    
    // Get selected documents
    const reuploadDocs = [];
    formData.getAll('reupload_documents[]').forEach(doc => {
        reuploadDocs.push(doc);
    });
    
    if (reuploadDocs.length === 0) {
        Utils.showToast('Please select at least one document to reupload', 'error');
        return;
    }
    
    const reason = formData.get('reupload_reason');
    if (!reason || reason.trim() === '') {
        Utils.showToast('Please provide a reason for the reupload request', 'error');
        return;
    }
    
    const submitBtn = document.getElementById('submitRejectProof');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Sending...';
    
    try {
        const response = await fetch('<?= base_url('gsu/vehicle-pass/verify-sticker-proof') ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                application_id: applicationId,
                action: 'reject',
                notes: reason,
                reupload_documents: reuploadDocs,
                reupload_reason: reason
            })
        });

        const result = await response.json();

        if (result.success) {
            Utils.showToast(result.message || 'Reupload request sent successfully!', 'success');
            closeRejectProofModal();
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            Utils.showToast(result.message || 'Failed to send reupload request', 'error');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    } catch (error) {
        console.error('Error rejecting proof:', error);
        Utils.showToast('An error occurred: ' + error.message, 'error');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    }
});

// Close modal on escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeRejectProofModal();
    }
});

// Close modal on outside click
document.getElementById('rejectProofModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeRejectProofModal();
    }
});

/**
 * Update existing resubmission request
 * Opens the status modal with current resubmission data pre-populated
 */
function updateResubmissionRequest(applicationId) {
    console.log('🔵 [GSU-DEBUG] updateResubmissionRequest called for application:', applicationId);
    
    // Use the existing updateStatus function but with 'rejected' status
    // This will pre-populate the form with existing resubmission data
    updateStatus(applicationId, 'rejected');
    
    // Update modal title to indicate this is an update
    setTimeout(() => {
        const modalTitle = document.getElementById('statusModalTitle');
        modalTitle.textContent = 'Update Resubmission Request';
        modalTitle.innerHTML = '<i class="fas fa-edit mr-2"></i>Update Resubmission Request';
        console.log('🔵 [GSU-DEBUG] Modal title updated to "Update Resubmission Request"');
    }, 100);
}

/**
 * Show edit sticker modal
 */
function showEditStickerModal(applicationId, currentSticker) {
    console.log('🟢 [EDIT-STICKER] Opening modal for application:', applicationId);
    console.log('🟢 [EDIT-STICKER] Current sticker:', currentSticker);
    
    if (!applicationId || !currentSticker) {
        Utils.showToast('Missing application data', 'error');
        return;
    }
    
    // Set values
    document.getElementById('editStickerApplicationId').value = applicationId;
    document.getElementById('currentStickerNumber').value = currentSticker;
    document.getElementById('newStickerNumber').value = '';
    
    // Show modal
    document.getElementById('editStickerModal').classList.remove('hidden');
    
    // Focus on input
    setTimeout(() => {
        document.getElementById('newStickerNumber').focus();
    }, 100);
}

/**
 * Close edit sticker modal
 */
function closeEditStickerModal() {
    document.getElementById('editStickerModal').classList.add('hidden');
    document.getElementById('newStickerNumber').value = '';
}

/**
 * Submit sticker update
 */
function submitStickerUpdate() {
    console.log('🟢 [EDIT-STICKER] Submit function called');
    
    const applicationId = document.getElementById('editStickerApplicationId').value;
    const currentSticker = document.getElementById('currentStickerNumber').value;
    const newSticker = document.getElementById('newStickerNumber').value.trim();
    
    console.log('🟢 [EDIT-STICKER] Application ID:', applicationId);
    console.log('🟢 [EDIT-STICKER] Current sticker:', currentSticker);
    console.log('🟢 [EDIT-STICKER] New sticker:', newSticker);
    
    // Validation
    if (!newSticker) {
        Utils.showToast('Please enter a new sticker number', 'error');
        document.getElementById('newStickerNumber').focus();
        return;
    }
    
    if (newSticker === currentSticker) {
        Utils.showToast('New sticker number must be different from current', 'error');
        document.getElementById('newStickerNumber').focus();
        return;
    }
    
    // Confirm update
    if (!confirm(`Are you sure you want to change the sticker number from "${currentSticker}" to "${newSticker}"?`)) {
        return;
    }
    
    // Show loading state
    const submitBtn = document.getElementById('editStickerSubmitBtn');
    const originalBtnText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Updating...';
    
    Utils.showToast('Updating sticker number...', 'info');
    
    const requestUrl = `<?= base_url('gsu/vehicle-pass/update-sticker-number') ?>/${applicationId}`;
    console.log('🟢 [EDIT-STICKER] Request URL:', requestUrl);
    
    const requestBody = JSON.stringify({ 
        new_sticker_number: newSticker 
    });
    console.log('🟢 [EDIT-STICKER] Request body:', requestBody);
    
    // Send request
    fetch(requestUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        },
        body: requestBody
    })
    .then(response => {
        console.log('🟢 [EDIT-STICKER] Response status:', response.status);
        console.log('🟢 [EDIT-STICKER] Response ok:', response.ok);
        console.log('🟢 [EDIT-STICKER] Response headers:', Object.fromEntries(response.headers.entries()));
        
        // Clone response to read text first
        return response.clone().text().then(text => {
            console.log('🟢 [EDIT-STICKER] Raw response text:', text);
            console.log('🟢 [EDIT-STICKER] Response text length:', text.length);
            console.log('🟢 [EDIT-STICKER] First 500 chars:', text.substring(0, 500));
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            // Try to parse as JSON
            try {
                const jsonData = JSON.parse(text);
                console.log('✅ [EDIT-STICKER] Successfully parsed JSON:', jsonData);
                return jsonData;
            } catch (parseError) {
                console.error('❌ [EDIT-STICKER] JSON parse error:', parseError.message);
                console.error('❌ [EDIT-STICKER] Failed text was:', text);
                throw new Error('Server returned invalid JSON: ' + parseError.message);
            }
        });
    })
    .then(data => {
        console.log('🟢 [EDIT-STICKER] Response data:', JSON.stringify(data, null, 2));
        
        // Restore button state
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnText;
        
        if (data.success) {
            console.log('✅ [EDIT-STICKER] SUCCESS! Sticker updated');
            
            // Close modal
            closeEditStickerModal();
            
            // Show success message
            Utils.showToast(data.message || 'Sticker number updated successfully!', 'success');
            
            // Reload page after short delay
            setTimeout(() => {
                console.log('🟢 [EDIT-STICKER] Reloading page...');
                window.location.reload();
            }, 1500);
        } else {
            console.error('❌ [EDIT-STICKER] Update failed:', data.message);
            Utils.showToast(data.message || 'Failed to update sticker number', 'error');
        }
    })
    .catch(error => {
        console.error('❌ [EDIT-STICKER] Error:', error.message);
        console.error('❌ [EDIT-STICKER] Error stack:', error.stack);
        
        // Restore button state
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnText;
        
        Utils.showToast('Network error: ' + error.message, 'error');
    });
}

// sendToCashier function REMOVED - GSU Admin should not have access to cashier queue functions
// This functionality is only available in Admin views

// Print styles
const printStyles = `
    @media print {
        .fixed, button, nav { display: none !important; }
        .space-y-6 > * { margin-bottom: 1rem !important; }
        .rounded-xl { border-radius: 0.5rem !important; }
        .shadow-sm { box-shadow: none !important; }
        body { background: white !important; }
        .bg-gradient-to-r { background: #f8fafc !important; }
    }
`;
document.head.insertAdjacentHTML('beforeend', `<style>${printStyles}</style>`);
</script>
<?= $this->endSection() ?>