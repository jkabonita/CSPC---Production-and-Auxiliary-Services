<?= $this->extend('layouts/gsu_admin/main_layout') ?>

<?= $this->section('page_title') ?>Vehicle Pass Applications<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="p-6">
    <!-- Page Header -->
    <div class="staff-page-heading flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6">
        <div>
            <h1 class="text-title-lg font-bold text-black mb-2">
                <i class="fas fa-car text-primary mr-3"></i>Vehicle Pass Applications
            </h1>
            <p class="text-bodydark">Manage and review vehicle pass applications from members</p>
        </div>
        <div class="flex items-center space-x-3 mt-4 sm:mt-0">
            <!-- Real-time Status Indicator -->
            <div id="vehicle-pass-realtime-status" class="flex items-center space-x-1 px-3 py-2 bg-gray-2 rounded-lg">
                <div class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></div>
                <span class="text-xs text-green-600 font-medium">Live</span>
            </div>
            <div id="vehicle-pass-refresh-indicator" class="w-2 h-2 bg-blue-400 rounded-full animate-pulse hidden"></div>
            <span id="vehicle-pass-last-updated" class="text-xs text-bodydark">Updated just now</span>
            <button onclick="refreshVehiclePassData()" class="text-xs text-primary hover:text-primary/80 px-2 py-1 rounded border border-primary/20 hover:bg-primary/5 transition-colors" title="Manual refresh">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
            <button onclick="showParkingPolicyModal()" 
                    class="inline-flex items-center px-3 py-2 bg-gray-2 text-bodydark rounded-lg hover:bg-stroke transition-colors duration-200" title="View Parking Policy">
                <i class="fas fa-file-alt mr-1"></i>Policy
            </button>
            <a href="<?= base_url('gsu/vehicle-pass/statistics') ?>" 
               class="inline-flex items-center px-4 py-2 bg-gray-2 text-bodydark rounded-lg hover:bg-stroke transition-colors duration-200">
                <i class="fas fa-chart-bar mr-2"></i>Analytics
            </a>
            <a href="<?= base_url('gsu/vehicle-pass/export') ?>" 
               class="inline-flex items-center px-4 py-2 bg-meta-3 text-white rounded-lg hover:bg-green-600 transition-colors duration-200">
                <i class="fas fa-download mr-2"></i>Export Data
            </a>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">
        <!-- Total Applications -->
        <div class="bg-white rounded-xl p-4 shadow-card border border-stroke hover:shadow-default transition-shadow duration-200" data-stat="total">
            <div class="flex items-center">
                <div class="w-12 h-12 bg-bodydark bg-opacity-10 rounded-lg flex items-center justify-center mr-3">
                    <i class="fas fa-clipboard-list text-bodydark text-lg"></i>
                </div>
                <div>
                    <p class="text-title-md font-bold text-black" id="stat-total"><?= $statistics['total_applications'] ?></p>
                    <p class="text-sm text-bodydark">Total</p>
                </div>
            </div>
        </div>

        <!-- Pending Review -->
        <div class="bg-white rounded-xl p-4 shadow-card border border-stroke hover:shadow-default transition-shadow duration-200 <?= $statistics['pending'] > 0 ? 'ring-2 ring-meta-6 ring-opacity-20' : '' ?>" data-stat="pending">
            <div class="flex items-center">
                <div class="w-12 h-12 bg-meta-6 bg-opacity-10 rounded-lg flex items-center justify-center mr-3">
                    <i class="fas fa-clock text-meta-6 text-lg"></i>
                </div>
                <div>
                    <p class="text-title-md font-bold text-black" id="stat-pending"><?= $statistics['pending'] ?></p>
                    <p class="text-sm text-bodydark">Pending</p>
                    <?php if ($statistics['pending'] > 0): ?>
                        <p class="text-xs text-meta-6 font-medium">Action Required</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Under Review -->
        <div class="bg-white rounded-xl p-4 shadow-card border border-stroke hover:shadow-default transition-shadow duration-200" data-stat="under_review">
            <div class="flex items-center">
                <div class="w-12 h-12 bg-meta-5 bg-opacity-10 rounded-lg flex items-center justify-center mr-3">
                    <i class="fas fa-search text-meta-5 text-lg"></i>
                </div>
                <div>
                    <p class="text-title-md font-bold text-black" id="stat-under_review"><?= $statistics['under_review'] ?></p>
                    <p class="text-sm text-bodydark">Under Review</p>
                </div>
            </div>
        </div>

        <!-- Approved -->
        <div class="bg-white rounded-xl p-4 shadow-card border border-stroke hover:shadow-default transition-shadow duration-200" data-stat="approved">
            <div class="flex items-center">
                <div class="w-12 h-12 bg-meta-3 bg-opacity-10 rounded-lg flex items-center justify-center mr-3">
                    <i class="fas fa-check-circle text-meta-3 text-lg"></i>
                </div>
                <div>
                    <p class="text-title-md font-bold text-black" id="stat-approved"><?= $statistics['approved'] ?></p>
                    <p class="text-sm text-bodydark">Approved</p>
                </div>
            </div>
        </div>

        <!-- Rejected -->
        <div class="bg-white rounded-xl p-4 shadow-card border border-stroke hover:shadow-default transition-shadow duration-200" data-stat="rejected">
            <div class="flex items-center">
                <div class="w-12 h-12 bg-meta-1 bg-opacity-10 rounded-lg flex items-center justify-center mr-3">
                    <i class="fas fa-times-circle text-meta-1 text-lg"></i>
                </div>
                <div>
                    <p class="text-title-md font-bold text-black" id="stat-rejected"><?= $statistics['rejected'] ?></p>
                    <p class="text-sm text-bodydark">Rejected</p>
                </div>
            </div>
        </div>

        <!-- Cancelled/Expired -->
        <div class="bg-white rounded-xl p-4 shadow-card border border-stroke hover:shadow-default transition-shadow duration-200" data-stat="inactive">
            <div class="flex items-center">
                <div class="w-12 h-12 bg-bodydark2 bg-opacity-10 rounded-lg flex items-center justify-center mr-3">
                    <i class="fas fa-calendar-times text-bodydark2 text-lg"></i>
                </div>
                <div>
                    <p class="text-title-md font-bold text-black" id="stat-inactive"><?= ($statistics['cancelled'] ?? 0) + ($statistics['expired'] ?? 0) ?></p>
                    <p class="text-sm text-bodydark">Inactive</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Tabs and Search Section -->
    <div class="bg-white rounded-xl shadow-card border border-stroke mb-6">
        <!-- Status Tabs -->
        <div class="border-b border-stroke">
            <nav class="flex space-x-8 px-6 py-4" aria-label="Tabs">
                <button type="button" onclick="filterApplications('all', 'status')" 
                   class="status-tab active border-primary text-primary whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm transition-colors duration-200" data-status="all">
                    <i class="fas fa-list mr-2"></i>All Applications
                    <span class="inline-flex items-center justify-center w-6 h-6 ml-2 text-xs font-medium bg-gray-100 text-gray-800 rounded-full">
                        <?= $statistics['total_applications'] ?>
                    </span>
                </button>
                
                <button type="button" onclick="filterApplications('pending', 'status')" 
                   class="status-tab border-transparent text-bodydark hover:text-black hover:border-gray-300 whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm transition-colors duration-200" data-status="pending">
                    <i class="fas fa-clock mr-2"></i>Pending Review
                    <?php if ($statistics['pending'] > 0): ?>
                        <span class="inline-flex items-center justify-center w-6 h-6 ml-2 text-xs font-medium bg-meta-6 text-white rounded-full animate-pulse">
                            <?= $statistics['pending'] ?>
                        </span>
                    <?php else: ?>
                        <span class="inline-flex items-center justify-center w-6 h-6 ml-2 text-xs font-medium bg-gray-100 text-gray-800 rounded-full">
                            0
                        </span>
                    <?php endif; ?>
                </button>
                
                <button type="button" onclick="filterApplications('under_review', 'status')" 
                   class="status-tab border-transparent text-bodydark hover:text-black hover:border-gray-300 whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm transition-colors duration-200" data-status="under_review">
                    <i class="fas fa-search mr-2"></i>Under Review
                    <span class="inline-flex items-center justify-center w-6 h-6 ml-2 text-xs font-medium bg-gray-100 text-gray-800 rounded-full">
                        <?= $statistics['under_review'] ?>
                    </span>
                </button>
                
                <button type="button" onclick="filterApplications('approved', 'status')" 
                   class="status-tab border-transparent text-bodydark hover:text-black hover:border-gray-300 whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm transition-colors duration-200" data-status="approved">
                    <i class="fas fa-check-circle mr-2"></i>Approved
                    <span class="inline-flex items-center justify-center w-6 h-6 ml-2 text-xs font-medium bg-gray-100 text-gray-800 rounded-full">
                        <?= $statistics['approved'] ?>
                    </span>
                </button>
                
                <button type="button" onclick="filterApplications('rejected', 'status')" 
                   class="status-tab border-transparent text-bodydark hover:text-black hover:border-gray-300 whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm transition-colors duration-200" data-status="rejected">
                    <i class="fas fa-times-circle mr-2"></i>Rejected
                    <span class="inline-flex items-center justify-center w-6 h-6 ml-2 text-xs font-medium bg-gray-100 text-gray-800 rounded-full">
                        <?= $statistics['rejected'] ?>
                    </span>
                </button>
            </nav>
        </div>
        
        <!-- Applicant Type Tabs -->
        <div class="border-b border-stroke bg-gray-50">
            <nav class="flex space-x-6 px-6 py-3" aria-label="Applicant Types">
                <button type="button" onclick="filterApplications('all', 'type')" 
                   class="type-tab active text-primary font-semibold text-sm font-medium transition-colors duration-200" data-type="all">
                    <i class="fas fa-users mr-2"></i>All Types
                </button>
                
                <button type="button" onclick="filterApplications('student', 'type')" 
                   class="type-tab text-bodydark hover:text-black text-sm font-medium transition-colors duration-200" data-type="student">
                    <i class="fas fa-user-graduate mr-2"></i>Students
                </button>
                
                <button type="button" onclick="filterApplications('employee', 'type')" 
                   class="type-tab text-bodydark hover:text-black text-sm font-medium transition-colors duration-200" data-type="employee">
                    <i class="fas fa-user-tie mr-2"></i>Employees
                </button>
                
                <button type="button" onclick="filterApplications('visitor', 'type')" 
                   class="type-tab text-bodydark hover:text-black text-sm font-medium transition-colors duration-200" data-type="visitor">
                    <i class="fas fa-user-friends mr-2"></i>Visitors
                </button>
            </nav>
        </div>
        
        <!-- Search Section -->
        <div class="p-6">
            <div class="flex flex-col sm:flex-row gap-4">
                <div class="flex-1">
                    <label class="block text-sm font-medium text-black mb-2">Search Applications</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-search text-bodydark2"></i>
                        </div>
                        <input type="text" 
                               id="searchInput"
                               oninput="applyUnifiedSearch()" 
                               class="w-full pl-10 pr-4 py-3 bg-white border border-stroke rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" 
                               placeholder="Search by name, email, application number, plate number, sticker number...">
                    </div>
                </div>
                
                <div class="flex items-end space-x-2">
                    <button type="button" 
                            onclick="clearUnifiedSearch()"
                            class="px-4 py-3 bg-gray-2 text-bodydark rounded-lg hover:bg-stroke transition-colors duration-200 font-medium" 
                            title="Clear search">
                        <i class="fas fa-times mr-2"></i>Clear
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Applications Table -->
    <div class="bg-white rounded-xl shadow-card border border-stroke overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-2 border-b border-stroke">
                    <tr>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-black">Application</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-black">Applicant</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-black">Vehicle Details</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-black">Sticker Number</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-black">Status</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-black">Date Applied</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-black">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stroke">
                    <?php if (empty($applications)): ?>
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center">
                                <div class="text-center">
                                    <i class="fas fa-inbox text-6xl text-bodydark2 mb-4"></i>
                                    <h3 class="text-lg font-semibold text-black mb-2">No Applications Found</h3>
                                    <p class="text-bodydark">No vehicle pass applications match your current filters</p>
                                    <?php if (!empty($currentFilters['status']) || !empty($currentFilters['applicant_type']) || !empty($currentFilters['search'])): ?>
                                        <p class="text-sm text-bodydark2 mt-2">Try adjusting your filters to see more results</p>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($applications as $app): ?>
                            <tr class="application-row hover:bg-gray-2 transition-colors duration-200" 
                                data-status="<?= esc($app['status']) ?>" 
                                data-type="<?= esc($app['applicant_type']) ?>"
                                data-searchable="<?= esc(strtolower(($app['applicant_name'] ?? '') . ' ' . $app['name'] . ' ' . $app['email'] . ' ' . $app['application_number'] . ' ' . $app['plate_number'] . ' ' . ($app['sticker_number'] ?? '') . ' ' . $app['vehicle_make'] . ' ' . $app['vehicle_model'] . ' ' . $app['vehicle_year'] . ' ' . $app['vehicle_color'])) ?>">
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-primary"><?= esc($app['application_number']) ?></div>
                                    <!-- Vehicle pass number removed as per requirements -->
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-black"><?= esc($app['applicant_name'] ?? $app['name']) ?></div>
                                    <div class="text-sm text-bodydark"><?= esc($app['email']) ?></div>
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-primary bg-opacity-10 text-primary mt-1">
                                        <?= ucfirst($app['applicant_type']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <?php 
                                    $vType = $app['vehicle_type'] ?? 'motorcycle';
                                    $vTypeIcon = $vType === '4_wheel' ? 'fa-car' : 'fa-motorcycle';
                                    $vTypeClass = $vType === '4_wheel' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800';
                                    $vTypeLabel = $vType === '4_wheel' ? '4W' : 'MC';
                                    ?>
                                    <div class="font-semibold text-black">
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-xs font-medium <?= $vTypeClass ?> mr-1" title="<?= $vType === '4_wheel' ? '4-Wheel Vehicle' : 'Motorcycle' ?>">
                                            <i class="fas <?= $vTypeIcon ?> mr-1"></i><?= $vTypeLabel ?>
                                        </span>
                                        <?= esc($app['vehicle_make']) ?> <?= esc($app['vehicle_model']) ?>
                                    </div>
                                    <div class="text-sm text-bodydark"><?= esc($app['vehicle_year']) ?> • <?= esc($app['vehicle_color']) ?></div>
                                    <div class="inline-flex items-center px-2 py-1 bg-black text-white rounded text-xs font-medium mt-1">
                                        <?= esc($app['plate_number']) ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <?php if (!empty($app['sticker_number'])): ?>
                                        <div class="inline-flex items-center px-3 py-1 bg-green-100 text-green-800 rounded-lg font-medium">
                                            <i class="fas fa-tag mr-2"></i>
                                            <?= esc($app['sticker_number']) ?>
                                        </div>
                                        <?php if (!empty($app['sticker_assigned_at'])): ?>
                                            <?php 
                                            // Calculate validity (2 years from assignment)
                                            $indexStickerValidUntil = !empty($app['sticker_valid_until']) 
                                                ? $app['sticker_valid_until'] 
                                                : date('Y-m-d', strtotime($app['sticker_assigned_at'] . ' +2 years'));
                                            $isIndexExpired = strtotime($indexStickerValidUntil) < time();
                                            $indexDaysLeft = ceil((strtotime($indexStickerValidUntil) - time()) / 86400);
                                            ?>
                                            <div class="text-xs text-bodydark mt-1">
                                                Assigned: <?= date('M j, Y', strtotime($app['sticker_assigned_at'])) ?>
                                            </div>
                                            <div class="text-xs mt-1">
                                                <?php if ($isIndexExpired): ?>
                                                    <span class="text-red-600"><i class="fas fa-exclamation-triangle mr-1"></i>Expired</span>
                                                <?php elseif ($indexDaysLeft <= 30): ?>
                                                    <span class="text-amber-600"><i class="fas fa-clock mr-1"></i>Expires in <?= $indexDaysLeft ?> days</span>
                                                <?php else: ?>
                                                    <span class="text-green-600">Valid until <?= date('M j, Y', strtotime($indexStickerValidUntil)) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-3 py-1 bg-gray-100 text-gray-600 rounded-lg text-sm">
                                            <i class="fas fa-minus mr-2"></i>
                                            Not Assigned
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4">
                                    <?php if ($app['status'] === 'approved'): ?>
                                        <?php
                                        // For approved status, show ONLY approval stage badge (no generic "Approved")
                                        $approvalConfig = match($app['approval_stage'] ?? 'pending') {
                                            'partially_approved' => ['bg-yellow-500 text-white', 'hourglass-half', 'Partially Approved'],
                                            'fully_approved' => ['bg-green-600 text-white', 'check-double', 'Fully Approved'],
                                            default => ['bg-blue-600 text-white', 'clock', 'Approved (Pending Submission of Proof)']
                                        };
                                        ?>
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium <?= $approvalConfig[0] ?>">
                                            <i class="fas fa-<?= $approvalConfig[1] ?> mr-2"></i>
                                            <?= $approvalConfig[2] ?>
                                        </span>
                                    <?php else: ?>
                                    <?php
                                    // For other statuses, show regular status badge with optimized colors (no white text on light backgrounds)
                                    $statusConfig = match($app['status']) {
                                    'pending' => ['bg-amber-500 text-black', 'clock', 'Pending'],
                                    'under_review' => ['bg-blue-500 text-white', 'search', 'Under Review'],
                                    'rejected' => ['bg-red-600 text-white', 'times-circle', 'Rejected'],
                                    'cancelled' => ['bg-orange-600 text-white', 'ban', 'Cancelled'],
                                    'expired' => ['bg-gray-500 text-white', 'calendar-times', 'Expired'],
                                    default => ['bg-gray-500 text-white', 'question', ucfirst(str_replace('_', ' ', $app['status']))]
                                    };
                                        ?>
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium <?= $statusConfig[0] ?>">
                                            <i class="fas fa-<?= $statusConfig[1] ?> mr-2"></i>
                                            <?= $statusConfig[2] ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm font-medium text-black"><?= date('M j, Y', strtotime($app['created_at'])) ?></div>
                                    <div class="text-xs text-bodydark"><?= date('g:i A', strtotime($app['created_at'])) ?></div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center space-x-2">
                                        <a href="<?= base_url('gsu/vehicle-pass/view/' . $app['id']) ?>" 
                                           class="inline-flex items-center px-3 py-1.5 bg-primary bg-opacity-10 text-primary rounded-lg hover:bg-primary hover:text-white transition-colors duration-200"
                                           title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination would go here if needed -->
</div>

<!-- Status Update Modal -->
<div id="statusUpdateModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-xl shadow-card p-6 w-full max-w-md mx-4">
        <div class="flex items-center mb-4">
            <div class="w-10 h-10 bg-primary bg-opacity-10 rounded-lg flex items-center justify-center mr-3">
                <i class="fas fa-edit text-primary"></i>
            </div>
            <h3 class="text-title-sm font-semibold text-black" id="modalTitle">Update Application Status</h3>
        </div>
        
        <form id="statusUpdateForm" method="POST" action="<?= base_url('gsu/vehicle-pass/update-status') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="application_id" id="statusApplicationId">
            <input type="hidden" name="status" id="statusValue">
            
            <div class="bg-primary bg-opacity-10 border border-primary border-opacity-20 rounded-lg p-4 mb-4">
                <div class="flex items-center">
                    <i class="fas fa-info-circle text-primary mr-2"></i>
                    <p class="text-sm text-primary">You are about to update the status of this vehicle pass application.</p>
                </div>
            </div>
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-black mb-2">Remarks (Optional)</label>
                <textarea name="remarks" 
                          class="w-full px-3 py-2 bg-white border border-stroke rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" 
                          rows="3" 
                          placeholder="Add any remarks or notes about this status update..."></textarea>
            </div>
            
            <div class="flex space-x-3">
                <button type="button" 
                        onclick="hideStatusModal()" 
                        class="flex-1 px-4 py-2.5 text-bodydark bg-gray-2 rounded-lg hover:bg-stroke font-medium transition-colors duration-200">
                    Cancel
                </button>
                <button type="submit" 
                        class="flex-1 px-4 py-2.5 bg-primary text-white rounded-lg hover:bg-primary/90 font-medium transition-colors duration-200">
                    Update Status
                </button>
            </div>
        </form>
    </div>
</div>

<!-- CSPC Parking Policy Modal -->
<div id="parkingPolicyModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-4xl max-h-[90vh] overflow-hidden mx-4">
        <!-- Header -->
        <div class="bg-gradient-to-r from-primary to-blue-600 px-6 py-4 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <i class="fas fa-file-alt text-white text-xl"></i>
                <div>
                    <h2 class="text-lg font-bold text-white">CSPC Internal Parking Policy</h2>
                    <p class="text-white/80 text-sm">Vehicle Pass Management Guidelines</p>
                </div>
            </div>
            <button onclick="hideParkingPolicyModal()" class="text-white hover:text-gray-200 p-2 rounded-lg hover:bg-white/10 transition-colors">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        
        <!-- Content -->
        <div class="p-6 overflow-y-auto max-h-[calc(90vh-140px)]">
            <!-- Sticker Color Classification -->
            <div class="mb-6">
                <h3 class="text-lg font-bold text-black mb-3 flex items-center">
                    <i class="fas fa-palette text-primary mr-2"></i>Sticker Color Classification
                </h3>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2">
                    <div class="flex items-center space-x-2 p-2 bg-gray-50 rounded-lg">
                        <span class="w-4 h-4 rounded bg-blue-600"></span>
                        <span class="text-sm font-medium">Blue - Employee 4W</span>
                    </div>
                    <div class="flex items-center space-x-2 p-2 bg-gray-50 rounded-lg">
                        <span class="w-4 h-4 rounded bg-green-500"></span>
                        <span class="text-sm font-medium">Green - Student 4W</span>
                    </div>
                    <div class="flex items-center space-x-2 p-2 bg-gray-50 rounded-lg">
                        <span class="w-4 h-4 rounded bg-red-500"></span>
                        <span class="text-sm font-medium">Red - Employee MC</span>
                    </div>
                    <div class="flex items-center space-x-2 p-2 bg-gray-50 rounded-lg">
                        <span class="w-4 h-4 rounded bg-yellow-500"></span>
                        <span class="text-sm font-medium">Yellow - Student MC</span>
                    </div>
                    <div class="flex items-center space-x-2 p-2 bg-gray-50 rounded-lg">
                        <span class="w-4 h-4 rounded bg-orange-500"></span>
                        <span class="text-sm font-medium">Orange - Visitor</span>
                    </div>
                </div>
            </div>

            <!-- Collapsible Policy Sections -->
            <div class="space-y-2">
                <!-- Purpose & Coverage -->
                <div class="border border-stroke rounded-lg overflow-hidden">
                    <button onclick="togglePolicySection('purpose')" class="w-full px-4 py-3 bg-gray-50 hover:bg-gray-100 flex items-center justify-between text-left transition-colors">
                        <span class="font-semibold text-black"><i class="fas fa-bullseye text-primary mr-2"></i>Purpose & Coverage</span>
                        <i id="purpose-icon" class="fas fa-chevron-down text-bodydark transition-transform"></i>
                    </button>
                    <div id="purpose" class="hidden px-4 py-3 text-sm text-bodydark bg-white">
                        <p class="mb-2">This policy establishes guidelines for the registration, issuance, and use of vehicle pass stickers within CSPC premises.</p>
                        <p><strong>Applies to:</strong> All students, employees, and authorized visitors who wish to bring vehicles (motorcycles or four-wheeled) into CSPC campus grounds.</p>
                    </div>
                </div>

                <!-- Requirements -->
                <div class="border border-stroke rounded-lg overflow-hidden">
                    <button onclick="togglePolicySection('requirements')" class="w-full px-4 py-3 bg-gray-50 hover:bg-gray-100 flex items-center justify-between text-left transition-colors">
                        <span class="font-semibold text-black"><i class="fas fa-clipboard-list text-primary mr-2"></i>Requirements</span>
                        <i id="requirements-icon" class="fas fa-chevron-down text-bodydark transition-transform"></i>
                    </button>
                    <div id="requirements" class="hidden px-4 py-3 text-sm text-bodydark bg-white">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <p class="font-semibold text-black mb-1">Students:</p>
                                <ul class="list-disc list-inside space-y-1">
                                    <li>Valid student ID</li>
                                    <li>Official Receipt (OR)</li>
                                    <li>Certificate of Registration (CR)</li>
                                    <li>Driver's License (if applicable)</li>
                                </ul>
                            </div>
                            <div>
                                <p class="font-semibold text-black mb-1">Employees:</p>
                                <ul class="list-disc list-inside space-y-1">
                                    <li>Valid employee ID</li>
                                    <li>Official Receipt (OR)</li>
                                    <li>Certificate of Registration (CR)</li>
                                    <li>Driver's License</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Issuance & Display -->
                <div class="border border-stroke rounded-lg overflow-hidden">
                    <button onclick="togglePolicySection('issuance')" class="w-full px-4 py-3 bg-gray-50 hover:bg-gray-100 flex items-center justify-between text-left transition-colors">
                        <span class="font-semibold text-black"><i class="fas fa-tag text-primary mr-2"></i>Issuance & Display</span>
                        <i id="issuance-icon" class="fas fa-chevron-down text-bodydark transition-transform"></i>
                    </button>
                    <div id="issuance" class="hidden px-4 py-3 text-sm text-bodydark bg-white">
                        <ul class="list-disc list-inside space-y-1">
                            <li>Stickers issued by GSU after document verification</li>
                            <li>Must be displayed on front windshield (4-wheel) or front body (motorcycle)</li>
                            <li>Stickers are non-transferable between vehicles</li>
                            <li>Lost/damaged stickers require immediate reporting to GSU</li>
                        </ul>
                    </div>
                </div>

                <!-- Validity Period -->
                <div class="border border-stroke rounded-lg overflow-hidden">
                    <button onclick="togglePolicySection('validity')" class="w-full px-4 py-3 bg-gray-50 hover:bg-gray-100 flex items-center justify-between text-left transition-colors">
                        <span class="font-semibold text-black"><i class="fas fa-calendar-alt text-primary mr-2"></i>Validity Period</span>
                        <i id="validity-icon" class="fas fa-chevron-down text-bodydark transition-transform"></i>
                    </button>
                    <div id="validity" class="hidden px-4 py-3 text-sm text-bodydark bg-white">
                        <ul class="list-disc list-inside space-y-1">
                            <li><strong>Students:</strong> Valid for one academic year (must renew each enrollment)</li>
                            <li><strong>Employees:</strong> Valid for one calendar year</li>
                            <li><strong>Visitors:</strong> Valid for specified date/period only</li>
                            <li>Renewal required 30 days before expiration</li>
                        </ul>
                    </div>
                </div>

                <!-- General Rules -->
                <div class="border border-stroke rounded-lg overflow-hidden">
                    <button onclick="togglePolicySection('rules')" class="w-full px-4 py-3 bg-gray-50 hover:bg-gray-100 flex items-center justify-between text-left transition-colors">
                        <span class="font-semibold text-black"><i class="fas fa-gavel text-primary mr-2"></i>General Rules</span>
                        <i id="rules-icon" class="fas fa-chevron-down text-bodydark transition-transform"></i>
                    </button>
                    <div id="rules" class="hidden px-4 py-3 text-sm text-bodydark bg-white">
                        <ul class="list-disc list-inside space-y-1">
                            <li>Maximum speed limit: 20 km/h within campus</li>
                            <li>Park only in designated areas</li>
                            <li>Follow all traffic signs and security personnel instructions</li>
                            <li>No overnight parking without prior approval</li>
                            <li>Vehicles subject to inspection at entry/exit points</li>
                        </ul>
                    </div>
                </div>

                <!-- Violations -->
                <div class="border border-stroke rounded-lg overflow-hidden">
                    <button onclick="togglePolicySection('violations')" class="w-full px-4 py-3 bg-gray-50 hover:bg-gray-100 flex items-center justify-between text-left transition-colors">
                        <span class="font-semibold text-black"><i class="fas fa-exclamation-triangle text-meta-1 mr-2"></i>Violations & Penalties</span>
                        <i id="violations-icon" class="fas fa-chevron-down text-bodydark transition-transform"></i>
                    </button>
                    <div id="violations" class="hidden px-4 py-3 text-sm text-bodydark bg-white">
                        <ul class="list-disc list-inside space-y-1">
                            <li><strong>1st Offense:</strong> Written warning</li>
                            <li><strong>2nd Offense:</strong> Suspension of vehicle pass (1 week)</li>
                            <li><strong>3rd Offense:</strong> Revocation of vehicle pass for the semester/year</li>
                            <li><strong>Serious Violations:</strong> Immediate revocation and disciplinary action</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="px-6 py-4 bg-gray-50 border-t border-stroke flex justify-between items-center">
            <p class="text-xs text-bodydark">General Services Unit - Vehicle Pass Management</p>
            <button onclick="hideParkingPolicyModal()" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors font-medium">
                I Understand
            </button>
        </div>
    </div>
</div>

<!-- Toast Notifications -->

<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script>
// ========================
// Parking Policy Modal Functions
// ========================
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
        document.body.style.overflow = '';
    }
}

