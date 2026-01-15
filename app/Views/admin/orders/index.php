<?= $this->extend('layouts/admin/skydash_admin_layout') ?>

<?= $this->section('page_title') ?>Order Management<?= $this->endSection() ?>

<?= $this->section('page_styles') ?>
<!-- DataTables CSS via CDN -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.4.1/css/responsive.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">
<!-- Font Awesome for additional icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<style>
/* Custom Order Management Styles */
.order-status-badge {
    padding: 0.375rem 0.75rem;
    border-radius: 0.5rem;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.025em;
}

.status-pending { background-color: #fff3cd; color: #856404; border: 1px solid #ffeaa7; }
.status-confirmed { background-color: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
.status-ready { background-color: #e2e3ff; color: #383d41; border: 1px solid #c3c6ff; }
.status-awaiting_or { background-color: #fff3cd; color: #856404; border: 1px solid #ffc107; }
.status-completed { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
.status-cancelled { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

.stats-card {
    transition: transform 0.2s ease-in-out;
    border: none;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.stats-card .card-body {
    padding: 1rem 0.75rem;
}

.stats-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
}

/* Filter Buttons (matching returns page style) */
.filter-btn {
    padding: 0.5rem 1.25rem;
    border: 1px solid #dee2e6;
    background: white;
    color: #6c757d;
    font-size: 0.875rem;
    font-weight: 500;
    border-radius: 0;
    cursor: pointer;
    transition: all 0.15s ease-in-out;
}

.filter-btn:first-child {
    border-top-left-radius: 0.375rem;
    border-bottom-left-radius: 0.375rem;
}

.filter-btn:last-child {
    border-top-right-radius: 0.375rem;
    border-bottom-right-radius: 0.375rem;
}

.filter-btn:hover {
    background: #f8f9fa;
    border-color: #adb5bd;
}

.filter-btn.active {
    background: #6571ff;
    color: white;
    border-color: #6571ff;
    z-index: 1;
}

.action-btn {
    padding: 0.25rem 0.5rem;
    font-size: 0.75rem;
    border-radius: 0.25rem;
    transition: all 0.15s ease-in-out;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    margin: 0 1px;
}

.action-btn:hover {
    transform: translateY(-1px);
    text-decoration: none;
}

/* Enhanced Action Buttons - Larger & More Clickable */
.action-btn-lg {
    padding: 0.5rem 0.875rem;
    font-size: 0.8rem;
    border-radius: 0.375rem;
    transition: all 0.2s ease-in-out;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.375rem;
    min-width: 44px;
    min-height: 36px;
    margin: 2px;
    font-weight: 500;
    white-space: nowrap;
    border: none;
    cursor: pointer;
    position: relative;
    overflow: hidden;
}

.action-btn-lg i {
    font-size: 1rem;
    transition: transform 0.2s ease;
}

.action-btn-lg:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
}

.action-btn-lg:hover i {
    transform: scale(1.1);
}

.action-btn-lg:active {
    transform: translateY(0);
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.15);
}

/* Loading state for action buttons */
.action-btn-lg.loading {
    pointer-events: none;
    opacity: 0.8;
}

.action-btn-lg.loading i {
    animation: spin 1s linear infinite;
}

.action-btn-lg .btn-text {
    transition: opacity 0.2s ease;
}

.action-btn-lg.loading .btn-text {
    opacity: 0.7;
}

@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

/* Ripple effect on click */
.action-btn-lg::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 0;
    height: 0;
    background: rgba(255, 255, 255, 0.3);
    border-radius: 50%;
    transform: translate(-50%, -50%);
    transition: width 0.3s ease, height 0.3s ease;
}

.action-btn-lg:active::after {
    width: 200px;
    height: 200px;
}

/* Specific button colors with better contrast */
.btn-action-confirm {
    background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
    color: white;
}

.btn-action-confirm:hover {
    background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);
    color: white;
}

.btn-action-ready {
    background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
    color: white;
}

.btn-action-ready:hover {
    background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
    color: white;
}

.btn-action-cancel {
    background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
    color: white;
}

.btn-action-cancel:hover {
    background: linear-gradient(135deg, #d97706 0%, #b45309 100%);
    color: white;
}

.btn-action-delete {
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    color: white;
}

.btn-action-delete:hover {
    background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
    color: white;
}

/* Action buttons container */
.action-btns-container {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    justify-content: center;
    align-items: center;
    min-width: 180px;
}

/* Responsive adjustments for action buttons */
@media (max-width: 1200px) {
    .action-btn-lg {
        padding: 0.4rem 0.7rem;
        font-size: 0.75rem;
        min-width: 42px;
        min-height: 34px;
    }
    
    .action-btn-lg .btn-text {
        display: none;
    }
    
    .action-btns-container {
        min-width: 120px;
    }
}

@media (min-width: 1201px) {
    .action-btn-lg .btn-text {
        display: inline;
    }
}

.table-responsive {
    border-radius: 0.5rem;
    overflow: hidden;
}

.qr-pending {
    background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
    border: 2px dashed #2196f3;
    border-radius: 0.25rem;
    padding: 0.5rem;
    text-align: center;
    animation: pulse 2s infinite;
    font-size: 0.75rem;
}

.or-pending {
    background: linear-gradient(135deg, #fff3cd 0%, #ffe69c 100%);
    border: 2px dashed #ffc107;
    border-radius: 0.25rem;
    padding: 0.5rem;
    text-align: center;
    animation: pulse 2s infinite;
    font-size: 0.75rem;
    color: #856404;
}

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.7; }
}

@keyframes bounceIn {
    0% {
        opacity: 0;
        transform: translate(-50%, -50%) scale(0.3);
    }
    50% {
        opacity: 1;
        transform: translate(-50%, -50%) scale(1.05);
    }
    70% {
        transform: translate(-50%, -50%) scale(0.9);
    }
    100% {
        transform: translate(-50%, -50%) scale(1);
    }
}

.filter-card {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border: none;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.filter-card .card-body {
    padding: 1rem;
}

/* Enhanced SkyDash integration - Clean White Layout */
.page-header {
    background: #ffffff;
    color: #333333;
    margin-bottom: 1.5rem;
    padding: 1.25rem 1.5rem;
    border-radius: 0.75rem;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    border: 1px solid #e5e7eb;
}

.breadcrumb-modern {
    background: rgba(0, 0, 0, 0.05);
    border-radius: 0.5rem;
    padding: 0.5rem 1rem;
    margin-bottom: 0.75rem;
    display: inline-block;
}

.breadcrumb-modern .breadcrumb {
    margin-bottom: 0 !important;
    background: transparent;
    padding: 0;
    font-size: 0.875rem;
}

.breadcrumb-modern .breadcrumb-item {
    font-size: 0.875rem;
    padding: 0;
    margin: 0;
}

.breadcrumb-modern .breadcrumb-item + .breadcrumb-item::before {
    content: ">";
    color: rgba(51, 51, 51, 0.6);
    padding: 0 0.5rem;
    font-size: 0.75rem;
}

/* Clean title section */
.page-header h1 {
    font-size: 1.875rem !important;
    margin-bottom: 0.5rem !important;
    margin-top: 0 !important;
    line-height: 1.2;
    font-weight: 600;
    color: #1f2937;
}

.page-header .d-flex {
    margin-top: 0.75rem !important;
}

.page-header p {
    margin-bottom: 0 !important;
    font-size: 0.875rem;
    opacity: 0.75;
    color: #6b7280;
}

/* Remove all blue underlines from links */
a {
    text-decoration: none !important;
    border-bottom: none !important;
    box-shadow: none !important;
}

a:hover {
    text-decoration: none !important;
    border-bottom: none !important;
    box-shadow: none !important;
}

a:focus {
    text-decoration: none !important;
    border-bottom: none !important;
    box-shadow: none !important;
    outline: none !important;
}

/* DataTable customizations */
.dataTables_wrapper .dataTables_length,
.dataTables_wrapper .dataTables_filter {
    margin-bottom: 1rem;
}

.dataTables_wrapper .dataTables_info {
    color: #6c757d;
    font-size: 0.875rem;
}

.dataTables_wrapper .dataTables_paginate {
    margin-top: 1rem;
}

/* Loading state for table */
#orders-table.opacity-50 {
    opacity: 0.5;
    pointer-events: none;
    transition: opacity 0.2s ease;
}

/* Sort dropdown active state */
#sort-by.text-primary {
    transition: all 0.3s ease;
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

.table tbody tr:hover {
    background-color: rgba(0, 123, 255, 0.05);
    cursor: pointer;
    transition: background-color 0.2s ease;
}

.table tbody tr.clickable-row:hover {
    background-color: rgba(0, 123, 255, 0.1);
}

.table tbody td {
    vertical-align: middle;
    padding: 0.75rem;
    font-size: 0.875rem;
}

/* Student photo in table */
.student-avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #e9ecef;
}

.student-avatar-placeholder {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #007bff;
    color: white;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 0.75rem;
}

/* Responsive table adjustments */
@media (max-width: 768px) {
    .stats-card .card-body {
        padding: 0.75rem 0.5rem;
    }
    
    .page-header {
        padding: 1rem;
    }
    
    .page-header h1 {
        font-size: 1.5rem !important;
    }
    
    .action-btn {
        padding: 0.25rem;
        font-size: 0.7rem;
    }
    
    /* Mobile table optimizations */
    .table-responsive {
        font-size: 0.8rem;
    }
    
    .table tbody td {
        padding: 0.5rem 0.25rem;
        white-space: nowrap;
    }
    
    .table thead th {
        padding: 0.5rem 0.25rem;
        font-size: 0.75rem;
    }
    
    .student-avatar, .student-avatar-placeholder {
        width: 24px;
        height: 24px;
        font-size: 0.6rem;
    }
    
    /* Hide less important columns on mobile */
    .table .d-none-mobile {
        display: none !important;
    }
    
    /* Stack action buttons vertically on very small screens */
    @media (max-width: 576px) {
        .action-btn {
            display: block;
            width: 100%;
            margin: 1px 0;
            text-align: center;
        }
    }
}

@media (min-width: 769px) and (max-width: 1200px) {
    .table tbody td {
        padding: 0.6rem 0.4rem;
        font-size: 0.85rem;
    }
    
    .action-btn {
        padding: 0.3rem 0.4rem;
        font-size: 0.72rem;
    }
}

/* Enhanced table spacing and responsive design */
.table {
    margin-bottom: 0;
    table-layout: fixed;
    width: 100%;
}

.table thead th {
    background-color: #f8f9fa;
    border-bottom: 2px solid #dee2e6;
    font-weight: 600;
    color: #495057;
    font-size: 0.875rem;
    text-transform: uppercase;
    letter-spacing: 0.025em;
    padding: 1rem 0.75rem;
    white-space: nowrap;
    vertical-align: middle;
}

.table tbody td {
    vertical-align: middle;
    padding: 1rem 0.75rem;
    font-size: 0.875rem;
    border-bottom: 1px solid #e9ecef;
    word-wrap: break-word;
    overflow: hidden;
}

.table tbody tr:hover {
    background-color: rgba(0, 123, 255, 0.05);
    transition: background-color 0.15s ease-in-out;
}

.table tbody tr.clickable-row {
    cursor: pointer;
}

.table tbody tr.clickable-row:hover {
    background-color: rgba(0, 123, 255, 0.1);
}

/* Fixed column widths for better alignment */
.table th:nth-child(1), .table td:nth-child(1) { width: 180px; } /* Order # */
.table th:nth-child(2), .table td:nth-child(2) { width: 220px; } /* Student */
.table th:nth-child(3), .table td:nth-child(3) { width: 150px; } /* Items */
.table th:nth-child(4), .table td:nth-child(4) { width: 100px; } /* Amount */
.table th:nth-child(5), .table td:nth-child(5) { width: 120px; } /* Status */
.table th:nth-child(6), .table td:nth-child(6) { width: 220px; } /* Actions */
.table th:nth-child(7), .table td:nth-child(7) { width: 120px; } /* Date */

/* Improved card styling */
.card {
    border: none;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    border-radius: 0.5rem;
}

.card-body {
    padding: 0;
}

/* Better table container */
.table-responsive {
    border-radius: 0.5rem;
    overflow: hidden;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    overflow-x: auto;
}

/* Optimized action buttons spacing */
.action-btn {
    padding: 0.375rem 0.75rem;
    font-size: 0.775rem;
    border-radius: 0.375rem;
    transition: all 0.15s ease-in-out;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    margin: 0 0.125rem;
    line-height: 1.2;
}

.action-btn:hover {
    transform: translateY(-1px);
    text-decoration: none;
    box-shadow: 0 0.25rem 0.5rem rgba(0, 0, 0, 0.15);
}

/* Enhanced status badges */
.order-status-badge {
    padding: 0.5rem 1rem;
    border-radius: 0.5rem;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.025em;
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    min-width: 100px;
    justify-content: center;
}

/* Loading state for DataTable */
.dataTables_processing {
    position: absolute;
    top: 50%;
    left: 50%;
    width: 200px;
    margin-left: -100px;
    margin-top: -25px;
    text-align: center;
    background: white;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 1rem;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

/* Fix dropdown overlay issues - CRITICAL */
.table-responsive {
    overflow: visible !important;
}

/* Force table to allow dropdowns to overflow */
.table {
    overflow: visible !important;
}

.table tbody {
    overflow: visible !important;
}

.table tbody tr {
    overflow: visible !important;
}

.table tbody td {
    overflow: visible !important;
}

/* Items dropdown cell specific */
.items-dropdown-cell {
    position: relative;
    overflow: visible !important;
}

/* Dropdown container */
.dropdown {
    position: static !important;
}

/* When dropdown is shown */
.dropdown.show {
    position: static !important;
}

/* Dropdown menu styling */
.dropdown-menu {
    position: absolute !important;
    z-index: 9999 !important;
    max-height: 300px;
    overflow-y: auto;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2) !important;
    border: 2px solid rgba(59, 130, 246, 0.3) !important;
    background: white !important;
    margin-top: 0.25rem !important;
}

/* Dropdown items */
.dropdown-menu .dropdown-item-text {
    padding: 0.75rem 1rem;
    white-space: normal;
    word-wrap: break-word;
    background: white;
}

.dropdown-menu .dropdown-item-text:hover {
    background-color: #f3f4f6 !important;
}

/* Ensure DataTables wrapper doesn't clip */
.dataTables_wrapper {
    overflow: visible !important;
}

/* Card body should allow overflow */
.card-body {
    overflow: visible !important;
}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<!-- Page Header -->
<div class="page-header">
    <nav class="breadcrumb-modern">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item">
                <a href="<?= base_url('admin/dashboard') ?>">
                    <i class="mdi mdi-home"></i> Dashboard
                </a>
            </li>
            <li class="breadcrumb-item active">Order Management</li>
        </ol>
    </nav>
    
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1 class="mb-0">Order Management</h1>
            <p class="mb-0 opacity-75 small">Monitor, track, and manage all orders from students</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-light btn-sm" onclick="refreshData()">
                <i class="mdi mdi-refresh"></i> Refresh
            </button>
            <button type="button" class="btn btn-success btn-sm" onclick="openQRScanner()">
                <i class="fa fa-qrcode"></i> QR Scanner
            </button>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4" id="stats-container">
    <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-3">
        <div class="card stats-card" style="background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 100%);">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-white mb-1">Total Orders</p>
                        <h3 class="text-white mb-0" id="total-orders">0</h3>
                    </div>
                    <i class="fa fa-shopping-cart fa-2x text-white opacity-75"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-3">
        <div class="card stats-card" style="background: linear-gradient(135deg, #7c2d12 0%, #9a3412 100%);">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-white mb-1">Pending</p>
                        <h3 class="text-white mb-0" id="pending-orders">0</h3>
                    </div>
                    <i class="fa fa-clock fa-2x text-white opacity-75"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-3">
        <div class="card stats-card" style="background: linear-gradient(135deg, #1e40af 0%, #1d4ed8 100%);">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-white mb-1">Confirmed</p>
                        <h3 class="text-white mb-0" id="confirmed-orders">0</h3>
                    </div>
                    <i class="fa fa-check-circle fa-2x text-white opacity-75"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-3">
        <div class="card stats-card" style="background: linear-gradient(135deg, #b45309 0%, #d97706 100%);">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-white mb-1">Ready</p>
                        <h3 class="text-white mb-0" id="ready-orders">0</h3>
                    </div>
                    <i class="fa fa-box fa-2x text-white opacity-75"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-3">
        <div class="card stats-card" style="background: linear-gradient(135deg, #065f46 0%, #047857 100%);">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-white mb-1">Completed</p>
                        <h3 class="text-white mb-0" id="completed-orders">0</h3>
                    </div>
                    <i class="fa fa-check-double fa-2x text-white opacity-75"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-lg-3 col-md-4 col-sm-6 mb-3">
        <div class="card stats-card" style="background: linear-gradient(135deg, #991b1b 0%, #b91c1c 100%);">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-white mb-1">Cancelled</p>
                        <h3 class="text-white mb-0" id="cancelled-orders">0</h3>
                    </div>
                    <i class="fa fa-times-circle fa-2x text-white opacity-75"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters & Controls -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card filter-card">
            <div class="card-body">
                <div class="row align-items-end">
                    <div class="col-lg-12 col-md-12 mb-3">
                        <label class="form-label fw-bold">
                            <i class="mdi mdi-filter-variant"></i> Filter by Status
                        </label>
                        <div class="btn-group d-flex flex-wrap" role="group">
                            <button type="button" class="filter-btn active" data-status="">
                                <i class="mdi mdi-view-grid"></i> All
                            </button>
                            <button type="button" class="filter-btn" data-status="pending">
                                <i class="mdi mdi-clock-outline"></i> Pending
                            </button>
                            <button type="button" class="filter-btn" data-status="confirmed">
                                <i class="mdi mdi-check-circle"></i> Confirmed
                            </button>
                            <button type="button" class="filter-btn" data-status="ready">
                                <i class="mdi mdi-package-variant"></i> Ready
                            </button>
                            <button type="button" class="filter-btn" data-status="awaiting_or">
                                <i class="mdi mdi-receipt"></i> Awaiting OR
                            </button>
                            <button type="button" class="filter-btn" data-status="completed">
                                <i class="mdi mdi-check-all"></i> Completed
                            </button>
                            <button type="button" class="filter-btn" data-status="cancelled">
                                <i class="mdi mdi-close-circle"></i> Cancelled
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="row align-items-end mt-2">
                    <div class="col-lg-2 col-md-3 col-sm-6 mb-3">
                    <label class="form-label fw-bold">
                    <i class="mdi mdi-sort"></i> Sort By
                    </label>
                    <select class="form-select" id="sort-by" title="Sort orders in real-time">
                    <option value="created_at_desc" selected>📅 Newest First (Default)</option>
                    <option value="needs_action">⚡ Needs Action First</option>
                    <option value="created_at_asc">📅 Oldest First</option>
                    <option value="amount_desc">💰 Highest Amount</option>
                    <option value="amount_asc">💰 Lowest Amount</option>
                    <option value="student_name_asc">👤 Student A-Z</option>
                    <option value="student_name_desc">👤 Student Z-A</option>
                    </select>
                        <small class="text-muted d-block mt-1">
                        <i class="mdi mdi-flash"></i> Real-time sorting
                    </small>
                </div>
                    
                    <div class="col-lg-2 col-md-3 col-sm-6 mb-3">
                        <label class="form-label fw-bold">
                            <i class="mdi mdi-calendar-range"></i> Date From
                        </label>
                        <input type="date" class="form-control" id="date-from">
                    </div>
                    
                    <div class="col-lg-2 col-md-3 col-sm-6 mb-3">
                        <label class="form-label fw-bold">
                            <i class="mdi mdi-calendar-range"></i> Date To
                        </label>
                        <input type="date" class="form-control" id="date-to">
                    </div>
                    
                    <div class="col-lg-2 col-md-6 col-sm-6 mb-3">
                        <label class="form-label fw-bold">
                            <i class="mdi mdi-magnify"></i> Search
                        </label>
                        <input type="text" class="form-control" id="search-input" placeholder="Order #, Student...">
                    </div>
                    
                    <div class="col-lg-2 col-md-6 col-sm-6 mb-3">
                        <label class="form-label fw-bold d-none d-md-block">&nbsp;</label>
                        <div class="d-grid">
                            <button type="button" class="btn btn-outline-secondary" onclick="clearFilters()">
                                <i class="mdi mdi-filter-remove"></i> Clear
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Auto-refresh controls -->
                <div class="d-flex justify-content-end align-items-center mt-3 pt-3 border-top">
                    <div class="d-flex align-items-center gap-3">
                        <small class="text-muted">Auto-refresh: <span id="refresh-countdown">30</span>s</small>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="auto-refresh" checked>
                            <label class="form-check-label" for="auto-refresh">Auto-refresh</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Orders Table -->
<div class="row">
    <div class="col-12">
        <div class="card shadow-sm" style="overflow: visible !important;">
            <div class="card-body p-0" style="overflow: visible !important;">
                <div class="table-responsive" style="overflow: visible !important;">
                    <table class="table table-hover mb-0" id="orders-table">
                        <thead class="table-light">
                            <tr>
                                <th class="px-3 py-3 text-start">Order #</th>
                                <th class="px-3 py-3 text-start">Student</th>
                                <th class="px-3 py-3 text-center">Items</th>
                                <th class="px-3 py-3 text-end">Amount</th>
                                <th class="px-3 py-3 text-center">Status</th>
                                <th class="px-3 py-3 text-center">Quick Actions</th>
                                <th class="px-3 py-3 text-center d-none d-lg-table-cell">Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Orders will be loaded here -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Order Detail Modal -->
<div class="modal fade" id="orderDetailModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="mdi mdi-receipt"></i> Order Details
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="order-detail-content">
                <!-- Order details will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close"></i> Close
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteOrderModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">
                    <i class="mdi mdi-delete"></i> Delete Order
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="text-center py-3">
                    <i class="mdi mdi-alert-circle-outline text-danger" style="font-size: 48px;"></i>
                    <h5 class="mt-3 mb-2">Are you sure?</h5>
                    <p class="text-muted mb-0">This action will permanently delete this order and cannot be undone.</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close"></i> Cancel
                </button>
                <button type="button" class="btn btn-danger" onclick="confirmDelete()">
                    <i class="mdi mdi-delete"></i> Delete Order
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Action Confirmation Modal (Universal) -->
<div class="modal fade" id="actionConfirmModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header" id="actionModalHeader">
                <h5 class="modal-title" id="actionModalTitle">
                    <i class="mdi mdi-help-circle" id="actionModalIcon"></i> 
                    <span id="actionModalTitleText">Confirm Action</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="text-center py-3">
                    <div id="actionModalIconLarge" class="mb-3">
                        <i class="mdi mdi-help-circle-outline" style="font-size: 64px;"></i>
                    </div>
                    <h5 class="mt-2 mb-2" id="actionModalMessage">Are you sure you want to perform this action?</h5>
                    <p class="text-muted mb-0" id="actionModalSubtext">This action cannot be undone.</p>
                    <div id="actionModalOrderInfo" class="mt-3 p-3 bg-light rounded" style="display: none;">
                        <small class="text-muted">Order Number:</small>
                        <div class="fw-bold" id="actionModalOrderNumber">-</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close"></i> Cancel
                </button>
                <button type="button" class="btn" id="actionModalConfirmBtn" onclick="executeConfirmedAction()">
                    <i class="mdi mdi-check" id="actionModalConfirmIcon"></i> 
                    <span id="actionModalConfirmText">Confirm</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Cancel Order Confirmation Modal -->
<div class="modal fade" id="cancelOrderModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title">
                    <i class="mdi mdi-cancel"></i> Cancel Order
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="text-center py-3">
                    <i class="mdi mdi-alert-outline text-warning" style="font-size: 64px;"></i>
                    <h5 class="mt-3 mb-2">Cancel this order?</h5>
                    <p class="text-muted mb-2">This will mark the order as cancelled and notify the student.</p>
                    <div class="mt-3 p-3 bg-light rounded">
                        <small class="text-muted">Order Number:</small>
                        <div class="fw-bold" id="cancelOrderNumber">-</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close"></i> No, Keep Order
                </button>
                <button type="button" class="btn btn-warning" onclick="confirmCancelOrder()">
                    <i class="mdi mdi-cancel"></i> Yes, Cancel Order
                </button>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<!-- DataTables JS via CDN -->
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.4.1/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.4.1/js/responsive.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>

<script>
// Define base URL for use in JavaScript
const BASE_URL = '<?= base_url() ?>';

// Global variables
let ordersTable = null;
let refreshInterval = null;
let countdownInterval = null;
let pendingDeleteOrder = null;
let currentFilters = {
    sort_by: 'created_at_desc' // FIXED: Default sort is latest to oldest for ALL filter
};

// Initialize page - OPTIMIZED WITH NATIVE JAVASCRIPT
$(document).ready(function() {
    console.log('🚀 Order Management (Table View) initialized - Native JS optimized');
    console.log('⚡ Performance mode: Native JavaScript (no jQuery conflicts)');
    
    // Load initial data
    loadStats();
    
    // Setup event listeners with native JavaScript
    setupEventListeners();
    
    // Start auto-refresh
    startAutoRefresh();
    
    // Initialize DataTable (slight delay to ensure DOM is ready)
    setTimeout(function() {
        initializeDataTable();
    }, 100);
});

// Setup event listeners - PURE NATIVE JAVASCRIPT ONLY
function setupEventListeners() {
    console.log('🔧 Setting up event listeners with native JavaScript...');
    
    // Auto-refresh toggle
    const autoRefreshCheckbox = document.getElementById('auto-refresh');
    if (autoRefreshCheckbox) {
        autoRefreshCheckbox.addEventListener('change', function() {
            if (this.checked) {
                startAutoRefresh();
            } else {
                stopAutoRefresh();
            }
        });
    }
    
    // Status filter buttons (button group style like returns page)
    const filterButtons = document.querySelectorAll('.filter-btn');
    filterButtons.forEach(button => {
        button.addEventListener('click', function() {
            const status = this.getAttribute('data-status');
            console.log('Filter button clicked: status =', status);
            
            // Update active button
            filterButtons.forEach(btn => btn.classList.remove('active'));
            this.classList.add('active');
            
            // Apply filter
            currentFilters.status = status;
            applyFilters();
        });
    });
    
    // Real-time filter inputs - date from, date to
    const dateFrom = document.getElementById('date-from');
    const dateTo = document.getElementById('date-to');
    
    if (dateFrom) {
        dateFrom.addEventListener('change', function() {
            console.log('Filter changed: date-from =', this.value);
            applyFilters();
        });
    }
    
    if (dateTo) {
        dateTo.addEventListener('change', function() {
            console.log('Filter changed: date-to =', this.value);
            applyFilters();
        });
    }
    
    // Real-time sort with visual feedback
    const sortBySelect = document.getElementById('sort-by');
    if (sortBySelect) {
        sortBySelect.addEventListener('change', function() {
            const sortValue = this.value;
            console.log('🔄 Sort changed to:', sortValue);
            
            // Add loading state to dropdown
            this.classList.add('text-primary', 'fw-bold');
            
            // Apply sorting immediately
            applyFilters();
            
            // Remove loading state after data loads
            setTimeout(() => {
                this.classList.remove('text-primary', 'fw-bold');
            }, 500);
        });
    }
    
    // Real-time search with debounce - NATIVE JAVASCRIPT ONLY
    const searchInput = document.getElementById('search-input');
    if (searchInput) {
        searchInput.addEventListener('input', debounce(function(e) {
            const searchValue = e.target.value;
            if (searchValue !== undefined && searchValue !== null) {
                console.log('Search changed:', searchValue);
                applyFilters();
            }
        }, 300));
    }
    
    console.log('✅ All event listeners set up with native JavaScript');
}

// Load statistics with current filters - COMPREHENSIVE LOGGING
function loadStats() {
    const requestUrl = '<?= base_url('admin/orders/api/stats') ?>';
    const requestBody = JSON.stringify(currentFilters);
    const timestamp = new Date().toISOString();
    
    console.log('========== STATS API DEBUG START ==========');
    console.log('[STATS] 📊 Loading statistics at:', timestamp);
    console.log('[STATS] 🎯 Request URL:', requestUrl);
    console.log('[STATS] 📋 Current filters:', currentFilters);
    console.log('[STATS] 📦 Request body:', requestBody);
    console.log('[STATS] 🌐 Request method: POST');
    console.log('[STATS] 📋 Content-Type: application/json');
    console.log('[STATS] ⚡ X-Requested-With: XMLHttpRequest');
    
    fetch(requestUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: requestBody
    })
        .then(response => {
            console.log('[STATS] 📨 Response received at:', new Date().toISOString());
            console.log('[STATS] 📊 Response status:', response.status);
            console.log('[STATS] ✅ Response OK:', response.ok);
            console.log('[STATS] 🌐 Response URL:', response.url);
            console.log('[STATS] 📋 Response status text:', response.statusText);
            console.log('[STATS] 📨 Response headers:');
            for (let [key, value] of response.headers.entries()) {
                console.log('[STATS]   ', key + ':', value);
            }
            
            if (!response.ok) {
                console.error('[STATS] ❌ HTTP Error! Status:', response.status);
                console.error('[STATS] ❌ Status text:', response.statusText);
                
                // Try to get response text for debugging
                return response.text().then(text => {
                    console.error('[STATS] 🔍 Raw error response text:', text);
                    console.error('[STATS] 🔍 Response text length:', text.length);
                    throw new Error(`HTTP error! status: ${response.status}, response: ${text.substring(0, 500)}`);
                });
            }
            
            return response.text().then(text => {
                console.log('[STATS] 📄 Raw response text:', text);
                console.log('[STATS] 📄 Response text length:', text.length);
                
                try {
                    const jsonData = JSON.parse(text);
                    console.log('[STATS] ✅ JSON parsed successfully');
                    console.log('[STATS] 📊 Parsed JSON data:', jsonData);
                    return jsonData;
                } catch (parseError) {
                    console.error('[STATS] ❌ JSON parse error:', parseError);
                    console.error('[STATS] 🔍 Failed to parse text:', text.substring(0, 200));
                    throw new Error('Invalid JSON response: ' + text.substring(0, 200));
                }
            });
        })
        .then(data => {
            console.log('[STATS] 🎉 Processing successful response data');
            console.log('[STATS] 📊 Data success flag:', data.success);
            console.log('[STATS] 📊 Data object:', data.data);
            
            if (data.success && data.data) {
                const stats = data.data;
                console.log('[STATS] 📈 Statistics data:', stats);
                
                // Update all stat counters using native JavaScript
                const statElements = {
                    'total-orders': stats.total_orders || 0,
                    'pending-orders': stats.status_counts.pending || 0,
                    'confirmed-orders': stats.status_counts.confirmed || 0,
                    'ready-orders': stats.status_counts.ready || 0,
                    'completed-orders': stats.status_counts.completed || 0,
                    'cancelled-orders': stats.status_counts.cancelled || 0
                };
                
                console.log('[STATS] 🎯 Stat elements to update:', statElements);
                
                // Optimized batch update
                Object.entries(statElements).forEach(([id, value]) => {
                    const element = document.getElementById(id);
                    if (element) {
                        console.log('[STATS] ✅ Updated', id, 'to:', value);
                        element.textContent = value;
                    } else {
                        console.error('[STATS] ❌ Element not found:', id);
                    }
                });
                
                console.log('[STATS] ✅ Statistics updated successfully with filters:', currentFilters);
            } else {
                console.error('[STATS] ❌ Invalid data structure - success:', data.success, 'data:', data.data);
            }
            
            console.log('========== STATS API DEBUG END ==========');
        })
        .catch(error => {
            console.error('========== STATS API ERROR ==========');
            console.error('[STATS] ❌ Failed to load statistics:', error);
            console.error('[STATS] ❌ Error name:', error.name);
            console.error('[STATS] ❌ Error message:', error.message);
            console.error('[STATS] ❌ Error stack:', error.stack);
            console.error('[STATS] 🎯 Request URL was:', requestUrl);
            console.error('[STATS] 📋 Request body was:', requestBody);
            console.error('[STATS] 📋 Current filters were:', currentFilters);
            console.error('====================================');
        });
}

