<?= $this->extend('layouts/admin/skydash_admin_layout') ?>

<?= $this->section('page_title') ?>Dashboard<?= $this->endSection() ?>

<?= $this->section('page_styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/admin-dashboard.css') ?>">
<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
<li class="breadcrumb-item active">Overview</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div id="admin-dashboard" data-dashboard-url="<?= base_url('admin/dashboard') ?>">
<p id="dashboard-stats-feedback" class="alert alert-warning" role="status" hidden></p>
<!-- Welcome Section -->
<div class="row">
    <div class="col-md-6 grid-margin stretch-card">
        <div class="card dashboard-welcome">
            <div class="dashboard-welcome-copy">
                <p class="dashboard-eyebrow">PRODAXSYS ADMIN PANEL</p>
                <h2>Welcome, <?= esc(session('admin_name') ?? 'Administrator') ?>!</h2>
                <p>Manage campus orders, inventory, and vehicle passes.</p>
                <div class="dashboard-clock"><i class="icon-clock" aria-hidden="true"></i><span id="current-time"><?= date('H:i') ?></span><span>Today</span></div>
            </div>
            <img src="<?= base_url('assets/admin/skydash/images/dashboard/people.svg') ?>" alt="" class="dashboard-welcome-art">
        </div>
    </div>
    
    <div class="col-md-6 grid-margin transparent">
        <div class="row">
            <div class="col-md-6 mb-4 stretch-card transparent">
                <div class="card card-tale">
                    <div class="card-body">
                        <p class="mb-4">Today's Orders</p>
                        <p class="fs-30 mb-2" id="todays-orders"><?= number_format($stats['todays_orders'] ?? 0) ?></p>
                        <p><span id="orders-growth"><?= $stats['orders_growth'] === null ? 'No previous-day baseline' : sprintf('%+.1f%% vs yesterday', $stats['orders_growth']) ?></span></p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-4 stretch-card transparent">
                <div class="card card-dark-blue">
                    <div class="card-body">
                        <p class="mb-4">Total Revenue</p>
                        <p class="fs-30 mb-2" id="total-revenue">₱<?= $stats['total_revenue_formatted'] ?? '0.00' ?></p>
                        <p><span id="revenue-growth"><?= $stats['revenue_growth'] === null ? 'No prior 30-day baseline' : sprintf('%+.1f%% vs prior 30 days', $stats['revenue_growth']) ?></span></p>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 mb-4 mb-lg-0 stretch-card transparent">
                <div class="card card-light-blue">
                    <div class="card-body">
                        <p class="mb-4">Vehicle Passes</p>
                        <p class="fs-30 mb-2" id="total-vehicle-passes"><?= number_format($stats['total_vehicle_passes'] ?? 0) ?></p>
                        <p><span id="pending-vehicle-passes"><?= number_format($stats['pending_vehicle_passes'] ?? 0) ?></span> pending review</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 stretch-card transparent">
                <div class="card card-light-danger">
                    <div class="card-body">
                        <p class="mb-4">Registered Students</p>
                        <p class="fs-30 mb-2" id="total-students"><?= number_format($stats['total_students'] ?? 0) ?></p>
                        <p><span id="new-students"><?= number_format($stats['new_students_month'] ?? 0) ?></span> new in the last 30 days</p>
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
                            <span id="pending-orders-badge" class="badge badge-light" <?= ($stats['pending_orders'] ?? 0) > 0 ? '' : 'hidden' ?>><?= (int) ($stats['pending_orders'] ?? 0) ?></span>
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="<?= base_url('admin/vehicle_pass?status=pending') ?>" class="btn btn-info btn-lg w-100 d-flex align-items-center justify-content-center gap-2">
                            <i class="fa fa-car"></i>
                            <span>Vehicle Pass Review</span>
                            <span id="pending-passes-badge" class="badge badge-light" <?= ($stats['pending_vehicle_passes'] ?? 0) > 0 ? '' : 'hidden' ?>><?= (int) ($stats['pending_vehicle_passes'] ?? 0) ?></span>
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
                            <i class="mdi mdi-filter" aria-hidden="true"></i> <span id="revenue-period-label">Last 7 Days</span>
                        </button>
                        <ul class="dropdown-menu" aria-labelledby="revenueFilterDropdown">
                            <li><a class="dropdown-item" href="javascript:void(0);" onclick="updateChart('7days'); return false;">Last 7 Days</a></li>
                            <li><a class="dropdown-item" href="javascript:void(0);" onclick="updateChart('30days'); return false;">Last 30 Days</a></li>
                            <li><a class="dropdown-item" href="javascript:void(0);" onclick="updateChart('90days'); return false;">Last 3 Months</a></li>
                        </ul>
                    </div>
                </div>
                <p class="font-weight-500">Track your revenue performance and growth trends over time.</p>
                <p id="revenue-chart-feedback" class="dashboard-feedback" role="status">Loading revenue...</p>
                <div class="dashboard-chart dashboard-revenue-chart"><canvas id="sales-chart" role="img" aria-label="Revenue over the selected period"></canvas></div>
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
                <p id="order-chart-feedback" class="dashboard-feedback" role="status">Loading order status...</p>
                <div class="dashboard-chart dashboard-status-chart"><canvas id="order-status-chart" role="img" aria-label="Order counts by status"></canvas></div>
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
                    <button id="refresh-activity" class="btn btn-sm btn-primary" onclick="refreshActivity()" aria-label="Refresh recent activity">
                        <i class="icon-reload"></i>
                    </button>
                </div>
                <div id="recent-activity" aria-live="polite" style="max-height: 350px; overflow-y: auto;">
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
                        <button id="refresh-orders" class="btn btn-sm btn-light" onclick="refreshOrders()">
                            <i class="icon-reload"></i> Refresh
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
<script src="<?= base_url('js/admin-dashboard.js') ?>"></script>
<script>
// Dashboard Charts and Functionality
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

console.log('✅ Skydash Dashboard scripts loaded successfully');
</script>
<?= $this->endSection() ?>