<?php
/**
 * Modern Student Navigation Component - Flowbite Design
 * Built with Flowbite components and Tailwind CSS
 * Features: Clean Flowbite design, responsive, cart integration, user management
 */

// Load required helpers
helper('dynamic_url');

// Get current URI for active states
$uri = service('uri');
$currentPath = $uri->getPath();

// Authentication and user data
$isStudent = session()->get('student_logged_in');
$studentId = session()->get('student_id');
$studentName = session()->get('student_name');
$studentEmail = session()->get('student_email');
$studentPhoto = session()->get('student_photo_url');
$studentGooglePhoto = session()->get('student_google_photo');

// Cart data
$cartCount = session()->get('cart_count') ?? 0;

// Navigation items configuration
$navItems = [
    [
        'name' => 'Dashboard',
        'url' => base_url('/student/dashboard'),
        'active' => str_contains($currentPath, 'dashboard'),
        'auth_required' => true
    ],
    [
        'name' => 'Shop',
        'url' => base_url('/student/shopping'),
        'active' => str_contains($currentPath, 'shopping')
    ],
    [
        'name' => 'Orders',
        'url' => base_url('/student/orders'),
        'active' => str_contains($currentPath, 'orders'),
        'auth_required' => true
    ],
    [
        'name' => 'Profile',
        'url' => base_url('/student/profile'),
        'active' => str_contains($currentPath, 'profile'),
        'auth_required' => true
    ]
];
?>