// Initialize DataTable
function initializeDataTable() {
    // Check if DataTables is available
    if (typeof $.fn.DataTable === 'undefined') {
        console.error('DataTables library not loaded');
        return;
    }
    
    // Destroy existing table if it exists
    if (ordersTable) {
        ordersTable.destroy();
        ordersTable = null;
    }
    
    try {
        ordersTable = $('#orders-table').DataTable({
            processing: true,
            serverSide: false,
            responsive: true,
            data: [],
            ordering: false, // CRITICAL FIX: Disable client-side ordering to preserve server order
            columns: [
                { 
                    data: 'order_number', 
                    title: 'Order #',
                    defaultContent: 'N/A',
                    render: function(data, type, row) {
                        return data ? `<strong>${data}</strong>` : 'N/A';
                    }
                },
                { 
                    data: null, 
                    title: 'Student', 
                    defaultContent: 'Unknown',
                    render: function(data, type, row) {
                        const name = row.student_name || 'Unknown Student';
                        const idNumber = row.student_id_number || '';
                        const course = row.course || '';
                        const photo = row.student_photo || ''; // Use pre-computed photo URL from backend
                        
                        let avatar = '';
                        if (photo) {
                            avatar = `<img src="${photo}" class="student-avatar" alt="${name}" onerror="this.onerror=null; this.src='data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 width=%22150%22 height=%22150%22><rect fill=%22%23007bff%22 width=%22150%22 height=%22150%22/><text x=%2250%25%22 y=%2250%25%22 font-size=%2260%22 fill=%22white%22 text-anchor=%22middle%22 dy=%22.3em%22>${name.charAt(0).toUpperCase()}</text></svg>';">`;
                        } else {
                            const initial = name.charAt(0).toUpperCase();
                            avatar = `<div class="student-avatar-placeholder">${initial}</div>`;
                        }
                        
                        return `
                            <div class="d-flex align-items-center">
                                ${avatar}
                                <div class="ms-2">
                                    <div class="fw-bold" style="font-size: 0.875rem;">${name}</div>
                                    ${idNumber ? `<small class="text-muted">${idNumber}</small>` : ''}
                                    ${course ? `<br><small class="text-muted">${course}</small>` : ''}
                                </div>
                            </div>
                        `;
                    }
                },
                { 
                    data: 'items', 
                    title: 'Items', 
                    defaultContent: '',
                    orderable: false,
                    width: '180px',
                    className: 'items-dropdown-cell',
                    render: function(data, type, row) {
                        if (!data || data.length === 0) return '<span class="text-muted">No items</span>';
                        
                        const totalItems = data.length;
                        const firstItem = data[0];
                        
                        if (totalItems === 1) {
                            // Single item - show directly
                            return `
                                <div class="text-center">
                                    <span class="badge bg-light text-dark">
                                        ${firstItem.product_name || 'Unknown'} 
                                        <span class="badge bg-primary ms-1">×${firstItem.quantity || 1}</span>
                                    </span>
                                </div>
                            `;
                        } else {
                            // Multiple items - show dropdown
                            const dropdownId = `items-dropdown-${row.id || Math.random()}`;
                            let itemsPreview = '';
                            
                            data.forEach((item, index) => {
                                const itemName = item.product_name || 'Unknown';
                                const qty = item.quantity || 1;
                                // Use order item price (oi.price), not product price (p.price)
                                const price = item.price ? parseFloat(item.price).toFixed(2) : '0.00';
                                
                                itemsPreview += `
                                    <li>
                                        <div class="dropdown-item-text">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div class="flex-grow-1">
                                                    <strong class="d-block text-dark">${itemName}</strong>
                                                    <small class="text-muted">Quantity: ${qty}</small>
                                                </div>
                                                <div class="text-end ms-2">
                                                    <span class="badge bg-success">₱${price}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </li>
                                `;
                                
                                if (index < data.length - 1) {
                                    itemsPreview += '<li><hr class="dropdown-divider my-1"></li>';
                                }
                            });
                            
                            return `
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-primary dropdown-toggle" 
                                            type="button" 
                                            id="${dropdownId}" 
                                            data-bs-toggle="dropdown" 
                                            data-bs-auto-close="outside"
                                            data-bs-display="static"
                                            aria-expanded="false">
                                        <i class="mdi mdi-package-variant"></i> 
                                        ${totalItems} item${totalItems > 1 ? 's' : ''}
                                    </button>
                                    <ul class="dropdown-menu shadow-lg" 
                                        aria-labelledby="${dropdownId}"
                                        style="min-width: 300px; max-height: 350px; overflow-y: auto;">
                                        ${itemsPreview}
                                    </ul>
                                </div>
                            `;
                        }
                    }
                },
                { 
                    data: 'total_amount', 
                    title: 'Amount', 
                    defaultContent: '₱0.00',
                    render: function(data, type, row) {
                        return data ? `<strong class="text-success">${data}</strong>` : '₱0.00';
                    }
                },
                { 
                    data: 'status', 
                    title: 'Status',
                    defaultContent: 'unknown',
                    width: '120px',
                    render: function(data, type, row) {
                        if (!data) return '<span class="order-status-badge status-unknown">Unknown</span>';
                        const status = data.toString().toLowerCase();
                        let statusText = data.toString().charAt(0).toUpperCase() + data.toString().slice(1);
                        
                        // Format status display
                        if (status === 'awaiting_or') {
                            statusText = 'Awaiting OR';
                        }
                        
                        // Add special handling for ready status
                        if (status === 'ready') {
                            return `
                                <div>
                                    <span class="order-status-badge status-${status}">${statusText}</span>
                                    <div class="qr-pending mt-1">
                                        <i class="fa fa-qrcode"></i> QR Required
                                    </div>
                                </div>
                            `;
                        }
                        
                        // Add special handling for awaiting_or status
                        if (status === 'awaiting_or') {
                            return `
                                <div>
                                    <span class="order-status-badge status-${status}">${statusText}</span>
                                    <div class="or-pending mt-1">
                                        <i class="fa fa-receipt"></i> OR Pending
                                    </div>
                                </div>
                            `;
                        }
                        
                        return `<span class="order-status-badge status-${status}">${statusText}</span>`;
                    }
                },
                { 
                    data: null, 
                    orderable: false,
                    searchable: false,
                    title: 'Actions',
                    defaultContent: '',
                    width: '220px',
                    render: function(data, type, row) {
                        if (!row || !row.id) return '';
                        
                        const orderId = row.id;
                        const orderNumber = row.order_number || 'N/A';
                        const status = row.status || 'pending';
                        
                        let actionButtons = `<div class="action-btns-container">`;
                        
                        // Status-specific action buttons - LARGER & MORE CLICKABLE with loading animation
                        switch (status.toLowerCase()) {
                            case 'pending':
                                actionButtons += `
                                    <button class="btn action-btn-lg btn-action-confirm" 
                                            onclick="event.stopPropagation(); handleActionClick(this, () => updateOrderStatus(${orderId}, 'confirmed'))" 
                                            title="Confirm this order">
                                        <i class="mdi mdi-check-circle"></i>
                                        <span class="btn-text">Confirm</span>
                                    </button>
                                    <button class="btn action-btn-lg btn-action-cancel" 
                                            onclick="event.stopPropagation(); handleActionClick(this, () => cancelOrder(${orderId}, '${orderNumber}'))" 
                                            title="Cancel this order">
                                        <i class="mdi mdi-cancel"></i>
                                        <span class="btn-text">Cancel</span>
                                    </button>
                                `;
                                break;
                                
                            case 'confirmed':
                                actionButtons += `
                                    <button class="btn action-btn-lg btn-action-ready" 
                                            onclick="event.stopPropagation(); handleActionClick(this, () => updateOrderStatus(${orderId}, 'ready'))" 
                                            title="Mark as ready for pickup">
                                        <i class="mdi mdi-truck-delivery"></i>
                                        <span class="btn-text">Ready</span>
                                    </button>
                                    <button class="btn action-btn-lg btn-action-cancel" 
                                            onclick="event.stopPropagation(); handleActionClick(this, () => cancelOrder(${orderId}, '${orderNumber}'))" 
                                            title="Cancel this order">
                                        <i class="mdi mdi-cancel"></i>
                                        <span class="btn-text">Cancel</span>
                                    </button>
                                `;
                                break;
                                
                            case 'ready':
                                actionButtons += `
                                    <button class="btn action-btn-lg btn-action-delete" 
                                            onclick="event.stopPropagation(); handleActionClick(this, () => deleteOrder(${orderId}, '${orderNumber}'))" 
                                            title="Delete this order">
                                        <i class="mdi mdi-delete-outline"></i>
                                        <span class="btn-text">Delete</span>
                                    </button>
                                    <button class="btn action-btn-lg btn-action-cancel" 
                                            onclick="event.stopPropagation(); handleActionClick(this, () => cancelOrder(${orderId}, '${orderNumber}'))" 
                                            title="Cancel this order">
                                        <i class="mdi mdi-cancel"></i>
                                        <span class="btn-text">Cancel</span>
                                    </button>
                                `;
                                break;
                                
                            case 'completed':
                            case 'cancelled':
                                // No action buttons for completed/cancelled orders
                                actionButtons += `<span class="text-muted small fst-italic">No actions</span>`;
                                break;
                        }
                        
                        actionButtons += `</div>`;
                        
                        return actionButtons;
                    }
                },
                { 
                    data: 'created_at', 
                    title: 'Date', 
                    defaultContent: '',
                    render: function(data, type, row) {
                        return row.formatted_date || data || '';
                    }
                }
            ],
            order: [], // No default client-side sorting - rely on server-side order
            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
            scrollX: false,
            scrollY: false,
            scrollCollapse: false,
            autoWidth: false,
            columnDefs: [
                {
                    targets: [0], // Order # column
                    className: 'text-start fw-bold'
                },
                {
                    targets: [1], // Student column
                    className: 'text-start'
                },
                {
                    targets: [2], // Items column
                    responsivePriority: 3,
                    className: 'text-center'
                },
                {
                    targets: [3], // Amount column
                    responsivePriority: 2,
                    className: 'text-end fw-bold'
                },
                {
                    targets: [4], // Status column
                    responsivePriority: 1,
                    className: 'text-center'
                },
                {
                    targets: [5], // Actions column
                    responsivePriority: 1,
                    className: 'text-center',
                    orderable: false,
                    searchable: false
                },
                {
                    targets: [6], // Date column
                    responsivePriority: 4,
                    className: 'text-center d-none d-lg-table-cell'
                }
            ],
            dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>' +
                 '<"row"<"col-sm-12"tr>>' +
                 '<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
            language: {
                processing: '<div class="text-center"><div class="spinner-border text-primary"></div><br>Loading orders...</div>',
                emptyTable: '<div class="text-center py-4"><i class="mdi mdi-package-variant-closed mdi-48px text-muted mb-3"></i><br><h6 class="text-muted">No orders found</h6><p class="text-muted">Try adjusting your search criteria.</p></div>',
                zeroRecords: '<div class="text-center py-4"><i class="mdi mdi-magnify mdi-48px text-muted mb-3"></i><br><h6 class="text-muted">No matching orders found</h6><p class="text-muted">Try different search terms.</p></div>',
                lengthMenu: 'Show _MENU_ orders per page',
                info: 'Showing _START_ to _END_ of _TOTAL_ orders',
                infoEmpty: 'Showing 0 to 0 of 0 orders',
                infoFiltered: '(filtered from _MAX_ total orders)',
                search: 'Search orders:',
                paginate: {
                    first: 'First',
                    last: 'Last',
                    next: 'Next',
                    previous: 'Previous'
                }
            },
            responsive: {
                details: {
                    type: 'column',
                    target: 'tr'
                }
            },
            createdRow: function(row, data, dataIndex) {
                // Make row clickable
                $(row).addClass('clickable-row');
                $(row).attr('data-order-id', data.id);
                $(row).css('cursor', 'pointer');
            }
        });
        
        // Add click handler for rows
        $('#orders-table tbody').on('click', 'tr.clickable-row', function(e) {
            // Don't trigger if clicking on buttons or dropdowns
            if ($(e.target).closest('button, .dropdown, .dropdown-menu').length === 0) {
                const orderId = $(this).data('order-id');
                const rowData = ordersTable.row(this).data();
                if (orderId && rowData) {
                    viewOrderDetails(orderId, rowData);
                }
            }
        });
        
        console.log('✅ DataTable initialized successfully');
        
        // Load initial data
        loadTableData();
        
    } catch (error) {
        console.error('❌ Failed to initialize DataTable:', error);
        showToast('Failed to initialize data table', 'error');
    }
}

