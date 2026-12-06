<!-- Enhanced Cart Modal with Custom Tailwind Colors -->
<div id="cart-modal" class="hidden fixed inset-0 z-999 overflow-hidden" aria-labelledby="slide-over-title" role="dialog" aria-modal="true">
    <!-- Background overlay -->
    <div class="absolute inset-0 overflow-hidden">
        <div class="absolute inset-0 bg-black bg-opacity-50 transition-opacity" onclick="toggleCartModal()"></div>
        
        <!-- Cart Panel - Wider for better content display -->
        <div class="fixed inset-y-0 right-0 max-w-full flex">
            <div class="w-screen max-w-lg transform transition ease-in-out duration-300">
                <div class="h-full flex flex-col bg-white shadow-card">
                    
                    <!-- Cart Header - Optimized -->
                    <div class="px-5 sm:px-6 py-5 border-b border-stroke bg-gray-2/30">
                        <div class="flex items-start justify-between">
                            <h2 class="text-xl font-bold text-black flex items-center gap-2.5" id="slide-over-title">
                                <svg class="h-7 w-7 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                                </svg>
                                Shopping Cart
                            </h2>
                            <div class="ml-3 h-7 flex items-center">
                                <button type="button" 
                                        onclick="toggleCartModal()"
                                        class="p-2 rounded-lg text-bodydark hover:text-black hover:bg-gray-2 transition-all duration-200">
                                    <span class="sr-only">Close panel</span>
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                        
                        <!-- Select All Checkbox Row -->
                        <div id="cart-select-all-container" class="hidden mt-4 pt-3 border-t border-stroke/50">
                            <label class="flex items-center gap-3 cursor-pointer group">
                                <div class="relative">
                                    <input type="checkbox" 
                                           id="cart-select-all" 
                                           class="peer sr-only"
                                           onchange="toggleSelectAllCartItems(this.checked)">
                                    <div class="w-5 h-5 border-2 border-stroke rounded-md bg-white peer-checked:bg-primary peer-checked:border-primary transition-all duration-200 flex items-center justify-center group-hover:border-primary/50">
                                        <svg class="w-3 h-3 text-white opacity-0 peer-checked:opacity-100 transition-opacity duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </div>
                                </div>
                                <span class="text-sm font-medium text-black group-hover:text-primary transition-colors">Select All</span>
                                <span id="cart-selected-count" class="text-xs text-bodydark bg-gray-2 px-2 py-0.5 rounded-full">(0 selected)</span>
                            </label>
                        </div>
                    </div>

                    <!-- Cart Items Container - Optimized -->
                    <div class="flex-1 overflow-y-auto px-5 sm:px-6 py-4">
                        <div class="flow-root">
                            <ul id="cart-items-list" role="list" class="divide-y divide-stroke">
                                <!-- Cart items will be loaded here dynamically -->
                                <li class="hidden" id="empty-cart-message">
                                    <div class="text-center py-16">
                                        <div class="mx-auto h-24 w-24 bg-gray-2 rounded-full flex items-center justify-center mb-5">
                                            <svg class="h-12 w-12 text-bodydark" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m-.4-1H2m5.4 13a2 2 0 11-4 0 2 2 0 014 0zm10 0a2 2 0 11-4 0 2 2 0 014 0z"/>
                                            </svg>
                                        </div>
                                        <h3 class="text-lg font-semibold text-black mb-2">Your cart is empty</h3>
                                        <p class="text-sm text-bodydark mb-6">Start shopping to add items to your cart!</p>
                                        <button onclick="toggleCartModal(); window.location.href='<?= base_url('/student/products') ?>'" 
                                                class="bg-primary text-white hover:bg-primary/90 px-8 py-3 rounded-lg text-sm font-medium transition-colors duration-200 shadow-sm">
                                            Continue Shopping
                                        </button>
                                    </div>
                                </li>
                                
                                <!-- Sign In Required Message (for non-authenticated users) -->
                                <li class="hidden" id="signin-required-message">
                                    <div class="text-center py-12">
                                        <div class="mx-auto h-20 w-20 bg-primary/10 rounded-full flex items-center justify-center mb-6">
                                            <svg class="h-10 w-10 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                            </svg>
                                        </div>
                                        <h3 class="text-base font-semibold text-black mb-3">Sign In Required</h3>
                                        <p class="text-sm text-bodydark mb-8 max-w-sm mx-auto leading-relaxed">
                                            You need to sign in to your account to view your cart and proceed to checkout.
                                        </p>
                                        <div class="space-y-3">
                                            <button onclick="toggleCartModal(); window.location.href='<?= base_url('/login') ?>'" 
                                                    class="w-full bg-primary text-white hover:bg-primary/90 focus:ring-2 focus:ring-primary focus:ring-offset-2 px-6 py-3 rounded-lg text-sm font-semibold transition-all duration-200 shadow-sm flex items-center justify-center gap-2">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                                </svg>
                                                Sign In to Continue
                                            </button>
                                        </div>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- Cart Footer - Optimized -->
                    <div class="border-t border-stroke px-5 sm:px-6 py-5 bg-white">
                        <!-- Cart Summary - Optimized with Selected Items Info -->
                        <div class="bg-gray-2/50 rounded-xl px-5 py-4 mb-4">
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-sm text-bodydark">Selected Items</span>
                                <span class="text-sm font-medium text-black" id="cart-selected-items-count">0 items</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-lg font-semibold text-bodydark">Subtotal</span>
                                <span class="text-2xl font-bold text-primary" id="cart-subtotal">₱0.00</span>
                            </div>
                        </div>
                        <p class="text-xs text-bodydark mb-5 text-center">Shipping and taxes calculated at pickup</p>
                        
                        <!-- Action Buttons - Optimized -->
                        <div class="space-y-3">
                            <button id="checkout-btn" 
                                    onclick="proceedToCheckout()" 
                                    class="w-full bg-primary text-white hover:bg-primary/90 px-6 py-3.5 rounded-lg text-base font-semibold transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed shadow-sm hover:shadow-md flex items-center justify-center gap-2"
                                    disabled>
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                                </svg>
                                Proceed to Checkout
                            </button>
                            
                            <button onclick="toggleCartModal()" 
                                    class="w-full bg-gray-2 text-black hover:bg-stroke px-6 py-3 rounded-lg text-sm font-medium transition-colors duration-200">
                                Continue Shopping
                            </button>
                        </div>

                        <!-- Additional Info - Optimized -->
                        <div class="mt-4 text-center">
                            <p class="text-xs text-bodydark/80 flex items-center justify-center gap-1.5">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                </svg>
                                Secure checkout powered by PRODAXSYS
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Remove Item Confirmation Modal - Small & Centered -->
<div id="remove-item-modal" class="hidden fixed inset-0 z-9999 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <!-- Background overlay -->
        <div class="fixed inset-0 bg-black bg-opacity-50 transition-opacity" aria-hidden="true" onclick="closeRemoveItemModal()"></div>

        <!-- Center modal -->
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

        <!-- Modal panel -->
        <div class="inline-block align-bottom bg-white rounded-2xl text-left overflow-hidden shadow-6 transform transition-all sm:my-8 sm:align-middle sm:max-w-sm sm:w-full">
            <!-- Modal content -->
            <div class="bg-white px-6 pt-6 pb-5">
                <!-- Icon -->
                <div class="mx-auto flex items-center justify-center h-14 w-14 rounded-full bg-meta-1/10 mb-4">
                    <svg class="h-7 w-7 text-meta-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </div>
                
                <!-- Title & Message -->
                <div class="text-center">
                    <h3 class="text-lg font-semibold text-black mb-2" id="modal-title">
                        Remove Item?
                    </h3>
                    <p class="text-sm text-bodydark mb-1">
                        Are you sure you want to remove
                    </p>
                    <p class="text-sm font-semibold text-black mb-4" id="remove-item-name">
                        <!-- Item name will be inserted here -->
                    </p>
                    <p class="text-xs text-bodydark2">
                        This action cannot be undone.
                    </p>
                </div>
            </div>
            
            <!-- Action buttons -->
            <div class="bg-gray-2/30 px-6 py-4 flex gap-3">
                <button type="button" 
                        onclick="closeRemoveItemModal()" 
                        class="flex-1 bg-white border border-stroke text-black hover:bg-gray-2 px-4 py-2.5 rounded-lg text-sm font-medium transition-colors duration-200">
                    Cancel
                </button>
                <button type="button" 
                        onclick="confirmRemoveItem()" 
                        class="flex-1 bg-meta-1 text-white hover:bg-meta-1/90 px-4 py-2.5 rounded-lg text-sm font-semibold transition-colors duration-200 shadow-sm">
                    Remove
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Cart Item Template (Hidden) - Optimized & Responsive with Checkbox -->
<template id="cart-item-template">
    <li class="py-5">
        <div class="flex gap-3">
            <!-- Item Selection Checkbox -->
            <div class="flex-shrink-0 flex items-start pt-1">
                <label class="cursor-pointer group">
                    <input type="checkbox" 
                           class="cart-item-checkbox peer sr-only"
                           checked
                           onchange="updateCartItemSelection(this)">
                    <div class="w-5 h-5 border-2 border-stroke rounded-md bg-white peer-checked:bg-primary peer-checked:border-primary transition-all duration-200 flex items-center justify-center group-hover:border-primary/50 group-hover:shadow-sm">
                        <svg class="w-3 h-3 text-white opacity-0 peer-checked:opacity-100 transition-opacity duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                </label>
            </div>
            
            <!-- Product Image - Larger -->
            <div class="flex-shrink-0 w-24 h-24 sm:w-28 sm:h-28 border border-stroke rounded-lg overflow-hidden bg-gray-2/30">
                <img src="" alt="" class="w-full h-full object-center object-cover cart-item-image" 
                     loading="lazy" onerror="handleCartImageError(this)">
            </div>

            <!-- Product Details - Flexible Layout -->
            <div class="flex-1 flex flex-col min-w-0">
                <div class="flex-1">
                    <!-- Product Name & Price -->
                    <div class="flex justify-between gap-3 mb-2">
                        <h3 class="text-base font-semibold text-black cart-item-name leading-tight pr-2"></h3>
                        <p class="text-base font-bold text-primary cart-item-total flex-shrink-0 whitespace-nowrap"></p>
                    </div>
                    
                    <!-- Product Description -->
                    <p class="text-sm text-bodydark cart-item-description mb-1 line-clamp-2"></p>
                    
                    <!-- Stock Info -->
                    <p class="text-xs text-bodydark2 cart-item-stock mb-3"></p>
                </div>
                
                <!-- Controls Section -->
                <div class="flex items-center justify-between pt-3 border-t border-stroke/50">
                    <!-- Quantity Controls -->
                    <div class="flex items-center gap-2.5">
                        <span class="text-sm text-bodydark font-medium">Qty:</span>
                        <div class="flex items-center border border-stroke rounded-lg shadow-sm bg-white">
                            <button type="button" 
                                    class="decrease-qty p-2 text-bodydark hover:text-black hover:bg-gray-2 transition-colors duration-200 rounded-l-lg">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M20 12H4"/>
                                </svg>
                            </button>
                            <input type="number" 
                                   min="1" 
                                   class="cart-item-quantity w-14 text-center border-0 focus:ring-2 focus:ring-primary focus:border-primary text-base font-medium py-2 hover:bg-gray-50 focus:bg-white transition-colors duration-200 cursor-text" 
                                   title="Click to edit quantity (max based on stock)">
                            <button type="button" 
                                    class="increase-qty p-2 text-bodydark hover:text-black hover:bg-gray-2 transition-colors duration-200 rounded-r-lg">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Remove Button -->
                    <button type="button" 
                            class="remove-item text-sm font-medium text-meta-1 hover:text-meta-1/80 transition-colors duration-200 flex items-center gap-1.5 px-2 py-1 rounded-md hover:bg-meta-1/10">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        <span class="hidden sm:inline">Remove</span>
                    </button>
                </div>
            </div>
        </div>
    </li>
