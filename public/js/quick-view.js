/**
 * Quick View JavaScript for ProdAxsys
 * Handles product quick view modal functionality
 * Integrates with global variation modal system
 */

console.log('[QUICK-VIEW] Module loaded');

// Quick view state - Use window property to avoid duplicate declaration errors
window.quickViewState = window.quickViewState || {
    currentProduct: null
};

// Redirect to product page instead of showing modal
function quickView(productId) {
    console.log('[QUICK-VIEW] Redirecting to product page for product:', productId);
    
    if (!productId) {
        console.error('[QUICK-VIEW] Product ID is required');
        return;
    }
    
    // Always redirect to product page
    window.location.href = `${window.APP_CONFIG.baseUrl}/student/products/${productId}`;
}

// Show quick view modal with product data
function showQuickViewModal(product) {
    console.log('[QUICK-VIEW] Displaying product:', product.name);
    
    const modal = document.getElementById('quickViewModal');
    if (!modal) {
        console.error('[QUICK-VIEW] Modal element not found');
        return;
    }
    
    // Hide loading, error states
    const loading = document.getElementById('quick-view-loading');
    const error = document.getElementById('quick-view-error');
    const content = document.getElementById('quick-view-content');
    
    if (loading) loading.classList.add('hidden');
    if (error) error.classList.add('hidden');
    if (content) content.classList.remove('hidden');
    
    // Populate modal content
    populateQuickViewContent(product);
    
    // Show modal
    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    
    console.log('[QUICK-VIEW] Modal displayed successfully');
}

// Populate quick view modal content
function populateQuickViewContent(product) {
    // Product name
    const nameEl = document.getElementById('quick-view-name');
    if (nameEl) nameEl.textContent = product.name;
    
    // Category
    const categoryEl = document.getElementById('quick-view-category');
    if (categoryEl && product.category_name) {
        categoryEl.textContent = `Category: ${product.category_name}`;
    }
    
    // Description
    const descEl = document.getElementById('quick-view-description');
    if (descEl) {
        descEl.textContent = product.description || 'No description available';
    }
    
    // Price
    const priceEl = document.getElementById('quick-view-price');
    if (priceEl) {
        priceEl.textContent = `₱${parseFloat(product.price).toFixed(2)}`;
    }
    
    // Product image
    const imageEl = document.getElementById('quick-view-main-image');
    if (imageEl) {
        const imageUrl = product.image_url || product.image || ((window.APP_CONFIG?.baseUrl || '').replace(/\/$/, '') + '/images/branding/paxs-logo.png');
        imageEl.src = imageUrl;
        imageEl.alt = product.name;
        imageEl.onerror = function() {
            this.src = ((window.APP_CONFIG?.baseUrl || '').replace(/\/$/, '') + '/images/branding/paxs-logo.png');
            this.onerror = null;
        };
    }
    
    // Stock status
    const stockTextEl = document.getElementById('quick-view-stock-text');
    const stockBadgeEl = document.getElementById('quick-view-stock-badge');
    const addToCartBtn = document.getElementById('quick-view-add-to-cart');
    const preOrderBtn = document.getElementById('quick-view-pre-order');
    const buyNowBtn = document.getElementById('quick-view-buy-now');
    const quantitySection = document.getElementById('quick-view-quantity-section');
    
    if (product.stock > 0) {
        // In stock
        if (stockTextEl) {
            stockTextEl.innerHTML = `<span class="text-meta-3">${product.stock} available</span>`;
        }
        if (stockBadgeEl) {
            stockBadgeEl.innerHTML = `<span class="bg-meta-3 text-white">In Stock</span>`;
            stockBadgeEl.classList.remove('hidden');
        }
        
        // Show quantity selector
        if (quantitySection) quantitySection.classList.remove('hidden');
        
        // Show add to cart and buy now buttons
        if (addToCartBtn) addToCartBtn.classList.remove('hidden');
        if (buyNowBtn) buyNowBtn.classList.remove('hidden');
        if (preOrderBtn) preOrderBtn.classList.add('hidden');
        
    } else {
        // Out of stock
        if (stockTextEl) {
            stockTextEl.innerHTML = `<span class="text-meta-1">Out of Stock</span>`;
        }
        if (stockBadgeEl) {
            stockBadgeEl.innerHTML = `<span class="bg-meta-1 text-white">Out of Stock</span>`;
            stockBadgeEl.classList.remove('hidden');
        }
        
        // Hide quantity selector
        if (quantitySection) quantitySection.classList.add('hidden');
        
        // Show pre-order button, hide others
        if (preOrderBtn) preOrderBtn.classList.remove('hidden');
        if (addToCartBtn) addToCartBtn.classList.add('hidden');
        if (buyNowBtn) buyNowBtn.classList.add('hidden');
    }
}

