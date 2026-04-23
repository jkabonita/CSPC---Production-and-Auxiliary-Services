<!-- Quick View Modal -->
<div id="quickViewModal" class="fixed inset-0 z-50 overflow-y-auto hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <!-- Background overlay -->
        <div class="fixed inset-0 bg-black bg-opacity-50 transition-opacity" onclick="closeQuickView()"></div>

        <!-- Modal panel -->
        <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl sm:w-full">
            <div class="bg-white px-6 pt-6 pb-4">
                <!-- Modal Header -->
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-title-lg font-bold text-black" id="quick-view-title">
                        Product Details
                    </h3>
                    <button type="button" 
                            onclick="closeQuickView()" 
                            class="text-bodydark hover:text-black transition-colors duration-200 p-2 rounded-lg hover:bg-gray-2">
                        <span class="sr-only">Close</span>
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <!-- Loading State -->
                <div id="quick-view-loading" class="text-center py-12">
                    <div class="animate-spin w-8 h-8 border-4 border-primary border-t-transparent rounded-full mx-auto mb-4"></div>
                    <p class="text-bodydark">Loading product details...</p>
                </div>

                <!-- Product Content -->
                <div id="quick-view-content" class="hidden">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                        <!-- Product Images Gallery -->
                        <div class="space-y-4">
                            <!-- Main Image Display -->
                            <div class="aspect-w-1 aspect-h-1 bg-gray-2 rounded-xl overflow-hidden">
                                <img id="quick-view-main-image" 
                                     src="" 
                                     alt="" 
                                     class="w-full h-80 object-cover cursor-pointer"
                                     onclick="openImagePreview(this.src)">
                            </div>
                            
                            <!-- Image Thumbnails -->
                            <div id="quick-view-thumbnails" class="hidden">
                                <div class="flex space-x-2 overflow-x-auto pb-2">
                                    <!-- Thumbnails will be dynamically inserted here -->
                                </div>
                            </div>
                            
                            <!-- Stock Badge -->
                            <div id="quick-view-stock-badge" class="hidden">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium">
                                    <!-- Dynamic content -->
                                </span>
                            </div>
                        </div>

                        <!-- Product Details -->
                        <div class="space-y-6">
                            <!-- Product Info -->
                            <div>
                                <h1 id="quick-view-name" class="text-title-xl font-bold text-black mb-2">
                                    <!-- Product Name -->
                                </h1>
                                <p id="quick-view-category" class="text-sm text-bodydark mb-4">
                                    <!-- Category -->
                                </p>
                                <p id="quick-view-description" class="text-bodydark">
                                    <!-- Description -->
                                </p>
                            </div>

                            <!-- Price -->
                            <div class="border-t border-stroke pt-6">
                                <div class="flex items-center justify-between">
                                    <span class="text-sm text-bodydark">Price</span>
                                    <span id="quick-view-price" class="text-title-lg font-bold text-black">
                                        <!-- Price -->
                                    </span>
                                </div>
                            </div>

                            <!-- Stock Info -->
                            <div class="border-t border-stroke pt-6">
                                <div class="flex items-center justify-between">
                                    <span class="text-sm text-bodydark">Availability</span>
                                    <span id="quick-view-stock-text" class="text-sm font-medium">
                                        <!-- Stock status -->
                                    </span>
                                </div>
                            </div>

                            <!-- Quantity Selector (for in-stock items) -->
                            <div id="quick-view-quantity-section" class="hidden border-t border-stroke pt-6">
                                <div class="flex items-center justify-between">
                                    <span class="text-sm text-bodydark">Quantity</span>
                                    <div class="flex items-center space-x-3">
                                        <button type="button" 
                                                onclick="decrementQuantity()" 
                                                class="w-10 h-10 flex items-center justify-center border border-stroke rounded-lg hover:bg-gray-2 transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"/>
                                            </svg>
                                        </button>
                                        <input type="number" 
                                               id="quick-view-quantity" 
                                               value="1" 
                                               min="1" 
                                               class="w-16 text-center border border-stroke rounded-lg py-2 px-3 text-black focus:border-primary focus:ring-primary">
                                        <button type="button" 
                                                onclick="incrementQuantity()" 
                                                class="w-10 h-10 flex items-center justify-center border border-stroke rounded-lg hover:bg-gray-2 transition-colors">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="border-t border-stroke pt-6 space-y-3">
                                <!-- Add to Cart Button -->
                                <button type="button" 
                                        id="quick-view-add-to-cart" 
                                        onclick="addToCartFromQuickView()" 
                                        class="w-full py-3 px-4 bg-primary text-white font-medium rounded-lg hover:bg-primary/90 transition-colors duration-200 flex items-center justify-center">
                                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m-.4-1H2m5.4 13a2 2 0 11-4 0 2 2 0 014 0zm10 0a2 2 0 11-4 0 2 2 0 014 0z"/>
                                    </svg>
                                    Add to Cart
                                </button>

                                <!-- Pre-Order Button -->
                                <button type="button" 
                                        id="quick-view-pre-order" 
                                        onclick="addToPreOrderFromQuickView()" 
                                        class="hidden w-full py-3 px-4 bg-orange-500 text-white font-medium rounded-lg hover:bg-orange-600 transition-colors duration-200 flex items-center justify-center">
                                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5 5-5-5h5v-13z"/>
                                    </svg>
                                    Pre-Order
                                </button>

                                <!-- Buy Now Button -->
                                <button type="button" 
                                        id="quick-view-buy-now" 
                                        onclick="buyNowFromQuickView()" 
                                        class="w-full py-3 px-4 bg-meta-3 text-white font-medium rounded-lg hover:bg-meta-3/90 transition-colors duration-200 flex items-center justify-center">
                                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                    </svg>
                                    Buy Now
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Error State -->
                <div id="quick-view-error" class="hidden text-center py-12">
                    <div class="w-16 h-16 bg-meta-1/10 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-meta-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.268 16.5c-.77.833.192 2.5 1.732 2.5z"/>
                        </svg>
                    </div>
                    <h3 class="text-title-sm font-semibold text-black mb-2">Failed to load product</h3>
                    <p class="text-bodydark mb-4">Something went wrong while loading the product details.</p>
                    <button type="button" 
                            onclick="closeQuickView()" 
                            class="px-6 py-2 bg-primary text-white font-medium rounded-lg hover:bg-primary/90 transition-colors">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Image Preview Modal -->
