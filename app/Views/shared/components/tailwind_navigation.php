<?php
// Get current URI for active state
$uri = service('uri');
$currentPath = $uri->getPath();

// Get user authentication status
$isStudent = session()->get('student_logged_in');
$studentId = session()->get('student_id');
$studentName = session()->get('student_name');
$studentEmail = session()->get('student_email');
$studentPhoto = session()->get('student_photo_url');
$studentGooglePhoto = session()->get('student_google_photo');
$studentCreatedAt = session()->get('student_created_at');

// Get cart count
$cartCount = session()->get('cart_count') ?? 0;
?>

<style>
/* Ensure cart modal is hidden by default */
[x-cloak] { 
    display: none !important; 
}

/* Force hide cart modal if Alpine.js fails */
.cart-modal-hidden {
    display: none !important;
}

/* Ensure cart modal is visible when opened */
.cart-modal-visible {
    display: block !important;
    z-index: 9999 !important;
    position: fixed !important;
    top: 0 !important;
    left: 0 !important;
    right: 0 !important;
    bottom: 0 !important;
}

/* Cart modal backdrop */
.cart-modal-backdrop {
    position: fixed !important;
    top: 0 !important;
    left: 0 !important;
    right: 0 !important;
    bottom: 0 !important;
    background-color: rgba(0, 0, 0, 0.5) !important;
    z-index: 9998 !important;
}

/* Cart modal content */
.cart-modal-content {
    position: fixed !important;
    top: 0 !important;
    right: 0 !important;
    bottom: 0 !important;
    width: 100% !important;
    max-width: 28rem !important;
    background: white !important;
    z-index: 9999 !important;
    transform: translateX(0) !important;
    transition: transform 0.3s ease-in-out !important;
}
</style>

