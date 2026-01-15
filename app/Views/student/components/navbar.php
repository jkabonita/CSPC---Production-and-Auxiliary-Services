<?php
/**
 * Modern Student Navigation Bar - Tailwind CSS Design
 * Fully responsive navigation with modern design patterns
 */

helper('dynamic_url');

// Get current URI for active states
$uri = service('uri');
$currentPath = $uri->getPath();

// Authentication and user data
$isStudent = session()->get('student_logged_in');
$studentName = session()->get('student_name');
$studentEmail = session()->get('student_email');

// Get cached photo URL with fallback
helper('photo');
$studentPhoto = null;

// Try to get from session first (might be updated by PhotoCacheService)
if (session()->has('student_photo_url')) {
    $studentPhoto = session()->get('student_photo_url');
} elseif (session()->has('student_photo')) {
    // If we have a cached photo filename, build the URL
    $photoFilename = session()->get('student_photo');
    if ($photoFilename) {
        $photoPath = WRITEPATH . 'uploads/profile_photos/' . $photoFilename;
        if (file_exists($photoPath)) {
            $studentPhoto = base_url('profile-photo/' . $photoFilename);
        }
    }
}

// Fallback to generated avatar if no photo found
if (!$studentPhoto && $studentName && $studentEmail) {
    $studentPhoto = generateAvatar($studentName, $studentEmail, 150);
}

// Cart data
$cartCount = session()->get('cart_count') ?? 0;

// Navigation items with proper routing
$navItems = [
    [
        'name' => 'Dashboard', 
        'url' => base_url('student/dashboard'), 
        'icon' => 'home',
        'active' => $currentPath === '/' || str_contains($currentPath, 'dashboard'),
        'auth_required' => false
    ],
    [
        'name' => 'Shop', 
        'url' => base_url('student/shopping'), 
        'icon' => 'shopping-bag',
        'active' => str_contains($currentPath, 'shopping'),
        'auth_required' => false
    ],
    [
        'name' => 'Orders', 
        'url' => base_url('student/orders'), 
        'icon' => 'clipboard-list',
        'active' => str_contains($currentPath, 'orders'),
        'auth_required' => true
    ],
    [
        'name' => 'Profile', 
        'url' => base_url('student/profile'), 
        'icon' => 'user-circle',
        'active' => str_contains($currentPath, 'profile'),
        'auth_required' => true
    ]
];
?>

