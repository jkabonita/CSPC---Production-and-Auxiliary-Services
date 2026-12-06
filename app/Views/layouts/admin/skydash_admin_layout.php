<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?= $this->renderSection('page_title') ?> - ProdAxSys Admin</title>
    
    <!-- Base URL Configuration -->
    <base href="<?= base_url('/') ?>">
    <script>
        // Legacy support
        window.baseURL = "<?= base_url('/') ?>";
        window.adminBaseURL = "<?= base_url('admin/') ?>";
        // Standardized APP_CONFIG
        window.APP_CONFIG = {
            baseUrl: '<?= base_url() ?>',
            csrfToken: '', // CSRF disabled globally
            csrfTokenName: 'csrf_token_name' // Dummy value
        };
    </script>
    
    <!-- Favicon -->
    <link rel="shortcut icon" href="<?= base_url('favicon.ico?v=paxs-20261207') ?>" />
    
    <!-- Core CSS - Simplified Structure -->
    <link rel="stylesheet" href="<?= base_url('assets/admin/skydash/vendors/feather/feather.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/admin/skydash/vendors/ti-icons/css/themify-icons.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/admin/skydash/vendors/css/vendor.bundle.base.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/admin/skydash/vendors/font-awesome/css/font-awesome.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/admin/skydash/vendors/mdi/css/materialdesignicons.min.css') ?>">
    
    <!-- Main Theme CSS -->
    <link rel="stylesheet" href="<?= base_url('assets/admin/skydash/css/style.css') ?>">
    
    <!-- QR Scanner Local Library -->
    <script src="<?= base_url('qr-scanner-master/qr-scanner.umd.min.js') ?>"></script>
    
    <!-- Chart.js CDN with fallback -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.js" 
            onerror="this.onerror=null; this.src='https://unpkg.com/chart.js@4.4.1/dist/chart.umd.js';"></script>
    
    <!-- Custom CSS for Clean Admin UI -->
    <style>
        /* QR Scanner Modal Styling - Centered White Design */
        .qr-modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.75);
            backdrop-filter: blur(8px);
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .qr-modal-content {
            background: #ffffff;
            border-radius: 20px;
            max-width: 560px;
            width: 90%;
            max-height: 90vh;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
            animation: modalSlideIn 0.3s ease;
            display: flex;
            flex-direction: column;
        }
        
        .qr-modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px 24px;
            border-radius: 20px 20px 0 0;
            margin: 0;
        }
        
        .qr-modal-header h4 {
            color: #ffffff;
            margin: 0;
            font-weight: 600;
            font-size: 1.25rem;
        }
        
        .qr-modal-header .btn-close {
            background: rgba(255, 255, 255, 0.2);
            opacity: 1;
            border-radius: 50%;
            width: 32px;
            height: 32px;
            padding: 0;
        }
        
        .qr-modal-header .btn-close:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        
        .qr-modal-body {
            padding: 24px;
            background: #ffffff;
            flex: 1;
            overflow-y: auto;
        }
        
        .qr-modal-footer {
            padding: 16px 24px;
            background: #f8f9fa;
            border-radius: 0 0 20px 20px;
            border-top: 1px solid #e9ecef;
        }
        
        .qr-scanner-container {
            position: relative;
            border-radius: 12px;
            overflow: hidden;
            background: #f8f9fa;
            min-height: 400px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        
        #qr-video {
            width: 100%;
            height: 400px;
            object-fit: cover;
            border-radius: 12px;
            background: #000;
        }
        
        #qr-loading {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(248, 249, 250, 0.95);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            z-index: 2;
        }
        
        #scanner-status {
            border-radius: 8px;
            border: none;
            font-size: 0.9rem;
        }
        
        #scanner-status i {
            font-size: 1.1rem;
        }
        
        .qr-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 10000;
            min-width: 300px;
            padding: 16px 20px;
            border-radius: 8px;
            color: white;
            font-weight: 500;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
            display: none;
            align-items: center;
            gap: 12px;
        }
        
        .qr-notification.success { background: linear-gradient(135deg, #10b981, #059669); }
        .qr-notification.error { background: linear-gradient(135deg, #ef4444, #dc2626); }
        .qr-notification.warning { background: linear-gradient(135deg, #f59e0b, #d97706); }
        .qr-notification.info { background: linear-gradient(135deg, #3b82f6, #2563eb); }
        
        /* Clean UI improvements */
        .sidebar .nav .nav-item .nav-link {
            font-weight: 500;
            color: #8392a5;
        }
        
        .sidebar .nav .nav-item.active > .nav-link {
            background: #4B49AC;
            color: white;
        }
        
        /* Sidebar notification badges */
        .sidebar .nav .nav-item .nav-link .badge {
            font-size: 10px;
            font-weight: 600;
            padding: 3px 8px;
            border-radius: 10px;
            min-width: 20px;
            text-align: center;
        }
        
        .sidebar .nav .nav-item .nav-link .badge.badge-warning {
            background: #f59e0b;
            color: #fff;
        }
        
        .sidebar .nav .nav-item .nav-link .badge.badge-primary {
            background: #4B49AC;
            color: #fff;
        }
        
        .sidebar .nav .nav-item .nav-link .badge.badge-info {
            background: #17a2b8;
            color: #fff;
        }
        
        .sidebar .nav .nav-item .nav-link .badge.badge-success {
            background: #10b981;
            color: #fff;
        }
        
        .sidebar .nav .nav-item .nav-link .badge.badge-danger {
            background: #ef4444;
            color: #fff;
        }
        
        .qr-scanner-button { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            transition: all 0.3s ease;
        }
        
        .qr-scanner-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(102, 126, 234, 0.4);
        }
        
        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }
        
        canvas {
            max-height: 300px !important;
        }
        
        /* Remove unnecessary elements */
        .dropdown-menu .dropdown-header {
            font-size: 0.875rem;
            font-weight: 600;
        }
        
        /* Cleaner search bar */
        .navbar .navbar-nav .nav-search .input-group {
            border-radius: 25px;
            overflow: hidden;
        }
        
        /* ===== DOCUMENT VIEWER MODAL STYLING ===== */
        
        #documentViewerModal .modal-content {
            border: none;
            border-radius: 12px;
            overflow: hidden;
        }
        
        #documentViewerModal .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-bottom: none;
            padding: 1.25rem 1.5rem;
        }
        
        #documentViewerModal .modal-body {
            padding: 0;
        }
        
        #documentViewerContent img {
            transition: transform 0.3s ease;
        }
        
        #documentViewerContent img.zoomed {
            transform: scale(1.5);
            cursor: zoom-out !important;
        }
        
        #documentViewerContent img.img-thumbnail {
            transform: scale(1.5);
            cursor: zoom-out !important;
        }
        
        @media (max-width: 768px) {
            #documentViewerModal .modal-xl {
                max-width: 95% !important;
                margin: 0.5rem !important;
            }
            
            #documentViewerContent {
                min-height: 300px !important;
                max-height: 60vh !important;
            }
            
            #documentViewerContent iframe {
                height: 60vh !important;
            }
            
            #documentViewerModal .modal-footer {
                padding: 0.75rem !important;
            }
            
            #documentViewerModal .modal-footer .btn {
                font-size: 0.875rem !important;
                padding: 0.5rem 1rem !important;
            }
        }
        
        @media (max-width: 576px) {
            #documentViewerContent {
                min-height: 250px !important;
                max-height: 50vh !important;
            }
            
            #documentViewerContent iframe {
                height: 50vh !important;
            }
        }
        
        /* ===== STICKY SIDEBAR FOR DESKTOP ===== */
        
        /* Make sidebar fixed/sticky on desktop - doesn't scroll with page */
        @media (min-width: 992px) {
            .sidebar {
                position: fixed !important;
                top: 70px !important; /* Height of navbar */
                left: 0 !important;
                height: calc(100vh - 70px) !important;
                overflow-y: auto !important;
                overflow-x: hidden !important;
                z-index: 999 !important;
                transition: width 0.25s ease !important;
            }
            
            /* Custom scrollbar for sidebar */
            .sidebar::-webkit-scrollbar {
                width: 5px;
            }
            
            .sidebar::-webkit-scrollbar-track {
                background: rgba(0, 0, 0, 0.1);
            }
            
            .sidebar::-webkit-scrollbar-thumb {
                background: rgba(75, 73, 172, 0.5);
                border-radius: 3px;
            }
            
            .sidebar::-webkit-scrollbar-thumb:hover {
                background: rgba(75, 73, 172, 0.7);
            }
            
            /* Main panel offset for fixed sidebar */
            .main-panel {
                margin-left: 235px !important;
                width: calc(100% - 235px) !important;
            }
            
            /* Handle sidebar icon-only mode */
            .sidebar-icon-only .sidebar {
                width: 70px !important;
            }
            
            .sidebar-icon-only .main-panel {
                margin-left: 70px !important;
                width: calc(100% - 70px) !important;
            }
        }
        
        /* ===== SKYDASH LAYOUT SPACING OPTIMIZATION ===== */
        
        /* Fix excessive content-wrapper padding from SkyDash theme */
        .content-wrapper {
            padding: 1rem 1rem !important; /* Reduced from 2.375rem */
        }
        
        @media (min-width: 768px) {
            .content-wrapper {
                padding: 1.25rem 1.5rem !important; /* Slightly more on tablet+ */
            }
        }
        
        @media (min-width: 992px) {
            .content-wrapper {
                padding: 1.5rem 2rem !important; /* Reasonable padding on desktop */
            }
        }
        
        /* Optimize grid margins for better space utilization */
        .row {
            margin-left: -0.75rem;
            margin-right: -0.75rem;
        }
        
        .row > * {
            padding-left: 0.75rem;
            padding-right: 0.75rem;
        }
        
        /* Reduce card margins for better density */
        .card {
            margin-bottom: 1rem;
        }
        
        @media (max-width: 576px) {
            .card {
                margin-bottom: 0.75rem;
            }
        }
        
        /* Optimize breadcrumb and page title spacing */
        .grid-margin {
            margin-bottom: 1.5rem !important;
        }
        
        @media (max-width: 767px) {
            .grid-margin {
                margin-bottom: 1rem !important;
            }
        }
        
        /* ===== COMPREHENSIVE RESPONSIVE ADMIN UI ===== */
        
        /* Mobile Navigation Improvements */
        @media (max-width: 991.98px) {
            .navbar-brand-wrapper {
                width: 60px !important;
                min-width: 60px !important;
            }
            
            .brand-logo {
                display: none !important;
            }
            
            .brand-logo-mini {
                display: block !important;
            }
            
            .navbar-menu-wrapper {
                width: calc(100% - 60px) !important;
            }
            
            /* Mobile QR Scanner buttons */
            .nav-item .btn .d-none.d-sm-inline {
                display: none !important;
            }
            
            .nav-item .btn {
                padding: 0.375rem 0.5rem !important;
                font-size: 0.875rem !important;
            }
        }
        
        /* Tablet Navigation */
        @media (min-width: 768px) and (max-width: 991.98px) {
            .navbar-brand-wrapper {
                width: 180px !important;
            }
            
            .brand-logo {
                display: block !important;
            }
            
            .brand-logo-mini {
                display: none !important;
            }
        }
        
        /* Sidebar Responsive */
        @media (max-width: 991.98px) {
            .sidebar {
                position: fixed !important;
                top: 0 !important;
                left: -260px !important;
                width: 260px !important;
                height: 100vh !important;
                z-index: 1050 !important;
                transition: all 0.3s ease !important;
                background: #191C24 !important;
                border-right: 1px solid #2a2d38 !important;
                overflow-y: auto !important;
            }
            
            .sidebar.active {
                left: 0 !important;
                box-shadow: 2px 0 10px rgba(0,0,0,0.3) !important;
            }
            
            /* Ensure sidebar content is visible on mobile */
            .sidebar .nav {
                padding-top: 1rem !important;
                padding-bottom: 2rem !important;
            }
            
            .sidebar .nav .nav-item .nav-link {
                color: #8392a5 !important;
                padding: 1rem 1.5rem !important;
            }
            
            .sidebar .nav .nav-item .nav-link .menu-title {
                color: #fff !important;
                font-size: 14px !important;
            }
            
            .sidebar .nav .nav-item .nav-link .menu-icon {
                color: #8392a5 !important;
                font-size: 18px !important;
            }
            
            .sidebar .nav .nav-item.active > .nav-link,
            .sidebar .nav .nav-item .nav-link:hover {
                background: #4B49AC !important;
            }
            
            .sidebar .nav .nav-item.active > .nav-link .menu-title,
            .sidebar .nav .nav-item.active > .nav-link .menu-icon,
            .sidebar .nav .nav-item .nav-link:hover .menu-title,
            .sidebar .nav .nav-item .nav-link:hover .menu-icon {
                color: #fff !important;
            }
            
            .main-panel {
                margin-left: 0 !important;
                width: 100% !important;
            }
            
            .content-wrapper {
                padding: 1rem !important;
            }
        }
        
        /* Mobile Sidebar Toggle Overlay */
        @media (max-width: 991.98px) {
            .sidebar-overlay {
                position: fixed;
                top: 0;
                left: 0;
                width: 100vw;
                height: 100vh;
                background: rgba(0, 0, 0, 0.5);
                z-index: 1040;
                display: none;
            }
            
            .sidebar-overlay.active {
                display: block;
            }
        }
        
        /* Content Responsive */
        @media (max-width: 768px) {
            .content-wrapper {
                padding: 0.75rem !important;
            }
            
            .card {
                margin-bottom: 1rem !important;
            }
            
            .card-body {
                padding: 1rem !important;
            }
            
            .page-body-wrapper {
                padding-top: 60px !important;
            }
            
            /* Mobile page title */
            .font-weight-bold {
                font-size: 1.25rem !important;
            }
            
            .breadcrumb {
                font-size: 0.8rem !important;
                padding: 0.5rem 0 !important;
            }
        }
        
        /* DataTable Responsive Overrides */
        @media (max-width: 768px) {
            .table-responsive {
                overflow-x: auto !important;
                -webkit-overflow-scrolling: touch !important;
            }
            
            #ordersTable {
                table-layout: auto !important;
                min-width: 800px !important;
            }
            
            .action-buttons {
                min-width: 200px !important;
                flex-wrap: wrap !important;
            }
            
            .action-buttons .btn {
                min-width: 60px !important;
                max-width: 60px !important;
                font-size: 8px !important;
                padding: 2px 4px !important;
                margin-bottom: 2px !important;
            }
        }
        
        /* Grid System Responsive */
        @media (max-width: 576px) {
            .col-xl-8, .col-xl-4 {
                flex: 0 0 100% !important;
                max-width: 100% !important;
            }
            
            .justify-content-end {
                justify-content: center !important;
            }
            
            .d-flex.gap-2 {
                flex-direction: column !important;
                gap: 0.5rem !important;
            }
            
            .btn-group {
                flex-direction: column !important;
            }
        }
        
        /* Form Responsive */
        @media (max-width: 768px) {
            .form-group {
                margin-bottom: 1rem !important;
            }
            
            .form-control {
                font-size: 16px !important; /* Prevent zoom on iOS */
            }
            
            .input-group {
                flex-wrap: wrap !important;
            }
        }
        
        /* Modal Responsive */
        @media (max-width: 576px) {
            .modal-dialog {
                max-width: 95% !important;
                margin: 1rem !important;
            }
            
            .modal-xl {
                max-width: 95% !important;
            }
            
            .qr-modal-content {
                width: 95% !important;
                margin: 1rem !important;
                padding: 1rem !important;
            }
        }
        
        /* Footer Responsive */
        @media (max-width: 576px) {
            .footer {
                text-align: center !important;
            }
            
            .footer .d-sm-flex {
                flex-direction: column !important;
                text-align: center !important;
            }
            
            .footer .float-none.float-sm-right {
                float: none !important;
                margin-top: 0.5rem !important;
            }
        }
        
        /* Dropdown Responsive */
        @media (max-width: 576px) {
            .dropdown-menu {
                left: auto !important;
                right: 0 !important;
                min-width: 200px !important;
            }
        }
        
        /* Button Groups Responsive */
        @media (max-width: 576px) {
            .btn-group {
                display: flex !important;
                flex-direction: column !important;
                width: 100% !important;
            }
            
            .btn-group .btn {
                margin-bottom: 0.25rem !important;
                border-radius: 0.375rem !important;
            }
        }
        
        /* Charts Responsive */
        @media (max-width: 768px) {
            .chart-container {
                height: 250px !important;
            }
            
            canvas {
                max-height: 250px !important;
            }
        }
        
        /* QR Scanner Mobile Optimizations */
        @media (max-width: 576px) {
            #qr-video {
                height: 250px !important;
            }
            
            .qr-scanner-container {
                min-height: 250px !important;
            }
            
            .qr-notification {
                min-width: 90vw !important;
                left: 5vw !important;
                right: 5vw !important;
                font-size: 0.875rem !important;
            }
        }
        
        /* Touch-friendly improvements */
        @media (max-width: 768px) {
            .btn {
                min-height: 44px !important; /* Touch-friendly button height */
                padding: 0.5rem 1rem !important;
            }
            
            .nav-link {
                padding: 1rem !important;
                min-height: 44px !important;
            }
            
            .form-control {
                min-height: 44px !important;
                padding: 0.75rem !important;
            }
        }
        
        /* Landscape Phone Adjustments */
        @media (max-width: 896px) and (orientation: landscape) {
            .content-wrapper {
                padding: 0.5rem !important;
            }
            
            .navbar {
                min-height: 50px !important;
            }
            
            .page-body-wrapper {
                padding-top: 50px !important;
            }
        }
        
        /* ===== VEHICLE PASS MODAL - MINIMAL Z-INDEX ===== */
        
        /* Modal dialog sizing */
        #qrApplicationModal .modal-dialog,
        #qrApplicationModalDynamic .modal-dialog {
            max-width: 900px;
            margin: 1rem auto;
        }
        
        /* Footer buttons styling */
        #qrApplicationModal .modal-footer,
        #qrApplicationModalDynamic .modal-footer {
            background: #f8f9fa;
            border-top: 1px solid #dee2e6;
            padding: 0.75rem 1rem;
        }
        
        /* Modal content optimization - FORCE LIGHT THEME */
        #qrApplicationModal .modal-content,
        #qrApplicationModalDynamic .modal-content {
            border: none;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            overflow: hidden;
            background: #ffffff !important;
        }
        
        /* Modal header styling */
        #qrApplicationModal .modal-header,
        #qrApplicationModalDynamic .modal-header {
            padding: 1rem 1.25rem;
            border-bottom: none;
        }
        
        /* Modal body optimization - FORCE LIGHT BACKGROUND */
        #qrApplicationModal .modal-body,
        #qrApplicationModalDynamic .modal-body {
            padding: 1rem;
            max-height: calc(100vh - 180px);
            overflow-y: auto;
            background: #f8f9fa !important;
            color: #212529 !important;
        }
        
        /* Profile card optimization - FORCE LIGHT THEME */
        #qrApplicationModal .card,
        #qrApplicationModalDynamic .card {
            margin-bottom: 0.75rem !important;
            border-radius: 8px;
            background: #ffffff !important;
            color: #212529 !important;
        }
        
        #qrApplicationModal .card-header,
        #qrApplicationModalDynamic .card-header {
            padding: 0.5rem 0.75rem;
            font-size: 0.85rem;
        }
        
        #qrApplicationModal .card-body,
        #qrApplicationModalDynamic .card-body {
            padding: 0.75rem !important;
            background: #ffffff !important;
            color: #212529 !important;
        }
        
        /* Compact text for info sections - FORCE DARK TEXT */
        #qrApplicationModal .card-body small,
        #qrApplicationModalDynamic .card-body small {
            font-size: 0.75rem;
            color: #6c757d !important;
        }
        
        #qrApplicationModal .card-body strong,
        #qrApplicationModalDynamic .card-body strong {
            font-size: 0.85rem;
            color: #212529 !important;
        }
        
        /* Row and column text colors */
        #qrApplicationModal .row,
        #qrApplicationModalDynamic .row {
            color: #212529 !important;
        }
        
        /* Document thumbnails optimization */
        #qrApplicationModal .col-6.col-md-3,
        #qrApplicationModalDynamic .col-6.col-md-3 {
            margin-bottom: 0.5rem !important;
        }
        
        /* Profile image optimization */
        #qrApplicationModal .rounded-circle,
        #qrApplicationModalDynamic .rounded-circle {
            width: 70px !important;
            height: 70px !important;
        }
        
        /* Alert sections optimization */
        #qrApplicationModal .alert,
        #qrApplicationModalDynamic .alert {
            padding: 0.75rem;
            margin-bottom: 0.75rem !important;
            font-size: 0.85rem;
        }
        
        /* Force text colors in modal for skydash dark theme override */
        #qrApplicationModal h1, #qrApplicationModal h2, #qrApplicationModal h3,
        #qrApplicationModal h4, #qrApplicationModal h5, #qrApplicationModal h6,
        #qrApplicationModalDynamic h1, #qrApplicationModalDynamic h2, #qrApplicationModalDynamic h3,
        #qrApplicationModalDynamic h4, #qrApplicationModalDynamic h5, #qrApplicationModalDynamic h6 {
            color: #212529 !important;
        }
        
        #qrApplicationModal .modal-title,
        #qrApplicationModalDynamic .modal-title {
            color: #ffffff !important; /* Keep header title white */
        }
        
        #qrApplicationModal p,
        #qrApplicationModalDynamic p {
            color: #212529 !important;
        }
        
        #qrApplicationModal .text-muted,
        #qrApplicationModalDynamic .text-muted {
            color: #6c757d !important;
        }
        
        /* Mobile responsive modal */
        @media (max-width: 768px) {
            #qrApplicationModal .modal-dialog,
            #qrApplicationModalDynamic .modal-dialog {
                max-width: 98% !important;
                margin: 0.5rem auto !important;
            }
            
            #qrApplicationModal .modal-body,
            #qrApplicationModalDynamic .modal-body {
                max-height: calc(100vh - 150px);
                padding: 0.75rem;
            }
            
            /* Stack columns on mobile */
            #qrApplicationModal .col-lg-5,
            #qrApplicationModal .col-lg-7,
            #qrApplicationModalDynamic .col-lg-5,
            #qrApplicationModalDynamic .col-lg-7 {
                flex: 0 0 100%;
                max-width: 100%;
            }
            
            #qrApplicationModal .modal-footer,
            #qrApplicationModalDynamic .modal-footer {
                flex-wrap: wrap;
                gap: 0.5rem;
            }
            
            #qrApplicationModal .modal-footer .btn,
            #qrApplicationModalDynamic .modal-footer .btn {
                flex: 1 1 auto;
                min-width: 120px;
            }
        }

    </style>
    
    <?= $this->renderSection('page_styles') ?>
</head>

