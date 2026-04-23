<?= $this->extend('layouts/admin/skydash_admin_layout') ?>

<?= $this->section('page_title') ?>Profit Reports<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
<li class="breadcrumb-item active">Profit Reports</li>
<?= $this->endSection() ?>

<?= $this->section('page_styles') ?>
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<style>
.profit-card {
    border-left: 4px solid;
    transition: all 0.3s ease;
    height: 100%;
}
.profit-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 16px rgba(0,0,0,0.1);
}
.profit-positive { border-left-color: #10B981; }
.profit-negative { border-left-color: #EF4444; }
.profit-neutral { border-left-color: #3B82F6; }
.metric-value {
    font-size: 2rem;
    font-weight: 700;
    line-height: 1.2;
}
.metric-label {
    font-size: 0.875rem;
    color: #6B7280;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.metric-change {
    font-size: 0.75rem;
    margin-top: 0.5rem;
}
.chart-container {
    position: relative;
    height: 300px;
}
.filter-chip {
    display: inline-block;
    padding: 0.5rem 1rem;
    margin: 0.25rem;
    border-radius: 20px;
    border: 2px solid #E5E7EB;
    background: white;
    cursor: pointer;
    transition: all 0.2s;
}
.filter-chip:hover {
    border-color: #3B82F6;
    background: #EFF6FF;
}
.filter-chip.active {
    border-color: #3B82F6;
    background: #3B82F6;
    color: white;
}
.table-profit {
    font-size: 0.875rem;
}
.table-profit th {
    background-color: #F9FAFB;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.75rem;
    padding: 12px;
    border-top: 2px solid #E5E7EB;
}
.table-profit td {
    padding: 12px;
    vertical-align: middle;
}
.badge-profit-high { 
    background: linear-gradient(135deg, #10B981 0%, #059669 100%);
    color: white;
    font-weight: 600;
}
.badge-profit-medium { 
    background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
    color: white;
    font-weight: 600;
}
.badge-profit-low { 
    background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%);
    color: white;
    font-weight: 600;
}
.stats-icon {
    font-size: 2.5rem;
    opacity: 0.2;
}
/* Variation breakdown styles */
.variation-row {
    background-color: #F8FAFC;
    font-size: 0.85rem;
}
.variation-row td {
    padding: 8px 12px;
    border-top: 1px dashed #E5E7EB;
}
.variation-row:last-child td {
    border-bottom: 2px solid #E5E7EB;
}
.variation-indent {
    padding-left: 35px !important;
}
.variation-label {
    color: #6B7280;
    font-style: italic;
}
.expand-btn {
    cursor: pointer;
    transition: transform 0.2s;
    display: inline-block;
    width: 20px;
    text-align: center;
}
.expand-btn.expanded {
    transform: rotate(90deg);
}
.product-row {
    cursor: pointer;
}
.product-row:hover {
    background-color: #F3F4F6;
}
.product-row.has-variations {
    border-left: 3px solid #3B82F6;
}
.no-variations-indicator {
    color: #9CA3AF;
    font-size: 0.75rem;
}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<!-- Page Header -->
<div class="row">
    <div class="col-12 mb-3">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h3 class="mb-1">
                    <i class="mdi mdi-chart-box-outline text-primary"></i>
                    Profit Analysis Dashboard
                </h3>
                <p class="text-muted mb-0">Real-time cost, revenue, and profit tracking</p>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-outline-secondary" onclick="refreshData()">
                    <i class="mdi mdi-refresh"></i> Refresh
                </button>
                <button class="btn btn-info" onclick="exportBillingReport()" title="MNM Garments-style billing format">
                    <i class="mdi mdi-file-document-outline"></i> Export Billing PDF
                </button>
                <button class="btn btn-success" onclick="exportReport()">
                    <i class="mdi mdi-file-pdf-box"></i> Export Profit Analysis
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Quick Date Range Filters -->
<div class="row mb-3">
    <div class="col-12">
        <div class="card">
            <div class="card-body py-3">
                <div class="d-flex flex-wrap align-items-center">
                    <span class="me-3 fw-bold text-muted">Quick Filters:</span>
                    <div class="filter-chip" data-range="today" onclick="selectDateRange('today', this)">
                        <i class="mdi mdi-calendar-today"></i> This Day
                    </div>
                    <div class="filter-chip active" data-range="week" onclick="selectDateRange('week', this)">
                        <i class="mdi mdi-calendar-week"></i> This Week
                    </div>
                    <div class="filter-chip" data-range="month" onclick="selectDateRange('month', this)">
                        <i class="mdi mdi-calendar-month"></i> This Month
                    </div>
                    <div class="filter-chip" data-range="quarter" onclick="selectDateRange('quarter', this)">
                        <i class="mdi mdi-calendar-range"></i> This Quarter
                    </div>
                    <div class="filter-chip" data-range="year" onclick="selectDateRange('year', this)">
                        <i class="mdi mdi-calendar"></i> This Year
                    </div>
                    <div class="filter-chip" data-range="custom" onclick="showCustomDatePicker()">
                        <i class="mdi mdi-calendar-edit"></i> Custom Range
                    </div>
                </div>
                
                <!-- Custom Date Range (Hidden by default) -->
                <div id="custom-date-range" class="mt-3" style="display: none;">
                    <div class="row">
                        <div class="col-md-4">
                            <label class="form-label">Start Date</label>
                            <input type="date" id="start-date" class="form-control" value="<?= date('Y-m-01') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">End Date</label>
                            <input type="date" id="end-date" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <button class="btn btn-primary w-100" onclick="applyCustomDateRange()">
                                <i class="mdi mdi-check"></i> Apply Range
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Summary Cards -->
<div class="row">
    <div class="col-md-4 grid-margin stretch-card">
        <div class="card profit-card profit-neutral">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="metric-label mb-2">Total Selling Price</p>
                        <h2 class="metric-value text-primary mb-0" id="total-revenue">₱0.00</h2>
                        <p class="metric-change text-muted mb-0">
                            <span id="completed-orders">0</span> completed orders
                        </p>
                    </div>
                    <div>
                        <i class="mdi mdi-cash-multiple stats-icon text-primary"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 grid-margin stretch-card">
        <div class="card profit-card profit-negative">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="metric-label mb-2">Total Cost Price</p>
                        <h2 class="metric-value text-danger mb-0" id="total-cost">₱0.00</h2>
                        <p class="metric-change text-muted mb-0">
                            Inventory investment
                        </p>
                    </div>
                    <div>
                        <i class="mdi mdi-cash-minus stats-icon text-danger"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 grid-margin stretch-card">
        <div class="card profit-card profit-positive">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <p class="metric-label mb-2">Total Profit</p>
                        <h2 class="metric-value text-success mb-0" id="total-profit">₱0.00</h2>
                        <p class="metric-change">
                            <span class="badge badge-profit-high" id="profit-margin">0%</span>
                            margin
                        </p>
                    </div>
                    <div>
                        <i class="mdi mdi-trending-up stats-icon text-success"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row">
    <!-- Profit Breakdown Pie Chart -->
    <div class="col-md-6 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-3">
                    <i class="mdi mdi-chart-pie text-primary"></i>
                    Revenue vs Cost Breakdown
                </h5>
                <div class="chart-container">
                    <canvas id="profitBreakdownChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Profit Margin Distribution -->
    <div class="col-md-6 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-3">
                    <i class="mdi mdi-chart-donut text-success"></i>
                    Profit Margin Distribution
                </h5>
                <div class="chart-container">
                    <canvas id="profitMarginChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Top Products Bar Chart -->
<div class="row">
    <div class="col-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-3">
                    <i class="mdi mdi-chart-bar text-info"></i>
                    Top 10 Products by Profit
                </h5>
                <div style="height: 400px;">
                    <canvas id="topProductsChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Product Profit Table -->
<div class="row">
    <div class="col-12 grid-margin">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="card-title mb-0">
                        <i class="mdi mdi-table-large text-warning"></i>
                        Product Profit Details
                    </h5>
                    <div class="input-group" style="max-width: 300px;">
                        <span class="input-group-text bg-white">
                            <i class="mdi mdi-magnify"></i>
                        </span>
                        <input type="text" id="product-search" class="form-control" placeholder="Search products...">
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-hover table-profit">
                        <thead>
                            <tr>
                                <th style="width: 22%;">Product / Variation</th>
                                <th>Category</th>
                                <th class="text-center">Sold</th>
                                <th class="text-center">Stock</th>
                                <th class="text-end">Unit Price</th>
                                <th class="text-end">Cost/Unit</th>
                                <th class="text-end">Total Sales</th>
                                <th class="text-end">Total Cost</th>
                                <th class="text-end">Profit</th>
                                <th class="text-center">Margin %</th>
                            </tr>
                        </thead>
                        <tbody id="products-tbody">
                            <tr>
                                <td colspan="10" class="text-center py-5">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="visually-hidden">Loading...</span>
                                    </div>
                                    <p class="mt-2 text-muted">Loading product data...</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Global variables
let currentRange = 'week';
let profitBreakdownChart, profitMarginChart, topProductsChart;
let allProducts = [];

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    loadReportData();
    initializeCharts();
    setupProductSearch();
});

// Select date range filter
function selectDateRange(range, element) {
    currentRange = range;
    
    // Update active state
    document.querySelectorAll('.filter-chip').forEach(chip => {
        chip.classList.remove('active');
    });
    element.classList.add('active');
    
    // Hide custom date picker
    document.getElementById('custom-date-range').style.display = 'none';
    
    // Load data
    loadReportData();
}

// Show custom date picker
function showCustomDatePicker() {
    currentRange = 'custom';
    
    // Update active state
    document.querySelectorAll('.filter-chip').forEach(chip => {
        chip.classList.remove('active');
    });
    document.querySelector('[data-range="custom"]').classList.add('active');
    
    // Show custom date range
    document.getElementById('custom-date-range').style.display = 'block';
}

// Apply custom date range
function applyCustomDateRange() {
    loadReportData();
}

// Load report data
function loadReportData() {
    const startDate = document.getElementById('start-date').value;
    const endDate = document.getElementById('end-date').value;
    
    const params = new URLSearchParams({
        range: currentRange,
        start_date: startDate,
        end_date: endDate
    });
    
    console.log('📊 Loading profit data:', params.toString());
    
    // Load financial summary
    fetch(`<?= base_url('admin/reports/financial-summary') ?>?${params}`)
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                updateFinancialSummary(result.data.financial);
                updateCharts(result.data.financial);
            } else {
                console.error('Failed to load data:', result);
                showToast('Failed to load financial data', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('Network error while loading data', 'error');
        });
    
    // Load product profit data
    loadProductProfitData(params);
}

