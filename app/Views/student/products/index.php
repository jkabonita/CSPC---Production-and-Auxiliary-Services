<?= $this->extend('layouts/student/main_layout') ?>
<?php
// Load required helpers
helper('dynamic_url');
helper('ProductImage');
?>

<?= $this->section('content') ?>

<!-- Product Actions - Clean Implementation -->
<script>
(function() {
    'use strict';
    console.log('📦 [PRODUCTS] Initializing product actions...');
    
    /**
     * Buy Now - Always opens variation modal to select quantity and options
     * Then proceeds to checkout immediately
     */
    window.buyNow = async function(productId) {
        console.log('🔥 [BUY-NOW] Product:', productId);
        
        // Check authentication
        if (!window.APP_CONFIG?.isStudent) {
            if (window.Utils?.showToast) {
                window.Utils.showToast('Please log in to purchase items', 'warning');
            }
            setTimeout(() => window.location.href = (window.APP_CONFIG?.baseUrl || '') + '/login', 1500);
            return;
        }
        
        // Open variation modal with 'buy_now' action
        if (window.openVariationModal) {
            window.openVariationModal(productId, 'buy_now');
        } else {
            console.error('❌ [BUY-NOW] Variation modal not available');
            if (window.Utils?.showToast) {
                window.Utils.showToast('Failed to open product selection', 'error');
            }
        }
    };
    
    /**
     * Add to Cart - Always opens variation modal to select quantity and options
     * Then adds to cart
     */
    window.addToCart = async function(productId, quantity = 1) {
        console.log('🛍️ [ADD-CART] Product:', productId);
        
        if (!window.APP_CONFIG?.isStudent) {
            if (window.Utils?.showToast) {
                window.Utils.showToast('Please log in to add items', 'warning');
            }
            setTimeout(() => window.location.href = (window.APP_CONFIG?.baseUrl || '') + '/login', 1500);
            return;
        }
        
        // Open variation modal with 'cart' action
        if (window.openVariationModal) {
            window.openVariationModal(productId, 'cart');
        } else {
            console.error('❌ [ADD-CART] Variation modal not available');
            if (window.Utils?.showToast) {
                window.Utils.showToast('Failed to open product selection', 'error');
            }
        }
    };
    
    /**
     * Add to Pre-Order - Check if already pre-ordered first
     */
    window.addToPreOrder = async function(productId) {
        console.log('📦 [PREORDER] Product:', productId);
        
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
                console.error('❌ [PREORDER] Failed:', addData.message);
                if (window.Utils?.showToast) {
                    window.Utils.showToast(addData.message || 'Failed to add to pre-orders', 'error');
                }
            }
        } catch (error) {
            console.error('🚨 [PREORDER] Error:', error);
            if (window.Utils?.showToast) {
                window.Utils.showToast('An error occurred. Please try again.', 'error');
            }
        }
    };
    
    console.log('✅ [PRODUCTS] Actions ready:', {
        buyNow: typeof window.buyNow,
        addToCart: typeof window.addToCart,
        addToPreOrder: typeof window.addToPreOrder
    });
})();
</script>