<!-- Modern Navigation Bar -->
<nav class="bg-white/95 backdrop-blur-sm border-b border-gray-200/50 sticky top-0 z-50 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
            
            <!-- Brand Logo -->
            <div class="flex items-center">
                <a href="<?= base_url('student/dashboard') ?>" class="flex items-center space-x-3 group">
                    <div class="w-10 h-10 bg-gradient-to-br from-blue-600 to-purple-600 rounded-xl flex items-center justify-center group-hover:scale-105 transition-transform duration-200">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-4m-5 0H3m2 0h4m5 0v-5a2 2 0 00-2-2H9a2 2 0 00-2 2v5m11 0V9a2 2 0 00-2-2H9a2 2 0 00-2 2v12"></path>
                        </svg>
                    </div>
                    <div class="hidden sm:block">
                        <h1 class="text-xl font-bold bg-gradient-to-r from-gray-900 to-gray-600 bg-clip-text text-transparent">
                            PRODAXSYS
                        </h1>
                        <p class="text-xs text-gray-500 font-medium">Campus Store</p>
                    </div>
                </a>
            </div>

            <!-- Desktop Navigation -->
            <div class="hidden md:flex items-center space-x-1">
                <?php foreach ($navItems as $item): ?>
                    <?php if (!isset($item['auth_required']) || !$item['auth_required'] || $isStudent): ?>
                        <a href="<?= $item['url'] ?>" 
                           class="group relative px-4 py-2 rounded-xl text-sm font-medium transition-all duration-200 <?= $item['active'] 
                               ? 'text-blue-600 bg-blue-50' 
                               : 'text-gray-600 hover:text-gray-900 hover:bg-gray-50' ?>">
                            <div class="flex items-center space-x-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <?php
                                    $iconPaths = [
                                        'home' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
                                        'shopping-bag' => 'M16 11V7a4 4 0 00-8 0v4M5 9h14l-1 12H6L5 9z',
                                        'clipboard-list' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01',
                                        'user-circle' => 'M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z'
                                    ];
                                    echo '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="' . $iconPaths[$item['icon']] . '"></path>';
                                    ?>
                                </svg>
                                <span><?= $item['name'] ?></span>
                            </div>
                            <?php if ($item['active']): ?>
                                <div class="absolute bottom-0 left-1/2 transform -translate-x-1/2 w-1 h-1 bg-blue-600 rounded-full"></div>
                            <?php endif; ?>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>

            <!-- Right Side Actions -->
            <div class="flex items-center space-x-4">
                
                <!-- Modal Buttons Container -->
                <div class="flex items-center space-x-2">
                    <!-- Universal Modal Buttons (Notifications and Wishlist) -->
                    <?= $this->include('universal/modal_buttons') ?>
                    
                    <!-- Modern Cart Button -->
                    <button type="button" 
                            onclick="window.openCart()" 
                            class="relative p-3 rounded-xl text-gray-600 hover:text-gray-900 hover:bg-gray-50 transition-all duration-200 group">
                        <svg class="w-6 h-6 group-hover:scale-110 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l-1 12H6L5 9z"></path>
                        </svg>
                        <?php if ($cartCount > 0): ?>
                            <span class="absolute -top-1 -right-1 h-5 w-5 bg-gradient-to-r from-red-500 to-pink-500 text-white text-xs font-bold rounded-full flex items-center justify-center shadow-lg animate-pulse" id="cartBadge">
                                <?= $cartCount ?>
                            </span>
                        <?php endif; ?>
                    </button>
                </div>

                <!-- User Menu -->
                <?php if ($isStudent): ?>
                    <div class="relative" x-data="{ open: false }">
                        <!-- User Button -->
                        <button @click="open = !open" @click.away="open = false"
                                class="flex items-center space-x-3 p-2 rounded-xl hover:bg-gray-50 transition-all duration-200 group">
                            <img src="<?= $studentPhoto ?: base_url('assets/images/placeholder/profile-avatar.svg') ?>" 
                                 alt="Profile" 
                                 class="w-8 h-8 rounded-full border-2 border-gray-200 group-hover:border-blue-300 transition-colors duration-200">
                            <div class="hidden sm:block text-left">
                                <p class="text-sm font-medium text-gray-900"><?= esc($studentName) ?></p>
                                <p class="text-xs text-gray-500">Student</p>
                            </div>
                            <svg class="w-4 h-4 text-gray-400 group-hover:text-gray-600 transition-colors duration-200" 
                                 :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>

                        <!-- Dropdown Menu -->
                        <div x-show="open" 
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 scale-95"
                             x-transition:enter-end="opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-150"
                             x-transition:leave-start="opacity-100 scale-100"
                             x-transition:leave-end="opacity-0 scale-95"
                             class="absolute right-0 mt-2 w-64 bg-white rounded-2xl shadow-xl border border-gray-200/50 backdrop-blur-sm z-50">
                            
                            <!-- User Info -->
                            <div class="p-4 border-b border-gray-100">
                                <div class="flex items-center space-x-3">
                                    <img src="<?= $studentPhoto ?: base_url('assets/images/placeholder/profile-avatar.svg') ?>" 
                                         alt="Profile" class="w-12 h-12 rounded-full">
                                    <div>
                                        <p class="font-semibold text-gray-900"><?= esc($studentName) ?></p>
                                        <p class="text-sm text-gray-500"><?= esc($studentEmail) ?></p>
                                    </div>
                                </div>
                            </div>

                            <!-- Menu Items -->
                            <div class="py-2">
                                <a href="<?= base_url('student/dashboard') ?>" 
                                   class="flex items-center px-4 py-3 text-sm text-gray-700 hover:bg-gray-50 transition-colors duration-200">
                                    <svg class="w-5 h-5 mr-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                                    </svg>
                                    Dashboard
                                </a>
                                <a href="<?= base_url('student/profile') ?>" 
                                   class="flex items-center px-4 py-3 text-sm text-gray-700 hover:bg-gray-50 transition-colors duration-200">
                                    <svg class="w-5 h-5 mr-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                    </svg>
                                    Profile Settings
                                </a>
                                <a href="<?= base_url('student/orders') ?>" 
                                   class="flex items-center px-4 py-3 text-sm text-gray-700 hover:bg-gray-50 transition-colors duration-200">
                                    <svg class="w-5 h-5 mr-3 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                                    </svg>
                                    My Orders
                                </a>
                                <div class="border-t border-gray-100 my-2"></div>
                                <a href="<?= base_url('logout') ?>" 
                                   class="flex items-center px-4 py-3 text-sm text-red-600 hover:bg-red-50 transition-colors duration-200">
                                    <svg class="w-5 h-5 mr-3 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                    </svg>
                                    Sign Out
                                </a>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Login Button -->
                    <a href="<?= base_url('login') ?>" 
                       class="inline-flex items-center px-6 py-2.5 bg-gradient-to-r from-blue-600 to-purple-600 text-white text-sm font-semibold rounded-xl hover:from-blue-700 hover:to-purple-700 transition-all duration-200 shadow-sm hover:shadow-md transform hover:scale-105">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path>
                        </svg>
                        Sign In
                    </a>
                <?php endif; ?>

                <!-- Mobile Menu Button -->
                <button type="button" 
                        onclick="toggleMobileMenu()" 
                        class="md:hidden p-2 rounded-xl text-gray-600 hover:text-gray-900 hover:bg-gray-50 transition-all duration-200"
                        id="mobile-menu-button">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile Navigation Menu -->
    <div id="mobile-menu" 
         class="md:hidden fixed inset-0 z-50 bg-black/50 backdrop-blur-sm transition-all duration-300 opacity-0 pointer-events-none">
        <div class="fixed inset-y-0 right-0 w-80 max-w-sm bg-white shadow-xl transform translate-x-full transition-transform duration-300"
             id="mobile-menu-panel">
            
            <!-- Mobile Header -->
            <div class="flex items-center justify-between p-6 border-b border-gray-200">
                <div class="flex items-center space-x-3">
                    <div class="w-8 h-8 bg-gradient-to-br from-blue-600 to-purple-600 rounded-lg flex items-center justify-center">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-4m-5 0H3m2 0h4m5 0v-5a2 2 0 00-2-2H9a2 2 0 00-2 2v5m11 0V9a2 2 0 00-2-2H9a2 2 0 00-2 2v12"></path>
                        </svg>
                    </div>
                    <span class="text-lg font-bold text-gray-900">PRODAXSYS</span>
                </div>
                <button onclick="toggleMobileMenu()" 
                        class="p-2 rounded-lg text-gray-600 hover:bg-gray-100">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <!-- Mobile User Info -->
            <?php if ($isStudent): ?>
                <div class="p-6 bg-gray-50 border-b border-gray-200">
                    <div class="flex items-center space-x-3">
                        <img src="<?= $studentPhoto ?: base_url('assets/images/placeholder/profile-avatar.svg') ?>" 
                             alt="Profile" class="w-12 h-12 rounded-full">
                        <div>
                            <p class="font-semibold text-gray-900"><?= esc($studentName) ?></p>
                            <p class="text-sm text-gray-500"><?= esc($studentEmail) ?></p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Mobile Navigation Items -->
            <div class="py-6">
                <?php foreach ($navItems as $item): ?>
                    <?php if (!isset($item['auth_required']) || !$item['auth_required'] || $isStudent): ?>
                        <a href="<?= $item['url'] ?>" 
                           onclick="toggleMobileMenu()"
                           class="flex items-center px-6 py-4 text-gray-700 hover:bg-gray-50 <?= $item['active'] ? 'bg-blue-50 text-blue-600 border-r-2 border-blue-600' : '' ?>">
                            <svg class="w-6 h-6 mr-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <?php
                                $iconPaths = [
                                    'home' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
                                    'shopping-bag' => 'M16 11V7a4 4 0 00-8 0v4M5 9h14l-1 12H6L5 9z',
                                    'clipboard-list' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01',
                                    'user-circle' => 'M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z'
                                ];
                                echo '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="' . $iconPaths[$item['icon']] . '"></path>';
                                ?>
                            </svg>
                            <span class="font-medium"><?= $item['name'] ?></span>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>

                <?php if ($isStudent): ?>
                    <div class="border-t border-gray-200 mt-6 pt-6">
                        <a href="<?= base_url('logout') ?>" 
                           onclick="toggleMobileMenu()"
                           class="flex items-center px-6 py-4 text-red-600 hover:bg-red-50">
                            <svg class="w-6 h-6 mr-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                            </svg>
                            <span class="font-medium">Sign Out</span>
                        </a>
                    </div>
                <?php else: ?>
                    <div class="px-6 mt-6">
                        <a href="<?= base_url('login') ?>" 
                           onclick="toggleMobileMenu()"
                           class="flex items-center justify-center w-full px-6 py-3 bg-gradient-to-r from-blue-600 to-purple-600 text-white font-semibold rounded-xl hover:from-blue-700 hover:to-purple-700 transition-all duration-200">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"></path>
                            </svg>
                            Sign In with Google
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<!-- Include Modern Cart Modal Component -->
<?= $this->include('student/components/modern_cart_modal') ?>

