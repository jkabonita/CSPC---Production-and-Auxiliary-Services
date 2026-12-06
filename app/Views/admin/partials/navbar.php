<nav class="navbar default-layout col-lg-12 col-12 p-0 fixed-top d-flex align-items-top flex-row">
    <div class="text-center navbar-brand-wrapper d-flex align-items-center justify-content-start">
        <div class="me-3">
            <button class="navbar-toggler navbar-toggler align-self-center" type="button" data-bs-toggle="minimize">
                <span class="icon-menu"></span>
            </button>
        </div>
        <div>
            <a class="navbar-brand brand-logo" href="<?= base_url('admin/dashboard') ?>">
                <img src="<?= base_url('images/branding/paxs-logo.png') ?>" alt="PAXS logo" class="admin-logo" width="40" height="40" style="width:40px;height:40px;object-fit:contain" />
            </a>
            <a class="navbar-brand brand-logo-mini" href="<?= base_url('admin/dashboard') ?>">
                <img src="<?= base_url('images/branding/paxs-logo.png') ?>" alt="PAXS logo" width="32" height="32" style="width:32px;height:32px;object-fit:contain" />
            </a>
        </div>
    </div>
    <div class="navbar-menu-wrapper d-flex align-items-top">
        <ul class="navbar-nav">
            <li class="nav-item fw-semibold d-none d-lg-block ms-0">
                <h1 class="welcome-text">
                    Good <?= date('H') < 12 ? 'Morning' : (date('H') < 18 ? 'Afternoon' : 'Evening') ?>, 
                    <span class="text-black fw-bold"><?= session()->get('admin_name') ?? 'Admin' ?></span>
                </h1>
                <h3 class="welcome-sub-text">ProdAxSys Administration Panel</h3>
            </li>
        </ul>
        <ul class="navbar-nav ms-auto">
            <!-- Quick Stats Dropdown -->
            <li class="nav-item dropdown d-none d-lg-block">
                <a class="nav-link dropdown-bordered dropdown-toggle dropdown-toggle-split" id="quickStatsDropdown" href="#" data-bs-toggle="dropdown" aria-expanded="false">
                    Quick Stats
                </a>
                <div class="dropdown-menu dropdown-menu-right navbar-dropdown preview-list pb-0" aria-labelledby="quickStatsDropdown">
                    <a class="dropdown-item py-3">
                        <p class="mb-0 fw-medium float-start">System Overview</p>
                    </a>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item preview-item" href="<?= base_url('admin/orders') ?>">
                        <div class="preview-item-content flex-grow py-2">
                            <p class="preview-subject ellipsis fw-medium text-dark">Pending Orders</p>
                            <p class="fw-light small-text mb-0" id="pending-orders-count">Loading...</p>
                        </div>
                    </a>
                    <a class="dropdown-item preview-item" href="<?= base_url('admin/inventory') ?>">
                        <div class="preview-item-content flex-grow py-2">
                            <p class="preview-subject ellipsis fw-medium text-dark">Low Stock Items</p>
                            <p class="fw-light small-text mb-0" id="low-stock-count">Loading...</p>
                        </div>
                    </a>
                    <a class="dropdown-item preview-item" href="<?= base_url('admin/analytics') ?>">
                        <div class="preview-item-content flex-grow py-2">
                            <p class="preview-subject ellipsis fw-medium text-dark">Today's Revenue</p>
                            <p class="fw-light small-text mb-0" id="todays-revenue">Loading...</p>
                        </div>
                    </a>
                </div>
            </li>

            <!-- Date Picker -->
            <li class="nav-item d-none d-lg-block">
                <div id="datepicker-popup" class="input-group date datepicker navbar-date-picker">
                    <span class="input-group-addon input-group-prepend border-right">
                        <span class="icon-calendar input-group-text calendar-icon"></span>
                    </span>
                    <input type="text" class="form-control" value="<?= date('m/d/Y') ?>">
                </div>
            </li>

            <!-- Search -->
            <li class="nav-item">
                <form class="search-form" action="<?= base_url('admin/search') ?>" method="GET">
                    <i class="icon-search"></i>
                    <input type="search" class="form-control" name="q" placeholder="Search orders, products..." title="Search">
                </form>
            </li>

            <!-- Notifications -->
            <li class="nav-item dropdown">
                <a class="nav-link count-indicator position-relative" id="notificationDropdown" href="#" data-bs-toggle="dropdown">
                    <i class="icon-bell"></i>
                    <span class="count notification-badge" id="notification-count" style="display: none;"></span>
                </a>
                <div class="dropdown-menu dropdown-menu-right navbar-dropdown preview-list pb-0" aria-labelledby="notificationDropdown">
                    <a class="dropdown-item py-3 border-bottom">
                        <p class="mb-0 fw-medium float-start">Notifications</p>
                        <span class="badge badge-pill badge-primary float-end">View all</span>
                    </a>
                    <div id="notification-list">
                        <a class="dropdown-item preview-item py-3">
                            <div class="preview-thumbnail">
                                <i class="mdi mdi-loading mdi-spin m-auto text-primary"></i>
                            </div>
                            <div class="preview-item-content">
                                <h6 class="preview-subject fw-normal text-dark mb-1">Loading notifications...</h6>
                            </div>
                        </a>
                    </div>
                </div>
            </li>

            <!-- Messages/QR Scanner -->
            <li class="nav-item dropdown">
                <a class="nav-link count-indicator" id="qrScannerDropdown" href="#" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="icon-camera"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-right navbar-dropdown preview-list pb-0" aria-labelledby="qrScannerDropdown">
                    <a class="dropdown-item py-3">
                        <p class="mb-0 fw-medium float-start">QR Dashboard</p>
                    </a>
                    <div class="dropdown-divider"></div>
                    
                    <!-- QR Scanner Modal Trigger -->
                    <a class="dropdown-item preview-item" href="#" onclick="openQRScanner()">
                        <div class="preview-thumbnail">
                            <i class="mdi mdi-qrcode-scan text-primary"></i>
                        </div>
                        <div class="preview-item-content flex-grow py-2">
                            <p class="preview-subject ellipsis fw-medium text-dark">QR Scanner Dashboard</p>
                            <p class="fw-light small-text mb-0">Upload, scan, or manually enter QR codes</p>
                        </div>
                    </a>
                    
                    <!-- QR Generator -->
                    <a class="dropdown-item preview-item" href="<?= base_url('admin/qr-generator') ?>">
                        <div class="preview-thumbnail">
                            <i class="mdi mdi-qrcode text-success"></i>
                        </div>
                        <div class="preview-item-content flex-grow py-2">
                            <p class="preview-subject ellipsis fw-medium text-dark">QR Generator</p>
                            <p class="fw-light small-text mb-0">Generate new QR codes</p>
                        </div>
                    </a>
                    
                    <!-- QR System Status -->
                    <a class="dropdown-item preview-item" href="<?= base_url('admin/qr-system-status') ?>">
                        <div class="preview-thumbnail">
                            <i class="mdi mdi-shield-check text-info"></i>
                        </div>
                        <div class="preview-item-content flex-grow py-2">
                            <p class="preview-subject ellipsis fw-medium text-dark">System Status</p>
                            <p class="fw-light small-text mb-0">Check QR system health</p>
                        </div>
                    </a>
                    
                    <div class="dropdown-divider"></div>
                    
                    <!-- Quick Actions -->
                    <div class="dropdown-item preview-item">
                        <div class="preview-item-content flex-grow py-2">
                            <p class="preview-subject ellipsis fw-medium text-dark">Quick Actions</p>
                            <div class="btn-group w-100" role="group">
                                <button type="button" class="btn btn-outline-primary btn-sm" onclick="openQRScanner()">
                                    <i class="mdi mdi-camera"></i> Scan
                                </button>
                                <button type="button" class="btn btn-outline-success btn-sm" onclick="quickGenerateQR()">
                                    <i class="mdi mdi-plus"></i> Generate
                                </button>
                                <button type="button" class="btn btn-outline-info btn-sm" onclick="checkQRStatus()">
                                    <i class="mdi mdi-pulse"></i> Status
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </li>

            <!-- User Profile -->
            <li class="nav-item dropdown d-none d-lg-block user-dropdown">
                <a class="nav-link" id="UserDropdown" href="#" data-bs-toggle="dropdown" aria-expanded="false">
                    <img class="img-xs rounded-circle" src="<?= base_url('adminUI/assets/images/faces/face8.jpg') ?>" alt="Profile image">
                </a>
                <div class="dropdown-menu dropdown-menu-right navbar-dropdown" aria-labelledby="UserDropdown">
                    <div class="dropdown-header text-center">
                        <img class="img-md rounded-circle" src="<?= base_url('adminUI/assets/images/faces/face8.jpg') ?>" alt="Profile image">
                        <p class="mb-1 mt-3 fw-semibold"><?= session()->get('admin_name') ?? 'Admin User' ?></p>
                        <p class="fw-light text-muted mb-0"><?= session()->get('admin_email') ?? 'admin@prodaxsys.com' ?></p>
                    </div>
                    <a class="dropdown-item" href="<?= base_url('admin/profile') ?>">
                        <i class="dropdown-item-icon mdi mdi-account-outline text-primary me-2"></i> My Profile
                    </a>
                    <a class="dropdown-item" href="<?= base_url('admin/settings') ?>">
                        <i class="dropdown-item-icon mdi mdi-settings text-primary me-2"></i> Settings
                    </a>
                    <a class="dropdown-item" href="<?= base_url('admin/help') ?>">
                        <i class="dropdown-item-icon mdi mdi-help-circle-outline text-primary me-2"></i> Help
                    </a>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item" href="<?= base_url('admin/logout') ?>">
                        <i class="dropdown-item-icon mdi mdi-power text-primary me-2"></i>Sign Out
                    </a>
                </div>
            </li>
        </ul>
        <button class="navbar-toggler navbar-toggler-right d-lg-none align-self-center" type="button" data-bs-toggle="offcanvas">
            <span class="mdi mdi-menu"></span>
        </button>
    </div>