<!-- Modern Tailwind CSS Navigation -->
<nav class="bg-white shadow-sm border-b border-gray-200" x-data="{ mobileMenuOpen: false, cartOpen: false, userMenuOpen: false }" x-init="cartOpen = false">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <!-- Logo and primary nav -->
            <div class="flex">
                <div class="flex-shrink-0 flex items-center">
                    <a href="/" class="flex items-center space-x-3">
                        <div class="w-8 h-8 bg-gradient-to-r from-blue-600 to-purple-600 rounded-lg flex items-center justify-center">
                            <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M3 4a1 1 0 011-1h12a1 1 0 011 1v2a1 1 0 01-1 1H4a1 1 0 01-1-1V4zM3 10a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H4a1 1 0 01-1-1v-6zM14 9a1 1 0 00-1 1v6a1 1 0 001 1h2a1 1 0 001-1v-6a1 1 0 00-1-1h-2z"/>
                            </svg>
                        </div>
                        <div>
                            <span class="text-xl font-bold text-gray-900">PRODAXSYS</span>
                            <span class="block text-xs text-gray-500">Online Store</span>
                        </div>
                    </a>
                </div>
                
                <!-- Desktop Navigation -->
                <div class="hidden sm:ml-6 sm:flex sm:space-x-8">
                    <a href="<?= base_url('/student/shopping') ?>" class="<?= strpos($currentPath, '/shopping') !== false ? 'border-blue-500 text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700' ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium transition-colors duration-200">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                        </svg>
                        Shop
                    </a>
                    
                    <?php if ($isStudent): ?>
                        <a href="<?= base_url('/student/dashboard') ?>" class="<?= strpos($currentPath, '/dashboard') !== false ? 'border-blue-500 text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700' ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium transition-colors duration-200">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2H5a2 2 0 00-2-2z"/>
                            </svg>
                            Dashboard
                        </a>
                        
                        <a href="<?= base_url('/student/orders') ?>" class="<?= strpos($currentPath, '/orders') !== false ? 'border-blue-500 text-gray-900' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700' ?> inline-flex items-center px-1 pt-1 border-b-2 text-sm font-medium transition-colors duration-200">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            Orders
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right side -->
            <div class="hidden sm:ml-6 sm:flex sm:items-center">
                <?php if ($isStudent): ?>
                    <!-- Cart Button -->
                    <button @click="cartOpen = true" onclick="openCartModal()" class="relative p-2 text-gray-500 hover:text-gray-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors duration-200">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m0 0L7 13m0 0l-2.5 5M7 13l2.5 5m6-5v6a2 2 0 01-2 2H9a2 2 0 01-2-2v-6m8 0V9a2 2 0 00-2-2H9a2 2 0 00-2 2v4.01"/>
                        </svg>
                        <?php if ($cartCount > 0): ?>
                            <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center font-medium">
                                <?= $cartCount ?>
                            </span>
                        <?php endif; ?>
                    </button>
                    
                    <!-- User dropdown -->
                    <div class="ml-3 relative" x-data="{ open: false }">
                        <div>
                            <button @click="open = !open" class="bg-white rounded-full flex text-sm focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500" id="user-menu-button" aria-expanded="false" aria-haspopup="true">
                                <img class="h-8 w-8 rounded-full" src="<?= $studentGooglePhoto ?: $studentPhoto ?: base_url('assets/images/placeholders/profile-avatar.svg') ?>" alt="Profile">
                            </button>
                        </div>

                        <div x-show="open" x-cloak @click.away="open = false" class="origin-top-right absolute right-0 mt-2 w-56 rounded-xl shadow-xl py-2 bg-white ring-1 ring-black ring-opacity-5 focus:outline-none border border-gray-100" role="menu" aria-orientation="vertical" aria-labelledby="user-menu-button" tabindex="-1">
                            <!-- User Info Header -->
                            <div class="px-4 py-3 border-b border-gray-100">
                                <div class="flex items-center space-x-3">
                                    <img class="h-10 w-10 rounded-full" src="<?= $studentGooglePhoto ?: $studentPhoto ?: base_url('assets/images/placeholders/profile-avatar.svg') ?>" alt="Profile">
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-semibold text-gray-900 truncate"><?= esc($studentName) ?></p>
                                        <p class="text-sm text-gray-500 truncate"><?= esc($studentEmail) ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Menu Items -->
                            <div class="py-1">
                                <a href="<?= base_url('/student/profile') ?>" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 transition-colors duration-150" role="menuitem" tabindex="-1">
                                    <svg class="w-4 h-4 mr-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                    </svg>
                                    My Profile
                                </a>
                                
                                <a href="<?= base_url('/logout') ?>" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 transition-colors duration-150" role="menuitem" tabindex="-1">
                                    <svg class="w-4 h-4 mr-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                    </svg>
                                    Sign out
                                </a>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Login button -->
                    <a href="/login" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors duration-200">
                        <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 0C4.477 0 0 4.477 0 10c0 4.42 2.865 8.166 6.839 9.489.5.092.682-.217.682-.482 0-.237-.008-.866-.013-1.7-2.782.604-3.369-1.34-3.369-1.34-.454-1.156-1.11-1.464-1.11-1.464-.908-.62.069-.608.069-.608 1.003.07 1.531 1.03 1.531 1.03.892 1.529 2.341 1.087 2.91.831.092-.646.35-1.086.636-1.336-2.22-.253-4.555-1.11-4.555-4.943 0-1.091.39-1.984 1.029-2.683-.103-.253-.446-1.27.098-2.647 0 0 .84-.269 2.75 1.025A9.578 9.578 0 0110 4.836c.85.004 1.705.115 2.504.337 1.909-1.294 2.747-1.025 2.747-1.025.546 1.377.203 2.394.1 2.647.64.699 1.028 1.592 1.028 2.683 0 3.842-2.339 4.687-4.566 4.935.359.309.678.919.678 1.852 0 1.336-.012 2.415-.012 2.743 0 .267.18.579.688.481C17.137 18.163 20 14.418 20 10c0-5.523-4.477-10-10-10z" clip-rule="evenodd"/>
                        </svg>
                        Sign in with Google
                    </a>
                <?php endif; ?>
            </div>

            <!-- Mobile menu button -->
            <div class="-mr-2 flex items-center sm:hidden">
                <button @click="mobileMenuOpen = !mobileMenuOpen" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-blue-500">
                    <svg class="h-6 w-6" x-show="!mobileMenuOpen" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                    <svg class="h-6 w-6" x-show="mobileMenuOpen" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile menu -->
    <div x-show="mobileMenuOpen" class="sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <a href="<?= base_url('/student/shopping') ?>" class="<?= strpos($currentPath, '/shopping') !== false ? 'bg-blue-50 border-blue-500 text-blue-700' : 'border-transparent text-gray-500 hover:bg-gray-50 hover:border-gray-300 hover:text-gray-700' ?> block pl-3 pr-4 py-2 border-l-4 text-base font-medium transition-colors duration-200">
                <svg class="w-4 h-4 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                </svg>
                Shop
            </a>
            
            <?php if ($isStudent): ?>
                <a href="<?= base_url('/student/dashboard') ?>" class="<?= strpos($currentPath, '/dashboard') !== false ? 'bg-blue-50 border-blue-500 text-blue-700' : 'border-transparent text-gray-500 hover:bg-gray-50 hover:border-gray-300 hover:text-gray-700' ?> block pl-3 pr-4 py-2 border-l-4 text-base font-medium transition-colors duration-200">
                    <svg class="w-4 h-4 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2H5a2 2 0 00-2-2z"/>
                    </svg>
                    Dashboard
                </a>
                
                <a href="<?= base_url('/student/orders') ?>" class="<?= strpos($currentPath, '/orders') !== false ? 'bg-blue-50 border-blue-500 text-blue-700' : 'border-transparent text-gray-500 hover:bg-gray-50 hover:border-gray-300 hover:text-gray-700' ?> block pl-3 pr-4 py-2 border-l-4 text-base font-medium transition-colors duration-200">
                    <svg class="w-4 h-4 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    Orders
                </a>
                
                <button @click="cartOpen = true; mobileMenuOpen = false" class="border-transparent text-gray-500 hover:bg-gray-50 hover:border-gray-300 hover:text-gray-700 block pl-3 pr-4 py-2 border-l-4 text-base font-medium transition-colors duration-200 relative w-full text-left">
                    <svg class="w-4 h-4 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m0 0L7 13m0 0l-2.5 5M7 13l2.5 5m6-5v6a2 2 0 01-2 2H9a2 2 0 01-2-2v-6m8 0V9a2 2 0 00-2-2H9a2 2 0 00-2 2v4.01"/>
                    </svg>
                    Cart
                    <?php if ($cartCount > 0): ?>
                        <span class="ml-2 bg-red-500 text-white text-xs rounded-full px-2 py-1 font-medium">
                            <?= $cartCount ?>
                        </span>
                    <?php endif; ?>
                </button>
                
                <a href="<?= base_url('/student/profile') ?>" class="border-transparent text-gray-500 hover:bg-gray-50 hover:border-gray-300 hover:text-gray-700 block pl-3 pr-4 py-2 border-l-4 text-base font-medium transition-colors duration-200">
                    <svg class="w-4 h-4 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    My Profile
                </a>
                
                <a href="<?= base_url('/logout') ?>" class="border-transparent text-gray-500 hover:bg-gray-50 hover:border-gray-300 hover:text-gray-700 block pl-3 pr-4 py-2 border-l-4 text-base font-medium transition-colors duration-200">
                    <svg class="w-4 h-4 mr-2 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    Sign out
                </a>
            <?php else: ?>
                <a href="/login" class="border-transparent text-gray-500 hover:bg-gray-50 hover:border-gray-300 hover:text-gray-700 block pl-3 pr-4 py-2 border-l-4 text-base font-medium transition-colors duration-200">
                    <svg class="w-4 h-4 mr-2 inline" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 0C4.477 0 0 4.477 0 10c0 4.42 2.865 8.166 6.839 9.489.5.092.682-.217.682-.482 0-.237-.008-.866-.013-1.7-2.782.604-3.369-1.34-3.369-1.34-.454-1.156-1.11-1.464-1.11-1.464-.908-.62.069-.608.069-.608 1.003.07 1.531 1.03 1.531 1.03.892 1.529 2.341 1.087 2.91.831.092-.646.35-1.086.636-1.336-2.22-.253-4.555-1.11-4.555-4.943 0-1.091.39-1.984 1.029-2.683-.103-.253-.446-1.27.098-2.647 0 0 .84-.269 2.75 1.025A9.578 9.578 0 0110 4.836c.85.004 1.705.115 2.504.337 1.909-1.294 2.747-1.025 2.747-1.025.546 1.377.203 2.394.1 2.647.64.699 1.028 1.592 1.028 2.683 0 3.842-2.339 4.687-4.566 4.935.359.309.678.919.678 1.852 0 1.336-.012 2.415-.012 2.743 0 .267.18.579.688.481C17.137 18.163 20 14.418 20 10c0-5.523-4.477-10-10-10z" clip-rule="evenodd"/>
                    </svg>
                    Sign in with Google
                </a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<!-- Shopping Cart Drawer (Tailwind UI Pattern) -->
