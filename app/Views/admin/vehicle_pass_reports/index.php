<?= $this->extend('layouts/admin/skydash_admin_layout') ?>

<?= $this->section('page_title') ?>Vehicle Pass Statistics & Reports<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
<li class="breadcrumb-item active">Vehicle Pass Statistics</li>
<?= $this->endSection() ?>

<?= $this->section('page_styles') ?>
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<style>
.stats-card {
    border-left: 4px solid;
    transition: all 0.3s ease;
    height: 100%;
}
.stats-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 16px rgba(0,0,0,0.1);
}
.stats-primary { border-left-color: #4C51BF; }
.stats-success { border-left-color: #10B981; }
.stats-warning { border-left-color: #F59E0B; }
.stats-danger { border-left-color: #EF4444; }
.stats-info { border-left-color: #3B82F6; }
.metric-value {
    font-size: 2rem;
    font-weight: 700;
    line-height: 1.2;
}
.metric-label {
    font-size: 0.875rem;
    color: #6B7280;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.metric-subtitle {
    font-size: 0.75rem;
    color: #9CA3AF;
    margin-top: 0.25rem;
}
.chart-container {
    position: relative;
    height: 300px;
}
.filter-chip {
    display: inline-block;
    padding: 0.5rem 1rem;
    margin: 0.25rem;
    border-radius: 20px;
    border: 2px solid #E5E7EB;
    background: white;
    cursor: pointer;
    transition: all 0.2s;
    font-size: 0.875rem;
}
.filter-chip:hover {
    border-color: #4C51BF;
    background: #EEF2FF;
}
.filter-chip.active {
    border-color: #4C51BF;
    background: #4C51BF;
    color: white;
}
.stats-icon {
    font-size: 2.5rem;
    opacity: 0.2;
}
.revenue-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
}
.revenue-card .metric-label {
    color: rgba(255,255,255,0.8);
}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<!-- Page Header -->
<div class="row">
    <div class="col-12 mb-3">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h3 class="mb-1">
                    <i class="mdi mdi-car-multiple text-primary"></i>
                    Vehicle Pass Statistics Dashboard
                </h3>
                <p class="text-muted mb-0">Comprehensive analytics and revenue tracking</p>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-outline-secondary" onclick="refreshData()">
                    <i class="mdi mdi-refresh"></i> Refresh
                </button>
                <button class="btn btn-primary" onclick="exportPDF()">
                    <i class="mdi mdi-file-pdf-box"></i> Export PDF
                </button>
                <button class="btn btn-success" onclick="exportReports()">
                    <i class="mdi mdi-file-excel"></i> Export CSV
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Quick Date Range Filters -->
<div class="row mb-3">
    <div class="col-12">
        <div class="card">
            <div class="card-body py-3">
                <div class="d-flex flex-wrap align-items-center">
                    <span class="me-3 fw-bold text-muted">Quick Filters:</span>
                    <div class="filter-chip active" data-range="week" onclick="selectDateRange('week', this)">
                        <i class="mdi mdi-calendar-week"></i> This Week
                    </div>
                    <div class="filter-chip" data-range="month" onclick="selectDateRange('month', this)">
                        <i class="mdi mdi-calendar-month"></i> This Month
                    </div>
                    <div class="filter-chip" data-range="quarter" onclick="selectDateRange('quarter', this)">
                        <i class="mdi mdi-calendar-range"></i> Last 3 Months
                    </div>
                    <div class="filter-chip" data-range="year" onclick="selectDateRange('year', this)">
                        <i class="mdi mdi-calendar"></i> This Year
                    </div>
                    <div class="filter-chip" data-range="custom" onclick="showCustomDatePicker()">
                        <i class="mdi mdi-calendar-edit"></i> Custom Range
                    </div>
                </div>
                
                <!-- Custom Date Range (Hidden by default) -->
                <div id="custom-date-range" class="mt-3" style="display: none;">
                    <div class="row">
                        <div class="col-md-4">
                            <label class="form-label">Start Date</label>
                            <input type="date" id="start-date" class="form-control" value="<?= date('Y-m-01') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">End Date</label>
                            <input type="date" id="end-date" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button class="btn btn-primary w-100" onclick="applyCustomDateRange()">
                                <i class="mdi mdi-check"></i> Apply Range
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Revenue Summary Cards -->
<div class="row">
    <div class="col-md-3 grid-margin stretch-card">
        <div class="card revenue-card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="metric-label mb-2">Total Revenue</p>
                        <h2 class="metric-value mb-0" id="total-revenue">₱0.00</h2>
                        <p class="metric-subtitle mb-0" id="revenue-subtitle">from approved passes</p>
                    </div>
                    <div>
                        <i class="mdi mdi-cash-multiple stats-icon text-white"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 grid-margin stretch-card">
        <div class="card stats-card stats-success">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="metric-label mb-2">Average Price</p>
                        <h2 class="metric-value text-success mb-0" id="avg-price">₱0.00</h2>
                        <p class="metric-subtitle mb-0">per application</p>
                    </div>
                    <div>
                        <i class="mdi mdi-currency-php stats-icon text-success"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 grid-margin stretch-card">
        <div class="card stats-card stats-info">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="metric-label mb-2">Approval Rate</p>
                        <h2 class="metric-value text-info mb-0" id="approval-rate">0%</h2>
                        <p class="metric-subtitle mb-0" id="approval-subtitle">of applications</p>
                    </div>
                    <div>
                        <i class="mdi mdi-chart-line stats-icon text-info"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 grid-margin stretch-card">
        <div class="card stats-card stats-warning">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="metric-label mb-2">Avg Processing</p>
                        <h2 class="metric-value text-warning mb-0" id="avg-processing">0</h2>
                        <p class="metric-subtitle mb-0">days to approve</p>
                    </div>
                    <div>
                        <i class="mdi mdi-clock-outline stats-icon text-warning"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Status Statistics Cards -->
<div class="row">
    <div class="col-xl-2 col-sm-6 grid-margin stretch-card">
        <div class="card stats-card stats-primary">
            <div class="card-body">
                <div class="text-center">
                    <p class="metric-label mb-2">Total Applications</p>
                    <h3 class="metric-value text-primary mb-0" id="total-applications">0</h3>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-sm-6 grid-margin stretch-card">
        <div class="card stats-card stats-success">
            <div class="card-body">
                <div class="text-center">
                    <p class="metric-label mb-2">Approved</p>
                    <h3 class="metric-value text-success mb-0" id="approved-applications">0</h3>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-sm-6 grid-margin stretch-card">
        <div class="card stats-card stats-warning">
            <div class="card-body">
                <div class="text-center">
                    <p class="metric-label mb-2">Pending</p>
                    <h3 class="metric-value text-warning mb-0" id="pending-applications">0</h3>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-sm-6 grid-margin stretch-card">
        <div class="card stats-card stats-danger">
            <div class="card-body">
                <div class="text-center">
                    <p class="metric-label mb-2">Rejected</p>
                    <h3 class="metric-value text-danger mb-0" id="rejected-applications">0</h3>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-sm-6 grid-margin stretch-card">
        <div class="card stats-card stats-info">
            <div class="card-body">
                <div class="text-center">
                    <p class="metric-label mb-2">This Month</p>
                    <h3 class="metric-value text-info mb-0" id="this-month-applications">0</h3>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-sm-6 grid-margin stretch-card">
        <div class="card stats-card stats-success">
            <div class="card-body">
                <div class="text-center">
                    <p class="metric-label mb-2">Active Passes</p>
                    <h3 class="metric-value text-success mb-0" id="active-passes">0</h3>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="row">
    <!-- Applicant Type Breakdown -->
    <div class="col-md-6 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title mb-3">Applicant Type Distribution</h4>
                <div class="chart-container">
                    <canvas id="applicantTypeChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Revenue by Type -->
    <div class="col-md-6 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title mb-3">Revenue by Applicant Type</h4>
                <div class="chart-container">
                    <canvas id="revenueByTypeChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Daily Trends Chart -->
<div class="row">
    <div class="col-md-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title mb-3">Daily Application & Revenue Trends</h4>
                <div class="chart-container" style="height: 350px;">
                    <canvas id="dailyTrendsChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Applicant Type Revenue Breakdown Table -->
<div class="row">
    <div class="col-md-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title mb-3">Revenue Breakdown by Applicant Type</h4>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Applicant Type</th>
                                <th class="text-center">Total Applications</th>
                                <th class="text-center">Approved</th>
                                <th class="text-center">Approval Rate</th>
                                <th class="text-end">Total Revenue</th>
                                <th class="text-end">Avg Price</th>
                            </tr>
                        </thead>
                        <tbody id="type-breakdown-tbody">
                            <tr>
                                <td colspan="6" class="text-center py-4">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="visually-hidden">Loading...</span>
                                    </div>
                                    <p class="mt-2 text-muted">Loading data...</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Reports Table -->
<div class="row">
    <div class="col-md-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title mb-3">Recent Vehicle Pass Applications</h4>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Application #</th>
                                <th>Name</th>
                                <th>Type</th>
                                <th>Vehicle</th>
                                <th>Plate Number</th>
                                <th>Sticker #</th>
                                <th class="text-end">Price</th>
                                <th>Approval Stage</th>
                                <th>Status</th>
                                <th>Applied Date</th>
                            </tr>
                        </thead>
                        <tbody id="reports-tbody">
                            <tr>
                                <td colspan="10" class="text-center py-5">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="sr-only">Loading...</span>
                                    </div>
                                    <p class="text-muted mt-2">Loading reports...</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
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
<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script>
// Global variables
let currentRange = 'week';
let applicantTypeChart, revenueByTypeChart, dailyTrendsChart;
let loadDebounceTimer = null;

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    initializeCharts();
    loadStats();
    loadApplicantBreakdown();
    loadDailyTrends();
    loadReports();
});

// Select date range filter with debounce
function selectDateRange(range, element) {
    currentRange = range;
    
    // Update active state immediately for better UX
    document.querySelectorAll('.filter-chip').forEach(chip => {
        chip.classList.remove('active');
    });
    element.classList.add('active');
    
    // Hide custom date picker
    document.getElementById('custom-date-range').style.display = 'none';
    
    // Debounce data loading to prevent multiple rapid calls
    clearTimeout(loadDebounceTimer);
    loadDebounceTimer = setTimeout(() => {
        // Use Promise.all to load all data in parallel
        Promise.all([
            loadStats(),
            loadApplicantBreakdown(),
            loadDailyTrends(),
            loadReports()
        ]).then(() => {
            console.log('✅ All data refreshed for range:', range);
        });
    }, 150); // 150ms debounce - fast enough to feel instant, prevents duplicate calls
}

// Show custom date picker
function showCustomDatePicker() {
    currentRange = 'custom';
    
    // Update active state
    document.querySelectorAll('.filter-chip').forEach(chip => {
        chip.classList.remove('active');
    });
    document.querySelector('[data-range="custom"]').classList.add('active');
    
    // Show custom date range
    document.getElementById('custom-date-range').style.display = 'block';
}

// Apply custom date range
function applyCustomDateRange() {
    loadStats();
    loadApplicantBreakdown();
    loadDailyTrends();
    loadReports();
}

// Load statistics (returns promise for parallel loading)
function loadStats() {
    const startDate = document.getElementById('start-date').value;
    const endDate = document.getElementById('end-date').value;
    
    const params = new URLSearchParams({
        range: currentRange,
        start_date: startDate,
        end_date: endDate
    });
    
    return fetch(`<?= base_url('admin/vehicle-pass-reports/stats') ?>?${params}`)
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                updateStats(result.stats);
            } else {
                console.error('Failed to load stats:', result);
            }
        })
        .catch(error => {
            console.error('Error loading stats:', error);
        });
}