<!-- Include Universal Modal Scripts -->
<script src="<?= base_url('js/universal-modals.js') ?>"></script>

<!-- Alpine.js for dropdown functionality -->
<script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<script>
// Mobile menu functionality
let mobileMenuOpen = false;
let cartModalOpen = false;

function toggleMobileMenu() {
    const menu = document.getElementById('mobile-menu');
    const panel = document.getElementById('mobile-menu-panel');
    
    mobileMenuOpen = !mobileMenuOpen;
    
    if (mobileMenuOpen) {
        menu.classList.remove('opacity-0', 'pointer-events-none');
        menu.classList.add('opacity-100');
        panel.classList.remove('translate-x-full');
        panel.classList.add('translate-x-0');
        document.body.style.overflow = 'hidden';
    } else {
        menu.classList.add('opacity-0', 'pointer-events-none');
        menu.classList.remove('opacity-100');
        panel.classList.add('translate-x-full');
        panel.classList.remove('translate-x-0');
        document.body.style.overflow = '';
    }
}

// Cart modal functionality
function toggleCartModal() {
    console.log('[CART] Cart modal toggle triggered - Current state:', cartModalOpen);
    if (cartModalOpen) {
        closeCartModal();
    } else {
        openCartModal();
    }
}

function openCartModal() {
    console.log('[CART] Opening cart modal - Student ID:', window.APP_CONFIG.studentId, 'Is Student:', window.APP_CONFIG.isStudent);
    const modal = document.getElementById('cart-modal');
    const panel = document.getElementById('cart-panel');
    
    cartModalOpen = true;
    modal.classList.remove('hidden');
    
    // Force reflow
    modal.offsetHeight;
    
    // Animate in
    panel.classList.remove('translate-y-full', 'md:translate-x-full');
    panel.classList.add('translate-y-0', 'md:translate-x-0');
    
    document.body.style.overflow = 'hidden';
    
    // Load cart content
    console.log('[CART] About to load cart content');
    loadCartContent();
}

