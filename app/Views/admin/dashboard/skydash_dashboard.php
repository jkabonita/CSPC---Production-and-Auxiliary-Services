<?= $this->extend('layouts/admin/skydash_admin_layout') ?>

<?= $this->section('page_title') ?>Dashboard<?= $this->endSection() ?>

<?= $this->section('page_styles') ?>
<style>
/* Clickable row styles for recent orders */
.clickable-row {
    cursor: pointer;
    transition: background-color 0.2s ease;
}

.clickable-row:hover {
    background-color: rgba(0, 123, 255, 0.08) !important;
}

#recent-orders-table tbody tr.clickable-row:hover td {
    background-color: transparent;
}
</style>
<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
<li class="breadcrumb-item active">Overview</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<!-- Welcome Section -->
<div class="row">
    <div class="col-md-6 grid-margin stretch-card">
        <div class="card tale-bg">
            <div class="card-people mt-auto">
                <img src="<?= base_url('assets/admin/skydash/images/dashboard/people.svg') ?>?v=<?= time() ?>" 
                     alt="people" 
                     style="max-width: 100%; height: auto;"
                     onerror="this.onerror=null; this.src='<?= base_url('assets/admin/skydash/images/dashboard/people.png') ?>?v=<?= time() ?>'; console.log('SVG failed, trying PNG');"
                     onload="console.log('Dashboard people image loaded successfully');">
                <div class="weather-info">
                    <div class="d-flex">
                        <div>
                            <h2 class="mb-0 font-weight-normal">
                                <i class="icon-grid me-2"></i>
                                <span id="current-time"><?= date('H:i') ?></span>
                            </h2>
                        </div>
                        <div class="ms-2">
                            <h4 class="location font-weight-normal">Welcome, <?= esc(session('admin_name') ?? 'Administrator') ?>!</h4>
                            <h6 class="font-weight-normal">ProdAXsys Admin Panel</h6>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 grid-margin transparent">
        <div class="row">
            <div class="col-md-6 mb-4 stretch-card transparent">
                <div class="card card-tale">
                    <div class="card-body">
                        <p class="mb-4">Today's Orders</p>
                        <p class="fs-30 mb-2" id="todays-orders"><?= number_format($stats['todays_orders'] ?? 0) ?></p>
                        <p><?= ($stats['orders_growth'] ?? 0) >= 0 ? '+' : '' ?><?= abs($stats['orders_growth'] ?? 0) ?>% (vs yesterday)</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-4 stretch-card transparent">
                <div class="card card-dark-blue">
                    <div class="card-body">
                        <p class="mb-4">Total Revenue</p>
                        <p class="fs-30 mb-2">₱<?= $stats['total_revenue_formatted'] ?? '0.00' ?></p>
                        <p><?= ($stats['revenue_growth'] ?? 0) >= 0 ? '+' : '' ?><?= abs($stats['revenue_growth'] ?? 0) ?>% (30 days)</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 mb-4 mb-lg-0 stretch-card transparent">
                <div class="card card-light-blue">
                    <div class="card-body">
                        <p class="mb-4">Vehicle Passes</p>
                        <p class="fs-30 mb-2"><?= number_format($stats['total_vehicle_passes'] ?? 0) ?></p>
                        <p><?= number_format($stats['pending_vehicle_passes'] ?? 0) ?> pending review</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 stretch-card transparent">
                <div class="card card-light-danger">
                    <div class="card-body">
                        <p class="mb-4">Active Students</p>
                        <p class="fs-30 mb-2"><?= number_format($stats['total_students'] ?? 0) ?></p>
                        <p><?= number_format($stats['new_students_month'] ?? 0) ?> new this month</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title mb-4">Quick Actions</h4>
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <button type="button" onclick="openQRScanner()" class="btn btn-primary btn-lg w-100 d-flex align-items-center justify-content-center gap-2">
                            <i class="fa fa-qrcode"></i>
                            <span>Smart QR Scanner</span>
                        </button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="<?= base_url('admin/orders?status=pending') ?>" class="btn btn-warning btn-lg w-100 d-flex align-items-center justify-content-center gap-2">
                            <i class="icon-bag"></i>
                            <span>Pending Orders</span>
                            <?php if (($stats['pending_orders'] ?? 0) > 0): ?>
                                <span class="badge badge-light"><?= $stats['pending_orders'] ?></span>
                            <?php endif; ?>
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="<?= base_url('admin/vehicle_pass?status=pending') ?>" class="btn btn-info btn-lg w-100 d-flex align-items-center justify-content-center gap-2">
                            <i class="fa fa-car"></i>
                            <span>Vehicle Pass Review</span>
                            <?php if (($stats['pending_vehicle_passes'] ?? 0) > 0): ?>
                                <span class="badge badge-light"><?= $stats['pending_vehicle_passes'] ?></span>
                            <?php endif; ?>
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="<?= base_url('admin/products/create') ?>" class="btn btn-success btn-lg w-100 d-flex align-items-center justify-content-center gap-2">
                            <i class="icon-plus"></i>
                            <span>Add Product</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="row">
    <div class="col-md-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <p class="card-title">Revenue Overview</p>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-light dropdown-toggle" type="button" id="revenueFilterDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="mdi mdi-filter"></i> Filter
                        </button>
                        <ul class="dropdown-menu" aria-labelledby="revenueFilterDropdown">
                            <li><a class="dropdown-item" href="javascript:void(0);" onclick="updateChart('7days'); return false;">Last 7 Days</a></li>
                            <li><a class="dropdown-item" href="javascript:void(0);" onclick="updateChart('30days'); return false;">Last 30 Days</a></li>
                            <li><a class="dropdown-item" href="javascript:void(0);" onclick="updateChart('90days'); return false;">Last 3 Months</a></li>
                        </ul>
                    </div>
                </div>
                <p class="font-weight-500">Track your revenue performance and growth trends over time.</p>
                <div id="sales-chart-legend" class="chartjs-legend mt-4 mb-2"></div>
                <canvas id="sales-chart" style="height: 400px;"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Status Distribution and Recent Activity -->
