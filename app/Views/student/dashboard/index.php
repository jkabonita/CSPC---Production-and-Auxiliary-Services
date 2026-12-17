<?= $this->extend('layouts/student/main_layout') ?>
<?php
helper('dynamic_url');
helper('ProductImage');
$isSignedIn = (bool) session()->get('student_logged_in');
$studentName = trim((string) ($student['name'] ?? session()->get('student_name') ?? 'Student'));
$firstName = explode(' ', $studentName)[0] ?: 'Student';
$featuredActive = is_array($featuredActive ?? null) ? $featuredActive : [];
$featuredInactive = is_array($featuredInactive ?? null) ? $featuredInactive : [];
$featuredExamples = is_array($featuredExamples ?? null) ? $featuredExamples : [];
$arrow = '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M5 12h14m-6-6 6 6-6 6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
$icons = [
    'shop' => '<path d="M5 8h14l1 12H4L5 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
    'orders' => '<rect x="5" y="5" width="14" height="16" rx="2"/><path d="M9 5V3h6v2M9 11h6m-6 4h4"/>',
    'vehicle' => '<path d="m5 10 2-6h10l2 6M3 10h18v8H3zM6 18v3m12-3v3M6 14h2m8 0h2"/>',
];
?>
<?= $this->section('title') ?>Student Dashboard | PAXS<?= $this->endSection() ?>
<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/student-dashboard.css') ?>">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="student-home">
    <header class="home-heading">
        <div>
            <p class="home-eyebrow">YOUR CAMPUS COMPANION</p>
            <h1><?= $isSignedIn ? 'Welcome back, ' . esc($firstName) . '.' : 'Welcome to PAXS.' ?></h1>
            <p>Everything you need for campus life, in one place.</p>
        </div>
        <span class="home-campus">CSPC <span aria-hidden="true">/</span> Production &amp; Auxiliary Services</span>
    </header>

    <div class="home-intro">
        <section class="home-hero" aria-labelledby="home-hero-title">
            <div class="home-hero-copy">
                <span class="home-hero-label"><span aria-hidden="true"></span> THE OFFICIAL CAMPUS STORE</span>
                <h2 id="home-hero-title">Campus essentials.<br><em>A little easier.</em></h2>
                <p>Shop your essentials, keep up with orders, and access student services without the extra steps.</p>
                <a class="home-button home-button-gold" href="<?= base_url('/student/products') ?>">Explore the store <?= $arrow ?></a>
            </div>
            <div class="home-brand-art" aria-hidden="true">
                <div class="home-brand-orbit"></div>
                <img src="<?= base_url('images/branding/paxs-logo.png') ?>" alt="" width="160" height="160">
                <span>MADE FOR CAMPUS LIFE</span>
            </div>
        </section>

        <section class="home-account" aria-labelledby="home-account-title">
            <?php if ($isSignedIn): ?>
                <div class="home-panel-heading"><h2 id="home-account-title">Your activity</h2><span class="home-small-label">AT A GLANCE</span></div>
                <div class="home-metrics">
                    <a href="<?= base_url('/student/orders') ?>"><strong id="total-orders"><?= (int) ($totalOrders ?? 0) ?></strong><span>Total orders</span></a>
                    <a href="<?= base_url('/student/orders') ?>"><strong id="pending-orders"><?= (int) ($pendingOrders ?? 0) ?></strong><span><i class="home-dot home-dot-amber"></i>Pending</span></a>
                    <a href="<?= base_url('/student/orders') ?>"><strong id="ready-orders"><?= (int) ($readyOrders ?? 0) ?></strong><span><i class="home-dot home-dot-green"></i>Ready for pickup</span></a>
                    <button type="button" onclick="toggleCartModal()"><strong id="cart-items"><?= (int) ($cartCount ?? 0) ?></strong><span>Items in cart <?= $arrow ?></span></button>
                </div>
                <a class="home-account-link" href="<?= base_url('/student/orders') ?>">Keep track of your purchases <?= $arrow ?></a>
            <?php else: ?>
                <span class="home-guest-icon"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><?= $icons['orders'] ?></svg></span>
                <h2 id="home-account-title">A space of your own.</h2>
                <p>Sign in to track your orders, save items to your cart, and manage your vehicle pass.</p>
                <a class="home-button home-button-navy" href="<?= base_url('/login') ?>">Sign in to your account <?= $arrow ?></a>
                <span class="home-guest-note">Just browsing? The store is open to explore.</span>
            <?php endif; ?>
        </section>
    </div>

    <nav class="home-shortcuts" aria-label="Student services">
        <?php foreach ([
            ['shop', 'Shop products', 'Find your campus essentials', '/student/products'],
            ['orders', 'My orders', 'Follow every order, from here', '/student/orders'],
            ['vehicle', 'Vehicle pass', 'Apply or manage your application', '/student/vehicle-pass'],
        ] as [$icon, $label, $description, $url]): ?>
            <a href="<?= base_url($url) ?>" class="home-shortcut">
                <span class="home-shortcut-icon"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><?= $icons[$icon] ?></svg></span>
                <span><strong><?= esc($label) ?></strong><small><?= esc($description) ?></small></span>
                <?= $arrow ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="home-store-layout<?= $isSignedIn ? ' home-store-with-orders' : '' ?>">
        <section class="home-products" aria-labelledby="home-products-title">
            <div class="home-section-heading">
                <div><p class="home-eyebrow">THE CAMPUS COLLECTION</p><h2 id="home-products-title">Featured products</h2></div>
                <a class="home-text-link" href="<?= base_url('/student/products') ?>">View all <?= $arrow ?></a>
            </div>
            <div id="featured-products">
                <?php if ($featuredActive || $featuredInactive): ?>
                    <?php foreach ([['products' => $featuredActive, 'inStock' => true], ['products' => $featuredInactive, 'inStock' => false]] as $group): ?>
                        <?php if ($group['products']): ?>
                            <?php if (!$group['inStock']): ?><h3 class="home-product-group">Currently out of stock <span>Save an item to your pre-orders</span></h3><?php endif; ?>
                            <div class="home-product-grid">
                                <?php foreach ($group['products'] as $product): ?>
                                    <?= view('student/dashboard/product_card', ['product' => $product, 'inStock' => $group['inStock']]) ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php elseif ($featuredExamples): ?>
                    <p class="home-reference-note">ORSEM 2025 reference examples · confirm current prices and availability with the PAXS office.</p>
                    <div class="home-product-grid">
                        <?php foreach ($featuredExamples as $product): ?>
                            <?= view('student/dashboard/reference_product_card', ['product' => $product]) ?>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="home-empty home-empty-products">
                        <span class="home-empty-icon"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><?= $icons['shop'] ?></svg></span>
                        <h3>The shelves are getting ready.</h3>
                        <p>No featured products are available right now. Visit the store to check the full collection.</p>
                        <a class="home-text-link" href="<?= base_url('/student/products') ?>">Browse the store <?= $arrow ?></a>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($isSignedIn): ?>
            <aside class="home-orders" aria-labelledby="home-orders-title">
                <div class="home-section-heading"><div><p class="home-eyebrow">STAY IN THE LOOP</p><h2 id="home-orders-title">Recent orders</h2></div></div>
                <div class="home-orders-panel">
                    <?php if (!empty($recentOrders)): ?>
                        <?php foreach (array_slice($recentOrders, 0, 3) as $order): ?>
                            <?php
                            $status = (string) ($order['status'] ?? 'pending');
                            $statusClass = match ($status) {
                                'completed', 'ready' => 'home-status-green',
                                'pending' => 'home-status-amber',
                                'cancelled' => 'home-status-red',
                                default => 'home-status-neutral',
                            };
                            $createdAt = strtotime($order['created_at'] ?? '');
                            ?>
                            <a class="home-order" href="<?= base_url('/student/orders') ?>">
                                <div class="home-order-top"><strong>#<?= esc($order['order_number']) ?></strong><span class="home-status <?= $statusClass ?>"><?= esc(ucfirst($status)) ?></span></div>
                                <span class="home-order-date"><?= $createdAt ? date('M j, Y', $createdAt) : 'Order placed' ?> &middot; <?= (int) ($order['item_count'] ?? 0) ?> item<?= (int) ($order['item_count'] ?? 0) === 1 ? '' : 's' ?></span>
                                <div class="home-order-bottom"><strong>₱<?= number_format((float) $order['total_amount'], 2) ?></strong><span>View orders <?= $arrow ?></span></div>
                            </a>
                        <?php endforeach; ?>
                        <a class="home-all-orders" href="<?= base_url('/student/orders') ?>">All orders <?= $arrow ?></a>
                    <?php else: ?>
                        <div class="home-empty home-empty-orders">
                            <span class="home-empty-icon"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><?= $icons['orders'] ?></svg></span>
                            <h3>Your first order starts here.</h3><p>Once you place an order, you can follow its progress in this space.</p>
                            <a class="home-text-link" href="<?= base_url('/student/products') ?>">Find something you need <?= $arrow ?></a>
                        </div>
                    <?php endif; ?>
                    <div class="home-spending"><span>Completed purchases</span><strong id="total-spent">₱<?= number_format((float) ($totalSpent ?? 0), 2) ?></strong></div>
                </div>
            </aside>
        <?php endif; ?>
    </div>
    <footer class="home-footer"><span>PAXS <span aria-hidden="true">/</span> Production &amp; Auxiliary Services</span><span>Built around your campus day.</span></footer>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