<div id="image-preview-modal" class="fixed inset-0 z-60 overflow-y-auto hidden" aria-labelledby="image-preview-title" role="dialog" aria-modal="true">
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <!-- Background overlay -->
        <div class="fixed inset-0 bg-black bg-opacity-75 transition-opacity" onclick="closeImagePreview()"></div>

        <!-- Modal panel -->
        <div class="inline-block align-middle bg-black rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:max-w-4xl sm:w-full">
            <!-- Header -->
            <div class="flex items-center justify-between p-4 bg-black">
                <h3 class="text-title-md font-bold text-white" id="image-preview-title">
                    Product Image
                </h3>
                <button type="button" 
                        onclick="closeImagePreview()" 
                        class="text-white hover:text-gray-300 transition-colors duration-200 p-2 rounded-lg hover:bg-white/10">
                    <span class="sr-only">Close</span>
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            
            <!-- Image Container -->
            <div class="relative bg-black">
                <img id="preview-image" 
                     src="" 
                     alt="Product Image" 
                     class="w-full h-auto max-h-[80vh] object-contain">
                
                <!-- Navigation Arrows (if multiple images) -->
                <button id="prev-image-btn" 
                        onclick="navigateImage(-1)" 
                        class="hidden absolute left-4 top-1/2 transform -translate-y-1/2 bg-black/50 text-white p-3 rounded-full hover:bg-black/75 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                </button>
                
                <button id="next-image-btn" 
                        onclick="navigateImage(1)" 
                        class="hidden absolute right-4 top-1/2 transform -translate-y-1/2 bg-black/50 text-white p-3 rounded-full hover:bg-black/75 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </button>
                
                <!-- Image Counter -->
                <div id="image-counter" class="hidden absolute bottom-4 left-1/2 transform -translate-x-1/2 bg-black/75 text-white px-4 py-2 rounded-lg text-sm">
                    <span id="current-image-index">1</span> / <span id="total-images-count">1</span>
                </div>
            </div>
        </div>
    </div>
</div>