<nav class="sidebar sidebar-offcanvas" id="sidebar">
    <ul class="nav">
        <!-- Dashboard -->
        <li class="nav-item <?= (current_url() == base_url('admin/dashboard')) ? 'active' : '' ?>">
            <a class="nav-link" href="<?= base_url('admin/dashboard') ?>">
                <i class="mdi mdi-grid-large menu-icon"></i>
                <span class="menu-title">Dashboard</span>
            </a>
        </li>

        <!-- Orders Section -->
        <li class="nav-item nav-category">Order Management</li>
        <li class="nav-item <?= (strpos(current_url(), 'admin/orders') !== false) ? 'active' : '' ?>">
            <a class="nav-link" data-bs-toggle="collapse" href="#orders-menu" aria-expanded="<?= (strpos(current_url(), 'admin/orders') !== false) ? 'true' : 'false' ?>" aria-controls="orders-menu">
                <i class="menu-icon mdi mdi-clipboard-text"></i>
                <span class="menu-title">Orders</span>
                <span class="badge badge-count badge-warning" id="sidebar-pending-orders" style="display: none;"></span>
                <i class="menu-arrow"></i>
            </a>
            <div class="collapse <?= (strpos(current_url(), 'admin/orders') !== false) ? 'show' : '' ?>" id="orders-menu">
                <ul class="nav flex-column sub-menu">
                    <li class="nav-item">
                        <a class="nav-link <?= (current_url() == base_url('admin/orders')) ? 'active' : '' ?>" href="<?= base_url('admin/orders') ?>">All Orders</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('admin/orders?status=pending') ?>">Pending Orders</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('admin/orders?status=preparing') ?>">In Preparation</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('admin/orders?status=ready') ?>">Ready for Pickup</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('admin/orders?status=completed') ?>">Completed</a>
                    </li>
                </ul>
            </div>
        </li>


        <!-- Inventory Section -->
        <li class="nav-item nav-category">Inventory Management</li>
        <li class="nav-item <?= (strpos(current_url(), 'admin/products') !== false) ? 'active' : '' ?>">
            <a class="nav-link" data-bs-toggle="collapse" href="#products-menu" aria-expanded="<?= (strpos(current_url(), 'admin/products') !== false) ? 'true' : 'false' ?>" aria-controls="products-menu">
                <i class="menu-icon mdi mdi-package-variant"></i>
                <span class="menu-title">Products</span>
                <i class="menu-arrow"></i>
            </a>
            <div class="collapse <?= (strpos(current_url(), 'admin/products') !== false) ? 'show' : '' ?>" id="products-menu">
                <ul class="nav flex-column sub-menu">
                    <li class="nav-item">
                        <a class="nav-link <?= (current_url() == base_url('admin/products')) ? 'active' : '' ?>" href="<?= base_url('admin/products') ?>">All Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('admin/products/create') ?>">Add Product</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('admin/categories') ?>">Categories</a>
                    </li>
                </ul>
            </div>
        </li>

        <li class="nav-item <?= (strpos(current_url(), 'admin/inventory') !== false) ? 'active' : '' ?>">
            <a class="nav-link" href="<?= base_url('admin/inventory') ?>">
                <i class="menu-icon mdi mdi-warehouse"></i>
                <span class="menu-title">Inventory</span>
                <span class="badge badge-count badge-danger" id="sidebar-low-stock" style="display: none;"></span>
            </a>
        </li>

        <!-- Customer Management -->
        <li class="nav-item nav-category">Customer Management</li>
        <!-- Members Management -->
        <li class="nav-item <?= (strpos(current_url(), 'admin/students') !== false) ? 'active' : '' ?>">
            <a class="nav-link" href="<?= base_url('admin/students') ?>">
                <i class="menu-icon mdi mdi-account-group"></i>
                <span class="menu-title">Members</span>
            </a>
        </li>

        <!-- Messages -->
        <li class="nav-item <?= (strpos(current_url(), 'admin/messages') !== false) ? 'active' : '' ?>">
            <a class="nav-link" href="<?= base_url('admin/messages') ?>">
                <i class="menu-icon mdi mdi-message-text"></i>
                <span class="menu-title">Messages</span>
                <span class="badge badge-count badge-primary" id="sidebar-unread-messages" style="display: none;"></span>
            </a>
        </li>

        <!-- Vehicle Pass Management -->
        <li class="nav-item <?= (strpos(current_url(), 'admin/vehicle-passes') !== false) ? 'active' : '' ?>">
            <a class="nav-link" href="<?= base_url('admin/vehicle-passes') ?>">
                <i class="menu-icon mdi mdi-car"></i>
                <span class="menu-title">Vehicle Pass</span>
            </a>
        </li>

        <!-- User Management (GSU and Cashier) -->
        <li class="nav-item <?= (strpos(current_url(), 'admin/users') !== false) ? 'active' : '' ?>">
            <a class="nav-link" href="<?= base_url('admin/users') ?>">
                <i class="menu-icon mdi mdi-account-multiple"></i>
                <span class="menu-title">Users</span>
            </a>
        </li>

        <!-- Analytics & Reports -->
        <li class="nav-item nav-category">Analytics & Reports</li>
        <li class="nav-item <?= (strpos(current_url(), 'admin/analytics') !== false) ? 'active' : '' ?>">
            <a class="nav-link" href="<?= base_url('admin/analytics') ?>">
                <i class="menu-icon mdi mdi-chart-line"></i>
                <span class="menu-title">Analytics</span>
            </a>
        </li>

        <li class="nav-item <?= (strpos(current_url(), 'admin/reports') !== false) ? 'active' : '' ?>">
            <a class="nav-link" data-bs-toggle="collapse" href="#reports-menu" aria-expanded="<?= (strpos(current_url(), 'admin/reports') !== false) ? 'true' : 'false' ?>" aria-controls="reports-menu">
                <i class="menu-icon mdi mdi-file-chart"></i>
                <span class="menu-title">Reports</span>
                <i class="menu-arrow"></i>
            </a>
            <div class="collapse <?= (strpos(current_url(), 'admin/reports') !== false) ? 'show' : '' ?>" id="reports-menu">
                <ul class="nav flex-column sub-menu">
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('admin/reports') ?>">Reports Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('admin/reports/profit-analysis') ?>">Profit Analysis</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('admin/reports/sales') ?>">Sales Report</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('admin/reports/inventory') ?>">Inventory Report</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('admin/reports/customers') ?>">Customer Report</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('admin/reports/financial') ?>">Financial Report</a>
                    </li>
                </ul>
            </div>
        </li>

        <!-- System Management -->
        <li class="nav-item nav-category">System Management</li>
        <li class="nav-item <?= (strpos(current_url(), 'admin/settings') !== false) ? 'active' : '' ?>">
            <a class="nav-link" data-bs-toggle="collapse" href="#settings-menu" aria-expanded="<?= (strpos(current_url(), 'admin/settings') !== false) ? 'true' : 'false' ?>" aria-controls="settings-menu">
                <i class="menu-icon mdi mdi-settings"></i>
                <span class="menu-title">Settings</span>
                <i class="menu-arrow"></i>
            </a>
            <div class="collapse <?= (strpos(current_url(), 'admin/settings') !== false) ? 'show' : '' ?>" id="settings-menu">
                <ul class="nav flex-column sub-menu">
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('admin/settings/general') ?>">General Settings</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('admin/settings/payment') ?>">Payment Settings</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('admin/settings/notifications') ?>">Notifications</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('admin/settings/backup') ?>">Backup & Restore</a>
                    </li>
                </ul>
            </div>
        </li>

        <li class="nav-item <?= (strpos(current_url(), 'admin/logs') !== false) ? 'active' : '' ?>">
            <a class="nav-link" href="<?= base_url('admin/logs') ?>">
                <i class="menu-icon mdi mdi-file-document-box"></i>
                <span class="menu-title">System Logs</span>
            </a>
        </li>

        <!-- Help & Support -->
        <li class="nav-item nav-category">Help & Support</li>
        <li class="nav-item">
            <a class="nav-link" href="<?= base_url('admin/help') ?>">
                <i class="menu-icon mdi mdi-help-circle"></i>
                <span class="menu-title">Help Center</span>
            </a>
        </li>
        
        <li class="nav-item">
            <a class="nav-link" href="<?= base_url('admin/support') ?>">
                <i class="menu-icon mdi mdi-headset"></i>
                <span class="menu-title">Support</span>
            </a>
        </li>

        <!-- Quick Actions -->
        <li class="nav-item nav-category">Quick Actions</li>
        <li class="nav-item">
            <a class="nav-link" href="<?= base_url('student/shopping') ?>" target="_blank">
                <i class="menu-icon mdi mdi-open-in-new"></i>
                <span class="menu-title">View Storefront</span>
            </a>
        </li>
    </ul>
