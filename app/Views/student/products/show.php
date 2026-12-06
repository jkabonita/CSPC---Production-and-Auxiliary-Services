<?= $this->extend('layouts/student/main_layout') ?>
<?php
// Load required helpers
helper('dynamic_url');
helper('ProductImage');
?>

<?= $this->section('content') ?>

<!-- Product Detail Page -->
<div class="bg-gray min-h-screen py-8">
    <div class="max-w-280 mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- Breadcrumbs -->
        <nav class="flex mb-8" aria-label="Breadcrumb">
            <ol class="inline-flex items-center space-x-1 md:space-x-3">
                <li class="inline-flex items-center">
                    <?php if (isset($isPublicView) && $isPublicView && (!isset($isLoggedIn) || !$isLoggedIn)): ?>
                        <a href="<?= base_url('/') ?>" 
                           class="inline-flex items-center text-sm font-medium text-bodydark hover:text-primary transition-colors duration-200">
                            <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z"></path>
                            </svg>
                            Home
                        </a>
                    <?php else: ?>
                        <a href="<?= base_url('/student/dashboard') ?>" 
                           class="inline-flex items-center text-sm font-medium text-bodydark hover:text-primary transition-colors duration-200">
                            <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z"></path>
                            </svg>
                            Dashboard
                        </a>
                    <?php endif; ?>
                </li>
                <?php if (!isset($isPublicView) || !$isPublicView || (isset($isLoggedIn) && $isLoggedIn)): ?>
                <li>
                    <div class="flex items-center">
                        <svg class="w-6 h-6 text-bodydark" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"></path>
                        </svg>
                        <a href="<?= base_url('/student/products') ?>" 
                           class="ml-1 text-sm font-medium text-bodydark hover:text-primary transition-colors duration-200">
                            Products
                        </a>
                    </div>
                </li>
                <?php endif; ?>
                <li>
                    <div class="flex items-center">
                        <?php if (!isset($isPublicView) || !$isPublicView || (isset($isLoggedIn) && $isLoggedIn)): ?>
                        <svg class="w-6 h-6 text-bodydark" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"></path>
                        </svg>
                        <?php endif; ?>
                        <span class="ml-1 text-sm font-medium text-black"><?= esc($product['name']) ?></span>
                    </div>
                </li>
            </ol>
        </nav>

        <!-- Product Detail Card -->
        <div class="bg-white border border-stroke shadow-card rounded-xl overflow-hidden">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 lg:gap-12">
                
                <!-- Product Image Section -->
                <div class="p-6 lg:p-8">
                    <!-- Main Image Container -->
                    <div class="relative aspect-square bg-gray-2 rounded-xl overflow-hidden mb-4">
                        <img src="<?= getProductImageUrl($product['image'] ?? null) ?>" 
                             alt="<?= esc($product['name']) ?>"
                             class="w-full h-full object-cover transition-transform duration-300"
                             id="main-product-image"
                             onerror="handleImageError(this)">
                        
                        <!-- Image Navigation Arrows -->
                        <button type="button" 
                                id="prev-image" 
                                class="absolute left-4 top-1/2 transform -translate-y-1/2 bg-black bg-opacity-50 text-white p-2 rounded-full hover:bg-opacity-75 transition-all duration-200 hidden"
                                onclick="navigateImage(-1)">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                            </svg>
                        </button>
                        
                        <button type="button" 
                                id="next-image" 
                                class="absolute right-4 top-1/2 transform -translate-y-1/2 bg-black bg-opacity-50 text-white p-2 rounded-full hover:bg-opacity-75 transition-all duration-200 hidden"
                                onclick="navigateImage(1)">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                            </svg>
                        </button>
                        
                        <!-- Image Counter -->
                        <div id="image-counter" class="absolute bottom-4 left-4 bg-black bg-opacity-50 text-white px-3 py-1 rounded-full text-sm font-medium hidden">
                            <span id="current-image-index">1</span> / <span id="total-images">1</span>
                        </div>
                        
                        <!-- Zoom Button -->
                        <button type="button" 
                                id="zoom-image" 
                                class="absolute top-4 left-4 bg-black bg-opacity-50 text-white p-2 rounded-full hover:bg-opacity-75 transition-all duration-200"
                                onclick="openImageModal()">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                        </button>
                        
                        <!-- Stock Badge -->
                        <?php
                        // Stock calculation logic:
                        // - Products WITHOUT variations: Use base stock from products.stock
                        // - Products WITH variations: Use variation option stock (stock_adjustment)
                        //   Base stock is ignored when variations exist
                        $totalStock = 0;
                        
                        if (!empty($variations)) {
                            // Products with variations: Sum all variation option stocks
                            foreach ($variations as $variation) {
                                if (!empty($variation['options'])) {
                                    foreach ($variation['options'] as $option) {
                                        $variationStock = (int)($option['stock_adjustment'] ?? 0);
                                        $totalStock += max(0, $variationStock);
                                    }
                                }
                            }
                        } else {
                            // Products without variations: Use base stock
                            $totalStock = max(0, (int)($product['stock'] ?? 0));
                        }
                        ?>
                        <?php if ($totalStock <= 0): ?>
                            <div class="absolute top-4 right-4">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-meta-1 text-white shadow-4">
                                    Out of Stock
                                </span>
                            </div>
                        <?php elseif ($totalStock <= 5): ?>
                            <div class="absolute top-4 right-4">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-meta-6 text-white shadow-4">
                                    Only <?= $totalStock ?> left
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Thumbnail Gallery -->
                    <div id="thumbnail-gallery" class="hidden">
                        <div class="flex space-x-2 overflow-x-auto pb-2">
                            <!-- Thumbnails will be populated by JavaScript -->
                        </div>
                    </div>
                </div>
                
                <!-- Product Information Section -->
                <div class="p-6 lg:p-8">
                    <!-- Category Badge -->
                    <?php if (!empty($product['category_name'])): ?>
                        <div class="mb-4">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-primary/10 text-primary">
                                <?= esc($product['category_name']) ?>
                            </span>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Product Name -->
                    <h1 class="text-title-xl font-bold text-black mb-4">
                        <?= esc($product['name']) ?>
                    </h1>
                    
                    <!-- Stock Information -->
                    <div class="mb-6" id="stock-info">
                        <?php if ($totalStock > 0): ?>
                            <div class="flex items-center text-meta-3">
                                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span class="font-medium"><?= $totalStock ?> in stock</span>
                            </div>
                        <?php else: ?>
                            <div class="flex items-center text-meta-1">
                                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                                <span class="font-medium">Out of stock</span>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Description -->
                    <?php if (!empty($product['description'])): ?>
                        <div class="mb-8">
                            <h3 class="text-title-sm font-semibold text-black mb-3">Description</h3>
                            <div class="prose prose-sm max-w-none text-bodydark">
                                <?= nl2br(esc($product['description'])) ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Product Variations -->
                    <?php if (!empty($variations)): ?>
                        <div class="mb-8">
                            <h3 class="text-title-sm font-semibold text-black mb-4">Select Options <span class="text-meta-1">*</span></h3>
                            <p class="text-sm text-bodydark mb-4">Please select all options before adding to cart</p>
                            <div class="space-y-4" id="product-variations">
                                <?php foreach ($variations as $variation): ?>
                                    <div class="variation-group" data-variation-id="<?= $variation['id'] ?>" data-required="<?= $variation['is_required'] ?>">
                                        <label class="block text-sm font-medium text-black mb-2">
                                            <?= esc($variation['variation_name']) ?>
                                            <span class="text-meta-1">*</span>
                                        </label>
                                        
                                        <?php if (!empty($variation['options'])): ?>
                                            <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                                                <?php foreach ($variation['options'] as $option): ?>
                                                    <label class="variation-option relative block cursor-pointer">
                                                        <input type="radio" 
                                                               name="variation_<?= $variation['id'] ?>" 
                                                               value="<?= $option['id'] ?>" 
                                                               data-option-name="<?= esc($option['option_name']) ?>"
                                                               data-price-adjustment="<?= $option['price_adjustment'] ?>"
                                                               data-stock="<?= $option['stock_adjustment'] ?>"
                                                               class="sr-only peer variation-input"
                                                               <?= $variation['is_required'] ? 'required' : '' ?>>
                                                        <div class="variation-card flex items-center justify-between p-3 border border-stroke rounded-lg hover:border-primary transition-colors duration-200 peer-checked:border-primary peer-checked:bg-primary/5">
                                                            <div>
                                                                <span class="font-medium text-black"><?= esc($option['option_name']) ?></span>
                                                            </div>
                                                            <div class="variation-check w-5 h-5 border-2 border-stroke rounded-full flex items-center justify-center peer-checked:border-primary">
                                                                <div class="w-3 h-3 bg-primary rounded-full opacity-0 peer-checked:opacity-100 transition-opacity duration-200"></div>
                                                            </div>
                                                        </div>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else: ?>
                                            <p class="text-bodydark text-sm">No options available for this variation.</p>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <!-- Variation Selection Error Display -->
                            <div id="variation-error" class="hidden mt-3 p-3 bg-meta-1/10 border border-meta-1 rounded-lg">
                                <div class="flex items-center text-meta-1">
                                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    <span id="variation-error-message">Please select all options before adding to cart</span>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Price Display with Variation Adjustments -->
                    <div class="mb-6">
                        <div class="flex items-baseline space-x-2">
                            <span class="text-3xl font-bold text-primary" id="display-price">
                                ₱<?= number_format($product['price'], 2) ?>
                            </span>
                            <span class="text-lg text-bodydark" id="base-price-label" style="display: none;">
                                Base: ₱<?= number_format($product['price'], 2) ?>
                            </span>
                        </div>
                        <div id="price-breakdown" class="mt-2 space-y-1" style="display: none;">
                            <!-- Price adjustments will be shown here -->
                        </div>
                    </div>
                    
                    <!-- Quantity Selector and Add to Cart -->
                    <div class="space-y-4">
                        <!-- Quantity Selector -->
                        <?php if ($totalStock > 0): ?>
                            <div>
                                <label for="quantity" class="block text-sm font-medium text-black mb-2">
                                    Quantity
                                </label>
                                <div class="flex items-center space-x-3">
                                    <button type="button" 
                                            onclick="decreaseQuantity()"
                                            class="inline-flex items-center justify-center w-10 h-10 bg-gray-2 border border-stroke rounded-lg hover:bg-stroke transition-colors duration-200">
                                        <svg class="w-4 h-4 text-black" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"/>
                                        </svg>
                                    </button>
                                    
                                    <input type="number" 
                                           id="quantity" 
                                           min="1" 
                                           max="<?= $totalStock ?>" 
                                           value="1"
                                           class="w-20 text-center border border-stroke rounded-lg py-2 focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary">
                                    
                                    <button type="button" 
                                            onclick="increaseQuantity()"
                                            class="inline-flex items-center justify-center w-10 h-10 bg-gray-2 border border-stroke rounded-lg hover:bg-stroke transition-colors duration-200">
                                        <svg class="w-4 h-4 text-black" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Action Buttons -->
                        <div class="flex flex-col gap-4">
                            <div class="flex flex-col sm:flex-row gap-3">
                                <?php if ($totalStock > 0): ?>
                                    <!-- Buy Now Button -->
                                    <button type="button" 
                                            onclick="buyNow(<?= $product['id'] ?>)"
                                            class="flex-1 py-4 px-6 bg-meta-6 text-white font-semibold rounded-xl hover:bg-meta-6/90 focus:ring-4 focus:ring-meta-6/20 transition-all duration-200 flex items-center justify-center">
                                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                        </svg>
                                        Buy Now
                                    </button>
                                    
                                    <!-- Add to Cart Button -->
                                    <button type="button" 
                                            onclick="addToCartWithQuantity()"
                                            class="flex-1 py-4 px-6 bg-primary text-white font-semibold rounded-xl hover:bg-primary/90 focus:ring-4 focus:ring-primary/20 transition-all duration-200 flex items-center justify-center">
                                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m-.4-1H2m5.4 13a2 2 0 11-4 0 2 2 0 014 0zm10 0a2 2 0 11-4 0 2 2 0 014 0z"/>
                                        </svg>
                                        Add to Cart
                                    </button>
                                <?php else: ?>
                                    <!-- Pre-Order Button -->
                                    <button type="button" 
                                            onclick="addToPreOrder(<?= $product['id'] ?>)"
                                            class="flex-1 py-4 px-6 bg-orange-500 text-white font-semibold rounded-xl hover:bg-orange-600 focus:ring-4 focus:ring-orange-500/20 transition-all duration-200 flex items-center justify-center">
                                        <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5-5-5h5v-13z"/>
                                        </svg>
                                        Pre-Order
                                    </button>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Quick View Cart Button -->
                            <button type="button" 
                                    onclick="toggleCartModal()"
                                    class="w-full py-3 px-6 bg-white border border-stroke text-black font-medium rounded-xl hover:bg-gray-2 transition-colors duration-200 flex items-center justify-center">
                                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                View Cart
                                <span id="detail-cart-badge" 
                                      class="<?= (session()->get('cart_count') ?? 0) > 0 ? '' : 'hidden' ?> ml-2 px-2 py-1 bg-primary text-white rounded-full text-xs font-bold">
                                    <?= session()->get('cart_count') ?? 0 ?>
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Related Products Section -->
        <?php if (!empty($relatedProducts)): ?>
            <div class="mt-16">
                <div class="text-center mb-8">
                    <h2 class="text-title-lg font-bold text-black">Related Products</h2>
                    <p class="mt-2 text-bodydark">You might also like these items</p>
                </div>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    <?php foreach ($relatedProducts as $relatedProduct): ?>
                        <?php
                        // Calculate stock for related product similar to main products page
                        // Products WITH variations: use variation_total_stock if available, otherwise sum option stocks
                        // Products WITHOUT variations: use base stock
                        $relatedStock = 0;
                        
                        if (isset($relatedProduct['variation_total_stock'])) {
                            // Pre-calculated variation stock from controller
                            $relatedStock = (int)$relatedProduct['variation_total_stock'];
                        } elseif (isset($relatedProduct['variation_count']) && $relatedProduct['variation_count'] > 0) {
                            // Has variations but need to calculate - fallback to base stock
                            // Note: Ideally controller should provide variation_total_stock
                            $relatedStock = (int)($relatedProduct['stock'] ?? 0);
                        } else {
                            // No variations, use base stock
                            $relatedStock = (int)($relatedProduct['stock'] ?? 0);
                        }
                        ?>
                        <!-- Related Product Card -->
                        <div class="group bg-white border border-stroke shadow-card rounded-xl overflow-hidden hover:shadow-6 transition-all duration-300">
                            
                            <!-- Product Image -->
                            <div class="relative aspect-w-1 aspect-h-1 bg-gray-2 overflow-hidden">
                                <img src="<?= getProductImageUrl($relatedProduct['image'] ?? null) ?>" 
                                     alt="<?= esc($relatedProduct['name']) ?>"
                                     class="w-full h-48 object-cover group-hover:scale-105 transition-transform duration-300"
                                     loading="lazy"
                                     onerror="handleImageError(this)">
                                
                                <!-- Stock Indicator Badge -->
                                <?php if ($relatedStock <= 0): ?>
                                    <div class="absolute top-3 right-3">
                                        <span class="bg-red-500 text-white px-2 py-1 rounded-full text-xs font-medium">Out of Stock</span>
                                    </div>
                                <?php elseif ($relatedStock <= 5): ?>
                                    <div class="absolute top-3 right-3">
                                        <span class="bg-orange-500 text-white px-2 py-1 rounded-full text-xs font-medium">Low Stock</span>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Quick Action Overlay -->
                                <div class="absolute inset-0 bg-black bg-opacity-30 opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-center justify-center">
                                    <a href="<?= base_url('/student/products/' . $relatedProduct['id']) ?>" 
                                       class="bg-white text-black px-4 py-2 rounded-lg font-medium hover:bg-gray-2 transition-colors duration-200">
                                        View Details
                                    </a>
                                </div>
                            </div>
                            
                            <!-- Product Content -->
                            <div class="p-4">
                                <h3 class="font-semibold text-black group-hover:text-primary transition-colors duration-200 line-clamp-2 text-sm mb-2">
                                    <?= esc($relatedProduct['name']) ?>
                                </h3>
                                
                                <div class="flex justify-between items-center">
                                    <span class="text-primary font-bold">
                                        ₱<?= number_format($relatedProduct['price'], 2) ?>
                                    </span>
                                    
                                    <?php if ($relatedStock > 0): ?>
                                        <div class="text-right">
                                            <div class="font-bold text-meta-3"><?= $relatedStock ?></div>
                                            <div class="text-xs text-bodydark">in stock</div>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-xs text-meta-1 font-medium">
                                            Out of stock
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- View All Products Button -->
                <div class="mt-8 text-center">
                    <a href="<?= base_url('/student/products') ?>" 
                       class="inline-flex items-center px-6 py-3 bg-white border border-stroke text-black font-medium rounded-xl hover:bg-gray-2 transition-colors duration-200">
                        View All Products
                        <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Image Gallery Modal -->