// Load table data from API - COMPREHENSIVE LOGGING
function loadTableData() {
    if (!ordersTable || !$.fn.DataTable.isDataTable('#orders-table')) {
        console.error('[TABLE] ❌ DataTable not properly initialized');
        console.error('[TABLE] ❌ ordersTable exists:', !!ordersTable);
        console.error('[TABLE] ❌ DataTable function exists:', typeof $.fn.DataTable);
        console.error('[TABLE] ❌ Table is DataTable:', $.fn.DataTable.isDataTable('#orders-table'));
        return;
    }
    
    const requestUrl = '<?= base_url('admin/orders/api/list') ?>';
    const requestBody = JSON.stringify(currentFilters);
    const timestamp = new Date().toISOString();
    
    console.log('========== TABLE API DEBUG START ==========');
    console.log('[TABLE] 📊 Loading table data at:', timestamp);
    console.log('[TABLE] 🎯 Request URL:', requestUrl);
    console.log('[TABLE] 📋 Current filters:', currentFilters);
    console.log('[TABLE] 📦 Request body:', requestBody);
    console.log('[TABLE] 🌐 Request method: POST');
    console.log('[TABLE] 📋 Content-Type: application/json');
    console.log('[TABLE] ⚡ X-Requested-With: XMLHttpRequest');
    console.log('[TABLE] 🔧 DataTable state: initialized');
    console.log('[TABLE] 🔧 DataTable rows count:', ordersTable.rows().count());
    
    fetch(requestUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: requestBody
    })
    .then(response => {
        console.log('[TABLE] 📨 Response received at:', new Date().toISOString());
        console.log('[TABLE] 📊 Response status:', response.status);
        console.log('[TABLE] ✅ Response OK:', response.ok);
        console.log('[TABLE] 🌐 Response URL:', response.url);
        console.log('[TABLE] 📋 Response status text:', response.statusText);
        console.log('[TABLE] 📨 Response headers:');
        for (let [key, value] of response.headers.entries()) {
            console.log('[TABLE]   ', key + ':', value);
        }
        
        if (!response.ok) {
            console.error('[TABLE] ❌ HTTP Error! Status:', response.status);
            console.error('[TABLE] ❌ Status text:', response.statusText);
            
            // Try to get response text for debugging
            return response.text().then(text => {
                console.error('[TABLE] 🔍 Raw error response text:', text);
                console.error('[TABLE] 🔍 Response text length:', text.length);
                console.error('[TABLE] 🔍 Response first 1000 chars:', text.substring(0, 1000));
                throw new Error(`HTTP error! status: ${response.status}, response: ${text.substring(0, 500)}`);
            });
        }
        
        return response.text().then(text => {
            console.log('[TABLE] 📄 Raw response text length:', text.length);
            console.log('[TABLE] 📄 Response starts with:', text.substring(0, 100));
            
            try {
                const jsonData = JSON.parse(text);
                console.log('[TABLE] ✅ JSON parsed successfully');
                console.log('[TABLE] 📊 Parsed JSON structure:', {
                    success: jsonData.success,
                    dataIsArray: Array.isArray(jsonData.data),
                    dataLength: jsonData.data ? jsonData.data.length : 'no data',
                    message: jsonData.message
                });
                return jsonData;
            } catch (parseError) {
                console.error('[TABLE] ❌ JSON parse error:', parseError);
                console.error('[TABLE] 🔍 Failed to parse text (first 500):', text.substring(0, 500));
                throw new Error('Invalid JSON response: ' + text.substring(0, 200));
            }
        });
    })
    .then(data => {
        console.log('[TABLE] 🎉 Processing successful response data');
        console.log('[TABLE] 📊 Data success flag:', data.success);
        console.log('[TABLE] 📊 Data is array:', Array.isArray(data.data));
        console.log('[TABLE] 📊 Data length:', data.data ? data.data.length : 'no data');
        console.log('[TABLE] 📊 Sort applied:', currentFilters.sort_by || 'created_at_desc');
        
        if (data.data && data.data.length > 0) {
            console.log('[TABLE] 📊 First row sample:', data.data[0]);
            console.log('[TABLE] 📊 Last row sample:', data.data[data.data.length - 1]);
        }
        
        if (data.success && Array.isArray(data.data)) {
            try {
                console.log('[TABLE] 🔧 Clearing existing table data...');
                ordersTable.clear();
                
                console.log('[TABLE] 🔧 Adding new rows to table...');
                ordersTable.rows.add(data.data).draw(false); // false = don't reset paging
                
                console.log(`[TABLE] ✅ Successfully loaded ${data.data.length} orders into table`);
                console.log(`[TABLE] ✅ Sort order applied: ${currentFilters.sort_by || 'created_at_desc'}`);
                
                // Remove loading state
                const table = document.getElementById('orders-table');
                if (table) {
                    table.classList.remove('opacity-50');
                    console.log('[TABLE] 🔧 Removed loading state from table');
                }
                
                // Show visual confirmation for sort changes
                if (currentFilters.sort_by && currentFilters.sort_by !== 'created_at_desc') {
                    const sortBySelect = document.getElementById('sort-by');
                    if (sortBySelect) {
                        const selectedOption = sortBySelect.options[sortBySelect.selectedIndex];
                        const sortLabel = selectedOption ? selectedOption.text : currentFilters.sort_by;
                        console.log('[TABLE] ✅ Sort confirmation:', sortLabel);
                    }
                }
            } catch (tableError) {
                console.error('[TABLE] ❌ DataTable manipulation error:', tableError);
                console.error('[TABLE] ❌ Error name:', tableError.name);
                console.error('[TABLE] ❌ Error message:', tableError.message);
                console.error('[TABLE] ❌ Error stack:', tableError.stack);
                showToast('Error updating table display', 'error');
                const table = document.getElementById('orders-table');
                if (table) {
                    table.classList.remove('opacity-50');
                }
            }
        } else {
            console.warn('[TABLE] ⚠️ Invalid data format or structure:');
            console.warn('[TABLE] ⚠️ Data success:', data.success);
            console.warn('[TABLE] ⚠️ Data is array:', Array.isArray(data.data));
            console.warn('[TABLE] ⚠️ Full response data:', data);
            showToast('Invalid data format received', 'warning');
            const table = document.getElementById('orders-table');
            if (table) {
                table.classList.remove('opacity-50');
            }
        }
        
        console.log('========== TABLE API DEBUG END ==========');
    })
    .catch(error => {
        console.error('========== TABLE API ERROR ==========');
        console.error('[TABLE] ❌ Failed to load table data:', error);
        console.error('[TABLE] ❌ Error name:', error.name);
        console.error('[TABLE] ❌ Error message:', error.message);
        console.error('[TABLE] ❌ Error stack:', error.stack);
        console.error('[TABLE] 🎯 Request URL was:', requestUrl);
        console.error('[TABLE] 📋 Request body was:', requestBody);
        console.error('[TABLE] 📋 Current filters were:', currentFilters);
        console.error('=====================================');
        
        showToast('Failed to load orders data', 'error');
        const table = document.getElementById('orders-table');
        if (table) {
            table.classList.remove('opacity-50');
        }
    });
}

