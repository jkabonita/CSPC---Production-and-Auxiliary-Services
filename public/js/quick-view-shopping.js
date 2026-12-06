/**
 * Quick View Modal System for Shopping Page - Version 2.2
 * Enhanced with multiple image support and preview functionality
 */

console.log('🛒 [QUICK-VIEW-SHOPPING] ===== Enhanced Quick View System v2.2 Loaded =====');

// Global state management
let currentProductData = null;
let currentProductImages = [];
let currentImageIndex = 0;

/**
 * Enhanced Quick View Function for Shopping Page
 */
async function quickView(productId) {
    console.log('👁️ [QUICK-VIEW-SHOPPING] Opening quick view for product:', productId);
    
    // Store current product ID for later use
    window.currentProductId = productId;
    
    const modal = document.getElementById('quickViewModal');
    const content = document.getElementById('quickViewContent');
    
    if (!modal || !content) {
        console.error('🚨 [QUICK-VIEW-SHOPPING] Modal elements not found');
        return;
    }
    
    // Show modal with loading state
    modal.classList.remove('hidden');
    content.innerHTML = `
        <div class="p-8">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-gray-900">Product Quick View</h3>
                <button onclick="closeQuickView()" class="p-2 hover:bg-gray-100 rounded-lg transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            <div class="flex items-center justify-center py-12">
                <div class="text-center">
                    <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto mb-4"></div>
                    <p class="text-gray-600">Loading product details...</p>
                </div>
            </div>
        </div>
    `;
    
    try {
        console.log('📞 [QUICK-VIEW-SHOPPING] Fetching product details from API');
        const response = await fetch(`${window.APP_CONFIG.baseUrl}/api/shopping/product/${productId}`, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/json'
            }
        });
        
        console.log('📞 [QUICK-VIEW-SHOPPING] API Response status:', response.status);
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const result = await response.json();
        console.log('📞 [QUICK-VIEW-SHOPPING] API Response data:', result);
        
        if (result.success && result.data) {
            currentProductData = result.data;
            await renderQuickViewContent(result.data);
        } else {
            throw new Error(result.message || 'Product not found');
        }
        
    } catch (error) {
        console.error('🚨 [QUICK-VIEW-SHOPPING] Error loading product:', error);
        renderQuickViewError(error.message);
    }
}

/**
 * Render Quick View Content with Enhanced Features
 */