<div id="image-modal" class="fixed inset-0 z-999 hidden bg-black bg-opacity-90 flex items-center justify-center p-4">
    <div class="relative max-w-5xl max-h-full w-full">
        <!-- Close Button -->
        <button type="button" 
                onclick="closeImageModal()"
                class="absolute top-4 right-4 z-10 bg-black bg-opacity-50 text-white p-3 rounded-full hover:bg-opacity-75 transition-all duration-200">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </button>
        
        <!-- Navigation Arrows -->
        <button type="button" 
                id="modal-prev-image" 
                class="absolute left-4 top-1/2 transform -translate-y-1/2 bg-black bg-opacity-50 text-white p-3 rounded-full hover:bg-opacity-75 transition-all duration-200 hidden"
                onclick="navigateModalImage(-1)">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
            </svg>
        </button>
        
        <button type="button" 
                id="modal-next-image" 
                class="absolute right-4 top-1/2 transform -translate-y-1/2 bg-black bg-opacity-50 text-white p-3 rounded-full hover:bg-opacity-75 transition-all duration-200 hidden"
                onclick="navigateModalImage(1)">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
            </svg>
        </button>
        
        <!-- Modal Image -->
        <img id="modal-image" 
             src="" 
             alt="Product Image" 
             class="w-full h-full object-contain max-h-screen">
        
        <!-- Image Info -->
        <div class="absolute bottom-4 left-1/2 transform -translate-x-1/2 bg-black bg-opacity-50 text-white px-4 py-2 rounded-full text-sm font-medium">
            <span id="modal-image-counter">
                <span id="modal-current-index">1</span> / <span id="modal-total-images">1</span>
            </span>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
