<?= $this->extend('layouts/gsu_admin/dashboard_layout') ?>

<?= $this->section('dashboard_content') ?>
<div class="p-6">
    <!-- Welcome & Quick Actions Section -->
    <div class="mb-8">
        <div class="bg-gradient-to-r from-primary via-gsu-blue to-gsu-accent rounded-2xl p-8 text-white shadow-xl">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 items-center">
                <!-- Left Side: Welcome Info -->
                <div>
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-white/20 backdrop-blur-sm rounded-xl flex items-center justify-center mr-4">
                            <i class="fas fa-shield-alt text-white text-xl"></i>
                        </div>
                        <div>
                            <h1 class="text-2xl font-bold mb-1">Welcome, <?= esc($gsu_admin['name'] ?? 'Administrator') ?></h1>
                            <p class="text-white/80 text-sm">Vehicle Pass Management System</p>
                        </div>
                    </div>
                    
                    <div class="flex items-center text-white/90 mb-6">
                        <i class="fas fa-calendar-alt mr-2"></i>
                        <span class="font-medium"><?= date('l, F j, Y') ?></span>
                        <span class="mx-3">•</span>
                        <i class="fas fa-clock mr-2"></i>
                        <span id="current-time"></span>
                    </div>

                    <!-- System Status -->
                    <div class="bg-white/10 backdrop-blur-sm rounded-xl p-4">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <div class="w-3 h-3 bg-green-400 rounded-full animate-pulse mr-3"></div>
                                <span class="font-semibold">System Status</span>
                            </div>
                            <span class="text-green-300 font-medium">All Systems Operational</span>
                        </div>
                    </div>
                </div>

                <!-- Right Side: Quick Actions -->
                <div>
                    <div class="bg-white/10 backdrop-blur-sm rounded-xl p-6">
                        <div class="flex items-center mb-4">
                            <div class="w-8 h-8 bg-white/20 rounded-lg flex items-center justify-center mr-3">
                                <i class="fas fa-bolt text-white"></i>
                            </div>
                            <div>
                                <h2 class="text-lg font-semibold text-white">Quick Actions</h2>
                                <p class="text-white/70 text-sm">Access frequently used features</p>
                            </div>
                        </div>
                        
                        <div class="space-y-3">
                            <!-- Primary Action: Vehicle Pass Hub -->
                            <a href="<?= base_url('gsu/vehicle-pass') ?>" 
                               class="group flex items-center p-4 bg-white/20 backdrop-blur-sm rounded-xl hover:bg-white/30 transition-all duration-300 transform hover:scale-105 shadow-lg border border-white/30">
                                <div class="flex-shrink-0">
                                    <div class="w-12 h-12 bg-white/30 backdrop-blur-sm rounded-xl flex items-center justify-center group-hover:bg-white/40 transition-all duration-300 border border-white/20">
                                        <i class="fas fa-car text-white text-lg"></i>
                                    </div>
                                </div>
                                <div class="ml-4 flex-1">
                                    <h3 class="text-lg font-semibold text-white group-hover:text-white transition-colors">
                                        Vehicle Pass Hub
                                    </h3>
                                    <p class="text-sm text-white/90">Complete vehicle pass management center</p>
                                </div>
                                <div class="ml-4">
                                    <i class="fas fa-arrow-right text-white/70 group-hover:text-white transition-colors"></i>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mb-8">
        <!-- Total Applications -->
        <div class="bg-white rounded-xl p-4 shadow-card border border-stroke hover:shadow-default transition-shadow duration-200">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-12 h-12 bg-bodydark bg-opacity-10 rounded-lg flex items-center justify-center">
                        <i class="fas fa-file-alt text-bodydark text-lg"></i>
                    </div>
                </div>
                <div class="ml-4 flex-1">
                    <p class="text-sm font-medium text-bodydark">Total Applications</p>
                    <p id="stat-total" class="text-title-md font-bold text-black"><?= number_format($vehiclePassStats['total']) ?></p>
                </div>  
            </div>
        </div>

        <!-- Active Applications -->
        <div class="bg-white rounded-xl p-4 shadow-card border border-stroke hover:shadow-default transition-shadow duration-200">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-12 h-12 bg-primary bg-opacity-10 rounded-lg flex items-center justify-center">
                        <i class="fas fa-pulse text-primary text-lg"></i>
                    </div>
                </div>
                <div class="ml-4 flex-1">
                    <p class="text-sm font-medium text-bodydark">Active Applications</p>
                    <p id="stat-active" class="text-title-md font-bold text-black"><?= number_format($vehiclePassStats['active']) ?></p>
                </div>
            </div>
        </div>

        <!-- Pending Review -->
        <div class="bg-white rounded-xl p-4 shadow-card border border-stroke hover:shadow-default transition-shadow duration-200 <?= $vehiclePassStats['pending'] > 0 ? 'ring-2 ring-meta-6 ring-opacity-20' : '' ?>">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-12 h-12 bg-meta-6 bg-opacity-10 rounded-lg flex items-center justify-center">
                        <i class="fas fa-clock text-meta-6 text-lg"></i>
                    </div>
                </div>
                <div class="ml-4 flex-1">
                    <p class="text-sm font-medium text-bodydark">Pending Review</p>
                    <p id="stat-pending" class="text-title-md font-bold text-black"><?= number_format($vehiclePassStats['pending']) ?></p>
                    <?php if ($vehiclePassStats['pending'] > 0): ?>
                        <p class="text-xs text-meta-6 font-medium">Needs Attention</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Under Review -->
        <div class="bg-white rounded-xl p-4 shadow-card border border-stroke hover:shadow-default transition-shadow duration-200">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-12 h-12 bg-meta-5 bg-opacity-10 rounded-lg flex items-center justify-center">
                        <i class="fas fa-search text-meta-5 text-lg"></i>
                    </div>
                </div>
                <div class="ml-4 flex-1">
                    <p class="text-sm font-medium text-bodydark">Under Review</p>
                    <p id="stat-under-review" class="text-title-md font-bold text-black"><?= number_format($vehiclePassStats['under_review']) ?></p>
                </div>
            </div>
        </div>

        <!-- Approved -->
        <div class="bg-white rounded-xl p-4 shadow-card border border-stroke hover:shadow-default transition-shadow duration-200">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-12 h-12 bg-meta-3 bg-opacity-10 rounded-lg flex items-center justify-center">
                        <i class="fas fa-check-circle text-meta-3 text-lg"></i>
                    </div>
                </div>
                <div class="ml-4 flex-1">
                    <p class="text-sm font-medium text-bodydark">Approved</p>
                    <p id="stat-approved" class="text-title-md font-bold text-black"><?= number_format($vehiclePassStats['approved']) ?></p>
                    <p class="text-xs text-meta-3 font-medium"><?= $vehiclePassStats['approval_rate'] ?>% Rate</p>
                </div>
            </div>
        </div>

        <!-- Inactive (Cancelled/Rejected/Expired) -->
        <div class="bg-white rounded-xl p-4 shadow-card border border-stroke hover:shadow-default transition-shadow duration-200">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-12 h-12 bg-meta-1 bg-opacity-10 rounded-lg flex items-center justify-center">
                        <i class="fas fa-times-circle text-meta-1 text-lg"></i>
                    </div>
                </div>
                <div class="ml-4 flex-1">
                    <p class="text-sm font-medium text-bodydark">Inactive</p>
                    <p id="stat-inactive" class="text-title-md font-bold text-black"><?= number_format($vehiclePassStats['rejected'] + $vehiclePassStats['cancelled'] + $vehiclePassStats['expired']) ?></p>
                    <div class="text-xs text-bodydark space-y-0.5">
                        <div><?= $vehiclePassStats['rejected'] ?> Rejected</div>
                        <div><?= $vehiclePassStats['cancelled'] ?> Cancelled</div>
                        <div><?= $vehiclePassStats['expired'] ?> Expired</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-8">
        <!-- Priority Applications -->
        <div class="xl:col-span-2">
            <div class="bg-white rounded-xl shadow-card border border-stroke">
                <div class="px-6 py-4 border-b border-stroke">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <div class="w-8 h-8 bg-meta-1 bg-opacity-10 rounded-lg flex items-center justify-center mr-3">
                                <i class="fas fa-exclamation-triangle text-meta-1"></i>
                            </div>
                            <div>
                                <h2 class="text-title-sm font-semibold text-black">Priority Applications</h2>
                                <p class="text-sm text-bodydark">Applications requiring immediate attention</p>
                            </div>
                        </div>
                        <div class="flex items-center space-x-2">
                            <span id="last-updated" class="text-xs text-bodydark">Updated just now</span>
                            <div id="refresh-indicator" class="w-2 h-2 bg-meta-3 rounded-full animate-pulse hidden"></div>
                            <div id="realtime-status" class="flex items-center space-x-1">
                                <div class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></div>
                                <span class="text-xs text-green-600 font-medium">Live (5s)</span>
                            </div>
                            <button onclick="checkForUpdates()" class="text-xs text-primary hover:text-primary/80 px-2 py-1 rounded border border-primary/20 hover:bg-primary/5 transition-colors" title="Manual refresh">
                                <i class="fas fa-sync-alt"></i> Test
                            </button>
                        </div>
                    </div>
                </div>

                <div class="p-6" id="priority-applications">
                    <?php if (empty($pendingApprovals)): ?>
                        <div class="text-center py-12">
                            <div class="w-16 h-16 bg-meta-3 bg-opacity-10 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-check-double text-meta-3 text-2xl"></i>
                            </div>
                            <h3 class="text-title-sm font-semibold text-black mb-2">All Caught Up!</h3>
                            <p class="text-bodydark">No applications requiring immediate attention</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($pendingApprovals as $application): ?>
                                <div class="bg-gray-2 rounded-lg p-4 hover:bg-stroke transition-colors duration-200">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center space-x-4">
                                            <div class="w-12 h-12 bg-gradient-to-r from-primary to-gsu-accent rounded-full flex items-center justify-center">
                                                <i class="fas fa-car text-white"></i>
                                            </div>
                                            <div>
                                                <div class="flex items-center flex-wrap gap-2 mb-1">
                                                    <h4 class="font-semibold text-black"><?= esc($application['student_name'] ?? 'Unknown Member') ?></h4>
                                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium
                                                        <?= match($application['status']) {
                                                            'pending' => 'bg-meta-6 text-black',
                                                            'under_review' => 'bg-meta-5 text-white',
                                                            'approved' => 'bg-meta-3 text-white',
                                                            default => 'bg-bodydark2 text-white'
                                                        } ?>">
                                                        <?= ucfirst(str_replace('_', ' ', $application['status'])) ?>
                                                    </span>
                                                    <?php if (isset($application['status']) && $application['status'] === 'approved' && isset($application['approval_stage'])): ?>
                                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium
                                                            <?= match($application['approval_stage']) {
                                                                'partially_approved' => 'bg-yellow-100 text-yellow-800',
                                                                'fully_approved' => 'bg-green-100 text-green-800',
                                                                default => 'bg-gray-100 text-gray-800'
                                                            } ?>">
                                                            <i class="fas fa-<?= match($application['approval_stage']) {
                                                                'partially_approved' => 'hourglass-half',
                                                                'fully_approved' => 'check-double',
                                                                default => 'hourglass-start'
                                                            } ?> mr-1"></i>
                                                            <?= ucfirst(str_replace('_', ' ', $application['approval_stage'])) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                                        <i class="fas fa-peso-sign mr-1"></i>₱<?= number_format($application['price'] ?? 0, 2) ?>
                                                    </span>
                                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-indigo-100 text-indigo-800">
                                                        <?= ucfirst($application['applicant_type'] ?? 'N/A') ?>
                                                    </span>
                                                </div>
                                                <div class="text-sm text-bodydark space-y-1">
                                                    <div class="flex items-center space-x-4">
                                                        <span><i class="fas fa-id-card mr-1"></i><?= esc($application['student_id_number'] ?? 'N/A') ?></span>
                                                        <span><i class="fas fa-car mr-1"></i><?= esc($application['plate_number']) ?></span>
                                                    </div>
                                                    <div><i class="fas fa-calendar mr-1"></i><?= date('M j, Y', strtotime($application['created_at'])) ?></div>
                                                </div>
                                            </div>
                                        </div>
                                        <div>
                                            <a href="<?= base_url('gsu/vehicle-pass/view/' . $application['id']) ?>" 
                                               class="inline-flex items-center px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors duration-200">
                                                <i class="fas fa-eye mr-2"></i>Review
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Real-time Analytics Summary -->
        <div>
            <div class="bg-white rounded-xl shadow-card border border-stroke">
                <div class="px-6 py-4 border-b border-stroke">
                    <div class="flex items-center">
                        <div class="w-8 h-8 bg-meta-3 bg-opacity-10 rounded-lg flex items-center justify-center mr-3">
                            <i class="fas fa-chart-pie text-meta-3"></i>
                        </div>
                        <div>
                            <h2 class="text-title-sm font-semibold text-black">Live Analytics</h2>
                            <p class="text-sm text-bodydark">Real-time system metrics</p>
                        </div>
                    </div>
                </div>
                <div class="p-6">
                    <!-- Processing Rate -->
                    <div class="mb-6">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-sm font-medium text-black">Processing Rate</span>
                            <span class="text-sm text-meta-3 font-semibold" id="processing-rate"><?= $vehiclePassStats['approval_rate'] ?>%</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            <div class="bg-gradient-to-r from-meta-3 to-green-500 h-2 rounded-full transition-all duration-1000" 
                                 style="width: <?= $vehiclePassStats['approval_rate'] ?>%"></div>
                        </div>
                    </div>

                    <!-- Today's Activity -->
                    <div class="space-y-4">
                        <h3 class="font-semibold text-black">Today's Activity</h3>
                        
                        <div class="flex items-center justify-between p-3 bg-blue-50 rounded-lg">
                            <div class="flex items-center">
                                <i class="fas fa-plus-circle text-primary mr-3"></i>
                                <span class="text-sm font-medium text-black">New Applications</span>
                            </div>
                            <span class="text-primary font-semibold" id="today-new">0</span>
                        </div>
                        
                        <div class="flex items-center justify-between p-3 bg-green-50 rounded-lg">
                            <div class="flex items-center">
                                <i class="fas fa-check text-meta-3 mr-3"></i>
                                <span class="text-sm font-medium text-black">Approved</span>
                            </div>
                            <span class="text-meta-3 font-semibold" id="today-approved">0</span>
                        </div>
                        
                        <div class="flex items-center justify-between p-3 bg-amber-50 rounded-lg">
                            <div class="flex items-center">
                                <i class="fas fa-clock text-meta-6 mr-3"></i>
                                <span class="text-sm font-medium text-black">Pending</span>
                            </div>
                            <span class="text-meta-6 font-semibold" id="today-pending"><?= $vehiclePassStats['pending'] ?></span>
                        </div>
                    </div>
                    
                    <div class="mt-6 pt-4 border-t border-gray-200">
                        <a href="<?= base_url('gsu/vehicle-pass/statistics') ?>" 
                           class="flex items-center justify-center w-full p-3 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors duration-200">
                            <i class="fas fa-chart-bar mr-2"></i>
                            View Full Analytics
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity and Charts -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Recent Applications -->
        <div class="bg-white rounded-xl shadow-card border border-stroke">
            <div class="px-6 py-4 border-b border-stroke">
                <div class="flex items-center">
                    <div class="w-8 h-8 bg-primary bg-opacity-10 rounded-lg flex items-center justify-center mr-3">
                        <i class="fas fa-history text-primary"></i>
                    </div>
                    <div>
                        <h2 class="text-title-sm font-semibold text-black">Recent Activity</h2>
                        <p class="text-sm text-bodydark">Latest application submissions</p>
                    </div>
                </div>
            </div>
            <div class="p-6">
                <?php if (empty($recentApplications)): ?>
                    <div class="text-center py-8">
                        <i class="fas fa-inbox text-4xl text-bodydark2 mb-4"></i>
                        <p class="text-bodydark">No recent activity</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4">
                        <?php foreach (array_slice($recentApplications, 0, 6) as $application): ?>
                            <div class="flex items-center space-x-3 p-3 rounded-lg hover:bg-gray-2 transition-colors duration-200">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center text-white text-sm
                                    <?= match($application['status']) {
                                        'pending' => 'bg-meta-6',
                                        'under_review' => 'bg-meta-5',
                                        'approved' => 'bg-meta-3',
                                        'rejected' => 'bg-meta-1',
                                        'cancelled' => 'bg-bodydark',
                                        default => 'bg-bodydark2'
                                    } ?>">
                                    <i class="fas fa-car"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between mb-1">
                                        <p class="text-sm font-medium text-black truncate"><?= esc($application['student_name'] ?? 'Unknown Member') ?></p>
                                        <p class="text-xs text-bodydark ml-2"><?= date('M j, g:ia', strtotime($application['created_at'])) ?></p>
                                    </div>
                                    <div class="flex items-center flex-wrap gap-1.5">
                                        <p class="text-xs text-bodydark"><?= esc($application['plate_number']) ?></p>
                                        <span class="text-bodydark2">•</span>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium
                                            <?= match($application['status']) {
                                                'pending' => 'bg-meta-6 text-black',
                                                'under_review' => 'bg-meta-5 text-white',
                                                'approved' => 'bg-meta-3 text-white',
                                                'rejected' => 'bg-meta-1 text-white',
                                                'cancelled' => 'bg-bodydark text-white',
                                                default => 'bg-bodydark2 text-white'
                                            } ?>">
                                            <?= ucfirst(str_replace('_', ' ', $application['status'])) ?>
                                        </span>
                                        <?php if (isset($application['status']) && $application['status'] === 'approved' && isset($application['approval_stage'])): ?>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium
                                                <?= match($application['approval_stage']) {
                                                    'partially_approved' => 'bg-yellow-100 text-yellow-800',
                                                    'fully_approved' => 'bg-green-100 text-green-800',
                                                    default => 'bg-gray-100 text-gray-800'
                                                } ?>">
                                                <?= match($application['approval_stage']) {
                                                    'partially_approved' => 'Partial',
                                                    'fully_approved' => 'Full',
                                                    default => ucfirst($application['approval_stage'])
                                                } ?>
                                            </span>
                                        <?php endif; ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                            ₱<?= number_format($application['price'] ?? 0, 2) ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Application Trends Chart -->
        <div class="bg-white rounded-xl shadow-card border border-stroke">
            <div class="px-6 py-4 border-b border-stroke">
                <div class="flex items-center">
                    <div class="w-8 h-8 bg-meta-3 bg-opacity-10 rounded-lg flex items-center justify-center mr-3">
                        <i class="fas fa-chart-line text-meta-3"></i>
                    </div>
                    <div>
                        <h2 class="text-title-sm font-semibold text-black">Application Trends</h2>
                        <p class="text-sm text-bodydark">Monthly submission patterns</p>
                    </div>
                </div>
            </div>
            <div class="p-6">
                <div class="relative h-72">
                    <canvas id="monthlyApplicationsChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// GSU Dashboard Real-time functionality
