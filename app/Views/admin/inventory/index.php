<?= $this->extend('layouts/admin/skydash_admin_layout') ?>

<?php
// Load required helpers for fallback image system
helper('ProductImage');
?>

<?= $this->section('page_title') ?>Inventory Management<?= $this->endSection() ?>

<?= $this->section('page_styles') ?>
<style>
/* Inventory Management Optimizations */
.inventory-card {
    border: none;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    border-radius: 0.5rem;
}

/* Modal Alert Animations */
@keyframes slideInDown {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes slideOutUp {
    from {
        opacity: 1;
        transform: translateY(0);
    }
    to {
        opacity: 0;
        transform: translateY(-20px);
    }
}

/* Delete Confirmation Modal Styles */
#deleteConfirmModal .modal-header {
    border-bottom: none;
}

#deleteConfirmModal .modal-footer {
    border-top: none;
    padding-top: 0;
}

#deleteTypeConfirmInput:focus {
    box-shadow: 0 0 0 0.25rem rgba(220, 53, 69, 0.25);
    border-color: #dc3545;
}

#deleteTypeConfirmInput.is-invalid {
    border-color: #dc3545;
    animation: shake 0.3s ease-in-out;
}

@keyframes shake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-5px); }
    75% { transform: translateX(5px); }
}

.inventory-stats-card {
    transition: transform 0.2s ease-in-out;
    border: none;
    border-radius: 0.75rem;
    overflow: hidden;
}

.inventory-stats-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
}

.stock-badge {
    padding: 0.375rem 0.75rem;
    border-radius: 0.5rem;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.025em;
}

.action-btn {
    padding: 0.25rem 0.5rem;
    font-size: 0.75rem;
    border-radius: 0.375rem;
    transition: all 0.15s ease-in-out;
    margin: 0 1px;
}

.action-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 0.25rem 0.5rem rgba(0, 0, 0, 0.15);
}

.table-responsive {
    border-radius: 0.5rem;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.table thead th {
    background-color: #f8f9fa;
    border-bottom: 2px solid #dee2e6;
    font-weight: 600;
    color: #495057;
    font-size: 0.875rem;
    text-transform: uppercase;
    letter-spacing: 0.025em;
}

.table tbody td {
    vertical-align: middle;
    padding: 0.75rem;
    font-size: 0.875rem;
}

.table tbody tr:hover {
    background-color: rgba(0, 123, 255, 0.05);
}

/* Clickable table rows */
.table tbody tr.clickable-row {
    cursor: pointer;
    transition: all 0.15s ease-in-out;
}

.table tbody tr.clickable-row:hover {
    background-color: rgba(0, 123, 255, 0.1);
    transform: scale(1.002);
}

.table tbody tr.clickable-row td:not(.actions-cell) {
    cursor: pointer;
}

.table tbody tr.clickable-row .actions-cell {
    cursor: default;
}

.product-image {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    object-fit: cover;
    border: 2px solid #e9ecef;
    background-color: #f8f9fa;
    transition: opacity 0.3s ease;
}

.product-image:hover {
    opacity: 0.8;
}

.product-image[src=""], .product-image[src*="placeholder"] {
    background-image: url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHZpZXdCb3g9IjAgMCA0MCA0MCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHJlY3Qgd2lkdGg9IjQwIiBoZWlnaHQ9IjQwIiBmaWxsPSIjRjhGOUZBIi8+CjxwYXRoIGQ9Ik0yMCAxMkMxOC45IDEyIDE4IDEyLjkgMTggMTRDMTggMTUuMSAxOC45IDE2IDIwIDE2QzIxLjEgMTYgMjIgMTUuMSAyMiAxNEMyMiAxMi45IDIxLjEgMTIgMjAgMTJaIiBmaWxsPSIjREVFMkU2Ii8+CjxwYXRoIGQ9Ik0yOCAyMEwyNC41IDE2LjVMMjAgMjFMMTcuNSAxOC41TDEyIDI0VjI4SDI4VjIwWiIgZmlsbD0iI0RFRTJFNiIvPgo8L3N2Zz4K');
    background-repeat: no-repeat;
    background-position: center;
    background-size: contain;
}

.product-name {
    font-weight: 600;
    color: #333;
    margin-bottom: 0;
}

.product-sku {
    font-family: 'Courier New', monospace;
    font-size: 0.75rem;
    color: #6c757d;
}

.loading-spinner {
    display: flex;
    justify-content: center;
    align-items: center;
    height: 200px;
}

.empty-state {
    text-align: center;
    padding: 3rem 1rem;
    color: #6c757d;
}

.empty-state i {
    font-size: 4rem;
    margin-bottom: 1rem;
    opacity: 0.5;
}

/* Category Products Dropdown Styles - Simplified Approach */
.dropdown-menu {
    background: white !important;
    border: 1px solid #dee2e6 !important;
    border-radius: 0.375rem !important;
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
    z-index: 1065 !important;
}

.dropdown-menu .dropdown-header {
    background: #f8f9fa !important;
    padding: 0.5rem 1rem !important;
    border-bottom: 1px solid #dee2e6 !important;
}

/* Multiple Images Grid Styles */
.image-grid-item {
    position: relative;
    border-radius: 8px;
    overflow: hidden;
    transition: transform 0.2s ease;
}

.image-grid-item:hover {
    transform: scale(1.02);
}

.image-grid-item img {
    width: 100%;
    height: 80px;
    object-fit: cover;
    border-radius: 8px;
}

.image-remove-btn {
    position: absolute;
    top: 4px;
    right: 4px;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    background: rgba(220, 53, 69, 0.9);
    color: white;
    border: none;
    font-size: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background-color 0.2s ease;
}

.image-remove-btn:hover {
    background: rgba(220, 53, 69, 1);
}

.image-main-badge {
    position: absolute;
    bottom: 4px;
    left: 4px;
    background: rgba(40, 167, 69, 0.9);
    color: white;
    font-size: 10px;
    padding: 2px 6px;
    border-radius: 4px;
    font-weight: bold;
}

/* Fix modal overflow issues for dropdowns */
.modal-body {
    overflow: visible !important;
}

.modal-content {
    overflow: visible !important;
}

/* Allow dropdowns in modal tables to overflow */
.modal .table-responsive {
    overflow: visible !important;
}

/* Ensure main inventory table remains responsive */
.card .table-responsive {
    overflow-x: auto;
}

/* Variation Toggle Styles */
.variation-toggle-card {
    border: 2px solid #e9ecef;
    border-radius: 0.5rem;
    transition: all 0.3s ease;
}

.variation-toggle-card.active {
    border-color: #28a745;
    background-color: rgba(40, 167, 69, 0.05);
}

.variation-toggle-switch {
    width: 50px;
    height: 26px;
}

.variation-preset-btn {
    padding: 0.35rem 0.75rem;
    font-size: 0.8rem;
    border-radius: 20px;
    margin: 0.15rem;
    transition: all 0.2s ease;
}

.variation-preset-btn:hover {
    transform: scale(1.05);
}

.variation-preset-btn.selected {
    background-color: #28a745;
    border-color: #28a745;
    color: white;
}

.variation-type-tag {
    display: inline-flex;
    align-items: center;
    background: #e3f2fd;
    border: 1px solid #90caf9;
    padding: 0.35rem 0.75rem;
    border-radius: 20px;
    margin: 0.15rem;
    font-size: 0.85rem;
}

.variation-type-tag .remove-tag {
    margin-left: 0.5rem;
    cursor: pointer;
    color: #dc3545;
    font-size: 1rem;
}

.variation-type-tag .remove-tag:hover {
    color: #a71d2a;
}

/* Drag & Drop Upload Zone Styles */
.upload-dropzone {
    border: 2px dashed #dee2e6;
    border-radius: 0.5rem;
    padding: 1.5rem;
    text-align: center;
    transition: all 0.3s ease;
    cursor: pointer;
}

.upload-dropzone:hover,
.upload-dropzone.dragover {
    border-color: #007bff;
    background-color: rgba(0, 123, 255, 0.05);
}

.upload-dropzone.dragover {
    transform: scale(1.02);
}

.upload-dropzone i {
    transition: all 0.3s ease;
}

.upload-dropzone:hover i {
    transform: translateY(-5px);
}

/* Variation Option Row Styles - NEW! */
.variation-option-row {
    transition: all 0.2s ease;
    border: 1px solid #dee2e6 !important;
}

.variation-option-row:hover {
    border-color: #007bff !important;
    box-shadow: 0 2px 4px rgba(0, 123, 255, 0.1);
}

.variation-option-row .form-label {
    font-size: 0.75rem;
    color: #6c757d;
}

.variation-option-row .input-group-text {
    background-color: #f8f9fa;
    border-color: #ced4da;
    font-size: 0.85rem;
}

.variation-option-row .form-control {
    font-size: 0.85rem;
}

/* Improved width for price inputs in variation options */
.variation-option-row .input-group {
    min-width: 130px;
}

.variation-option-row .col-md-2 .input-group {
    flex-wrap: nowrap;
}

.variation-option-row .col-md-2 .form-control {
    min-width: 70px;
}

.variation-option-row .badge {
    font-size: 0.8rem;
    padding: 0.35rem 0.5rem;
}

#variation-options-list {
    max-height: 300px;
    overflow-y: auto;
}

#variation-options-summary {
    background: #f8f9fa;
    padding: 0.5rem;
    border-radius: 0.25rem;
}

/* ==========================================
   OPTIMIZED MODAL LAYOUTS - Wide & Fitted
   ========================================== */

/* Full-width modal for better content display */
.modal-fullwidth .modal-dialog {
    max-width: 95%;
    width: 95%;
    margin: 1.75rem auto;
}

/* Extra-wide modal variant */
.modal-xxl .modal-dialog {
    max-width: 1400px;
}

/* Ensure all XL modals use maximum available width */
.modal-dialog.modal-xl {
    max-width: 1200px;
}

.modal-dialog.modal-lg {
    max-width: 900px;
}

/* Compact modal body padding for better space usage */
.modal-body {
    padding: 1.25rem;
}

/* Tighter card spacing inside modals */
.modal .card {
    margin-bottom: 1rem !important;
}

.modal .card-body {
    padding: 1rem !important;
}

.modal .card-header {
    padding: 0.5rem 1rem !important;
}

/* Better form group spacing in modals */
.modal .form-group {
    margin-bottom: 0.75rem !important;
}

.modal .form-label {
    margin-bottom: 0.25rem !important;
    font-size: 0.875rem;
    font-weight: 500;
}

/* Compact input sizes */
.modal .form-control,
.modal .form-select {
    padding: 0.5rem 0.75rem;
    font-size: 0.875rem;
}

/* Make tables in modals more compact and readable */
.modal .table th {
    padding: 0.5rem 0.75rem;
    font-size: 0.8rem;
    white-space: nowrap;
}

.modal .table td {
    padding: 0.5rem 0.75rem;
    font-size: 0.875rem;
    vertical-align: middle;
}

/* Grid layout optimization for modal forms */
.modal-form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
}

/* Responsive stacking for narrow screens */
@media (max-width: 992px) {
    .modal-dialog.modal-xl,
    .modal-dialog.modal-lg {
        max-width: 95%;
        margin: 1rem auto;
    }
}

/* Category modal specific - two-column layout */
#categoryModal .modal-body {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

#categoryModal .categories-grid {
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 1.5rem;
}

@media (max-width: 768px) {
    #categoryModal .categories-grid {
        grid-template-columns: 1fr;
    }
}

/* Stock update modal - better layout */
#stockUpdateModal .modal-body {
    padding: 1.5rem;
}

/* Variations modal - compact grid */
#variationsModal .table {
    font-size: 0.85rem;
}

#variationsModal .btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.75rem;
}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- Optimized Inventory Management -->
<div class="row">
    <div class="col-12">
        <!-- Page Header -->
        <div class="card inventory-card mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <div class="bg-primary text-white rounded p-3 me-3">
                            <i class="mdi mdi-package-variant text-white" style="font-size: 24px;"></i>
                        </div>
                        <div>
                            <h4 class="card-title mb-0">Inventory Management</h4>
                            <p class="text-muted mt-1 mb-0">Comprehensive inventory control and monitoring</p>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="openCategoryModal()">
                            <i class="mdi mdi-folder-multiple"></i> Manage Categories
                        </button>
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="refreshInventory()">
                            <i class="mdi mdi-refresh"></i> Refresh
                        </button>
                        <button type="button" class="btn btn-primary btn-sm" onclick="openAddProductModal()">
                            <i class="mdi mdi-plus"></i> Add Product
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Product Details View Modal -->
<div class="modal fade" id="viewProductModal" tabindex="-1" role="dialog" aria-labelledby="viewProductModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <div class="d-flex align-items-center">
                    <div class="bg-white bg-opacity-20 rounded p-2 me-3">
                        <i class="mdi mdi-eye text-white"></i>
                    </div>
                    <div>
                        <h4 class="modal-title text-white mb-0">Product Details</h4>
                        <p class="small mb-0 text-white-50" id="view-product-subtitle">Comprehensive product information</p>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body">
                <div class="row">
                    <!-- Left Column - Product Images -->
                    <div class="col-md-5">
                        <div class="card bg-light h-100">
                            <div class="card-body">
                                <h6 class="card-title mb-3">
                                    <i class="mdi mdi-image-multiple me-2"></i>
                                    Product Gallery
                                </h6>
                                
                                <!-- Main Image Display -->
                                <div class="text-center mb-3">
                                    <img id="view-main-image" src="" alt="Product Image" 
                                         class="img-fluid rounded shadow" 
                                         style="max-height: 300px; object-fit: cover; width: 100%;">
                                </div>
                                
                                <!-- Image Thumbnails with Pagination -->
                                <div id="view-image-thumbnails">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <h6 class="small text-muted mb-0">All Images (<span id="view-images-count">0</span>)</h6>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <button type="button" class="btn btn-outline-secondary" 
                                                    id="view-images-prev" onclick="navigateImages(-1)">
                                                <i class="mdi mdi-chevron-left"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-secondary" 
                                                    id="view-images-next" onclick="navigateImages(1)">
                                                <i class="mdi mdi-chevron-right"></i>
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div id="view-thumbnails-container" class="row g-2">
                                        <!-- Thumbnail images will be loaded here -->
                                    </div>
                                    
                                    <!-- Pagination Info -->
                                    <div class="text-center mt-2">
                                        <small class="text-muted" id="view-pagination-info">Showing 1-4 of 0 images</small>
                                    </div>
                                </div>
                                
                                <!-- No Images State -->
                                <div id="view-no-images" class="text-center py-4" style="display: none;">
                                    <i class="mdi mdi-image-off text-muted" style="font-size: 3rem; opacity: 0.5;"></i>
                                    <h6 class="text-muted">No Images Available</h6>
                                    <p class="text-muted small">This product doesn't have any images uploaded.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Right Column - Product Information -->
                    <div class="col-md-7">
                        <!-- Basic Information -->
                        <div class="card mb-3">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h5 class="card-title mb-1" id="view-product-name">Product Name</h5>
                                        <p class="text-muted mb-0">
                                            <code id="view-product-sku">SKU: -</code> | 
                                            <span id="view-product-category">Category</span>
                                        </p>
                                    </div>
                                    <div class="text-end">
                                        <span id="view-stock-badge" class="badge bg-success">In Stock</span>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <h6 class="text-muted">Description:</h6>
                                    <p id="view-product-description" class="mb-0">No description available.</p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Financial Information -->
                        <div class="card mb-3">
                            <div class="card-header bg-success text-white">
                                <h6 class="card-title mb-0">
                                    <i class="mdi mdi-currency-php me-2"></i>
                                    Financial Details
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-6 col-md-3">
                                        <div class="text-center p-3 border rounded">
                                            <div class="text-muted small">Cost Price</div>
                                            <div class="h5 mb-0" id="view-cost-price">₱0.00</div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="text-center p-3 border rounded">
                                            <div class="text-muted small">Selling Price</div>
                                            <div class="h5 mb-0 text-primary" id="view-selling-price">₱0.00</div>
                                            <div class="small text-muted mt-1" id="view-price-note" style="display: none;">
                                                <i class="mdi mdi-information-outline"></i> Varies by option
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="text-center p-3 border rounded">
                                            <div class="text-muted small">Profit per Unit</div>
                                            <div class="h5 mb-0 text-success" id="view-profit">₱0.00</div>
                                            <div class="small text-muted mt-1" id="view-profit-note" style="display: none;">
                                                <i class="mdi mdi-information-outline"></i> Varies by option
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="text-center p-3 border rounded">
                                            <div class="text-muted small">Profit Margin</div>
                                            <div class="h5 mb-0 text-info" id="view-profit-margin">0%</div>
                                        </div>
                                    </div>
                                </div>
                                
                                <hr>
                                
                                <div class="row">
                                    <div class="col-6 col-md-3">
                                        <div class="text-center p-3 bg-light rounded">
                                            <div class="text-muted small">Current Stock</div>
                                            <div class="h4 mb-0" id="view-current-stock">0</div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="text-center p-3 bg-light rounded">
                                            <div class="text-muted small">Inventory Value</div>
                                            <div class="h5 mb-0 text-warning" id="view-inventory-value">₱0.00</div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="text-center p-3 bg-light rounded">
                                            <div class="text-muted small">Potential Profit</div>
                                            <div class="h5 mb-0 text-success" id="view-potential-profit">₱0.00</div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="text-center p-3 bg-light rounded">
                                            <div class="text-muted small">Units Sold</div>
                                            <div class="h5 mb-0 text-secondary" id="view-units-sold">0</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Sales Performance Statistics -->
                        <div class="card mb-3">
                            <div class="card-header bg-secondary text-white">
                                <h6 class="card-title mb-0">
                                    <i class="mdi mdi-chart-bar me-2"></i>
                                    Sales Performance
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <!-- Times Ordered -->
                                    <div class="col-6 col-md-4">
                                        <div class="text-center p-3 bg-light rounded">
                                            <div class="text-primary mb-2">
                                                <i class="mdi mdi-cart-outline" style="font-size: 24px;"></i>
                                            </div>
                                            <div class="h4 mb-0 font-weight-bold" id="view-times-ordered">0</div>
                                            <div class="text-muted small">Times Ordered</div>
                                        </div>
                                    </div>
                                    
                                    <!-- Total Units Sold -->
                                    <div class="col-6 col-md-4">
                                        <div class="text-center p-3 bg-light rounded">
                                            <div class="text-success mb-2">
                                                <i class="mdi mdi-package-variant" style="font-size: 24px;"></i>
                                            </div>
                                            <div class="h4 mb-0 font-weight-bold" id="view-units-sold-stat">0</div>
                                            <div class="text-muted small">Units Sold</div>
                                        </div>
                                    </div>
                                    
                                    <!-- Total Revenue -->
                                    <div class="col-6 col-md-4">
                                        <div class="text-center p-3 bg-light rounded">
                                            <div class="text-warning mb-2">
                                                <i class="mdi mdi-currency-php" style="font-size: 24px;"></i>
                                            </div>
                                            <div class="h4 mb-0 font-weight-bold" id="view-total-revenue">₱0.00</div>
                                            <div class="text-muted small">Total Revenue</div>
                                        </div>
                                    </div>
                                    
                                    <!-- Average Selling Price -->
                                    <div class="col-6 col-md-4">
                                        <div class="text-center p-3 bg-light rounded">
                                            <div class="text-info mb-2">
                                                <i class="mdi mdi-chart-line" style="font-size: 24px;"></i>
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold" id="view-avg-price">₱0.00</div>
                                            <div class="text-muted small">Avg. Selling Price</div>
                                        </div>
                                    </div>
                                    
                                    <!-- Most Popular Variation -->
                                    <div class="col-6 col-md-4">
                                        <div class="text-center p-3 bg-light rounded">
                                            <div class="text-danger mb-2">
                                                <i class="mdi mdi-star" style="font-size: 24px;"></i>
                                            </div>
                                            <div class="h6 mb-0 text-truncate font-weight-bold" id="view-popular-variation">-</div>
                                            <div class="text-muted small">Most Popular</div>
                                        </div>
                                    </div>
                                    
                                    <!-- Last Sold Date -->
                                    <div class="col-6 col-md-4">
                                        <div class="text-center p-3 bg-light rounded">
                                            <div class="text-secondary mb-2">
                                                <i class="mdi mdi-clock-outline" style="font-size: 24px;"></i>
                                            </div>
                                            <div class="small mb-0 font-weight-bold" id="view-last-sold">Never</div>
                                            <div class="text-muted small">Last Sold</div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- No Sales Data State -->
                                <div id="view-no-sales-data" class="text-center py-4" style="display: none;">
                                    <i class="mdi mdi-chart-line-variant text-muted" style="font-size: 3rem; opacity: 0.5;"></i>
                                    <h6 class="text-muted mt-2">No Sales Data Yet</h6>
                                    <p class="text-muted small">This product hasn't been sold yet.</p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Product Variations & Performance -->
                        <div class="card">
                            <div class="card-header bg-warning text-dark">
                                <h6 class="card-title mb-0">
                                    <i class="mdi mdi-format-list-bulleted me-2"></i>
                                    Product Variations & Sales Performance
                                </h6>
                            </div>
                            <div class="card-body">
                                <div id="view-variations-container">
                                    <!-- Variations will be loaded here with sales table -->
                                </div>
                                
                                <!-- No Variations State -->
                                <div id="view-no-variations" class="text-center py-3">
                                    <i class="mdi mdi-format-list-bulleted text-muted" style="font-size: 2rem; opacity: 0.5;"></i>
                                    <h6 class="text-muted mt-2">No Variations Configured</h6>
                                    <p class="text-muted small">This product doesn't have any variations like size, color, etc.</p>
                                    <button type="button" class="btn btn-outline-warning btn-sm mt-2" onclick="manageVariationsFromView()">
                                        <i class="mdi mdi-plus"></i> Add Variations
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close"></i> Close
                </button>
                <button type="button" class="btn btn-primary" onclick="editProductFromView()">
                    <i class="mdi mdi-pencil"></i> Edit Product
                </button>
                <button type="button" class="btn btn-success" onclick="manageVariationsFromView()">
                    <i class="mdi mdi-format-list-bulleted"></i> Manage Variations
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Product Variations Management Modal -->
<div class="modal fade" id="variationsModal" tabindex="-1" role="dialog" aria-labelledby="variationsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <div class="d-flex align-items-center">
                    <div class="bg-white bg-opacity-20 rounded p-2 me-3">
                        <i class="mdi mdi-format-list-bulleted text-white"></i>
                    </div>
                    <div>
                        <h4 class="modal-title text-white mb-0">Manage Product Variations</h4>
                        <p class="small mb-0 text-white-50" id="variation-product-name">Product variations (size, color, etc.)</p>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body">
                <input type="hidden" id="variation-product-id">
                
                <!-- Add New Variation Type -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card bg-light">
                            <div class="card-body p-3">
                                <h6 class="card-title mb-3">
                                    <i class="mdi mdi-plus-circle text-success me-2"></i>
                                    Add Variation Type
                                </h6>
                                
                                <!-- Info Section -->
                                <div class="alert alert-info d-flex align-items-start mb-3">
                                    <i class="mdi mdi-information me-2 mt-1"></i>
                                    <div class="small">
                                        <strong>How Product Variations Work:</strong>
                                        <ul class="mb-0 mt-1">
                                            <li><strong>Variation Name:</strong> The category (e.g., "Size", "Color", "Material")</li>
                                            <li><strong>Variation Options:</strong> The choices within that category (e.g., "Small", "Medium", "Large" for Size)</li>
                                        </ul>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-9">
                                        <div class="form-group">
                                            <label class="form-label">Variation Name <span class="text-danger">*</span></label>
                                            <input type="text" id="new-variation-name" class="form-control" placeholder="e.g., Size, Color, Material">
                                            <small class="text-muted">Enter the category name for this variation type (will be automatically required)</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label class="form-label">&nbsp;</label><br>
                                            <button type="button" class="btn btn-success btn-sm" onclick="addVariationType()">
                                                <i class="mdi mdi-plus"></i> Add Type
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Existing Variations -->
                <div class="row">
                    <div class="col-12">
                        <h6 class="mb-3">
                            <i class="mdi mdi-format-list-bulleted text-secondary me-2"></i>
                            Product Variations
                        </h6>
                        
                        <div id="variations-container">
                            <!-- Variations will be loaded here -->
                        </div>
                        
                        <!-- Loading State -->
                        <div id="variations-loading" class="text-center py-4" style="display: none;">
                            <div class="spinner-border text-success" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <p class="mt-2 text-muted">Loading variations...</p>
                        </div>
                        
                        <!-- Empty State -->
                        <div id="variations-empty" class="text-center py-4" style="display: none;">
                            <i class="mdi mdi-format-list-bulleted text-muted" style="font-size: 3rem; opacity: 0.5;"></i>
                            <h6 class="text-muted">No Variations Found</h6>
                            <p class="text-muted">Add variation types like Size, Color, etc. to allow customers to choose options.</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close"></i> Close
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Category Management Modal -->
<div class="modal fade" id="categoryModal" tabindex="-1" role="dialog" aria-labelledby="categoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-secondary text-white">
                <div class="d-flex align-items-center">
                    <div class="bg-white bg-opacity-20 rounded p-2 me-3">
                        <i class="mdi mdi-folder-multiple text-white"></i>
                    </div>
                    <div>
                        <h4 class="modal-title text-white mb-0">Manage Categories</h4>
                        <p class="small mb-0 text-white-50">Add, edit, and organize product categories</p>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body">
                <!-- Two-Column Layout: Add Form (Left) + Categories List (Right) -->
                <div class="row">
                    <!-- Left Column - Add Category Form -->
                    <div class="col-lg-4 col-md-5">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-primary text-white py-2">
                                <h6 class="mb-0">
                                    <i class="mdi mdi-plus-circle me-2"></i>Add New Category
                                </h6>
                            </div>
                            <div class="card-body">
                                <form id="addCategoryForm">
                                    <div class="form-group mb-3">
                                        <label class="form-label">Category Name <span class="text-danger">*</span></label>
                                        <input type="text" id="category-name" required class="form-control" placeholder="e.g., Uniforms, P.E. Wear">
                                        <div class="invalid-feedback"></div>
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="form-label">Description</label>
                                        <textarea id="category-description" class="form-control" rows="2" placeholder="Brief category description (optional)"></textarea>
                                    </div>
                                    <div class="d-grid gap-2">
                                        <button type="button" class="btn btn-primary" onclick="saveCategory()">
                                            <i class="mdi mdi-content-save me-1"></i> Add Category
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="clearCategoryForm()">
                                            <i class="mdi mdi-close me-1"></i> Clear Form
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Right Column - Categories List -->
                    <div class="col-lg-8 col-md-7">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">
                                    <i class="mdi mdi-format-list-bulleted text-secondary me-2"></i>Existing Categories
                                </h6>
                                <span class="badge bg-secondary" id="category-count-badge">0 categories</span>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                                    <table class="table table-hover table-striped mb-0">
                                        <thead class="table-light sticky-top">
                                            <tr>
                                                <th style="min-width: 150px;">Category Name</th>
                                                <th style="min-width: 200px;">Description</th>
                                                <th class="text-center" style="width: 80px;">Products</th>
                                                <th style="width: 100px;">Created</th>
                                                <th class="text-center" style="width: 100px;">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="categories-tbody">
                                            <!-- Categories will be loaded here -->
                                        </tbody>
                                    </table>
                                </div>
                                
                                <!-- Loading State -->
                                <div id="categories-loading" class="text-center py-4" style="display: none;">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="visually-hidden">Loading...</span>
                                    </div>
                                    <p class="mt-2 text-muted mb-0">Loading categories...</p>
                                </div>
                        
                                <!-- Empty State -->
                                <div id="categories-empty" class="text-center py-4" style="display: none;">
                                    <i class="mdi mdi-folder-open text-muted" style="font-size: 3rem; opacity: 0.5;"></i>
                                    <h6 class="text-muted">No Categories Found</h6>
                                    <p class="text-muted mb-0">Add your first category using the form.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close"></i> Close
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Cards - Simplified Inventory Overview -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 col-sm-6 mb-3">
        <div class="card inventory-stats-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
            <div class="card-body text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-white-50 mb-1">Total Products</h6>
                        <h3 class="text-white mb-0" id="total-products">0</h3>
                    </div>
                    <div class="opacity-75">
                        <i class="mdi mdi-package-variant" style="font-size: 2rem;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 col-sm-6 mb-3">
        <div class="card inventory-stats-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
            <div class="card-body text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-white-50 mb-1">Low Stock</h6>
                        <h3 class="text-white mb-0" id="low-stock">0</h3>
                    </div>
                    <div class="opacity-75">
                        <i class="mdi mdi-alert-triangle" style="font-size: 2rem;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 col-sm-6 mb-3">
        <div class="card inventory-stats-card" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
            <div class="card-body text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-white-50 mb-1">Out of Stock</h6>
                        <h3 class="text-white mb-0" id="out-of-stock">0</h3>
                    </div>
                    <div class="opacity-75">
                        <i class="mdi mdi-close-circle" style="font-size: 2rem;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 col-sm-6 mb-3">
        <div class="card inventory-stats-card" style="background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);">
            <div class="card-body text-dark">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-1">Inventory Value</h6>
                        <h3 class="text-dark mb-0" id="inventory-value">₱0</h3>
                    </div>
                    <div class="opacity-75">
                        <i class="mdi mdi-chart-line text-success" style="font-size: 2rem;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Inventory Table -->
