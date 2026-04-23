<?= $this->extend('layouts/admin/skydash_admin_layout') ?>

<?= $this->section('page_title') ?>Analytics Dashboard<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
<li class="breadcrumb-item active">Analytics Dashboard</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- Enhanced Analytics Dashboard with Skydash UI -->
<div class="row">
    <div class="col-md-12 grid-margin">
        <!-- Page Header Card -->
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <div class="bg-primary text-white rounded p-3 me-3">
                            <i class="mdi mdi-chart-line text-white" style="font-size: 24px;"></i>
                        </div>
                        <div>
                            <h4 class="card-title mb-0">Analytics Dashboard</h4>
                            <p class="text-muted mt-1">Real-time insights and comprehensive analytics</p>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <div class="d-flex align-items-center px-3 py-2 bg-success bg-opacity-10 rounded">
                            <div class="bg-success rounded-circle me-2" style="width: 8px; height: 8px;"></div>
                            <small class="text-success fw-bold">Live Data</small>
                        </div>
                        <div class="text-muted small">
                            Auto-refresh: <span id="refresh-countdown" class="fw-bold">30s</span>
                        </div>
                        <button class="btn btn-outline-primary btn-sm" id="toggle-refresh" onclick="toggleAutoRefresh()">
                            <i class="mdi mdi-pause"></i> <span id="refresh-text">Pause</span>
                        </button>
                        <button class="btn btn-primary btn-sm" onclick="refreshNow()">
                            <i class="mdi mdi-refresh"></i> Refresh
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Real-time Metrics -->
<div class="row">
    <div class="col-xl-3 col-sm-6 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="mb-1">Today's Sales</h6>
                        <h3 class="text-success mb-0" id="realtime-sales">₱0.00</h3>
                        <p class="text-muted mb-0">
                            <i class="mdi mdi-arrow-up text-success"></i>
                            <span id="sales-change">+0%</span> vs yesterday
                        </p>
                    </div>
                    <div class="icon icon-box-success">
                        <span class="mdi mdi-currency-usd icon-item"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-sm-6 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="mb-1">Today's Orders</h6>
                        <h3 class="text-primary mb-0" id="realtime-orders">0</h3>
                        <p class="text-muted mb-0">
                            <i class="mdi mdi-arrow-up text-primary"></i>
                            <span id="orders-change">+0%</span> vs yesterday
                        </p>
                    </div>
                    <div class="icon icon-box-primary">
                        <span class="mdi mdi-cart icon-item"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-sm-6 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="mb-1">Active Customers</h6>
                        <h3 class="text-info mb-0" id="active-customers">0</h3>
                        <p class="text-muted mb-0">Currently online</p>
                    </div>
                    <div class="icon icon-box-info">
                        <span class="mdi mdi-account-group icon-item"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-sm-6 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="mb-1">Conversion Rate</h6>
                        <h3 class="text-warning mb-0" id="conversion-rate">0%</h3>
                        <p class="text-muted mb-0">
                            <i class="mdi mdi-arrow-up text-warning"></i>
                            <span id="conversion-change">+0%</span> vs yesterday
                        </p>
                    </div>
                    <div class="icon icon-box-warning">
                        <span class="mdi mdi-chart-line icon-item"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="row">
    <div class="col-lg-6 grid-margin stretch-card">
        <!-- Sales Trends Chart -->
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="card-title">Sales Trends</h4>
                    <span class="text-muted small">Last 30 Days</span>
                </div>
                <div style="height: 320px;">
                    <canvas id="sales-trend-chart"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-6 grid-margin stretch-card">
        <!-- Order Status Distribution -->
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="card-title">Order Status</h4>
                    <span class="text-muted small">Current Distribution</span>
                </div>
                <div style="height: 320px;">
                    <canvas id="order-status-chart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Performance Analytics -->
