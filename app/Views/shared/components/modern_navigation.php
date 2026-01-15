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

<!-- Modern Navigation Bar -->
<nav class="modern-nav" id="modernNav">
    <div class="nav-container">
        <!-- Brand/Logo (Left) -->
        <div class="nav-brand">
            <a href="/" class="brand-link">
                <div class="brand-icon">
                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M3 4a1 1 0 011-1h12a1 1 0 011 1v2a1 1 0 01-1 1H4a1 1 0 01-1-1V4zM3 10a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H4a1 1 0 01-1-1v-6zM14 9a1 1 0 00-1 1v6a1 1 0 001 1h2a1 1 0 001-1v-6a1 1 0 00-1-1h-2z"/>
                    </svg>
                </div>
                <div class="brand-text">
                    <span class="brand-name">PRODAXSYS</span>
                    <span class="brand-subtitle">Campus Store</span>
                </div>
            </a>
        </div>

        <!-- Menu Button (Center) -->
        <div class="nav-menu-center">
            <button class="menu-button" onclick="toggleMenuDropdown()">
                <svg class="menu-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
                <span class="menu-text">Menu</span>
                <svg class="chevron-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            <!-- Menu Dropdown -->
            <div class="menu-dropdown" id="menuDropdown">
                <a href="<?= base_url('/student/shopping') ?>" class="menu-item">
                    <svg class="menu-item-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                    </svg>
                    <span>Shop</span>
                </a>
                
                <?php if ($isStudent): ?>
                    <a href="<?= base_url('/student/dashboard') ?>" class="menu-item">
                        <svg class="menu-item-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2H5a2 2 0 00-2-2z"/>
                        </svg>
                        <span>Student Dashboard</span>
                    </a>
                    
                    <a href="<?= base_url('/student/orders') ?>" class="menu-item">
                        <svg class="menu-item-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <span>Orders</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right Side Actions -->
        <div class="nav-actions">
            <?php if ($isStudent): ?>
                <!-- Cart Button -->
                <button class="cart-button" onclick="openCartModal()" id="cartNavBtn">
                    <svg class="cart-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m0 0L7 13m0 0l-2.5 5M7 13l2.5 5m6-5v6a2 2 0 01-2 2H9a2 2 0 01-2-2v-6m8 0V9a2 2 0 00-2-2H9a2 2 0 00-2 2v4.01"/>
                    </svg>
                    <?php if ($cartCount > 0): ?>
                        <span class="cart-badge"><?= $cartCount ?></span>
                    <?php endif; ?>
                </button>

                <!-- User Profile -->
                <div class="user-profile" id="navUser">
                    <button class="user-button" onclick="toggleUserDropdown()">
                        <img src="<?= $studentGooglePhoto ?: $studentPhoto ?: base_url('assets/images/placeholders/profile-avatar.svg') ?>" 
                             alt="Profile" class="user-avatar">
                        <span class="user-name"><?= esc($studentName) ?></span>
                        <svg class="user-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <!-- User Dropdown -->
                    <div class="user-dropdown" id="userDropdown">
                        <div class="dropdown-header">
                            <img src="<?= $studentGooglePhoto ?: $studentPhoto ?: base_url('assets/images/placeholders/profile-avatar.svg') ?>" 
                                 alt="Profile" class="dropdown-avatar">
                            <div class="dropdown-user-info">
                                <h4 class="dropdown-name"><?= esc($studentName) ?></h4>
                                <p class="dropdown-email"><?= esc($studentEmail) ?></p>
                            </div>
                        </div>
                        
                        <div class="dropdown-divider"></div>
                        
                        <a href="<?= base_url('/student/profile') ?>" class="dropdown-item">
                            <svg class="dropdown-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                            <span>My Profile</span>
                        </a>
                        
                        <a href="<?= base_url('/logout') ?>" class="dropdown-item logout">
                            <svg class="dropdown-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                            <span>Sign out</span>
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <!-- Login Button for Guests -->
                <a href="/login" class="login-button">
                    <svg class="login-icon" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 0C4.477 0 0 4.477 0 10c0 4.42 2.865 8.166 6.839 9.489.5.092.682-.217.682-.482 0-.237-.008-.866-.013-1.7-2.782.604-3.369-1.34-3.369-1.34-.454-1.156-1.11-1.464-1.11-1.464-.908-.62.069-.608.069-.608 1.003.07 1.531 1.03 1.531 1.03.892 1.529 2.341 1.087 2.91.831.092-.646.35-1.086.636-1.336-2.22-.253-4.555-1.11-4.555-4.943 0-1.091.39-1.984 1.029-2.683-.103-.253-.446-1.27.098-2.647 0 0 .84-.269 2.75 1.025A9.578 9.578 0 0110 4.836c.85.004 1.705.115 2.504.337 1.909-1.294 2.747-1.025 2.747-1.025.546 1.377.203 2.394.1 2.647.64.699 1.028 1.592 1.028 2.683 0 3.842-2.339 4.687-4.566 4.935.359.309.678.919.678 1.852 0 1.336-.012 2.415-.012 2.743 0 .267.18.579.688.481C17.137 18.163 20 14.418 20 10c0-5.523-4.477-10-10-10z" clip-rule="evenodd"/>
                    </svg>
                    <span>Sign in with Google</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<!-- Cart Modal -->