function togglePolicySection(sectionId) {
    const section = document.getElementById(sectionId);
    const icon = document.getElementById(sectionId + '-icon');
    
    if (section && icon) {
        if (section.classList.contains('hidden')) {
            section.classList.remove('hidden');
            icon.classList.add('rotate-180');
        } else {
            section.classList.add('hidden');
            icon.classList.remove('rotate-180');
        }
    }
}

// Close policy modal with click outside or Escape key
document.addEventListener('DOMContentLoaded', function() {
    const policyModal = document.getElementById('parkingPolicyModal');
    if (policyModal) {
        policyModal.addEventListener('click', function(e) {
            if (e.target === policyModal) {
                hideParkingPolicyModal();
            }
        });
    }
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        hideParkingPolicyModal();
    }
});

// ========================
// Current filter state
// ========================
let currentFilters = {
    status: 'all',
    type: 'all',
    search: ''
};

// Disable real-time updates when user is actively searching
let searchInProgress = false;
let searchTimeout = null;

// Filter applications by status or type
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
        document.querySelectorAll('.status-tab').forEach(tab => {
            tab.classList.remove('active', 'border-primary', 'text-primary', 'border-meta-6', 'text-meta-6', 
                               'border-meta-5', 'text-meta-5', 'border-meta-3', 'text-meta-3', 'border-meta-1', 'text-meta-1');
            tab.classList.add('border-transparent', 'text-bodydark', 'hover:text-black', 'hover:border-gray-300');
        });
        
        // Activate selected tab
        const activeTab = document.querySelector(`[data-status="${value}"]`);
        if (activeTab) {
            activeTab.classList.remove('border-transparent', 'text-bodydark', 'hover:text-black', 'hover:border-gray-300');
            activeTab.classList.add('active');
            
            // Apply specific colors based on status
            switch(value) {
                case 'pending':
                    activeTab.classList.add('border-meta-6', 'text-meta-6');
                    break;
                case 'under_review':
                    activeTab.classList.add('border-meta-5', 'text-meta-5');
                    break;
                case 'approved':
                    activeTab.classList.add('border-meta-3', 'text-meta-3');
                    break;
                case 'rejected':
                    activeTab.classList.add('border-meta-1', 'text-meta-1');
                    break;
                default:
                    activeTab.classList.add('border-primary', 'text-primary');
            }
        }
    } else if (filterType === 'type') {
        // Update type tabs
        document.querySelectorAll('.type-tab').forEach(tab => {
            tab.classList.remove('active', 'text-primary', 'font-semibold');
            tab.classList.add('text-bodydark', 'hover:text-black');
        });
        
        // Activate selected tab
        const activeTab = document.querySelector(`[data-type="${value}"]`);
        if (activeTab) {
            activeTab.classList.remove('text-bodydark', 'hover:text-black');
            activeTab.classList.add('active', 'text-primary', 'font-semibold');
        }
    }
}

