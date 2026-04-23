<?= $this->extend('layouts/admin/skydash_admin_layout') ?>

<?= $this->section('page_title') ?>Product Profit Analysis<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
<li class="breadcrumb-item"><a href="<?= base_url('admin/reports') ?>">Reports</a></li>
<li class="breadcrumb-item active">Product Profit Analysis</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row">
    <div class="col-md-12 grid-margin">
        <!-- Page Header -->
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <div class="bg-success text-white rounded p-3 me-3">
                            <i class="mdi mdi-chart-line text-white" style="font-size: 24px;"></i>
                        </div>
                        <div>
                            <h4 class="card-title mb-0">Product Profit Analysis</h4>
                            <p class="text-muted mt-1">
                                <i class="mdi mdi-circle text-success me-1" style="font-size: 8px;"></i>
                                Formula: Profit = Selling Price - Cost Price
                            </p>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="refreshProfitAnalysis()">
                            <i class="mdi mdi-refresh"></i> Refresh
                        </button>
                        <button type="button" class="btn btn-primary btn-sm" onclick="exportProfitReport()">
                            <i class="mdi mdi-download"></i> Export PDF
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Date Range Filter -->
<div class="row">
    <div class="col-md-12 grid-margin">
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="form-label">Date Range</label>
                            <select id="date-range" class="form-control" onchange="updateProfitAnalysis()">
                                <option value="week">This Week</option>
                                <option value="month" selected>This Month</option>
                                <option value="quarter">This Quarter</option>
                                <option value="year">This Year</option>
                                <option value="custom">Custom Range</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3 custom-range-fields d-none">
                        <div class="form-group">
                            <label class="form-label">Start Date</label>
                            <input type="date" id="start-date" class="form-control" onchange="updateProfitAnalysis()">
                        </div>
                    </div>
                    <div class="col-md-3 custom-range-fields d-none">
                        <div class="form-group">
                            <label class="form-label">End Date</label>
                            <input type="date" id="end-date" class="form-control" onchange="updateProfitAnalysis()">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group d-flex align-items-end">
                            <button type="button" class="btn btn-success w-100" onclick="updateProfitAnalysis()">
                                <i class="mdi mdi-chart-line"></i> Update Analysis
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Summary Cards -->
<div class="row" id="summary-cards">
    <div class="col-md-12">
        <div class="d-flex justify-content-center align-items-center" style="height: 200px;">
            <div class="spinner-border text-primary" role="status">
                <span class="sr-only">Loading...</span>
            </div>
        </div>
    </div>
</div>

<!-- Top Performers -->
<div class="row">
    <div class="col-md-6 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">Top Products by Profit</h4>
                <div id="top-profit-products">
                    <div class="d-flex justify-content-center align-items-center" style="height: 300px;">
                        <div class="spinner-border text-primary" role="status"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">Top Products by Sales Volume</h4>
                <div id="top-selling-products">
                    <div class="d-flex justify-content-center align-items-center" style="height: 300px;">
                        <div class="spinner-border text-primary" role="status"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Low Margin Products Alert -->
<div class="row" id="low-margin-alert" style="display: none;">
    <div class="col-md-12 grid-margin">
        <div class="card border-warning">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <i class="mdi mdi-alert text-warning me-3" style="font-size: 24px;"></i>
                    <div>
                        <h5 class="card-title text-warning mb-1">Low Profit Margin Products</h5>
                        <p class="mb-0">Products with profit margin below 20% that may need attention</p>
                    </div>
                </div>
                <div id="low-margin-products" class="mt-3"></div>
            </div>
        </div>
    </div>
</div>

