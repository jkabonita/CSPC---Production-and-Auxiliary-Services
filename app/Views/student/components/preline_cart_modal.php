<?php
/**
 * PrelineUI Enhanced Cart Modal Component
 * Modern shopping cart modal using PrelineUI design patterns
 */
?>

<!-- PrelineUI Modal for Shopping Cart -->
<div x-data="prelineCartModal()" 
     x-show="isOpen" 
     x-transition:enter="transition ease-out duration-300"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-200"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="hs-overlay hs-overlay-open:opacity-100 hs-overlay-open:duration-500 size-full fixed top-0 start-0 z-[80] opacity-0 overflow-x-hidden overflow-y-auto pointer-events-none [--overlay-backdrop:static]" 
     x-cloak>
    
    <!-- Modal Backdrop -->
    <div class="hs-overlay-backdrop transition duration fixed inset-0 bg-gray-900 bg-opacity-50 backdrop-blur-sm" @click="closeCart()"></div>
    
    <!-- Modal Container -->
    <div class="hs-overlay-open:mt-7 hs-overlay-open:opacity-100 hs-overlay-open:duration-500 mt-0 opacity-0 ease-out transition-all sm:max-w-lg sm:w-full m-3 sm:mx-auto h-[calc(100%-3.5rem)] min-h-[calc(100%-3.5rem)] flex items-center">
        
        <!-- Modal Content -->
        <div class="w-full max-h-full overflow-hidden flex flex-col bg-white border shadow-sm rounded-xl pointer-events-auto">
            
            <!-- Modal Header -->
            <div class="flex justify-between items-center py-3 px-4 border-b">
                <div class="flex items-center space-x-3">
                    <div class="flex items-center justify-center w-10 h-10 bg-gradient-to-br from-primary-500 to-primary-600 rounded-lg">
                        <svg class="flex-shrink-0 w-5 h-5 text-white" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 7h14l-1 12H6L5 7z"/>
                            <path d="M5 7l-.5-2H2"/>
                            <circle cx="9" cy="20" r="1"/>
                            <circle cx="15" cy="20" r="1"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-800">Shopping Cart</h3>
                        <p class="text-sm text-gray-500" x-text="itemCount + ' ' + (itemCount === 1 ? 'item' : 'items')"></p>
                    </div>
                </div>
                <button @click="closeCart()" type="button" class="size-8 inline-flex justify-center items-center gap-x-2 rounded-full border border-transparent bg-gray-100 text-gray-800 hover:bg-gray-200 focus:outline-none focus:bg-gray-200 disabled:opacity-50 disabled:pointer-events-none">
                    <span class="sr-only">Close</span>
                    <svg class="flex-shrink-0 size-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m18 6-12 12"/>
                        <path d="m6 6 12 12"/>
                    </svg>
                </button>
            </div>
            
            <!-- Modal Body -->
            <div class="flex-1 overflow-y-auto p-4">
                
                <!-- Loading State -->
                <div x-show="isLoading" class="space-y-4">
                    <template x-for="i in 3" :key="i">
                        <div class="animate-pulse flex space-x-4">
                            <div class="rounded-lg bg-gray-200 h-20 w-20"></div>
                            <div class="flex-1 space-y-2 py-1">
                                <div class="h-4 bg-gray-200 rounded w-3/4"></div>
                                <div class="h-3 bg-gray-200 rounded w-1/2"></div>
                                <div class="h-4 bg-gray-200 rounded w-1/4"></div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Cart Items -->
                <div x-show="!isLoading && items.length > 0" class="space-y-4">
                    <template x-for="item in items" :key="item.product_id">
                        <div class="group p-4 border border-gray-200 rounded-lg hover:shadow-md transition-shadow duration-200">
                            <div class="flex items-start space-x-4">
                                
                                <!-- Product Image -->
                                <div class="flex-shrink-0 relative">
                                    <img :src="item.image_path || (window.APP_CONFIG.baseUrl + '/assets/images/products/' + (item.image || 'productplaceholder.png'))" 
                                         :alt="item.name"
                                         class="w-16 h-16 rounded-lg object-cover border border-gray-200"
                                         onerror="this.src=window.APP_CONFIG.baseUrl + '/placeholder.png'">
                                    
                                    <!-- Remove Button -->
                                    <button @click="removeItem(item.product_id)"
                                            class="absolute -top-2 -right-2 size-6 inline-flex justify-center items-center gap-x-2 rounded-full border border-transparent bg-red-500 text-white hover:bg-red-600 focus:outline-none focus:bg-red-600 disabled:opacity-50 disabled:pointer-events-none opacity-0 group-hover:opacity-100 transition-opacity duration-200">
                                        <svg class="flex-shrink-0 size-3" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="m18 6-12 12"/>
                                            <path d="m6 6 12 12"/>
                                        </svg>
                                    </button>
                                </div>

                                <!-- Product Details -->
                                <div class="flex-1 min-w-0">
                                    <h4 class="text-sm font-semibold text-gray-900 truncate" x-text="item.name"></h4>
                                    <p class="text-xs text-gray-500 mt-1" x-show="item.category" x-text="item.category"></p>
                                    
                                    <!-- Price -->
                                    <div class="flex items-center justify-between mt-2">
                                        <div class="flex items-baseline space-x-2">
                                            <span class="text-base font-bold text-gray-900" x-text="'₱' + parseFloat(item.price).toLocaleString()"></span>
                                            <span class="text-xs text-gray-500 line-through" x-show="item.originalPrice && item.originalPrice > item.price" x-text="'₱' + parseFloat(item.originalPrice).toLocaleString()"></span>
                                        </div>
                                    </div>
                                    
                                    <!-- Quantity Controls -->
                                    <div class="flex items-center justify-between mt-3">
                                        <div class="flex items-center">
                                            <span class="text-xs font-medium text-gray-700 mr-3">Quantity:</span>
                                            <div class="py-1 px-2 inline-block bg-white border border-gray-200 rounded-lg">
                                                <div class="flex items-center gap-x-1.5">
                                                    <button @click="updateQuantity(item.product_id, item.quantity - 1)"
                                                            :disabled="item.quantity <= 1"
                                                            type="button" class="size-6 inline-flex justify-center items-center gap-x-2 text-sm font-medium rounded-md border border-gray-200 bg-white text-gray-800 shadow-sm hover:bg-gray-50 focus:outline-none focus:bg-gray-50 disabled:opacity-50 disabled:pointer-events-none">
                                                        <svg class="flex-shrink-0 size-3.5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                            <path d="M5 12h14"/>
                                                        </svg>
                                                    </button>
                                                    <input type="text" 
                                                           :value="item.quantity"
                                                           @change="updateQuantity(item.product_id, parseInt($event.target.value))"
                                                           class="p-0 w-6 bg-transparent border-0 text-gray-800 text-center focus:ring-0 [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
                                                    <button @click="updateQuantity(item.product_id, item.quantity + 1)"
                                                            :disabled="item.quantity >= 99"
                                                            type="button" class="size-6 inline-flex justify-center items-center gap-x-2 text-sm font-medium rounded-md border border-gray-200 bg-white text-gray-800 shadow-sm hover:bg-gray-50 focus:outline-none focus:bg-gray-50 disabled:opacity-50 disabled:pointer-events-none">
                                                        <svg class="flex-shrink-0 size-3.5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                            <path d="M12 5v14m-7-7h14"/>
                                                        </svg>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Item Total -->
                                        <div class="text-sm font-semibold text-gray-900" x-text="'₱' + (parseFloat(item.price) * item.quantity).toLocaleString()"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Empty Cart State -->
                <div x-show="!isLoading && items.length === 0" class="text-center py-8">
                    <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-10 h-10 text-gray-400" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 7h14l-1 12H6L5 7z"/>
                            <path d="M5 7l-.5-2H2"/>
                            <circle cx="9" cy="20" r="1"/>
                            <circle cx="15" cy="20" r="1"/>
                        </svg>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-2">Your cart is empty</h3>
                    <p class="text-sm text-gray-600 mb-4">Start shopping to add items to your cart</p>
                    <button @click="closeCart()" 
                            type="button" 
                            class="py-2 px-3 inline-flex items-center gap-x-2 text-sm font-medium rounded-lg border border-transparent bg-primary-600 text-white hover:bg-primary-700 focus:outline-none focus:bg-primary-700">
                        Continue Shopping
                    </button>
                </div>
            </div>
            
            <!-- Modal Footer -->
            <div x-show="!isLoading && items.length > 0" class="border-t p-4">
                
                <!-- Delivery Notice -->
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-3 mb-4">
                    <div class="flex items-start space-x-2">
                        <svg class="flex-shrink-0 w-5 h-5 text-blue-600 mt-0.5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="10" r="3"/>
                            <path d="m12 21.7-7.7-7.7a9 9 0 1 1 15.4 0L12 21.7z"/>
                        </svg>
                        <div>
                            <h4 class="text-sm font-medium text-blue-900">Campus Pickup Available</h4>
                            <p class="text-xs text-blue-700">Free pickup at CSPC Production and Auxiliary Services</p>
                        </div>
                    </div>
                </div>

                <!-- Order Summary -->
                <div class="space-y-2 mb-4">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Subtotal</span>
                        <span class="text-gray-900 font-medium" x-text="'₱' + subtotal.toLocaleString()"></span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Delivery</span>
                        <span class="text-green-600 font-medium">Free Campus Pickup</span>
                    </div>
                    <div class="border-t border-gray-200 pt-2">
                        <div class="flex justify-between">
                            <span class="text-base font-semibold text-gray-900">Total</span>
                            <span class="text-lg font-bold text-gray-900" x-text="'₱' + subtotal.toLocaleString()"></span>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="space-y-2">
                    <button @click="proceedToCheckout()"
                            :disabled="isUpdating"
                            type="button" 
                            class="w-full py-3 px-4 inline-flex justify-center items-center gap-x-2 text-sm font-medium rounded-lg border border-transparent bg-primary-600 text-white hover:bg-primary-700 focus:outline-none focus:bg-primary-700 disabled:opacity-50 disabled:pointer-events-none">
                        <template x-if="!isUpdating">
                            <div class="flex items-center gap-x-2">
                                <svg class="flex-shrink-0 w-4 h-4" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/>
                                    <path d="m7 11V7a5 5 0 0 1 10 0v4"/>
                                </svg>
                                <span>Proceed to Checkout</span>
                            </div>
                        </template>
                        <template x-if="isUpdating">
                            <div class="flex items-center gap-x-2">
                                <svg class="animate-spin flex-shrink-0 w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                <span>Processing...</span>
                            </div>
                        </template>
                    </button>
                    
                    <button @click="closeCart()" 
                            type="button" 
                            class="w-full py-2 px-3 inline-flex justify-center items-center gap-x-2 text-sm font-medium rounded-lg border border-gray-200 bg-white text-gray-800 shadow-sm hover:bg-gray-50 focus:outline-none focus:bg-gray-50">
                        Continue Shopping
                    </button>
                </div>

                <!-- Trust Badges -->
                <div class="mt-4 flex items-center justify-center space-x-6 text-xs text-gray-500">
                    <div class="flex items-center space-x-1">
                        <svg class="w-4 h-4 text-green-500" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>
                            <path d="m9 12 2 2 4-4"/>
                        </svg>
                        <span>Secure Checkout</span>
                    </div>
                    <div class="flex items-center space-x-1">
                        <svg class="w-4 h-4 text-blue-500" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect width="20" height="16" x="2" y="4" rx="2"/>
                            <path d="m22 7-10 5L2 7"/>
                        </svg>
                        <span>QR Payment</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// PrelineUI Cart Modal Alpine.js Component
