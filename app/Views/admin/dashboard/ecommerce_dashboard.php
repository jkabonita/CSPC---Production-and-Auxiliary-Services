<?= $this->extend('layouts/admin/skydash_admin_layout') ?>

<?= $this->section('page_title') ?>Dashboard<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
<span class="breadcrumb-item">Overview</span>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<!-- Clean, Focused Admin Dashboard -->
<div class="space-y-6">
    
    <!-- Welcome Banner - Simplified -->
    <div class="row">
        <div class="col-md-12 grid-margin">
            <div class="card bg-primary text-white">
                <div class="card-body py-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h3 class="mb-1 font-weight-bold text-white">Welcome, <?= esc(session('admin_name') ?? 'Administrator') ?>!</h3>
                            <p class="mb-0 text-white-50">Here's your store overview for today</p>
                        </div>
                        <div class="d-none d-sm-block">
                            <i class="mdi mdi-chart-line icon-lg text-white-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Essential Stats Cards -->
    <div class="row">
        
        <!-- Total Orders -->
        <div class="col-xl-3 col-sm-6 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-9">
                            <div class="d-flex align-items-center align-self-start">
                                <h3 class="mb-0"><?= number_format($stats['total_orders'] ?? 0) ?></h3>
                                <p class="text-success ms-2 mb-0 font-weight-medium">
                                    <?= ($stats['growth_rate'] ?? 0) >= 0 ? '+' : '' ?><?= abs($stats['growth_rate'] ?? 0) ?>%
                                </p>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="icon icon-box-success">
                                <span class="mdi mdi-cart icon-item"></span>
                            </div>
                        </div>
                    </div>
                    <h6 class="text-muted font-weight-normal">Total Orders</h6>
                </div>
            </div>
        </div>

        <!-- Revenue -->
        <div class="col-xl-3 col-sm-6 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-9">
                            <div class="d-flex align-items-center align-self-start">
                                <h3 class="mb-0">₱<?= $stats['total_revenue_formatted'] ?? '0.00' ?></h3>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="icon icon-box-success">
                                <span class="mdi mdi-currency-php icon-item"></span>
                            </div>
                        </div>
                    </div>
                    <h6 class="text-muted font-weight-normal">Total Revenue</h6>
                </div>
            </div>
        </div>

        <!-- Pending Orders -->
        <div class="col-xl-3 col-sm-6 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-9">
                            <div class="d-flex align-items-center align-self-start">
                                <h3 class="mb-0 <?= (($stats['pending_orders'] ?? 0) > 0 ? 'text-warning' : 'text-success') ?>">
                                    <?= number_format($stats['pending_orders'] ?? 0) ?>
                                </h3>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="icon <?= (($stats['pending_orders'] ?? 0) > 0 ? 'icon-box-warning' : 'icon-box-success') ?>">
                                <span class="mdi mdi-clock icon-item"></span>
                            </div>
                        </div>
                    </div>
                    <h6 class="text-muted font-weight-normal">Pending Orders</h6>
                </div>
            </div>
        </div>

        <!-- Low Stock -->
        <div class="col-xl-3 col-sm-6 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-9">
                            <div class="d-flex align-items-center align-self-start">
                                <h3 class="mb-0 <?= (($stats['low_stock_count'] ?? 0) > 0 ? 'text-danger' : 'text-success') ?>">
                                    <?= number_format($stats['low_stock_count'] ?? 0) ?>
                                </h3>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="icon <?= (($stats['low_stock_count'] ?? 0) > 0 ? 'icon-box-danger' : 'icon-box-success') ?>">
                                <span class="mdi mdi-package-variant icon-item"></span>
                            </div>
                        </div>
                    </div>
                    <h6 class="text-muted font-weight-normal">Low Stock Items</h6>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions - Essential Only -->
    <div class="row">
        <div class="col-md-12 grid-margin">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title mb-3">Quick Actions</h4>
                    <div class="row">
                        <div class="col-sm-3">
                            <div class="d-grid">
                                <button type="button" onclick="openQRScanner()" class="btn btn-primary">
                                    <i class="mdi mdi-qrcode me-2"></i>QR Scanner
                                </button>
                            </div>
                        </div>
                        <div class="col-sm-3">
                            <div class="d-grid">
                                <a href="<?= base_url('admin/orders') ?>" class="btn btn-outline-primary">
                                    <i class="mdi mdi-shopping me-2"></i>View Orders
                                </a>
                            </div>
                        </div>
                        <div class="col-sm-3">
                            <div class="d-grid">
                                <a href="<?= base_url('admin/products/create') ?>" class="btn btn-outline-success">
                                    <i class="mdi mdi-plus me-2"></i>Add Product
                                </a>
                            </div>
                        </div>
                        <div class="col-sm-3">
                            <div class="d-grid">
                                <a href="<?= base_url('admin/reports') ?>" class="btn btn-outline-info">
                                    <i class="mdi mdi-chart-bar me-2"></i>Reports
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Section - Simplified -->
    <div class="row">
        
        <!-- Revenue Chart -->
        <div class="col-md-6 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4 class="card-title mb-0">Revenue Trend</h4>
                        <select id="revenue-period" class="form-select form-select-sm" style="width: auto;">
                            <option value="7days">7 Days</option>
                            <option value="30days">30 Days</option>
                            <option value="90days">3 Months</option>
                        </select>
                    </div>
                    <div class="chart-container">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Order Status Chart -->
        <div class="col-md-6 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title mb-3">Order Status</h4>
                    <div class="chart-container">
                        <canvas id="orderStatusChart"></canvas>
                    </div>
                    <div id="orderStatusChart-legend" class="mt-3">
                        <!-- Legend will be populated -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Orders - Streamlined -->
    <div class="row">
        <div class="col-md-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4 class="card-title mb-0">Recent Orders</h4>
                        <div class="btn-group btn-group-sm">
                            <button type="button" onclick="updateRecentOrders()" class="btn btn-outline-primary" title="Refresh">
                                <i class="mdi mdi-refresh"></i>
                            </button>
                            <a href="<?= base_url('admin/orders') ?>" class="btn btn-primary">
                                <i class="mdi mdi-eye me-1"></i>View All
                            </a>
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Order</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="recent-orders-tbody">
                                <tr>
                                    <td colspan="6" class="text-center py-4">
                                        <div class="d-flex align-items-center justify-content-center">
                                            <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                                            <span class="text-muted">Loading recent orders...</span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Order Details Modal - Simplified -->