// APP_CONFIG already defined in main_layout.php with full authentication state
// Use fallback pattern to avoid overwriting existing config
window.APP_CONFIG = window.APP_CONFIG || {
    baseUrl: '<?= base_url() ?>',
    isStudent: false,
    studentId: null
};

console.log('🛍️ [PRODUCT-DETAIL] Product detail page loaded');

// ========================
// PRODUCT VARIATIONS MANAGEMENT
// ========================

// Product and variations data
const PRODUCT_DATA = {
    id: <?= $product['id'] ?>,
    basePrice: <?= $product['price'] ?>,
    stock: <?= $product['stock'] ?>,
    variations: <?= json_encode($variations ?? []) ?>
};

// Calculate lowest variation price for initial display
function getLowestVariationPrice() {
    if (!PRODUCT_DATA.variations || PRODUCT_DATA.variations.length === 0) {
        return PRODUCT_DATA.basePrice;
    }
    
    let lowestPrice = null;
    
    PRODUCT_DATA.variations.forEach(variation => {
        if (variation.options && variation.options.length > 0) {
            variation.options.forEach(option => {
                const priceAdjustment = parseFloat(option.price_adjustment || 0);
                // If price_adjustment is 0, use base price; otherwise use the adjustment as absolute price
                const finalPrice = priceAdjustment > 0 ? priceAdjustment : PRODUCT_DATA.basePrice;
                
                if (lowestPrice === null || finalPrice < lowestPrice) {
                    lowestPrice = finalPrice;
                }
            });
        }
    });
    
    // If no variations found, return base price
    return lowestPrice !== null ? lowestPrice : PRODUCT_DATA.basePrice;
}

// Selected variations state
let selectedVariations = {};

// Initialize variation system
function initializeVariations() {
    console.log('🎛️ [VARIATIONS] Initializing product variations');
    
    // Display lowest variation price initially
    const lowestPrice = getLowestVariationPrice();
    updatePriceDisplay(lowestPrice, true);
    
    // When product has variations, hide stock info until variation is selected
    // Base stock is DISABLED when variations exist
    const stockInfo = document.getElementById('stock-info');
    if (stockInfo) {
        stockInfo.innerHTML = `
            <div class="flex items-center text-bodydark">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span class="font-medium">Select options to see stock availability</span>
            </div>
        `;
    }
    
    // Disable quantity input until variation is selected
    const quantityInput = document.getElementById('quantity');
    if (quantityInput) {
        quantityInput.disabled = true;
        quantityInput.value = 1;
    }
    
    // Disable buttons until variation is selected
    const buyNowBtn = document.querySelector('button[onclick*="buyNow"]');
    const addToCartBtn = document.querySelector('button[onclick*="addToCartWithQuantity"]');
    
    if (buyNowBtn) {
        buyNowBtn.disabled = true;
        buyNowBtn.classList.add('opacity-50', 'cursor-not-allowed');
        buyNowBtn.title = 'Please select all options first';
    }
    
    if (addToCartBtn) {
        addToCartBtn.disabled = true;
        addToCartBtn.classList.add('opacity-50', 'cursor-not-allowed');
        addToCartBtn.title = 'Please select all options first';
    }
    
    // Bind variation change events
    document.querySelectorAll('.variation-input').forEach(input => {
        input.addEventListener('change', handleVariationChange);
    });
    
    console.log('✅ [VARIATIONS] Variations initialized. Stock display DISABLED until options selected.');
}