<div class="cart-modal" id="cartModal">
    <div class="cart-overlay" onclick="closeCartModal()"></div>
    <div class="cart-container">
        <div class="cart-header">
            <h2 class="cart-title">Shopping Cart</h2>
            <button class="cart-close" onclick="closeCartModal()">
                <svg class="close-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="cart-content">
            <!-- Cart Loading State -->
            <div class="cart-loading" id="cartLoading">
                <div class="loading-spinner"></div>
                <p>Loading your cart...</p>
            </div>

            <!-- Cart Items -->
            <div class="cart-items" id="cartContent" style="display: none;">
                <div class="cart-items-list" id="cartItems">
                    <!-- Cart items will be loaded here -->
                </div>
                <div class="cart-summary">
                    <div class="cart-total">
                        <span>Total:</span>
                        <span id="cartTotal">₱0.00</span>
                    </div>
                </div>
            </div>

            <!-- Empty Cart State -->
            <div class="cart-empty" id="cartEmpty" style="display: none;">
                <div class="empty-icon">
                    <svg class="empty-svg" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m0 0L7 13m0 0l-2.5 5M7 13l2.5 5m6-5v6a2 2 0 01-2 2H9a2 2 0 01-2-2v-6m8 0V9a2 2 0 00-2-2H9a2 2 0 00-2 2v4.01"/>
                    </svg>
                </div>
                <h3>Your cart is empty</h3>
                <p>Add some items to get started</p>
                <button class="btn-primary" onclick="closeCartModal(); window.location.href='<?= base_url('/student/shopping') ?>'">
                    Start Shopping
                </button>
            </div>
        </div>

        <div class="cart-footer">
            <button class="btn-secondary" onclick="closeCartModal()">Continue Shopping</button>
            <button class="btn-primary" id="checkoutBtn" onclick="proceedToCheckout()">Proceed to Checkout</button>
        </div>
    </div>
</div>

<style>
/* Modern Navigation Styles - Clean White Design */
.modern-nav {
    background: white;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    border-bottom: 1px solid #e5e7eb;
    position: sticky;
    top: 0;
    z-index: 1000;
}

.nav-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 1rem;
    height: 70px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

/* Brand/Logo (Left) */
.nav-brand .brand-link {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    text-decoration: none;
    color: #374151;
    transition: transform 0.2s ease;
}

.nav-brand .brand-link:hover {
    transform: translateY(-1px);
}

.brand-icon {
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, #3b82f6 0%, #8b5cf6 100%);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
}

.brand-text {
    display: flex;
    flex-direction: column;
}

.brand-name {
    font-size: 1.5rem;
    font-weight: 700;
    line-height: 1;
    color: #111827;
}

.brand-subtitle {
    font-size: 0.75rem;
    color: #6b7280;
    line-height: 1;
}

/* Menu Button (Center) */
.nav-menu-center {
    position: relative;
}

.menu-button {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1.25rem;
    background: #f9fafb;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    color: #374151;
    font-size: 0.95rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s ease;
}

.menu-button:hover {
    background: #f3f4f6;
    border-color: #d1d5db;
}

.menu-icon {
    width: 20px;
    height: 20px;
}

