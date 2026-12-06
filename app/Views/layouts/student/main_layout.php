<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php /* CSRF disabled globally - meta tags removed */ ?>
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title><?= $this->renderSection('title') ?: 'PRODAXSYS - Student Portal' ?></title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?= base_url('favicon.ico?v=paxs-20261207') ?>">
    
    <link rel="stylesheet" href="<?= base_url('assets/css/about-modal.css') ?>">

    <!-- App Configuration for JavaScript -->
    <script>
        window.APP_CONFIG = {
            baseUrl: '<?= base_url() ?>',
            csrfToken: '', // CSRF disabled globally
            csrfTokenName: 'csrf_token_name' // Dummy value
        };
    </script>
    
    <!-- Immediate Mobile Menu Hide Script -->
    <script>
        // Immediate execution to hide mobile menus before any other scripts run
        (function() {
            'use strict';
            console.log('🚑 [IMMEDIATE] Hiding mobile menus before page render...');
            
            // Add styles immediately to prevent flash
            const style = document.createElement('style');
            style.textContent = `
                #mobile-menu { display: none !important; }
                #mobile-search { display: none !important; }
                .mobile-menu-container { visibility: hidden; }
            `;
            document.head.appendChild(style);
            
            // Hide elements as soon as DOM starts loading
            document.addEventListener('DOMContentLoaded', function() {
                const mobileMenu = document.getElementById('mobile-menu');
                const mobileSearch = document.getElementById('mobile-search');
                
                if (mobileMenu) {
                    mobileMenu.style.display = 'none';
                    mobileMenu.classList.remove('show', 'block', 'flex', 'visible');
                }
                
                if (mobileSearch) {
                    mobileSearch.style.display = 'none';
                    mobileSearch.classList.remove('show', 'block', 'flex', 'visible');
                }
                
                console.log('🚑 [IMMEDIATE] Mobile menus hidden on DOM ready');
            });
        })();
    </script>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#3C50E0',
                        secondary: '#80CAEE',
                        black: '#1C2434',
                        gray: '#EFF4FB',
                        'gray-2': '#F7F9FC',
                        stroke: '#E2E8F0',
                        bodydark: '#64748B',
                        bodydark1: '#DEE4EE',
                        bodydark2: '#8A99AF',
                        meta: {
                            1: '#DC3545',
                            2: '#EFF2F7',
                            3: '#10B981',
                            4: '#313D4A',
                            5: '#259AE6',
                            6: '#FFBA00',
                            7: '#FF6766',
                            8: '#F0950C',
                            9: '#E5E7EB',
                            10: '#3C50E0'
                        }
                    },
                    spacing: {
                        '4.5': '18px',
                        '5.5': '22px',
                        '6.5': '26px',
                        '7.5': '30px',
                        '8.5': '34px',
                        '9.5': '38px',
                        '10.5': '42px',
                        '11.5': '46px',
                        '12.5': '50px',
                        '13': '52px',
                        '13.5': '54px',
                        '14.5': '58px',
                        '15': '60px',
                        '15.5': '62px',
                        '16.5': '66px',
                        '17': '68px',
                        '17.5': '70px',
                        '18': '72px',
                        '18.5': '74px',
                        '19': '76px',
                        '19.5': '78px',
                        '21': '84px',
                        '21.5': '86px',
                        '22': '88px',
                        '22.5': '90px',
                        '25': '100px',
                        '27': '108px',
                        '27.5': '110px',
                        '30': '120px',
                        '32.5': '130px',
                        '35': '140px',
                        '37.5': '150px',
                        '40': '160px',
                        '42.5': '170px',
                        '45': '180px',
                        '47.5': '190px',
                        '50': '200px',
                        '55': '220px',
                        '60': '240px',
                        '62.5': '250px',
                        '65': '260px',
                        '67.5': '270px',
                        '70': '280px',
                        '72.5': '290px',
                        '75': '300px',
                        '80': '320px',
                        '85': '340px',
                        '90': '360px',
                        '95': '380px',
                        '100': '400px',
                        '110': '440px',
                        '120': '480px',
                        '125': '500px',
                        '130': '520px',
                        '140': '560px',
                        '150': '600px',
                        '165': '660px',
                        '180': '720px',
                        '200': '800px',
                        '280': '1120px'
                    },
                    fontSize: {
                        'title-xxl': ['44px', '55px'],
                        'title-xl': ['36px', '45px'],
                        'title-xl2': ['33px', '41px'],
                        'title-lg': ['28px', '35px'],
                        'title-md': ['24px', '30px'],
                        'title-md2': ['26px', '30px'],
                        'title-sm': ['20px', '26px'],
                        'title-sm2': ['22px', '28px'],
                        'title-xsm': ['18px', '24px']
                    },
                    boxShadow: {
                        'default': '0px 8px 13px -3px rgba(0, 0, 0, 0.07)',
                        'card': '0px 1px 3px rgba(0, 0, 0, 0.12)',
                        'card-2': '0px 1px 2px rgba(0, 0, 0, 0.05)',
                        'switcher': '0px 2px 4px rgba(0, 0, 0, 0.2), inset 0px 2px 2px #FFFFFF, inset 0px -1px 1px rgba(0, 0, 0, 0.1)',
                        'switch-1': '0px 0px 5px rgba(0, 0, 0, 0.15)',
                        '1': '0px 1px 3px rgba(0, 0, 0, 0.08)',
                        '2': '0px 1px 4px rgba(0, 0, 0, 0.12)',
                        '3': '0px 1px 5px rgba(0, 0, 0, 0.14)',
                        '4': '0px 4px 6px -1px rgba(0, 0, 0, 0.1)',
                        '5': '0px 10px 15px -3px rgba(0, 0, 0, 0.1)',
                        '6': '0px 20px 25px -5px rgba(0, 0, 0, 0.1)',
                        '7': '0px 25px 50px -12px rgba(0, 0, 0, 0.25)',
                        '8': '0px 25px 50px -12px rgba(0, 0, 0, 0.25)',
                        '9': '0px 20px 40px -7px rgba(0, 0, 0, 0.3)',
                        '10': '0px 20px 50px -5px rgba(0, 0, 0, 0.15)',
                        '11': '0px 20px 60px -5px rgba(0, 0, 0, 0.3)',
                        '12': '0px 24px 80px -5px rgba(0, 0, 0, 0.25)'
                    },
                    keyframes: {
                        line: {
                            '0%, 100%': { transform: 'translateY(100%)' },
                            '50%': { transform: 'translateY(0%)' }
                        }
                    },
                    animation: {
                        line1: 'line 1s linear infinite',
                        line2: 'line 1s linear infinite 0.33s',
                        line3: 'line 1s linear infinite 0.66s'
                    }
                }
            }
        }
    </script>
    
    <!-- Emergency Admin Function Stubs for Student Context -->
    <!-- These must be defined early to prevent ReferenceErrors -->
    <script>
        // Aggressive function protection - these cannot be overridden
        // Use Object.defineProperty to make functions non-configurable and non-writable
        
        function createProtectedStub(name, message) {
            const stubFunction = function(...args) {
                console.warn(`⚠️ [STUDENT-PROTECTION] Admin function '${name}' called in student context:`, args);
                alert(`${message}\n\nFunction: ${name}\nThis functionality is for administrators only.`);
                return false;
            };
            
            try {
                Object.defineProperty(window, name, {
                    value: stubFunction,
                    writable: false,
                    configurable: false,
                    enumerable: true
                });
                console.log(`✓ [STUDENT-PROTECTION] Protected stub created for: ${name}`);
            } catch (e) {
                // Fallback if property already exists
                window[name] = stubFunction;
                console.log(`⚠️ [STUDENT-PROTECTION] Fallback assignment for: ${name}`);
            }
        }
        
        // Create protected stubs for all admin functions
        createProtectedStub('processManualInput', 'Manual input functionality is not available for students.');
        createProtectedStub('lookupApplicationModal', 'Application lookup is not available for students.');
        createProtectedStub('lookupOrderModal', 'Order lookup is not available for students.');
        createProtectedStub('openQRScanner', 'QR scanner is not available for students.');
        createProtectedStub('openManualEntry', 'Manual entry is not available for students.');
        createProtectedStub('closeQRScanner', 'QR scanner controls are not available for students.');
        createProtectedStub('closeManualEntry', 'Manual entry controls are not available for students.');
        createProtectedStub('handleManualInputKeypress', 'Manual input handling is not available for students.');
        createProtectedStub('initializeQRScanner', 'QR scanner initialization is not available for students.');
        createProtectedStub('processQRResult', 'QR result processing is not available for students.');
        
        // Additional protection - prevent admin layout functions from being called
        createProtectedStub('showOrderCompletionModal', 'Order completion is not available for students.');
        createProtectedStub('showCancelledOrderModal', 'Order cancellation management is not available for students.');
        createProtectedStub('completeOrderFromModal', 'Order completion is not available for students.');
        createProtectedStub('createApplicationModal', 'Application modal creation is not available for students.');
        
        // Immediate execution wrapper to prevent overrides
        (function() {
            'use strict';
            
            // Additional layer of protection - monitor for attempts to override
            const originalDefineProperty = Object.defineProperty;
            const protectedFunctions = [
                'processManualInput', 'lookupApplicationModal', 'lookupOrderModal', 
                'openQRScanner', 'openManualEntry', 'closeQRScanner', 'closeManualEntry',
                'handleManualInputKeypress', 'initializeQRScanner', 'processQRResult',
                'showOrderCompletionModal', 'showCancelledOrderModal', 'completeOrderFromModal',
                'createApplicationModal'
            ];
            
            Object.defineProperty(window, 'defineProperty', {
                value: function(obj, prop, descriptor) {
                    if (obj === window && protectedFunctions.includes(prop)) {
                        console.warn(`⚠️ [STUDENT-PROTECTION] Blocked attempt to override protected function: ${prop}`);
                        return obj;
                    }
                    return originalDefineProperty.call(this, obj, prop, descriptor);
                },
                writable: false,
                configurable: false
            });
        })();
        
        console.log('✓ [STUDENT-PROTECTION] Comprehensive admin function protection loaded successfully');
    </script>
    
    <!-- Alpine.js -->
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Montserrat Font for About Modal -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    

    
    <!-- Custom Styles -->
    <style>
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
        }
        
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #3C50E0;
            border-radius: 3px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: #2563eb;
        }
        
        /* Sticky Navigation Enhancements */
        .sticky-nav {
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }
        
        .sticky-nav.scrolled {
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }
        
        /* Ensure content doesn't hide behind sticky nav */
        body {
            scroll-padding-top: 80px; /* Account for nav height + padding */
        }
        
        /* Smooth scrolling */
        html {
            scroll-behavior: smooth;
        }
        
        /* Mobile Menu Force Hidden - Defensive CSS */
        #mobile-menu {
            display: none !important;
        }
        
        #mobile-menu.show {
            display: block !important;
        }
        
        #mobile-search {
            display: none !important;
        }
        
        #mobile-search.show {
            display: block !important;
        }
        
        /* Ensure proper mobile responsiveness */
        @media (min-width: 768px) {
            #mobile-menu,
            #mobile-search {
                display: none !important;
            }
        }
        
        /* Force hidden state on page load */
        .mobile-menu-container {
            visibility: hidden;
        }
        
        .mobile-menu-container.loaded {
            visibility: visible;
        }
    </style>
    <?= $this->renderSection('styles') ?>