// Handle variation selection change
function handleVariationChange(event) {
    const input = event.target;
    const variationId = input.name.replace('variation_', '');
    const optionId = input.value;
    const optionName = input.dataset.optionName;
    const priceAdjustment = parseFloat(input.dataset.priceAdjustment || 0);
    const stockAdjustment = parseInt(input.dataset.stock || 0);
    
    console.log('🎛️ [VARIATIONS] Selected:', {
        variationId,
        optionId,
        optionName,
        priceAdjustment,
        stockAdjustment
    });
    
    // Update selected variations
    selectedVariations[variationId] = {
        optionId: optionId,
        optionName: optionName,
        priceAdjustment: priceAdjustment,
        stockAdjustment: stockAdjustment
    };
    
    // Update visual selection
    updateVariationVisuals(input);
    
    // Calculate and update price using ABSOLUTE pricing logic
    const finalPrice = priceAdjustment > 0 ? priceAdjustment : PRODUCT_DATA.basePrice;
    updatePriceDisplay(finalPrice, false);
    
    // IMMEDIATELY update stock display with the option's stock
    updateStockDisplay(stockAdjustment);
    
    // Store available stock for validation
    selectedVariations._availableStock = stockAdjustment;
    
    // Check if all variations are selected
    const allSelected = Object.keys(selectedVariations).filter(k => k !== '_availableStock').length === PRODUCT_DATA.variations.length;
    
    // Get button references
    const buyNowBtn = document.querySelector('button[onclick*="buyNow"]');
    const addToCartBtn = document.querySelector('button[onclick*="addToCartWithQuantity"]');
    
    if (allSelected) {
        if (stockAdjustment > 0) {
            // IN STOCK: Enable buttons
            if (buyNowBtn) {
                buyNowBtn.disabled = false;
                buyNowBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                buyNowBtn.classList.add('bg-meta-6', 'hover:bg-meta-6/90');
                buyNowBtn.style.cssText = ''; // Clear inline styles
                buyNowBtn.title = '';
                buyNowBtn.innerHTML = `
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                    Buy Now
                `;
            }
            
            if (addToCartBtn) {
                addToCartBtn.disabled = false;
                addToCartBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                addToCartBtn.classList.add('bg-primary', 'hover:bg-primary/90');
                addToCartBtn.style.cssText = ''; // Clear inline styles
                addToCartBtn.title = '';
                addToCartBtn.innerHTML = `
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                    Add to Cart
                `;
            }
            
            // Enable quantity input and reset to 1 with proper validation
            const quantityInput = document.getElementById('quantity');
            if (quantityInput) {
                quantityInput.disabled = false;
                quantityInput.max = stockAdjustment;
                
                // CRITICAL FIX: Always reset quantity to 1 when variation changes
                quantityInput.value = 1;
                
                console.log('🔄 [QUANTITY] Reset to 1 due to variation change. New max:', stockAdjustment);
            }
            
            console.log(`📦 Stock updated immediately: ${stockAdjustment} available for ${optionName}`);
        } else {
            // OUT OF STOCK: Disable buttons and show "Out of Stock" state
            if (buyNowBtn) {
                buyNowBtn.disabled = true;
                buyNowBtn.classList.remove('opacity-50', 'bg-meta-6', 'hover:bg-meta-6/90');
                buyNowBtn.classList.add('cursor-not-allowed');
                // Force visibility with inline styles (override any CSS that hides disabled buttons)
                buyNowBtn.style.cssText = 'opacity: 1 !important; visibility: visible !important; display: flex !important; background-color: #9ca3af !important;';
                buyNowBtn.title = 'This option is out of stock';
                buyNowBtn.innerHTML = `
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    Out of Stock
                `;
            }
            
            if (addToCartBtn) {
                addToCartBtn.disabled = true;
                addToCartBtn.classList.remove('opacity-50', 'bg-primary', 'hover:bg-primary/90');
                addToCartBtn.classList.add('cursor-not-allowed');
                // Force visibility with inline styles
                addToCartBtn.style.cssText = 'opacity: 1 !important; visibility: visible !important; display: flex !important; background-color: #9ca3af !important;';
                addToCartBtn.title = 'This option is out of stock';
                addToCartBtn.innerHTML = `
                    <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    Out of Stock
                `;
            }
            
            // Disable quantity input
            const quantityInput = document.getElementById('quantity');
            if (quantityInput) {
                quantityInput.disabled = true;
                quantityInput.value = 0;
            }
            
            console.log(`❌ [STOCK] Selected option "${optionName}" is OUT OF STOCK (stock: ${stockAdjustment})`);
        }
    } else {
        // Show partial selection message
        const stockInfo = document.getElementById('stock-info');
        if (stockInfo) {
            const selectedCount = Object.keys(selectedVariations).filter(k => k !== '_availableStock').length;
            const totalCount = PRODUCT_DATA.variations.length;
            stockInfo.innerHTML = `
                <div class="flex items-center text-bodydark">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span class="font-medium">${selectedCount} of ${totalCount} options selected. Select all to continue.</span>
                </div>
            `;
        }
    }
    
    // Hide error message if all required variations are selected
    if (validateVariations()) {
        hideVariationError();
    }
}

/**
 * Update price display with variation pricing
 */
function updatePriceDisplay(price, isLowest = false) {
    const displayPriceEl = document.getElementById('display-price');
    if (displayPriceEl) {
        displayPriceEl.textContent = '₱' + price.toFixed(2);
        
        // Add subtle indicator if showing lowest price
        if (isLowest && price !== PRODUCT_DATA.basePrice) {
            const priceContainer = displayPriceEl.parentElement;
            let hintEl = priceContainer.querySelector('.price-hint');
            if (!hintEl) {
                hintEl = document.createElement('span');
                hintEl.className = 'price-hint text-sm text-bodydark ml-2';
                priceContainer.appendChild(hintEl);
            }
            hintEl.textContent = '(from)';
        } else {
            // Remove hint if exists
            const hintEl = displayPriceEl.parentElement.querySelector('.price-hint');
            if (hintEl) hintEl.remove();
        }
    }
}

/**
 * Update stock display and quantity input max
 */
function updateStockDisplay(availableStock) {
    const stockInfo = document.getElementById('stock-info');
    const quantityInput = document.getElementById('quantity');
    
    if (!stockInfo) {
        console.warn('Stock info container not found');
        return;
    }
    
    // Update stock display text and color
    const stockDiv = stockInfo.querySelector('div');
    if (stockDiv) {
        if (availableStock <= 0) {
            stockDiv.className = 'flex items-center text-meta-1';
            stockDiv.innerHTML = `
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
                <span class="font-medium">Out of stock</span>
            `;
        } else if (availableStock <= 5) {
            stockDiv.className = 'flex items-center text-meta-6'; // Orange for low stock
            stockDiv.innerHTML = `
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
                <span class="font-medium">Only ${availableStock} left in stock</span>
            `;
        } else {
            stockDiv.className = 'flex items-center text-meta-3'; // Green for available
            stockDiv.innerHTML = `
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                <span class="font-medium">${availableStock} in stock</span>
            `;
        }
    }
    
    // Update quantity input max attribute
    if (quantityInput) {
        quantityInput.max = availableStock;
        
        // Adjust current value if it exceeds new max
        const currentValue = parseInt(quantityInput.value) || 1;
        if (currentValue > availableStock) {
            quantityInput.value = Math.max(1, availableStock);
        }
        
        // Disable input if out of stock
        quantityInput.disabled = availableStock <= 0;
    }
    
    // Update Add to Cart button state
    const addToCartBtn = document.querySelector('button[onclick*="addToCartWithQuantity"]');
    if (addToCartBtn) {
        if (availableStock <= 0) {
            addToCartBtn.disabled = true;
            addToCartBtn.classList.add('opacity-50', 'cursor-not-allowed');
            addToCartBtn.textContent = 'Out of Stock';
        } else {
            addToCartBtn.disabled = false;
            addToCartBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            addToCartBtn.innerHTML = `
                <svg class="w-5 h-5 mr-2 inline-block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path>
                </svg>
                Add to Cart
            `;
        }
    }
}

/**
 * Fetch variation-specific stock from backend
 */
async function fetchVariationStock(productId, selectedVariations) {
    try {
        // Convert selectedVariations object to array format
        const variationsArray = Object.entries(selectedVariations)
            .filter(([key]) => key !== '_availableStock') // Exclude stored stock
            .map(([variationId, data]) => ({
                variation_id: parseInt(variationId),
                option_id: parseInt(data.optionId),
                option_name: data.optionName
            }));
        
        const response = await fetch(`${window.APP_CONFIG?.baseUrl || ''}/api/products/${productId}/stock`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                selected_variations: variationsArray
            })
        });
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }
        
        const data = await response.json();
        
        if (data.success) {
            return parseInt(data.available_stock);
        } else {
            console.warn('Stock API returned error:', data.message);
            return PRODUCT_DATA.stock;
        }
    } catch (error) {
        console.error('Failed to fetch variation stock:', error);
        return PRODUCT_DATA.stock; // Fallback to base stock
    }
}

