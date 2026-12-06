<!-- Product Variation Selection Modal -->
<div id="variation-selection-modal" class="hidden fixed inset-0 z-999 overflow-hidden" aria-labelledby="variation-modal-title" role="dialog" aria-modal="true">
    <!-- Background overlay -->
    <div class="absolute inset-0 overflow-hidden">
        <div class="absolute inset-0 bg-black bg-opacity-50 transition-opacity" onclick="closeVariationModal()"></div>
        
        <!-- Modal Panel -->
        <div class="fixed inset-y-0 right-0 max-w-full flex">
            <div class="w-screen max-w-lg transform transition ease-in-out duration-300">
                <div class="h-full flex flex-col bg-white shadow-card">
                    
                    <!-- Modal Header -->
                    <div class="px-6 py-4 border-b border-stroke">
                        <div class="flex items-center justify-between">
                            <h2 class="text-title-lg font-bold text-black" id="variation-modal-title">
                                Select Product Options
                            </h2>
                            <button type="button" 
                                    onclick="closeVariationModal()"
                                    class="text-bodydark hover:text-black transition-colors duration-200 p-2">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Product Preview -->
                    <div class="px-6 py-4 border-b border-stroke bg-gray-50">
                        <div class="flex items-center space-x-4">
                            <div class="flex-shrink-0">
                                <img id="variation-product-image" 
                                     src="" 
                                     alt="Product" 
                                     class="w-16 h-16 object-cover rounded-lg border border-stroke">
                            </div>
                            <div class="flex-1 min-w-0">
                                <h3 id="variation-product-name" class="text-base font-semibold text-black truncate">
                                    Product Name
                                </h3>
                                <p class="text-sm text-bodydark">
                                    Price: <span id="variation-product-price" class="font-medium text-primary">₱0.00</span>
                                </p>
                                <p class="text-xs text-bodydark">
                                    Stock: <span id="variation-product-stock" class="font-medium">0</span> available
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Modal Body - Variations -->
                    <div class="flex-1 px-6 py-6 overflow-y-auto">
                        <div id="variations-form">
                            <!-- Variations will be loaded here -->
                        </div>
                        
                        <!-- Quantity Selection -->
                        <div class="mt-6 pt-6 border-t border-stroke">
                            <label for="variation-quantity" class="block text-sm font-medium text-black mb-2">
                                Quantity
                            </label>
                            <div class="flex items-center space-x-3">
                                <button type="button" 
                                        onclick="updateQuantity(-1)"
                                        class="w-10 h-10 bg-gray-2 hover:bg-stroke text-black rounded-lg flex items-center justify-center transition-colors duration-200">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"/>
                                    </svg>
                                </button>
                                <input type="number" 
                                       id="variation-quantity" 
                                       min="1" 
                                       max="100" 
                                       value="1" 
                                       class="w-20 text-center border border-stroke rounded-lg py-2 text-black font-medium focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary">
                                <button type="button" 
                                        onclick="updateQuantity(1)"
                                        class="w-10 h-10 bg-gray-2 hover:bg-stroke text-black rounded-lg flex items-center justify-center transition-colors duration-200">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                                    </svg>
                                </button>
                            </div>
                            <p class="text-xs text-bodydark mt-2">
                                Max <span id="variation-max-quantity">1</span> available
                            </p>
                        </div>
                        
                        <!-- Total Price Display -->
                        <div class="mt-6 p-4 bg-primary/5 rounded-lg border border-primary/20">
                            <div class="flex justify-between items-center">
                                <span class="text-sm font-medium text-black">Total Price:</span>
                                <span id="variation-total-price" class="text-lg font-bold text-primary">₱0.00</span>
                            </div>
                        </div>
                        
                        <!-- Validation Messages -->
                        <div id="variation-validation-messages" class="mt-4 space-y-2 hidden">
                            <!-- Validation messages will appear here -->
                        </div>
                    </div>
                    
                    <!-- Modal Footer -->
                    <div class="px-6 py-4 border-t border-stroke bg-gray-50">
                        <div class="flex flex-col space-y-3">
                            <!-- Add to Cart Button (only show when action is 'cart') -->
                            <button type="button" 
                                    id="add-to-cart-with-variations"
                                    onclick="addToCartWithVariations()"
                                    class="hidden w-full bg-primary text-white hover:bg-primary/90 focus:ring-2 focus:ring-primary focus:ring-offset-2 px-6 py-3 rounded-lg text-sm font-semibold transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m-.4-1H2m5.4 13a2 2 0 11-4 0 2 2 0 014 0zm10 0a2 2 0 11-4 0 2 2 0 014 0z"/>
                                </svg>
                                Add to Cart
                            </button>
                            
                            <!-- Buy Now Button (only show when action is 'buy_now') -->
                            <button type="button" 
                                    id="buy-now-with-variations"
                                    onclick="buyNowWithVariations()"
                                    class="hidden w-full bg-yellow-500 text-white hover:bg-yellow-600 focus:ring-2 focus:ring-yellow-500 focus:ring-offset-2 px-6 py-3 rounded-lg text-sm font-semibold transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                </svg>
                                Buy Now
                            </button>
                            
                            <!-- Cancel Button -->
                            <button type="button" 
                                    onclick="closeVariationModal()"
                                    class="w-full bg-white border border-stroke text-black hover:bg-gray-2 focus:ring-2 focus:ring-stroke focus:ring-offset-2 px-6 py-3 rounded-lg text-sm font-medium transition-all duration-200">
                                Cancel
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Loading overlay for variation modal -->
<div id="variation-modal-loading" class="hidden fixed inset-0 z-999 bg-black bg-opacity-50 flex items-center justify-center">
    <div class="bg-white rounded-lg p-6 max-w-sm mx-4">
        <div class="flex items-center space-x-3">
            <svg class="animate-spin h-6 w-6 text-primary" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
            </svg>
            <span class="text-black font-medium">Loading product options...</span>
        </div>
    </div>
</div>