</nav>

<script>
// Enhanced Real-time Navbar System
const NAVBAR_CONFIG = {
    quickStatsInterval: 30000, // Update quick stats every 30 seconds
    notificationsInterval: 15000, // Check notifications every 15 seconds
    maxRetries: 3,
    soundEnabled: true
};

let navbarIntervals = {};
let navbarRetryCounters = {};
let lastNotificationCount = 0;

// Load navbar stats and notifications
$(document).ready(function() {
    console.log('Initializing enhanced real-time navbar...');
    
    // Load sound preference
    loadSoundPreference();
    
    // Start real-time updates
    startNavbarRealTime();
    
    // Load initial data immediately
    loadQuickStats();
    loadNotifications();
});

/**
 * Start real-time navbar updates
 */
function startNavbarRealTime() {
    // Quick stats updates
    navbarIntervals.quickStats = setInterval(loadQuickStats, NAVBAR_CONFIG.quickStatsInterval);
    
    // Notifications updates
    navbarIntervals.notifications = setInterval(loadNotifications, NAVBAR_CONFIG.notificationsInterval);
    
    console.log('Navbar real-time updates started');
}

/**
 * Enhanced loadQuickStats function with real-time data
 */
function loadQuickStats() {
    $.ajax({
        url: '<?= base_url('admin/dashboard/quickStats') ?>',
        method: 'GET',
        dataType: 'json',
        timeout: 10000,
        success: function(response) {
            if (response.success) {
                // Update pending orders with animation
                const pendingElement = $('#pending-orders-count');
                if (pendingElement.length) {
                    const newText = response.pending_orders + ' pending';
                    if (pendingElement.text() !== newText && pendingElement.text() !== 'Loading...') {
                        animateUpdate(pendingElement);
                    }
                    pendingElement.text(newText);
                }
                
                // Update low stock items with animation
                const lowStockElement = $('#low-stock-count');
                if (lowStockElement.length) {
                    const newText = response.low_stock + ' items';
                    if (lowStockElement.text() !== newText && lowStockElement.text() !== 'Loading...') {
                        animateUpdate(lowStockElement);
                    }
                    lowStockElement.text(newText);
                }
                
                // Update today's revenue with animation
                const revenueElement = $('#todays-revenue');
                if (revenueElement.length) {
                    const newText = '₱' + Number(response.todays_revenue).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                    if (revenueElement.text() !== newText && revenueElement.text() !== 'Loading...') {
                        animateUpdate(revenueElement);
                    }
                    revenueElement.text(newText);
                }
                
                navbarRetryCounters.quickStats = 0;
                console.log('Navbar quick stats updated successfully:', response.timestamp);
            }
        },
        error: function(xhr, status, error) {
            navbarRetryCounters.quickStats = (navbarRetryCounters.quickStats || 0) + 1;
            console.error('Navbar quick stats error:', error, 'Retry:', navbarRetryCounters.quickStats);
            
            if (navbarRetryCounters.quickStats >= NAVBAR_CONFIG.maxRetries) {
                clearInterval(navbarIntervals.quickStats);
                $('#pending-orders-count').text('Connection error');
                $('#low-stock-count').text('Connection error');
                $('#todays-revenue').text('Connection error');
                console.log('Navbar quick stats disabled after max retries');
            }
        }
    });
}