// Update visual selection state
function updateVariationVisuals(selectedInput) {
    const variationGroup = selectedInput.closest('.variation-group');
    
    // Reset all options in this variation group
    variationGroup.querySelectorAll('.variation-card').forEach(card => {
        card.classList.remove('border-primary', 'bg-primary/5');
        card.classList.add('border-stroke');
        
        const check = card.querySelector('.variation-check div');
        if (check) {
            check.classList.remove('opacity-100');
            check.classList.add('opacity-0');
        }
    });
    
    // Highlight selected option
    const selectedCard = selectedInput.closest('.variation-option').querySelector('.variation-card');
    selectedCard.classList.remove('border-stroke');
    selectedCard.classList.add('border-primary', 'bg-primary/5');
    
    const selectedCheck = selectedCard.querySelector('.variation-check div');
    if (selectedCheck) {
        selectedCheck.classList.remove('opacity-0');
        selectedCheck.classList.add('opacity-100');
    }
}

// Get selected variations data for cart/checkout
function getSelectedVariationsData() {
    if (Object.keys(selectedVariations).length === 0) {
        return null;
    }
    
    return {
        variations: selectedVariations
    };
}

// Validate that all variations are selected (auto-required if variations exist)
function validateVariations() {
    // If product has ANY variations, ALL must be selected
    const allVariationGroups = document.querySelectorAll('.variation-group');
    
    // If no variations exist, validation passes
    if (allVariationGroups.length === 0) {
        return true;
    }
    
    // Check that EVERY variation has a selection
    for (let group of allVariationGroups) {
        const variationId = group.dataset.variationId;
        if (!selectedVariations[variationId]) {
            console.log('⚠️ [VALIDATION] Variation not selected:', variationId, group.querySelector('label').textContent.trim());
            return false;
        }
    }
    
    console.log('✅ [VALIDATION] All variations selected:', selectedVariations);
    return true;
}

// Show variation error
function showVariationError(message) {
    const errorEl = document.getElementById('variation-error');
    const messageEl = document.getElementById('variation-error-message');
    
    if (errorEl && messageEl) {
        messageEl.textContent = message;
        errorEl.classList.remove('hidden');
        
        // Scroll to error
        errorEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
}

// Hide variation error
function hideVariationError() {
    const errorEl = document.getElementById('variation-error');
    if (errorEl) {
        errorEl.classList.add('hidden');
    }
}

// Image Gallery Configuration
const ImageGallery = {
    images: [],
    currentIndex: 0,
    
    init() {
        console.log('🖼️ [IMAGE-GALLERY] Initializing image gallery');
        this.loadProductImages();
        this.bindEvents();
    },
    
    loadProductImages() {
        // Get product images from PHP data
        const productData = {
            id: <?= $product['id'] ?>,
            name: <?= json_encode($product['name']) ?>,
            mainImage: <?= json_encode(getProductImageUrl($product['image'] ?? null)) ?>,
            additionalImages: <?= !empty($product['images']) ? json_encode($product['images']) : 'null' ?>
        };
        
        console.log('📊 [IMAGE-GALLERY] Product data:', productData);
        
        // Start with main image
        this.images = [{
            url: productData.mainImage,
            alt: productData.name + ' - Main Image'
        }];
        
        // Add additional images if they exist and are valid
        if (productData.additionalImages && 
            productData.additionalImages !== null && 
            productData.additionalImages !== 'null' && 
            productData.additionalImages !== '' &&
            typeof productData.additionalImages !== 'undefined') {
            
            let additionalImages = [];
            
            try {
                // Try to parse as JSON array
                if (typeof productData.additionalImages === 'string') {
                    const parsed = JSON.parse(productData.additionalImages);
                    if (Array.isArray(parsed)) {
                        additionalImages = parsed;
                    }
                } else if (Array.isArray(productData.additionalImages)) {
                    additionalImages = productData.additionalImages;
                }
            } catch (e) {
                console.warn('⚠️ [IMAGE-GALLERY] Failed to parse additional images:', e);
            }
            
            // Only add valid images (filter out empty, null, or invalid entries)
            additionalImages.forEach((image, index) => {
                if (image && 
                    typeof image === 'string' && 
                    image.trim() !== '' && 
                    image !== 'None' && 
                    image !== 'null' &&
                    image !== 'undefined') {
                    
                    let imageUrl = image.trim();
                    
                    // If it's just a filename, construct the full URL
                    if (!imageUrl.startsWith('http') && !imageUrl.startsWith('/')) {
                        imageUrl = (window.APP_CONFIG?.baseUrl || '') + '/uploads/products/' + imageUrl;
                    }
                    
                    this.images.push({
                        url: imageUrl,
                        alt: productData.name + ' - Image ' + (index + 2)
                    });
                }
            });
        }
        
        console.log('🖼️ [IMAGE-GALLERY] Loaded images:', this.images);
        
        // Update UI if we have multiple images
        
        console.log('📊 [IMAGE-GALLERY] Total images loaded:', this.images.length);
        console.log('📊 [IMAGE-GALLERY] Images:', this.images);
        
        // Only show gallery controls and thumbnails if we have MORE than 1 image
        if (this.images.length > 1) {
            this.showGalleryControls();
            this.createThumbnails();
        } else {
            console.log('📊 [IMAGE-GALLERY] Only 1 image, hiding gallery controls');
            // Ensure gallery controls are hidden for single images
            document.getElementById('prev-image')?.classList.add('hidden');
            document.getElementById('next-image')?.classList.add('hidden');
            document.getElementById('image-counter')?.classList.add('hidden');
            document.getElementById('thumbnail-gallery')?.classList.add('hidden');
        }
        
        this.updateImageCounter();
    },    showGalleryControls() {
        // Show navigation arrows
        document.getElementById('prev-image')?.classList.remove('hidden');
        document.getElementById('next-image')?.classList.remove('hidden');
        
        // Show image counter
        document.getElementById('image-counter')?.classList.remove('hidden');
        
        // Show modal navigation
        document.getElementById('modal-prev-image')?.classList.remove('hidden');
        document.getElementById('modal-next-image')?.classList.remove('hidden');
    },
    
    createThumbnails() {
        const gallery = document.getElementById('thumbnail-gallery');
        const container = gallery?.querySelector('div');
        
        // Clear existing thumbnails
        container.innerHTML = '';
        
        // Create thumbnail for each image
        this.images.forEach((image, index) => {
            const thumbnail = document.createElement('div');
            thumbnail.className = `flex-shrink-0 w-16 h-16 bg-gray-2 border-2 rounded-lg overflow-hidden cursor-pointer transition-all duration-200 ${
                index === 0 ? 'border-primary' : 'border-stroke hover:border-primary'
            }`;
            thumbnail.onclick = () => this.selectImage(index);
            
            const img = document.createElement('img');
            img.src = image.url;
            img.alt = image.alt;
            img.className = 'w-full h-full object-cover';
            img.onerror = () => this.handleThumbnailError(img);
            
            thumbnail.appendChild(img);
            container.appendChild(thumbnail);
        });
        
        // Show the gallery
        gallery.classList.remove('hidden');
        
        console.log('🖼️ [IMAGE-GALLERY] Created', this.images.length, 'thumbnails');
    },
    
    selectImage(index) {
        if (index < 0 || index >= this.images.length) return;
        
        this.currentIndex = index;
        this.updateMainImage();
        this.updateThumbnailSelection();
        this.updateImageCounter();
        
        console.log('🖼️ [IMAGE-GALLERY] Selected image', index + 1, 'of', this.images.length);
    },
    
    updateMainImage() {
        const mainImage = document.getElementById('main-product-image');
        if (mainImage && this.images[this.currentIndex]) {
            mainImage.src = this.images[this.currentIndex].url;
            mainImage.alt = this.images[this.currentIndex].alt;
        }
    },
    
    updateThumbnailSelection() {
        const thumbnails = document.querySelectorAll('#thumbnail-gallery .flex-shrink-0');
        thumbnails.forEach((thumbnail, index) => {
            if (index === this.currentIndex) {
                thumbnail.classList.remove('border-stroke');
                thumbnail.classList.add('border-primary');
            } else {
                thumbnail.classList.remove('border-primary');
                thumbnail.classList.add('border-stroke');
            }
        });
    },
    
    updateImageCounter() {
        // Update main counter
        const currentSpan = document.getElementById('current-image-index');
        const totalSpan = document.getElementById('total-images');
        
        if (currentSpan) currentSpan.textContent = this.currentIndex + 1;
        if (totalSpan) totalSpan.textContent = this.images.length;
        
        // Update modal counter
        const modalCurrentSpan = document.getElementById('modal-current-index');
        const modalTotalSpan = document.getElementById('modal-total-images');
        
        if (modalCurrentSpan) modalCurrentSpan.textContent = this.currentIndex + 1;
        if (modalTotalSpan) modalTotalSpan.textContent = this.images.length;
    },
    
    navigateImage(direction) {
        let newIndex = this.currentIndex + direction;
        
        // Wrap around
        if (newIndex < 0) newIndex = this.images.length - 1;
        if (newIndex >= this.images.length) newIndex = 0;
        
        this.selectImage(newIndex);
    },
    
    openModal() {
        const modal = document.getElementById('image-modal');
        const modalImage = document.getElementById('modal-image');
        
        if (modal && modalImage && this.images[this.currentIndex]) {
            modalImage.src = this.images[this.currentIndex].url;
            modalImage.alt = this.images[this.currentIndex].alt;
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            
            console.log('🔍 [IMAGE-GALLERY] Opened modal for image', this.currentIndex + 1);
        }
    },
    
    closeModal() {
        const modal = document.getElementById('image-modal');
        if (modal) {
            modal.classList.add('hidden');
            document.body.style.overflow = 'auto';
            
            console.log('🔍 [IMAGE-GALLERY] Closed modal');
        }
    },
    
    navigateModalImage(direction) {
        this.navigateImage(direction);
        
        // Update modal image
        const modalImage = document.getElementById('modal-image');
        if (modalImage && this.images[this.currentIndex]) {
            modalImage.src = this.images[this.currentIndex].url;
            modalImage.alt = this.images[this.currentIndex].alt;
        }
    },
    
    handleThumbnailError(img) {
        console.log('🖼️ [IMAGE-GALLERY] Thumbnail error:', img.src);
        img.src = '<?= base_url("images/branding/paxs-logo.png") ?>';
        img.onerror = null;
    },
    
    bindEvents() {
        // Close modal when clicking outside the image
        const modal = document.getElementById('image-modal');
        if (modal) {
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    ImageGallery.closeModal();
                }
            });
        }
        
        // Keyboard navigation for modal
        document.addEventListener('keydown', function(e) {
            const modal = document.getElementById('image-modal');
            if (modal && !modal.classList.contains('hidden')) {
                switch(e.key) {
                    case 'Escape':
                        ImageGallery.closeModal();
                        break;
                    case 'ArrowLeft':
                        ImageGallery.navigateModalImage(-1);
                        break;
                    case 'ArrowRight':
                        ImageGallery.navigateModalImage(1);
                        break;
                }
            }
        });
        
        console.log('🖼️ [IMAGE-GALLERY] Events bound');
    }
};

