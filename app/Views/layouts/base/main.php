<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <title><?= $title ?? 'ProdAxSys - Production and Auxiliary System' ?></title>
    
    <!-- PrelineUI Built CSS -->
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
    
    <!-- Font Awesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    
    <!-- Navigation Fixes -->
    <link rel="stylesheet" href="<?= base_url('assets/css/navigation-fixes.css') ?>">
    
    <!-- PrelineUI JavaScript -->
    <script src="<?= base_url('node_modules/preline/dist/preline.js') ?>"></script>
    
    <!-- Additional Meta Tags -->
    <meta name="description" content="CSPC Production and Auxiliary Services - Quality products with seamless QR code-based ordering and pickup">
    <meta name="keywords" content="CSPC, production, auxiliary services, online shopping, QR payment">
    
    <?= $this->renderSection('head') ?>
    <link rel="icon" type="image/png" href="<?= base_url('images/branding/paxs-icon-32.png') ?>">
</head>
<body class="bg-gray-50 min-h-screen" <?php if(session()->get('student_logged_in')): ?>data-student-id="<?= session()->get('student_id') ?>"<?php endif; ?>>
    
    <!-- Include Modern Navigation Component -->
    <?= $this->include('shared/components/modern_navigation') ?>

    <!-- Main Content -->
    <main>
        <?= $this->renderSection('content') ?>
    </main>

    <!-- Include Student Footer -->
    <?= $this->include('student/footer') ?>

    <!-- JavaScript -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Global cart functions - SINGLE INSTANCE (Fixed script duplication issue) -->
    <script>
        // Global cart functions
        function updateCartUI() {
            // Implementation for updating cart UI
            // This will be called from cart.js
        }

        function filterProducts(searchTerm) {
            // Implementation for filtering products
            // This will be called from the search functionality
        }
    </script>

    <!-- Universal Cart Utilities (Load First) -->
    <script src="<?= base_url('js/cart-utils.js') ?>"></script>

    <!-- Global Cart System -->
    <script src="<?= base_url('js/global-cart.js') ?>"></script>

    <script>
    // Ensure cart system is properly initialized after all scripts load
    document.addEventListener('DOMContentLoaded', function() {
        // Single initialization to prevent conflicts
        if (window.cartSystem && !window.cartSystem.isInitialized) {
            console.log('[BASE-LAYOUT] Initializing cart system');
            window.cartSystem.loadCartData();
            window.cartSystem.isInitialized = true;
        } else if (window.cartSystem && window.cartSystem.isInitialized) {
            console.log('[BASE-LAYOUT] Cart system already initialized, skipping');
        } else {
            console.warn('[BASE-LAYOUT] Cart system not found');
        }
    });
    </script>

    <!-- Additional Scripts -->
    <?= $this->renderSection('scripts') ?>
</body>
</html>