<script>
// Force registration of variation modal functions globally
(function() {
    'use strict';
    console.log('🎛️ [VARIATIONS] Initializing variation modal system...');

// Product Variation Selection Modal Functions
let currentVariationProduct = null;
let variationSelections = {};
let variationValidationRules = {};

// Open variation selection modal
function openVariationModal(productId, actionType = 'cart') {
    console.log('🎛️ [VARIATIONS] Opening modal for product:', productId, 'Action:', actionType);
    
    // Show loading
    document.getElementById('variation-modal-loading').classList.remove('hidden');
    
    // Store the action type
    window.currentVariationAction = actionType;
    
    // Fetch product details and variations
    Promise.all([
        fetchProductDetails(productId),
        fetchProductVariations(productId)
    ])
    .then(([productData, variationsData]) => {
        currentVariationProduct = productData;
        
        // Populate modal with product info
        populateVariationModal(productData, variationsData);
        
        // Hide loading and show modal
        document.getElementById('variation-modal-loading').classList.add('hidden');
        document.getElementById('variation-selection-modal').classList.remove('hidden');
        
        // Focus first variation if any
        const firstVariation = document.querySelector('[data-variation-id]');
        if (firstVariation) {
            firstVariation.focus();
        }
    })
    .catch(error => {
        console.error('🚨 [VARIATIONS] Error loading product variations:', error);
        document.getElementById('variation-modal-loading').classList.add('hidden');
        
        if (window.Utils?.showToast) {
            window.Utils.showToast('Failed to load product options. Please try again.', 'error');
        }
    });
}

// Close variation modal
function closeVariationModal() {
    document.getElementById('variation-selection-modal').classList.add('hidden');
    document.getElementById('variation-modal-loading').classList.add('hidden');
    
    // Reset state
    currentVariationProduct = null;
    variationSelections = {};
    variationValidationRules = {};
    window.currentVariationAction = null;
}

// Fetch product details
function fetchProductDetails(productId) {
    return fetch(`${window.APP_CONFIG.baseUrl}/api/products/${productId}`, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/json'
        }
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        return response.json();
    })
    .then(data => {
        if (!data.success) {
            throw new Error(data.message || 'Failed to fetch product details');
        }
        // Extract product from API response data
        return data.data; // API returns { success: true, data: { product details } }
    });
}

// Fetch product variations
function fetchProductVariations(productId) {
    return fetch(`${window.APP_CONFIG.baseUrl}/api/products/${productId}/variations`, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/json'
        }
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        return response.json();
    })
    .then(data => {
        if (!data.success) {
            throw new Error(data.message || 'Failed to fetch variations');
        }
        // Extract variations from API response data
        return data.data || []; // API returns { success: true, data: [...variations] }
    });
}

// Calculate lowest variation price for initial display (matching product page logic)
function getLowestVariationPrice(variations, basePrice) {
    if (!variations || variations.length === 0) {
        return basePrice;
    }
    
    let lowestPrice = null;
    
    variations.forEach(variation => {
        if (variation.options && variation.options.length > 0) {
            variation.options.forEach(option => {
                const price = parseFloat(option.price_adjustment || 0);
                if (price > 0) {
                    if (lowestPrice === null || price < lowestPrice) {
                        lowestPrice = price;
                    }
                }
            });
        }
    });
    
    // If no variation has price > 0, all use base price
    return lowestPrice !== null ? lowestPrice : basePrice;
}