.menu-text {
    font-weight: 500;
}

.chevron-icon {
    width: 16px;
    height: 16px;
    transition: transform 0.2s ease;
}

.menu-button.active .chevron-icon {
    transform: rotate(180deg);
}

/* Menu Dropdown */
.menu-dropdown {
    position: absolute;
    top: 100%;
    left: 50%;
    transform: translateX(-50%);
    margin-top: 0.5rem;
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    min-width: 200px;
    opacity: 0;
    visibility: hidden;
    transform: translateX(-50%) translateY(-10px);
    transition: all 0.2s ease;
    z-index: 1000;
}

.menu-dropdown.active {
    opacity: 1;
    visibility: visible;
    transform: translateX(-50%) translateY(0);
}

.menu-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.875rem 1rem;
    color: #374151;
    text-decoration: none;
    transition: background-color 0.2s ease;
    border-bottom: 1px solid #f3f4f6;
}

.menu-item:last-child {
    border-bottom: none;
}

.menu-item:hover {
    background: #f9fafb;
}

.menu-item-icon {
    width: 18px;
    height: 18px;
    color: #6b7280;
}

/* Right Side Actions */
.nav-actions {
    display: flex;
    align-items: center;
    gap: 1rem;
}

/* Cart Button */
.cart-button {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 44px;
    height: 44px;
    background: #f9fafb;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    color: #374151;
    cursor: pointer;
    transition: all 0.2s ease;
}

.cart-button:hover {
    background: #f3f4f6;
    border-color: #d1d5db;
}

.cart-icon {
    width: 20px;
    height: 20px;
}

.cart-badge {
    position: absolute;
    top: -6px;
    right: -6px;
    background: #ef4444;
    color: white;
    border-radius: 50%;
    min-width: 20px;
    height: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.75rem;
    font-weight: 600;
    border: 2px solid white;
}

/* User Profile */
.user-profile {
    position: relative;
}

.user-button {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.5rem;
    background: #f9fafb;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    color: #374151;
    cursor: pointer;
    transition: all 0.2s ease;
}

.user-button:hover {
    background: #f3f4f6;
    border-color: #d1d5db;
}

.user-avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    object-fit: cover;
}

.user-name {
    font-weight: 500;
    font-size: 0.9rem;
    color: #374151;
}

.user-chevron {
    width: 16px;
    height: 16px;
    transition: transform 0.2s ease;
}

.user-button.active .user-chevron {
    transform: rotate(180deg);
}

/* User Dropdown */
.user-dropdown {
    position: absolute;
    top: 100%;
    right: 0;
    margin-top: 0.5rem;
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    min-width: 280px;
    opacity: 0;
    visibility: hidden;
    transform: translateY(-10px);
    transition: all 0.2s ease;
    z-index: 1000;
}

.user-dropdown.active {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}

.dropdown-header {
    padding: 1rem;
    background: #f9fafb;
    border-radius: 12px 12px 0 0;
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.dropdown-avatar {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    object-fit: cover;
}

.dropdown-user-info {
    flex: 1;
    min-width: 0;
}

.dropdown-name {
    font-size: 1rem;
    font-weight: 600;
    color: #111827;
    margin: 0 0 0.25rem 0;
}

.dropdown-email {
    font-size: 0.875rem;
    color: #6b7280;
    margin: 0;
    word-break: break-all;
}

.dropdown-divider {
    height: 1px;
    background: #e5e7eb;
    margin: 0;
}

.dropdown-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.875rem 1rem;
    color: #374151;
    text-decoration: none;
    transition: background-color 0.2s ease;
}

.dropdown-item:hover {
    background: #f9fafb;
}

.dropdown-item.logout {
    color: #dc2626;
}

.dropdown-icon {
    width: 18px;
    height: 18px;
}

/* Login Button */
.login-button {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1.25rem;
    background: #3b82f6;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 0.95rem;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.2s ease;
}

.login-button:hover {
    background: #2563eb;
    transform: translateY(-1px);
}

.login-icon {
    width: 18px;
    height: 18px;
}

/* Cart Modal */
.cart-modal {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    z-index: 2000;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
}

.cart-modal.active {
    opacity: 1;
    visibility: visible;
}