<div x-show="cartOpen" x-cloak @click.away="cartOpen = false" class="fixed inset-0 overflow-hidden z-[9999]" aria-labelledby="slide-over-title" role="dialog" aria-modal="true" style="display: none;">
    <div class="absolute inset-0 overflow-hidden">
        <!-- Background overlay -->
        <div class="absolute inset-0 bg-gray-500 bg-opacity-75 transition-opacity" @click="cartOpen = false"></div>

        <div class="fixed inset-y-0 right-0 pl-10 max-w-full flex sm:pl-16">
            <div class="w-screen max-w-md">
                <div class="h-full flex flex-col bg-white shadow-xl">
                    <!-- Header -->
                    <div class="flex-1 py-6 overflow-y-auto px-4 sm:px-6">
                        <div class="flex items-start justify-between">
                            <h2 class="text-lg font-medium text-gray-900" id="slide-over-title">
                                Shopping cart
                            </h2>
                            <div class="ml-3 h-7 flex items-center">
                                <button @click="cartOpen = false" onclick="closeCartModal()" type="button" class="-m-2 p-2 text-gray-400 hover:text-gray-500">
                                    <span class="sr-only">Close panel</span>
                                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Cart Loading State -->
                        <div id="cartLoading" class="flex items-center justify-center py-12">
                            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
                            <span class="ml-3 text-gray-500">Loading your cart...</span>
                        </div>

                        <!-- Cart Items -->
                        <div id="cartContent" class="mt-8" style="display: none;">
                            <div class="flow-root">
                                <ul id="cartItems" class="-my-6 divide-y divide-gray-200">
                                    <!-- Cart items will be loaded here -->
                                </ul>
                            </div>
                        </div>

                        <!-- Empty Cart State -->
                        <div id="cartEmpty" class="text-center py-12" style="display: none;">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m0 0L7 13m0 0l-2.5 5M7 13l2.5 5m6-5v6a2 2 0 01-2 2H9a2 2 0 01-2-2v-6m8 0V9a2 2 0 00-2-2H9a2 2 0 00-2 2v4.01"/>
                            </svg>
                            <h3 class="mt-2 text-sm font-medium text-gray-900">Your cart is empty</h3>
                            <p class="mt-1 text-sm text-gray-500">Start shopping to add items to your cart.</p>
                            <div class="mt-6">
                                <button @click="cartOpen = false; window.location.href='/'" class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                    <svg class="-ml-1 mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                                    </svg>
                                    Start Shopping
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Cart Footer -->
                    <div class="border-t border-gray-200 py-6 px-4 sm:px-6">
                        <div class="flex justify-between text-base font-medium text-gray-900">
                            <p>Subtotal</p>
                            <p id="cartTotal">₱0.00</p>
                        </div>
                        <p class="mt-0.5 text-sm text-gray-500">Shipping and taxes calculated at checkout.</p>
                        <div class="mt-6">
                            <button id="checkoutBtn" onclick="proceedToCheckout()" class="w-full flex justify-center items-center px-6 py-3 border border-transparent rounded-md shadow-sm text-base font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50 disabled:cursor-not-allowed">
                                Checkout
                            </button>
                        </div>
                        <div class="mt-6 flex justify-center text-sm text-center text-gray-500">
                            <p>
                                or
                                <button @click="cartOpen = false" type="button" class="text-blue-600 font-medium hover:text-blue-500">
                                    Continue Shopping
                                    <span aria-hidden="true"> &rarr;</span>
                                </button>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Cart functionality
