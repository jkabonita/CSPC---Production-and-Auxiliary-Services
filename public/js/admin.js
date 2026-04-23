// Test function to verify script loading
console.log('Admin JS loaded successfully!');

// Admin Dashboard JavaScript

// Global variables
const baseUrl = window.location.origin;
let currentPage = 1;
let itemsPerPage = 10;
let totalItems = 0;
let currentSection = 'dashboard';
let currentManagementTab = 'products';
let currentReportTab = 'sales';
let currentSettingTab = 'general';
let salesChart = null;
let topProductsChart = null;

// Debug flag
const DEBUG = true;

// Utility function for logging
function log(message, data = null) {
    if (DEBUG) {
        console.log(`[Admin Dashboard] ${message}`, data || '');
    }
}

// Initialize DataTables on tables that have the .datatable class
function initializeDataTables() {
    log('Initializing DataTables...');
    if (typeof $ !== 'undefined' && $.fn && $.fn.DataTable) {
        $('.datatable').each(function () {
            if (!$.fn.DataTable.isDataTable(this)) {
                $(this).DataTable({
                    responsive: true,
                    pageLength: 10,
                    lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "All"]],
                    dom: '<"flex items-center justify-between mb-4"lf>rt<"flex items-center justify-between mt-4"ip>',
                    language: {
                        search: "",
                        searchPlaceholder: "Search...",
                        lengthMenu: "Show _MENU_ entries",
                    },
                    initComplete: function() {
                        // Style the search input
                        const searchInput = document.querySelector('.dataTables_filter input');
                        if (searchInput) {
                            searchInput.classList.add(
                                'border',
                                'border-gray-300',
                                'rounded-md',
                                'shadow-sm',
                                'focus:ring-sunset-500',
                                'focus:border-sunset-500',
                                'px-3',
                                'py-2',
                                'text-sm'
                            );
                        }
                        
                        // Style the length select
                        const lengthSelect = document.querySelector('.dataTables_length select');
                        if (lengthSelect) {
                            lengthSelect.classList.add(
                                'border',
                                'border-gray-300',
                                'rounded-md',
                                'shadow-sm',
                                'focus:ring-sunset-500',
                                'focus:border-sunset-500',
                                'px-3',
                                'py-2',
                                'text-sm'
                            );
                        }
                    }
                });
            }
        });
    } else {
        console.warn('DataTables library not loaded; skipping initialization.');
    }
}

// Initialize dashboard
document.addEventListener('DOMContentLoaded', function () {
    log('Initializing admin dashboard...');
    
    try {
        // Initialize components only if they exist
        if (document.querySelector('.datatable')) {
            initializeDataTables();
        }
        
        if (document.getElementById('salesChart') || document.getElementById('topProductsChart')) {
            initializeCharts();
        }
        
        // Load data only if we're on the dashboard page
        if (document.querySelector('.dashboard-stats')) {
            loadDashboardData();
        }
        
        setupEventListeners();
    } catch (error) {
        console.error('Error initializing dashboard:', error);
    }
});

// Setup event listeners
function setupEventListeners() {
    // Search inputs
    document.querySelectorAll('input[type="search"]').forEach(input => {
        input.addEventListener('input', debounce(handleSearch, 300));
    });

    // Filters
    document.querySelectorAll('select[id$="Filter"]').forEach(select => {
        select.addEventListener('change', handleFilter);
    });

    // Sort selectors
    document.querySelectorAll('select[id$="SortBy"]').forEach(select => {
        select.addEventListener('change', handleSort);
    });

    // Profile menu toggle
    const profileMenu = document.getElementById('profileMenu');
    const userMenuButton = document.getElementById('user-menu-button');

    if (userMenuButton && profileMenu) {
        userMenuButton.addEventListener('click', function (e) {
            e.preventDefault();
            toggleProfileMenu();
        });

        // Close profile menu when clicking outside
        document.addEventListener('click', function (e) {
            if (!userMenuButton.contains(e.target) && !profileMenu.contains(e.target)) {
                toggleProfileMenu();
            }
        });
    }

    // Notifications panel toggle
    const notificationsButton = document.getElementById('notifications-button');
    const notificationPanel = document.getElementById('notificationPanel');

    if (notificationsButton && notificationPanel) {
        notificationsButton.addEventListener('click', function (e) {
            e.preventDefault();
            showNotifications();
        });

        // Close notifications when clicking outside
        document.addEventListener('click', function (e) {
            if (!notificationsButton.contains(e.target) && !notificationPanel.contains(e.target)) {
                hideNotifications();
            }
        });
    }

    // ESC key handler
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if (profileMenu) toggleProfileMenu();
            if (notificationPanel) hideNotifications();
        }
    });

    // Top products period change
    const topProductsPeriod = document.getElementById('topProductsPeriod');
    if (topProductsPeriod) {
        topProductsPeriod.addEventListener('change', function () {
            updateTopProductsChart(this.value);
        });
    }
}