// Apply all filters (status, type, and unified search)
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
        
        // Type filter
        if (currentFilters.type !== 'all' && showRow) {
            const rowType = row.getAttribute('data-type');
            if (rowType !== currentFilters.type) {
                showRow = false;
            }
        }
        
        // Unified search filter (includes sticker number now)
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

// Apply unified search filter (replaces both applySearchFilter and applyStickerFilter)
function applyUnifiedSearch() {
    const searchInput = document.getElementById('searchInput');
    currentFilters.search = searchInput.value.trim();
    
    // Set search in progress flag to prevent real-time updates from interfering
    searchInProgress = true;
    
    // Clear existing timeout
    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }
    
    // Set timeout to clear search flag after user stops typing
    searchTimeout = setTimeout(() => {
        searchInProgress = false;
    }, 3000); // 3 seconds after user stops typing
    
    applyAllFilters();
}

// Clear unified search (replaces clearSearch)
function clearUnifiedSearch() {
    const searchInput = document.getElementById('searchInput');
    searchInput.value = '';
    currentFilters.search = '';
    searchInProgress = false;
    
    if (searchTimeout) {
        clearTimeout(searchTimeout);
        searchTimeout = null;
    }
    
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
                <td colspan="7" class="px-6 py-12 text-center">
                    <div class="text-center">
                        <i class="fas fa-inbox text-6xl text-bodydark2 mb-4"></i>
                        <h3 class="text-lg font-semibold text-black mb-2">No Applications Found</h3>
                        <p class="text-bodydark">No vehicle pass applications match your current filters</p>
                        <p class="text-sm text-bodydark2 mt-2">Try adjusting your filters to see more results</p>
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

// Status update functions (existing)
function updateStatus(applicationId, status) {
    document.getElementById('statusApplicationId').value = applicationId;
    document.getElementById('statusValue').value = status;
    
    // Update modal title based on status
    const statusText = status.charAt(0).toUpperCase() + status.slice(1).replace('_', ' ');
    document.getElementById('modalTitle').textContent = `${statusText} Application`;
    
    // Show modal
    document.getElementById('statusUpdateModal').classList.remove('hidden');
}

function hideStatusModal() {
    document.getElementById('statusUpdateModal').classList.add('hidden');
}

// Form submission with AJAX (prevent default HTML form submission)
document.getElementById('statusUpdateForm').addEventListener('submit', function(e) {
    e.preventDefault(); // CRITICAL: Prevent default form submission
    
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Updating...';
    
    // Get form data
    const formData = new FormData(this);
    const data = Object.fromEntries(formData);
    
    // Get CSRF token
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const csrfName = document.querySelector('meta[name="csrf-token-name"]')?.getAttribute('content');
    
    if (csrfToken && csrfName) {
        data[csrfName] = csrfToken;
    }
    
    // Send AJAX request
    fetch(this.action, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(data)
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(result => {
        if (result.success) {
            if (window.Utils && window.Utils.showToast) {
                window.Utils.showToast(result.message || 'Status updated successfully!', 'success');
            }
            hideStatusModal();
            // Reload page to reflect changes
            setTimeout(() => window.location.reload(), 1000);
        } else {
            if (window.Utils && window.Utils.showToast) {
                window.Utils.showToast(result.message || 'Failed to update status', 'error');
            }
            // Re-enable submit button on error
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    })
    .catch(error => {
        console.error('Error updating status:', error);
        if (window.Utils && window.Utils.showToast) {
            window.Utils.showToast('An error occurred. Please try again.', 'error');
        }
        // Re-enable submit button on error
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
});

// Close modal with Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        hideStatusModal();
    }
});

// Close modal when clicking outside
document.getElementById('statusUpdateModal').addEventListener('click', function(e) {
    if (e.target === this) {
        hideStatusModal();
    }
});

// Show success/error messages
<?php if (session()->getFlashdata('success')): ?>
    window.Utils.showToast('<?= addslashes(session()->getFlashdata('success')) ?>', 'success');
<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>
    window.Utils.showToast('<?= addslashes(session()->getFlashdata('error')) ?>', 'error');
<?php endif; ?>

// Global function for real-time table refresh (called by main layout)
let vehiclePassUpdateInterval;
let lastVehiclePassUpdate = Date.now();

// Initialize real-time updates for vehicle pass page
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 GSU Vehicle Pass Management initializing real-time features...');
    
    // Start real-time updates
    startVehiclePassRealTimeUpdates();
    
    console.log('✨ GSU Vehicle Pass Management loaded with real-time updates');
});