/**
 * Enhanced loadNotifications function with real-time updates
 */
function loadNotifications() {
$.ajax({
url: '<?= base_url('admin/dashboard/notifications') ?>',
        method: 'GET',
        dataType: 'json',
        timeout: 10000,
        success: function(response) {
            if (response.success) {
                const notifications = response.notifications || [];
                const unreadCount = response.unread_count || 0;
                
                // Update notification badge with animation
                const notificationBadge = $('#notification-count');
                if (notificationBadge.length) {
                    if (unreadCount > 0) {
                        if (unreadCount > lastNotificationCount && lastNotificationCount > 0) {
                            // New notification received
                            animateNotificationBadge(notificationBadge);
                            if (NAVBAR_CONFIG.soundEnabled) {
                                playNotificationSound();
                            }
                            showToast('New notification received!', 'info');
                        }
                        notificationBadge.text(unreadCount).show();
                    } else {
                        notificationBadge.hide();
                    }
                }
                
                // Update notification list
                updateNotificationList(notifications);
                
                // Store last count for comparison
                lastNotificationCount = unreadCount;
                
                navbarRetryCounters.notifications = 0;
                console.log('Navbar notifications updated successfully:', response.timestamp, 'Unread:', unreadCount);
            }
        },
        error: function(xhr, status, error) {
            navbarRetryCounters.notifications = (navbarRetryCounters.notifications || 0) + 1;
            console.error('Navbar notifications error:', error, 'Retry:', navbarRetryCounters.notifications);
            
            if (navbarRetryCounters.notifications >= NAVBAR_CONFIG.maxRetries) {
                clearInterval(navbarIntervals.notifications);
                $('#notification-list').html(`
                    <a class="dropdown-item preview-item py-3">
                        <div class="preview-item-content text-center">
                            <p class="fw-light small-text mb-0 text-danger">Connection error - notifications unavailable</p>
                        </div>
                    </a>
                `);
                console.log('Navbar notifications disabled after max retries');
            }
        }
    });
}

