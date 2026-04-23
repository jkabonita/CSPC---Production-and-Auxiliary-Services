// Test function to verify script loading
console.log('Admin JS loaded successfully!');

// Admin Dashboard JavaScript

// Global variables
let currentPage = 1;
let itemsPerPage = 10;
let totalItems = 0;
let currentSection = 'dashboard';
let currentManagementTab = 'products';
let currentReportTab = 'sales';
let currentSettingTab = 'general';
let salesChart = null;
let topProductsChart = null;

// Initialize dashboard
function initializeDashboard() {
    console.log('Initializing dashboard...');
    if (!isLoggedIn()) {
        console.log('Not logged in, redirecting to login...');
        window.location.href = '/admin';
        return;
    }
    loadSalesData();
    loadTopProducts();
    loadRecentActivity();
}

// Check if admin is logged in
function isLoggedIn() {
    return document.body.classList.contains('admin-logged-in');
}

// Initialize dashboard components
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
            profileMenu.classList.toggle('hidden');
        });

        // Close profile menu when clicking outside
        document.addEventListener('click', function (e) {
            if (!userMenuButton.contains(e.target) && !profileMenu.contains(e.target)) {
                profileMenu.classList.add('hidden');
            }
        });
    }

    // Notifications panel toggle
    const notificationsButton = document.getElementById('notifications-button');
    const notificationPanel = document.getElementById('notificationPanel');

    if (notificationsButton && notificationPanel) {
        notificationsButton.addEventListener('click', function (e) {
            e.preventDefault();
            notificationPanel.classList.toggle('hidden');
            loadNotifications();
        });

        // Close notifications when clicking outside
        document.addEventListener('click', function (e) {
            if (!notificationsButton.contains(e.target) && !notificationPanel.contains(e.target)) {
                notificationPanel.classList.add('hidden');
            }
        });
    }

    // ESC key handler
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if (profileMenu) profileMenu.classList.add('hidden');
            if (notificationPanel) notificationPanel.classList.add('hidden');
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
    // Sales Trend Chart
    const salesCtx = document.getElementById('salesTrendChart')?.getContext('2d');
    if (salesCtx) {
        salesChart = new Chart(salesCtx, {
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
                            callback: function (value) {
                                return '₱' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    }

    // Top Products Chart
    const productsCtx = document.getElementById('topProductsChart')?.getContext('2d');
    if (productsCtx) {
        topProductsChart = new Chart(productsCtx, {
            type: 'bar',
            data: {
                labels: [],
                datasets: [{
                    label: 'Sales',
                    data: [],
                    backgroundColor: '#f97316',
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
                            callback: function (value) {
                                return value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    }
}

// Load initial dashboard data
async function loadInitialData() {
    try {
        const [stats, salesData, productsData] = await Promise.all([
            fetchDashboardStats(),
            fetchSalesData(),
            fetchTopProducts()
        ]);

        updateDashboardStats(stats);
        updateSalesChart(salesData);
        updateTopProductsChart(productsData);
        loadRecentActivity();
    } catch (error) {
        console.error('Error loading dashboard data:', error);
        showErrorToast('Failed to load dashboard data');
    }
}

// Navigation Functions
function showManagementTab(tab) {
    // Hide all management content
    document.querySelectorAll('.management-content').forEach(el => {
        el.classList.add('hidden');
    });

    // Show selected management tab content
    const selectedTab = document.getElementById(`${tab}Management`);
    if (selectedTab) {
        selectedTab.classList.remove('hidden');
    }

    // Update URL hash
    history.pushState(null, '', `#${tab}`);

    // Update active state in navigation
    document.querySelectorAll('.nav-link').forEach(link => {
        link.classList.remove('active');
    });
    const navLink = document.getElementById(`nav${tab.charAt(0).toUpperCase() + tab.slice(1)}`);
    if (navLink) {
        navLink.classList.add('active');
    }

    // Load section specific data
    loadSectionData(tab);
}

function showReportTab(tab) {
    // Hide all sections first
    hideAllSections();

    // Show reports section
    const reportsSection = document.getElementById('reports-section');
    if (reportsSection) {
        reportsSection.classList.remove('hidden');
    }

    // Show selected report tab content
    document.querySelectorAll('.report-content').forEach(el => {
        el.classList.add('hidden');
    });
    const selectedReport = document.getElementById(`${tab}Report`);
    if (selectedReport) {
        selectedReport.classList.remove('hidden');
    }

    // Update URL hash
    history.pushState(null, '', `#reports-${tab}`);

    // Update active state
    document.querySelectorAll('.nav-link').forEach(link => {
        link.classList.remove('active');
    });
    const navLink = document.getElementById('navReports');
    if (navLink) {
        navLink.classList.add('active');
    }

    // Load report data
    loadReportData(tab);
}

function showSettingsTab(tab) {
    // Hide all sections first
    hideAllSections();

    // Show settings section
    const settingsSection = document.getElementById('settings-section');
    if (settingsSection) {
        settingsSection.classList.remove('hidden');
    }

    // Show selected settings tab content
    document.querySelectorAll('.settings-content').forEach(el => {
        el.classList.add('hidden');
    });
    const selectedSettings = document.getElementById(`${tab}Settings`);
    if (selectedSettings) {
        selectedSettings.classList.remove('hidden');
    }

    // Update URL hash
    history.pushState(null, '', `#settings-${tab}`);

    // Update active state
    document.querySelectorAll('.nav-link').forEach(link => {
        link.classList.remove('active');
    });
    const navLink = document.getElementById('navSettings');
    if (navLink) {
        navLink.classList.add('active');
    }
}

function hideAllSections() {
    // Hide all content sections
    document.querySelectorAll('.management-content, .report-content, .settings-content').forEach(el => {
        el.classList.add('hidden');
    });
}

function handleHashChange() {
    const hash = window.location.hash.slice(1);

    if (!hash) {
        showManagementTab('dashboard');
        return;
    }

    if (hash.startsWith('reports-')) {
        const tab = hash.replace('reports-', '');
        showReportTab(tab);
    } else if (hash.startsWith('settings-')) {
        const tab = hash.replace('settings-', '');
        showSettingsTab(tab);
    } else {
        showManagementTab(hash);
    }
}

function loadSectionData(tab) {
    switch (tab) {
        case 'dashboard':
            updateSalesChart('week');
            updateTopProductsChart('week');
            loadRecentActivity();
            break;
        case 'orders':
            // Load orders data
            break;
        case 'inventory':
            // Load inventory data
            break;
        case 'students':
            // Load students data
            break;
    }
}

function loadReportData(tab) {
    switch (tab) {
        case 'sales':
            // Load sales report data
            break;
        case 'inventory':
            // Load inventory report data
            break;
        case 'student':
            // Load student report data
            break;
        case 'supplier':
            // Load supplier report data
            break;
        case 'audit':
            // Load audit report data
            break;
    }
}

// Data Loading Functions
async function fetchDashboardStats() {
    try {
        const response = await fetch('/admin/api/dashboard-stats');
        if (!response.ok) throw new Error('Failed to fetch dashboard stats');
        return await response.json();
    } catch (error) {
        console.error('Error fetching dashboard stats:', error);
        throw error;
    }
}

async function fetchSalesData(period = 'week') {
    try {
        const response = await fetch(`/admin/dashboard/get-sales-data?period=${period}`);
        if (!response.ok) throw new Error('Failed to fetch sales data');
        return await response.json();
    } catch (error) {
        console.error('Error fetching sales data:', error);
        throw error;
    }
}

async function fetchTopProducts(period = 'week') {
    try {
        const response = await fetch(`/admin/dashboard/get-top-products?period=${period}`);
        if (!response.ok) throw new Error('Failed to fetch top products');
        return await response.json();
    } catch (error) {
        console.error('Error fetching top products:', error);
        throw error;
    }
}

// Update UI Functions
function updateDashboardStats(stats) {
    // Update stats cards
    document.getElementById('pendingOrdersCount').textContent = stats.pending_orders;
    document.getElementById('todaySales').textContent = formatCurrency(stats.today_sales);
    document.getElementById('lowStockCount').textContent = stats.low_stock_count;
    document.getElementById('activeStudentsCount').textContent = stats.active_students;

    // Update change indicators
    updateChangeIndicator('pendingOrdersChange', stats.orders_change);
    updateChangeIndicator('salesChange', stats.sales_change);
    updateChangeIndicator('studentChange', stats.students_change);
}

function updateChangeIndicator(elementId, change) {
    const element = document.getElementById(elementId);
    if (!element) return;

    const isPositive = change > 0;
    const changeText = `${isPositive ? '+' : ''}${change}%`;

    element.className = `text-sm font-semibold ${isPositive ? 'text-green-600' : 'text-red-600'}`;
    element.innerHTML = `
        <svg class="inline-block h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                d="${isPositive ? 'M13 7h8m0 0v8m0-8l-8 8-4-4-6 6' : 'M13 17h8m0 0v-8m0 8l-8-8-4 4-6-6'}" />
        </svg>
        ${changeText}
    `;
}

// Product Management Functions
async function loadProducts(page = 1, filters = {}) {
    try {
        const queryParams = new URLSearchParams({
            page,
            ...filters
        });

        const response = await fetch(`/admin/api/products?${queryParams}`);
        if (!response.ok) throw new Error('Failed to fetch products');

        const data = await response.json();
        renderProductsTable(data.products);
        updatePagination(data.total, page);
    } catch (error) {
        console.error('Error loading products:', error);
        showErrorToast('Failed to load products');
    }
}

function renderProductsTable(products) {
    const tbody = document.getElementById('productsTableBody');
    const template = document.getElementById('productRowTemplate');

    tbody.innerHTML = '';

    products.forEach(product => {
        const clone = template.content.cloneNode(true);

        // Set product data
        clone.querySelector('.product-name').textContent = product.name;
        clone.querySelector('.product-sku').textContent = product.sku;
        clone.querySelector('.product-category').textContent = product.category;
        clone.querySelector('.product-price').textContent = formatCurrency(product.price);
        clone.querySelector('.product-stock').textContent = product.stock;

        // Set stock status
        const stockStatus = clone.querySelector('.product-stock-status');
        if (product.stock <= product.low_stock_threshold) {
            stockStatus.textContent = 'Low Stock';
            stockStatus.classList.add('text-yellow-600');
        } else {
            stockStatus.textContent = 'In Stock';
            stockStatus.classList.add('text-green-600');
        }

        // Set product status
        const statusElement = clone.querySelector('.product-status');
        statusElement.textContent = product.status;
        statusElement.classList.add(
            product.status === 'active' ? 'bg-green-100 text-green-800' :
                product.status === 'inactive' ? 'bg-red-100 text-red-800' :
                    'bg-yellow-100 text-yellow-800'
        );

        // Set last updated
        clone.querySelector('.product-updated').textContent = formatDate(product.updated_at);

        // Set action buttons data attributes
        const buttons = clone.querySelectorAll('button');
        buttons.forEach(button => {
            button.dataset.productId = product.id;
        });

        tbody.appendChild(clone);
    });
}

// Utility Functions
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

function formatCurrency(amount) {
    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP'
    }).format(amount);
}

function formatDate(dateString) {
    return new Date(dateString).toLocaleDateString('en-PH', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Toast Notifications
function showSuccessToast(message) {
    Toastify({
        text: message,
        duration: 3000,
        gravity: "top",
        position: "right",
        backgroundColor: "#059669",
        stopOnFocus: true
    }).showToast();
}

function showErrorToast(message) {
    Toastify({
        text: message,
        duration: 3000,
        gravity: "top",
        position: "right",
        backgroundColor: "#DC2626",
        stopOnFocus: true
    }).showToast();
}

// Modal Functions
function openAddProductModal() {
    $('#productFormModal').modal('show');
}

function openAddSupplierModal() {
    $('#supplierFormModal').modal('show');
}

function openAddStudentModal() {
    $('#studentFormModal').modal('show');
}

function openQRCodeModal() {
    $('#qrCodeFormModal').modal('show');
}

// Chart Functions
function updateSalesChart(period) {
    console.log('Loading sales data for period:', period);
    fetch(`/admin/dashboard/get-sales-data?period=${period}`)
        .then(response => {
            console.log('Sales data response:', response.status);
            return response.json();
        })
        .then(data => {
            if (data.success) {
                console.log('Sales data received:', data);
                salesChart.data.labels = data.data.labels;
                salesChart.data.datasets[0].data = data.data.data;
                salesChart.update();
            } else {
                console.error('Error loading sales data:', data.error);
                showErrorToast('Error loading sales data');
            }
        })
        .catch(error => {
            console.error('Failed to load sales data:', error);
            showErrorToast('Failed to load sales data');
        });
}

function updateTopProductsChart(period) {
    console.log('Loading top products for period:', period);
    fetch(`/admin/dashboard/get-top-products?period=${period}`)
        .then(response => {
            console.log('Top products response:', response.status);
            return response.json();
        })
        .then(data => {
            if (data.success) {
                console.log('Top products received:', data);
                topProductsChart.data.labels = data.data.labels;
                topProductsChart.data.datasets[0].data = data.data.data;
                topProductsChart.update();
            } else {
                console.error('Error loading top products:', data.error);
                showErrorToast('Error loading top products');
            }
        })
        .catch(error => {
            console.error('Failed to load top products:', error);
            showErrorToast('Failed to load top products');
        });
}

function loadRecentActivity() {
    console.log('Loading recent activity');
    fetch('/admin/dashboard/get-recent-activity')
        .then(response => {
            console.log('Recent activity response:', response.status);
            return response.json();
        })
        .then(data => {
            if (data.success) {
                console.log('Recent activity received:', data);
                updateActivityList(data.data);
            } else {
                console.error('Error loading recent activity:', data.error);
                showErrorToast('Error loading recent activity');
            }
        })
        .catch(error => {
            console.error('Failed to load recent activity:', error);
            showErrorToast('Failed to load recent activity');
        });
}

// Update activity list
function updateActivityList(activities) {
    const activityList = document.getElementById('activityList');
    if (!activityList) {
        console.error('Activity list element not found');
        return;
    }

    activityList.innerHTML = activities.map(activity => `
        <div class="activity-item">
            <div class="activity-content">
                <span class="activity-time">${formatDate(activity.created_at)}</span>
                <span class="activity-user">${activity.full_name}</span>
                <span class="activity-action">${activity.action}</span>
            </div>
        </div>
    `).join('');
}

// Initialize Dashboard
$(document).ready(function () {
    // Initialize charts
    initializeCharts();

    // Add data-tab attributes to tab buttons
    $('.management-tab-button').each(function () {
        const tab = $(this).text().trim().toLowerCase();
        $(this).attr('data-tab', tab);
    });

    $('.report-tab-button').each(function () {
        const tab = $(this).text().trim().toLowerCase().split(' ')[0];
        $(this).attr('data-tab', tab);
    });

    $('.settings-tab-button').each(function () {
        const tab = $(this).text().trim().toLowerCase();
        $(this).attr('data-tab', tab);
    });

    // Handle initial URL hash
    handleHashChange();

    // Set up event listeners
    $('#topProductsPeriod').on('change', function () {
        updateTopProductsChart($(this).val());
    });

    // Refresh data periodically
    setInterval(function () {
        const currentHash = window.location.hash.substring(1);
        if (!currentHash || currentHash === 'dashboard') {
            updateSalesChart($('#salesPeriod').val());
            updateTopProductsChart($('#topProductsPeriod').val());
            loadRecentActivity();
        }
    }, 300000); // Refresh every 5 minutes
});

// Profile Menu Functions
function toggleProfileMenu() {
    const profileMenu = document.getElementById('profileMenu');
    if (profileMenu) {
        profileMenu.classList.toggle('hidden');
    }
}

function showProfileSettings() {
    window.location.href = '/admin/settings#profile';
    const profileMenu = document.getElementById('profileMenu');
    if (profileMenu) {
        profileMenu.classList.add('hidden');
    }
}

function showSecuritySettings() {
    window.location.href = '/admin/settings#security';
    const profileMenu = document.getElementById('profileMenu');
    if (profileMenu) {
        profileMenu.classList.add('hidden');
    }
}

// Notification Functions
function showNotifications() {
    const notificationPanel = document.getElementById('notificationPanel');
    if (notificationPanel) {
        notificationPanel.classList.toggle('hidden');
        if (!notificationPanel.classList.contains('hidden')) {
            loadNotifications();
        }
    }
}

async function loadNotifications() {
    try {
        const response = await fetch('/admin/notifications');
        const data = await response.json();

        if (data.success) {
            renderNotifications(data.notifications);
        } else {
            showErrorToast('Failed to load notifications');
        }
    } catch (error) {
        console.error('Error loading notifications:', error);
        showErrorToast('Failed to load notifications');
    }
}

function renderNotifications(notifications) {
    const container = document.getElementById('notificationsList');
    if (!container) return;

    container.innerHTML = notifications.map(notification => `
        <div class="notification-item p-4 border-b border-gray-200">
            <div class="flex items-start">
                <div class="flex-shrink-0">
                    <i class="fas fa-${notification.icon} text-${notification.color}-500"></i>
                </div>
                <div class="ml-3 w-0 flex-1">
                    <p class="text-sm font-medium text-gray-900">${notification.title}</p>
                    <p class="mt-1 text-sm text-gray-500">${notification.message}</p>
                    <p class="mt-1 text-xs text-gray-400">${formatDate(notification.created_at)}</p>
                </div>
            </div>
        </div>
    `).join('');
}

// Show error message
function showError(message) {
    const errorDiv = document.createElement('div');
    errorDiv.className = 'alert alert-danger';
    errorDiv.textContent = message;
    
    const container = document.querySelector('.container');
    if (container) {
        container.insertBefore(errorDiv, container.firstChild);
        setTimeout(() => errorDiv.remove(), 5000);
    }
}

// Load sales data
function loadSalesData(period = 'week') {
    console.log('Loading sales data for period:', period);
    fetch(`/admin/dashboard/get-sales-data?period=${period}`, {
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => {
        console.log('Sales data response:', response.status);
        if (!response.ok) throw new Error('Network response was not ok');
        return response.json();
    })
    .then(data => {
        if (data.success) {
            console.log('Sales data received:', data);
            updateSalesChart(data.data);
        } else {
            console.error('Error loading sales data:', data.error);
            showError('Error loading sales data');
        }
    })
    .catch(error => {
        console.error('Failed to load sales data:', error);
        showError('Failed to load sales data');
    });
}

// Load top products
function loadTopProducts(period = 'week') {
    console.log('Loading top products for period:', period);
    fetch(`/admin/dashboard/get-top-products?period=${period}`, {
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => {
        console.log('Top products response:', response.status);
        if (!response.ok) throw new Error('Network response was not ok');
        return response.json();
    })
    .then(data => {
        if (data.success) {
            console.log('Top products received:', data);
            updateTopProductsChart(data.data);
        } else {
            console.error('Error loading top products:', data.error);
            showError('Error loading top products');
        }
    })
    .catch(error => {
        console.error('Failed to load top products:', error);
        showError('Failed to load top products');
    });
}

// Load recent activity
function loadRecentActivity() {
    console.log('Loading recent activity');
    fetch('/admin/dashboard/get-recent-activity', {
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => {
        console.log('Recent activity response:', response.status);
        if (!response.ok) throw new Error('Network response was not ok');
        return response.json();
    })
    .then(data => {
        if (data.success) {
            console.log('Recent activity received:', data);
            updateActivityList(data.data);
        } else {
            console.error('Error loading recent activity:', data.error);
            showError('Error loading recent activity');
        }
    })
    .catch(error => {
        console.error('Failed to load recent activity:', error);
        showError('Failed to load recent activity');
    });
}

// Update sales chart
function updateSalesChart(data) {
    const ctx = document.getElementById('salesChart');
    if (!ctx) {
        console.error('Sales chart canvas not found');
        return;
    }

    const labels = data.map(item => item.date);
    const values = data.map(item => item.total);

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Sales',
                data: values,
                borderColor: '#FF7B54',
                tension: 0.1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });
}

// Update top products chart
function updateTopProductsChart(data) {
    const ctx = document.getElementById('topProductsChart');
    if (!ctx) {
        console.error('Top products chart canvas not found');
        return;
    }

    const labels = data.map(item => item.name);
    const values = data.map(item => item.total_sold);

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Units Sold',
                data: values,
                backgroundColor: '#FF7B54'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });
}

// Update activity list
function updateActivityList(activities) {
    const activityList = document.getElementById('activityList');
    if (!activityList) {
        console.error('Activity list element not found');
        return;
    }

    activityList.innerHTML = activities.map(activity => `
        <div class="activity-item p-4 bg-white rounded-lg shadow mb-4">
            <div class="flex items-center">
                <div class="flex-1">
                    <p class="text-sm font-medium text-gray-900">${activity.full_name}</p>
                    <p class="text-sm text-gray-500">${activity.action}</p>
                    <p class="text-xs text-gray-400">${formatDate(activity.created_at)}</p>
                </div>
            </div>
        </div>
    `).join('');
}

// Helper function to format dates
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Initialize when document is ready
document.addEventListener('DOMContentLoaded', () => {
    console.log('Document ready, checking for dashboard...');
    if (document.getElementById('dashboard')) {
        console.log('Dashboard found, initializing...');
        initializeDashboard();
    }
}); 