<div class="row">
    <div class="col-12">
        <div class="card inventory-card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="card-title mb-0">Inventory Items</h4>
                    <div class="d-flex gap-2">
                        <input type="text" id="search-input" class="form-control form-control-sm" placeholder="Search products..." style="width: 250px;">
                        <select id="category-filter" class="form-select form-select-sm" style="width: 150px;">
                            <option value="">All Categories</option>
                        </select>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="inventory-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>SKU</th>
                                <th>Category</th>
                                <th>Stock</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="inventory-tbody">
                            <!-- Products will be loaded here -->
                        </tbody>
                    </table>
                </div>
                
                <!-- Loading State -->
                <div id="loading-state" class="loading-spinner" style="display: none;">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
                
                <!-- Empty State -->
                <div id="empty-state" class="empty-state" style="display: none;">
                    <i class="mdi mdi-package-variant-closed"></i>
                    <h5>No Products Found</h5>
                    <p>Add products to your inventory to see them here.</p>
                    <button class="btn btn-primary" onclick="openAddProductModal()">
                        <i class="mdi mdi-plus"></i> Add Product
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Product Modal - OPTIMIZED with Variations Toggle -->
<div class="modal fade" id="addProductModal" tabindex="-1" role="dialog" aria-labelledby="addProductModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <div class="d-flex align-items-center">
                    <div class="bg-white bg-opacity-20 rounded p-2 me-3">
                        <i class="mdi mdi-plus text-white"></i>
                    </div>
                    <div>
                        <h4 class="modal-title text-white mb-0">Add New Product</h4>
                        <p class="small mb-0 text-white-50">Create a new product for inventory</p>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body">
                <form id="addProductForm" enctype="multipart/form-data">
                    <div class="row">
                        <!-- Left Column - Product Details -->
                        <div class="col-md-8">
                            <!-- Basic Info Section -->
                            <div class="card border-0 shadow-sm mb-3">
                                <div class="card-header bg-light py-2">
                                    <h6 class="mb-0"><i class="mdi mdi-information-outline text-primary me-2"></i>Basic Information</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-8">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Product Name <span class="text-danger">*</span></label>
                                                <input type="text" name="name" id="product-name" required class="form-control" placeholder="e.g., School Uniform, P.E. Uniform">
                                                <div class="invalid-feedback"></div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group mb-3">
                                                <label class="form-label">SKU <span class="badge bg-secondary">Optional</span></label>
                                                <input type="text" name="sku" id="product-sku" class="form-control" placeholder="Auto-generated">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group mb-3">
                                        <label class="form-label">Description <span class="text-danger">*</span></label>
                                        <textarea name="description" id="product-description" required class="form-control" rows="2" placeholder="Brief product description"></textarea>
                                        <div class="invalid-feedback"></div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group mb-0">
                                                <label class="form-label">Category <span class="text-danger">*</span></label>
                                                <select name="category_id" id="product-category" required class="form-control">
                                                    <option value="">Select Category</option>
                                                </select>
                                                <div class="invalid-feedback"></div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group mb-0">
                                                <label class="form-label">Initial Stock <span class="text-danger">*</span></label>
                                                <input type="number" name="stock" id="product-stock" required class="form-control" min="0" placeholder="0">
                                                <div class="invalid-feedback"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Pricing Section - Hidden when variations enabled -->
                            <div class="card border-0 shadow-sm mb-3" id="base-pricing-section">
                                <div class="card-header bg-light py-2">
                                    <h6 class="mb-0"><i class="mdi mdi-currency-php text-success me-2"></i>Pricing</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group mb-0">
                                                <label class="form-label">Cost Price</label>
                                                <div class="input-group">
                                                    <span class="input-group-text">₱</span>
                                                    <input type="number" name="cost_price" id="product-cost-price" class="form-control" step="0.01" min="0" placeholder="0.00">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group mb-0">
                                                <label class="form-label">Selling Price <span class="text-danger">*</span></label>
                                                <div class="input-group">
                                                    <span class="input-group-text">₱</span>
                                                    <input type="number" name="price" id="product-price" required class="form-control" step="0.01" min="0" placeholder="0.00">
                                                </div>
                                                <div class="invalid-feedback"></div>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group mb-0">
                                                <label class="form-label">Profit Preview</label>
                                                <div class="form-control-plaintext">
                                                    <span id="add-profit-preview" class="badge bg-success fs-6">₱0.00</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- VARIATIONS TOGGLE SECTION - OPTIMIZED! -->
                            <div class="card border-0 shadow-sm mb-3 variation-toggle-card" id="variation-toggle-card">
                                <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center">
                                    <h6 class="mb-0">
                                        <i class="mdi mdi-format-list-bulleted text-warning me-2"></i>Product Variations
                                    </h6>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input variation-toggle-switch" type="checkbox" id="has-variations-toggle" name="has_variations">
                                        <label class="form-check-label small" for="has-variations-toggle">Enable Variations</label>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <!-- Variation Info (shown when toggle is OFF) -->
                                    <div id="variation-info-section">
                                        <div class="text-center py-2">
                                            <i class="mdi mdi-information-outline text-muted" style="font-size: 2rem;"></i>
                                            <p class="text-muted mb-0 small">
                                                Enable variations if this product has different options like <strong>Size</strong>, <strong>Color</strong>, or <strong>Type</strong>.
                                            </p>
                                        </div>
                                    </div>
                                    
                                    <!-- Variation Configuration (shown when toggle is ON) -->
                                    <div id="variation-config-section" style="display: none;">
                                        <div class="alert alert-info py-2 mb-3">
                                            <i class="mdi mdi-lightbulb me-1"></i>
                                            <small><strong>Note:</strong> When variations are enabled, pricing is set per option below. Each option (e.g., Male, Female) has its own Cost Price and Selling Price.</small>
                                        </div>
                                        
                                        <!-- Quick Preset Buttons -->
                                        <div class="mb-3">
                                            <label class="form-label small fw-bold">Select ONE Variation Type:</label>
                                            <div id="variation-presets">
                                                <button type="button" class="btn btn-outline-primary btn-sm variation-preset-btn" onclick="addVariationPreset('Size')">
                                                    <i class="mdi mdi-ruler"></i> Size
                                                </button>
                                                <button type="button" class="btn btn-outline-primary btn-sm variation-preset-btn" onclick="addVariationPreset('Color')">
                                                    <i class="mdi mdi-palette"></i> Color
                                                </button>
                                                <button type="button" class="btn btn-outline-primary btn-sm variation-preset-btn" onclick="addVariationPreset('Type')">
                                                    <i class="mdi mdi-shape"></i> Type
                                                </button>
                                                <button type="button" class="btn btn-outline-primary btn-sm variation-preset-btn" onclick="addVariationPreset('Gender')">
                                                    <i class="mdi mdi-human-male-female"></i> Gender
                                                </button>
                                                <button type="button" class="btn btn-outline-primary btn-sm variation-preset-btn" onclick="addVariationPreset('Material')">
                                                    <i class="mdi mdi-texture"></i> Material
                                                </button>
                                            </div>
                                        </div>
                                        
                                        <!-- Custom Variation Input -->
                                        <div class="mb-3">
                                            <label class="form-label small fw-bold">Or add custom:</label>
                                            <div class="input-group input-group-sm">
                                                <input type="text" id="custom-variation-input" class="form-control" placeholder="e.g., Style, Pattern, Length">
                                                <button type="button" class="btn btn-success" onclick="addCustomVariation()">
                                                    <i class="mdi mdi-plus"></i> Add
                                                </button>
                                            </div>
                                        </div>
                                        
                                        <!-- Selected Variation Type Display -->
                                        <div id="selected-variations-container" class="mb-3">
                                            <label class="form-label small fw-bold">Selected Variation Type:</label>
                                            <div id="selected-variations-tags" class="d-flex flex-wrap">
                                                <span class="text-muted small" id="no-variations-msg">No variation type selected</span>
                                            </div>
                                            <!-- Hidden input to store selected variations -->
                                            <input type="hidden" name="variation_types" id="variation-types-input" value="[]">
                                        </div>
                                        
                                        <!-- VARIATION OPTIONS WITH PRICING - NEW! -->
                                        <div id="variation-options-section" style="display: none;">
                                            <hr class="my-3">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <label class="form-label small fw-bold mb-0">
                                                    <i class="mdi mdi-playlist-plus text-primary me-1"></i>
                                                    Add Variation Options with Pricing:
                                                </label>
                                                <button type="button" class="btn btn-primary btn-sm" onclick="addNewVariationOption()">
                                                    <i class="mdi mdi-plus"></i> Add Option
                                                </button>
                                            </div>
                                            
                                            <!-- Options List Container -->
                                            <div id="variation-options-list" class="border rounded p-2 bg-light">
                                                <div class="text-center text-muted py-3" id="no-options-placeholder">
                                                    <i class="mdi mdi-information-outline"></i>
                                                    <small>Click "Add Option" to add variation options with pricing</small>
                                                </div>
                                            </div>
                                            
                                            <!-- Summary -->
                                            <div id="variation-options-summary" class="mt-2" style="display: none;">
                                                <div class="d-flex justify-content-between small">
                                                    <span class="text-muted"><i class="mdi mdi-counter"></i> Total Options: <strong id="total-options-count">0</strong></span>
                                                    <span class="text-success"><i class="mdi mdi-currency-php"></i> Avg Profit: <strong id="avg-option-profit">₱0.00</strong></span>
                                                </div>
                                            </div>
                                            
                                            <!-- Hidden field for variation options data -->
                                            <input type="hidden" name="variation_options_data" id="variation-options-data" value="[]">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Right Column - Images Upload -->
                        <div class="col-md-4">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-light py-2">
                                    <h6 class="mb-0"><i class="mdi mdi-image-multiple text-info me-2"></i>Product Images</h6>
                                </div>
                                <div class="card-body">
                                    <!-- Drag & Drop Upload Zone -->
                                    <div class="upload-dropzone mb-3" id="upload-dropzone" onclick="document.getElementById('product-images').click()">
                                        <div id="upload-placeholder">
                                            <i class="mdi mdi-cloud-upload text-primary" style="font-size: 3rem;"></i>
                                            <p class="text-muted mb-1"><strong>Click or drag images here</strong></p>
                                            <small class="text-muted">Max 5 images • 2MB each • JPG, PNG, GIF</small>
                                        </div>
                                        
                                        <!-- Selected Images Grid -->
                                        <div id="selected-images-grid" class="row g-2" style="display: none;"></div>
                                    </div>
                                    
                                    <input type="file" name="images[]" id="product-images" class="d-none" 
                                           accept="image/*" multiple>
                                    
                                    <!-- Image Count Indicator -->
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted"><span id="image-count">0</span>/5 images</small>
                                        <button type="button" class="btn btn-outline-danger btn-sm" id="clear-images-btn" style="display: none;" onclick="clearAllImages()">
                                            <i class="mdi mdi-delete"></i> Clear All
                                        </button>
                                    </div>
                                    
                                    <!-- Image Upload Progress -->
                                    <div id="upload-progress" class="mt-2" style="display: none;">
                                        <div class="progress">
                                            <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%"></div>
                                        </div>
                                        <small class="text-muted">Uploading images...</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close"></i> Cancel
                </button>
                <button type="button" class="btn btn-primary" onclick="saveProduct()" id="save-product-btn">
                    <i class="mdi mdi-content-save"></i> Save Product
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Simplified Stock Update Modal -->
<div class="modal fade" id="stockUpdateModal" tabindex="-1" role="dialog" aria-labelledby="stockUpdateModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <div class="d-flex align-items-center">
                    <div class="bg-white bg-opacity-20 rounded p-2 me-3">
                        <i class="mdi mdi-package-variant text-white"></i>
                    </div>
                    <div>
                        <h4 class="modal-title text-white mb-0">Update Stock</h4>
                        <p class="small mb-0 text-white-50">Modify current stock level</p>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body">
                <form id="stockUpdateForm">
                    <input type="hidden" id="stock-product-id">
                    <input type="hidden" id="stock-has-variations">
                    
                    <div class="row">
                        <!-- Left Column - Product Info & Simple Stock -->
                        <div class="col-lg-5">
                            <!-- Product Info Card -->
                            <div class="card border-0 shadow-sm mb-3">
                                <div class="card-header bg-light py-2">
                                    <h6 class="mb-0"><i class="mdi mdi-cube-outline text-info me-2"></i>Product Info</h6>
                                </div>
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <img id="stock-product-image" src="#" alt="Product" class="me-3" style="width: 80px; height: 80px; border-radius: 8px; object-fit: cover; border: 2px solid #e9ecef;">
                                        <div>
                                            <h5 id="stock-product-name" class="mb-1">Product Name</h5>
                                            <p id="stock-product-sku" class="text-muted mb-0"><i class="mdi mdi-barcode me-1"></i>SKU: -</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Simple Stock Edit (for products without variations) -->
                            <div id="simple-stock-container">
                                <div class="card border-0 shadow-sm">
                                    <div class="card-header bg-info text-white py-2">
                                        <h6 class="mb-0"><i class="mdi mdi-counter me-2"></i>Update Stock Quantity</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="form-group mb-3">
                                            <label class="form-label fw-bold">New Stock Level <span class="text-danger">*</span></label>
                                            <input type="number" id="current-stock-edit" required class="form-control form-control-lg" min="0" placeholder="Enter quantity">
                                            <small class="form-text text-muted">Enter the new total stock quantity</small>
                                            <div class="invalid-feedback"></div>
                                        </div>
                                        
                                        <!-- Stock Status Display -->
                                        <div class="form-group mb-0">
                                            <label class="form-label">Stock Status Preview</label>
                                            <div id="stock-status-display" class="p-2 bg-light rounded">
                                                <span class="badge bg-secondary">Enter stock to see status</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Right Column - Variation Stock Edit -->
                        <div class="col-lg-7">
                            <!-- Variation Stock Edit (for products with variations) -->
                            <div id="variation-stock-container" style="display: none;">
                                <div class="card border-0 shadow-sm h-100">
                                    <div class="card-header bg-warning py-2">
                                        <h6 class="mb-0"><i class="mdi mdi-format-list-checks me-2"></i>Variation Stock Levels</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="alert alert-info py-2 mb-3">
                                            <i class="mdi mdi-information me-2"></i>
                                            <strong>Product with Variations:</strong> Update stock for each variation below.
                                        </div>
                                        
                                        <!-- Base Stock (optional) -->
                                        <div class="form-group mb-3">
                                            <label class="form-label">Base Stock <span class="badge bg-secondary">Optional</span></label>
                                            <input type="number" id="base-stock-edit" class="form-control" min="0" placeholder="Base stock level">
                                        </div>
                                        
                                        <!-- Variations List -->
                                        <div id="variation-stocks-list" class="border rounded p-2" style="max-height: 300px; overflow-y: auto;">
                                            <!-- Variation stock inputs will be dynamically loaded here -->
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Quick Stock Tips (shown when no variations) -->
                            <div id="stock-tips-container" class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-light py-2">
                                    <h6 class="mb-0"><i class="mdi mdi-lightbulb-outline text-warning me-2"></i>Stock Management Tips</h6>
                                </div>
                                <div class="card-body">
                                    <ul class="list-unstyled mb-0">
                                        <li class="mb-2"><i class="mdi mdi-check-circle text-success me-2"></i>Keep stock above 10 units to avoid low-stock alerts</li>
                                        <li class="mb-2"><i class="mdi mdi-check-circle text-success me-2"></i>Update stock immediately after receiving shipments</li>
                                        <li class="mb-2"><i class="mdi mdi-check-circle text-success me-2"></i>Monitor products with variations individually</li>
                                        <li class="mb-0"><i class="mdi mdi-alert-circle text-warning me-2"></i>Out of stock products will be hidden from customers</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close"></i> Cancel
                </button>
                <button type="button" class="btn btn-info" onclick="updateSimpleStock()">
                    <i class="mdi mdi-content-save"></i> Update Stock
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Product Modal - OPTIMIZED to match Add Product Modal -->
<div class="modal fade" id="editProductModal" tabindex="-1" role="dialog" aria-labelledby="editProductModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <div class="d-flex align-items-center">
                    <div class="bg-white bg-opacity-20 rounded p-2 me-3">
                        <i class="mdi mdi-pencil text-white"></i>
                    </div>
                    <div>
                        <h4 class="modal-title text-white mb-0">Edit Product</h4>
                        <p class="small mb-0 text-white-50" id="edit-product-subtitle">Update product details, pricing, and images</p>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body">
                <form id="editProductForm" enctype="multipart/form-data">
                    <input type="hidden" id="edit-product-id" name="id">
                    <input type="hidden" id="edit-has-variations" value="0">
                    
                    <div class="row">
                        <!-- Left Column - Basic Info & Category -->
                        <div class="col-lg-4 col-md-6">
                            <!-- Basic Info Section -->
                            <div class="card border-0 shadow-sm mb-3">
                                <div class="card-header bg-primary text-white py-2">
                                    <h6 class="mb-0"><i class="mdi mdi-information-outline me-2"></i>Basic Information</h6>
                                </div>
                                <div class="card-body">
                                    <div class="form-group mb-3">
                                        <label class="form-label">Product Name <span class="text-danger">*</span></label>
                                        <input type="text" name="name" id="edit-product-name" class="form-control" placeholder="Enter product name">
                                        <div class="invalid-feedback"></div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">SKU</label>
                                                <input type="text" name="sku" id="edit-product-sku" class="form-control form-control-sm" placeholder="Auto" readonly>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Category</label>
                                                <select name="category_id" id="edit-product-category" class="form-control form-control-sm">
                                                    <option value="">Select</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group mb-0">
                                        <label class="form-label">Description</label>
                                        <textarea name="description" id="edit-product-description" class="form-control" rows="3" placeholder="Product description"></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Middle Column - Pricing & Stock -->
                        <div class="col-lg-4 col-md-6">
                            <!-- Pricing Section -->
                            <div class="card border-0 shadow-sm mb-3" id="edit-base-pricing-section">
                                <div class="card-header bg-success text-white py-2">
                                    <h6 class="mb-0"><i class="mdi mdi-currency-php me-2"></i>Pricing & Stock</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Cost Price <span class="text-danger">*</span></label>
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text">₱</span>
                                                    <input type="number" name="cost_price" id="edit-product-cost" required class="form-control" step="0.01" min="0" placeholder="0.00">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Sell Price <span class="text-danger">*</span></label>
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text">₱</span>
                                                    <input type="number" name="price" id="edit-selling-price" required class="form-control" step="0.01" min="0" placeholder="0.00">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-6">
                                            <div class="form-group mb-3" id="edit-stock-group">
                                                <label class="form-label">Stock Qty</label>
                                                <input type="number" name="stock" id="edit-initial-stock" class="form-control form-control-sm" min="0" placeholder="Qty">
                                                <small class="form-text text-muted">Leave empty to keep</small>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Profit</label>
                                                <div class="pt-1">
                                                    <span id="edit-profit-display" class="badge bg-success fs-6">₱0.00</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Quick Calculator -->
                                    <div class="border-top pt-3">
                                        <small class="text-muted d-block mb-2"><i class="mdi mdi-calculator me-1"></i>Margin Calculator</small>
                                        <div class="d-flex gap-2">
                                            <button type="button" class="btn btn-outline-secondary btn-sm flex-fill" onclick="setEditMargin(10)">+10%</button>
                                            <button type="button" class="btn btn-outline-secondary btn-sm flex-fill" onclick="setEditMargin(20)">+20%</button>
                                            <button type="button" class="btn btn-outline-secondary btn-sm flex-fill" onclick="setEditMargin(30)">+30%</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Variations Notice Section -->
                            <div class="card border-0 shadow-sm mb-3" id="edit-variations-notice" style="display: none;">
                                <div class="card-header bg-warning py-2">
                                    <h6 class="mb-0"><i class="mdi mdi-format-list-bulleted me-2"></i>Variations</h6>
                                </div>
                                <div class="card-body py-2">
                                    <p class="small text-muted mb-2">
                                        <i class="mdi mdi-information me-1"></i>Pricing & stock managed per variation.
                                    </p>
                                    <div id="edit-variations-summary" class="small">
                                        <!-- Variations summary will be loaded here -->
                                    </div>
                                    <button type="button" class="btn btn-warning btn-sm w-100 mt-2" onclick="openVariationsFromEdit()">
                                        <i class="mdi mdi-cog me-1"></i> Manage Variations
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Right Column - Images -->
                        <div class="col-lg-4 col-md-12">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-info text-white py-2">
                                    <h6 class="mb-0"><i class="mdi mdi-image-multiple me-2"></i>Product Images</h6>
                                </div>
                                <div class="card-body">
                                    <!-- Current Images Display -->
                                    <div id="edit-current-images" class="mb-3">
                                        <label class="form-label small text-muted mb-1">Current Images</label>
                                        <div id="edit-images-grid" class="row g-1">
                                            <!-- Current images will be loaded here -->
                                        </div>
                                        <div id="edit-no-images-msg" class="text-center text-muted py-2" style="display: none;">
                                            <i class="mdi mdi-image-off" style="font-size: 1.5rem; opacity: 0.5;"></i>
                                            <p class="small mb-0">No images</p>
                                        </div>
                                    </div>
                                    
                                    <!-- Drag & Drop Upload Zone -->
                                    <div class="upload-dropzone mb-2 py-3" id="edit-upload-dropzone" onclick="document.getElementById('edit-product-images').click()" style="border: 2px dashed #dee2e6; border-radius: 8px; cursor: pointer; transition: all 0.2s;">
                                        <div id="edit-upload-placeholder" class="text-center">
                                            <i class="mdi mdi-cloud-upload text-success" style="font-size: 2rem;"></i>
                                            <p class="text-muted mb-0 small"><strong>Add Images</strong></p>
                                            <small class="text-muted">Max 5 • 2MB each</small>
                                        </div>
                                    </div>
                                    
                                    <input type="file" name="new_images[]" id="edit-product-images" class="d-none" 
                                           accept="image/jpeg,image/png,image/jpg,image/webp,image/gif" multiple>
                                    
                                    <!-- New Images Preview -->
                                    <div id="edit-new-images-preview" class="row g-1" style="display: none;"></div>
                                    
                                    <!-- Image Count & Clear -->
                                    <div class="d-flex justify-content-between align-items-center mt-2">
                                        <small class="text-muted"><i class="mdi mdi-image me-1"></i><span id="edit-image-count">0</span>/5</small>
                                        <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2" id="edit-clear-new-images-btn" style="display: none;" onclick="clearEditNewImages()">
                                            <i class="mdi mdi-delete"></i> Clear
                                        </button>
                                    </div>
                                    
                                    <!-- Warning -->
                                    <div id="edit-image-count-warning" class="alert alert-warning mt-2 py-1 mb-0" style="display: none;">
                                        <small><i class="mdi mdi-alert"></i> Max 5 images</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-outline-warning btn-sm" onclick="openVariationsFromEdit()" id="edit-manage-variations-btn" style="display: none;">
                    <i class="mdi mdi-format-list-bulleted"></i> Variations
                </button>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
                    <i class="mdi mdi-close"></i> Cancel
                </button>
                <button type="button" class="btn btn-success" onclick="saveEditedProduct()" id="edit-save-btn">
                    <i class="mdi mdi-content-save"></i> Save Changes
                </button>
            </div>
        </div>
    </div>