<div class="row">
    <div class="col-lg-4 grid-margin stretch-card">
        <!-- Top Products -->
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="card-title">Top Products</h4>
                    <span class="text-muted small">This Week</span>
                </div>
                <div id="top-products-list">
                    <div class="d-flex justify-content-center align-items-center py-5">
                        <div class="text-center">
                            <div class="spinner-border text-primary mb-3" role="status">
                                <span class="sr-only">Loading...</span>
                            </div>
                            <p class="text-muted small">Loading products...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4 grid-margin stretch-card">
        <!-- Customer Insights -->
        <div class="card">
            <div class="card-body">
                <h4 class="card-title mb-4">Customer Insights</h4>
                
                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small">New Customers</span>
                        <span id="new-customers-count" class="fw-bold">0</span>
                    </div>
                    <div class="progress" style="height: 6px;">
                        <div id="new-customers-bar" class="progress-bar bg-primary" style="width: 0%"></div>
                    </div>
                </div>
                
                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small">Returning Customers</span>
                        <span id="returning-customers-count" class="fw-bold">0</span>
                    </div>
                    <div class="progress" style="height: 6px;">
                        <div id="returning-customers-bar" class="progress-bar bg-success" style="width: 0%"></div>
                    </div>
                </div>
                
                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small">VIP Customers</span>
                        <span id="vip-customers-count" class="fw-bold">0</span>
                    </div>
                    <div class="progress" style="height: 6px;">
                        <div id="vip-customers-bar" class="progress-bar bg-warning" style="width: 0%"></div>
                    </div>
                </div>
                
                <div class="border-top pt-4">
                    <h5 class="mb-2">Customer Lifetime Value</h5>
                    <h3 class="text-success" id="avg-customer-ltv">₱0.00</h3>
                    <p class="text-muted small mb-0">Average per customer</p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4 grid-margin stretch-card">
        <!-- Inventory Alerts -->
        <div class="card">
            <div class="card-body">
                <h4 class="card-title mb-4">Inventory Alerts</h4>
                
                <div id="inventory-alerts" class="mb-4">
                    <div class="d-flex justify-content-center align-items-center py-4">
                        <div class="text-center">
                            <div class="spinner-border text-warning mb-3" role="status">
                                <span class="sr-only">Loading...</span>
                            </div>
                            <p class="text-muted small">Loading alerts...</p>
                        </div>
                    </div>
                </div>
                
                <div class="border-top pt-4">
                    <h5 class="mb-3">Stock Velocity</h5>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small">Fast Moving</span>
                        <span id="fast-moving-count" class="badge badge-success">0</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted small">Slow Moving</span>
                        <span id="slow-moving-count" class="badge badge-warning">0</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted small">Dead Stock</span>
                        <span id="dead-stock-count" class="badge badge-danger">0</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Predictive Analytics -->
<div class="row">
    <div class="col-md-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title mb-4">Predictive Analytics</h4>
                
                <div class="row">
                    <div class="col-lg-6">
                        <h5 class="mb-3">Sales Forecast (Next 7 Days)</h5>
                        <div style="height: 250px;">
                            <canvas id="sales-forecast-chart"></canvas>
                        </div>
                    </div>
                    
                    <div class="col-lg-6">
                        <h5 class="mb-3">Product Demand Forecast</h5>
                        <div id="demand-forecast">
                            <div class="d-flex justify-content-center align-items-center py-5">
                                <div class="text-center">
                                    <div class="spinner-border text-info mb-3" role="status">
                                        <span class="sr-only">Loading...</span>
                                    </div>
                                    <p class="text-muted small">Analyzing demand...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- AI Insights -->
                <div class="mt-4">
                    <h5 class="mb-3">AI-Powered Insights</h5>
                    <div id="ai-insights" class="alert alert-info">
                        <div class="d-flex align-items-start">
                            <div class="bg-info text-white rounded p-2 me-3">
                                <i class="mdi mdi-lightbulb"></i>
                            </div>
                            <div>
                                <p class="mb-0" id="insight-text">
                                    Analyzing data patterns to provide actionable insights...
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activity Feed -->
<div class="row">
    <div class="col-md-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title mb-4">Recent Activity</h4>
                <div id="activity-feed">
                    <div class="d-flex justify-content-center align-items-center py-5">
                        <div class="text-center">
                            <div class="spinner-border text-secondary mb-3" role="status">
                                <span class="sr-only">Loading...</span>
                            </div>
                            <p class="text-muted small">Loading activity feed...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script>
// Enhanced Analytics Dashboard with Skydash UI integration
console.log('📊 Analytics Dashboard with Skydash UI loaded');