// Populate variation modal with product and variation data
function populateVariationModal(product, variations) {
    console.log('📝 [VARIATIONS] Populating modal with:', { product, variations });
    
    // Store variation data globally for stock calculations
    window.currentVariationData = variations;
    
    // Safely extract product data with multiple fallbacks
    const productData = product?.data || product?.product || product;
    const productName = productData?.name || productData?.product_name || 'Unknown Product';
    const productPrice = parseFloat(productData?.price || productData?.base_price || 0);
    const baseStock = parseInt(productData?.stock || productData?.quantity || 0);
    
    // FIXED: Prioritize image_url (full URL from API) over image (filename only)
    // The API returns image_url via getProductImageUrl() helper which generates the correct full path
    const productImage = productData?.image_url || productData?.image || null;
    
    console.log('📊 [VARIATIONS] Extracted product data:', { productName, productPrice, baseStock, productImage });
    
    // STOCK CALCULATION LOGIC - Apply variation-aware stock calculation
    let displayStock = baseStock; // Default to base stock
    
    // If product has variations, calculate total variation stock
    if (variations && Array.isArray(variations) && variations.length > 0) {
        let totalVariationStock = 0;
        let hasVariationsWithStock = false;
        
        variations.forEach(variation => {
            const varOptions = variation.options || [];
            if (varOptions.length > 0) {
                varOptions.forEach(option => {
                    const optionStock = parseInt(option.stock_adjustment || option.option_stock || 0);
                    if (optionStock > 0) {
                        totalVariationStock += optionStock;
                        hasVariationsWithStock = true;
                    }
                });
            }
        });
        
        // Use variation stock if variations have stock, otherwise use base stock
        if (hasVariationsWithStock) {
            displayStock = totalVariationStock;
            console.log('📦 [VARIATIONS] Using variation stock:', displayStock, '(total from all variation options)');
        } else {
            console.log('📦 [VARIATIONS] Variations exist but no option stock found, using base stock:', displayStock);
        }
    } else {
        console.log('📦 [VARIATIONS] No variations found, using base stock:', displayStock);
    }
    
    // Apply negative stock protection
    const finalStock = Math.max(0, displayStock);
    console.log('📊 [VARIATIONS] Final stock calculation:', {
        baseStock,
        hasVariations: variations?.length > 0,
        calculatedStock: displayStock,
        finalStock,
        logic: finalStock === baseStock ? 'Using base stock' : 'Using variation stock total'
    });
    
    // Product info - Show LOWEST PRICE initially (like product page), will update when user selects variations
    const lowestPrice = getLowestVariationPrice(variations, productPrice);
    document.getElementById('variation-product-name').textContent = productName;
    document.getElementById('variation-product-price').textContent = `₱${lowestPrice.toFixed(2)}`;
    document.getElementById('variation-product-stock').textContent = finalStock;
    document.getElementById('variation-max-quantity').textContent = finalStock;
    
    // Store base price for calculations
    currentVariationProduct.basePrice = productPrice;
    currentVariationProduct.lowestPrice = lowestPrice;
    
    // Product image - Use the full URL from image_url if available
    const productImageEl = document.getElementById('variation-product-image');
    if (productImage) {
        // Check if productImage is already a full URL or just a filename
        if (productImage.startsWith('http://') || productImage.startsWith('https://')) {
            // Already a full URL (from image_url field)
            productImageEl.src = productImage;
        } else {
            // Just a filename, construct the URL using the product-image route
            productImageEl.src = `${window.APP_CONFIG.baseUrl}/product-image/${productImage}`;
        }
        productImageEl.onerror = function() {
            console.warn('📷 [VARIATIONS] Image failed to load, using placeholder');
            this.src = '<?= base_url("images/branding/paxs-logo.png") ?>';
        };
    } else {
        productImageEl.src = '<?= base_url("images/branding/paxs-logo.png") ?>';
    }
    console.log('📷 [VARIATIONS] Product image set to:', productImageEl.src);
    
    // Set quantity limits
    const quantityInput = document.getElementById('variation-quantity');
    quantityInput.max = finalStock;
    quantityInput.value = 1;
    
    // Show/hide action buttons based on modal action type
    const addToCartBtn = document.getElementById('add-to-cart-with-variations');
    const buyNowBtn = document.getElementById('buy-now-with-variations');
    
    if (window.currentVariationAction === 'buy_now') {
        // Buy Now mode: Only show Buy Now button
        addToCartBtn.classList.add('hidden');
        buyNowBtn.classList.remove('hidden');
        console.log('🔥 [VARIATIONS] Modal configured for BUY NOW only');
    } else {
        // Add to Cart mode: Only show Add to Cart button
        addToCartBtn.classList.remove('hidden');
        buyNowBtn.classList.add('hidden');
        console.log('🛒 [VARIATIONS] Modal configured for ADD TO CART only');
    }
    
    // Generate variations form
    const variationsForm = document.getElementById('variations-form');
    
    if (variations && Array.isArray(variations) && variations.length > 0) {
        variationsForm.innerHTML = variations.map(variation => {
            // Safely extract variation data (handle both naming conventions)
            const varId = variation.id || variation.variation_id;
            const varName = variation.name || variation.variation_name || 'Option';
            const varRequired = variation.is_required == '1' || variation.required == '1';
            const varOptions = variation.options || [];
            
            // Store validation rule
            variationValidationRules[varId] = {
                required: varRequired,
                name: varName
            };
            
            return `
                <div class="mb-6">
                    <label class="block text-sm font-medium text-black mb-3">
                        ${varName}
                        ${varRequired ? '<span class="text-red-500 ml-1">*</span>' : ''}
                        ${varRequired ? '<span class="text-xs text-red-500 ml-2">(Required)</span>' : '<span class="text-xs text-bodydark ml-2">(Optional)</span>'}
                    </label>
                    
                    ${varOptions.length > 0 ? `
                        <div class="space-y-2">
                            ${varOptions.map(option => {
                                const optId = option.id || option.option_id;
                                const optName = option.name || option.option_name || 'Option';
                                const optPrice = parseFloat(option.price_adjustment || option.additional_price || 0);
                                const optStock = parseInt(option.stock_adjustment || option.option_stock || 0);
                                
                                return `
                                    <label class="flex items-center p-3 border border-stroke rounded-lg hover:bg-gray-50 cursor-pointer transition-colors duration-200 ${
                                        optStock <= 0 ? 'opacity-50 cursor-not-allowed bg-gray-100' : ''
                                    }">
                                        <input type="radio" 
                                               name="variation_${varId}" 
                                               value="${optId}"
                                               data-variation-id="${varId}"
                                               data-option-name="${optName.replace(/'/g, "&apos;")}"
                                               data-option-stock="${optStock}"
                                               data-price-adjustment="${optPrice}"
                                               onchange="handleVariationChange(${varId}, ${optId}, '${optName.replace(/'/g, "\\'")}')" 
                                               ${optStock <= 0 ? 'disabled' : ''}
                                               class="text-primary focus:ring-primary border-gray-300">
                                        <div class="ml-3 flex-1">
                                            <div class="flex items-center justify-between">
                                                <span class="text-sm font-medium text-black">${optName}</span>
                                                <div class="flex items-center space-x-2">
                                                    ${optPrice > 0 ? `
                                                        <span class="text-xs text-primary font-medium">
                                                            ₱${optPrice.toFixed(2)}
                                                        </span>
                                                    ` : ''}
                                                    <span class="text-xs ${
                                                        optStock > 0 ? 'text-green-600' : 'text-red-500'
                                                    } font-medium">
                                                        ${optStock > 0 ? `${optStock} left` : 'Out of stock'}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </label>
                                `;
                            }).join('')}
                        </div>
                    ` : `
                        <div class="text-center py-4 text-bodydark">
                            <p class="text-sm">No options available for this variation</p>
                        </div>
                    `}
                </div>
            `;
        }).join('');
    } else {
        // No variations - hide the form
        variationsForm.innerHTML = `
            <div class="text-center py-6 text-bodydark">
                <svg class="w-12 h-12 mx-auto mb-3 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <h4 class="text-sm font-medium text-black mb-1">No Options Required</h4>
                <p class="text-xs">This product doesn't have any variations to select.</p>
            </div>
        `;
    }
    
    // Update total price
    updateTotalPrice();
    
    // FORCE PRICE UPDATE: If no variations require selection, update price immediately
    // This ensures the price shown matches what will be sent to cart/checkout
    if (variations && variations.length > 0) {
        // Check if all variations have default selections or none are required
        let hasRequiredVariations = false;
        variations.forEach(variation => {
            const varRequired = variation.is_required == '1' || variation.required == '1';
            if (varRequired) {
                hasRequiredVariations = true;
            }
        });
        
        // If no required variations, use the lowest price immediately
        if (!hasRequiredVariations) {
            const finalPrice = lowestPrice;
            document.getElementById('variation-product-price').textContent = `₱${finalPrice.toFixed(2)}`;
            document.getElementById('variation-total-price').textContent = `₱${finalPrice.toFixed(2)}`;
            console.log('💰 [VARIATIONS] Using lowest price for optional variations:', finalPrice);
        }
    }
}