// Calculate maximum available stock for validation
let maxStock = <?= $totalStock ?>;

// Update maxStock when variations are selected
if (typeof selectedVariations !== 'undefined' && selectedVariations._availableStock !== undefined) {
    maxStock = selectedVariations._availableStock;
}

// Product Image Error Handling
function handleImageError(img) {
    console.log('🖼️ [PRODUCT-DETAIL] Image error:', img.src);
    img.src = '<?= base_url("images/branding/paxs-logo.png") ?>';
    img.onerror = null;
}

// Quantity control functions
function increaseQuantity() {
    const input = document.getElementById('quantity');
    if (!input) return;
    
    const currentValue = parseInt(input.value) || 1;
    const maxValue = parseInt(input.max) || maxStock;
    
    if (currentValue < maxValue) {
        input.value = currentValue + 1;
        console.log('➕ [QUANTITY] Increased to:', currentValue + 1);
    }
}

function decreaseQuantity() {
    const input = document.getElementById('quantity');
    if (!input) return;
    
    const currentValue = parseInt(input.value) || 1;
    
    if (currentValue > 1) {
        input.value = currentValue - 1;
        console.log('➖ [QUANTITY] Decreased to:', currentValue - 1);
    }
}

// Cart Functions
function addToCart() {
    addToCartWithQuantity(1);
}

async function addToCartWithQuantity(quantity = null) {
    // Check if user is logged in (for public product view)
    <?php if (isset($isPublicView) && $isPublicView && (!isset($isLoggedIn) || !$isLoggedIn)): ?>
    // Redirect to login page
    window.location.href = '<?= base_url('/login') ?>?redirect=<?= urlencode(current_url()) ?>';
    return;
    <?php endif; ?>
    
    // Get quantity from input or parameter with enhanced debugging
    const quantityInput = document.getElementById('quantity');
    const inputValue = quantityInput ? parseInt(quantityInput.value) : null;
    const parameterValue = quantity;
    const qty = quantity || inputValue || 1;
    
    console.log('📋 [CART] Quantity resolution debug:', {
        parameterPassed: parameterValue,
        inputFieldValue: inputValue,
        inputFieldRaw: quantityInput ? quantityInput.value : 'NO_INPUT',
        finalQuantity: qty,
        inputDisabled: quantityInput ? quantityInput.disabled : 'NO_INPUT',
        inputMax: quantityInput ? quantityInput.max : 'NO_INPUT'
    });
    
    // Get current max stock (prioritize variation stock over base stock)
    let currentMaxStock;
    if (selectedVariations && selectedVariations._availableStock !== undefined) {
        currentMaxStock = selectedVariations._availableStock;
    } else {
        currentMaxStock = <?= $totalStock ?>;
    }
    
    console.log('📋 [CART] Stock validation:', {
        requestedQty: qty,
        variationStock: selectedVariations._availableStock,
        baseStock: <?= $totalStock ?>,
        finalMaxStock: currentMaxStock
    });
    
        // Enhanced quantity validation
        if (qty < 1) {
            console.warn('⚠️ [CART] Invalid quantity:', qty);
            // Reset to minimum
            const quantityInput = document.getElementById('quantity');
            if (quantityInput) {
                quantityInput.value = 1;
            }
            return;
        }
        
        if (qty > currentMaxStock) {
            console.warn('⚠️ [CART] Quantity exceeds stock:', qty, '>', currentMaxStock);
            // Reset to max available
            const quantityInput = document.getElementById('quantity');
            if (quantityInput) {
                quantityInput.value = Math.min(currentMaxStock, 1);
            }
            return;
        }
    
    // Validate variations if product has them
    if (PRODUCT_DATA.variations && PRODUCT_DATA.variations.length > 0) {
        if (!validateVariations()) {
            showVariationError('Please select all product options before adding to cart');
            return;
        }
        
        // CRITICAL: Check if selected variation is out of stock
        const availableStock = selectedVariations._availableStock;
        if (availableStock === undefined || availableStock <= 0) {
            console.warn('⚠️ [CART] Selected variation is out of stock');
            showVariationError('This option is currently out of stock. Please select a different option.');
            return;
        }
    }
    
    console.log('🛒 [CART] Adding to cart:', {
        productId: PRODUCT_DATA.id,
        quantity: qty,
        selectedVariations: selectedVariations,
        maxStock: currentMaxStock
    });
    
    // Prepare cart data
    const cartData = {
        product_id: PRODUCT_DATA.id,
        quantity: qty
    };
    
    // Add variation data if variations are selected
    if (selectedVariations && Object.keys(selectedVariations).filter(k => k !== '_availableStock').length > 0) {
        // Convert selectedVariations to array format expected by API
        const variationsArray = Object.entries(selectedVariations)
            .filter(([key]) => key !== '_availableStock')
            .map(([variationId, data]) => ({
                variation_id: parseInt(variationId),
                option_id: parseInt(data.optionId),
                option_name: data.optionName
            }));
        
        cartData.selected_variations = variationsArray;
        
        // Add variation price adjustment if any
        const firstVariationKey = Object.keys(selectedVariations).filter(k => k !== '_availableStock')[0];
        const priceAdjustment = selectedVariations[firstVariationKey]?.priceAdjustment;
        // Calculate the same final price as displayed to user
        const calculatedFinalPrice = priceAdjustment > 0 ? priceAdjustment : PRODUCT_DATA.basePrice;
        if (calculatedFinalPrice > 0) {
            cartData.variation_price_adjustment = calculatedFinalPrice;
        }
        
        console.log('💰 [CART] Price calculation debug:', {
            rawPriceAdjustment: priceAdjustment,
            basePrice: PRODUCT_DATA.basePrice,
            calculatedFinalPrice: calculatedFinalPrice,
            sentToCart: cartData.variation_price_adjustment
        });
    }
    
    try {
        // Disable button to prevent double-clicks
        const addToCartBtn = document.querySelector('button[onclick*="addToCartWithQuantity"]');
        if (addToCartBtn) {
            addToCartBtn.disabled = true;
            addToCartBtn.innerHTML = '<span class="animate-spin">⏳</span> Adding...';
        }
        
        const response = await fetch(`${window.APP_CONFIG?.baseUrl || ''}/api/cart/add`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(cartData)
        });
        
        const result = await response.json();
        
        if (result.success) {
            // Update cart count in UI
            const cartBadges = document.querySelectorAll('[id*="cart-badge"], [id*="cart-count"]');
            cartBadges.forEach(badge => {
                if (badge) {
                    badge.textContent = result.cart_count;
                    badge.classList.remove('hidden');
                }
            });
            
            // Show success message with better UX
            const successMsg = '✅ Item added to cart successfully!';
            console.log('✅ [CART] Item added successfully:', result);
            
            // Create a temporary toast notification instead of alert
            const toast = document.createElement('div');
            toast.className = 'fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg z-50 transition-opacity duration-300';
            toast.textContent = successMsg;
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.style.opacity = '0';
                setTimeout(() => {
                    document.body.removeChild(toast);
                }, 300);
            }, 3000);
        } else {
            // Show error message with toast
            const errorMsg = '❌ ' + result.message;
            console.error('❌ [CART] Add to cart failed:', result);
            
            // Create error toast
            const toast = document.createElement('div');
            toast.className = 'fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded-lg shadow-lg z-50 transition-opacity duration-300';
            toast.textContent = errorMsg;
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.style.opacity = '0';
                setTimeout(() => {
                    document.body.removeChild(toast);
                }, 300);
            }, 4000);
        }
        
    } catch (error) {
        console.error('❌ [CART] Network error:', error);
        
        // Show network error toast
        const toast = document.createElement('div');
        toast.className = 'fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded-lg shadow-lg z-50 transition-opacity duration-300';
        toast.textContent = '❌ Failed to add item to cart. Please check your connection and try again.';
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => {
                document.body.removeChild(toast);
            }, 300);
        }, 4000);
    } finally {
        // Re-enable button
        const addToCartBtn = document.querySelector('button[onclick*="addToCartWithQuantity"]');
        if (addToCartBtn) {
            addToCartBtn.disabled = false;
            addToCartBtn.innerHTML = `
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path>
                </svg>
                Add to Cart
            `;
        }
    }
}