// Update statistics cards
function updateStats(stats) {
    // Revenue metrics
    document.getElementById('total-revenue').textContent = '₱' + formatNumber(stats.total_revenue);
    document.getElementById('avg-price').textContent = '₱' + formatNumber(stats.avg_price);
    document.getElementById('approval-rate').textContent = stats.approval_rate + '%';
    document.getElementById('avg-processing').textContent = stats.avg_processing_days;
    
    // Status counts
    document.getElementById('total-applications').textContent = stats.total_applications;
    document.getElementById('approved-applications').textContent = stats.approved_count;
    document.getElementById('pending-applications').textContent = stats.pending_count;
    document.getElementById('rejected-applications').textContent = stats.rejected_count;
    document.getElementById('this-month-applications').textContent = stats.this_month_applications;
    document.getElementById('active-passes').textContent = stats.active_passes;
    
    // Subtitles
    document.getElementById('revenue-subtitle').textContent = `from ${stats.approved_count} approved passes`;
    document.getElementById('approval-subtitle').textContent = `${stats.approved_count} of ${stats.total_applications} approved`;
}

// Load applicant type breakdown (returns promise for parallel loading)
function loadApplicantBreakdown() {
    const startDate = document.getElementById('start-date').value;
    const endDate = document.getElementById('end-date').value;
    
    const params = new URLSearchParams({
        range: currentRange,
        start_date: startDate,
        end_date: endDate
    });
    
    return fetch(`<?= base_url('admin/vehicle-pass-reports/applicant-breakdown') ?>?${params}`)
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                updateApplicantCharts(result.breakdown);
                updateTypeBreakdownTable(result.breakdown);
            }
        })
        .catch(error => {
            console.error('Error loading breakdown:', error);
        });
}