console.log('🏠 [DASHBOARD] Custom Tailwind dashboard loaded');

// Dashboard-specific addToCart - uses SAME modal as products page
async function addToCart(productId) {
    console.log('🛒 [DASHBOARD] Adding product to cart:', productId);
    
    // Check authentication
    if (!window.APP_CONFIG?.isStudent) {
        console.log('⚠️ [DASHBOARD] User not authenticated');
        if (window.Utils?.showToast) {
            window.Utils.showToast('Please log in to add items to cart', 'warning');
        }
        setTimeout(() => {
            window.location.href = (window.APP_CONFIG?.baseUrl || '') + '/login';
        }, 1500);
        return;
    }
    
    // Use SAME variation modal as products page (screenshot 2 style)
    // This handles both products with and without variations
    if (window.openVariationModal) {
        console.log('✅ [DASHBOARD] Opening variation modal (cart action)');
        window.openVariationModal(productId, 'cart');
    } else {
        console.error('❌ [DASHBOARD] Variation modal not available');
        if (window.Utils?.showToast) {
            window.Utils.showToast('Failed to open product selection', 'error');
        }
    }
}

// Add to Pre-Order Function (for out-of-stock items)
async function addToPreOrder(productId) {
    console.log('📦 [DASHBOARD-PREORDER] Product:', productId);
    
    if (!window.APP_CONFIG?.isStudent) {
        if (window.Utils?.showToast) {
            window.Utils.showToast('Please log in to pre-order items', 'warning');
        }
        setTimeout(() => window.location.href = (window.APP_CONFIG?.baseUrl || '') + '/login', 1500);
        return;
    }
    
    try {
        // First, check if already in pre-orders
        const checkResponse = await fetch(`${window.APP_CONFIG.baseUrl}/student/pre-orders/check`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                product_ids: [productId]
            })
        });
        
        const checkData = await checkResponse.json();
        
        if (checkData.success && checkData.results && checkData.results[productId]) {
            // Already in pre-orders
            if (window.Utils?.showToast) {
                window.Utils.showToast('This item is already in your pre-orders!', 'info');
            }
            return;
        }
        
        // Not in pre-orders, add it directly (no quantity needed for pre-orders)
        const addResponse = await fetch(`${window.APP_CONFIG.baseUrl}/student/pre-orders/add`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                product_id: productId,
                quantity: 1  // Default quantity for pre-orders
            })
        });
        
        const addData = await addResponse.json();
        
        if (addData.success) {
            if (window.Utils?.showToast) {
                window.Utils.showToast(addData.message || 'Added to pre-orders!', 'success');
            }
            
            // Update pre-order badge count if available
            if (addData.pre_orders_count !== undefined) {
                const badge = document.querySelector('[data-preorder-count]');
                if (badge) {
                    badge.textContent = addData.pre_orders_count;
                    badge.classList.toggle('hidden', addData.pre_orders_count === 0);
                }
            }
        } else {
            console.error('❌ [DASHBOARD-PREORDER] Failed:', addData.message);
            if (window.Utils?.showToast) {
                window.Utils.showToast(addData.message || 'Failed to add to pre-orders', 'error');
            }
        }
    } catch (error) {
        console.error('🚨 [DASHBOARD-PREORDER] Error:', error);
        if (window.Utils?.showToast) {
            window.Utils.showToast('An error occurred. Please try again.', 'error');
        }
    }
};