let gsuDashboardInterval;
let lastDashboardUpdate = Date.now();

document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 GSU Dashboard initializing...');
    
    initializeGSUDashboard();
    initializeMonthlyChart();
    initializeLiveClock();
    
    // Start real-time updates after a short delay
    setTimeout(() => {
        startGSURealTimeUpdates();
    }, 500);
    
    console.log('✨ GSU Dashboard fully initialized');
});

function initializeLiveClock() {
    function updateTime() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('en-US', {
            hour12: true,
            hour: 'numeric',
            minute: '2-digit',
            second: '2-digit'
        });
        const timeElement = document.getElementById('current-time');
        if (timeElement) {
            timeElement.textContent = timeString;
        }
    }
    
    // Update immediately
    updateTime();
    
    // Update every second
    setInterval(updateTime, 1000);
}

function initializeGSUDashboard() {
    console.log('✨ Enhanced GSU Dashboard initialized with real-time updates');
    updateLastSeenTime();
}

function startGSURealTimeUpdates() {
    // Start real-time polling every 5 seconds
    gsuDashboardInterval = setInterval(function() {
        checkGSUDashboardUpdates();
    }, 5000);
    
    // Check immediately on load
    setTimeout(checkGSUDashboardUpdates, 1000);
    
    console.log('✨ GSU Real-time updates started - checking every 5 seconds');
}