function startVehiclePassRealTimeUpdates() {
    // Start real-time polling every 10 seconds for vehicle pass page
    vehiclePassUpdateInterval = setInterval(function() {
        refreshVehiclePassData();
    }, 30000);
    
    console.log('✨ Vehicle Pass real-time updates started - checking every 10 seconds');
}

function refreshVehiclePassData() {
    if (document.hidden || window.StaffShell?.isEditing() || refreshVehiclePassData.busy) return;
    // Skip refresh if user is actively searching to prevent search results from disappearing
    if (searchInProgress) {
        console.log('🔍 Skipping refresh - user is actively searching');
        return;
    }
    
    refreshVehiclePassData.busy = true;
    const refreshIndicator = document.getElementById('vehicle-pass-refresh-indicator');
    const statusIndicator = document.getElementById('vehicle-pass-realtime-status');
    
    if (refreshIndicator) {
        refreshIndicator.classList.remove('hidden');
    }
    
    console.log('🔄 Fetching vehicle pass data update...', new Date().toLocaleTimeString());
    
    // Include current filter in the request
    const currentFilter = currentFilters.status || 'all';
    const url = `<?= base_url('gsu/api/vehicle-pass-applications') ?>?lastUpdate=${Math.floor(lastVehiclePassUpdate / 1000)}&status=${currentFilter}`;
    
    console.log('🌐 Fetching from URL:', url);
    
    fetch(url, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/json'
        },
        cache: 'no-cache'
    })
    .then(response => {
        console.log('📡 Vehicle Pass API Response status:', response.status);
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        console.log('📊 Vehicle Pass data received:', data);
        if (data.success) {
            // Update statistics
            updateVehiclePassStatistics(data.statistics);
            
            // Update connection status
            updateVehiclePassConnectionStatus(true);
            
            // Only update applications table if not searching and with fresh data
            if (data.applications && !searchInProgress && !currentFilters.search) {
                updateVehiclePassApplicationsList(data.applications);
            }
            
            updateVehiclePassLastUpdatedTime();
            lastVehiclePassUpdate = Date.now();
            
            console.log('✅ Vehicle Pass data updated successfully');
        } else {
            console.warn('⚠️ Vehicle Pass API returned error:', data.message);
            updateVehiclePassConnectionStatus(false, data.message);
        }
    })
    .catch(error => {
        console.error('❌ Vehicle Pass update failed:', error);
        updateVehiclePassConnectionStatus(false, error.message);
        
        if (refreshIndicator) {
            refreshIndicator.style.backgroundColor = '#ef4444';
            setTimeout(() => {
                refreshIndicator.style.backgroundColor = '';
            }, 2000);
        }
    })
    .finally(() => {
        refreshVehiclePassData.busy = false;
        if (refreshIndicator) {
            refreshIndicator.classList.add('hidden');
        }
    });
}

