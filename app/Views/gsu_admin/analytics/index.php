<?= $this->extend('layouts/gsu_admin/main_layout') ?>

<?= $this->section('page_title') ?>University Analytics<?= $this->endSection() ?>

<?= $this->section('main_content') ?>
<div class="gsu-dashboard">
    <!-- Analytics Header -->
    <div class="dashboard-welcome">
        <div class="flex justify-between items-center">
            <div>
                <h1 class="text-3xl font-bold mb-2">University Analytics</h1>
                <p class="text-lg opacity-90">Comprehensive insights into university operations and performance</p>
            </div>
            <div class="flex gap-3">
                <button class="action-btn" onclick="exportAnalytics()">
                    <i class="fas fa-download"></i>
                    Export Report
                </button>
                <button class="action-btn secondary" onclick="scheduleReport()">
                    <i class="fas fa-calendar"></i>
                    Schedule Report
                </button>
            </div>
        </div>
    </div>
    
    <!-- Key Performance Indicators -->
    <div class="quick-stats-grid">
        <div class="gsu-metric-card">
            <div class="metric-label">Total Enrolled Students</div>
            <div class="metric-value" id="totalStudents">0</div>
            <div class="metric-trend trend-up">
                <i class="fas fa-arrow-up"></i> 5.2% from last year
            </div>
        </div>
        
        <div class="gsu-metric-card">
            <div class="metric-label">E-commerce Revenue</div>
            <div class="metric-value" id="totalRevenue">₱0</div>
            <div class="metric-trend trend-up">
                <i class="fas fa-arrow-up"></i> 18.7% growth
            </div>
        </div>
        
        <div class="gsu-metric-card">
            <div class="metric-label">System Transactions</div>
            <div class="metric-value" id="totalTransactions">0</div>
            <div class="metric-trend trend-up">
                <i class="fas fa-arrow-up"></i> 12.3% increase
            </div>
        </div>
        
        <div class="gsu-metric-card">
            <div class="metric-label">Department Efficiency</div>
            <div class="metric-value">94.8%</div>
            <div class="metric-trend trend-up">
                <i class="fas fa-check-circle"></i> Excellent
            </div>
        </div>
    </div>
    
    <!-- Analytics Charts Grid -->
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-8">
        <!-- Student Enrollment Trends -->
        <div class="gsu-card">
            <div class="p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="section-title">
                        <i class="fas fa-users"></i>
                        Student Enrollment Trends
                    </h3>
                    <select class="px-3 py-1 border border-gray-300 rounded-md text-sm" onchange="updateEnrollmentChart(this.value)">
                        <option value="semester">By Semester</option>
                        <option value="year">By Year</option>
                        <option value="department">By Department</option>
                    </select>
                </div>
                <div class="h-80">
                    <canvas id="enrollmentChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Revenue Analysis -->
        <div class="gsu-card">
            <div class="p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="section-title">
                        <i class="fas fa-chart-line"></i>
                        Revenue Analysis
                    </h3>
                    <select class="px-3 py-1 border border-gray-300 rounded-md text-sm" onchange="updateRevenueChart(this.value)">
                        <option value="monthly">Monthly</option>
                        <option value="quarterly">Quarterly</option>
                        <option value="yearly">Yearly</option>
                    </select>
                </div>
                <div class="h-80">
                    <canvas id="revenueAnalysisChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Department Performance -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-8">
        <div class="xl:col-span-2">
            <div class="gsu-card">
                <div class="p-6">
                    <h3 class="section-title">
                        <i class="fas fa-building"></i>
                        Department Performance Analysis
                    </h3>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Department</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Students</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Revenue</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Growth</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200" id="departmentTableBody">
                                <!-- Data will be loaded via JavaScript -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <div>
            <div class="gsu-card">
                <div class="p-6">
                    <h3 class="section-title">
                        <i class="fas fa-pie-chart"></i>
                        Resource Utilization
                    </h3>
                    <div class="h-64">
                        <canvas id="utilizationChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- System Health and Security -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- System Health Metrics -->
        <div class="gsu-card">
            <div class="p-6">
                <h3 class="section-title">
                    <i class="fas fa-heartbeat"></i>
                    System Health Metrics
                </h3>
                <div class="space-y-4">
                    <div class="flex justify-between items-center">
                        <span class="text-sm font-medium">Database Performance</span>
                        <div class="flex items-center">
                            <div class="w-32 bg-gray-200 rounded-full h-2 mr-2">
                                <div class="bg-green-500 h-2 rounded-full" style="width: 96%"></div>
                            </div>
                            <span class="text-sm text-green-600">96%</span>
                        </div>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm font-medium">Server Uptime</span>
                        <div class="flex items-center">
                            <div class="w-32 bg-gray-200 rounded-full h-2 mr-2">
                                <div class="bg-green-500 h-2 rounded-full" style="width: 99%"></div>
                            </div>
                            <span class="text-sm text-green-600">99.9%</span>
                        </div>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm font-medium">API Response Time</span>
                        <div class="flex items-center">
                            <div class="w-32 bg-gray-200 rounded-full h-2 mr-2">
                                <div class="bg-yellow-500 h-2 rounded-full" style="width: 82%"></div>
                            </div>
                            <span class="text-sm text-yellow-600">245ms</span>
                        </div>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-sm font-medium">Security Score</span>
                        <div class="flex items-center">
                            <div class="w-32 bg-gray-200 rounded-full h-2 mr-2">
                                <div class="bg-green-500 h-2 rounded-full" style="width: 94%"></div>
                            </div>
                            <span class="text-sm text-green-600">94%</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Security Analytics -->
        <div class="gsu-card">
            <div class="p-6">
                <h3 class="section-title">
                    <i class="fas fa-shield-alt"></i>
                    Security Analytics
                </h3>
                <div class="space-y-4">
                    <div class="flex justify-between items-center p-3 bg-green-50 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-check-circle text-green-500 mr-2"></i>
                            <span class="text-sm">Successful Logins Today</span>
                        </div>
                        <span class="font-semibold text-green-600" id="successfulLogins">0</span>
                    </div>
                    <div class="flex justify-between items-center p-3 bg-yellow-50 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-triangle text-yellow-500 mr-2"></i>
                            <span class="text-sm">Failed Login Attempts</span>
                        </div>
                        <span class="font-semibold text-yellow-600" id="failedLogins">0</span>
                    </div>
                    <div class="flex justify-between items-center p-3 bg-blue-50 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-globe text-blue-500 mr-2"></i>
                            <span class="text-sm">API Requests Today</span>
                        </div>
                        <span class="font-semibold text-blue-600" id="apiRequests">0</span>
                    </div>
                    <div class="flex justify-between items-center p-3 bg-red-50 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-ban text-red-500 mr-2"></i>
                            <span class="text-sm">Blocked Attempts</span>
                        </div>
                        <span class="font-semibold text-red-600" id="blockedAttempts">0</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    initializeUniversityAnalytics();
    loadAnalyticsData();
    initializeAnalyticsCharts();
});

