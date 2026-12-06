<?= $this->extend('layouts/admin/skydash_admin_layout') ?>

<?= $this->section('page_title') ?>Product Management<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
<li class="breadcrumb-item active">Product Management</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- Enhanced Product Management with Grid Layout and Skydash UI -->
<div class="row">
    <div class="col-md-12 grid-margin">
        <!-- Page Header Card -->
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="card-title mb-0">Product Management</h4>
                        <p class="text-muted mt-1">Manage your product inventory and track stock levels</p>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="refreshTable()">
                            <i class="mdi mdi-refresh"></i> Refresh
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="exportProducts()">
                            <i class="mdi mdi-download"></i> Export
                        </button>
                        <a href="<?= base_url('admin/products/create') ?>" class="btn btn-primary btn-sm">
                            <i class="mdi mdi-plus"></i> Add Product
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Product Statistics Cards -->
<div class="row">
    <div class="col-xl-3 col-sm-6 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="mb-1">Total Products</h6>
                        <h3 class="text-primary mb-0" id="total-products">0</h3>
                        <p class="text-muted mb-0">
                            <i class="mdi mdi-arrow-up text-success"></i>
                            +3.2% vs last month
                        </p>
                    </div>
                    <div class="icon icon-box-success">
                        <span class="mdi mdi-package-variant-closed icon-item"></span>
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
                        <h6 class="mb-1">Active Products</h6>
                        <h3 class="text-success mb-0" id="active-products">0</h3>
                        <p class="text-muted mb-0">Available for sale</p>
                    </div>
                    <div class="icon icon-box-success">
                        <span class="mdi mdi-check-circle icon-item"></span>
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
                        <h6 class="mb-1">Low Stock</h6>
                        <h3 class="text-warning mb-0" id="low-stock-products">0</h3>
                        <p class="text-muted mb-0">Need restocking</p>
                    </div>
                    <div class="icon icon-box-warning">
                        <span class="mdi mdi-alert-circle icon-item"></span>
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
                        <h6 class="mb-1">Out of Stock</h6>
                        <h3 class="text-danger mb-0" id="out-of-stock-products">0</h3>
                        <p class="text-muted mb-0">Critical level</p>
                    </div>
                    <div class="icon icon-box-danger">
                        <span class="mdi mdi-close-circle icon-item"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12 grid-margin">
        <!-- Filters Card -->
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="form-label">Category</label>
                            <select class="form-control" id="category-filter">
                                <option value="">All Categories</option>
                                <!-- Categories will be loaded here -->
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="form-label">Status</label>
                            <select class="form-control" id="status-filter">
                                <option value="">All Status</option>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="form-label">Stock Level</label>
                            <select class="form-control" id="stock-filter">
                                <option value="">All Stock Levels</option>
                                <option value="in_stock">In Stock</option>
                                <option value="low_stock">Low Stock</option>
                                <option value="out_of_stock">Out of Stock</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="form-label">Search Products</label>
                            <input type="text" class="form-control" id="search-input" placeholder="Search products...">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12 grid-margin stretch-card">
        <!-- Products Grid Card -->
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="card-title mb-0">Products</h4>
                    <div class="d-flex gap-2">
                        <div class="form-check form-check-muted">
                            <label class="form-check-label">
                                <input type="checkbox" id="select-all" class="form-check-input">
                                <i class="input-helper"></i>
                                <span class="text-muted small">Select All</span>
                            </label>
                        </div>
                    </div>
                </div>
                
                <!-- Products Grid -->
                <div id="products-grid" class="row">
                    <div class="col-12 text-center py-5">
                        <div class="d-flex flex-column align-items-center">
                            <div class="spinner-border text-primary mb-3" role="status">
                                <span class="sr-only">Loading...</span>
                            </div>
                            <p class="text-muted font-weight-medium">Loading products...</p>
                            <p class="text-muted small">Please wait while we fetch the latest data</p>
                        </div>
                    </div>
                </div>
                
                <!-- Pagination -->
                <div class="d-flex justify-content-between align-items-center mt-4">
                    <div class="text-muted small">
                        Showing <span id="showing-from">0</span> to <span id="showing-to">0</span> of <span id="total-records">0</span> entries
                    </div>
                    <div id="pagination-controls" class="d-flex gap-1">
                        <!-- Pagination controls will be generated here -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Product Details Modal -->