async function buyNow(productId = null) {
    // Check if user is logged in (for public product view)
    <?php if (isset($isPublicView) && $isPublicView && (!isset($isLoggedIn) || !$isLoggedIn)): ?>
    // Redirect to login page
    window.location.href = '<?= base_url('/login') ?>?redirect=<?= urlencode(current_url()) ?>';
    return;
    <?php endif; ?>
    
    const id = productId || PRODUCT_DATA.id;
    
    // Validate variations if product has them
    if (PRODUCT_DATA.variations && PRODUCT_DATA.variations.length > 0) {
        if (!validateVariations()) {
            showVariationError('Please select all product options before purchasing');
            return;
        }
        
        // CRITICAL: Check if selected variation is out of stock
        const availableStock = selectedVariations._availableStock;
        if (availableStock === undefined || availableStock <= 0) {
            console.warn('⚠️ [BUY-NOW] Selected variation is out of stock');
            showVariationError('This option is currently out of stock. Please select a different option.');
            return;
        }
    }
    
    console.log('💳 [BUY-NOW] Buying now:', {
        productId: id,
        selectedVariations: selectedVariations
    });
    
    // Get quantity
    const qty = parseInt(document.getElementById('quantity')?.value) || 1;
    
    try {
        // Disable button to prevent double-clicks
        const buyNowBtn = document.querySelector('button[onclick*="buyNow"]');
        if (buyNowBtn) {
            buyNowBtn.disabled = true;
            buyNowBtn.innerHTML = '<span class="animate-spin">⏳</span> Processing...';
        }
        
        // Build request data for API call
        const requestData = {
            product_id: id,
            quantity: qty
        };
        
        // Add variation data if variations are selected
        if (selectedVariations && Object.keys(selectedVariations).filter(k => k !== '_availableStock').length > 0) {
            // Convert selectedVariations to array format expected by API
            const variationsArray = Object.entries(selectedVariations)
                .filter(([key]) => key !== '_availableStock')
                .map(([variationId, data]) => ({
                    variation_id: parseInt(variationId),
                    option_id: parseInt(data.optionId),
                    option_name: data.optionName
                }));
            
            requestData.selected_variations = variationsArray;
            
            // Add variation price adjustment if any
            const firstVariationKey = Object.keys(selectedVariations).filter(k => k !== '_availableStock')[0];
            const priceAdjustment = selectedVariations[firstVariationKey]?.priceAdjustment;
            // Calculate the same final price as displayed to user
            const calculatedFinalPrice = priceAdjustment > 0 ? priceAdjustment : PRODUCT_DATA.basePrice;
            if (calculatedFinalPrice > 0) {
                requestData.variation_price_adjustment = calculatedFinalPrice;
            }
            
            console.log('💰 [BUY-NOW] Price calculation debug:', {
                rawPriceAdjustment: priceAdjustment,
                basePrice: PRODUCT_DATA.basePrice,
                calculatedFinalPrice: calculatedFinalPrice,
                sentToCheckout: calculatedFinalPrice
            });
        }
        
        console.log('📤 [BUY-NOW] Sending API request:', requestData);
        
        // Call the Buy Now API endpoint to store data in session
        const response = await fetch(`${window.APP_CONFIG?.baseUrl || ''}/student/checkout/buy-now`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(requestData)
        });
        
        const result = await response.json();
        console.log('📥 [BUY-NOW] API Response:', result);
        
        if (result.success && result.redirect_url) {
            // Redirect to the clean checkout URL
            console.log('✅ [BUY-NOW] Redirecting to:', result.redirect_url);
            window.location.href = result.redirect_url;
        } else {
            throw new Error(result.message || 'Failed to process buy now request');
        }
        
    } catch (error) {
        console.error('❌ [BUY-NOW] Error:', error);
        
        // Show error toast
        const toast = document.createElement('div');
        toast.className = 'fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded-lg shadow-lg z-50 transition-opacity duration-300';
        toast.textContent = '❌ ' + (error.message || 'Failed to process buy now. Please check your connection and try again.');
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => {
                document.body.removeChild(toast);
            }, 300);
        }, 4000);
        
        // Re-enable button
        const buyNowBtn = document.querySelector('button[onclick*="buyNow"]');
        if (buyNowBtn) {
            buyNowBtn.disabled = false;
            buyNowBtn.innerHTML = `
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                </svg>
                Buy Now
            `;
        }
    }
}