// Handle variation selection change
function handleVariationChange(variationId, optionId, optionName) {
    variationSelections[variationId] = {
        optionId: optionId,
        optionName: optionName
    };
    
    console.log('🎛️ [VARIATIONS] Selection updated:', variationSelections);
    
    // Update total price
    updateTotalPrice();
    
    // Update stock limits based on selected variation
    updateStockLimits();
    
    // Clear validation messages
    clearValidationMessages();
}

// NEW: Update stock limits based on selected variations
function updateStockLimits() {
    let maxAvailableStock = 0;
    let hasValidSelection = false;
    
    // Check all selected variations to find the most restrictive stock limit
    Object.keys(variationSelections).forEach(variationId => {
        const selectedRadio = document.querySelector(`input[name="variation_${variationId}"]:checked`);
        
        if (selectedRadio) {
            // Look for stock data in the option element or try to find it from the original data
            const optionId = selectedRadio.value;
            
            // Try to find stock from variation data loaded in populateVariationModal
            if (window.currentVariationData && window.currentVariationData.length > 0) {
                window.currentVariationData.forEach(variation => {
                    if (variation.id == variationId || variation.variation_id == variationId) {
                        const varOptions = variation.options || [];
                        varOptions.forEach(option => {
                            if ((option.id == optionId || option.option_id == optionId)) {
                                const optionStock = parseInt(option.stock_adjustment || option.option_stock || 0);
                                console.log('📦 [STOCK-UPDATE] Found option stock:', {
                                    variationId,
                                    optionId,
                                    optionName: option.name || option.option_name,
                                    optionStock
                                });
                                
                                if (optionStock > 0) {
                                    // Use the most restrictive stock (lowest available)
                                    if (!hasValidSelection || optionStock < maxAvailableStock) {
                                        maxAvailableStock = optionStock;
                                    }
                                    hasValidSelection = true;
                                }
                            }
                        });
                    }
                });
            }
        }
    });
    
    // If no variations selected or no stock found, fall back to base stock
    if (!hasValidSelection) {
        const baseStock = parseInt(currentVariationProduct?.stock || currentVariationProduct?.quantity || 0);
        maxAvailableStock = Math.max(0, baseStock);
        console.log('📦 [STOCK-UPDATE] Using base stock fallback:', maxAvailableStock);
    }
    
    // Apply negative stock protection
    maxAvailableStock = Math.max(0, maxAvailableStock);
    
    console.log('📊 [STOCK-UPDATE] Final stock limit calculation:', {
        hasValidSelection,
        maxAvailableStock,
        logic: hasValidSelection ? 'Using variation option stock' : 'Using base stock fallback'
    });
    
    // Update the UI elements
    const quantityInput = document.getElementById('variation-quantity');
    const maxQuantityDisplay = document.getElementById('variation-max-quantity');
    const stockDisplay = document.getElementById('variation-product-stock');
    
    if (quantityInput) {
        quantityInput.max = maxAvailableStock;
        
        // Reset quantity to 1 if current quantity exceeds new limit
        const currentQuantity = parseInt(quantityInput.value) || 1;
        if (currentQuantity > maxAvailableStock) {
            quantityInput.value = Math.min(1, maxAvailableStock);
        }
    }
    
    if (maxQuantityDisplay) {
        maxQuantityDisplay.textContent = maxAvailableStock;
    }
    
    if (stockDisplay) {
        stockDisplay.textContent = maxAvailableStock;
    }
    
    console.log('✅ [STOCK-UPDATE] Stock limits updated in UI:', {
        maxStock: maxAvailableStock,
        inputMax: quantityInput?.max,
        displayText: maxQuantityDisplay?.textContent
    });
}

// Update quantity
function updateQuantity(delta) {
    const quantityInput = document.getElementById('variation-quantity');
    const currentQuantity = parseInt(quantityInput.value) || 1;
    const maxQuantity = parseInt(quantityInput.max) || 1;
    
    const newQuantity = Math.max(1, Math.min(maxQuantity, currentQuantity + delta));
    quantityInput.value = newQuantity;
    
    // Update total price
    updateTotalPrice();
}