<div class="modal fade" id="orderDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="mdi mdi-receipt me-2"></i>Order Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="order-details-content">
                <div class="d-flex justify-content-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script>
// Dashboard Variables
let revenueChart, orderStatusChart;
let dashboardIntervals = {};

// Initialize Dashboard
document.addEventListener('DOMContentLoaded', function() {
    console.log('🎨 Admin Dashboard Loading...');
    
    // Initialize charts
    initializeCharts();
    
    // Start real-time updates
    startRealTimeUpdates();
    
    // Load recent orders
    updateRecentOrders();
    
    console.log('✅ Admin Dashboard Ready');
});

// Initialize Charts
function initializeCharts() {
    initializeRevenueChart();
    initializeOrderStatusChart();
}

// Revenue Chart
function initializeRevenueChart(period = '7days') {
    const ctx = document.getElementById('revenueChart');
    if (!ctx) return;

    fetch(`<?= base_url('admin/dashboard/revenueData') ?>?period=${period}`)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                console.error('Revenue data error:', data.error);
                return;
            }

            if (revenueChart) revenueChart.destroy();

            revenueChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: data.dates || [],
                    datasets: [{
                        label: 'Revenue (PHP)',
                        data: data.revenues || [],
                        borderColor: '#4B49AC',
                        backgroundColor: 'rgba(75, 73, 172, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return '₱' + context.parsed.y.toLocaleString();
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false }
                        },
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
        })
        .catch(error => {
            console.error('Failed to load revenue data:', error);
        });
}

// Order Status Chart
function initializeOrderStatusChart() {
    const ctx = document.getElementById('orderStatusChart');
    if (!ctx) return;

    fetch('<?= base_url('admin/dashboard/orderStatusData') ?>')
        .then(response => response.json())
        .then(data => {
            if (orderStatusChart) orderStatusChart.destroy();

            orderStatusChart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: data.labels || [],
                    datasets: [{
                        data: data.data || [],
                        backgroundColor: ['#FFC107', '#17A2B8', '#4B49AC', '#57C5B6', '#DC3545'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    cutout: '70%'
                }
            });
            
            updateOrderStatusLegend(data);
        })
        .catch(error => {
            console.error('Failed to load order status data:', error);
        });
}

function updateOrderStatusLegend(data) {
    const legendContainer = document.getElementById('orderStatusChart-legend');
    if (!legendContainer || !data.labels) return;
    
    const colors = ['#FFC107', '#17A2B8', '#4B49AC', '#57C5B6', '#DC3545'];
    
    legendContainer.innerHTML = data.labels.map((label, index) => `
        <div class="d-flex justify-content-between align-items-center py-1">
            <div class="d-flex align-items-center">
                <div class="rounded-circle me-2" style="width: 12px; height: 12px; background-color: ${colors[index]}"></div>
                <small class="text-muted">${label}</small>
            </div>
            <small class="font-weight-bold">${data.data[index] || 0}</small>
        </div>
    `).join('');
}