<!-- Detailed Product Table -->
<div class="row">
    <div class="col-md-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="card-title">Detailed Product Profit Analysis</h4>
                    <div class="input-group" style="width: 300px;">
                        <input type="text" id="search-products" class="form-control" placeholder="Search products...">
                        <div class="input-group-append">
                            <span class="input-group-text"><i class="mdi mdi-magnify"></i></span>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover" id="profit-analysis-table">
                        <thead>
                            <tr>
                                <th>Product Name</th>
                                <th>Category</th>
                                <th>Selling Price</th>
                                <th>Cost Price</th>
                                <th>Profit per Unit</th>
                                <th>Profit Margin %</th>
                                <th>Units Sold</th>
                                <th>Total Revenue</th>
                                <th>Total Profit</th>
                                <th>Performance</th>
                            </tr>
                        </thead>
                        <tbody id="products-table-body">
                            <tr>
                                <td colspan="10" class="text-center">
                                    <div class="spinner-border text-primary" role="status"></div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script>
let currentProfitData = null;

// Initialize the page
document.addEventListener('DOMContentLoaded', function() {
    console.log('🔢 [PROFIT-ANALYSIS] Initializing Product Profit Analysis page');
    updateProfitAnalysis();
    
    // Setup search functionality
    document.getElementById('search-products').addEventListener('input', filterProducts);
    
    // Setup date range change handler
    document.getElementById('date-range').addEventListener('change', function() {
        const customFields = document.querySelectorAll('.custom-range-fields');
        if (this.value === 'custom') {
            customFields.forEach(field => field.classList.remove('d-none'));
        } else {
            customFields.forEach(field => field.classList.add('d-none'));
        }
    });
});

async function updateProfitAnalysis() {
    try {
        console.log('📊 [PROFIT-ANALYSIS] Updating profit analysis...');
        
        // Show loading states
        showLoadingStates();
        
        // Build query parameters
        const range = document.getElementById('date-range').value;
        const startDate = document.getElementById('start-date').value;
        const endDate = document.getElementById('end-date').value;
        
        const params = new URLSearchParams({ range });
        if (range === 'custom' && startDate && endDate) {
            params.append('start_date', startDate);
            params.append('end_date', endDate);
        }
        
        // Fetch profit analysis data
        const response = await fetch(`<?= base_url('admin/reports/profit-analysis-data') ?>?${params}`, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        });
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const data = await response.json();
        
        if (!data.success) {
            throw new Error(data.error || 'Failed to load profit analysis');
        }
        
        currentProfitData = data.data;
        console.log('📊 [PROFIT-ANALYSIS] Data loaded successfully');
        
        // Update all sections
        updateSummaryCards(data.data.summary);
        updateTopPerformers(data.data.top_performers);
        updateProductsTable(data.data.products);
        updateLowMarginAlert(data.data.top_performers.low_margin);
        
    } catch (error) {
        console.error('🚨 [PROFIT-ANALYSIS] Error updating profit analysis:', error);
        showError('Failed to load profit analysis: ' + error.message);
    }
}

function showLoadingStates() {
    // Summary cards loading
    document.getElementById('summary-cards').innerHTML = `
        <div class="col-md-12">
            <div class="d-flex justify-content-center align-items-center" style="height: 200px;">
                <div class="spinner-border text-primary" role="status">
                    <span class="sr-only">Loading...</span>
                </div>
            </div>
        </div>
    `;
    
    // Top performers loading
    document.getElementById('top-profit-products').innerHTML = `
        <div class="d-flex justify-content-center align-items-center" style="height: 300px;">
            <div class="spinner-border text-primary" role="status"></div>
        </div>
    `;
    
    document.getElementById('top-selling-products').innerHTML = `
        <div class="d-flex justify-content-center align-items-center" style="height: 300px;">
            <div class="spinner-border text-primary" role="status"></div>
        </div>
    `;
    
    // Table loading
    document.getElementById('products-table-body').innerHTML = `
        <tr>
            <td colspan="10" class="text-center">
                <div class="spinner-border text-primary" role="status"></div>
            </td>
        </tr>
    `;
}