<div class="modal fade" id="productDetailsModal" tabindex="-1" role="dialog" aria-labelledby="productDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <!-- Header -->
            <div class="modal-header bg-success text-white">
                <div class="d-flex align-items-center">
                    <div class="bg-white bg-opacity-20 rounded p-2 me-3">
                        <i class="mdi mdi-package-variant-closed text-white"></i>
                    </div>
                    <div>
                        <h4 class="modal-title mb-0">Product Details</h4>
                        <p class="small mb-0 text-white-50">Complete product information</p>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <!-- Content -->
            <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
                <div id="product-details-content">
                    <div class="d-flex justify-content-center align-items-center py-5">
                        <div class="text-center">
                            <div class="spinner-border text-success mb-3" role="status">
                                <span class="sr-only">Loading...</span>
                            </div>
                            <p class="text-muted font-weight-medium">Loading product details...</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Footer -->
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close"></i> Close
                </button>
                <button type="button" class="btn btn-primary" id="edit-product">
                    <i class="mdi mdi-pencil"></i> Edit Product
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Stock Update Modal -->
<div class="modal fade" id="stockUpdateModal" tabindex="-1" role="dialog" aria-labelledby="stockUpdateModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <!-- Header -->
            <div class="modal-header bg-primary text-white">
                <div class="d-flex align-items-center">
                    <div class="bg-white bg-opacity-20 rounded p-1 me-3">
                        <i class="mdi mdi-pencil text-white small"></i>
                    </div>
                    <h4 class="modal-title mb-0" id="stockUpdateModalLabel">Update Stock</h4>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <!-- Content -->
            <div class="modal-body">
                <form id="stock-update-form">
                    <input type="hidden" id="stock-product-id">
                    
                    <div class="form-group">
                        <label class="form-label">Current Stock</label>
                        <input type="number" id="current-stock" class="form-control" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">New Stock Quantity</label>
                        <input type="number" id="new-stock" min="0" required class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Note (Optional)</label>
                        <textarea id="stock-note" rows="3" class="form-control" placeholder="Reason for stock update..."></textarea>
                    </div>
                </form>
            </div>
            
            <!-- Footer -->
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close"></i> Cancel
                </button>
                <button type="button" class="btn btn-primary" onclick="updateStock()">
                    <i class="mdi mdi-content-save"></i> Update Stock
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1" role="dialog" aria-labelledby="deleteConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <!-- Header -->
            <div class="modal-header bg-danger text-white">
                <div class="d-flex align-items-center">
                    <div class="bg-white bg-opacity-20 rounded p-2 me-3">
                        <i class="mdi mdi-delete text-white"></i>
                    </div>
                    <div>
                        <h4 class="modal-title mb-0" id="deleteConfirmModalLabel">Confirm Delete</h4>
                        <p class="small mb-0 text-white-50">This action cannot be undone</p>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <!-- Content -->
            <div class="modal-body">
                <div class="text-center mb-4">
                    <div class="bg-danger bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                        <i class="mdi mdi-alert-circle text-danger" style="font-size: 48px;"></i>
                    </div>
                </div>
                
                <div class="text-center">
                    <h5 class="text-dark mb-3">Are you sure you want to delete this product?</h5>
                    <div class="mb-3">
                        <p class="text-muted mb-2">Product: <strong id="delete-product-name">-</strong></p>
                        <p class="text-muted mb-2">SKU: <strong id="delete-product-sku">-</strong></p>
                    </div>
                    
                    <div class="alert alert-warning text-start" role="alert">
                        <div class="d-flex">
                            <div class="flex-shrink-0">
                                <i class="mdi mdi-alert-triangle text-warning me-2"></i>
                            </div>
                            <div>
                                <strong>Warning:</strong>
                                <ul class="mb-0 mt-1">
                                    <li>This action cannot be undone</li>
                                    <li>All product data will be permanently removed</li>
                                    <li>Product images will be deleted</li>
                                    <li>If this product has existing orders, deletion may be prevented</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    <p class="text-muted small">Consider setting the product to "Inactive" instead if you want to keep the data.</p>
                </div>
            </div>
            
            <!-- Footer -->
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close"></i> Cancel
                </button>
                <button type="button" class="btn btn-outline-warning" onclick="softDeleteProduct()">
                    <i class="mdi mdi-eye-off"></i> Set Inactive
                </button>
                <button type="button" class="btn btn-danger" onclick="confirmDelete()">
                    <i class="mdi mdi-delete"></i> Delete Permanently
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1" role="dialog" aria-labelledby="deleteConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <!-- Header -->
            <div class="modal-header bg-danger text-white">
                <div class="d-flex align-items-center">
                    <div class="bg-white bg-opacity-20 rounded p-2 me-3">
                        <i class="mdi mdi-delete text-white"></i>
                    </div>
                    <div>
                        <h4 class="modal-title mb-0">Delete Product</h4>
                        <p class="small mb-0 text-white-50">This action cannot be undone</p>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <!-- Content -->
            <div class="modal-body">
                <div id="delete-product-info">
                    <!-- Product info will be loaded here -->
                </div>
                
                <div class="alert alert-danger" role="alert">
                    <h6 class="alert-heading"><i class="mdi mdi-alert-circle me-2"></i>Warning!</h6>
                    <p class="mb-0">Are you sure you want to delete this product? This action will:</p>
                    <ul class="mb-0 mt-2">
                        <li>Permanently remove the product from your inventory</li>
                        <li>Delete all associated product images</li>
                        <li>Remove the product from all categories</li>
                        <li>This action <strong>cannot be undone</strong></li>
                    </ul>
                </div>
                
                <div class="form-group mt-3">
                    <label class="form-label">Type <strong>DELETE</strong> to confirm:</label>
                    <input type="text" id="delete-confirmation-input" class="form-control" placeholder="Type DELETE to confirm">
                    <small class="form-text text-muted">This helps prevent accidental deletions</small>
                </div>
            </div>
            
            <!-- Footer -->
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close"></i> Cancel
                </button>
                <button type="button" class="btn btn-danger" id="confirm-delete-btn" onclick="confirmDelete()" disabled>
                    <i class="mdi mdi-delete"></i> <span id="delete-btn-text">Delete Product</span>
                </button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<style>