function checkGSUDashboardUpdates() {
    const refreshIndicator = document.getElementById('refresh-indicator');
    if (refreshIndicator) {
        refreshIndicator.classList.remove('hidden');
    }
    
    console.log('🔄 Checking for GSU dashboard updates...', new Date().toLocaleTimeString());
    
    fetch('<?= base_url('gsu/api/dashboard-stats') ?>', {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/json'
        },
        cache: 'no-cache'
    })
    .then(response => {
        console.log('📡 GSU API Response status:', response.status);
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        console.log('📊 GSU Dashboard data received:', data);
        if (data.success) {
            updateGSUDashboardStats(data.stats);
            updateGSUNotifications(data.stats);
            updateLastSeenTime();
            updateGSUConnectionStatus(true);
            
            // Check for new applications
            if (data.newApplications && data.newApplications.length > 0) {
                console.log('🔔 New applications found:', data.newApplications.length);
                showNewApplicationNotification(data.newApplications);
                updatePriorityApplications(data.newApplications);
            }
            
            // Update priority applications if provided
            if (data.priorityApplications) {
                updateGSUPrioritySection(data.priorityApplications);
            }
            
            // Update recent applications if provided
            if (data.recentApplications) {
                updateGSURecentActivity(data.recentApplications);
            }
            
            // Update monthly applications chart if provided
            if (data.monthlyApplications) {
                updateGSUMonthlyChart(data.monthlyApplications);
            }
            
            console.log('✅ GSU Dashboard updated successfully');
        } else {
            console.warn('⚠️ GSU Dashboard API returned error:', data.message);
            updateGSUConnectionStatus(false, data.message);
        }
    })
    .catch(error => {
        console.error('❌ GSU Dashboard update failed:', error);
        updateGSUConnectionStatus(false, error.message);
        
        if (refreshIndicator) {
            refreshIndicator.style.backgroundColor = '#ef4444';
            setTimeout(() => {
                refreshIndicator.style.backgroundColor = '';
            }, 2000);
        }
    })
    .finally(() => {
        if (refreshIndicator) {
            refreshIndicator.classList.add('hidden');
        }
    });
}