function updateSummaryCards(summary) {
    const summaryHtml = `
        <div class="col-md-3 grid-margin stretch-card">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="mdi mdi-cube-outline" style="font-size: 48px;"></i>
                        </div>
                        <div>
                            <h4 class="text-white">${summary.total_products}</h4>
                            <p class="mb-0">Total Products</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 grid-margin stretch-card">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="mdi mdi-currency-php" style="font-size: 48px;"></i>
                        </div>
                        <div>
                            <h4 class="text-white">₱${parseFloat(summary.total_revenue).toLocaleString('en-PH', {minimumFractionDigits: 2})}</h4>
                            <p class="mb-0">Total Revenue</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 grid-margin stretch-card">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="mdi mdi-trending-up" style="font-size: 48px;"></i>
                        </div>
                        <div>
                            <h4 class="text-white">₱${parseFloat(summary.total_profit).toLocaleString('en-PH', {minimumFractionDigits: 2})}</h4>
                            <p class="mb-0">Total Profit</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3 grid-margin stretch-card">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="mdi mdi-percent" style="font-size: 48px;"></i>
                        </div>
                        <div>
                            <h4 class="text-white">${parseFloat(summary.overall_profit_margin).toFixed(1)}%</h4>
                            <p class="mb-0">Profit Margin</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    document.getElementById('summary-cards').innerHTML = summaryHtml;
}

function updateTopPerformers(performers) {
    // Top profit products
    let topProfitHtml = '';
    performers.by_profit.slice(0, 5).forEach((product, index) => {
        const profitColor = product.total_profit > 0 ? 'text-success' : 'text-danger';
        topProfitHtml += `
            <div class="d-flex justify-content-between align-items-center mb-3 p-2 ${index % 2 === 0 ? 'bg-light' : ''}">
                <div>
                    <h6 class="mb-1">${product.name}</h6>
                    <small class="text-muted">${product.total_sold} units sold</small>
                </div>
                <div class="text-right">
                    <div class="${profitColor} fw-bold">₱${parseFloat(product.total_profit).toLocaleString('en-PH', {minimumFractionDigits: 2})}</div>
                    <small class="text-muted">${parseFloat(product.profit_margin_percentage).toFixed(1)}%</small>
                </div>
            </div>
        `;
    });
    
    // Top selling products
    let topSellingHtml = '';
    performers.by_sales.slice(0, 5).forEach((product, index) => {
        topSellingHtml += `
            <div class="d-flex justify-content-between align-items-center mb-3 p-2 ${index % 2 === 0 ? 'bg-light' : ''}">
                <div>
                    <h6 class="mb-1">${product.name}</h6>
                    <small class="text-muted">₱${parseFloat(product.selling_price).toFixed(2)} each</small>
                </div>
                <div class="text-right">
                    <div class="text-primary fw-bold">${product.total_sold} units</div>
                    <small class="text-muted">₱${parseFloat(product.total_revenue).toLocaleString('en-PH', {minimumFractionDigits: 2})}</small>
                </div>
            </div>
        `;
    });
    
    document.getElementById('top-profit-products').innerHTML = topProfitHtml || '<p class="text-muted text-center">No profit data available</p>';
    document.getElementById('top-selling-products').innerHTML = topSellingHtml || '<p class="text-muted text-center">No sales data available</p>';
}

function updateLowMarginAlert(lowMarginProducts) {
    if (lowMarginProducts.length > 0) {
        let lowMarginHtml = '<div class="row">';
        lowMarginProducts.slice(0, 6).forEach(product => {
            const marginColor = product.profit_margin_percentage < 0 ? 'text-danger' : 'text-warning';
            lowMarginHtml += `
                <div class="col-md-4 mb-2">
                    <div class="d-flex justify-content-between align-items-center p-2 border rounded">
                        <div>
                            <small class="fw-bold">${product.name}</small><br>
                            <small class="text-muted">₱${parseFloat(product.selling_price).toFixed(2)} - ₱${parseFloat(product.cost_price).toFixed(2)}</small>
                        </div>
                        <div class="${marginColor} fw-bold">
                            ${parseFloat(product.profit_margin_percentage).toFixed(1)}%
                        </div>
                    </div>
                </div>
            `;
        });
        lowMarginHtml += '</div>';
        
        document.getElementById('low-margin-products').innerHTML = lowMarginHtml;
        document.getElementById('low-margin-alert').style.display = 'block';
    } else {
        document.getElementById('low-margin-alert').style.display = 'none';
    }
}

function updateProductsTable(products) {
    let tableHtml = '';
    
    products.forEach(product => {
        const profitColor = product.total_profit > 0 ? 'text-success' : (product.total_profit < 0 ? 'text-danger' : 'text-muted');
        const marginColor = product.profit_margin_percentage > 20 ? 'text-success' : (product.profit_margin_percentage > 0 ? 'text-warning' : 'text-danger');
        
        // Performance indicator
        let performanceIcon = '';
        if (product.profit_margin_percentage > 30) {
            performanceIcon = '<i class="mdi mdi-trending-up text-success"></i> Excellent';
        } else if (product.profit_margin_percentage > 15) {
            performanceIcon = '<i class="mdi mdi-trending-up text-warning"></i> Good';
        } else if (product.profit_margin_percentage > 0) {
            performanceIcon = '<i class="mdi mdi-trending-down text-warning"></i> Fair';
        } else {
            performanceIcon = '<i class="mdi mdi-trending-down text-danger"></i> Poor';
        }
        
        tableHtml += `
            <tr data-product-name="${product.name.toLowerCase()}" data-category="${(product.category_name || '').toLowerCase()}">
                <td>
                    <div class="fw-bold">${product.name}</div>
                    <small class="text-muted">ID: ${product.id}</small>
                </td>
                <td>${product.category_name || 'Uncategorized'}</td>
                <td>₱${parseFloat(product.selling_price).toFixed(2)}</td>
                <td>₱${parseFloat(product.cost_price || 0).toFixed(2)}</td>
                <td class="${profitColor} fw-bold">₱${parseFloat(product.profit_per_unit).toFixed(2)}</td>
                <td class="${marginColor} fw-bold">${parseFloat(product.profit_margin_percentage).toFixed(1)}%</td>
                <td class="text-center">${product.total_sold}</td>
                <td>₱${parseFloat(product.total_revenue).toLocaleString('en-PH', {minimumFractionDigits: 2})}</td>
                <td class="${profitColor} fw-bold">₱${parseFloat(product.total_profit).toLocaleString('en-PH', {minimumFractionDigits: 2})}</td>
                <td>${performanceIcon}</td>
            </tr>
        `;
    });
    
    document.getElementById('products-table-body').innerHTML = tableHtml || '<tr><td colspan="10" class="text-center text-muted">No products found</td></tr>';
}

function filterProducts() {
    const searchTerm = document.getElementById('search-products').value.toLowerCase();
    const rows = document.querySelectorAll('#products-table-body tr[data-product-name]');
    
    rows.forEach(row => {
        const productName = row.getAttribute('data-product-name');
        const category = row.getAttribute('data-category');
        
        if (productName.includes(searchTerm) || category.includes(searchTerm)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

function refreshProfitAnalysis() {
    updateProfitAnalysis();
}

function exportProfitReport() {
    if (!currentProfitData) {
        alert('No data available to export. Please load the analysis first.');
        return;
    }
    
    // TODO: Implement PDF export functionality
    alert('PDF export functionality will be implemented soon.');
}

function showError(message) {
    const errorHtml = `
        <div class="col-md-12">
            <div class="alert alert-danger" role="alert">
                <i class="mdi mdi-alert-circle me-2"></i>
                ${message}
            </div>
        </div>
    `;
    
    document.getElementById('summary-cards').innerHTML = errorHtml;
    document.getElementById('top-profit-products').innerHTML = '<p class="text-danger text-center">Error loading data</p>';
    document.getElementById('top-selling-products').innerHTML = '<p class="text-danger text-center">Error loading data</p>';
    document.getElementById('products-table-body').innerHTML = '<tr><td colspan="10" class="text-center text-danger">Error loading data</td></tr>';
}

console.log('✅ [PROFIT-ANALYSIS] Product Profit Analysis page ready');
</script>
<?= $this->endSection() ?>