</template>

<script>
// Prevent duplicate script execution
if (typeof window.cartModalLoaded === 'undefined') {
    window.cartModalLoaded = true;
    console.log('🛒 [CART-MODAL] Initializing cart modal system...');

// Enhanced Cart Management
class CartManager {
    constructor() {
        this.items = [];
        this.subtotal = 0;
        this.isLoading = false;
        this.authConfig = null; // Store authentication configuration
        
        console.log('🛒 [CART-MANAGER] CartManager constructor called');
        this.init();
    }

    init() {
        console.log('🛒 [CART-MANAGER] Initializing CartManager');
        this.loadCartItems();
        this.bindEvents();
    }

    /**
     * Enhanced authentication check that waits for APP_CONFIG and uses multiple indicators
     */
    async checkAuthentication() {
        console.log('🔐 [AUTH-CHECK] Starting authentication verification...');
        
        // Method 1: Wait for APP_CONFIG to be available (up to 3 seconds)
        let appConfigChecks = 0;
        const maxChecks = 30; // 30 * 100ms = 3 seconds max wait
        
        while (!window.APP_CONFIG && appConfigChecks < maxChecks) {
            console.log(`🔄 [AUTH-CHECK] Waiting for APP_CONFIG... (${appConfigChecks + 1}/${maxChecks})`);
            await new Promise(resolve => setTimeout(resolve, 100));
            appConfigChecks++;
        }
        
        // Method 2: Check APP_CONFIG if available
        if (window.APP_CONFIG) {
            console.log('🔐 [AUTH-CHECK] APP_CONFIG found:', window.APP_CONFIG);
            if (window.APP_CONFIG.isStudent && window.APP_CONFIG.studentId) {
                return {
                    isAuthenticated: true,
                    method: 'APP_CONFIG',
                    studentId: window.APP_CONFIG.studentId,
                    baseUrl: window.APP_CONFIG.baseUrl,
                    csrfToken: window.APP_CONFIG.csrfToken
                };
            }
        }
        
        // Method 3: Check for body data-student-id attribute (fallback)
        const bodyStudentId = document.body.getAttribute('data-student-id');
        if (bodyStudentId && bodyStudentId !== '0' && bodyStudentId !== '') {
            console.log('🔐 [AUTH-CHECK] Found body student ID:', bodyStudentId);
            
            // Get base configuration
            const baseUrl = window.APP_CONFIG?.baseUrl || window.location.origin;
            const csrfToken = window.APP_CONFIG?.csrfToken || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            
            return {
                isAuthenticated: true,
                method: 'body-attribute',
                studentId: parseInt(bodyStudentId),
                baseUrl: baseUrl,
                csrfToken: csrfToken
            };
        }
        
        // Method 4: Check sessionStorage for cart data (indicates recent authentication)
        const storedCartCount = sessionStorage.getItem('cart_count');
        const studentIdSession = sessionStorage.getItem('student_id');
        if (storedCartCount && studentIdSession && studentIdSession !== '0') {
            console.log('🔐 [AUTH-CHECK] Found session storage auth data');
            
            const baseUrl = window.APP_CONFIG?.baseUrl || window.location.origin;
            const csrfToken = window.APP_CONFIG?.csrfToken || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            
            return {
                isAuthenticated: true,
                method: 'session-storage',
                studentId: parseInt(studentIdSession),
                baseUrl: baseUrl,
                csrfToken: csrfToken
            };
        }
        
        console.log('🔐 [AUTH-CHECK] No valid authentication found');
        return {
            isAuthenticated: false,
            method: 'none'
        };
    }

    async loadCartItems() {
        console.log('🛒 [CART-MODAL-DEBUG] loadCartItems() called');
        
        // Prevent multiple simultaneous loads
        if (this.isLoading) {
            console.log('🛒 [CART-MODAL-DEBUG] Already loading, skipping...');
            return;
        }
        
        this.isLoading = true;
        
        // ENHANCED AUTH CHECK: Wait for APP_CONFIG if not available, then check multiple auth indicators
        const authResult = await this.checkAuthentication();
        console.log('🛒 [CART-MODAL-DEBUG] Authentication result:', authResult);
        
        if (!authResult.isAuthenticated) {
            console.log('🛒 [CART-MODAL-DEBUG] User not authenticated, showing sign-in required message');
            this.showSignInRequired();
            this.isLoading = false;
            return;
        }
        
        // Store auth config for use in other methods
        this.authConfig = authResult;

        try {
            // COMPREHENSIVE URL FORMATION LOGGING FOR LOAD CART
            console.log('%c🔍 [LOAD-CART-URL-DEBUG] Building load cart URL...', 'background: #333; color: #00FF00; font-size: 13px; font-weight: bold; padding: 3px;');
            console.log('▸ authResult.baseUrl:', '"' + authResult.baseUrl + '"');
            console.log('▸ baseUrl length:', authResult.baseUrl.length);
            console.log('▸ baseUrl ends with slash:', authResult.baseUrl.endsWith('/'));
            console.log('▸ baseUrl last 5 chars:', authResult.baseUrl.slice(-5));
            
            // FIX: Remove trailing slash from baseUrl before concatenating with path
            const cleanBaseUrl = authResult.baseUrl.endsWith('/') ? authResult.baseUrl.slice(0, -1) : authResult.baseUrl;
            const loadCartUrl = cleanBaseUrl + '/api/cart';
            console.log('▸ Concatenated URL:', '"' + loadCartUrl + '"');
            console.log('▸ URL contains //', loadCartUrl.includes('//') && !loadCartUrl.startsWith('http'));
            
            if (loadCartUrl.includes('//') && !loadCartUrl.startsWith('http')) {
                const doubleSlashIndex = loadCartUrl.indexOf('//', loadCartUrl.indexOf('://') + 3);
                if (doubleSlashIndex !== -1) {
                    console.error('❌ [LOAD-CART-URL-DEBUG] DOUBLE SLASH DETECTED at index:', doubleSlashIndex);
                    console.error('▸ Characters around double slash:', loadCartUrl.substring(doubleSlashIndex - 5, doubleSlashIndex + 10));
                }
            }
            console.log('%c🔍 [LOAD-CART-URL-DEBUG-END]', 'background: #333; color: #00FF00; font-size: 13px; font-weight: bold; padding: 3px;');
            
            console.log('🛒 [CART-MODAL-DEBUG] Making API request to:', loadCartUrl);
            
            // Use existing /api/cart endpoint instead of /api/cart/items
            const response = await fetch(cleanBaseUrl + '/api/cart', {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': authResult.csrfToken
                },
                cache: 'no-cache' // Ensure fresh data
            });

            console.log('🛒 [CART-MODAL-DEBUG] Response status:', response.status, response.ok);

            if (!response.ok) {
                // Handle HTTP error responses
                let errorMessage = `HTTP ${response.status}: ${response.statusText}`;
                try {
                    const errorData = await response.json();
                    if (errorData.message) {
                        errorMessage = errorData.message;
                    }
                } catch (parseError) {
                    // If JSON parsing fails, use the default HTTP error message
                }
                throw new Error(errorMessage);
            }

            const data = await response.json();
            console.log('🛒 [CART-MODAL-DEBUG] Raw API response:', data);
            
            if (data.success) {
                // Handle ApiResponse format where data might be nested
                const cartData = data.data || data;
                console.log('🛒 [CART-MODAL-DEBUG] Cart data after extraction:', cartData);
                
                // Map the cart items to the expected format
                const rawItems = cartData.cart_items || cartData.items || [];
                console.log('🛒 [CART-MODAL-DEBUG] Raw cart items:', rawItems);
                
                // Transform items to expected format
                this.items = rawItems.map(item => {
                    // Calculate price using ABSOLUTE variation pricing logic
                    const basePrice = parseFloat(item.price || 0);
                    const variationAdjustment = parseFloat(item.variation_price_adjustment || 0);
                    // If variation_price_adjustment > 0, use it as ABSOLUTE price
                    // Otherwise, use base price
                    const adjustedPrice = variationAdjustment > 0 ? variationAdjustment : basePrice;
                    
                    return {
                        id: item.id,
                        product_id: item.product_id,
                        name: item.name || item.product_name,
                        price: basePrice,
                        adjusted_price: adjustedPrice,
                        variation_price_adjustment: variationAdjustment, // Keep original for reference
                        quantity: parseInt(item.quantity || 1),
                        stock: parseInt(item.stock || 0),
                        image: item.image,
                        image_path: item.image_path,
                        description: `₱${adjustedPrice.toFixed(2)} each`,
                        total: adjustedPrice * parseInt(item.quantity || 1),
                        parsed_variations: item.parsed_variations || null,
                        selected_variations: item.selected_variations || item.parsed_variations || null
                    };
                });
                
                this.subtotal = parseFloat(cartData.total || 0);
                
                console.log('🛒 [CART-MODAL-DEBUG] Processed cart data:', {
                    itemCount: this.items.length,
                    subtotal: this.subtotal,
                    items: this.items
                });
                
                // Force UI update
                this.renderCartItems();
                this.updateCartSummary();
            } else {
                console.error('🛒 [CART-MODAL-DEBUG] API returned error:', data.message);
                throw new Error(data.message || 'Failed to load cart items');
            }
        } catch (error) {
            console.error('🚨 [CART-MODAL] Error loading cart:', error);
            this.showEmptyCart();
            if (window.Utils?.showToast) {
                window.Utils.showToast('Error loading cart items: ' + error.message, 'error');
            }
        } finally {
            this.isLoading = false;
        }
    }

    renderCartItems() {
        const container = document.getElementById('cart-items-list');
        const emptyMessage = document.getElementById('empty-cart-message');
        const signInMessage = document.getElementById('signin-required-message');
        const cartSummary = document.querySelector('.border-t.border-stroke');
        
        if (!container) return;

        // Clear existing items (except messages)
        const existingItems = container.querySelectorAll('li:not(#empty-cart-message):not(#signin-required-message)');
        existingItems.forEach(item => item.remove());

        // Hide both messages initially
        if (emptyMessage) emptyMessage.classList.add('hidden');
        if (signInMessage) signInMessage.classList.add('hidden');
        
        // Show cart summary for authenticated users
        if (cartSummary) cartSummary.classList.remove('hidden');

        if (this.items.length === 0) {
            this.showEmptyCart();
            return;
        }

        this.items.forEach(item => {
            const itemElement = this.createCartItemElement(item);
            container.appendChild(itemElement);
        });

        this.updateCheckoutButton();
        
        // Initialize checkbox selection system after items are rendered
        if (typeof window.initializeCartCheckboxes === 'function') {
            window.initializeCartCheckboxes();
        }
    }

    createCartItemElement(item) {
        const template = document.getElementById('cart-item-template');
        const clone = template.content.cloneNode(true);
        const li = clone.querySelector('li');

        // Set item data attributes
        li.dataset.productId = item.product_id;
        li.dataset.cartId = item.id; // Add cart ID for quick DOM updates
        
        // Add transition styles for smooth animations
        li.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
        li.style.opacity = '1';
        li.style.transform = 'translateX(0)';

        // Populate item details
        const image = clone.querySelector('.cart-item-image');
        
        // Use the proper image_path from the API response, or fallback to manual construction
        if (item.image_path) {
            image.src = item.image_path;
        } else if (item.image) {
            const baseUrl = this.authConfig?.baseUrl || window.APP_CONFIG?.baseUrl || window.location.origin;
            image.src = `${baseUrl}/assets/images/products/${item.image}`;
        } else {
            image.src = '<?= base_url("images/branding/paxs-logo.png") ?>';
        }
        
        image.alt = item.name;
        image.onerror = function() {
            console.log('🖼️ [CART-MODAL] Image error for:', this.src);
            // Fallback to the consistent placeholder
            if (this.src !== '<?= base_url("images/branding/paxs-logo.png") ?>') {
                this.src = '<?= base_url("images/branding/paxs-logo.png") ?>';
            }
            this.onerror = null; // Prevent infinite loop
        };

        clone.querySelector('.cart-item-name').textContent = item.name;
        
        // Display selected variations with editable dropdowns if they exist
        const nameContainer = clone.querySelector('.cart-item-name').parentElement;
        
        // Parse variations if they're a string
        let parsedVariations = item.parsed_variations;
        if (typeof parsedVariations === 'string') {
            try {
                parsedVariations = JSON.parse(parsedVariations);
            } catch (e) {
                console.error('🚨 [CART-MODAL] Failed to parse variations:', e);
                parsedVariations = null;
            }
        }
        
        // Convert array format to object format for easier lookup
        // Array format: [{"variation_id":4,"option_id":12,"option_name":"Small"}]
        // Object format: {"Size": "Small"}
        let variationsObject = null;
        if (Array.isArray(parsedVariations) && parsedVariations.length > 0) {
            variationsObject = {};
            parsedVariations.forEach(v => {
                // Store by option_name since we don't have variation_name in the array
                // We'll fetch the variation name from the API
                variationsObject[v.variation_id] = {
                    option_id: v.option_id,
                    option_name: v.option_name
                };
            });
        } else if (parsedVariations && typeof parsedVariations === 'object' && !Array.isArray(parsedVariations)) {
            variationsObject = parsedVariations;
        }
        
        console.log('🎨 [CART-MODAL] Item variations:', {
            cartItemId: item.id,
            productId: item.product_id,
            raw_variations: item.selected_variations,
            parsed_variations: parsedVariations,
            variations_object: variationsObject,
            hasVariations: variationsObject && Object.keys(variationsObject).length > 0
        });
        
        if (variationsObject && Object.keys(variationsObject).length > 0) {
            const variationsDiv = document.createElement('div');
            variationsDiv.className = 'mt-2 space-y-2';
            variationsDiv.dataset.cartItemId = item.id;
            variationsDiv.dataset.productId = item.product_id;
            
            // Placeholder for variations - will be populated after fetching options
            variationsDiv.innerHTML = '<div class="text-xs text-bodydark animate-pulse">Loading variations...</div>';
            
            nameContainer.appendChild(variationsDiv);
            
            // Fetch and render variation options
            this.loadVariationOptions(item.product_id, item.id, variationsObject, variationsDiv);
        }
        
        // Use adjusted_price which already has ABSOLUTE pricing logic applied
        const effectivePrice = item.adjusted_price || item.price;
        clone.querySelector('.cart-item-total').textContent = `₱${(parseFloat(effectivePrice) * parseInt(item.quantity)).toFixed(2)}`;
        clone.querySelector('.cart-item-description').textContent = `₱${parseFloat(effectivePrice).toFixed(2)} each`;
        
        // Display stock information
        const stockElement = clone.querySelector('.cart-item-stock');
        if (stockElement) {
            const stockCount = parseInt(item.stock || 0);
            if (stockCount <= 5) {
                stockElement.textContent = `Only ${stockCount} left in stock`;
                stockElement.classList.add('text-meta-1'); // Red text for low stock
            } else {
                stockElement.textContent = `${stockCount} in stock`;
                stockElement.classList.add('text-bodydark2'); // Normal text
            }
        }
        
        const quantityInput = clone.querySelector('.cart-item-quantity');
        quantityInput.value = item.quantity;
        quantityInput.max = item.stock; // Set maximum quantity based on stock
        quantityInput.min = 1;

        // Bind quantity change events with stock validation
        const decreaseBtn = clone.querySelector('.decrease-qty');
        const increaseBtn = clone.querySelector('.increase-qty');
        const removeBtn = clone.querySelector('.remove-item');

        decreaseBtn.addEventListener('click', () => this.updateQuantity(item.id, parseInt(item.quantity) - 1));
        
        increaseBtn.addEventListener('click', () => {
            const newQuantity = parseInt(item.quantity) + 1;
            const maxStock = parseInt(item.stock || 0);
            
            if (newQuantity > maxStock) {
                if (window.Utils?.showToast) {
                    window.Utils.showToast(`Cannot add more items. Only ${maxStock} available in stock.`, 'warning');
                }
                // Disable the increase button temporarily
                increaseBtn.disabled = true;
                increaseBtn.classList.add('opacity-50', 'cursor-not-allowed');
                setTimeout(() => {
                    increaseBtn.disabled = false;
                    increaseBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                }, 2000);
                return;
            }
            
            this.updateQuantity(item.id, newQuantity);
        });
        
        removeBtn.addEventListener('click', () => this.removeItem(item.id));
        
        // Add manual quantity input event listeners
        quantityInput.addEventListener('input', (e) => this.handleQuantityInput(e, item));
        quantityInput.addEventListener('blur', (e) => this.handleQuantityBlur(e, item));
        quantityInput.addEventListener('keydown', (e) => this.handleQuantityKeydown(e, item));
        
        // Disable increase button if already at max stock
        if (parseInt(item.quantity) >= parseInt(item.stock || 0)) {
            increaseBtn.disabled = true;
            increaseBtn.classList.add('opacity-50', 'cursor-not-allowed');
            increaseBtn.title = 'Maximum stock reached';
        }

        return clone;
    }

    // Handle real-time input validation
    handleQuantityInput(event, item) {
        const input = event.target;
        const value = input.value;
        const maxStock = parseInt(item.stock || 0);
        
        // Remove any non-numeric characters except for temporary states
        if (value && !/^\d+$/.test(value)) {
            input.value = value.replace(/[^\d]/g, '');
        }
        
        // Add visual feedback for invalid ranges
        const numValue = parseInt(input.value || 0);
        if (numValue > maxStock) {
            input.classList.add('text-meta-1', 'bg-meta-1/10');
            input.title = `Maximum available: ${maxStock}`;
        } else if (numValue < 1 && input.value !== '') {
            input.classList.add('text-meta-1', 'bg-meta-1/10');
            input.title = 'Minimum quantity: 1';
        } else {
            input.classList.remove('text-meta-1', 'bg-meta-1/10');
            input.title = 'Enter quantity (max based on stock)';
        }
    }
    
    // Handle when user clicks away from input
    handleQuantityBlur(event, item) {
        const input = event.target;
        const newValue = parseInt(input.value || 0);
        const currentQuantity = parseInt(item.quantity);
        const maxStock = parseInt(item.stock || 0);
        
        console.log('🔢 [CART-MODAL] Quantity blur event:', { newValue, currentQuantity, maxStock });
        
        // Reset visual feedback
        input.classList.remove('text-meta-1', 'bg-meta-1/10');
        
        // Handle empty or invalid input
        if (!input.value || newValue < 1) {
            input.value = currentQuantity; // Reset to current value
            input.title = 'Enter quantity (max based on stock)';
            return;
        }
        
        // Handle exceeding stock
        if (newValue > maxStock) {
            input.value = Math.min(currentQuantity, maxStock); // Reset to safe value
            if (window.Utils?.showToast) {
                window.Utils.showToast(`Cannot set quantity to ${newValue}. Only ${maxStock} available in stock.`, 'warning');
            }
            return;
        }
        
        // If value actually changed, update cart
        if (newValue !== currentQuantity) {
            console.log('🔢 [CART-MODAL] Updating quantity via input:', { from: currentQuantity, to: newValue });
            this.updateQuantity(item.id, newValue);
        }
    }
    
    // Handle Enter key press
    handleQuantityKeydown(event, item) {
        if (event.key === 'Enter') {
            event.preventDefault();
            event.target.blur(); // Trigger blur event to handle the update
        }
        
        // Allow: backspace, delete, tab, escape, enter, home, end, left, right
        if ([8, 9, 27, 13, 46, 35, 36, 37, 39].indexOf(event.keyCode) !== -1 ||
            // Allow Ctrl+A, Ctrl+C, Ctrl+V, Ctrl+X
            (event.keyCode === 65 && event.ctrlKey === true) ||
            (event.keyCode === 67 && event.ctrlKey === true) ||
            (event.keyCode === 86 && event.ctrlKey === true) ||
            (event.keyCode === 88 && event.ctrlKey === true)) {
            return;
        }
        
        // Ensure that it is a number and stop the keypress
        if ((event.shiftKey || (event.keyCode < 48 || event.keyCode > 57)) && (event.keyCode < 96 || event.keyCode > 105)) {
            event.preventDefault();
        }
    }

    /**
     * Get authentication configuration, with fallback to stored config
     */
    getAuthConfig() {
        if (this.authConfig) {
            return this.authConfig;
        }
        
        // Fallback to window.APP_CONFIG if available
        if (window.APP_CONFIG?.isStudent) {
            return {
                isAuthenticated: true,
                method: 'APP_CONFIG_fallback',
                studentId: window.APP_CONFIG.studentId,
                baseUrl: window.APP_CONFIG.baseUrl,
                csrfToken: window.APP_CONFIG.csrfToken
            };
        }
        
        // Default fallback
        return {
            isAuthenticated: false,
            method: 'none',
            baseUrl: window.location.origin,
            csrfToken: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
        };
    }

    async loadVariationOptions(productId, cartItemId, selectedVariations, container) {
        try {
            const authConfig = this.getAuthConfig();
            const cleanBaseUrl = authConfig.baseUrl.endsWith('/') ? authConfig.baseUrl.slice(0, -1) : authConfig.baseUrl;
            const response = await fetch(`${cleanBaseUrl}/api/products/${productId}/variations`, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': authConfig.csrfToken
                },
                cache: 'no-cache' // Force fresh data
            });

            if (!response.ok) throw new Error('Failed to load variation options');

            const data = await response.json();
            
            if (data.success && data.data && data.data.length > 0) {
                // Clear loading message
                container.innerHTML = '';
                
                // Render variation dropdowns with REAL-TIME pricing
                data.data.forEach(variation => {
                    const variationWrapper = document.createElement('div');
                    variationWrapper.className = 'flex items-center gap-2';
                    
                    const label = document.createElement('label');
                    label.className = 'text-xs font-semibold text-bodydark min-w-[60px]';
                    label.textContent = variation.variation_name + ':';
                    
                    const select = document.createElement('select');
                    select.className = 'text-xs border border-stroke rounded-md px-2 py-1 focus:ring-1 focus:ring-primary focus:border-primary transition-all duration-200 flex-1';
                    select.dataset.variationId = variation.id;
                    select.dataset.variationName = variation.variation_name;
                    
                    // Populate options with REAL-TIME pricing from API
                    variation.options.forEach(option => {
                        const optionElement = document.createElement('option');
                        optionElement.value = option.id;
                        
                        // ABSOLUTE pricing: show actual price from real-time data
                        const priceAdjustment = parseFloat(option.price_adjustment || 0);
                        const stockAdjustment = parseInt(option.stock_adjustment || 0);
                        
                        if (priceAdjustment > 0) {
                            optionElement.textContent = `${option.option_name} (₱${priceAdjustment.toFixed(2)})`;
                        } else {
                            optionElement.textContent = option.option_name;
                        }
                        
                        optionElement.dataset.optionName = option.option_name;
                        optionElement.dataset.priceAdjustment = priceAdjustment;
                        optionElement.dataset.stockAdjustment = stockAdjustment;
                        
                        // Disable out-of-stock options
                        if (stockAdjustment <= 0) {
                            optionElement.disabled = true;
                            optionElement.textContent += ' (Out of Stock)';
                            optionElement.style.color = '#6b7280'; // gray color
                        }
                        
                        // Select current option
                        const selectedVar = selectedVariations[variation.id];
                        if (selectedVar && selectedVar.option_id == option.id) {
                            optionElement.selected = true;
                        }
                        
                        select.appendChild(optionElement);
                    });
                    
                    // Add change event listener with real-time price update
                    select.addEventListener('change', (e) => this.handleVariationChange(e, cartItemId, productId, variation.options));
                    
                    variationWrapper.appendChild(label);
                    variationWrapper.appendChild(select);
                    container.appendChild(variationWrapper);
                });
                
                // After loading variations, fetch and update real-time stock for selected variation
                this.fetchAndUpdateItemStock(cartItemId, productId, selectedVariations);
            } else {
                // No variations available, show static text
                container.innerHTML = '';
                Object.entries(selectedVariations).forEach(([variationId, variationData]) => {
                    const badge = document.createElement('span');
                    badge.className = 'inline-flex items-center px-2 py-1 rounded-md text-xs font-medium bg-primary/10 text-primary border border-primary/20';
                    badge.textContent = variationData.option_name;
                    container.appendChild(badge);
                });
            }
        } catch (error) {
            console.error('🚨 [CART-MODAL] Error loading variation options:', error);
            // Fallback to showing current selections as static text
            container.innerHTML = '';
            Object.entries(selectedVariations).forEach(([variationId, variationData]) => {
                const badge = document.createElement('span');
                badge.className = 'inline-flex items-center px-2 py-1 rounded-md text-xs font-medium bg-bodydark/10 text-bodydark';
                badge.textContent = variationData.option_name;
                container.appendChild(badge);
            });
        }
    }

    /**
     * Fetch and update real-time stock for a cart item with variations
     */
    async fetchAndUpdateItemStock(cartItemId, productId, selectedVariations) {
        try {
            // Convert selectedVariations object to array format for API
            const variationsArray = Object.entries(selectedVariations)
                .filter(([key]) => key !== '_availableStock')
                .map(([variationId, data]) => ({
                    variation_id: parseInt(variationId),
                    option_id: parseInt(data.option_id),
                    option_name: data.option_name
                }));
            
            if (variationsArray.length === 0) return;
            
            const authConfig = this.getAuthConfig();
            const cleanStockBaseUrl = authConfig.baseUrl.endsWith('/') ? authConfig.baseUrl.slice(0, -1) : authConfig.baseUrl;
            const response = await fetch(`${cleanStockBaseUrl}/api/products/${productId}/stock`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': authConfig.csrfToken
                },
                body: JSON.stringify({
                    selected_variations: variationsArray
                }),
                cache: 'no-cache'
            });
            
            if (!response.ok) {
                console.warn('⚠️ [CART-MODAL] Failed to fetch stock for cart item:', cartItemId);
                return;
            }
            
            const data = await response.json();
            
            if (data.success && data.available_stock !== undefined) {
                const availableStock = parseInt(data.available_stock);
                
                console.log(`📦 [CART-MODAL] Real-time stock for item ${cartItemId}:`, availableStock);
                
                // Update the cart item's stock in our local data
                const item = this.items.find(i => i.id == cartItemId);
                if (item) {
                    const oldStock = item.stock;
                    item.stock = availableStock;
                    
                    // Update stock display in DOM
                    const itemElement = document.querySelector(`[data-cart-id="${cartItemId}"]`);
                    if (itemElement) {
                        const stockElement = itemElement.querySelector('.cart-item-stock');
                        const quantityInput = itemElement.querySelector('.cart-item-quantity');
                        const increaseBtn = itemElement.querySelector('.increase-qty');
                        
                        // Update stock text
                        if (stockElement) {
                            if (availableStock <= 0) {
                                stockElement.textContent = 'Out of stock';
                                stockElement.className = 'mt-1 text-xs text-meta-1 font-semibold';
                            } else if (availableStock <= 5) {
                                stockElement.textContent = `Only ${availableStock} left in stock`;
                                stockElement.className = 'mt-1 text-xs text-meta-1';
                            } else {
                                stockElement.textContent = `${availableStock} in stock`;
                                stockElement.className = 'mt-1 text-xs text-bodydark2';
                            }
                        }
                        
                        // Update quantity input max
                        if (quantityInput) {
                            quantityInput.max = availableStock;
                            
                            // Adjust current quantity if it exceeds new stock
                            const currentQty = parseInt(quantityInput.value);
                            if (currentQty > availableStock) {
                                quantityInput.value = Math.max(1, availableStock);
                                // Update cart item quantity in backend
                                if (availableStock > 0) {
                                    this.updateQuantity(cartItemId, Math.max(1, availableStock));
                                }
                            }
                        }
                        
                        // Update increase button state
                        if (increaseBtn && quantityInput) {
                            const currentQty = parseInt(quantityInput.value);
                            if (currentQty >= availableStock || availableStock <= 0) {
                                increaseBtn.disabled = true;
                                increaseBtn.classList.add('opacity-50', 'cursor-not-allowed');
                                increaseBtn.title = availableStock <= 0 ? 'Out of stock' : 'Maximum stock reached';
                            } else {
                                increaseBtn.disabled = false;
                                increaseBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                                increaseBtn.title = '';
                            }
                        }
                        
                        // Show toast if stock decreased significantly
                        if (oldStock > availableStock && availableStock <= 5 && window.Utils?.showToast) {
                            window.Utils.showToast(
                                `Stock updated: Only ${availableStock} ${item.name} remaining`,
                                'warning',
                                3000
                            );
                        }
                    }
                }
            }
        } catch (error) {
            console.error('🚨 [CART-MODAL] Error fetching real-time stock:', error);
        }
    }

    async handleVariationChange(event, cartItemId, productId, availableOptions) {
        const select = event.target;
        const selectedOption = select.options[select.selectedIndex];
        const variationName = select.dataset.variationName;
        const variationId = select.dataset.variationId;
        const optionId = selectedOption.value;
        const optionName = selectedOption.dataset.optionName;
        const priceAdjustment = parseFloat(selectedOption.dataset.priceAdjustment || 0);
        const stockAdjustment = parseInt(selectedOption.dataset.stockAdjustment || 0);
        
        console.log('🎨 [CART-MODAL] Variation change requested:', { 
            cartItemId, 
            productId, 
            variationName, 
            oldValue: select.dataset.previousValue,
            newValue: optionName,
            stockAdjustment
        });
        
        // STOCK VALIDATION: Check if target option is in stock before proceeding
        if (stockAdjustment <= 0) {
            console.warn('⚠️ [CART-MODAL] Cannot switch to out-of-stock option:', optionName);
            
            // Revert selection
            const previousSelection = select.dataset.previousValue || select.value;
            select.value = previousSelection;
            
            if (window.Utils?.showToast) {
                window.Utils.showToast(
                    `Cannot switch to ${optionName} - this option is out of stock.`,
                    'error',
                    4000
                );
            }
            return;
        }
        
        // Store previous selection for rollback
        const previousSelection = select.dataset.previousValue || select.value;
        select.dataset.previousValue = select.value;
        
        // Show loading state on all variation selects in this item
        const container = select.closest('[data-cart-item-id]');
        const allSelects = container ? container.querySelectorAll('select') : [select];
        
        allSelects.forEach(s => {
            s.disabled = true;
            s.classList.add('opacity-50', 'cursor-not-allowed');
        });
        
        try {
            // Get current cart item
            const currentItem = this.items.find(i => i.id == cartItemId);
            if (!currentItem) {
                throw new Error('Cart item not found in cart data');
            }
            
            const currentQuantity = currentItem.quantity;
            
            // Build complete variations array from ALL dropdowns
            const selectedVariations = [];
            let totalPriceAdjustment = 0;
            
            allSelects.forEach(s => {
                const opt = s.options[s.selectedIndex];
                selectedVariations.push({
                    variation_id: parseInt(s.dataset.variationId),
                    option_id: parseInt(opt.value),
                    option_name: opt.dataset.optionName
                });
                totalPriceAdjustment += parseFloat(opt.dataset.priceAdjustment || 0);
            });
            
            console.log('🗑️ [CART-MODAL] Step 1/3: Deleting old cart item ID:', cartItemId);
            
            const authConfig = this.getAuthConfig();
            
            // Step 1: Delete old cart item - Use POST route since hosting blocks DELETE
            const cleanVarBaseUrl = authConfig.baseUrl.endsWith('/') ? authConfig.baseUrl.slice(0, -1) : authConfig.baseUrl;
            const deleteResponse = await fetch(`${cleanVarBaseUrl}/api/cart/remove/${cartItemId}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': authConfig.csrfToken
                }
            });
            
            if (!deleteResponse.ok) {
                const errorData = await deleteResponse.json().catch(() => ({}));
                throw new Error(errorData.message || `Failed to remove old item (HTTP ${deleteResponse.status})`);
            }
            
            const deleteData = await deleteResponse.json();
            if (!deleteData.success) {
                throw new Error(deleteData.message || 'Delete operation failed');
            }
            
            console.log('✅ [CART-MODAL] Step 1 complete: Old item deleted');
            console.log('➕ [CART-MODAL] Step 2/3: Adding new item with variation:', selectedVariations);
            
            // Step 2: Add new item with updated variation
            const addResponse = await fetch(`${cleanVarBaseUrl}/api/cart`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': authConfig.csrfToken
                },
                body: JSON.stringify({
                    product_id: productId,
                    quantity: currentQuantity,
                    selected_variations: selectedVariations,
                    variation_price_adjustment: totalPriceAdjustment
                })
            });
            
            const addData = await addResponse.json();
            
            // Handle 409 Conflict (item with this variation already exists in cart)
            if (addResponse.status === 409) {
                console.warn('⚠️ [CART-MODAL] 409 Conflict: Item with this variation already exists');
                
                // Check if the target variation is actually in stock before merging
                const targetOptionStock = parseInt(selectedOption.dataset.stockAdjustment || 0);
                
                if (targetOptionStock <= 0) {
                    console.warn('⚠️ [CART-MODAL] Target variation is out of stock, cannot switch');
                    
                    await this.loadCartItems();
                    
                    if (window.Utils?.showToast) {
                        window.Utils.showToast(
                            `Cannot switch to ${optionName} - this option is out of stock.`,
                            'error',
                            5000
                        );
                    }
                    return;
                }
                
                // Find the existing item with the target variation in our local cart data
                const existingItem = this.items.find(item => {
                    if (item.product_id != productId) return false;
                    
                    // Parse and compare variations
                    try {
                        const itemVars = typeof item.selected_variations === 'string' ? 
                            JSON.parse(item.selected_variations) : item.selected_variations;
                        const targetVars = selectedVariations;
                        
                        // Compare variation option_ids
                        if (!itemVars || !Array.isArray(itemVars)) return false;
                        if (itemVars.length !== targetVars.length) return false;
                        
                        // Check if all option_ids match
                        return itemVars.every(iv => 
                            targetVars.some(tv => tv.option_id == iv.option_id)
                        );
                    } catch (e) {
                        return false;
                    }
                });
                
                if (existingItem) {
                    // Merge quantities: add old item's quantity to existing item
                    const newQuantity = existingItem.quantity + currentQuantity;
                    const maxStock = parseInt(existingItem.stock || 0);
                    
                    // Check if merged quantity exceeds stock
                    if (newQuantity > maxStock) {
                        console.warn(`⚠️ [CART-MODAL] Cannot merge: ${newQuantity} exceeds max stock ${maxStock}`);
                        
                        await this.loadCartItems();
                        
                        if (window.Utils?.showToast) {
                            window.Utils.showToast(
                                `Cannot merge items. You already have ${existingItem.quantity} ${optionName} in cart. Adding ${currentQuantity} more would exceed the maximum stock of ${maxStock}. The ${variationName} item was removed.`,
                                'warning',
                                8000
                            );
                        }
                        return;
                    }
                    
                    // Update the existing item's quantity
                    console.log(`🔄 [CART-MODAL] Merging quantities: ${existingItem.quantity} + ${currentQuantity} = ${newQuantity}`);
                    
                    try {
                        const updateResponse = await fetch(`${cleanVarBaseUrl}/api/cart/update`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': authConfig.csrfToken
                            },
                            body: JSON.stringify({
                                cart_item_id: existingItem.id,
                                quantity: newQuantity
                            })
                        });
                        
                        const updateData = await updateResponse.json();
                        
                        if (updateData.success) {
                            await this.loadCartItems();
                            
                            if (window.Utils?.showToast) {
                                window.Utils.showToast(
                                    `${variationName} changed to ${optionName}. Quantities merged (now ${newQuantity} total).`,
                                    'success',
                                    5000
                                );
                            }
                        } else {
                            throw new Error(updateData.message || 'Failed to merge quantities');
                        }
                    } catch (mergeError) {
                        console.error('🚨 [CART-MODAL] Error merging quantities:', mergeError);
                        await this.loadCartItems();
                        
                        if (window.Utils?.showToast) {
                            window.Utils.showToast(
                                `${optionName} already exists in cart, but failed to merge quantities: ${mergeError.message}`,
                                'error',
                                6000
                            );
                        }
                    }
                } else {
                    // Couldn't find existing item in local data, just reload
                    await this.loadCartItems();
                    
                    if (window.Utils?.showToast) {
                        window.Utils.showToast(
                            `${optionName} already exists in your cart. Please adjust quantities manually if needed.`,
                            'warning',
                            6000
                        );
                    }
                }
                
                return;
            }
            
            if (!addResponse.ok) {
                throw new Error(addData.message || `Failed to add item with new variation (HTTP ${addResponse.status})`);
            }
            
            if (!addData.success) {
                throw new Error(addData.message || 'Add operation failed');
            }
            
            console.log('✅ [CART-MODAL] Step 2 complete: New item added');
            console.log('🔄 [CART-MODAL] Step 3/3: Reloading cart to show updated data');
            
            // Step 3: Reload cart to get fresh data
            await this.loadCartItems();
            
            console.log('✅ [CART-MODAL] Variation change completed successfully');
            
            if (window.Utils?.showToast) {
                window.Utils.showToast(`${variationName} changed to ${optionName}`, 'success');
            }
            
        } catch (error) {
            console.error('🚨 [CART-MODAL] Error changing variation:', error);
            
            // Revert dropdown to previous value
            select.value = previousSelection;
            
            // Re-enable all selects
            allSelects.forEach(s => {
                s.disabled = false;
                s.classList.remove('opacity-50', 'cursor-not-allowed');
            });
            
            // Reload cart to ensure UI shows correct current state
            console.log('🔄 [CART-MODAL] Reloading cart after error to ensure sync');
            await this.loadCartItems();
            
            if (window.Utils?.showToast) {
                window.Utils.showToast(
                    'Failed to change variation: ' + error.message,
                    'error',
                    5000
                );
            }
        }
    }

    async updateQuantity(cartId, newQuantity) {
        console.log('🔄 [CART-MODAL-DEBUG] updateQuantity called:', { cartId, newQuantity });
        
        if (newQuantity < 1) {
            this.removeItem(cartId);
            return;
        }

        // Find the item to update UI immediately
        const item = this.items.find(i => i.id == cartId);
        if (!item) {
            console.error('🚨 [CART-MODAL] Item not found:', cartId);
            return;
        }
        
        // Store old quantity for rollback if needed
        const oldQuantity = item.quantity;
        const oldSubtotal = this.subtotal;
        
        // Update UI immediately (optimistic update)
        // USE ADJUSTED PRICE (variation price) instead of base price
        const effectivePrice = item.adjusted_price || item.price;
        item.quantity = newQuantity;
        item.total = parseFloat(effectivePrice) * newQuantity;
        this.subtotal = this.items.reduce((sum, item) => sum + item.total, 0);
        
        // Update the specific item in DOM immediately
        const itemElement = document.querySelector(`[data-cart-id="${cartId}"]`);
        if (itemElement) {
            const quantityInput = itemElement.querySelector('.cart-item-quantity');
            const totalElement = itemElement.querySelector('.cart-item-total');
            const increaseBtn = itemElement.querySelector('.increase-qty');
            
            if (quantityInput) quantityInput.value = newQuantity;
            if (totalElement) totalElement.textContent = `₱${item.total.toFixed(2)}`;
            
            // Update increase button state based on stock limits
            if (increaseBtn) {
                const maxStock = parseInt(item.stock || 0);
                if (newQuantity >= maxStock) {
                    increaseBtn.disabled = true;
                    increaseBtn.classList.add('opacity-50', 'cursor-not-allowed');
                    increaseBtn.title = 'Maximum stock reached';
                } else {
                    increaseBtn.disabled = false;
                    increaseBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                    increaseBtn.title = '';
                }
            }
            
            // Reset any input validation styling
            if (quantityInput) {
                quantityInput.classList.remove('text-meta-1', 'bg-meta-1/10');
                quantityInput.title = 'Enter quantity (max based on stock)';
            }
        }
        
        // Update cart summary immediately
        this.updateCartSummary();
        
        try {
            console.log('🔄 [CART-MODAL-DEBUG] Updating cart item:', item.id, 'to quantity:', newQuantity);
            
            // Get auth config FIRST before using it in logging
            const authConfig = this.getAuthConfig();
            
            // COMPREHENSIVE URL FORMATION LOGGING FOR UPDATE QUANTITY
            console.log('%c🔍 [UPDATE-QTY-URL-DEBUG] Building update cart URL...', 'background: #444; color: #FF00FF; font-size: 13px; font-weight: bold; padding: 3px;');
            console.log('▸ authConfig.baseUrl:', '"' + authConfig.baseUrl + '"');
            console.log('▸ baseUrl ends with slash:', authConfig.baseUrl.endsWith('/'));
            
            // FIX: Remove trailing slash from baseUrl before concatenating
            const cleanUpdateBaseUrl = authConfig.baseUrl.endsWith('/') ? authConfig.baseUrl.slice(0, -1) : authConfig.baseUrl;
            const updateCartUrl = cleanUpdateBaseUrl + '/api/cart/update';
            console.log('▸ Concatenated URL:', '"' + updateCartUrl + '"');
            console.log('▸ URL contains //', updateCartUrl.includes('//') && !updateCartUrl.startsWith('http'));
            console.log('%c🔍 [UPDATE-QTY-URL-DEBUG-END]', 'background: #444; color: #FF00FF; font-size: 13px; font-weight: bold; padding: 3px;');
            
            const response = await fetch(cleanUpdateBaseUrl + '/api/cart/update', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': authConfig.csrfToken
                },
                body: JSON.stringify({
                    cart_item_id: item.id,
                    quantity: newQuantity
                })
            });

            console.log('🔄 [CART-MODAL-DEBUG] Update response status:', response.status);

            if (!response.ok) {
                // Handle HTTP error responses with proper JSON parsing
                let errorMessage = `HTTP ${response.status}: ${response.statusText}`;
                try {
                    const errorData = await response.json();
                    if (errorData.message) {
                        errorMessage = errorData.message;
                    }
                } catch (parseError) {
                    // If JSON parsing fails, use the default HTTP error message
                }
                throw new Error(errorMessage);
            }

            const data = await response.json();
            console.log('🔄 [CART-MODAL-DEBUG] Update response data:', data);
            
            if (data.success) {
                // Update cart badge without reloading items
                const cartData = data.data || data;
                const cartCount = cartData.cart_count || cartData.count || this.items.length;
                if (window.updateCartBadge) {
                    window.updateCartBadge(cartCount);
                }
                
                // Note: Removed success toast for quantity updates to avoid spam
            } else {
                throw new Error(data.message || 'Failed to update cart');
            }
        } catch (error) {
            console.error('🚨 [CART-MODAL] Error updating quantity:', error);
            
            // Rollback UI changes on error
            const effectivePrice = item.adjusted_price || item.price;
            item.quantity = oldQuantity;
            item.total = parseFloat(effectivePrice) * oldQuantity;
            this.subtotal = oldSubtotal;
            
            // Revert DOM changes
            if (itemElement) {
                const quantityInput = itemElement.querySelector('.cart-item-quantity');
                const totalElement = itemElement.querySelector('.cart-item-total');
                const increaseBtn = itemElement.querySelector('.increase-qty');
                
                const effectivePrice = item.adjusted_price || item.price;
                if (quantityInput) quantityInput.value = oldQuantity;
                if (totalElement) totalElement.textContent = `₱${(parseFloat(effectivePrice) * oldQuantity).toFixed(2)}`;
                
                // Reset any input validation styling
                if (quantityInput) {
                    quantityInput.classList.remove('text-meta-1', 'bg-meta-1/10');
                    quantityInput.title = 'Enter quantity (max based on stock)';
                }
                
                // Re-enable increase button if quantity is now below stock limit
                if (increaseBtn && oldQuantity < parseInt(item.stock || 0)) {
                    increaseBtn.disabled = false;
                    increaseBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                    increaseBtn.title = '';
                }
            }
            
            this.updateCartSummary();
            
            // Show user-friendly error message
            const errorMessage = error.message.includes('stock') ? error.message : 'Error updating cart: ' + error.message;
            if (window.Utils?.showToast) {
                window.Utils.showToast(errorMessage, 'error');
            }
        }
    }

    async removeItem(cartId) {
        console.log('[CART-MODAL-DEBUG] removeItem called with cart ID:', cartId);
        console.log('[CART-MODAL-DEBUG] Type of cartId:', typeof cartId);
        console.log('[CART-MODAL-DEBUG] Current cart items:', this.items.map(i => ({ 
            id: i.id, 
            type: typeof i.id,
            name: i.name 
        })));
        
        // Validate cart ID
        if (!cartId || cartId === 'undefined' || cartId === 'null') {
            console.error('[CART-MODAL] Error: Cart item ID is required or invalid:', cartId);
            if (window.Utils?.showToast) {
                window.Utils.showToast('Cannot remove item: Invalid cart item ID', 'error');
            }
            return;
        }
        
        // Find the item to remove - handle both string and number IDs
        const cartIdNum = parseInt(cartId);
        const item = this.items.find(i => {
            const itemIdNum = parseInt(i.id);
            return itemIdNum === cartIdNum || i.id == cartId;
        });
        
        if (!item) {
            console.error('[CART-MODAL] Item not found in cart');
            console.error('[CART-MODAL] Looking for cart ID:', cartId, '(type:', typeof cartId, ')');
            console.error('[CART-MODAL] Available cart IDs:', this.items.map(i => i.id));
            if (window.Utils?.showToast) {
                window.Utils.showToast('Item not found in cart', 'error');
            }
            return;
        }
        
        console.log('[CART-MODAL-DEBUG] Found item to remove:', {
            cart_id: item.id,
            product_id: item.product_id,
            name: item.name
        });
        
        // Show confirmation modal instead of confirm() dialog
        this.showRemoveConfirmation(item);
    }
    
    showRemoveConfirmation(item) {
        // Store the item to remove
        window.pendingRemoveItem = item;
        
        // Update modal content
        const itemNameElement = document.getElementById('remove-item-name');
        if (itemNameElement) {
            itemNameElement.textContent = `"${item.name}"`;
        }
        
        // Show modal with animation
        const modal = document.getElementById('remove-item-modal');
        if (modal) {
            modal.classList.remove('hidden');
            // Trigger animation
            setTimeout(() => {
                modal.querySelector('.inline-block').classList.add('scale-100', 'opacity-100');
            }, 10);
        }
    }
    
    async executeRemoveItem(item) {
        console.log('%c╔════════════════════════════════════════════════════════════════╗', 'color: #FF6B6B; font-weight: bold;');
        console.log('%c║     🛒 CART REMOVE OPERATION STARTED                          ║', 'color: #FF6B6B; font-weight: bold;');
        console.log('%c╚════════════════════════════════════════════════════════════════╝', 'color: #FF6B6B; font-weight: bold;');
        console.log('');
        
        console.log('%c📦 [1/8] ITEM DETAILS:', 'color: #4ECDC4; font-weight: bold; font-size: 12px;');
        console.log('   Cart ID:', item.id, '(type:', typeof item.id + ')');
        console.log('   Product ID:', item.product_id);
        console.log('   Name:', item.name);
        console.log('   Price:', item.price);
        console.log('   Quantity:', item.quantity);
        console.log('');
        
        const authConfig = this.getAuthConfig();
        console.log('%c🔐 [2/8] AUTH CONFIGURATION:', 'color: #95E1D3; font-weight: bold; font-size: 12px;');
        console.log('   isAuthenticated:', authConfig.isAuthenticated);
        console.log('   method:', authConfig.method);
        console.log('   studentId:', authConfig.studentId);
        console.log('   baseUrl:', authConfig.baseUrl);
        console.log('   csrfToken:', authConfig.csrfToken ? '"' + authConfig.csrfToken + '" (length: ' + authConfig.csrfToken.length + ')' : '[EMPTY/MISSING]');
        console.log('');
        
        // COMPREHENSIVE URL FORMATION LOGGING
        console.log('%c🔍 [URL-DEBUG-START] Building remove URL...', 'background: #222; color: #FFD700; font-size: 14px; font-weight: bold; padding: 4px;');
        console.log('▸ Raw authConfig.baseUrl:', '"' + authConfig.baseUrl + '"');
        console.log('▸ baseUrl length:', authConfig.baseUrl.length);
        console.log('▸ baseUrl ends with slash:', authConfig.baseUrl.endsWith('/'));
        console.log('▸ baseUrl char codes:', [...authConfig.baseUrl].slice(-5).map(c => c + '(' + c.charCodeAt(0) + ')').join(' '));
        console.log('▸ Item ID:', item.id);
        console.log('▸ Item ID type:', typeof item.id);
        
        // Check APP_CONFIG source
        if (window.APP_CONFIG) {
            console.log('▸ window.APP_CONFIG.baseUrl:', '"' + window.APP_CONFIG.baseUrl + '"');
            console.log('▸ APP_CONFIG.baseUrl === authConfig.baseUrl:', window.APP_CONFIG.baseUrl === authConfig.baseUrl);
        }
        
        // Build URL components separately
        // IMPORTANT: Use POST route /api/cart/remove/{id} instead of DELETE route
        // because free hosting blocks DELETE HTTP method at server level
        const baseUrlPart = authConfig.baseUrl;
        const pathPart = '/api/cart/remove/';  // Changed from '/api/cart/' to use POST route
        const idPart = item.id;
        
        console.log('▸ Base URL part:', '"' + baseUrlPart + '"');
        console.log('▸ Path part:', '"' + pathPart + '"');
        console.log('▸ ID part:', '"' + idPart + '"');
        
        // Check for trailing slash in base URL
        const hasTrailingSlash = baseUrlPart.endsWith('/');
        console.log('▸ Base URL has trailing slash:', hasTrailingSlash);
        
        // Build URL with conditional slash removal
        let removeUrl;
        if (hasTrailingSlash) {
            console.warn('⚠️ [URL-DEBUG] Base URL has trailing slash! Removing it...');
            removeUrl = `${baseUrlPart.slice(0, -1)}${pathPart}${idPart}`;
        } else {
            removeUrl = `${baseUrlPart}${pathPart}${idPart}`;
        }
        
        console.log('▸ Final removeUrl:', '"' + removeUrl + '"');
        console.log('▸ Final URL contains //', removeUrl.includes('//') && !removeUrl.startsWith('http'));
        console.log('▸ Final URL analysis:', {
            protocol: removeUrl.split('://')[0],
            afterProtocol: removeUrl.split('://')[1],
            hasDoubleSlashInPath: removeUrl.split('://')[1]?.includes('//')
        });
        console.log('%c🔍 [URL-DEBUG-END]', 'background: #222; color: #FFD700; font-size: 14px; font-weight: bold; padding: 4px;');
        console.log('');
        console.log('%c🌐 [3/8] REQUEST URL:', 'color: #F38181; font-weight: bold; font-size: 12px;');
        console.log('   Full URL:', removeUrl);
        console.log('   Protocol:', new URL(removeUrl).protocol);
        console.log('   Host:', new URL(removeUrl).host);
        console.log('   Pathname:', new URL(removeUrl).pathname);
        console.log('');
        
        try {
            // Show loading state
            this.isLoading = true;
            
            // Build request headers
            const requestHeaders = {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': authConfig.csrfToken
            };
            
            console.log('%c📨 [4/8] REQUEST HEADERS:', 'color: #AA96DA; font-weight: bold; font-size: 12px;');
            console.log('   Content-Type:', requestHeaders['Content-Type']);
            console.log('   X-Requested-With:', requestHeaders['X-Requested-With']);
            console.log('   X-CSRF-TOKEN:', requestHeaders['X-CSRF-TOKEN'] ? '"' + requestHeaders['X-CSRF-TOKEN'] + '"' : '[EMPTY]');
            console.log('');
            
            console.log('%c🚀 [5/8] SENDING REQUEST...', 'color: #FCBAD3; font-weight: bold; font-size: 12px;');
            console.log('   ✅ Using dedicated POST route /api/cart/remove/{id} (workaround for hosting blocking DELETE)');
            const requestStartTime = performance.now();
            
            // Use dedicated POST route since free hosting blocks DELETE HTTP method at server level
            const response = await fetch(removeUrl, {
                method: 'POST',
                headers: requestHeaders
            });
            
            const requestDuration = (performance.now() - requestStartTime).toFixed(2);
            console.log('%c📡 [6/8] RESPONSE RECEIVED (', 'color: #FFFFD2; font-weight: bold; font-size: 12px;', requestDuration + 'ms )');
            console.log('   Status Code:', response.status);
            console.log('   Status Text:', response.statusText);
            console.log('   OK:', response.ok);
            console.log('   Type:', response.type);
            console.log('   URL:', response.url);
            console.log('   Redirected:', response.redirected);
            console.log('');
            
            console.log('%c📋 [6.1/8] RESPONSE HEADERS:', 'color: #C7CEEA; font-weight: bold; font-size: 11px;');
            for (const [key, value] of response.headers.entries()) {
                console.log('   ' + key + ':', value);
            }
            console.log('');
            
            // Get raw response text first to check for HTML/CSRF issues
            console.log('%c📄 [7/8] READING RESPONSE BODY...', 'color: #B5EAD7; font-weight: bold; font-size: 12px;');
            const responseText = await response.text();
            console.log('   Response length:', responseText.length, 'characters');
            console.log('   First 1000 chars:', responseText.substring(0, 1000));
            console.log('   Starts with <:', responseText.trim().startsWith('<'));
            console.log('   Contains <html>:', responseText.includes('<html>'));
            console.log('   Contains DOCTYPE:', responseText.includes('DOCTYPE'));
            console.log('');
            
            // Check if response is HTML (CSRF issue)
            if (responseText.trim().startsWith('<') || responseText.includes('<html>')) {
                console.error('%c╔════════════════════════════════════════════════════════════════╗', 'color: #FF0000; font-weight: bold;');
                console.error('%c║     ❌ CSRF PROTECTION DETECTED!                              ║', 'color: #FF0000; font-weight: bold;');
                console.error('%c╚════════════════════════════════════════════════════════════════╝', 'color: #FF0000; font-weight: bold;');
                console.error('');
                console.error('%c🚨 [ERROR] Expected JSON but got HTML response', 'color: #FF0000; font-weight: bold;');
                console.error('%c🚨 [ERROR] This means CSRF protection is STILL ACTIVE on the server', 'color: #FF0000; font-weight: bold;');
                console.error('%c🚨 [ERROR] Server sent CSRF error page instead of JSON API response', 'color: #FF0000; font-weight: bold;');
                console.error('');
                console.error('%c📊 CSRF DIAGNOSTIC INFO:', 'color: #FFA500; font-weight: bold;');
                console.error('   CSRF Token sent:', authConfig.csrfToken || '[EMPTY]');
                console.error('   Token length:', authConfig.csrfToken ? authConfig.csrfToken.length : 0);
                console.error('   Token source:', authConfig.method);
                console.error('   APP_CONFIG.csrfToken:', window.APP_CONFIG?.csrfToken || '[NOT SET]');
                console.error('   Meta csrf-token:', document.querySelector('meta[name="csrf-token"]')?.content || '[NOT FOUND]');
                console.error('');
                throw new Error('CSRF Protection Active: Server returned HTML instead of JSON');
            }
            
            // Try to parse JSON
            console.log('%c🔍 [8/8] PARSING JSON RESPONSE...', 'color: #FFE5B4; font-weight: bold; font-size: 12px;');
            let data;
            try {
                data = JSON.parse(responseText);
                console.log('%c✅ [8.1] Valid JSON response parsed successfully!', 'color: #90EE90; font-weight: bold;');
                console.log('   Response data:', data);
                console.log('   success:', data.success);
                console.log('   message:', data.message);
                console.log('   cart_count:', data.cart_count);
            } catch (parseError) {
                console.error('%c❌ [8.1] JSON PARSE ERROR!', 'color: #FF0000; font-weight: bold;');
                console.error('   Error type:', parseError.constructor.name);
                console.error('   Error message:', parseError.message);
                console.error('   Response was NOT valid JSON');
                console.error('   Response text:', responseText);
                console.error('');
                throw new Error('Invalid JSON response: ' + parseError.message);
            }
            console.log('');
            
            if (!response.ok) {
                console.error('%c❌ [ERROR] HTTP ERROR RESPONSE', 'color: #FF0000; font-weight: bold;');
                console.error('   Status:', response.status, response.statusText);
                console.error('   Message:', data.message || 'No message provided');
                console.error('');
                throw new Error(`HTTP ${response.status}: ${data.message || response.statusText}`);
            }
            
            if (data.success) {
                console.log('%c╔════════════════════════════════════════════════════════════════╗', 'color: #00FF00; font-weight: bold;');
                console.log('%c║     ✅ ITEM REMOVED SUCCESSFULLY!                             ║', 'color: #00FF00; font-weight: bold;');
                console.log('%c╚════════════════════════════════════════════════════════════════╝', 'color: #00FF00; font-weight: bold;');
                console.log('');
                console.log('%c🎉 [SUCCESS] Server confirmed deletion', 'color: #00FF00; font-weight: bold;');
                console.log('   Message:', data.message);
                console.log('   New cart count:', data.cart_count);
                console.log('');
                
                // Remove item from local array
                this.items = this.items.filter(i => i.id != item.id);
                
                // Update cart count using main layout function
                if (data.cart_count !== undefined && window.updateCartBadge) {
                    window.updateCartBadge(data.cart_count);
                }
                
                // Refresh UI
                this.renderCartItems();
                this.updateCartSummary();
                
                // Show success message
                if (window.Utils?.showToast) {
                    window.Utils.showToast(data.message || 'Item removed from cart', 'success');
                }
                
                console.log('%c✅ [SUCCESS] UI updated successfully', 'color: #00FF00; font-weight: bold;');
                console.log('');
            } else {
                console.error('%c❌ [ERROR] Server returned success=false', 'color: #FF0000; font-weight: bold;');
                console.error('   Message:', data.message);
                console.error('');
                throw new Error(data.message || 'Failed to remove item');
            }
            
        } catch (error) {
            console.error('%c╔════════════════════════════════════════════════════════════════╗', 'color: #FF0000; font-weight: bold;');
            console.error('%c║     🚨 REMOVE OPERATION FAILED!                               ║', 'color: #FF0000; font-weight: bold;');
            console.error('%c╚════════════════════════════════════════════════════════════════╝', 'color: #FF0000; font-weight: bold;');
            console.error('');
            console.error('%c💥 [EXCEPTION CAUGHT]', 'color: #FF0000; font-weight: bold;');
            console.error('   Error type:', error.constructor.name);
            console.error('   Error message:', error.message);
            console.error('   Stack trace:');
            console.error(error.stack);
            console.error('');
            
            if (window.Utils?.showToast) {
                window.Utils.showToast('Error removing item: ' + error.message, 'error', 8000);
            }
        } finally {
            this.isLoading = false;
            console.log('%c✅ [FINALLY] Remove operation completed', 'color: #888; font-style: italic;');
            console.log('%c════════════════════════════════════════════════════════════════', 'color: #888;');
            console.log('');
        }
    }

    showSignInRequired() {
        console.log(' [CART-MODAL] Showing sign-in required message');
        
        const container = document.getElementById('cart-items-list');
        const emptyMessage = document.getElementById('empty-cart-message');
        const signInMessage = document.getElementById('signin-required-message');
        const cartSummary = document.querySelector('.border-t.border-stroke');
        
        if (container && signInMessage) {
            // Clear all items except messages
            const existingItems = container.querySelectorAll('li:not(#empty-cart-message):not(#signin-required-message)');
            existingItems.forEach(item => item.remove());
            
            // Hide empty cart message and show sign-in message
            if (emptyMessage) emptyMessage.classList.add('hidden');
            signInMessage.classList.remove('hidden');
            
            // Hide cart summary and action buttons for non-authenticated users
            if (cartSummary) cartSummary.classList.add('hidden');
        }

        this.subtotal = 0;
        this.items = [];
    }

    showEmptyCart() {
        console.log('📭 [CART-MODAL] Showing empty cart message');
        
        const container = document.getElementById('cart-items-list');
        const emptyMessage = document.getElementById('empty-cart-message');
        const signInMessage = document.getElementById('signin-required-message');
        const cartSummary = document.querySelector('.border-t.border-stroke');
        
        if (container && emptyMessage) {
            // Clear all items except messages
            const existingItems = container.querySelectorAll('li:not(#empty-cart-message):not(#signin-required-message)');
            existingItems.forEach(item => item.remove());
            
            // Show empty cart message and hide sign-in message
            emptyMessage.classList.remove('hidden');
            if (signInMessage) signInMessage.classList.add('hidden');
            
            // Show cart summary for authenticated users (even with empty cart)
            if (cartSummary) cartSummary.classList.remove('hidden');
        }

        this.subtotal = 0;
        this.updateCartSummary();
        this.updateCheckoutButton();
    }

    updateCartSummary() {
        const subtotalElement = document.getElementById('cart-subtotal');
        if (subtotalElement) {
            subtotalElement.textContent = `₱${this.subtotal.toFixed(2)}`;
        }
    }

    updateCheckoutButton() {
        const checkoutBtn = document.getElementById('checkout-btn');
        if (checkoutBtn) {
            checkoutBtn.disabled = this.items.length === 0;
            checkoutBtn.classList.toggle('opacity-50', this.items.length === 0);
            checkoutBtn.classList.toggle('cursor-not-allowed', this.items.length === 0);
        }
    }

    bindEvents() {
        // Refresh cart when modal opens
        document.addEventListener('cart-modal-opened', () => {
            console.log('🛒 [CART-MODAL] Modal opened, loading cart items');
            this.loadCartItems();
        });
        
        // Listen for cart updates from other parts of the app (like add to cart)
        document.addEventListener('cartUpdated', (event) => {
            console.log('🛒 [CART-MODAL] Cart updated event received:', event.detail);
            
            // Refresh cart items when items are added
            if (event.detail.type === 'itemAdded') {
                console.log('🛒 [CART-MODAL] Item added, refreshing cart modal');
                this.loadCartItems();
            }
        });
        
        // Listen for storage changes for cross-tab synchronization
        window.addEventListener('storage', (e) => {
            if (e.key === 'cart_updated') {
                console.log('🛒 [CART-MODAL] Storage cart update detected');
                this.loadCartItems();
            }
        });
    }
}

// Checkout function - exposed globally for onclick handlers
window.proceedToCheckout = async function() {
    console.log('💳 [CART-MODAL-DEBUG] proceedToCheckout called from cart');
    
    if (!window.APP_CONFIG?.isStudent) {
        console.log('💳 [CART-MODAL-DEBUG] User not authenticated');
        if (window.Utils?.showToast) {
            window.Utils.showToast('Please log in to checkout', 'warning');
        }
        setTimeout(() => {
            window.location.href = window.APP_CONFIG.baseUrl + '/login';
        }, 1500);
        return;
    }

    try {
        console.log('💳 [CART-MODAL-DEBUG] Checking cart items before checkout');
        
        // Check if there are items in cart
        if (!window.cartManager?.items || window.cartManager.items.length === 0) {
            if (window.Utils?.showToast) {
                window.Utils.showToast('Your cart is empty', 'warning');
            }
            return;
        }
        
        // Check for selected items - use checkbox selection if available
        const selectedItems = window.getSelectedCartItems ? window.getSelectedCartItems() : [];
        console.log('💳 [CART-MODAL-DEBUG] Selected cart items:', selectedItems);
        
        if (selectedItems.length === 0) {
            if (window.Utils?.showToast) {
                window.Utils.showToast('Please select at least one item to checkout', 'warning');
            }
            return;
        }
        
        if (window.Utils?.showToast) {
            window.Utils.showToast('Redirecting to checkout...', 'success');
        }
        
        // Close cart modal and redirect to checkout page
        toggleCartModal();
        
        setTimeout(() => {
            // IMPORTANT: Add source=cart parameter to force cart checkout mode
            // Pass selected cart item IDs to checkout page
            const selectedParam = selectedItems.length > 0 ? `&selected=${selectedItems.join(',')}` : '';
            window.location.href = window.APP_CONFIG.baseUrl + '/student/checkout?source=cart' + selectedParam;
        }, 1000);
        
        console.log('💳 [CART-MODAL-DEBUG] Redirecting to checkout page with selected items:', selectedItems);
        
    } catch (error) {
        console.error('🚨 [CART-MODAL] Checkout error:', error);
        if (window.Utils?.showToast) {
            window.Utils.showToast('Error proceeding to checkout: ' + error.message, 'error');
        }
    }
}

// Initialize cart manager when DOM is ready and make it globally accessible
window.CartManager = CartManager; // Make class globally accessible

document.addEventListener('DOMContentLoaded', function() {
    console.log('🛒 [CART-MODAL-INIT] DOM ready, initializing CartManager');
    
    // Initialize cart manager
    window.cartManager = new CartManager();
    console.log('✅ [CART-MODAL] Cart manager initialized with custom Tailwind colors');
    
    // Also listen for immediate add to cart events
    document.addEventListener('cartUpdated', function(event) {
        console.log('🛒 [CART-MODAL-LISTENER] Cart updated event received:', event.detail);
        
        if (event.detail.type === 'itemAdded' && window.cartManager) {
            console.log('🛒 [CART-MODAL-LISTENER] Item added, refreshing cart immediately');
            // Force refresh the cart modal data
            window.cartManager.loadCartItems();
        }
    });
    
    // Listen for cart item added events specifically
    document.addEventListener('cartItemAdded', function(event) {
        console.log('🛒 [CART-MODAL-LISTENER] Cart item added event received:', event.detail);
        
        if (window.cartManager) {
            console.log('🛒 [CART-MODAL-LISTENER] Refreshing cart modal for new item');
            window.cartManager.loadCartItems();
        }
    });
});

// Global function to refresh cart modal
window.refreshCartModal = function() {
    console.log('🔄 [GLOBAL-CART-REFRESH] Refreshing cart modal globally');
    
    if (window.cartManager) {
        console.log('🔄 [GLOBAL-CART-REFRESH] Cart manager found, loading items');
        window.cartManager.loadCartItems();
    } else {
        console.error('🔄 [GLOBAL-CART-REFRESH] Cart manager not found!');
        
        // Try to initialize if not found
        if (window.CartManager) {
            console.log('🔄 [GLOBAL-CART-REFRESH] Initializing cart manager');
            window.cartManager = new window.CartManager();
        }
    }
};

// Global image error handler for cart items
window.handleCartImageError = function(img) {
    console.log('🖼️ [CART-MODAL] Image error handler called for:', img.src);
    
    // Use the consistent placeholder from ProductImage helper
    if (img.src !== '<?= base_url("images/branding/paxs-logo.png") ?>') {
        img.src = '<?= base_url("images/branding/paxs-logo.png") ?>';
    }
    
    img.onerror = null; // Prevent infinite loop
};

// Enhanced toggle function with events and immediate refresh - exposed globally
window.toggleCartModal = function() {
    console.log('🛒 [CART-MODAL-TOGGLE] toggleCartModal() called');
    
    const modal = document.getElementById('cart-modal');
    if (modal) {
        const isHidden = modal.classList.contains('hidden');
        console.log('🛒 [CART-MODAL-TOGGLE] Modal is currently hidden:', isHidden);
        
        modal.classList.toggle('hidden');
        document.body.style.overflow = isHidden ? 'hidden' : 'auto';
        
        if (isHidden) {
            console.log('🛒 [CART-MODAL-TOGGLE] Opening modal - triggering immediate refresh');
            
            // Force immediate cart refresh when opening modal
            if (window.cartManager) {
                console.log('🛒 [CART-MODAL-TOGGLE] Cart manager found, loading items immediately');
                window.cartManager.loadCartItems();
            } else {
                console.error('🛒 [CART-MODAL-TOGGLE] Cart manager not found!');
                
                // Try to initialize cart manager if it doesn't exist
                setTimeout(() => {
                    if (window.CartManager) {
                        console.log('🛒 [CART-MODAL-TOGGLE] Initializing new cart manager');
                        window.cartManager = new window.CartManager();
                        window.cartManager.loadCartItems();
                    }
                }, 100);
            }
            
            // Also trigger the event for any other listeners
            document.dispatchEvent(new CustomEvent('cart-modal-opened', {
                detail: { timestamp: new Date().toISOString() }
            }));
        }
    } else {
        console.error('🛒 [CART-MODAL-TOGGLE] Cart modal element not found!');
    }
}

// Global functions for remove item confirmation modal
window.closeRemoveItemModal = function() {
    const modal = document.getElementById('remove-item-modal');
    if (modal) {
        modal.classList.add('hidden');
        // Clear pending item
        window.pendingRemoveItem = null;
    }
}

window.confirmRemoveItem = async function() {
    const item = window.pendingRemoveItem;
    
    if (!item) {
        console.error('[REMOVE-MODAL] No pending item to remove');
        return;
    }
    
    // Close the modal first
    window.closeRemoveItemModal();
    
    // Execute the removal through cart manager
    if (window.cartManager) {
        await window.cartManager.executeRemoveItem(item);
    } else {
        console.error('[REMOVE-MODAL] Cart manager not found');
        if (window.Utils?.showToast) {
            window.Utils.showToast('Error: Cart manager not initialized', 'error');
        }
    }
}

// Close modal on Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const modal = document.getElementById('remove-item-modal');
        if (modal && !modal.classList.contains('hidden')) {
            window.closeRemoveItemModal();
        }
    }
});

// ============================================================================
// CART ITEM CHECKBOX SELECTION SYSTEM
// ============================================================================

/**
 * Toggle select all cart items
 * @param {boolean} selectAll - Whether to select or deselect all items
 */
window.toggleSelectAllCartItems = function(selectAll) {
    console.log('☑️ [CART-SELECT] Toggle select all:', selectAll);
    
    const checkboxes = document.querySelectorAll('.cart-item-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.checked = selectAll;
        // Update visual state of checkbox's sibling div
        const visualBox = checkbox.nextElementSibling;
        if (visualBox) {
            const svg = visualBox.querySelector('svg');
            if (selectAll) {
                visualBox.classList.add('bg-primary', 'border-primary');
                visualBox.classList.remove('bg-white', 'border-stroke');
                if (svg) svg.classList.remove('opacity-0');
            } else {
                visualBox.classList.remove('bg-primary', 'border-primary');
                visualBox.classList.add('bg-white', 'border-stroke');
                if (svg) svg.classList.add('opacity-0');
            }
        }
    });
    
    // Update selection summary
    updateCartSelectionSummary();
};

/**
 * Handle individual cart item checkbox change
 * @param {HTMLInputElement} checkbox - The checkbox element
 */
window.updateCartItemSelection = function(checkbox) {
    console.log('☑️ [CART-SELECT] Item selection changed:', checkbox.checked);
    
    // Update "Select All" checkbox state
    updateSelectAllCheckboxState();
    
    // Update selection summary (subtotal and count)
    updateCartSelectionSummary();
};

/**
 * Update the "Select All" checkbox based on individual checkbox states
 */
function updateSelectAllCheckboxState() {
    const selectAllCheckbox = document.getElementById('cart-select-all');
    const checkboxes = document.querySelectorAll('.cart-item-checkbox');
    
    if (!selectAllCheckbox || checkboxes.length === 0) return;
    
    const allChecked = Array.from(checkboxes).every(cb => cb.checked);
    const someChecked = Array.from(checkboxes).some(cb => cb.checked);
    
    selectAllCheckbox.checked = allChecked;
    
    // Update visual state of select all checkbox
    const visualBox = selectAllCheckbox.nextElementSibling;
    if (visualBox) {
        const svg = visualBox.querySelector('svg');
        if (allChecked) {
            visualBox.classList.add('bg-primary', 'border-primary');
            visualBox.classList.remove('bg-white', 'border-stroke');
            if (svg) svg.classList.remove('opacity-0');
        } else {
            visualBox.classList.remove('bg-primary', 'border-primary');
            visualBox.classList.add('bg-white', 'border-stroke');
            if (svg) svg.classList.add('opacity-0');
        }
    }
    
    // Optional: Add indeterminate state styling if some but not all are checked
    if (someChecked && !allChecked) {
        // Could add a visual indicator for partial selection
        console.log('☑️ [CART-SELECT] Partial selection state');
    }
}

/**
 * Update cart selection summary (subtotal and item count) based on selected items
 */
function updateCartSelectionSummary() {
    const checkboxes = document.querySelectorAll('.cart-item-checkbox');
    const cartManager = window.cartManager;
    
    if (!cartManager || !cartManager.items) {
        console.warn('☑️ [CART-SELECT] Cart manager or items not available');
        return;
    }
    
    let selectedCount = 0;
    let selectedSubtotal = 0;
    
    checkboxes.forEach((checkbox, index) => {
        if (checkbox.checked) {
            selectedCount++;
            
            // Find the corresponding cart item
            const listItem = checkbox.closest('li');
            if (listItem) {
                const cartId = listItem.dataset.cartId;
                const item = cartManager.items.find(i => i.id == cartId);
                
                if (item) {
                    // Use adjusted_price (variation price) if available
                    const effectivePrice = item.adjusted_price || item.price;
                    selectedSubtotal += parseFloat(effectivePrice) * parseInt(item.quantity);
                }
            }
        }
    });
    
    console.log('☑️ [CART-SELECT] Selection summary:', { selectedCount, selectedSubtotal });
    
    // Update UI elements
    const subtotalElement = document.getElementById('cart-subtotal');
    const selectedCountElement = document.getElementById('cart-selected-count');
    const selectedItemsCountElement = document.getElementById('cart-selected-items-count');
    const checkoutBtn = document.getElementById('checkout-btn');
    
    if (subtotalElement) {
        subtotalElement.textContent = `₱${selectedSubtotal.toFixed(2)}`;
    }
    
    if (selectedCountElement) {
        selectedCountElement.textContent = `(${selectedCount} selected)`;
    }
    
    if (selectedItemsCountElement) {
        selectedItemsCountElement.textContent = `${selectedCount} item${selectedCount !== 1 ? 's' : ''}`;
    }
    
    // Enable/disable checkout button based on selection
    if (checkoutBtn) {
        const hasSelection = selectedCount > 0;
        checkoutBtn.disabled = !hasSelection;
        checkoutBtn.classList.toggle('opacity-50', !hasSelection);
        checkoutBtn.classList.toggle('cursor-not-allowed', !hasSelection);
    }
    
    // Store selected items for checkout
    window.cartSelectedItems = [];
    checkboxes.forEach(checkbox => {
        if (checkbox.checked) {
            const listItem = checkbox.closest('li');
            if (listItem && listItem.dataset.cartId) {
                window.cartSelectedItems.push(listItem.dataset.cartId);
            }
        }
    });
    
    console.log('☑️ [CART-SELECT] Selected cart item IDs:', window.cartSelectedItems);
}

/**
 * Get array of selected cart item IDs for checkout
 * @returns {Array} Array of selected cart item IDs
 */
window.getSelectedCartItems = function() {
    return window.cartSelectedItems || [];
};

/**
 * Initialize checkbox selection system after cart items are rendered
 */
window.initializeCartCheckboxes = function() {
    console.log('☑️ [CART-SELECT] Initializing checkbox selection system');
    
    const container = document.getElementById('cart-select-all-container');
    const checkboxes = document.querySelectorAll('.cart-item-checkbox');
    
    // Show/hide select all container based on cart items
    if (container) {
        if (checkboxes.length > 0) {
            container.classList.remove('hidden');
        } else {
            container.classList.add('hidden');
        }
    }
    
    // Set all items as selected by default
    checkboxes.forEach(checkbox => {
        checkbox.checked = true;
    });
    
    // Update select all checkbox state
    updateSelectAllCheckboxState();
    
    // Calculate initial selection summary
    updateCartSelectionSummary();
};

} // End duplicate protection
</script>