/**
 * Update notification list with enhanced styling
 */
function updateNotificationList(notifications) {
    const container = $('#notification-list');
    
    if (notifications.length === 0) {
        container.html(`
            <a class="dropdown-item preview-item py-3">
                <div class="preview-thumbnail">
                    <i class="mdi mdi-bell-check m-auto text-success"></i>
                </div>
                <div class="preview-item-content text-center">
                    <h6 class="preview-subject fw-normal text-dark mb-1">All caught up!</h6>
                    <p class="fw-light small-text mb-0">No new notifications</p>
                </div>
            </a>
        `);
    } else {
        let notificationHtml = '';
        
        notifications.slice(0, 5).forEach(function(notification) {
            const iconClass = getNotificationIcon(notification.type);
            const colorClass = getNotificationIconColor(notification.type);
            const priorityBadge = notification.priority === 'critical' ? 
                '<span class="badge badge-danger badge-sm ms-1">Critical</span>' : 
                notification.priority === 'high' ? 
                '<span class="badge badge-warning badge-sm ms-1">High</span>' : '';
            
            notificationHtml += `
                <a class="dropdown-item preview-item py-3 notification-item" href="${notification.url || '#'}" data-priority="${notification.priority}">
                    <div class="preview-thumbnail">
                        <i class="mdi ${iconClass} m-auto ${colorClass}"></i>
                    </div>
                    <div class="preview-item-content">
                        <h6 class="preview-subject fw-normal text-dark mb-1">
                            ${notification.title}
                            ${priorityBadge}
                        </h6>
                        <p class="fw-light small-text mb-0">${notification.message}</p>
                        <small class="text-muted">
                            <i class="mdi mdi-clock-outline me-1"></i>${notification.time}
                        </small>
                    </div>
                </a>
            `;
        });
        
        // Add "View All" link if there are more notifications
        if (notifications.length > 5) {
            notificationHtml += `
                <div class="dropdown-divider"></div>
                <a class="dropdown-item text-center py-2" href="<?= base_url('admin/notifications') ?>">
                    <small class="text-primary">View all ${notifications.length} notifications</small>
                </a>
            `;
        }
        
        container.html(notificationHtml);
    }
}

