<?= $this->extend('layouts/student/main_layout') ?>
<?php
// Load required helpers
helper('dynamic_url');
helper('ProductImage');
?>

<?= $this->section('content') ?>

<!-- Hero Section for Public Homepage -->
<div class="relative overflow-hidden bg-white">
    <div class="max-w-280 mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-20">
        <div class="text-center">
            <!-- Main Heading -->
            <h1 class="text-title-xxl sm:text-6xl font-bold text-black mb-6">
                Welcome to
                <span class="bg-gradient-to-r from-primary to-secondary bg-clip-text text-transparent">
                    PRODAXSYS
                </span>
            </h1>
            
            <!-- Subtitle -->
            <p class="mt-3 text-bodydark text-lg max-w-2xl mx-auto">
                Your modern campus store experience. Browse our products and discover amazing deals.
            </p>
            
            <?php if (session()->get('student_logged_in')): ?>
                <!-- Welcome Back Card for Signed-in Users -->
                <div class="mt-10 max-w-md mx-auto">
                    <div class="bg-white border border-stroke shadow-card rounded-xl p-6">
                        <div class="flex items-center space-x-4">
                            <?php 
                            helper('photo'); 
                            $photoUrl = getSessionPhotoSafe();
                            ?>
                            <img class="w-12 h-12 rounded-full ring-2 ring-primary object-cover" 
                                 src="<?= $photoUrl ?>" 
                                 alt="Avatar">
                            <div class="text-left">
                                <h3 class="font-semibold text-black">
                                    Welcome back, <?= esc(session()->get('student_name')) ?>!
                                </h3>
                                <p class="text-sm text-bodydark">Ready to explore what's new?</p>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <!-- Welcome Card for Non-authenticated Users -->
                <div class="mt-10 max-w-lg mx-auto">
                    <div class="bg-gradient-to-r from-primary/5 to-secondary/5 border border-primary/20 rounded-xl p-6">
                        <h3 class="font-semibold text-black mb-2">Explore Our Products</h3>
                        <p class="text-sm text-bodydark mb-4">Browse our amazing collection of products. Sign in to add items to your cart and make purchases.</p>
                        <a href="<?= base_url('/login') ?>" 
                           class="inline-flex items-center text-primary font-medium hover:text-primary/80 transition-colors">
                            Sign in to start shopping
                            <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Action Buttons -->
            <div class="mt-10 flex flex-col sm:flex-row gap-4 justify-center">
                <a href="#featured-products" 
                   class="inline-flex items-center justify-center px-8 py-4 bg-primary text-white font-semibold rounded-xl hover:bg-primary/90 transition-colors duration-200 shadow-4">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m-.4-1H2m5.4 13a2 2 0 11-4 0 2 2 0 014 0zm10 0a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                    Browse Products
                </a>
                
                <?php if (session()->get('student_logged_in')): ?>
                    <a href="<?= base_url('/student/orders') ?>" 
                       class="inline-flex items-center justify-center px-8 py-4 bg-white text-black font-semibold rounded-xl border border-stroke hover:bg-gray-2 transition-colors duration-200 shadow-card">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                        View Orders
                    </a>
                <?php else: ?>
                    <a href="<?= base_url('/login') ?>" 
                       class="inline-flex items-center justify-center px-8 py-4 bg-white text-black font-semibold rounded-xl border border-stroke hover:bg-gray-2 transition-colors duration-200 shadow-card">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                        </svg>
                        Sign In
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Featured Products Section - Visible to Everyone -->
<div id="featured-products" class="bg-gray py-16">
    <div class="max-w-280 mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Section Header -->
        <div class="text-center mb-12">
            <h2 class="text-title-xl font-bold text-black">Featured Products</h2>
            <p class="mt-4 text-bodydark">Discover our most popular and newest items</p>
        </div>
        
        <?php if ((!empty($featuredActive) && is_array($featuredActive)) || (!empty($featuredInactive) && is_array($featuredInactive))): ?>
            <!-- Active (In Stock) Products Grid -->
            <?php if (!empty($featuredActive)): ?>
                <div class="mb-8">
                    <h3 class="text-lg font-semibold mb-4">In Stock</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                        <?php foreach ($featuredActive as $product): ?>
                            <div class="bg-white border border-stroke shadow-card rounded-xl overflow-hidden hover:shadow-6 transition-shadow duration-200">
                                <div class="aspect-square overflow-hidden bg-gray-50">
                                    <img src="<?= getProductImageUrl($product['image'] ?? null) ?>" 
                                         alt="<?= esc($product['name']) ?>"
                                         class="w-full h-full object-cover hover:scale-105 transition-transform duration-300">
                                </div>
                                <div class="p-6">
                                    <h3 class="font-semibold text-black mb-2 line-clamp-2"><?= esc($product['name']) ?></h3>
                                    <div class="flex items-center justify-between mb-4">
                                        <span class="text-lg font-bold text-black">₱<?= number_format($product['price'], 2) ?></span>
                                        <span class="text-xs text-green-600">In Stock</span>
                                    </div>
                                    <div class="space-y-2">
                                        <?php if (session()->get('student_logged_in')): ?>
                                            <button onclick="addToCart(<?= $product['id'] ?>)" class="w-full bg-primary text-white py-2 px-4 rounded-lg font-medium hover:bg-primary/90 transition-colors duration-200">Add to Cart</button>
                                        <?php else: ?>
                                            <button onclick="showSignInModal()" class="w-full bg-primary text-white py-2 px-4 rounded-lg font-medium hover:bg-primary/90 transition-colors duration-200">Sign In to Purchase</button>
                                        <?php endif; ?>
                                        <button onclick="quickView(<?= $product['id'] ?>)" class="w-full border border-stroke text-black py-2 px-4 rounded-lg font-medium hover:bg-gray-2 transition-colors duration-200">View Details</button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Inactive (Out of Stock) Products Grid -->
            <?php if (!empty($featuredInactive)): ?>
                <div class="mb-8">
                    <h3 class="text-lg font-semibold mb-4">Out of Stock</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                        <?php foreach ($featuredInactive as $product): ?>
                            <div class="bg-white border border-stroke shadow-card rounded-xl overflow-hidden opacity-70">
                                <div class="aspect-square overflow-hidden bg-gray-50">
                                    <img src="<?= getProductImageUrl($product['image'] ?? null) ?>" 
                                         alt="<?= esc($product['name']) ?>"
                                         class="w-full h-full object-cover hover:scale-105 transition-transform duration-300">
                                </div>
                                <div class="p-6">
                                    <h3 class="font-semibold text-black mb-2 line-clamp-2"><?= esc($product['name']) ?></h3>
                                    <div class="flex items-center justify-between mb-4">
                                        <span class="text-lg font-bold text-black">₱<?= number_format($product['price'], 2) ?></span>
                                        <span class="text-xs text-red-600">Out of Stock</span>
                                    </div>
                                    <div class="space-y-2">
                                        <button disabled class="w-full bg-gray-300 text-gray-500 py-2 px-4 rounded-lg font-medium cursor-not-allowed">Out of Stock</button>
                                        <button onclick="quickView(<?= $product['id'] ?>)" class="w-full border border-stroke text-black py-2 px-4 rounded-lg font-medium hover:bg-gray-2 transition-colors duration-200">View Details</button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- View All Products Button -->
            <div class="text-center mt-6">
                <a href="<?= base_url('/student/products') ?>" 
                   class="inline-flex items-center justify-center px-8 py-4 bg-white text-black font-semibold rounded-xl border border-stroke hover:bg-gray-2 transition-colors duration-200 shadow-card">
                    View All Products
                    <svg class="w-5 h-5 ml-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            </div>
        <?php else: ?>
            <!-- No Products Found -->
            <div class="text-center py-12">
                <svg class="w-16 h-16 text-bodydark mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                </svg>
                <h3 class="text-lg font-semibold text-black mb-2">No Products Available</h3>
                <p class="text-bodydark">Check back later for new products!</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Categories Preview Section -->