</div>
<!-- Delete Confirmation Modal - Bootstrap Modal replacing confirm()/prompt() dialogs -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1" role="dialog" aria-labelledby="deleteConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <div class="d-flex align-items-center">
                    <div class="bg-white bg-opacity-20 rounded p-2 me-3">
                        <i class="mdi mdi-delete-alert text-white" style="font-size: 1.5rem;"></i>
                    </div>
                    <div>
                        <h5 class="modal-title text-white mb-0" id="deleteConfirmModalLabel">Confirm Deletion</h5>
                        <p class="small mb-0 text-white-50" id="deleteModalSubtitle">This action cannot be undone</p>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <!-- Warning Icon -->
                <div class="text-center mb-3">
                    <i class="mdi mdi-alert-circle text-danger" style="font-size: 4rem;"></i>
                </div>
                
                <!-- Delete Message -->
                <div class="text-center mb-4">
                    <h5 id="deleteConfirmTitle">Are you sure?</h5>
                    <p class="text-muted" id="deleteConfirmMessage">This will permanently delete the item.</p>
                </div>
                
                <!-- Additional Warning for Products -->
                <div id="deleteWarningInfo" class="alert alert-warning" style="display: none;">
                    <i class="mdi mdi-information me-2"></i>
                    <span id="deleteWarningText">This action will permanently remove all associated data.</span>
                </div>
                
                <!-- Type DELETE Confirmation -->
                <div id="deleteTypeConfirmSection" style="display: none;">
                    <div class="alert alert-danger">
                        <i class="mdi mdi-shield-alert me-2"></i>
                        <strong>Extra confirmation required:</strong>
                        <p class="mb-2">Type <code class="bg-dark text-white px-2 py-1 rounded">DELETE</code> below to confirm this action:</p>
                        <input type="text" id="deleteTypeConfirmInput" class="form-control" placeholder="Type DELETE to confirm">
                        <div id="deleteTypeConfirmError" class="text-danger small mt-1" style="display: none;">
                            <i class="mdi mdi-alert-circle me-1"></i>Please type DELETE exactly to confirm
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close"></i> Cancel
                </button>
                <button type="button" class="btn btn-danger" id="deleteConfirmBtn" onclick="executeDelete()">
                    <i class="mdi mdi-delete"></i> Delete
                </button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script>
// Simple Inventory Management with Vanilla JavaScript
console.log('📦 Simple Inventory Management loaded');

// ============================================
// DELETE CONFIRMATION MODAL SYSTEM
// ============================================
let pendingDeleteAction = null;
let deleteRequiresTyping = false;

/**
 * Show delete confirmation modal
 * @param {Object} options - Configuration options
 * @param {string} options.title - Modal title (e.g., "Delete Product")
 * @param {string} options.message - Confirmation message
 * @param {string} options.itemName - Name of item being deleted
 * @param {string} options.warningText - Additional warning text (optional)
 * @param {boolean} options.requireTyping - Whether to require typing DELETE (for critical actions)
 * @param {Function} options.onConfirm - Callback function when confirmed
 */
function showDeleteConfirmModal(options) {
    const modal = document.getElementById('deleteConfirmModal');
    const titleEl = document.getElementById('deleteConfirmTitle');
    const messageEl = document.getElementById('deleteConfirmMessage');
    const warningInfo = document.getElementById('deleteWarningInfo');
    const warningText = document.getElementById('deleteWarningText');
    const typeConfirmSection = document.getElementById('deleteTypeConfirmSection');
    const typeConfirmInput = document.getElementById('deleteTypeConfirmInput');
    const typeConfirmError = document.getElementById('deleteTypeConfirmError');
    const modalLabel = document.getElementById('deleteConfirmModalLabel');
    const modalSubtitle = document.getElementById('deleteModalSubtitle');
    
    // Reset modal state
    if (typeConfirmInput) typeConfirmInput.value = '';
    if (typeConfirmError) typeConfirmError.style.display = 'none';
    
    // Set modal content
    if (modalLabel) modalLabel.textContent = options.title || 'Confirm Deletion';
    if (modalSubtitle) modalSubtitle.textContent = options.subtitle || 'This action cannot be undone';
    if (titleEl) titleEl.innerHTML = `Delete "${options.itemName || 'this item'}"?`;
    if (messageEl) messageEl.textContent = options.message || 'This will permanently delete the item.';
    
    // Show/hide warning section
    if (warningInfo && warningText) {
        if (options.warningText) {
            warningText.textContent = options.warningText;
            warningInfo.style.display = 'block';
        } else {
            warningInfo.style.display = 'none';
        }
    }
    
    // Show/hide typing confirmation
    deleteRequiresTyping = options.requireTyping || false;
    if (typeConfirmSection) {
        typeConfirmSection.style.display = deleteRequiresTyping ? 'block' : 'none';
    }
    
    // Store the callback
    pendingDeleteAction = options.onConfirm;
    
    // Show modal
    const bsModal = new bootstrap.Modal(modal);
    bsModal.show();
    
    // Focus on input if typing required
    if (deleteRequiresTyping && typeConfirmInput) {
        setTimeout(() => typeConfirmInput.focus(), 300);
    }
}

/**
 * Execute the pending delete action
 */
function executeDelete() {
    const typeConfirmInput = document.getElementById('deleteTypeConfirmInput');
    const typeConfirmError = document.getElementById('deleteTypeConfirmError');
    
    // Check typing confirmation if required
    if (deleteRequiresTyping) {
        const typedValue = typeConfirmInput ? typeConfirmInput.value.trim() : '';
        if (typedValue !== 'DELETE') {
            if (typeConfirmError) typeConfirmError.style.display = 'block';
            if (typeConfirmInput) {
                typeConfirmInput.classList.add('is-invalid');
                typeConfirmInput.focus();
            }
            return;
        }
    }
    
    // Hide modal
    const modal = bootstrap.Modal.getInstance(document.getElementById('deleteConfirmModal'));
    if (modal) modal.hide();
    
    // Execute callback
    if (typeof pendingDeleteAction === 'function') {
        pendingDeleteAction();
    }
    
    // Reset state
    pendingDeleteAction = null;
    deleteRequiresTyping = false;
}

// Listen for Enter key in typing confirmation input
document.addEventListener('DOMContentLoaded', function() {
    const typeConfirmInput = document.getElementById('deleteTypeConfirmInput');
    if (typeConfirmInput) {
        typeConfirmInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                executeDelete();
            }
        });
        
        // Clear error styling on input
        typeConfirmInput.addEventListener('input', function() {
            this.classList.remove('is-invalid');
            const typeConfirmError = document.getElementById('deleteTypeConfirmError');
            if (typeConfirmError) typeConfirmError.style.display = 'none';
        });
    }
});

let inventoryData = [];
let filteredData = [];
let currentSearch = '';
let currentCategory = '';

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Initializing Simple Inventory Management');
    loadInventoryStats();
    loadInventoryData();
    loadProductCategories();
    setupEventListeners();
});

// Category Products Dropdown Toggle
function toggleProductsDropdown(dropdownId) {
    // Close all other dropdowns first
    document.querySelectorAll('.dropdown-menu').forEach(dropdown => {
        if (dropdown.id !== dropdownId) {
            dropdown.style.display = 'none';
        }
    });
    
    // Toggle the target dropdown
    const dropdown = document.getElementById(dropdownId);
    
    if (dropdown) {
        const isVisible = dropdown.style.display === 'block';
        
        if (isVisible) {
            dropdown.style.display = 'none';
        } else {
            // Force all styles to ensure pure white background
            dropdown.style.cssText = `
                display: block !important;
                position: absolute !important;
                top: 100% !important;
                left: 0 !important;
                z-index: 1065 !important;
                min-width: 300px !important;
                max-height: 200px !important;
                overflow-y: auto !important;
                box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
                border: 1px solid #dee2e6 !important;
                border-radius: 0.375rem !important;
                background: white !important;
                background-color: white !important;
                background-image: none !important;
                opacity: 1 !important;
            `;
            
            // Force background on all child elements
            const allChildren = dropdown.querySelectorAll('*');
            allChildren.forEach(child => {
                if (child.classList.contains('dropdown-header')) {
                    child.style.cssText += 'background: #f8f9fa !important; background-color: #f8f9fa !important; background-image: none !important;';
                } else {
                    child.style.cssText += 'background: white !important; background-color: white !important; background-image: none !important;';
                }
            });
        }
    }
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(event) {
    // Don't close if clicking on a dropdown button or inside a dropdown
    if (!event.target.closest('.position-relative') && !event.target.closest('.dropdown-menu')) {
        document.querySelectorAll('.dropdown-menu').forEach(dropdown => {
            dropdown.style.display = 'none';
        });
    }
});

// Also close dropdowns when modal is scrolled or closed
document.addEventListener('scroll', function() {
    document.querySelectorAll('.dropdown-menu').forEach(dropdown => {
        dropdown.style.display = 'none';
    });
}, true);

// Close dropdowns when window is resized
window.addEventListener('resize', function() {
    document.querySelectorAll('.dropdown-menu').forEach(dropdown => {
        dropdown.style.display = 'none';
    });
});

// Load inventory statistics - simplified version
function loadInventoryStats() {
    fetch('<?= base_url("admin/inventory/stats") ?>', {
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('total-products').textContent = data.total_products || '0';
            document.getElementById('low-stock').textContent = data.low_stock_count || '0';
            document.getElementById('out-of-stock').textContent = data.out_of_stock_count || '0';
            document.getElementById('inventory-value').textContent = data.total_value ? `₱${data.total_value}` : '₱0';
        }
    })
    .catch(error => {
        console.error('Stats loading error:', error);
        showAlert('error', 'Failed to load inventory statistics');
    });
}

// Load inventory data
function loadInventoryData() {
    showLoading();
    
    fetch('<?= base_url("admin/inventory/data") ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            page: 1,
            search: currentSearch,
            category: currentCategory,
            status: ''
        })
    })
    .then(response => response.json())
    .then(data => {
        console.log('📈 Inventory data received:', data);
        if (data.success) {
            inventoryData = data.inventory || [];
            filterAndDisplayData();
        } else {
            console.error('Failed to load inventory:', data.message);
            showAlert('error', data.message || 'Failed to load inventory data');
            showEmptyState();
        }
    })
    .catch(error => {
        console.error('Inventory loading error:', error);
        showAlert('error', 'Failed to load inventory data');
        showEmptyState();
    })
    .finally(() => {
        hideLoading();
    });
}

// Load product categories
function loadProductCategories() {
    fetch('<?= base_url("admin/inventory/categories") ?>', {
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            populateCategoryDropdowns(data.categories);
        }
    })
    .catch(error => {
        console.log('Failed to load categories, using fallback');
        // Fallback categories
        const fallbackCategories = [
            { id: 1, name: 'Uniforms' },
            { id: 2, name: 'Accessories' },
            { id: 3, name: 'Equipment' },
            { id: 4, name: 'Merchandise' }
        ];
        populateCategoryDropdowns(fallbackCategories);
    });
}

// Populate category dropdowns
function populateCategoryDropdowns(categories) {
    const categoryFilter = document.getElementById('category-filter');
    const productCategory = document.getElementById('product-category');
    const editProductCategory = document.getElementById('edit-product-category');
    
    categories.forEach(category => {
        if (categoryFilter) {
            const option = document.createElement('option');
            option.value = category.id;
            option.textContent = category.name;
            categoryFilter.appendChild(option);
        }
        
        if (productCategory) {
            const option = document.createElement('option');
            option.value = category.id;
            option.textContent = category.name;
            productCategory.appendChild(option);
        }
        
        if (editProductCategory) {
            const option = document.createElement('option');
            option.value = category.id;
            option.textContent = category.name;
            editProductCategory.appendChild(option);
        }
    });
}

// Setup event listeners
function setupEventListeners() {
    // Search functionality
    const searchInput = document.getElementById('search-input');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            currentSearch = this.value.toLowerCase();
            filterAndDisplayData();
        });
    }
    
    // Category filter
    const categoryFilter = document.getElementById('category-filter');
    if (categoryFilter) {
        categoryFilter.addEventListener('change', function() {
            currentCategory = this.value;
            filterAndDisplayData();
        });
    }
    
    // Multiple images preview
    const productImages = document.getElementById('product-images');
    if (productImages) {
        productImages.addEventListener('change', function() {
            handleMultipleImagesPreview(this);
        });
    }
    
    // Stock preview
    const stockAction = document.getElementById('stock-action');
    const stockQuantity = document.getElementById('stock-quantity');
    if (stockAction && stockQuantity) {
        stockAction.addEventListener('change', updateStockPreview);
        stockQuantity.addEventListener('input', updateStockPreview);
    }
}

// Filter and display data
function filterAndDisplayData() {
    console.log('🔎 [FILTER] Filtering inventory data...');
    console.log('🔎 [FILTER] Raw inventory data:', inventoryData);
    
    filteredData = inventoryData.filter(item => {
        const matchesSearch = !currentSearch || 
            (item.name && item.name.toLowerCase().includes(currentSearch)) ||
            (item.sku && item.sku.toLowerCase().includes(currentSearch)) ||
            (item.category_name && item.category_name.toLowerCase().includes(currentSearch));
        
        const matchesCategory = !currentCategory || 
            (item.category_id && item.category_id.toString() === currentCategory);
        
        return matchesSearch && matchesCategory;
    });
    
    console.log('🔎 [FILTER] Filtered data:', filteredData);
    
    // Validate that all items have valid IDs
    filteredData.forEach((item, index) => {
        if (!item.id || item.id === 0 || item.id === '0') {
            console.error(`❌ [FILTER] Item at index ${index} has invalid ID:`, item);
        }
    });
    
    displayInventoryTable();
}

