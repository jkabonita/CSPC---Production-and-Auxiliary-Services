<?= $this->extend('layouts/student/main_layout') ?>
<?php
// Load required helpers
helper('dynamic_url');
helper('ProductImage');
helper('photo');
?>

<?= $this->section('content') ?>

<!-- Hero Section with Custom Colors -->
<div class="relative overflow-hidden bg-white">
    <div class="max-w-280 mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-20">
        <div class="text-center">
            <!-- Main Heading -->
            <h1 class="text-title-xxl sm:text-6xl font-bold text-black mb-6">
                Welcome to
                <span class="bg-gradient-to-r from-primary to-secondary bg-clip-text text-transparent">
                    PRODAXSYS App Store
                </span>
            </h1>
            
            <!-- Subtitle -->
            <p class="mt-3 text-bodydark text-lg max-w-2xl mx-auto">
               The official store of CSPC - Production and Auxiliary Services. Explore our wide range of products and services tailored for students like you.
            </p>
            
            <?php if (session()->get('student_logged_in')): ?>
                <!-- Welcome Back Card -->
                <div class="mt-10 max-w-md mx-auto">
                    <div class="bg-white border border-stroke shadow-card rounded-xl p-6">
                        <div class="flex items-center space-x-4">
                            <?php 
                            $dashboardPhotoUrl = getSessionPhotoSafe();
                            ?>
                            <img class="w-12 h-12 rounded-full ring-2 ring-primary object-cover" 
                                 src="<?= $dashboardPhotoUrl ?>" 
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
            <?php endif; ?>
            
            <!-- Action Buttons -->
            <div class="mt-10 flex flex-col sm:flex-row gap-4 justify-center">
                <a href="<?= base_url('/student/products') ?>" 
                   class="inline-flex items-center justify-center px-8 py-4 bg-primary text-white font-semibold rounded-xl hover:bg-primary/90 transition-colors duration-200 shadow-4">
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m-.4-1H2m5.4 13a2 2 0 11-4 0 2 2 0 014 0zm10 0a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                    Start Shopping
                </a>
                
                <?php if (session()->get('student_logged_in')): ?>
                    <a href="<?= base_url('/student/orders') ?>" 
                       class="inline-flex items-center justify-center px-8 py-4 bg-white text-black font-semibold rounded-xl border border-stroke hover:bg-gray-2 transition-colors duration-200 shadow-card">
                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                        View Orders
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Featured Products Section -->
<div class="bg-white py-16">
    <div class="max-w-280 mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Section Header -->
        <div class="text-center mb-12">
            <h2 class="text-title-xl font-bold text-black">Featured Products</h2>
            <p class="mt-4 text-bodydark">Discover our most popular items</p>
        </div>
        
        <!-- Products Grid -->
        <div id="featured-products">
            <?php if ((!empty($featuredActive) && is_array($featuredActive)) || (!empty($featuredInactive) && is_array($featuredInactive))): ?>
                <!-- Active (In Stock) -->
                <?php if (!empty($featuredActive)): ?>
                    <div class="mb-8">
                        <h3 class="text-lg font-semibold mb-4">In Stock</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                            <?php foreach ($featuredActive as $product): ?>
                                <div class="group bg-white border border-stroke shadow-card rounded-xl overflow-hidden hover:shadow-6 transition-all duration-300">
                                    <div class="relative aspect-w-1 aspect-h-1 bg-gray-2 overflow-hidden">
                                        <img src="<?= getProductImageUrl($product['image'] ?? null) ?>" 
                                             alt="<?= esc($product['name']) ?>"
                                             class="w-full h-48 object-cover group-hover:scale-105 transition-transform duration-300"
                                             loading="lazy"
                                             onerror="handleImageError(this)">

                                        <div class="absolute top-3 right-3">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-meta-3 text-white">In Stock</span>
                                        </div>

                                        <!-- View Details on image hover - Always redirects to product detail page -->
                                        <a href="<?= base_url('/student/products/' . $product['id']) ?>" 
                                           class="absolute inset-0 bg-black bg-opacity-20 opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-center justify-center">
                                            <span class="bg-white text-black px-4 py-2 rounded-lg font-medium hover:bg-gray-2 transition-colors duration-200">View Details</span>
                                        </a>
                                    </div>
                                    <div class="p-6">
                                        <div class="mb-4">
                                            <h3 class="font-semibold text-black group-hover:text-primary transition-colors duration-200 line-clamp-2"><?= esc($product['name']) ?></h3>
                                            <?php if (!empty($product['description'])): ?>
                                                <p class="mt-2 text-sm text-bodydark line-clamp-2"><?= esc($product['description']) ?></p>
                                            <?php endif; ?>
                                        </div>

                                        <div class="flex justify-between items-center mb-4">
                                            <div>
                                                <span class="text-title-sm font-bold text-black">₱<?= number_format($product['price'], 2) ?></span>
                                            </div>
                                            <div class="text-sm text-right">
                                                <div class="font-bold text-meta-3"><?= $product['stock'] ?></div>
                                                <div class="text-xs text-bodydark">in stock</div>
                                            </div>
                                        </div>

                                        <!-- Action Buttons - matching products page -->
                                        <div class="space-y-2">
                                            <?php if ($isSignedIn): ?>
                                                <!-- Buy Now Button -->
                                                <button type="button" 
                                                        onclick="buyNow(<?= $product['id'] ?>)"
                                                        class="w-full bg-yellow-500 hover:bg-yellow-600 text-white font-medium py-2.5 px-4 rounded-lg transition-colors duration-200 flex items-center justify-center">
                                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                                    </svg>
                                                    Buy Now
                                                </button>
                                                
                                                <!-- Add to Cart Button -->
                                                <button type="button" 
                                                        onclick="addToCart(<?= $product['id'] ?>)"
                                                        class="w-full bg-primary hover:bg-primary/90 text-white font-medium py-2.5 px-4 rounded-lg transition-colors duration-200 flex items-center justify-center">
                                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m-.4-1H2m5.4 13a2 2 0 11-4 0 2 2 0 014 0zm10 0a2 2 0 11-4 0 2 2 0 014 0z"/>
                                                    </svg>
                                                    Add to Cart
                                                </button>
                                            <?php else: ?>
                                                <!-- Guest: prompt sign in to purchase -->
                                                <a href="<?= base_url('/login') ?>"
                                                   class="w-full bg-primary hover:bg-primary/90 text-white font-medium py-2.5 px-4 rounded-lg transition-colors duration-200 flex items-center justify-center">
                                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                                                    </svg>
                                                    Sign In to Purchase
                                                </a>
                                                <a href="<?= base_url('/student/products/' . $product['id']) ?>"
                                                   class="block w-full text-center border border-stroke text-black py-2.5 px-4 rounded-lg font-medium hover:bg-gray-2 transition-colors duration-200">
                                                    View Details
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Inactive (Out of Stock) -->
                <?php if (!empty($featuredInactive)): ?>
                    <div class="mb-8">
                        <h3 class="text-lg font-semibold mb-4">Out of Stock</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                            <?php foreach ($featuredInactive as $product): ?>
                                <div class="bg-white border border-stroke shadow-card rounded-xl overflow-hidden opacity-70">
                                    <div class="relative aspect-w-1 aspect-h-1 bg-gray-2 overflow-hidden">
                                        <img src="<?= getProductImageUrl($product['image'] ?? null) ?>" 
                                             alt="<?= esc($product['name']) ?>"
                                             class="w-full h-48 object-cover group-hover:scale-105 transition-transform duration-300"
                                             loading="lazy"
                                             onerror="handleImageError(this)">

                                        <div class="absolute top-3 right-3">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-meta-1 text-white">Out of Stock</span>
                                        </div>

                                        <!-- Direct navigation on image hover -->
                                        <a href="<?= base_url('/student/products/' . $product['id']) ?>" 
                                           class="absolute inset-0 bg-black bg-opacity-10 flex items-center justify-center">
                                            <span class="bg-gray-300 text-gray-500 px-4 py-2 rounded-lg font-medium">Out of Stock</span>
                                        </a>
                                    </div>
                                    <div class="p-6">
                                        <div class="mb-4">
                                            <h3 class="font-semibold text-black transition-colors duration-200 line-clamp-2"><?= esc($product['name']) ?></h3>
                                            <?php if (!empty($product['description'])): ?>
                                                <p class="mt-2 text-sm text-bodydark line-clamp-2"><?= esc($product['description']) ?></p>
                                            <?php endif; ?>
                                        </div>

                                        <div class="flex justify-between items-center mb-4">
                                            <div>
                                                <span class="text-title-sm font-bold text-black">₱<?= number_format($product['price'], 2) ?></span>
                                            </div>
                                            <span class="text-xs text-meta-1 font-medium">Out of stock</span>
                                        </div>

                                        <div class="space-y-2">
                                            <?php if ($isSignedIn): ?>
                                                <button type="button" onclick="addToPreOrder(<?= $product['id'] ?>)" class="w-full bg-orange-500 hover:bg-orange-600 text-white font-medium py-3 px-4 rounded-lg transition-colors duration-200 flex items-center justify-center">
                                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5-5-5h5v-13z"/>
                                                    </svg>
                                                    Pre-Order
                                                </button>
                                            <?php else: ?>
                                                <a href="<?= base_url('/login') ?>" class="w-full bg-orange-500 hover:bg-orange-600 text-white font-medium py-3 px-4 rounded-lg transition-colors duration-200 flex items-center justify-center">
                                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                                                    </svg>
                                                    Sign In to Pre-Order
                                                </a>
                                            <?php endif; ?>
                                            <a href="<?= base_url('/student/products/' . $product['id']) ?>" class="block w-full text-center border border-stroke text-black py-2 px-4 rounded-lg font-medium hover:bg-gray-2 transition-colors duration-200">View Details</a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <!-- Empty State -->
                <div class="col-span-full">
                    <div class="text-center py-12">
                        <div class="w-20 h-20 bg-gray-2 rounded-full flex items-center justify-center mx-auto mb-4">
                            <svg class="w-10 h-10 text-bodydark" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m-.4-1H2m5.4 13a2 2 0 11-4 0 2 2 0 014 0zm10 0a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                        </div>
                        
                        <h3 class="text-title-sm font-semibold text-black mb-2">
                            No products available
                        </h3>
                        <p class="text-sm text-bodydark">
                            Check back later for new products!
                        </p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- View All Button -->
        <?php if (!empty($featuredActive) || !empty($featuredInactive)): ?>
            <div class="mt-12 text-center">
                <a href="<?= base_url('/student/products') ?>" 
                   class="inline-flex items-center px-8 py-4 bg-gray-2 text-black font-semibold rounded-xl border border-stroke hover:bg-stroke transition-colors duration-200">
                    View All Products
                    <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Recent Orders Section -->