function initializeUniversityAnalytics() {
    console.log('University analytics initialized');
    
    // Auto-refresh analytics every 10 minutes
    setInterval(loadAnalyticsData, 600000);
}

function loadAnalyticsData() {
    // Load university metrics
    fetch('/gsu-admin/api/analytics/metrics')
        .then(response => response.json())
        .then(data => {
            updateAnalyticsMetrics(data);
        })
        .catch(error => {
            console.error('Error loading analytics metrics:', error);
        });
    
    // Load department data
    loadDepartmentData();
    
    // Load security data
    loadSecurityData();
}

function updateAnalyticsMetrics(data) {
    document.getElementById('totalStudents').textContent = (data.totalStudents || 0).toLocaleString();
    document.getElementById('totalRevenue').textContent = '₱' + (data.totalRevenue || 0).toLocaleString();
    document.getElementById('totalTransactions').textContent = (data.totalTransactions || 0).toLocaleString();
}

function loadDepartmentData() {
    fetch('/gsu-admin/api/analytics/departments')
        .then(response => response.json())
        .then(departments => {
            updateDepartmentTable(departments);
        })
        .catch(error => {
            console.error('Error loading department data:', error);
        });
}

function updateDepartmentTable(departments) {
    const tbody = document.getElementById('departmentTableBody');
    tbody.innerHTML = departments.map(dept => `
        <tr>
            <td class="px-4 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${dept.name}</td>
            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500">${dept.students.toLocaleString()}</td>
            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500">₱${dept.revenue.toLocaleString()}</td>
            <td class="px-4 py-4 whitespace-nowrap text-sm ${dept.growth >= 0 ? 'text-green-600' : 'text-red-600'}">
                <i class="fas fa-arrow-${dept.growth >= 0 ? 'up' : 'down'}"></i> ${Math.abs(dept.growth)}%
            </td>
            <td class="px-4 py-4 whitespace-nowrap">
                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${getStatusClass(dept.status)}">
                    ${dept.status}
                </span>
            </td>
        </tr>
    `).join('');
}