// Display inventory table - FIXED STOCK CALCULATION
function displayInventoryTable() {
    const tbody = document.getElementById('inventory-tbody');
    const emptyState = document.getElementById('empty-state');
    const table = document.getElementById('inventory-table');
    
    console.log('📊 [DISPLAY] Rendering inventory table with', filteredData.length, 'items');
    console.log('📊 [DISPLAY] Filtered data:', filteredData);
    
    if (filteredData.length === 0) {
        tbody.innerHTML = '';
        table.style.display = 'none';
        emptyState.style.display = 'block';
        return;
    }
    
    table.style.display = 'table';
    emptyState.style.display = 'none';
    
    tbody.innerHTML = filteredData.map(item => {
        // FIXED: Ensure product ID is properly extracted and is a valid number
        const productId = parseInt(item.id) || 0;
        
        console.log('📦 [DISPLAY] Rendering product:', { id: productId, name: item.name, rawId: item.id });
        
        if (!productId || productId === 0) {
            console.error('❌ [DISPLAY] Invalid product ID for item:', item);
        }
        
        // FIXED: Proper stock calculation logic
        const hasVariations = parseInt(item.has_variations) === 1;
        const baseStock = Math.max(0, parseInt(item.stock || 0)); // Ensure never negative
        
        let totalStock;
        if (hasVariations) {
            // For products with variations: use variation stock only, ignore base stock
            const variationStock = parseInt(item.total_stock || 0);
            totalStock = Math.max(0, variationStock); // Ensure never negative
        } else {
            // For products without variations: use base stock only
            totalStock = baseStock;
        }
        
        const price = parseFloat(item.price || 0);
        const costPrice = parseFloat(item.cost_price || 0);
        // Calculate profit dynamically: Selling Price - Cost Price
        const profit = price - costPrice;
        const value = totalStock * price;
        
        // Stock status based on total stock (including variations)
        const stockClass = totalStock === 0 ? 'text-danger' : 
                          totalStock <= 10 ? 'text-warning' : 'text-success';
        
        const stockBadge = totalStock === 0 ? '<span class="badge bg-danger">Out of Stock</span>' :
                          totalStock <= 10 ? '<span class="badge bg-warning text-dark">Low Stock</span>' :
                          '<span class="badge bg-success">In Stock</span>';
        
        // Use the proper image URL from server or fallback
        const imageUrl = item.image_url || '<?= base_url("images/branding/paxs-logo.png") ?>';
        
        // Escape single quotes in product name for onclick handlers
        const escapedName = (item.name || 'Unnamed Product').replace(/'/g, "\\'").replace(/"/g, '&quot;');
        
        return `
            <tr class="clickable-row" data-product-id="${productId}" onclick="viewProductDetails(${productId})">
                <td>
                    <div class="d-flex align-items-center">
                        <img src="${imageUrl}" alt="${item.name || 'Product'}" class="product-image me-3" 
                             onerror="handleImageError(this)">
                        <div>
                            <div class="product-name">${item.name || 'Unnamed Product'}</div>
                            <small class="product-sku">${item.sku || 'No SKU'}</small>
                        </div>
                    </div>
                </td>
                <td>
                    ${item.sku ? `<code class="small">${item.sku}</code>` : '<span class="text-muted">Not set</span>'}
                </td>
                <td>${item.category_name || '<span class="text-muted">Uncategorized</span>'}</td>
                <td>
                    ${hasVariations ? `
                        <div>
                            <span class="fw-bold ${stockClass}">${totalStock}</span>
                            <small class="text-muted d-block">Variations</small>
                        </div>
                    ` : `
                        <span class="fw-bold ${stockClass}">${totalStock}</span>
                    `}
                </td>
                <td>${stockBadge}</td>
                <td class="actions-cell" onclick="event.stopPropagation()">
                    <div class="d-flex gap-1">
                        <button class="btn btn-primary btn-sm action-btn" 
                                onclick="event.stopPropagation(); editProduct(${productId});" 
                                title="Edit Product">
                            <i class="mdi mdi-pencil"></i>
                        </button>
                        ${hasVariations ? `
                        <button class="btn btn-success btn-sm action-btn" 
                                onclick="event.stopPropagation(); manageVariations(${productId}, '${escapedName}', ${item.cost_price || 0});" 
                                title="Manage Variations">
                            <i class="mdi mdi-format-list-bulleted"></i>
                        </button>
                        ` : `
                        <button class="btn btn-warning btn-sm action-btn" 
                                onclick="event.stopPropagation(); updateStock(${productId}, '${escapedName}', ${totalStock}, ${item.min_stock_level || 0}, '${item.image || ''}', '${item.sku || ''}');"
                                title="Update Stock">
                            <i class="mdi mdi-package-variant"></i>
                        </button>
                        `}
                        <button class="btn btn-danger btn-sm action-btn" 
                                onclick="event.stopPropagation(); deleteProduct(${productId}, '${escapedName}');" 
                                title="Delete Product">
                            <i class="mdi mdi-delete"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }).join('');
}

// Show loading state
function showLoading() {
    document.getElementById('loading-state').style.display = 'flex';
    document.getElementById('empty-state').style.display = 'none';
    document.getElementById('inventory-table').style.display = 'none';
}

// Hide loading state
function hideLoading() {
    document.getElementById('loading-state').style.display = 'none';
}

// Show empty state
function showEmptyState() {
    document.getElementById('empty-state').style.display = 'block';
    document.getElementById('inventory-table').style.display = 'none';
}

// Refresh inventory
function refreshInventory() {
    loadInventoryStats();
    loadInventoryData();
    showAlert('success', 'Inventory refreshed successfully!');
}

// Open add product modal
function openAddProductModal() {
    const modal = new bootstrap.Modal(document.getElementById('addProductModal'));
    resetProductForm();
    modal.show();
}

// Reset product form
function resetProductForm() {
    document.getElementById('addProductForm').reset();
    
    // Reset multiple images preview
    const placeholder = document.getElementById('upload-placeholder');
    const imagesGrid = document.getElementById('selected-images-grid');
    
    if (placeholder) placeholder.style.display = 'block';
    if (imagesGrid) {
        imagesGrid.style.display = 'none';
        imagesGrid.innerHTML = '';
    }
    
    // Clear selected images array
    selectedImages = [];
    
    // Clear validation
    document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    document.querySelectorAll('.invalid-feedback').forEach(el => el.textContent = '');
}

// Multiple images handling
let selectedImages = [];
const MAX_IMAGES = 5;
const MAX_FILE_SIZE = 2 * 1024 * 1024; // 2MB

// Handle multiple images preview
function handleMultipleImagesPreview(input) {
    const files = Array.from(input.files);
    
    // Validate files
    const validFiles = [];
    const errors = [];
    
    files.forEach((file, index) => {
        if (selectedImages.length + validFiles.length >= MAX_IMAGES) {
            errors.push(`Maximum ${MAX_IMAGES} images allowed`);
            return;
        }
        
        if (file.size > MAX_FILE_SIZE) {
            errors.push(`${file.name} is too large (max 2MB)`);
            return;
        }
        
        if (!file.type.startsWith('image/')) {
            errors.push(`${file.name} is not a valid image`);
            return;
        }
        
        validFiles.push(file);
    });
    
    // Show errors if any
    if (errors.length > 0) {
        showAlert('error', errors.join('<br>'));
    }
    
    // Process valid files
    validFiles.forEach(file => {
        const reader = new FileReader();
        reader.onload = function(e) {
            const imageData = {
                file: file,
                dataURL: e.target.result,
                name: file.name,
                isMain: selectedImages.length === 0 // First image is main
            };
            
            selectedImages.push(imageData);
            updateImagesPreview();
        };
        reader.readAsDataURL(file);
    });
}

// Update images preview display
function updateImagesPreview() {
    const placeholder = document.getElementById('upload-placeholder');
    const imagesGrid = document.getElementById('selected-images-grid');
    
    if (selectedImages.length === 0) {
        placeholder.style.display = 'block';
        imagesGrid.style.display = 'none';
        imagesGrid.innerHTML = '';
        return;
    }
    
    placeholder.style.display = 'none';
    imagesGrid.style.display = 'block';
    
    imagesGrid.innerHTML = selectedImages.map((image, index) => `
        <div class="col-6">
            <div class="image-grid-item">
                <img src="${image.dataURL}" alt="${image.name}" title="${image.name}">
                <button type="button" class="image-remove-btn" onclick="removeImage(${index})" title="Remove image">
                    <i class="mdi mdi-close"></i>
                </button>
                ${image.isMain ? '<div class="image-main-badge">MAIN</div>' : ''}
            </div>
        </div>
    `).join('');
}

// Remove image from selection
function removeImage(index) {
    selectedImages.splice(index, 1);
    
    // If removed image was main and there are other images, make first one main
    if (selectedImages.length > 0) {
        selectedImages[0].isMain = true;
    }
    
    updateImagesPreview();
    
    // Update file input
    updateFileInput();
}

// Update file input to match selected images
function updateFileInput() {
    const input = document.getElementById('product-images');
    
    // Create new FileList from selected images
    const dt = new DataTransfer();
    selectedImages.forEach(image => {
        dt.items.add(image.file);
    });
    
    input.files = dt.files;
}

// Save product
function saveProduct() {
    console.log('🔵 [SAVE PRODUCT] Save Product button clicked');
    
    // Log form data before validation
    const form = document.getElementById('addProductForm');
    console.log('🔵 [SAVE PRODUCT] Form element:', form);
    
    // Check variations toggle
    const hasVariations = document.getElementById('has-variations-toggle')?.checked || false;
    console.log('🔵 [SAVE PRODUCT] Has variations enabled:', hasVariations);
    
    if (hasVariations) {
        console.log('🔵 [SAVE PRODUCT] Variation types selected:', selectedVariationTypes);
        console.log('🔵 [SAVE PRODUCT] Variation options data:', variationOptionsData);
    }
    
    // Log all form field values
    console.log('🔵 [SAVE PRODUCT] Form values:', {
        name: document.getElementById('product-name')?.value,
        description: document.getElementById('product-description')?.value,
        category: document.getElementById('product-category')?.value,
        sku: document.getElementById('product-sku')?.value,
        stock: document.getElementById('product-stock')?.value,
        price: document.getElementById('product-price')?.value,
        cost_price: document.getElementById('product-cost-price')?.value
    });
    
    if (!validateProductForm()) {
        console.log('🔴 [SAVE PRODUCT] Form validation failed');
        return;
    }
    
    console.log('🟢 [SAVE PRODUCT] Form validation passed, preparing FormData');
    
    const formData = new FormData(document.getElementById('addProductForm'));
    
    fetch('<?= base_url("admin/inventory/store") ?>', {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('success', 'Product created successfully!');
            bootstrap.Modal.getInstance(document.getElementById('addProductModal')).hide();
            loadInventoryData();
            loadInventoryStats();
        } else {
            showAlert('error', data.message || 'Failed to create product');
        }
    })
    .catch(error => {
        console.error('Save product error:', error);
        showAlert('error', 'Failed to create product');
    });
}

// Validate product form
function validateProductForm() {
    // Check if variations are enabled
    const hasVariations = document.getElementById('has-variations-toggle')?.checked || false;
    
    // Base required fields
    const requiredFields = {
        'product-name': 'Product name is required',
        'product-description': 'Description is required',
        'product-category': 'Category is required'
    };
    
    // Add price validation only when variations are NOT enabled
    if (!hasVariations) {
        requiredFields['product-price'] = 'Price is required';
        requiredFields['product-stock'] = 'Stock is required';
    }
    
    let isValid = true;
    
    // Clear previous validation
    document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    document.querySelectorAll('.invalid-feedback').forEach(el => el.textContent = '');
    
    // Validate required fields
    Object.keys(requiredFields).forEach(fieldId => {
        const field = document.getElementById(fieldId);
        if (field && (!field.value || field.value.trim() === '')) {
            field.classList.add('is-invalid');
            const feedback = field.parentNode.querySelector('.invalid-feedback');
            if (feedback) feedback.textContent = requiredFields[fieldId];
            isValid = false;
        }
    });
    
    // If variations are enabled, validate that at least one variation option exists
    if (hasVariations) {
        if (variationOptionsData.length === 0) {
            showAlert('warning', 'Please add at least one variation option with pricing');
            isValid = false;
        } else {
            // Validate each variation option has a name and selling price
            for (const option of variationOptionsData) {
                if (!option.name || option.name.trim() === '') {
                    showAlert('warning', 'All variation options must have a name');
                    isValid = false;
                    break;
                }
                if (!option.selling_price || option.selling_price <= 0) {
                    showAlert('warning', 'All variation options must have a selling price greater than 0');
                    isValid = false;
                    break;
                }
            }
        }
    }
    
    return isValid;
}

// Edit product
function editProduct(productId) {
    console.log('🔧 [EDIT] Edit Product Called - Product ID:', productId, 'Type:', typeof productId);
    
    if (!productId || productId === 0 || productId === '0') {
        console.error('❌ [EDIT] Invalid product ID:', productId);
        showAlert('error', 'Product ID is required');
        return;
    }
    
    // Fetch product details and open modal
    fetch('<?= base_url("admin/inventory/get-product") ?>/' + productId, {
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        console.log('📦 [EDIT] Product data received:', data);
        if (data.success) {
            populateEditModal(data.product);
            const modal = new bootstrap.Modal(document.getElementById('editProductModal'));
            modal.show();
        } else {
            showAlert('error', data.message || 'Failed to load product details');
        }
    })
    .catch(error => {
        console.error('❌ [EDIT] Edit product error:', error);
        showAlert('error', 'Failed to load product details');
    });
}

// Populate edit modal with product data
function populateEditModal(product) {
    console.log('📝 Populating edit modal with product:', product);
    
    document.getElementById('edit-product-id').value = product.id;
    console.log('✅ Product ID set to:', product.id);
    
    document.getElementById('edit-product-name').value = product.name || '';
    document.getElementById('edit-product-name').value = product.name || '';
    document.getElementById('edit-product-sku').value = product.sku || '';
    document.getElementById('edit-product-description').value = product.description || '';
    document.getElementById('edit-product-cost').value = product.cost_price || 0;
    document.getElementById('edit-selling-price').value = product.price || 0;
    document.getElementById('edit-initial-stock').value = product.stock || 0;
    
    // Set category
    const categorySelect = document.getElementById('edit-product-category');
    if (categorySelect) {
        categorySelect.value = product.category_id || '';
    }
    
    // Load current images
    loadProductImagesForEdit(product.id);
    
    // Update profit calculation
    updateEditProfitCalculation();
    
    // Setup real-time profit calculation
    setupEditProfitCalculation();
}

// Setup real-time profit calculation for edit modal
function setupEditProfitCalculation() {
    const costInput = document.getElementById('edit-product-cost');
    const priceInput = document.getElementById('edit-selling-price');
    
    if (costInput && priceInput) {
        costInput.addEventListener('input', updateEditProfitCalculation);
        priceInput.addEventListener('input', updateEditProfitCalculation);
    }
}

// Update profit calculation display in edit modal
function updateEditProfitCalculation() {
    const cost = parseFloat(document.getElementById('edit-product-cost').value) || 0;
    const price = parseFloat(document.getElementById('edit-selling-price').value) || 0;
    const profit = price - cost;
    
    const profitDisplay = document.getElementById('edit-profit-display');
    if (profitDisplay) {
        profitDisplay.textContent = `₱${profit.toFixed(2)} per unit`;
        profitDisplay.className = profit > 0 ? 'text-success' : profit < 0 ? 'text-danger' : 'text-muted';
    }
}

// Load product images for editing - OPTIMIZED with MAX 5 images
let currentProductImages = [];
let imagesToRemove = [];

function loadProductImagesForEdit(productId) {
    // Reset state
    currentProductImages = [];
    imagesToRemove = [];
    
    const imagesGrid = document.getElementById('edit-images-grid');
    const newImagesPreview = document.getElementById('edit-new-images-preview');
    const imageInput = document.getElementById('edit-product-images');
    
    if (imagesGrid) imagesGrid.innerHTML = '';
    if (newImagesPreview) {
        newImagesPreview.innerHTML = '';
        newImagesPreview.style.display = 'none';
    }
    if (imageInput) imageInput.value = ''; // Clear file input
    
    // Get product data
    const product = inventoryData.find(item => item.id == productId);
    if (!product) {
        imagesGrid.innerHTML = '<div class="col-12 text-center text-muted"><small>No images available</small></div>';
        return;
    }
    
    // Collect all images (main + additional)
    const allImages = [];
    
    // Add main image
    if (product.image) {
        allImages.push({
            filename: product.image,
            url: '<?= base_url("product-image/") ?>' + product.image,
            type: 'main'
        });
    }
    
    // Add additional images
    if (product.images && typeof product.images === 'string') {
        try {
            const additionalImages = JSON.parse(product.images);
            additionalImages.forEach((img) => {
                allImages.push({
                    filename: img,
                    url: '<?= base_url("product-image/") ?>' + img,
                    type: 'additional'
                });
            });
        } catch (e) {
            console.log('No additional images to parse');
        }
    }
    
    currentProductImages = allImages;
    updateImageCountWarning();
    
    if (allImages.length === 0) {
        imagesGrid.innerHTML = `
            <div class="col-12 text-center py-3">
                <i class="mdi mdi-image-off text-muted" style="font-size: 3rem;"></i>
                <p class="text-muted mb-0"><small>No images uploaded</small></p>
            </div>
        `;
        return;
    }
    
    // Display images with delete buttons only
    imagesGrid.innerHTML = allImages.map((image, index) => `
        <div class="col-6 col-md-4 mb-2" id="current-image-${index}">
            <div class="card border h-100">
                <div class="card-body p-2">
                    <div class="position-relative">
                        <img src="${image.url}" alt="Product Image" 
                             class="img-fluid rounded w-100" 
                             style="height: 100px; object-fit: cover;"
                             onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgZmlsbD0iI2Y4ZjlmYSIvPjx0ZXh0IHg9IjUwJSIgeT0iNTAlIiBmb250LWZhbWlseT0iQXJpYWwiIGZvbnQtc2l6ZT0iMTQiIGZpbGw9IiM2YzY1N2QiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGR5PSIuM2VtIj5ObyBJbWFnZTwvdGV4dD48L3N2Zz4='">
                        ${image.type === 'main' ? '<span class="badge bg-success position-absolute top-0 start-0 m-1" style="font-size: 0.65rem;">Main</span>' : ''}
                        <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 m-1" 
                                onclick="removeExistingImage(${index})" 
                                title="Remove image">
                            <i class="mdi mdi-delete" style="font-size: 0.8rem;"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `).join('');
}

// Update image count warning
function updateImageCountWarning() {
    const totalImages = currentProductImages.length - imagesToRemove.length;
    const warning = document.getElementById('edit-image-count-warning');
    const imageInput = document.getElementById('edit-product-images');
    
    if (totalImages >= 5) {
        if (warning) warning.style.display = 'block';
        if (imageInput) imageInput.disabled = true;
    } else {
        if (warning) warning.style.display = 'none';
        if (imageInput) imageInput.disabled = false;
    }
}

// Remove existing image - USING BOOTSTRAP MODAL
function removeExistingImage(imageIndex) {
    const imageContainer = document.getElementById(`current-image-${imageIndex}`);
    if (!imageContainer) return;
    
    showDeleteConfirmModal({
        title: 'Remove Image',
        subtitle: 'Image will be removed',
        itemName: 'this image',
        message: 'This will remove the image from the product. The change will be applied when you save.',
        requireTyping: false,
        onConfirm: function() {
            // Mark for removal
            imagesToRemove.push(currentProductImages[imageIndex].filename);
            
            // Hide the image
            imageContainer.style.display = 'none';
            
            // Update warning
            updateImageCountWarning();
            
            showAlert('info', 'Image marked for removal. Save to apply changes.');
        }
    });
}

// Handle new images preview for edit modal - WITH MAX 5 VALIDATION
function handleEditImagesPreview() {
    const input = document.getElementById('edit-product-images');
    const preview = document.getElementById('edit-new-images-preview');
    
    if (!input.files || input.files.length === 0) {
        preview.style.display = 'none';
        return;
    }
    
    // Calculate total images after adding new ones
    const currentCount = currentProductImages.length - imagesToRemove.length;
    const totalAfterAdd = currentCount + input.files.length;
    
    // Validate max 5 images
    if (totalAfterAdd > 5) {
        showAlert('error', `You can only have a maximum of 5 images. You currently have ${currentCount} image(s). You can add ${5 - currentCount} more.`);
        input.value = ''; // Clear selection
        preview.style.display = 'none';
        return;
    }
    
    // Validate file size and type
    let hasErrors = false;
    const validFiles = [];
    
    Array.from(input.files).forEach((file) => {
        // Check file type
        if (!file.type.match(/^image\/(jpeg|jpg|png|webp)$/)) {
            showAlert('error', `${file.name} is not a valid image format. Only JPEG, PNG, and WebP are allowed.`);
            hasErrors = true;
            return;
        }
        
        // Check file size (2MB)
        if (file.size > 2 * 1024 * 1024) {
            showAlert('error', `${file.name} is too large. Maximum file size is 2MB.`);
            hasErrors = true;
            return;
        }
        
        validFiles.push(file);
    });
    
    if (hasErrors) {
        input.value = '';
        preview.style.display = 'none';
        return;
    }
    
    // Show preview
    preview.style.display = 'flex';
    preview.innerHTML = '';
    
    validFiles.forEach((file, index) => {
        const reader = new FileReader();
        reader.onload = function(e) {
            const col = document.createElement('div');
            col.className = 'col-6 col-md-4 mb-2';
            col.innerHTML = `
                <div class="card border border-success h-100">
                    <div class="card-body p-2">
                        <div class="position-relative">
                            <img src="${e.target.result}" alt="New Image" 
                                 class="img-fluid rounded w-100" 
                                 style="height: 100px; object-fit: cover;">
                            <span class="badge bg-warning text-dark position-absolute top-0 start-0 m-1" style="font-size: 0.65rem;">NEW</span>
                            <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 m-1" 
                                    onclick="removeNewEditImage(${index})" 
                                    title="Remove">
                                <i class="mdi mdi-close" style="font-size: 0.8rem;"></i>
                            </button>
                        </div>
                    </div>
                </div>
            `;
            preview.appendChild(col);
        };
        reader.readAsDataURL(file);
    });
}

// Remove new edit image
function removeNewEditImage(index) {
    const input = document.getElementById('edit-product-images');
    const dt = new DataTransfer();
    
    // Rebuild file list without the removed item
    for (let i = 0; i < input.files.length; i++) {
        if (i !== index) {
            dt.items.add(input.files[i]);
        }
    }
    
    input.files = dt.files;
    handleEditImagesPreview();
}

// Setup edit image preview listener
document.addEventListener('DOMContentLoaded', function() {
    const editImagesInput = document.getElementById('edit-product-images');
    if (editImagesInput) {
        editImagesInput.addEventListener('change', handleEditImagesPreview);
    }
});

/**
 * Set selling price based on margin percentage for Edit modal
 * @param {number} marginPercent - The margin percentage to add (e.g., 10, 20, 30)
 */
function setEditMargin(marginPercent) {
    const costInput = document.getElementById('edit-product-cost');
    const sellInput = document.getElementById('edit-selling-price');
    const profitDisplay = document.getElementById('edit-profit-display');
    
    const costPrice = parseFloat(costInput.value) || 0;
    
    if (costPrice <= 0) {
        showAlert('warning', 'Please enter a cost price first');
        return;
    }
    
    const sellingPrice = costPrice * (1 + marginPercent / 100);
    sellInput.value = sellingPrice.toFixed(2);
    
    // Update profit display
    const profit = sellingPrice - costPrice;
    if (profitDisplay) {
        profitDisplay.textContent = '₱' + profit.toFixed(2);
        profitDisplay.className = profit >= 0 ? 'badge bg-success fs-6' : 'badge bg-danger fs-6';
    }
}

// Save edited product - OPTIMIZED for optional fields and max 5 images
function saveEditedProduct() {
    if (!validateEditProductForm()) {
        return;
    }
    
    const formData = new FormData();
    
    // Add product ID (required)
    const productId = document.getElementById('edit-product-id').value;
    console.log('Product ID:', productId);
    
    if (!productId) {
        showAlert('error', 'Product ID is missing. Please close and reopen the modal.');
        return;
    }
    
    formData.append('id', productId);
    
    // Add REQUIRED pricing fields
    formData.append('cost_price', document.getElementById('edit-product-cost').value);
    formData.append('price', document.getElementById('edit-selling-price').value);
    
    // Add ALL fields (even if not changed) - database requires name
    // User doesn't have to change them, but we send current values
    formData.append('name', document.getElementById('edit-product-name').value || '');
    formData.append('description', document.getElementById('edit-product-description').value || '');
    formData.append('category_id', document.getElementById('edit-product-category').value || '');
    formData.append('stock', document.getElementById('edit-initial-stock').value || '');
    
    // Debug: Log all FormData entries
    console.log('FormData contents:');
    for (let pair of formData.entries()) {
        console.log(pair[0] + ': ' + pair[1]);
    }
    
    // Handle image removals - SIMPLIFIED
    if (imagesToRemove.length > 0) {
        formData.append('images_to_remove', JSON.stringify(imagesToRemove));
    }
    
    // Add new images if any - MAX 5 TOTAL enforced
    const imageFiles = document.getElementById('edit-product-images').files;
    const currentCount = currentProductImages.length - imagesToRemove.length;
    const totalAfterAdd = currentCount + imageFiles.length;
    
    if (totalAfterAdd > 5) {
        showAlert('error', `Cannot add images. Maximum of 5 images allowed. Current: ${currentCount}, Trying to add: ${imageFiles.length}`);
        return;
    }
    
    for (let i = 0; i < imageFiles.length; i++) {
        formData.append('new_images[]', imageFiles[i]);
    }
    
    // Show loading indicator
    const saveBtn = event?.target || document.querySelector('#editProductModal .btn-primary[onclick*="saveEditedProduct"]');
    const originalText = saveBtn ? saveBtn.innerHTML : '';
    if (saveBtn) {
        saveBtn.disabled = true;
        saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';
    }
    
    fetch('<?= base_url("admin/inventory/update-product") ?>', {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('success', 'Product updated successfully!');
            bootstrap.Modal.getInstance(document.getElementById('editProductModal')).hide();
            
            // Clear state
            imagesToRemove = [];
            currentProductImages = [];
            
            loadInventoryData();
            loadInventoryStats();
        } else {
            showAlert('error', data.message || 'Failed to update product');
        }
    })
    .catch(error => {
        console.error('Update product error:', error);
        showAlert('error', 'Failed to update product');
    })
    .finally(() => {
        // Restore button
        if (saveBtn) {
            saveBtn.disabled = false;
            saveBtn.innerHTML = originalText;
        }
    });
}

// Validate edit product form
function validateEditProductForm() {
    // Only pricing fields are required - all other fields are optional
    const requiredFields = {
        'edit-product-cost': 'Cost price is required',
        'edit-selling-price': 'Selling price is required'
    };
    
    let isValid = true;
    
    // Clear previous validation
    document.querySelectorAll('#editProductModal .is-invalid').forEach(el => el.classList.remove('is-invalid'));
    document.querySelectorAll('#editProductModal .invalid-feedback').forEach(el => el.textContent = '');
    
    // Validate required pricing fields
    Object.keys(requiredFields).forEach(fieldId => {
        const field = document.getElementById(fieldId);
        if (field && (!field.value || field.value.trim() === '')) {
            field.classList.add('is-invalid');
            const feedback = field.parentNode.querySelector('.invalid-feedback');
            if (feedback) feedback.textContent = requiredFields[fieldId];
            isValid = false;
        }
    });
    
    // Validate selling price >= cost price (only if both have values)
    const costField = document.getElementById('edit-product-cost');
    const priceField = document.getElementById('edit-selling-price');
    const cost = parseFloat(costField.value) || 0;
    const price = parseFloat(priceField.value) || 0;
    
    if (costField.value && priceField.value && price < cost) {
        priceField.classList.add('is-invalid');
        const feedback = priceField.parentNode.querySelector('.invalid-feedback');
        if (feedback) feedback.textContent = 'Selling price must be greater than or equal to cost price';
        isValid = false;
    }
    
    // Validate stock quantity if provided (must be >= 0)
    const stockField = document.getElementById('edit-initial-stock');
    if (stockField && stockField.value !== '') {
        const stock = parseInt(stockField.value);
        if (isNaN(stock) || stock < 0) {
            stockField.classList.add('is-invalid');
            const feedback = stockField.parentNode.querySelector('.invalid-feedback');
            if (feedback) feedback.textContent = 'Stock must be a non-negative number';
            isValid = false;
        }
    }
    
    return isValid;
}

// View product details modal - ENHANCED VERSION
let currentViewProduct = null;
let currentImagePage = 0;
const imagesPerPage = 4;

async function viewProductDetails(productId) {
    try {
        console.log('🔍 [VIEW] Loading product details for ID:', productId, 'Type:', typeof productId);
        
        if (!productId || productId === 0 || productId === '0') {
            console.error('❌ [VIEW] Invalid product ID:', productId);
            showAlert('error', 'Product ID is required');
            return;
        }
        
        // Show modal first with loading state
        const modal = new bootstrap.Modal(document.getElementById('viewProductModal'));
        modal.show();
        
        // Add loading indicator to modal
        const modalBody = document.querySelector('#viewProductModal .modal-body');
        if (modalBody) {
            modalBody.innerHTML = '<div class="text-center py-5"><div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div><p class="mt-2">Loading product details...</p></div>';
        }
        
        // Wait for modal to be fully shown before calling API
        await new Promise(resolve => setTimeout(resolve, 200));
        
        // Call new statistics endpoint
        const response = await fetch(`<?= base_url('admin/inventory/statistics') ?>/${productId}`, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        
        const data = await response.json();
        
        if (!data.success) {
            throw new Error(data.message || 'Failed to load product details');
        }
        
        console.log('✅ Product data loaded successfully');
        
        // Store current product
        currentViewProduct = data.product;
        
        // Restore modal content and populate with data
        if (modalBody) {
            modalBody.innerHTML = `
                <div class="row">
                    <!-- Left Column - Product Images -->
                    <div class="col-md-5">
                        <div class="card bg-light h-100">
                            <div class="card-body">
                                <h6 class="card-title mb-3">
                                    <i class="mdi mdi-image-multiple me-2"></i>
                                    Product Gallery
                                </h6>
                                
                                <!-- Main Image Display -->
                                <div class="text-center mb-3">
                                    <img id="view-main-image" src="" alt="Product Image" 
                                         class="img-fluid rounded shadow" 
                                         style="max-height: 300px; object-fit: cover; width: 100%;">
                                </div>
                                
                                <!-- Image Thumbnails with Pagination -->
                                <div id="view-image-thumbnails">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <h6 class="small text-muted mb-0">All Images (<span id="view-images-count">0</span>)</h6>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <button type="button" class="btn btn-outline-secondary" 
                                                    id="view-images-prev" onclick="navigateImages(-1)">
                                                <i class="mdi mdi-chevron-left"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-secondary" 
                                                    id="view-images-next" onclick="navigateImages(1)">
                                                <i class="mdi mdi-chevron-right"></i>
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <div id="view-thumbnails-container" class="row g-2">
                                        <!-- Thumbnail images will be loaded here -->
                                    </div>
                                    
                                    <!-- Pagination Info -->
                                    <div class="text-center mt-2">
                                        <small class="text-muted" id="view-pagination-info">Showing 1-4 of 0 images</small>
                                    </div>
                                </div>
                                
                                <!-- No Images State -->
                                <div id="view-no-images" class="text-center py-4" style="display: none;">
                                    <i class="mdi mdi-image-off text-muted" style="font-size: 3rem; opacity: 0.5;"></i>
                                    <h6 class="text-muted">No Images Available</h6>
                                    <p class="text-muted small">This product doesn't have any images uploaded.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Right Column - Product Information -->
                    <div class="col-md-7">
                        <!-- Basic Information -->
                        <div class="card mb-3">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h5 class="card-title mb-1" id="view-product-name">Product Name</h5>
                                        <p class="text-muted mb-0">
                                            <code id="view-product-sku">SKU: -</code> | 
                                            <span id="view-product-category">Category</span>
                                        </p>
                                    </div>
                                    <div class="text-end">
                                        <span id="view-stock-badge" class="badge bg-success">In Stock</span>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <h6 class="text-muted">Description:</h6>
                                    <p id="view-product-description" class="mb-0">No description available.</p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Financial Information -->
                        <div class="card mb-3">
                            <div class="card-header bg-success text-white">
                                <h6 class="card-title mb-0">
                                    <i class="mdi mdi-currency-php me-2"></i>
                                    Financial Details
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-6 col-md-3">
                                        <div class="text-center p-3 border rounded">
                                            <div class="text-muted small">Cost Price</div>
                                            <div class="h5 mb-0" id="view-cost-price">₱0.00</div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="text-center p-3 border rounded">
                                            <div class="text-muted small">Selling Price</div>
                                            <div class="h5 mb-0 text-primary" id="view-selling-price">₱0.00</div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="text-center p-3 border rounded">
                                            <div class="text-muted small">Profit per Unit</div>
                                            <div class="h5 mb-0 text-success" id="view-profit">₱0.00</div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="text-center p-3 border rounded">
                                            <div class="text-muted small">Profit Margin</div>
                                            <div class="h5 mb-0 text-info" id="view-profit-margin">0%</div>
                                        </div>
                                    </div>
                                </div>
                                
                                <hr>
                                
                                <div class="row">
                                    <div class="col-6 col-md-3">
                                        <div class="text-center p-3 bg-light rounded">
                                            <div class="text-muted small">Current Stock</div>
                                            <div class="h4 mb-0" id="view-current-stock">0</div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="text-center p-3 bg-light rounded">
                                            <div class="text-muted small">Inventory Value</div>
                                            <div class="h5 mb-0 text-warning" id="view-inventory-value">₱0.00</div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="text-center p-3 bg-light rounded">
                                            <div class="text-muted small">Potential Profit</div>
                                            <div class="h5 mb-0 text-success" id="view-potential-profit">₱0.00</div>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="text-center p-3 bg-light rounded">
                                            <div class="text-muted small">Units Sold</div>
                                            <div class="h5 mb-0 text-secondary" id="view-units-sold">0</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Sales Performance Statistics -->
                        <div class="card mb-3">
                            <div class="card-header bg-secondary text-white">
                                <h6 class="card-title mb-0">
                                    <i class="mdi mdi-chart-bar me-2"></i>
                                    Sales Performance
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <!-- Times Ordered -->
                                    <div class="col-6 col-md-4">
                                        <div class="text-center p-3 bg-light rounded">
                                            <div class="text-primary mb-2">
                                                <i class="mdi mdi-cart-outline" style="font-size: 24px;"></i>
                                            </div>
                                            <div class="h4 mb-0 font-weight-bold" id="view-times-ordered">0</div>
                                            <div class="text-muted small">Times Ordered</div>
                                        </div>
                                    </div>
                                    
                                    <!-- Total Units Sold -->
                                    <div class="col-6 col-md-4">
                                        <div class="text-center p-3 bg-light rounded">
                                            <div class="text-success mb-2">
                                                <i class="mdi mdi-package-variant" style="font-size: 24px;"></i>
                                            </div>
                                            <div class="h4 mb-0 font-weight-bold" id="view-units-sold-stat">0</div>
                                            <div class="text-muted small">Units Sold</div>
                                        </div>
                                    </div>
                                    
                                    <!-- Total Revenue -->
                                    <div class="col-6 col-md-4">
                                        <div class="text-center p-3 bg-light rounded">
                                            <div class="text-warning mb-2">
                                                <i class="mdi mdi-currency-php" style="font-size: 24px;"></i>
                                            </div>
                                            <div class="h4 mb-0 font-weight-bold" id="view-total-revenue">₱0.00</div>
                                            <div class="text-muted small">Total Revenue</div>
                                        </div>
                                    </div>
                                    
                                    <!-- Average Selling Price -->
                                    <div class="col-6 col-md-4">
                                        <div class="text-center p-3 bg-light rounded">
                                            <div class="text-info mb-2">
                                                <i class="mdi mdi-chart-line" style="font-size: 24px;"></i>
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold" id="view-avg-price">₱0.00</div>
                                            <div class="text-muted small">Avg. Selling Price</div>
                                        </div>
                                    </div>
                                    
                                    <!-- Most Popular Variation -->
                                    <div class="col-6 col-md-4">
                                        <div class="text-center p-3 bg-light rounded">
                                            <div class="text-danger mb-2">
                                                <i class="mdi mdi-star" style="font-size: 24px;"></i>
                                            </div>
                                            <div class="h6 mb-0 text-truncate font-weight-bold" id="view-popular-variation">-</div>
                                            <div class="text-muted small">Most Popular</div>
                                        </div>
                                    </div>
                                    
                                    <!-- Last Sold Date -->
                                    <div class="col-6 col-md-4">
                                        <div class="text-center p-3 bg-light rounded">
                                            <div class="text-secondary mb-2">
                                                <i class="mdi mdi-clock-outline" style="font-size: 24px;"></i>
                                            </div>
                                            <div class="small mb-0 font-weight-bold" id="view-last-sold">Never</div>
                                            <div class="text-muted small">Last Sold</div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- No Sales Data State -->
                                <div id="view-no-sales-data" class="text-center py-4" style="display: none;">
                                    <i class="mdi mdi-chart-line-variant text-muted" style="font-size: 3rem; opacity: 0.5;"></i>
                                    <h6 class="text-muted mt-2">No Sales Data Yet</h6>
                                    <p class="text-muted small">This product hasn't been sold yet.</p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Product Variations -->
                        <div class="card">
                            <div class="card-header bg-warning text-dark">
                                <h6 class="card-title mb-0">
                                    <i class="mdi mdi-format-list-bulleted me-2"></i>
                                    Product Variations
                                </h6>
                            </div>
                            <div class="card-body">
                                <div id="view-variations-container">
                                    <!-- Variations will be loaded here -->
                                </div>
                                
                                <!-- No Variations State -->
                                <div id="view-no-variations" class="text-center py-3">
                                    <i class="mdi mdi-format-list-bulleted text-muted" style="font-size: 2rem; opacity: 0.5;"></i>
                                    <h6 class="text-muted mt-2">No Variations Configured</h6>
                                    <p class="text-muted small">This product doesn't have any variations like size, color, etc.</p>
                                    <button type="button" class="btn btn-outline-warning btn-sm mt-2" onclick="manageVariationsFromView()">
                                        <i class="mdi mdi-plus"></i> Add Variations
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }
        
        // Wait a bit more for DOM to be ready
        await new Promise(resolve => setTimeout(resolve, 100));
        
        // Populate modal with statistics data
        populateViewModalWithStatistics(data);
        
    } catch (error) {
        console.error('❌ Error loading product details:', error);
        showAlert('error', 'Failed to load product details: ' + error.message);
        
        // Close modal on error
        const modalElement = document.getElementById('viewProductModal');
        const modalInstance = bootstrap.Modal.getInstance(modalElement);
        if (modalInstance) {
            modalInstance.hide();
        }
    }
}