function updateVehiclePassConnectionStatus(isConnected, errorMessage = null) {
    const statusElement = document.getElementById('vehicle-pass-realtime-status');
    const statusDot = statusElement?.querySelector('.w-2.h-2');
    const statusText = statusElement?.querySelector('span');
    
    if (statusElement && statusDot && statusText) {
        if (isConnected) {
            statusDot.className = 'w-2 h-2 bg-green-400 rounded-full animate-pulse';
            statusText.className = 'text-xs text-green-600 font-medium';
            statusText.textContent = 'Live';
            statusElement.title = 'Real-time updates active';
        } else {
            statusDot.className = 'w-2 h-2 bg-red-400 rounded-full animate-ping';
            statusText.className = 'text-xs text-red-600 font-medium';
            statusText.textContent = 'Offline';
            statusElement.title = errorMessage || 'Connection failed';
        }
    }
}

function updateVehiclePassLastUpdatedTime() {
    const lastUpdatedElement = document.getElementById('vehicle-pass-last-updated');
    if (lastUpdatedElement) {
        const now = new Date();
        lastUpdatedElement.textContent = `Updated ${now.toLocaleTimeString()}`;
    }
}

function updateVehiclePassApplicationsList(applications) {
    console.log('🔄 Updating vehicle pass applications list with', applications.length, 'records');
    
    // Check if we have a filter to determine if we should update the table
    const currentFilter = currentFilters.status || 'all';
    
    // Only update if we're showing all applications
    const shouldUpdateTable = currentFilter === 'all';
    
    if (shouldUpdateTable) {
        console.log('📋 Updating applications table with real-time data');
        
        // Get the table body
        const tbody = document.querySelector('tbody');
        if (!tbody) {
            console.warn('⚠️ Table body not found');
            return;
        }
        
        // Clear existing rows
        const existingRows = tbody.querySelectorAll('.application-row');
        existingRows.forEach(row => row.remove());
        
        // If we have applications, add them
        if (applications.length > 0) {
            applications.forEach(app => {
                const row = createApplicationRow(app);
                tbody.appendChild(row);
            });
            
            // Re-apply current filters
            applyAllFilters();
            
            console.log('✅ Applications table updated successfully');
        } else {
            // No applications - show empty state
            console.log('📭 No applications to display');
            updateEmptyState(0);
        }
    }
    
    // Check for new applications since last update
    const newApplicationsCount = applications.filter(app => {
        const appDate = new Date(app.created_at);
        const lastUpdate = new Date(lastVehiclePassUpdate);
        return appDate > lastUpdate && app.status === 'pending';
    }).length;
    
    if (newApplicationsCount > 0) {
        console.log('🔔 Found', newApplicationsCount, 'new applications');
        
        // Show notification about new applications
        if (window.Utils && window.Utils.showToast) {
            window.Utils.showToast(
                `${newApplicationsCount} new vehicle pass application${newApplicationsCount > 1 ? 's' : ''} received`, 
                'info', 
                5000
            );
        }
        
        // Add visual indicator for refresh needed
        const refreshButton = document.querySelector('[onclick="refreshVehiclePassData()"]');
        if (refreshButton) {
            refreshButton.classList.add('animate-pulse', 'bg-blue-50');
            setTimeout(() => {
                refreshButton.classList.remove('animate-pulse', 'bg-blue-50');
            }, 5000);
        }
    }
}