async function renderQuickViewContent(product) {
    console.log('🎨 [QUICK-VIEW-SHOPPING] Rendering product content:', product.name);
    
    const content = document.getElementById('quickViewContent');
    
    // Process product images
    currentProductImages = [];
    if (product.images && Array.isArray(product.images) && product.images.length > 0) {
        currentProductImages = product.images;
    } else if (product.image) {
        currentProductImages = [product.image];
    } else {
        currentProductImages = ['placeholder.png'];
    }
    
    console.log('🖼️ [QUICK-VIEW-SHOPPING] Product images:', currentProductImages);
    currentImageIndex = 0;
    
    // Status indicators
    const isOutOfStock = product.stock <= 0;
    const isLowStock = product.stock > 0 && product.stock <= 5;
    const isUnavailable = product.status !== 'active';
    
    content.innerHTML = `
        <div class="relative max-h-[90vh] overflow-y-auto">
            <!-- Header with Close Button -->
            <div class="sticky top-0 bg-white border-b border-gray-200 px-6 py-4 flex justify-between items-center z-10">
                <div class="flex items-center space-x-3">
                    <h3 class="text-xl font-bold text-gray-900">Quick View</h3>
                    ${product.category_name ? `<span class="px-2 py-1 text-xs font-medium bg-blue-100 text-blue-800 rounded-full">${escapeHtml(product.category_name)}</span>` : ''}
                </div>
                <button onclick="closeQuickView()" class="p-2 hover:bg-gray-100 rounded-lg transition-colors" title="Close">
                    <svg class="w-6 h-6 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            
            <!-- Product Content -->
            <div class="p-6">
                <div class="grid md:grid-cols-2 gap-8">
                    <!-- Product Images Section -->
                    <div class="space-y-4">
                        <!-- Main Image Display -->
                        <div class="relative aspect-square bg-gray-100 rounded-xl overflow-hidden group">
                            <img id="mainProductImage" 
                                 src="${getQuickViewImageUrl(currentProductImages[0])}" 
                                 alt="${escapeHtml(product.name)}" 
                                 class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105"
                                 onerror="handleImageError(this)">
                            
                            <!-- Image Navigation Arrows (only show if multiple images) -->
                            ${currentProductImages.length > 1 ? `
                                <button onclick="previousImage()" 
                                        class="absolute left-3 top-1/2 -translate-y-1/2 bg-white/90 hover:bg-white text-gray-800 p-2 rounded-full shadow-lg transition-all duration-200 hover:scale-110" 
                                        title="Previous image">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                                    </svg>
                                </button>
                                <button onclick="nextImage()" 
                                        class="absolute right-3 top-1/2 -translate-y-1/2 bg-white/90 hover:bg-white text-gray-800 p-2 rounded-full shadow-lg transition-all duration-200 hover:scale-110" 
                                        title="Next image">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                    </svg>
                                </button>
                                
                                <!-- Image Counter -->
                                <div class="absolute top-3 right-3 bg-black/60 text-white px-3 py-1 rounded-full text-sm font-medium">
                                    <span id="imageCounter">1</span> / ${currentProductImages.length}
                                </div>
                            ` : ''}
                            
                            <!-- Full Screen Preview Button -->
                            <button onclick="openImagePreview()" 
                                    class="absolute bottom-3 right-3 bg-white/90 hover:bg-white text-gray-800 p-2 rounded-full shadow-lg transition-all duration-200 hover:scale-110" 
                                    title="View full size">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                </svg>
                            </button>
                        </div>
                        
                        <!-- Thumbnail Gallery (only show if multiple images) -->
                        ${currentProductImages.length > 1 ? `
                            <div class="flex space-x-2 overflow-x-auto pb-2" id="thumbnailGallery">
                                ${currentProductImages.map((img, index) => `
                                    <button onclick="selectImage(${index})"
                                            class="thumbnail-btn flex-shrink-0 w-16 h-16 bg-gray-100 rounded-lg border-2 ${index === 0 ? 'border-blue-500' : 'border-gray-200'} hover:border-blue-400 overflow-hidden transition-all duration-200" 
                                            data-index="${index}"
                                            title="View image ${index + 1}">
                                        <img src="${getQuickViewImageUrl(img)}" 
                                             alt="${escapeHtml(product.name)} - Image ${index + 1}" 
                                             class="w-full h-full object-cover"
                                             onerror="handleImageError(this)">
                                    </button>
                                `).join('')}
                            </div>
                        ` : ''}
                    </div>
                    
                    <!-- Product Information Section -->
                    <div class="space-y-6">
                        <!-- Product Title and Basic Info -->
                        <div>
                            <h1 class="text-2xl lg:text-3xl font-bold text-gray-900 leading-tight mb-2">${escapeHtml(product.name)}</h1>
                            ${product.sku ? `<p class="text-sm text-gray-500">SKU: ${escapeHtml(product.sku)}</p>` : ''}
                        </div>
                        
                        <!-- Price Display -->
                        <div class="flex items-center space-x-3">
                            <span class="text-3xl font-bold text-gray-900">₱${numberFormat(product.price, 0)}</span>
                            ${product.original_price && product.original_price > product.price ? `
                                <span class="text-lg text-gray-500 line-through">₱${numberFormat(product.original_price, 0)}</span>
                                <span class="px-2 py-1 bg-red-100 text-red-800 text-sm font-medium rounded-full">
                                    ${Math.round((1 - product.price / product.original_price) * 100)}% OFF
                                </span>
                            ` : ''}
                        </div>
                        
                        <!-- Stock Status with Enhanced Indicators -->
                        <div class="flex items-center space-x-2">
                            ${isUnavailable ? `
                                <span class="inline-flex items-center px-3 py-2 rounded-full text-sm font-medium bg-red-100 text-red-800">
                                    <span class="w-2 h-2 bg-red-500 rounded-full mr-2 animate-pulse"></span>
                                    Currently Unavailable
                                </span>
                            ` : isOutOfStock ? `
                                <span class="inline-flex items-center px-3 py-2 rounded-full text-sm font-medium bg-orange-100 text-orange-800">
                                    <span class="w-2 h-2 bg-orange-500 rounded-full mr-2"></span>
                                    Out of Stock
                                </span>
                            ` : isLowStock ? `
                                <span class="inline-flex items-center px-3 py-2 rounded-full text-sm font-medium bg-yellow-100 text-yellow-800">
                                    <span class="w-2 h-2 bg-yellow-500 rounded-full mr-2 animate-pulse"></span>
                                    Only ${product.stock} left in stock
                                </span>
                            ` : `
                                <span class="inline-flex items-center px-3 py-2 rounded-full text-sm font-medium bg-green-100 text-green-800">
                                    <span class="w-2 h-2 bg-green-500 rounded-full mr-2"></span>
                                    In Stock (${product.stock} available)
                                </span>
                            `}
                        </div>
                        
                        <!-- Product Description -->
                        ${product.description ? `
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900 mb-3">Description</h3>
                                <p class="text-gray-600 leading-relaxed">${escapeHtml(product.description)}</p>
                            </div>
                        ` : ''}
                        
                        <!-- Product Features -->
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900 mb-3">Product Highlights</h3>
                            <ul class="space-y-2 text-gray-600">
                                <li class="flex items-center space-x-3">
                                    <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                    <span>Free campus pickup available</span>
                                </li>
                                <li class="flex items-center space-x-3">
                                    <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                    <span>QR code payment supported</span>
                                </li>
                                <li class="flex items-center space-x-3">
                                    <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                    <span>Student-friendly pricing</span>
                                </li>
                                ${product.warranty ? `
                                    <li class="flex items-center space-x-3">
                                        <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                        <span>Warranty included: ${escapeHtml(product.warranty)}</span>
                                    </li>
                                ` : ''}
                            </ul>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="space-y-3 pt-6 border-t border-gray-200">
                            <!-- View Full Product Button -->
                            <button onclick="viewFullProduct(${product.id})" 
                                    class="w-full bg-white border-2 border-blue-600 text-blue-600 py-3 px-6 rounded-xl font-semibold hover:bg-blue-50 transition-all duration-200 flex items-center justify-center space-x-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                                <span>View Full Details</span>
                            </button>
                            
                            <!-- Add to Cart or Alternative Action Button -->
                            ${isUnavailable || isOutOfStock ? `
                                <button onclick="addToWishlist(${product.id})" 
                                        class="w-full bg-gradient-to-r from-purple-600 to-pink-600 hover:from-purple-700 hover:to-pink-700 text-white py-3 px-6 rounded-xl font-semibold transition-all duration-200 flex items-center justify-center space-x-2 shadow-lg hover:shadow-xl transform hover:scale-[1.02]">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                                    </svg>
                                    <span>Add to Wishlist</span>
                                </button>
                                <div class="text-center">
                                    <p class="text-sm text-gray-600">
                                        ${isUnavailable ? 'This item is temporarily unavailable' : 'Get notified when back in stock'}
                                    </p>
                                </div>
                            ` : `
                                <button onclick="addToCartFromQuickView(${product.id})" 
                                        class="w-full bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white py-3 px-6 rounded-xl font-semibold transition-all duration-200 flex items-center justify-center space-x-2 shadow-lg hover:shadow-xl transform hover:scale-[1.02]">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l-1 12H6L5 9z"></path>
                                    </svg>
                                    <span>Add to Cart</span>
                                </button>
                            `}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    console.log('✅ [QUICK-VIEW-SHOPPING] Product content rendered successfully');
}

/**
 * Render error state for quick view
 */
function renderQuickViewError(errorMessage) {
    const content = document.getElementById('quickViewContent');
    content.innerHTML = `
        <div class="p-8">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-2xl font-bold text-gray-900">Product Quick View</h3>
                <button onclick="closeQuickView()" class="p-2 hover:bg-gray-100 rounded-lg transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            <div class="text-center py-12">
                <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Failed to Load Product</h3>
                <p class="text-gray-600 mb-4">${escapeHtml(errorMessage)}</p>
                <button onclick="closeQuickView()" class="bg-gray-600 hover:bg-gray-700 text-white px-6 py-2 rounded-lg transition-colors">
                    Close
                </button>
            </div>
        </div>
    `;
}

/**
 * Close Quick View Modal
 */
function closeQuickView() {
    console.log('❌ [QUICK-VIEW-SHOPPING] Closing quick view modal');
    
    const modal = document.getElementById('quickViewModal');
    if (modal) {
        modal.classList.add('hidden');
    }
    
    // Clear state
    currentProductData = null;
    currentProductImages = [];
    currentImageIndex = 0;
    
    console.log('✅ [QUICK-VIEW-SHOPPING] Modal closed and state cleared');
}

/**
 * Navigate to previous image
 */
function previousImage() {
    if (currentProductImages.length <= 1) return;
    
    currentImageIndex = (currentImageIndex - 1 + currentProductImages.length) % currentProductImages.length;
    updateMainImage();
    console.log(`🖼️ [QUICK-VIEW-SHOPPING] Previous image: ${currentImageIndex + 1}/${currentProductImages.length}`);
}

/**
 * Navigate to next image
 */
function nextImage() {
    if (currentProductImages.length <= 1) return;
    
    currentImageIndex = (currentImageIndex + 1) % currentProductImages.length;
    updateMainImage();
    console.log(`🖼️ [QUICK-VIEW-SHOPPING] Next image: ${currentImageIndex + 1}/${currentProductImages.length}`);
}

/**
 * Select specific image by index
 */
function selectImage(index) {
    if (index >= 0 && index < currentProductImages.length) {
        currentImageIndex = index;
        updateMainImage();
        updateThumbnailSelection();
        console.log(`🖼️ [QUICK-VIEW-SHOPPING] Selected image: ${index + 1}/${currentProductImages.length}`);
    }
}

/**
 * Update main image display
 */
function updateMainImage() {
    const mainImage = document.getElementById('mainProductImage');
    const imageCounter = document.getElementById('imageCounter');
    
    if (mainImage && currentProductImages[currentImageIndex]) {
        mainImage.src = getQuickViewImageUrl(currentProductImages[currentImageIndex]);
    }
    
    if (imageCounter) {
        imageCounter.textContent = currentImageIndex + 1;
    }
    
    updateThumbnailSelection();
}

/**
 * Update thumbnail selection state
 */
function updateThumbnailSelection() {
    const thumbnails = document.querySelectorAll('.thumbnail-btn');
    thumbnails.forEach((thumb, index) => {
        if (index === currentImageIndex) {
            thumb.classList.remove('border-gray-200');
            thumb.classList.add('border-blue-500');
        } else {
            thumb.classList.remove('border-blue-500');
            thumb.classList.add('border-gray-200');
        }
    });
}

/**
 * Open image preview modal (full screen)
 */
function openImagePreview() {
    console.log('🔍 [QUICK-VIEW-SHOPPING] Opening image preview');
    
    const previewModal = document.getElementById('imagePreviewModal');
    if (previewModal) {
        previewModal.classList.remove('hidden');
        updatePreviewImage();
    }
}

/**
 * Close image preview modal
 */
function closeImagePreview() {
    console.log('❌ [QUICK-VIEW-SHOPPING] Closing image preview');
    
    const previewModal = document.getElementById('imagePreviewModal');
    if (previewModal) {
        previewModal.classList.add('hidden');
    }
}

/**
 * Update preview modal image
 */
function updatePreviewImage() {
    const previewImage = document.getElementById('previewImage');
    const previewCounter = document.getElementById('previewCounter');
    
    if (previewImage && currentProductImages[currentImageIndex]) {
        previewImage.src = getQuickViewImageUrl(currentProductImages[currentImageIndex]);
    }
    
    if (previewCounter) {
        previewCounter.textContent = `${currentImageIndex + 1} / ${currentProductImages.length}`;
    }
}

/**
 * Preview navigation functions
 */
function prevPreviewImage() {
    previousImage();
    updatePreviewImage();
}

function nextPreviewImage() {
    nextImage();
    updatePreviewImage();
}

/**
 * View full product page
 */
function viewFullProduct(productId) {
    console.log('🔗 [QUICK-VIEW-SHOPPING] Navigating to full product page:', productId);
    
    // Preserve the current product ID
    if (!productId && window.currentProductId) {
        productId = window.currentProductId;
    }
    
    if (!productId) {
        console.error('🚨 [QUICK-VIEW-SHOPPING] No product ID available for navigation');
        return;
    }
    
    // Close modal
    closeQuickView();
    
    // Navigate to product details page
    window.location.href = `${window.APP_CONFIG.baseUrl}/student/shopping/product/${productId}`;
}

/**
 * Add to cart from quick view
 */
async function addToCartFromQuickView(productId) {
    console.log('🛒 [QUICK-VIEW-SHOPPING] Adding to cart from quick view:', productId);
    
    try {
        if (window.addToCart) {
            await window.addToCart(productId);
            
            // Show success and close modal after delay
            setTimeout(() => {
                closeQuickView();
            }, 1500);
        } else {
            console.error('🚨 [QUICK-VIEW-SHOPPING] addToCart function not available');
        }
    } catch (error) {
        console.error('🚨 [QUICK-VIEW-SHOPPING] Error adding to cart:', error);
    }
}

/**
 * Add to wishlist functionality
 */
async function addToWishlist(productId) {
    console.log('❤️ [QUICK-VIEW-SHOPPING] Adding to wishlist:', productId);
    
    if (!window.APP_CONFIG || !window.APP_CONFIG.isStudent) {
        if (window.Utils?.showToast) {
            window.Utils.showToast('Please log in to add items to wishlist', 'warning');
        }
        return;
    }
    
    try {
        const response = await fetch(`${window.APP_CONFIG.baseUrl}/api/wishlist/add`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': window.APP_CONFIG.csrfToken
            },
            body: JSON.stringify({ product_id: productId })
        });
        
        const data = await response.json();
        
        if (data.success) {
            if (window.Utils?.showToast) {
                window.Utils.showToast('Added to wishlist!', 'success');
            }
        } else {
            throw new Error(data.message || 'Failed to add to wishlist');
        }
        
    } catch (error) {
        console.error('🚨 [QUICK-VIEW-SHOPPING] Wishlist error:', error);
        if (window.Utils?.showToast) {
            window.Utils.showToast('Failed to add to wishlist', 'error');
        }
    }
}

/**
 * Get optimized image URL for quick view
 */
function getQuickViewImageUrl(imageName) {
    console.log('🗺 [QUICK-VIEW-SHOPPING] About to call getQuickViewImageUrl with:', imageName);
    
    if (!imageName || imageName === 'placeholder.png' || imageName === 'default-placeholder.png') {
        console.log('🖼️ [QUICK-VIEW-SHOPPING] Using placeholder image');
        return ((window.APP_CONFIG?.baseUrl || '').replace(/\/$/, '') + '/images/branding/paxs-logo.png');
    }
    
    const imageUrl = `${window.APP_CONFIG.baseUrl}/uploads/products/${imageName}`;
    console.log('🖼️ [QUICK-VIEW-SHOPPING] Generated image URL:', imageUrl);
    return imageUrl;
}

/**
 * Handle image loading errors
 */
function handleImageError(img) {
    console.log('🖼️ [QUICK-VIEW-SHOPPING] Image error for:', img.src);
    img.src = ((window.APP_CONFIG?.baseUrl || '').replace(/\/$/, '') + '/images/branding/paxs-logo.png');
    img.onerror = null; // Prevent infinite loop
}

/**
 * Escape HTML for security
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text || '';
    return div.innerHTML;
}

/**
 * Format numbers with locale-specific formatting
 */
function numberFormat(number, decimals = 2) {
    return parseFloat(number || 0).toLocaleString('en-US', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    });
}

/**
 * Initialize Quick View System
 */
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 [QUICK-VIEW-SHOPPING] Initializing quick view system');
    
    // Add modal event listeners
    const quickViewModal = document.getElementById('quickViewModal');
    const imagePreviewModal = document.getElementById('imagePreviewModal');
    
    // Quick view modal click outside to close
    if (quickViewModal) {
        quickViewModal.addEventListener('click', function(e) {
            if (e.target === quickViewModal) {
                closeQuickView();
            }
        });
    }
    
    // Image preview modal click outside to close
    if (imagePreviewModal) {
        imagePreviewModal.addEventListener('click', function(e) {
            if (e.target === imagePreviewModal) {
                closeImagePreview();
            }
        });
    }
    
    // Keyboard navigation
    document.addEventListener('keydown', function(e) {
        // Only handle keydown if quick view modal is open
        const isQuickViewOpen = !quickViewModal?.classList.contains('hidden');
        const isPreviewOpen = !imagePreviewModal?.classList.contains('hidden');
        
        if (isQuickViewOpen || isPreviewOpen) {
            switch (e.key) {
                case 'Escape':
                    if (isPreviewOpen) {
                        closeImagePreview();
                    } else if (isQuickViewOpen) {
                        closeQuickView();
                    }
                    break;
                case 'ArrowLeft':
                    e.preventDefault();
                    if (isPreviewOpen) {
                        prevPreviewImage();
                    } else {
                        previousImage();
                    }
                    break;
                case 'ArrowRight':
                    e.preventDefault();
                    if (isPreviewOpen) {
                        nextPreviewImage();
                    } else {
                        nextImage();
                    }
                    break;
            }
        }
    });
    
    console.log('✅ [QUICK-VIEW-SHOPPING] Quick view system initialized successfully');
});

// Expose functions globally for use in HTML
window.quickView = quickView;
window.closeQuickView = closeQuickView;
window.previousImage = previousImage;
window.nextImage = nextImage;
window.selectImage = selectImage;
window.openImagePreview = openImagePreview;
window.closeImagePreview = closeImagePreview;
window.prevPreviewImage = prevPreviewImage;
window.nextPreviewImage = nextPreviewImage;
window.viewFullProduct = viewFullProduct;
window.addToCartFromQuickView = addToCartFromQuickView;
window.addToWishlist = addToWishlist;
window.getQuickViewImageUrl = getQuickViewImageUrl;
window.handleImageError = handleImageError;
window.escapeHtml = escapeHtml;
window.numberFormat = numberFormat;

console.log('✅ [QUICK-VIEW-SHOPPING] All functions exposed globally and ready to use');