// Update total price calculation
function updateTotalPrice() {
    if (!currentVariationProduct) return;
    
    const basePrice = parseFloat(currentVariationProduct.price) || 0;
    const quantity = parseInt(document.getElementById('variation-quantity').value) || 1;
    
    // PRICE LOGIC: Variation price is ABSOLUTE, not additive
    // - If variation price > 0: Use variation price as final price
    // - If variation price = 0: Use base price
    // - Base price only applies when no variations exist OR variation price is 0
    let finalPrice = basePrice; // Default to base price
    let variationPriceUsed = false;
    let selectedVariationName = '';
    
    console.log('💰 [VARIATION-PRICE] Starting price calculation:', {
        basePrice,
        quantity,
        hasSelections: Object.keys(variationSelections).length > 0
    });
    
    // Get price from selected radio buttons
    Object.keys(variationSelections).forEach(variationId => {
        const selectedRadio = document.querySelector(`input[name="variation_${variationId}"]:checked`);
        
        if (selectedRadio) {
            const optionId = selectedRadio.value;
            selectedVariationName = selectedRadio.dataset.optionName || '';
            
            console.log('💰 [VARIATION-PRICE] Found selected radio button:', {
                variationId,
                optionId,
                optionName: selectedVariationName
            });
            
            // Find the price in the variation data
            if (window.currentVariationData && window.currentVariationData.length > 0) {
                window.currentVariationData.forEach(variation => {
                    if (variation.id == variationId || variation.variation_id == variationId) {
                        const varOptions = variation.options || [];
                        varOptions.forEach(option => {
                            if ((option.id == optionId || option.option_id == optionId)) {
                                const variationPrice = parseFloat(option.price_adjustment || option.option_price || option.price || option.additional_price || 0);
                                
                                console.log('💰 [VARIATION-PRICE] Found variation option:', {
                                    variationId,
                                    optionId,
                                    optionName: option.name || option.option_name,
                                    variationPrice,
                                    priceField: option.price ? 'price' : option.option_price ? 'option_price' : option.price_adjustment ? 'price_adjustment' : 'additional_price'
                                });
                                
                                // ABSOLUTE PRICE LOGIC:
                                // If variation price > 0, use it as the FINAL price (not added to base)
                                // If variation price = 0, keep using base price
                                if (variationPrice > 0) {
                                    finalPrice = variationPrice; // Use as absolute price
                                    variationPriceUsed = true;
                                    
                                    console.log('💰 [VARIATION-PRICE] Using ABSOLUTE variation price:', {
                                        variationId,
                                        optionId,
                                        variationPrice,
                                        basePrice: basePrice + ' (ignored)'
                                    });
                                } else {
                                    console.log('💰 [VARIATION-PRICE] Variation price is 0, using base price:', basePrice);
                                }
                            }
                        });
                    }
                });
            } else {
                console.warn('💰 [VARIATION-PRICE] No variation data available for price calculation');
            }
        }
    });
    
    const totalPrice = finalPrice * quantity;
    
    console.log('💰 [VARIATION-PRICE] Final price calculation:', {
        basePrice,
        finalPrice,
        variationPriceUsed,
        selectedVariationName,
        quantity,
        totalPrice,
        logic: variationPriceUsed ? 'Using absolute variation price' : 'Using base price (no variation price set or price is 0)'
    });
    
    // Update both the unit price display and total price
    const unitPriceDisplay = document.getElementById('variation-product-price');
    if (unitPriceDisplay) {
        unitPriceDisplay.textContent = `₱${finalPrice.toFixed(2)}`;
        
        // Add visual indicator for price changes
        if (variationPriceUsed && finalPrice !== basePrice) {
            unitPriceDisplay.classList.add('text-primary', 'font-bold');
        } else {
            unitPriceDisplay.classList.remove('text-primary', 'font-bold');
        }
    }
    
    const totalPriceDisplay = document.getElementById('variation-total-price');
    if (totalPriceDisplay) {
        totalPriceDisplay.textContent = `₱${totalPrice.toFixed(2)}`;
    }
    
    console.log('💰 [VARIATION-PRICE] UI updated:', {
        unitPrice: unitPriceDisplay?.textContent,
        totalPrice: totalPriceDisplay?.textContent
    });
}

// Validate variation selections
function validateVariationSelections() {
    const errors = [];
    
    Object.keys(variationValidationRules).forEach(variationId => {
        const rule = variationValidationRules[variationId];
        if (rule.required && !variationSelections[variationId]) {
            errors.push(`Please select a ${rule.name}`);
        }
    });
    
    if (errors.length > 0) {
        showValidationMessages(errors);
        return false;
    }
    
    clearValidationMessages();
    return true;
}

// Show validation messages
function showValidationMessages(messages) {
    const container = document.getElementById('variation-validation-messages');
    container.innerHTML = messages.map(message => `
        <div class="flex items-center p-3 bg-red-50 border border-red-200 rounded-lg text-red-700">
            <svg class="w-4 h-4 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span class="text-sm font-medium">${message}</span>
        </div>
    `).join('');
    container.classList.remove('hidden');
}

// Clear validation messages
function clearValidationMessages() {
    const container = document.getElementById('variation-validation-messages');
    container.classList.add('hidden');
    container.innerHTML = '';
}

// Add to cart with variations
function addToCartWithVariations() {
    if (!validateVariationSelections()) {
        return;
    }
    
    const quantity = parseInt(document.getElementById('variation-quantity').value) || 1;
    
    console.log('🛒 [VARIATIONS] Adding to cart with variations:', {
        productId: currentVariationProduct.id,
        quantity: quantity,
        variations: variationSelections
    });
    
    // Call the enhanced add to cart function
    addToCartWithVariationsData(currentVariationProduct.id, quantity, variationSelections);
}

// Buy now with variations
function buyNowWithVariations() {
    if (!validateVariationSelections()) {
        return;
    }
    
    const quantity = parseInt(document.getElementById('variation-quantity').value) || 1;
    
    console.log('🔥 [VARIATIONS] Buy now with variations:', {
        productId: currentVariationProduct.id,
        quantity: quantity,
        variations: variationSelections
    });
    
    // Call the enhanced buy now function
    buyNowWithVariationsData(currentVariationProduct.id, quantity, variationSelections);
}