/* Product Card Hover Effects */
.product-card {
    transition: all 0.3s ease;
    border: none;
    overflow: hidden;
}

.product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15) !important;
}

.product-card .card-img-top:hover {
    transform: scale(1.05);
}

.product-card .position-absolute {
    opacity: 0.9;
}

.product-card:hover .position-absolute {
    opacity: 1;
}

/* Badge styling */
.badge {
    font-size: 0.75rem;
    padding: 0.25rem 0.5rem;
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    font-weight: 600;
    border-radius: 4px;
}

.badge-success {
    background-color: #28a745 !important;
    color: white !important;
}

.badge-secondary {
    background-color: #6c757d !important;
    color: white !important;
}

.badge-info {
    background-color: #17a2b8 !important;
    color: white !important;
}

/* Button group styling */
.btn-group .btn {
    flex: 1;
    transition: all 0.2s ease;
}

.btn-group .btn:hover {
    transform: translateY(-1px);
}

/* Image container styling */
.product-card .position-relative img {
    transition: transform 0.3s ease;
}

/* Quick update button styling */
.product-card .btn-outline-secondary {
    border: 1px solid rgba(255, 255, 255, 0.3);
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .product-card {
        margin-bottom: 1rem;
    }
    
    .product-card:hover {
        transform: none;
    }
}

/* Animation for new cards */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.product-card {
    animation: fadeInUp 0.5s ease-out;
}
</style>

<script>
// Enhanced Product Management with Grid Layout and Skydash UI integration
console.log('📦 Product Management with Grid Layout loaded');

let currentPage = 1;
let totalPages = 1;
let isLoading = false;

// Toast notification function
function showToast(message, type = 'info') {
    // Create toast container if it doesn't exist
    let toastContainer = document.getElementById('toast-container');
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.id = 'toast-container';
        toastContainer.className = 'position-fixed top-0 end-0 p-3';
        toastContainer.style.zIndex = '9999';
        document.body.appendChild(toastContainer);
    }
    
    // Create toast element
    const toastId = 'toast-' + Date.now();
    const toastHtml = `
        <div class="toast align-items-center text-white bg-${type === 'success' ? 'success' : type === 'error' ? 'danger' : type === 'warning' ? 'warning' : 'primary'} border-0" 
             id="${toastId}" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body">
                    <i class="mdi ${type === 'success' ? 'mdi-check-circle' : type === 'error' ? 'mdi-alert-circle' : type === 'warning' ? 'mdi-alert' : 'mdi-information'} me-2"></i>
                    ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    `;
    
    toastContainer.insertAdjacentHTML('beforeend', toastHtml);
    
    // Initialize and show toast
    const toastElement = document.getElementById(toastId);
    const toast = new bootstrap.Toast(toastElement, {
        autohide: true,
        delay: type === 'error' ? 5000 : 3000
    });
    
    toast.show();
    
    // Remove toast element after it's hidden
    toastElement.addEventListener('hidden.bs.toast', function() {
        toastElement.remove();
    });
}