// Apply filters with visual feedback
function applyFilters() {
    const previousSort = currentFilters.sort_by || 'needs_action';
    
    // Safely get filter values with fallbacks using native JS
    const sortBy = document.getElementById('sort-by');
    const dateFrom = document.getElementById('date-from');
    const dateTo = document.getElementById('date-to');
    const searchInput = document.getElementById('search-input');
    
    currentFilters = {
        status: currentFilters.status || '', // Preserve status from button clicks
        sort_by: sortBy ? sortBy.value : 'created_at_desc', // FIXED: Default to latest first
        date_from: dateFrom ? dateFrom.value : '',
        date_to: dateTo ? dateTo.value : '',
        search: searchInput ? searchInput.value : ''
    };
    
    // Log filter changes
    console.log('🔍 Applying filters:', currentFilters);
    if (previousSort !== currentFilters.sort_by) {
        console.log('📊 Sort order changed:', previousSort, '→', currentFilters.sort_by);
    }
    
    // Show loading indicator on table
    if (ordersTable) {
        const table = document.getElementById('orders-table');
        if (table) {
            table.classList.add('opacity-50');
        }
    }
    
    // Reload table data with filters
    loadTableData();
    
    // Reload stats
    loadStats();
}

// Clear filters
function clearFilters() {
    console.log('🧹 Clearing all filters');
    
    // Use native JavaScript to clear values
    const sortBy = document.getElementById('sort-by');
    const filterButtons = document.querySelectorAll('.filter-btn');
    const dateFrom = document.getElementById('date-from');
    const dateTo = document.getElementById('date-to');
    const searchInput = document.getElementById('search-input');
    
    // Reset status filter buttons
    filterButtons.forEach(btn => btn.classList.remove('active'));
    const allButton = document.querySelector('.filter-btn[data-status=""]');
    if (allButton) allButton.classList.add('active');
    
    if (sortBy) sortBy.value = 'created_at_desc'; // FIXED: Reset to default sort (latest to oldest)
    if (dateFrom) dateFrom.value = '';
    if (dateTo) dateTo.value = '';
    if (searchInput) searchInput.value = '';
    
    currentFilters = {
        sort_by: 'created_at_desc' // FIXED: Ensure default sort is latest to oldest
    };
    
    applyFilters();
    
    showToast('Filters cleared - showing all orders from newest to oldest', 'info');
}