/**
 * Get notification icon based on type
 */
function getNotificationIcon(type) {
    const icons = {
        'info': 'mdi-information',
        'success': 'mdi-check-circle',
        'warning': 'mdi-alert',
        'error': 'mdi-alert-circle'
    };
    return icons[type] || 'mdi-bell';
}

/**
 * Get notification icon color based on type
 */
function getNotificationIconColor(type) {
    const colors = {
        'info': 'text-info',
        'success': 'text-success',
        'warning': 'text-warning',
        'error': 'text-danger'
    };
    return colors[type] || 'text-primary';
}

/**
 * Animate element update
 */
function animateUpdate(element) {
    element.addClass('navbar-stat-updated');
    setTimeout(() => element.removeClass('navbar-stat-updated'), 1000);
}

/**
 * Animate notification badge
 */
function animateNotificationBadge(badge) {
    badge.addClass('notification-badge-pulse');
    setTimeout(() => badge.removeClass('notification-badge-pulse'), 2000);
}

/**
 * Play notification sound
 */
function playNotificationSound() {
    if (NAVBAR_CONFIG.soundEnabled) {
        try {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            oscillator.frequency.value = 800;
            oscillator.type = 'sine';
            
            gainNode.gain.setValueAtTime(0.1, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.3);
            
            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.3);
        } catch (e) {
            console.log('Notification sound not available:', e);
        }
    }
}

/**
 * Load sound preference from localStorage
 */
function loadSoundPreference() {
    const stored = localStorage.getItem('navbar_notification_sound');
    if (stored !== null) {
        NAVBAR_CONFIG.soundEnabled = stored === 'true';
    }
}

/**
 * Show toast notification
 */
function showToast(message, type) {
    const toastClass = type === 'success' ? 'bg-success' : 
                      type === 'warning' ? 'bg-warning' : 
                      type === 'error' ? 'bg-danger' : 'bg-info';
    
    const toast = $(`
        <div class="toast align-items-center text-white ${toastClass} border-0" role="alert" style="position: fixed; top: 80px; right: 20px; z-index: 9999; min-width: 300px;">
            <div class="d-flex">
                <div class="toast-body">
                    <i class="mdi mdi-bell-ring me-2"></i>${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    `);
    
    $('body').append(toast);
    
    // Initialize and show the toast
    const bsToast = new bootstrap.Toast(toast[0], { delay: 3000 });
    bsToast.show();
    
    // Remove from DOM after hiding
    toast.on('hidden.bs.toast', function() {
        $(this).remove();
    });
}