document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Product Management initialized');
    loadProducts();
    loadProductStats();
    loadCategories();
    setupEventListeners();
    
    // Auto-refresh removed — manual refresh via the Refresh button now.
});

function setupEventListeners() {
    // Filter events
    document.getElementById('category-filter').addEventListener('change', loadProducts);
    document.getElementById('status-filter').addEventListener('change', loadProducts);
    document.getElementById('stock-filter').addEventListener('change', loadProducts);
    
    // Search with debounce and Enter-to-search
    let searchTimeout;
    const searchInputEl = document.getElementById('search-input');
    if (searchInputEl) {
        searchInputEl.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(loadProducts, 500);
        });
        // Trigger immediate search on Enter
        searchInputEl.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                clearTimeout(searchTimeout);
                loadProducts();
            }
        });
    }
    
    // Select all checkbox
    document.getElementById('select-all').addEventListener('change', function() {
        const checkboxes = document.querySelectorAll('#products-grid input[type="checkbox"]');
        checkboxes.forEach(checkbox => {
            checkbox.checked = this.checked;
        });
    });
}

function loadProducts(page = 1) {
    if (isLoading) return;
    isLoading = true;
    // track current page
    currentPage = page;

    
    const categoryFilter = document.getElementById('category-filter').value;
    const statusFilter = document.getElementById('status-filter').value;
    const stockFilter = document.getElementById('stock-filter').value;
    const search = document.getElementById('search-input').value;
    
    const requestBody = {
        page: page,
        category: categoryFilter,
        status: statusFilter,
        stock: stockFilter,
        search: search
    };
    
    fetch('<?= base_url('admin/products/data') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': window.ADMIN_CONFIG?.csrfToken || ''
        },
        body: JSON.stringify(requestBody)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            renderProductsGrid(data.products);
            updatePagination(data.pagination);
        } else {
            showProductsError('Error loading products: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error loading products:', error);
        showProductsError('Error loading products. Please try again.');
    })
    .finally(() => {
        isLoading = false;
    });
}