.cart-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
    backdrop-filter: blur(4px);
}

.cart-container {
    position: absolute;
    top: 0;
    right: 0;
    bottom: 0;
    width: 100%;
    max-width: 420px;
    background: white;
    box-shadow: -5px 0 25px rgba(0, 0, 0, 0.1);
    display: flex;
    flex-direction: column;
    transform: translateX(100%);
    transition: transform 0.3s ease;
}

.cart-modal.active .cart-container {
    transform: translateX(0);
}

.cart-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 1.25rem 1.5rem;
    border-bottom: 1px solid #e5e7eb;
    background: #f9fafb;
}

.cart-title {
    font-size: 1.25rem;
    font-weight: 600;
    color: #111827;
    margin: 0;
}

.cart-close {
    background: none;
    border: none;
    color: #6b7280;
    cursor: pointer;
    padding: 0.5rem;
    border-radius: 6px;
    transition: all 0.2s ease;
}

.cart-close:hover {
    background: #e5e7eb;
    color: #374151;
}

.close-icon {
    width: 20px;
    height: 20px;
}

.cart-content {
    flex: 1;
    overflow-y: auto;
    padding: 1rem;
}

/* Cart Loading */
.cart-loading {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 3rem 2rem;
    text-align: center;
}

.loading-spinner {
    width: 40px;
    height: 40px;
    border: 3px solid #e5e7eb;
    border-top: 3px solid #3b82f6;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    margin-bottom: 1rem;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Cart Items */
.cart-items-list {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    margin-bottom: 1rem;
}

.cart-item {
    display: flex;
    gap: 0.875rem;
    padding: 0.875rem;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    background: white;
    transition: box-shadow 0.2s ease;
}

.cart-item:hover {
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}

.cart-item-image {
    width: 70px;
    height: 70px;
    border-radius: 6px;
    object-fit: cover;
    background: #f3f4f6;
    border: 1px solid #e5e7eb;
    flex-shrink: 0;
}

.cart-item-content {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    min-width: 0;
}

.cart-item-name {
    font-weight: 600;
    color: #111827;
    font-size: 0.9375rem;
    line-height: 1.3;
    overflow: hidden;
    text-overflow: ellipsis;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
}

.cart-item-price {
    color: #6b7280;
    font-size: 0.875rem;
}

.cart-item-controls {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.qty-btn {
    width: 32px;
    height: 32px;
    border: 1px solid #d1d5db;
    background: white;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s ease;
    font-size: 0.875rem;
}

.qty-btn:hover:not(.disabled) {
    border-color: #3b82f6;
    color: #3b82f6;
}

.qty-btn.disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.qty-display {
    min-width: 40px;
    text-align: center;
    font-weight: 600;
    color: #111827;
}

.remove-btn {
    width: 32px;
    height: 32px;
    border: 1px solid #fecaca;
    background: #fef2f2;
    color: #dc2626;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s ease;
    font-size: 0.875rem;
}

.remove-btn:hover {
    background: #fee2e2;
    border-color: #fca5a5;
}

/* Cart Summary */
.cart-summary {
    border-top: 1px solid #e5e7eb;
    padding-top: 0.875rem;
    margin-top: 0.5rem;
}

.cart-total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 1.125rem;
    font-weight: 600;
    color: #111827;
}

/* Cart Empty */
.cart-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 3rem 2rem;
    text-align: center;
}

.empty-icon {
    width: 80px;
    height: 80px;
    background: #f3f4f6;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 1rem;
}

.empty-svg {
    width: 40px;
    height: 40px;
    color: #9ca3af;
}

.cart-empty h3 {
    font-size: 1.25rem;
    font-weight: 600;
    color: #111827;
    margin-bottom: 0.5rem;
}

.cart-empty p {
    color: #6b7280;
    margin-bottom: 1.5rem;
}

/* Cart Footer */
.cart-footer {
    display: flex;
    gap: 0.75rem;
    padding: 1rem 1.5rem;
    border-top: 1px solid #e5e7eb;
    background: #f9fafb;
}

/* Buttons */
.btn-primary {
    background: #3b82f6;
    color: white;
    border: none;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
    flex: 1;
}

.btn-primary:hover {
    background: #2563eb;
    transform: translateY(-1px);
}