/**
 * Stop navbar real-time updates
 */
function stopNavbarRealTime() {
    Object.values(navbarIntervals).forEach(interval => {
        if (interval) clearInterval(interval);
    });
    navbarIntervals = {};
    console.log('Navbar real-time updates stopped');
}

// QR Dashboard functionality
function openQRScanner() {
    // This function will be available after the QR Scanner Modal is loaded
    if (typeof window.openQRScanner === 'function') {
        window.openQRScanner();
    } else {
        console.log('QR Scanner Modal not loaded, redirecting to scanner page');
        window.location.href = '<?= base_url('admin/qr-scanner') ?>';
    }
}

function quickGenerateQR() {
    const orderNum = prompt('Enter order number to generate QR code:');
    if (orderNum) {
        window.location.href = `<?= base_url('admin/qr-generator') ?>?order=${encodeURIComponent(orderNum)}`;
    }
}

function checkQRStatus() {
    // Open QR system status in new tab
    window.open('<?= base_url('admin/qr-system-status') ?>', '_blank');
}

function quickScanQR() {
    const qrData = $('#quick-qr-input').val().trim();
    if (qrData) {
        // Open QR Scanner Modal with pre-filled data
        if (typeof window.openQRScanner === 'function') {
            window.openQRScanner();
            // Wait for modal to open, then fill the manual entry
            setTimeout(() => {
                $('#qrTextInput').val(qrData);
                // Switch to manual tab
                $('#manual-tab').tab('show');
            }, 500);
        } else {
            window.location.href = '<?= base_url('admin/qr-scanner') ?>?scan=' + encodeURIComponent(qrData);
        }
    }
}

// Pause/resume on page visibility change
document.addEventListener('visibilitychange', function() {
    if (document.hidden) {
        stopNavbarRealTime();
        console.log('Page hidden - pausing navbar updates');
    } else {
        startNavbarRealTime();
        console.log('Page visible - resuming navbar updates');
    }
});

// Cleanup on page unload
$(window).on('beforeunload', function() {
    stopNavbarRealTime();
});
</script>

<!-- Add CSS for navbar animations -->
<style>
.navbar-stat-updated {
    animation: navbarStatPulse 1s ease-in-out;
}

@keyframes navbarStatPulse {
    0% { 
        transform: scale(1); 
        color: inherit;
    }
    50% { 
        transform: scale(1.05); 
        color: #28a745;
        font-weight: bold;
    }
    100% { 
        transform: scale(1); 
        color: inherit;
    }
}

.notification-badge-pulse {
    animation: notificationPulse 2s ease-in-out;
}

@keyframes notificationPulse {
    0%, 100% { 
        transform: scale(1); 
        background-color: #dc3545;
    }
    25%, 75% { 
        transform: scale(1.2); 
        background-color: #ff4569;
        box-shadow: 0 0 10px rgba(220, 53, 69, 0.5);
    }
    50% { 
        transform: scale(1.1); 
        background-color: #dc3545;
    }
}

.notification-item[data-priority="critical"] {
    border-left: 3px solid #dc3545;
    background-color: rgba(220, 53, 69, 0.05);
}

.notification-item[data-priority="high"] {
    border-left: 3px solid #ffc107;
    background-color: rgba(255, 193, 7, 0.05);
}

.notification-item:hover {
    background-color: #f8f9fa;
    transform: translateX(2px);
    transition: all 0.2s ease;
}

/* Responsive navbar enhancements */
@media (max-width: 768px) {
    .notification-badge {
        font-size: 0.7rem;
        padding: 2px 5px;
    }
    
    .navbar-stat-updated {
        animation-duration: 0.5s;
    }
}
</style>