// Renamed functions to avoid conflicts
function checkForUpdates() {
    checkGSUDashboardUpdates();
}

function updateGSUDashboardStats(stats) {
    // Update statistics cards with smooth animations
    updateCounterWithAnimation('today-new', stats.todayNew || 0);
    updateCounterWithAnimation('today-approved', stats.todayApproved || 0);
    updateCounterWithAnimation('today-pending', stats.pending || 0);
    
    // Update main statistics cards
    if (stats.total !== undefined) {
        updateCounterWithAnimation('stat-total', stats.total);
    }
    if (stats.active !== undefined) {
        updateCounterWithAnimation('stat-active', stats.active);
    }
    if (stats.pending !== undefined) {
        updateCounterWithAnimation('stat-pending', stats.pending);
    }
    if (stats.underReview !== undefined) {
        updateCounterWithAnimation('stat-under-review', stats.underReview);
    }
    if (stats.approved !== undefined) {
        updateCounterWithAnimation('stat-approved', stats.approved);
    }
    if (stats.inactive !== undefined) {
        updateCounterWithAnimation('stat-inactive', stats.inactive);
    }
    
    // Update processing rate
    const processingRateElement = document.getElementById('processing-rate');
    if (processingRateElement && stats.approvalRate !== undefined) {
        processingRateElement.textContent = stats.approvalRate + '%';
        
        // Update progress bar
        const progressBar = processingRateElement.closest('.mb-6')?.querySelector('.bg-gradient-to-r');
        if (progressBar) {
            progressBar.style.width = stats.approvalRate + '%';
        }
    }
}