// Load daily trends (returns promise for parallel loading)
function loadDailyTrends() {
    const startDate = document.getElementById('start-date').value;
    const endDate = document.getElementById('end-date').value;
    
    const params = new URLSearchParams({
        range: currentRange,
        start_date: startDate,
        end_date: endDate
    });
    
    return fetch(`<?= base_url('admin/vehicle-pass-reports/daily-trends') ?>?${params}`)
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                updateDailyTrendsChart(result.trends);
            }
        })
        .catch(error => {
            console.error('Error loading trends:', error);
        });
}

// Load reports table (returns promise for parallel loading)
function loadReports() {
    const startDate = document.getElementById('start-date').value;
    const endDate = document.getElementById('end-date').value;
    
    return fetch('<?= base_url('admin/vehicle-pass-reports/data') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            date_from: startDate,
            date_to: endDate,
            status: '',
            applicant_type: ''
        })
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            updateReportsTable(result.reports);
        } else {
            console.error('Failed to load reports:', result);
        }
    })
    .catch(error => {
        console.error('Error loading reports:', error);
        // Show error in table
        const tbody = document.getElementById('reports-tbody');
        tbody.innerHTML = `
            <tr>
                <td colspan="10" class="text-center py-4">
                    <i class="mdi mdi-alert-circle text-danger" style="font-size: 2rem;"></i>
                    <p class="text-danger mt-2">Error loading reports</p>
                </td>
            </tr>
        `;
    });
}