// Helper function to create application row HTML
function createApplicationRow(app) {
    const row = document.createElement('tr');
    row.className = 'application-row hover:bg-gray-2 transition-colors duration-200';
    row.setAttribute('data-status', app.status || 'pending');
    row.setAttribute('data-type', app.applicant_type || 'student');
    // Enhanced searchable data including all relevant fields
    const searchableData = [
        app.name || app.student_name || '',
        app.email || app.student_email || '',
        app.application_number || '',
        app.plate_number || '',
        app.sticker_number || '',
        app.vehicle_make || '',
        app.vehicle_model || '',
        app.vehicle_year || '',
        app.vehicle_color || ''
    ].join(' ').toLowerCase();
    row.setAttribute('data-searchable', searchableData);
    
    const statusConfig = getStatusConfig(app.status || 'pending');
    
    row.innerHTML = `
        <td class="px-6 py-4">
            <div class="font-semibold text-primary">${escapeHtml(app.application_number || 'N/A')}</div>
        </td>
        <td class="px-6 py-4">
            <div class="font-semibold text-black">${escapeHtml(app.name || app.student_name || 'N/A')}</div>
            <div class="text-sm text-bodydark">${escapeHtml(app.email || app.student_email || 'N/A')}</div>
            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-primary bg-opacity-10 text-primary mt-1">
                ${(app.applicant_type || 'student').charAt(0).toUpperCase() + (app.applicant_type || 'student').slice(1)}
            </span>
        </td>
        <td class="px-6 py-4">
            ${(() => {
                const vType = app.vehicle_type || 'motorcycle';
                const vTypeIcon = vType === '4_wheel' ? 'fa-car' : 'fa-motorcycle';
                const vTypeClass = vType === '4_wheel' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800';
                const vTypeLabel = vType === '4_wheel' ? '4W' : 'MC';
                const vTypeTitle = vType === '4_wheel' ? '4-Wheel Vehicle' : 'Motorcycle';
                return `
                    <div class="font-semibold text-black">
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-xs font-medium ${vTypeClass} mr-1" title="${vTypeTitle}">
                            <i class="fas ${vTypeIcon} mr-1"></i>${vTypeLabel}
                        </span>
                        ${escapeHtml((app.vehicle_make || '') + ' ' + (app.vehicle_model || ''))}
                    </div>
                `;
            })()}
            <div class="text-sm text-bodydark">${escapeHtml((app.vehicle_year || '') + ' • ' + (app.vehicle_color || ''))}</div>
            <div class="inline-flex items-center px-2 py-1 bg-black text-white rounded text-xs font-medium mt-1">
                ${escapeHtml(app.plate_number || 'N/A')}
            </div>
        </td>
        <td class="px-6 py-4">
            ${app.sticker_number ? `
                <div class="inline-flex items-center px-3 py-1 bg-green-100 text-green-800 rounded-lg font-medium">
                    <i class="fas fa-tag mr-2"></i>
                    ${escapeHtml(app.sticker_number)}
                </div>
                ${app.sticker_assigned_at ? `
                    <div class="text-xs text-bodydark mt-1">
                        Assigned: ${formatDate(app.sticker_assigned_at)}
                    </div>
                ` : ''}
            ` : `
                <span class="inline-flex items-center px-3 py-1 bg-gray-100 text-gray-600 rounded-lg text-sm">
                    <i class="fas fa-minus mr-2"></i>
                    Not Assigned
                </span>
            `}
        </td>
        <td class="px-6 py-4">
            ${app.status === 'approved' ? `
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium ${
                    app.approval_stage === 'fully_approved' ? 'bg-green-600 text-white' : 
                    app.approval_stage === 'partially_approved' ? 'bg-yellow-500 text-white' : 'bg-gray-400 text-white'
                }">
                    <i class="fas fa-${
                        app.approval_stage === 'fully_approved' ? 'check-double' : 
                        app.approval_stage === 'partially_approved' ? 'hourglass-half' : 'clock'
                    } mr-2"></i>
                    ${
                        app.approval_stage === 'fully_approved' ? 'Fully Approved' : 
                        app.approval_stage === 'partially_approved' ? 'Partially Approved' : 
                        'Approved (Pending Submission of Proof)'
                    }
                </span>
            ` : `
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium ${statusConfig.class}">
                    <i class="fas fa-${statusConfig.icon} mr-2"></i>
                    ${statusConfig.text}
                </span>
            `}
        </td>
        <td class="px-6 py-4">
            <div class="text-sm font-medium text-black">${formatDate(app.created_at)}</div>
            <div class="text-xs text-bodydark">${formatTime(app.created_at)}</div>
        </td>
        <td class="px-6 py-4">
            <div class="flex items-center space-x-2">
                <a href="<?= base_url('gsu/vehicle-pass/view/') ?>${app.id}" 
                   class="inline-flex items-center px-3 py-1.5 bg-primary bg-opacity-10 text-primary rounded-lg hover:bg-primary hover:text-white transition-colors duration-200"
                   title="View Details">
                    <i class="fas fa-eye"></i>
                </a>
                ${createActionButtons(app)}
            </div>
        </td>
    `;
    
    return row;
}