// Populate view modal with product data and statistics - COMPLETE VERSION
function populateViewModalWithStatistics(data) {
    try {
        const product = data.product;
        
        if (!product) {
            console.error('No product data available');
            return;
        }
        
        // FIXED: Calculate effective stock based on whether product has variations
        // We need to fetch variation stock if product has variations
        const baseStock = parseInt(product.stock || 0);
        const costPrice = parseFloat(product.cost_price || 0);
        const sellingPrice = parseFloat(product.price || 0);
        const profit = sellingPrice - costPrice;
        const profitMargin = sellingPrice > 0 ? ((profit / sellingPrice) * 100) : 0;
        
        // Basic information with null checks
        const nameElement = document.getElementById('view-product-name');
        if (nameElement) nameElement.textContent = product.name || 'Unnamed Product';
        
        const skuElement = document.getElementById('view-product-sku');
        if (skuElement) skuElement.textContent = `SKU: ${product.sku || 'Not set'}`;
        
        const categoryElement = document.getElementById('view-product-category');
        if (categoryElement) categoryElement.textContent = product.category_name || 'Uncategorized';
        
        const descriptionElement = document.getElementById('view-product-description');
        if (descriptionElement) descriptionElement.textContent = product.description || 'No description available.';
        
        // Financial Information with null checks
        const costPriceElement = document.getElementById('view-cost-price');
        if (costPriceElement) costPriceElement.textContent = `₱${costPrice.toFixed(2)}`;
        
        const sellingPriceElement = document.getElementById('view-selling-price');
        if (sellingPriceElement) sellingPriceElement.textContent = `₱${sellingPrice.toFixed(2)}`;
        
        const profitElement = document.getElementById('view-profit');
        if (profitElement) profitElement.textContent = `₱${profit.toFixed(2)}`;
        
        const profitMarginElement = document.getElementById('view-profit-margin');
        if (profitMarginElement) profitMarginElement.textContent = `${profitMargin.toFixed(2)}%`;
        
        // Stock and inventory calculations - FIXED VARIATION STOCK LOGIC
        // Use total_stock from API response which already calculates variation stock correctly
        const hasVariations = parseInt(product.has_variations || 0) === 1 || parseInt(product.variation_count || 0) > 0;
        
        let effectiveStock;
        if (hasVariations && product.total_stock !== undefined) {
            // For products with variations: use total_stock (sum of variation stocks)
            effectiveStock = Math.max(0, parseInt(product.total_stock || 0));
        } else {
            // For products without variations: use base stock
            effectiveStock = Math.max(0, baseStock);
        }
        
        console.log('Stock calculation:', { baseStock, hasVariations, total_stock: product.total_stock, effectiveStock });
        
        // Stock badge with null check - FIXED to use effectiveStock
        const stockBadge = document.getElementById('view-stock-badge');
        if (stockBadge) {
            if (effectiveStock === 0) {
                stockBadge.className = 'badge bg-danger';
                stockBadge.textContent = 'Out of Stock';
            } else if (effectiveStock <= 10) {
                stockBadge.className = 'badge bg-warning text-dark';
                stockBadge.textContent = 'Low Stock';
            } else {
                stockBadge.className = 'badge bg-success';
                stockBadge.textContent = 'In Stock';
            }
        }
        
        const currentStockElement = document.getElementById('view-current-stock');
        if (currentStockElement) currentStockElement.textContent = effectiveStock;
        
        const inventoryValue = effectiveStock * sellingPrice;
        const potentialProfit = effectiveStock * profit;
        
        const inventoryValueElement = document.getElementById('view-inventory-value');
        if (inventoryValueElement) inventoryValueElement.textContent = `₱${inventoryValue.toFixed(2)}`;
        
        const potentialProfitElement = document.getElementById('view-potential-profit');
        if (potentialProfitElement) potentialProfitElement.textContent = `₱${potentialProfit.toFixed(2)}`;
        
        const unitsSoldElement = document.getElementById('view-units-sold');
        if (unitsSoldElement) unitsSoldElement.textContent = product.units_sold || '0';
        
        // Sales Performance Statistics
        const stats = data.order_stats || {};
        const hasSalesData = stats.times_ordered > 0;
        
        // Update sales metrics with null checks
        const timesOrderedElement = document.getElementById('view-times-ordered');
        if (timesOrderedElement) timesOrderedElement.textContent = stats.times_ordered || '0';
        
        const unitsSoldStatElement = document.getElementById('view-units-sold-stat');
        if (unitsSoldStatElement) unitsSoldStatElement.textContent = stats.total_units_sold || '0';
        
        const totalRevenueElement = document.getElementById('view-total-revenue');
        if (totalRevenueElement) totalRevenueElement.textContent = `₱${(stats.total_revenue || 0).toFixed(2)}`;
        
        const avgPriceElement = document.getElementById('view-avg-price');
        if (avgPriceElement) avgPriceElement.textContent = `₱${(stats.avg_selling_price || 0).toFixed(2)}`;
        
        const popularVariationElement = document.getElementById('view-popular-variation');
        if (popularVariationElement) popularVariationElement.textContent = stats.most_popular_variation || '-';
        
        const lastSoldElement = document.getElementById('view-last-sold');
        if (lastSoldElement) lastSoldElement.textContent = stats.last_sold_formatted || 'Never';
        
        // Show/hide no sales data state
        const noSalesDataElement = document.getElementById('view-no-sales-data');
        if (noSalesDataElement) {
            noSalesDataElement.style.display = hasSalesData ? 'none' : 'block';
        }
        
        console.log('✅ Financial and sales information populated successfully');
        
        // Load product images with the fixed function
        loadProductImagesForView(product);
        
        // Load product variations if they exist
        loadProductVariationsForView(product.id);
        
        console.log('✅ Complete product modal populated successfully');
        
    } catch (error) {
        console.error('❌ Error in populateViewModalWithStatistics:', error);
        showAlert('error', 'Error displaying product details: ' + error.message);
    }
}

// Load product images for view modal - FIXED VERSION
function loadProductImagesForView(product) {
    try {
        // Use setTimeout to ensure modal DOM is fully rendered
        setTimeout(() => {
            const mainImage = document.getElementById('view-main-image');
            const thumbnailsContainer = document.getElementById('view-thumbnails-container');
            const noImagesState = document.getElementById('view-no-images');
            const thumbnailsSection = document.getElementById('view-image-thumbnails');
            
            // More comprehensive null checks with specific error handling
            if (!mainImage) {
                console.error('view-main-image element not found');
                return;
            }
            if (!thumbnailsContainer) {
                console.error('view-thumbnails-container element not found');
                return;
            }
            if (!noImagesState) {
                console.error('view-no-images element not found');
                return;
            }
            if (!thumbnailsSection) {
                console.error('view-image-thumbnails element not found');
                return;
            }
            
            // Collect all images using the properly generated URLs from server
            const allImages = [];
            
            if (product && product.image_url) {
                allImages.push(product.image_url);
            }
            
            if (product && product.additional_images && Array.isArray(product.additional_images)) {
                product.additional_images.forEach(img => {
                    if (img && img.url) {
                        allImages.push(img.url);
                    }
                });
            }
            
            if (allImages.length === 0) {
                mainImage.src = '<?= base_url("images/branding/paxs-logo.png") ?>';
                mainImage.onerror = function() { this.src = '<?= base_url("images/branding/paxs-logo.png") ?>'; };
                noImagesState.style.display = 'block';
                thumbnailsSection.style.display = 'none';
                return;
            }
            
            // Set main image with error handling
            mainImage.src = allImages[0];
            mainImage.onerror = function() { this.src = '<?= base_url("images/branding/paxs-logo.png") ?>'; };
            
            // Show thumbnails
            noImagesState.style.display = 'none';
            thumbnailsSection.style.display = 'block';
            
            // Update image count with null check
            const imagesCountElement = document.getElementById('view-images-count');
            if (imagesCountElement) {
                imagesCountElement.textContent = allImages.length;
            } else {
                console.warn('view-images-count element not found');
            }
            
            // Display thumbnails (simple version - no pagination for now)
            if (thumbnailsContainer) {
                thumbnailsContainer.innerHTML = allImages.slice(0, 4).map((url, index) => `
                    <div class="col-3">
                        <img src="${url}" alt="Product Image ${index + 1}" 
                             class="img-thumbnail" 
                             style="cursor: pointer; height: 60px; object-fit: cover;"
                             onclick="setMainImage('${url}')"
                             onerror="handleImageError(this)">
                    </div>
                `).join('');
            }
        }, 100); // Small delay to ensure DOM is ready
    } catch (error) {
        console.error('Error in loadProductImagesForView:', error);
    }
}

// Set main image in view modal
function setMainImage(imageUrl) {
    const mainImage = document.getElementById('view-main-image');
    if (mainImage) {
        mainImage.src = imageUrl;
        mainImage.onerror = function() { this.src = '<?= base_url("images/branding/paxs-logo.png") ?>'; };
    }
}

// Navigate images (simple version)
function navigateImages(direction) {
    // Simple implementation - could be enhanced
    console.log('Navigate images:', direction);
}

// Load product variations for view modal (enhanced with sales data)
function loadProductVariationsForView(productId) {
    const container = document.getElementById('view-variations-container');
    const noVariationsState = document.getElementById('view-no-variations');
    
    if (!container || !noVariationsState) {
        console.error('Required variation containers not found');
        return;
    }
    
    fetch(`<?= base_url('admin/inventory/variations') ?>/${productId}`, {
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.variations && data.variations.length > 0) {
            noVariationsState.style.display = 'none';
            container.innerHTML = buildVariationsTable(data.variations, currentViewProduct);
        } else {
            noVariationsState.style.display = 'block';
            container.innerHTML = '';
        }
    })
    .catch(error => {
        console.error('Load variations error:', error);
        noVariationsState.style.display = 'block';
        container.innerHTML = '';
    });
}