function renderProductsGrid(products) {
    const gridContainer = document.getElementById('products-grid');
    
    if (products.length === 0) {
        gridContainer.innerHTML = `
            <div class="col-12 text-center py-5">
                <div class="d-flex flex-column align-items-center">
                    <div class="bg-light rounded-circle d-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px;">
                        <i class="mdi mdi-inbox text-muted" style="font-size: 32px;"></i>
                    </div>
                    <p class="text-muted font-weight-medium">No products found</p>
                    <p class="text-muted small">Try adjusting your filters or search terms</p>
                </div>
            </div>
        `;
        return;
    }
    
    let html = '';
    products.forEach(product => {
        const fallbackImage = '<?= base_url("images/branding/paxs-logo.png") ?>';
        // Build the proper image URL using the uploads path
        let productImage = fallbackImage;
        if (product.image) {
            productImage = `<?= base_url('uploads/products/') ?>${product.image}`;
        }
        
        html += `
            <div class="col-xl-3 col-lg-4 col-md-6 col-sm-12 mb-4">
                <div class="card product-card h-100 shadow-sm">
                    <!-- Product Image -->
                    <div class="position-relative" style="height: 200px; overflow: hidden;">
                        <img src="${productImage}" 
                             alt="${product.name}" 
                             class="card-img-top" 
                             style="width: 100%; height: 100%; object-fit: cover; transition: transform 0.3s ease;"
                             onerror="this.src='${fallbackImage}'">
                        
                        <!-- Status Badge -->
                        <div class="position-absolute" style="top: 10px; right: 10px;">
                            ${getStatusBadge(product.status)}
                        </div>
                        
                        <!-- Checkbox -->
                        <div class="position-absolute" style="top: 10px; left: 10px;">
                            <div class="form-check form-check-muted m-0">
                                <label class="form-check-label">
                                    <input type="checkbox" value="${product.id}" class="form-check-input">
                                    <i class="input-helper"></i>
                                </label>
                            </div>
                        </div>
                        
                        <!-- Stock Indicator -->
                        <div class="position-absolute d-flex align-items-center gap-1" style="bottom: 10px; left: 10px;">
                            <span class="badge bg-dark bg-opacity-75 text-white">
                                <i class="mdi mdi-package-variant"></i> 
                                <span class="${getStockClass(product.stock)}">${product.stock || 0}</span>
                            </span>
                        </div>
                    </div>
                    
                    <!-- Card Body -->
                    <div class="card-body d-flex flex-column">
                        <!-- Product Name -->
                        <h6 class="card-title font-weight-bold text-dark mb-1">${product.name}</h6>
                        
                        <!-- SKU & Category -->
                        <div class="mb-2">
                            <small class="text-muted d-block">SKU: ${product.sku || 'N/A'}</small>
                            <span class="badge badge-info text-white px-2 py-1">${product.category_name || 'Uncategorized'}</span>
                        </div>
                        
                        <!-- Price Section -->
                        <div class="mb-3">
                            <div class="h5 font-weight-bold text-primary mb-0">₱${parseFloat(product.price || 0).toFixed(2)}</div>
                            ${product.cost_price ? `<small class="text-muted">Cost: ₱${parseFloat(product.cost_price).toFixed(2)}</small>` : ''}
                        </div>
                        
                        <!-- Sales Info -->
                        <div class="mb-3 text-center bg-light rounded p-2">
                            <small class="d-block font-weight-bold text-dark">${product.total_sold || 0} sold</small>
                            <small class="text-success">₱${parseFloat(product.total_revenue || 0).toFixed(2)} revenue</small>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="mt-auto">
                            <!-- Stock Update Row -->
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <small class="text-muted">Quick Stock Update:</small>
                                <button class="btn btn-outline-secondary btn-sm" onclick='showStockUpdateModal(${product.id}, ${product.stock}, ${JSON.stringify(product.name)})'>
                                    <i class="mdi mdi-pencil"></i>
                                </button>
                            </div>
                            
                            <!-- Main Actions -->
                            <div class="btn-group w-100" role="group">
                                <button class="btn btn-outline-primary btn-sm" onclick="viewProduct(${product.id})" title="View Details">
                                    <i class="mdi mdi-eye"></i>
                                </button>
                                <button class="btn btn-outline-warning btn-sm" onclick="editProduct(${product.id})" title="Edit Product">
                                    <i class="mdi mdi-pencil"></i>
                                </button>
                                <button class="btn btn-outline-danger btn-sm" onclick="deleteProduct(${product.id})" title="Delete Product">
                                    <i class="mdi mdi-delete"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
    });
    gridContainer.innerHTML = html;
}

function getStockClass(stock) {
    if (stock <= 0) return 'text-danger';
    if (stock <= 10) return 'text-warning';
    return 'text-success';
}

function getStatusBadge(status) {
    const statusConfig = {
        'active': { class: 'badge-success', text: 'Active' },
        'inactive': { class: 'badge-secondary', text: 'Inactive' }
    };
    
    const config = statusConfig[status] || { class: 'badge-secondary', text: status || 'Unknown' };
    return `<span class="badge ${config.class} text-white px-2 py-1">${config.text}</span>`;
}

function loadProductStats() {
    fetch('<?= base_url('admin/products/stats') ?>', {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const stats = data.stats;
            document.getElementById('total-products').textContent = stats.total_products || 0;
            document.getElementById('active-products').textContent = stats.active_products || 0;
            document.getElementById('low-stock-products').textContent = stats.low_stock_products || 0;
            document.getElementById('out-of-stock-products').textContent = stats.out_of_stock || 0;
        } else {
            console.error('Failed to load product stats:', data.message);
        }
    })
    .catch(error => {
        console.error('Error loading product stats:', error);
    });
}

function loadCategories() {
    fetch('<?= base_url('admin/products/get-categories') ?>', {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const categoryFilter = document.getElementById('category-filter');
            data.categories.forEach(category => {
                const option = document.createElement('option');
                option.value = category.id;
                option.textContent = category.name;
                categoryFilter.appendChild(option);
            });
        } else {
            console.error('Failed to load categories:', data.message);
        }
    })
    .catch(error => {
        console.error('Error loading categories:', error);
    });
}

function viewProduct(productId) {
    const modal = new bootstrap.Modal(document.getElementById('productDetailsModal'));
    modal.show();
    
    // Show loading state
    document.getElementById('product-details-content').innerHTML = `
        <div class="d-flex justify-content-center align-items-center py-5">
            <div class="text-center">
                <div class="spinner-border text-success mb-3" role="status">
                    <span class="sr-only">Loading...</span>
                </div>
                <p class="text-muted font-weight-medium">Loading product details...</p>
            </div>
        </div>
    `;
    
    fetch(`<?= base_url('admin/products/view') ?>/${productId}`, {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('product-details-content').innerHTML = data.html;
            document.getElementById('edit-product').onclick = () => editProduct(productId);
        } else {
            document.getElementById('product-details-content').innerHTML = `
                <div class="text-center py-5">
                    <div class="text-danger mb-3">
                        <i class="mdi mdi-alert-circle" style="font-size: 48px;"></i>
                    </div>
                    <p class="text-danger font-weight-medium">Error Loading Product</p>
                    <p class="text-muted">${data.message || 'Failed to load product details'}</p>
                </div>
            `;
        }
    })
    .catch(error => {
        console.error('Error loading product details:', error);
        document.getElementById('product-details-content').innerHTML = `
            <div class="text-center py-5">
                <div class="text-danger mb-3">
                    <i class="mdi mdi-alert-circle" style="font-size: 48px;"></i>
                </div>
                <p class="text-danger font-weight-medium">Error Loading Product</p>
                <p class="text-muted">An error occurred while loading product details</p>
            </div>
        `;
    });
}

function editProduct(productId) {
    window.location.href = `<?= base_url('admin/products/edit') ?>/${productId}`;
}

function deleteProduct(productId) {
    // Get product details for the modal
    fetch(`<?= base_url('admin/products/view') ?>/${productId}`, {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.product) {
            // Populate modal with product details
            document.getElementById('delete-product-name').textContent = data.product.name || 'Unknown Product';
            document.getElementById('delete-product-sku').textContent = data.product.sku || 'N/A';
            
            // Store product ID for deletion
            window.deleteProductId = productId;
            
            // Show the modal
            const modal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
            modal.show();
        } else {
            showToast('Failed to load product details', 'error');
        }
    })
    .catch(error => {
        console.error('Error loading product details:', error);
        showToast('Error loading product details', 'error');
    });
}

function confirmDelete() {
    const productId = window.deleteProductId;
    if (!productId) {
        showToast('No product selected for deletion', 'error');
        return;
    }
    
    // Close the modal
    const modal = bootstrap.Modal.getInstance(document.getElementById('deleteConfirmModal'));
    if (modal) {
        modal.hide();
    }
    
    // Show loading state
    showToast('Deleting product...', 'info');
    
    fetch(`<?= base_url('admin/products/delete') ?>/${productId}`, {
        method: 'DELETE',
        headers: {
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('✅ ' + data.message, 'success');
            loadProducts();
            loadProductStats();
        } else {
            showToast('❌ ' + (data.message || 'Failed to delete product'), 'error');
        }
    })
    .catch(error => {
        console.error('Error deleting product:', error);
        showToast('❌ An error occurred while deleting the product', 'error');
    })
    .finally(() => {
        // Clear the stored product ID
        window.deleteProductId = null;
    });
}

function softDeleteProduct() {
    const productId = window.deleteProductId;
    if (!productId) {
        showToast('No product selected', 'error');
        return;
    }
    
    // Close the modal
    const modal = bootstrap.Modal.getInstance(document.getElementById('deleteConfirmModal'));
    if (modal) {
        modal.hide();
    }
    
    // Show loading state
    showToast('Setting product to inactive...', 'info');
    
    // First get the current product data
    fetch(`<?= base_url('admin/products/view') ?>/${productId}`, {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(viewData => {
        if (viewData.success && viewData.product) {
            const product = viewData.product;
            
            // Now update with current data but set status to inactive
            const formData = new FormData();
            formData.append('name', product.name);
            formData.append('description', product.description || '');
            formData.append('price', product.price);
            formData.append('cost_price', product.cost_price || 0);
            formData.append('stock', product.stock);
            formData.append('category_id', product.category_id);
            formData.append('status', 'inactive'); // This is what we want to change
            formData.append('sku', product.sku || '');
            
            return fetch(`<?= base_url('admin/products/update') ?>/${productId}`, {
                method: 'POST',
                body: formData
            });
        } else {
            throw new Error('Could not retrieve product data');
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('✅ Product set to inactive successfully', 'success');
            loadProducts();
            loadProductStats();
        } else {
            showToast('❌ Failed to update product status: ' + (data.message || 'Unknown error'), 'error');
        }
    })
    .catch(error => {
        console.error('Error updating product:', error);
        showToast('❌ An error occurred while updating the product', 'error');
    })
    .finally(() => {
        // Clear the stored product ID
        window.deleteProductId = null;
    });
}

function showStockUpdateModal(productId, currentStock, productName) {
    document.getElementById('stock-product-id').value = productId;
    document.getElementById('current-stock').value = currentStock;
    document.getElementById('new-stock').value = currentStock;
    document.getElementById('stock-note').value = '';
    document.getElementById('stockUpdateModalLabel').textContent = `Update Stock - ${productName}`;
    
    const modal = new bootstrap.Modal(document.getElementById('stockUpdateModal'));
    modal.show();
}

function updateStock() {
    const productId = document.getElementById('stock-product-id').value;
    const newStock = document.getElementById('new-stock').value;
    const note = document.getElementById('stock-note').value;
    
    if (!newStock || newStock < 0) {
        showToast('Please enter a valid stock quantity.', 'warning');
        return;
    }
    
    fetch('<?= base_url('admin/products/update-stock') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            product_id: productId,
            stock_quantity: newStock,
            note: note
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Stock updated successfully!', 'success');
            bootstrap.Modal.getInstance(document.getElementById('stockUpdateModal')).hide();
            loadProducts();
            loadProductStats();
        } else {
            showToast(data.message || 'Failed to update stock', 'error');
        }
    })
    .catch(error => {
        console.error('Error updating stock:', error);
        showToast('An error occurred while updating stock', 'error');
    });
}

function refreshTable() {
    loadProducts();
    loadProductStats();
    showToast('Grid refreshed!', 'info');
}

function exportProducts() {
    const categoryFilter = document.getElementById('category-filter').value;
    const statusFilter = document.getElementById('status-filter').value;
    const stockFilter = document.getElementById('stock-filter').value;
    const search = document.getElementById('search-input').value;
    
    const params = new URLSearchParams({
        category: categoryFilter,
        status: statusFilter,
        stock: stockFilter,
        search: search
    });
    
    window.open(`<?= base_url('admin/products/export') ?>?${params}`, '_blank');
}

function updatePagination(pagination) {
    document.getElementById('showing-from').textContent = pagination.from || 0;
    document.getElementById('showing-to').textContent = pagination.to || 0;
    document.getElementById('total-records').textContent = pagination.total || 0;
    
    // Generate pagination controls with Bootstrap styling
    const paginationControls = document.getElementById('pagination-controls');
    let html = '';
    
    // Previous button
    if (pagination.current_page > 1) {
        html += `<button class="btn btn-outline-primary btn-sm" onclick="loadProducts(${pagination.current_page - 1})">Previous</button>`;
    }
    
    // Page numbers
    for (let i = 1; i <= pagination.total_pages; i++) {
        html += `<button class="btn ${i === pagination.current_page ? 'btn-primary' : 'btn-outline-primary'} btn-sm" onclick="loadProducts(${i})">${i}</button>`;
    }
    
    // Next button
    if (pagination.current_page < pagination.total_pages) {
        html += `<button class="btn btn-outline-primary btn-sm" onclick="loadProducts(${pagination.current_page + 1})">Next</button>`;
    }
    
    paginationControls.innerHTML = html;
}

function showProductsError(message) {
    const gridContainer = document.getElementById('products-grid');
    gridContainer.innerHTML = `
        <div class="col-12 text-center py-5">
            <div class="d-flex flex-column align-items-center">
                <div class="bg-danger text-white rounded-circle d-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px;">
                    <i class="mdi mdi-alert-circle" style="font-size: 32px;"></i>
                </div>
                <p class="text-danger font-weight-medium">Error Loading Products</p>
                <p class="text-muted small">${message}</p>
                <button class="btn btn-primary btn-sm mt-2" onclick="loadProducts()">
                    <i class="mdi mdi-refresh"></i> Try Again
                </button>
            </div>
        </div>
    `;
}

console.log('✅ Skydash Product Management with Grid Layout loaded successfully');
</script>
<?= $this->endSection() ?>