// Enhanced add to cart function with variation data
function addToCartWithVariationsData(productId, quantity, variations) {
    console.log('🚀 [VARIATIONS-DEBUG] ========== ADD TO CART FUNCTION CALLED ==========');
    console.log('📦 [VARIATIONS-DEBUG] Product ID:', productId, typeof productId);
    console.log('📦 [VARIATIONS-DEBUG] Quantity:', quantity, typeof quantity);
    console.log('📦 [VARIATIONS-DEBUG] Variations object:', variations);
    console.log('📦 [VARIATIONS-DEBUG] Variations keys:', Object.keys(variations));
    console.log('📦 [VARIATIONS-DEBUG] Current product data:', currentVariationProduct);
    console.log('🌍 [VARIATIONS-DEBUG] window.APP_CONFIG:', window.APP_CONFIG);
    console.log('🔐 [VARIATIONS-DEBUG] Session check:', {
        isStudent: window.APP_CONFIG?.isStudent,
        baseUrl: window.APP_CONFIG?.baseUrl,
        csrfToken: window.APP_CONFIG?.csrfToken ? 'Present (length: ' + window.APP_CONFIG.csrfToken.length + ')' : 'Missing'
    });
    
    const button = document.getElementById('add-to-cart-with-variations');
    console.log('🔘 [VARIATIONS-DEBUG] Button element:', button);
    console.log('🔘 [VARIATIONS-DEBUG] Button disabled state:', button?.disabled);
    console.log('🔘 [VARIATIONS-DEBUG] Button classList:', button?.classList.toString());
    
    if (!button) {
        console.error('❌ [VARIATIONS-DEBUG] CRITICAL: Button element not found!');
        return;
    }
    
    const originalContent = button.innerHTML;
    console.log('💾 [VARIATIONS-DEBUG] Original button content saved (length: ' + originalContent.length + ')');
    
    try {
        console.log('✅ [VARIATIONS-DEBUG] Entering try block...');
        
        // Update button state
        console.log('🔄 [VARIATIONS-DEBUG] Disabling button...');
        button.disabled = true;
        console.log('🔄 [VARIATIONS-DEBUG] Button disabled:', button.disabled);
        
        console.log('🔄 [VARIATIONS-DEBUG] Updating button innerHTML...');
        button.innerHTML = `
            <svg class="animate-spin w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
            </svg>
            Adding to Cart...
        `;
        console.log('✅ [VARIATIONS-DEBUG] Button content updated successfully');
        
        console.log('✏️ [VARIATIONS-DEBUG] Button state updated, preparing variation data...');
        console.log('🔍 [VARIATIONS-DEBUG] Variations object detailed inspection:');
        
        // Detailed variation inspection
        Object.keys(variations).forEach((key, index) => {
            console.log(`  📌 [VARIATIONS-DEBUG] Variation ${index + 1}:`, {
                key: key,
                value: variations[key],
                optionId: variations[key]?.optionId,
                optionName: variations[key]?.optionName
            });
        });
        
        // Prepare variation data for API AND calculate price adjustment
        console.log('🔧 [VARIATIONS-DEBUG] Starting variation data transformation...');
        let totalPriceAdjustment = 0;
        const variationData = Object.keys(variations).map((variationId, index) => {
            console.log(`  🔄 [VARIATIONS-DEBUG] Processing variation ${index + 1}:`, {
                variationId: variationId,
                parsed: parseInt(variationId),
                optionId: variations[variationId].optionId,
                optionName: variations[variationId].optionName
            });
            
            // FIXED: Use the variation data from window.currentVariationData instead of DOM scraping
            if (window.currentVariationData && window.currentVariationData.length > 0) {
                window.currentVariationData.forEach(variation => {
                    if (variation.id == variationId || variation.variation_id == variationId) {
                        const varOptions = variation.options || [];
                        varOptions.forEach(option => {
                            if ((option.id == variations[variationId].optionId || option.option_id == variations[variationId].optionId)) {
                                const variationPrice = parseFloat(option.price_adjustment || option.option_price || option.price || option.additional_price || 0);
                                
                                console.log('💰 [VARIATIONS-DEBUG] Found variation option data:', {
                                    variationId,
                                    optionId: variations[variationId].optionId,
                                    optionName: option.name || option.option_name,
                                    variationPrice,
                                    priceField: option.price ? 'price' : option.option_price ? 'option_price' : option.price_adjustment ? 'price_adjustment' : 'additional_price'
                                });
                                
                                // ABSOLUTE PRICING: Use variation price as the final price if > 0
                                if (variationPrice > 0) {
                                    totalPriceAdjustment = variationPrice;
                                    console.log('💰 [VARIATIONS-DEBUG] Using ABSOLUTE variation price:', variationPrice);
                                }
                            }
                        });
                    }
                });
            }
            
            return {
                variation_id: parseInt(variationId),
                option_id: variations[variationId].optionId,
                option_name: variations[variationId].optionName
            };
        });
        
        console.log('📋 [VARIATIONS-DEBUG] Prepared variation data:', variationData);
        console.log('💰 [VARIATIONS-DEBUG] Total price adjustment:', totalPriceAdjustment);
        console.log('📋 [VARIATIONS-DEBUG] Variation data length:', variationData.length);
        console.log('📋 [VARIATIONS-DEBUG] Variation data as JSON:', JSON.stringify(variationData, null, 2));
        
        const requestBody = {
            product_id: productId,
            quantity: quantity,
            selected_variations: variationData, // Changed from 'variations' to 'selected_variations'
            variation_price_adjustment: totalPriceAdjustment // CRITICAL: Add price adjustment
        };
        
        console.log('📮 [VARIATIONS-DEBUG] Request body object:', requestBody);
        console.log('📮 [VARIATIONS-DEBUG] Request body.product_id type:', typeof requestBody.product_id);
        console.log('📮 [VARIATIONS-DEBUG] Request body.quantity type:', typeof requestBody.quantity);
        console.log('📮 [VARIATIONS-DEBUG] Request body.selected_variations type:', typeof requestBody.selected_variations);
        console.log('📮 [VARIATIONS-DEBUG] Request body.variation_price_adjustment:', requestBody.variation_price_adjustment);
        console.log('📮 [VARIATIONS-DEBUG] Request body stringified (formatted):', JSON.stringify(requestBody, null, 2));
        console.log('📮 [VARIATIONS-DEBUG] Request body stringified (compact):', JSON.stringify(requestBody));
        
        const apiUrl = `${window.APP_CONFIG.baseUrl}/api/cart/add`;
        console.log('🌐 [VARIATIONS-DEBUG] API URL:', apiUrl);
        console.log('🔑 [VARIATIONS-DEBUG] CSRF Token:', window.APP_CONFIG.csrfToken);
        console.log('🔑 [VARIATIONS-DEBUG] CSRF Token length:', window.APP_CONFIG.csrfToken?.length);
        
        const fetchOptions = {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': window.APP_CONFIG.csrfToken
            },
            body: JSON.stringify(requestBody)
        };
        
        console.log('📡 [VARIATIONS-DEBUG] Fetch options:', {
            method: fetchOptions.method,
            headers: fetchOptions.headers,
            bodyLength: fetchOptions.body.length
        });
        console.log('📡 [VARIATIONS-DEBUG] Full fetch options:', fetchOptions);
        
        console.log('🚀 [VARIATIONS-DEBUG] Initiating fetch request...');
        console.log('⏱️ [VARIATIONS-DEBUG] Timestamp:', new Date().toISOString());
        
        fetch(apiUrl, fetchOptions)
        .then(async response => {
            console.log('📡 [VARIATIONS-DEBUG] ========== FETCH RESPONSE RECEIVED ==========');
            console.log('📡 [VARIATIONS-DEBUG] Response received at:', new Date().toISOString());
            console.log('📡 [VARIATIONS-DEBUG] Response object:', response);
            console.log('📡 [VARIATIONS-DEBUG] Response status:', response.status);
            console.log('📡 [VARIATIONS-DEBUG] Response status text:', response.statusText);
            console.log('📡 [VARIATIONS-DEBUG] Response OK:', response.ok);
            console.log('📡 [VARIATIONS-DEBUG] Response type:', response.type);
            console.log('📡 [VARIATIONS-DEBUG] Response redirected:', response.redirected);
            console.log('📡 [VARIATIONS-DEBUG] Response URL:', response.url);
            console.log('📡 [VARIATIONS-DEBUG] Response headers object:', response.headers);
            
            // Log all headers
            console.log('📋 [VARIATIONS-DEBUG] Response headers:');
            for (let [key, value] of response.headers.entries()) {
                console.log(`  📌 ${key}: ${value}`);
            }
            
            if (!response.ok) {
                console.error('❌ [VARIATIONS-DEBUG] Response not OK!');
                console.error('❌ [VARIATIONS-DEBUG] HTTP Error Status:', response.status);
                console.error('❌ [VARIATIONS-DEBUG] HTTP Error Text:', response.statusText);
                
                // Read error response body FIRST before throwing
                console.log('🔍 [VARIATIONS-DEBUG] Reading error response body to extract actual message...');
                let errorMessage = `HTTP ${response.status}: ${response.statusText}`; // Default fallback
                
                try {
                    const errorData = await response.json();
                    console.error('📄 [VARIATIONS-DEBUG] Error response JSON:', errorData);
                    console.error('📄 [VARIATIONS-DEBUG] Error message from server:', errorData.message);
                    
                    // Extract actual message from server response
                    if (errorData.message) {
                        errorMessage = errorData.message;
                    }
                } catch (parseError) {
                    console.error('❌ [VARIATIONS-DEBUG] Could not parse error response JSON:', parseError);
                    // errorMessage already set to fallback above
                }
                
                // Throw error with the extracted or fallback message
                throw new Error(errorMessage);
            }
            
            console.log('✅ [VARIATIONS-DEBUG] Response OK, parsing JSON...');
            console.log('🔄 [VARIATIONS-DEBUG] Calling response.json()...');
            return response.json();
        })
        .then(data => {
            console.log('📥 [VARIATIONS-DEBUG] ========== JSON DATA RECEIVED ==========');
            console.log('📥 [VARIATIONS-DEBUG] JSON parsed at:', new Date().toISOString());
            console.log('📥 [VARIATIONS-DEBUG] Raw data:', data);
            console.log('📥 [VARIATIONS-DEBUG] Data type:', typeof data);
            console.log('📥 [VARIATIONS-DEBUG] Data keys:', Object.keys(data));
            console.log('📥 [VARIATIONS-DEBUG] Data.success:', data.success);
            console.log('📥 [VARIATIONS-DEBUG] Data.success type:', typeof data.success);
            console.log('📥 [VARIATIONS-DEBUG] Data.message:', data.message);
            console.log('📥 [VARIATIONS-DEBUG] Data.cart_count:', data.cart_count);
            console.log('📥 [VARIATIONS-DEBUG] Data as JSON:', JSON.stringify(data, null, 2));
            
            if (data.success) {
                console.log('✅ [VARIATIONS-DEBUG] Success response received!');
                console.log('🎉 [VARIATIONS-DEBUG] Item added to cart successfully');
                
                // Success
                if (window.Utils?.showToast) {
                    console.log('📢 [VARIATIONS-DEBUG] Showing success toast...');
                    window.Utils.showToast('Added to cart successfully!', 'success');
                } else {
                    console.warn('⚠️ [VARIATIONS-DEBUG] Utils.showToast not available');
                }
                
                // Update cart count
                if (data.cart_count !== undefined) {
                    console.log('🔢 [VARIATIONS-DEBUG] Updating cart count:', data.cart_count);
                    if (window.updateCartBadge) {
                        console.log('📛 [VARIATIONS-DEBUG] Calling updateCartBadge...');
                        window.updateCartBadge(data.cart_count);
                    } else {
                        console.warn('⚠️ [VARIATIONS-DEBUG] updateCartBadge not available');
                    }
                } else {
                    console.warn('⚠️ [VARIATIONS-DEBUG] cart_count not in response');
                }
                
                // Close modal
                console.log('🚪 [VARIATIONS-DEBUG] Closing variation modal...');
                closeVariationModal();
                console.log('✅ [VARIATIONS-DEBUG] Modal closed');
                
            } else {
                console.error('❌ [VARIATIONS-DEBUG] Success=false in response');
                console.error('❌ [VARIATIONS-DEBUG] Error message:', data.message);
                throw new Error(data.message || 'Failed to add to cart');
            }
        })
        .catch(error => {
            console.error('🚨 [VARIATIONS-DEBUG] ========== CATCH BLOCK EXECUTED ==========');
            console.error('🚨 [VARIATIONS-DEBUG] Catch triggered at:', new Date().toISOString());
            console.error('🚨 [VARIATIONS-DEBUG] Error object:', error);
            console.error('🚨 [VARIATIONS-DEBUG] Error type:', error.constructor.name);
            console.error('🚨 [VARIATIONS-DEBUG] Error message:', error.message);
            console.error('🚨 [VARIATIONS-DEBUG] Error stack:', error.stack);
            console.error('🚨 [VARIATIONS-DEBUG] Error toString():', error.toString());
            
            // Log additional error properties
            console.error('🚨 [VARIATIONS-DEBUG] Error properties:');
            for (let key in error) {
                console.error(`  📌 ${key}:`, error[key]);
            }
            
            if (window.Utils?.showToast) {
                console.error('📢 [VARIATIONS-DEBUG] Showing error toast...');
                window.Utils.showToast(error.message || 'Failed to add to cart', 'error');
            } else {
                console.error('⚠️ [VARIATIONS-DEBUG] Utils.showToast not available for error');
            }
        })
        .finally(() => {
            console.log('🔄 [VARIATIONS-DEBUG] ========== FINALLY BLOCK EXECUTED ==========');
            console.log('🔄 [VARIATIONS-DEBUG] Finally triggered at:', new Date().toISOString());
            console.log('🔄 [VARIATIONS-DEBUG] Resetting button state...');
            
            // Reset button
            button.disabled = false;
            console.log('✅ [VARIATIONS-DEBUG] Button re-enabled');
            
            button.innerHTML = originalContent;
            console.log('✅ [VARIATIONS-DEBUG] Button content restored');
            
            console.log('🏁 [VARIATIONS-DEBUG] Button reset complete');
        });
        
        console.log('✅ [VARIATIONS-DEBUG] Fetch request initiated successfully');
        
    } catch (error) {
        console.error('🚨 [VARIATIONS-DEBUG] ========== TRY-CATCH ERROR ==========');
        console.error('🚨 [VARIATIONS-DEBUG] Outer try-catch triggered at:', new Date().toISOString());
        console.error('🚨 [VARIATIONS-DEBUG] Outer catch error:', error);
        console.error('🚨 [VARIATIONS-DEBUG] Outer catch error type:', error.constructor.name);
        console.error('🚨 [VARIATIONS-DEBUG] Outer catch message:', error.message);
        console.error('🚨 [VARIATIONS-DEBUG] Outer catch stack:', error.stack);
        
        console.log('🔄 [VARIATIONS-DEBUG] Resetting button in catch block...');
        button.disabled = false;
        button.innerHTML = originalContent;
        console.log('✅ [VARIATIONS-DEBUG] Button reset in catch block complete');
    }
    
    console.log('🏁 [VARIATIONS-DEBUG] ========== ADD TO CART FUNCTION COMPLETED ==========');
    console.log('🏁 [VARIATIONS-DEBUG] Function exit at:', new Date().toISOString());
}