function closeCartModal() {
    const modal = document.getElementById('cart-modal');
    const panel = document.getElementById('cart-panel');
    
    cartModalOpen = false;
    
    // Animate out
    panel.classList.add('translate-y-full', 'md:translate-x-full');
    panel.classList.remove('translate-y-0', 'md:translate-x-0');
    
    setTimeout(() => {
        modal.classList.add('hidden');
        document.body.style.overflow = '';
    }, 300);
}

// Load cart content
async function loadCartContent() {
    const content = document.getElementById('cart-content');
    
    console.log('[CART] === CART LOAD START ===');
    console.log('[CART] Student logged in:', window.APP_CONFIG.isStudent);
    console.log('[CART] Student ID:', window.APP_CONFIG.studentId);
    console.log('[CART] CSRF Token:', window.APP_CONFIG.csrfToken ? 'Present' : 'Missing');
    console.log('[CART] Base URL:', window.APP_CONFIG.baseUrl);
    console.log('[CART] Full API URL:', window.APP_CONFIG.baseUrl + '/api/cart/get');
    
    if (!window.APP_CONFIG.isStudent) {
        console.log('[CART] User not authenticated - showing login prompt');
        content.innerHTML = `
            <div class="text-center py-8">
                <svg class="w-16 h-16 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l-1 12H6L5 9z"></path>
                </svg>
                <p class="text-gray-500 mb-4">Please sign in to view your cart</p>
                <a href="${window.APP_CONFIG.baseUrl}/login" class="inline-block px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors duration-200">
                    Sign In
                </a>
            </div>
        `;
        return;
    }
    
    console.log('[CART] Showing loading state');
    content.innerHTML = '<div class="text-center py-8"><div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600 mx-auto"></div><p class="mt-2 text-gray-500">Loading cart...</p></div>';
    
    try {
        console.log('[CART] === MAKING API REQUEST ===');
        console.log('[CART] Fetching cart data from:', window.APP_CONFIG.baseUrl + '/api/cart/get');
        
        const requestHeaders = {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': window.APP_CONFIG.csrfToken
        };
        
        console.log('[CART] Request headers:', requestHeaders);
        
        const response = await fetch(window.APP_CONFIG.baseUrl + '/api/cart/get', {
            method: 'GET',
            headers: requestHeaders,
            credentials: 'same-origin'
        });
        
        console.log('[CART] === API RESPONSE RECEIVED ===');
        console.log('[CART] Response status:', response.status);
        console.log('[CART] Response ok:', response.ok);
        console.log('[CART] Response headers:', Object.fromEntries(response.headers.entries()));
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const data = await response.json();
        console.log('[CART] === RAW API DATA ===');
        console.log('[CART] Full response data:', JSON.stringify(data, null, 2));
        console.log('[CART] Data success flag:', data.success);
        console.log('[CART] Data structure check:');
        console.log('[CART] - data.data exists:', !!data.data);
        console.log('[CART] - data.data.items exists:', !!(data.data && data.data.items));
        console.log('[CART] - data.data.items length:', data.data && data.data.items ? data.data.items.length : 'N/A');
        
        if (data.success && data.data && data.data.items && data.data.items.length > 0) {
            const items = data.data.items;
            console.log('[CART] === PROCESSING CART ITEMS ===');
            console.log('[CART] Items to process:', items.length);
            console.log('[CART] First item structure:', JSON.stringify(items[0], null, 2));
            
            let cartHTML = '<div class="space-y-4 mb-6">';
            let total = data.data.total || 0;
            
            items.forEach((item, index) => {
                console.log(`[CART] Processing item ${index + 1}:`, {
                    name: item.name,
                    price: item.price,
                    quantity: item.quantity,
                    image: item.image,
                    product_id: item.product_id
                });
                
                const itemTotal = parseFloat(item.price) * parseInt(item.quantity);
                
                cartHTML += `
                    <div class="flex items-center space-x-3 p-3 border border-gray-200 rounded-lg">
                        <img src="${item.image ? window.APP_CONFIG.baseUrl + '/assets/images/products/' + item.image : window.APP_CONFIG.baseUrl + '/placeholder.png'}" 
                             alt="${item.name}" 
                             class="w-12 h-12 rounded-lg object-cover"
                             onerror="this.src='${window.APP_CONFIG.baseUrl}/placeholder.png'">
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-gray-900 truncate">${item.name}</p>
                            <p class="text-sm text-gray-500">₱${parseFloat(item.price).toFixed(2)} × ${item.quantity}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-semibold text-gray-900">₱${itemTotal.toFixed(2)}</p>
                            <button onclick="removeFromCart(${item.product_id})" class="text-red-500 hover:text-red-700 text-sm">
                                Remove
                            </button>
                        </div>
                    </div>
                `;
            });
            
            cartHTML += `
                </div>
                <div class="border-t pt-4">
                    <div class="flex justify-between items-center mb-4">
                        <span class="font-semibold text-gray-900">Total:</span>
                        <span class="font-bold text-xl text-blue-600">${data.data.formatted_total || '₱' + total.toFixed(2)}</span>
                    </div>
                    <div class="space-y-2">
                        <a href="${window.APP_CONFIG.baseUrl}/student/shopping" onclick="closeCartModal()" 
                           class="block w-full text-center px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors duration-200">
                            Continue Shopping
                        </a>
                        <button onclick="proceedToCheckout()" 
                                class="w-full px-4 py-3 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition-colors duration-200">
                            Checkout (${items.length} item${items.length !== 1 ? 's' : ''})
                        </button>
                    </div>
                </div>
            `;
            
            content.innerHTML = cartHTML;
            console.log('[CART] === CART CONTENT UPDATED ===');
            console.log('[CART] Successfully rendered', items.length, 'items');
            console.log('[CART] Total amount:', data.data.formatted_total || '₱' + total.toFixed(2));
        } else {
            console.log('[CART] === CART IS EMPTY ===');
            console.log('[CART] Reason: success =', data.success, ', data.data =', !!data.data, ', items =', data.data && data.data.items ? data.data.items.length : 'N/A');
            content.innerHTML = `
                <div class="text-center py-8">
                    <svg class="w-16 h-16 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l-1 12H6L5 9z"></path>
                    </svg>
                    <p class="text-gray-500 mb-4">Your cart is empty</p>
                    <a href="${window.APP_CONFIG.baseUrl}/student/shopping" onclick="closeCartModal()" class="inline-block px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors duration-200">
                        Start Shopping
                    </a>
                </div>
            `;
        }
        
    } catch (error) {
        console.error('[CART] === ERROR OCCURRED ===');
        console.error('[CART] Error details:', error);
        console.error('[CART] Error message:', error.message);
        console.error('[CART] Error stack:', error.stack);
        content.innerHTML = `
            <div class="text-center py-8">
                <svg class="w-16 h-16 text-red-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                </svg>
                <p class="text-red-500 mb-2">Error loading cart</p>
                <p class="text-gray-500 text-sm mb-4">${error.message}</p>
                <button onclick="loadCartContent()" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors duration-200">
                    Try Again
                </button>
            </div>
        `;
    }
    
    console.log('[CART] === CART LOAD COMPLETE ===');
}