function updateCounterWithAnimation(elementId, newValue) {
    const element = document.getElementById(elementId);
    if (!element) return;
    
    // Parse current value (remove commas for calculation)
    const currentValue = parseInt(element.textContent.replace(/,/g, '')) || 0;
    
    if (newValue !== currentValue) {
        // Add animation class
        element.classList.add('transform', 'scale-110', 'text-primary');
        
        // Animate the number change
        animateValue(element, currentValue, newValue, 800);
        
        // Remove animation class after animation completes
        setTimeout(() => {
            element.classList.remove('transform', 'scale-110', 'text-primary');
        }, 800);
    }
}

function animateValue(element, start, end, duration) {
    const startTime = performance.now();
    
    function updateValue(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);
        
        const currentValue = Math.floor(start + (end - start) * progress);
        // Format numbers with commas for display
        element.textContent = new Intl.NumberFormat().format(currentValue);
        
        if (progress < 1) {
            requestAnimationFrame(updateValue);
        }
    }
    
    requestAnimationFrame(updateValue);
}

function updateGSUNotifications(stats) {
    // Update notification badges
    const notificationCount = document.getElementById('notification-count');
    const navPendingCount = document.getElementById('nav-pending-count');
    
    if (notificationCount) {
        const pendingCount = stats.pending || 0;
        notificationCount.textContent = pendingCount;
        
        // Add pulse animation for new notifications
        if (pendingCount > 0) {
            notificationCount.classList.add('animate-pulse');
        } else {
            notificationCount.classList.remove('animate-pulse');
        }
    }
    
    if (navPendingCount) {
        navPendingCount.textContent = stats.pending || 0;
    }
}