</nav>

<script>
// Update sidebar badges
$(document).ready(function() {
    updateSidebarBadges();
    
    // Update badges every 30 seconds
    setInterval(updateSidebarBadges, 30000);
});

function updateSidebarBadges() {
    $.get('<?= base_url('admin/api/sidebar-stats') ?>')
        .done(function(data) {
            // Update pending orders badge
            if (data.pending_orders > 0) {
                $('#sidebar-pending-orders').text(data.pending_orders).show();
            } else {
                $('#sidebar-pending-orders').hide();
            }
            
            // Update low stock badge
            if (data.low_stock > 0) {
                $('#sidebar-low-stock').text(data.low_stock).show();
            } else {
                $('#sidebar-low-stock').hide();
            }
        })
        .fail(function() {
            console.warn('Failed to load sidebar stats');
        });
    
    // Update unread messages badge
    $.get('<?= base_url('admin/messages/unread-count') ?>')
        .done(function(data) {
            if (data.success && data.count > 0) {
                $('#sidebar-unread-messages').text(data.count).show();
            } else {
                $('#sidebar-unread-messages').hide();
            }
        })
        .fail(function() {
            console.warn('Failed to load unread messages count');
        });
}
</script>

<style>
.badge-count {
    font-size: 10px;
    padding: 2px 6px;
    border-radius: 10px;
    margin-left: auto;
    margin-right: 10px;
}

.nav-item.active > .nav-link {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.nav-item.active > .nav-link .menu-icon {
    color: white;
}

.sub-menu .nav-link.active {
    background: rgba(102, 126, 234, 0.1);
    color: #667eea;
    font-weight: 600;
}

.nav-category {
    margin-top: 1rem;
    margin-bottom: 0.5rem;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #8a92b2;
}

.nav-category:first-child {
    margin-top: 0;
}
</style>