</head>

<?php 
// Load photo helper at the start of body
helper('photo');

// ====================================================================
// COMPREHENSIVE AUTHENTICATION LOGGING FOR DEBUGGING
// ====================================================================
$authDebugLog = [
    'timestamp' => date('Y-m-d H:i:s'),
    'session_id' => session_id(),
    'student_logged_in' => session()->get('student_logged_in'),
    'student_id' => session()->get('student_id'),
    'student_email' => session()->get('student_email'),
    'student_name' => session()->get('student_name'),
    'student_id_number' => session()->get('student_id_number'),
    'has_password' => session()->get('has_password'),
    'needs_password_setup' => session()->get('needs_password_setup'),
    'needs_student_id_setup' => session()->get('needs_student_id_setup'),
    'auth_provider' => session()->get('auth_provider'),
    'is_cspc_email' => session()->get('is_cspc_email'),
    'setup_complete' => session()->get('setup_complete'),
    'all_session_keys' => array_keys($_SESSION ?? []),
];

// Log to CodeIgniter log file
log_message('info', '[MAIN-LAYOUT-AUTH] Session state: ' . json_encode($authDebugLog));

// Determine setup requirements - FIXED: Don't use PHP session for setup detection
// Let the JavaScript API call be the source of truth since it checks the database
// PHP session values may be stale from old logins before the fix was applied
$setupRequired = [];
// REMOVED: PHP-side setup detection - now handled entirely by JavaScript API call
// The API endpoint /api/profile/check-setup-status queries the database directly
// This prevents false positives from stale session data
log_message('info', '[MAIN-LAYOUT-AUTH] Setup detection delegated to JavaScript API call');
?>
<body class="font-inter bg-gray antialiased" data-student-id="<?= session()->get('student_id') ?? '' ?>">
    <!-- Add to Cart Success Modal -->
    <div id="addToCartSuccessModal" class="fixed inset-0 z-[9999] hidden">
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
                                <h3 class="text-base font-semibold leading-6 text-gray-900" id="modal-title">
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
                        <?= $this->include('universal/modal_buttons') ?>
                        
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
                                    <img class="w-full h-full object-cover" 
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
                                            <img class="w-full h-full object-cover" 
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
                            onclick="toggleMobileSearch()"
                            aria-label="Search products"
                            class="p-2 text-black hover:text-primary transition-colors duration-200 mr-2">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </button>
                    
                    <!-- Universal Modal Buttons for Mobile -->
                    <div class="flex items-center space-x-1 mr-2">
                        <?= $this->include('universal/modal_buttons') ?>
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
                            onclick="toggleMobileMenu()"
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
                                <img class="w-full h-full object-cover" 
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
        <?= $this->renderSection('content') ?>
    </main>

    <!-- Include Product Variation Modal -->
    <?= $this->include('student/components/product_variation_modal') ?>
    
    <!-- Cart Modal -->
    <?= $this->include('student/components/cart_modal') ?>
    
    <?php /* Quick View Modal DISABLED - Products now redirect directly
    $this->include('student/components/quick_view_modal'); */ ?>
    
    <!-- Setup Modals -->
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
    
    <!-- Authentication Debug Panel (Development Only) -->
    <?php if (ENVIRONMENT === 'development'): ?>
    <div id="auth-debug-panel" class="fixed bottom-4 right-4 z-50 bg-black/90 text-white p-4 rounded-lg text-xs max-w-sm shadow-lg hidden">
        <h4 class="font-bold mb-2 text-yellow-400">🔐 Auth Debug</h4>
        <div class="space-y-1">
            <div><span class="text-gray-400">Session ID:</span> <?= substr(session_id(), 0, 16) ?>...</div>
            <div><span class="text-gray-400">Logged In:</span> <span class="<?= session()->get('student_logged_in') ? 'text-green-400' : 'text-red-400' ?>"><?= session()->get('student_logged_in') ? 'YES' : 'NO' ?></span></div>
            <div><span class="text-gray-400">Student ID:</span> <?= session()->get('student_id') ?? 'NULL' ?></div>
            <div><span class="text-gray-400">Email:</span> <?= esc(session()->get('student_email') ?? 'NULL') ?></div>
            <div><span class="text-gray-400">Has Password:</span> <span class="<?= session()->get('has_password') ? 'text-green-400' : 'text-red-400' ?>"><?= session()->get('has_password') ? 'YES' : 'NO' ?></span></div>
            <div><span class="text-gray-400">Student ID #:</span> <?= session()->get('student_id_number') ?? 'NULL' ?></div>
            <div><span class="text-gray-400">Is CSPC Email:</span> <span class="<?= $isCspcEmail ?? false ? 'text-green-400' : 'text-yellow-400' ?>"><?= ($isCspcEmail ?? false) ? 'YES' : 'NO' ?></span></div>
            <div><span class="text-gray-400">Setup Required:</span> <span class="text-orange-400"><?= !empty($setupRequired) ? implode(', ', $setupRequired) : 'NONE' ?></span></div>
        </div>
        <button onclick="document.getElementById('auth-debug-panel').classList.add('hidden')" class="mt-2 text-gray-500 hover:text-white">Close</button>
    </div>
    <button onclick="document.getElementById('auth-debug-panel').classList.toggle('hidden')" 
            class="fixed bottom-4 right-4 z-40 bg-purple-600 text-white px-3 py-2 rounded-lg text-xs font-medium hover:bg-purple-700 shadow-lg">
        🔐 Auth
    </button>
    <?php endif; ?>