function showNewApplicationNotification(applications) {
    if (!applications || applications.length === 0) return;
    
    // Get the last shown applications from session storage
    const lastShownKey = 'gsu_last_shown_applications';
    const lastShown = JSON.parse(sessionStorage.getItem(lastShownKey) || '[]');
    
    // Filter out applications we've already shown notifications for
    const newApps = applications.filter(app => {
        return !lastShown.includes(app.id);
    });
    
    if (newApps.length === 0) return;
    
    const count = newApps.length;
    const message = count === 1 
        ? `New vehicle pass application received from ${newApps[0].memberName || newApps[0].studentName}` 
        : `${count} new vehicle pass applications received`;
    
    // Use the existing toast system if available
    if (window.Utils && window.Utils.showToast) {
        window.Utils.showToast(message, 'info', 8000);
    } else {
        console.log('📢 Notification:', message);
    }
    
    // Play notification sound (optional)
    playNotificationSound();
    
    // Update the last shown applications list
    const allShownIds = [...lastShown, ...newApps.map(app => app.id)];
    // Keep only the last 50 IDs to prevent storage bloat
    const recentShownIds = allShownIds.slice(-50);
    sessionStorage.setItem(lastShownKey, JSON.stringify(recentShownIds));
}

function updatePriorityApplications(newApplications) {
    const container = document.getElementById('priority-applications');
    if (!container || newApplications.length === 0) return;
    
    // Add new applications to the top of the list with animation
    newApplications.forEach(app => {
        const applicationElement = createApplicationElement(app);
        applicationElement.classList.add('opacity-0', 'transform', '-translate-y-4');
        
        const existingContent = container.querySelector('.space-y-4');
        if (existingContent) {
            existingContent.insertBefore(applicationElement, existingContent.firstChild);
        }
        
        // Animate in
        setTimeout(() => {
            applicationElement.classList.remove('opacity-0', '-translate-y-4');
            applicationElement.classList.add('transition-all', 'duration-500');
        }, 100);
    });
}

function updateGSUPrioritySection(priorityApplications) {
    const container = document.getElementById('priority-applications');
    if (!container) return;
    
    // Update the priority applications section with fresh data
    if (priorityApplications.length === 0) {
        container.innerHTML = `
            <div class="text-center py-12">
                <div class="w-16 h-16 bg-meta-3 bg-opacity-10 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-check-double text-meta-3 text-2xl"></i>
                </div>
                <h3 class="text-title-sm font-semibold text-black mb-2">All Caught Up!</h3>
                <p class="text-bodydark">No applications requiring immediate attention</p>
            </div>
        `;
    } else {
        const applicationsHTML = priorityApplications.map(app => createApplicationHTML(app)).join('');
        container.innerHTML = `<div class="space-y-4">${applicationsHTML}</div>`;
    }
}

function updateGSURecentActivity(recentApplications) {
    const container = document.querySelector('.bg-white.rounded-xl.shadow-card.border.border-stroke:has(.fa-history)');
    if (!container) return;
    
    const contentArea = container.querySelector('.p-6');
    if (!contentArea) return;
    
    if (recentApplications.length === 0) {
        contentArea.innerHTML = `
            <div class="text-center py-8">
                <i class="fas fa-inbox text-4xl text-bodydark2 mb-4"></i>
                <p class="text-bodydark">No recent activity</p>
            </div>
        `;
    } else {
        const recentHTML = recentApplications.slice(0, 6).map(app => `
            <div class="flex items-center space-x-3 p-3 rounded-lg hover:bg-gray-2 transition-colors duration-200">
                <div class="w-10 h-10 rounded-full flex items-center justify-center text-white text-sm ${
                    getStatusColorClass(app.status)
                }">
                    <i class="fas fa-car"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between mb-1">
                        <p class="text-sm font-medium text-black truncate">${app.student_name || app.memberName || 'Unknown Member'}</p>
                        <p class="text-xs text-bodydark ml-2">${formatDateTime(app.created_at)}</p>
                    </div>
                    <div class="flex items-center space-x-2">
                        <p class="text-xs text-bodydark">${app.plate_number || 'N/A'}</p>
                        <span class="text-bodydark2">•</span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium ${
                            getStatusBadgeClass(app.status)
                        }">
                            ${(app.status || 'pending').charAt(0).toUpperCase() + (app.status || 'pending').slice(1).replace('_', ' ')}
                        </span>
                    </div>
                </div>
            </div>
        `).join('');
        
        contentArea.innerHTML = `<div class="space-y-4">${recentHTML}</div>`;
    }
}