<!-- Flowbite Student Navigation Bar -->
<nav class="bg-white border-gray-200 dark:bg-gray-900">
    <div class="max-w-screen-xl flex flex-wrap items-center justify-between mx-auto p-4">
        <!-- Brand Logo Section -->
        <a href="<?= base_url('/') ?>" class="flex items-center space-x-3 rtl:space-x-reverse">
            <img src="<?= base_url('images/branding/paxs-logo.png') ?>" class="h-8" alt="PRODAXSYS Logo" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';" />
            <div class="w-8 h-8 bg-blue-600 rounded-lg flex items-center justify-center" style="display: none;">
                <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M3 4a1 1 0 011-1h12a1 1 0 011 1v2a1 1 0 01-1 1H4a1 1 0 01-1-1V4zM3 10a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H4a1 1 0 01-1-1v-6zM14 9a1 1 0 00-1 1v6a1 1 0 001 1h2a1 1 0 001-1v-6a1 1 0 00-1-1h-2z"/>
                </svg>
            </div>
            <span class="self-center text-2xl font-semibold whitespace-nowrap dark:text-white">PRODAXSYS</span>
        </a>

        <!-- Right Side Actions -->
        <div class="flex items-center md:order-2 space-x-3 md:space-x-0 rtl:space-x-reverse">
            <?php if ($isStudent): ?>
                <!-- Cart Button -->
                <button type="button" onclick="openCartSidebar()" 
                        class="relative inline-flex items-center p-3 text-sm font-medium text-center text-gray-500 hover:text-gray-900 focus:outline-none dark:hover:text-white dark:text-gray-400" 
                        aria-label="Shopping cart">
                    <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 18 20">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 15a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm0 0h8m-8 0-1-4m9 4a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm-9-4h10l2-7H3m2 7L3 4m0 0-.792-3H1"/>
                    </svg>
                    <span class="sr-only">Shopping cart</span>
                    <?php if ($cartCount > 0): ?>
                        <div class="absolute inline-flex items-center justify-center w-6 h-6 text-xs font-bold text-white bg-red-500 border-2 border-white rounded-full -top-2 -end-2 dark:border-gray-900" id="cartBadge">
                            <?= $cartCount ?>
                        </div>
                    <?php else: ?>
                        <div class="absolute inline-flex items-center justify-center w-6 h-6 text-xs font-bold text-white bg-red-500 border-2 border-white rounded-full -top-2 -end-2 dark:border-gray-900 opacity-0 scale-75 transition-all duration-300" id="cartBadge">
                            0
                        </div>
                    <?php endif; ?>
                </button>

                <!-- User Menu Button -->
                <button type="button" class="flex text-sm bg-gray-800 rounded-full md:me-0 focus:ring-4 focus:ring-gray-300 dark:focus:ring-gray-600" 
                        id="user-menu-button" aria-expanded="false" data-dropdown-toggle="user-dropdown" data-dropdown-placement="bottom">
                    <span class="sr-only">Open user menu</span>
                    <img class="w-8 h-8 rounded-full" 
                         src="<?= $studentGooglePhoto ?: $studentPhoto ?: base_url('assets/images/placeholders/profile-avatar.svg') ?>" 
                         alt="user photo"
                         onerror="this.src='<?= base_url('assets/images/placeholders/profile-avatar.svg') ?>'">
                </button>
                
                <!-- User Dropdown -->
                <div class="z-50 hidden my-4 text-base list-none bg-white divide-y divide-gray-100 rounded-lg shadow dark:bg-gray-700 dark:divide-gray-600" id="user-dropdown">
                    <div class="px-4 py-3">
                        <span class="block text-sm text-gray-900 dark:text-white"><?= esc($studentName) ?></span>
                        <span class="block text-sm text-gray-500 truncate dark:text-gray-400"><?= esc($studentEmail) ?></span>
                    </div>
                    <ul class="py-2" aria-labelledby="user-menu-button">
                        <li>
                            <a href="<?= base_url('/student/dashboard') ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 dark:hover:bg-gray-600 dark:text-gray-200 dark:hover:text-white">Dashboard</a>
                        </li>
                        <li>
                            <a href="<?= base_url('/student/profile') ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 dark:hover:bg-gray-600 dark:text-gray-200 dark:hover:text-white">Profile Settings</a>
                        </li>
                        <li>
                            <a href="<?= base_url('/student/orders') ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 dark:hover:bg-gray-600 dark:text-gray-200 dark:hover:text-white">My Orders</a>
                        </li>
                        <li>
                            <a href="<?= base_url('/logout') ?>" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 dark:hover:bg-gray-600 dark:text-gray-200 dark:hover:text-white">Sign out</a>
                        </li>
                    </ul>
                </div>
            <?php else: ?>
                <!-- Login Button for Guests -->
                <a href="<?= base_url('/login') ?>" 
                   class="text-white bg-blue-700 hover:bg-blue-800 focus:ring-4 focus:outline-none focus:ring-blue-300 font-medium rounded-lg text-sm px-4 py-2 text-center dark:bg-blue-600 dark:hover:bg-blue-700 dark:focus:ring-blue-800">
                    Sign in with Google
                </a>
            <?php endif; ?>

            <!-- Mobile menu button -->
            <button data-collapse-toggle="navbar-user" type="button" 
                    class="inline-flex items-center p-2 w-10 h-10 justify-center text-sm text-gray-500 rounded-lg md:hidden hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-200 dark:text-gray-400 dark:hover:bg-gray-700 dark:focus:ring-gray-600" 
                    aria-controls="navbar-user" aria-expanded="false">
                <span class="sr-only">Open main menu</span>
                <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 17 14">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M1 1h15M1 7h15M1 13h15"/>
                </svg>
            </button>
        </div>

        <!-- Navigation Menu -->
        <div class="items-center justify-between hidden w-full md:flex md:w-auto md:order-1" id="navbar-user">
            <ul class="flex flex-col font-medium p-4 md:p-0 mt-4 border border-gray-100 rounded-lg bg-gray-50 md:space-x-8 rtl:space-x-reverse md:flex-row md:mt-0 md:border-0 md:bg-white dark:bg-gray-800 md:dark:bg-gray-900 dark:border-gray-700">
                <?php foreach ($navItems as $item): ?>
                    <?php if (!isset($item['auth_required']) || $isStudent): ?>
                        <li>
                            <a href="<?= $item['url'] ?>" 
                               class="<?= $item['active'] 
                                   ? 'block py-2 px-3 text-white bg-blue-700 rounded md:bg-transparent md:text-blue-700 md:p-0 md:dark:text-blue-500' 
                                   : 'block py-2 px-3 text-gray-900 rounded hover:bg-gray-100 md:hover:bg-transparent md:hover:text-blue-700 md:p-0 dark:text-white md:dark:hover:text-blue-500 dark:hover:bg-gray-700 dark:hover:text-white md:dark:hover:bg-transparent dark:border-gray-700' ?>"
                               <?= $item['active'] ? 'aria-current="page"' : '' ?>>
                                <?= $item['name'] ?>
                            </a>
                        </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- Flowbite JavaScript CDN -->