<div class="row">
    <div class="col-md-6 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">Order Status Distribution</h4>
                <div class="d-flex justify-content-center">
                    <canvas id="order-status-chart" style="height: 300px;"></canvas>
                </div>
                <div id="order-status-legend" class="mt-3">
                    <!-- Legend will be populated by JavaScript -->
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="card-title mb-0">Recent Activity</h4>
                    <button class="btn btn-sm btn-primary" onclick="refreshActivity()">
                        <i class="icon-refresh"></i>
                    </button>
                </div>
                <div id="recent-activity" style="max-height: 350px; overflow-y: auto;">
                    <!-- Activity items will be loaded via AJAX -->
                    <div class="text-center py-4">
                        <div class="spinner-border spinner-border-sm text-primary" role="status">
                            <span class="sr-only">Loading...</span>
                        </div>
                        <p class="mt-2 text-muted">Loading recent activity...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Orders Table -->
<div class="row">
    <div class="col-md-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="card-title mb-0">Recent Orders</h4>
                    <div class="d-flex gap-2">
                        <button class="btn btn-sm btn-light" onclick="refreshOrders()">
                            <i class="icon-refresh"></i> Refresh
                        </button>
                        <a href="<?= base_url('admin/orders') ?>" class="btn btn-sm btn-primary">
                            <i class="icon-eye"></i> View All
                        </a>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-striped" id="recent-orders-table">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody id="recent-orders-tbody">
                            <!-- Orders will be loaded via AJAX -->
                            <tr>
                                <td colspan="5" class="text-center py-4">
                                    <div class="spinner-border spinner-border-sm text-primary" role="status">
                                        <span class="sr-only">Loading...</span>
                                    </div>
                                    <p class="mt-2 text-muted">Loading recent orders...</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Order Detail Modal -->
<div class="modal fade" id="orderDetailModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="mdi mdi-receipt"></i> Order Details
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="order-detail-content">
                <!-- Order details will be loaded here -->
            </div>
            <div class="modal-footer">
                <div id="modal-action-buttons" class="me-auto">
                    <!-- Adaptive action buttons will be populated here -->
                </div>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close"></i> Close
                </button>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script>
// Dashboard Charts and Functionality
let salesChart = null;
let orderStatusChart = null;