.btn-secondary {
    background: #f3f4f6;
    color: #374151;
    border: 1px solid #d1d5db;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s ease;
    flex: 1;
}

.btn-secondary:hover {
    background: #e5e7eb;
    border-color: #9ca3af;
}

/* Responsive Design */
@media (max-width: 768px) {
    .nav-container {
        padding: 0 0.75rem;
        height: 60px;
    }
    
    .brand-name {
        font-size: 1.25rem;
    }
    
    .brand-subtitle {
        font-size: 0.7rem;
    }
    
    .menu-button {
        padding: 0.625rem 1rem;
        font-size: 0.875rem;
    }
    
    .cart-container {
        max-width: 100%;
    }
    
    .cart-footer {
        flex-direction: column;
    }
    
    .btn-primary,
    .btn-secondary {
        width: 100%;
    }
}
        flex-direction: column;
    }
    
    .btn-primary,
    .btn-secondary {
        width: 100%;
    }
}

@media (max-width: 480px) {
    .nav-actions {
        gap: 0.5rem;
    }
    
    .user-name {
        display: none;
    }
    
    .cart-button,
    .user-button {
        width: 40px;
        height: 40px;
    }
    
    .cart-icon,
    .user-chevron {
        width: 18px;
        height: 18px;
    }
}
</style>

<script>
// Modern Navigation JavaScript
document.addEventListener('DOMContentLoaded', function() {
    console.log('[MODERN-NAV] DOM loaded, initializing navigation...');
    initializeModernNav();
    updateCartBadge();
    console.log('[MODERN-NAV] Navigation initialized successfully');
});

// Global variables
let menuDropdownOpen = false;
let userDropdownOpen = false;

function initializeModernNav() {
    // Close dropdowns when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.nav-menu-center')) {
            closeMenuDropdown();
        }
        if (!e.target.closest('.user-profile')) {
            closeUserDropdown();
        }
    });

    // Handle ESC key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeMenuDropdown();
            closeUserDropdown();
            closeCartModal();
        }
    });
}

// Menu Dropdown Functions
function toggleMenuDropdown() {
    const dropdown = document.getElementById('menuDropdown');
    const button = document.querySelector('.menu-button');
    
    menuDropdownOpen = !menuDropdownOpen;
    
    if (menuDropdownOpen) {
        dropdown.classList.add('active');
        button.classList.add('active');
    } else {
        closeMenuDropdown();
    }
}

function closeMenuDropdown() {
    const dropdown = document.getElementById('menuDropdown');
    const button = document.querySelector('.menu-button');
    
    menuDropdownOpen = false;
    if (dropdown) dropdown.classList.remove('active');
    if (button) button.classList.remove('active');
}

// User Dropdown Functions
function toggleUserDropdown() {
    const dropdown = document.getElementById('userDropdown');
    const button = document.querySelector('.user-button');
    
    userDropdownOpen = !userDropdownOpen;
    
    if (userDropdownOpen) {
        dropdown.classList.add('active');
        button.classList.add('active');
    } else {
        closeUserDropdown();
    }
}

function closeUserDropdown() {
    const dropdown = document.getElementById('userDropdown');
    const button = document.querySelector('.user-button');
    
    userDropdownOpen = false;
    if (dropdown) dropdown.classList.remove('active');
    if (button) button.classList.remove('active');
}

// Cart Modal Functions
function openCartModal() {
    console.log('[CART-MODAL] Opening cart modal...');
    const modal = document.getElementById('cartModal');
    if (!modal) {
        console.error('[CART-MODAL] Cart modal element not found!');
        return;
    }
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
    loadCartItems();
    console.log('[CART-MODAL] Cart modal opened successfully');
}

function closeCartModal() {
    const modal = document.getElementById('cartModal');
    modal.classList.remove('active');
    document.body.style.overflow = '';
}