// Close quick view modal
function closeQuickView() {
    console.log('[QUICK-VIEW] Closing modal');
    
    const modal = document.getElementById('quickViewModal');
    if (modal) {
        modal.classList.add('hidden');
        document.body.style.overflow = 'auto';
    }
    
    // Reset current product
    window.quickViewState.currentProduct = null;
}

// Quantity controls
function incrementQuantity() {
    const input = document.getElementById('quick-view-quantity');
    if (input && window.quickViewState.currentProduct) {
        const currentValue = parseInt(input.value) || 1;
        const maxValue = window.quickViewState.currentProduct.stock;
        if (currentValue < maxValue) {
            input.value = currentValue + 1;
        }
    }
}

function decrementQuantity() {
    const input = document.getElementById('quick-view-quantity');
    if (input) {
        const currentValue = parseInt(input.value) || 1;
        if (currentValue > 1) {
            input.value = currentValue - 1;
        }
    }
}

// Add to cart from quick view
async function addToCartFromQuickView() {
    if (!window.quickViewState.currentProduct) {
        console.error('[QUICK-VIEW] No product data available');
        return;
    }
    
    const product = window.quickViewState.currentProduct;
    const productId = product.id;
    const quantityInput = document.getElementById('quick-view-quantity');
    const quantity = quantityInput ? parseInt(quantityInput.value) : 1;
    
    console.log('[QUICK-VIEW] Add to cart:', { productId, quantity, hasVariations: product.has_variations });
    
    // Close quick view first
    closeQuickView();
    
    // Check if product has variations
    if (product.has_variations && product.variations && product.variations.length > 0) {
        console.log('[QUICK-VIEW] Product has variations, showing variation modal');
        
        // Use global variation modal system from main_layout.php
        if (window.checkVariationsBeforeAction) {
            // This will show the variation modal and handle the add to cart after selection
            await window.checkVariationsBeforeAction(productId, 'cart', async (callbackData) => {
                // This callback is called after variations are selected
                console.log('[QUICK-VIEW] Variations selected, adding to cart:', callbackData);
                // The global system handles the actual add to cart
            });
        } else {
            console.error('[QUICK-VIEW] Global variation system not available');
            if (window.Utils?.showToast) {
                window.Utils.showToast('Variation system not available', 'error');
            }
        }
        return;
    }
    
    // No variations, use global add to cart (which checks for variations anyway)
    if (window.addToCart) {
        await window.addToCart(productId, quantity);
    } else {
        console.error('[QUICK-VIEW] Global add to cart function not available');
        if (window.Utils?.showToast) {
            window.Utils.showToast('Add to cart system not available', 'error');
        }
    }
}

