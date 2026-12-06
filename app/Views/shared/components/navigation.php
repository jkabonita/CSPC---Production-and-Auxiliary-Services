<?php
// Get current URI for active state
$uri = service('uri');
$currentPath = $uri->getPath();

// Get user role
$isAdmin = session()->get('admin_logged_in');
$isCashier = session()->get('cashier_logged_in');
$isStudent = session()->get('student_logged_in');
$isLoggedIn = $isAdmin || $isCashier || $isStudent;

// Prepare user auth data for JavaScript
$userAuthData = [
    'isLoggedIn' => $isLoggedIn,
    'userType' => $isAdmin ? 'admin' : ($isCashier ? 'cashier' : ($isStudent ? 'student' : null)),
    'userId' => $isAdmin ? session()->get('admin_id') : ($isCashier ? session()->get('cashier_id') : ($isStudent ? session()->get('student_id') : null))
];

// Initialize ImageService for profile photos
if ($isStudent) {
    $imageService = new \App\Services\ImageService();
    $studentPhoto = session()->get('student_photo');
    $googlePhoto = session()->get('google_photo');
    $profilePhotoUrl = $imageService->getProfilePhotoUrl($studentPhoto, $googlePhoto);
}
?>

<script>
// Expose user auth data to JavaScript
window.userAuthData = <?= json_encode($userAuthData) ?>;
</script>