// Build variations table with financial and stock information
function buildVariationsTable(variations, product) {
    if (!variations || variations.length === 0) {
        return '<div class="alert alert-info">No variations configured for this product.</div>';
    }
    
    const basePrice = parseFloat(product?.price || 0);
    const baseCost = parseFloat(product?.cost_price || 0);
    
    let tableHTML = `
        <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>Variation Type</th>
                        <th>Options</th>
                        <th class="text-end">Stock</th>
                        <th class="text-end">Selling Price</th>
                        <th class="text-end">Profit/Unit</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
    `;
    
    variations.forEach(variation => {
        if (variation.options && variation.options.length > 0) {
            variation.options.forEach((option, index) => {
                const stock = Math.max(0, parseInt(option.stock_adjustment || 0)); // Ensure never negative
                const priceAdjustment = parseFloat(option.price_adjustment || 0);
                const finalPrice = basePrice + priceAdjustment;
                const profit = finalPrice - baseCost;
                
                const stockClass = stock === 0 ? 'text-danger' : 
                                 stock <= 10 ? 'text-warning' : 'text-success';
                
                const stockBadge = stock === 0 ? '<span class="badge bg-danger">Out</span>' :
                                 stock <= 10 ? '<span class="badge bg-warning text-dark">Low</span>' :
                                 '<span class="badge bg-success">OK</span>';
                
                const profitClass = profit > 0 ? 'text-success' : 
                                  profit < 0 ? 'text-danger' : 'text-muted';
                
                tableHTML += `
                    <tr>
                        ${index === 0 ? `<td rowspan="${variation.options.length}" class="align-middle">
                            <strong>${variation.variation_name}</strong>
                            ${variation.is_required == 1 ? '<br><span class="badge bg-danger">Required</span>' : '<br><span class="badge bg-secondary">Optional</span>'}
                        </td>` : ''}
                        <td>
                            <span class="fw-bold">${option.option_name}</span>
                            ${priceAdjustment !== 0 ? `<br><small class="text-muted">Price adjustment: ${priceAdjustment >= 0 ? '+' : ''}₱${priceAdjustment.toFixed(2)}</small>` : ''}
                        </td>
                        <td class="text-end ${stockClass}">
                            <strong>${stock}</strong>
                        </td>
                        <td class="text-end">
                            <strong>₱${finalPrice.toFixed(2)}</strong>
                            ${priceAdjustment !== 0 ? `<br><small class="text-muted">Base + ${priceAdjustment >= 0 ? '+' : ''}₱${priceAdjustment.toFixed(2)}</small>` : ''}
                        </td>
                        <td class="text-end ${profitClass}">
                            <strong>₱${profit.toFixed(2)}</strong>
                            <br><small class="text-muted">${finalPrice > 0 ? ((profit / finalPrice) * 100).toFixed(1) : 0}%</small>
                        </td>
                        <td class="text-center">${stockBadge}</td>
                    </tr>
                `;
            });
        } else {
            tableHTML += `
                <tr>
                    <td><strong>${variation.variation_name}</strong></td>
                    <td colspan="5" class="text-muted text-center">No options configured</td>
                </tr>
            `;
        }
    });
    
    tableHTML += `
                </tbody>
            </table>
        </div>
        
        <div class="mt-3">
            <div class="row">
                <div class="col-md-6">
                    <div class="card bg-light">
                        <div class="card-body p-3">
                            <h6 class="card-title mb-2">Stock Summary</h6>
                            <div class="d-flex justify-content-between">
                                <span>Base Stock:</span>
                                <strong>${product?.stock || 0}</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Variation Stock:</span>
                                <strong>${calculateTotalVariationStock(variations)}</strong>
                            </div>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between text-primary">
                                <span><strong>Total Stock:</strong></span>
                                <strong>${(parseInt(product?.stock || 0) + calculateTotalVariationStock(variations))}</strong>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card bg-light">
                        <div class="card-body p-3">
                            <h6 class="card-title mb-2">Price Range</h6>
                            <div class="d-flex justify-content-between">
                                <span>Lowest Price:</span>
                                <strong>₱${calculatePriceRange(variations, basePrice).min.toFixed(2)}</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Highest Price:</span>
                                <strong>₱${calculatePriceRange(variations, basePrice).max.toFixed(2)}</strong>
                            </div>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between text-info">
                                <span><strong>Avg. Profit:</strong></span>
                                <strong>₱${calculateAverageProfit(variations, basePrice, baseCost).toFixed(2)}</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    return tableHTML;
}

// Helper function to calculate total variation stock
function calculateTotalVariationStock(variations) {
    let total = 0;
    if (!variations || !Array.isArray(variations)) {
        return 0;
    }
    
    variations.forEach(variation => {
        if (variation.options && Array.isArray(variation.options)) {
            variation.options.forEach(option => {
                const stock = parseInt(option.stock_adjustment || 0);
                total += Math.max(0, stock); // Ensure no negative stock is added
            });
        }
    });
    return total;
}

// Helper function to calculate price range
function calculatePriceRange(variations, basePrice) {
    let prices = [basePrice];
    
    if (!variations || !Array.isArray(variations)) {
        return { min: basePrice, max: basePrice };
    }
    
    variations.forEach(variation => {
        if (variation.options && Array.isArray(variation.options)) {
            variation.options.forEach(option => {
                const adjustment = parseFloat(option.price_adjustment || 0);
                const finalPrice = basePrice + adjustment;
                if (finalPrice >= 0) { // Only add valid prices
                    prices.push(finalPrice);
                }
            });
        }
    });
    
    return {
        min: Math.min(...prices),
        max: Math.max(...prices)
    };
}

// Helper function to calculate average profit
function calculateAverageProfit(variations, basePrice, baseCost) {
    let profits = [];
    
    // Base profit
    const baseProfit = basePrice - baseCost;
    if (baseProfit >= 0) {
        profits.push(baseProfit);
    }
    
    if (variations && Array.isArray(variations)) {
        variations.forEach(variation => {
            if (variation.options && Array.isArray(variation.options)) {
                variation.options.forEach(option => {
                    const adjustment = parseFloat(option.price_adjustment || 0);
                    const finalPrice = basePrice + adjustment;
                    const profit = finalPrice - baseCost;
                    if (profit >= 0) { // Only include valid profits
                        profits.push(profit);
                    }
                });
            }
        });
    }
    
    return profits.length > 0 ? profits.reduce((a, b) => a + b) / profits.length : 0;
}

// Load product variations with sales performance data
function loadProductVariationsForViewWithSales(productId, variationsData) {
    const container = document.getElementById('view-variations-container');
    const noVariationsState = document.getElementById('view-no-variations');
    
    if (!variationsData || variationsData.length === 0) {
        noVariationsState.style.display = 'block';
        container.innerHTML = '';
        return;
    }
    
    noVariationsState.style.display = 'none';
    
    // Build variations table with sales performance
    let tableHTML = `
        <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Variation</th>
                        <th class="text-end">Final Price</th>
                        <th class="text-end">Profit/Unit</th>
                        <th class="text-end">Units Sold</th>
                        <th class="text-end">Revenue</th>
                    </tr>
                </thead>
                <tbody>
    `;
    
    variationsData.forEach(variation => {
        const finalPrice = parseFloat(variation.final_price || 0);
        const profit = parseFloat(variation.profit_per_unit || 0);
        const unitsSold = parseInt(variation.units_sold || 0);
        const revenue = parseFloat(variation.revenue || 0);
        
        const profitClass = profit > 0 ? 'text-success' : (profit < 0 ? 'text-danger' : 'text-muted');
        const salesClass = unitsSold > 0 ? 'fw-bold text-primary' : 'text-muted';
        
        tableHTML += `
            <tr>
                <td><strong>${variation.option_name}</strong></td>
                <td class="text-end">₱${finalPrice.toFixed(2)}</td>
                <td class="text-end ${profitClass}">₱${profit.toFixed(2)}</td>
                <td class="text-end ${salesClass}">${unitsSold}</td>
                <td class="text-end">₱${revenue.toFixed(2)}</td>
            </tr>
        `;
    });
    
    tableHTML += `
                </tbody>
            </table>
        </div>
    `;
    
    container.innerHTML = tableHTML;
}

// Helper function to edit product from view modal
function editProductFromView() {
    if (currentViewProduct) {
        // Close view modal
        const viewModal = bootstrap.Modal.getInstance(document.getElementById('viewProductModal'));
        if (viewModal) {
            viewModal.hide();
        }
        // Open edit modal
        editProduct(currentViewProduct.id);
    }
}

// Helper function to manage variations from view modal
function manageVariationsFromView() {
    if (currentViewProduct) {
        // Close view modal
        const viewModal = bootstrap.Modal.getInstance(document.getElementById('viewProductModal'));
        if (viewModal) {
            viewModal.hide();
        }
        // Open variations modal
        manageVariations(currentViewProduct.id, currentViewProduct.name, currentViewProduct.cost_price || 0);
    }
}

// Keep the old description line for compatibility
function placeholder_for_old_code() {
    document.getElementById('view-product-description').textContent = product.description || 'No description available.';
    
    // Stock badge
    const stockBadge = document.getElementById('view-stock-badge');
    if (stock === 0) {
        stockBadge.className = 'badge bg-danger';
        stockBadge.textContent = 'Out of Stock';
    } else if (stock <= 10) {
        stockBadge.className = 'badge bg-warning text-dark';
        stockBadge.textContent = 'Low Stock';
    } else {
        stockBadge.className = 'badge bg-success';
        stockBadge.textContent = 'In Stock';
    }
    
    // Financial details
    document.getElementById('view-cost-price').textContent = `₱${costPrice.toFixed(2)}`;
    document.getElementById('view-selling-price').textContent = `₱${price.toFixed(2)}`;
    document.getElementById('view-profit').textContent = `₱${profit.toFixed(2)}`;
    document.getElementById('view-profit-margin').textContent = `${profitMargin.toFixed(1)}%`;
    
    document.getElementById('view-current-stock').textContent = stock.toString();
    document.getElementById('view-inventory-value').textContent = `₱${inventoryValue.toFixed(2)}`;
    document.getElementById('view-potential-profit').textContent = `₱${potentialProfit.toFixed(2)}`;
    document.getElementById('view-units-sold').textContent = product.total_sold || '0';
    
    // Statistics
    document.getElementById('view-created-date').textContent = product.created_at ? 
        new Date(product.created_at).toLocaleDateString() : '-';
    document.getElementById('view-updated-date').textContent = product.updated_at ? 
        new Date(product.updated_at).toLocaleDateString() : '-';
    document.getElementById('view-min-stock').textContent = product.min_stock || '10';
    document.getElementById('view-reorder-needed').textContent = stock <= 10 ? 'Yes' : 'No';
    
    // Load product images
    loadProductImagesForView(product);
    
    // Load product variations
    loadProductVariationsForView(product.id);
}

// Legacy loadProductImagesForView function - REMOVED to prevent conflicts
// This duplicate function has been removed to prevent JavaScript conflicts
// The main implementation above handles all image loading for the view modal

// Update image thumbnails with pagination
function updateImageThumbnails(images) {
    const container = document.getElementById('view-thumbnails-container');
    const countElement = document.getElementById('view-images-count');
    const paginationInfo = document.getElementById('view-pagination-info');
    const prevBtn = document.getElementById('view-images-prev');
    const nextBtn = document.getElementById('view-images-next');
    
    if (!container || !countElement || !paginationInfo || !prevBtn || !nextBtn) {
        console.error('Required DOM elements not found for image thumbnails');
        return;
    }
    
    countElement.textContent = images.length;
    
    const startIndex = currentImagePage * imagesPerPage;
    const endIndex = Math.min(startIndex + imagesPerPage, images.length);
    const visibleImages = images.slice(startIndex, endIndex);
    
    container.innerHTML = visibleImages.map((image, index) => `
        <div class="col-3">
            <img src="${image.url}" alt="Product Image" 
                 class="img-fluid rounded shadow-sm" 
                 style="width: 100%; height: 60px; object-fit: cover; cursor: pointer;"
                 onclick="setMainImage('${image.url}')">
        </div>
    `).join('');
    
    // Update pagination info
    paginationInfo.textContent = `Showing ${startIndex + 1}-${endIndex} of ${images.length} images`;
    
    // Update navigation buttons
    prevBtn.disabled = currentImagePage === 0;
    nextBtn.disabled = endIndex >= images.length;
}

// Navigate images
function navigateImages(direction) {
    if (!currentViewProduct) return;
    
    const images = getProductImages(currentViewProduct);
    const maxPage = Math.ceil(images.length / imagesPerPage) - 1;
    
    currentImagePage += direction;
    currentImagePage = Math.max(0, Math.min(currentImagePage, maxPage));
    
    updateImageThumbnails(images);
}

// Set main image
function setMainImage(imageUrl) {
    document.getElementById('view-main-image').src = imageUrl;
}

// Get product images helper
function getProductImages(product) {
    const images = [];
    
    if (product.image) {
        images.push({
            url: '<?= base_url("product-image/") ?>' + product.image,
            name: product.image
        });
    }
    
    // Add additional images if they exist
    if (product.images && typeof product.images === 'string') {
        try {
            const additionalImages = JSON.parse(product.images);
            additionalImages.forEach(img => {
                images.push({
                    url: '<?= base_url("product-image/") ?>' + img,
                    name: img
                });
            });
        } catch (e) {
            console.log('No additional images to parse');
        }
    }
    
    return images;
}

// Edit product from view modal
function editProductFromView() {
    if (currentViewProduct) {
        bootstrap.Modal.getInstance(document.getElementById('viewProductModal')).hide();
        setTimeout(() => {
            editProduct(currentViewProduct.id);
        }, 300);
    }
}

// Manage variations from view modal
function manageVariationsFromView() {
    if (currentViewProduct) {
        bootstrap.Modal.getInstance(document.getElementById('viewProductModal')).hide();
        setTimeout(() => {
            manageVariations(currentViewProduct.id, currentViewProduct.name, currentViewProduct.cost_price || 0);
        }, 300);
    }
}

// Load product variations for view modal - OPTIMIZED with stock display
function loadProductVariationsForView(productId) {
    fetch(`<?= base_url('admin/inventory/variations') ?>/${productId}`, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        const container = document.getElementById('view-variations-container');
        const noVariations = document.getElementById('view-no-variations');
        
        if (data.success && data.variations && data.variations.length > 0) {
            container.style.display = 'block';
            noVariations.style.display = 'none';
            
            // Calculate total variation stock
            let totalVariationStock = 0;
            
            container.innerHTML = data.variations.map(variation => {
                const requiredBadge = variation.is_required == '1' 
                    ? '<span class="badge bg-danger ms-2">Required</span>'
                    : '<span class="badge bg-secondary ms-2">Optional</span>';
                
                // Build options with stock info
                let optionsHtml = '';
                if (variation.options && variation.options.length > 0) {
                    optionsHtml = `
                        <div class="table-responsive mt-2">
                            <table class="table table-sm table-bordered mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Option</th>
                                        <th class="text-end">Price</th>
                                        <th class="text-center">Stock</th>
                                        <th class="text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${variation.options.map(option => {
                                        const stock = parseInt(option.stock_adjustment) || 0;
                                        const price = parseFloat(option.price_adjustment) || 0;
                                        totalVariationStock += stock;
                                        
                                        // Stock status badge
                                        let stockBadge, stockClass;
                                        if (stock === 0) {
                                            stockBadge = '<span class="badge bg-danger">Out of Stock</span>';
                                            stockClass = 'text-danger fw-bold';
                                        } else if (stock <= 10) {
                                            stockBadge = '<span class="badge bg-warning text-dark">Low Stock</span>';
                                            stockClass = 'text-warning fw-bold';
                                        } else {
                                            stockBadge = '<span class="badge bg-success">In Stock</span>';
                                            stockClass = 'text-success fw-bold';
                                        }
                                        
                                        return `
                                            <tr>
                                                <td>
                                                    <strong>${option.option_name}</strong>
                                                </td>
                                                <td class="text-end">
                                                    <span class="text-primary fw-bold">₱${price.toFixed(2)}</span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="${stockClass}">${stock}</span>
                                                </td>
                                                <td class="text-center">
                                                    ${stockBadge}
                                                </td>
                                            </tr>
                                        `;
                                    }).join('')}
                                </tbody>
                            </table>
                        </div>
                    `;
                } else {
                    optionsHtml = '<div class="text-muted small mt-2"><i class="mdi mdi-alert-circle me-1"></i>No options configured</div>';
                }
                
                // Calculate variation total stock
                const variationTotalStock = variation.options ? 
                    variation.options.reduce((sum, opt) => sum + (parseInt(opt.stock_adjustment) || 0), 0) : 0;
                
                return `
                    <div class="border rounded p-3 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="mb-0">
                                <i class="mdi mdi-tag me-1"></i>
                                ${variation.variation_name}
                                ${requiredBadge}
                            </h6>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-info">
                                    <i class="mdi mdi-package-variant me-1"></i>
                                    Total: ${variationTotalStock} units
                                </span>
                                <small class="text-muted">
                                    ${variation.options ? variation.options.length : 0} option(s)
                                </small>
                            </div>
                        </div>
                        ${optionsHtml}
                    </div>
                `;
            }).join('');
            
            // Add total stock summary at the bottom
            container.innerHTML += `
                <div class="alert alert-info mt-3 mb-0">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <i class="mdi mdi-information me-2"></i>
                            <strong>Total Variation Stock:</strong>
                        </div>
                        <span class="badge bg-primary fs-6">${totalVariationStock} units</span>
                    </div>
                </div>
            `;
        } else {
            container.style.display = 'none';
            noVariations.style.display = 'block';
        }
    })
    .catch(error => {
        console.error('Error loading variations:', error);
        const container = document.getElementById('view-variations-container');
        const noVariations = document.getElementById('view-no-variations');
        container.style.display = 'none';
        noVariations.style.display = 'block';
    });
}
// The populateEditModal function is properly defined above - this duplicate code block is removed

// Update stock
function updateStock(productId, productName, currentStock, minStock, imageUrl, sku) {
    openStockModal(productId, productName, currentStock, minStock || 0, imageUrl || '', sku || '');
}

// Open stock update modal (variation-aware)
function openStockModal(productId, stockData = null) {
    console.log('📦 [STOCK] Open Stock Modal Called - Product ID:', productId, 'Type:', typeof productId);
    
    if (!productId || productId === 0 || productId === '0') {
        console.error('❌ [STOCK] Invalid product ID:', productId);
        showAlert('error', 'Product ID is required for stock modal');
        return;
    }
    
    // Fetch product details
    fetch('<?= base_url('admin/inventory/get-product') ?>/' + productId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const product = data.product;
                
                // Populate modal with product data
                document.getElementById('stock-product-id').value = product.id;
                document.getElementById('stock-product-name').textContent = product.name;
                document.getElementById('stock-product-sku').textContent = product.sku ? `SKU: ${product.sku}` : 'SKU: -';
                
                // Set product image
                const imageUrl = product.image ? `<?= base_url('product-image/') ?>${product.image}` : '<?= base_url("images/branding/paxs-logo.png") ?>';
                document.getElementById('stock-product-image').src = imageUrl;
                document.getElementById('stock-product-image').onerror = function() { this.src = '<?= base_url("images/branding/paxs-logo.png") ?>'; };
                
                // Check if product has variations
                checkProductVariationsForStock(product.id, product.stock || 0);
                
                // Show modal
                const modal = new bootstrap.Modal(document.getElementById('stockUpdateModal'));
                modal.show();
            } else {
                showAlert('error', 'Error loading product details: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error fetching product:', error);
            showAlert('error', 'Error loading product details');
        });
}

// Check if product has variations and load variation stocks
function checkProductVariationsForStock(productId, baseStock) {
    fetch(`<?= base_url('admin/inventory/variations') ?>/${productId}`, {
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.variations && data.variations.length > 0) {
            // Product has variations
            document.getElementById('stock-has-variations').value = '1';
            showVariationStockInputs(data.variations, baseStock);
        } else {
            // Product has no variations
            document.getElementById('stock-has-variations').value = '0';
            showSimpleStockInput(baseStock);
        }
    })
    .catch(error => {
        console.error('Error checking variations:', error);
        // Fallback to simple stock input
        document.getElementById('stock-has-variations').value = '0';
        showSimpleStockInput(baseStock);
    });
}

// Show simple stock input (no variations)
function showSimpleStockInput(currentStock) {
    document.getElementById('simple-stock-container').style.display = 'block';
    document.getElementById('variation-stock-container').style.display = 'none';
    document.getElementById('current-stock-edit').value = currentStock || 0;
    updateStockStatus(currentStock || 0);
}

// Show variation stock inputs
function showVariationStockInputs(variations, baseStock) {
    document.getElementById('simple-stock-container').style.display = 'none';
    document.getElementById('variation-stock-container').style.display = 'block';
    document.getElementById('base-stock-edit').value = baseStock || 0;
    
    const variationsList = document.getElementById('variation-stocks-list');
    variationsList.innerHTML = '';
    
    variations.forEach(variation => {
        const variationCard = document.createElement('div');
        variationCard.className = 'card mb-3';
        
        let optionsHtml = '';
        if (variation.options && variation.options.length > 0) {
            optionsHtml = variation.options.map(option => `
                <div class="row mb-2">
                    <div class="col-6">
                        <strong>${option.option_name}</strong>
                    </div>
                    <div class="col-6">
                        <input type="number" 
                               class="form-control form-control-sm variation-stock-input" 
                               data-option-id="${option.id}" 
                               value="${option.stock_adjustment || 0}" 
                               min="0" 
                               placeholder="Stock">
                    </div>
                </div>
            `).join('');
        } else {
            optionsHtml = '<p class="text-muted small">No options available</p>';
        }
        
        variationCard.innerHTML = `
            <div class="card-header bg-light">
                <h6 class="mb-0">
                    <i class="mdi mdi-tag me-2"></i>${variation.variation_name}
                    ${variation.is_required ? '<span class="badge bg-danger ms-2">Required</span>' : ''}
                </h6>
            </div>
            <div class="card-body">
                ${optionsHtml}
            </div>
        `;
        
        variationsList.appendChild(variationCard);
    });
    
    // Calculate and update total stock
    updateVariationStockStatus();
    
    // Add event listeners to variation stock inputs
    document.querySelectorAll('.variation-stock-input').forEach(input => {
        input.addEventListener('input', updateVariationStockStatus);
    });
    
    // Add event listener to base stock input
    document.getElementById('base-stock-edit').addEventListener('input', updateVariationStockStatus);
}

// Update stock status for variation stocks
function updateVariationStockStatus() {
    const baseStock = parseInt(document.getElementById('base-stock-edit').value) || 0;
    const variationStocks = document.querySelectorAll('.variation-stock-input');
    
    let totalVariationStock = 0;
    variationStocks.forEach(input => {
        totalVariationStock += parseInt(input.value) || 0;
    });
    
    const totalStock = baseStock + totalVariationStock;
    updateStockStatus(totalStock);
}

// Update stock status display
function updateStockStatus(stock) {
    const statusDisplay = document.getElementById('stock-status-display');
    let statusClass = 'bg-secondary';
    let statusText = 'Unknown';
    
    if (stock <= 0) {
        statusClass = 'bg-danger';
        statusText = 'Out of Stock';
    } else if (stock <= 10) {
        statusClass = 'bg-warning';
        statusText = 'Low Stock';
    } else {
        statusClass = 'bg-success';
        statusText = 'In Stock';
    }
    
    statusDisplay.innerHTML = `<span class="badge ${statusClass}">${statusText} (${stock} units)</span>`;
}

// Listen for stock input changes
document.addEventListener('DOMContentLoaded', function() {
    const stockInput = document.getElementById('current-stock-edit');
    if (stockInput) {
        stockInput.addEventListener('input', function() {
            const stock = parseInt(this.value) || 0;
            updateStockStatus(stock);
        });
    }
});

// Update stock (handles both simple and variation stocks)
function updateSimpleStock() {
    const productId = document.getElementById('stock-product-id').value;
    const hasVariations = document.getElementById('stock-has-variations').value === '1';
    
    if (!productId) {
        showAlert('error', 'Product ID is missing');
        return;
    }
    
    let requestData = {
        id: productId
    };
    
    if (hasVariations) {
        // Collect variation stocks
        const variationStocks = {};
        const variationInputs = document.querySelectorAll('.variation-stock-input');
        
        variationInputs.forEach(input => {
            const optionId = input.getAttribute('data-option-id');
            const stock = parseInt(input.value) || 0;
            
            if (stock < 0) {
                showAlert('error', 'Stock values cannot be negative');
                return;
            }
            
            variationStocks[optionId] = stock;
        });
        
        // Add base stock if set
        const baseStock = parseInt(document.getElementById('base-stock-edit').value) || 0;
        
        requestData.variation_stocks = variationStocks;
        requestData.base_stock = baseStock;
    } else {
        // Simple stock update
        const newStock = document.getElementById('current-stock-edit').value;
        
        if (newStock === '' || newStock < 0) {
            showAlert('error', 'Please enter a valid stock quantity');
            return;
        }
        
        requestData.stock = newStock;
    }
    
    // Send request
    fetch('<?= base_url('admin/inventory/update-stock') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(requestData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('success', 'Stock updated successfully!');
            const modal = bootstrap.Modal.getInstance(document.getElementById('stockUpdateModal'));
            if (modal) modal.hide();
            
            // Refresh inventory data
            loadInventoryData();
            loadInventoryStats();
        } else {
            showAlert('error', 'Error updating stock: ' + (data.message || 'Unknown error'));
        }
    })
    .catch(error => {
        console.error('Error updating stock:', error);
        showAlert('error', 'Error updating stock');
    });
}

// Update stock preview
function updateStockPreview() {
    const action = document.getElementById('stock-action').value;
    const quantity = parseInt(document.getElementById('stock-quantity').value) || 0;
    const currentStock = parseInt(document.getElementById('current-stock-display').value) || 0;
    
    if (!action || !quantity) {
        document.getElementById('stock-preview').classList.add('d-none');
        return;
    }
    
    let newStock;
    let actionText;
    
    switch (action) {
        case 'add':
            newStock = currentStock + quantity;
            actionText = `Add ${quantity} units`;
            break;
        case 'remove':
            newStock = Math.max(0, currentStock - quantity);
            actionText = `Remove ${quantity} units`;
            break;
        case 'set':
            newStock = quantity;
            actionText = `Set stock to ${quantity} units`;
            break;
    }
    
    const previewText = `${actionText} → New stock level: ${newStock} units`;
    document.getElementById('stock-preview-text').textContent = previewText;
    document.getElementById('stock-preview').classList.remove('d-none');
}

// Update product stock
function updateProductStock() {
    if (!validateStockForm()) {
        return;
    }
    
    const formData = {
        product_id: document.getElementById('stock-product-id').value,
        action: document.getElementById('stock-action').value,
        quantity: document.getElementById('stock-quantity').value,
        reason: document.getElementById('stock-reason').value,
        reference: document.getElementById('stock-reference').value,
        notes: document.getElementById('stock-notes').value,
        min_stock_level: document.getElementById('min-stock-level').value
    };
    
    fetch('<?= base_url("admin/inventory/update-stock") ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(formData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('success', 'Stock updated successfully!');
            bootstrap.Modal.getInstance(document.getElementById('stockUpdateModal')).hide();
            loadInventoryData();
            loadInventoryStats();
        } else {
            showAlert('error', data.message || 'Failed to update stock');
        }
    })
    .catch(error => {
        console.error('Update stock error:', error);
        showAlert('error', 'Failed to update stock');
    });
}

// Validate stock form
function validateStockForm() {
    let isValid = true;
    
    // Clear previous validation
    document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    document.querySelectorAll('.invalid-feedback').forEach(el => el.textContent = '');
    
    // Validate required fields
    const requiredFields = {
        'stock-action': 'Please select an action',
        'stock-quantity': 'Please enter quantity',
        'stock-reason': 'Please select a reason'
    };
    
    Object.keys(requiredFields).forEach(fieldId => {
        const field = document.getElementById(fieldId);
        if (field && !field.value) {
            field.classList.add('is-invalid');
            const feedback = field.parentNode.querySelector('.invalid-feedback');
            if (feedback) feedback.textContent = requiredFields[fieldId];
            isValid = false;
        }
    });
    
    // Validate quantity
    const quantity = parseInt(document.getElementById('stock-quantity').value);
    if (isNaN(quantity) || quantity <= 0) {
        const field = document.getElementById('stock-quantity');
        field.classList.add('is-invalid');
        const feedback = field.parentNode.querySelector('.invalid-feedback');
        if (feedback) feedback.textContent = 'Quantity must be greater than 0';
        isValid = false;
    }
    
    return isValid;
}

// Delete product - DEPRECATED: Using Bootstrap modal version instead (see deleteProduct function below)
// This is a legacy function kept for reference, do not use
function deleteProductLegacy(productId, productName) {
    // Use the new Bootstrap modal version instead
    deleteProduct(productId, productName);
}

// Show alert messages - OPTIMIZED with Bootstrap Toast
function showAlert(type, message) {
    const alertClass = type === 'success' ? 'bg-success' : type === 'warning' ? 'bg-warning' : 'bg-danger';
    const iconClass = type === 'success' ? 'mdi-check-circle' : type === 'warning' ? 'mdi-alert' : 'mdi-alert-circle';
    const textClass = type === 'warning' ? 'text-dark' : 'text-white';
    const title = type === 'success' ? 'Success' : type === 'warning' ? 'Warning' : 'Error';
    
    // Create toast container if not exists
    let toastContainer = document.getElementById('toast-container');
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.id = 'toast-container';
        toastContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
        toastContainer.style.zIndex = '9999';
        document.body.appendChild(toastContainer);
    }
    
    // Create toast element
    const toastId = 'toast-' + Date.now();
    const toastHtml = `
        <div id="${toastId}" class="toast ${alertClass} ${textClass}" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-header ${alertClass} ${textClass}">
                <i class="mdi ${iconClass} me-2"></i>
                <strong class="me-auto">${title}</strong>
                <small>Just now</small>
                <button type="button" class="btn-close ${type !== 'warning' ? 'btn-close-white' : ''}" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
            <div class="toast-body">
                ${message}
            </div>
        </div>
    `;
    
    toastContainer.insertAdjacentHTML('beforeend', toastHtml);
    
    const toastElement = document.getElementById(toastId);
    const toast = new bootstrap.Toast(toastElement, {
        autohide: true,
        delay: 5000
    });
    toast.show();
    
    // Remove toast element after it's hidden
    toastElement.addEventListener('hidden.bs.toast', function() {
        toastElement.remove();
    });
}

// Show alert messages in modal - OPTIMIZED with smooth alert
function showModalAlert(type, message) {
    const alertClass = type === 'success' ? 'alert-success' : type === 'warning' ? 'alert-warning' : 'alert-danger';
    const iconClass = type === 'success' ? 'mdi-check-circle' : type === 'warning' ? 'mdi-alert' : 'mdi-alert-circle';
    
    const alertHtml = `
        <div class="alert ${alertClass} alert-dismissible fade show shadow-sm" role="alert" style="animation: slideInDown 0.3s ease-out;">
            <div class="d-flex align-items-center">
                <i class="mdi ${iconClass} me-2" style="font-size: 1.25rem;"></i>
                <div class="flex-grow-1">${message}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        </div>
    `;
    
    // Remove existing modal alerts
    document.querySelectorAll('.modal .alert').forEach(el => el.remove());
    
    // Find visible modal and add alert
    const visibleModal = document.querySelector('.modal.show .modal-body');
    if (visibleModal) {
        visibleModal.insertAdjacentHTML('afterbegin', alertHtml);
        
        // Auto-hide after 4 seconds
        setTimeout(() => {
            const modalAlerts = document.querySelectorAll('.modal .alert');
            modalAlerts.forEach(alert => {
                alert.style.animation = 'slideOutUp 0.3s ease-out forwards';
                setTimeout(() => alert.remove(), 300);
            });
        }, 4000);
    } else {
        // Fallback to main toast if no modal is visible
        showAlert(type, message);
    }
}

// Product Image Error Handling (matching your existing system)
function handleImageError(img) {
    console.log('🖼️ [INVENTORY] Image error:', img.src);
    img.src = '<?= base_url("images/branding/paxs-logo.png") ?>';
    img.onerror = null;
}

// Category Management Functions
function openCategoryModal() {
    const modal = new bootstrap.Modal(document.getElementById('categoryModal'));
    loadCategories();
    modal.show();
}

function loadCategories() {
    showCategoriesLoading();
    
    fetch('<?= base_url("admin/inventory/categories/manage") ?>', {
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayCategories(data.categories);
        } else {
            showModalAlert('error', data.message || 'Failed to load categories');
            showCategoriesEmpty();
        }
    })
    .catch(error => {
        console.error('Categories loading error:', error);
        showModalAlert('error', 'Failed to load categories');
        showCategoriesEmpty();
    })
    .finally(() => {
        hideCategoriesLoading();
    });
}

function displayCategories(categories) {
const tbody = document.getElementById('categories-tbody');
const emptyState = document.getElementById('categories-empty');
const table = tbody.closest('table');

if (categories.length === 0) {
table.style.display = 'none';
emptyState.style.display = 'block';
return;
}

table.style.display = 'table';
emptyState.style.display = 'none';

tbody.innerHTML = categories.map(category => {
const createdDate = new Date(category.created_at).toLocaleDateString();
const productCount = category.product_count || 0;
const products = category.products || [];

// Create products dropdown HTML
const productsDropdownId = `products-dropdown-${category.id}`;
let productsDropdownHtml = '';

if (productCount > 0) {
const productsList = products.map(product => `
<div class="d-flex justify-content-between align-items-center py-1 px-2 border-bottom">
    <div>
        <small class="fw-bold">${product.name}</small>
    <br><small class="text-muted">${product.sku || 'No SKU'}</small>
    </div>
    <div class="text-end">
    <small class="text-success">₱${parseFloat(product.price || 0).toFixed(2)}</small>
<br><small class="text-${product.stock <= 10 ? 'warning' : 'primary'}">${product.stock} stock</small>
</div>
</div>
`).join('');

productsDropdownHtml = `
<div class="dropdown-menu p-0" id="${productsDropdownId}" style="display: none; min-width: 300px; max-height: 200px; overflow-y: auto;">
<div class="dropdown-header bg-light">
<strong>${category.name} Products</strong>
</div>
${productsList}
</div>
`;
}
    
        return `
            <tr>
                <td>
                    <div class="fw-bold">${category.name}</div>
                </td>
                <td>
                    <div class="text-muted">${category.description || 'No description'}</div>
                </td>
                <td>
                    <div class="position-relative">
                        ${productCount > 0 ? 
                            `<button class="btn btn-sm btn-outline-primary dropdown-toggle" 
                                    type="button" 
                                    onclick="toggleProductsDropdown('${productsDropdownId}')" 
                                    title="View ${productCount} products">
                                ${productCount} products
                            </button>` :
                            `<span class="badge bg-secondary">${productCount} products</span>`
                        }
                        ${productsDropdownHtml}
                    </div>
                </td>
                <td>
                    <small class="text-muted">${createdDate}</small>
                </td>
                <td>
                    <div class="d-flex gap-1">
                        <button class="btn btn-outline-primary btn-sm" 
                                onclick="editCategory(${category.id}, '${category.name}', '${category.description || ''}')"
                                title="Edit Category">
                            <i class="mdi mdi-pencil"></i>
                        </button>
                        <button class="btn btn-outline-danger btn-sm" 
                                onclick="deleteCategory(${category.id}, '${category.name}', ${category.product_count || 0})" 
                                title="Delete Category">
                            <i class="mdi mdi-delete"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }).join('');
}

function showCategoriesLoading() {
    document.getElementById('categories-loading').style.display = 'block';
    document.getElementById('categories-empty').style.display = 'none';
    const table = document.querySelector('#categories-tbody').closest('table');
    table.style.display = 'none';
}

function hideCategoriesLoading() {
    document.getElementById('categories-loading').style.display = 'none';
}

function showCategoriesEmpty() {
    document.getElementById('categories-empty').style.display = 'block';
    const table = document.querySelector('#categories-tbody').closest('table');
    table.style.display = 'none';
}

function saveCategory() {
    const name = document.getElementById('category-name').value.trim();
    const description = document.getElementById('category-description').value.trim();
    
    if (!name) {
        showModalAlert('error', 'Category name is required');
        return;
    }
    
    const formData = {
        name: name,
        description: description
    };
    
    fetch('<?= base_url("admin/inventory/categories/store") ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(formData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showModalAlert('success', 'Category created successfully!');
            clearCategoryForm();
            loadCategories();
            loadProductCategories(); // Refresh category dropdown in inventory
        } else {
            showModalAlert('error', data.message || 'Failed to create category');
        }
    })
    .catch(error => {
        console.error('Save category error:', error);
        showModalAlert('error', 'Failed to create category');
    });
}

function clearCategoryForm() {
    document.getElementById('category-name').value = '';
    document.getElementById('category-description').value = '';
    // Clear validation
    document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    document.querySelectorAll('.invalid-feedback').forEach(el => el.textContent = '');
}

// Edit category - USING BOOTSTRAP MODAL
function editCategory(id, name, description) {
    // Show Bootstrap modal for editing
    showEditCategoryModal(id, name, description);
}