// Helper functions for row creation
function getStatusConfig(status) {
    // Optimized colors for visibility (no white text on light backgrounds)
    const configs = {
        'pending': { class: 'bg-amber-500 text-black', icon: 'clock', text: 'Pending' },
        'under_review': { class: 'bg-blue-500 text-white', icon: 'search', text: 'Under Review' },
        'approved': { class: 'bg-green-600 text-white', icon: 'check-circle', text: 'Approved' },
        'rejected': { class: 'bg-red-600 text-white', icon: 'times-circle', text: 'Rejected' },
        'cancelled': { class: 'bg-orange-600 text-white', icon: 'ban', text: 'Cancelled' },
        'expired': { class: 'bg-gray-500 text-white', icon: 'calendar-times', text: 'Expired' }
    };
    return configs[status] || configs['pending'];
}

function createActionButtons(app) {
    // Only show view button - all approval/rejection actions removed
    return '';
}

function escapeHtml(text) {
    if (!text) return 'N/A';
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, function(m) { return map[m]; });
}

function formatDate(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
}

function formatTime(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
}

window.refreshVehiclePassTable = function() {
    console.log('🔄 Manual refresh of vehicle pass table requested...');
    
    // Show loading indicator
    const tableContainer = document.querySelector('.bg-white.rounded-xl.shadow-card.border.border-stroke.overflow-hidden');
    const loadingIndicator = document.createElement('div');
    loadingIndicator.id = 'table-refresh-indicator';
    loadingIndicator.className = 'absolute top-4 right-4 bg-blue-500 text-white px-3 py-2 rounded-lg text-sm font-medium z-10 flex items-center';
    loadingIndicator.innerHTML = '<i class="fas fa-sync-alt animate-spin mr-2"></i>Updating...';
    
    if (tableContainer) {
        tableContainer.style.position = 'relative';
        tableContainer.appendChild(loadingIndicator);
    }
    
    // Refresh data immediately, then reload if necessary
    refreshVehiclePassData();
    
    // For major updates, reload the page
    setTimeout(() => {
        if (document.getElementById('table-refresh-indicator')) {
            window.location.reload();
        }
    }, 2000);
};