<?php if (session()->get('student_logged_in') && !empty($recentOrders)): ?>
<div class="bg-gray-2/30 py-16 sm:py-20">
    <div class="max-w-280 mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Section Header -->
        <div class="text-center mb-10 sm:mb-12">
            <h2 class="text-title-xl2 sm:text-title-xxl font-bold text-black">Recent Orders</h2>
            <p class="mt-3 text-base text-bodydark">Track your latest purchases</p>
        </div>
        
        <!-- Orders List - Optimized Grid Layout -->
        <div class="max-w-4xl mx-auto space-y-4">
            <?php foreach (array_slice($recentOrders, 0, 3) as $order): ?>
                <!-- Streamlined Order Card -->
                <div class="bg-white border border-stroke/50 shadow-sm rounded-2xl p-5 sm:p-6 hover:shadow-lg transition-all duration-300 hover:border-primary/20">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <!-- Left: Order Info -->
                        <div class="flex items-center gap-4 flex-1 min-w-0">
                            <div class="w-14 h-14 sm:w-16 sm:h-16 bg-primary/10 rounded-xl flex items-center justify-center flex-shrink-0">
                                <span class="text-base sm:text-lg font-bold text-primary">
                                    #<?= substr($order['order_number'], -4) ?>
                                </span>
                            </div>
                            
                            <div class="min-w-0 flex-1">
                                <h3 class="font-semibold text-base sm:text-lg text-black truncate">
                                    Order #<?= esc($order['order_number']) ?>
                                </h3>
                                <p class="text-xs sm:text-sm text-bodydark mt-0.5">
                                    <?= date('M j, Y g:i A', strtotime($order['created_at'])) ?>
                                </p>
                            </div>
                        </div>
                        
                        <!-- Right: Status & Amount -->
                        <div class="flex items-center justify-between sm:justify-end gap-4 sm:gap-6 flex-shrink-0">
                            <!-- Status Badge -->
                            <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-semibold <?php
                                switch($order['status']) {
                                    case 'pending':
                                        echo 'bg-meta-6/10 text-meta-6';
                                        break;
                                    case 'confirmed':
                                    case 'ready':
                                        echo 'bg-primary/10 text-primary';
                                        break;
                                    case 'completed':
                                        echo 'bg-meta-3/10 text-meta-3';
                                        break;
                                    case 'cancelled':
                                        echo 'bg-meta-1/10 text-meta-1';
                                        break;
                                    default:
                                        echo 'bg-bodydark1/10 text-bodydark';
                                }
                            ?>">
                                <span class="w-1.5 h-1.5 rounded-full mr-1.5 <?php
                                    switch($order['status']) {
                                        case 'pending':
                                            echo 'bg-meta-6';
                                            break;
                                        case 'confirmed':
                                        case 'ready':
                                            echo 'bg-primary';
                                            break;
                                        case 'completed':
                                            echo 'bg-meta-3';
                                            break;
                                        case 'cancelled':
                                            echo 'bg-meta-1';
                                            break;
                                        default:
                                            echo 'bg-bodydark';
                                    }
                                ?>"></span>
                                <?= ucfirst($order['status']) ?>
                            </span>
                            
                            <!-- Total Amount -->
                            <div class="text-right">
                                <p class="text-lg sm:text-xl font-bold text-black">
                                    ₱<?= number_format($order['total_amount'], 2) ?>
                                </p>
                                <p class="text-xs sm:text-sm text-bodydark mt-0.5">
                                    <?php if ($order['item_count'] > 0): ?>
                                        <?= $order['item_count'] ?> item<?= $order['item_count'] > 1 ? 's' : '' ?>
                                    <?php else: ?>
                                        <span class="text-meta-1 italic">No items</span>
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- View All Orders Button -->
        <div class="mt-10 sm:mt-12 text-center">
            <a href="<?= base_url('/student/orders') ?>" 
               class="inline-flex items-center justify-center px-8 py-3.5 bg-black text-white text-sm sm:text-base font-semibold rounded-xl hover:bg-black/90 shadow-sm hover:shadow-md transition-all duration-200">
                View All Orders
                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Dashboard Stats Section (moved to bottom) -->