// Update reports table
function updateReportsTable(reports) {
    const tbody = document.getElementById('reports-tbody');
    
    if (reports.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="10" class="text-center py-4">
                    <i class="mdi mdi-information-outline text-muted" style="font-size: 2rem;"></i>
                    <p class="text-muted mt-2">No applications found</p>
                </td>
            </tr>
        `;
        return;
    }
    
    tbody.innerHTML = reports.map(report => {
        const statusBadge = getStatusBadge(report.status);
        const typeBadge = getTypeBadge(report.applicant_type);
        const approvalBadge = getApprovalBadge(report.approval_stage);
        const price = report.price ? '₱' + formatNumber(report.price) : '-';
        
        return `
            <tr style="cursor: pointer;" onclick="openVehiclePassModal(${report.id})" title="Click to view details">
                <td><strong>${report.application_number || 'N/A'}</strong></td>
                <td>${report.student_name || 'N/A'}</td>
                <td>${typeBadge}</td>
                <td>${report.vehicle_make} ${report.vehicle_model}</td>
                <td>${report.plate_number}</td>
                <td>${report.sticker_number || '<span class="text-muted">-</span>'}</td>
                <td class="text-end"><strong>${price}</strong></td>
                <td>${approvalBadge}</td>
                <td>${statusBadge}</td>
                <td>${formatDate(report.created_at)}</td>
            </tr>
        `;
    }).join('');
}

// Update type breakdown table
function updateTypeBreakdownTable(breakdown) {
    const tbody = document.getElementById('type-breakdown-tbody');
    
    if (breakdown.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6" class="text-center py-4">
                    <p class="text-muted">No data available</p>
                </td>
            </tr>
        `;
        return;
    }
    
    tbody.innerHTML = breakdown.map(type => {
        const approvalRate = type.count > 0 ? ((type.approved / type.count) * 100).toFixed(1) : 0;
        const avgPrice = type.approved > 0 ? (type.revenue / type.approved) : 0;
        
        return `
            <tr>
                <td><strong>${capitalizeFirst(type.applicant_type)}</strong></td>
                <td class="text-center">${type.count}</td>
                <td class="text-center"><span class="badge badge-success">${type.approved}</span></td>
                <td class="text-center">${approvalRate}%</td>
                <td class="text-end"><strong>₱${formatNumber(type.revenue)}</strong></td>
                <td class="text-end">₱${formatNumber(avgPrice)}</td>
            </tr>
        `;
    }).join('');
}