// Auto-refresh functionality - PURE NATIVE JAVASCRIPT
function startAutoRefresh() {
    stopAutoRefresh();
    
    let countdown = 30;
    const countdownElement = document.getElementById('refresh-countdown');
    if (countdownElement) {
        countdownElement.textContent = countdown;
    }
    
    countdownInterval = setInterval(() => {
        countdown--;
        if (countdownElement) {
            countdownElement.textContent = countdown;
        }
        
        if (countdown <= 0) {
            refreshData();
            countdown = 30;
        }
    }, 1000);
}

function stopAutoRefresh() {
    if (countdownInterval) {
        clearInterval(countdownInterval);
        countdownInterval = null;
    }
}

// Refresh data
window.refreshData = function() {
    console.log('🔄 Refreshing data...');
    loadStats();
    loadTableData();
    showToast('Data refreshed', 'success');
}

// Open QR Scanner
function openQRScanner() {
    // Use the global QR scanner modal from the layout
    const qrModal = document.getElementById('qrScannerModal');
    if (qrModal) {
        console.log('🔵 Opening QR Scanner Modal...');
        qrModal.style.display = 'flex';
        
        // Initialize the QR scanner if there's an initialization function
        setTimeout(() => {
            if (typeof initializeQRScanner === 'function') {
                initializeQRScanner();
            }
        }, 100);
    } else {
        console.error('QR Scanner modal not found in layout');
        showToast('QR Scanner not available', 'error');
    }
}