// Load product profit data
function loadProductProfitData(params) {
    fetch(`<?= base_url('admin/reports/product-profit-analysis') ?>?${params}`)
        .then(response => response.json())
        .then(result => {
            console.log('🔍 RAW API Response:', JSON.stringify(result, null, 2));
            if (result.success) {
                allProducts = result.data.products;
                console.log('🔍 Products array:', allProducts);
                console.log('🔍 First product details:', allProducts[0] ? JSON.stringify(allProducts[0], null, 2) : 'No products');
                
                // Debug: Log units_sold for each product
                allProducts.forEach((p, i) => {
                    console.log(`📦 Product ${i}: ${p.name}, units_sold=${p.units_sold}, total_revenue=${p.total_revenue}, variations=${p.variation_breakdown?.length || 0}`);
                    if (p.variation_breakdown && p.variation_breakdown.length > 0) {
                        p.variation_breakdown.forEach((v, j) => {
                            console.log(`   └─ Variation ${j}: ${v.name}, qty=${v.quantity}, sales=${v.total_sales}`);
                        });
                    }
                });
                
                updateProductTable(allProducts);
                updateTopProductsChart(allProducts);
                updateProfitMarginChart(allProducts);
                console.log('✅ Product data loaded:', allProducts.length, 'products');
            } else {
                console.error('Failed to load product data:', result);
                showToast('Failed to load product profit data', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('Failed to load product data', 'error');
        });
}

// Update financial summary cards
function updateFinancialSummary(financial) {
    document.getElementById('total-revenue').textContent = formatCurrency(financial.revenue);
    document.getElementById('total-cost').textContent = formatCurrency(financial.cost);
    document.getElementById('total-profit').textContent = formatCurrency(financial.profit);
    document.getElementById('profit-margin').textContent = financial.profit_margin.toFixed(2) + '%';
    document.getElementById('completed-orders').textContent = financial.completed_orders;
    
    // Update badge color based on margin
    const marginBadge = document.getElementById('profit-margin');
    marginBadge.className = 'badge';
    if (financial.profit_margin >= 30) {
        marginBadge.classList.add('badge-profit-high');
    } else if (financial.profit_margin >= 15) {
        marginBadge.classList.add('badge-profit-medium');
    } else {
        marginBadge.classList.add('badge-profit-low');
    }
    
    console.log('✅ Financial summary updated:', financial);
}

// Initialize charts
function initializeCharts() {
    // Profit Breakdown Pie Chart
    const pieCtx = document.getElementById('profitBreakdownChart').getContext('2d');
    profitBreakdownChart = new Chart(pieCtx, {
        type: 'pie',
        data: {
            labels: ['Total Revenue', 'Total Cost'],
            datasets: [{
                data: [0, 0],
                backgroundColor: ['#3B82F6', '#EF4444'],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.label + ': ₱' + formatNumber(context.parsed);
                        }
                    }
                }
            }
        }
    });
    
    // Profit Margin Distribution Doughnut Chart
    const doughnutCtx = document.getElementById('profitMarginChart').getContext('2d');
    profitMarginChart = new Chart(doughnutCtx, {
        type: 'doughnut',
        data: {
            labels: ['High Margin (>30%)', 'Medium Margin (15-30%)', 'Low Margin (<15%)'],
            datasets: [{
                data: [0, 0, 0],
                backgroundColor: ['#10B981', '#F59E0B', '#EF4444'],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
    
    // Top Products Bar Chart
    const barCtx = document.getElementById('topProductsChart').getContext('2d');
    topProductsChart = new Chart(barCtx, {
        type: 'bar',
        data: {
            labels: [],
            datasets: [
                {
                    label: 'Revenue',
                    data: [],
                    backgroundColor: '#3B82F6',
                    borderRadius: 5
                },
                {
                    label: 'Cost',
                    data: [],
                    backgroundColor: '#EF4444',
                    borderRadius: 5
                },
                {
                    label: 'Profit',
                    data: [],
                    backgroundColor: '#10B981',
                    borderRadius: 5
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '₱' + formatNumber(value);
                        }
                    }
                }
            },
            plugins: {
                legend: {
                    position: 'top'
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': ₱' + formatNumber(context.parsed.y);
                        }
                    }
                }
            }
        }
    });
}

// Update charts with data
function updateCharts(financial) {
    // Update pie chart
    profitBreakdownChart.data.datasets[0].data = [financial.revenue, financial.cost];
    profitBreakdownChart.update();
}

// Update profit margin distribution chart
function updateProfitMarginChart(products) {
    const highMargin = products.filter(p => parseFloat(p.profit_margin) >= 30).length;
    const mediumMargin = products.filter(p => parseFloat(p.profit_margin) >= 15 && parseFloat(p.profit_margin) < 30).length;
    const lowMargin = products.filter(p => parseFloat(p.profit_margin) < 15).length;
    
    profitMarginChart.data.datasets[0].data = [highMargin, mediumMargin, lowMargin];
    profitMarginChart.update();
}

// Update top products chart
function updateTopProductsChart(products) {
    // Get top 10 products by profit
    const topProducts = [...products]
        .sort((a, b) => parseFloat(b.total_profit) - parseFloat(a.total_profit))
        .slice(0, 10);
    
    topProductsChart.data.labels = topProducts.map(p => p.name);
    topProductsChart.data.datasets[0].data = topProducts.map(p => parseFloat(p.total_revenue));
    topProductsChart.data.datasets[1].data = topProducts.map(p => parseFloat(p.total_cost));
    topProductsChart.data.datasets[2].data = topProducts.map(p => parseFloat(p.total_profit));
    topProductsChart.update();
}

// Update product profit table with variation breakdown
// OPTIMIZED: For products with variations, shows aggregated stock total and indicates varying prices
function updateProductTable(products) {
    const tbody = document.getElementById('products-tbody');
    tbody.innerHTML = '';
    
    if (!products || products.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="10" class="text-center py-5">
                    <i class="mdi mdi-inbox mdi-48px text-muted mb-3 d-block"></i>
                    <p class="text-muted">No product data available for selected period</p>
                </td>
            </tr>
        `;
        return;
    }
    
    products.forEach((product, index) => {
        const hasVariations = product.has_variations && product.variation_breakdown && product.variation_breakdown.length > 0;
        const profitMargin = product.total_revenue > 0 
            ? ((product.total_profit / product.total_revenue) * 100).toFixed(1) 
            : '0.0';
        const marginBadge = parseFloat(profitMargin) >= 30 ? 'badge-profit-high' : 
                           parseFloat(profitMargin) >= 15 ? 'badge-profit-medium' : 
                           'badge-profit-low';
        
        // Main product row
        const row = document.createElement('tr');
        row.className = `product-row ${hasVariations ? 'has-variations' : ''}`;
        row.setAttribute('data-product-id', product.id);
        
        if (hasVariations) {
            row.onclick = function() { toggleVariations(product.id); };
        }
        
        // Safely parse numeric values with fallback to 0
        const unitsSold = parseInt(product.units_sold) || 0;
        const totalRevenue = parseFloat(product.total_revenue) || 0;
        const totalCost = parseFloat(product.total_cost) || 0;
        const totalProfit = parseFloat(product.total_profit) || 0;
        
        // OPTIMIZED: For products with variations, calculate aggregated values
        let displayStock, displayPrice, displayCost, stockBadge;
        
        if (hasVariations && product.variation_breakdown.length > 0) {
            // Calculate total stock from all variations
            const totalVariationStock = product.variation_breakdown.reduce((sum, v) => sum + (parseInt(v.stock) || 0), 0);
            displayStock = totalVariationStock;
            
            // Get price range from variations
            const prices = product.variation_breakdown
                .map(v => parseFloat(v.unit_price) || 0)
                .filter(p => p > 0);
            const minPrice = prices.length > 0 ? Math.min(...prices) : 0;
            const maxPrice = prices.length > 0 ? Math.max(...prices) : 0;
            
            // Get cost range from variations
            const costs = product.variation_breakdown
                .map(v => parseFloat(v.cost_price) || 0)
                .filter(c => c > 0);
            const minCost = costs.length > 0 ? Math.min(...costs) : 0;
            const maxCost = costs.length > 0 ? Math.max(...costs) : 0;
            
            // Display "Varies" or range if prices differ
            if (minPrice === maxPrice && minPrice > 0) {
                displayPrice = `₱${minPrice.toFixed(2)}`;
            } else if (prices.length > 0) {
                displayPrice = `<span class="text-muted" style="font-size: 0.8em;">₱${minPrice.toFixed(0)} - ₱${maxPrice.toFixed(0)}</span>`;
            } else {
                displayPrice = `₱${(parseFloat(product.selling_price) || 0).toFixed(2)}`;
            }
            
            if (minCost === maxCost && minCost > 0) {
                displayCost = `₱${minCost.toFixed(2)}`;
            } else if (costs.length > 0) {
                displayCost = `<span class="text-muted" style="font-size: 0.8em;">₱${minCost.toFixed(0)} - ₱${maxCost.toFixed(0)}</span>`;
            } else {
                displayCost = `₱${(parseFloat(product.cost_price) || 0).toFixed(2)}`;
            }
            
            // Stock badge for total variation stock
            stockBadge = totalVariationStock === 0 ? 'bg-danger' : 
                        totalVariationStock <= 10 ? 'bg-warning text-dark' : 'bg-info';
        } else {
            // No variations - use base product values
            displayStock = parseInt(product.stock) || 0;
            displayPrice = `₱${(parseFloat(product.selling_price) || 0).toFixed(2)}`;
            displayCost = `₱${(parseFloat(product.cost_price) || 0).toFixed(2)}`;
            
            stockBadge = displayStock === 0 ? 'bg-danger' : 
                        displayStock <= 10 ? 'bg-warning text-dark' : 'bg-info';
        }
        
        row.innerHTML = `
            <td class="fw-semibold">
                ${hasVariations ? `<span class="expand-btn" id="expand-${product.id}"><i class="mdi mdi-chevron-right"></i></span>` : '<span class="expand-btn"></span>'}
                ${product.name}
                ${hasVariations ? `<span class="badge bg-primary ms-2" style="font-size: 0.65rem;">${product.variation_breakdown.length} variations</span>` : '<span class="no-variations-indicator ms-2"></span>'}
            </td>
            <td><span class="badge bg-light text-dark">${product.category || 'Uncategorized'}</span></td>
            <td class="text-center fw-bold">${unitsSold}</td>
            <td class="text-center"><span class="badge ${stockBadge}">${displayStock}</span></td>
            <td class="text-end text-primary fw-bold">${displayPrice}</td>
            <td class="text-end text-danger">${displayCost}</td>
            <td class="text-end text-primary fw-bold">₱${formatNumber(totalRevenue)}</td>
            <td class="text-end text-danger">₱${formatNumber(totalCost)}</td>
            <td class="text-end text-success fw-bold">₱${formatNumber(totalProfit)}</td>
            <td class="text-center">
                <span class="badge ${marginBadge}">${profitMargin}%</span>
            </td>
        `;
        tbody.appendChild(row);
        
        // Variation breakdown rows (hidden by default)
        if (hasVariations) {
            product.variation_breakdown.forEach((variation, varIndex) => {
                // Safely parse variation values with fallback to 0
                const varQuantity = parseInt(variation.quantity) || 0;
                const varStock = parseInt(variation.stock) || 0;
                const varUnitPrice = parseFloat(variation.unit_price) || 0;
                const varCostPrice = parseFloat(variation.cost_price) || 0;
                const varTotalSales = parseFloat(variation.total_sales) || 0;
                const varTotalCost = parseFloat(variation.total_cost) || 0;
                const varProfit = parseFloat(variation.profit) || 0;
                
                const varProfitMargin = varTotalSales > 0 
                    ? ((varProfit / varTotalSales) * 100).toFixed(1) 
                    : '0.0';
                const varMarginBadge = parseFloat(varProfitMargin) >= 30 ? 'badge-profit-high' : 
                                       parseFloat(varProfitMargin) >= 15 ? 'badge-profit-medium' : 
                                       'badge-profit-low';
                
                // Stock badge for variation
                const varStockBadge = varStock === 0 ? 'bg-danger' : 
                                     varStock <= 10 ? 'bg-warning text-dark' : 'bg-secondary';
                
                const varRow = document.createElement('tr');
                varRow.className = `variation-row variation-${product.id}`;
                varRow.style.display = 'none';
                varRow.innerHTML = `
                    <td class="variation-indent">
                        <span class="variation-label"><i class="mdi mdi-subdirectory-arrow-right text-muted me-1"></i>${variation.name}</span>
                    </td>
                    <td></td>
                    <td class="text-center">${varQuantity}</td>
                    <td class="text-center"><span class="badge ${varStockBadge}" style="font-size: 0.7rem;">${varStock}</span></td>
                    <td class="text-end">₱${varUnitPrice.toFixed(2)}</td>
                    <td class="text-end">₱${varCostPrice.toFixed(2)}</td>
                    <td class="text-end">₱${formatNumber(varTotalSales)}</td>
                    <td class="text-end">₱${formatNumber(varTotalCost)}</td>
                    <td class="text-end text-success">₱${formatNumber(varProfit)}</td>
                    <td class="text-center">
                        <span class="badge ${varMarginBadge}" style="font-size: 0.7rem;">${varProfitMargin}%</span>
                    </td>
                `;
                tbody.appendChild(varRow);
            });
        }
    });
    
    console.log(`✅ Product table updated with ${products.length} products`);
}

// Toggle variation rows visibility
function toggleVariations(productId) {
    const variationRows = document.querySelectorAll(`.variation-${productId}`);
    const expandBtn = document.getElementById(`expand-${productId}`);
    
    variationRows.forEach(row => {
        if (row.style.display === 'none') {
            row.style.display = 'table-row';
        } else {
            row.style.display = 'none';
        }
    });
    
    if (expandBtn) {
        expandBtn.classList.toggle('expanded');
    }
}

// Setup product search
function setupProductSearch() {
    const searchInput = document.getElementById('product-search');
    searchInput.addEventListener('input', function(e) {
        const searchTerm = e.target.value.toLowerCase();
        const filteredProducts = allProducts.filter(product => 
            product.name.toLowerCase().includes(searchTerm) ||
            (product.category && product.category.toLowerCase().includes(searchTerm))
        );
        updateProductTable(filteredProducts);
    });
}

// Export report to PDF
function exportReport() {
    const range = currentRange;
    const startDate = document.getElementById('start-date').value;
    const endDate = document.getElementById('end-date').value;
    
    // Build URL with current filter parameters
    const params = new URLSearchParams({
        range: range,
        start_date: startDate,
        end_date: endDate
    });
    
    showToast('Generating profit analysis PDF...', 'info');
    
    // Open PDF in new window
    window.open(`<?= base_url('admin/reports/export-profit-analysis') ?>?${params}`, '_blank');
}

// Export billing report (MNM Garments-style format)
function exportBillingReport() {
    const range = currentRange;
    const startDate = document.getElementById('start-date').value;
    const endDate = document.getElementById('end-date').value;
    
    // Build URL with current filter parameters
    const params = new URLSearchParams({
        range: range,
        start_date: startDate,
        end_date: endDate
    });
    
    showToast('Generating billing report PDF...', 'info');
    
    // Open PDF in new window
    window.open(`<?= base_url('admin/reports/export-product-sales-billing') ?>?${params}`, '_blank');
}

// Refresh data
function refreshData() {
    showToast('Refreshing data...', 'info');
    loadReportData();
}

// Helper: Format currency
function formatCurrency(value) {
    return '₱' + parseFloat(value || 0).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

// Helper: Format number
function formatNumber(value) {
    return parseFloat(value || 0).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

// Helper: Show toast notification
function showToast(message, type = 'info') {
    const toastContainer = document.getElementById('toast-container') || createToastContainer();
    
    const iconMap = {
        success: 'mdi-check-circle',
        error: 'mdi-alert-circle',
        warning: 'mdi-alert',
        info: 'mdi-information'
    };
    
    const colorMap = {
        success: 'bg-success',
        error: 'bg-danger',
        warning: 'bg-warning',
        info: 'bg-info'
    };
    
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white ${colorMap[type]} border-0 mb-2`;
    toast.setAttribute('role', 'alert');
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">
                <i class="mdi ${iconMap[type]} me-2"></i>
                ${message}
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;
    
    toastContainer.appendChild(toast);
    
    const bsToast = new bootstrap.Toast(toast, { delay: 3000 });
    bsToast.show();
    
    toast.addEventListener('hidden.bs.toast', () => toast.remove());
}

function createToastContainer() {
    const container = document.createElement('div');
    container.id = 'toast-container';
    container.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 1050;';
    document.body.appendChild(container);
    return container;
}

console.log('✅ Profit Reports system loaded');
</script>
<?= $this->endSection() ?>