async function loadCartItems() {
    const loading = document.getElementById('cartLoading');
    const content = document.getElementById('cartContent');
    const empty = document.getElementById('cartEmpty');
    const cartItems = document.getElementById('cartItems');
    
    // Show loading
    loading.style.display = 'flex';
    content.style.display = 'none';
    empty.style.display = 'none';
    
    try {
        const studentId = document.body.getAttribute('data-student-id');
        
        const headers = {
            'X-Requested-With': 'XMLHttpRequest'
        };
        
        if (studentId) {
            headers['X-Student-ID'] = studentId;
        }
        
        const response = await fetch('<?= base_url('/api/cart/items') ?>', {
            method: 'GET',
            headers: headers,
            credentials: 'same-origin'
        });
        
        const data = await response.json();
        
        // Hide loading
        loading.style.display = 'none';
        
        if (data.success && data.data && data.data.cart_items && data.data.cart_items.length > 0) {
            content.style.display = 'block';
            cartItems.innerHTML = '';
            
            data.data.cart_items.forEach(item => {
                const itemElement = createCartItemElement(item);
                cartItems.appendChild(itemElement);
            });
            
            document.getElementById('cartTotal').textContent = '₱' + parseFloat(data.data.total || 0).toFixed(2);
            document.getElementById('checkoutBtn').disabled = false;
            updateCartBadge(data.data.cart_count || 0);
        } else {
            empty.style.display = 'flex';
            document.getElementById('checkoutBtn').disabled = true;
            updateCartBadge(0);
        }
    } catch (error) {
        console.error('Error loading cart:', error);
        loading.style.display = 'none';
        empty.style.display = 'flex';
        document.getElementById('checkoutBtn').disabled = true;
    }
}

function createCartItemElement(item) {
    const div = document.createElement('div');
    div.className = 'cart-item';
    div.setAttribute('data-product-id', item.product_id);
    
    const subtotal = parseFloat(item.price) * parseInt(item.quantity);
    
    div.innerHTML = `
        <img src="${getProductImageUrl(item.image)}" alt="${item.name}" class="cart-item-image" onerror="this.src='<?= base_url('assets/images/productplaceholder.png') ?>'">
        <div class="cart-item-content">
            <div class="cart-item-name">${item.name}</div>
            <div class="cart-item-price">₱${parseFloat(item.price).toLocaleString()} each</div>
            <div class="cart-item-controls">
                <button class="qty-btn qty-decrease ${item.quantity <= 1 ? 'disabled' : ''}" 
                        onclick="updateCartQuantity(${item.product_id}, -1)"
                        ${item.quantity <= 1 ? 'disabled' : ''}>-</button>
                <span class="qty-display" data-old-qty="${item.quantity}">${item.quantity}</span>
                <button class="qty-btn qty-increase" onclick="updateCartQuantity(${item.product_id}, 1)">+</button>
                <button class="remove-btn" onclick="removeFromCart(${item.product_id})" title="Remove item">×</button>
            </div>
        </div>
    `;
    
    return div;
}

function getProductImageUrl(image) {
    if (!image || image === 'placeholder.png' || image === 'productplaceholder.png') {
        return '<?= base_url('assets/images/productplaceholder.png') ?>';
    }
    return `<?= base_url('assets/images/products/') ?>${image}`;
}

async function updateCartQuantity(productId, change) {
    // Get current quantity from the display
    const itemElement = document.querySelector(`.cart-item[data-product-id="${productId}"]`);
    if (!itemElement) return;
    
    const qtyDisplay = itemElement.querySelector('.qty-display');
    const currentQty = parseInt(qtyDisplay.textContent);
    const newQuantity = currentQty + change;
    
    if (newQuantity < 1) return;
    
    // Update UI immediately for instant feedback
    const decreaseBtn = itemElement.querySelector('.qty-decrease');
    const priceElement = itemElement.querySelector('.cart-item-price');
    const price = parseFloat(priceElement.textContent.replace('₱', '').replace(' each', ''));
    
    // Update quantity display immediately
    qtyDisplay.textContent = newQuantity;
    
    // Update decrease button state
    decreaseBtn.disabled = newQuantity <= 1;
    decreaseBtn.classList.toggle('disabled', newQuantity <= 1);
    
    // Update total immediately
    const totalElement = document.getElementById('cartTotal');
    const currentTotal = parseFloat(totalElement.textContent.replace('₱', ''));
    const oldQty = parseInt(qtyDisplay.getAttribute('data-old-qty') || currentQty);
    const newTotal = currentTotal - (price * oldQty) + (price * newQuantity);
    totalElement.textContent = '₱' + newTotal.toFixed(2);
    
    // Store old quantity for next update
    qtyDisplay.setAttribute('data-old-qty', newQuantity);
    
    try {
        const studentId = document.body.getAttribute('data-student-id');
        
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
                quantity: newQuantity
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Update badge with new count
            updateCartBadge(data.cart_count || data.count);
            
            // Update total with server response
            if (data.data && data.data.total) {
                document.getElementById('cartTotal').textContent = '₱' + parseFloat(data.data.total).toFixed(2);
            }
        } else {
            // Revert UI changes if server update failed
            loadCartItems();
        }
    } catch (error) {
        console.error('Error updating cart:', error);
        // Revert UI changes if request failed
        loadCartItems();
    }
}