// Pending action storage for modal confirmations
let pendingAction = null;

// Show confirmation modal for status update
function updateOrderStatus(orderId, newStatus) {
    console.log('🔵 [INLINE-BUTTON-DEBUG] updateOrderStatus called');
    console.log('🔵 [INLINE-BUTTON-DEBUG] Order ID:', orderId);
    console.log('🔵 [INLINE-BUTTON-DEBUG] New Status:', newStatus);
    
    // Store pending action
    pendingAction = {
        type: 'updateStatus',
        orderId: orderId,
        newStatus: newStatus
    };
    
    // Configure modal based on status
    const modalConfig = getStatusModalConfig(newStatus);
    
    // Update modal content
    document.getElementById('actionModalHeader').className = `modal-header ${modalConfig.headerClass}`;
    document.getElementById('actionModalIcon').className = `mdi ${modalConfig.icon}`;
    document.getElementById('actionModalTitleText').textContent = modalConfig.title;
    document.getElementById('actionModalIconLarge').innerHTML = `<i class="mdi ${modalConfig.iconLarge}" style="font-size: 64px;"></i>`;
    document.getElementById('actionModalIconLarge').querySelector('i').className = `mdi ${modalConfig.iconLarge} ${modalConfig.iconColor}`;
    document.getElementById('actionModalMessage').textContent = modalConfig.message;
    document.getElementById('actionModalSubtext').textContent = modalConfig.subtext;
    document.getElementById('actionModalOrderInfo').style.display = 'none';
    
    // Update confirm button
    const confirmBtn = document.getElementById('actionModalConfirmBtn');
    confirmBtn.className = `btn ${modalConfig.btnClass}`;
    document.getElementById('actionModalConfirmIcon').className = `mdi ${modalConfig.confirmIcon}`;
    document.getElementById('actionModalConfirmText').textContent = modalConfig.confirmText;
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('actionConfirmModal'));
    modal.show();
}

// Get modal configuration based on status
function getStatusModalConfig(status) {
    const configs = {
        'confirmed': {
            headerClass: 'bg-success text-white',
            icon: 'mdi-check-circle',
            iconLarge: 'mdi-check-circle-outline',
            iconColor: 'text-success',
            title: 'Confirm Order',
            message: 'Confirm this order?',
            subtext: 'This will notify the student that their order has been confirmed.',
            btnClass: 'btn-success',
            confirmIcon: 'mdi-check-circle',
            confirmText: 'Yes, Confirm Order'
        },
        'ready': {
            headerClass: 'bg-info text-white',
            icon: 'mdi-truck-delivery',
            iconLarge: 'mdi-package-variant-closed',
            iconColor: 'text-info',
            title: 'Mark as Ready',
            message: 'Mark this order as ready for pickup?',
            subtext: 'The student will be notified that their order is ready to collect.',
            btnClass: 'btn-info',
            confirmIcon: 'mdi-truck-delivery',
            confirmText: 'Yes, Mark Ready'
        },
        'completed': {
            headerClass: 'bg-primary text-white',
            icon: 'mdi-check-all',
            iconLarge: 'mdi-check-decagram',
            iconColor: 'text-primary',
            title: 'Complete Order',
            message: 'Mark this order as completed?',
            subtext: 'This indicates the order has been successfully fulfilled.',
            btnClass: 'btn-primary',
            confirmIcon: 'mdi-check-all',
            confirmText: 'Yes, Complete Order'
        }
    };
    
    return configs[status] || {
        headerClass: 'bg-secondary text-white',
        icon: 'mdi-help-circle',
        iconLarge: 'mdi-help-circle-outline',
        iconColor: 'text-secondary',
        title: 'Confirm Action',
        message: `Change status to "${status}"?`,
        subtext: 'This action will update the order status.',
        btnClass: 'btn-secondary',
        confirmIcon: 'mdi-check',
        confirmText: 'Confirm'
    };
}

// Execute the confirmed action
function executeConfirmedAction() {
    if (!pendingAction) return;
    
    // Close modal
    const modal = bootstrap.Modal.getInstance(document.getElementById('actionConfirmModal'));
    if (modal) modal.hide();
    
    if (pendingAction.type === 'updateStatus') {
        executeStatusUpdate(pendingAction.orderId, pendingAction.newStatus);
    }
    
    pendingAction = null;
}