// Global function for updating statistics cards (called by main layout)
window.updateVehiclePassStatistics = function(stats) {
    window.StaffShell?.updateCounts(stats);
    console.log('📊 Updating vehicle pass statistics...', stats);
    
    // Update statistics cards if they exist
    const statsMap = {
        total: stats.total || stats.total_applications || 0,
        pending: stats.pending || 0,
        under_review: stats.under_review || 0,
        approved: stats.approved || 0,
        rejected: stats.rejected || 0,
        inactive: (stats.cancelled || 0) + (stats.expired || 0)
    };
    
    // Update each statistics card with animation
    Object.keys(statsMap).forEach(key => {
        const element = document.getElementById(`stat-${key}`);
        if (element) {
            const currentValue = parseInt(element.textContent) || 0;
            const newValue = statsMap[key];
            
            if (newValue !== currentValue) {
                // Add animation for changed values
                element.classList.add('transform', 'scale-110', 'text-primary');
                
                // Update the value with animation
                animateCounterValue(element, currentValue, newValue, 800);
                
                // Remove animation classes
                setTimeout(() => {
                    element.classList.remove('transform', 'scale-110', 'text-primary');
                }, 800);
            }
        }
    });
    
    // Update tab badges
    updateTabBadges(statsMap);
    
    // Update pending applications highlight
    const pendingCard = document.querySelector('[data-stat="pending"]');
    if (pendingCard) {
        if (statsMap.pending > 0) {
            pendingCard.classList.add('ring-2', 'ring-meta-6', 'ring-opacity-20');
        } else {
            pendingCard.classList.remove('ring-2', 'ring-meta-6', 'ring-opacity-20');
        }
    }
};

function animateCounterValue(element, start, end, duration) {
    const startTime = performance.now();
    
    function updateValue(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);
        
        const currentValue = Math.floor(start + (end - start) * progress);
        element.textContent = currentValue;
        
        if (progress < 1) {
            requestAnimationFrame(updateValue);
        }
    }
    
    requestAnimationFrame(updateValue);
}

// Cleanup on page unload
window.addEventListener('beforeunload', function() {
    if (vehiclePassUpdateInterval) {
        clearInterval(vehiclePassUpdateInterval);
    }
});

// Enhanced global function for updating statistics cards (replaces the old version)
window.updateVehiclePassStatistics = function(stats) {
    window.StaffShell?.updateCounts(stats);
    console.log('📊 Enhanced updating vehicle pass statistics...', stats);
    
    // Update statistics cards if they exist (using the enhanced version above)
    const statsMap = {
        total: stats.total || stats.total_applications || 0,
        pending: stats.pending || 0,
        under_review: stats.under_review || 0,
        approved: stats.approved || 0,
        rejected: stats.rejected || 0,
        inactive: (stats.cancelled || 0) + (stats.expired || 0)
    };
    
    // Update each statistics card with animation
    Object.keys(statsMap).forEach(key => {
        const element = document.getElementById(`stat-${key}`);
        if (element) {
            const currentValue = parseInt(element.textContent) || 0;
            const newValue = statsMap[key];
            
            if (newValue !== currentValue) {
                // Add animation for changed values
                element.classList.add('transform', 'scale-110', 'text-primary');
                
                // Update the value with animation
                animateCounterValue(element, currentValue, newValue, 800);
                
                // Remove animation classes
                setTimeout(() => {
                    element.classList.remove('transform', 'scale-110', 'text-primary');
                }, 800);
            }
        }
    });
    
    // Update tab badges
    updateTabBadges(statsMap);
    
    // Update pending applications highlight
    const pendingCard = document.querySelector('[data-stat="pending"]');
    if (pendingCard) {
        if (statsMap.pending > 0) {
            pendingCard.classList.add('ring-2', 'ring-meta-6', 'ring-opacity-20');
        } else {
            pendingCard.classList.remove('ring-2', 'ring-meta-6', 'ring-opacity-20');
        }
    }
};

// Legacy support for the old function name (for backward compatibility)
window.updateVehiclePassStatistics = window.updateVehiclePassStatistics;

function updateTabBadges(stats) {
    // Update status tab badges
    const tabBadges = {
        'all': stats.total || 0,
        'pending': stats.pending || 0,
        'under_review': stats.under_review || 0,
        'approved': stats.approved || 0,
        'rejected': stats.rejected || 0
    };
    
    Object.keys(tabBadges).forEach(status => {
        const tab = document.querySelector(`[data-status="${status}"]`);
        if (tab) {
            const badge = tab.querySelector('.inline-flex.items-center.justify-center');
            if (badge) {
                const currentValue = parseInt(badge.textContent) || 0;
                const newValue = tabBadges[status];
                
                if (newValue !== currentValue) {
                    badge.textContent = newValue;
                    
                    // Add animation for pending applications
                    if (status === 'pending' && newValue > currentValue) {
                        badge.classList.add('animate-pulse');
                        setTimeout(() => {
                            badge.classList.remove('animate-pulse');
                        }, 3000);
                    }
                }
            }
        }
    });
}

console.log('✨ GSU Vehicle Pass Management loaded with client-side filtering and real-time refresh capability');
</script>
<?= $this->endSection() ?>