<!-- Navigation Component -->
<nav class="bg-primary-600 border-b border-primary-700 shadow-lg">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
            <!-- Brand -->
            <div class="flex items-center">
                <a href="/" class="flex items-center text-white hover:text-primary-100 transition-colors duration-200">
                    <img src="<?= base_url("images/branding/paxs-logo.png") ?>" alt="PAXS logo" width="40" height="40" style="width:40px;height:40px;object-fit:contain;flex-shrink:0" class="mr-3">
                    <span class="text-xl font-bold">ProdAxSys</span>
                </a>
            </div>
            
            <!-- Desktop Navigation -->
            <div class="hidden md:block">
                <div class="ml-10 flex items-baseline space-x-1">
                    <!-- Student Navigation -->
                    <?php if (!$isAdmin && !$isCashier): ?>
                        <a href="/" class="nav-link text-white hover:bg-primary-700 hover:text-white px-3 py-2 rounded-lg text-sm font-medium transition-colors duration-200 <?= $currentPath === '/' ? 'bg-primary-700' : '' ?>">
                            <i class="fas fa-shopping-bag mr-2"></i>Shop
                        </a>
                        <button onclick="if(typeof GlobalCart !== 'undefined') GlobalCart.openModal(); else console.log('Cart functionality not loaded');" class="nav-link text-white hover:bg-primary-700 hover:text-white px-3 py-2 rounded-lg text-sm font-medium transition-colors duration-200 relative">
                            <i class="fas fa-shopping-cart mr-2"></i>Cart
                            <?php
                            $cartCount = session()->get('cart_count') ?? 0;
                            if ($cartCount > 0): ?>
                                <span class="cart-badge absolute -top-1 -right-1 bg-yellow-400 text-primary-900 text-xs font-bold rounded-full h-5 w-5 flex items-center justify-center"><?= $cartCount ?></span>
                            <?php else: ?>
                                <span class="cart-badge absolute -top-1 -right-1 bg-yellow-400 text-primary-900 text-xs font-bold rounded-full h-5 w-5 items-center justify-center hidden">0</span>
                            <?php endif; ?>
                        </button>
                        <?php if ($isStudent): ?>
                            <a href="/orders" class="nav-link text-white hover:bg-primary-700 hover:text-white px-3 py-2 rounded-lg text-sm font-medium transition-colors duration-200 <?= strpos($currentPath, '/orders') === 0 ? 'bg-primary-700' : '' ?>">
                                <i class="fas fa-receipt mr-2"></i>Orders
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                    
                    <!-- Admin Navigation -->
                    <?php if ($isAdmin): ?>
                        <a href="/admin" class="nav-link text-white hover:bg-primary-700 hover:text-white px-3 py-2 rounded-lg text-sm font-medium transition-colors duration-200 <?= $currentPath === '/admin' ? 'bg-primary-700' : '' ?>">
                            <i class="fas fa-tachometer-alt mr-2"></i>Dashboard
                        </a>
                        <a href="/admin/products" class="nav-link text-white hover:bg-primary-700 hover:text-white px-3 py-2 rounded-lg text-sm font-medium transition-colors duration-200 <?= strpos($currentPath, '/admin/products') === 0 ? 'bg-primary-700' : '' ?>">
                            <i class="fas fa-box mr-2"></i>Products
                        </a>
                        <a href="/admin/categories" class="nav-link text-white hover:bg-primary-700 hover:text-white px-3 py-2 rounded-lg text-sm font-medium transition-colors duration-200 <?= strpos($currentPath, '/admin/categories') === 0 ? 'bg-primary-700' : '' ?>">
                            <i class="fas fa-tags mr-2"></i>Categories
                        </a>
                        <a href="/admin/orders" class="nav-link text-white hover:bg-primary-700 hover:text-white px-3 py-2 rounded-lg text-sm font-medium transition-colors duration-200 <?= strpos($currentPath, '/admin/orders') === 0 ? 'bg-primary-700' : '' ?>">
                            <i class="fas fa-shopping-cart mr-2"></i>Orders
                        </a>
                        <a href="/admin/qr-scanner" class="nav-link text-white hover:bg-primary-700 hover:text-white px-3 py-2 rounded-lg text-sm font-medium transition-colors duration-200 <?= strpos($currentPath, '/admin/qr-scanner') === 0 ? 'bg-primary-700' : '' ?>">
                            <i class="fas fa-qrcode mr-2"></i>QR Scanner
                        </a>
                    <?php endif; ?>
                    
                    <!-- Cashier Navigation -->
                    <?php if ($isCashier): ?>
                        <a href="/cashier" class="nav-link text-white hover:bg-primary-700 hover:text-white px-3 py-2 rounded-lg text-sm font-medium transition-colors duration-200 <?= $currentPath === '/cashier' ? 'bg-primary-700' : '' ?>">
                            <i class="fas fa-cash-register mr-2"></i>Dashboard
                        </a>
                        <a href="/cashier/orders" class="nav-link text-white hover:bg-primary-700 hover:text-white px-3 py-2 rounded-lg text-sm font-medium transition-colors duration-200 <?= strpos($currentPath, '/cashier/orders') === 0 ? 'bg-primary-700' : '' ?>">
                            <i class="fas fa-receipt mr-2"></i>Orders
                        </a>
                        <a href="/cashier/qr-scanner" class="nav-link text-white hover:bg-primary-700 hover:text-white px-3 py-2 rounded-lg text-sm font-medium transition-colors duration-200 <?= strpos($currentPath, '/cashier/qr-scanner') === 0 ? 'bg-primary-700' : '' ?>">
                            <i class="fas fa-qrcode mr-2"></i>QR Scanner
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Right Side Navigation -->
            <div class="flex items-center">
                <!-- Authentication Links -->
                <?php if (!$isLoggedIn): ?>
                    <a href="/login" class="text-white hover:bg-primary-700 hover:text-white px-3 py-2 rounded-lg text-sm font-medium transition-colors duration-200">
                        <i class="fas fa-sign-in-alt mr-2"></i>Login
                    </a>
                    <a href="/admin" class="ml-3 btn btn-outline border-white text-white hover:bg-white hover:text-primary-600">
                        <i class="fas fa-shield-alt mr-2"></i>Admin
                    </a>
                <?php else: ?>
                    <!-- User Menu -->
                    <div class="relative ml-3" id="userDropdown">
                        <button class="flex items-center text-white hover:bg-primary-700 px-3 py-2 rounded-lg text-sm font-medium transition-colors duration-200" onclick="toggleUserDropdown()">
                            <!-- Profile Photo -->
                            <?php if ($isStudent): ?>
                                <div class="profile-photo-wrapper mr-2">
                                    <img src="<?= $profilePhotoUrl ?>" 
                                         alt="Profile" 
                                         class="profile-photo w-8 h-8 rounded-full object-cover">
                                </div>
                            <?php else: ?>
                                <i class="fas fa-user-circle mr-2 text-lg"></i>
                            <?php endif; ?>
                            
                            <span class="hidden sm:inline">
                                <?php 
                                if ($isAdmin) {
                                    echo session()->get('admin_name') ?? 'Admin';
                                } elseif ($isCashier) {
                                    echo session()->get('cashier_name') ?? 'Cashier';
                                } elseif ($isStudent) {
                                    echo session()->get('student_name') ?? 'Student';
                                }
                                ?>
                            </span>
                            <i class="fas fa-chevron-down ml-2 text-xs transition-transform duration-200" id="dropdownChevron"></i>
                        </button>
                        
                        <!-- Dropdown Menu -->
                        <div id="userDropdownMenu" class="hidden absolute right-0 mt-2 w-72 bg-white rounded-lg shadow-lg border border-gray-200 py-1 z-50">
                            <!-- User Profile Header -->
                            <?php if ($isStudent): ?>
                                <div class="px-4 py-3 border-b border-gray-100">
                                    <div class="flex items-center">
                                        <div class="profile-photo-wrapper mr-3">
                                            <img src="<?= $profilePhotoUrl ?>" 
                                                 alt="Profile" 
                                                 class="profile-photo w-12 h-12 rounded-full object-cover">
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <div class="text-sm font-semibold text-gray-900 truncate">
                                                <?= session()->get('student_name') ?? 'Student' ?>
                                            </div>
                                            <div class="text-xs text-gray-500 truncate">
                                                <?= session()->get('student_email') ?? 'No email' ?>
                                            </div>
                                            <?php if (session()->get('google_id')): ?>
                                                <div class="flex items-center mt-1">
                                                    <i class="fab fa-google text-blue-500 mr-1 text-xs"></i>
                                                    <span class="text-xs text-gray-500">Google Account</span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="px-4 py-3 border-b border-gray-100">
                                    <div class="flex items-center">
                                        <div class="w-12 h-12 rounded-full bg-primary-100 flex items-center justify-center mr-3">
                                            <i class="fas fa-user-shield text-primary-600 text-lg"></i>
                                        </div>
                                        <div>
                                            <div class="text-sm font-semibold text-gray-900">
                                                <?php 
                                                if ($isAdmin) {
                                                    echo session()->get('admin_name') ?? 'Admin';
                                                } elseif ($isCashier) {
                                                    echo session()->get('cashier_name') ?? 'Cashier';
                                                }
                                                ?>
                                            </div>
                                            <div class="text-xs text-gray-500">
                                                <?php 
                                                if ($isAdmin) {
                                                    echo 'Administrator';
                                                } elseif ($isCashier) {
                                                    echo 'Cashier';
                                                }
                                                ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Menu Items -->
                            <?php if ($isStudent): ?>
                                <a href="/profile" class="dropdown-item flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                    <i class="fas fa-user mr-3 w-4"></i>Profile
                                </a>
                                <a href="/orders" class="dropdown-item flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                    <i class="fas fa-receipt mr-3 w-4"></i>My Orders
                                </a>
                                <hr class="border-gray-100">
                            <?php endif; ?>
                            
                            <?php if ($isAdmin): ?>
                                <a href="/admin/settings" class="dropdown-item flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                    <i class="fas fa-cog mr-3 w-4"></i>Settings
                                </a>
                                <hr class="border-gray-100">
                            <?php endif; ?>
                            
                            <a href="<?= $isAdmin ? '/admin/logout' : ($isCashier ? '/cashier/logout' : '/logout') ?>" class="dropdown-item flex items-center px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                                <i class="fas fa-sign-out-alt mr-3 w-4"></i>Logout
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Mobile menu button -->
                <div class="md:hidden ml-3">
                    <button onclick="toggleMobileMenu()" id="mobileMenuButton" class="text-white hover:bg-primary-700 p-2 rounded-lg">
                        <i class="fas fa-bars" id="mobileMenuIcon"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Mobile Navigation -->
    <div id="mobileMenu" class="hidden md:hidden">
        <div class="px-2 pt-2 pb-3 space-y-1 bg-primary-700">
            <!-- Student Mobile Navigation -->
            <?php if (!$isAdmin && !$isCashier): ?>
                <a href="/" class="block px-3 py-2 rounded-lg text-base font-medium text-white hover:bg-primary-600 <?= $currentPath === '/' ? 'bg-primary-600' : '' ?>">
                    <i class="fas fa-shopping-bag mr-2"></i>Shop
                </a>
                <button onclick="if(typeof GlobalCart !== 'undefined') GlobalCart.openModal(); toggleMobileMenu();" class="block w-full text-left px-3 py-2 rounded-lg text-base font-medium text-white hover:bg-primary-600">
                    <i class="fas fa-shopping-cart mr-2"></i>Cart
                    <?php if ($cartCount > 0): ?>
                        <span class="ml-1 bg-yellow-400 text-primary-900 text-xs font-bold rounded-full px-2 py-1"><?= $cartCount ?></span>
                    <?php endif; ?>
                </button>
                <?php if ($isStudent): ?>
                    <a href="/orders" class="block px-3 py-2 rounded-lg text-base font-medium text-white hover:bg-primary-600 <?= strpos($currentPath, '/orders') === 0 ? 'bg-primary-600' : '' ?>">
                        <i class="fas fa-receipt mr-2"></i>Orders
                    </a>
                <?php endif; ?>
            <?php endif; ?>
            
            <!-- Admin Mobile Navigation -->
            <?php if ($isAdmin): ?>
                <a href="/admin" class="block px-3 py-2 rounded-lg text-base font-medium text-white hover:bg-primary-600 <?= $currentPath === '/admin' ? 'bg-primary-600' : '' ?>">
                    <i class="fas fa-tachometer-alt mr-2"></i>Dashboard
                </a>
                <a href="/admin/products" class="block px-3 py-2 rounded-lg text-base font-medium text-white hover:bg-primary-600 <?= strpos($currentPath, '/admin/products') === 0 ? 'bg-primary-600' : '' ?>">
                    <i class="fas fa-box mr-2"></i>Products
                </a>
                <a href="/admin/categories" class="block px-3 py-2 rounded-lg text-base font-medium text-white hover:bg-primary-600 <?= strpos($currentPath, '/admin/categories') === 0 ? 'bg-primary-600' : '' ?>">
                    <i class="fas fa-tags mr-2"></i>Categories
                </a>
                <a href="/admin/orders" class="block px-3 py-2 rounded-lg text-base font-medium text-white hover:bg-primary-600 <?= strpos($currentPath, '/admin/orders') === 0 ? 'bg-primary-600' : '' ?>">
                    <i class="fas fa-shopping-cart mr-2"></i>Orders
                </a>
                <a href="/admin/qr-scanner" class="block px-3 py-2 rounded-lg text-base font-medium text-white hover:bg-primary-600 <?= strpos($currentPath, '/admin/qr-scanner') === 0 ? 'bg-primary-600' : '' ?>">
                    <i class="fas fa-qrcode mr-2"></i>QR Scanner
                </a>
            <?php endif; ?>
            
            <!-- Cashier Mobile Navigation -->
            <?php if ($isCashier): ?>
                <a href="/cashier" class="block px-3 py-2 rounded-lg text-base font-medium text-white hover:bg-primary-600 <?= $currentPath === '/cashier' ? 'bg-primary-600' : '' ?>">
                    <i class="fas fa-cash-register mr-2"></i>Dashboard
                </a>
                <a href="/cashier/orders" class="block px-3 py-2 rounded-lg text-base font-medium text-white hover:bg-primary-600 <?= strpos($currentPath, '/cashier/orders') === 0 ? 'bg-primary-600' : '' ?>">
                    <i class="fas fa-receipt mr-2"></i>Orders
                </a>
                <a href="/cashier/qr-scanner" class="block px-3 py-2 rounded-lg text-base font-medium text-white hover:bg-primary-600 <?= strpos($currentPath, '/cashier/qr-scanner') === 0 ? 'bg-primary-600' : '' ?>">
                    <i class="fas fa-qrcode mr-2"></i>QR Scanner
                </a>
            <?php endif; ?>
            
            <!-- Mobile User Menu -->
            <?php if ($isLoggedIn): ?>
                <div class="border-t border-primary-600 mt-3 pt-3">
                    <?php if ($isStudent): ?>
                        <a href="/profile" class="block px-3 py-2 rounded-lg text-base font-medium text-white hover:bg-primary-600">
                            <i class="fas fa-user mr-2"></i>Profile
                        </a>
                    <?php endif; ?>
                    <?php if ($isAdmin): ?>
                        <a href="/admin/settings" class="block px-3 py-2 rounded-lg text-base font-medium text-white hover:bg-primary-600">
                            <i class="fas fa-cog mr-2"></i>Settings
                        </a>
                    <?php endif; ?>
                    <a href="<?= $isAdmin ? '/admin/logout' : ($isCashier ? '/cashier/logout' : '/logout') ?>" class="block px-3 py-2 rounded-lg text-base font-medium text-red-300 hover:bg-red-600 hover:text-white">
                        <i class="fas fa-sign-out-alt mr-2"></i>Logout
                    </a>
                </div>
            <?php else: ?>
                <div class="border-t border-primary-600 mt-3 pt-3">
                    <a href="/login" class="block px-3 py-2 rounded-lg text-base font-medium text-white hover:bg-primary-600">
                        <i class="fas fa-sign-in-alt mr-2"></i>Login
                    </a>
                    <a href="/admin" class="block px-3 py-2 rounded-lg text-base font-medium text-white hover:bg-primary-600">
                        <i class="fas fa-shield-alt mr-2"></i>Admin
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</nav>