async function removeFromCart(productId) {
    if (!confirm('Remove this item from your cart?')) {
        return;
    }
    
    // Remove item from UI immediately for instant feedback
    const itemElement = document.querySelector(`.cart-item[data-product-id="${productId}"]`);
    if (itemElement) {
        // Add fade-out animation
        itemElement.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
        itemElement.style.opacity = '0';
        itemElement.style.transform = 'translateX(-100%)';
        
        // Remove element after animation
        setTimeout(() => {
            itemElement.remove();
            
            // Check if cart is now empty
            const remainingItems = document.querySelectorAll('.cart-item');
            if (remainingItems.length === 0) {
                const content = document.getElementById('cartContent');
                const empty = document.getElementById('cartEmpty');
                content.style.display = 'none';
                empty.style.display = 'flex';
                document.getElementById('checkoutBtn').disabled = true;
            }
        }, 300);
        
        // Update total immediately
        const priceElement = itemElement.querySelector('.cart-item-price');
        const qtyElement = itemElement.querySelector('.qty-display');
        if (priceElement && qtyElement) {
            const price = parseFloat(priceElement.textContent.replace('₱', '').replace(' each', ''));
            const quantity = parseInt(qtyElement.textContent);
            const totalElement = document.getElementById('cartTotal');
            const currentTotal = parseFloat(totalElement.textContent.replace('₱', ''));
            const newTotal = currentTotal - (price * quantity);
            totalElement.textContent = '₱' + newTotal.toFixed(2);
        }
    }
    
    try {
        const studentId = document.body.getAttribute('data-student-id');
        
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
        
        const data = await response.json();
        
        if (data.success) {
            // Update badge with new count
            updateCartBadge(data.cart_count || data.count);
            
            // Update total with server response
            if (data.data && data.data.total) {
                document.getElementById('cartTotal').textContent = '₱' + parseFloat(data.data.total).toFixed(2);
            }
        } else {
            // Revert UI changes if server update failed
            loadCartItems();
        }
    } catch (error) {
        console.error('Error removing item:', error);
        // Revert UI changes if request failed
        loadCartItems();
    }
}

function proceedToCheckout() {
    // Check if cart has items
    const cartItems = document.querySelectorAll('.cart-item');
    
    if (cartItems.length === 0) {
        alert('Your cart is empty. Please add items before proceeding to checkout.');
        return;
    }
    
    // Close modal first
    closeCartModal();
    
    // Redirect to checkout - the checkout page will load data from database cart
    setTimeout(() => {
        window.location.href = '<?= base_url('/student/shopping/checkout') ?>';
    }, 100);
}

// Badge Update Functions
function updateCartBadge(count = null) {
    const badge = document.querySelector('.cart-badge');
    const cartCount = count !== null ? count : parseInt(sessionStorage.getItem('cart_count') || '0');
    
    if (badge) {
        badge.textContent = cartCount;
        badge.style.display = cartCount > 0 ? 'flex' : 'none';
    }
}



// Expose functions globally
window.openCartModal = openCartModal;
window.closeCartModal = closeCartModal;
window.toggleMenuDropdown = toggleMenuDropdown;
window.closeMenuDropdown = closeMenuDropdown;
window.toggleUserDropdown = toggleUserDropdown;
window.closeUserDropdown = closeUserDropdown;
window.updateCartBadge = updateCartBadge;
window.updateCartQuantity = updateCartQuantity;
window.removeFromCart = removeFromCart;
window.proceedToCheckout = proceedToCheckout;
</script> 