function prelineCartModal() {
    return {
        isOpen: false,
        isLoading: false,
        isUpdating: false,
        items: [],
        itemCount: 0,
        subtotal: 0,
        
        init() {
            console.log('🛒 [PRELINE-CART] Initializing PrelineUI cart modal');
            
            // Listen for global cart events
            window.addEventListener('cart:toggle', () => this.toggleCart());
            window.addEventListener('cart:open', () => this.openCart());
            window.addEventListener('cart:close', () => this.closeCart());
            window.addEventListener('cart:refresh', () => this.loadCartItems());
            
            // Load initial cart data
            this.loadCartItems();
        },
        
        toggleCart() {
            if (this.isOpen) {
                this.closeCart();
            } else {
                this.openCart();
            }
        },
        
        openCart() {
            console.log('🛒 [PRELINE-CART] Opening cart modal');
            this.isOpen = true;
            document.body.style.overflow = 'hidden';
            this.loadCartItems();
        },
        
        closeCart() {
            console.log('🛒 [PRELINE-CART] Closing cart modal');
            this.isOpen = false;
            document.body.style.overflow = '';
        },
        
        async loadCartItems() {
            if (!window.APP_CONFIG?.isStudent) {
                console.log('🛒 [PRELINE-CART] User not authenticated');
                this.items = [];
                this.calculateTotals();
                return;
            }
            
            this.isLoading = true;
            
            try {
                console.log('🛒 [PRELINE-CART] === LOADING CART ITEMS ===');
                console.log('🛒 [PRELINE-CART] API URL:', window.APP_CONFIG.baseUrl + '/api/cart/get');
                console.log('🛒 [PRELINE-CART] Student authenticated:', window.APP_CONFIG.isStudent);
                console.log('🛒 [PRELINE-CART] Student ID:', window.APP_CONFIG.studentId);
                
                const response = await fetch(window.APP_CONFIG.baseUrl + '/api/cart/get', {
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': window.APP_CONFIG.csrfToken,
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin'
                });
                
                console.log('🛒 [PRELINE-CART] Response status:', response.status);
                console.log('🛒 [PRELINE-CART] Response OK:', response.ok);
                
                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}: ${response.statusText}`);
                }
                
                const data = await response.json();
                console.log('🛒 [PRELINE-CART] Raw API response:', data);
                
                if (data.success && data.data) {
                    this.items = data.data.items || data.data.cart_items || [];
                    console.log('🛒 [PRELINE-CART] Cart items loaded:', this.items.length);
                } else {
                    console.log('🛒 [PRELINE-CART] No cart data found');
                    this.items = [];
                }
                
            } catch (error) {
                console.error('🚨 [PRELINE-CART] Load error:', error);
                this.items = [];
                if (window.Utils?.showToast) {
                    window.Utils.showToast('Failed to load cart items', 'error');
                }
            } finally {
                this.isLoading = false;
                this.calculateTotals();
            }
        },
        
        async updateQuantity(itemId, newQuantity) {
            if (newQuantity < 1 || newQuantity > 99) return;
            
            this.isUpdating = true;
            
            try {
                console.log('🛒 [PRELINE-CART] === UPDATING QUANTITY ===');
                console.log('🛒 [PRELINE-CART] Item ID:', itemId);
                console.log('🛒 [PRELINE-CART] New Quantity:', newQuantity);
                
                const response = await fetch(window.APP_CONFIG.baseUrl + '/api/cart/update', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': window.APP_CONFIG.csrfToken
                    },
                    body: JSON.stringify({
                        product_id: itemId,
                        quantity: newQuantity
                    })
                });
                
                const data = await response.json();
                console.log('🛒 [PRELINE-CART] Update response:', data);
                
                if (data.success) {
                    // Update local item
                    const item = this.items.find(item => item.product_id === itemId);
                    if (item) {
                        item.quantity = newQuantity;
                    }
                    
                    this.calculateTotals();
                    
                    // Update global cart badge
                    if (data.data?.cart_count !== undefined && window.updateCartBadge) {
                        window.updateCartBadge(data.data.cart_count);
                    }
                    
                    if (window.Utils?.showToast) {
                        window.Utils.showToast('Cart updated successfully', 'success');
                    }
                } else {
                    throw new Error(data.message || 'Failed to update cart');
                }
                
            } catch (error) {
                console.error('🚨 [PRELINE-CART] Update error:', error);
                if (window.Utils?.showToast) {
                    window.Utils.showToast('Failed to update cart', 'error');
                }
                this.loadCartItems(); // Reload to get correct state
            } finally {
                this.isUpdating = false;
            }
        },
        
        async removeItem(itemId) {
            if (!confirm('Remove this item from your cart?')) return;
            
            this.isUpdating = true;
            
            try {
                console.log('🛒 [PRELINE-CART] === REMOVING ITEM ===');
                console.log('🛒 [PRELINE-CART] Item ID:', itemId);
                
                const response = await fetch(window.APP_CONFIG.baseUrl + '/api/cart/remove', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': window.APP_CONFIG.csrfToken
                    },
                    body: JSON.stringify({ product_id: itemId })
                });
                
                const data = await response.json();
                console.log('🛒 [PRELINE-CART] Remove response:', data);
                
                if (data.success) {
                    // Remove from local items
                    this.items = this.items.filter(item => item.product_id !== itemId);
                    this.calculateTotals();
                    
                    // Update global cart badge
                    if (data.data?.cart_count !== undefined && window.updateCartBadge) {
                        window.updateCartBadge(data.data.cart_count);
                    }
                    
                    if (window.Utils?.showToast) {
                        window.Utils.showToast('Item removed from cart', 'success');
                    }
                } else {
                    throw new Error(data.message || 'Failed to remove item');
                }
                
            } catch (error) {
                console.error('🚨 [PRELINE-CART] Remove error:', error);
                if (window.Utils?.showToast) {
                    window.Utils.showToast('Failed to remove item', 'error');
                }
            } finally {
                this.isUpdating = false;
            }
        },
        
        calculateTotals() {
            this.itemCount = this.items.reduce((total, item) => total + item.quantity, 0);
            this.subtotal = this.items.reduce((total, item) => total + (parseFloat(item.price) * item.quantity), 0);
            
            console.log('🧮 [PRELINE-CART] Calculated totals:', { 
                itemCount: this.itemCount, 
                subtotal: this.subtotal 
            });
        },
        
        proceedToCheckout() {
            if (this.items.length === 0) {
                if (window.Utils?.showToast) {
                    window.Utils.showToast('Your cart is empty', 'warning');
                }
                return;
            }
            
            console.log('💳 [PRELINE-CART] Proceeding to checkout');
            this.closeCart();
            window.location.href = window.APP_CONFIG.baseUrl + '/student/checkout';
        }
    }
}

// Global cart functions for external use
window.toggleCart = function() {
    window.dispatchEvent(new CustomEvent('cart:toggle'));
};

window.openCart = function() {
    window.dispatchEvent(new CustomEvent('cart:open'));
};

window.closeCart = function() {
    window.dispatchEvent(new CustomEvent('cart:close'));
};

window.refreshCart = function() {
    window.dispatchEvent(new CustomEvent('cart:refresh'));
};

console.log('✅ [PRELINE-CART] PrelineUI cart modal component loaded');
</script>