// Enhanced buy now function with variation data
function buyNowWithVariationsData(productId, quantity, variations) {
    const button = document.getElementById('buy-now-with-variations');
    const originalContent = button.innerHTML;
    
    try {
        // Update button state
        button.disabled = true;
        button.innerHTML = `
            <svg class="animate-spin w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
            </svg>
            Processing...
        `;
        
        // Prepare variation data for API AND calculate price adjustment
        let totalPriceAdjustment = 0;
        const variationData = Object.keys(variations).map(variationId => {
            // FIXED: Use the variation data from window.currentVariationData instead of DOM scraping
            if (window.currentVariationData && window.currentVariationData.length > 0) {
                window.currentVariationData.forEach(variation => {
                    if (variation.id == variationId || variation.variation_id == variationId) {
                        const varOptions = variation.options || [];
                        varOptions.forEach(option => {
                            if ((option.id == variations[variationId].optionId || option.option_id == variations[variationId].optionId)) {
                                const variationPrice = parseFloat(option.price_adjustment || option.option_price || option.price || option.additional_price || 0);
                                
                                console.log('💰 [BUY-NOW] Found variation option data:', {
                                    variationId,
                                    optionId: variations[variationId].optionId,
                                    optionName: option.name || option.option_name,
                                    variationPrice,
                                    priceField: option.price ? 'price' : option.option_price ? 'option_price' : option.price_adjustment ? 'price_adjustment' : 'additional_price'
                                });
                                
                                // ABSOLUTE PRICING: Use variation price as the final price if > 0
                                if (variationPrice > 0) {
                                    totalPriceAdjustment = variationPrice;
                                    console.log('💰 [BUY-NOW] Using ABSOLUTE variation price:', variationPrice);
                                }
                            }
                        });
                    }
                });
            }
            
            return {
                variation_id: parseInt(variationId),
                option_id: variations[variationId].optionId,
                option_name: variations[variationId].optionName
            };
        });
        
        console.log('💰 [BUY-NOW] Calculated price adjustment:', totalPriceAdjustment);
        
        fetch(`${window.APP_CONFIG.baseUrl}/student/checkout/buy-now`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': window.APP_CONFIG.csrfToken
            },
            body: JSON.stringify({
                product_id: productId,
                quantity: quantity,
                selected_variations: variationData,
                variation_price_adjustment: totalPriceAdjustment // CRITICAL: Add price adjustment
            })
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('✅ [BUY-NOW] Success response received:', data);
            console.log('✅ [BUY-NOW] Redirect URL from backend:', data.redirect_url);
            console.log('✅ [BUY-NOW] Redirect URL type:', typeof data.redirect_url);
            console.log('✅ [BUY-NOW] Fallback URL:', `${window.APP_CONFIG.baseUrl}/student/checkout?buy_now=1`);
            
            if (data.success) {
                // Success - redirect to checkout
                if (window.Utils?.showToast) {
                    window.Utils.showToast('Redirecting to checkout...', 'success');
                }
                
                const finalRedirectUrl = data.redirect_url || `${window.APP_CONFIG.baseUrl}/student/checkout?buy_now=1`;
                console.log('✅ [BUY-NOW] Final redirect URL (will navigate to):', finalRedirectUrl);
                
                setTimeout(() => {
                    console.log('🚀 [BUY-NOW] Executing redirect NOW to:', finalRedirectUrl);
                    window.location.href = finalRedirectUrl;
                }, 600);
                
            } else {
                throw new Error(data.message || 'Failed to process buy now request');
            }
        })
        .catch(error => {
            console.error('🚨 [VARIATIONS] Buy now error:', error);
            
            if (window.Utils?.showToast) {
                window.Utils.showToast(error.message || 'Failed to process buy now request', 'error');
            }
        })
        .finally(() => {
            // Reset button
            button.disabled = false;
            button.innerHTML = originalContent;
        });
        
    } catch (error) {
        console.error('🚨 [VARIATIONS] Buy now error:', error);
        button.disabled = false;
        button.innerHTML = originalContent;
    }
}

// Expose functions globally
window.openVariationModal = openVariationModal;
window.closeVariationModal = closeVariationModal;
window.updateQuantity = updateQuantity;
window.handleVariationChange = handleVariationChange;
window.addToCartWithVariations = addToCartWithVariations;
window.buyNowWithVariations = buyNowWithVariations;

console.log('✅ [VARIATIONS] Product variation selection modal ready');

})(); // End IIFE
</script>