// Initialize Dashboard
document.addEventListener('DOMContentLoaded', function() {
    console.log('🎨 Skydash Dashboard Initialization Started');
    
    // Wait for Chart.js to be available
    function waitForChart() {
        if (typeof Chart !== 'undefined') {
            console.log('✅ Chart.js is ready');
            // Initialize charts
            initializeSalesChart();
            initializeOrderStatusChart();
        } else {
            console.log('⏳ Waiting for Chart.js...');
            setTimeout(waitForChart, 100);
        }
    }
    
    waitForChart();
    
    // Load data
    loadRecentOrders();
    loadRecentActivity();
    
    // Update time every minute
    updateCurrentTime();
    setInterval(updateCurrentTime, 60000);
    
    // Auto-refresh data every 5 minutes
    setInterval(() => {
        loadRecentOrders();
        loadRecentActivity();
        updateDashboardStats();
    }, 300000);
    
    console.log('✅ Skydash Dashboard initialized successfully');
});

// Initialize Sales Chart
function initializeSalesChart(period = '7days') {
    // Check if Chart.js is available
    if (typeof Chart === 'undefined') {
        console.error('Chart.js is not loaded');
        return;
    }
    
    const canvas = document.getElementById('sales-chart');
    if (!canvas) {
        console.error('Sales chart canvas not found');
        return;
    }
    
    const ctx = canvas.getContext('2d');
    
    fetch(`<?= base_url('admin/dashboard/revenueData') ?>?period=${period}`)
        .then(response => response.json())
        .then(data => {
            if (salesChart) salesChart.destroy();
            
            salesChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: data.dates || [],
                    datasets: [{
                        label: 'Revenue (PHP)',
                        data: data.revenues || [],
                        borderColor: '#3f51b5',
                        backgroundColor: 'rgba(63, 81, 181, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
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
        .catch(error => console.error('Failed to load revenue data:', error));
}

// Initialize Order Status Chart
function initializeOrderStatusChart() {
    // Check if Chart.js is available
    if (typeof Chart === 'undefined') {
        console.error('Chart.js is not loaded');
        return;
    }
    
    const canvas = document.getElementById('order-status-chart');
    if (!canvas) {
        console.error('Order status chart canvas not found');
        return;
    }
    
    const ctx = canvas.getContext('2d');
    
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
                        backgroundColor: [
                            '#f39c12',
                            '#3498db', 
                            '#9b59b6',
                            '#27ae60',
                            '#e74c3c'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    }
                }
            });
            
            // Update legend
            updateOrderStatusLegend(data);
        })
        .catch(error => console.error('Failed to load order status data:', error));
}

function updateOrderStatusLegend(data) {
    const legendContainer = document.getElementById('order-status-legend');
    if (!data.labels) return;
    
    const colors = ['#f39c12', '#3498db', '#9b59b6', '#27ae60', '#e74c3c'];
    
    legendContainer.innerHTML = data.labels.map((label, index) => `
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="d-flex align-items-center">
                <div class="me-2" style="width: 12px; height: 12px; background-color: ${colors[index]}; border-radius: 50%;"></div>
                <span class="text-muted">${label}</span>
            </div>
            <strong>${data.data[index] || 0}</strong>
        </div>
    `).join('');
}