// Execute the actual status update API call
function executeStatusUpdate(orderId, newStatus) {
    console.log('🔵 [INLINE-BUTTON-DEBUG] User confirmed, proceeding with update');
    console.log('🔵 [INLINE-BUTTON-DEBUG] Fetch URL:', '<?= base_url('admin/orders/updateOrderStatus') ?>');
    
    const requestBody = {
        order_id: orderId,
        status: newStatus,
        send_notification: true
    };
    
    console.log('🔵 [INLINE-BUTTON-DEBUG] Request Body:', JSON.stringify(requestBody, null, 2));
    
    // Show loading toast
    showToast('Updating order status...', 'info');
    
    fetch('<?= base_url('admin/orders/updateOrderStatus') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(requestBody)
    })
    .then(response => {
        console.log('🔵 [INLINE-BUTTON-DEBUG] Response Status:', response.status);
        console.log('🔵 [INLINE-BUTTON-DEBUG] Response OK:', response.ok);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        console.log('🔵 [INLINE-BUTTON-DEBUG] Response Data:', JSON.stringify(data, null, 2));
        
        if (data.success) {
            console.log('✅ [INLINE-BUTTON-DEBUG] Update successful!');
            console.log('🔵 [INLINE-BUTTON-DEBUG] Notification sent:', data.notification_sent);
            if (data.notification_error) {
                console.log('❌ [INLINE-BUTTON-DEBUG] Notification error:', data.notification_error);
            }
            showToast(data.message, 'success');
            refreshData();
        } else {
            console.log('❌ [INLINE-BUTTON-DEBUG] Update failed:', data.message);
            showToast('Failed to update order status: ' + data.message, 'error');
        }
    })
    .catch(error => {
        console.error('❌ [INLINE-BUTTON-DEBUG] Error occurred:', error);
        console.error('❌ [INLINE-BUTTON-DEBUG] Error stack:', error.stack);
        showToast('Failed to update order status: ' + error.message, 'error');
    });
}

// Cancel order - show modal confirmation
let pendingCancelOrder = null;

function cancelOrder(orderId, orderNumber) {
    pendingCancelOrder = { id: orderId, number: orderNumber };
    
    // Update modal with order info
    document.getElementById('cancelOrderNumber').textContent = orderNumber;
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('cancelOrderModal'));
    modal.show();
}

// Confirm cancel order from modal
function confirmCancelOrder() {
    if (!pendingCancelOrder) return;
    
    // Close modal
    const modal = bootstrap.Modal.getInstance(document.getElementById('cancelOrderModal'));
    if (modal) modal.hide();
    
    // Show loading toast
    showToast('Cancelling order...', 'info');
    
    fetch('<?= base_url('admin/orders/updateOrderStatus') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            order_id: pendingCancelOrder.id,
            status: 'cancelled',
            send_notification: true,
            reason: 'Order cancelled by admin'
        })
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            showToast(data.message || 'Order cancelled successfully', 'success');
            refreshData();
        } else {
            showToast('Failed to cancel order: ' + data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Cancel order error:', error);
        showToast('Failed to cancel order: ' + error.message, 'error');
    })
    .finally(() => {
        pendingCancelOrder = null;
    });
}

// View order details
function viewOrderDetails(orderId, orderData = null) {
    const modal = new bootstrap.Modal(document.getElementById('orderDetailModal'));
    const content = $('#order-detail-content');
    
    content.html('<div class="text-center"><div class="spinner-border text-primary"></div><br>Loading...</div>');
    
    modal.show();
    
    $.get(`<?= base_url('admin/orders/view') ?>/${orderId}`)
        .done(function(response) {
            if (response.success) {
                content.html(response.html);
            } else {
                content.html(`<div class="alert alert-danger">${response.message}</div>`);
            }
        })
        .fail(function() {
            content.html('<div class="alert alert-danger">Failed to load order details</div>');
        });
}

// REMOVED: populateModalActionButtons() - Action buttons are now in the modal body view
// REMOVED: cancelOrderFromModal() - Using updateOrderStatusFromModal() from modal body
// REMOVED: deleteOrderFromModal() - Functionality handled in modal body view

// Delete order
function deleteOrder(orderId, orderNumber) {
    pendingDeleteOrder = { id: orderId, number: orderNumber };
    const modal = new bootstrap.Modal(document.getElementById('deleteOrderModal'));
    modal.show();
}

function confirmDelete() {
    if (!pendingDeleteOrder) return;
    
    // Disable the delete button to prevent double-clicking
    const deleteBtn = document.querySelector('#deleteOrderModal .btn-danger');
    const originalText = deleteBtn.innerHTML;
    deleteBtn.disabled = true;
    deleteBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Deleting...';
    
    fetch('<?= base_url('admin/orders/delete') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            order_id: pendingDeleteOrder.id,
            reason: 'Order deleted by admin',
            confirm: true
        })
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            showToast(data.message || 'Order deleted successfully', 'success');
            const modal = bootstrap.Modal.getInstance(document.getElementById('deleteOrderModal'));
            if (modal) {
                modal.hide();
            }
            refreshData();
        } else {
            showToast('Failed to delete order: ' + data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Delete order error:', error);
        showToast('Failed to delete order: ' + error.message, 'error');
    })
    .finally(() => {
        // Restore button state
        deleteBtn.disabled = false;
        deleteBtn.innerHTML = originalText;
        pendingDeleteOrder = null;
    });
}

// Utility functions - OPTIMIZED NATIVE JAVASCRIPT
function showToast(message, type = 'info') {
    const alertClass = type === 'success' ? 'alert-success' : 
                      type === 'error' ? 'alert-danger' : 'alert-info';
    
    const toast = document.createElement('div');
    toast.className = `alert ${alertClass} alert-dismissible fade show position-fixed`;
    toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    toast.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(toast);
    
    // Auto-dismiss after 5 seconds
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 150);
    }, 5000);
}