let cartData = {
    items: [],
    total: 0,
    count: 0
};

// Initialize cart when page loads
document.addEventListener('DOMContentLoaded', function() {
    console.log('[CART] DOM loaded, initializing cart...');
    
    // Ensure cart modal starts closed (but don't force close repeatedly)
    if (window.Alpine) {
        const cartComponent = document.querySelector('[x-data*="cartOpen"]');
        if (cartComponent && cartComponent.__x) {
            cartComponent.__x.$data.cartOpen = false;
        }
    }
    
    // Load cart items
    loadCartItems();
    updateCartBadge();
    
    // Add keyboard listener for ESC key to close modal
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeCartModal();
        }
    });
});

// Open cart modal function
function openCartModal() {
    console.log('[CART] Opening cart modal...');
    
    // Method 1: Alpine.js state manipulation
    if (window.Alpine) {
        const cartComponent = document.querySelector('[x-data*="cartOpen"]');
        if (cartComponent && cartComponent.__x) {
            cartComponent.__x.$data.cartOpen = true;
            console.log('[CART] Modal opened via Alpine.js state');
            
            // Force show the modal with CSS
            setTimeout(() => {
                const modal = document.querySelector('[x-show="cartOpen"]');
                if (modal) {
                    modal.style.display = 'block';
                    modal.style.zIndex = '9999';
                    modal.style.position = 'fixed';
                    modal.style.top = '0';
                    modal.style.left = '0';
                    modal.style.right = '0';
                    modal.style.bottom = '0';
                    modal.classList.add('cart-modal-visible');
                    modal.classList.remove('cart-modal-hidden');
                    console.log('[CART] Modal CSS forced visible');
                }
            }, 10);
            return;
        }
    }
    
    // Method 2: Direct DOM manipulation as fallback
    const modal = document.querySelector('[x-show="cartOpen"]');
    if (modal) {
        modal.style.display = 'block';
        modal.style.zIndex = '9999';
        modal.style.position = 'fixed';
        modal.style.top = '0';
        modal.style.left = '0';
        modal.style.right = '0';
        modal.style.bottom = '0';
        modal.classList.add('cart-modal-visible');
        modal.classList.remove('cart-modal-hidden');
        console.log('[CART] Modal opened via DOM manipulation with forced CSS');
        return;
    }
    
    // Method 3: Create modal if it doesn't exist
    console.log('[CART] Modal not found, creating emergency modal...');
    createEmergencyCartModal();
}

