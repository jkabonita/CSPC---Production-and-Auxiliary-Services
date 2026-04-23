/*
 * Modern Unified Cart System for PRODAXSYS
 * Handles all cart operations with modern UI feedback
 */

console.log('[CART-SCRIPT] 📁 global-cart.js loading...');
console.log('[CART-SCRIPT] 🔍 Current domain:', window.location.origin);
console.log('[CART-SCRIPT] 🔍 Current time:', new Date().toISOString());

// Prevent duplicate declarations
if (!window.ProdAxSysCart) {
    window.ProdAxSysCart = class {
        constructor() {
            // Use dynamic base URL instead of hardcoded origin
            this.baseUrl = window.ADMIN_CONFIG ? window.ADMIN_CONFIG.baseUrl.replace(/\/$/, '') : window.location.origin;
            this.apiEndpoint = `${this.baseUrl}/api/cart`;
            this.isAuthenticated = this.checkAuthentication();
            this.cartItems = [];
            this.cartTotal = 0.0; // Initialize as number
            this.cartCount = 0;
            this.loadCartDataTimeout = null; // For debouncing
            
            console.log('[CART-SYSTEM] Modern cart system initialized');
            this.init();
        }

        init() {
            // Load cart data on initialization
            if (this.isAuthenticated) {
                this.loadCartData();
            }
            
            // Set up event listeners
            this.setupEventListeners();
        }

        setupEventListeners() {
            // Listen for authentication changes
            document.addEventListener('authStateChanged', () => {
                this.isAuthenticated = this.checkAuthentication();
                if (this.isAuthenticated) {
                    this.loadCartData();
                } else {
                    this.clearLocalCart();
                }
            });
        }

        checkAuthentication() {
            // Check if user is logged in via body data attribute
            const studentId = document.body.getAttribute('data-student-id');
            return studentId && studentId !== '';
        }

        async loadCartData() {
            // Debounce multiple calls
            if (this.loadCartDataTimeout) {
                clearTimeout(this.loadCartDataTimeout);
            }
            
            return new Promise((resolve) => {
                this.loadCartDataTimeout = setTimeout(async () => {
                    await this._loadCartDataImpl();
                    resolve();
                }, 50); // 50ms debounce
            });
        }
        
        async _loadCartDataImpl() {
            if (!this.isAuthenticated) {
                console.log('[CART-SYSTEM] User not authenticated, setting cart count to 0');
                this.updateCartBadge(0);
                return;
            }
            
            try {
                console.log('[CART-SYSTEM] Loading cart data from API');
                
                // Get student ID from body data attribute
                const studentId = document.body.getAttribute('data-student-id');
                console.log('[CART-SYSTEM] Student ID from body:', studentId);
                
                const headers = {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/json'
                };
                
                // Add student ID header if available
                if (studentId) {
                    headers['X-Student-ID'] = studentId;
                }
                
                const response = await fetch(`${this.apiEndpoint}`, {
                    method: 'GET',
                    headers: headers,
                    credentials: 'same-origin'
                });

                if (response.ok) {
                    const data = await response.json();
                    console.log('[CART-SYSTEM] API Response:', data);
                    
                    if (data.success) {
                        // Handle new ApiResponse format where cart data is nested in 'data' property
                        const cartData = data.data || data;
                        
                        this.cartItems = cartData.cart_items || cartData.items || [];
                        this.cartCount = parseInt(cartData.cart_count || cartData.count || 0);
                        this.cartTotal = parseFloat(cartData.total || 0);
                        
                        console.log('[CART-SYSTEM] Parsed cart data:', {
                            items: this.cartItems.length,
                            count: this.cartCount,
                            total: this.cartTotal
                        });
                        
                        this.updateCartBadge(this.cartCount);
                        
                        // Dispatch event for other components to listen
                        this.dispatchCartUpdatedEvent();
                        
                        console.log('[CART-SYSTEM] Cart data loaded successfully', {
                            items: this.cartItems.length,
                            count: this.cartCount,
                            total: this.cartTotal
                        });
                    } else {
                        console.warn('[CART-SYSTEM] API returned error:', data.message);
                        this.updateCartBadge(0);
                    }
                } else {
                    console.error('[CART-SYSTEM] API request failed:', response.status);
                    this.updateCartBadge(0);
                }
            } catch (error) {
                console.error('[CART-SYSTEM] Error loading cart data:', error);
                this.updateCartBadge(0);
            }
        }

        async addToCart(productId, quantity = 1) {
            if (!this.isAuthenticated) {
                console.warn('[CART-SYSTEM] User not authenticated');
                this.showNotification('Please sign in to add items to cart', 'warning');
                return { success: false, message: 'Not authenticated' };
            }
            
            try {
                console.log('[CART-SYSTEM] Adding to cart:', { productId, quantity });
                
                // Get student ID from body data attribute
                const studentId = document.body.getAttribute('data-student-id');
                
                const headers = {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/json'
                };
                
                // Add student ID header if available
                if (studentId) {
                    headers['X-Student-ID'] = studentId;
                }
                
                const response = await fetch(`${this.apiEndpoint}/add`, {
                    method: 'POST',
                    headers: headers,
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        product_id: productId,
                        quantity: quantity
                    })
                });

                if (response.ok) {
                    const data = await response.json();
                    console.log('[CART-SYSTEM] Add to cart response:', data);
                    
                    if (data.success) {
                        // Handle both old and new response formats
                        const responseData = data.data || data;
                        const cartCount = responseData.cart_count || responseData.count || data.cart_count || data.cartCount || 0;
                        
                        this.cartCount = parseInt(cartCount);
                        this.updateCartBadge(this.cartCount);
                        this.showNotification(data.message || 'Added to cart!', 'success');
                        
                        // Dispatch event immediately for real-time updates
                        this.dispatchCartUpdatedEvent();
                        
                        // Also dispatch specific add event
                        const addEvent = new CustomEvent('cartItemAdded', {
                            detail: {
                                productId: productId,
                                quantity: quantity,
                                cartCount: this.cartCount,
                                timestamp: new Date().toISOString()
                            }
                        });
                        document.dispatchEvent(addEvent);
                        console.log('[CART-SYSTEM] Cart item added event dispatched');
                        
                        // Reload cart data for accurate totals after a short delay
                        setTimeout(() => this.loadCartData(), 100);
                        
                        return data;
                    } else {
                        // Show user-friendly error message
                        console.warn('[CART-SYSTEM] Add to cart failed:', data.message, data);
                        this.showNotification(data.message || 'Failed to add to cart', 'warning');
                        return data;
                    }
                } else if (response.status === 409) {
                    // Handle 409 Conflict specifically (e.g., max quantity reached)
                    try {
                        const data = await response.json();
                        console.warn('[CART-SYSTEM] Add to cart conflict (409):', data.message);
                        this.showNotification(data.message || 'Cannot add more items to cart', 'warning');
                        
                        // Update cart count from response if available
                        if (data.cart_count || data.cartCount) {
                            this.cartCount = parseInt(data.cart_count || data.cartCount);
                            this.updateCartBadge(this.cartCount);
                        }
                        
                        return data;
                    } catch (parseError) {
                        console.error('[CART-SYSTEM] Error parsing 409 response:', parseError);
                        this.showNotification('Cannot add more items to cart', 'warning');
                        return { success: false, message: 'Conflict error' };
                    }
                } else {
                    const errorText = await response.text();
                    console.error('[CART-SYSTEM] Add to cart failed:', response.status, errorText);
                    this.showNotification('Failed to add to cart', 'error');
                    return { success: false, message: 'Network error' };
                }
            } catch (error) {
                console.error('[CART-SYSTEM] Error adding to cart:', error);
                this.showNotification('Network error occurred', 'error');
                return { success: false, message: error.message };
            }
        }

        async updateQuantity(productId, quantity) {
            console.log('[CART-UPDATE-DEBUG] 🔄 updateQuantity() called with productId:', productId, 'quantity:', quantity);
            console.log('[CART-UPDATE-DEBUG] 🔍 Current authentication status:', this.isAuthenticated);

            if (!this.isAuthenticated) {
                console.error('[CART-UPDATE-DEBUG] ❌ User not authenticated');
                this.showNotification('Please sign in to update cart', 'warning');
                return { success: false, message: 'Authentication required' };
            }

            try {
                // Get student ID from body data attribute
                const studentId = document.body.getAttribute('data-student-id');
                console.log('[CART-UPDATE-DEBUG] 👤 Student ID from body:', studentId);
                
                const headers = {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/json'
                };
                
                // Add student ID header if available
                if (studentId) {
                    headers['X-Student-ID'] = studentId;
                }
                
                console.log('[CART-UPDATE-DEBUG] 📡 Making API request to:', `${this.apiEndpoint}/update`);

                const response = await fetch(`${this.apiEndpoint}/update`, {
                    method: 'POST',
                    headers: headers,
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        product_id: productId,
                        quantity: quantity
                    })
                });

                console.log('[CART-UPDATE-DEBUG] 📡 API Response status:', response.status);

                if (response.ok) {
                    const data = await response.json();
                    console.log('[CART-UPDATE-DEBUG] 📝 Raw API response data:', data);
                    
                    if (data.success) {
                        console.log('[CART-UPDATE-DEBUG] ✅ API returned success');
                        
                        // Handle new ApiResponse format where data might be nested
                        const responseData = data.data || data;
                        
                        // Update local cart data immediately
                        const oldCartItems = [...this.cartItems];
                        
                        // Find and update the item
                        const itemIndex = this.cartItems.findIndex(item => item.product_id == productId);
                        if (itemIndex >= 0) {
                            if (quantity > 0) {
                                this.cartItems[itemIndex].quantity = quantity;
                                console.log('[CART-UPDATE-DEBUG] 🔄 Updated item quantity in local cart');
                            } else {
                                this.cartItems.splice(itemIndex, 1);
                                console.log('[CART-UPDATE-DEBUG] 🗑️ Removed item from local cart (quantity 0)');
                            }
                        }
                        
                        // Try multiple possible locations for cart count
                        this.cartCount = parseInt(
                            responseData.cart_count || 
                            responseData.count || 
                            data.cart_count || 
                            data.cartCount || 
                            this.cartItems.length
                        );
                        
                        // Try multiple possible locations for total - handle both string and numeric values
                        let totalValue = responseData.total || 
                                        responseData.cart_total || 
                                        data.cart_total || 
                                        data.total || 
                                        '0';
                        
                        if (typeof totalValue === 'string') {
                            // Remove commas and parse as float
                            totalValue = totalValue.replace(/,/g, '');
                        }
                        this.cartTotal = parseFloat(totalValue) || 0;
                        
                        console.log('[CART-UPDATE-DEBUG] 📊 Updated cart data:', {
                            count: this.cartCount,
                            total: this.cartTotal,
                            items: this.cartItems.length
                        });
                        
                        console.log('[CART-UPDATE-DEBUG] 🏷️ Updating cart badge with count:', this.cartCount);
                        this.updateCartBadge(this.cartCount);
                        
                        console.log('[CART-UPDATE-DEBUG] 📢 Dispatching cart updated event');
                        this.dispatchCartUpdatedEvent();
                        
                        console.log('[CART-UPDATE-DEBUG] 🔔 Showing success notification');
                        this.showNotification(data.message || 'Cart updated successfully', 'success');
                        
                        console.log('[CART-UPDATE-DEBUG] ✅ Update operation completed successfully');
                        return data;
                    } else {
                        console.error('[CART-UPDATE-DEBUG] ❌ API returned failure:', data.message);
                        this.showNotification(data.message || 'Failed to update cart', 'error');
                        return data;
                    }
                } else {
                    const errorText = await response.text();
                    console.error('[CART-UPDATE-DEBUG] ❌ API request failed with status:', response.status);
                    this.showNotification('Failed to update cart', 'error');
                    return { success: false, message: 'Network error' };
                }
            } catch (error) {
                console.error('[CART-UPDATE-DEBUG] 🚨 Exception in updateQuantity:', error);
                this.showNotification('Network error occurred', 'error');
                return { success: false, message: error.message };
            }
        }

        async removeFromCart(productId) {
            console.log('[CART-REMOVE-DEBUG] 🗑️ removeFromCart() called with productId:', productId);
            console.log('[CART-REMOVE-DEBUG] 🔍 Current authentication status:', this.isAuthenticated);

            if (!this.isAuthenticated) {
                console.error('[CART-REMOVE-DEBUG] ❌ User not authenticated');
                this.showNotification('Please sign in to manage cart', 'warning');
                return { success: false, message: 'Authentication required' };
            }

            try {
                // Get student ID from body data attribute
                const studentId = document.body.getAttribute('data-student-id');
                console.log('[CART-REMOVE-DEBUG] 👤 Student ID from body:', studentId);
                
                const headers = {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/json'
                };
                
                // Add student ID header if available
                if (studentId) {
                    headers['X-Student-ID'] = studentId;
                }
                
                console.log('[CART-REMOVE-DEBUG] 📡 Making API request to:', `${this.apiEndpoint}/remove`);

                const response = await fetch(`${this.apiEndpoint}/remove`, {
                    method: 'POST',
                    headers: headers,
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        product_id: productId
                    })
                });

                console.log('[CART-REMOVE-DEBUG] 📡 API Response status:', response.status);

                if (response.ok) {
                    const data = await response.json();
                    console.log('[CART-REMOVE-DEBUG] 📝 Raw API response data:', data);
                    
                    if (data.success) {
                        console.log('[CART-REMOVE-DEBUG] ✅ API returned success');
                        
                        // Handle new ApiResponse format where data might be nested
                        const responseData = data.data || data;
                        
                        // Update local cart data immediately
                        const oldCartItems = [...this.cartItems];
                        this.cartItems = this.cartItems.filter(item => item.product_id != productId);
                        
                        console.log('[CART-REMOVE-DEBUG] 🔄 Cart items filtered - before:', oldCartItems.length, 'after:', this.cartItems.length);
                        
                        // Try multiple possible locations for cart count
                        this.cartCount = parseInt(
                            responseData.cart_count || 
                            responseData.count || 
                            data.cart_count || 
                            data.cartCount || 
                            this.cartItems.length
                        );
                        
                        // Try multiple possible locations for total - handle both string and numeric values
                        let totalValue = responseData.total || 
                                        responseData.cart_total || 
                                        data.cart_total || 
                                        data.total || 
                                        '0';
                        
                        if (typeof totalValue === 'string') {
                            // Remove commas and parse as float
                            totalValue = totalValue.replace(/,/g, '');
                        }
                        this.cartTotal = parseFloat(totalValue) || 0;
                        
                        console.log('[CART-REMOVE-DEBUG] 📊 Updated cart data:', {
                            count: this.cartCount,
                            total: this.cartTotal,
                            items: this.cartItems.length
                        });
                        
                        console.log('[CART-REMOVE-DEBUG] 🏷️ Updating cart badge with count:', this.cartCount);
                        this.updateCartBadge(this.cartCount);
                        
                        console.log('[CART-REMOVE-DEBUG] 📢 Dispatching cart updated event');
                        this.dispatchCartUpdatedEvent();
                        
                        console.log('[CART-REMOVE-DEBUG] 🔔 Showing success notification');
                        this.showNotification(data.message || 'Item removed from cart', 'success');
                        
                        console.log('[CART-REMOVE-DEBUG] ✅ Remove operation completed successfully');
                        return data;
                    } else {
                        console.error('[CART-REMOVE-DEBUG] ❌ API returned failure:', data.message);
                        this.showNotification(data.message || 'Failed to remove item', 'error');
                        return data;
                    }
                } else {
                    const errorText = await response.text();
                    console.error('[CART-REMOVE-DEBUG] ❌ API request failed with status:', response.status);
                    this.showNotification('Failed to remove item', 'error');
                    return { success: false, message: 'Network error' };
                }
            } catch (error) {
                console.error('[CART-REMOVE-DEBUG] 🚨 Exception in removeFromCart:', error);
                this.showNotification('Network error occurred', 'error');
                return { success: false, message: error.message };
            }
        }

        updateCartBadge(count) {
            // Ensure count is a valid number
            const badgeCount = parseInt(count) || 0;
            
            console.log('[CART-SYSTEM] Updating cart badge with count:', badgeCount);
            
            // Update all cart badge elements
            const cartBadges = document.querySelectorAll('#cart-badge, .cart-badge, .cart-count, #cartBadge, #cartCount');
            cartBadges.forEach(badge => {
                if (badge) {
                    badge.textContent = badgeCount;
                    if (badgeCount > 0) {
                        badge.style.display = 'flex';
                        badge.classList.remove('hidden');
                    } else {
                        badge.style.display = 'none';
                        badge.classList.add('hidden');
                    }
                }
            });
            
            console.log('[CART-SYSTEM] Cart badge updated:', badgeCount);
        }

        clearLocalCart() {
            this.cartItems = [];
            this.cartTotal = 0.0;
            this.cartCount = 0;
            this.updateCartBadge(0);
            console.log('[CART-SYSTEM] Local cart cleared');
        }

        // Event dispatching for cross-component communication
        dispatchCartUpdatedEvent() {
            const event = new CustomEvent('cartUpdated', {
                detail: {
                    items: this.cartItems,
                    count: this.cartCount,
                    total: this.cartTotal,
                    cartCount: this.cartCount // For compatibility
                }
            });
            document.dispatchEvent(event);
            console.log('[CART-SYSTEM] Cart updated event dispatched with count:', this.cartCount);
        }

        // UI Helper Methods
        showNotification(message, type = 'info') {
            // Try to use existing notification systems first
            if (typeof showToast === 'function') {
                showToast(message, type);
                return;
            }
            
            if (typeof window.showNotification === 'function') {
                window.showNotification(message, type);
                return;
            }
            
            // Fallback notification system
            this.createNotification(message, type);
        }

        createNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `cart-notification cart-notification-${type}`;
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 12px 20px;
                border-radius: 8px;
                color: white;
                font-weight: 500;
                z-index: 10000;
                box-shadow: 0 4px 12px rgba(0,0,0,0.2);
                transform: translateX(100%);
                transition: transform 0.3s ease;
                max-width: 300px;
            `;
            
            // Set background color based on type
            switch (type) {
                case 'success':
                    notification.style.background = '#10b981';
                    break;
                case 'error':
                    notification.style.background = '#ef4444';
                    break;
                case 'warning':
                    notification.style.background = '#f59e0b';
                    break;
                default:
                    notification.style.background = '#3b82f6';
            }
            
            notification.textContent = message;
            document.body.appendChild(notification);
            
            // Animate in
            setTimeout(() => {
                notification.style.transform = 'translateX(0)';
            }, 10);
            
            // Auto remove after 3 seconds
            setTimeout(() => {
                notification.style.transform = 'translateX(100%)';
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.parentNode.removeChild(notification);
                    }
                }, 300);
            }, 3000);
            
            console.log('[CART-SYSTEM] Notification shown:', message, '(' + type + ')');
        }

        // Public API
        getCartCount() {
            return this.cartCount;
        }

        getCartTotal() {
            return this.cartTotal;
        }

        getCartItems() {
            return this.cartItems;
        }
    };

    // Initialize the cart system
    console.log('[CART-INIT] 🚀 Initializing cart system...');
    console.log('[CART-INIT] 🔍 Domain:', window.location.origin);
    console.log('[CART-INIT] 🔍 Protocol:', window.location.protocol);
    console.log('[CART-INIT] 🔍 Host:', window.location.host);
    
    window.cartSystem = new window.ProdAxSysCart();
    
    // Also assign the instance to window.ProdAxSysCart for backward compatibility
    window.ProdAxSysCart = window.cartSystem;
    
    console.log('[CART-INIT] ✅ Cart system initialized:', !!window.cartSystem);
    console.log('[CART-INIT] 🔧 Cart system methods:', Object.getOwnPropertyNames(window.cartSystem));
    
    // Add missing methods for main layout compatibility
    if (!window.cartSystem.getCartItems) {
        window.cartSystem.getCartItems = function() {
            console.log('🔄 [CART-SYSTEM-WRAPPER] getCartItems called, returning:', this.cartItems);
            return this.cartItems || [];
        };
    }
    
    if (!window.cartSystem.getCartTotal) {
        window.cartSystem.getCartTotal = function() {
            console.log('💰 [CART-SYSTEM-WRAPPER] getCartTotal called, returning:', this.cartTotal);
            return this.cartTotal || 0;
        };
    }
    
    console.log('🔧 [GLOBAL-CART] Cart system compatibility wrappers added');
    
    // Global convenience functions
    window.addToCart = async (productId, quantity = 1) => {
        console.log('[GLOBAL-ADDTOCART] 🛒 Global addToCart() called with:', { productId, quantity });
        console.log('[GLOBAL-ADDTOCART] 🔍 Checking if cartSystem exists:', !!window.cartSystem);
        console.log('[GLOBAL-ADDTOCART] 🔍 Current domain:', window.location.origin);
        console.log('[GLOBAL-ADDTOCART] 🔍 Current protocol:', window.location.protocol);
        
        if (window.cartSystem) {
            console.log('[GLOBAL-ADDTOCART] ✅ Calling cartSystem.addToCart()');
            const result = await window.cartSystem.addToCart(productId, quantity);
            
            if (result && result.success) {
                // Trigger additional cart refresh for modal
                console.log('[GLOBAL-ADDTOCART] 🔄 Triggering cart refresh event');
                
                // Dispatch event for cart modal and other listeners
                const cartUpdateEvent = new CustomEvent('cartUpdated', {
                    detail: {
                        type: 'itemAdded',
                        productId: productId,
                        quantity: quantity,
                        cartCount: result.cart_count || result.cartCount,
                        timestamp: new Date().toISOString()
                    }
                });
                document.dispatchEvent(cartUpdateEvent);
                
                // Update localStorage for cross-tab sync
                localStorage.setItem('cart_updated', Date.now().toString());
            }
            
            return result;
        } else {
            console.error('[GLOBAL-ADDTOCART] ❌ Cart system not found!');
            console.error('[GLOBAL-ADDTOCART] ❌ Available window properties:', Object.keys(window).filter(k => k.includes('cart') || k.includes('Cart')));
            return Promise.resolve({ success: false, message: 'Cart system not available' });
        }
    };

    window.removeFromCart = (productId) => {
        console.log('[GLOBAL-REMOVE-DEBUG] 🌍 Global removeFromCart() called with productId:', productId);
        console.log('[GLOBAL-REMOVE-DEBUG] 🔍 Checking if cartSystem exists:', !!window.cartSystem);
        
        if (window.cartSystem) {
            console.log('[GLOBAL-REMOVE-DEBUG] ✅ Calling cartSystem.removeFromCart()');
            return window.cartSystem.removeFromCart(productId);
        } else {
            console.error('[GLOBAL-REMOVE-DEBUG] ❌ Cart system not found!');
            return Promise.resolve({ success: false, message: 'Cart system not available' });
        }
    };

    window.updateCartBadge = (count) => {
        if (window.cartSystem) {
            window.cartSystem.cartCount = count || 0;
            window.cartSystem.updateCartBadge(count);
        }
    };
    
    console.log('[CART-SYSTEM] Global cart system ready');
    
    // Export for module usage
    if (typeof module !== 'undefined' && module.exports) {
        module.exports = window.ProdAxSysCart;
    }
}