// Initialize charts
function initializeCharts() {
    // Applicant Type Chart
    const applicantCtx = document.getElementById('applicantTypeChart').getContext('2d');
    applicantTypeChart = new Chart(applicantCtx, {
        type: 'doughnut',
        data: {
            labels: [],
            datasets: [{
                data: [],
                backgroundColor: ['#4C51BF', '#10B981', '#F59E0B'],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
    
    // Revenue by Type Chart
    const revenueCtx = document.getElementById('revenueByTypeChart').getContext('2d');
    revenueByTypeChart = new Chart(revenueCtx, {
        type: 'bar',
        data: {
            labels: [],
            datasets: [{
                label: 'Revenue (₱)',
                data: [],
                backgroundColor: ['#4C51BF', '#10B981', '#F59E0B'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '₱' + formatNumber(value);
                        }
                    }
                }
            }
        }
    });
    
    // Daily Trends Chart
    const trendsCtx = document.getElementById('dailyTrendsChart').getContext('2d');
    dailyTrendsChart = new Chart(trendsCtx, {
        type: 'line',
        data: {
            labels: [],
            datasets: [
                {
                    label: 'Applications',
                    data: [],
                    borderColor: '#4C51BF',
                    backgroundColor: 'rgba(76, 81, 191, 0.1)',
                    tension: 0.4,
                    fill: true,
                    yAxisID: 'y'
                },
                {
                    label: 'Revenue (₱)',
                    data: [],
                    borderColor: '#10B981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    tension: 0.4,
                    fill: true,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false
            },
            plugins: {
                legend: {
                    position: 'top'
                }
            },
            scales: {
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    title: {
                        display: true,
                        text: 'Applications'
                    }
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    title: {
                        display: true,
                        text: 'Revenue (₱)'
                    },
                    grid: {
                        drawOnChartArea: false
                    },
                    ticks: {
                        callback: function(value) {
                            return '₱' + formatNumber(value);
                        }
                    }
                }
            }
        }
    });
}

// Update applicant charts
function updateApplicantCharts(breakdown) {
    const labels = breakdown.map(b => capitalizeFirst(b.applicant_type));
    const counts = breakdown.map(b => parseInt(b.count));
    const revenues = breakdown.map(b => parseFloat(b.revenue));
    
    // Update applicant type chart
    applicantTypeChart.data.labels = labels;
    applicantTypeChart.data.datasets[0].data = counts;
    applicantTypeChart.update();
    
    // Update revenue chart
    revenueByTypeChart.data.labels = labels;
    revenueByTypeChart.data.datasets[0].data = revenues;
    revenueByTypeChart.update();
}

// Update daily trends chart
function updateDailyTrendsChart(trends) {
    const dates = trends.map(t => formatDate(t.date));
    const applications = trends.map(t => parseInt(t.applications));
    const revenues = trends.map(t => parseFloat(t.revenue));
    
    dailyTrendsChart.data.labels = dates;
    dailyTrendsChart.data.datasets[0].data = applications;
    dailyTrendsChart.data.datasets[1].data = revenues;
    dailyTrendsChart.update();
}

// Refresh data (parallel loading for better performance)
function refreshData() {
    Promise.all([
        loadStats(),
        loadApplicantBreakdown(),
        loadDailyTrends(),
        loadReports()
    ]).then(() => {
        console.log('✅ Data refresh complete');
    });
}

// Export reports
function exportReports() {
    const startDate = document.getElementById('start-date').value;
    const endDate = document.getElementById('end-date').value;
    
    const params = new URLSearchParams({
        date_from: startDate,
        date_to: endDate,
        status: '',
        applicant_type: ''
    });
    
    window.location.href = `<?= base_url('admin/vehicle-pass-reports/export') ?>?${params}`;
}

// Export reports as PDF
function exportPDF() {
    const startDate = document.getElementById('start-date').value;
    const endDate = document.getElementById('end-date').value;
    
    const params = new URLSearchParams({
        date_from: startDate,
        date_to: endDate,
        status: '',
        applicant_type: ''
    });
    
    window.location.href = `<?= base_url('admin/vehicle-pass-reports/export-pdf') ?>?${params}`;
}

// Utility functions
function formatNumber(num) {
    return parseFloat(num).toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
}

function capitalizeFirst(str) {
    return str.charAt(0).toUpperCase() + str.slice(1);
}

function getStatusBadge(status) {
    const badges = {
        'approved': '<span class="badge badge-success">Approved</span>',
        'pending': '<span class="badge badge-warning">Pending</span>',
        'rejected': '<span class="badge badge-danger">Rejected</span>',
        'cancelled': '<span class="badge badge-secondary">Cancelled</span>'
    };
    return badges[status] || '<span class="badge badge-secondary">' + status + '</span>';
}

function getTypeBadge(type) {
    const badges = {
        'student': '<span class="badge badge-primary">Student</span>',
        'employee': '<span class="badge badge-info">Employee</span>',
        'visitor': '<span class="badge badge-warning">Visitor</span>'
    };
    return badges[type] || '<span class="badge badge-secondary">' + type + '</span>';
}

function getApprovalBadge(stage) {
    if (!stage) return '-';
    const badges = {
        'pending': '<span class="badge badge-secondary">Pending</span>',
        'partially_approved': '<span class="badge badge-warning">Partial</span>',
        'fully_approved': '<span class="badge badge-success">Full</span>'
    };
    return badges[stage] || '<span class="badge badge-secondary">' + stage + '</span>';
}

// Vehicle Pass Modal Functions
let currentModalApplicationId = null;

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

// Refresh modal content
function refreshVehiclePassModal() {
    if (currentModalApplicationId) {
        loadVehiclePassModalContent(currentModalApplicationId);
    }
}
</script>
<?= $this->endSection() ?>