// Initialize Charts
function initializeCharts() {
    log('Initializing charts...');
    try {
        // Destroy existing chart instances if they exist
        if (salesChart) {
            salesChart.destroy();
            salesChart = null;
        }
        if (topProductsChart) {
            topProductsChart.destroy();
            topProductsChart = null;
        }

        // Initialize Sales Chart
        const salesCanvas = document.getElementById('salesChart');
        if (salesCanvas) {
            const ctx = salesCanvas.getContext('2d');
            salesChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Sales',
                        data: [],
                        borderColor: '#f97316',
                        backgroundColor: 'rgba(249, 115, 22, 0.1)',
                        tension: 0.4,
                        fill: true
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
                                    return '₱' + value.toLocaleString();
                                }
                            }
                        }
                    }
                }
            });
        }

        // Initialize Top Products Chart
        const productsCanvas = document.getElementById('topProductsChart');
        if (productsCanvas) {
            const ctx = productsCanvas.getContext('2d');
            topProductsChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Sales',
                        data: [],
                        backgroundColor: '#f97316'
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
                                    return value.toLocaleString();
                                }
                            }
                        }
                    }
                }
            });
        }
    } catch (error) {
        console.error('Error initializing charts:', error);
    }
}

// Load dashboard data
async function loadDashboardData() {
    log('Loading dashboard data...');
    try {
        const response = await fetch(`${baseUrl}/admin/dashboard/stats`);
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        const data = await response.json();
        log('Dashboard data received:', data);
        updateDashboardStats(data.stats);
        updateSalesChart(data.sales_data);
        updateTopProductsChart(data.top_products_data);
        updateRecentActivity(data.recent_activity);
    } catch (error) {
        console.error('Failed to load dashboard data:', error);
        showErrorToast('Failed to load dashboard data');
    }
}

// Update dashboard statistics
function updateDashboardStats(stats) {
    if (!stats) return;
    document.getElementById('pendingOrdersStat').textContent = formatStatValue(stats.pending_orders);
    document.getElementById('todaySalesStat').textContent = '₱' + formatStatValue(stats.today_sales);
    document.getElementById('lowStockStat').textContent = formatStatValue(stats.low_stock_count);
    document.getElementById('activeStudentsStat').textContent = formatStatValue(stats.active_students);
}

// Update sales chart
function updateSalesChart(data) {
    if (!salesChart || !data || !data.labels || !data.values) return;
    salesChart.data.labels = data.labels;
    salesChart.data.datasets[0].data = data.values;
    salesChart.update();
}

// Update top products chart
function updateTopProductsChart(data) {
    if (!topProductsChart || !data || !data.labels || !data.values) return;
    topProductsChart.data.labels = data.labels;
    topProductsChart.data.datasets[0].data = data.values;
    topProductsChart.update();
}

// Update recent activity
function updateRecentActivity(activity) {
    const activityList = document.getElementById('activityList');
    if (!activityList || !activity) return;
    
    activityList.innerHTML = '';
    if (activity.length === 0) {
        activityList.innerHTML = '<li>No recent activity.</li>';
        return;
    }
    
    activity.forEach(item => {
        const li = document.createElement('li');
        li.className = 'flex items-start space-x-3 pb-4';
        const icon = getActivityIcon(item.type);
        li.innerHTML = `
            <div class="flex-shrink-0">
                <span class="inline-flex items-center justify-center h-8 w-8 rounded-full bg-gray-200">
                    <i class="fas fa-${icon} text-gray-600"></i>
                </span>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-sm text-gray-800">${item.description}</p>
                <p class="text-xs text-gray-500">${formatDate(item.created_at)}</p>
            </div>
        `;
        activityList.appendChild(li);
    });
}

// Utility functions
function formatStatValue(value) {
    return value ? parseInt(value, 10).toLocaleString() : '0';
}

function getActivityIcon(type) {
    switch(type) {
        case 'order': return 'fa-shopping-cart';
        case 'sale': return 'fa-dollar-sign';
        case 'student': return 'fa-user-graduate';
        case 'product': return 'fa-box';
        default: return 'fa-info-circle';
    }
}

function formatDate(dateString) {
    if (!dateString) return '';
    try {
        const date = new Date(dateString);
        return new Intl.DateTimeFormat('en-US', {
            year: 'numeric', month: 'short', day: 'numeric',
            hour: 'numeric', minute: '2-digit', hour12: true
        }).format(date);
    } catch (e) {
        console.error("Could not format date:", dateString, e);
        return dateString;
    }
}

function showSuccessToast(message) {
    const div = document.createElement('div');
    div.className = 'fixed top-4 right-4 bg-green-500 text-white px-4 py-2 rounded shadow-lg z-50';
    div.textContent = message;
    document.body.appendChild(div);
    setTimeout(() => div.remove(), 3000);
}

function showErrorToast(message) {
    const div = document.createElement('div');
    div.className = 'fixed top-4 right-4 bg-red-500 text-white px-4 py-2 rounded shadow-lg z-50';
    div.textContent = message;
    document.body.appendChild(div);
    setTimeout(() => div.remove(), 3000);
}