<!-- Products Page Header -->
<div class="bg-white border-b border-stroke">
    <div class="max-w-280 mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <!-- Page Title and Breadcrumbs -->
            <div>
                <nav class="flex mb-3" aria-label="Breadcrumb">
                    <ol class="inline-flex items-center space-x-1 md:space-x-3">
                        <li class="inline-flex items-center">
                            <a href="<?= base_url('/student/dashboard') ?>" 
                               class="inline-flex items-center text-sm font-medium text-bodydark hover:text-primary transition-colors duration-200">
                                <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z"></path>
                                </svg>
                                Dashboard
                            </a>
                        </li>
                        <li>
                            <div class="flex items-center">
                                <svg class="w-6 h-6 text-bodydark" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"></path>
                                </svg>
                                <span class="ml-1 text-sm font-medium text-black">All Products</span>
                            </div>
                        </li>
                    </ol>
                </nav>
                
                <h1 class="text-title-xl font-bold text-black">
                    <?php if (!empty($currentSearch)): ?>
                        Search Results for "<?= esc($currentSearch) ?>"
                    <?php elseif (!empty($currentCategory)): ?>
                        <?php 
                        $categoryName = '';
                        foreach ($categories as $cat) {
                            if ($cat['id'] == $currentCategory) {
                                $categoryName = $cat['name'];
                                break;
                            }
                        }
                        ?>
                        <?= esc($categoryName) ?: 'Category' ?> Products
                    <?php else: ?>
                        All Products
                    <?php endif; ?>
                </h1>
                
                <p class="mt-2 text-bodydark">
                    <?php if (isset($totalProducts)): ?>
                        Showing <?= number_format($totalProducts) ?> product<?= $totalProducts != 1 ? 's' : '' ?>
                    <?php else: ?>
                        Discover our complete collection of products
                    <?php endif; ?>
                </p>
            </div>
            
            <!-- Quick Actions -->
            <div class="flex items-center space-x-3">
                <button onclick="toggleCartModal()" 
                        class="inline-flex items-center px-4 py-2 bg-primary text-white font-medium rounded-lg hover:bg-primary/90 transition-colors duration-200">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m-.4-1H2m5.4 13a2 2 0 11-4 0 2 2 0 014 0zm10 0a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                    View Cart
                    <span id="header-cart-badge" 
                          class="<?= (session()->get('cart_count') ?? 0) > 0 ? '' : 'hidden' ?> ml-2 px-2 py-1 bg-white text-primary rounded-full text-xs font-bold">
                        <?= session()->get('cart_count') ?? 0 ?>
                    </span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Filters and Search Section -->