// Optimized debounce function - pure JavaScript
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func.apply(this, args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// QR Modal Functions - Make available globally before modal loads
window.toggleItem = function(checkbox) {
    const row = checkbox.closest('.order-item-row');
    if (!row) return;
    
    const qtyInput = row.querySelector('.quantity-input');
    const adjustButtons = row.querySelectorAll('.qty-adjust-btn, .qty-btn-minus, .qty-btn-plus');
    const productName = row.querySelector('h6');
    const notIncludedBadge = row.querySelector('.not-included-badge');
    
    if (checkbox.checked) {
        // Item is included - restore normal appearance
        row.style.transition = 'all 0.3s ease';
        row.style.opacity = '1';
        row.style.background = 'white';
        row.style.borderColor = '#e9ecef';
        
        if (qtyInput) qtyInput.disabled = false;
        adjustButtons.forEach(btn => btn.disabled = false);
        row.classList.remove('item-cancelled');
        
        // Remove strikethrough from product name
        if (productName) {
            productName.style.textDecoration = 'none';
            productName.style.color = '#212529';
        }
        
        // Remove "NOT INCLUDED" badge with animation
        if (notIncludedBadge) {
            notIncludedBadge.style.transition = 'all 0.3s ease';
            notIncludedBadge.style.opacity = '0';
            notIncludedBadge.style.transform = 'translate(-50%, -50%) scale(0.5)';
            setTimeout(() => notIncludedBadge.remove(), 300);
        }
        
    } else {
        // Item is NOT included - show visual feedback
        row.style.transition = 'all 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55)';
        row.style.transform = 'translateX(-20px)';
        row.style.opacity = '0.3';
        
        setTimeout(() => {
            // Gray out and disable
            row.style.opacity = '0.6';
            row.style.background = '#f8f9fa';
            row.style.borderColor = '#dc3545';
            row.style.transform = '';
            
            if (qtyInput) qtyInput.disabled = true;
            adjustButtons.forEach(btn => btn.disabled = true);
            row.classList.add('item-cancelled');
            
            // Add strikethrough to product name
            if (productName) {
                productName.style.textDecoration = 'line-through';
                productName.style.color = '#6c757d';
            }
            
            // Add "NOT INCLUDED" badge if not already present
            if (!notIncludedBadge) {
                const badge = document.createElement('div');
                badge.className = 'not-included-badge';
                badge.innerHTML = '<i class="mdi mdi-close-circle me-1"></i>NOT INCLUDED';
                badge.style.cssText = `
                    position: absolute;
                    top: 50%;
                    left: 50%;
                    transform: translate(-50%, -50%);
                    background: rgba(220, 53, 69, 0.95);
                    color: white;
                    padding: 8px 16px;
                    border-radius: 6px;
                    font-weight: 700;
                    font-size: 14px;
                    z-index: 10;
                    box-shadow: 0 4px 12px rgba(220, 53, 69, 0.4);
                    animation: bounceIn 0.5s ease-out;
                `;
                row.style.position = 'relative';
                row.appendChild(badge);
            }
        }, 400);
    }
    
    window.recalculateTotal();
};

window.adjustQuantity = async function(itemId, change) {
    const qtyInput = document.getElementById('qty-' + itemId);
    if (!qtyInput) return;
    
    const row = qtyInput.closest('.order-item-row');
    if (!row) return;
    
    // Get product information
    const productId = row.dataset.productId;
    const selectedVariationsJson = row.dataset.selectedVariations || '[]';
    let selectedVariations = [];
    
    try {
        selectedVariations = JSON.parse(selectedVariationsJson);
    } catch (e) {
        console.warn('Failed to parse variations:', e);
    }
    
    let currentQty = parseInt(qtyInput.value) || 1;
    let newQty = currentQty + change;
    
    // Minimum quantity is 1
    if (newQty < 1) {
        newQty = 1;
        qtyInput.value = newQty;
        window.recalculateTotal();
        return;
    }
    
    // Check stock availability if increasing quantity
    if (change > 0 && productId) {
        try {
            // Show loading state
            const plusBtn = row.querySelector('.qty-btn-plus');
            const originalBtnContent = plusBtn ? plusBtn.innerHTML : '';
            if (plusBtn) {
                plusBtn.disabled = true;
                plusBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin" style="font-size: 16px;"></i>';
            }
            
            // Call stock API
            const response = await fetch(BASE_URL + '/api/products/' + productId + '/stock', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    selected_variations: selectedVariations
                })
            });
            
            const result = await response.json();
            
            // Restore button state
            if (plusBtn) {
                plusBtn.disabled = false;
                plusBtn.innerHTML = originalBtnContent;
            }
            
            if (result.success && typeof result.available_stock !== 'undefined') {
                const availableStock = parseInt(result.available_stock);
                
                // Check if new quantity exceeds available stock
                if (newQty > availableStock) {
                    // Show toast notification
                    const toastHTML = `
                        <div class="toast align-items-center text-white bg-warning border-0" role="alert" aria-live="assertive" aria-atomic="true" style="position: fixed; top: 80px; right: 20px; z-index: 9999;">
                            <div class="d-flex">
                                <div class="toast-body">
                                    <i class="mdi mdi-alert-circle me-2"></i>
                                    Insufficient stock! Only ${availableStock} available.
                                </div>
                                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                            </div>
                        </div>
                    `;
                    document.body.insertAdjacentHTML('beforeend', toastHTML);
                    const toastEl = document.querySelector('.toast:last-child');
                    const toast = new bootstrap.Toast(toastEl, { delay: 3000 });
                    toast.show();
                    toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
                    
                    // Cap at available stock
                    newQty = availableStock;
                    
                    // Disable + button if at max
                    if (plusBtn) {
                        plusBtn.disabled = true;
                        plusBtn.title = 'Maximum stock reached';
                    }
                }
                
                // Update max attribute
                qtyInput.setAttribute('max', availableStock);
                
                // Enable/disable + button based on stock
                if (plusBtn) {
                    plusBtn.disabled = (newQty >= availableStock);
                    plusBtn.title = (newQty >= availableStock) ? 'Maximum stock reached' : 'Increase quantity';
                }
            }
        } catch (error) {
            console.error('Stock check failed:', error);
            // Allow the change but log the error
        }
    }
    
    // Apply the quantity change
    qtyInput.value = newQty;
    
    // Update item subtotal
    const price = parseFloat(row.dataset.price) || 0;
    const subtotalElem = row.querySelector('.item-subtotal');
    if (subtotalElem) {
        subtotalElem.textContent = `₱${(newQty * price).toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
    }
    
    window.recalculateTotal();
};

window.updateQuantity = async function(itemId) {
    const qtyInput = document.getElementById('qty-' + itemId);
    if (!qtyInput) return;
    
    const row = qtyInput.closest('.order-item-row');
    if (!row) return;
    
    // Get product information
    const productId = row.dataset.productId;
    const selectedVariationsJson = row.dataset.selectedVariations || '[]';
    let selectedVariations = [];
    
    try {
        selectedVariations = JSON.parse(selectedVariationsJson);
    } catch (e) {
        console.warn('Failed to parse variations:', e);
    }
    
    let qty = parseInt(qtyInput.value) || 1;
    
    // Minimum quantity is 1
    if (qty < 1) {
        qty = 1;
    }
    
    // Check stock availability
    if (productId) {
        try {
            // Show loading state
            qtyInput.disabled = true;
            
            // Call stock API
            const response = await fetch(BASE_URL + '/api/products/' + productId + '/stock', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    selected_variations: selectedVariations
                })
            });
            
            const result = await response.json();
            
            // Restore input state
            qtyInput.disabled = false;
            
            if (result.success && typeof result.available_stock !== 'undefined') {
                const availableStock = parseInt(result.available_stock);
                
                // Check if quantity exceeds available stock
                if (qty > availableStock) {
                    // Show toast notification
                    const toastHTML = `
                        <div class="toast align-items-center text-white bg-warning border-0" role="alert" aria-live="assertive" aria-atomic="true" style="position: fixed; top: 80px; right: 20px; z-index: 9999;">
                            <div class="d-flex">
                                <div class="toast-body">
                                    <i class="mdi mdi-alert-circle me-2"></i>
                                    Insufficient stock! Only ${availableStock} available. Quantity adjusted.
                                </div>
                                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                            </div>
                        </div>
                    `;
                    document.body.insertAdjacentHTML('beforeend', toastHTML);
                    const toastEl = document.querySelector('.toast:last-child');
                    const toast = new bootstrap.Toast(toastEl, { delay: 3000 });
                    toast.show();
                    toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
                    
                    // Cap at available stock
                    qty = availableStock;
                }
                
                // Update max attribute
                qtyInput.setAttribute('max', availableStock);
                
                // Update button states
                const plusBtn = row.querySelector('.qty-btn-plus');
                if (plusBtn) {
                    plusBtn.disabled = (qty >= availableStock);
                    plusBtn.title = (qty >= availableStock) ? 'Maximum stock reached' : 'Increase quantity';
                }
            }
        } catch (error) {
            console.error('Stock check failed:', error);
            qtyInput.disabled = false;
        }
    }
    
    // Apply the quantity
    qtyInput.value = qty;
    
    // Update item subtotal
    const price = parseFloat(row.dataset.price) || 0;
    const subtotalElem = row.querySelector('.item-subtotal');
    if (subtotalElem) {
        subtotalElem.textContent = `₱${(qty * price).toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
    }
    
    window.recalculateTotal();
};

window.removeItem = function(itemId) {
    const row = document.querySelector(`[data-item-id="${itemId}"]`)?.closest('.order-item-row');
    if (!row) return;
    
    const checkbox = row.querySelector('.item-checkbox');
    if (!checkbox) return;
    
    // If already unchecked, do nothing
    if (!checkbox.checked) return;
    
    // Add visual feedback - slide out and fade
    row.style.transition = 'all 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55)';
    row.style.transform = 'translateX(-20px)';
    row.style.opacity = '0.3';
    
    setTimeout(() => {
        // Uncheck the item (marks as not included)
        checkbox.checked = false;
        
        // Add "NOT INCLUDED" badge
        let badge = row.querySelector('.not-included-badge');
        if (!badge) {
            badge = document.createElement('div');
            badge.className = 'not-included-badge';
            badge.innerHTML = '<i class="mdi mdi-close-circle me-1"></i>NOT INCLUDED';
            badge.style.cssText = `
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                background: rgba(220, 53, 69, 0.95);
                color: white;
                padding: 8px 16px;
                border-radius: 6px;
                font-weight: 700;
                font-size: 14px;
                z-index: 10;
                box-shadow: 0 4px 12px rgba(220, 53, 69, 0.4);
                animation: bounceIn 0.5s ease-out;
            `;
            row.style.position = 'relative';
            row.appendChild(badge);
        }
        
        // Apply toggleItem styling (grayed out, disabled inputs)
        window.toggleItem(checkbox);
        
        // Reset transform but keep it visually distinct
        row.style.transform = '';
        row.style.transition = 'all 0.3s ease';
        
        // Add strikethrough effect to product name
        const productName = row.querySelector('h6');
        if (productName) {
            productName.style.textDecoration = 'line-through';
            productName.style.color = '#6c757d';
        }
        
    }, 400);
};

window.recalculateTotal = function() {
    let total = 0;
    let itemCount = 0;
    
    document.querySelectorAll('.order-item-row').forEach(row => {
        const checkbox = row.querySelector('.item-checkbox');
        if (checkbox && checkbox.checked) {
            const price = parseFloat(row.dataset.price) || 0;
            const qtyInput = row.querySelector('.quantity-input');
            const quantity = qtyInput ? parseInt(qtyInput.value) || 1 : 1;
            
            // Update individual item subtotal
            const subtotalElem = row.querySelector('.item-subtotal');
            if (subtotalElem) {
                subtotalElem.textContent = `₱${(quantity * price).toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
            }
            
            total += (price * quantity);
            itemCount++;
        }
    });
    
    // Update total display
    const adjustedTotalElem = document.getElementById('adjustedTotal');
    if (adjustedTotalElem) {
        adjustedTotalElem.textContent = `₱${total.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
        
        // Highlight if changed
        const originalTotal = parseFloat(adjustedTotalElem.dataset.original || total);
        if (Math.abs(total - originalTotal) > 0.01) {
            adjustedTotalElem.style.color = '#ff6b6b';
            adjustedTotalElem.style.animation = 'pulse 0.5s ease-in-out';
        } else {
            adjustedTotalElem.style.color = '#28a745';
        }
    }
    
    // Update item count
    const itemCountElem = document.getElementById('itemCount');
    if (itemCountElem) {
        const totalItems = document.querySelectorAll('.order-item-row').length;
        itemCountElem.textContent = `${itemCount} of ${totalItems} items selected`;
        
        if (itemCount < totalItems) {
            itemCountElem.style.color = '#ff6b6b';
            itemCountElem.style.fontWeight = '700';
        } else {
            itemCountElem.style.color = '#6c757d';
            itemCountElem.style.fontWeight = '400';
        }
    }
};

// Handle action button click with loading animation
function handleActionClick(button, actionFn) {
    // Store original content
    const originalIcon = button.querySelector('i');
    const originalIconClass = originalIcon ? originalIcon.className : '';
    
    // Add loading state
    button.classList.add('loading');
    if (originalIcon) {
        originalIcon.className = 'mdi mdi-loading';
    }
    
    // Execute the action
    try {
        actionFn();
    } catch (error) {
        console.error('Action error:', error);
        // Restore button state on error
        button.classList.remove('loading');
        if (originalIcon) {
            originalIcon.className = originalIconClass;
        }
    }
    
    // Note: Button state will be reset when table refreshes after successful action
    // If action is cancelled (user clicks No on confirm dialog), restore state after short delay
    setTimeout(() => {
        if (button.classList.contains('loading')) {
            button.classList.remove('loading');
            if (originalIcon) {
                originalIcon.className = originalIconClass;
            }
        }
    }, 500);
}

// Global functions for external access
window.ordersManager = {
    loadTableData,
    loadStats,
    refreshData,
    updateOrderStatus,
    cancelOrder,
    viewOrderDetails,
    deleteOrder
};

console.log('✅ Order Management System (Table Only) loaded successfully');
</script>
<?= $this->endSection() ?>