// Buy now from quick view
async function buyNowFromQuickView() {
    if (!window.quickViewState.currentProduct) {
        console.error('[QUICK-VIEW] No product data available');
        return;
    }
    
    const product = window.quickViewState.currentProduct;
    const productId = product.id;
    const quantityInput = document.getElementById('quick-view-quantity');
    const quantity = quantityInput ? parseInt(quantityInput.value) : 1;
    
    console.log('[QUICK-VIEW] Buy now:', { productId, quantity, hasVariations: product.has_variations });
    
    // Close quick view first
    closeQuickView();
    
    // Check if product has variations
    if (product.has_variations && product.variations && product.variations.length > 0) {
        console.log('[QUICK-VIEW] Product has variations, showing variation modal');
        
        // Use global variation modal system from main_layout.php
        if (window.checkVariationsBeforeAction) {
            // This will show the variation modal and handle the buy now after selection
            await window.checkVariationsBeforeAction(productId, 'buy_now', async (callbackData) => {
                // This callback is called after variations are selected
                console.log('[QUICK-VIEW] Variations selected for buy now:', callbackData);
                // The global system handles the actual buy now
            });
        } else {
            console.error('[QUICK-VIEW] Global variation system not available');
            if (window.Utils?.showToast) {
                window.Utils.showToast('Variation system not available', 'error');
            }
        }
        return;
    }
    
    // No variations, use global buy now (which checks for variations anyway)
    if (window.buyNow) {
        await window.buyNow(productId, quantity);
    } else {
        console.error('[QUICK-VIEW] Global buy now function not available');
        if (window.Utils?.showToast) {
            window.Utils.showToast('Buy now system not available', 'error');
        }
    }
}

// Add to pre-order from quick view
async function addToPreOrderFromQuickView() {
    if (!window.quickViewState.currentProduct) {
        console.error('[QUICK-VIEW] No product data available');
        return;
    }
    
    const productId = window.quickViewState.currentProduct.id;
    
    console.log('[QUICK-VIEW] Add to pre-order:', productId);
    
    // Check authentication
    if (!window.APP_CONFIG?.isStudent) {
        if (window.Utils?.showToast) {
            window.Utils.showToast('Please log in to pre-order items', 'warning');
        }
        setTimeout(() => {
            window.location.href = (window.APP_CONFIG?.baseUrl || '') + '/login';
        }, 1500);
        return;
    }
    
    try {
        const response = await fetch(`${window.APP_CONFIG.baseUrl}/api/pre-orders/add`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': window.APP_CONFIG.csrfToken
            },
            body: JSON.stringify({
                product_id: productId
            })
        });
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const data = await response.json();
        
        if (data.success) {
            console.log('[QUICK-VIEW] Successfully added to pre-orders');
            
            if (window.Utils?.showToast) {
                window.Utils.showToast(data.message || 'Added to pre-orders! You\'ll be notified when back in stock.', 'success');
            }
            
            // Close modal
            closeQuickView();
            
        } else {
            throw new Error(data.message || 'Failed to add to pre-orders');
        }
        
    } catch (error) {
        console.error('[QUICK-VIEW] Add to pre-order error:', error);
        if (window.Utils?.showToast) {
            window.Utils.showToast(error.message || 'Failed to add to pre-orders', 'error');
        }
    }
}

// Image preview functions
function openImagePreview(imageUrl) {
    const modal = document.getElementById('image-preview-modal');
    const image = document.getElementById('preview-image');
    
    if (modal && image) {
        image.src = imageUrl;
        modal.classList.remove('hidden');
    }
}

function closeImagePreview() {
    const modal = document.getElementById('image-preview-modal');
    if (modal) {
        modal.classList.add('hidden');
    }
}

function navigateImage(direction) {
    // Placeholder for image navigation
    console.log('[QUICK-VIEW] Navigate image:', direction);
}

// Expose functions globally
window.quickView = quickView;
window.closeQuickView = closeQuickView;
window.incrementQuantity = incrementQuantity;
window.decrementQuantity = decrementQuantity;
window.addToCartFromQuickView = addToCartFromQuickView;
window.buyNowFromQuickView = buyNowFromQuickView;
window.addToPreOrderFromQuickView = addToPreOrderFromQuickView;
window.openImagePreview = openImagePreview;
window.closeImagePreview = closeImagePreview;
window.navigateImage = navigateImage;

console.log('[QUICK-VIEW] Module ready');