function updateGSUMonthlyChart(monthlyData) {
    // Only update if we have new data that's different
    const ctx = document.getElementById('monthlyApplicationsChart');
    if (!ctx || !monthlyData || monthlyData.length === 0) return;
    
    // Destroy existing chart if it exists
    if (window.gsuMonthlyChart) {
        window.gsuMonthlyChart.destroy();
    }
    
    const months = monthlyData.map(item => {
        const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 
                           'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        return monthNames[item.month - 1];
    });
    
    const applications = monthlyData.map(item => parseInt(item.count));
    const approved = monthlyData.map(item => parseInt(item.approved_count));
    
    window.gsuMonthlyChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: months,
            datasets: [{
                label: 'Total Applications',
                data: applications,
                borderColor: '#3C50E0',
                backgroundColor: 'rgba(60, 80, 224, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointRadius: 6,
                pointHoverRadius: 8,
                pointBackgroundColor: '#3C50E0',
                pointBorderColor: '#fff',
                pointBorderWidth: 2
            }, {
                label: 'Approved',
                data: approved,
                borderColor: '#10B981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointRadius: 6,
                pointHoverRadius: 8,
                pointBackgroundColor: '#10B981',
                pointBorderColor: '#fff',
                pointBorderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        usePointStyle: true,
                        padding: 20,
                        font: {
                            size: 12,
                            family: 'Inter'
                        }
                    }
                },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    backgroundColor: 'rgba(28, 36, 52, 0.9)',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    borderColor: 'rgba(255, 255, 255, 0.1)',
                    borderWidth: 1,
                    cornerRadius: 8,
                    padding: 12
                }
            },
            interaction: {
                mode: 'nearest',
                axis: 'x',
                intersect: false
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        font: {
                            size: 11,
                            family: 'Inter'
                        },
                        color: '#64748B'
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(226, 232, 240, 0.5)',
                        borderDash: [5, 5]
                    },
                    ticks: {
                        stepSize: 1,
                        font: {
                            size: 11,
                            family: 'Inter'
                        },
                        color: '#64748B'
                    }
                }
            }
        }
    });
}

function getStatusColorClass(status) {
    const statusColors = {
        'pending': 'bg-meta-6',
        'under_review': 'bg-meta-5',
        'approved': 'bg-meta-3',
        'rejected': 'bg-meta-1',
        'cancelled': 'bg-bodydark',
        'expired': 'bg-bodydark2'
    };
    return statusColors[status] || 'bg-bodydark2';
}

function getStatusBadgeClass(status) {
    const statusClasses = {
        'pending': 'bg-meta-6 text-black',
        'under_review': 'bg-meta-5 text-white',
        'approved': 'bg-meta-3 text-white',
        'rejected': 'bg-meta-1 text-white',
        'cancelled': 'bg-bodydark text-white',
        'expired': 'bg-bodydark2 text-white'
    };
    return statusClasses[status] || 'bg-bodydark2 text-white';
}

function formatDateTime(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { 
        month: 'short', 
        day: 'numeric', 
        hour: 'numeric', 
        minute: '2-digit',
        hour12: true 
    });
}

function createApplicationElement(application) {
    const div = document.createElement('div');
    div.className = 'bg-gray-2 rounded-lg p-4 hover:bg-stroke transition-colors duration-200';
    div.innerHTML = createApplicationHTML(application);
    return div;
}

function createApplicationHTML(application) {
    return `
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <div class="w-12 h-12 bg-gradient-to-r from-primary to-gsu-accent rounded-full flex items-center justify-center">
                    <i class="fas fa-car text-white"></i>
                </div>
                <div>
                    <div class="flex items-center space-x-2 mb-1">
                        <h4 class="font-semibold text-black">${application.student_name || application.studentName || application.memberName || 'Unknown Member'}</h4>
                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-meta-6 text-black">
                            ${(application.status || 'pending').charAt(0).toUpperCase() + (application.status || 'pending').slice(1).replace('_', ' ')}
                        </span>
                    </div>
                    <div class="text-sm text-bodydark space-y-1">
                        <div class="flex items-center space-x-4">
                            <span><i class="fas fa-id-card mr-1"></i>${application.student_id_number || application.studentId || 'N/A'}</span>
                            <span><i class="fas fa-car mr-1"></i>${application.plate_number || application.plateNumber || 'N/A'}</span>
                        </div>
                        <div><i class="fas fa-calendar mr-1"></i>${formatDate(application.created_at || application.createdAt)}</div>
                    </div>
                </div>
            </div>
            <div>
                <a href="<?= base_url('gsu/vehicle-pass/view/') ?>${application.id}" 
                   class="inline-flex items-center px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors duration-200">
                    <i class="fas fa-eye mr-2"></i>Review
                </a>
            </div>
        </div>
    `;
}