// Show edit category modal
function showEditCategoryModal(id, name, description) {
    // Create a temporary modal for editing if not exists
    const modalId = 'editCategoryModal';
    let modal = document.getElementById(modalId);
    
    if (!modal) {
        modal = document.createElement('div');
        modal.id = modalId;
        modal.className = 'modal fade';
        modal.tabIndex = -1;
        modal.innerHTML = `
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title"><i class="mdi mdi-pencil me-2"></i>Edit Category</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="edit-category-id">
                        <div class="form-group mb-3">
                            <label class="form-label">Category Name <span class="text-danger">*</span></label>
                            <input type="text" id="edit-category-name" class="form-control" placeholder="Enter category name">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Description</label>
                            <textarea id="edit-category-description" class="form-control" rows="2" placeholder="Optional description"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary" onclick="saveEditedCategory()"><i class="mdi mdi-content-save me-1"></i>Save Changes</button>
                    </div>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
    }
    
    // Populate and show modal
    document.getElementById('edit-category-id').value = id;
    document.getElementById('edit-category-name').value = name;
    document.getElementById('edit-category-description').value = description || '';
    
    const bsModal = new bootstrap.Modal(modal);
    bsModal.show();
    
    // Focus on name input
    setTimeout(() => {
        document.getElementById('edit-category-name').focus();
    }, 300);
}

// Save edited category
function saveEditedCategory() {
    const id = document.getElementById('edit-category-id').value;
    const newName = document.getElementById('edit-category-name').value.trim();
    const newDescription = document.getElementById('edit-category-description').value.trim();
    
    if (!newName) {
        showModalAlert('error', 'Category name is required');
        return;
    }
    
    const formData = {
        name: newName,
        description: newDescription
    };
    
    fetch('<?= base_url("admin/inventory/categories/update") ?>/' + id, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(formData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Close edit modal
            const editModal = bootstrap.Modal.getInstance(document.getElementById('editCategoryModal'));
            if (editModal) editModal.hide();
            
            showModalAlert('success', 'Category updated successfully!');
            loadCategories();
            loadProductCategories(); // Refresh category dropdown
        } else {
            showModalAlert('error', data.message || 'Failed to update category');
        }
    })
    .catch(error => {
        console.error('Update category error:', error);
        showModalAlert('error', 'Failed to update category');
    });
}

// Delete category - USING BOOTSTRAP MODAL
function deleteCategory(id, name, productCount) {
    if (productCount > 0) {
        showAlert('warning', `Cannot delete "${name}" because it has ${productCount} product(s). Please move or delete those products first.`);
        return;
    }
    
    // Show Bootstrap modal confirmation
    showDeleteConfirmModal({
        title: 'Delete Category',
        subtitle: 'Category will be removed',
        itemName: name,
        message: 'This will permanently delete the category. Products in this category will become uncategorized.',
        requireTyping: false,
        onConfirm: function() {
            fetch('<?= base_url("admin/inventory/categories/delete") ?>/' + id, {
                method: 'POST',  // Changed from DELETE to POST - workaround for hosting providers that block DELETE
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => {
                // Check if response is JSON
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    throw new Error('Server returned non-JSON response. The hosting provider may be blocking this request.');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    showModalAlert('success', 'Category deleted successfully!');
                    loadCategories();
                    loadProductCategories(); // Refresh category dropdown
                } else {
                    showModalAlert('error', data.message || 'Failed to delete category');
                }
            })
            .catch(error => {
                console.error('Delete category error:', error);
                showModalAlert('error', 'Failed to delete category: ' + error.message);
            });
        }
    });
}

console.log('✅ Simple Inventory Management System loaded successfully');

// ========================
// PRODUCT VARIATIONS MANAGEMENT
// ========================

// Open variations management modal
function manageVariations(productId, productName) {
    document.getElementById('variation-product-id').value = productId;
    document.getElementById('variation-product-name').textContent = `Variations for: ${productName}`;
    
    const modal = new bootstrap.Modal(document.getElementById('variationsModal'));
    loadProductVariations(productId);
    modal.show();
}

// Load product variations
function loadProductVariations(productId) {
    showVariationsLoading();
    
    fetch(`<?= base_url("admin/inventory/variations") ?>/${productId}`, {
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayVariations(data.variations);
        } else {
            showModalAlert('error', data.message || 'Failed to load variations');
            showVariationsEmpty();
        }
    })
    .catch(error => {
        console.error('Variations loading error:', error);
        showModalAlert('error', 'Failed to load variations');
        showVariationsEmpty();
    })
    .finally(() => {
        hideVariationsLoading();
    });
}

// Display variations
function displayVariations(variations) {
    const container = document.getElementById('variations-container');
    const emptyState = document.getElementById('variations-empty');
    
    if (!variations || variations.length === 0) {
        container.innerHTML = '';
        emptyState.style.display = 'block';
        return;
    }
    
    emptyState.style.display = 'none';
    
    container.innerHTML = variations.map(variation => {
        const optionsHtml = variation.options && variation.options.length > 0 ? 
            variation.options.map(option => `
                <div class="col-md-4 mb-2">
                    <div class="card border">
                        <div class="card-body p-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>${option.option_name}</strong>
                                </div>
                                <div>
                                    <button class="btn btn-outline-danger btn-sm" onclick="deleteVariationOption(${option.id}, '${option.option_name}')">
                                        <i class="mdi mdi-delete"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `).join('') : '<div class="col-12"><p class="text-muted">No options added yet.</p></div>';
        
        return `
            <div class="card mb-3">
                <div class="card-header bg-light">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0">${variation.variation_name}</h6>
                            <small class="text-muted">${variation.is_required ? 'Required' : 'Optional'}</small>
                        </div>
                        <div>
                            <button class="btn btn-primary btn-sm me-2" onclick="addVariationOption(${variation.id}, '${variation.variation_name}')">
                                <i class="mdi mdi-plus"></i> Add Option
                            </button>
                            <button class="btn btn-outline-danger btn-sm" onclick="deleteVariation(${variation.id}, '${variation.variation_name}')">
                                <i class="mdi mdi-delete"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        ${optionsHtml}
                    </div>
                </div>
            </div>
        `;
    }).join('');
}

// Add variation type
function addVariationType() {
    const productId = document.getElementById('variation-product-id').value;
    const variationName = document.getElementById('new-variation-name').value.trim();
    const isRequired = document.getElementById('new-variation-required').value;
    
    if (!variationName) {
        showModalAlert('error', 'Variation name is required');
        return;
    }
    
    const formData = {
        product_id: productId,
        variation_name: variationName,
        is_required: isRequired
    };
    
    fetch('<?= base_url("admin/inventory/variations/store") ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(formData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showModalAlert('success', 'Variation type added successfully!');
            clearVariationForm();
            loadProductVariations(productId);
        } else {
            showModalAlert('error', data.message || 'Failed to add variation type');
        }
    })
    .catch(error => {
        console.error('Add variation error:', error);
        showModalAlert('error', 'Failed to add variation type');
    });
}

// Add variation option - LEGACY: Now using inline form in displayProductVariations
// This function is kept for backward compatibility but uses the new inline form approach

// Delete variation - LEGACY: Uses old confirm() - see the updated version below
function deleteVariationLegacy(variationId, variationName) {
    // This function is deprecated - use the Bootstrap modal version instead
    deleteVariation(variationId, variationName);
}

// Delete variation option - LEGACY: Uses old confirm() - see the updated version below
function deleteVariationOptionLegacy(optionId, optionName) {
    // This function is deprecated - use the Bootstrap modal version instead
    deleteVariationOption(optionId, optionName);
}

// Clear variation form
function clearVariationForm() {
    document.getElementById('new-variation-name').value = '';
    // Removed: is_required field (now always 1)
}

// Show variations loading
function showVariationsLoading() {
    document.getElementById('variations-loading').style.display = 'block';
    document.getElementById('variations-empty').style.display = 'none';
    document.getElementById('variations-container').innerHTML = '';
}

// Hide variations loading
function hideVariationsLoading() {
    document.getElementById('variations-loading').style.display = 'none';
}

// Show variations empty state
function showVariationsEmpty() {
    document.getElementById('variations-empty').style.display = 'block';
    document.getElementById('variations-container').innerHTML = '';
}

console.log('✅ Simple Inventory Management System loaded successfully');

// Delete product with order validation - USING BOOTSTRAP MODAL
function deleteProduct(productId, productName) {
    console.log('🗑️ [DELETE] Delete Product Called - Product ID:', productId, 'Name:', productName, 'Type:', typeof productId);
    
    if (!productId || productId === 0 || productId === '0') {
        console.error('❌ [DELETE] Invalid product ID:', productId);
        showAlert('error', 'Product ID is required');
        return;
    }
    
    if (!productName) {
        console.error('❌ [DELETE] Invalid product name:', productName);
        showAlert('error', 'Invalid product data');
        return;
    }
    
    console.log('🔵 [DELETE] Checking for active orders...');
    
    // First check if product has active orders
    fetch('<?= base_url("admin/inventory/check-product-orders") ?>/' + productId, {
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        console.log('📦 [DELETE] Order check response:', data);
        if (data.success) {
            if (data.has_active_orders) {
                // Show detailed message about active orders using modal
                let orderDetails = '';
                if (data.order_details && data.order_details.length > 0) {
                    orderDetails = data.order_details.map(order => 
                        `Order #${order.id} - Status: ${order.status}`
                    ).join(', ');
                }
                
                showAlert('warning', 
                    `Cannot delete "${productName}" because it has ${data.active_order_count} active order(s). ` +
                    'Please wait for these orders to be completed or cancelled first.' +
                    (orderDetails ? ` (${orderDetails})` : '')
                );
                return;
            }
            
            console.log('🟢 [DELETE] No active orders, showing confirmation modal');
            
            // No active orders, show Bootstrap modal confirmation
            showDeleteConfirmModal({
                title: 'Delete Product',
                subtitle: 'Permanent deletion',
                itemName: productName,
                message: 'This action cannot be undone and will permanently remove all product data, stock records, and historical information.',
                warningText: 'This product and all its associated data (variations, stock records, images) will be permanently deleted.',
                requireTyping: true,
                onConfirm: function() {
                    console.log('🟢 [DELETE] User confirmed deletion, executing...');
                    performProductDeletion(productId, productName);
                }
            });
        } else {
            showAlert('error', data.message || 'Failed to check product orders');
        }
    })
    .catch(error => {
        console.error('❌ [DELETE] Error checking product orders:', error);
        showAlert('error', 'Failed to verify product orders. Please try again.');
    });
}

// Perform actual product deletion
// Uses POST method as workaround for free hosting providers that block DELETE HTTP method
function performProductDeletion(productId, productName) {
    fetch('<?= base_url("admin/inventory/delete") ?>/' + productId, {
        method: 'POST',  // Changed from DELETE to POST - workaround for hosting providers that block DELETE
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('success', `Product "${productName}" deleted successfully!`);
            loadInventoryData();
            loadInventoryStats();
        } else {
            showAlert('error', data.message || 'Failed to delete product');
        }
    })
    .catch(error => {
        console.error('Delete product error:', error);
        showAlert('error', 'Failed to delete product');
    });
}

// Variation Management Functions
function manageVariations(productId, productName, productCost) {
    console.log('📝 [VARIATIONS] Manage Variations Called - Product ID:', productId, 'Name:', productName, 'Type:', typeof productId);
    
    if (!productId || productId === 0 || productId === '0') {
        console.error('❌ [VARIATIONS] Invalid product ID:', productId);
        showAlert('error', 'Product ID is required');
        return;
    }
    
    document.getElementById('variation-product-id').value = productId;
    document.getElementById('variation-product-name').textContent = `Variations for: ${productName}`;
    
    // Store cost price for profit calculations
    let costInput = document.getElementById('variation-product-cost');
    if (!costInput) {
        costInput = document.createElement('input');
        costInput.type = 'hidden';
        costInput.id = 'variation-product-cost';
        document.getElementById('variationsModal').querySelector('.modal-body').appendChild(costInput);
    }
    costInput.value = productCost || 0;
    
    // Load existing variations
    loadProductVariations(productId);
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('variationsModal'));
    modal.show();
}

function loadProductVariations(productId) {
    if (!productId) {
        console.error('Product ID is required for loading variations');
        return;
    }
    
    showVariationsLoading();
    
    fetch(`<?= base_url('admin/inventory/variations') ?>/${productId}`, {
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        console.log('Variations data:', data);
        if (data.success) {
            displayProductVariations(data.variations || []);
        } else {
            console.error('Failed to load variations:', data.message);
            showModalAlert('error', data.message || 'Failed to load variations');
            showVariationsEmpty();
        }
    })
    .catch(error => {
        console.error('Load variations error:', error);
        showModalAlert('error', 'Failed to load product variations');
        showVariationsEmpty();
    })
    .finally(() => {
        hideVariationsLoading();
    });
}

function displayProductVariations(variations) {
    const container = document.getElementById('variations-container');
    const emptyState = document.getElementById('variations-empty');
    
    if (!variations || variations.length === 0) {
        container.innerHTML = '';
        emptyState.style.display = 'block';
        return;
    }
    
    emptyState.style.display = 'none';
    
    container.innerHTML = variations.map(variation => {
        const options = variation.options || [];
        const productCost = parseFloat(document.getElementById('variation-product-cost')?.value || 0);
            
        const optionsHtml = options.map(option => {
            // Use selling_price if available, otherwise fall back to price_adjustment for backward compatibility
            const sellingPrice = parseFloat(option.selling_price || option.price_adjustment || 0);
            const variationCostPrice = parseFloat(option.cost_price || 0) || productCost; // Use variation cost or fall back to product cost
            const profit = sellingPrice - variationCostPrice;
            const margin = sellingPrice > 0 ? ((profit / sellingPrice) * 100).toFixed(2) : 0;
            const marginColor = margin > 30 ? 'success' : (margin > 10 ? 'warning' : 'danger');
        
        return `
        <div class="d-flex justify-content-between align-items-center py-2 px-3 border rounded mb-2 bg-light">
        <div class="flex-grow-1">
        <span class="fw-bold">${option.option_name}</span>
        <div class="small text-muted mt-1">
        <span class="badge bg-${marginColor}">₱${profit.toFixed(2)} profit (${margin}%)</span>
        </div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
        <div class="d-flex align-items-center gap-1">
        <label class="mb-0 small text-muted">Stock:</label>
        <input type="number" 
           id="stock-input-${option.id}" 
        class="form-control form-control-sm" 
        style="width: 80px;" 
        value="${option.stock_adjustment || 0}" 
        min="0" 
        onchange="updateVariationStock(${option.id})">
        </div>
        <div class="d-flex align-items-center gap-1">
            <label class="mb-0 small text-muted">Cost:</label>
        <div class="input-group" style="width: 120px;">
            <span class="input-group-text">₱</span>
                <input type="number" 
                           id="cost-input-${option.id}" 
                               class="form-control form-control-sm" 
                                   value="${option.cost_price || productCost}" 
                                   step="0.01"
                                   min="0"
                                   placeholder="${productCost}"
                                   onchange="updateVariationCostPrice(${option.id})">
                        </div>
                    </div>
        <div class="d-flex align-items-center gap-1">
            <label class="mb-0 small text-muted">Selling:</label>
        <div class="input-group" style="width: 120px;">
            <span class="input-group-text">₱</span>
                <input type="number" 
                           id="price-input-${option.id}" 
                               class="form-control form-control-sm" 
                                   value="${option.selling_price || option.price_adjustment || 0}" 
                                   step="0.01"
                                   min="0"
                                   onchange="updateVariationSellingPrice(${option.id})">
                        </div>
                    </div>
                    <button type="button" class="btn btn-danger btn-sm" 
                            onclick="deleteVariationOption(${option.id}, '${option.option_name}')">
                        <i class="mdi mdi-delete"></i>
                    </button>
                </div>
            </div>
        `;
                }).join('');
        
        const noOptionsHtml = options.length === 0 ? 
            '<div class="text-muted text-center py-3">No options added yet.</div>' : '';
        
        return `
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-0">${variation.variation_name}</h6>
                        <small class="text-muted">${variation.is_required ? 'Required' : 'Optional'}</small>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-primary btn-sm" 
                                onclick="showAddOptionForm(${variation.id})">
                            <i class="mdi mdi-plus"></i> Add Option
                        </button>
                        <button type="button" class="btn btn-danger btn-sm" 
                                onclick="deleteVariation(${variation.id}, '${variation.variation_name}')">
                            <i class="mdi mdi-delete"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div id="add-option-form-${variation.id}" class="mb-3" style="display: none;">
                        <div class="row">
                            <div class="col-md-8">
                                <input type="text" id="option-name-${variation.id}" class="form-control" 
                                       placeholder="Enter option name (e.g., Small, Red, Cotton)">
                            </div>
                            <div class="col-md-4">
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-success btn-sm" 
                                            onclick="addVariationOption(${variation.id})">
                                        <i class="mdi mdi-check"></i> Add
                                    </button>
                                    <button type="button" class="btn btn-secondary btn-sm" 
                                            onclick="hideAddOptionForm(${variation.id})">
                                        <i class="mdi mdi-close"></i> Cancel
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    ${optionsHtml}
                    ${noOptionsHtml}
                </div>
            </div>
        `;
    }).join('');
}

function showAddOptionForm(variationId) {
    document.getElementById(`add-option-form-${variationId}`).style.display = 'block';
    document.getElementById(`option-name-${variationId}`).focus();
}

function hideAddOptionForm(variationId) {
    const formElement = document.getElementById(`add-option-form-${variationId}`);
    const inputElement = document.getElementById(`option-name-${variationId}`);
    
    // Check if elements exist before trying to access them
    if (formElement) {
        formElement.style.display = 'none';
    }
    
    if (inputElement) {
        inputElement.value = '';
    }
}

function addVariationType() {
    const variationName = document.getElementById('new-variation-name').value.trim();
    const productId = document.getElementById('variation-product-id').value;
    
    if (!variationName) {
        showModalAlert('error', 'Please enter a variation name');
        return;
    }
    
    if (!productId) {
        showModalAlert('error', 'Product ID is missing');
        return;
    }
    
    const formData = {
        product_id: productId,
        variation_name: variationName,
        is_required: 1  // Always required - no user selection needed
    };
    
    fetch('<?= base_url('admin/inventory/variations/store') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(formData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showModalAlert('success', 'Variation type added successfully!');
            clearVariationForm();
            loadProductVariations(productId);
        } else {
            showModalAlert('error', data.message || 'Failed to add variation type');
        }
    })
    .catch(error => {
        console.error('Add variation type error:', error);
        showModalAlert('error', 'Failed to add variation type');
    });
}

function addVariationOption(variationId) {
    const optionName = document.getElementById(`option-name-${variationId}`).value.trim();
    
    console.log('Adding variation option:', { variationId, optionName });
    
    if (!optionName) {
        showModalAlert('error', 'Please enter an option name');
        return;
    }
    
    const formData = {
        variation_id: variationId,
        option_name: optionName,
        price_adjustment: 0 // All products same price regardless of variation
    };
    
    console.log('Sending data:', formData);
    
    fetch('<?= base_url('admin/inventory/variation-options/store') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(formData)
    })
    .then(response => {
        console.log('Response status:', response.status);
        return response.json();
    })
    .then(data => {
        console.log('Response data:', data);
        if (data.success) {
            showModalAlert('success', 'Option added successfully!');
            const productId = document.getElementById('variation-product-id').value;
            loadProductVariations(productId);
            hideAddOptionForm(variationId);
        } else {
            console.error('Backend validation errors:', data.errors);
            let errorMessage = data.message || 'Failed to add option';
            if (data.errors && typeof data.errors === 'object') {
                const errorDetails = Object.values(data.errors).join(', ');
                errorMessage += ': ' + errorDetails;
            }
            showModalAlert('error', errorMessage);
        }
    })
    .catch(error => {
        console.error('Add option error:', error);
        showModalAlert('error', 'Failed to add option');
    });
}

// Delete variation - USING BOOTSTRAP MODAL
function deleteVariation(variationId, variationName) {
    showDeleteConfirmModal({
        title: 'Delete Variation',
        subtitle: 'All options will be removed',
        itemName: variationName,
        message: 'This will delete the variation type and all its options (e.g., Small, Medium, Large).',
        warningText: 'All variation options and their stock values will be permanently deleted.',
        requireTyping: false,
        onConfirm: function() {
            fetch(`<?= base_url('admin/inventory/variations/delete') ?>/${variationId}`, {
                method: 'POST',  // Changed from DELETE to POST - workaround for hosting providers that block DELETE
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(response => {
                // Check if response is JSON
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    throw new Error('Server returned non-JSON response. The hosting provider may be blocking this request.');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    showModalAlert('success', 'Variation deleted successfully!');
                    const productId = document.getElementById('variation-product-id').value;
                    loadProductVariations(productId);
                } else {
                    showModalAlert('error', data.message || 'Failed to delete variation');
                }
            })
            .catch(error => {
                console.error('Delete variation error:', error);
                showModalAlert('error', 'Failed to delete variation: ' + error.message);
            });
        }
    });
}

// Delete variation option - USING BOOTSTRAP MODAL
function deleteVariationOption(optionId, optionName) {
    showDeleteConfirmModal({
        title: 'Delete Option',
        subtitle: 'Option will be removed',
        itemName: optionName,
        message: 'This will permanently delete this variation option and its stock value.',
        requireTyping: false,
        onConfirm: function() {
            fetch(`<?= base_url('admin/inventory/variation-options/delete') ?>/${optionId}`, {
                method: 'POST',  // Changed from DELETE to POST - workaround for hosting providers that block DELETE
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(response => {
                // Check if response is JSON
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    throw new Error('Server returned non-JSON response. The hosting provider may be blocking this request.');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    showModalAlert('success', 'Option deleted successfully!');
                    const productId = document.getElementById('variation-product-id').value;
                    loadProductVariations(productId);
                } else {
                    showModalAlert('error', data.message || 'Failed to delete option');
                }
            })
            .catch(error => {
                console.error('Delete option error:', error);
                showModalAlert('error', 'Failed to delete option: ' + error.message);
            });
        }
    });
}

function clearVariationForm() {
    document.getElementById('new-variation-name').value = '';
    // Removed: new-variation-required field (variations are now always required)
}

function showVariationsLoading() {
    document.getElementById('variations-loading').style.display = 'block';
    document.getElementById('variations-empty').style.display = 'none';
    document.getElementById('variations-container').innerHTML = '';
}

function hideVariationsLoading() {
    document.getElementById('variations-loading').style.display = 'none';
}

function showVariationsEmpty() {
    document.getElementById('variations-empty').style.display = 'block';
    document.getElementById('variations-container').innerHTML = '';
}

// Update variation option stock
function updateVariationStock(optionId) {
    const stockInput = document.getElementById(`stock-input-${optionId}`);
    const newStock = parseInt(stockInput.value) || 0;
    
    if (newStock < 0) {
        showModalAlert('error', 'Stock cannot be negative');
        return;
    }
    
    fetch(`<?= base_url('admin/inventory/variation-options/update-stock') ?>/${optionId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ stock_adjustment: newStock })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showModalAlert('success', 'Stock updated successfully!');
        } else {
            showModalAlert('error', data.message || 'Failed to update stock');
        }
    })
    .catch(error => {
        console.error('Update stock error:', error);
        showModalAlert('error', 'Failed to update stock');
    });
}

// Update variation option price adjustment
function updateVariationPrice(optionId) {
    const priceInput = document.getElementById(`price-input-${optionId}`);
    const newPrice = parseFloat(priceInput.value) || 0;
    
    // Get the product ID from the hidden field in the modal
    const productId = document.getElementById('variation-product-id')?.value;
    
    fetch(`<?= base_url('admin/inventory/variation-options/update-price') ?>/${optionId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ price_adjustment: newPrice })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showModalAlert('success', 'Price adjustment updated successfully!');
            // Refresh variations to update profit display
            if (productId) {
                loadProductVariations(productId);
            }
        } else {
            showModalAlert('error', data.message || 'Failed to update price');
        }
    })
    .catch(error => {
        console.error('Update price error:', error);
        showModalAlert('error', 'Failed to update price');
    });
}

// Update variation option cost price
function updateVariationCostPrice(optionId) {
    const costInput = document.getElementById(`cost-input-${optionId}`);
    const newCostPrice = parseFloat(costInput.value) || 0;
    
    // Get the product ID from the hidden field in the modal
    const productId = document.getElementById('variation-product-id')?.value;
    
    fetch(`<?= base_url('admin/inventory/variation-options/update-cost-price') ?>/${optionId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ cost_price: newCostPrice })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showModalAlert('success', 'Cost price updated successfully!');
            // Refresh variations to update profit display
            if (productId) {
                loadProductVariations(productId);
            }
        } else {
            showModalAlert('error', data.message || 'Failed to update cost price');
        }
    })
    .catch(error => {
        console.error('Update cost price error:', error);
        showModalAlert('error', 'Failed to update cost price');
    });
}

// Update variation option selling price (NEW!)
function updateVariationSellingPrice(optionId) {
    const priceInput = document.getElementById(`price-input-${optionId}`);
    const newSellingPrice = parseFloat(priceInput.value) || 0;
    
    // Get the product ID from the hidden field in the modal
    const productId = document.getElementById('variation-product-id')?.value;
    
    fetch(`<?= base_url('admin/inventory/variation-options/update-selling-price') ?>/${optionId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ selling_price: newSellingPrice })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showModalAlert('success', 'Selling price updated successfully!');
            // Refresh variations to update profit display
            if (productId) {
                loadProductVariations(productId);
            }
        } else {
            showModalAlert('error', data.message || 'Failed to update selling price');
        }
    })
    .catch(error => {
        console.error('Update selling price error:', error);
        showModalAlert('error', 'Failed to update selling price');
    });
}

// Expose variation management functions globally
window.manageVariations = manageVariations;
window.addVariationType = addVariationType;
window.addVariationOption = addVariationOption;
window.deleteVariation = deleteVariation;
window.deleteVariationOption = deleteVariationOption;
window.updateVariationStock = updateVariationStock;
window.updateVariationPrice = updateVariationPrice;
window.updateVariationCostPrice = updateVariationCostPrice;
window.updateVariationSellingPrice = updateVariationSellingPrice;
window.loadProductVariations = loadProductVariations;
window.clearVariationForm = clearVariationForm;

// Image error handling
window.handleImageError = function(img) {
    if (img.src !== '<?= base_url("images/branding/paxs-logo.png") ?>') {
        img.src = '<?= base_url("images/branding/paxs-logo.png") ?>';
    }
};

// Expose view product details function
window.viewProductDetails = viewProductDetails;
window.editProductFromView = editProductFromView;
window.manageVariationsFromView = manageVariationsFromView;
window.navigateImages = navigateImages;
window.setMainImage = setMainImage;

// ============================================
// VARIATION TOGGLE FUNCTIONALITY - NEW!
// ============================================
let selectedVariationTypes = [];

// Initialize variation toggle on page load
document.addEventListener('DOMContentLoaded', function() {
    setupVariationToggle();
    setupDragDropUpload();
    setupProfitPreview();
});

// Setup variation toggle functionality
function setupVariationToggle() {
    const toggle = document.getElementById('has-variations-toggle');
    if (toggle) {
        toggle.addEventListener('change', function() {
            const infoSection = document.getElementById('variation-info-section');
            const configSection = document.getElementById('variation-config-section');
            const card = document.getElementById('variation-toggle-card');
            const basePricingSection = document.getElementById('base-pricing-section');
            const basePriceInput = document.getElementById('product-price');
            const stockInput = document.getElementById('product-stock');
            const stockFormGroup = stockInput ? stockInput.closest('.form-group') : null;
            
            if (this.checked) {
                infoSection.style.display = 'none';
                configSection.style.display = 'block';
                card.classList.add('active');
                
                // Hide base pricing section when variations are enabled
                if (basePricingSection) {
                    basePricingSection.style.display = 'none';
                }
                
                // Remove required from base price since it's now per-variation
                if (basePriceInput) {
                    basePriceInput.removeAttribute('required');
                }
                
                // Remove required from initial stock when variations are enabled
                // Stock is now managed per variation option
                if (stockInput) {
                    stockInput.removeAttribute('required');
                    stockInput.value = '0'; // Set to 0 as stock will be per-variation
                }
                if (stockFormGroup) {
                    stockFormGroup.style.display = 'none'; // Hide the stock field entirely
                }
            } else {
                infoSection.style.display = 'block';
                configSection.style.display = 'none';
                card.classList.remove('active');
                
                // Show base pricing section when variations are disabled
                if (basePricingSection) {
                    basePricingSection.style.display = 'block';
                }
                
                // Add required back to base price
                if (basePriceInput) {
                    basePriceInput.setAttribute('required', 'required');
                }
                
                // Add required back to stock when variations are disabled
                if (stockInput) {
                    stockInput.setAttribute('required', 'required');
                    stockInput.value = ''; // Clear so user must enter a value
                }
                if (stockFormGroup) {
                    stockFormGroup.style.display = 'block'; // Show the stock field
                }
                
                // Clear selected variations and options when disabled
                selectedVariationTypes = [];
                variationOptionsData = [];
                updateVariationTagsDisplay();
                updatePresetButtons();
                updateVariationOptionsDisplay();
            }
        });
    }
    
    // Custom variation input - Enter key support
    const customInput = document.getElementById('custom-variation-input');
    if (customInput) {
        customInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                addCustomVariation();
            }
        });
    }
}