<script>
// Navigation JavaScript functionality
let userDropdownOpen = false;
let mobileMenuOpen = false;

function toggleUserDropdown() {
    const menu = document.getElementById('userDropdownMenu');
    const chevron = document.getElementById('dropdownChevron');
    
    userDropdownOpen = !userDropdownOpen;
    
    if (userDropdownOpen) {
        menu.classList.remove('hidden');
        chevron.style.transform = 'rotate(180deg)';
    } else {
        menu.classList.add('hidden');
        chevron.style.transform = 'rotate(0deg)';
    }
}

function toggleMobileMenu() {
    const menu = document.getElementById('mobileMenu');
    const icon = document.getElementById('mobileMenuIcon');
    
    mobileMenuOpen = !mobileMenuOpen;
    
    if (mobileMenuOpen) {
        menu.classList.remove('hidden');
        icon.className = 'fas fa-times';
    } else {
        menu.classList.add('hidden');
        icon.className = 'fas fa-bars';
    }
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(event) {
    const userDropdown = document.getElementById('userDropdown');
    
    if (userDropdown && !userDropdown.contains(event.target) && userDropdownOpen) {
        toggleUserDropdown();
    }
});

// Apply dynamic gradient to profile photos
function applyDynamicGradient(img) {
    try {
        if (img.dataset.gradientApplied) return;
        
        const wrapper = img.closest('.profile-photo-wrapper');
        if (!wrapper) return;
        
        const isGooglePhoto = img.src.includes('googleusercontent.com') || img.src.includes('profile-photo/google_');
        
        if (isGooglePhoto) {
            const googleGradients = [
                'linear-gradient(45deg, #667eea, #764ba2)',
                'linear-gradient(45deg, #f093fb, #f5576c)', 
                'linear-gradient(45deg, #4facfe, #00f2fe)',
                'linear-gradient(45deg, #43e97b, #38f9d7)',
                'linear-gradient(45deg, #fa709a, #fee140)'
            ];
            
            const email = '<?= session()->get('student_email') ?? '' ?>';
            if (email) {
                const hash = email.split('').reduce((a, b) => {
                    a = ((a << 5) - a) + b.charCodeAt(0);
                    return a & a;
                }, 0);
                const gradientIndex = Math.abs(hash) % googleGradients.length;
                
                wrapper.style.background = googleGradients[gradientIndex];
                wrapper.style.backgroundSize = '400% 400%';
                wrapper.style.animation = 'gradient 3s ease infinite';
            }
        }
        
        img.dataset.gradientApplied = 'true';
    } catch (error) {
        console.log('Error applying gradient:', error);
    }
}

// Initialize navigation when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    // Apply gradients to profile photos
    document.querySelectorAll('.profile-photo').forEach(photo => {
        if (photo.complete) {
            applyDynamicGradient(photo);
        } else {
            photo.onload = () => applyDynamicGradient(photo);
        }
    });
    
    console.log('Navigation initialized successfully');
});
</script>