// Remove from cart
async function removeFromCart(productId) {
    console.log('[CART] Removing product ID:', productId);
    
    try {
        const response = await fetch(window.APP_CONFIG.baseUrl + '/api/cart/remove', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': window.APP_CONFIG.csrfToken
            },
            credentials: 'same-origin',
            body: JSON.stringify({ product_id: productId })
        });
        
        console.log('[CART] Remove response status:', response.status);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const data = await response.json();
        console.log('[CART] Remove response data:', data);
        
        if (data.success) {
            // Reload cart content to show updated cart
            loadCartContent();
            
            // Update cart badge
            if (window.updateCartBadge) {
                window.updateCartBadge(data.cart_count || 0);
            }
            
            // Show success message
            if (window.Utils && window.Utils.showToast) {
                window.Utils.showToast('Item removed from cart', 'success');
            }
        } else {
            throw new Error(data.message || 'Failed to remove item from cart');
        }
        
    } catch (error) {
        console.error('[CART] Error removing from cart:', error);
        if (window.Utils && window.Utils.showToast) {
            window.Utils.showToast('Failed to remove item from cart', 'error');
        }
    }
}

// Proceed to checkout
function proceedToCheckout() {
    closeCartModal();
    window.location.href = window.APP_CONFIG.baseUrl + '/student/checkout';
}

