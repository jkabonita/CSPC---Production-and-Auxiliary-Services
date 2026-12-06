<?= $this->extend('layouts/base/finalcss_base') ?>

<?= $this->section('page_title') ?><?= $page_title ?? 'Cashier Panel' ?><?= $this->endSection() ?>

<?= $this->section('page_styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/final.css') ?>">
<style>
    :root {
        --cashier-primary: #059669;
        --cashier-secondary: #10b981;
        --cashier-accent: #34d399;
        --cashier-warning: #f59e0b;
        --cashier-danger: #ef4444;
        --cashier-dark: #064e3b;
        --cashier-light: #f0fdf4;
    }
    
    .cashier-layout {
        min-height: 100vh;
        background: linear-gradient(135deg, var(--cashier-light) 0%, #ecfdf5 100%);
    }
    
    .cashier-header {
        background: linear-gradient(135deg, var(--cashier-primary) 0%, var(--cashier-secondary) 100%);
        color: white;
        box-shadow: 0 4px 20px rgba(5, 150, 105, 0.3);
        position: sticky;
        top: 0;
        z-index: 100;
        backdrop-filter: blur(10px);
    }
    
    .cashier-nav {
        padding: 1rem 0;
    }
    
    .cashier-brand {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    
    .cashier-brand img {
        width: 40px;
        height: 40px;
        border-radius: 8px;
        background: rgba(255, 255, 255, 0.1);
        padding: 0;
        object-fit: contain;
    }
    
    .cashier-brand-text h1 {
        font-size: 1.25rem;
        font-weight: 700;
        margin: 0;
    }
    
    .cashier-brand-text p {
        font-size: 0.75rem;
        opacity: 0.8;
        margin: 0;
    }
    
    .cashier-nav-links {
        display: flex;
        gap: 0.5rem;
    }
    
    .cashier-nav-link {
        color: white;
        padding: 0.75rem 1rem;
        border-radius: 10px;
        text-decoration: none;
        font-weight: 500;
        transition: all 0.2s ease;
        position: relative;
        overflow: hidden;
    }
    
    .cashier-nav-link::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: rgba(255, 255, 255, 0.1);
        transition: left 0.3s ease;
        z-index: -1;
    }
    
    .cashier-nav-link:hover::before {
        left: 0;
    }
    
    .cashier-nav-link:hover {
        transform: translateY(-1px);
        color: white;
    }
    
    .cashier-nav-link.active {
        background: rgba(255, 255, 255, 0.2);
        font-weight: 600;
    }
    
    .cashier-status-bar {
        background: rgba(255, 255, 255, 0.1);
        padding: 0.5rem 1rem;
        font-size: 0.875rem;
        display: flex;
        justify-content: between;
        align-items: center;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
    }
    
    .status-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .status-indicator {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--cashier-accent);
        animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.5; }
    }
    
    .cashier-main {
        padding: 2rem;
        max-width: 1200px;
        margin: 0 auto;
    }
    
    .cashier-card {
        background: white;
        border-radius: 16px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
        border: 1px solid #e5e7eb;
        overflow: hidden;
        transition: all 0.3s ease;
        position: relative;
    }
    
    .cashier-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, var(--cashier-primary), var(--cashier-secondary));
    }
    
    .cashier-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(5, 150, 105, 0.15);
    }
    
    .cashier-btn {
        background: linear-gradient(135deg, var(--cashier-primary) 0%, var(--cashier-secondary) 100%);
        color: white;
        border: none;
        border-radius: 10px;
        padding: 0.75rem 1.5rem;
        font-weight: 600;
        transition: all 0.2s ease;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        text-decoration: none;
        font-size: 0.875rem;
        position: relative;
        overflow: hidden;
    }
    
    .cashier-btn::before {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        width: 0;
        height: 0;
        background: rgba(255, 255, 255, 0.2);
        border-radius: 50%;
        transform: translate(-50%, -50%);
        transition: all 0.3s ease;
    }
    
    .cashier-btn:hover::before {
        width: 300px;
        height: 300px;
    }
    
    .cashier-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(5, 150, 105, 0.4);
        color: white;
    }
    
    .cashier-btn.warning {
        background: linear-gradient(135deg, var(--cashier-warning) 0%, #f97316 100%);
    }
    
    .cashier-btn.danger {
        background: linear-gradient(135deg, var(--cashier-danger) 0%, #dc2626 100%);
    }
    
    .cashier-btn.secondary {
        background: white;
        color: var(--cashier-primary);
        border: 1px solid #e5e7eb;
    }
    
    .cashier-btn.secondary:hover {
        background: #f9fafb;
        border-color: var(--cashier-primary);
    }
    
    .order-status-badge {
        padding: 0.25rem 0.75rem;
        border-radius: 50px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }
    
    .status-pending {
        background: #fef3c7;
        color: #92400e;
    }
    
    .status-processing {
        background: #dbeafe;
        color: #1e40af;
    }
    
    .status-ready {
        background: #d1fae5;
        color: #065f46;
    }
    
    .status-completed {
        background: #f3f4f6;
        color: #374151;
    }
    
    .quick-actions {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-bottom: 2rem;
    }
    
    .quick-action-card {
        background: white;
        border-radius: 12px;
        padding: 1.5rem;
        text-align: center;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        border: 1px solid #e5e7eb;
        transition: all 0.2s ease;
        cursor: pointer;
    }
    
    .quick-action-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        border-color: var(--cashier-primary);
    }
    
    .quick-action-icon {
        width: 48px;
        height: 48px;
        background: linear-gradient(135deg, var(--cashier-primary), var(--cashier-secondary));
        color: white;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        margin: 0 auto 1rem;
    }
    
    .cashier-footer {
        background: var(--cashier-dark);
        color: white;
        padding: 2rem 0;
        margin-top: 4rem;
    }
    
    .shift-info {
        background: rgba(255, 255, 255, 0.1);
        border-radius: 8px;
        padding: 0.75rem 1rem;
        font-size: 0.875rem;
    }
    
    .shift-time {
        font-weight: 600;
        color: var(--cashier-accent);
    }
    
    .mobile-toggle {
        display: none;
        background: none;
        border: none;
        color: white;
        font-size: 1.5rem;
        padding: 0.5rem;
        border-radius: 8px;
        cursor: pointer;
    }
    
    .mobile-toggle:hover {
        background: rgba(255, 255, 255, 0.1);
    }
    
    @media (max-width: 768px) {
        .mobile-toggle {
            display: block;
        }
        
        .cashier-nav-links {
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: var(--cashier-primary);
            flex-direction: column;
            padding: 1rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .cashier-nav-links.active {
            display: flex;
        }
        
        .cashier-main {
            padding: 1rem;
        }
        
        .quick-actions {
            grid-template-columns: 1fr;
        }
    }
        </style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="cashier-layout">
    <!-- Cashier Header -->
    <header class="cashier-header">
        <div class="container mx-auto px-4">
            <nav class="cashier-nav">
                <div class="flex items-center justify-between">
                    <!-- Brand -->
                    <div class="cashier-brand">
                        <img src="<?= base_url('images/branding/paxs-logo.png') ?>" alt="PRODAXSYS">
                        <div class="cashier-brand-text">
                            <h1>PRODAXSYS</h1>
                            <p>Cashier Panel</p>
                        </div>
    </div>
                    
                    <!-- Navigation Links -->
                    <div class="cashier-nav-links" id="cashierNavLinks">
                        <a href="/cashier/dashboard" class="cashier-nav-link <?= (current_url() == site_url('cashier/dashboard')) ? 'active' : '' ?>">
                            <i class="fas fa-tachometer-alt mr-2"></i>Dashboard
                        </a>
                        <a href="/cashier/orders" class="cashier-nav-link <?= (current_url() == site_url('cashier/orders')) ? 'active' : '' ?>">
                    <i class="fas fa-shopping-cart mr-2"></i>Orders
                        </a>
                        <a href="/cashier/qr-scanner" class="cashier-nav-link <?= (current_url() == site_url('cashier/qr-scanner')) ? 'active' : '' ?>">
                    <i class="fas fa-qrcode mr-2"></i>QR Scanner
                        </a>
                        <a href="/cashier/reports" class="cashier-nav-link">
                            <i class="fas fa-chart-bar mr-2"></i>Reports
                        </a>
                    </div>
                    
                    <!-- Right Side -->
                    <div class="flex items-center gap-4">
                        <!-- Shift Info -->
                        <div class="shift-info hidden md:block">
                            <div class="text-xs opacity-75">Current Shift</div>
                            <div class="shift-time" id="shiftTimer">
                                Started at <?= date('h:i A') ?>
                            </div>
                        </div>
                        
                        <!-- Cashier Profile -->
                        <div class="flex items-center gap-2">
                            <img src="<?= base_url('assets/images/placeholders/profile-avatar.svg') ?>" 
                                 alt="Cashier" class="w-8 h-8 rounded-full border-2 border-white/20">
                            <span class="hidden md:block font-medium">Cashier</span>
                        </div>
                        
                        <!-- Logout -->
                        <a href="/cashier/logout" class="cashier-nav-link bg-red-500 hover:bg-red-600">
                            <i class="fas fa-sign-out-alt"></i>
                        </a>
                    </div>
                    
                    <!-- Mobile Toggle -->
                    <button class="mobile-toggle" onclick="toggleCashierNav()">
                        <i class="fas fa-bars"></i>
                    </button>
                </div>
        </nav>
            
            <!-- Status Bar -->
            <div class="cashier-status-bar">
                <div class="flex items-center gap-6">
                    <div class="status-item">
                        <span class="status-indicator"></span>
                        <span>System Online</span>
                    </div>
                    <div class="status-item">
                        <i class="fas fa-clock mr-1"></i>
                        <span id="currentTime"><?= date('h:i A') ?></span>
                    </div>
                    <div class="status-item">
                        <i class="fas fa-calendar mr-1"></i>
                        <span><?= date('M j, Y') ?></span>
                    </div>
                </div>
                
                <div class="flex items-center gap-4">
                    <div class="status-item">
                        <i class="fas fa-shopping-cart mr-1"></i>
                        <span>Pending: <strong id="pendingCount">0</strong></span>
                    </div>
                    <div class="status-item">
                        <i class="fas fa-check-circle mr-1"></i>
                        <span>Ready: <strong id="readyCount">0</strong></span>
                    </div>
                </div>
            </div>
        </div>
    </header>
    
    <!-- Main Content -->
    <main class="cashier-main">
        <!-- Quick Actions -->
        <div class="quick-actions">
            <div class="quick-action-card" onclick="openQRScanner()">
                <div class="quick-action-icon">
                    <i class="fas fa-qrcode"></i>
                </div>
                <h3 class="font-semibold text-gray-800 mb-1">Scan QR Code</h3>
                <p class="text-sm text-gray-600">Process QR payments</p>
            </div>
            
            <div class="quick-action-card" onclick="viewPendingOrders()">
                <div class="quick-action-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <h3 class="font-semibold text-gray-800 mb-1">Pending Orders</h3>
                <p class="text-sm text-gray-600">View waiting orders</p>
            </div>
            
            <div class="quick-action-card" onclick="viewReadyOrders()">
                <div class="quick-action-icon">
                    <i class="fas fa-check"></i>
                </div>
                <h3 class="font-semibold text-gray-800 mb-1">Ready Orders</h3>
                <p class="text-sm text-gray-600">Orders ready for pickup</p>
                </div>
                
            <div class="quick-action-card" onclick="generateReport()">
                <div class="quick-action-icon">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <h3 class="font-semibold text-gray-800 mb-1">Daily Report</h3>
                <p class="text-sm text-gray-600">View today's summary</p>
            </div>
        </div>

        <!-- Page Content -->
            <?= $this->renderSection('content') ?>
    </main>
    
    <!-- Cashier Footer -->
    <footer class="cashier-footer">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 text-center md:text-left">
                <!-- System Info -->
                <div>
                    <h4 class="font-semibold mb-3 text-white">System Information</h4>
                    <ul class="space-y-2 text-sm text-gray-300">
                        <li>Version: 2.0.0</li>
                        <li>Last Update: <?= date('M j, Y') ?></li>
                        <li>Status: Operational</li>
                    </ul>
                </div>
                
                <!-- Support -->
                <div>
                    <h4 class="font-semibold mb-3 text-white">Support</h4>
                    <ul class="space-y-2 text-sm text-gray-300">
                        <li>Help Desk: Ext. 1234</li>
                        <li>IT Support: Ext. 5678</li>
                        <li>Emergency: Ext. 911</li>
                    </ul>
                </div>
                
                <!-- Shift Summary -->
                <div>
                    <h4 class="font-semibold mb-3 text-white">Today's Summary</h4>
                    <ul class="space-y-2 text-sm text-gray-300">
                        <li>Orders Processed: <span id="todayOrders">0</span></li>
                        <li>QR Scans: <span id="todayScans">0</span></li>
                        <li>Revenue: ₱<span id="todayRevenue">0.00</span></li>
                    </ul>
                </div>
</div>

            <!-- Footer Bottom -->
            <div class="border-t border-gray-600 mt-8 pt-6 text-center">
                <p class="text-sm text-gray-400">
                    © <?= date('Y') ?> PRODAXSYS Cashier System. All rights reserved.
                </p>
        </div>
        </div>
    </footer>
    </div>
<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script>
// Cashier layout functionality
document.addEventListener('DOMContentLoaded', function() {
    initializeCashierLayout();
    startShiftTimer();
    updateOrderCounts();
});

function initializeCashierLayout() {
    console.log('Cashier layout initialized');
    
    // Update current time every minute
    setInterval(updateCurrentTime, 60000);
    updateCurrentTime();
    
    // Auto-refresh order counts every 30 seconds
    setInterval(updateOrderCounts, 30000);
}

function toggleCashierNav() {
    const navLinks = document.getElementById('cashierNavLinks');
    navLinks.classList.toggle('active');
}

function updateCurrentTime() {
    const timeElement = document.getElementById('currentTime');
    if (timeElement) {
        timeElement.textContent = new Date().toLocaleTimeString('en-US', {
            hour: 'numeric',
            minute: '2-digit',
            hour12: true
        });
    }
}

function startShiftTimer() {
    const shiftTimer = document.getElementById('shiftTimer');
    if (shiftTimer) {
        const startTime = localStorage.getItem('cashier-shift-start') || new Date().toISOString();
        localStorage.setItem('cashier-shift-start', startTime);
        
        setInterval(() => {
            const start = new Date(startTime);
            const now = new Date();
            const duration = Math.floor((now - start) / 1000 / 60); // minutes
            
            if (duration < 60) {
                shiftTimer.textContent = `${duration}m ago`;
    } else {
                const hours = Math.floor(duration / 60);
                const minutes = duration % 60;
                shiftTimer.textContent = `${hours}h ${minutes}m ago`;
            }
        }, 60000);
    }
}

function updateOrderCounts() {
    // Fetch current order counts
    fetch('/cashier/api/order-counts')
        .then(response => response.json())
        .then(data => {
            updateCountElements(data);
        })
        .catch(error => {
            console.error('Error updating order counts:', error);
        });
}

function updateCountElements(data) {
    const elements = {
        pendingCount: data.pending || 0,
        readyCount: data.ready || 0,
        todayOrders: data.todayOrders || 0,
        todayScans: data.todayScans || 0,
        todayRevenue: (data.todayRevenue || 0).toFixed(2)
    };
    
    Object.entries(elements).forEach(([id, value]) => {
        const element = document.getElementById(id);
        if (element) {
            element.textContent = value;
        }
    });
}

// Quick action functions
function openQRScanner() {
    window.location.href = '/cashier/qr-scanner';
}

function viewPendingOrders() {
    window.location.href = '/cashier/orders?status=pending';
}

function viewReadyOrders() {
    window.location.href = '/cashier/orders?status=ready';
}

function generateReport() {
    window.location.href = '/cashier/reports/daily';
}

// Notification system for cashiers
function showCashierNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 p-4 rounded-lg shadow-lg z-50 ${getNotificationClass(type)}`;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.parentNode.removeChild(notification);
        }
    }, 5000);
}

function getNotificationClass(type) {
    const classes = {
        info: 'bg-blue-500 text-white',
        success: 'bg-green-500 text-white',
        warning: 'bg-yellow-500 text-white',
        error: 'bg-red-500 text-white'
    };
    return classes[type] || classes.info;
}

// Sound notifications for important events
function playNotificationSound() {
    // Play a subtle notification sound for new orders
    const audio = new Audio('data:audio/wav;base64,UklGRn...');
    audio.volume = 0.3;
    audio.play().catch(e => console.log('Could not play notification sound'));
}
</script>
<?= $this->endSection() ?> 