let salesTrendChart, orderStatusChart, salesForecastChart;
let autoRefreshEnabled = true;
let refreshInterval;
let countdown = 30;

document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Analytics Dashboard initialized');
    initializeCharts();
    loadAnalyticsData();
    startAutoRefresh();
});

function initializeCharts() {
    Chart.defaults.animation.duration = 300;
    Chart.defaults.animation.easing = 'easeInOutQuart';
    Chart.defaults.responsive = true;
    
    // Sales Trend Chart
    const salesTrendCtx = document.getElementById('sales-trend-chart').getContext('2d');
    salesTrendChart = new Chart(salesTrendCtx, {
        type: 'line',
        data: {
            labels: [],
            datasets: [{
                label: 'Sales',
                data: [],
                borderColor: '#5448D4',
                backgroundColor: 'rgba(84, 72, 212, 0.1)',
                tension: 0.4,
                fill: true,
                pointBackgroundColor: '#5448D4',
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 7
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleColor: '#ffffff',
                    bodyColor: '#ffffff',
                    borderColor: '#5448D4',
                    borderWidth: 1,
                    cornerRadius: 8
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        color: '#6B7280',
                        font: {
                            size: 12
                        }
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(107, 114, 128, 0.1)'
                    },
                    ticks: {
                        color: '#6B7280',
                        font: {
                            size: 12
                        },
                        callback: function(value) {
                            return '₱' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });

    // Order Status Chart
    const orderStatusCtx = document.getElementById('order-status-chart').getContext('2d');
    orderStatusChart = new Chart(orderStatusCtx, {
        type: 'doughnut',
        data: {
            labels: ['Pending', 'Processing', 'Completed', 'Cancelled'],
            datasets: [{
                data: [0, 0, 0, 0],
                backgroundColor: ['#F59E0B', '#5448D4', '#10B981', '#EF4444'],
                borderWidth: 0,
                hoverOffset: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 20,
                        usePointStyle: true,
                        font: {
                            size: 12
                        }
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleColor: '#ffffff',
                    bodyColor: '#ffffff',
                    cornerRadius: 8
                }
            }
        }
    });

    // Sales Forecast Chart
    const salesForecastCtx = document.getElementById('sales-forecast-chart').getContext('2d');
    salesForecastChart = new Chart(salesForecastCtx, {
        type: 'line',
        data: {
            labels: [],
            datasets: [{
                label: 'Actual',
                data: [],
                borderColor: '#10B981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                tension: 0.4,
                pointRadius: 4
            }, {
                label: 'Forecast',
                data: [],
                borderColor: '#8B5CF6',
                backgroundColor: 'rgba(139, 92, 246, 0.1)',
                borderDash: [5, 5],
                tension: 0.4,
                pointRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        usePointStyle: true,
                        padding: 20,
                        font: {
                            size: 12
                        }
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    titleColor: '#ffffff',
                    bodyColor: '#ffffff',
                    cornerRadius: 8
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        font: {
                            size: 11
                        }
                    }
                },
                y: {
                    beginAtZero: true,
                    ticks: {
                        font: {
                            size: 11
                        },
                        callback: function(value) {
                            return '₱' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });
}

function loadAnalyticsData() {
    console.log('📈 Loading analytics data...');
    
    // Load real-time data
    fetchRealtimeData();
    
    // Load charts data
    fetchSalesTrends();
    fetchOrderStatus();
    fetchTopProducts();
    fetchCustomerInsights();
    fetchInventoryAlerts();
    fetchPredictiveAnalytics();
    fetchActivityFeed();
}

function fetchRealtimeData() {
    // Mock data for demonstration
    setTimeout(() => {
        updateRealtimeMetrics({
            sales: 2500.00,
            orders: 15,
            active_customers: 8,
            conversion_rate: 3.2,
            sales_change: 12.5,
            orders_change: 8.3,
            conversion_change: 0.7
        });
    }, 1000);
}

function fetchSalesTrends() {
    setTimeout(() => {
        updateSalesTrendChart({
            labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            values: [1200, 1900, 3000, 5000, 2000, 3000, 2500]
        });
    }, 1500);
}

function fetchOrderStatus() {
    setTimeout(() => {
        updateOrderStatusChart({
            pending: 5,
            processing: 8,
            completed: 45,
            cancelled: 2
        });
    }, 2000);
}

function fetchTopProducts() {
    setTimeout(() => {
        updateTopProductsList([
            { name: 'Laptop Stand', total_sold: 25, revenue: 12500, growth: 15.2 },
            { name: 'USB Hub', total_sold: 18, revenue: 1800, growth: 8.7 },
            { name: 'Monitor', total_sold: 12, revenue: 24000, growth: 22.1 },
            { name: 'Keyboard', total_sold: 30, revenue: 9000, growth: 5.3 },
            { name: 'Mouse', total_sold: 22, revenue: 4400, growth: 12.8 }
        ]);
    }, 2500);
}

function fetchCustomerInsights() {
    setTimeout(() => {
        updateCustomerInsights({
            new_customers: 25,
            returning_customers: 45,
            vip_customers: 8,
            avg_ltv: 1250.75
        });
    }, 3000);
}

function fetchInventoryAlerts() {
    setTimeout(() => {
        updateInventoryAlerts({
            alerts: [
                { name: 'USB Cable', stock_quantity: 5, urgency: 'high' },
                { name: 'Power Bank', stock_quantity: 12, urgency: 'medium' }
            ],
            stock_velocity: {
                fast_moving: 15,
                slow_moving: 8,
                dead_stock: 3
            }
        });
    }, 3500);
}

function fetchPredictiveAnalytics() {
    setTimeout(() => {
        updatePredictiveAnalytics({
            forecast: {
                labels: ['Today', 'Tomorrow', 'Day 3', 'Day 4', 'Day 5', 'Day 6', 'Day 7'],
                actual: [2500, 2800, 3200, 2900, 3100],
                predicted: [null, null, null, 3150, 3250, 3400, 3300]
            },
            demand_forecast: [
                { product_name: 'Laptop Stand', predicted_demand: 15 },
                { product_name: 'USB Hub', predicted_demand: 22 },
                { product_name: 'Monitor', predicted_demand: 8 }
            ],
            ai_insights: 'Based on current trends, USB accessories are showing strong demand. Consider increasing inventory for USB hubs and cables.'
        });
    }, 4000);
}

function fetchActivityFeed() {
    setTimeout(() => {
        updateActivityFeed([
            { type: 'order', description: 'New order #1234 received from John Doe', timestamp: new Date(Date.now() - 300000) },
            { type: 'customer', description: 'New customer registration: jane@example.com', timestamp: new Date(Date.now() - 600000) },
            { type: 'product', description: 'Product "USB Hub" stock updated', timestamp: new Date(Date.now() - 900000) },
            { type: 'system', description: 'Daily backup completed successfully', timestamp: new Date(Date.now() - 1200000) }
        ]);
    }, 4500);
}

function updateRealtimeMetrics(data) {
    document.getElementById('realtime-sales').textContent = '₱' + parseFloat(data.sales || 0).toLocaleString('en-US', {minimumFractionDigits: 2});
    document.getElementById('realtime-orders').textContent = data.orders || 0;
    document.getElementById('active-customers').textContent = data.active_customers || 0;
    document.getElementById('conversion-rate').textContent = parseFloat(data.conversion_rate || 0).toFixed(1) + '%';
    
    // Update change indicators with colors
    const salesChange = parseFloat(data.sales_change || 0);
    const ordersChange = parseFloat(data.orders_change || 0);
    const conversionChange = parseFloat(data.conversion_change || 0);
    
    document.getElementById('sales-change').textContent = (salesChange > 0 ? '+' : '') + salesChange.toFixed(1) + '%';
    document.getElementById('orders-change').textContent = (ordersChange > 0 ? '+' : '') + ordersChange.toFixed(1) + '%';
    document.getElementById('conversion-change').textContent = (conversionChange > 0 ? '+' : '') + conversionChange.toFixed(1) + '%';
}

function updateSalesTrendChart(data) {
    salesTrendChart.data.labels = data.labels || [];
    salesTrendChart.data.datasets[0].data = data.values || [];
    salesTrendChart.update('active');
}

function updateOrderStatusChart(data) {
    orderStatusChart.data.datasets[0].data = [
        data.pending || 0,
        data.processing || 0,
        data.completed || 0,
        data.cancelled || 0
    ];
    orderStatusChart.update('active');
}

function updateTopProductsList(products) {
    const container = document.getElementById('top-products-list');
    
    if (products.length === 0) {
        container.innerHTML = `
            <div class="text-center py-4">
                <div class="bg-light text-muted rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 48px; height: 48px;">
                    <i class="mdi mdi-package-variant" style="font-size: 24px;"></i>
                </div>
                <p class="text-muted small">No product data available</p>
            </div>
        `;
        return;
    }
    
    let html = '';
    products.forEach((product, index) => {
        const rankColors = ['text-warning', 'text-secondary', 'text-info', 'text-primary', 'text-dark'];
        const rankColor = rankColors[index] || 'text-muted';
        
        html += `
            <div class="d-flex align-items-center justify-between p-3 mb-3 bg-light rounded">
                <div class="d-flex align-items-center">
                    <div class="bg-white rounded d-flex align-items-center justify-content-center me-3" style="width: 32px; height: 32px;">
                        <span class="small fw-bold ${rankColor}">#${index + 1}</span>
                    </div>
                    <div>
                        <p class="mb-1 fw-semibold">${product.name}</p>
                        <p class="mb-0 text-muted small">${product.total_sold} sold</p>
                    </div>
                </div>
                <div class="text-end">
                    <p class="mb-1 fw-semibold">₱${parseFloat(product.revenue).toLocaleString()}</p>
                    <p class="mb-0 text-success small">+${parseFloat(product.growth || 0).toFixed(1)}%</p>
                </div>
            </div>
        `;
    });
    container.innerHTML = html;
}

function updateCustomerInsights(data) {
    const total = data.new_customers + data.returning_customers + data.vip_customers;
    
    if (total > 0) {
        document.getElementById('new-customers-bar').style.width = (data.new_customers / total * 100) + '%';
        document.getElementById('returning-customers-bar').style.width = (data.returning_customers / total * 100) + '%';
        document.getElementById('vip-customers-bar').style.width = (data.vip_customers / total * 100) + '%';
    }
    
    document.getElementById('new-customers-count').textContent = data.new_customers || 0;
    document.getElementById('returning-customers-count').textContent = data.returning_customers || 0;
    document.getElementById('vip-customers-count').textContent = data.vip_customers || 0;
    document.getElementById('avg-customer-ltv').textContent = '₱' + parseFloat(data.avg_ltv || 0).toLocaleString('en-US', {minimumFractionDigits: 2});
}

function updateInventoryAlerts(data) {
    const container = document.getElementById('inventory-alerts');
    
    if (!data.alerts || data.alerts.length === 0) {
        container.innerHTML = `
            <div class="text-center py-4">
                <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 40px; height: 40px;">
                    <i class="mdi mdi-check"></i>
                </div>
                <p class="text-success small fw-semibold">All stock levels are healthy</p>
            </div>
        `;
    } else {
        let html = '';
        data.alerts.forEach(alert => {
            const urgencyClass = alert.urgency === 'high' ? 'alert-danger' : 'alert-warning';
            
            html += `
                <div class="alert ${urgencyClass} py-2 px-3 mb-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="mb-0 small fw-semibold">${alert.name}</p>
                            <p class="mb-0" style="font-size: 11px;">${alert.stock_quantity} units left</p>
                        </div>
                        <span class="badge badge-${alert.urgency === 'high' ? 'danger' : 'warning'}">${alert.urgency.toUpperCase()}</span>
                    </div>
                </div>
            `;
        });
        container.innerHTML = html;
    }
    
    // Update stock velocity
    document.getElementById('fast-moving-count').textContent = data.stock_velocity?.fast_moving || 0;
    document.getElementById('slow-moving-count').textContent = data.stock_velocity?.slow_moving || 0;
    document.getElementById('dead-stock-count').textContent = data.stock_velocity?.dead_stock || 0;
}

function updatePredictiveAnalytics(data) {
    // Update sales forecast chart
    if (data.forecast) {
        salesForecastChart.data.labels = data.forecast.labels || [];
        salesForecastChart.data.datasets[0].data = data.forecast.actual || [];
        salesForecastChart.data.datasets[1].data = data.forecast.predicted || [];
        salesForecastChart.update('active');
    }
    
    // Update demand forecast
    const demandContainer = document.getElementById('demand-forecast');
    
    if (!data.demand_forecast || data.demand_forecast.length === 0) {
        demandContainer.innerHTML = `
            <div class="text-center py-4">
                <p class="text-muted small">No demand forecast data available</p>
            </div>
        `;
    } else {
        let html = '';
        data.demand_forecast.forEach(item => {
            html += `
                <div class="d-flex align-items-center justify-between p-3 mb-2 bg-light rounded">
                    <span class="small fw-semibold">${item.product_name}</span>
                    <div class="text-end">
                        <span class="fw-bold">${item.predicted_demand}</span>
                        <span class="text-muted small d-block">units needed</span>
                    </div>
                </div>
            `;
        });
        demandContainer.innerHTML = html;
    }
    
    // Update AI insights
    document.getElementById('insight-text').textContent = data.ai_insights || 'Continue monitoring trends for optimal business decisions.';
}

function updateActivityFeed(activities) {
    const container = document.getElementById('activity-feed');
    
    if (!activities || activities.length === 0) {
        container.innerHTML = `
            <div class="text-center py-5">
                <div class="bg-light text-muted rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 48px; height: 48px;">
                    <i class="mdi mdi-clock-outline" style="font-size: 24px;"></i>
                </div>
                <p class="text-muted small">No recent activity</p>
            </div>
        `;
        return;
    }
    
    let html = '';
    activities.forEach(activity => {
        const iconConfig = getActivityIconConfig(activity.type);
        const timeAgo = getTimeAgo(activity.timestamp);
        
        html += `
            <div class="d-flex align-items-start p-3 mb-3 bg-light rounded">
                <div class="bg-${iconConfig.color} text-white rounded p-2 me-3" style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                    <i class="${iconConfig.icon}"></i>
                </div>
                <div class="flex-grow-1">
                    <p class="mb-1 fw-semibold small">${activity.description}</p>
                    <p class="mb-0 text-muted" style="font-size: 11px;">${timeAgo}</p>
                </div>
            </div>
        `;
    });
    container.innerHTML = html;
}

function getActivityIconConfig(type) {
    const configs = {
        'order': { icon: 'mdi mdi-cart', color: 'primary' },
        'customer': { icon: 'mdi mdi-account', color: 'success' },
        'product': { icon: 'mdi mdi-package-variant', color: 'info' },
        'system': { icon: 'mdi mdi-cog', color: 'secondary' }
    };
    return configs[type] || configs['system'];
}

function getTimeAgo(timestamp) {
    const now = new Date();
    const time = new Date(timestamp);
    const diff = Math.floor((now - time) / 1000);
    
    if (diff < 60) return diff + 's ago';
    if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
    if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
    return Math.floor(diff / 86400) + 'd ago';
}

function startAutoRefresh() {
    refreshInterval = setInterval(() => {
        if (autoRefreshEnabled) {
            countdown--;
            document.getElementById('refresh-countdown').textContent = countdown + 's';
            
            if (countdown <= 0) {
                loadAnalyticsData();
                countdown = 30;
            }
        }
    }, 1000);
}

function toggleAutoRefresh() {
    autoRefreshEnabled = !autoRefreshEnabled;
    const button = document.getElementById('toggle-refresh');
    const text = document.getElementById('refresh-text');
    const icon = button.querySelector('i');
    
    if (autoRefreshEnabled) {
        text.textContent = 'Pause';
        icon.className = 'mdi mdi-pause';
        countdown = 30;
    } else {
        text.textContent = 'Resume';
        icon.className = 'mdi mdi-play';
        document.getElementById('refresh-countdown').textContent = 'Paused';
    }
}

function refreshNow() {
    loadAnalyticsData();
    countdown = 30;
    document.getElementById('refresh-countdown').textContent = countdown + 's';
    showToast('Analytics data refreshed!', 'success');
}

console.log('✅ Skydash Analytics Dashboard scripts loaded successfully');
</script>
<?= $this->endSection() ?>