// Update cart badge
function updateCartBadge(count) {
    const badge = document.getElementById('cartBadge');
    if (count > 0) {
        if (badge) {
            badge.textContent = count;
            badge.classList.add('animate-pulse');
            setTimeout(() => badge.classList.remove('animate-pulse'), 1000);
        } else {
            // Create badge if it doesn't exist
            const cartButton = document.querySelector('button[onclick="toggleCartModal()"]');
            if (cartButton) {
                const newBadge = document.createElement('span');
                newBadge.id = 'cartBadge';
                newBadge.className = 'absolute -top-1 -right-1 h-5 w-5 bg-red-500 text-white text-xs font-semibold rounded-full flex items-center justify-center animate-pulse';
                newBadge.textContent = count;
                cartButton.appendChild(newBadge);
            }
        }
    } else if (badge) {
        badge.remove();
    }
}

/* DEBUG VERSION - CACHE CLEAR v2.0 */
// Initialize navbar
document.addEventListener('DOMContentLoaded', function() {
    console.log('[NAVBAR] ========== CART MODAL DEBUG VERSION LOADED ==========');
    console.log('[NAVBAR] Modern navbar with cart modal initialized');
    console.log('[NAVBAR] APP_CONFIG available:', !!window.APP_CONFIG);
    console.log('[NAVBAR] Student logged in check:', window.APP_CONFIG ? window.APP_CONFIG.isStudent : 'APP_CONFIG missing');
    console.log('[NAVBAR] Student ID check:', window.APP_CONFIG ? window.APP_CONFIG.studentId : 'APP_CONFIG missing');
    
    // Test cart modal immediately
    const cartButton = document.querySelector('button[onclick="toggleCartModal()"]');
    if (cartButton) {
        console.log('[NAVBAR] Cart button found - adding test click listener');
        cartButton.addEventListener('click', function() {
            console.log('[NAVBAR] Cart button clicked - manual trigger');
        });
    } else {
        console.log('[NAVBAR] WARNING: Cart button not found');
    }
    
    // Close mobile menu when clicking outside
    document.addEventListener('click', function(event) {
        const menu = document.getElementById('mobile-menu');
        const button = document.getElementById('mobile-menu-button');
        
        if (mobileMenuOpen && !menu.contains(event.target) && !button.contains(event.target)) {
            toggleMobileMenu();
        }
    });
    
    // Close cart modal when clicking outside
    document.addEventListener('click', function(event) {
        const modal = document.getElementById('cart-modal');
        const panel = document.getElementById('cart-panel');
        
        if (cartModalOpen && modal.contains(event.target) && !panel.contains(event.target)) {
            closeCartModal();
        }
    });
    
    // Handle escape key
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            if (mobileMenuOpen) {
                toggleMobileMenu();
            }
            if (cartModalOpen) {
                closeCartModal();
            }
        }
    });
    
    console.log('[NAVBAR] Event listeners attached - debug version ready');
});

