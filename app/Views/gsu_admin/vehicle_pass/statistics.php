<?= $this->extend('layouts/gsu_admin/main_layout') ?>

<?= $this->section('page_title') ?>Vehicle Pass Statistics<?= $this->endSection() ?>

<?= $this->section('page_styles') ?>
<style>
    .chart-container {
        position: relative;
        height: 300px;
        width: 100%;
    }
    .chart-container canvas {
        max-height: 300px;
        width: 100% !important;
        height: 100% !important;
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- Page Header -->
<div class="flex items-center justify-between mb-4">
    <div>
        <h1 class="text-xl font-bold text-slate-900 flex items-center">
            <i class="fas fa-chart-bar text-gsu-blue mr-2"></i>
            Vehicle Pass Statistics
        </h1>
        <p class="text-slate-600 text-sm mt-0.5">Comprehensive overview of vehicle pass applications and trends</p>
    </div>
    <div class="flex space-x-2">        <!-- Real-time Status Indicator -->
        <div class="flex items-center space-x-2">
            <div id="stats-realtime-status" class="flex items-center space-x-1 px-2.5 py-1.5 bg-gray-2 rounded-lg">
                <div class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></div>
                <span class="text-xs text-green-600 font-medium">Live (30s)</span>
            </div>
            <span id="stats-last-updated" class="text-xs text-bodydark">Updated just now</span>
        </div>
        <a href="<?= base_url('gsu/vehicle-pass') ?>" 
           class="inline-flex items-center px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-sm text-slate-700 hover:bg-slate-50 transition-colors duration-200">
            <i class="fas fa-arrow-left mr-1.5 text-xs"></i> Back to Applications
        </a>
        <button onclick="exportStatistics()" 
                class="inline-flex items-center px-3 py-1.5 bg-emerald-600 text-white text-sm rounded-lg hover:bg-emerald-700 transition-colors duration-200">
            <i class="fas fa-download mr-1.5 text-xs"></i> Export Report
        </button>
    </div>
</div>

<!-- Overview Statistics -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 mb-4">
    <!-- Total Applications -->
    <div class="bg-white rounded-lg p-4 shadow-sm border border-slate-200 text-center hover:shadow-lg transition-shadow duration-200">
        <div class="w-12 h-12 bg-gradient-to-br from-gsu-blue to-blue-600 rounded-full flex items-center justify-center mx-auto mb-3">
            <i class="fas fa-clipboard-list text-white text-lg"></i>
        </div>
        <div class="text-2xl font-bold text-gsu-blue mb-1"><?= $statistics['total_applications'] ?></div>
        <div class="text-slate-600 text-xs font-medium">Total Applications</div>
    </div>
    
    <!-- Pending -->
    <div class="bg-white rounded-lg p-4 shadow-sm border border-slate-200 text-center hover:shadow-lg transition-shadow duration-200">
        <div class="w-12 h-12 bg-gradient-to-br from-amber-500 to-yellow-600 rounded-full flex items-center justify-center mx-auto mb-3">
            <i class="fas fa-clock text-white text-lg"></i>
        </div>
        <div class="text-2xl font-bold text-amber-600 mb-1"><?= $statistics['pending'] ?></div>
        <div class="text-slate-600 text-xs font-medium">Pending</div>
    </div>
    
    <!-- Under Review -->
    <div class="bg-white rounded-lg p-4 shadow-sm border border-slate-200 text-center hover:shadow-lg transition-shadow duration-200">
        <div class="w-12 h-12 bg-gradient-to-br from-cyan-500 to-blue-500 rounded-full flex items-center justify-center mx-auto mb-3">
            <i class="fas fa-search text-white text-lg"></i>
        </div>
        <div class="text-2xl font-bold text-cyan-600 mb-1"><?= $statistics['under_review'] ?></div>
        <div class="text-slate-600 text-xs font-medium">Under Review</div>
    </div>
    
    <!-- Approved -->
    <div class="bg-white rounded-lg p-4 shadow-sm border border-slate-200 text-center hover:shadow-lg transition-shadow duration-200">
        <div class="w-12 h-12 bg-gradient-to-br from-emerald-500 to-green-600 rounded-full flex items-center justify-center mx-auto mb-3">
            <i class="fas fa-check-circle text-white text-lg"></i>
        </div>
        <div class="text-2xl font-bold text-emerald-600 mb-1"><?= $statistics['approved'] ?></div>
        <div class="text-slate-600 text-xs font-medium">Approved</div>
    </div>
    
    <!-- Rejected -->
    <div class="bg-white rounded-lg p-4 shadow-sm border border-slate-200 text-center hover:shadow-lg transition-shadow duration-200">
        <div class="w-12 h-12 bg-gradient-to-br from-red-500 to-pink-600 rounded-full flex items-center justify-center mx-auto mb-3">
            <i class="fas fa-times-circle text-white text-lg"></i>
        </div>
        <div class="text-2xl font-bold text-red-600 mb-1"><?= $statistics['rejected'] ?></div>
        <div class="text-slate-600 text-xs font-medium">Rejected</div>
    </div>
    
    <!-- Expired -->
    <div class="bg-white rounded-lg p-4 shadow-sm border border-slate-200 text-center hover:shadow-lg transition-shadow duration-200">
        <div class="w-12 h-12 bg-gradient-to-br from-slate-500 to-gray-600 rounded-full flex items-center justify-center mx-auto mb-3">
            <i class="fas fa-calendar-times text-white text-lg"></i>
        </div>
        <div class="text-2xl font-bold text-slate-600 mb-1"><?= $statistics['expired'] ?></div>
        <div class="text-slate-600 text-xs font-medium">Expired</div>
    </div>
</div>

<!-- Charts Row -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-4">
    <!-- Monthly Applications Chart -->
    <div class="lg:col-span-2 bg-white rounded-lg p-4 shadow-sm border border-slate-200">
        <h3 class="text-base font-semibold text-slate-900 mb-3 flex items-center">
            <i class="fas fa-chart-line text-gsu-blue mr-2 text-sm"></i>Monthly Applications (<?= date('Y') ?>)
        </h3>
        <div class="chart-container">
            <canvas id="monthlyChart"></canvas>
        </div>
    </div>

    <!-- Status Distribution Chart -->
    <div class="bg-white rounded-lg p-4 shadow-sm border border-slate-200">
        <h3 class="text-base font-semibold text-slate-900 mb-3 flex items-center">
            <i class="fas fa-chart-pie text-gsu-blue mr-2 text-sm"></i>Status Distribution
        </h3>
        <div class="chart-container">
            <canvas id="statusChart"></canvas>
        </div>
    </div>
</div>

<!-- Applicant Type and Summary Section -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-4">
    <!-- Applicant Type Chart -->
    <div class="bg-white rounded-lg p-4 shadow-sm border border-slate-200">
        <h3 class="text-base font-semibold text-slate-900 mb-3 flex items-center">
            <i class="fas fa-users text-gsu-blue mr-2 text-sm"></i>Applications by Type
        </h3>
        <div class="chart-container">
            <canvas id="typeChart"></canvas>
        </div>
    </div>

    <div class="space-y-4">
        <!-- Key Metrics Summary -->
        <div class="bg-white rounded-lg p-4 shadow-sm border border-slate-200 border-l-4 border-l-gsu-blue">
            <h3 class="text-base font-semibold text-slate-900 mb-3 flex items-center">
                <i class="fas fa-info-circle text-gsu-blue mr-2 text-sm"></i>Key Metrics
            </h3>
            <div class="grid grid-cols-2 gap-3">
                <div class="text-center p-3 bg-slate-50 rounded-lg">
                    <div class="text-xl font-bold text-emerald-600 mb-1"><?= $statistics['total_applications'] > 0 ? round(($statistics['approved'] / $statistics['total_applications']) * 100, 1) : 0 ?>%</div>
                    <div class="text-slate-600 text-xs">Approval Rate</div>
                </div>
                <div class="text-center p-3 bg-slate-50 rounded-lg">
                    <div class="text-xl font-bold text-amber-600 mb-1"><?= $statistics['pending'] + $statistics['under_review'] ?></div>
                    <div class="text-slate-600 text-xs">Awaiting Review</div>
                </div>
            </div>
        </div>

        <!-- Recent Trends -->
        <div class="bg-white rounded-lg p-4 shadow-sm border border-slate-200 border-l-4 border-l-gsu-blue">
            <h3 class="text-base font-semibold text-slate-900 mb-3 flex items-center">
                <i class="fas fa-trending-up text-gsu-blue mr-2 text-sm"></i>Recent Trends
            </h3>
            <div class="space-y-3">
                <div>
                    <div class="flex justify-between items-center mb-1.5">
                        <span class="text-slate-700 text-sm">Student Applications</span>
                        <span class="px-2.5 py-0.5 bg-gsu-blue text-white rounded-full text-xs font-medium"><?= $typeStats['student'] ?></span>
                    </div>
                    <div class="w-full bg-slate-200 rounded-full h-2">
                        <div class="bg-gsu-blue h-2 rounded-full transition-all duration-300" style="width: <?= $statistics['total_applications'] > 0 ? ($typeStats['student'] / $statistics['total_applications']) * 100 : 0 ?>%"></div>
                    </div>
                </div>
                
                <div>
                    <div class="flex justify-between items-center mb-1.5">
                        <span class="text-slate-700 text-sm">Employee Applications</span>
                        <span class="px-2.5 py-0.5 bg-cyan-500 text-white rounded-full text-xs font-medium"><?= $typeStats['employee'] ?></span>
                    </div>
                    <div class="w-full bg-slate-200 rounded-full h-2">
                        <div class="bg-cyan-500 h-2 rounded-full transition-all duration-300" style="width: <?= $statistics['total_applications'] > 0 ? ($typeStats['employee'] / $statistics['total_applications']) * 100 : 0 ?>%"></div>
                    </div>
                </div>
                
                <div>
                    <div class="flex justify-between items-center mb-1.5">
                        <span class="text-slate-700 text-sm">Visitor Applications</span>
                        <span class="px-2.5 py-0.5 bg-amber-500 text-white rounded-full text-xs font-medium"><?= $typeStats['non_cspcean'] ?></span>
                    </div>
                    <div class="w-full bg-slate-200 rounded-full h-2">
                        <div class="bg-amber-500 h-2 rounded-full transition-all duration-300" style="width: <?= $statistics['total_applications'] > 0 ? ($typeStats['non_cspcean'] / $statistics['total_applications']) * 100 : 0 ?>%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script>
// Robust Chart.js loading with multiple fallbacks
function loadChartJS() {
    return new Promise((resolve, reject) => {
        // Check if Chart.js is already loaded
        if (typeof Chart !== 'undefined') {
            console.log('✅ Chart.js already available, version:', Chart.version);
            resolve();
            return;
        }
        
        console.log('📦 Loading Chart.js...');
        
        // Try primary CDN
        const script = document.createElement('script');
        script.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.js';
        script.async = true;
        
        script.onload = function() {
            if (typeof Chart !== 'undefined') {
                console.log('✅ Chart.js loaded successfully from primary CDN, version:', Chart.version);
                resolve();
            } else {
                console.warn('⚠️ Script loaded but Chart.js not available, trying fallback...');
                tryFallback();
            }
        };
        
        script.onerror = function() {
            console.warn('⚠️ Primary CDN failed, trying fallback...');
            document.head.removeChild(script);
            tryFallback();
        };
        
        function tryFallback() {
            const fallbackScript = document.createElement('script');
            fallbackScript.src = 'https://unpkg.com/chart.js@4.4.1/dist/chart.umd.js';
            fallbackScript.async = true;
            
            fallbackScript.onload = function() {
                if (typeof Chart !== 'undefined') {
                    console.log('✅ Chart.js loaded successfully from fallback CDN, version:', Chart.version);
                    resolve();
                } else {
                    console.error('❌ Fallback CDN loaded but Chart.js still not available');
                    reject(new Error('Chart.js failed to load from both CDNs'));
                }
            };
            
            fallbackScript.onerror = function() {
                console.error('❌ Both CDNs failed to load Chart.js');
                document.head.removeChild(fallbackScript);
                reject(new Error('Failed to load Chart.js from all CDNs'));
            };
            
            document.head.appendChild(fallbackScript);
        }
        
        document.head.appendChild(script);
    });
}

document.addEventListener('DOMContentLoaded', function() {
    console.log('📊 Statistics page loaded');
    
    // Load Chart.js and then initialize charts
    loadChartJS()
        .then(() => {
            console.log('🎯 Chart.js ready, initializing charts...');
            initializeCharts();
            
            // Start real-time updates after charts are ready
            startStatisticsRealTimeUpdates();
        })
        .catch((error) => {
            console.error('❌ Failed to load Chart.js:', error);
            showChartError();
        });
});

function showChartError() {
    // Show error message in chart containers
    const containers = ['monthlyChart', 'statusChart', 'typeChart'];
    containers.forEach(id => {
        const canvas = document.getElementById(id);
        if (canvas) {
            const parent = canvas.parentElement;
            parent.innerHTML = `
                <div class="flex items-center justify-center h-full text-slate-500">
                    <div class="text-center">
                        <i class="fas fa-exclamation-triangle text-4xl mb-4"></i>
                        <p>Unable to load charts</p>
                        <p class="text-sm">Please refresh the page</p>
                    </div>
                </div>
            `;
        }
    });
}

function initializeCharts() {
    // Monthly Applications Chart
    try {
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        // Store chart reference globally for updates
        window.monthlyChart = new Chart(monthlyCtx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                datasets: [{
                    label: 'Applications',
                    data: [<?= implode(',', array_values($monthlyStats)) ?>],
                    borderColor: '#1e40af',
                    backgroundColor: 'rgba(30, 64, 175, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                aspectRatio: 2,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
        console.log('✅ Monthly chart created successfully');
    } catch (error) {
        console.error('❌ Error creating monthly chart:', error);
    }

    // Status Distribution Chart
    try {
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: ['Pending', 'Under Review', 'Approved', 'Rejected', 'Expired'],
                datasets: [{
                    data: [
                        <?= $statistics['pending'] ?>,
                        <?= $statistics['under_review'] ?>,
                        <?= $statistics['approved'] ?>,
                        <?= $statistics['rejected'] ?>,
                        <?= $statistics['expired'] ?>
                    ],
                    backgroundColor: [
                        '#f59e0b',
                        '#06b6d4',
                        '#10b981',
                        '#ef4444',
                        '#64748b'
                    ],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                aspectRatio: 1,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true
                        }
                    }
                }
            }
        });
        console.log('✅ Status chart created successfully');
    } catch (error) {
        console.error('❌ Error creating status chart:', error);
    }

    // Applicant Type Chart
    try {
        const typeCtx = document.getElementById('typeChart').getContext('2d');
        new Chart(typeCtx, {
            type: 'bar',
            data: {
                labels: ['Students', 'Employees', 'Visitors'],
                datasets: [{
                    label: 'Applications',
                    data: [<?= $typeStats['student'] ?>, <?= $typeStats['employee'] ?>, <?= $typeStats['non_cspcean'] ?>],
                    backgroundColor: ['#1e40af', '#06b6d4', '#f59e0b'],
                    borderColor: ['#1d4ed8', '#0891b2', '#d97706'],
                    borderWidth: 2,
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                aspectRatio: 1.5,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
        console.log('✅ Type chart created successfully');
    } catch (error) {
        console.error('❌ Error creating type chart:', error);
    }
    
    console.log('🎆 All charts initialized successfully!');
}

function exportStatistics() {
    console.log('📄 Starting PDF export of vehicle pass statistics...');
    
    // Show loading state
    const exportButton = document.querySelector('button[onclick="exportStatistics()"]');
    if (exportButton) {
        const originalContent = exportButton.innerHTML;
        exportButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Generating PDF...';
        exportButton.disabled = true;
        
        // Reset button after 10 seconds if something goes wrong
        setTimeout(() => {
            exportButton.innerHTML = originalContent;
            exportButton.disabled = false;
        }, 10000);
    }
    
    try {
        // Navigate to the PDF export endpoint
        const exportUrl = '<?= base_url('gsu/vehicle-pass/export') ?>';
        console.log('🔗 Redirecting to PDF export URL:', exportUrl);
        
        // Create a temporary form to trigger the PDF download
        const form = document.createElement('form');
        form.method = 'GET';
        form.action = exportUrl;
        form.style.display = 'none';
        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
        
        // Reset button after a short delay
        setTimeout(() => {
            if (exportButton) {
                exportButton.innerHTML = '<i class="fas fa-download mr-2"></i> Export Report';
                exportButton.disabled = false;
            }
        }, 2000);
        
        // Show success message using the existing toast system
        if (window.Utils && window.Utils.showToast) {
            window.Utils.showToast('PDF report is being generated and downloaded...', 'success', 5000);
        } else {
            console.log('✅ PDF report generation started successfully!');
        }
        
    } catch (error) {
        console.error('❌ Error during PDF export:', error);
        
        // Reset button on error
        if (exportButton) {
            exportButton.innerHTML = '<i class="fas fa-download mr-2"></i> Export Report';
            exportButton.disabled = false;
        }
        
        // Show error message
        if (window.Utils && window.Utils.showToast) {
            window.Utils.showToast('Failed to generate PDF report. Please try again.', 'error', 5000);
        } else {
            alert('Failed to generate PDF report. Please try again.');
        }
    }
}

// Auto-refresh every 30 seconds for real-time data
let statisticsUpdateInterval;

function startStatisticsRealTimeUpdates() {
    // Update statistics every 30 seconds
    statisticsUpdateInterval = setInterval(function() {
        updateStatisticsData();
    }, 30000);
    
    console.log('✨ Statistics real-time updates started - checking every 30 seconds');
}

function updateStatisticsData() {
    console.log('🔄 Fetching updated statistics...', new Date().toLocaleTimeString());
    
    // Update last updated time
    updateStatsLastUpdatedTime();
    
    fetch('<?= base_url('gsu/api/dashboard-stats') ?>', {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/json'
        },
        cache: 'no-cache'
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        if (data.success && data.stats) {
            updateStatisticsCards(data.stats);
            updateStatsConnectionStatus(true);
            
            // If charts exist, update them with new data
            if (data.monthlyApplications) {
                updateChartsData(data.monthlyApplications);
            }
            
            console.log('✅ Statistics updated successfully');
        }
    })
    .catch(error => {
        console.warn('⚠️ Statistics update failed:', error);
        updateStatsConnectionStatus(false, error.message);
    });
}

function updateStatsConnectionStatus(isConnected, errorMessage = null) {
    const statusElement = document.getElementById('stats-realtime-status');
    const statusDot = statusElement?.querySelector('.w-2.h-2');
    const statusText = statusElement?.querySelector('span');
    
    if (statusElement && statusDot && statusText) {
        if (isConnected) {
            statusDot.className = 'w-2 h-2 bg-green-400 rounded-full animate-pulse';
            statusText.className = 'text-xs text-green-600 font-medium';
            statusText.textContent = 'Live (30s)';
            statusElement.title = 'Real-time updates active';
        } else {
            statusDot.className = 'w-2 h-2 bg-red-400 rounded-full animate-ping';
            statusText.className = 'text-xs text-red-600 font-medium';
            statusText.textContent = 'Offline';
            statusElement.title = errorMessage || 'Connection failed';
        }
    }
}

function updateStatsLastUpdatedTime() {
    const lastUpdatedElement = document.getElementById('stats-last-updated');
    if (lastUpdatedElement) {
        const now = new Date();
        lastUpdatedElement.textContent = `Updated ${now.toLocaleTimeString()}`;
    }
}

function updateStatisticsCards(stats) {
    // Update the statistics cards with animation
    const updates = [
        { id: 'total', value: stats.total || stats.total_applications || 0 },
        { id: 'pending', value: stats.pending || 0 },
        { id: 'under_review', value: stats.under_review || stats.underReview || 0 },
        { id: 'approved', value: stats.approved || 0 },
        { id: 'rejected', value: stats.rejected || 0 },
        { id: 'expired', value: stats.expired || 0 }
    ];
    
    updates.forEach(update => {
        const elements = document.querySelectorAll(`[data-stat="${update.id}"], #stat-${update.id}`);
        elements.forEach(element => {
            const currentValue = parseInt(element.textContent) || 0;
            if (currentValue !== update.value) {
                // Add animation
                element.style.transform = 'scale(1.1)';
                element.style.color = '#3C50E0';
                
                // Update value
                element.textContent = update.value;
                
                // Remove animation
                setTimeout(() => {
                    element.style.transform = '';
                    element.style.color = '';
                }, 500);
            }
        });
    });
}

function updateChartsData(monthlyData) {
    // Update charts if they exist and have new data
    if (window.monthlyChart && monthlyData) {
        // Update monthly chart data
        const applications = monthlyData.map(item => parseInt(item.count));
        const approved = monthlyData.map(item => parseInt(item.approved_count));
        
        window.monthlyChart.data.datasets[0].data = applications;
        if (window.monthlyChart.data.datasets[1]) {
            window.monthlyChart.data.datasets[1].data = approved;
        }
        
        window.monthlyChart.update('none'); // Update without animation
    }
}

// Auto-reload fallback every 5 minutes
setInterval(() => {
    location.reload();
}, 300000);

// Cleanup on page unload
window.addEventListener('beforeunload', function() {
    if (statisticsUpdateInterval) {
        clearInterval(statisticsUpdateInterval);
    }
});

// Initialize real-time notifications on statistics page
document.addEventListener('DOMContentLoaded', function() {
    console.log('📊 Statistics page loaded - initializing real-time updates');
    
    // Check if global notification functions are available
    if (typeof initializeRealTimeNotifications === 'function') {
        console.log('✅ Real-time notifications available on statistics page');
    } else {
        console.warn('⚠️ Real-time notifications not available - this may affect notification display');
    }
    
    // Check if notification badge is present and accessible
    const notificationBadge = document.getElementById('notification-count');
    if (notificationBadge) {
        console.log('✅ Notification badge found on statistics page:', notificationBadge.textContent);
    } else {
        console.warn('⚠️ Notification badge not found - notifications may not display properly');
    }
    
    // Verify data is available
    const vehiclePassStats = <?= json_encode($vehiclePassStats ?? []) ?>;
    console.log('📊 Vehicle pass statistics data:', vehiclePassStats);
});
</script>
<?= $this->endSection() ?>