// Load Recent Orders
function loadRecentOrders() {
    fetch('<?= base_url('admin/dashboard/recent-orders-data') ?>')
        .then(response => response.json())
        .then(data => {
            const tbody = document.getElementById('recent-orders-tbody');
            
            if (data.success && data.orders && data.orders.length > 0) {
                tbody.innerHTML = data.orders.map(order => `
                    <tr class="clickable-row" data-order-id="${order.id}" onclick="viewOrder(${order.id})" style="cursor: pointer;">
                        <td>
                            <strong class="text-primary">#${order.order_number || order.id}</strong>
                        </td>
                        <td>
                            <div>
                                <div class="font-weight-medium">${order.student_name || 'Unknown'}</div>
                                <small class="text-muted">${order.student_number || ''}</small>
                            </div>
                        </td>
                        <td>
                            <strong>₱${order.total_amount || '0.00'}</strong>
                        </td>
                        <td>
                            <span class="badge badge-${getStatusColor(order.status)}">${order.status || 'Unknown'}</span>
                        </td>
                        <td>
                            <small class="text-muted">${order.created_at ? new Date(order.created_at).toLocaleDateString() : 'Unknown'}</small>
                        </td>
                    </tr>
                `).join('');
            } else {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="5" class="text-center py-4">
                            <i class="icon-inbox text-muted" style="font-size: 2rem;"></i>
                            <p class="text-muted mt-2">No recent orders found</p>
                        </td>
                    </tr>
                `;
            }
        })
        .catch(error => {
            console.error('Failed to load recent orders:', error);
            document.getElementById('recent-orders-tbody').innerHTML = `
                <tr>
                    <td colspan="5" class="text-center py-4 text-danger">
                        <i class="icon-alert-circle" style="font-size: 2rem;"></i>
                        <p class="mt-2">Failed to load orders</p>
                    </td>
                </tr>
            `;
        });
}

// Load Recent Activity
function loadRecentActivity() {
    fetch('<?= base_url('admin/dashboard/recent-activity') ?>')
        .then(response => response.json())
        .then(data => {
            const container = document.getElementById('recent-activity');
            
            if (data.success && data.activities && data.activities.length > 0) {
                container.innerHTML = data.activities.map(activity => `
                    <div class="d-flex align-items-start mb-3 pb-3 border-bottom">
                        <div class="me-3">
                            <div class="icon-sm bg-${activity.type || 'primary'} text-white rounded-circle d-flex align-items-center justify-content-center">
                                <i class="${activity.icon || 'icon-activity'}"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1">
                            <h6 class="mb-1">${activity.title}</h6>
                            <p class="text-muted small mb-1">${activity.description}</p>
                            <small class="text-muted">${activity.time}</small>
                        </div>
                    </div>
                `).join('');
            } else {
                container.innerHTML = `
                    <div class="text-center py-4">
                        <i class="icon-clock text-muted" style="font-size: 2rem;"></i>
                        <p class="text-muted mt-2">No recent activity</p>
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Failed to load recent activity:', error);
            document.getElementById('recent-activity').innerHTML = `
                <div class="text-center py-4 text-danger">
                    <i class="icon-alert-circle" style="font-size: 2rem;"></i>
                    <p class="mt-2">Failed to load activity</p>
                </div>
            `;
        });
}

// Helper Functions
function getStatusColor(status) {
    const colors = {
        'pending': 'warning',
        'confirmed': 'info',
        'ready': 'primary',
        'completed': 'success',
        'cancelled': 'danger'
    };
    return colors[status] || 'secondary';
}

function updateCurrentTime() {
    const now = new Date();
    document.getElementById('current-time').textContent = now.toLocaleTimeString('en-US', {
        hour: '2-digit',
        minute: '2-digit',
        hour12: false
    });
}

function updateChart(period) {
    console.log('🔄 Updating revenue chart for period:', period);
    
    // Show loading state
    const canvas = document.getElementById('sales-chart');
    if (canvas) {
        const ctx = canvas.getContext('2d');
        ctx.clearRect(0, 0, canvas.width, canvas.height);
    }
    
    // Update chart with new period
    initializeSalesChart(period);
}

function refreshOrders() {
    loadRecentOrders();
}

function refreshActivity() {
    loadRecentActivity();
}

function viewOrder(orderId) {
    const modal = new bootstrap.Modal(document.getElementById('orderDetailModal'));
    const content = $('#order-detail-content');
    const actionButtonsContainer = $('#modal-action-buttons');
    
    content.html('<div class="text-center"><div class="spinner-border text-primary"></div><br>Loading...</div>');
    actionButtonsContainer.html('');
    
    modal.show();
    
    $.get(`<?= base_url('admin/orders/view') ?>/${orderId}`)
        .done(function(response) {
            if (response.success) {
                content.html(response.html);
                
                if (response.order) {
                    populateModalActionButtons(response.order, actionButtonsContainer);
                }
            } else {
                content.html(`<div class="alert alert-danger">${response.message}</div>`);
            }
        })
        .fail(function() {
            content.html('<div class="alert alert-danger">Failed to load order details</div>');
        });
}

// Populate modal action buttons based on order status
function populateModalActionButtons(orderData, container) {
    const orderId = orderData.id;
    const orderNumber = orderData.order_number || 'N/A';
    const status = (orderData.status || 'pending').toLowerCase();
    
    let buttons = '';
    
    switch (status) {
        case 'pending':
            buttons += `
                <button class="btn btn-success me-2" onclick="updateOrderStatusFromModal(${orderId}, 'confirmed')" title="Confirm this order">
                    <i class="mdi mdi-check-circle"></i> Confirm Order
                </button>
                <button class="btn btn-warning me-2" onclick="cancelOrderFromModal(${orderId}, '${orderNumber}')" title="Cancel this order">
                    <i class="mdi mdi-cancel"></i> Cancel Order
                </button>
            `;
            break;
            
        case 'confirmed':
            buttons += `
                <button class="btn btn-info me-2" onclick="updateOrderStatusFromModal(${orderId}, 'ready')" title="Mark as ready for pickup">
                    <i class="mdi mdi-truck-delivery"></i> Ready for Pickup
                </button>
                <button class="btn btn-warning me-2" onclick="cancelOrderFromModal(${orderId}, '${orderNumber}')" title="Cancel this order">
                    <i class="mdi mdi-cancel"></i> Cancel Order
                </button>
            `;
            break;
            
        case 'ready':
            buttons += `
                <button class="btn btn-danger me-2" onclick="deleteOrderFromModal(${orderId}, '${orderNumber}')" title="Delete this order">
                    <i class="mdi mdi-delete-outline"></i> Delete Order
                </button>
                <button class="btn btn-warning me-2" onclick="cancelOrderFromModal(${orderId}, '${orderNumber}')" title="Cancel this order">
                    <i class="mdi mdi-cancel"></i> Cancel Order
                </button>
            `;
            break;
            
        case 'completed':
        case 'cancelled':
            buttons = '<small class="text-muted">No actions available for this order status.</small>';
            break;
    }
    
    container.html(buttons);
}

function updateOrderStatusFromModal(orderId, newStatus) {
    if (!confirm(`Are you sure you want to change this order status to "${newStatus}"?`)) {
        return;
    }
    
    fetch('<?= base_url('admin/orders/updateOrderStatus') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            order_id: orderId,
            status: newStatus,
            send_notification: true
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message || 'Order status updated successfully');
            const modal = bootstrap.Modal.getInstance(document.getElementById('orderDetailModal'));
            if (modal) modal.hide();
            loadRecentOrders();
        } else {
            alert('Failed to update order status: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Update order status error:', error);
        alert('Failed to update order status: ' + error.message);
    });
}