// Real-time Updates
function startRealTimeUpdates() {
    dashboardIntervals.orders = setInterval(updateRecentOrders, 60000);
}

function updateRecentOrders() {
    fetch('<?= base_url('admin/dashboard/recent-orders-data') ?>')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.orders) {
                updateOrdersTable(data.orders);
            }
        })
        .catch(error => console.error('Failed to update recent orders:', error));
}

function updateOrdersTable(orders) {
    const tbody = document.getElementById('recent-orders-tbody');
    if (!tbody) return;

    if (orders.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6" class="text-center py-4">
                    <div class="text-muted">
                        <i class="mdi mdi-inbox-outline mb-2" style="font-size: 2rem;"></i>
                        <p class="mb-0">No recent orders found</p>
                    </div>
                </td>
            </tr>
        `;
        return;
    }

    tbody.innerHTML = orders.map(order => `
        <tr>
            <td>
                <a href="javascript:void(0)" onclick="viewOrderDetails(${order.id})" 
                   class="text-primary font-weight-bold">
                    #${order.order_number || order.id}
                </a>
            </td>
            <td>
                <div class="d-flex align-items-center">
                    <div class="me-3">
                        <div class="rounded-circle bg-light d-flex align-items-center justify-content-center" 
                             style="width: 32px; height: 32px;">
                            <i class="mdi mdi-account text-muted"></i>
                        </div>
                    </div>
                    <div>
                        <div class="font-weight-medium">${order.student_name || 'Unknown'}</div>
                        <small class="text-muted">${order.student_number || ''}</small>
                    </div>
                </div>
            </td>
            <td>
                <span class="font-weight-bold">₱${order.total_amount || '0.00'}</span>
            </td>
            <td>
                <span class="badge ${getStatusBadgeClass(order.status)}">
                    ${order.status ? order.status.charAt(0).toUpperCase() + order.status.slice(1) : 'Unknown'}
                </span>
            </td>
            <td>
                <small class="text-muted">
                    ${order.created_at ? new Date(order.created_at).toLocaleDateString() : 'Unknown'}
                </small>
            </td>
            <td>
                <button onclick="viewOrderDetails(${order.id})" 
                        class="btn btn-sm btn-outline-primary" title="View Details">
                    <i class="mdi mdi-eye"></i>
                </button>
            </td>
        </tr>
    `).join('');
}

function getStatusBadgeClass(status) {
    const classes = {
        'pending': 'badge-warning',
        'confirmed': 'badge-info',
        'ready': 'badge-primary',
        'completed': 'badge-success',
        'cancelled': 'badge-danger'
    };
    return classes[status] || 'badge-secondary';
}

// Modal Functions
function viewOrderDetails(orderId) {
    const modal = new bootstrap.Modal(document.getElementById('orderDetailsModal'));
    modal.show();
    
    // Load order details
    fetch(`<?= base_url('admin/orders/view/') ?>${orderId}`)
        .then(response => response.json())
        .then(data => {
            const content = document.getElementById('order-details-content');
            if (data.success) {
                content.innerHTML = data.html || '<p class="text-center">Order details loaded successfully</p>';
            } else {
                content.innerHTML = `
                    <div class="text-center py-4">
                        <i class="mdi mdi-alert-circle text-danger" style="font-size: 3rem;"></i>
                        <p class="text-muted mt-2">${data.message || 'Failed to load order details'}</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Failed to load order details:', error);
            document.getElementById('order-details-content').innerHTML = `
                <div class="text-center py-4">
                    <i class="mdi mdi-wifi-off text-danger" style="font-size: 3rem;"></i>
                    <p class="text-muted mt-2">Connection error. Please try again.</p>
                </div>
            `;
        });
}

// Revenue period change handler
document.addEventListener('change', function(e) {
    if (e.target && e.target.id === 'revenue-period') {
        const selectedPeriod = e.target.value;
        initializeRevenueChart(selectedPeriod);
    }
});

// Cleanup on page unload
window.addEventListener('beforeunload', () => {
    Object.values(dashboardIntervals).forEach(interval => {
        if (interval) clearInterval(interval);
    });
    
    if (revenueChart) revenueChart.destroy();
    if (orderStatusChart) orderStatusChart.destroy();
});
</script>
<?= $this->endSection() ?>