function formatDate(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
}

function updateGSUConnectionStatus(isConnected, errorMessage = null) {
    const statusElement = document.getElementById('realtime-status');
    const statusDot = statusElement?.querySelector('.w-2.h-2');
    const statusText = statusElement?.querySelector('span');
    
    if (statusElement && statusDot && statusText) {
        if (isConnected) {
            statusDot.className = 'w-2 h-2 bg-green-400 rounded-full animate-pulse';
            statusText.className = 'text-xs text-green-600 font-medium';
            statusText.textContent = 'Live (5s)';
            statusElement.title = 'Real-time updates active';
        } else {
            statusDot.className = 'w-2 h-2 bg-red-400 rounded-full animate-ping';
            statusText.className = 'text-xs text-red-600 font-medium';
            statusText.textContent = 'Offline';
            statusElement.title = errorMessage || 'Connection failed';
        }
    }
}

function updateLastSeenTime() {
    const lastUpdatedElement = document.getElementById('last-updated');
    if (lastUpdatedElement) {
        const now = new Date();
        lastUpdatedElement.textContent = `Updated ${now.toLocaleTimeString()}`;
    }
    lastDashboardUpdate = Date.now();
}

function playNotificationSound() {
    try {
        const audioContext = new (window.AudioContext || window.webkitAudioContext)();
        const oscillator = audioContext.createOscillator();
        const gainNode = audioContext.createGain();
        
        oscillator.connect(gainNode);
        gainNode.connect(audioContext.destination);
        
        oscillator.frequency.setValueAtTime(800, audioContext.currentTime);
        oscillator.frequency.setValueAtTime(600, audioContext.currentTime + 0.1);
        
        gainNode.gain.setValueAtTime(0, audioContext.currentTime);
        gainNode.gain.linearRampToValueAtTime(0.1, audioContext.currentTime + 0.01);
        gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.2);
        
        oscillator.start(audioContext.currentTime);
        oscillator.stop(audioContext.currentTime + 0.2);
    } catch (error) {
        console.log('Could not play notification sound:', error);
    }
}

// Chart initialization
function initializeMonthlyChart() {
    const monthlyData = <?= json_encode($monthlyApplications) ?>;
    const ctx = document.getElementById('monthlyApplicationsChart');
    
    if (!monthlyData || monthlyData.length === 0) {
        ctx.parentElement.innerHTML = `
            <div class="flex items-center justify-center h-72 text-bodydark">
                <div class="text-center">
                    <i class="fas fa-chart-line text-4xl mb-4"></i>
                    <p class="font-medium">No trend data available</p>
                    <p class="text-sm text-bodydark2">Data will appear as applications are submitted</p>
                </div>
            </div>
        `;
        return;
    }
    
    const months = monthlyData.map(item => {
        const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 
                           'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        return monthNames[item.month - 1];
    });
    
    const applications = monthlyData.map(item => parseInt(item.count));
    const approved = monthlyData.map(item => parseInt(item.approved_count));
    
    // Store chart reference globally for updates
    window.gsuMonthlyChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: months,
            datasets: [{
                label: 'Total Applications',
                data: applications,
                borderColor: '#3C50E0',
                backgroundColor: 'rgba(60, 80, 224, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointRadius: 6,
                pointHoverRadius: 8,
                pointBackgroundColor: '#3C50E0',
                pointBorderColor: '#fff',
                pointBorderWidth: 2
            }, {
                label: 'Approved',
                data: approved,
                borderColor: '#10B981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointRadius: 6,
                pointHoverRadius: 8,
                pointBackgroundColor: '#10B981',
                pointBorderColor: '#fff',
                pointBorderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        usePointStyle: true,
                        padding: 20,
                        font: {
                            size: 12,
                            family: 'Inter'
                        }
                    }
                },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    backgroundColor: 'rgba(28, 36, 52, 0.9)',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    borderColor: 'rgba(255, 255, 255, 0.1)',
                    borderWidth: 1,
                    cornerRadius: 8,
                    padding: 12
                }
            },
            interaction: {
                mode: 'nearest',
                axis: 'x',
                intersect: false
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        font: {
                            size: 11,
                            family: 'Inter'
                        },
                        color: '#64748B'
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(226, 232, 240, 0.5)',
                        borderDash: [5, 5]
                    },
                    ticks: {
                        stepSize: 1,
                        font: {
                            size: 11,
                            family: 'Inter'
                        },
                        color: '#64748B'
                    }
                }
            }
        }
    });
}

// Cleanup on page unload
window.addEventListener('beforeunload', function() {
    if (gsuDashboardInterval) {
        clearInterval(gsuDashboardInterval);
    }
});
</script>
<?= $this->endSection() ?>