<?php if (!empty($categories) && is_array($categories)): ?>
<div class="bg-white py-16">
    <div class="max-w-280 mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Section Header -->
        <div class="text-center mb-12">
            <h2 class="text-title-xl font-bold text-black">Shop by Category</h2>
            <p class="mt-4 text-bodydark">Explore our different product categories</p>
        </div>
        
        <!-- Categories Grid -->
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
            <?php foreach (array_slice($categories, 0, 8) as $category): ?>
                <a href="<?= base_url('/student/products?category=' . $category['id']) ?>" 
                   class="group bg-gray-50 border border-stroke rounded-xl p-6 text-center hover:bg-primary/5 hover:border-primary/20 transition-all duration-200">
                    
                    <!-- Category Icon Placeholder -->
                    <div class="w-12 h-12 bg-primary/10 rounded-xl flex items-center justify-center mx-auto mb-4 group-hover:bg-primary/20 transition-colors">
                        <svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                        </svg>
                    </div>
                    
                    <h3 class="font-semibold text-black group-hover:text-primary transition-colors">
                        <?= esc($category['name']) ?>
                    </h3>
                    
                    <?php if (!empty($category['description'])): ?>
                        <p class="text-xs text-bodydark mt-1 line-clamp-2">
                            <?= esc($category['description']) ?>
                        </p>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
// Function to show sign-in modal for non-authenticated users
function showSignInModal() {
    // Show the existing cart modal which has sign-in logic
    const cartModal = document.getElementById('cartModal');
    if (cartModal) {
        // Trigger the cart modal which will show sign-in required message
        cartModal.style.display = 'flex';
        // Set a flag to show sign-in message
        const signinMessage = document.getElementById('signin-required-message');
        const cartContent = document.getElementById('cart-content');
        if (signinMessage && cartContent) {
            signinMessage.style.display = 'block';
            cartContent.style.display = 'none';
        }
    } else {
        // Fallback: redirect to login page
        window.location.href = '<?= base_url('/login') ?>';
    }
}

// Function to add product to cart (for authenticated users)
function addToCart(productId) {
    // Use existing cart functionality from main layout
    if (typeof window.addToCart === 'function') {
        window.addToCart(productId);
    } else {
        // Fallback implementation
        fetch('<?= base_url('/api/cart/add') ?>', {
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
            if (data.success) {
                // Update cart count
                updateCartCount();
                // Show success message
                showNotification('Product added to cart!', 'success');
            } else {
                showNotification(data.message || 'Failed to add product to cart', 'error');
            }
        })
        .catch(error => {
            console.error('Error adding to cart:', error);
            showNotification('Failed to add product to cart', 'error');
        });
    }
}

// Function to show notifications
function showNotification(message, type = 'info') {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 z-50 p-4 rounded-lg shadow-lg transform translate-x-full transition-transform duration-300 ${
        type === 'success' ? 'bg-green-500 text-white' : 
        type === 'error' ? 'bg-red-500 text-white' : 
        'bg-blue-500 text-white'
    }`;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    // Slide in
    setTimeout(() => {
        notification.classList.remove('translate-x-full');
    }, 100);
    
    // Slide out and remove after 3 seconds
    setTimeout(() => {
        notification.classList.add('translate-x-full');
        setTimeout(() => {
            document.body.removeChild(notification);
        }, 300);
    }, 3000);
}
</script>

<?= $this->endSection() ?>