function loadSecurityData() {
    fetch('/gsu-admin/api/analytics/security')
        .then(response => response.json())
        .then(data => {
            document.getElementById('successfulLogins').textContent = data.successfulLogins || 0;
            document.getElementById('failedLogins').textContent = data.failedLogins || 0;
            document.getElementById('apiRequests').textContent = (data.apiRequests || 0).toLocaleString();
            document.getElementById('blockedAttempts').textContent = data.blockedAttempts || 0;
        })
        .catch(error => {
            console.error('Error loading security data:', error);
        });
}

function initializeAnalyticsCharts() {
    // Enrollment Chart
    const enrollmentCtx = document.getElementById('enrollmentChart').getContext('2d');
    window.enrollmentChart = new Chart(enrollmentCtx, {
        type: 'line',
        data: {
            labels: ['Fall 2022', 'Spring 2023', 'Fall 2023', 'Spring 2024', 'Fall 2024'],
            datasets: [{
                label: 'Total Enrollment',
                data: [1450, 1520, 1580, 1640, 1720],
                borderColor: 'rgb(30, 58, 138)',
                backgroundColor: 'rgba(30, 58, 138, 0.1)',
                tension: 0.1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
    
    // Revenue Analysis Chart
    const revenueCtx = document.getElementById('revenueAnalysisChart').getContext('2d');
    window.revenueChart = new Chart(revenueCtx, {
        type: 'bar',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
            datasets: [{
                label: 'E-commerce Revenue',
                data: [85000, 92000, 88000, 96000, 105000, 112000],
                backgroundColor: 'rgba(245, 158, 11, 0.8)',
                borderColor: 'rgb(245, 158, 11)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '₱' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });
    
    // Resource Utilization Chart
    const utilizationCtx = document.getElementById('utilizationChart').getContext('2d');
    window.utilizationChart = new Chart(utilizationCtx, {
        type: 'doughnut',
        data: {
            labels: ['Computing Resources', 'Storage', 'Network', 'Available'],
            datasets: [{
                data: [35, 25, 15, 25],
                backgroundColor: [
                    'rgba(30, 58, 138, 0.8)',
                    'rgba(245, 158, 11, 0.8)',
                    'rgba(16, 185, 129, 0.8)',
                    'rgba(156, 163, 175, 0.8)'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });
}

function updateEnrollmentChart(period) {
    // Update enrollment chart based on selected period
    console.log('Updating enrollment chart for period:', period);
}

function updateRevenueChart(period) {
    // Update revenue chart based on selected period
    console.log('Updating revenue chart for period:', period);
}

function getStatusClass(status) {
    const classes = {
        'Excellent': 'bg-green-100 text-green-800',
        'Good': 'bg-blue-100 text-blue-800',
        'Fair': 'bg-yellow-100 text-yellow-800',
        'Poor': 'bg-red-100 text-red-800'
    };
    return classes[status] || 'bg-gray-100 text-gray-800';
}

function exportAnalytics() {
    window.open('/gsu-admin/api/analytics/export');
}

function scheduleReport() {
    // Implementation for scheduling reports
    alert('Report scheduling feature will be implemented');
}
</script>
<?= $this->endSection() ?> 