function quickView(productId) {
    console.log('👁️ [DASHBOARD] Quick view for product:', productId);
    
    // For now, redirect to product page
    // TODO: Implement actual quick view modal
    window.location.href = `${window.APP_CONFIG.baseUrl}/student/products/${productId}`;
}

// Product Image Error Handling
function handleImageError(img) {
    console.log('🖼️ [DASHBOARD] Image error:', img.src);
    img.src = '<?= base_url("images/branding/paxs-logo.png") ?>';
    img.onerror = null;
}

// Global Product Image URL function
function getProductImageUrl(imageName) {
    if (!imageName) {
        return '<?= base_url("images/branding/paxs-logo.png") ?>';
    }
    return `${window.APP_CONFIG.baseUrl}/assets/images/products/${imageName}`;
}

// Dashboard stats refresh function
async function refreshDashboardStats() {
    if (!window.APP_CONFIG?.isStudent) return;
    
    try {
        const response = await fetch(window.APP_CONFIG.baseUrl + '/api/student/stats', {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': window.APP_CONFIG.csrfToken
            }
        });
        
        if (response.ok) {
            const data = await response.json();
            
            if (data.success && data.data) {
                const stats = data.data;
                
                // Update stats elements
                const totalOrdersElement = document.getElementById('total-orders');
                const cartItemsElement = document.getElementById('cart-items');
                const totalSpentElement = document.getElementById('total-spent');
                
                if (totalOrdersElement) {
                    totalOrdersElement.textContent = stats.totalOrders ?? 0;
                }
                if (cartItemsElement) {
                    cartItemsElement.textContent = stats.cartCount ?? 0;
                }
                const pendingOrdersElement = document.getElementById('pending-orders');
                const readyOrdersElement = document.getElementById('ready-orders');
                if (pendingOrdersElement) pendingOrdersElement.textContent = stats.pendingOrders ?? 0;
                if (readyOrdersElement) readyOrdersElement.textContent = stats.readyOrders ?? 0;
                if (totalSpentElement) {
                    totalSpentElement.textContent = '₱' + Number(stats.totalSpent ?? 0).toLocaleString('en-PH', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                }
            }
        }
        
    } catch (error) {
        console.error('Error refreshing dashboard stats:', error);
    }
}

