<?php
$studentSignedIn = (bool) session()->get('student_logged_in');
$showLoginWelcome = $studentSignedIn && (int) session()->get('student_login_welcome') === (int) session()->get('student_id');
if ($showLoginWelcome) session()->remove('student_login_welcome');
$studentConfig = [
    'baseUrl' => rtrim(base_url(), '/'),
    'csrfToken' => csrf_hash(),
    'csrfTokenName' => csrf_token(),
    'isStudent' => $studentSignedIn,
    'isAuthenticated' => $studentSignedIn,
    'studentId' => $studentSignedIn ? (int) session()->get('student_id') : null,
    'userId' => $studentSignedIn ? (int) session()->get('student_id') : null,
    'userType' => $studentSignedIn ? 'student' : 'guest',
    'cartCount' => $studentSignedIn ? (int) (session()->get('cart_count') ?? 0) : 0,
    'syncGooglePhoto' => $studentSignedIn && (bool) session()->get('google_photo_sync_' . session()->get('student_id')),
    'showLoginWelcome' => $showLoginWelcome,
    'isAdmin' => false, 'isCashier' => false, 'isGSU' => false,
    'brandLogo' => base_url('images/branding/paxs-logo.png'),
];
$assetVersion = static fn (string $path): string => base_url($path) . '?v=' . filemtime(FCPATH . $path);
helper('photo');
?>
<!doctype html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->renderSection('title') ?: 'PRODAXSYS - Student Portal' ?></title>
    <link rel="icon" href="<?= base_url('favicon.ico?v=paxs-20261207') ?>">
    <link rel="stylesheet" href="<?= $assetVersion('assets/css/student-utilities.css') ?>">
    <link rel="stylesheet" href="<?= $assetVersion('assets/css/student-shell.css') ?>">
    <link rel="stylesheet" href="<?= $assetVersion('assets/css/login-welcome.css') ?>">
    <link rel="stylesheet" href="<?= $assetVersion('assets/css/about-modal.css') ?>">
    <script>window.APP_CONFIG = <?= json_encode($studentConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
    <script defer src="https://unpkg.com/alpinejs@3.14.9/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <?= $this->renderSection('styles') ?>
</head>
<body class="student-portal font-inter bg-gray antialiased" data-student-id="<?= session()->get('student_id') ?? '' ?>">
    <!-- Add to Cart Success Modal -->
    <div id="addToCartSuccessModal" role="dialog" aria-modal="true" aria-labelledby="add-cart-success-title" class="fixed inset-0 z-[9999] hidden">
        <div class="fixed inset-0 bg-black bg-opacity-50 transition-opacity" onclick="closeAddToCartModal()"></div>
        <div class="fixed inset-0 z-10 overflow-y-auto">
            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
                <div class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg">
                    <div class="bg-white px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                        <div class="sm:flex sm:items-start">
                            <div class="mx-auto flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-green-100 sm:mx-0 sm:h-10 sm:w-10">
                                <svg class="h-6 w-6 text-green-600" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div class="mt-3 text-center sm:ml-4 sm:mt-0 sm:text-left">
                                <h3 class="text-base font-semibold leading-6 text-gray-900" id="add-cart-success-title">
                                    Item Added to Cart!
                                </h3>
                                <div class="mt-2">
                                    <p class="text-sm text-gray-500" id="modalMessage">
                                        The item has been successfully added to your cart. Would you like to remove it from your pre-orders list?
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                        <button type="button" id="removeFromPreOrderBtn" class="inline-flex w-full justify-center rounded-md bg-primary px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary/90 sm:ml-3 sm:w-auto">
                            Yes, Remove from Pre-orders
                        </button>
                        <button type="button" onclick="closeAddToCartModal()" class="mt-3 inline-flex w-full justify-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 sm:mt-0 sm:w-auto">
                            No, Keep in Pre-orders
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Sticky Navigation Bar with Enhanced Mobile Support -->
    <nav class="bg-white shadow-default border-b border-stroke sticky top-0 z-50 sticky-nav" id="main-navigation">
        <div class="max-w-280 mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <!-- Logo and Brand -->
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <a href="<?= base_url('/student/dashboard') ?>" class="flex items-center student-home-link" aria-label="PAXS student dashboard">
                            <img class="h-8 w-auto" src="<?= base_url('images/branding/paxs-logo.png') ?>" alt="PAXS logo">
                        
                        </a>
                    </div>
                </div>
    
                
                <!-- Desktop Navigation -->
                <div class="hidden md:flex md:items-center md:space-x-8 student-desktop-navigation">
                    <!-- Search Bar -->
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-bodydark" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>
                        <input type="text" 
                               id="desktop-search"
                               class="block w-64 pl-10 pr-3 py-2 border border-stroke rounded-md leading-5 bg-white placeholder-bodydark text-black focus:outline-none focus:placeholder-bodydark1 focus:ring-1 focus:ring-primary focus:border-primary text-sm" 
                               placeholder="Search products..."
                               autocomplete="off">
                    </div>
                    
                    <a href="<?= base_url('/student/dashboard') ?>" 
                       class="text-black hover:text-primary transition-colors duration-200 px-3 py-2 rounded-md text-sm font-medium">
                        Dashboard
                    </a>
                    <a href="<?= base_url('/student/products') ?>" 
                       class="text-black hover:text-primary transition-colors duration-200 px-3 py-2 rounded-md text-sm font-medium">
                        Products
                    </a>
                    <a href="<?= base_url('/student/orders') ?>" 
                       class="text-black hover:text-primary transition-colors duration-200 px-3 py-2 rounded-md text-sm font-medium">
                        Orders
                    </a>
                    <a href="<?= base_url('/student/vehicle-pass') ?>" 
                       class="text-black hover:text-primary transition-colors duration-200 px-3 py-2 rounded-md text-sm font-medium">
                        Vehicle Pass
                    </a>
                    <button type="button" 
                            onclick="openAboutModal()"
                            class="text-black hover:text-primary transition-colors duration-200 px-3 py-2 rounded-md text-sm font-medium">
                        About
                    </button>

                    <!-- Universal Modal Buttons (Notifications, Messages, Wishlist, Cart) -->
                    <div class="flex items-center space-x-2">
                        <!-- Include Universal Modal Buttons -->
                        <?= $this->include('student/components/header_buttons') ?>
                        
                        <!-- Cart Icon with Custom Colors -->
                        <button type="button" 
                                onclick="toggleCartModal()"
                                class="relative p-2 text-black hover:text-primary transition-colors duration-200">
                            <span class="sr-only">View cart</span>
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m-.4-1H2m5.4 13a2 2 0 11-4 0 2 2 0 014 0zm10 0a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                            <!-- Cart Badge with Custom Colors - Only show when logged in AND has items -->
                            <span id="cart-badge" 
                                  class="<?= (session()->get('student_logged_in') && (session()->get('cart_count') ?? 0) > 0) ? '' : 'hidden' ?> absolute -top-2 -right-2 h-5 w-5 bg-meta-1 text-white rounded-full flex items-center justify-center text-xs font-medium">
                                <?= session()->get('student_logged_in') ? (session()->get('cart_count') ?? 0) : 0 ?>
                            </span>
                        </button>
                    </div>

                    <!-- User Menu -->
                    <?php if (session()->get('student_logged_in')): ?>
                        <div class="relative" x-data="{ open: false }" @click.away="open = false">
                            <button type="button" 
                                    @click="open = !open"
                                    class="flex items-center space-x-2 text-sm rounded-full focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 p-1 hover:bg-gray-2 transition-colors duration-200">
                                <span class="sr-only">Open user menu</span>
                                <!-- Profile Image Container -->
                                <?php 
                                helper('photo'); 
                                $userPhotoUrl = getSessionPhotoSafe();
                                $userName = session()->get('student_name');
                                $userEmail = session()->get('student_email');
                                $fallbackAvatar32 = generateAvatar($userName, $userEmail, 32);
                                ?>
                                <div class="relative w-8 h-8 overflow-hidden rounded-full border-2 border-gray-2 hover:border-primary transition-colors duration-200">
                                    <img data-student-photo class="w-full h-full object-cover"
                                         src="<?= $userPhotoUrl ?>" 
                                         alt="<?= esc($userName) ?>"
                                         onerror="this.src='<?= $fallbackAvatar32 ?>'">
                                </div>
                                <!-- User Name and Dropdown Arrow (Hidden on mobile) -->
                                <div class="hidden sm:flex items-center space-x-1">
                                    <span class="text-sm font-medium text-black truncate max-w-24">
                                        <?= esc(explode(' ', session()->get('student_name'))[0]) ?>
                                    </span>
                                    <svg class="w-4 h-4 text-bodydark transition-transform duration-200" 
                                         :class="{ 'rotate-180': open }"
                                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </div>
                            </button>

                            <!-- Dropdown Menu with Custom Colors -->
                            <div x-show="open"
                                 x-transition:enter="transition ease-out duration-200"
                                 x-transition:enter-start="opacity-0 scale-95"
                                 x-transition:enter-end="opacity-100 scale-100"
                                 x-transition:leave="transition ease-in duration-75"
                                 x-transition:leave-start="opacity-100 scale-100"
                                 x-transition:leave-end="opacity-0 scale-95"
                                 class="absolute right-0 mt-2 w-64 bg-white rounded-xl shadow-6 border border-stroke z-50"
                                 style="display: none;">
                                <div class="py-2">
                                    <!-- User Info Header -->
                                    <div class="px-4 py-3 border-b border-stroke">
                                        <div class="flex items-center space-x-3">
                                        <?php 
                                        $fallbackAvatar40 = generateAvatar($userName, $userEmail, 40);
                                        ?>
                                        <div class="relative w-10 h-10 overflow-hidden rounded-full border-2 border-primary/20">
                                            <img data-student-photo class="w-full h-full object-cover"
                                                 src="<?= $userPhotoUrl ?>" 
                                                 alt="<?= esc($userName) ?>"
                                                 onerror="this.src='<?= $fallbackAvatar40 ?>'">
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <p class="text-sm font-semibold text-black truncate">
                                                    <?= esc(session()->get('student_name')) ?>
                                                </p>
                                                <p class="text-xs text-bodydark truncate">
                                                    <?= esc(session()->get('student_email')) ?>
                                                </p>
                                                <?php if (session()->get('student_id_number')): ?>
                                                    <p class="text-xs text-primary font-medium">
                                                        ID: <?= esc(session()->get('student_id_number')) ?>
                                                    </p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Menu Items -->
                                    <div class="py-1">
                                        <a href="<?= base_url('/student/profile') ?>" 
                                           @click="open = false"
                                           class="flex items-center px-4 py-2 text-sm text-black hover:bg-gray-2 hover:text-primary transition-colors duration-200 group">
                                            <svg class="w-4 h-4 mr-3 text-bodydark group-hover:text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                            </svg>
                                            Your Profile
                                        </a>
                                        
                                        <a href="<?= base_url('/logout') ?>" 
                                           @click="open = false"
                                           class="flex items-center px-4 py-2 text-sm text-meta-1 hover:bg-meta-1/5 hover:text-meta-1 transition-colors duration-200 group">
                                            <svg class="w-4 h-4 mr-3 text-meta-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                            </svg>
                                            Sign out
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Enhanced Sign In Button -->
                        <a href="<?= base_url('/login') ?>" 
                           class="inline-flex items-center gap-2 bg-primary text-white hover:bg-primary/90 focus:ring-2 focus:ring-primary focus:ring-offset-2 px-6 py-2.5 rounded-lg text-sm font-semibold transition-all duration-200 shadow-sm hover:shadow-md">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                            Login
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Mobile menu button -->
                <div class="flex items-center md:hidden student-mobile-navigation">
                    <!-- Mobile Search Button -->
                    <button type="button"
                            onclick="toggleMobileSearch()" aria-controls="mobile-search" aria-expanded="false"
                            aria-label="Search products"
                            class="p-2 text-black hover:text-primary transition-colors duration-200 mr-2">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </button>
                    
                    <!-- Universal Modal Buttons for Mobile -->
                    <div class="flex items-center space-x-1 mr-2">
                        <?= $this->include('student/components/header_buttons') ?>
                    </div>
                    
                    <!-- Cart Icon for Mobile -->
                    <button type="button" 
                            onclick="toggleCartModal()"
                            aria-label="View cart"
                            class="relative p-2 text-black hover:text-primary mr-2">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m-.4-1H2m5.4 13a2 2 0 11-4 0 2 2 0 014 0zm10 0a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        <!-- Mobile Cart Badge - Only show when logged in AND has items -->
                        <span id="mobile-cart-badge" 
                              class="<?= (session()->get('student_logged_in') && (session()->get('cart_count') ?? 0) > 0) ? '' : 'hidden' ?> absolute -top-2 -right-2 h-5 w-5 bg-meta-1 text-white rounded-full flex items-center justify-center text-xs font-medium">
                            <?= session()->get('student_logged_in') ? (session()->get('cart_count') ?? 0) : 0 ?>
                        </span>
                    </button>

                    <button type="button" 
                            onclick="toggleMobileMenu()" aria-controls="mobile-menu" aria-expanded="false"
                            class="inline-flex items-center justify-center p-2 rounded-md text-black hover:text-primary hover:bg-gray-2 transition-colors duration-200">
                        <span class="sr-only">Open main menu</span>
                        <svg id="menu-icon" class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                        <svg id="close-icon" class="h-6 w-6 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>
            
            <!-- Mobile Search Bar -->
            <div id="mobile-search" class="md:hidden pb-3">
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-5 w-5 text-bodydark" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input type="text" 
                           id="mobile-search-input"
                           class="block w-full pl-10 pr-3 py-2 border border-stroke rounded-md leading-5 bg-white placeholder-bodydark text-black focus:outline-none focus:placeholder-bodydark1 focus:ring-1 focus:ring-primary focus:border-primary text-sm" 
                           placeholder="Search products..."
                           autocomplete="off">
                </div>
            </div>
        </div>

        <!-- Mobile Navigation Menu -->
        <div class="mobile-menu-container">
            <div id="mobile-menu" class="md:hidden bg-white border-t border-stroke">
                <div class="px-2 pt-2 pb-3 space-y-1">
                <a href="<?= base_url('/student/dashboard') ?>" 
                   onclick="closeMobileMenu()"
                   class="block px-3 py-2 text-black hover:text-primary hover:bg-gray-2 rounded-md text-base font-medium transition-colors duration-200">
                    Dashboard
                </a>
                <a href="<?= base_url('/student/products') ?>" 
                   onclick="closeMobileMenu()"
                   class="block px-3 py-2 text-black hover:text-primary hover:bg-gray-2 rounded-md text-base font-medium transition-colors duration-200">
                    Products
                </a>
                <a href="<?= base_url('/student/orders') ?>" 
                   onclick="closeMobileMenu()"
                   class="block px-3 py-2 text-black hover:text-primary hover:bg-gray-2 rounded-md text-base font-medium transition-colors duration-200">
                    Orders
                </a>
                <a href="<?= base_url('/student/vehicle-pass') ?>" 
                   onclick="closeMobileMenu()"
                   class="block px-3 py-2 text-black hover:text-primary hover:bg-gray-2 rounded-md text-base font-medium transition-colors duration-200">
                    Vehicle Pass
                </a>
                <button type="button" 
                        onclick="closeMobileMenu(); openAboutModal();"
                        class="block w-full text-left px-3 py-2 text-black hover:text-primary hover:bg-gray-2 rounded-md text-base font-medium transition-colors duration-200">
                    About
                </button>

                <?php if (session()->get('student_logged_in')): ?>
                    <div class="border-t border-stroke pt-3 mt-3">
                        <div class="flex items-center px-3 py-2">
                            <!-- Mobile Profile Image -->
                            <div class="relative w-8 h-8 overflow-hidden rounded-full border-2 border-gray-2 mr-3">
                                <img data-student-photo class="w-full h-full object-cover"
                                     src="<?= $userPhotoUrl ?>" 
                                     alt="<?= esc($userName) ?>"
                                     onerror="this.src='<?= $fallbackAvatar32 ?>'">
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-black truncate"><?= esc(session()->get('student_name')) ?></p>
                                <p class="text-xs text-bodydark truncate"><?= esc(session()->get('student_email')) ?></p>
                                <?php if (session()->get('student_id_number')): ?>
                                    <p class="text-xs text-primary font-medium">
                                        ID: <?= esc(session()->get('student_id_number')) ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <a href="<?= base_url('/student/profile') ?>" 
                           onclick="closeMobileMenu()"
                           class="block px-3 py-2 text-black hover:text-primary hover:bg-gray-2 rounded-md text-base font-medium transition-colors duration-200">
                            Your Profile
                        </a>
                        <a href="<?= base_url('/logout') ?>" 
                           onclick="closeMobileMenu()"
                           class="block px-3 py-2 text-meta-1 hover:bg-gray-2 rounded-md text-base font-medium transition-colors duration-200">
                            Sign out
                        </a>
                    </div>
                <?php else: ?>
                    <div class="border-t border-stroke pt-3 mt-3">
                        <!-- Enhanced Mobile Sign In Button -->
                        <a href="<?= base_url('/login') ?>" 
                           onclick="closeMobileMenu()"
                           class="flex items-center justify-center gap-2 mx-3 py-3 bg-primary text-white hover:bg-primary/90 focus:ring-2 focus:ring-primary focus:ring-offset-2 rounded-lg text-base font-semibold transition-all duration-200 shadow-sm">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                            Sign In
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    </nav>

    <!-- Mobile Menu Overlay - Removed Alpine.js dependency to fix mobile overlay issue -->

    <!-- Main Content -->
    <main class="min-h-screen bg-gray pt-0">
        <div id="school-id-office-reminder" class="school-id-reminder hidden" role="status">
            <span>School ID pending: present it at the CSPC – Production and Auxiliary Services office, or submit it online.</span>
            <button id="school-id-resume" type="button">Submit ID online</button>
        </div>
        <?= $this->renderSection('content') ?>
    </main>

    <!-- Include Product Variation Modal -->
    <?= $this->include('student/components/product_variation_modal') ?>
    
    <!-- Cart Modal -->
    <?= $this->include('student/components/cart_modal') ?>
    
    <?php /* Quick View Modal DISABLED - Products now redirect directly
    $this->include('student/components/quick_view_modal'); */ ?>
    
    <!-- Setup Modals -->
    <?php if ($showLoginWelcome): ?>
        <?= $this->include('student/components/login_welcome') ?>
    <?php endif; ?>
    <?= $this->include('student/components/password_setup_modal') ?>
    <?= $this->include('student/components/student_id_setup_modal') ?>

    <!-- Setup Loading Indicator -->
    <div id="setup-loading" class="fixed top-4 left-1/2 transform -translate-x-1/2 bg-primary text-white px-6 py-3 rounded-xl shadow-lg z-[998] hidden">
        <div class="flex items-center space-x-3">
            <svg class="animate-spin w-5 h-5" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span class="font-medium">Checking account setup...</span>
        </div>
    </div>

    

    <!-- Toast Notifications -->
    <div id="toast-container" class="fixed top-4 right-4 z-[9999] space-y-2"></div>
    
    <script src="<?= $assetVersion('js/student-shell.js') ?>"></script>
    <script src="<?= $assetVersion('js/student-modals.js') ?>"></script>
    <script src="<?= $assetVersion('js/enhanced-search.js') ?>"></script>
    <?= $this->include('student/components/about_modal') ?>
    <?= $this->renderSection('scripts') ?>
</body>
</html>