// Debounce utility
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Profile Menu Functions
function toggleProfileMenu() {
    const profileMenu = document.getElementById('profileMenu');
    const isHidden = profileMenu.classList.contains('hidden');
    
    if (isHidden) {
        profileMenu.classList.remove('hidden');
        profileMenu.classList.add('show');
        
        // Close menu when clicking outside
        document.addEventListener('click', closeProfileMenuOnClickOutside);
    } else {
        profileMenu.classList.add('hidden');
        profileMenu.classList.remove('show');
        document.removeEventListener('click', closeProfileMenuOnClickOutside);
    }
}

function closeProfileMenuOnClickOutside(event) {
    const menu = document.getElementById('profileMenu');
    const button = document.getElementById('user-menu-button');
    
    if (!menu.contains(event.target) && !button.contains(event.target)) {
        menu.classList.add('hidden');
        menu.classList.remove('show');
        document.removeEventListener('click', closeProfileMenuOnClickOutside);
    }
}

// Notification Functions
function initializeNotifications() {
    log('Initializing notifications...');
    updateNotificationCount();
    setInterval(updateNotificationCount, 60000); // Check every minute
}

function updateNotificationCount() {
    fetch('/admin/api/notifications/count')
        .then(response => response.json())
        .then(data => {
            const badge = document.getElementById('notificationCount');
            if (data.count > 0) {
                badge.textContent = data.count;
                badge.classList.remove('hidden');
            } else {
                badge.classList.add('hidden');
            }
        })
        .catch(error => log('Error fetching notification count:', error));
}

function showNotifications() {
    const panel = document.getElementById('notificationPanel');
    panel.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    
    // Load notifications
    fetch('/admin/api/notifications')
        .then(response => response.json())
        .then(data => {
            // Update notification panel content
            const container = panel.querySelector('.notification-list');
            container.innerHTML = data.notifications.map(notification => `
                <div class="notification-item p-4 border-b border-gray-200 hover:bg-gray-50 transition-colors duration-300">
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <i class="fas ${getNotificationIcon(notification.type)} text-${getNotificationColor(notification.type)}-500"></i>
                        </div>
                        <div class="ml-3 flex-1">
                            <p class="text-sm font-medium text-gray-900">${notification.title}</p>
                            <p class="mt-1 text-sm text-gray-500">${notification.message}</p>
                            <p class="mt-1 text-xs text-gray-400">${formatDate(notification.created_at)}</p>
                        </div>
                    </div>
                </div>
            `).join('');
        })
        .catch(error => log('Error fetching notifications:', error));
}

function hideNotifications() {
    const panel = document.getElementById('notificationPanel');
    panel.classList.add('hidden');
    document.body.style.overflow = '';
}

// Utility functions
function getNotificationIcon(type) {
    const icons = {
        'order': 'fa-shopping-cart',
        'inventory': 'fa-box',
        'student': 'fa-user-graduate',
        'system': 'fa-cog',
        'alert': 'fa-exclamation-circle'
    };
    return icons[type] || 'fa-bell';
}

function getNotificationColor(type) {
    const colors = {
        'order': 'sunset',
        'inventory': 'yellow',
        'student': 'blue',
        'system': 'gray',
        'alert': 'red'
    };
    return colors[type] || 'sunset';
}

// Hash change handler
function handleHashChange() {
    const hash = window.location.hash.slice(1);
    console.log('Hash changed to:', hash);
    
    // Basic hash handling - can be expanded based on needs
    if (!hash) {
        // Default to dashboard view
        return;
    }
    
    // Handle different hash values
    switch(hash) {
        case 'dashboard':
            // Load dashboard content
            break;
        case 'orders':
            // Load orders content  
            break;
        case 'inventory':
            // Load inventory content
            break;
        case 'students':
            // Load students content
            break;
        default:
            console.log('Unknown hash:', hash);
            break;
    }
}

// Export functions for use in other modules
window.toggleProfileMenu = toggleProfileMenu;
window.showNotifications = showNotifications;
window.hideNotifications = hideNotifications;
window.handleHashChange = handleHashChange;

function loadRecentActivity() {
    log('Loading recent activity...');
    $.ajax({
        url: `${baseUrl}/admin/dashboard/getSystemActivity`,
        method: 'GET',
        success: function(response) {
            if (response.success) {
                const activityList = $('#recentActivityList');
                activityList.empty();

                response.activity.forEach(activity => {
                    const icon = activity.type === 'order' ? 'shopping-cart' : 'dollar-sign';
                    const color = activity.type === 'order' ? 'blue' : 'green';
                    
                    activityList.append(`
                        <li class="py-3 border-b last:border-0">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <span class="inline-flex items-center justify-center h-8 w-8 rounded-full bg-${color}-100">
                                        <i class="fas fa-${icon} text-${color}-600"></i>
                                    </span>
                                </div>
                                <div class="ml-4">
                                    <p class="text-sm font-medium text-gray-900">${activity.description}</p>
                                    <p class="text-sm text-gray-500">${moment(activity.created_at).fromNow()}</p>
                                </div>
                            </div>
                        </li>
                    `);
                });
            } else {
                showError('Error loading recent activity');
            }
        },
        error: function(xhr) {
            showError('Failed to load recent activity');
            log('Error loading recent activity:', xhr);
        }
    });
} 