// Buy Now function - Direct checkout
async function buyNow(productId, quantity = 1, button = null) {
    console.log('🔥 [DASHBOARD] Buy now for product:', productId);
    
    // Check authentication
    if (!window.APP_CONFIG?.isStudent) {
        console.log('⚠️ [DASHBOARD] User not authenticated');
        if (window.Utils?.showToast) {
            window.Utils.showToast('Please log in to purchase items', 'warning');
        }
        setTimeout(() => {
            window.location.href = (window.APP_CONFIG?.baseUrl || '') + '/login';
        }, 1500);
        return;
    }
    
    // Check if product has variations first
    try {
        const hasVariationsResponse = await fetch(`${window.APP_CONFIG.baseUrl}/api/products/${productId}/has-variations`, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        
        if (hasVariationsResponse.ok) {
            const variationData = await hasVariationsResponse.json();
            
            if (variationData.success && variationData.data.has_variations) {
                console.log('🎛️ [DASHBOARD] Product has variations, opening selection modal');
                // Open variation selection modal
                if (window.openVariationModal) {
                    window.openVariationModal(productId, 'buy_now');
                    return;
                } else {
                    console.warn('⚠️ [DASHBOARD] Variation modal not available, proceeding without variations');
                }
            }
        }
    } catch (error) {
        console.warn('⚠️ [DASHBOARD] Error checking variations, proceeding without:', error);
    }
    
    // Continue with normal buy now if no variations
    let originalContent = '';
    
    try {
        // Update button state with loading
        if (button) {
            originalContent = button.innerHTML;
            button.disabled = true;
            button.innerHTML = `
                <svg class="animate-spin w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                Processing...
            `;
        }
        
        const response = await fetch(window.APP_CONFIG.baseUrl + '/student/checkout/buy-now', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': window.APP_CONFIG.csrfToken
            },
            body: JSON.stringify({
                product_id: productId,
                quantity: quantity
            })
        });
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const data = await response.json();
        
        if (data.success) {
            console.log('✅ [DASHBOARD] Success, redirecting to checkout');
            
            // Show success toast
            if (window.Utils?.showToast) {
                window.Utils.showToast(data.message || 'Redirecting to checkout...', 'success');
            }
            
            // Use the redirect URL from the server response
            const redirectUrl = data.redirect_url || (window.APP_CONFIG.baseUrl + '/student/checkout?buy_now=1');
            console.log('🚀 [DASHBOARD] Redirecting to:', redirectUrl);
            
            // Small delay for better UX, then redirect
            setTimeout(() => {
                window.location.href = redirectUrl;
            }, 800);
            
        } else {
            throw new Error(data.message || 'Failed to process buy now request');
        }
        
    } catch (error) {
        console.error('🚨 [DASHBOARD] Error:', error);
        
        if (window.Utils?.showToast) {
            window.Utils.showToast(error.message || 'Something went wrong. Please try again.', 'error');
        }
        
        // Reset button on error
        if (button) {
            button.disabled = false;
            button.innerHTML = originalContent;
        }
    }
}

// Initialize dashboard
document.addEventListener('DOMContentLoaded', function() {
    console.log('📄 [DASHBOARD] Custom Tailwind dashboard initialized');
    
    // Refresh stats periodically if logged in
    if (window.APP_CONFIG?.isStudent) {
        // Refresh every 5 minutes
        setInterval(refreshDashboardStats, 5 * 60 * 1000);
    }
});

// Expose functions globally
// NOTE: Dashboard uses UNIVERSAL modals from main_layout.php:
// - window.openVariationModal (product_variation_modal.php)
// - window.addToPreOrder (products page pattern)
window.addToCart = addToCart; // Dashboard-specific wrapper
window.buyNow = buyNow;
window.addToPreOrder = addToPreOrder; // Pre-order function
window.handleImageError = handleImageError;
window.getProductImageUrl = getProductImageUrl;
window.refreshDashboardStats = refreshDashboardStats;

console.log('✅ [DASHBOARD] Custom Tailwind dashboard ready');
</script>
<?= $this->endSection() ?>