<script src="https://cdn.jsdelivr.net/npm/flowbite@2.5.2/dist/flowbite.min.js"></script>

<!-- Enhanced JavaScript for Flowbite Integration -->
<script>
/**
 * Flowbite Student Navbar JavaScript
 * Enhanced with Flowbite components integration
 */

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', function() {
    console.log('[FLOWBITE-NAVBAR] Initializing Flowbite navigation...');
    initFlowbiteEvents();
    updateCartBadgeFromSession();
    console.log('[FLOWBITE-NAVBAR] Navigation initialized successfully');
});

/**
 * Initialize Flowbite-specific event listeners
 */
function initFlowbiteEvents() {
    // Handle ESC key for closing dropdowns
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            // Close user dropdown
            const userDropdown = document.getElementById('user-dropdown');
            if (userDropdown && !userDropdown.classList.contains('hidden')) {
                window.Flowbite?.Dropdown?.getOrCreateInstance(userDropdown)?.hide();
            }
        }
    });

    // Handle window resize
    window.addEventListener('resize', function() {
        if (window.innerWidth >= 768) {
            // Close mobile menu on larger screens
            const mobileMenu = document.getElementById('navbar-user');
            if (mobileMenu && !mobileMenu.classList.contains('hidden')) {
                mobileMenu.classList.add('hidden');
            }
        }
    });
}

/**
 * Cart Functions
 */
function openCartSidebar() {
    console.log('[CART] Opening cart sidebar...');
    if (window.openCartModal) {
        window.openCartModal();
    } else {
        window.location.href = '<?= base_url('/student/shopping/cart') ?>';
    }
}

function updateCartBadge(count = null) {
    const badge = document.getElementById('cartBadge');
    const cartCount = count !== null ? count : parseInt(sessionStorage.getItem('cart_count') || '0');
    
    if (badge) {
        badge.textContent = cartCount;
        if (cartCount > 0) {
            badge.classList.remove('opacity-0', 'scale-75');
            badge.classList.add('opacity-100', 'scale-100');
        } else {
            badge.classList.add('opacity-0', 'scale-75');
            badge.classList.remove('opacity-100', 'scale-100');
        }
    }
}

function updateCartBadgeFromSession() {
    const cartCount = <?= $cartCount ?>;
    updateCartBadge(cartCount);
}

// Listen for cart updates
document.addEventListener('cartUpdated', function(e) {
    if (e.detail && e.detail.cartCount !== undefined) {
        updateCartBadge(e.detail.cartCount);
    }
});

// Expose functions globally
window.openCartSidebar = openCartSidebar;
window.updateCartBadge = updateCartBadge;
</script>

<!-- Additional Styles for Flowbite Integration -->
<style>
/* Custom styles to enhance Flowbite navbar */
.navbar-brand-hover:hover {
    transform: scale(1.02);
    transition: transform 0.2s ease-in-out;
}

/* Cart badge animation */
#cartBadge {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

/* User dropdown custom width */
#user-dropdown {
    min-width: 200px;
}

/* Mobile menu smooth transitions */
#navbar-user {
    transition: all 0.3s ease-in-out;
}

/* Logo fallback styling */
.logo-fallback {
    background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}
</style>