<div class="bg-gray border-b border-stroke">
    <div class="max-w-280 mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            
            <!-- Search and Filters -->
            <div class="flex flex-col sm:flex-row gap-4 flex-1">
                <!-- Enhanced Search Bar -->
                <div class="relative flex-1 max-w-md">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-5 w-5 text-bodydark" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input type="text" 
                           id="product-search"
                           name="search"
                           data-products-search="true"
                           class="block w-full pl-10 pr-10 py-3 border border-stroke rounded-xl leading-5 bg-white placeholder-bodydark text-black focus:outline-none focus:placeholder-bodydark1 focus:ring-2 focus:ring-primary focus:border-primary text-sm font-medium" 
                           placeholder="Search products..."
                           value="<?= esc($currentSearch ?? '') ?>"
                           autocomplete="off">
                    
                    <?php if (!empty($currentSearch)): ?>
                        <button type="button" 
                                onclick="clearSearch()"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-bodydark hover:text-black">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    <?php endif; ?>
                </div>
                
                <!-- Category Filter -->
                <div class="relative">
                    <select id="category-filter" 
                            class="appearance-none bg-white border border-stroke rounded-xl px-4 py-3 pr-10 text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary"
                            onchange="filterProducts()">
                        <option value="">All Categories</option>
                        <?php if (!empty($categories)): ?>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= $category['id'] ?>" 
                                        <?= ($currentCategory == $category['id']) ? 'selected' : '' ?>>
                                    <?= esc($category['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                    <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                        <svg class="h-4 w-4 text-bodydark" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </div>
                </div>

                <!-- Availability Quick Links -->
                <?php
                    // Ensure we have current availability from controller or query string
                    $currentAvailability = $_GET['availability'] ?? ($currentAvailability ?? null);
                    // Build base URL preserving search/category/sort but without page
                    $params = [];
                    if (!empty($currentSearch)) $params['search'] = $currentSearch;
                    if (!empty($currentCategory)) $params['category'] = $currentCategory;
                    if (!empty($currentSort) && $currentSort !== 'name') $params['sort'] = $currentSort;
                    $baseFiltersUrl = base_url('/student/products') . (!empty($params) ? '?' . http_build_query($params) : '');
                    $delim = strpos($baseFiltersUrl, '?') === false ? '?' : '&';
                ?>
                <div class="flex items-center space-x-3 pl-2">
                    <a href="<?= $baseFiltersUrl ?>" class="text-sm <?= empty($currentAvailability) ? 'text-primary font-semibold' : 'text-bodydark' ?>">All</a>
                    <a href="<?= $baseFiltersUrl . $delim . 'availability=active' ?>" class="text-sm <?= ($currentAvailability ?? '') === 'active' ? 'text-primary font-semibold' : 'text-bodydark' ?>">In Stock</a>
                    <a href="<?= $baseFiltersUrl . $delim . 'availability=inactive' ?>" class="text-sm <?= ($currentAvailability ?? '') === 'inactive' ? 'text-primary font-semibold' : 'text-bodydark' ?>">Out of Stock</a>
                </div>
            </div>
            
            <!-- Sort and View Options -->
            <div class="flex items-center gap-4">
                <!-- Sort Options -->
                <div class="relative">
                    <select id="sort-filter" 
                            class="appearance-none bg-white border border-stroke rounded-xl px-4 py-3 pr-10 text-sm font-medium text-black focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary"
                            onchange="filterProducts()">
                        <option value="name" <?= ($currentSort ?? 'name') == 'name' ? 'selected' : '' ?>>Name A-Z</option>
                        <option value="price_low" <?= ($currentSort ?? '') == 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
                        <option value="price_high" <?= ($currentSort ?? '') == 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
                        <option value="newest" <?= ($currentSort ?? '') == 'newest' ? 'selected' : '' ?>>Newest First</option>
                        <option value="stock" <?= ($currentSort ?? '') == 'stock' ? 'selected' : '' ?>>Stock Level</option>
                    </select>
                    <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                        <svg class="h-4 w-4 text-bodydark" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </div>
                </div>
                
                <!-- Clear Filters -->
                <?php if (!empty($hasFilters)): ?>
                    <button type="button" 
                            onclick="clearAllFilters()"
                            class="inline-flex items-center px-4 py-3 bg-white border border-stroke text-black font-medium rounded-xl hover:bg-gray-2 transition-colors duration-200">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                        Clear Filters
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Products Grid Section -->
<div class="bg-gray py-8">
    <div class="max-w-280 mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Loading State -->
        <div id="products-loading" class="hidden">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-6">
                <?php for ($i = 0; $i < 12; $i++): ?>
                    <div class="bg-white border border-stroke rounded-lg overflow-hidden">
                        <div class="animate-pulse">
                            <div class="bg-gray-2 h-48"></div>
                            <div class="p-4 space-y-3">
                                <div class="h-4 bg-gray-2 rounded"></div>
                                <div class="h-4 bg-gray-2 rounded w-2/3"></div>
                                <div class="h-8 bg-gray-2 rounded"></div>
                            </div>
                        </div>
                    </div>
                <?php endfor; ?>
            </div>
        </div>
        
        <!-- Products Grid Content -->
            <?php if (!empty($error)): ?>
                <!-- Error State -->
                <div class="text-center py-16">
                    <div class="w-20 h-20 bg-meta-1/10 rounded-full flex items-center justify-center mx-auto mb-6">
                        <svg class="w-10 h-10 text-meta-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <h3 class="text-title-lg font-bold text-black mb-4">Something went wrong</h3>
                    <p class="text-bodydark mb-8"><?= esc($error) ?></p>
                    <button onclick="window.location.reload()" 
                            class="inline-flex items-center px-6 py-3 bg-primary text-white font-medium rounded-xl hover:bg-primary/90 transition-colors duration-200">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        Try Again
                    </button>
                </div>

            <?php elseif (!empty($products)): ?>
                <!-- Consistent Grid Layout for All States -->
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-6">
                    <?php foreach ($products as $product): ?>
                        <!-- Standard Product Card -->
                        <div class="group bg-white rounded-lg shadow-sm border border-stroke overflow-hidden hover:shadow-lg transition-all duration-300 flex flex-col h-full">
                            
                            <!-- Product Image -->
                            <div class="relative h-48 bg-gray-100 overflow-hidden">
                                <img src="<?= getProductImageUrl($product['image'] ?? null) ?>" 
                                     alt="<?= esc($product['name']) ?>"
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                     loading="lazy"
                                     onerror="this.src='<?= base_url("images/branding/paxs-logo.png") ?>'">
                                
                                <!-- Stock Indicator -->
                                <?php if ($product['stock'] <= 0): ?>
                                    <div class="absolute top-3 right-3">
                                        <span class="bg-red-500 text-white px-2 py-1 rounded-full text-xs font-medium">Out of Stock</span>
                                    </div>
                                <?php elseif ($product['stock'] <= 5): ?>
                                    <div class="absolute top-3 right-3">
                                        <span class="bg-orange-500 text-white px-2 py-1 rounded-full text-xs font-medium">Low Stock</span>
                                    </div>
                                <?php endif; ?>

                                <!-- View Details Button (appears on hover) - Redirects to product page -->
                                <a href="<?= base_url('/student/products/' . $product['id']) ?>" 
                                   class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-20 transition-all duration-300 flex items-center justify-center opacity-0 group-hover:opacity-100">
                                    <span class="bg-white text-black px-4 py-2 rounded-lg font-medium hover:bg-gray-100 transition-colors duration-200">
                                        View Details
                                    </span>
                                </a>
                            </div>
                            
                            <!-- Product Content -->
                            <div class="p-4 flex-1 flex flex-col">
                                <!-- Product Title -->
                                <h3 class="font-semibold text-black text-base line-clamp-2 mb-2 group-hover:text-primary transition-colors duration-200">
                                    <?= esc($product['name']) ?>
                                </h3>
                                
                                <!-- Product Description (if available) -->
                                <?php if (!empty($product['description'])): ?>
                                    <p class="text-bodydark text-sm line-clamp-2 mb-3">
                                        <?= esc(substr($product['description'], 0, 80)) ?><?= strlen($product['description']) > 80 ? '...' : '' ?>
                                    </p>
                                <?php endif; ?>
                                
                                <!-- Price and Stock Info -->
                                <div class="flex items-center justify-between mb-4">
                                    <div class="flex flex-col">
                                        <div class="text-2xl font-bold text-primary">
                                            <?php 
                                            // ABSOLUTE PRICING LOGIC:
                                            // If product has variations: show variation price range (min_price - max_price)
                                            // If NO variations: show base price
                                            $hasVariations = isset($product['variation_count']) && $product['variation_count'] > 0;
                                            
                                            if ($hasVariations) {
                                                $minPrice = isset($product['min_price']) ? $product['min_price'] : $product['price'];
                                                $maxPrice = isset($product['max_price']) ? $product['max_price'] : $product['price'];
                                                
                                                // Show price range if min and max differ significantly
                                                if (abs($maxPrice - $minPrice) >= 0.01) {
                                                    echo '₱' . number_format($minPrice, 2);
                                                    echo '<span class="text-sm text-bodydark ml-1">- ₱' . number_format($maxPrice, 2) . '</span>';
                                                } else {
                                                    echo '₱' . number_format($minPrice, 2);
                                                }
                                            } else {
                                                // No variations, use base price
                                                echo '₱' . number_format($product['price'], 2);
                                            }
                                            ?>
                                        </div>
                                        <?php if ($hasVariations && isset($product['option_count']) && $product['option_count'] > 0): ?>
                                            <div class="text-xs text-bodydark mt-1">
                                                <?= $product['option_count'] ?> option<?= $product['option_count'] > 1 ? 's' : '' ?> available
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if ($product['stock'] > 0): ?>
                                        <div class="text-sm text-right">
                                            <div class="font-bold text-meta-3"><?= $product['stock'] ?></div>
                                            <div class="text-xs text-bodydark">in stock</div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Action Buttons -->
                                <div class="mt-auto space-y-2">
                                    <?php if ($product['stock'] > 0): ?>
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
                                        <!-- Out of Stock / Pre-Order Button -->
                                        <button type="button" 
                                                onclick="addToPreOrder(<?= $product['id'] ?>)"
                                                class="w-full bg-orange-500 hover:bg-orange-600 text-white font-medium py-2.5 px-4 rounded-lg transition-colors duration-200 flex items-center justify-center">
                                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5-5-5h5v-13z"/>
                                            </svg>
                                            Pre-Order
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if (!empty($totalPages) && $totalPages > 1): ?>
                    <div class="mt-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <!-- Page Info -->
                        <div class="text-sm text-bodydark">
                            Showing page <?= $currentPage ?> of <?= $totalPages ?> 
                            (<?= number_format($totalProducts) ?> total products)
                        </div>
                        
                        <!-- Pagination Controls -->
                        <nav class="flex items-center space-x-2">
                            <!-- Previous Button -->
                            <?php if ($currentPage > 1): ?>
                                <a href="<?= buildProductsUrl($currentSearch, $currentCategory, $currentSort, $currentPage - 1) ?>" 
                                   class="inline-flex items-center px-3 py-2 bg-white border border-stroke text-black font-medium rounded-lg hover:bg-gray-2 transition-colors duration-200">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                                    </svg>
                                    Prev
                                </a>
                            <?php endif; ?>
                            
                            <!-- Page Numbers -->
                            <?php 
                            $startPage = max(1, $currentPage - 2);
                            $endPage = min($totalPages, $currentPage + 2);
                            ?>
                            
                            <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                                <a href="<?= buildProductsUrl($currentSearch, $currentCategory, $currentSort, $i) ?>" 
                                   class="inline-flex items-center px-3 py-2 border font-medium rounded-lg transition-colors duration-200 <?= $i == $currentPage ? 'bg-primary text-white border-primary' : 'bg-white border-stroke text-black hover:bg-gray-2' ?>">
                                    <?= $i ?>
                                </a>
                            <?php endfor; ?>
                            
                            <!-- Next Button -->
                            <?php if ($currentPage < $totalPages): ?>
                                <a href="<?= buildProductsUrl($currentSearch, $currentCategory, $currentSort, $currentPage + 1) ?>" 
                                   class="inline-flex items-center px-3 py-2 bg-white border border-stroke text-black font-medium rounded-lg hover:bg-gray-2 transition-colors duration-200">
                                    Next
                                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </a>
                            <?php endif; ?>
                        </nav>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <!-- Empty State -->
                <div class="text-center py-16">
                    <div class="w-20 h-20 bg-gray-2 rounded-full flex items-center justify-center mx-auto mb-6">
                        <svg class="w-10 h-10 text-bodydark" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m-.4-1H2m5.4 13a2 2 0 11-4 0 2 2 0 014 0zm10 0a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                    </div>
                    
                    <h3 class="text-title-lg font-bold text-black mb-4">
                        <?php if (!empty($currentSearch)): ?>
                            No products found for "<?= esc($currentSearch) ?>"
                        <?php elseif (!empty($currentCategory)): ?>
                            No products found in this category
                        <?php else: ?>
                            No products available
                        <?php endif; ?>
                    </h3>
                    
                    <p class="text-bodydark mb-8">
                        <?php if (!empty($currentSearch) || !empty($currentCategory)): ?>
                            Try adjusting your search criteria or browse all products.
                        <?php else: ?>
                            Check back later for new products!
                        <?php endif; ?>
                    </p>
                    
                    <?php if (!empty($currentSearch) || !empty($currentCategory)): ?>
                        <div class="flex flex-col sm:flex-row gap-4 justify-center">
                            <button onclick="clearAllFilters()" 
                                    class="inline-flex items-center px-6 py-3 bg-primary text-white font-medium rounded-xl hover:bg-primary/90 transition-colors duration-200">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                                Clear Filters
                            </button>
                            <a href="<?= base_url('/student/dashboard') ?>" 
                               class="inline-flex items-center px-6 py-3 bg-white border border-stroke text-black font-medium rounded-xl hover:bg-gray-2 transition-colors duration-200">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                                </svg>
                                Back to Dashboard
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
console.log('🛍️ [PRODUCTS] Ultra compact products grid loaded');

// Buy Now and Add to Cart functions are defined in the IIFE at the top of the file
// This ensures they're available immediately when buttons are clicked

// NOTE: addToCart, buyNow, and helper functions are defined in IIFE above
// They handle variation checking and modal opening automatically

// NOTE: addToPreOrder is defined in IIFE above

// Search and Filter Functions (exposed immediately)
function searchProducts() {
    clearTimeout(searchTimeout);
    performSearch();
}
window.searchProducts = searchProducts;

function filterProducts() {
    clearTimeout(searchTimeout);
    performSearch();
}
window.filterProducts = filterProducts;

function clearSearch() {
    document.getElementById('product-search').value = '';
    clearTimeout(searchTimeout);
    performSearch();
}
window.clearSearch = clearSearch;

function clearAllFilters() {
    document.getElementById('product-search').value = '';
    document.getElementById('category-filter').value = '';
    document.getElementById('sort-filter').value = 'name';
    clearTimeout(searchTimeout);
    performSearch();
}
window.clearAllFilters = clearAllFilters;

// Product Image Error Handling
function handleImageError(img) {
    console.log('🖼️ [PRODUCTS] Image error:', img.src);
    img.src = '<?= base_url("images/branding/paxs-logo.png") ?>';
    img.onerror = null;
}
window.handleImageError = handleImageError;

// Real-time search functionality
let searchTimeout;
let currentPage = 1;

function performSearch(resetPage = true) {
    if (resetPage) {
        currentPage = 1;
    }
    
    const searchValue = document.getElementById('product-search').value.trim();
    const category = document.getElementById('category-filter').value;
    const sort = document.getElementById('sort-filter').value;
    const availability = new URLSearchParams(window.location.search).get('availability') || '';
    
    console.log('🔍 [SEARCH] Performing search:', { searchValue, category, sort, availability, currentPage });
    
    // Show loading state
    const productsGrid = document.querySelector('.grid');
    const loadingDiv = document.getElementById('products-loading');
    
    if (productsGrid && loadingDiv) {
        productsGrid.style.display = 'none';
        loadingDiv.classList.remove('hidden');
    }
    
    // Build URL parameters
    const params = new URLSearchParams();
    if (searchValue) params.append('search', searchValue);
    if (category) params.append('category', category);
    if (sort && sort !== 'name') params.append('sort', sort);
    if (availability) params.append('availability', availability);
    if (currentPage > 1) params.append('page', currentPage);
    
    const url = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
    
    // Use fetch to get new content
    fetch(url, {
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.text())
    .then(html => {
        // Parse the response and extract the products section
        const parser = new DOMParser();
        const doc = parser.parseFromString(html, 'text/html');
        const newProductsSection = doc.querySelector('.bg-gray.py-8');
        
        if (newProductsSection) {
            // Replace the entire products section
            const currentSection = document.querySelector('.bg-gray.py-8');
            if (currentSection) {
                currentSection.innerHTML = newProductsSection.innerHTML;
            }
        }
        
        // Update browser URL without page reload
        if (window.location.href !== url) {
            window.history.pushState({}, '', url);
        }
        
        // Update page title
        const newTitle = doc.querySelector('h1');
        if (newTitle) {
            const currentTitle = document.querySelector('h1');
            if (currentTitle) {
                currentTitle.textContent = newTitle.textContent;
            }
        }
        
        // Update product count
        const newCount = doc.querySelector('p.text-bodydark');
        if (newCount) {
            const currentCount = document.querySelector('p.text-bodydark');
            if (currentCount) {
                currentCount.textContent = newCount.textContent;
            }
        }
        
        console.log('✅ [SEARCH] Search completed successfully');
    })
    .catch(error => {
        console.error('🚨 [SEARCH] Error:', error);
        
        // Hide loading and show error
        if (loadingDiv) {
            loadingDiv.classList.add('hidden');
        }
        if (productsGrid) {
            productsGrid.style.display = 'grid';
        }
        
        if (window.Utils?.showToast) {
            window.Utils.showToast('Search failed. Please try again.', 'error');
        }
    });
}

// Enhanced search with real-time functionality
document.addEventListener('DOMContentLoaded', function() {
    console.log('📄 [PRODUCTS] Real-time search initialized');
    
    const searchInput = document.getElementById('product-search');
    const categoryFilter = document.getElementById('category-filter');
    const sortFilter = document.getElementById('sort-filter');
    
    // Real-time search on input
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                performSearch();
            }, 300); // 300ms debounce
        });
        
        // Still support Enter key for immediate search
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                clearTimeout(searchTimeout);
                performSearch();
            }
        });
        
        // Focus search input if there's a search parameter
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('search')) {
            searchInput.focus();
            searchInput.setSelectionRange(searchInput.value.length, searchInput.value.length);
        }
    }
    
    // Real-time filtering
    if (categoryFilter) {
        categoryFilter.addEventListener('change', function() {
            clearTimeout(searchTimeout);
            performSearch();
        });
    }
    
    if (sortFilter) {
        sortFilter.addEventListener('change', function() {
            clearTimeout(searchTimeout);
            performSearch();
        });
    }
    
    // Handle browser back/forward buttons
    window.addEventListener('popstate', function() {
        window.location.reload();
    });
});

console.log('✅ [PRODUCTS] Page ready');
</script>
<?= $this->endSection() ?>

<?php
// Helper function for building URLs
if (!function_exists('buildProductsUrl')) {
    function buildProductsUrl($search = null, $category = null, $sort = null, $page = 1) {
        $params = [];
        if (!empty($search)) $params['search'] = $search;
        if (!empty($category)) $params['category'] = $category;
        if (!empty($sort) && $sort !== 'name') $params['sort'] = $sort;
        if ($page > 1) $params['page'] = $page;
        
        $queryString = !empty($params) ? '?' . http_build_query($params) : '';
        return base_url('/student/products') . $queryString;
    }
}
?>