async function addToPreOrder(productId = null) {
    // Check if user is logged in (for public product view)
    <?php if (isset($isPublicView) && $isPublicView && (!isset($isLoggedIn) || !$isLoggedIn)): ?>
    // Redirect to login page
    window.location.href = '<?= base_url('/login') ?>?redirect=<?= urlencode(current_url()) ?>';
    return;
    <?php endif; ?>
    
    const id = productId || PRODUCT_DATA.id;
    
    console.log('📦 [PREORDER] Product:', id);
    
    if (!window.APP_CONFIG?.isStudent) {
        const toast = document.createElement('div');
        toast.className = 'fixed top-4 right-4 bg-orange-500 text-white px-6 py-3 rounded-lg shadow-lg z-50 transition-opacity duration-300';
        toast.textContent = 'Please log in to pre-order items';
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => {
                document.body.removeChild(toast);
                window.location.href = (window.APP_CONFIG?.baseUrl || '') + '/login';
            }, 300);
        }, 1500);
        return;
    }
    
    try {
        // Disable button to prevent double-clicks
        const preOrderBtn = document.querySelector('button[onclick*="addToPreOrder"]');
        if (preOrderBtn) {
            preOrderBtn.disabled = true;
            preOrderBtn.innerHTML = '<span class="animate-spin">⌛</span> Adding...';
        }
        
        // First, check if already in pre-orders
        const checkResponse = await fetch(`${window.APP_CONFIG.baseUrl}/student/pre-orders/check`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                product_ids: [id]
            })
        });
        
        const checkData = await checkResponse.json();
        
        if (checkData.success && checkData.results && checkData.results[id]) {
            // Already in pre-orders
            const toast = document.createElement('div');
            toast.className = 'fixed top-4 right-4 bg-blue-500 text-white px-6 py-3 rounded-lg shadow-lg z-50 transition-opacity duration-300';
            toast.textContent = 'This item is already in your pre-orders!';
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.style.opacity = '0';
                setTimeout(() => {
                    document.body.removeChild(toast);
                }, 300);
            }, 3000);
            return;
        }
        
        // Not in pre-orders, add it
        const addResponse = await fetch(`${window.APP_CONFIG.baseUrl}/student/pre-orders/add`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                product_id: id,
                quantity: 1
            })
        });
        
        const addData = await addResponse.json();
        
        if (addData.success) {
            const toast = document.createElement('div');
            toast.className = 'fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg z-50 transition-opacity duration-300';
            toast.textContent = addData.message || 'Added to pre-orders! You\'ll be notified when back in stock.';
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.style.opacity = '0';
                setTimeout(() => {
                    document.body.removeChild(toast);
                }, 300);
            }, 3000);
            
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
            const toast = document.createElement('div');
            toast.className = 'fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded-lg shadow-lg z-50 transition-opacity duration-300';
            toast.textContent = addData.message || 'Failed to add to pre-orders';
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.style.opacity = '0';
                setTimeout(() => {
                    document.body.removeChild(toast);
                }, 300);
            }, 4000);
        }
    } catch (error) {
        console.error('🚨 [PREORDER] Error:', error);
        const toast = document.createElement('div');
        toast.className = 'fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded-lg shadow-lg z-50 transition-opacity duration-300';
        toast.textContent = 'An error occurred. Please try again.';
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.style.opacity = '0';
            setTimeout(() => {
                document.body.removeChild(toast);
            }, 300);
        }, 4000);
    } finally {
        // Re-enable button
        const preOrderBtn = document.querySelector('button[onclick*="addToPreOrder"]');
        if (preOrderBtn) {
            preOrderBtn.disabled = false;
            preOrderBtn.innerHTML = `
                <svg class="w-5 h-5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5-5-5h5v-13z"/>
                </svg>
                Pre-Order
            `;
        }
    }
}

// Global image gallery functions
function navigateImage(direction) {
    if (ImageGallery && ImageGallery.navigateImage) {
        ImageGallery.navigateImage(direction);
    }
}

function navigateModalImage(direction) {
    if (ImageGallery && ImageGallery.navigateModalImage) {
        ImageGallery.navigateModalImage(direction);
    }
}

function openImageModal() {
    if (ImageGallery && ImageGallery.openModal) {
        ImageGallery.openModal();
    }
}

function closeImageModal() {
    if (ImageGallery && ImageGallery.closeModal) {
        ImageGallery.closeModal();
    }
}

// Expose critical functions globally immediately
window.increaseQuantity = increaseQuantity;
window.decreaseQuantity = decreaseQuantity;
window.addToCart = addToCart;
window.addToCartWithQuantity = addToCartWithQuantity;
window.buyNow = buyNow;
window.addToPreOrder = addToPreOrder;
window.handleImageError = handleImageError;
window.navigateImage = navigateImage;
window.navigateModalImage = navigateModalImage;
window.openImageModal = openImageModal;
window.closeImageModal = closeImageModal;

// Enhanced quantity input validation
function validateQuantityInput() {
    const quantityInput = document.getElementById('quantity');
    if (!quantityInput) return;
    
    const value = parseInt(quantityInput.value) || 1;
    const min = parseInt(quantityInput.min) || 1;
    const max = parseInt(quantityInput.max) || maxStock;
    
    if (value < min) {
        quantityInput.value = min;
        return false;
    }
    
    if (value > max) {
        quantityInput.value = max;
        alert(`Maximum quantity available: ${max}`);
        return false;
    }
    
    return true;
}

// Initialize page
document.addEventListener('DOMContentLoaded', function() {
    console.log('📄 [PRODUCT-DETAIL] Product detail page initialized');
    
    // Initialize image gallery
    ImageGallery.init();
    
    // Initialize variations system
    if (PRODUCT_DATA.variations && PRODUCT_DATA.variations.length > 0) {
        initializeVariations();
    }
    
    // Enhanced quantity input validation
    const quantityInput = document.getElementById('quantity');
    if (quantityInput) {
        // Prevent manual entry above stock limit
        quantityInput.addEventListener('input', function() {
            const value = parseInt(this.value) || 1;
            const min = parseInt(this.min) || 1;
            const max = parseInt(this.max) || <?= $totalStock ?>;
            
            // Get current max from variations if selected
            const currentMaxStock = selectedVariations._availableStock || <?= $totalStock ?>;
            const actualMax = Math.min(max, currentMaxStock);
            
            if (value < min) {
                this.value = min;
                console.log('⚠️ [QUANTITY] Value below minimum, set to:', min);
            } else if (value > actualMax) {
                this.value = actualMax;
                // Show toast notification instead of alert
                const toast = document.createElement('div');
                toast.className = 'fixed top-4 right-4 bg-orange-500 text-white px-4 py-2 rounded-lg shadow-lg z-50 transition-opacity duration-300';
                toast.textContent = 'Maximum quantity available: ' + actualMax;
                document.body.appendChild(toast);
                
                setTimeout(() => {
                    toast.style.opacity = '0';
                    setTimeout(() => {
                        document.body.removeChild(toast);
                    }, 300);
                }, 3000);
                
                console.log('⚠️ [QUANTITY] Value above maximum, set to:', actualMax);
            }
        });
        
        // Prevent typing invalid characters
        quantityInput.addEventListener('keypress', function(e) {
            // Only allow numbers
            if (!/[0-9]/.test(e.key) && !['Backspace', 'Delete', 'Tab', 'Enter'].includes(e.key)) {
                e.preventDefault();
            }
        });
        
        // Validate on blur (when user clicks away)
        quantityInput.addEventListener('blur', function() {
            const value = parseInt(this.value);
            if (isNaN(value) || value < 1) {
                this.value = 1;
                console.log('⚠️ [QUANTITY] Invalid value on blur, reset to 1');
            }
        });
        
        console.log('✅ [QUANTITY] Enhanced validation enabled');
    }
});

// Expose functions globally
window.addToCart = addToCart;
window.addToCartWithQuantity = addToCartWithQuantity;
window.buyNow = buyNow;
window.addToPreOrder = addToPreOrder;
window.increaseQuantity = increaseQuantity;
window.decreaseQuantity = decreaseQuantity;
window.handleImageError = handleImageError;
window.navigateImage = navigateImage;
window.navigateModalImage = navigateModalImage;
window.openImageModal = openImageModal;
window.closeImageModal = closeImageModal;
window.ImageGallery = ImageGallery;
window.validateVariations = validateVariations;
window.getSelectedVariationsData = getSelectedVariationsData;

console.log('✅ [PRODUCT-DETAIL] Product detail page ready with enhanced functionality');
</script>
<?= $this->endSection() ?>