// Add variation from preset button (only ONE variation type allowed at a time)
function addVariationPreset(variationType) {
    // Clear existing selections and set only this one variation type
    selectedVariationTypes = [variationType];
    updateVariationTagsDisplay();
    updatePresetButtons();
}

// Add custom variation type (only ONE variation type allowed at a time)
function addCustomVariation() {
    const input = document.getElementById('custom-variation-input');
    const variationType = input.value.trim();
    
    if (!variationType) {
        showAlert('warning', 'Please enter a variation type name');
        return;
    }
    
    // Clear existing selections and set only this custom variation type
    selectedVariationTypes = [variationType];
    input.value = '';
    updateVariationTagsDisplay();
    updatePresetButtons();
}

// Remove variation type
function removeVariationType(variationType) {
    selectedVariationTypes = selectedVariationTypes.filter(v => v !== variationType);
    updateVariationTagsDisplay();
    updatePresetButtons();
}

// Update the tags display (single variation type only)
function updateVariationTagsDisplay() {
    const container = document.getElementById('selected-variations-tags');
    const noVariationsMsg = document.getElementById('no-variations-msg');
    const hiddenInput = document.getElementById('variation-types-input');
    
    if (selectedVariationTypes.length === 0) {
        container.innerHTML = '<span class="text-muted small" id="no-variations-msg">No variation type selected</span>';
    } else {
        container.innerHTML = selectedVariationTypes.map(type => `
            <span class="variation-type-tag">
                ${type}
                <span class="remove-tag" onclick="removeVariationType('${type}')">
                    <i class="mdi mdi-close-circle"></i>
                </span>
            </span>
        `).join('');
    }
    
    // Update hidden input value
    hiddenInput.value = JSON.stringify(selectedVariationTypes);
}

// Update preset button states
function updatePresetButtons() {
    const presets = ['Size', 'Color', 'Type', 'Gender', 'Material'];
    presets.forEach(preset => {
        const buttons = document.querySelectorAll('.variation-preset-btn');
        buttons.forEach(btn => {
            if (btn.textContent.trim().includes(preset)) {
                if (selectedVariationTypes.includes(preset)) {
                    btn.classList.add('selected');
                    btn.classList.remove('btn-outline-primary');
                    btn.classList.add('btn-success');
                } else {
                    btn.classList.remove('selected');
                    btn.classList.remove('btn-success');
                    btn.classList.add('btn-outline-primary');
                }
            }
        });
    });
    
    // Show/hide variation options section based on selection
    const optionsSection = document.getElementById('variation-options-section');
    if (optionsSection) {
        optionsSection.style.display = selectedVariationTypes.length > 0 ? 'block' : 'none';
    }
}

// ============================================
// VARIATION OPTIONS WITH PRICING - NEW!
// ============================================
let variationOptionsData = [];
let optionIdCounter = 0;

// Add new variation option with pricing
function addNewVariationOption() {
    if (selectedVariationTypes.length === 0) {
        showAlert('warning', 'Please select a variation type first');
        return;
    }
    
    const optionId = ++optionIdCounter;
    const variationType = selectedVariationTypes[0]; // Only one variation type allowed
    
    // Create option object
    const newOption = {
        id: optionId,
        name: '',
        cost_price: 0,
        selling_price: 0,
        stock: 0
    };
    
    variationOptionsData.push(newOption);
    
    // Render option input row
    renderVariationOptionRow(newOption, variationType);
    updateVariationOptionsDisplay();
    
    // Focus on the new option name input
    setTimeout(() => {
        const nameInput = document.getElementById(`option-name-${optionId}`);
        if (nameInput) nameInput.focus();
    }, 100);
}

// Render a variation option input row
function renderVariationOptionRow(option, variationType) {
    const container = document.getElementById('variation-options-list');
    const placeholder = document.getElementById('no-options-placeholder');
    
    if (placeholder) placeholder.style.display = 'none';
    
    const optionHtml = `
        <div class="variation-option-row border rounded p-2 mb-2 bg-white" id="option-row-${option.id}">
            <div class="row g-2 align-items-center">
                <div class="col-md-3">
                    <label class="form-label small mb-1">${variationType} Option</label>
                    <input type="text" 
                           id="option-name-${option.id}" 
                           class="form-control form-control-sm" 
                           placeholder="e.g., Male, Small, Red"
                           value="${option.name}"
                           onchange="updateOptionData(${option.id}, 'name', this.value)">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Cost Price</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text">₱</span>
                        <input type="number" 
                               id="option-cost-${option.id}" 
                               class="form-control" 
                               style="min-width: 80px;"
                               step="0.01" 
                               min="0" 
                               placeholder="0.00"
                               value="${option.cost_price || ''}"
                               onchange="updateOptionData(${option.id}, 'cost_price', this.value)">
                    </div>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Selling Price <span class="text-danger">*</span></label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text">₱</span>
                        <input type="number" 
                               id="option-price-${option.id}" 
                               class="form-control" 
                               style="min-width: 80px;"
                               step="0.01" 
                               min="0" 
                               placeholder="0.00"
                               value="${option.selling_price || ''}"
                               onchange="updateOptionData(${option.id}, 'selling_price', this.value)">
                    </div>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Initial Stock</label>
                    <input type="number" 
                           id="option-stock-${option.id}" 
                           class="form-control form-control-sm" 
                           min="0" 
                           placeholder="0"
                           value="${option.stock || ''}"
                           onchange="updateOptionData(${option.id}, 'stock', this.value)">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Profit</label>
                    <div class="form-control-plaintext">
                        <span id="option-profit-${option.id}" class="badge bg-secondary">₱0.00</span>
                    </div>
                </div>
                <div class="col-md-1 text-end">
                    <label class="form-label small mb-1">&nbsp;</label>
                    <button type="button" class="btn btn-outline-danger btn-sm d-block w-100" onclick="removeVariationOption(${option.id})" title="Remove">
                        <i class="mdi mdi-delete"></i>
                    </button>
                </div>
            </div>
        </div>
    `;
    
    container.insertAdjacentHTML('beforeend', optionHtml);
    updateOptionProfit(option.id);
}

// Update option data when input changes
function updateOptionData(optionId, field, value) {
    const option = variationOptionsData.find(o => o.id === optionId);
    if (option) {
        if (field === 'cost_price' || field === 'selling_price' || field === 'stock') {
            option[field] = parseFloat(value) || 0;
        } else {
            option[field] = value;
        }
        
        // Update profit display
        updateOptionProfit(optionId);
        
        // Update hidden input with all options data
        updateVariationOptionsHiddenField();
    }
}

// Update profit display for an option
function updateOptionProfit(optionId) {
    const option = variationOptionsData.find(o => o.id === optionId);
    if (!option) return;
    
    const profit = (option.selling_price || 0) - (option.cost_price || 0);
    const profitEl = document.getElementById(`option-profit-${optionId}`);
    
    if (profitEl) {
        profitEl.textContent = `₱${profit.toFixed(2)}`;
        profitEl.className = 'badge ' + (profit > 0 ? 'bg-success' : profit < 0 ? 'bg-danger' : 'bg-secondary');
    }
    
    // Update summary
    updateVariationOptionsSummary();
}

// Remove a variation option
function removeVariationOption(optionId) {
    // Remove from data array
    variationOptionsData = variationOptionsData.filter(o => o.id !== optionId);
    
    // Remove from DOM
    const row = document.getElementById(`option-row-${optionId}`);
    if (row) row.remove();
    
    // Show placeholder if no options left
    if (variationOptionsData.length === 0) {
        const placeholder = document.getElementById('no-options-placeholder');
        if (placeholder) placeholder.style.display = 'block';
    }
    
    updateVariationOptionsDisplay();
    updateVariationOptionsHiddenField();
}

// Update variation options display
function updateVariationOptionsDisplay() {
    const summary = document.getElementById('variation-options-summary');
    if (summary) {
        summary.style.display = variationOptionsData.length > 0 ? 'block' : 'none';
    }
    
    updateVariationOptionsSummary();
    updateVariationOptionsHiddenField();
}

// Update summary statistics
function updateVariationOptionsSummary() {
    const countEl = document.getElementById('total-options-count');
    const avgProfitEl = document.getElementById('avg-option-profit');
    
    if (countEl) {
        countEl.textContent = variationOptionsData.length;
    }
    
    if (avgProfitEl && variationOptionsData.length > 0) {
        const totalProfit = variationOptionsData.reduce((sum, opt) => {
            return sum + ((opt.selling_price || 0) - (opt.cost_price || 0));
        }, 0);
        const avgProfit = totalProfit / variationOptionsData.length;
        avgProfitEl.textContent = `₱${avgProfit.toFixed(2)}`;
    } else if (avgProfitEl) {
        avgProfitEl.textContent = '₱0.00';
    }
}

// Update hidden field with variation options data
function updateVariationOptionsHiddenField() {
    const hiddenField = document.getElementById('variation-options-data');
    if (hiddenField) {
        hiddenField.value = JSON.stringify(variationOptionsData);
    }
}

// Expose new functions globally
window.addNewVariationOption = addNewVariationOption;
window.updateOptionData = updateOptionData;
window.removeVariationOption = removeVariationOption;

// ============================================
// DRAG & DROP UPLOAD FUNCTIONALITY
// ============================================
function setupDragDropUpload() {
    const dropzone = document.getElementById('upload-dropzone');
    const fileInput = document.getElementById('product-images');
    
    if (!dropzone || !fileInput) return;
    
    // Prevent default drag behaviors
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        dropzone.addEventListener(eventName, preventDefaults, false);
        document.body.addEventListener(eventName, preventDefaults, false);
    });
    
    // Highlight drop zone when dragging over
    ['dragenter', 'dragover'].forEach(eventName => {
        dropzone.addEventListener(eventName, () => {
            dropzone.classList.add('dragover');
        }, false);
    });
    
    ['dragleave', 'drop'].forEach(eventName => {
        dropzone.addEventListener(eventName, () => {
            dropzone.classList.remove('dragover');
        }, false);
    });
    
    // Handle dropped files
    dropzone.addEventListener('drop', handleDrop, false);
    
    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }
    
    function handleDrop(e) {
        const dt = e.dataTransfer;
        const files = dt.files;
        
        // Add files to input
        const dataTransfer = new DataTransfer();
        
        // Add existing files
        if (fileInput.files) {
            for (let i = 0; i < fileInput.files.length && i < MAX_IMAGES; i++) {
                dataTransfer.items.add(fileInput.files[i]);
            }
        }
        
        // Add new dropped files
        for (let i = 0; i < files.length; i++) {
            if (dataTransfer.items.length >= MAX_IMAGES) break;
            if (files[i].type.startsWith('image/')) {
                dataTransfer.items.add(files[i]);
            }
        }
        
        fileInput.files = dataTransfer.files;
        handleMultipleImagesPreview(fileInput);
    }
}

// Clear all selected images
function clearAllImages() {
    selectedImages = [];
    updateImagesPreview();
    
    const fileInput = document.getElementById('product-images');
    if (fileInput) fileInput.value = '';
    
    document.getElementById('image-count').textContent = '0';
    document.getElementById('clear-images-btn').style.display = 'none';
    document.getElementById('upload-placeholder').style.display = 'block';
    document.getElementById('selected-images-grid').style.display = 'none';
}

// Update image count display
function updateImageCount() {
    const countEl = document.getElementById('image-count');
    const clearBtn = document.getElementById('clear-images-btn');
    
    if (countEl) {
        countEl.textContent = selectedImages.length;
    }
    
    if (clearBtn) {
        clearBtn.style.display = selectedImages.length > 0 ? 'inline-block' : 'none';
    }
}

// Override the updateImagesPreview function to also update count
const originalUpdateImagesPreview = updateImagesPreview;
updateImagesPreview = function() {
    const placeholder = document.getElementById('upload-placeholder');
    const imagesGrid = document.getElementById('selected-images-grid');
    
    if (selectedImages.length === 0) {
        if (placeholder) placeholder.style.display = 'block';
        if (imagesGrid) {
            imagesGrid.style.display = 'none';
            imagesGrid.innerHTML = '';
        }
        updateImageCount();
        return;
    }
    
    if (placeholder) placeholder.style.display = 'none';
    if (imagesGrid) {
        imagesGrid.style.display = 'flex';
        imagesGrid.innerHTML = selectedImages.map((image, index) => `
            <div class="col-6">
                <div class="image-grid-item">
                    <img src="${image.dataURL}" alt="${image.name}" title="${image.name}">
                    <button type="button" class="image-remove-btn" onclick="removeImage(${index}); event.stopPropagation();" title="Remove image">
                        <i class="mdi mdi-close"></i>
                    </button>
                    ${image.isMain ? '<div class="image-main-badge">MAIN</div>' : ''}
                </div>
            </div>
        `).join('');
    }
    
    updateImageCount();
};

// ============================================
// PROFIT PREVIEW FUNCTIONALITY
// ============================================
function setupProfitPreview() {
    const costInput = document.getElementById('product-cost-price');
    const priceInput = document.getElementById('product-price');
    
    if (costInput && priceInput) {
        costInput.addEventListener('input', updateAddProfitPreview);
        priceInput.addEventListener('input', updateAddProfitPreview);
    }
}

function updateAddProfitPreview() {
    const cost = parseFloat(document.getElementById('product-cost-price').value) || 0;
    const price = parseFloat(document.getElementById('product-price').value) || 0;
    const profit = price - cost;
    
    const profitPreview = document.getElementById('add-profit-preview');
    if (profitPreview) {
        profitPreview.textContent = `₱${profit.toFixed(2)}`;
        profitPreview.className = 'badge fs-6 ' + (profit > 0 ? 'bg-success' : profit < 0 ? 'bg-danger' : 'bg-secondary');
    }
}

// ============================================
// RESET PRODUCT FORM - ENHANCED
// ============================================
const originalResetProductForm = resetProductForm;
resetProductForm = function() {
    // Call original function
    document.getElementById('addProductForm').reset();
    
    // Reset multiple images
    selectedImages = [];
    updateImagesPreview();
    
    // Reset variation toggle
    const toggle = document.getElementById('has-variations-toggle');
    if (toggle) toggle.checked = false;
    
    const infoSection = document.getElementById('variation-info-section');
    const configSection = document.getElementById('variation-config-section');
    const card = document.getElementById('variation-toggle-card');
    const basePricingSection = document.getElementById('base-pricing-section');
    const basePriceInput = document.getElementById('product-price');
    
    if (infoSection) infoSection.style.display = 'block';
    if (configSection) configSection.style.display = 'none';
    if (card) card.classList.remove('active');
    
    // Show base pricing section
    if (basePricingSection) basePricingSection.style.display = 'block';
    if (basePriceInput) basePriceInput.setAttribute('required', 'required');
    
    // Reset selected variations
    selectedVariationTypes = [];
    updateVariationTagsDisplay();
    updatePresetButtons();
    
    // Reset variation options with pricing
    variationOptionsData = [];
    optionIdCounter = 0;
    const optionsList = document.getElementById('variation-options-list');
    if (optionsList) {
        optionsList.innerHTML = `
            <div class="text-center text-muted py-3" id="no-options-placeholder">
                <i class="mdi mdi-information-outline"></i>
                <small>Click "Add Option" to add variation options with pricing</small>
            </div>
        `;
    }
    const optionsSection = document.getElementById('variation-options-section');
    if (optionsSection) optionsSection.style.display = 'none';
    
    const optionsSummary = document.getElementById('variation-options-summary');
    if (optionsSummary) optionsSummary.style.display = 'none';
    
    updateVariationOptionsHiddenField();
    
    // Reset profit preview
    const profitPreview = document.getElementById('add-profit-preview');
    if (profitPreview) {
        profitPreview.textContent = '₱0.00';
        profitPreview.className = 'badge fs-6 bg-success';
    }
    
    // Clear validation
    document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    document.querySelectorAll('.invalid-feedback').forEach(el => el.textContent = '');
};

// Expose new functions globally
window.addVariationPreset = addVariationPreset;
window.addCustomVariation = addCustomVariation;
window.removeVariationType = removeVariationType;
window.clearAllImages = clearAllImages;

// Expose delete confirmation modal functions globally
window.showDeleteConfirmModal = showDeleteConfirmModal;
window.executeDelete = executeDelete;
window.deleteProduct = deleteProduct;
window.deleteCategory = deleteCategory;
window.deleteVariation = deleteVariation;
window.deleteVariationOption = deleteVariationOption;
window.removeExistingImage = removeExistingImage;
window.editCategory = editCategory;
window.showEditCategoryModal = showEditCategoryModal;
window.saveEditedCategory = saveEditedCategory;

// ============================================
// EDIT PRODUCT MODAL - ENHANCED FUNCTIONS
// ============================================

// Open variations management from Edit modal
function openVariationsFromEdit() {
    const productId = document.getElementById('edit-product-id').value;
    const productName = document.getElementById('edit-product-name').value;
    
    if (!productId) {
        showAlert('error', 'Product ID is missing');
        return;
    }
    
    // Get product cost price for profit calculations
    const productCost = parseFloat(document.getElementById('edit-product-cost').value) || 0;
    
    // Close edit modal first
    const editModal = bootstrap.Modal.getInstance(document.getElementById('editProductModal'));
    if (editModal) editModal.hide();
    
    // Open variations modal after a short delay
    setTimeout(() => {
        manageVariations(productId, productName, productCost);
    }, 300);
}

// Clear newly selected images in edit modal
function clearEditNewImages() {
    const fileInput = document.getElementById('edit-product-images');
    const preview = document.getElementById('edit-new-images-preview');
    const clearBtn = document.getElementById('edit-clear-new-images-btn');
    
    if (fileInput) fileInput.value = '';
    if (preview) {
        preview.innerHTML = '';
        preview.style.display = 'none';
    }
    if (clearBtn) clearBtn.style.display = 'none';
    
    updateImageCountWarning();
}

// Setup drag-drop for edit modal
function setupEditDragDropUpload() {
    const dropzone = document.getElementById('edit-upload-dropzone');
    const fileInput = document.getElementById('edit-product-images');
    
    if (!dropzone || !fileInput) return;
    
    // Prevent default drag behaviors
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        dropzone.addEventListener(eventName, preventDefaults, false);
    });
    
    // Highlight drop zone when dragging over
    ['dragenter', 'dragover'].forEach(eventName => {
        dropzone.addEventListener(eventName, () => {
            dropzone.classList.add('dragover');
        }, false);
    });
    
    ['dragleave', 'drop'].forEach(eventName => {
        dropzone.addEventListener(eventName, () => {
            dropzone.classList.remove('dragover');
        }, false);
    });
    
    // Handle dropped files
    dropzone.addEventListener('drop', handleEditDrop, false);
    
    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }
    
    function handleEditDrop(e) {
        const dt = e.dataTransfer;
        const files = dt.files;
        
        // Check if we can add more images
        const currentCount = currentProductImages.length - imagesToRemove.length;
        if (currentCount + files.length > 5) {
            showAlert('error', `Cannot add images. Maximum of 5 images allowed. You can add ${5 - currentCount} more.`);
            return;
        }
        
        // Add files to input
        const dataTransfer = new DataTransfer();
        
        // Add existing new files
        if (fileInput.files) {
            for (let i = 0; i < fileInput.files.length; i++) {
                dataTransfer.items.add(fileInput.files[i]);
            }
        }
        
        // Add new dropped files
        for (let i = 0; i < files.length; i++) {
            if (currentCount + dataTransfer.items.length >= 5) break;
            if (files[i].type.match(/^image\/(jpeg|jpg|png|webp|gif)$/)) {
                dataTransfer.items.add(files[i]);
            }
        }
        
        fileInput.files = dataTransfer.files;
        handleEditImagesPreview();
    }
}

// Enhanced populateEditModal to handle variations
const originalPopulateEditModal = populateEditModal;
populateEditModal = function(product) {
    console.log('📝 Populating edit modal with product:', product);
    
    document.getElementById('edit-product-id').value = product.id;
    console.log('✅ Product ID set to:', product.id);
    
    document.getElementById('edit-product-name').value = product.name || '';
    document.getElementById('edit-product-sku').value = product.sku || '';
    document.getElementById('edit-product-description').value = product.description || '';
    document.getElementById('edit-product-cost').value = product.cost_price || 0;
    document.getElementById('edit-selling-price').value = product.price || 0;
    document.getElementById('edit-initial-stock').value = product.stock || 0;
    
    // Set category
    const categorySelect = document.getElementById('edit-product-category');
    if (categorySelect) {
        categorySelect.value = product.category_id || '';
    }
    
    // Check if product has variations
    const hasVariations = parseInt(product.has_variations) === 1;
    const hasVariationsField = document.getElementById('edit-has-variations');
    const variationsNotice = document.getElementById('edit-variations-notice');
    const basePricingSection = document.getElementById('edit-base-pricing-section');
    const manageVariationsBtn = document.getElementById('edit-manage-variations-btn');
    const stockGroup = document.getElementById('edit-stock-group');
    
    if (hasVariationsField) hasVariationsField.value = hasVariations ? '1' : '0';
    
    if (hasVariations) {
        // Show variations notice, hide base pricing
        if (variationsNotice) variationsNotice.style.display = 'block';
        if (basePricingSection) basePricingSection.style.display = 'none';
        if (manageVariationsBtn) manageVariationsBtn.style.display = 'inline-block';
        if (stockGroup) stockGroup.style.display = 'none';
        
        // Load variations summary
        loadVariationsSummaryForEdit(product.id);
    } else {
        // Show base pricing, hide variations notice
        if (variationsNotice) variationsNotice.style.display = 'none';
        if (basePricingSection) basePricingSection.style.display = 'block';
        if (manageVariationsBtn) manageVariationsBtn.style.display = 'none';
        if (stockGroup) stockGroup.style.display = 'block';
    }
    
    // Load current images
    loadProductImagesForEdit(product.id);
    
    // Update profit calculation
    updateEditProfitCalculation();
    
    // Setup real-time profit calculation
    setupEditProfitCalculation();
};

// Load variations summary for edit modal
function loadVariationsSummaryForEdit(productId) {
    const summaryContainer = document.getElementById('edit-variations-summary');
    if (!summaryContainer) return;
    
    summaryContainer.innerHTML = '<div class="text-center py-2"><div class="spinner-border spinner-border-sm" role="status"></div> Loading...</div>';
    
    fetch(`<?= base_url('admin/inventory/variations') ?>/${productId}`, {
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.variations && data.variations.length > 0) {
            let totalOptions = 0;
            let totalStock = 0;
            
            const summaryHtml = data.variations.map(variation => {
                const optionCount = variation.options ? variation.options.length : 0;
                totalOptions += optionCount;
                
                if (variation.options) {
                    variation.options.forEach(opt => {
                        totalStock += parseInt(opt.stock_adjustment || 0);
                    });
                }
                
                const optionNames = variation.options ? 
                    variation.options.map(o => o.option_name).slice(0, 5).join(', ') + 
                    (optionCount > 5 ? ` +${optionCount - 5} more` : '') : 'No options';
                
                return `
                    <div class="d-flex align-items-center mb-2">
                        <span class="badge bg-primary me-2">${variation.variation_name}</span>
                        <small class="text-muted">${optionNames}</small>
                    </div>
                `;
            }).join('');
            
            summaryContainer.innerHTML = `
                ${summaryHtml}
                <div class="mt-2 pt-2 border-top">
                    <small class="text-muted">
                        <i class="mdi mdi-counter me-1"></i> ${totalOptions} options total | 
                        <i class="mdi mdi-package-variant me-1"></i> ${totalStock} total stock
                    </small>
                </div>
            `;
        } else {
            summaryContainer.innerHTML = '<p class="text-muted mb-0 small">No variations configured yet.</p>';
        }
    })
    .catch(error => {
        console.error('Error loading variations summary:', error);
        summaryContainer.innerHTML = '<p class="text-danger mb-0 small">Failed to load variations.</p>';
    });
}

// Initialize edit modal drag-drop on page load
document.addEventListener('DOMContentLoaded', function() {
    setupEditDragDropUpload();
    
    // Also update image count display in edit modal
    const editImagesInput = document.getElementById('edit-product-images');
    if (editImagesInput) {
        editImagesInput.addEventListener('change', function() {
            handleEditImagesPreview();
            const clearBtn = document.getElementById('edit-clear-new-images-btn');
            if (clearBtn && this.files.length > 0) {
                clearBtn.style.display = 'inline-block';
            }
        });
    }
    
    // Update edit image count on change
    const updateEditImageCount = () => {
        const currentCount = currentProductImages.length - imagesToRemove.length;
        const newCount = document.getElementById('edit-product-images')?.files?.length || 0;
        const countEl = document.getElementById('edit-image-count');
        if (countEl) countEl.textContent = currentCount + newCount;
    };
    
    // Observe changes
    if (editImagesInput) {
        editImagesInput.addEventListener('change', updateEditImageCount);
    }
});

// Expose edit modal functions globally
window.openVariationsFromEdit = openVariationsFromEdit;
window.clearEditNewImages = clearEditNewImages;
window.loadVariationsSummaryForEdit = loadVariationsSummaryForEdit;
</script>
<?= $this->endSection() ?>