// Update cart badge
function updateCartBadge(count) {
    const badge = document.getElementById('cartBadge');
    if (count > 0) {
        if (badge) {
            badge.textContent = count;
            badge.classList.add('animate-pulse');
            setTimeout(() => badge.classList.remove('animate-pulse'), 1000);
        } else {
            // Create badge if it doesn't exist
            const cartButton = document.querySelector('button[onclick="window.openCart()"]');
            if (cartButton) {
                const newBadge = document.createElement('span');
                newBadge.id = 'cartBadge';
                newBadge.className = 'absolute -top-1 -right-1 h-5 w-5 bg-gradient-to-r from-red-500 to-pink-500 text-white text-xs font-bold rounded-full flex items-center justify-center shadow-lg animate-pulse';
                newBadge.textContent = count;
                cartButton.appendChild(newBadge);
            }
        }
    } else if (badge) {
        badge.remove();
    }
}

// Global cart functions for external use
window.toggleCart = function() {
    window.dispatchEvent(new CustomEvent('cart:toggle'));
};

window.openCart = function() {
    window.dispatchEvent(new CustomEvent('cart:open'));
};

window.closeCart = function() {
    window.dispatchEvent(new CustomEvent('cart:close'));
};

window.refreshCart = function() {
    window.dispatchEvent(new CustomEvent('cart:refresh'));
};

// Expose cart badge update function globally
window.updateCartBadge = updateCartBadge;

console.log('✅ [CART-MODAL] Modern cart modal component loaded');
</script>