<body>
    <div class="container-scroller">
        <!-- Navigation Bar - Cleaned -->
        <nav class="navbar col-lg-12 col-12 p-0 fixed-top d-flex flex-row">
            <div class="text-center navbar-brand-wrapper d-flex align-items-center justify-content-start">
                <a class="navbar-brand brand-logo me-5" href="<?= base_url('admin/dashboard') ?>">
                    <div class="d-flex align-items-center">
                        <img src="<?= base_url("images/branding/paxs-logo.png") ?>" 
                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';" 
                             class="me-2" alt="ProdAXsys" style="height: 40px; width: auto; max-width: 120px; object-fit: contain;" />
                        <div class="d-none align-items-center justify-content-center bg-primary text-white rounded" style="height: 40px; width: 40px; font-weight: bold; font-size: 14px;">
                            PAS
                        </div>
                        <span class="ms-2 fw-bold text-primary d-none d-lg-inline" style="font-size: 18px;">ProdAXsys</span>
                    </div>
                </a>
                <a class="navbar-brand brand-logo-mini" href="<?= base_url('admin/dashboard') ?>">
                    <div class="d-flex align-items-center">
                        <img src="<?= base_url("images/branding/paxs-logo.png") ?>" 
                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';" 
                             alt="ProdAXsys" style="height: 30px; width: auto; object-fit: contain;" />
                        <div class="d-none align-items-center justify-content-center bg-primary text-white rounded" style="height: 30px; width: 30px; font-weight: bold; font-size: 12px;">
                            P
                        </div>
                    </div>
                </a>
            </div>
            
            <div class="navbar-menu-wrapper d-flex align-items-center justify-content-end">
                <button class="navbar-toggler navbar-toggler align-self-center" type="button" data-bs-toggle="minimize">
                    <span class="icon-menu"></span>
                </button>
                
                <!-- Right Navigation - Essential only -->
                <ul class="navbar-nav navbar-nav-right">
                    <!-- QR Scanner Button -->
                    <li class="nav-item me-3">
                        <button type="button" onclick="openQRScanner()" class="btn btn-primary qr-scanner-button btn-sm me-2">
                            <i class="mdi mdi-qrcode me-1"></i>
                            <span class="d-none d-sm-inline">QR Scanner</span>
                        </button>
                        <button type="button" onclick="openManualEntry()" class="btn btn-success btn-sm">
                            <i class="mdi mdi-keyboard me-1"></i>
                            <span class="d-none d-sm-inline">Manual Entry</span>
                        </button>
                    </li>
                    
                    <!-- Profile Dropdown -->
                    <li class="nav-item nav-profile dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown" id="profileDropdown">
                            <img src="<?= base_url("images/branding/paxs-logo.png") ?>" alt="profile" style="width: 30px; height: 30px; border-radius: 50%; object-fit: cover;" />
                        </a>
                        <div class="dropdown-menu dropdown-menu-right navbar-dropdown" aria-labelledby="profileDropdown">
                            <div class="dropdown-header">
                                <h6 class="mb-0"><?= esc(session('admin_name') ?? 'Administrator') ?></h6>
                                <small class="text-muted"><?= esc(session('admin_email') ?? 'admin@prodaxsys.com') ?></small>
                            </div>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="<?= base_url('admin/logout') ?>" onclick="return confirm('Are you sure you want to logout?')">
                                <i class="ti-power-off text-primary me-2"></i> Logout
                            </a>
                        </div>
                    </li>
                </ul>
                
                <button class="navbar-toggler navbar-toggler-right d-lg-none align-self-center" type="button" data-bs-toggle="offcanvas">
                    <span class="icon-menu"></span>
                </button>
            </div>
        </nav>
        
        <!-- Page Body Wrapper -->
        <div class="container-fluid page-body-wrapper">
            <!-- Sidebar - Streamlined -->
            <nav class="sidebar sidebar-offcanvas" id="sidebar">
                <ul class="nav">
                    <!-- Dashboard -->
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('admin/dashboard') ?>">
                            <i class="mdi mdi-view-dashboard menu-icon"></i>
                            <span class="menu-title">Dashboard</span>
                        </a>
                    </li>
                    
                    <!-- Orders Management -->
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('admin/orders') ?>">
                            <i class="mdi mdi-shopping menu-icon"></i>
                            <span class="menu-title">Orders</span>
                            <span class="badge badge-pill badge-warning ms-auto" id="sidebar-pending-orders" style="display: none;"></span>
                        </a>
                    </li>
                    
                    <!-- Messages -->
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('admin/messages') ?>">
                            <i class="mdi mdi-message-text menu-icon"></i>
                            <span class="menu-title">Messages</span>
                            <span class="badge badge-pill badge-primary ms-auto" id="sidebar-unread-messages" style="display: none;"></span>
                        </a>
                    </li>
                    
                    <!-- Inventory Management -->
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('admin/inventory') ?>">
                            <i class="mdi mdi-package-variant-closed menu-icon"></i>
                            <span class="menu-title">Inventory</span>
                        </a>
                    </li>
                    
                    <!-- Vehicle Pass Management -->
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('admin/vehicle-passes') ?>">
                            <i class="mdi mdi-car menu-icon"></i>
                            <span class="menu-title">Vehicle Pass</span>
                            <span class="badge badge-pill badge-info ms-auto" id="sidebar-pending-vehicle-passes" style="display: none;"></span>
                        </a>
                    </li>
                    
                    <!-- Members Management (Students, Employees, Visitors) -->
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('admin/students') ?>">
                            <i class="mdi mdi-account-group menu-icon"></i>
                            <span class="menu-title">Members</span>
                        </a>
                    </li>
                    
                    <!-- Sticker Numbers Management -->
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('admin/sticker-numbers') ?>">
                            <i class="mdi mdi-sticker menu-icon"></i>
                            <span class="menu-title">Sticker Numbers</span>
                        </a>
                    </li>
                    
                    <!-- User Management (GSU and Cashier) -->
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('admin/users') ?>">
                            <i class="mdi mdi-account-multiple menu-icon"></i>
                            <span class="menu-title">Users</span>
                        </a>
                    </li>
                    
                    <!-- Product Reports -->
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('admin/reports') ?>">
                            <i class="mdi mdi-chart-bar menu-icon"></i>
                            <span class="menu-title">Product Reports</span>
                        </a>
                    </li>
                    
                    <!-- Vehicle Pass Reports -->
                    <li class="nav-item">
                        <a class="nav-link" href="<?= base_url('admin/vehicle-pass-reports') ?>">
                            <i class="mdi mdi-file-chart menu-icon"></i>
                            <span class="menu-title">Vehicle Pass Reports</span>
                        </a>
                    </li>
                </ul>
            </nav>
            
            <!-- Main Panel -->
            <div class="main-panel">
                <div class="content-wrapper">
                    <!-- Breadcrumb - Simplified -->
                    <div class="row">
                        <div class="col-md-12 grid-margin">
                            <div class="row">
                                <div class="col-12 col-xl-8 mb-4 mb-xl-0">
                                    <h3 class="font-weight-bold"><?= $this->renderSection('page_title') ?></h3>
                                    <nav aria-label="breadcrumb">
                                        <ol class="breadcrumb">
                                            <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Dashboard</a></li>
                                            <?= $this->renderSection('breadcrumb') ?>
                                        </ol>
                                    </nav>
                                </div>
                                <div class="col-12 col-xl-4">
                                    <div class="justify-content-end d-flex">
                                        <small class="text-muted">
                                            <i class="mdi mdi-calendar me-1"></i>
                                            <?= date('d M Y') ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Main Content -->
                    <?= $this->renderSection('content') ?>
                </div>
                
                <!-- Footer - Simplified -->
                <footer class="footer">
                    <div class="d-sm-flex justify-content-center justify-content-sm-between">
                        <span class="text-muted text-center text-sm-left d-block d-sm-inline-block">
                            © <?= date('Y') ?> ProdAXsys Admin Panel
                        </span>
                        <span class="float-none float-sm-right d-block mt-1 mt-sm-0 text-center">
                            <small class="text-muted">Vehicle Pass Management System</small>
                        </span>
                    </div>
                </footer>
            </div>
        </div>
    </div>
    
    <!-- QR Scanner Modal - Camera Only -->
    <div id="qrScannerModal" class="qr-modal-overlay">
        <div class="qr-modal-content">
            <!-- Modal Header -->
            <div class="qr-modal-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">
                    <i class="mdi mdi-qrcode me-2"></i>
                    QR Scanner
                </h4>
                <button type="button" class="btn-close btn-close-white" onclick="closeQRScanner()" aria-label="Close"></button>
            </div>
            
            <!-- Modal Body -->
            <div class="qr-modal-body">
                <!-- Camera Scanner with Auto-Start -->
                <div class="qr-scanner-container mb-3">
                    <video id="qr-video" autoplay playsinline muted></video>
                    <div id="qr-loading">
                        <div class="spinner-border text-primary" role="status"></div>
                        <p class="mt-2 text-muted">Starting camera automatically...</p>
                    </div>
                </div>
                
                <!-- Status Display -->
                <div class="alert alert-info mb-3" id="scanner-status">
                    <i class="mdi mdi-information me-2"></i>
                    <span>Camera is starting automatically. Point the camera at a QR code to scan.</span>
                </div>
            </div>
            
            <!-- Modal Footer -->
            <div class="qr-modal-footer text-center">
                <small class="text-muted">💡 Camera not working? Use the <strong>Manual Entry</strong> button in the toolbar instead.</small>
            </div>
        </div>
    </div>
    
    <!-- Manual Entry Modal - Separate Modal -->
    <div id="manualEntryModal" class="qr-modal-overlay">
        <div class="qr-modal-content">
            <!-- Modal Header -->
            <div class="qr-modal-header d-flex justify-content-between align-items-center">
                <h4 class="mb-0">
                    <i class="mdi mdi-keyboard me-2"></i>
                    Manual Entry
                </h4>
                <button type="button" class="btn-close btn-close-white" onclick="closeManualEntry()" aria-label="Close"></button>
            </div>
            
            <!-- Modal Body -->
            <div class="qr-modal-body">
                <div class="mb-3">
                    <p class="text-muted">If camera is not working, enter order/application number manually:</p>
                </div>
                
                <!-- Manual Entry Form -->
                <div class="row mb-3">
                    <div class="col-md-6 mb-3">
                        <label for="manual-order-number" class="form-label fw-semibold">Order Number</label>
                        <input type="text" id="manual-order-number" class="form-control" placeholder="Enter order number..." onkeypress="handleManualInputKeypress(event, 'order')">
                        <small class="form-text text-muted">e.g., ORD-001, ORDER123</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="manual-application-number" class="form-label fw-semibold">Application Number</label>
                        <input type="text" id="manual-application-number" class="form-control" placeholder="Enter application number..." onkeypress="handleManualInputKeypress(event, 'application')">
                        <small class="form-text text-muted">e.g., APP-001, VP123</small>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="d-flex gap-2 justify-content-center mb-3">
                    <button type="button" class="btn btn-success" onclick="processManualInput('order')">
                        <i class="mdi mdi-magnify me-1"></i> Lookup Order
                    </button>
                    <button type="button" class="btn btn-info" onclick="processManualInput('application')">
                        <i class="mdi mdi-magnify me-1"></i> Lookup Application
                    </button>
                </div>
                
                <!-- Help Section -->
                <div class="p-3 bg-light rounded">
                    <h6 class="text-muted mb-2">💡 Tips:</h6>
                    <ul class="text-muted small mb-0">
                        <li>Order numbers usually start with "ORD" or "ORDER"</li>
                        <li>Application numbers usually start with "APP" or "VP"</li>
                        <li>Press Enter after typing to search quickly</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Toast Notification -->
    <div id="qrToast" class="qr-notification">
        <div class="d-flex align-items-center">
            <i id="toast-icon" class="me-2"></i>
            <span id="toast-message">Notification message</span>
        </div>
    </div>

    <!-- Document Viewer Modal -->
    <div class="modal fade" id="documentViewerModal" tabindex="-1" aria-labelledby="documentViewerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="documentViewerModalLabel">
                        <i class="mdi mdi-file-document"></i> <span id="documentTitle">Document Viewer</span>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0" style="background: #f8f9fa;">
                    <div id="documentViewerContent" class="text-center" style="min-height: 500px; max-height: 80vh; overflow: auto;">
                        <div class="d-flex align-items-center justify-content-center" style="height: 500px;">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="mdi mdi-close"></i> Close
                    </button>
                    <button type="button" class="btn btn-primary" id="downloadDocumentBtn">
                        <i class="mdi mdi-download"></i> Download
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Core JavaScript -->
    <script src="<?= base_url('assets/admin/skydash/vendors/js/vendor.bundle.base.js') ?>"></script>
    <script src="<?= base_url('assets/admin/skydash/js/off-canvas.js') ?>"></script>
    <script src="<?= base_url('assets/admin/skydash/js/hoverable-collapse.js') ?>"></script>
    <script src="<?= base_url('assets/admin/skydash/js/template.js') ?>"></script>
    <script src="<?= base_url('assets/admin/skydash/js/settings.js') ?>"></script>
    <script src="<?= base_url('assets/admin/skydash/js/todolist.js') ?>"></script>
    
    <!-- QR Scanner JavaScript -->
    <script>
        // QR Scanner functionality - Clean and Complete
        let qrScanner = null;
        let currentCameraIndex = 0;
        let availableCameras = [];
        
        // Show toast notification
        function showToast(message, type = 'info') {
            const toast = document.getElementById('qrToast');
            const icon = document.getElementById('toast-icon');
            const messageEl = document.getElementById('toast-message');
            
            // Set icon based on type
            const icons = {
                success: 'mdi-check-circle',
                error: 'mdi-alert-circle',
                warning: 'mdi-alert',
                info: 'mdi-information'
            };
            
            icon.className = `mdi ${icons[type] || icons.info} me-2`;
            messageEl.textContent = message;
            
            // Remove existing classes and add new type
            toast.className = `qr-notification ${type}`;
            toast.style.display = 'flex';
            
            // Auto hide after 3 seconds
            setTimeout(() => {
                toast.style.display = 'none';
            }, 3000);
        }
        
        // Function to show cancelled order modal
        window.showCancelledOrderModal = function(modalHtml) {
            console.log('🚫 [CANCELLED-MODAL] Displaying cancelled order modal');
            
            try {
                // Remove any existing cancelled order modals
                const existingModals = document.querySelectorAll('#qrOrderCancelledModal, [id*="Cancelled"]');
                existingModals.forEach(modal => {
                    const modalInstance = bootstrap.Modal.getInstance(modal);
                    if (modalInstance) {
                        modalInstance.dispose();
                    }
                    modal.remove();
                });
                
                // Create temporary container to parse HTML
                const tempDiv = document.createElement('div');
                tempDiv.innerHTML = modalHtml.trim();
                
                // Find the modal element
                const modalElement = tempDiv.querySelector('.modal') || tempDiv.querySelector('[id*="modal"]') || tempDiv.firstElementChild;
                
                if (!modalElement) {
                    console.error('❌ [CANCELLED-MODAL] No modal element found in HTML');
                    showToast('Invalid modal format received', 'error');
                    return;
                }
                
                console.log('✅ [CANCELLED-MODAL] Found cancelled modal element:', modalElement.id || modalElement.className);
                
                // Append the modal to document body
                document.body.appendChild(modalElement);
                
                // Initialize and show Bootstrap modal
                setTimeout(() => {
                    try {
                        const modal = new bootstrap.Modal(modalElement, {
                            backdrop: true,
                            keyboard: true
                        });
                        
                        console.log('🎆 [CANCELLED-MODAL] Showing cancelled order modal');
                        modal.show();
                        
                        // Clean up when modal is hidden
                        modalElement.addEventListener('hidden.bs.modal', function() {
                            console.log('🧹 [CANCELLED-MODAL] Cleaning up cancelled modal');
                            const modalInstance = bootstrap.Modal.getInstance(modalElement);
                            if (modalInstance) {
                                modalInstance.dispose();
                            }
                            modalElement.remove();
                        });
                        
                        console.log('✅ [CANCELLED-MODAL] Cancelled order modal displayed successfully');
                        
                    } catch (error) {
                        console.error('❌ [CANCELLED-MODAL] Bootstrap modal error:', error);
                        showToast('Error displaying modal', 'error');
                    }
                }, 100);
                
            } catch (error) {
                console.error('❌ [CANCELLED-MODAL] Critical error showing modal:', error);
                showToast('Error displaying cancelled order modal', 'error');
            }
        };
        
        // Open QR Scanner - Auto-start camera
        function openQRScanner() {
            console.log('🔵 Opening QR Scanner with auto-start...');
            document.getElementById('qrScannerModal').style.display = 'flex';
            setTimeout(() => {
                initializeQRScanner();
            }, 100);
        }
        
        // Close QR Scanner
        function closeQRScanner() {
            console.log('🔴 Closing QR Scanner...');
            if (qrScanner) {
                qrScanner.stop();
                qrScanner = null;
            }
            document.getElementById('qrScannerModal').style.display = 'none';
        }
        
        // Open Manual Entry Modal
        function openManualEntry() {
            console.log('🔵 Opening Manual Entry Modal...');
            document.getElementById('manualEntryModal').style.display = 'flex';
            // Clear previous inputs
            document.getElementById('manual-order-number').value = '';
            document.getElementById('manual-application-number').value = '';
            // Focus on first input
            setTimeout(() => {
                document.getElementById('manual-order-number').focus();
            }, 100);
        }
        
        // Close Manual Entry Modal
        function closeManualEntry() {
            console.log('🔴 Closing Manual Entry Modal...');
            document.getElementById('manualEntryModal').style.display = 'none';
        }
        
        // Manual input handlers
        function handleManualInputKeypress(event, type) {
            if (event.key === 'Enter') {
                processManualInput(type);
            }
        }
        
        function processManualInput(type) {
            const inputId = type === 'order' ? 'manual-order-number' : 'manual-application-number';
            const inputElement = document.getElementById(inputId);
            
            if (!inputElement) {
                console.warn(`Input element '${inputId}' not found`);
                showToast('Input field not found. Please try again.', 'error');
                return;
            }
            
            const value = inputElement.value.trim();
            
            if (!value) {
                console.log(`No value entered for ${type} lookup`);
                showToast('Please enter a value', 'warning');
                inputElement.focus();
                return;
            }
            
            console.log(`✅ Processing ${type} lookup with value:`, value);
            
            if (type === 'order') {
                // Close manual entry modal first
                closeManualEntry();
                
                // Use the updated lookupOrderModal function that shows completion modal
                console.log('📦 Calling lookupOrderModal for completion modal with value:', value);
                if (typeof window.lookupOrderModal === 'function') {
                    // Call with completion modal parameters
                    window.lookupOrderModal(value, 'order_number');
                } else {
                    console.error('❌ lookupOrderModal function not found');
                    showToast('Order lookup function not available', 'error');
                }
            } else {
                // Close manual entry modal first
                closeManualEntry();
                
                // For applications, call lookupApplicationModal function directly
                console.log('📱 Calling lookupApplicationModal with value:', value);
                
                if (typeof window.lookupApplicationModal === 'function') {
                    console.log('✅ lookupApplicationModal function found, proceeding with lookup');
                    window.lookupApplicationModal(value);
                } else {
                    console.error('❌ lookupApplicationModal function not found');
                    console.log('Available window functions:', Object.keys(window).filter(key => key.includes('lookup')));
                    showToast('Application lookup function not available', 'error');
                }
            }
        }
        
        /**
         * Lookup application and display in modal - Enhanced version for manual entry
         * @param {string} applicationNumber - Application number (e.g., VP20250003)
         */
        window.lookupApplicationModal = function(applicationNumber) {
            console.log('🔍 Looking up application:', applicationNumber);
            
            // Check if we're actually logged in as admin first
            const currentURL = window.location.pathname;
            if (!currentURL.includes('/admin/')) {
                showToast('Error: You must be on an admin page to use this feature', 'error');
                return;
            }
            
            showToast('Looking up application...', 'info');
            
            fetch(`${window.baseURL}admin/vehicle-passes/lookup-application`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    application_number: applicationNumber
                })
            })
            .then(response => {
                console.log('📡 Response received:', response.status, response.statusText);
                // Check if response is JSON before parsing
                const contentType = response.headers.get('content-type');
                if (!response.ok) {
                    // Handle HTTP errors
                    if (response.status === 401) {
                        showToast('Session expired. Please login again.', 'error');
                        setTimeout(() => {
                            window.location.href = `${window.baseURL}admin/login`;
                        }, 2000);
                        throw new Error('Unauthorized - Session expired');
                    }
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                if (contentType && contentType.includes('application/json')) {
                    return response.json();
                } else {
                    // Response is not JSON (probably HTML error page)
                    return response.text().then(text => {
                        console.error('Non-JSON response received:', text.substring(0, 200));
                        throw new Error('Server returned non-JSON response. Please check if you are logged in as admin.');
                    });
                }
            })
            .then(data => {
                console.log('📦 Data received:', data.success ? 'Success' : 'Failed');
                if (data.success) {
                    console.log('🧹 Starting cleanup of existing modals...');
                    // CLEANUP: Remove any existing modals and backdrops first
                    const existingModal = document.getElementById('qrApplicationModal');
                    if (existingModal) {
                        console.log('🗑️ Removing existing modal');
                        const existingBootstrapModal = bootstrap.Modal.getInstance(existingModal);
                        if (existingBootstrapModal) {
                            existingBootstrapModal.dispose();
                        }
                        existingModal.remove();
                    }
                    
                    // Also check for old dynamic container
                    const existingContainer = document.getElementById('qrApplicationModalDynamic');
                    if (existingContainer) {
                        console.log('🗑️ Removing old dynamic container');
                        existingContainer.remove();
                    }
                    
                    // Clean up any orphaned backdrops
                    const orphanedBackdrops = document.querySelectorAll('.modal-backdrop');
                    if (orphanedBackdrops.length > 0) {
                        console.log('🗑️ Removing', orphanedBackdrops.length, 'orphaned backdrops');
                        orphanedBackdrops.forEach(backdrop => backdrop.remove());
                    }
                    document.body.classList.remove('modal-open');
                    document.body.style.removeProperty('overflow');
                    document.body.style.removeProperty('padding-right');
                    
                    // Create application details modal HTML
                    const application = data.application;
                    console.log('🏗️ Creating modal for application:', application.application_number);
                    const modalHtml = createApplicationModal(application);
                    
                    // Create and show the application modal
                    // Parse the modal HTML to get just the modal element
                    const tempDiv = document.createElement('div');
                    tempDiv.innerHTML = modalHtml;
                    const applicationModal = tempDiv.querySelector('.modal');
                    
                    if (!applicationModal) {
                        console.error('❌ No modal element found in generated HTML');
                        showToast('Error creating modal', 'error');
                        return;
                    }
                    
                    // Give the modal a unique ID for tracking
                    applicationModal.id = 'qrApplicationModal';
                    console.log('📎 Appending modal to body...');
                    
                    // Append modal directly to body (not wrapped in a container)
                    document.body.appendChild(applicationModal);
                    
                    // Show the application modal with proper backdrop settings
                    console.log('🎭 Initializing Bootstrap modal...');
                    const modal = new bootstrap.Modal(applicationModal, {
                        backdrop: true,
                        keyboard: true,
                        focus: true
                    });
                    modal.show();
                    console.log('✅ Modal shown successfully!');
                    
                    // Clean up when modal is closed - COMPREHENSIVE CLEANUP
                    applicationModal.addEventListener('hidden.bs.modal', function() {
                        console.log('🧹 Cleaning up application modal...');
                        // Dispose bootstrap modal instance
                        const modalInstance = bootstrap.Modal.getInstance(applicationModal);
                        if (modalInstance) {
                            modalInstance.dispose();
                        }
                        // Remove the modal element from DOM
                        if (applicationModal && applicationModal.parentNode) {
                            applicationModal.remove();
                        }
                        // Clean up any orphaned backdrops - with delay to ensure Bootstrap cleanup runs first
                        setTimeout(() => {
                            document.querySelectorAll('.modal-backdrop').forEach(backdrop => {
                                console.log('🧹 Removing orphaned backdrop');
                                backdrop.remove();
                            });
                            // Reset body styles
                            document.body.classList.remove('modal-open');
                            document.body.style.removeProperty('overflow');
                            document.body.style.removeProperty('padding-right');
                            document.body.style.overflow = '';
                            document.body.style.paddingRight = '';
                            console.log('✅ Application modal cleanup complete');
                        }, 100);
                    });
                    
                    showToast(data.message || `Application ${applicationNumber} found!`, 'success');
                } else {
                    // Show error message
                    const message = data.error || data.message || `Application ${applicationNumber} not found`;
                    console.log('❌ Lookup failed:', message);
                    showToast(message, 'error');
                }
            })
            .catch(error => {
                console.error('❌ Application lookup error:', error);
                const message = 'Error looking up application: ' + error.message;
                showToast(message, 'error');
            });
        }
        
        /**
         * Create application modal HTML - COMPREHENSIVE VERSION WITH ALL VEHICLE PASS DATA
         * @param {Object} application - Application data
         * @returns {string} Modal HTML
         */
        function createApplicationModal(application) {
            // Generate fallback avatar URL using UI Avatars API (matches vehicle_passes/index.php implementation)
            const fallbackAvatarUrl = `https://ui-avatars.com/api/?name=${encodeURIComponent(application.student_name || 'NA')}&background=4285f4&color=ffffff&size=150`;
            
            // Determine student photo URL with proper fallback chain (matches working implementation)
            let studentPhotoUrl = fallbackAvatarUrl;
            
            if (application.profile_photo) {
                studentPhotoUrl = window.baseURL + 'profile-photo/' + application.profile_photo;
            } else if (application.photo) {
                studentPhotoUrl = window.baseURL + 'profile-photo/' + application.photo;
            } else if (application.google_photo) {
                studentPhotoUrl = application.google_photo;
            }
            
            // Format dates helper
            const formatDate = (date) => {
                if (!date) return 'N/A';
                try {
                    return new Date(date).toLocaleString('en-US', { 
                        year: 'numeric', month: 'long', day: 'numeric', 
                        hour: 'numeric', minute: '2-digit', hour12: true 
                    });
                } catch (e) {
                    return date;
                }
            };
            
            // Status badge mapping
            const statusBadges = {
                'pending': '<span class="badge bg-warning">Pending</span>',
                'approved': '<span class="badge bg-success">Approved</span>',
                'rejected': '<span class="badge bg-danger">Rejected</span>',
                'cancelled': '<span class="badge bg-secondary">Cancelled</span>',
                'active': '<span class="badge bg-info">Active</span>',
                'expired': '<span class="badge bg-dark">Expired</span>'
            };
            const statusBadge = statusBadges[application.status] || `<span class="badge bg-secondary">${application.status}</span>`;
            
            // Applicant Type badge mapping - PROMINENT TYPE LABEL
            const typeBadges = {
                'employee': '<span class="badge px-3 py-2" style="font-size: 1rem; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);"><i class="mdi mdi-briefcase me-1"></i> EMPLOYEE</span>',
                'student': '<span class="badge px-3 py-2" style="font-size: 1rem; background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);"><i class="mdi mdi-school me-1"></i> STUDENT</span>',
                'visitor': '<span class="badge px-3 py-2" style="font-size: 1rem; background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);"><i class="mdi mdi-account me-1"></i> VISITOR</span>'
            };
            const applicantTypeBadge = typeBadges[application.applicant_type] || typeBadges['student'];
            
            // Sticker display section - COMPREHENSIVE
            let stickerSection = '';
            if (application.sticker_number) {
                stickerSection = `
                    <div class="alert alert-success d-flex align-items-center mb-3">
                        <i class="mdi mdi-sticker text-success me-2" style="font-size: 2rem;"></i>
                        <div class="flex-grow-1">
                            <strong>Sticker Assigned:</strong>
                            <div class="mt-1">
                                <span class="badge bg-success px-3 py-2" style="font-size: 1.1rem; letter-spacing: 1px;">
                                    <i class="mdi mdi-sticker"></i> ${application.sticker_number}
                                </span>
                            </div>
                            ${application.sticker_assigned_at ? `<small class="text-muted d-block mt-1"><i class="mdi mdi-clock-outline"></i> ${formatDate(application.sticker_assigned_at)}</small>` : ''}
                            ${application.assigned_by_name ? `<small class="text-muted d-block"><i class="mdi mdi-account"></i> By: ${application.assigned_by_name}</small>` : ''}
                        </div>
                    </div>
                `;
            } else if (application.status === 'approved') {
                stickerSection = `
                    <div class="alert alert-warning mb-3">
                        <i class="mdi mdi-alert text-warning me-2"></i>
                        <strong>No Sticker Assigned</strong>
                        <p class="mb-0 small">Application approved but no sticker assigned yet.</p>
                    </div>
                `;
            }
            
            // Payment information - COMPREHENSIVE
            let paymentSection = '';
            if (application.price || application.or_number || application.payment_completed_at) {
                paymentSection = `
                    <div class="card border-0 shadow-sm mb-3">
                        <div class="card-header bg-success text-white">
                            <h6 class="mb-0"><i class="mdi mdi-cash-multiple"></i> Payment Information</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                ${application.price ? `
                                <div class="col-md-4 mb-2">
                                    <small class="text-muted d-block"><i class="mdi mdi-cash"></i> Amount</small>
                                    <strong class="text-success" style="font-size: 1.2rem;">₱${parseFloat(application.price).toFixed(2)}</strong>
                                </div>
                                ` : ''}
                                ${application.or_number ? `
                                <div class="col-md-4 mb-2">
                                    <small class="text-muted d-block"><i class="mdi mdi-receipt"></i> OR Number</small>
                                    <strong>${application.or_number}</strong>
                                </div>
                                ` : ''}
                                ${application.payment_completed_at ? `
                                <div class="col-md-4 mb-2">
                                    <small class="text-muted d-block"><i class="mdi mdi-calendar-check"></i> Payment Date</small>
                                    <strong>${formatDate(application.payment_completed_at)}</strong>
                                </div>
                                ` : ''}
                            </div>
                        </div>
                    </div>
                `;
            }
            
            // Approval information - COMPREHENSIVE
            let approvalSection = '';
            if (application.approved_at || application.approved_by_name || application.reviewed_by_name) {
                approvalSection = `
                    <div class="card border-0 shadow-sm mb-3">
                        <div class="card-header bg-info text-white">
                            <h6 class="mb-0"><i class="mdi mdi-account-check"></i> Approval & Review</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                ${application.approved_by_name ? `
                                <div class="col-md-6 mb-2">
                                    <small class="text-muted d-block"><i class="mdi mdi-account-check"></i> Approved By</small>
                                    <strong>${application.approved_by_name}</strong>
                                </div>
                                ` : ''}
                                ${application.approved_at ? `
                                <div class="col-md-6 mb-2">
                                    <small class="text-muted d-block"><i class="mdi mdi-calendar-check"></i> Approval Date</small>
                                    <strong>${formatDate(application.approved_at)}</strong>
                                </div>
                                ` : ''}
                                ${application.reviewed_by_name ? `
                                <div class="col-md-6 mb-2">
                                    <small class="text-muted d-block"><i class="mdi mdi-account-search"></i> Reviewed By</small>
                                    <strong>${application.reviewed_by_name}</strong>
                                </div>
                                ` : ''}
                            </div>
                        </div>
                    </div>
                `;
            }
            
            // Verification status - COMPREHENSIVE
            let verificationSection = '';
            if (application.sticker_placement_verified_at || application.verified_by_name) {
                verificationSection = `
                    <div class="alert alert-info mb-3">
                        <div class="d-flex align-items-center">
                            <i class="mdi mdi-check-decagram text-info me-2" style="font-size: 2rem;"></i>
                            <div>
                                <strong>Sticker Placement Verified</strong>
                                ${application.sticker_placement_verified_at ? `<div class="small">${formatDate(application.sticker_placement_verified_at)}</div>` : ''}
                                ${application.verified_by_name ? `<div class="small">By: ${application.verified_by_name}</div>` : ''}
                            </div>
                        </div>
                    </div>
                `;
            }
            
            // Document thumbnails with responsive view button and modal
            const renderDoc = (url, label, icon = 'mdi-file-image') => {
                if (!url) return '';
                return `
                    <div class="col-6 col-md-3 mb-4">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="position-relative" style="cursor: pointer;" onclick="viewDocumentModal('${url}', '${label}')">
                                <div style="height: 120px; overflow: hidden; background: #f8f9fa; border-radius: 8px 8px 0 0;">
                                    <img src="${url}" style="width: 100%; height: 100%; object-fit: cover;" 
                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <div class="d-none align-items-center justify-content-center" style="height: 100%; width: 100%;">
                                        <i class="${icon}" style="font-size: 2.5rem; color: #999;"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body p-3 text-center">
                                <small class="text-muted d-block mb-2" style="font-weight: 600; font-size: 0.85rem;">${label}</small>
                                <button class="btn btn-sm btn-primary w-100" onclick="viewDocumentModal('${url}', '${label}')" style="font-size: 0.8rem; padding: 0.4rem 0.6rem;">
                                    <i class="mdi mdi-eye"></i> View
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            };
            
            return `
                <div class="modal fade" id="qrApplicationModal" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-xl" style="max-width: 1200px;">
                        <div class="modal-content">
                            <!-- Header -->
                            <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                <div class="d-flex align-items-center">
                                    <i class="mdi mdi-car text-white" style="font-size: 32px; margin-right: 12px;"></i>
                                    <div>
                                        <h4 class="modal-title mb-1 text-white">
                                            Vehicle Pass Details
                                        </h4>
                                        <p class="mb-0 text-white-50 small">Comprehensive application information</p>
                                    </div>
                                </div>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            
                            <!-- Body -->
                            <div class="modal-body" style="max-height: 70vh; overflow-y: auto; padding: 12px;">
                                <div class="row">
                                    <!-- LEFT COLUMN: 40% -->
                                    <div class="col-lg-5">
                                        <!-- Student Profile (Submitter) -->
                                        <div class="card border-0 shadow-sm mb-2" style="font-size: 0.9rem;">
                                            <div class="card-header bg-primary text-white py-2">
                                                <h6 class="mb-0 small"><i class="mdi mdi-account-circle"></i> Submitter Profile</h6>
                                            </div>
                                            <div class="card-body p-2">
                                                <div class="text-center mb-2">
                                                    <img src="${studentPhotoUrl}" 
                                                         alt="${application.student_name || 'Student'}" 
                                                         class="rounded-circle shadow"
                                                         style="width: 80px; height: 80px; object-fit: cover; border: 3px solid #fff;"
                                                         onerror="this.src='${fallbackAvatarUrl}';">
                                                </div>
                                                <h6 class="text-center mb-0 small">${application.student_name || 'N/A'}</h6>
                                                <p class="text-center text-muted mb-1 small">${application.student_id_number || 'No ID'}</p>
                                                <div class="text-center mb-2">
                                                    <span class="badge bg-info px-2 py-1 small">SUBMITTER</span>
                                                </div>
                                                <hr class="my-1">
                                                <div class="mb-1">
                                                    <small class="text-muted d-block"><i class="mdi mdi-email"></i> Email</small>
                                                    <strong class="small">${application.student_email || 'N/A'}</strong>
                                                </div>
                                                <div class="mb-1">
                                                    <small class="text-muted d-block"><i class="mdi mdi-phone"></i> Phone</small>
                                                    <strong class="small">${application.student_phone || 'N/A'}</strong>
                                                </div>
                                                <div class="mb-1">
                                                    <small class="text-muted d-block"><i class="mdi mdi-school"></i> College</small>
                                                    <strong class="small">${application.college || 'N/A'}</strong>
                                                </div>
                                                <div class="mb-0">
                                                    <small class="text-muted d-block"><i class="mdi mdi-book-open-variant"></i> Program</small>
                                                    <strong class="small">${application.program || 'N/A'}</strong>
                                                </div>
                                        </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Applicant Information (if different from submitter) -->
                                        ${application.applicant_name ? `
                                        <div class="card border-0 shadow-sm mb-2" style="font-size: 0.9rem;">
                                            <div class="card-header bg-success text-white py-2">
                                                <h6 class="mb-0 small"><i class="mdi mdi-account"></i> Applicant Information</h6>
                                            </div>
                                            <div class="card-body p-2">
                                                <div class="text-center mb-2">
                                                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success text-white" 
                                                         style="width: 60px; height: 60px; font-size: 2rem; font-weight: bold;">
                                                        ${application.applicant_name ? application.applicant_name.charAt(0).toUpperCase() : 'A'}
                                                    </div>
                                                </div>
                                                <h6 class="text-center mb-0 small">${application.applicant_name || 'N/A'}</h6>
                                                <div class="text-center mb-2">
                                                    <span class="badge bg-success px-2 py-1 small">${(application.applicant_type || 'applicant').toUpperCase()}</span>
                                                </div>
                                                <hr class="my-1">
                                                ${application.applicant_dob ? `
                                                <div class="mb-1">
                                                    <small class="text-muted d-block"><i class="mdi mdi-cake"></i> Date of Birth</small>
                                                    <strong class="small">${formatDate(application.applicant_dob)}</strong>
                                                </div>
                                                ` : ''}
                                                ${application.address ? `
                                                <div class="mb-0">
                                                    <small class="text-muted d-block"><i class="mdi mdi-map-marker"></i> Address</small>
                                                    <strong class="small">${application.address}</strong>
                                                </div>
                                                ` : ''}
                                            </div>
                                        </div>
                                        ` : ''}
                                        
                                        <!-- Vehicle Information -->
                                        <div class="card border-0 shadow-sm mb-2" style="font-size: 0.9rem;">
                                            <div class="card-header bg-warning text-white py-2">
                                                <h6 class="mb-0 small"><i class="mdi mdi-car-side"></i> Vehicle Information</h6>
                                            </div>
                                            <div class="card-body p-2">
                                                <div class="mb-1">
                                                    <small class="text-muted d-block"><i class="mdi mdi-car"></i> Make & Model</small>
                                                    <strong class="small">${application.vehicle_make || 'N/A'} ${application.vehicle_model || ''}</strong>
                                                </div>
                                                <div class="mb-1">
                                                    <small class="text-muted d-block"><i class="mdi mdi-calendar"></i> Year</small>
                                                    <strong class="small">${application.vehicle_year || 'N/A'}</strong>
                                                </div>
                                                <div class="mb-1">
                                                    <small class="text-muted d-block"><i class="mdi mdi-palette"></i> Color</small>
                                                    <strong class="small">${application.vehicle_color || 'N/A'}</strong>
                                                </div>
                                                <div class="mb-1">
                                                    <small class="text-muted d-block"><i class="mdi mdi-card-text"></i> Plate Number</small>
                                                    <strong class="badge bg-dark px-2 py-1 small" style="letter-spacing: 1px;">${application.plate_number || 'N/A'}</strong>
                                                </div>
                                                ${application.license_number ? `
                                                <div class="mb-0">
                                                    <small class="text-muted d-block"><i class="mdi mdi-card-account-details"></i> License #</small>
                                                    <strong class="small">${application.license_number}</strong>
                                                </div>
                                                ` : ''}
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- RIGHT COLUMN -->
                                    <div class="col-lg-7">
                                        <!-- Applicant Type Banner - PROMINENT TYPE LABEL -->
                                        <div class="alert mb-3 d-flex align-items-center justify-content-between" style="background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); border-left: 4px solid ${application.applicant_type === 'employee' ? '#f59e0b' : application.applicant_type === 'visitor' ? '#8b5cf6' : '#3b82f6'}; border-radius: 8px;">
                                            <div>
                                                <small class="text-muted d-block mb-1"><i class="mdi mdi-account-card-details"></i> Applicant Type</small>
                                                ${applicantTypeBadge}
                                            </div>
                                            <div class="text-end">
                                                <small class="text-muted d-block mb-1">Sticker Pool</small>
                                                <span class="badge bg-dark px-2 py-1" style="font-size: 0.85rem;">${(application.applicant_type || 'student').toUpperCase()} POOL</span>
                                            </div>
                                        </div>
                                        
                                        <!-- Application Status -->
                                        <div class="card border-0 shadow-sm mb-3">
                                            <div class="card-header bg-gradient-primary text-white">
                                                <h6 class="mb-0"><i class="mdi mdi-file-document"></i> Application Information</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="row">
                                                    <div class="col-md-6 mb-2">
                                                        <small class="text-muted d-block"><i class="mdi mdi-tag"></i> Application #</small>
                                                        <strong class="text-primary" style="font-size: 1.1rem;">${application.application_number}</strong>
                                                    </div>
                                                    <div class="col-md-6 mb-2">
                                                        <small class="text-muted d-block"><i class="mdi mdi-flag"></i> Status</small>
                                                        ${statusBadge}
                                                    </div>
                                                    <div class="col-md-6 mb-2">
                                                        <small class="text-muted d-block"><i class="mdi mdi-calendar"></i> Applied Date</small>
                                                        <strong>${formatDate(application.created_at)}</strong>
                                                    </div>
                                                    <div class="col-md-6 mb-2">
                                                        <small class="text-muted d-block"><i class="mdi mdi-calendar-check"></i> Valid Until</small>
                                                        <strong>${formatDate(application.qr_expires_at) || 'Not set'}</strong>
                                                    </div>
                                                    ${application.id_expiry ? `
                                                    <div class="col-md-6 mb-2">
                                                        <small class="text-muted d-block"><i class="mdi mdi-calendar-clock"></i> ID Expiration</small>
                                                        <strong>${formatDate(application.id_expiry)}</strong>
                                                    </div>
                                                    ` : ''}
                                                </div>
                                            </div>
                                        </div>
                                        
                                        ${stickerSection}
                                        ${paymentSection}
                                        ${approvalSection}
                                        ${verificationSection}
                                        
                                        <!-- Documents -->
                                        <div class="card border-0 shadow-sm mb-3">
                                            <div class="card-header bg-secondary text-white">
                                                <h6 class="mb-0"><i class="mdi mdi-file-multiple"></i> Supporting Documents</h6>
                                            </div>
                                            <div class="card-body">
                                                <div class="row">
                                                    ${renderDoc(application.id_document_url, 'Valid ID', 'mdi-card-account-details')}
                                                    ${renderDoc(application.or_document_url, 'OR', 'mdi-receipt')}
                                                    ${renderDoc(application.cr_document_url, 'CR', 'mdi-file-document')}
                                                    ${renderDoc(application.student_id_scan_url, 'Student ID', 'mdi-card')}
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Resubmission and Remarks - Two Column Layout -->
                                        <div class="row">
                                            <!-- Resubmission Required (Only shown when GSU requests resubmission) -->
                                            ${application.requires_resubmission && application.requires_resubmission == 1 ? `
                                            <div class="col-md-6">
                                                <div class="card border-0 shadow-sm mb-3 h-100" style="border-left: 4px solid #ff5722 !important;">
                                                    <div class="card-header" style="background: linear-gradient(135deg, #ff5722 0%, #ff6f00 100%);">
                                                        <h6 class="mb-0 text-white"><i class="mdi mdi-alert-circle"></i> Resubmission Required</h6>
                                                    </div>
                                                    <div class="card-body">
                                                        ${application.reupload_reason ? `
                                                        <div class="alert alert-warning mb-3">
                                                            <strong><i class="mdi mdi-information"></i> Reason for Resubmission:</strong>
                                                            <p class="mb-0 mt-2">${application.reupload_reason}</p>
                                                        </div>
                                                        ` : ''}
                                                        ${application.reupload_required_documents ? `
                                                        <div>
                                                            <strong><i class="mdi mdi-file-document-multiple"></i> Documents to Reupload:</strong>
                                                            <p class="mb-0 mt-2">${application.reupload_required_documents}</p>
                                                        </div>
                                                        ` : ''}
                                                        <div class="mt-3 alert alert-info">
                                                            <small><i class="mdi mdi-information-outline"></i> Member must resubmit the requested documents for review.</small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            ` : ''}
                                            
                                            <!-- Remarks -->
                                            ${application.remarks ? `
                                            <div class="col-md-6">
                                                <div class="card border-0 shadow-sm mb-3 h-100">
                                                    <div class="card-header bg-light">
                                                        <h6 class="mb-0"><i class="mdi mdi-comment-text"></i> Remarks</h6>
                                                    </div>
                                                    <div class="card-body">
                                                        <p class="mb-0">${application.remarks}</p>
                                                    </div>
                                                </div>
                                            </div>
                                            ` : ''}
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Footer with Complete Edit Consent Flow -->
                            <div class="modal-footer" style="background-color: #f8f9fa; position: relative; z-index: 10001; pointer-events: auto;">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="position: relative; z-index: 10002; pointer-events: auto;">
                                    <i class="mdi mdi-close"></i> Close
                                </button>
                                
                                ${application.status === 'approved' && !application.sticker_number ? `
                                    <!-- State 1: No sticker assigned yet - Show Assign button -->
                                    <button type="button" class="btn btn-warning" onclick="window.editStickerFromModal(${application.id}, '${application.application_number}', '${application.student_name}', null, '${application.applicant_type || 'visitor'}')" style="position: relative; z-index: 10002; pointer-events: auto;">
                                        <i class="mdi mdi-sticker"></i> Assign Sticker
                                    </button>
                                ` : ''}
                                
                                ${application.sticker_number ? `
                                    ${(() => {
                                        // Check if sticker was edited with consent (has history with consent_granted_at)
                                        const stickerWasEdited = application.sticker_was_edited || false;
                                        const consentStatus = application.edit_consent_status;
                                        
                                        // State 2: No consent requested yet - Show Request button
                                        if (!consentStatus || consentStatus === null) {
                                            return `
                                                <button type="button" class="btn btn-primary" onclick="window.requestEditConsent(${application.id}, '${application.application_number}', '${application.student_name}')" style="position: relative; z-index: 10002; pointer-events: auto;">
                                                    <i class="mdi mdi-email-send"></i> Request Edit Consent
                                                </button>
                                            `;
                                        }
                                        
                                        // State 3: Consent pending - Show Cancel button
                                        if (consentStatus === 'pending') {
                                            return `
                                                <span class="badge bg-warning me-2" style="padding: 0.5rem 1rem;">Consent Pending</span>
                                                <button type="button" class="btn btn-warning" onclick="window.cancelEditConsent(${application.id}, '${application.application_number}')" style="position: relative; z-index: 10002; pointer-events: auto;">
                                                    <i class="mdi mdi-close-circle"></i> Cancel Request
                                                </button>
                                            `;
                                        }
                                        
                                        // State 4: Consent granted but sticker already edited - Show badge + Request again button
                                        if (consentStatus === 'granted' && stickerWasEdited) {
                                            return `
                                                <span class="badge bg-info me-2" style="padding: 0.5rem 1rem;">Waiting for Re-upload</span>
                                                <button type="button" class="btn btn-primary" onclick="window.requestEditConsent(${application.id}, '${application.application_number}', '${application.student_name}')" style="position: relative; z-index: 10002; pointer-events: auto;">
                                                    <i class="mdi mdi-email-send"></i> Request Edit Consent
                                                </button>
                                            `;
                                        }
                                        
                                        // State 5: Consent granted and NOT edited yet - Show Edit button
                                        if (consentStatus === 'granted' && !stickerWasEdited) {
                                            return `
                                                <button type="button" class="btn btn-success" onclick="window.editStickerFromModal(${application.id}, '${application.application_number}', '${application.student_name}', '${application.sticker_number}', '${application.applicant_type || 'visitor'}')" style="position: relative; z-index: 10002; pointer-events: auto;">
                                                    <i class="mdi mdi-pencil"></i> Edit Sticker
                                                </button>
                                            `;
                                        }
                                        
                                        // State 6: Consent denied - Show Request Again button
                                        if (consentStatus === 'denied') {
                                            return `
                                                <span class="badge bg-danger me-2" style="padding: 0.5rem 1rem;">Consent Denied</span>
                                                <button type="button" class="btn btn-primary" onclick="window.requestEditConsent(${application.id}, '${application.application_number}', '${application.student_name}')" style="position: relative; z-index: 10002; pointer-events: auto;">
                                                    <i class="mdi mdi-email-send"></i> Request Again
                                                </button>
                                            `;
                                        }
                                        
                                        return '';
                                    })()}
                                ` : ''}
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }
        
        /**
         * Lookup order and display in completion modal - Full implementation
         * @param {string|number} orderIdentifier - Order number (ORD12345) or order ID (67)
         * @param {string} type - 'order_number' or 'order_id' 
         */
        window.lookupOrderModal = function(orderIdentifier, type = 'auto') {
            console.log('📱 [LOOKUP-MODAL] Looking up order for QR completion:', orderIdentifier, 'Type:', type);
            
            if (!orderIdentifier || orderIdentifier.trim() === '') {
                showToast('Please provide an order identifier', 'error');
                return;
            }
            
            // Auto-detect type if not specified
            if (type === 'auto') {
                type = /^ORD/i.test(orderIdentifier) ? 'order_number' : 'order_id';
            }
            
            // Show loading notification
            showToast('Looking up order for completion...', 'info');
            
            // Build the lookup URL - Request completion modal HTML
            const params = new URLSearchParams({
                [type]: orderIdentifier,
                modal: '1',
                source: 'qr_scanner_completion',
                action: 'completion_modal' // This tells the backend to return completion modal
            });
            
            const lookupUrl = `${window.adminBaseURL}orders/lookup?${params}`;
            
            console.log('🔍 [LOOKUP-MODAL] Fetching completion modal from:', lookupUrl);
            
            // Perform the lookup
            fetch(lookupUrl, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => {
                console.log('📡 [LOOKUP-MODAL] Response status:', response.status);
                console.log('📡 [LOOKUP-MODAL] Content-Type:', response.headers.get('content-type'));
                
                // Let's debug by getting the raw text first
                return response.text().then(rawText => {
                    console.log('📋 [LOOKUP-MODAL] Raw response text (first 200 chars):', rawText.substring(0, 200));
                    console.log('📋 [LOOKUP-MODAL] Response starts with HTML?', rawText.trim().startsWith('<'));
                    console.log('📋 [LOOKUP-MODAL] Response starts with JSON?', rawText.trim().startsWith('{'));
                    
                    // Check content type to handle both JSON and HTML responses
                    const contentType = response.headers.get('content-type');
                    if (contentType && contentType.includes('application/json') && rawText.trim().startsWith('{')) {
                        try {
                            return JSON.parse(rawText);
                        } catch (e) {
                            console.error('❌ [LOOKUP-MODAL] JSON parse error:', e);
                            console.log('📜 [LOOKUP-MODAL] Full raw response:', rawText);
                            throw new Error('Invalid JSON response: ' + e.message);
                        }
                    } else {
                        // If we get HTML directly, wrap it in a JSON structure
                        console.log('📋 [LOOKUP-MODAL] Received HTML response, wrapping in JSON structure');
                        return {
                            success: true,
                            message: 'Order found successfully - Ready for completion',
                            modal_html: rawText
                        };
                    }
                });
            })
            .then(data => {
                console.log('📦 [LOOKUP-MODAL] Response data:', data);
                
                if (data.success) {
                    if (data.modal_html) {
                        // Got completion modal HTML - show it
                        console.log('✅ [LOOKUP-MODAL] Showing QR completion modal');
                        showToast(data.message || 'Order found! Ready for completion.', 'success');
                        
                        // Show the QR completion modal
                        showQRCompletionModal(data.modal_html);
                        
                    } else if (data.order_id) {
                        // Fallback: If we only got order ID, show details modal
                        console.log('🔄 [LOOKUP-MODAL] Fallback - no modal HTML, showing toast only');
                        showToast(data.message || 'Order found but modal not available', 'warning');
                    } else {
                        console.log('⚠️ [LOOKUP-MODAL] Unexpected response format');
                        showToast(data.message || 'Order lookup completed but no modal available', 'warning');
                    }
                } else {
                    // ✅ NEW: Check for completed orders FIRST
                    if (!data.success && data.order_status === 'completed' && data.order_id) {
                        console.log('✅ [COMPLETED-INFO] Order already completed, fetching details for modal');
                        
                        // Fetch full order details to show in info modal
                        fetch(`${window.adminBaseURL}orders/view/${data.order_id}`, {
                            method: 'GET',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json'
                            }
                        })
                        .then(response => response.json())
                        .then(orderData => {
                            console.log('📦 [COMPLETED-INFO] Order details received:', orderData);
                            
                            if (orderData.success && orderData.order) {
                                console.log('📦 [COMPLETED-INFO] Showing completed order information modal');
                                showCompletedOrderInfoModal(orderData.order);
                            } else {
                                showToast('Order already completed: ' + (data.order_number || data.order_id), 'info');
                            }
                        })
                        .catch(error => {
                            console.error('Error fetching completed order details:', error);
                            showToast('Order already completed: ' + (data.order_number || data.order_id), 'info');
                        });
                        
                        return; // Don't show error toast
                    }
                    
                    // ✅ NEW: Check for awaiting_or status (submitted to cashier)
                    if (!data.success && data.order_status === 'awaiting_or' && data.order_id) {
                        console.log('💰 [AWAITING-OR] Order submitted to cashier for OR entry');
                        showToast(data.message || 'Order is awaiting OR number entry by cashier', 'info');
                        return; // Don't show error toast
                    }
                    
                    // Failed lookup - check if it's a cancelled order with modal
                    if (data.show_modal && data.modal_type === 'cancelled' && data.modal_html) {
                        // Cancelled order - show the cancelled order modal instead of toast
                        console.log('🚫 [LOOKUP-MODAL] Showing cancelled order modal');
                        showCancelledOrderModal(data.modal_html);
                    } else {
                        // Regular error - show toast
                        console.error('❌ [LOOKUP-MODAL] Lookup failed:', data.message);
                        showToast(data.message || 'Order not found', 'error');
                    }
                }
            })
            .catch(error => {
                console.error('❌ [LOOKUP-MODAL] Network error:', error);
                showToast('Error looking up order: ' + error.message, 'error');
            });
        };
        
        // Function to show QR completion modal
        window.showQRCompletionModal = function(modalHtml) {
            console.log('📋 [QR-COMPLETION] Displaying completion modal');
            
            try {
                // Remove any existing completion modals and nested modals
                const existingModals = document.querySelectorAll('#qrCompletionModal, #qrCompletionModalDynamic, #addProductModal, #paymentCompletedModal, #orderSubmittedModal, #orNumberEntryModal, [id*="qrCompletion"]');
                existingModals.forEach(modal => {
                    const modalInstance = bootstrap.Modal.getInstance(modal);
                    if (modalInstance) {
                        modalInstance.dispose();
                    }
                    modal.remove();
                });
                
                // Create temporary container to parse HTML
                const tempDiv = document.createElement('div');
                tempDiv.innerHTML = modalHtml.trim();
                
                // Extract and store script content BEFORE moving elements (innerHTML strips script execution)
                const scriptContents = [];
                const tempScripts = tempDiv.querySelectorAll('script');
                console.log('🔍 [QR-COMPLETION] Found', tempScripts.length, 'script tags in HTML string');
                
                tempScripts.forEach((script, index) => {
                    if (script.textContent && script.textContent.trim()) {
                        scriptContents.push(script.textContent);
                        console.log('📜 [QR-COMPLETION] Stored script', index + 1, 'content (', script.textContent.length, 'chars)');
                    }
                });
                
                // ========================================
                // FIX: Extract ALL modal elements, not just the first one
                // This ensures nested modals like #addProductModal are also appended to the DOM
                // ========================================
                let allModalElements = Array.from(tempDiv.querySelectorAll('.modal'));
                console.log('🔍 [QR-COMPLETION] Found', allModalElements.length, 'modal elements in HTML');
                
                if (allModalElements.length === 0) {
                    // Fallback to original behavior if no .modal elements found
                    const fallbackModal = tempDiv.querySelector('[id*="modal"]') || tempDiv.firstElementChild;
                    if (fallbackModal) {
                        allModalElements = [fallbackModal];
                    } else {
                        console.error('❌ [QR-COMPLETION] No modal element found in HTML');
                        showToast('Invalid modal format received', 'error');
                        return;
                    }
                }
                
                // Append ALL modals to document body
                let mainModal = null;
                allModalElements.forEach((modalElement, index) => {
                    const modalId = modalElement.id || `dynamic-modal-${index}`;
                    console.log('✅ [QR-COMPLETION] Appending modal to DOM:', modalId);
                    document.body.appendChild(modalElement);
                    
                    // The first modal (qrCompletionModal) is the main one to show
                    if (index === 0 || modalId === 'qrCompletionModal') {
                        mainModal = modalElement;
                    }
                });
                
                if (!mainModal) {
                    console.error('❌ [QR-COMPLETION] No main modal element found');
                    showToast('Invalid modal format received', 'error');
                    return;
                }
                
                console.log('✅ [QR-COMPLETION] Main completion modal:', mainModal.id || mainModal.className);
                console.log('✅ [QR-COMPLETION] Total modals appended to DOM:', allModalElements.length);
                
                // Execute scripts AFTER ALL modals are in DOM
                console.log('🚀 [QR-COMPLETION] Executing', scriptContents.length, 'scripts');
                scriptContents.forEach((scriptContent, index) => {
                    try {
                        console.log('📜 [QR-COMPLETION] Executing script', index + 1);
                        eval(scriptContent);
                        console.log('✅ [QR-COMPLETION] Script', index + 1, 'executed successfully');
                    } catch (e) {
                        console.error(`❌ [QR-COMPLETION] Script ${index + 1} error:`, e);
                    }
                });
                
                // Initialize and show Bootstrap modal (main modal only)
                setTimeout(() => {
                    try {
                        const modal = new bootstrap.Modal(mainModal, {
                            backdrop: 'static',
                            keyboard: true
                        });
                        
                        console.log('🎆 [QR-COMPLETION] Showing completion modal');
                        modal.show();
                        
                        // Test if functions are properly defined (scripts already executed above)
                        setTimeout(() => {
                            console.log('🧪 [QR-COMPLETION] Testing function availability:');
                            console.log('submitOrderToCashier:', typeof window.submitOrderToCashier);
                            console.log('toggleItem:', typeof window.toggleItem);
                            console.log('recalculateTotal:', typeof window.recalculateTotal);
                            console.log('openAddProductModal:', typeof window.openAddProductModal);
                            
                            // Verify nested modals are in DOM
                            console.log('🔍 [QR-COMPLETION] Verifying nested modals in DOM:');
                            console.log('addProductModal:', document.getElementById('addProductModal') ? 'FOUND ✅' : 'NOT FOUND ❌');
                            console.log('paymentCompletedModal:', document.getElementById('paymentCompletedModal') ? 'FOUND ✅' : 'NOT FOUND ❌');
                            console.log('orderSubmittedModal:', document.getElementById('orderSubmittedModal') ? 'FOUND ✅' : 'NOT FOUND ❌');
                        }, 200);
                        
                        // Clean up ALL modals when main modal is hidden
                        mainModal.addEventListener('hidden.bs.modal', function() {
                            console.log('🧹 [QR-COMPLETION] Cleaning up completion modal and nested modals');
                            
                            // Clean up all dynamically added modals
                            allModalElements.forEach(modalEl => {
                                const modalInstance = bootstrap.Modal.getInstance(modalEl);
                                if (modalInstance) {
                                    modalInstance.dispose();
                                }
                                if (modalEl.parentNode) {
                                    modalEl.remove();
                                }
                            });
                            
                            // Also clean up any orphaned backdrops
                            document.querySelectorAll('.modal-backdrop.add-product-backdrop').forEach(backdrop => {
                                backdrop.remove();
                            });
                        });
                        
                        console.log('✅ [QR-COMPLETION] QR completion modal displayed successfully');
                        
                    } catch (error) {
                        console.error('❌ [QR-COMPLETION] Bootstrap modal error:', error);
                        
                        // Fallback: CSS display
                        mainModal.style.display = 'block';
                        mainModal.classList.add('show');
                        document.body.classList.add('modal-open');
                        
                        // Add backdrop
                        const backdrop = document.createElement('div');
                        backdrop.className = 'modal-backdrop fade show';
                        document.body.appendChild(backdrop);
                    }
                }, 100);
                
            } catch (error) {
                console.error('❌ [QR-COMPLETION] Critical error showing modal:', error);
                showToast('Error displaying completion modal', 'error');
            }
        };
        
        // Define the complete order function globally in the layout
        window.completeOrderFromModal = function(orderId) {
            console.log('📦 [QR-COMPLETION] Completing order ID:', orderId);
            
            const btn = document.querySelector('[data-order-id="' + orderId + '"]');
            const originalText = btn ? btn.innerHTML : '';
            
            // Show loading state
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="mdi mdi-loading mdi-spin me-1"></i>Processing...';
            }
            
            // Use the existing updateOrderStatus endpoint
            fetch(window.adminBaseURL + 'orders/update-order-status', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    order_id: orderId,
                    status: 'completed',
                    send_notification: true
                })
            })
            .then(response => {
                console.log('📡 [QR-COMPLETION] Response status:', response.status);
                return response.json();
            })
            .then(data => {
                console.log('📦 [QR-COMPLETION] Response data:', data);
                
                if (data.success) {
                    // Show success message using existing toast function
                    if (typeof showToast === 'function') {
                        showToast('Order completed successfully!', 'success');
                    } else {
                        alert('Order completed successfully!');
                    }
                    
                    // Close all modals
                    const modals = document.querySelectorAll('#qrCompletionModal, #qrScannerModal, #manualEntryModal');
                    modals.forEach(modal => {
                        const modalInstance = bootstrap.Modal.getInstance(modal);
                        if (modalInstance) {
                            modalInstance.hide();
                        } else {
                            modal.style.display = 'none';
                        }
                    });
                    
                    // Force remove any remaining modal backdrops
                    setTimeout(() => {
                        const backdrops = document.querySelectorAll('.modal-backdrop');
                        backdrops.forEach(backdrop => backdrop.remove());
                        
                        // Remove modal-open class from body
                        document.body.classList.remove('modal-open');
                        document.body.style.paddingRight = '';
                        document.body.style.overflow = '';
                    }, 100);
                    
                    // Refresh orders table if available
                    if (window.ordersManagerInstance) {
                        setTimeout(() => {
                            if (window.ordersManagerInstance.loadOrders) {
                                window.ordersManagerInstance.loadOrders();
                            }
                            if (window.ordersManagerInstance.loadStats) {
                                window.ordersManagerInstance.loadStats();
                            }
                            if (window.ordersManagerInstance.ordersTable) {
                                window.ordersManagerInstance.ordersTable.ajax.reload(null, false);
                            }
                        }, 200);
                    } else if (window.location.pathname.includes('/admin/orders')) {
                        // Fallback: reload page if no manager available
                        setTimeout(() => {
                            window.location.reload();
                        }, 1000);
                    }
                } else {
                    // Show error message
                    if (typeof showToast === 'function') {
                        showToast(data.message || 'Failed to complete order', 'error');
                    } else {
                        alert(data.message || 'Failed to complete order');
                    }
                    
                    // Reset button
                    if (btn) {
                        btn.disabled = false;
                        btn.innerHTML = originalText;
                    }
                }
            })
            .catch(error => {
                console.error('❌ [QR-COMPLETION] Network error:', error);
                
                // Show error message
                if (typeof showToast === 'function') {
                    showToast('Network error occurred', 'error');
                } else {
                    alert('Network error occurred');
                }
                
                // Reset button
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                }
            });
        };
        
        // Initialize QR Scanner with auto-start and HTTPS warning suppression
        function initializeQRScanner() {
            if (typeof QrScanner !== 'undefined') {
                const video = document.getElementById('qr-video');
                const loading = document.getElementById('qr-loading');
                const statusDiv = document.getElementById('scanner-status');
                
                // Ensure video is visible
                video.style.display = 'block';
                loading.style.display = 'flex';
                
                console.log('🎥 Initializing QR Scanner...');
                
                // Suppress HTTPS warnings from qr-scanner library on localhost
                const originalWarn = console.warn;
                const isLocalhost = window.location.hostname === 'localhost' || 
                                   window.location.hostname === '127.0.0.1' ||
                                   window.location.hostname === '';
                
                if (isLocalhost) {
                    console.warn = function(...args) {
                        const message = args.join(' ');
                        // Only suppress the HTTPS camera warning on localhost
                        if (message.includes('camera stream') && message.includes('https')) {
                            // Suppress this specific warning on localhost
                            return;
                        }
                        // Pass through all other warnings
                        originalWarn.apply(console, args);
                    };
                }
                
                qrScanner = new QrScanner(video, 
                    result => processQRResult(result.data),
                    {
                        onDecodeError: err => {
                            // Silently handle decode errors (normal when no QR code is visible)
                        },
                        highlightScanRegion: true,
                        highlightCodeOutline: true,
                        preferredCamera: 'environment',
                        maxScansPerSecond: 5
                    }
                );
                
                QrScanner.listCameras(true).then(cameras => {
                    availableCameras = cameras;
                    console.log(`📷 Found ${cameras.length} camera(s):`, cameras);
                });
                
                statusDiv.innerHTML = '<i class="mdi mdi-loading mdi-spin me-2"></i><span>Starting camera automatically...</span>';
                statusDiv.className = 'alert alert-info mb-3';
                
                // Auto-start camera
                qrScanner.start().then(() => {
                    console.log('✅ QR Scanner started successfully on localhost - HTTPS warnings suppressed');
                    
                    // Restore original console.warn after initialization
                    if (isLocalhost) {
                        console.warn = originalWarn;
                    }
                    
                    loading.style.display = 'none';
                    video.style.display = 'block';
                    
                    // Ensure video is actually playing
                    if (video.paused) {
                        video.play().catch(e => console.log('Video play failed:', e));
                    }
                    
                    statusDiv.innerHTML = '<i class="mdi mdi-camera me-2"></i><span>Camera ready! Point at QR code to scan.</span>';
                    statusDiv.className = 'alert alert-success mb-3';
                    showToast('QR Scanner ready - Camera is active!', 'success');
                }).catch(err => {
                    console.error('❌ QR Scanner failed to start:', err);
                    
                    // Restore original console.warn on error too
                    if (isLocalhost) {
                        console.warn = originalWarn;
                    }
                    
                    loading.innerHTML = `
                        <div class="text-center py-4">
                            <i class="mdi mdi-camera-off text-muted" style="font-size: 3rem;"></i>
                            <p class="text-muted mt-2">Camera access denied or not available</p>
                            <small class="text-muted">Error: ${err.message || 'Unknown error'}</small>
                        </div>
                    `;
                    statusDiv.innerHTML = '<i class="mdi mdi-alert me-2"></i><span>Camera not available. Please use manual entry below.</span>';
                    statusDiv.className = 'alert alert-warning mb-3';
                    showToast('Camera not available - Use manual entry', 'warning');
                });
            } else {
                console.log('⏳ Waiting for QrScanner library...');
                setTimeout(initializeQRScanner, 100);
            }
        }
        
        // Process QR scan result - Enhanced to handle JSON QR codes and STICKER: prefix
        function processQRResult(data) {
            console.log('📱 [QR-PROCESS] QR Code detected:', data);
            showToast('QR Code detected! Processing...', 'info');
            
            if (qrScanner) {
                qrScanner.stop();
            }
            
            // Parse QR data - it might be JSON or plain text
            let orderIdentifier = null;
            let dataType = 'unknown';
            
            // ========================================
            // STICKER QR CODE DETECTION (Priority Check)
            // Format: STICKER:SN00001
            // ========================================
            if (data.startsWith('STICKER:')) {
                const stickerNumber = data.substring(8); // Remove 'STICKER:' prefix
                console.log('🎫 [QR-PROCESS] Sticker QR detected:', stickerNumber);
                
                // Close QR scanner modal first
                closeQRScanner();
                
                // Process sticker QR code
                if (typeof window.lookupStickerModal === 'function') {
                    window.lookupStickerModal(stickerNumber);
                } else {
                    console.error('❌ [QR-PROCESS] lookupStickerModal function not found');
                    showToast('Sticker lookup function not available', 'error');
                }
                return; // Exit early, sticker processing handled
            }
            
            try {
                // Try to parse as JSON first
                const jsonData = JSON.parse(data);
                console.log('📱 [QR-PROCESS] Parsed JSON data:', jsonData);
                
                // Extract order identifier from JSON
                if (jsonData.order_number) {
                    orderIdentifier = jsonData.order_number;
                    dataType = 'order_json';
                    console.log('📱 [QR-PROCESS] Found order_number in JSON:', orderIdentifier);
                } else if (jsonData.id) {
                    orderIdentifier = jsonData.id;
                    dataType = 'order_id_json';
                    console.log('📱 [QR-PROCESS] Found order ID in JSON:', orderIdentifier);
                }
            } catch (e) {
                // Not JSON, treat as plain text
                console.log('📱 [QR-PROCESS] QR data is plain text, not JSON');
                orderIdentifier = data.trim();
                
                // Determine data type from content
                if (orderIdentifier.match(/^ORD/i)) {
                    dataType = 'order_number';
                } else if (orderIdentifier.match(/^APP|^VP/i)) {
                    dataType = 'application_number';
                } else if (orderIdentifier.match(/^SN\d+$/i)) {
                    // Legacy sticker format without prefix (fallback)
                    dataType = 'sticker_number';
                } else if (orderIdentifier.match(/^\d+$/)) {
                    dataType = 'numeric_id';
                } else {
                    dataType = 'generic';
                }
                
                console.log('📱 [QR-PROCESS] Plain text data type:', dataType);
            }
            
            if (!orderIdentifier) {
                console.error('❌ [QR-PROCESS] Could not extract identifier from QR data');
                showToast('Invalid QR code format', 'error');
                return;
            }
            
            console.log('📱 [QR-PROCESS] Processing with identifier:', orderIdentifier, 'type:', dataType);
            
            // Close QR scanner modal first
            closeQRScanner();
            
            // Handle different data types
            if (dataType === 'order_json' || dataType === 'order_number') {
                // Use the same logic as manual entry for orders
                console.log('📦 [QR-PROCESS] Processing order via lookupOrderModal');
                if (typeof window.lookupOrderModal === 'function') {
                    window.lookupOrderModal(orderIdentifier, 'order_number');
                } else {
                    console.error('❌ [QR-PROCESS] lookupOrderModal function not found');
                    showToast('Order lookup function not available', 'error');
                }
            } else if (dataType === 'order_id_json' || dataType === 'numeric_id') {
                // Handle numeric IDs
                console.log('📦 [QR-PROCESS] Processing order ID via lookupOrderModal');
                if (typeof window.lookupOrderModal === 'function') {
                    window.lookupOrderModal(orderIdentifier, 'order_id');
                } else {
                    console.error('❌ [QR-PROCESS] lookupOrderModal function not found');
                    showToast('Order lookup function not available', 'error');
                }
            } else if (dataType === 'application_number') {
                // Handle application numbers
                console.log('📱 [QR-PROCESS] Processing application via lookupApplicationModal');
                if (typeof window.lookupApplicationModal === 'function') {
                    window.lookupApplicationModal(orderIdentifier);
                } else {
                    console.error('❌ [QR-PROCESS] lookupApplicationModal function not found');
                    showToast('Application lookup not available', 'error');
                }
            } else if (dataType === 'sticker_number') {
                // Handle legacy sticker format (SN00001 without prefix)
                console.log('🎫 [QR-PROCESS] Processing sticker via lookupStickerModal (legacy format)');
                if (typeof window.lookupStickerModal === 'function') {
                    window.lookupStickerModal(orderIdentifier);
                } else {
                    console.error('❌ [QR-PROCESS] lookupStickerModal function not found');
                    showToast('Sticker lookup function not available', 'error');
                }
            } else {
                // Fallback to original backend processing for unknown formats
                console.log('🔄 [QR-PROCESS] Using fallback backend processing for unknown data type');
                fallbackToBackend(data);
            }
        }
        
        // Fallback function to use original backend processing
        function fallbackToBackend(data) {
            console.log('🔄 [QR-FALLBACK] Using backend processing for:', data);
            
            // Send QR data to backend via AJAX
            fetch(`${window.adminBaseURL}qr-scanner/scan`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ qr_data: data })
            })
            .then(response => response.json())
            .then(result => {
                console.log('✅ [QR-FALLBACK] Backend response:', result);
                
                if (result.success && result.data) {
                    const qrData = result.data;
                    
                    // Check if it's a vehicle pass
                    if (qrData.type === 'vehicle_pass') {
                        console.log('🚗 [QR-FALLBACK] Vehicle pass detected, showing modal');
                        if (typeof window.showVehiclePassQRModal === 'function') {
                            window.showVehiclePassQRModal(qrData);
                        } else {
                            console.error('❌ [QR-FALLBACK] showVehiclePassQRModal not found');
                            showToast('Vehicle pass modal function not available', 'error');
                        }
                    } else if (result.modal_html) {
                        // Show completion modal with proper HTML injection (for orders)
                        console.log('✅ [QR-FALLBACK] Order modal HTML received');
                        showOrderCompletionModal(result.modal_html);
                        showToast(result.message || 'Order found and ready for completion!', 'success');
                    } else {
                        // Success but no modal - show generic success
                        showToast(result.message || 'QR code processed successfully', 'success');
                    }
                } else {
                    // Show error
                    console.error('❌ [QR-FALLBACK] QR scan failed:', result);
                    showToast(result.message || 'Failed to process QR code', 'error');
                }
            })
            .catch(error => {
                console.error('❌ [QR-FALLBACK] QR processing error:', error);
                showToast('Failed to process QR code', 'error');
            });
        }
        
        // Show order completion modal - Enhanced with better error handling
        function showOrderCompletionModal(modalHtml) {
            console.log('📋 [QR-MODAL] Displaying order completion modal');
            
            if (!modalHtml || modalHtml.trim() === '') {
                console.error('❌ [QR-MODAL] No modal HTML provided');
                showToast('No modal content available', 'error');
                return;
            }
            
            // Remove any existing completion modals
            const existingModals = document.querySelectorAll('#qrCompletionModal, #qrOrderCancelledModal, [id*="qrCompletion"]');
            existingModals.forEach(modal => {
                const modalInstance = bootstrap.Modal.getInstance(modal);
                if (modalInstance) {
                    modalInstance.dispose();
                }
                modal.remove();
            });
            
            // Create a temporary container to parse the HTML
            const tempDiv = document.createElement('div');
            tempDiv.innerHTML = modalHtml.trim();
            
            // Find the modal element within the HTML
            const modalElement = tempDiv.querySelector('.modal') || tempDiv.querySelector('[id*="modal"]');
            
            if (!modalElement) {
                console.error('❌ [QR-MODAL] No modal element found in HTML');
                showToast('Invalid modal format received', 'error');
                return;
            }
            
            console.log('✅ [QR-MODAL] Found modal element:', modalElement.id || modalElement.className);
            
            // Append the modal to the document body
            document.body.appendChild(modalElement);
            
            // Wait a moment for DOM to settle, then initialize and show modal
            setTimeout(() => {
                try {
                    // Initialize Bootstrap modal
                    const modal = new bootstrap.Modal(modalElement, {
                        backdrop: 'static',
                        keyboard: true
                    });
                    
                    console.log('🎯 [QR-MODAL] Showing Bootstrap modal');
                    modal.show();
                    
                    // Execute any scripts in the modal HTML
                    const scripts = modalElement.querySelectorAll('script');
                    if (scripts.length > 0) {
                        console.log(`🔧 [QR-MODAL] Executing ${scripts.length} scripts in modal`);
                        scripts.forEach((script, index) => {
                            if (script.textContent) {
                                try {
                                    eval(script.textContent);
                                } catch (e) {
                                    console.error(`❌ [QR-MODAL] Script ${index + 1} execution error:`, e);
                                }
                            }
                        });
                    }
                    
                    // Clean up when modal is hidden
                    modalElement.addEventListener('hidden.bs.modal', function () {
                        console.log('🧹 [QR-MODAL] Cleaning up modal on hide');
                        const modalInstance = bootstrap.Modal.getInstance(modalElement);
                        if (modalInstance) {
                            modalInstance.dispose();
                        }
                        modalElement.remove();
                    });
                    
                    console.log('✅ [QR-MODAL] Order completion modal displayed successfully');
                    
                } catch (error) {
                    console.error('❌ [QR-MODAL] Error initializing Bootstrap modal:', error);
                    showToast('Modal display error', 'error');
                }
            }, 100);
        }
        
        // Keyboard support and modal click handling
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                // Close QR Scanner Modal
                if (document.getElementById('qrScannerModal').style.display === 'flex') {
                    closeQRScanner();
                }
                // Close Manual Entry Modal
                if (document.getElementById('manualEntryModal').style.display === 'flex') {
                    closeManualEntry();
                }
            }
        });
        
        // Click outside modal to close
        document.getElementById('qrScannerModal').addEventListener('click', function(event) {
            if (event.target === this) {
                closeQRScanner();
            }
        });
        
        document.getElementById('manualEntryModal').addEventListener('click', function(event) {
            if (event.target === this) {
                closeManualEntry();
            }
        });
        
        // Global variable to store the current applicant type for sticker filtering
        let layoutCurrentApplicantType = null;
        
        /**
         * Show sticker assignment modal for vehicle pass application - PRE-ASSIGNED STICKERS VERSION
         * @param {number} applicationId - Vehicle pass application ID
         * @param {string} applicationNumber - Application number for display
         * @param {string} studentName - Student name for display
         * @param {string|null} currentSticker - Current sticker number if editing
         * @param {string|null} applicantType - Applicant type (employee, student, visitor) for filtering stickers
         */
        window.editStickerFromModal = function(applicationId, applicationNumber, studentName, currentSticker, applicantType = null) {
            console.log('🎫 Opening sticker modal:', { applicationId, applicationNumber, studentName, currentSticker, applicantType });
            
            // Store applicant type for later filtering
            layoutCurrentApplicantType = applicantType;
            
            const isEditMode = currentSticker && currentSticker !== 'null';
            const modalTitle = isEditMode ? 'Edit Sticker Number' : 'Assign Sticker Number';
            const submitButtonText = isEditMode ? 'Update Sticker' : 'Assign Sticker';
            const currentStickerDisplay = isEditMode ? `
                <div class="alert alert-warning mb-3">
                    <i class="mdi mdi-alert"></i> <strong>Current Sticker:</strong> <code>${currentSticker}</code>
                    <br><small class="text-danger">Editing sticker requires student consent</small>
                </div>
            ` : '';
            
            // Applicant type badge display
            const typeBadgeColors = {
                'employee': 'warning',
                'student': 'primary',
                'visitor': 'info'
            };
            const badgeColor = typeBadgeColors[applicantType] || 'secondary';
            const applicantTypeDisplay = applicantType ? `
                <div class="alert alert-${badgeColor} mb-3 py-2">
                    <i class="mdi mdi-filter"></i> <strong>Filtering by Applicant Type:</strong> 
                    <span class="badge bg-${badgeColor} ms-2">${applicantType.toUpperCase()}</span>
                    <br><small>Only stickers designated for ${applicantType}s will be shown</small>
                </div>
            ` : '';
            
            showToast(`Opening ${isEditMode ? 'edit' : 'assignment'} modal...`, 'info');
            
            // Create sticker assignment/edit modal with PRE-ASSIGNED STICKER GRID
            const modalHtml = `
                <div class="modal fade" id="stickerAssignmentModal" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header bg-warning text-white">
                                <h5 class="modal-title">
                                    <i class="mdi mdi-sticker me-2"></i>
                                    ${modalTitle}
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <!-- Application Info -->
                                <div class="alert alert-info mb-3">
                                    <div>
                                        <strong>Application:</strong> ${applicationNumber}<br>
                                        <strong>Student:</strong> ${studentName}
                                    </div>
                                </div>
                                
                                ${currentStickerDisplay}
                                
                                ${applicantTypeDisplay}
                                
                                <!-- Pre-Assigned Sticker Selection -->
                                <div class="mb-3">
                                    <label class="form-label">
                                        <i class="mdi mdi-sticker-text"></i> Select Pre-Assigned Sticker <span class="text-danger">*</span>
                                    </label>
                                    
                                    <!-- Loading State -->
                                    <div id="sticker-loading-layout" class="text-center py-4">
                                        <div class="spinner-border spinner-border-sm text-primary" role="status">
                                            <span class="visually-hidden">Loading...</span>
                                        </div>
                                        <small class="d-block text-muted mt-2">Loading available stickers...</small>
                                    </div>
                                    
                                    <!-- Sticker Grid Selection -->
                                    <div id="sticker-grid-container-layout" style="display: none;">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <small class="text-muted">
                                                <i class="mdi mdi-information-outline"></i> 
                                                <span id="available-count-layout">0</span> stickers available
                                            </small>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button type="button" class="btn btn-outline-secondary btn-sm" id="prev-page-btn-layout" onclick="changeStickerPageLayout(-1)" disabled>
                                                    <i class="mdi mdi-chevron-left"></i>
                                                </button>
                                                <span class="btn btn-outline-secondary btn-sm disabled" id="page-indicator-layout">1/1</span>
                                                <button type="button" class="btn btn-outline-secondary btn-sm" id="next-page-btn-layout" onclick="changeStickerPageLayout(1)" disabled>
                                                    <i class="mdi mdi-chevron-right"></i>
                                                </button>
                                            </div>
                                        </div>
                                        
                                        <!-- 4x4 Grid of Sticker Radio Buttons -->
                                        <div id="sticker-grid-layout" class="row g-2">
                                            <!-- Stickers will be populated here dynamically -->
                                        </div>
                                    </div>
                                    
                                    <!-- No Stickers Available Warning -->
                                    <div id="no-stickers-warning-layout" class="alert alert-warning py-2 mt-2" style="display: none;">
                                        <i class="mdi mdi-alert"></i> 
                                        <strong>No stickers available!</strong>
                                        <p class="mb-0 small">Please add more stickers to the inventory from the Sticker Numbers Management page.</p>
                                    </div>
                                </div>
                                
                                <!-- Selected Sticker Display -->
                                <div id="selected-sticker-display-layout" class="alert alert-success py-2 mb-2" style="display: none;">
                                    <i class="mdi mdi-check-circle"></i> Selected: <strong id="selected-sticker-number-layout">-</strong>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                    <i class="mdi mdi-close me-2"></i>Cancel
                                </button>
                                <button type="button" class="btn btn-warning" id="assign-sticker-btn-layout" onclick="processPreAssignedStickerFromLayout(${applicationId})" disabled>
                                    <i class="mdi mdi-check me-2"></i>${submitButtonText}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <style>
                /* Sticker Grid Radio Button Styling */
                .sticker-radio-box {
                    position: relative;
                    cursor: pointer;
                    transition: all 0.2s ease;
                }

                .sticker-radio-box input[type="radio"] {
                    position: absolute;
                    opacity: 0;
                    width: 0;
                    height: 0;
                }

                .sticker-radio-box .sticker-label {
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    justify-content: center;
                    padding: 10px 8px;
                    border: 2px solid #dee2e6;
                    border-radius: 8px;
                    background: #fff;
                    transition: all 0.2s ease;
                    min-height: 70px;
                }

                .sticker-radio-box .sticker-label:hover {
                    border-color: #ffc107;
                    background: #fffbeb;
                    transform: translateY(-2px);
                    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
                }

                .sticker-radio-box input[type="radio"]:checked + .sticker-label {
                    border-color: #28a745;
                    background: #d4edda;
                    box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.25);
                    animation: stickerPulse 0.3s ease;
                }

                .sticker-radio-box input[type="radio"]:checked + .sticker-label .sticker-number {
                    color: #155724;
                    font-weight: 700;
                }

                .sticker-radio-box .sticker-number {
                    font-size: 0.9rem;
                    font-weight: 600;
                    color: #495057;
                    font-family: 'Courier New', monospace;
                }

                .sticker-radio-box .sticker-icon {
                    font-size: 1.2rem;
                    color: #6c757d;
                    margin-bottom: 4px;
                }

                .sticker-radio-box input[type="radio"]:checked + .sticker-label .sticker-icon {
                    color: #28a745;
                }

                @keyframes stickerPulse {
                    0% { transform: scale(1); }
                    50% { transform: scale(1.05); }
                    100% { transform: scale(1); }
                }
                </style>
            `;
            
            // Remove any existing sticker modal
            const existingModal = document.getElementById('stickerAssignmentModal');
            if (existingModal) {
                const modalInstance = bootstrap.Modal.getInstance(existingModal);
                if (modalInstance) {
                    modalInstance.dispose();
                }
                existingModal.remove();
            }
            
            // Create and show the sticker assignment modal
            const modalContainer = document.createElement('div');
            modalContainer.innerHTML = modalHtml;
            document.body.appendChild(modalContainer.firstElementChild);
            
            // Also append the style element if it exists
            const styleEl = modalContainer.querySelector('style');
            if (styleEl) {
                document.body.appendChild(styleEl);
            }
            
            // Initialize and show the modal
            const modal = new bootstrap.Modal(document.getElementById('stickerAssignmentModal'));
            modal.show();
            
            // Load available stickers after modal is shown - pass applicationId to fetch applicant type
            setTimeout(() => {
                loadAvailableStickersForLayout(applicationId);
            }, 300);
        };
        
        // Layout Sticker Grid Variables
        let layoutAvailableStickers = [];
        let layoutCurrentPage = 0;
        const layoutStickersPerPage = 16; // 4x4 grid
        
        /**
         * Load available pre-assigned stickers into the grid (for layout modal)
         * Now filters by applicant type based on the vehicle pass application
         * @param {number|null} applicationId - Optional application ID to fetch applicant type
         */
        function loadAvailableStickersForLayout(applicationId = null) {
            const gridElement = document.getElementById('sticker-grid-layout');
            const loadingElement = document.getElementById('sticker-loading-layout');
            const gridContainer = document.getElementById('sticker-grid-container-layout');
            const noStickersWarning = document.getElementById('no-stickers-warning-layout');
            const availableCountSpan = document.getElementById('available-count-layout');
            const assignBtn = document.getElementById('assign-sticker-btn-layout');
            const selectedDisplay = document.getElementById('selected-sticker-display-layout');
            
            if (!loadingElement) {
                console.error('Required elements not found for sticker loading');
                return;
            }
            
            // Reset state
            layoutAvailableStickers = [];
            layoutCurrentPage = 0;
            if (selectedDisplay) selectedDisplay.style.display = 'none';
            
            // Show loading, hide grid
            loadingElement.style.display = 'block';
            loadingElement.innerHTML = `
                <div class="spinner-border spinner-border-sm text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <small class="d-block text-muted mt-2">Loading stickers for applicant type...</small>
            `;
            if (gridContainer) gridContainer.style.display = 'none';
            if (noStickersWarning) noStickersWarning.style.display = 'none';
            if (assignBtn) assignBtn.disabled = true;
            
            // First, fetch the applicant type from the application if we have an ID and don't have the type yet
            const fetchApplicantType = new Promise((resolve) => {
                if (layoutCurrentApplicantType) {
                    console.log('[PRE-ASSIGNED] Using provided applicant type:', layoutCurrentApplicantType);
                    resolve(layoutCurrentApplicantType);
                } else if (applicationId) {
                    console.log('[PRE-ASSIGNED] Fetching applicant type for application:', applicationId);
                    // Fetch application details to get applicant type
                    fetch(window.adminBaseURL + 'sticker-numbers/application-details/' + applicationId, {
                        method: 'GET',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    })
                    .then(response => response.json())
                    .then(appData => {
                        if (appData.success && appData.data) {
                            // Determine applicant type from email domain
                            const email = appData.data.email || '';
                            let detectedType = 'visitor'; // Default
                            
                            if (email.toLowerCase().endsWith('@my.cspc.edu.ph')) {
                                detectedType = 'student';
                            } else if (email.toLowerCase().endsWith('@cspc.edu.ph')) {
                                detectedType = 'employee';
                            }
                            
                            console.log('[PRE-ASSIGNED] Detected applicant type from email:', email, '->', detectedType);
                            layoutCurrentApplicantType = detectedType;
                            resolve(detectedType);
                        } else {
                            console.warn('[PRE-ASSIGNED] Could not determine applicant type, defaulting to all');
                            resolve(null);
                        }
                    })
                    .catch(error => {
                        console.error('[PRE-ASSIGNED] Error fetching application details:', error);
                        resolve(null);
                    });
                } else {
                    console.log('[PRE-ASSIGNED] No applicant type specified, showing all available stickers');
                    resolve(null);
                }
            });
            
            // After getting applicant type, fetch filtered stickers
            fetchApplicantType.then(applicantType => {
                // Build URL with applicant_type filter
                let url = window.adminBaseURL + 'sticker-numbers/pre-assigned?status=available';
                if (applicantType) {
                    url += '&applicant_type=' + encodeURIComponent(applicantType);
                    console.log('[PRE-ASSIGNED] Filtering by applicant type:', applicantType);
                }
                
                // Update loading message
                if (loadingElement) {
                    loadingElement.innerHTML = `
                        <div class="spinner-border spinner-border-sm text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <small class="d-block text-muted mt-2">Loading ${applicantType ? applicantType.toUpperCase() : ''} stickers...</small>
                    `;
                }
                
                // Fetch available pre-assigned stickers (filtered by applicant type)
                return fetch(url, {
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });
            })
            .then(response => response.json())
            .then(data => {
                // Hide loading
                loadingElement.style.display = 'none';
                
                console.log('[PRE-ASSIGNED] Received sticker data:', data);
                
                if (data.success && data.stickers && data.stickers.length > 0) {
                    // Filter only available stickers (double-check since we already filter on server)
                    layoutAvailableStickers = data.stickers.filter(s => s.status === 'available');
                    
                    console.log('[PRE-ASSIGNED] Available stickers after filtering:', layoutAvailableStickers.length);
                    
                    // Update count and show grid
                    const typeLabel = layoutCurrentApplicantType ? ` (${layoutCurrentApplicantType.toUpperCase()} pool)` : '';
                    if (availableCountSpan) availableCountSpan.innerHTML = `${layoutAvailableStickers.length}${typeLabel}`;
                    if (gridContainer) gridContainer.style.display = 'block';
                    
                    if (layoutAvailableStickers.length === 0) {
                        if (noStickersWarning) {
                            noStickersWarning.innerHTML = `
                                <i class="mdi mdi-alert"></i> 
                                <strong>No ${layoutCurrentApplicantType ? layoutCurrentApplicantType.toUpperCase() : ''} stickers available!</strong>
                                <p class="mb-0 small">Please add more ${layoutCurrentApplicantType || ''} stickers to the inventory from the Sticker Numbers Management page.</p>
                            `;
                            noStickersWarning.style.display = 'block';
                        }
                        if (assignBtn) assignBtn.disabled = true;
                    } else {
                        // Render the grid
                        renderStickerGridLayout();
                    }
                } else {
                    // No stickers available for this type
                    if (gridContainer) gridContainer.style.display = 'block';
                    if (noStickersWarning) {
                        noStickersWarning.innerHTML = `
                            <i class="mdi mdi-alert"></i> 
                            <strong>No ${layoutCurrentApplicantType ? layoutCurrentApplicantType.toUpperCase() : ''} stickers available!</strong>
                            <p class="mb-0 small">Please add more ${layoutCurrentApplicantType || ''} stickers to the inventory from the Sticker Numbers Management page.</p>
                        `;
                        noStickersWarning.style.display = 'block';
                    }
                    if (availableCountSpan) availableCountSpan.textContent = '0';
                    if (gridElement) gridElement.innerHTML = '';
                    if (assignBtn) assignBtn.disabled = true;
                }
            })
            .catch(error => {
                console.error('Error loading stickers:', error);
                loadingElement.style.display = 'none';
                if (gridContainer) gridContainer.style.display = 'block';
                showToast('Failed to load available stickers', 'error');
            });
        }
        
        /**
         * Render the sticker grid for current page (layout modal)
         */
        function renderStickerGridLayout() {
            const gridElement = document.getElementById('sticker-grid-layout');
            if (!gridElement) return;
            
            const totalPages = Math.ceil(layoutAvailableStickers.length / layoutStickersPerPage);
            const startIndex = layoutCurrentPage * layoutStickersPerPage;
            const endIndex = Math.min(startIndex + layoutStickersPerPage, layoutAvailableStickers.length);
            const pageStickers = layoutAvailableStickers.slice(startIndex, endIndex);
            
            // Update pagination
            const pageIndicator = document.getElementById('page-indicator-layout');
            const prevBtn = document.getElementById('prev-page-btn-layout');
            const nextBtn = document.getElementById('next-page-btn-layout');
            
            if (pageIndicator) pageIndicator.textContent = `${layoutCurrentPage + 1}/${totalPages}`;
            if (prevBtn) prevBtn.disabled = layoutCurrentPage === 0;
            if (nextBtn) nextBtn.disabled = layoutCurrentPage >= totalPages - 1;
            
            // Build grid HTML
            let gridHtml = '';
            pageStickers.forEach((sticker, index) => {
                gridHtml += `
                    <div class="col-3">
                        <label class="sticker-radio-box w-100">
                            <input type="radio" name="sticker-selection-layout" value="${sticker.id}" 
                                   data-sticker-number="${sticker.sticker_number}"
                                   onchange="onStickerSelectedLayout(this)">
                            <div class="sticker-label">
                                <i class="mdi mdi-sticker sticker-icon"></i>
                                <span class="sticker-number">${sticker.sticker_number}</span>
                            </div>
                        </label>
                    </div>
                `;
            });
            
            gridElement.innerHTML = gridHtml;
        }
        
        /**
         * Change sticker page (layout modal)
         */
        window.changeStickerPageLayout = function(direction) {
            const totalPages = Math.ceil(layoutAvailableStickers.length / layoutStickersPerPage);
            const newPage = layoutCurrentPage + direction;
            
            if (newPage >= 0 && newPage < totalPages) {
                layoutCurrentPage = newPage;
                renderStickerGridLayout();
            }
        };
        
        /**
         * Handle sticker selection (layout modal)
         */
        window.onStickerSelectedLayout = function(radio) {
            const stickerNumber = radio.dataset.stickerNumber;
            const selectedDisplay = document.getElementById('selected-sticker-display-layout');
            const selectedNumberSpan = document.getElementById('selected-sticker-number-layout');
            const assignBtn = document.getElementById('assign-sticker-btn-layout');
            
            // Show selected sticker
            if (selectedNumberSpan) selectedNumberSpan.textContent = stickerNumber;
            if (selectedDisplay) selectedDisplay.style.display = 'block';
            if (assignBtn) assignBtn.disabled = false;
        };
        
        /**
         * Process pre-assigned sticker assignment from layout modal
         * Supports BOTH new assignment AND edit mode (when consent is granted)
         * @param {number} applicationId - Vehicle pass application ID
         */
        window.processPreAssignedStickerFromLayout = function(applicationId) {
            const selectedRadio = document.querySelector('input[name="sticker-selection-layout"]:checked');
            
            // Validate selection
            if (!selectedRadio) {
                showToast('Please select a sticker number', 'warning');
                return;
            }
            
            const selectedStickerId = selectedRadio.value;
            const stickerNumber = selectedRadio.dataset.stickerNumber;
            
            console.log('🎫 Processing pre-assigned sticker:', { applicationId, selectedStickerId, stickerNumber });
            
            // ========================================
            // DETECT EDIT MODE: Check if current-sticker-display is visible
            // If visible, we are EDITING an existing sticker assignment
            // ========================================
            const currentStickerDisplay = document.querySelector('#stickerAssignmentModal .alert-warning');
            const isEditMode = currentStickerDisplay && 
                              currentStickerDisplay.innerHTML && 
                              currentStickerDisplay.innerHTML.includes('Current Sticker:');
            
            console.log('🔧 [STICKER-EDIT] Edit mode detected:', isEditMode);
            
            // Show loading state
            const submitBtn = document.getElementById('assign-sticker-btn-layout');
            const originalBtnText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin me-1"></i> Processing...';
            
            showToast(isEditMode ? 'Updating sticker...' : 'Assigning sticker...', 'info');
            
            // ========================================
            // CHOOSE ENDPOINT BASED ON EDIT MODE
            // Edit mode: Use /edit-sticker endpoint with new_sticker_number
            // New assignment: Use /assign-pre-assigned endpoint with sticker_id
            // ========================================
            let endpoint, bodyParams;
            
            if (isEditMode) {
                // EDIT MODE: Update existing sticker using edit-sticker endpoint
                endpoint = window.adminBaseURL + 'sticker-numbers/edit-sticker';
                bodyParams = new URLSearchParams({
                    vehicle_pass_id: applicationId,
                    new_sticker_number: stickerNumber  // Use sticker NUMBER, not ID
                });
                console.log('🔧 [STICKER-EDIT] Using edit-sticker endpoint with new_sticker_number:', stickerNumber);
            } else {
                // NEW ASSIGNMENT: Use assign-pre-assigned endpoint
                endpoint = window.adminBaseURL + 'sticker-numbers/assign-pre-assigned';
                bodyParams = new URLSearchParams({
                    vehicle_pass_id: applicationId,
                    sticker_id: selectedStickerId
                });
                console.log('🎫 [STICKER-ASSIGN] Using assign-pre-assigned endpoint with sticker_id:', selectedStickerId);
            }
            
            // Send request to appropriate endpoint
            fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: bodyParams
            })
            .then(response => response.json())
            .then(data => {
                // Restore button state
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
                
                if (data.success) {
                    const successMsg = isEditMode 
                        ? 'Sticker updated to ' + stickerNumber + ' successfully!'
                        : 'Sticker ' + stickerNumber + ' assigned successfully!';
                    showToast(data.message || successMsg, 'success');
                    
                    // Close the sticker assignment modal
                    const modal = bootstrap.Modal.getInstance(document.getElementById('stickerAssignmentModal'));
                    if (modal) {
                        modal.hide();
                    }
                    
                    // Clean up and close parent modals
                    setTimeout(() => {
                        const modalElement = document.getElementById('stickerAssignmentModal');
                        if (modalElement) {
                            modalElement.remove();
                        }
                        
                        // Close the parent Vehicle Pass Details modal
                        const parentModalIds = ['qrApplicationModal', 'qrApplicationModalDynamic', 'vehiclePassModal', 'vehiclePassDetailsModal'];
                        parentModalIds.forEach(modalId => {
                            const parentModal = document.getElementById(modalId);
                            if (parentModal) {
                                console.log('🧹 Closing parent modal:', modalId);
                                const parentModalInstance = bootstrap.Modal.getInstance(parentModal);
                                if (parentModalInstance) {
                                    parentModalInstance.hide();
                                }
                                setTimeout(() => {
                                    if (parentModal.parentNode) {
                                        parentModal.remove();
                                    }
                                }, 300);
                            }
                        });
                        
                        // Clean up orphaned backdrops
                        document.querySelectorAll('.modal-backdrop').forEach(backdrop => {
                            backdrop.remove();
                        });
                        document.body.classList.remove('modal-open');
                        document.body.style.removeProperty('overflow');
                        document.body.style.removeProperty('padding-right');
                        
                        console.log('✅ Sticker ' + (isEditMode ? 'updated' : 'assigned') + ' and modals closed successfully');
                    }, 300);
                    
                } else {
                    showToast(data.message || 'Failed to ' + (isEditMode ? 'update' : 'assign') + ' sticker', 'error');
                }
            })
            .catch(error => {
                // Restore button state
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
                
                console.error('Error ' + (isEditMode ? 'updating' : 'assigning') + ' sticker:', error);
                showToast('Network error: ' + error.message, 'error');
            });
        };
        
        /**
         * Auto-generate sticker number from modal - DEPRECATED (now using pre-assigned stickers)
         * Kept for backwards compatibility
         * @param {number} applicationId - Vehicle pass application ID
         */
        window.autoGenerateStickerFromModal = function(applicationId) {
            console.log('⚠️ autoGenerateStickerFromModal is deprecated - using pre-assigned stickers now');
            showToast('Please select a sticker from the dropdown', 'info');
        };
        
        /**
         * Show sticker assignment modal for vehicle pass application (Legacy function - redirects to editStickerFromModal)
         * @param {number} applicationId - Vehicle pass application ID
         */
        window.showStickerAssignmentModal = function(applicationId) {
            console.log('🎫 showStickerAssignmentModal redirecting to editStickerFromModal');
            // Redirect to the main function with minimal params
            window.editStickerFromModal(applicationId, 'Application', 'Student', null);
        };
        
        /**
         * Process sticker assignment - LEGACY (redirects to pre-assigned sticker function)
         * @param {number} applicationId - Vehicle pass application ID
         */
        window.processStickerAssignment = function(applicationId) {
            console.log('⚠️ processStickerAssignment redirecting to processPreAssignedStickerFromLayout');
            window.processPreAssignedStickerFromLayout(applicationId);
        };
        
        /**
         * Show completed order information modal with DETAILED purchase information
         * @param {Object} order - Full order object with items and customer info
         */
        window.showCompletedOrderInfoModal = function(order) {
            console.log('📦 [COMPLETED-INFO] Showing enhanced completed order information modal', order);
            
            // ========================================
            // EXTRACT AND FORMAT ALL ORDER DATA
            // ========================================
            
            // Completion timestamps
            const completedAt = order.completed_at || order.updated_at || order.date_completed;
            const completedDate = completedAt ? new Date(completedAt).toLocaleString('en-US', {
                month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit', hour12: true
            }) : 'N/A';
            
            const createdAt = order.created_at ? new Date(order.created_at).toLocaleString('en-US', {
                month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit', hour12: true
            }) : 'N/A';
            
            const paymentCompletedAt = order.payment_completed_at ? new Date(order.payment_completed_at).toLocaleString('en-US', {
                month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit', hour12: true
            }) : completedDate;
            
            // Customer information
            const customerName = order.student_name || 
                                `${order.customer_first_name || ''} ${order.customer_middle_name || ''} ${order.customer_last_name || ''}`.trim() ||
                                order.customer_name ||
                                'N/A';
            
            const studentIdNumber = order.student_id_number || order.customer_student_id || order.student_id || 'N/A';
            const customerEmail = order.email || order.customer_email || 'N/A';
            const customerPhone = order.phone || order.customer_phone || 'N/A';
            const customerAddress = order.address || order.customer_address || 'N/A';
            
            // Student photo URL
            const studentPhotoUrl = order.student_photo_url || 
                                   order.profile_photo || 
                                   order.photo || 
                                   order.google_photo || 
                                   `${window.location.origin}/assets/images/default-avatar.png`;
            
            // Payment and order details
            const orNumber = order.or_number || order.official_receipt_number || 'N/A';
            const paymentMethod = order.payment_method || 'Cash';
            const pickupLocation = order.pickup_location || 'CSPC - Production and Auxiliary Services';
            const orderType = order.order_type || 'buy_now';
            
            // Return eligibility
            const isReturnable = parseInt(order.is_returnable || 0) === 1;
            const returnDeadline = order.return_deadline ? new Date(order.return_deadline).toLocaleString('en-US', {
                month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit', hour12: true
            }) : null;
            const returnEligible = isReturnable && returnDeadline && new Date(returnDeadline) > new Date();
            
            // Admin checkout tracking
            const createdViaAdmin = parseInt(order.created_via_admin_checkout || 0) === 1;
            const adminCheckoutBy = order.admin_checkout_by || null;
            const adminCheckoutAt = order.admin_checkout_at ? new Date(order.admin_checkout_at).toLocaleString('en-US', {
                month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit', hour12: true
            }) : null;
            
            console.log('📦 [COMPLETED-INFO] Formatted data:', {
                customerName, studentIdNumber, customerEmail, customerPhone,
                orNumber, paymentMethod, pickupLocation, completedDate, createdAt,
                returnEligible, returnDeadline, createdViaAdmin
            });
            
            // ========================================
            // BUILD DETAILED ITEMS HTML
            // ========================================
            
            let itemsHtml = '';
            if (order.items && order.items.length > 0) {
                console.log('📦 [COMPLETED-INFO] Processing', order.items.length, 'items');
                
                itemsHtml = order.items.map((item, index) => {
                    const subtotal = item.subtotal || (parseFloat(item.price || 0) * parseInt(item.quantity || 0));
                    
                    // Parse variations
                    let variationsHtml = '';
                    if (item.variations || item.selected_variations) {
                        const variations = item.variations || item.selected_variations;
                        if (typeof variations === 'string') {
                            variationsHtml = `<small class="badge bg-info me-1">${variations}</small>`;
                        } else if (Array.isArray(variations)) {
                            variationsHtml = variations.map(v => {
                                const label = v.variation_name || v.name || '';
                                const value = v.option_name || v.value || '';
                                return `<span class="badge bg-info me-1">${label}: ${value}</span>`;
                            }).join('');
                        }
                    }
                    
                    // Product image
                    const imageFile = item.image_url || item.image || item.product_image;
                    const imageUrl = imageFile ? 
                        `${window.location.origin}/product-image/${imageFile}` : 
                        `${window.location.origin}/product-image/placeholder.jpg`;
                    
                    // Product description
                    const description = item.description || item.product_description || '';
                    const descriptionHtml = description ? 
                        `<small class="text-muted d-block mt-1" style="font-size: 0.85rem;">${description.substring(0, 100)}${description.length > 100 ? '...' : ''}</small>` : '';
                    
                    return `
                        <div class="card mb-3 border-0 shadow-sm">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <!-- Product Image -->
                                    <div class="col-auto">
                                        <img src="${imageUrl}" 
                                             alt="${item.product_name || 'Product'}" 
                                             class="rounded" 
                                             style="width: 80px; height: 80px; object-fit: cover; border: 2px solid #e9ecef;"
                                             onerror="this.src='${window.location.origin}/assets/images/placeholder-product.png'">
                                    </div>
                                    
                                    <!-- Product Details -->
                                    <div class="col">
                                        <h6 class="mb-1">${item.product_name || 'Unknown Product'}</h6>
                                        ${variationsHtml ? `<div class="mb-1">${variationsHtml}</div>` : ''}
                                        ${descriptionHtml}
                                        <div class="mt-2">
                                            <span class="badge bg-light text-dark border">Qty: ${item.quantity || 0}</span>
                                            <span class="badge bg-light text-dark border ms-1">₱${parseFloat(item.price || 0).toFixed(2)} each</span>
                                            ${item.category_name ? `<span class="badge bg-secondary ms-1">${item.category_name}</span>` : ''}
                                        </div>
                                    </div>
                                    
                                    <!-- Subtotal -->
                                    <div class="col-auto text-end">
                                        <h5 class="mb-0 text-success">₱${parseFloat(subtotal).toFixed(2)}</h5>
                                        <small class="text-muted">Subtotal</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                }).join('');
            } else {
                console.warn('⚠️ [COMPLETED-INFO] No items found in order object!');
                itemsHtml = '<div class="alert alert-warning">No items information available</div>';
            }
            
            // ========================================
            // BUILD ENHANCED MODAL HTML
            // ========================================
            
            const modalHtml = `
                <div class="modal fade" id="completedOrderInfoModal" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-xl" style="max-width: 1100px;">
                        <div class="modal-content">
                            <!-- Compact Header -->
                            <div class="modal-header text-white py-2" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
                                <div>
                                    <h6 class="modal-title mb-0">
                                        <i class="mdi mdi-check-circle me-1"></i>
                                        Order Completed
                                    </h6>
                                    <small style="opacity: 0.9; font-size: 0.75rem;">Order #${order.order_number} • OR #${orNumber} • ${completedDate}</small>
                                </div>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            
                            <!-- Compact Modal Body -->
                            <div class="modal-body p-3" style="background: #f8f9fa;">
                                <div class="row g-3">
                                    <!-- Left Column: Customer & Order Info -->
                                    <div class="col-lg-5">
                                        <!-- Customer Information Card -->
                                        <div class="card border-0 shadow-sm mb-2">
                                            <div class="card-header bg-white border-bottom py-2">
                                                <h6 class="mb-0" style="font-size: 0.9rem;"><i class="mdi mdi-account me-1 text-primary"></i>Customer</h6>
                                            </div>
                                            <div class="card-body p-2">
                                                <div class="d-flex align-items-center mb-2 pb-2 border-bottom">
                                                    <img src="${studentPhotoUrl}" 
                                                         alt="${customerName}" 
                                                         class="rounded-circle me-2" 
                                                         style="width: 50px; height: 50px; object-fit: cover; border: 2px solid #e9ecef;"
                                                         onerror="this.src='${window.location.origin}/assets/images/default-avatar.png'">
                                                    <div>
                                                        <div class="fw-bold" style="font-size: 0.9rem;">${customerName}</div>
                                                        <small class="text-muted" style="font-size: 0.75rem;">${studentIdNumber}</small>
                                                    </div>
                                                </div>
                                                <div class="mb-1" style="font-size: 0.8rem;">
                                                    <small class="text-muted"><i class="mdi mdi-email me-1"></i>${customerEmail}</small>
                                                </div>
                                                <div class="mb-0" style="font-size: 0.8rem;">
                                                    <small class="text-muted"><i class="mdi mdi-phone me-1"></i>${customerPhone}</small>
                                                </div>
                                                ${customerAddress !== 'N/A' ? `
                                                <div class="mb-0 mt-1" style="font-size: 0.8rem;">
                                                    <small class="text-muted"><i class="mdi mdi-map-marker me-1"></i>${customerAddress}</small>
                                                </div>
                                                ` : ''}
                                            </div>
                                        </div>
                                        
                                        <!-- Payment Details Card -->
                                        <div class="card border-0 shadow-sm mb-2">
                                            <div class="card-header bg-white border-bottom py-2">
                                                <h6 class="mb-0" style="font-size: 0.9rem;"><i class="mdi mdi-cash-multiple me-1 text-success"></i>Payment</h6>
                                            </div>
                                            <div class="card-body p-2">
                                                <div class="row g-2 mb-2">
                                                    <div class="col-6">
                                                        <small class="text-muted d-block" style="font-size: 0.7rem;">OR Number</small>
                                                        <div class="text-primary fw-bold" style="font-size: 1.1rem;">${orNumber}</div>
                                                    </div>
                                                    <div class="col-6 text-end">
                                                        <small class="text-muted d-block" style="font-size: 0.7rem;">Total</small>
                                                        <div class="text-success fw-bold" style="font-size: 1.1rem;">₱${parseFloat(order.total_amount || 0).toFixed(2)}</div>
                                                    </div>
                                                </div>
                                                <hr class="my-1">
                                                <div class="d-flex justify-content-between mb-1" style="font-size: 0.8rem;">
                                                    <small class="text-muted">Method:</small>
                                                    <strong>${paymentMethod.toUpperCase()}</strong>
                                                </div>
                                                <div class="d-flex justify-content-between" style="font-size: 0.8rem;">
                                                    <small class="text-muted">Completed:</small>
                                                    <strong style="font-size: 0.75rem;">${paymentCompletedAt}</strong>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Order Timeline Card -->
                                        <div class="card border-0 shadow-sm mb-2">
                                            <div class="card-header bg-white border-bottom py-2">
                                                <h6 class="mb-0" style="font-size: 0.9rem;"><i class="mdi mdi-clock-outline me-1 text-info"></i>Timeline</h6>
                                            </div>
                                            <div class="card-body p-2">
                                                <div class="timeline-vertical">
                                                    <div class="d-flex align-items-start mb-2">
                                                        <div class="timeline-icon bg-primary text-white rounded-circle" style="width: 24px; height: 24px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                                            <i class="mdi mdi-cart" style="font-size: 12px;"></i>
                                                        </div>
                                                        <div class="ms-2">
                                                            <small class="text-muted d-block" style="font-size: 0.7rem;">Created</small>
                                                            <strong style="font-size: 0.8rem;">${createdAt}</strong>
                                                        </div>
                                                    </div>
                                                    <div class="d-flex align-items-start mb-2">
                                                        <div class="timeline-icon bg-success text-white rounded-circle" style="width: 24px; height: 24px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                                            <i class="mdi mdi-check" style="font-size: 12px;"></i>
                                                        </div>
                                                        <div class="ms-2">
                                                            <small class="text-muted d-block" style="font-size: 0.7rem;">Completed</small>
                                                            <strong style="font-size: 0.8rem;">${paymentCompletedAt}</strong>
                                                        </div>
                                                    </div>
                                                    ${createdViaAdmin && adminCheckoutAt ? `
                                                    <div class="d-flex align-items-start mb-0">
                                                        <div class="timeline-icon bg-warning text-white rounded-circle" style="width: 24px; height: 24px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                                            <i class="mdi mdi-account-star" style="font-size: 12px;"></i>
                                                        </div>
                                                        <div class="ms-2">
                                                            <small class="text-muted d-block" style="font-size: 0.7rem;">Admin Processed</small>
                                                            <strong style="font-size: 0.8rem;">${adminCheckoutAt}</strong>
                                                        </div>
                                                    </div>
                                                    ` : ''}
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Additional Info Card -->
                                        <div class="card border-0 shadow-sm">
                                            <div class="card-header bg-white border-bottom py-2">
                                                <h6 class="mb-0" style="font-size: 0.9rem;"><i class="mdi mdi-information me-1 text-warning"></i>Info</h6>
                                            </div>
                                            <div class="card-body p-2">
                                                <div class="d-flex justify-content-between mb-1" style="font-size: 0.8rem;">
                                                    <small class="text-muted">Pickup:</small>
                                                    <strong>${pickupLocation}</strong>
                                                </div>
                                                <div class="d-flex justify-content-between mb-1" style="font-size: 0.8rem;">
                                                    <small class="text-muted">Type:</small>
                                                    <strong>${orderType === 'buy_now' ? 'Buy Now' : orderType.toUpperCase()}</strong>
                                                </div>
                                                ${returnEligible ? `
                                                <div class="alert alert-info mb-0 mt-1 py-1 px-2">
                                                    <small style="font-size: 0.75rem;">
                                                        <i class="mdi mdi-arrow-u-left-top me-1"></i>
                                                        <strong>Return Until:</strong> ${returnDeadline}
                                                    </small>
                                                </div>
                                                ` : ''}
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Right Column: Items Ordered -->
                                    <div class="col-lg-7">
                                        <div class="card border-0 shadow-sm">
                                            <div class="card-header bg-white border-bottom py-2">
                                                <h6 class="mb-0" style="font-size: 0.9rem;"><i class="mdi mdi-cart me-1 text-primary"></i>Items Ordered (${order.items ? order.items.length : 0})</h6>
                                            </div>
                                            <div class="card-body p-2" style="max-height: 450px; overflow-y: auto;">
                                                ${itemsHtml}
                                                
                                                <!-- Total Summary -->
                                                <div class="card bg-light border-0 mt-2">
                                                    <div class="card-body p-2">
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <div>
                                                                <div class="fw-bold" style="font-size: 1rem;">Total Amount Paid</div>
                                                                <small class="text-muted" style="font-size: 0.75rem;">OR #${orNumber}</small>
                                                            </div>
                                                            <h4 class="mb-0 text-success"><strong>₱${parseFloat(order.total_amount || 0).toFixed(2)}</strong></h4>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Compact Modal Footer -->
                            <div class="modal-footer bg-white border-top py-2">
                                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">
                                    <i class="mdi mdi-close me-1"></i>Close
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            // Remove existing modal
            const existingModal = document.getElementById('completedOrderInfoModal');
            if (existingModal) {
                const modalInstance = bootstrap.Modal.getInstance(existingModal);
                if (modalInstance) modalInstance.dispose();
                existingModal.remove();
            }
            
            // Create and show modal
            const modalContainer = document.createElement('div');
            modalContainer.innerHTML = modalHtml;
            document.body.appendChild(modalContainer.firstElementChild);
            
            const modal = new bootstrap.Modal(document.getElementById('completedOrderInfoModal'));
            modal.show();
            
            // Cleanup on hide
            document.getElementById('completedOrderInfoModal').addEventListener('hidden.bs.modal', function() {
                const modalInstance = bootstrap.Modal.getInstance(this);
                if (modalInstance) modalInstance.dispose();
                this.remove();
            });
            
            showToast('Detailed order information displayed', 'info');
        };
        
        /**
         * Show Vehicle Pass Details Modal (from QR Scanner)
         * @param {Object} vehiclePass - Vehicle pass data from QR scan
         */
        window.showVehiclePassQRModal = function(vehiclePass) {
            console.log('🚗 [VP-QR-MODAL] Displaying vehicle pass from QR scan:', vehiclePass);
            
            // Check if requires OR number (payment pending)
            const requiresPayment = vehiclePass.requires_or_number || 
                                   (vehiclePass.approval_stage === 'partially_approved' && !vehiclePass.or_number);
            
            const paymentCompleted = vehiclePass.payment_completed || 
                                    (vehiclePass.or_number && vehiclePass.payment_completed_at);
            
            // Format price
            const price = parseFloat(vehiclePass.price || 0);
            const formattedPrice = '₱' + price.toFixed(2);
            
            // Status badge
            const statusBadges = {
                'valid': '<span class="badge bg-success">Valid</span>',
                'pending': '<span class="badge bg-warning">Pending</span>',
                'approved': '<span class="badge bg-success">Approved</span>',
                'expired': '<span class="badge bg-dark">Expired</span>',
                'inactive': '<span class="badge bg-secondary">Inactive</span>',
                'rejected': '<span class="badge bg-danger">Rejected</span>'
            };
            const statusBadge = statusBadges[vehiclePass.status] || `<span class="badge bg-secondary">${vehiclePass.status}</span>`;
            
            const modalHtml = `
                <div class="modal fade" id="vehiclePassQRModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
                    <div class="modal-dialog modal-lg modal-dialog-centered">
                        <div class="modal-content">
                            <!-- Header -->
                            <div class="modal-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                <div>
                                    <h4 class="modal-title text-white mb-1">
                                        <i class="mdi mdi-car me-2"></i>Vehicle Pass Scanned
                                    </h4>
                                    <p class="mb-0 text-white-50 small">Application #${vehiclePass.application_id || 'N/A'}</p>
                                </div>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            
                            <!-- Body -->
                            <div class="modal-body">
                                <!-- Status Alert -->
                                <div class="alert ${requiresPayment ? 'alert-warning' : (paymentCompleted ? 'alert-info' : 'alert-success')} mb-4">
                                    <div class="d-flex align-items-center">
                                        <i class="mdi ${requiresPayment ? 'mdi-cash-clock' : (paymentCompleted ? 'mdi-check-circle' : 'mdi-information')} me-2" style="font-size: 24px;"></i>
                                        <div class="flex-grow-1">
                                            <strong>${requiresPayment ? 'Payment Required' : (paymentCompleted ? 'Payment Completed' : 'Status')}</strong>
                                            <p class="mb-0 small mt-1">${vehiclePass.message || (requiresPayment ? 'This vehicle pass requires payment processing' : 'Vehicle pass information')}</p>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Vehicle Pass Details -->
                                <div class="row g-3 mb-4">
                                    <div class="col-md-6">
                                        <div class="card bg-light border-0 h-100">
                                            <div class="card-body">
                                                <div class="text-muted small mb-1"><i class="mdi mdi-account me-1"></i>Member Name</div>
                                                <div class="fw-bold">${vehiclePass.student_name || 'N/A'}</div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="card bg-light border-0 h-100">
                                            <div class="card-body">
                                                <div class="text-muted small mb-1"><i class="mdi mdi-flag me-1"></i>Status</div>
                                                <div>${statusBadge}</div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="card bg-light border-0 h-100">
                                            <div class="card-body">
                                                <div class="text-muted small mb-1"><i class="mdi mdi-card-account-details me-1"></i>Plate Number</div>
                                                <div class="fw-bold text-primary" style="font-size: 1.1rem; letter-spacing: 1px;">${vehiclePass.plate_number || 'N/A'}</div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="card bg-light border-0 h-100">
                                            <div class="card-body">
                                                <div class="text-muted small mb-1"><i class="mdi mdi-car me-1"></i>Vehicle</div>
                                                <div class="fw-bold">${vehiclePass.vehicle_info || 'N/A'}</div>
                                            </div>
                                        </div>
                                    </div>
                                    ${vehiclePass.sticker_number ? `
                                    <div class="col-md-6">
                                        <div class="card bg-success text-white border-0 h-100">
                                            <div class="card-body">
                                                <div class="small mb-1"><i class="mdi mdi-sticker me-1"></i>Sticker Number</div>
                                                <div class="fw-bold" style="font-size: 1.1rem; letter-spacing: 1px;">${vehiclePass.sticker_number}</div>
                                            </div>
                                        </div>
                                    </div>
                                    ` : ''}
                                    <div class="col-md-6">
                                        <div class="card ${requiresPayment ? 'bg-warning' : 'bg-primary'} text-white border-0 h-100">
                                            <div class="card-body">
                                                <div class="small mb-1"><i class="mdi mdi-cash me-1"></i>Amount</div>
                                                <div class="fw-bold" style="font-size: 1.3rem;">${formattedPrice}</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                ${paymentCompleted ? `
                                <!-- Payment Info -->
                                <div class="alert alert-success">
                                    <div class="d-flex align-items-center">
                                        <i class="mdi mdi-check-circle me-2" style="font-size: 24px;"></i>
                                        <div>
                                            <strong>Payment Completed</strong>
                                            <p class="mb-0 small">OR Number: <strong>${vehiclePass.or_number}</strong></p>
                                        </div>
                                    </div>
                                </div>
                                ` : ''}
                            </div>
                            
                            <!-- Footer -->
                            <div class="modal-footer bg-light">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                    <i class="mdi mdi-close me-2"></i>Close
                                </button>
                                ${requiresPayment ? `
                                <button type="button" class="btn btn-success" onclick="sendVehiclePassToCashier(${vehiclePass.application_id}, '${vehiclePass.student_name}', '${vehiclePass.plate_number}', ${price})">
                                    <i class="mdi mdi-send me-2"></i>Send to Cashier
                                </button>
                                ` : ''}
                                <button type="button" class="btn btn-primary" onclick="window.location.href='${window.baseURL}admin/vehicle-passes/view/${vehiclePass.application_id}'">
                                    <i class="mdi mdi-eye me-2"></i>View Full Details
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            // Remove existing modal
            const existingModal = document.getElementById('vehiclePassQRModal');
            if (existingModal) {
                const modalInstance = bootstrap.Modal.getInstance(existingModal);
                if (modalInstance) modalInstance.dispose();
                existingModal.remove();
            }
            
            // Create and show modal
            const modalContainer = document.createElement('div');
            modalContainer.innerHTML = modalHtml;
            document.body.appendChild(modalContainer.firstElementChild);
            
            const modal = new bootstrap.Modal(document.getElementById('vehiclePassQRModal'));
            modal.show();
            
            // Cleanup on hide
            document.getElementById('vehiclePassQRModal').addEventListener('hidden.bs.modal', function() {
                const modalInstance = bootstrap.Modal.getInstance(this);
                if (modalInstance) modalInstance.dispose();
                this.remove();
            });
            
            showToast('Vehicle pass scanned successfully', 'success');
        };
        
        /**
         * Send vehicle pass to cashier for payment processing
         */
        window.sendVehiclePassToCashier = function(applicationId, studentName, plateNumber, price) {
            console.log('💰 [SEND-TO-CASHIER] Sending vehicle pass to cashier:', { applicationId, studentName, plateNumber, price });
            
            // Show confirmation
            if (!confirm(`Send vehicle pass payment (${studentName} - ${plateNumber}) to cashier?\n\nAmount: ₱${price.toFixed(2)}`)) {
                return;
            }
            
            // Send to cashier endpoint
            fetch(`${window.baseURL}admin/vehicle-pass/send-to-cashier`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    application_id: applicationId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast(data.message || 'Vehicle pass sent to cashier successfully', 'success');
                    
                    // Close modal
                    const modal = bootstrap.Modal.getInstance(document.getElementById('vehiclePassQRModal'));
                    if (modal) modal.hide();
                } else {
                    showToast(data.message || 'Failed to send to cashier', 'error');
                }
            })
            .catch(error => {
                console.error('❌ [SEND-TO-CASHIER] Error:', error);
                showToast('Failed to send to cashier', 'error');
            });
        };
        
        /**
         * View document in modal - Secure document viewer
         * @param {string} documentUrl - URL of the document to view
         * @param {string} documentLabel - Label/name of the document
         */
        window.viewDocumentModal = function(documentUrl, documentLabel) {
            console.log('📄 [DOC-VIEWER] Opening document modal:', documentLabel);
            
            // Set document title
            document.getElementById('documentTitle').textContent = documentLabel || 'Document Viewer';
            
            // Show loading state
            const contentDiv = document.getElementById('documentViewerContent');
            contentDiv.innerHTML = `
                <div class="d-flex align-items-center justify-content-center" style="height: 500px;">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            `;
            
            // Get the modal element
            const modalElement = document.getElementById('documentViewerModal');
            
            // Disable keyboard on parent modal (vehicle pass modal) to prevent ESC from closing it
            const parentModals = document.querySelectorAll('.modal.show');
            const parentModalInstances = [];
            parentModals.forEach(parentModal => {
                const instance = bootstrap.Modal.getInstance(parentModal);
                if (instance && instance._config) {
                    parentModalInstances.push({
                        element: parentModal,
                        instance: instance,
                        originalKeyboard: instance._config.keyboard
                    });
                    instance._config.keyboard = false; // Disable ESC for parent modal
                }
            });
            
            // Show modal with proper backdrop configuration
            const modal = new bootstrap.Modal(modalElement, {
                backdrop: 'static', // Prevent closing by clicking backdrop
                keyboard: true,     // Allow closing with ESC key
                focus: true
            });
            modal.show();
            
            // Ensure modal and backdrop have correct z-index after showing
            setTimeout(() => {
                const modalBackdrops = document.querySelectorAll('.modal-backdrop');
                if (modalBackdrops.length > 0) {
                    // Set the latest backdrop to have proper z-index
                    const latestBackdrop = modalBackdrops[modalBackdrops.length - 1];
                    latestBackdrop.style.zIndex = '9999';
                }
                modalElement.style.zIndex = '10000';
            }, 100);
            
            // Re-enable keyboard on parent modal when document viewer is closed
            modalElement.addEventListener('hidden.bs.modal', function() {
                parentModalInstances.forEach(item => {
                    if (item.instance && item.instance._config) {
                        item.instance._config.keyboard = item.originalKeyboard; // Restore original keyboard setting
                    }
                });
            }, { once: true });
            
            // Determine if it's a PDF or image
            const isPDF = documentUrl.toLowerCase().includes('.pdf') || documentUrl.toLowerCase().includes('pdf');
            
            // Load document content
            if (isPDF) {
                // For PDFs, use an iframe or embed
                contentDiv.innerHTML = `
                    <iframe src="${documentUrl}" 
                            style="width: 100%; height: 80vh; border: none;"
                            title="${documentLabel}">
                        <p>Your browser does not support iframes. <a href="${documentUrl}" target="_blank">Click here to view the document</a>.</p>
                    </iframe>
                `;
            } else {
                // For images, use img tag with zoom capability
                contentDiv.innerHTML = `
                    <div class="p-4" style="background: #f8f9fa;">
                        <img src="${documentUrl}" 
                             alt="${documentLabel}" 
                             class="img-fluid shadow" 
                             style="max-width: 100%; height: auto; cursor: zoom-in; border-radius: 8px;"
                             onclick="this.classList.toggle('zoomed'); if(this.classList.contains('zoomed')) { this.style.transform='scale(1.5)'; this.style.cursor='zoom-out'; } else { this.style.transform='scale(1)'; this.style.cursor='zoom-in'; }">
                    </div>
                `;
                
                // Add fallback error handling after image loads
                setTimeout(() => {
                    const img = contentDiv.querySelector('img');
                    if (img) {
                        img.onerror = function() {
                            contentDiv.innerHTML = '<div class="alert alert-danger m-5"><i class="mdi mdi-alert"></i> Failed to load document</div>';
                        };
                    }
                }, 100);
            }
            
            // Set download button functionality
            const downloadBtn = document.getElementById('downloadDocumentBtn');
            downloadBtn.onclick = function() {
                console.log('📥 [DOC-VIEWER] Downloading document:', documentLabel);
                
                // Create a temporary link and trigger download
                const link = document.createElement('a');
                link.href = documentUrl;
                link.download = documentLabel || 'document';
                link.target = '_blank';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                
                showToast('Download started', 'success');
            };
            
            console.log('✅ [DOC-VIEWER] Document modal opened successfully');
        };
        
        console.log('✅ QR Scanner and Manual Entry system initialized successfully');
        
        /**
         * Lookup sticker by number and display assignment modal
         * Called when scanning a STICKER: prefixed QR code
         * @param {string} stickerNumber - Sticker number (e.g., SN00001)
         */
        window.lookupStickerModal = function(stickerNumber) {
            console.log('🎫 [STICKER-LOOKUP] Looking up sticker:', stickerNumber);
            
            showToast('Looking up sticker...', 'info');
            
            fetch(`${window.adminBaseURL}sticker-numbers/lookup?sticker_number=${encodeURIComponent(stickerNumber)}`, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(response => {
                console.log('📡 [STICKER-LOOKUP] Response received:', response.status);
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                return response.json();
            })
            .then(data => {
                console.log('📦 [STICKER-LOOKUP] Data received:', data);
                
                if (data.success) {
                    const sticker = data.sticker;
                    const pendingApplications = data.pending_applications || [];
                    
                    // Show the sticker assignment modal
                    showStickerAssignmentQRModal(sticker, pendingApplications);
                    showToast(data.message || `Sticker ${stickerNumber} found!`, 'success');
                } else {
                    showToast(data.message || `Sticker ${stickerNumber} not found`, 'error');
                }
            })
            .catch(error => {
                console.error('❌ [STICKER-LOOKUP] Error:', error);
                showToast('Error looking up sticker: ' + error.message, 'error');
            });
        };
        
        /**
         * Show sticker assignment modal from QR scan
         * @param {Object} sticker - Sticker data
         * @param {Array} pendingApplications - List of pending vehicle pass applications
         */
        function showStickerAssignmentQRModal(sticker, pendingApplications) {
            console.log('🎫 [STICKER-MODAL] Showing assignment modal for sticker:', sticker.sticker_number);
            console.log('📋 [STICKER-MODAL] Sticker applicant_type:', sticker.applicant_type);
            console.log('📋 [STICKER-MODAL] Pending applications:', pendingApplications.length);
            
            // Get sticker's designated applicant type
            const stickerApplicantType = sticker.applicant_type || null;
            const applicantTypeLabels = {
                'employee': { label: 'EMPLOYEE', color: '#f59e0b', icon: 'mdi-briefcase', bgGradient: 'linear-gradient(135deg, #f59e0b 0%, #d97706 100%)' },
                'student': { label: 'STUDENT', color: '#3b82f6', icon: 'mdi-school', bgGradient: 'linear-gradient(135deg, #3b82f6 0%, #2563eb 100%)' },
                'visitor': { label: 'VISITOR', color: '#8b5cf6', icon: 'mdi-account', bgGradient: 'linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%)' }
            };
            const typeConfig = applicantTypeLabels[stickerApplicantType] || { label: 'ANY TYPE', color: '#6c757d', icon: 'mdi-help-circle', bgGradient: 'linear-gradient(135deg, #6c757d 0%, #495057 100%)' };
            
            // Build pending applications list HTML
            let applicationsHtml = '';
            
            if (pendingApplications.length === 0) {
                // Show specific message based on whether sticker has a type
                const noAppsMessage = stickerApplicantType 
                    ? `No approved <strong>${stickerApplicantType.toUpperCase()}</strong> vehicle pass applications available for assignment. Only applications matching this sticker's designated type are shown.`
                    : 'No pending vehicle pass applications available for assignment.';
                
                applicationsHtml = `
                    <div class="alert alert-warning">
                        <i class="mdi mdi-alert-circle me-2"></i>
                        <strong>No Matching Applications</strong>
                        <p class="mb-0 mt-2 small">${noAppsMessage}</p>
                        ${stickerApplicantType ? `<p class="mb-0 mt-1 small text-muted"><i class="mdi mdi-information"></i> Tip: Use a different sticker from the correct pool, or ensure there are approved ${stickerApplicantType} applications pending sticker assignment.</p>` : ''}
                    </div>
                `;
            } else {
                applicationsHtml = `
                    <div class="mb-3">
                        <label class="form-label fw-bold">Select Application to Assign</label>
                        <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                            <table class="table table-hover table-sm">
                                <thead class="sticky-top bg-light">
                                    <tr>
                                        <th style="width: 40px;"></th>
                                        <th>Application #</th>
                                        <th>Name</th>
                                        <th>Vehicle</th>
                                        <th>Plate #</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${pendingApplications.map((app, idx) => `
                                        <tr class="cursor-pointer">
                                            <td onclick="selectApplicationForSticker(this.parentElement, ${app.id})">
                                                <input type="radio" name="sticker_application" value="${app.id}" 
                                                       class="form-check-input" id="app_${app.id}"
                                                       data-app-number="${app.application_number}"
                                                       data-student-name="${app.applicant_name || app.student_name || ''}"
                                                       data-plate-number="${app.plate_number || ''}">
                                            </td>
                                            <td onclick="selectApplicationForSticker(this.parentElement, ${app.id})"><strong>${app.application_number}</strong></td>
                                            <td onclick="selectApplicationForSticker(this.parentElement, ${app.id})">${app.applicant_name || app.student_name || 'N/A'}</td>
                                            <td onclick="selectApplicationForSticker(this.parentElement, ${app.id})">${app.vehicle_make || ''} ${app.vehicle_model || ''}</td>
                                            <td onclick="selectApplicationForSticker(this.parentElement, ${app.id})"><code>${app.plate_number || 'N/A'}</code></td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-info" onclick="event.stopPropagation(); viewApplicationDetails(${app.id})" title="View Details">
                                                    <i class="mdi mdi-eye"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Application Details Panel -->
                    <div id="application-details-panel" class="card border-0 shadow-sm mb-3" style="display: none;">
                        <div class="card-header bg-info text-white py-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <h6 class="mb-0"><i class="mdi mdi-account-details me-2"></i>Application Details</h6>
                                <button type="button" class="btn btn-sm btn-light" onclick="hideApplicationDetails()">
                                    <i class="mdi mdi-close"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body" id="application-details-content">
                            <div class="text-center py-3">
                                <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                                <small class="d-block text-muted mt-2">Loading...</small>
                            </div>
                        </div>
                    </div>
                `;
            }
            
            // Status badge for sticker
            const statusBadges = {
                'available': '<span class="badge bg-success">Available</span>',
                'assigned': '<span class="badge bg-primary">Assigned</span>',
                'returned': '<span class="badge bg-warning">Returned</span>',
                'damaged': '<span class="badge bg-danger">Damaged</span>',
                'lost': '<span class="badge bg-dark">Lost</span>'
            };
            const statusBadge = statusBadges[sticker.status] || `<span class="badge bg-secondary">${sticker.status}</span>`;
            
            // Check if sticker is already assigned
            const isAssigned = sticker.status === 'assigned' && sticker.vehicle_pass_id;
            
            const modalHtml = `
                <div class="modal fade" id="stickerQRAssignmentModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
                    <div class="modal-dialog modal-lg modal-dialog-centered">
                        <div class="modal-content">
                            <!-- Header -->
                            <div class="modal-header" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                                <div>
                                    <h4 class="modal-title text-white mb-1">
                                        <i class="mdi mdi-sticker me-2"></i>Sticker Scanned
                                    </h4>
                                    <p class="mb-0 text-white-50 small">Assign sticker to vehicle pass application</p>
                                </div>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            
                            <!-- Body -->
                            <div class="modal-body">
                                <!-- Sticker Info Card with PROMINENT TYPE INDICATOR -->
                                <div class="card border-0 mb-4" style="background: ${typeConfig.bgGradient}; overflow: hidden;">
                                    <div class="card-body text-white">
                                        <div class="row align-items-center">
                                            <div class="col-auto">
                                                <div class="bg-white rounded-circle d-flex align-items-center justify-content-center shadow" 
                                                     style="width: 70px; height: 70px; font-size: 28px; color: ${typeConfig.color};">
                                                    <i class="mdi mdi-sticker"></i>
                                                </div>
                                            </div>
                                            <div class="col">
                                                <h3 class="mb-1 text-white fw-bold" style="letter-spacing: 2px;">${sticker.sticker_number}</h3>
                                                <div class="d-flex align-items-center gap-2">
                                                    ${statusBadge}
                                                    ${sticker.created_at ? `<small class="text-white-50">Created: ${new Date(sticker.created_at).toLocaleDateString()}</small>` : ''}
                                                </div>
                                            </div>
                                            <div class="col-auto text-end">
                                                <div class="bg-white bg-opacity-25 rounded-3 px-3 py-2">
                                                    <div class="d-flex align-items-center">
                                                        <i class="mdi ${typeConfig.icon} me-2" style="font-size: 24px;"></i>
                                                        <div>
                                                            <small class="d-block text-white-50" style="font-size: 0.7rem;">DESIGNATED FOR</small>
                                                            <strong style="font-size: 1.1rem; letter-spacing: 1px;">${typeConfig.label}</strong>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Type Filtering Notice -->
                                ${stickerApplicantType ? `
                                <div class="alert alert-info py-2 mb-3 d-flex align-items-center">
                                    <i class="mdi mdi-filter-variant me-2" style="font-size: 20px;"></i>
                                    <div>
                                        <strong>Filtered by Type:</strong> 
                                        <span class="badge ms-1 px-2 py-1" style="background: ${typeConfig.bgGradient};">
                                            <i class="mdi ${typeConfig.icon} me-1"></i>${typeConfig.label}
                                        </span>
                                        <small class="d-block text-muted mt-1">Only showing GSU-approved ${stickerApplicantType} applications pending sticker assignment.</small>
                                    </div>
                                </div>
                                ` : ''}
                                
                                ${isAssigned ? `
                                    <!-- Already Assigned - Show Full Application Details -->
                                    <div class="alert alert-warning mb-3">
                                        <i class="mdi mdi-alert-circle me-2"></i>
                                        <strong>Sticker Already Assigned</strong>
                                        <p class="mb-0 small mt-1">This sticker is already assigned to a vehicle pass. To reassign, first return it to the pool.</p>
                                    </div>
                                    
                                    <!-- Assigned Application Details -->
                                    <div class="card border-0 shadow-sm mb-3">
                                        <div class="card-header bg-primary text-white py-2">
                                            <h6 class="mb-0"><i class="mdi mdi-file-document me-2"></i>Assigned Application Details</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <div class="card bg-light border-0 h-100">
                                                        <div class="card-body py-2">
                                                            <small class="text-muted d-block"><i class="mdi mdi-tag me-1"></i>Application Number</small>
                                                            <strong class="text-primary">${sticker.application_number || 'N/A'}</strong>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="card bg-light border-0 h-100">
                                                        <div class="card-body py-2">
                                                            <small class="text-muted d-block"><i class="mdi mdi-account me-1"></i>Assigned To</small>
                                                            <strong>${sticker.assigned_to_name || sticker.student_name || 'N/A'}</strong>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="card bg-light border-0 h-100">
                                                        <div class="card-body py-2">
                                                            <small class="text-muted d-block"><i class="mdi mdi-card-text me-1"></i>Plate Number</small>
                                                            <strong class="badge bg-dark px-2 py-1" style="font-size: 0.9rem; letter-spacing: 1px;">${sticker.plate_number || 'N/A'}</strong>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="card bg-light border-0 h-100">
                                                        <div class="card-body py-2">
                                                            <small class="text-muted d-block"><i class="mdi mdi-car me-1"></i>Vehicle</small>
                                                            <strong>${sticker.vehicle_info || ((sticker.vehicle_make || '') + ' ' + (sticker.vehicle_model || '')).trim() || 'N/A'}</strong>
                                                        </div>
                                                    </div>
                                                </div>
                                                ${sticker.vehicle_color ? `
                                                <div class="col-md-4">
                                                    <div class="card bg-light border-0 h-100">
                                                        <div class="card-body py-2">
                                                            <small class="text-muted d-block"><i class="mdi mdi-palette me-1"></i>Color</small>
                                                            <strong>${sticker.vehicle_color}</strong>
                                                        </div>
                                                    </div>
                                                </div>
                                                ` : ''}
                                                ${sticker.vehicle_year ? `
                                                <div class="col-md-4">
                                                    <div class="card bg-light border-0 h-100">
                                                        <div class="card-body py-2">
                                                            <small class="text-muted d-block"><i class="mdi mdi-calendar me-1"></i>Year</small>
                                                            <strong>${sticker.vehicle_year}</strong>
                                                        </div>
                                                    </div>
                                                </div>
                                                ` : ''}
                                                ${sticker.assigned_at ? `
                                                <div class="col-md-4">
                                                    <div class="card bg-light border-0 h-100">
                                                        <div class="card-body py-2">
                                                            <small class="text-muted d-block"><i class="mdi mdi-clock me-1"></i>Assigned Date</small>
                                                            <strong>${new Date(sticker.assigned_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}</strong>
                                                        </div>
                                                    </div>
                                                </div>
                                                ` : ''}
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Action Button to View Full Application -->
                                    <div class="text-center">
                                        <button type="button" class="btn btn-primary" onclick="window.location.href='${window.baseURL}admin/vehicle-passes?search=${sticker.application_number || ''}'">
                                            <i class="mdi mdi-eye me-2"></i>View Full Application
                                        </button>
                                    </div>
                                ` : `
                                    <!-- Pending Applications Selection -->
                                    ${applicationsHtml}
                                    
                                    <!-- Selected Application Display -->
                                    <div id="selected-application-display" class="alert alert-success d-none">
                                        <i class="mdi mdi-check-circle me-2"></i>
                                        <strong>Selected:</strong> <span id="selected-application-text">-</span>
                                    </div>
                                `}
                            </div>
                            
                            <!-- Footer -->
                            <div class="modal-footer bg-light">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                    <i class="mdi mdi-close me-2"></i>Cancel
                                </button>
                                ${!isAssigned && pendingApplications.length > 0 ? `
                                    <button type="button" class="btn btn-warning" id="assign-sticker-qr-btn" 
                                            onclick="assignStickerAndSendToCashier(${sticker.id}, '${sticker.sticker_number}')" disabled>
                                        <i class="mdi mdi-send me-2"></i>Assign & Send to Cashier
                                    </button>
                                ` : ''}
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            // Remove existing modal if any
            const existingModal = document.getElementById('stickerQRAssignmentModal');
            if (existingModal) {
                const modalInstance = bootstrap.Modal.getInstance(existingModal);
                if (modalInstance) modalInstance.dispose();
                existingModal.remove();
            }
            
            // Create and show modal
            const modalContainer = document.createElement('div');
            modalContainer.innerHTML = modalHtml;
            document.body.appendChild(modalContainer.firstElementChild);
            
            const modal = new bootstrap.Modal(document.getElementById('stickerQRAssignmentModal'));
            modal.show();
            
            // Cleanup on hide
            document.getElementById('stickerQRAssignmentModal').addEventListener('hidden.bs.modal', function() {
                const modalInstance = bootstrap.Modal.getInstance(this);
                if (modalInstance) modalInstance.dispose();
                this.remove();
            });
        }
        
        /**
         * Select application for sticker assignment
         */
        window.selectApplicationForSticker = function(row, applicationId) {
            // Check the radio button
            const radio = row.querySelector('input[type="radio"]');
            if (radio) {
                radio.checked = true;
                
                // Highlight selected row
                document.querySelectorAll('#stickerQRAssignmentModal tbody tr').forEach(tr => {
                    tr.classList.remove('table-primary');
                });
                row.classList.add('table-primary');
                
                // Update selected display
                const displayDiv = document.getElementById('selected-application-display');
                const displayText = document.getElementById('selected-application-text');
                const assignBtn = document.getElementById('assign-sticker-qr-btn');
                
                if (displayDiv && displayText) {
                    const appNumber = radio.dataset.appNumber;
                    const studentName = radio.dataset.studentName;
                    const plateNumber = radio.dataset.plateNumber;
                    
                    displayText.textContent = `${appNumber} - ${studentName} (${plateNumber})`;
                    displayDiv.classList.remove('d-none');
                }
                
                // Enable assign button
                if (assignBtn) {
                    assignBtn.disabled = false;
                }
            }
        };
        
        /**
         * Assign sticker to selected application and send to cashier
         */
        window.assignStickerAndSendToCashier = async function(stickerId, stickerNumber) {
            const selectedRadio = document.querySelector('input[name="sticker_application"]:checked');
            
            if (!selectedRadio) {
                showToast('Please select an application first', 'warning');
                return;
            }
            
            const applicationId = selectedRadio.value;
            const appNumber = selectedRadio.dataset.appNumber;
            const studentName = selectedRadio.dataset.studentName;
            
            console.log('🎫 [STICKER-ASSIGN] Assigning sticker', stickerNumber, 'to application', applicationId);
            
            // Disable button
            const assignBtn = document.getElementById('assign-sticker-qr-btn');
            if (assignBtn) {
                assignBtn.disabled = true;
                assignBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin me-2"></i>Processing...';
            }
            
            try {
                const response = await fetch(`${window.adminBaseURL}sticker-numbers/assign-to-cashier`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        sticker_id: stickerId,
                        vehicle_pass_id: applicationId
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast(result.message || `Sticker ${stickerNumber} assigned to ${appNumber} and sent to cashier!`, 'success');
                    
                    // Close modal
                    const modal = bootstrap.Modal.getInstance(document.getElementById('stickerQRAssignmentModal'));
                    if (modal) modal.hide();
                    
                    // Optional: Refresh page or update UI
                    setTimeout(() => {
                        if (window.location.pathname.includes('/admin/sticker-numbers')) {
                            window.location.reload();
                        }
                    }, 1500);
                } else {
                    showToast(result.message || 'Failed to assign sticker', 'error');
                    
                    // Re-enable button
                    if (assignBtn) {
                        assignBtn.disabled = false;
                        assignBtn.innerHTML = '<i class="mdi mdi-send me-2"></i>Assign & Send to Cashier';
                    }
                }
            } catch (error) {
                console.error('❌ [STICKER-ASSIGN] Error:', error);
                showToast('Network error: ' + error.message, 'error');
                
                // Re-enable button
                if (assignBtn) {
                    assignBtn.disabled = false;
                    assignBtn.innerHTML = '<i class="mdi mdi-send me-2"></i>Assign & Send to Cashier';
                }
            }
        };
        
        console.log('✅ Sticker QR Scanner functions initialized');
        
        // ===== FIXED RESPONSIVE SIDEBAR FUNCTIONALITY =====
        document.addEventListener('DOMContentLoaded', function() {
            // Create sidebar overlay for mobile
            if (window.innerWidth <= 991) {
                let sidebarOverlay = document.querySelector('.sidebar-overlay');
                if (!sidebarOverlay) {
                    sidebarOverlay = document.createElement('div');
                    sidebarOverlay.className = 'sidebar-overlay';
                    document.body.appendChild(sidebarOverlay);
                }
            }
            
            // Fixed mobile sidebar toggle functionality
            const sidebarToggleBtn = document.querySelector('button[data-bs-toggle="offcanvas"]');
            const desktopToggleBtn = document.querySelector('button[data-bs-toggle="minimize"]');
            const sidebar = document.querySelector('.sidebar');
            const sidebarOverlay = document.querySelector('.sidebar-overlay');
            const body = document.body;
            
            // Mobile sidebar toggle (offcanvas)
            if (sidebarToggleBtn) {
                // Remove Bootstrap's data attribute to prevent conflict
                sidebarToggleBtn.removeAttribute('data-bs-toggle');
                
                sidebarToggleBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    console.log('📱 Mobile hamburger clicked');
                    toggleMobileSidebar();
                });
            }
            
            // Desktop sidebar toggle (minimize) - Let template.js handle it completely
            // Note: template.js already handles '[data-bs-toggle="minimize"]' clicks
            // Just add debug logging without interfering
            if (desktopToggleBtn) {
                console.log('🖥️ Desktop hamburger button found - template.js will handle clicks');
            }
            
            // Sidebar overlay click to close
            if (sidebarOverlay) {
                sidebarOverlay.addEventListener('click', function() {
                    closeMobileSidebar();
                });
            }
            
            // Close sidebar when clicking on nav links (mobile)
            if (sidebar) {
                const navLinks = sidebar.querySelectorAll('.nav-link');
                navLinks.forEach(link => {
                    link.addEventListener('click', function() {
                        if (window.innerWidth <= 991) {
                            closeMobileSidebar();
                        }
                    });
                });
            }
            
            // Handle window resize
            window.addEventListener('resize', function() {
                if (window.innerWidth > 991) {
                    // Desktop - ensure sidebar is properly positioned
                    if (sidebar) {
                        sidebar.classList.remove('active');
                    }
                    if (sidebarOverlay) {
                        sidebarOverlay.classList.remove('active');
                    }
                    // Restore body scroll
                    document.body.style.overflow = '';
                } else {
                    // Mobile - ensure overlay exists
                    if (!document.querySelector('.sidebar-overlay')) {
                        const overlay = document.createElement('div');
                        overlay.className = 'sidebar-overlay';
                        document.body.appendChild(overlay);
                        
                        overlay.addEventListener('click', function() {
                            closeMobileSidebar();
                        });
                    }
                }
            });
            
            console.log('✅ Fixed sidebar toggle functionality initialized');
        });
        
        function toggleMobileSidebar() {
            const sidebar = document.querySelector('.sidebar');
            const sidebarOverlay = document.querySelector('.sidebar-overlay');
            
            if (sidebar && sidebarOverlay) {
                sidebar.classList.toggle('active');
                sidebarOverlay.classList.toggle('active');
                
                // Prevent body scroll when sidebar is open
                if (sidebar.classList.contains('active')) {
                    document.body.style.overflow = 'hidden';
                    console.log('📱 Mobile sidebar opened');
                } else {
                    document.body.style.overflow = '';
                    console.log('📱 Mobile sidebar closed');
                }
            }
        }
        
        function closeMobileSidebar() {
            const sidebar = document.querySelector('.sidebar');
            const sidebarOverlay = document.querySelector('.sidebar-overlay');
            
            if (sidebar) {
                sidebar.classList.remove('active');
            }
            if (sidebarOverlay) {
                sidebarOverlay.classList.remove('active');
            }
            
            // Restore body scroll
            document.body.style.overflow = '';
            console.log('📱 Mobile sidebar closed');
        }
        
        // Touch gesture support for sidebar
        let touchStartX = 0;
        let touchEndX = 0;
        
        document.addEventListener('touchstart', function(e) {
            touchStartX = e.changedTouches[0].screenX;
        });
        
        document.addEventListener('touchend', function(e) {
            touchEndX = e.changedTouches[0].screenX;
            handleSwipeGesture();
        });
        
        function handleSwipeGesture() {
            const swipeDistance = touchEndX - touchStartX;
            const minSwipeDistance = 100;
            
            // Only handle swipes on mobile
            if (window.innerWidth <= 991) {
                // Swipe right from left edge to open sidebar
                if (swipeDistance > minSwipeDistance && touchStartX < 50) {
                    const sidebar = document.querySelector('.sidebar');
                    if (sidebar && !sidebar.classList.contains('active')) {
                        toggleMobileSidebar();
                    }
                }
                
                // Swipe left to close sidebar
                if (swipeDistance < -minSwipeDistance) {
                    const sidebar = document.querySelector('.sidebar');
                    if (sidebar && sidebar.classList.contains('active')) {
                        closeMobileSidebar();
                    }
                }
            }
        }
        
        console.log('✅ Document viewer functionality initialized');
        console.log('✅ Responsive Admin UI initialized successfully');
        
        // Update unread messages badge
        function updateUnreadMessagesBadge() {
            $.get('<?= base_url('admin/messages/unread-count') ?>', function(data) {
                if (data.success && data.count > 0) {
                    $('#sidebar-unread-messages').text(data.count).show();
                } else {
                    $('#sidebar-unread-messages').hide();
                }
            }).fail(function() {
                console.warn('Failed to load unread messages count');
            });
        }
        
        // Update pending orders badge
        function updatePendingOrdersBadge() {
            $.get('<?= base_url('admin/orders/pending-count') ?>', function(data) {
                if (data.success && data.count > 0) {
                    $('#sidebar-pending-orders').text(data.count).show();
                } else {
                    $('#sidebar-pending-orders').hide();
                }
            }).fail(function() {
                console.warn('Failed to load pending orders count');
            });
        }
        
        // Update pending vehicle passes badge
        function updatePendingVehiclePassesBadge() {
            $.get('<?= base_url('admin/vehicle-passes/pending-count') ?>', function(data) {
                if (data.success && data.count > 0) {
                    $('#sidebar-pending-vehicle-passes').text(data.count).show();
                } else {
                    $('#sidebar-pending-vehicle-passes').hide();
                }
            }).fail(function() {
                console.warn('Failed to load pending vehicle passes count');
            });
        }
        
        // Update all sidebar badges
        function updateAllSidebarBadges() {
            updateUnreadMessagesBadge();
            updatePendingOrdersBadge();
            updatePendingVehiclePassesBadge();
        }
        
        // Update badges on page load and every 30 seconds
        $(document).ready(function() {
            updateAllSidebarBadges();
            setInterval(updateAllSidebarBadges, 60000); // 60 seconds (reduced from 30s to lower CPU usage)
        });
        
        // ========================================
        // FALLBACK QR COMPLETION MODAL FUNCTIONS
        // ========================================
        // These are backup definitions in case the dynamically loaded modal scripts fail to execute
        
        if (!window.submitOrderToCashier) {
            window.submitOrderToCashier = async function() {
                console.log('🔄 [FALLBACK] Using fallback submitOrderToCashier function');
                
                // Get modal and order data
                const modal = document.getElementById('qrCompletionModal');
                const orderId = modal ? modal.dataset.orderId : null;
                
                if (!orderId) {
                    showToast('Order ID not found. Please try again.', 'error');
                    return;
                }
                
                // Collect adjusted items
                const adjustedItems = [];
                let totalAmount = 0;
                let itemCount = 0;
                
                document.querySelectorAll('.order-item-row').forEach(row => {
                    const itemId = row.dataset.itemId;
                    const checkbox = row.querySelector('.item-checkbox');
                    const qtyInput = row.querySelector('.quantity-input');
                    const price = parseFloat(row.dataset.price) || 0;
                    const currentQty = qtyInput ? parseInt(qtyInput.value) || 0 : 0;
                    
                    if (checkbox && checkbox.checked) {
                        adjustedItems.push({
                            item_id: itemId,
                            quantity: currentQty,
                            price: price
                        });
                        totalAmount += (price * currentQty);
                        itemCount++;
                    }
                });
                
                if (itemCount === 0) {
                    showToast('Please select at least one item to proceed.', 'warning');
                    return;
                }
                
                // Disable submit button
                const submitBtn = document.getElementById('submitOrderToCashierBtn');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin me-2"></i>Submitting...';
                }
                
                try {
                    const response = await fetch('<?= base_url('admin/orders/update-status') ?>', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            order_id: orderId,
                            status: 'awaiting_or',
                            adjusted_items: adjustedItems,
                            total_amount: totalAmount
                        })
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        // Close modal
                        const modalInstance = bootstrap.Modal.getInstance(modal);
                        if (modalInstance) modalInstance.hide();
                        
                        // Show success
                        showToast('Order submitted to cashier successfully!', 'success');
                        
                        // Refresh page
                        setTimeout(() => window.location.reload(), 1000);
                    } else {
                        showToast(result.message || 'Failed to submit order. Please try again.', 'error');
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = '<i class="mdi mdi-send me-2"></i>Submit Order to Cashier';
                        }
                    }
                } catch (error) {
                    console.error('Error submitting order to cashier:', error);
                    showToast('An error occurred while submitting the order. Please try again.', 'error');
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = '<i class="mdi mdi-send me-2"></i>Submit Order to Cashier';
                    }
                }
            };
            
            console.log('✅ [FALLBACK] submitOrderToCashier fallback function defined');
        }
        
        // ========================================
        // CONSENT WORKFLOW FUNCTIONS
        // ========================================
        
        /**
         * Request edit consent from student before allowing sticker edit
         */
        window.requestEditConsent = async function(applicationId, applicationNumber, studentName) {
            console.log('📧 [CONSENT] Requesting edit consent for application:', applicationId);
            
            // Optional: Prompt for reason
            const reason = prompt(`Request consent to edit sticker for ${studentName}\n\nOptional reason:`);
            if (reason === null) {
                console.log('❌ [CONSENT] Request cancelled by admin');
                return; // User cancelled
            }
            
            try {
                const response = await fetch(`${window.baseURL}admin/vehicle-passes/request-edit-consent/${applicationId}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ reason: reason || '' })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast(result.message || 'Consent request sent successfully!', 'success');
                    
                    // Close modal and refresh page to show updated status
                    setTimeout(() => {
                        const modal = bootstrap.Modal.getInstance(document.getElementById('qrApplicationModal'));
                        if (modal) modal.hide();
                        window.location.reload();
                    }, 1000);
                } else {
                    showToast(result.message || 'Failed to send consent request', 'error');
                }
            } catch (error) {
                console.error('❌ [CONSENT] Error requesting consent:', error);
                showToast('Error sending consent request', 'error');
            }
        };
        
        /**
         * Cancel pending edit consent request
         */
        window.cancelEditConsent = async function(applicationId, applicationNumber) {
            console.log('🚫 [CONSENT] Cancelling consent request for application:', applicationId);
            
            if (!confirm('Are you sure you want to cancel this consent request?')) {
                return;
            }
            
            try {
                const response = await fetch(`${window.baseURL}admin/vehicle-passes/cancel-consent-request/${applicationId}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showToast(result.message || 'Consent request cancelled', 'success');
                    
                    // Close modal and refresh page
                    setTimeout(() => {
                        const modal = bootstrap.Modal.getInstance(document.getElementById('qrApplicationModal'));
                        if (modal) modal.hide();
                        window.location.reload();
                    }, 1000);
                } else {
                    showToast(result.message || 'Failed to cancel consent request', 'error');
                }
            } catch (error) {
                console.error('❌ [CONSENT] Error cancelling consent:', error);
                showToast('Error cancelling consent request', 'error');
            }
        };
        
        console.log('✅ Consent workflow functions initialized');
        
        // ========================================
        // VIEW APPLICATION DETAILS FUNCTIONS
        // ========================================
        
        /**
         * View application details in sticker assignment modal
         */
        window.viewApplicationDetails = async function(applicationId) {
            console.log('🔍 [DETAILS] Viewing application details:', applicationId);
            
            const detailsPanel = document.getElementById('application-details-panel');
            const detailsContent = document.getElementById('application-details-content');
            
            if (!detailsPanel || !detailsContent) {
                console.error('Details panel not found');
                return;
            }
            
            // Show panel with loading state
            detailsPanel.style.display = 'block';
            detailsContent.innerHTML = `
                <div class="text-center py-3">
                    <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                    <small class="d-block text-muted mt-2">Loading application details...</small>
                </div>
            `;
            
            try {
                const response = await fetch(`${window.baseURL}admin/sticker-numbers/application-details/${applicationId}`, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                
                const result = await response.json();
                
                if (result.success) {
                    const data = result.data;
                    
                    // Build documents HTML
                    let documentsHtml = '<p class="text-muted small mb-0">No documents uploaded</p>';
                    if (data.documents && data.documents.length > 0) {
                        documentsHtml = `
                            <div class="row g-2">
                                ${data.documents.map(doc => `
                                    <div class="col-4">
                                        <a href="${doc.url}" target="_blank" class="d-block text-decoration-none">
                                            <div class="border rounded p-2 text-center bg-light h-100">
                                                ${doc.is_image ? 
                                                    `<img src="${doc.url}" class="img-fluid rounded mb-1" style="max-height: 60px; object-fit: cover;" alt="${doc.name}">` :
                                                    `<i class="mdi mdi-file-document text-primary" style="font-size: 32px;"></i>`
                                                }
                                                <small class="d-block text-truncate text-muted" style="font-size: 10px;">${doc.name}</small>
                                            </div>
                                        </a>
                                    </div>
                                `).join('')}
                            </div>
                        `;
                    }
                    
                    // Build details content
                    detailsContent.innerHTML = `
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="text-primary mb-2"><i class="mdi mdi-account me-1"></i>Applicant Information</h6>
                                <table class="table table-sm table-borderless mb-3">
                                    <tr><td class="text-muted" style="width: 100px;">Name:</td><td><strong>${data.student_name || 'N/A'}</strong></td></tr>
                                    <tr><td class="text-muted">Student ID:</td><td>${data.student_id || 'N/A'}</td></tr>
                                    <tr><td class="text-muted">Email:</td><td>${data.email || 'N/A'}</td></tr>
                                    <tr><td class="text-muted">Phone:</td><td>${data.phone || 'N/A'}</td></tr>
                                    <tr><td class="text-muted">Application:</td><td><code>${data.application_number || 'N/A'}</code></td></tr>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-success mb-2"><i class="mdi mdi-car me-1"></i>Vehicle Information</h6>
                                <table class="table table-sm table-borderless mb-3">
                                    <tr><td class="text-muted" style="width: 100px;">Type:</td><td>${data.vehicle_type || 'N/A'}</td></tr>
                                    <tr><td class="text-muted">Make:</td><td>${data.vehicle_make || 'N/A'}</td></tr>
                                    <tr><td class="text-muted">Model:</td><td>${data.vehicle_model || 'N/A'}</td></tr>
                                    <tr><td class="text-muted">Color:</td><td>${data.vehicle_color || 'N/A'}</td></tr>
                                    <tr><td class="text-muted">Plate #:</td><td><strong>${data.plate_number || 'N/A'}</strong></td></tr>
                                </table>
                            </div>
                        </div>
                        <div class="mt-2">
                            <h6 class="text-warning mb-2"><i class="mdi mdi-file-multiple me-1"></i>Submitted Documents</h6>
                            ${documentsHtml}
                        </div>
                    `;
                } else {
                    detailsContent.innerHTML = `
                        <div class="alert alert-danger mb-0">
                            <i class="mdi mdi-alert-circle me-2"></i>${result.message || 'Failed to load application details'}
                        </div>
                    `;
                }
            } catch (error) {
                console.error('❌ [DETAILS] Error loading application details:', error);
                detailsContent.innerHTML = `
                    <div class="alert alert-danger mb-0">
                        <i class="mdi mdi-alert-circle me-2"></i>Error loading application details. Please try again.
                    </div>
                `;
            }
        };
        
        /**
         * Hide application details panel
         */
        window.hideApplicationDetails = function() {
            const detailsPanel = document.getElementById('application-details-panel');
            if (detailsPanel) {
                detailsPanel.style.display = 'none';
            }
        };
        
        console.log('✅ View application details functions initialized');
        
    </script>
    
    <?= $this->renderSection('page_scripts') ?>
</body>
</html>