<?php if (session()->get('student_logged_in')): ?>
<div class="bg-gray py-16">
    <div class="max-w-280 mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Section Header -->
        <div class="text-center mb-12">
            <h2 class="text-title-xl font-bold text-black">Your Dashboard</h2>
            <p class="mt-4 text-bodydark">Keep track of your activity and stay updated with your orders and favorites.</p>
        </div>
        
        <!-- Stats Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            
            <!-- Total Orders Card -->
            <div class="bg-white border border-stroke shadow-card rounded-xl p-6 hover:shadow-6 transition-shadow duration-200">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <div class="w-12 h-12 bg-primary/10 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                            </svg>
                        </div>
                    </div>
                    
                    <div class="ml-4 flex-1">
                        <p class="text-xs uppercase tracking-wide text-bodydark font-medium">Total Orders</p>
                        <div class="mt-2 flex items-baseline">
                            <h3 class="text-title-lg font-bold text-black" id="total-orders">
                                <?= $totalOrders ?? 0 ?>
                            </h3>
                        </div>
                        <p class="mt-1 text-xs text-primary font-medium">
                            <?= $pendingOrders ?? 0 ?> pending
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Cart Items Card -->
            <div class="bg-white border border-stroke shadow-card rounded-xl p-6 hover:shadow-6 transition-shadow duration-200">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <div class="w-12 h-12 bg-meta-3/10 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-meta-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m-.4-1H2m5.4 13a2 2 0 11-4 0 2 2 0 014 0zm10 0a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                        </div>
                    </div>
                    
                    <div class="ml-4 flex-1">
                        <p class="text-xs uppercase tracking-wide text-bodydark font-medium">Cart Items</p>
                        <div class="mt-2 flex items-baseline">
                            <h3 class="text-title-lg font-bold text-black" id="cart-items">
                                <?= $cartCount ?? 0 ?>
                            </h3>
                        </div>
                        <a href="<?= base_url('/student/products') ?>" class="mt-1 text-xs text-meta-3 hover:text-meta-3/80 font-medium">
                            Continue shopping →
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Total Spent Card -->
            <div class="bg-white border border-stroke shadow-card rounded-xl p-6 hover:shadow-6 transition-shadow duration-200">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <div class="w-12 h-12 bg-meta-6/10 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-meta-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"/>
                            </svg>
                        </div>
                    </div>
                    
                    <div class="ml-4 flex-1">
                        <p class="text-xs uppercase tracking-wide text-bodydark font-medium">Total Spent</p>
                        <div class="mt-2 flex items-baseline">
                            <h3 class="text-title-lg font-bold text-black" id="total-spent">
                                ₱<?= number_format($totalSpent ?? 0, 2) ?>
                            </h3>
                        </div>
                        <p class="mt-1 text-xs text-meta-6 font-medium">
                            This semester
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Member Since Card -->
            <div class="bg-white border border-stroke shadow-card rounded-xl p-6 hover:shadow-6 transition-shadow duration-200">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <div class="w-12 h-12 bg-secondary/10 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                        </div>
                    </div>
                    
                    <div class="ml-4 flex-1">
                        <p class="text-xs uppercase tracking-wide text-bodydark font-medium">Member Since</p>
                        <div class="mt-2 flex items-baseline">
                            <h3 class="text-lg font-bold text-black">
                                <?= date('M Y', strtotime($memberSince ?? 'now')) ?>
                            </h3>
                        </div>
                        <p class="mt-1 text-xs text-secondary font-medium">
                            Valued customer ⭐
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>


            
          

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
    img.src = 'https://iili.io/K2vC8c7.th.png';
    img.onerror = null;
}

// Global Product Image URL function
function getProductImageUrl(imageName) {
    if (!imageName) {
        return 'https://iili.io/K2vC8c7.th.png';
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
            
            if (data.success && data.stats) {
                const stats = data.stats;
                
                // Update stats elements
                const totalOrdersElement = document.getElementById('total-orders');
                const cartItemsElement = document.getElementById('cart-items');
                const totalSpentElement = document.getElementById('total-spent');
                
                if (totalOrdersElement) {
                    totalOrdersElement.textContent = stats.total_orders || 0;
                }
                if (cartItemsElement) {
                    cartItemsElement.textContent = stats.cart_count || 0;
                }
                if (totalSpentElement) {
                    totalSpentElement.textContent = '₱' + parseFloat(stats.total_spent || 0).toLocaleString('en-PH', {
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
async function buyNow(productId, quantity = 1) {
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
    const button = event?.target.closest('button');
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