// Create emergency cart modal if the main one fails
function createEmergencyCartModal() {
    const existingModal = document.getElementById('emergency-cart-modal');
    if (existingModal) {
        existingModal.remove();
    }
    
    const modal = document.createElement('div');
    modal.id = 'emergency-cart-modal';
    modal.className = 'cart-modal-visible';
    modal.innerHTML = `
        <div class="cart-modal-backdrop" onclick="closeEmergencyCartModal()"></div>
        <div class="cart-modal-content">
            <div class="flex items-center justify-between p-4 border-b border-gray-200">
                <h2 class="text-lg font-medium text-gray-900">Shopping Cart</h2>
                <button onclick="closeEmergencyCartModal()" class="text-gray-400 hover:text-gray-500">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <div class="p-4">
                <p class="text-gray-500">Loading cart...</p>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    console.log('[CART] Emergency modal created');
    
    // Load cart data
    loadCartItems();
}

// Close emergency cart modal
function closeEmergencyCartModal() {
    const modal = document.getElementById('emergency-cart-modal');
    if (modal) {
        modal.remove();
        console.log('[CART] Emergency modal closed');
    }
}

// Force close cart modal - emergency function
function forceCloseCartModal() {
    console.log('[CART] Force closing cart modal...');
    
    // Method 1: Direct DOM manipulation
    const modal = document.querySelector('[x-show="cartOpen"]');
    if (modal) {
        modal.style.display = 'none';
        modal.classList.add('cart-modal-hidden');
    }
    
    // Method 2: Alpine.js state reset
    if (window.Alpine) {
        const cartComponent = document.querySelector('[x-data*="cartOpen"]');
        if (cartComponent && cartComponent.__x) {
            cartComponent.__x.$data.cartOpen = false;
        }
    }
    
    // Method 3: Remove any Alpine.js data attributes that might cause issues
    const allCartElements = document.querySelectorAll('[x-show="cartOpen"]');
    allCartElements.forEach(element => {
        element.style.display = 'none';
        element.classList.add('cart-modal-hidden');
    });
    
    console.log('[CART] Force close completed');
}

// Close cart modal function
function closeCartModal() {
    console.log('[CART] Attempting to close modal...');
    
    // Method 1: Direct Alpine.js state manipulation
    if (window.Alpine) {
        const cartComponent = document.querySelector('[x-data*="cartOpen"]');
        if (cartComponent && cartComponent.__x) {
            cartComponent.__x.$data.cartOpen = false;
            console.log('[CART] Modal closed via Alpine.js state');
            return;
        }
    }
    
    // Method 2: Alpine store if available
    if (window.Alpine && window.Alpine.store) {
        window.Alpine.store('cart', { open: false });
        console.log('[CART] Modal closed via Alpine store');
        return;
    }
    
    // Method 3: Direct DOM manipulation as fallback
    const modal = document.querySelector('[x-show="cartOpen"]');
    if (modal) {
        modal.style.display = 'none';
        console.log('[CART] Modal closed via DOM manipulation');
        return;
    }
    
    console.log('[CART] Modal close attempted but no method worked');
}

// Load cart items from API with enhanced database connection
async function loadCartItems() {
    const loading = document.getElementById('cartLoading');
    const content = document.getElementById('cartContent');
    const empty = document.getElementById('cartEmpty');
    const cartItems = document.getElementById('cartItems');
    const checkoutBtn = document.getElementById('checkoutBtn');
    
    if (!loading || !content || !empty || !cartItems) {
        console.warn('[CART] Required cart elements not found');
        return;
    }
    
    // Show loading
    loading.style.display = 'flex';
    content.style.display = 'none';
    empty.style.display = 'none';
    
    try {
        const studentId = document.body.getAttribute('data-student-id');
        console.log('[CART] Loading cart for student ID:', studentId);
        
        const headers = {
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/json'
        };
        
        if (studentId) {
            headers['X-Student-ID'] = studentId;
        }
        
        // Use the correct API endpoint
        const response = await fetch('<?= base_url('/api/cart/items') ?>', {
            method: 'GET',
            headers: headers,
            credentials: 'same-origin'
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const data = await response.json();
        console.log('[CART] API Response:', data);
        
        // Hide loading
        loading.style.display = 'none';
        
        if (data.success && data.data && data.data.cart_items && data.data.cart_items.length > 0) {
            cartData = {
                items: data.data.cart_items,
                total: parseFloat(data.data.total || 0),
                count: parseInt(data.data.cart_count || 0)
            };
            
            content.style.display = 'block';
            cartItems.innerHTML = '';
            
            data.data.cart_items.forEach(item => {
                const itemElement = createCartItemElement(item);
                cartItems.appendChild(itemElement);
            });
            
            document.getElementById('cartTotal').textContent = '₱' + cartData.total.toFixed(2);
            checkoutBtn.disabled = false;
            updateCartBadge(cartData.count);
            
            console.log('[CART] Cart loaded successfully:', cartData);
        } else {
            empty.style.display = 'block';
            checkoutBtn.disabled = true;
            updateCartBadge(0);
            console.log('[CART] Cart is empty or no data');
        }
        
    } catch (error) {
        console.error('[CART] Error loading cart:', error);
        loading.style.display = 'none';
        empty.style.display = 'block';
        checkoutBtn.disabled = true;
        
        // Show error notification
        showNotification('Error loading cart. Please try again.', 'error');
    }
}

// Create cart item element with proper database field mapping
function createCartItemElement(item) {
    const li = document.createElement('li');
    li.className = 'py-6 flex';
    
    // Handle different field names from database
    const productName = item.name || item.product_name || 'Unknown Product';
    const productPrice = parseFloat(item.price || 0);
    const productQuantity = parseInt(item.quantity || 1);
    const productId = item.product_id || item.id;
    const productImage = item.image_path || item.image || '<?= base_url('assets/images/placeholders/product-small.svg') ?>';
    const productDescription = item.description || item.product_description || '';
    
    li.innerHTML = `
        <div class="flex-shrink-0 w-24 h-24 border border-gray-200 rounded-md overflow-hidden">
            <img src="${productImage}" 
                 alt="${productName}" 
                 class="w-full h-full object-center object-cover"
                 onerror="this.src='<?= base_url('assets/images/placeholders/product-small.svg') ?>'">
        </div>
        <div class="ml-4 flex-1 flex flex-col">
            <div>
                <div class="flex justify-between text-base font-medium text-gray-900">
                    <h3>${productName}</h3>
                    <p class="ml-4">₱${productPrice.toFixed(2)}</p>
                </div>
                <p class="mt-1 text-sm text-gray-500">${productDescription}</p>
            </div>
            <div class="flex-1 flex items-end justify-between text-sm">
                <div class="flex items-center">
                    <label for="quantity-${productId}" class="mr-2 text-gray-500">Qty</label>
                    <select id="quantity-${productId}" 
                            onchange="updateCartQuantity(${productId}, this.value)" 
                            class="max-w-full rounded-md border border-gray-300 py-1.5 text-base leading-5 font-medium text-gray-700 text-left shadow-sm focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 sm:text-sm">
                        ${generateQuantityOptions(productQuantity)}
                    </select>
                </div>
                <div class="flex">
                    <button type="button" 
                            onclick="removeFromCart(${productId})" 
                            class="font-medium text-blue-600 hover:text-blue-500">
                        Remove
                    </button>
                </div>
            </div>
        </div>
    `;
    return li;
}

// Generate quantity options
function generateQuantityOptions(currentQuantity) {
    let options = '';
    for (let i = 1; i <= 10; i++) {
        options += `<option value="${i}" ${i === currentQuantity ? 'selected' : ''}>${i}</option>`;
    }
    return options;
}

// Update cart quantity with enhanced error handling
async function updateCartQuantity(productId, newQuantity) {
    if (newQuantity < 1) return;
    
    try {
        const studentId = document.body.getAttribute('data-student-id');
        console.log('[CART] Updating quantity for product:', productId, 'to:', newQuantity);
        
        const headers = {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        };
        
        if (studentId) {
            headers['X-Student-ID'] = studentId;
        }
        
        const response = await fetch('<?= base_url('/api/cart/update') ?>', {
            method: 'POST',
            headers: headers,
            credentials: 'same-origin',
            body: JSON.stringify({
                product_id: productId,
                quantity: parseInt(newQuantity)
            })
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const data = await response.json();
        console.log('[CART] Update response:', data);
        
        if (data.success) {
            loadCartItems(); // Reload cart to get updated data
            showNotification('Cart updated successfully', 'success');
        } else {
            showNotification(data.message || 'Failed to update cart', 'error');
        }
    } catch (error) {
        console.error('[CART] Error updating cart:', error);
        showNotification('Error updating cart. Please try again.', 'error');
    }
}

// Remove item from cart with enhanced error handling
async function removeFromCart(productId) {
    try {
        const studentId = document.body.getAttribute('data-student-id');
        console.log('[CART] Removing product:', productId);
        
        const headers = {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        };
        
        if (studentId) {
            headers['X-Student-ID'] = studentId;
        }
        
        const response = await fetch('<?= base_url('/api/cart/remove') ?>', {
            method: 'POST',
            headers: headers,
            credentials: 'same-origin',
            body: JSON.stringify({
                product_id: productId
            })
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const data = await response.json();
        console.log('[CART] Remove response:', data);
        
        if (data.success) {
            loadCartItems(); // Reload cart to get updated data
            showNotification('Item removed from cart', 'success');
        } else {
            showNotification(data.message || 'Failed to remove item', 'error');
        }
    } catch (error) {
        console.error('[CART] Error removing item:', error);
        showNotification('Error removing item. Please try again.', 'error');
    }
}

// Proceed to checkout with cart data validation
function proceedToCheckout() {
    console.log('[CART] Proceeding to checkout with cart data:', cartData);
    
    // Validate cart has items
    if (!cartData.items || cartData.items.length === 0) {
        showNotification('Your cart is empty. Please add items before checkout.', 'error');
        return;
    }
    
    // Validate cart total
    if (cartData.total <= 0) {
        showNotification('Invalid cart total. Please refresh and try again.', 'error');
        return;
    }
    
    // Store cart data in sessionStorage for checkout page
    try {
        sessionStorage.setItem('checkout_cart_data', JSON.stringify(cartData));
        console.log('[CART] Cart data stored for checkout:', cartData);
        
        // Close cart modal
        closeCartModal();
        
        // Redirect to checkout
        window.location.href = '<?= base_url('/student/shopping/checkout') ?>';
    } catch (error) {
        console.error('[CART] Error storing cart data:', error);
        showNotification('Error preparing checkout. Please try again.', 'error');
    }
}

// Update cart badge
function updateCartBadge(count = null) {
    const cartCount = count !== null ? count : cartData.count;
    
    // Update all cart badges
    const badges = document.querySelectorAll('[id*="cart"], [class*="cart-badge"]');
    badges.forEach(badge => {
        if (badge.textContent !== undefined) {
            badge.textContent = cartCount;
            badge.style.display = cartCount > 0 ? 'flex' : 'none';
        }
    });
}

// Show notification
function showNotification(message, type = 'info') {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 z-50 p-4 rounded-md shadow-lg max-w-sm w-full ${
        type === 'success' ? 'bg-green-500 text-white' : 
        type === 'error' ? 'bg-red-500 text-white' : 
        'bg-blue-500 text-white'
    }`;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    // Remove after 3 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.parentNode.removeChild(notification);
        }
    }, 3000);
}

// Expose functions globally
window.loadCartItems = loadCartItems;
window.updateCartQuantity = updateCartQuantity;
window.removeFromCart = removeFromCart;
window.updateCartBadge = updateCartBadge;
window.showNotification = showNotification;
window.closeCartModal = closeCartModal;
window.openCartModal = openCartModal;
window.proceedToCheckout = proceedToCheckout;
window.forceCloseCartModal = forceCloseCartModal;
window.createEmergencyCartModal = createEmergencyCartModal;
window.closeEmergencyCartModal = closeEmergencyCartModal;
</script> 