<!-- Scripts -->
    <script src="<?= base_url('js/universal-modals.js?v=' . time()) ?>"></script>
    <!-- DISABLED: global-cart.js interferes with variation modal system by overriding window.addToCart -->
    <!-- <script src="<?= base_url('js/global-cart.js?v=' . time()) ?>"></script> -->
    <script src="<?= base_url('js/cart.js?v=' . time()) ?>"></script>
    <script src="<?= base_url('js/quick-view.js?v=' . time()) ?>"></script>
    <script src="<?= base_url('js/enhanced-search.js?v=' . time()) ?>"></script>
    <!-- CACHE BUSTER: v<?= time() ?> -->
    <script>
        // ====================================================================
        // COMPREHENSIVE APP CONFIGURATION WITH AUTH DEBUGGING
        // ====================================================================
        window.APP_CONFIG = {
            baseUrl: '<?= base_url() ?>',
            csrfToken: '', // CSRF disabled globally
            isStudent: <?= session()->get('student_logged_in') ? 'true' : 'false' ?>,
            cartCount: <?= session()->get('cart_count') ?? 0 ?>,
            studentId: <?= session()->get('student_id') ?? 'null' ?>,
            
            // Universal Modal System Configuration
            userType: '<?= session()->get('student_logged_in') ? 'student' : 'guest' ?>',
            userId: <?= session()->get('student_id') ?? 'null' ?>,
            isAuthenticated: <?= session()->get('student_logged_in') ? 'true' : 'false' ?>,
            isAdmin: false,
            isCashier: false,
            isGSU: false,
            
            // ====================================================================
            // AUTHENTICATION DEBUG DATA - CRITICAL FOR SETUP MODAL DEBUGGING
            // ====================================================================
            auth: {
                studentLoggedIn: <?= session()->get('student_logged_in') ? 'true' : 'false' ?>,
                studentId: <?= session()->get('student_id') ?? 'null' ?>,
                studentEmail: '<?= esc(session()->get('student_email') ?? '') ?>',
                studentName: '<?= esc(session()->get('student_name') ?? '') ?>',
                studentIdNumber: '<?= esc(session()->get('student_id_number') ?? '') ?>',
                hasPassword: <?= session()->get('has_password') ? 'true' : 'false' ?>,
                needsPasswordSetup: <?= session()->get('needs_password_setup') ? 'true' : 'false' ?>,
                needsStudentIdSetup: <?= session()->get('needs_student_id_setup') ? 'true' : 'false' ?>,
                authProvider: '<?= esc(session()->get('auth_provider') ?? '') ?>',
                isCspcEmail: <?= isset($isCspcEmail) && $isCspcEmail ? 'true' : 'false' ?>,
                setupComplete: <?= session()->get('setup_complete') ? 'true' : 'false' ?>,
                setupRequired: <?= json_encode($setupRequired ?? []) ?>,
                sessionId: '<?= substr(session_id(), 0, 16) ?>'
            },
            
            colors: {
                primary: '#3C50E0',
                secondary: '#80CAEE', 
                success: '#219653',
                warning: '#FFA70B',
                danger: '#D34053',
                black: '#1C2434',
                gray: '#EFF4FB',
                stroke: '#E2E8F0'
            }
        };
        
        // ====================================================================
        // COMPREHENSIVE AUTHENTICATION DEBUG LOGGING
        // ====================================================================
        console.log('%c🔐 [MAIN-LAYOUT-AUTH] === AUTHENTICATION STATE ===', 'background: #6366f1; color: white; padding: 4px 8px; font-weight: bold;');
        console.log('🔐 [AUTH] Session ID:', window.APP_CONFIG.auth.sessionId);
        console.log('🔐 [AUTH] Student Logged In:', window.APP_CONFIG.auth.studentLoggedIn);
        console.log('🔐 [AUTH] Student ID:', window.APP_CONFIG.auth.studentId);
        console.log('🔐 [AUTH] Student Email:', window.APP_CONFIG.auth.studentEmail);
        console.log('🔐 [AUTH] Student Name:', window.APP_CONFIG.auth.studentName);
        console.log('🔐 [AUTH] Student ID Number:', window.APP_CONFIG.auth.studentIdNumber || 'NOT SET');
        console.log('🔐 [AUTH] Has Password:', window.APP_CONFIG.auth.hasPassword);
        console.log('🔐 [AUTH] Needs Password Setup:', window.APP_CONFIG.auth.needsPasswordSetup);
        console.log('🔐 [AUTH] Needs Student ID Setup:', window.APP_CONFIG.auth.needsStudentIdSetup);
        console.log('🔐 [AUTH] Auth Provider:', window.APP_CONFIG.auth.authProvider);
        console.log('🔐 [AUTH] Is CSPC Email:', window.APP_CONFIG.auth.isCspcEmail);
        console.log('🔐 [AUTH] Setup Complete:', window.APP_CONFIG.auth.setupComplete);
        console.log('%c🔐 [AUTH] Setup Required:', 'color: orange; font-weight: bold;', window.APP_CONFIG.auth.setupRequired);
        
        // Debug cart configuration
        console.log('🚿️ [MAIN-LAYOUT] APP_CONFIG loaded:', {
            baseUrl: window.APP_CONFIG.baseUrl,
            isStudent: window.APP_CONFIG.isStudent,
            studentId: window.APP_CONFIG.studentId,
            cartCount: window.APP_CONFIG.cartCount
        });
        
        // ====================================================================
        // AUTO-TRIGGER SETUP MODALS - API-BASED ONLY (DATABASE SOURCE OF TRUTH)
        // ====================================================================
        // FIXED: Removed PHP session-based trigger - now ONLY uses API call
        // which queries the database directly for accurate has_password status
        (function() {
            'use strict';
            
            // REMOVED: PHP session-based setup detection
            // The API endpoint /api/profile/check-setup-status is the ONLY source of truth
            // This prevents stale session data from incorrectly showing the modal
            console.log('✅ [SETUP-TRIGGER] Setup detection delegated to API call only (no PHP session trigger)');
        })();

        // Enhanced Toast Notification System
        window.Utils = {
            showToast: function(message, type = 'info', duration = 4000) {
                const container = document.getElementById('toast-container');
                const toast = document.createElement('div');
                
                const colors = {
                    success: 'bg-meta-3 text-white',
                    error: 'bg-meta-1 text-white', 
                    warning: 'bg-meta-6 text-black',
                    info: 'bg-primary text-white'
                };

                toast.className = `${colors[type] || colors.info} px-6 py-4 rounded-lg shadow-card transform translate-x-full transition-transform duration-300 max-w-80`;
                toast.innerHTML = `
                    <div class="flex items-center">
                        <div class="flex-1">
                            <p class="font-medium text-sm">${message}</p>
                        </div>
                        <button onclick="this.parentElement.parentElement.remove()" class="ml-4 text-sm opacity-75 hover:opacity-100">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
                            </svg>
                        </button>
                    </div>
                `;
                
                container.appendChild(toast);
                
                setTimeout(() => toast.classList.remove('translate-x-full'), 100);
                setTimeout(() => {
                    toast.classList.add('translate-x-full');
                    setTimeout(() => toast.remove(), 300);
                }, duration);
            },
            
            // Helper function to check if email is CSPC
            isCspcEmail: function(email) {
                if (!email) return false;
                const emailLower = email.toLowerCase().trim();
                return emailLower.endsWith('@cspc.edu.ph') || emailLower.endsWith('@my.cspc.edu.ph');
            }
        };

        // Cart Functions
        function toggleCartModal() {
            console.log('🛒 [MAIN-LAYOUT] toggleCartModal() called');
            
            const modal = document.getElementById('cart-modal');
            if (modal) {
                const isHidden = modal.classList.contains('hidden');
                modal.classList.toggle('hidden');
                document.body.style.overflow = modal.classList.contains('hidden') ? 'auto' : 'hidden';
                
                // Force refresh cart when opening
                if (!modal.classList.contains('hidden')) {
                    console.log('🛒 [MAIN-LAYOUT] Modal opened, refreshing cart');
                    
                    // Try multiple refresh methods
                    if (window.refreshCartModal) {
                        window.refreshCartModal();
                    }
                    
                    if (window.cartManager) {
                        window.cartManager.loadCartItems();
                    }
                    
                    // Dispatch event as backup
                    document.dispatchEvent(new CustomEvent('cart-modal-opened'));
                }
            }
        }

        function updateCartBadge(count) {
            console.log('🔄 [CART-BADGE] Updating cart badge, count:', count, 'isStudent:', window.APP_CONFIG?.isStudent);
            
            const badges = ['cart-badge', 'mobile-cart-badge'];
            badges.forEach(badgeId => {
                const badge = document.getElementById(badgeId);
                if (badge) {
                    // Only show cart count if user is authenticated
                    if (window.APP_CONFIG?.isStudent) {
                        badge.textContent = count;
                        badge.classList.toggle('hidden', count === 0);
                    } else {
                        // Hide badge completely when not authenticated
                        badge.textContent = '0';
                        badge.classList.add('hidden');
                    }
                }
            });
            window.APP_CONFIG.cartCount = window.APP_CONFIG?.isStudent ? count : 0;
        }


        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            console.log('🎨 [CUSTOM-TAILWIND] Main layout loaded with custom configuration');
            
            // Initialize sticky navigation scroll effect
            initializeStickyNavigation();
            
            // Ensure mobile menu and mobile search are hidden on page load
            forceMobileMenusHidden();
            
            // Defensive code for modals
            const modals = ['cart-modal', 'notificationModal', 'preOrdersModal'];
            modals.forEach(modalId => {
                const modal = document.getElementById(modalId);
                if (modal && !modal.classList.contains('hidden')) {
                    modal.classList.add('hidden');
                    console.log('🔧 [DEFENSIVE] Closed modal:', modalId);
                }
            });
            
            // Reset body overflow
            document.body.style.overflow = 'auto';
            
            // Check for setup requirements immediately
            checkSetupRequirements();
        });
        
        // Mobile menu functions
        function toggleMobileMenu() {
            const mobileMenu = document.getElementById('mobile-menu');
            const menuIcon = document.getElementById('menu-icon');
            const closeIcon = document.getElementById('close-icon');
            
            if (mobileMenu.classList.contains('hidden')) {
                mobileMenu.classList.remove('hidden');
                menuIcon.classList.add('hidden');
                closeIcon.classList.remove('hidden');
            } else {
                mobileMenu.classList.add('hidden');
                menuIcon.classList.remove('hidden');
                closeIcon.classList.add('hidden');
            }
        }
        
        function closeMobileMenu() {
            const mobileMenu = document.getElementById('mobile-menu');
            const menuIcon = document.getElementById('menu-icon');
            const closeIcon = document.getElementById('close-icon');
            
            mobileMenu.classList.add('hidden');
            menuIcon.classList.remove('hidden');
            closeIcon.classList.add('hidden');
        }
        
        function toggleMobileSearch() {
            const mobileSearch = document.getElementById('mobile-search');
            if (mobileSearch.classList.contains('hidden')) {
                mobileSearch.classList.remove('hidden');
                const input = mobileSearch.querySelector('input');
                if (input) input.focus();
            } else {
                mobileSearch.classList.add('hidden');
            }
        }
        
        // Close mobile menu when clicking outside
        document.addEventListener('click', function(event) {
            const mobileMenu = document.getElementById('mobile-menu');
            const mobileMenuButton = event.target.closest('button[onclick="toggleMobileMenu()"]');
            
            if (!mobileMenuButton && !mobileMenu.contains(event.target)) {
                closeMobileMenu();
            }
        });
        
        // Check if setup is required for logged-in users
        function checkSetupRequirements() {
            // Only check for logged-in students - CRITICAL CHECK
            if (!window.APP_CONFIG.isStudent || !window.APP_CONFIG.studentId) {
                console.log('🔍 [SETUP] Skipping setup check - user not authenticated');
                return;
            }
            
            console.log('🔍 Checking setup requirements...');
            
            // Check URL parameters for setup requirements (passed from login)
            const urlParams = new URLSearchParams(window.location.search);
            const setupParam = urlParams.get('setup');
            
            if (setupParam) {
                const setupRequired = setupParam.split(',');
                window.studentSetupRequired = setupRequired;
                
                console.log('📋 Setup required from URL:', setupRequired);
                
                // Remove the parameter from URL
                const newUrl = window.location.protocol + '//' + window.location.host + window.location.pathname;
                window.history.replaceState({}, document.title, newUrl);
                
                // Show setup modals immediately
                setTimeout(() => {
                    showSetupModalsInSequence(setupRequired);
                }, 500);
                
                return;
            }
            
            // Show loading indicator
            const loadingIndicator = document.getElementById('setup-loading');
            if (loadingIndicator) {
                loadingIndicator.classList.remove('hidden');
            }
            
            // If no URL parameter, check via API call
            // Build API URL properly without double slashes
            const baseUrl = window.APP_CONFIG.baseUrl.replace(/\/$/, ''); // Remove trailing slash
            fetch(baseUrl + '/api/profile/check-setup-status', {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': window.APP_CONFIG.csrfToken
                }
            })
            .then(response => response.json())
            .then(data => {
                // Hide loading indicator
                if (loadingIndicator) {
                    loadingIndicator.classList.add('hidden');
                }
                
                if (data.success && data.setup_required && data.setup_required.length > 0) {
                    console.log('📋 Setup required from API:', data.setup_required);
                    console.log('📧 Student status:', data.student_status);
                    window.studentSetupRequired = data.setup_required;
                    
                    setTimeout(() => {
                        showSetupModalsInSequence(data.setup_required);
                    }, 500);
                } else {
                    console.log('✅ No setup required - user account is complete');
                    if (data.student_status) {
                        console.log('📊 Account status:', {
                            hasPassword: data.student_status.has_password,
                            hasStudentId: data.student_status.has_student_id,
                            isCspcEmail: data.student_status.is_cspc_email
                        });
                    }
                }
            })
            .catch(error => {
                // Hide loading indicator
                if (loadingIndicator) {
                    loadingIndicator.classList.add('hidden');
                }
                console.error('❌ Error checking setup status:', error);
            });
        }
        
        // Show setup modals in the correct sequence
        function showSetupModalsInSequence(setupRequired) {
            if (setupRequired.includes('password')) {
                console.log('🔑 Showing password setup modal');
                showPasswordSetupModal();
            } else if (setupRequired.includes('student_id')) {
                console.log('🆔 Showing student ID setup modal (CSPC email verified)');
                showStudentIdSetupModal();
            }
        }
        
        // ====================================================================
        // NOTIFICATION SYSTEM - DISABLED (Using universal-modals.js instead)
        // ====================================================================
        // IMPORTANT: This was causing duplicate polling alongside universal-modals.js
        // and enhanced-notification-system.js. All three systems were running simultaneously,
        // causing 3x the API requests and hitting CPU limits on free hosting.
        //
        // Notification polling is now handled ONLY by universal-modals.js (60 second intervals)
        // with adaptive backoff when rate limited.
        //
        // DO NOT re-enable this - it will cause duplicate requests!
        // ====================================================================
        
        console.log('📵 [NOTIFICATIONS] Student layout notification polling DISABLED - using universal-modals.js instead');
        
        // Stub functions for backward compatibility (in case other code calls them)
        window.NotificationSystem = {
            checkForUpdates: () => console.log('[NOTIFICATIONS] Delegated to universal-modals.js'),
            playNotificationSound: () => {
                if (window.playNotificationSound) {
                    window.playNotificationSound();
                }
            },
            toggleNotificationSound: () => {
                if (typeof toggleNotificationSound === 'function') {
                    return toggleNotificationSound();
                }
                return true;
            },
            stopNotificationPolling: () => console.log('[NOTIFICATIONS] Delegated to universal-modals.js'),
            getSoundEnabled: () => true
        };
        
        // Modal control functions
        window.openAddToCartModal = function(productId, productName) {
            const modal = document.getElementById('addToCartSuccessModal');
            const messageElement = document.getElementById('modalMessage');
            const removeBtn = document.getElementById('removeFromPreOrderBtn');
            
            // Update message with product name
            messageElement.textContent = `"${productName}" has been successfully added to your cart. Would you like to remove it from your pre-orders list?`;
            
            // Set up the remove button click handler
            removeBtn.onclick = function() {
                if (typeof removeFromPreOrders === 'function') {
                    removeFromPreOrders(productId);
                }
                closeAddToCartModal();
            };
            
            // Show modal
            modal.classList.remove('hidden');
        };
        
        window.closeAddToCartModal = function() {
            const modal = document.getElementById('addToCartSuccessModal');
            modal.classList.add('hidden');
        };
        
        // Handle keyboard events for modal
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                const modal = document.getElementById('addToCartSuccessModal');
                if (modal && !modal.classList.contains('hidden')) {
                    closeAddToCartModal();
                }
            }
        });
        
        // Global removeFromPreOrders function for pre-order modal
        // This overrides the universal-modals.js version to add proper animation
        window.removeFromPreOrders = function(productId) {
            if (!productId) return;
            
            console.log('[MAIN-LAYOUT] Removing product from pre-orders with animation:', productId);
            
            // Find the pre-order item
            const item = document.querySelector(`[data-product-id="${productId}"]`);
            if (!item) {
                console.warn('Pre-order item not found for product ID:', productId);
                return;
            }
            
            // Add removing animation class
            item.classList.add('removing');
            item.style.opacity = '0.5';
            item.style.pointerEvents = 'none';
            
            fetch(window.APP_CONFIG.baseUrl + '/student/pre-orders/remove', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ product_id: productId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Start removal animation
                    item.style.transition = 'all 0.5s ease-out';
                    item.style.transform = 'translateX(-100%)';
                    item.style.height = '0px';
                    item.style.paddingTop = '0px';
                    item.style.paddingBottom = '0px';
                    item.style.marginTop = '0px';
                    item.style.marginBottom = '0px';
                    item.style.overflow = 'hidden';
                    
                    // Remove item from DOM after animation
                    setTimeout(() => {
                        item.remove();
                        
                        // Check if pre-orders is now empty
                        const remainingItems = document.querySelectorAll('.pre-order-item:not(.removing)');
                        if (remainingItems.length === 0) {
                            // Reload modal to show empty state
                            if (typeof window.loadPreOrdersModal === 'function') {
                                setTimeout(() => {
                                    window.loadPreOrdersModal();
                                }, 100);
                            }
                        }
                        
                        // Update pre-orders count badge
                        if (typeof window.updateCounts === 'function') {
                            window.updateCounts();
                        }
                        
                        // Update pre-orders count in header manually
                        const countElements = document.querySelectorAll('[data-preorders-count], .preorder-count-badge');
                        countElements.forEach(el => {
                            const currentCount = parseInt(el.textContent) || 0;
                            const newCount = Math.max(0, currentCount - 1);
                            el.textContent = newCount;
                            
                            if (newCount === 0) {
                                el.classList.add('hidden');
                            }
                        });
                    }, 500);
                    
                    // Update product buttons on main page
                    if (typeof window.updateProductPreOrderButton === 'function') {
                        window.updateProductPreOrderButton(productId, false);
                    }
                    
                    // Show success message
                    if (window.Utils?.showToast) {
                        window.Utils.showToast(data.message || 'Removed from pre-orders', 'success');
                    }
                } else {
                    // Restore visual state on error
                    item.classList.remove('removing');
                    item.style.opacity = '1';
                    item.style.pointerEvents = 'auto';
                    item.style.transform = '';
                    item.style.transition = '';
                    
                    if (window.Utils?.showToast) {
                        window.Utils.showToast(data.message || 'Failed to remove from pre-orders', 'error');
                    }
                }
            })
            .catch(error => {
                console.error('Error removing from pre-orders:', error);
                
                // Restore visual state on error
                item.classList.remove('removing');
                item.style.opacity = '1';
                item.style.pointerEvents = 'auto';
                item.style.transform = '';
                item.style.transition = '';
                
                if (window.Utils?.showToast) {
                    window.Utils.showToast('Failed to remove from pre-orders', 'error');
                }
            });
        };
        
        // Global addToCartFromPreOrder function for pre-order modal compatibility
        window.addToCartFromPreOrder = function(productId) {
            if (!productId) return;
            
            // Add visual feedback
            const button = event.target;
            const originalText = button.textContent;
            button.disabled = true;
            button.textContent = 'Adding...';
            
            // Use the correct API endpoint from routes
            fetch(window.APP_CONFIG.baseUrl + '/api/cart/add', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ 
                    product_id: productId, 
                    quantity: 1 
                })
            })
            .then(response => response.json())
            .then(data => {
                // Restore button state
                button.disabled = false;
                button.textContent = originalText;
                
                if (data.success) {
                    if (window.Utils?.showToast) {
                        window.Utils.showToast(data.message || 'Added to cart!', 'success');
                    }
                    
                    // Update cart count if available
                    if (data.cart_count !== undefined) {
                        // Update cart count badge manually
                        const cartBadges = document.querySelectorAll('.cart-count-badge, [data-cart-count]');
                        cartBadges.forEach(badge => {
                            if (data.cart_count > 0) {
                                badge.textContent = data.cart_count;
                                badge.classList.remove('hidden');
                            }
                        });
                    }
                    
                    // Get product name from button context or data attributes
                    let productName = 'Item';
                    const productContainer = button.closest('[data-product-name]');
                    if (productContainer) {
                        productName = productContainer.getAttribute('data-product-name');
                    } else {
                        // Try to find product name in nearby elements
                        const nameElement = button.closest('.pre-order-item')?.querySelector('h4');
                        if (nameElement) {
                            productName = nameElement.textContent.trim();
                        }
                    }
                    
                    // Show modal instead of alert after delay
                    setTimeout(() => {
                        openAddToCartModal(productId, productName);
                    }, 1000);
                } else {
                    if (window.Utils?.showToast) {
                        window.Utils.showToast(data.message || 'Failed to add to cart', 'error');
                    }
                }
            })
            .catch(error => {
                console.error('Error adding to cart:', error);
                
                // Restore button state
                button.disabled = false;
                button.textContent = originalText;
                
                if (window.Utils?.showToast) {
                    window.Utils.showToast('Failed to add to cart', 'error');
                }
            });
        };
        
        // Stub functions to prevent admin QR scanner errors when accessed in student context
        // These functions provide fallbacks if admin functionality is accidentally loaded
        window.processManualInput = function(type) {
            console.warn('⚠️ Admin QR scanner function called in student context');
            alert('This functionality is not available for students. Please contact an administrator.');
        };
        
        window.lookupApplicationModal = function(applicationNumber) {
            console.warn('⚠️ Admin application lookup function called in student context');
            alert('Application lookup is not available for students. Please contact an administrator.');
        };
        
        window.lookupOrderModal = function(orderIdentifier, type) {
            console.warn('⚠️ Admin order lookup function called in student context');
            alert('Order lookup is not available for students. Please contact an administrator.');
        };
        
        window.openQRScanner = function() {
            console.warn('⚠️ Admin QR scanner function called in student context');
            alert('QR scanner is not available for students. Please contact an administrator.');
        };
        
        window.openManualEntry = function() {
            console.warn('⚠️ Admin manual entry function called in student context');
            alert('Manual entry is not available for students. Please contact an administrator.');
        };
        
        // Global utility functions for pre-orders
        window.updatePreOrdersCount = function() {
            // Update pre-orders count badge in header/navbar
            fetch(window.APP_CONFIG.baseUrl + '/student/pre-orders/count', {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const countElements = document.querySelectorAll('[data-preorders-count]');
                    countElements.forEach(el => {
                        el.textContent = data.count || 0;
                        
                        const badge = el.closest('.badge, .count-badge');
                        if (data.count > 0) {
                            badge?.classList.remove('hidden');
                        } else {
                            badge?.classList.add('hidden');
                        }
                    });
                }
            })
            .catch(error => {
                console.error('Error updating pre-orders count:', error);
            });
        };
        
        window.updateProductPreOrderButton = function(productId, isPreOrdered) {
            // Update pre-order buttons on product cards/lists
            const buttons = document.querySelectorAll(`[data-product-id="${productId}"] .pre-order-btn`);
            buttons.forEach(btn => {
                if (isPreOrdered) {
                    btn.textContent = 'Remove from Pre-orders';
                    btn.classList.remove('bg-orange-500', 'hover:bg-orange-600');
                    btn.classList.add('bg-red-500', 'hover:bg-red-600');
                } else {
                    btn.textContent = 'Pre-order';
                    btn.classList.remove('bg-red-500', 'hover:bg-red-600');
                    btn.classList.add('bg-orange-500', 'hover:bg-orange-600');
                }
            });
        };
        
        
        
        // ====================================================================
        // STICKY NAVIGATION SYSTEM
        // ====================================================================
        
        // Initialize sticky navigation scroll effects
        function initializeStickyNavigation() {
            const nav = document.getElementById('main-navigation');
            if (!nav) {
                console.warn('⚠️ [STICKY-NAV] Navigation element not found');
                return;
            }
            
            let lastScrollTop = 0;
            let isScrolled = false;
            
            // Handle scroll events with throttling for performance
            let ticking = false;
            
            function handleScroll() {
                if (!ticking) {
                    requestAnimationFrame(() => {
                        updateNavigation();
                        ticking = false;
                    });
                    ticking = true;
                }
            }
            
            function updateNavigation() {
                const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
                
                // Add scrolled class when scrolled down
                if (scrollTop > 20 && !isScrolled) {
                    nav.classList.add('scrolled');
                    isScrolled = true;
                    console.log('📜 [STICKY-NAV] Added scrolled effect');
                } else if (scrollTop <= 20 && isScrolled) {
                    nav.classList.remove('scrolled');
                    isScrolled = false;
                    console.log('📜 [STICKY-NAV] Removed scrolled effect');
                }
                
                lastScrollTop = scrollTop;
            }
            
            // Add scroll event listener
            window.addEventListener('scroll', handleScroll, { passive: true });
            
            // Initial check in case page is loaded scrolled
            updateNavigation();
            
            console.log('✅ [STICKY-NAV] Sticky navigation initialized');
        }
        
        // ====================================================================
        // MOBILE MENU FUNCTIONS - COMPREHENSIVE FIX
        // ====================================================================
        
        // Force mobile menus to be hidden on page load (defensive)
        function forceMobileMenusHidden() {
            console.log('🔒 [MOBILE-MENU] Starting comprehensive mobile menu reset...');
            
            // Remove all Tailwind classes that might show the menu
            const mobileMenu = document.getElementById('mobile-menu');
            const mobileSearch = document.getElementById('mobile-search');
            const menuIcon = document.getElementById('menu-icon');
            const closeIcon = document.getElementById('close-icon');
            const container = document.querySelector('.mobile-menu-container');
            
            if (mobileMenu) {
                // Remove any classes that might show it
                mobileMenu.classList.remove('show', 'block', 'flex');
                mobileMenu.classList.add('mobile-hidden');
                mobileMenu.style.display = 'none';
                console.log('🔒 [MOBILE-MENU] Mobile menu forced hidden');
            }
            
            if (mobileSearch) {
                mobileSearch.classList.remove('show', 'block', 'flex');
                mobileSearch.classList.add('mobile-hidden');
                mobileSearch.style.display = 'none';
                console.log('🔒 [MOBILE-MENU] Mobile search forced hidden');
            }
            
            // Ensure hamburger icon is visible and close icon is hidden
            if (menuIcon && closeIcon) {
                menuIcon.classList.remove('hidden');
                menuIcon.style.display = 'block';
                closeIcon.classList.add('hidden');
                closeIcon.style.display = 'none';
                console.log('🔒 [MOBILE-MENU] Menu icons reset to default state');
            }
            
            // Make container visible after setup
            if (container) {
                container.classList.add('loaded');
            }
            
            console.log('✅ [MOBILE-MENU] Comprehensive mobile menu reset complete');
        }
        
        function toggleMobileMenu() {
            console.log('📱 [MOBILE-MENU] Toggle mobile menu called');
            
            const mobileMenu = document.getElementById('mobile-menu');
            const menuIcon = document.getElementById('menu-icon');
            const closeIcon = document.getElementById('close-icon');
            
            if (!mobileMenu || !menuIcon || !closeIcon) {
                console.warn('⚠️ [MOBILE-MENU] Required elements not found');
                return;
            }
            
            const isCurrentlyShown = mobileMenu.classList.contains('show') || mobileMenu.style.display === 'block';
            
            if (isCurrentlyShown) {
                // Hide menu
                mobileMenu.classList.remove('show');
                mobileMenu.style.display = 'none';
                menuIcon.classList.remove('hidden');
                menuIcon.style.display = 'block';
                closeIcon.classList.add('hidden');
                closeIcon.style.display = 'none';
                console.log('📱 [MOBILE-MENU] Mobile menu hidden');
            } else {
                // Show menu
                mobileMenu.classList.add('show');
                mobileMenu.style.display = 'block';
                menuIcon.classList.add('hidden');
                menuIcon.style.display = 'none';
                closeIcon.classList.remove('hidden');
                closeIcon.style.display = 'block';
                console.log('📱 [MOBILE-MENU] Mobile menu shown');
            }
        }
        
        function closeMobileMenu() {
            console.log('📱 [MOBILE-MENU] Close mobile menu called');
            
            const mobileMenu = document.getElementById('mobile-menu');
            const menuIcon = document.getElementById('menu-icon');
            const closeIcon = document.getElementById('close-icon');
            
            if (mobileMenu) {
                mobileMenu.classList.remove('show');
                mobileMenu.style.display = 'none';
            }
            
            if (menuIcon && closeIcon) {
                menuIcon.classList.remove('hidden');
                menuIcon.style.display = 'block';
                closeIcon.classList.add('hidden');
                closeIcon.style.display = 'none';
            }
            
            console.log('📱 [MOBILE-MENU] Mobile menu closed');
        }
        
        function toggleMobileSearch() {
            console.log('🔍 [MOBILE-SEARCH] Toggle mobile search called');
            
            const mobileSearch = document.getElementById('mobile-search');
            if (!mobileSearch) {
                console.warn('⚠️ [MOBILE-SEARCH] Mobile search element not found');
                return;
            }
            
            const isCurrentlyShown = mobileSearch.classList.contains('show') || mobileSearch.style.display === 'block';
            
            if (isCurrentlyShown) {
                mobileSearch.classList.remove('show');
                mobileSearch.style.display = 'none';
                console.log('🔍 [MOBILE-SEARCH] Mobile search hidden');
            } else {
                mobileSearch.classList.add('show');
                mobileSearch.style.display = 'block';
                const input = mobileSearch.querySelector('input');
                if (input) {
                    setTimeout(() => input.focus(), 100);
                }
                console.log('🔍 [MOBILE-SEARCH] Mobile search shown');
            }
        }
        
        // Close mobile menu when clicking outside
        document.addEventListener('click', function(event) {
            const mobileMenu = document.getElementById('mobile-menu');
            const mobileMenuButton = event.target.closest('button[onclick="toggleMobileMenu()"]');
            
            if (mobileMenu && !mobileMenuButton && !mobileMenu.contains(event.target)) {
                const isShown = mobileMenu.classList.contains('show') || mobileMenu.style.display === 'block';
                if (isShown) {
                    closeMobileMenu();
                    console.log('📱 [MOBILE-MENU] Closed via outside click');
                }
            }
        });
        
        // Prevent scroll on mobile menu open
        function preventBodyScroll(prevent) {
            if (prevent) {
                document.body.style.overflow = 'hidden';
            } else {
                document.body.style.overflow = 'auto';
            }
        }
        
        // Make functions globally available
        window.toggleMobileMenu = toggleMobileMenu;
        window.closeMobileMenu = closeMobileMenu;
        window.toggleMobileSearch = toggleMobileSearch;
        
        // ====================================================================
        // UNIVERSAL NOTIFICATION SYSTEM (REPLACED EMBEDDED SYSTEM)
        // ====================================================================
        
        // Initialize notification system when DOM is ready
        document.addEventListener('DOMContentLoaded', () => {
            console.log('🔔 Universal modals system is handling notifications');
        });

    </script>

    <!-- Universal Modal System -->
    <script src="<?= base_url('js/universal-modals.js') ?>"></script>
    
    <!-- Console Error Fixes -->
    <script src="<?= base_url('js/console-error-fixes.js') ?>"></script>
    
    <!-- Quick View Functionality -->
    <script src="<?= base_url('js/quick-view.js') ?>"></script>

    <!-- NOTE: Modals already included above - DO NOT DUPLICATE -->
    <!-- product_variation_modal, cart_modal, password_setup_modal, student_id_setup_modal -->
    
    <!-- Setup Check Script -->
    <script>
        document.addEventListener('DOMContentLoaded', async function() {
            // ====================================================================
            // CRITICAL: Only run setup check for authenticated students
            // This prevents console errors when users are not logged in
            // ====================================================================
            if (!window.APP_CONFIG?.isStudent || !window.APP_CONFIG?.studentId) {
                console.log('🔍 [SETUP-CHECK] Skipping - user not authenticated');
                return;
            }
            
            console.log('🔍 [SETUP-CHECK] === SETUP STATUS CHECK STARTING ===');
            console.log('🔍 [SETUP-CHECK] DOM loaded at:', new Date().toISOString());
            console.log('🔍 [SETUP-CHECK] Current URL:', window.location.href);
            console.log('🔍 [SETUP-CHECK] APP_CONFIG available:', !!window.APP_CONFIG);
            console.log('🔍 [SETUP-CHECK] Base URL:', window.APP_CONFIG?.baseUrl);
            console.log('🔍 [SETUP-CHECK] CSRF Token:', window.APP_CONFIG?.csrfToken ? '[PRESENT]' : '[MISSING]');
            
            // Check URL parameters for forced setup
            const urlParams = new URLSearchParams(window.location.search);
            const setupParam = urlParams.get('setup');
            console.log('🔍 [SETUP-CHECK] URL setup parameter:', setupParam);
            
            if (setupParam) {
                const setupRequired = setupParam.split(',').map(s => s.trim());
                console.log('📝 Setup required from URL:', setupRequired);
                
                if (setupRequired.includes('student_id')) {
                    console.log('🆔 [SETUP-CHECK] URL requests Student ID setup - showing modal immediately');
                    if (typeof showStudentIdSetupModal === 'function') {
                        console.log('🆔 [SETUP-CHECK] showStudentIdSetupModal function found - calling it');
                        showStudentIdSetupModal();
                        return; // Skip API check since URL parameter overrides
                    } else {
                        console.error('❌ [SETUP-CHECK] showStudentIdSetupModal function not found!');
                    }
                }
            }
            
            // API check for setup requirements
            console.log('🌐 [SETUP-CHECK] Making API call to check setup status...');
            
            try {
                // Build API URL properly without double slashes
                const baseUrl = window.APP_CONFIG.baseUrl.replace(/\/$/, ''); // Remove trailing slash
                const apiUrl = baseUrl + '/api/profile/check-setup-status';
                console.log('🌐 [SETUP-CHECK] API URL:', apiUrl);
                
                const response = await fetch(apiUrl, {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': window.APP_CONFIG.csrfToken
                    }
                });
                
                console.log('🌐 [SETUP-CHECK] API response received:', {
                    status: response.status,
                    statusText: response.statusText,
                    ok: response.ok
                });
                
                if (!response.ok) {
                    console.error('❌ [SETUP-CHECK] Setup status check failed:', response.status);
                    return;
                }
                
                const responseText = await response.text();
                console.log('🌐 [SETUP-CHECK] Raw response text:', responseText);
                
                let data;
                try {
                    data = JSON.parse(responseText);
                } catch (parseError) {
                    console.error('❌ [SETUP-CHECK] Failed to parse JSON response:', parseError);
                    console.error('❌ [SETUP-CHECK] Raw response:', responseText);
                    return;
                }
                console.log('✅ [SETUP-CHECK] Parsed setup data:', data);
                
                if (data.success && data.setup_required && data.setup_required.length > 0) {
                    console.log('🆔 [SETUP-CHECK] Setup required items:', data.setup_required);
                    console.log('🆔 [SETUP-CHECK] Student status:', data.student_status);
                    
                    // Check if password is needed first
                    if (data.setup_required.includes('password')) {
                        console.log('🔐 [SETUP-CHECK] Password setup required - showing modal');
                        if (typeof showPasswordSetupModal === 'function') {
                            console.log('🔐 [SETUP-CHECK] showPasswordSetupModal function found - calling it');
                            showPasswordSetupModal();
                        } else {
                            console.error('❌ [SETUP-CHECK] showPasswordSetupModal function not found');
                        }
                    }
                    // Student ID will be checked after password is set
                    else if (data.setup_required.includes('student_id')) {
                        console.log('🆔 [SETUP-CHECK] Student ID setup required - showing modal');
                        console.log('🆔 [SETUP-CHECK] Checking if showStudentIdSetupModal function exists...');
                        if (typeof showStudentIdSetupModal === 'function') {
                            console.log('🆔 [SETUP-CHECK] showStudentIdSetupModal function found - calling it');
                            showStudentIdSetupModal();
                        } else {
                            console.error('❌ [SETUP-CHECK] showStudentIdSetupModal function not found');
                            console.error('❌ [SETUP-CHECK] Available functions:', Object.getOwnPropertyNames(window).filter(name => name.includes('Setup')));
                        }
                    }
                } else {
                    console.log('✅ [SETUP-CHECK] No setup required - user profile is complete');
                }
            } catch (error) {
                console.error('❌ [SETUP-CHECK] === ERROR IN SETUP CHECK ===');
                console.error('❌ [SETUP-CHECK] Error type:', error.constructor.name);
                console.error('❌ [SETUP-CHECK] Error message:', error.message);
                console.error('❌ [SETUP-CHECK] Error stack:', error.stack);
                console.error('❌ [SETUP-CHECK] Full error object:', error);
            }
        });
    </script>

    <?= $this->include('student/components/about_modal') ?>

    <?= $this->renderSection('scripts') ?>
</body>
</html>