function cancelOrderFromModal(orderId, orderNumber) {
    if (!confirm(`Are you sure you want to cancel order ${orderNumber}?`)) {
        return;
    }
    
    fetch('<?= base_url('admin/orders/updateOrderStatus') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            order_id: orderId,
            status: 'cancelled',
            send_notification: true,
            reason: 'Order cancelled by admin'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message || 'Order cancelled successfully');
            const modal = bootstrap.Modal.getInstance(document.getElementById('orderDetailModal'));
            if (modal) modal.hide();
            loadRecentOrders();
        } else {
            alert('Failed to cancel order: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Cancel order error:', error);
        alert('Failed to cancel order: ' + error.message);
    });
}

function deleteOrderFromModal(orderId, orderNumber) {
    if (!confirm(`Are you sure you want to permanently delete order ${orderNumber}? This action cannot be undone.`)) {
        return;
    }
    
    fetch('<?= base_url('admin/orders/delete') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            order_id: orderId,
            reason: 'Order deleted by admin',
            confirm: true
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message || 'Order deleted successfully');
            const modal = bootstrap.Modal.getInstance(document.getElementById('orderDetailModal'));
            if (modal) modal.hide();
            loadRecentOrders();
        } else {
            alert('Failed to delete order: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Delete order error:', error);
        alert('Failed to delete order: ' + error.message);
    });
}

function updateDashboardStats() {
    fetch('<?= base_url('admin/dashboard/quick-stats') ?>')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update counts dynamically
                const todaysOrders = document.getElementById('todays-orders');
                if (todaysOrders) todaysOrders.textContent = data.todays_orders || 0;
                
                // Update notification badge
                const notificationCount = document.getElementById('notification-count');
                if (notificationCount) {
                    notificationCount.textContent = data.pending_orders || '';
                    notificationCount.style.display = (data.pending_orders > 0) ? 'block' : 'none';
                }
            }
        })
        .catch(error => console.warn('Failed to update dashboard stats:', error));
}

console.log('✅ Skydash Dashboard scripts loaded successfully');
</script>
<?= $this->endSection() ?>