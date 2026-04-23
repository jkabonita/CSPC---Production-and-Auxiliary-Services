/**
 * Cart Utility Functions - Universal Cart System Support
 * Ensures addToCart function is always available regardless of implementation
 * Provides fallback mechanisms for different cart system versions
 */

// Global cart utilities namespace
window.CartUtils = window.CartUtils || {
    initialized: false,
    debug: true,
    
    log: function(message, type = 'info', data = null) {
        if (!this.debug) return;
        
        const timestamp = new Date().toISOString();
        const prefix = `[CART-UTILS] [${timestamp}]`;
        
        switch (type) {
            case 'error':
                console.error(prefix, message, data || '');
                break;
            case 'warn':
                console.warn(prefix, message, data || '');
                break;
            case 'success':
                console.log(`%c${prefix} ✅ ${message}`, 'color: green; font-weight: bold;', data || '');
                break;
            default:
                console.log(prefix, message, data || '');
        }
    },
    
    // Initialize cart utilities
    init: function() {
        if (this.initialized) {
            this.log('Cart utils already initialized', 'warn');
            return;
        }
        
        this.log('Initializing cart utilities');
        this.ensureGlobalFunctions();
        
        // Wait for DOM and then ensure functions are available
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.postDOMInit());
        } else {
            this.postDOMInit();
        }
        
        this.initialized = true;
        this.log('Cart utilities initialized successfully', 'success');
    },
    
    postDOMInit: function() {
        // Ensure global functions are still available after DOM load
        this.ensureGlobalFunctions();
        
        // Check for any cart systems and integrate
        this.integrateCartSystems();
        
        this.log('Post-DOM initialization complete');
    },
    
    // Ensure global addToCart function is always available
    ensureGlobalFunctions: function() {
        this.log('Ensuring global cart functions are available');
        
        // Define universal addToCart function if it doesn't exist
        if (typeof window.addToCart !== 'function') {
            this.log('Creating universal addToCart function');
            window.addToCart = this.createUniversalAddToCart();
        } else {
            this.log('Global addToCart function already exists');
        }
        
        // Define universal removeFromCart function if it doesn't exist
        if (typeof window.removeFromCart !== 'function') {
            this.log('Creating universal removeFromCart function');
            window.removeFromCart = this.createUniversalRemoveFromCart();
        }
        
        // Define universal updateCartQuantity function if it doesn't exist
        if (typeof window.updateCartQuantity !== 'function') {
            this.log('Creating universal updateCartQuantity function');
            window.updateCartQuantity = this.createUniversalUpdateQuantity();
        }
    },
    
    // Create universal addToCart function that works with any cart system
    createUniversalAddToCart: function() {
        const self = this;
        
        return function(productId, quantity = 1) {
            self.log(`Universal addToCart called: productId=${productId}, quantity=${quantity}`);
            
            // Validate parameters
            if (!productId || productId === null || productId === undefined) {
                self.log('Invalid productId provided', 'error', productId);
                self.showNotification('Invalid product ID', 'error');
                return Promise.resolve({ success: false, message: 'Invalid product ID' });
            }
            
            // Check authentication first
            if (!self.checkAuthentication()) {
                self.log('User not authenticated', 'warn');
                self.showNotification('Please sign in to add items to cart', 'warning');
                setTimeout(() => {
                    window.location.href = '/login';
                }, 1500);
                return Promise.resolve({ success: false, message: 'Authentication required' });
            }
            
            // Try different cart system implementations in order of preference
            
            // 1. Try window.cartSystem (global-cart.js)
            if (window.cartSystem && typeof window.cartSystem.addToCart === 'function') {
                self.log('Using window.cartSystem.addToCart');
                return window.cartSystem.addToCart(productId, quantity);
            }
            
            // 2. Try window.ProdAxSysCart (cart.js)
            if (window.ProdAxSysCart && typeof window.ProdAxSysCart.addToCart === 'function') {
                self.log('Using window.ProdAxSysCart.addToCart');
                return window.ProdAxSysCart.addToCart(productId, quantity);
            }
            
            // 3. Try direct API call as fallback
            self.log('No cart system found, using direct API call');
            return self.directAddToCart(productId, quantity);
        };
    },
    
    // Create universal removeFromCart function
    createUniversalRemoveFromCart: function() {
        const self = this;
        
        return function(productId) {
            self.log(`Universal removeFromCart called: productId=${productId}`);
            
            if (!productId) {
                self.log('Invalid productId provided for removal', 'error');
                return Promise.resolve({ success: false, message: 'Invalid product ID' });
            }
            
            if (!self.checkAuthentication()) {
                self.log('User not authenticated for removal', 'warn');
                self.showNotification('Please sign in to manage your cart', 'warning');
                return Promise.resolve({ success: false, message: 'Authentication required' });
            }
            
            // Try different cart systems
            if (window.cartSystem && typeof window.cartSystem.removeFromCart === 'function') {
                self.log('Using window.cartSystem.removeFromCart');
                return window.cartSystem.removeFromCart(productId);
            }
            
            if (window.ProdAxSysCart && typeof window.ProdAxSysCart.removeFromCart === 'function') {
                self.log('Using window.ProdAxSysCart.removeFromCart');
                return window.ProdAxSysCart.removeFromCart(productId);
            }
            
            // Fallback to direct API
            return self.directRemoveFromCart(productId);
        };
    },
    
    // Create universal updateCartQuantity function
    createUniversalUpdateQuantity: function() {
        const self = this;
        
        return function(productId, quantity) {
            self.log(`Universal updateCartQuantity called: productId=${productId}, quantity=${quantity}`);
            
            if (!productId || quantity === null || quantity === undefined) {
                self.log('Invalid parameters for quantity update', 'error');
                return Promise.resolve({ success: false, message: 'Invalid parameters' });
            }
            
            if (!self.checkAuthentication()) {
                self.log('User not authenticated for quantity update', 'warn');
                return Promise.resolve({ success: false, message: 'Authentication required' });
            }
            
            // Try different cart systems
            if (window.cartSystem && typeof window.cartSystem.updateQuantity === 'function') {
                self.log('Using window.cartSystem.updateQuantity');
                return window.cartSystem.updateQuantity(productId, quantity);
            }
            
            if (window.ProdAxSysCart && typeof window.ProdAxSysCart.updateQuantity === 'function') {
                self.log('Using window.ProdAxSysCart.updateQuantity');
                return window.ProdAxSysCart.updateQuantity(productId, quantity);
            }
            
            // Fallback to direct API
            return self.directUpdateQuantity(productId, quantity);
        };
    },
    
    // Check user authentication
    checkAuthentication: function() {
        const bodyStudentId = document.body.getAttribute('data-student-id');
        const sessionStudentId = sessionStorage.getItem('student_id');
        const hasStudentSession = bodyStudentId || sessionStudentId;
        
        this.log('Authentication check', 'info', {
            bodyId: bodyStudentId,
            sessionId: sessionStudentId,
            authenticated: !!hasStudentSession
        });
        
        return !!hasStudentSession;
    },
    
    // Integrate with existing cart systems
    integrateCartSystems: function() {
        this.log('Integrating with existing cart systems');
        
        // If window.cartSystem exists, make sure it's initialized
        if (window.cartSystem && typeof window.cartSystem.loadCartData === 'function') {
            this.log('Found window.cartSystem, loading cart data');
            window.cartSystem.loadCartData();
        }
        
        // If window.ProdAxSysCart exists, make sure it's initialized
        if (window.ProdAxSysCart && typeof window.ProdAxSysCart.loadCartData === 'function') {
            this.log('Found window.ProdAxSysCart, loading cart data');
            window.ProdAxSysCart.loadCartData();
        }
        
        this.log('Cart system integration complete');
    },
    
    // Direct API call for addToCart (fallback)
    directAddToCart: async function(productId, quantity) {
        this.log(`Making direct API call to add product ${productId}`);
        
        try {
            // Use dynamic base URL instead of hardcoded path
            const baseUrl = window.ADMIN_CONFIG ? window.ADMIN_CONFIG.baseUrl : '';
            const url = baseUrl ? baseUrl.replace(/\/$/, '') + '/api/cart/add' : '/api/cart/add';
            
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    product_id: productId,
                    quantity: quantity
                })
            });

            const data = await response.json();
            
            if (data.success) {
                this.showNotification('Product added to cart!', 'success');
                this.updateCartBadge();
            } else {
                this.showNotification(data.message || 'Failed to add product', 'error');
            }
            
            return data;
        } catch (error) {
            this.log('Direct API call failed', 'error', error);
            this.showNotification('Network error occurred', 'error');
            return { success: false, message: error.message };
        }
    },
    
    // Direct API call for removeFromCart (fallback)
    directRemoveFromCart: async function(productId) {
        this.log(`Making direct API call to remove product ${productId}`);
        
        try {
            // Use dynamic base URL instead of hardcoded path
            const baseUrl = window.ADMIN_CONFIG ? window.ADMIN_CONFIG.baseUrl : '';
            const url = baseUrl ? baseUrl.replace(/\/$/, '') + '/api/cart/remove' : '/api/cart/remove';
            
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    product_id: productId
                })
            });

            const data = await response.json();
            
            if (data.success) {
                this.showNotification('Item removed from cart', 'success');
                this.updateCartBadge();
            } else {
                this.showNotification(data.message || 'Failed to remove item', 'error');
            }
            
            return data;
        } catch (error) {
            this.log('Direct remove API call failed', 'error', error);
            this.showNotification('Network error occurred', 'error');
            return { success: false, message: error.message };
        }
    },
    
    // Direct API call for updateQuantity (fallback)
    directUpdateQuantity: async function(productId, quantity) {
        this.log(`Making direct API call to update quantity for product ${productId}`);
        
        try {
            // Use dynamic base URL instead of hardcoded path
            const baseUrl = window.ADMIN_CONFIG ? window.ADMIN_CONFIG.baseUrl : '';
            const url = baseUrl ? baseUrl.replace(/\/$/, '') + '/api/cart/update' : '/api/cart/update';
            
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    product_id: productId,
                    quantity: quantity
                })
            });

            const data = await response.json();
            
            if (data.success) {
                this.showNotification('Quantity updated', 'success');
                this.updateCartBadge();
            } else {
                this.showNotification(data.message || 'Failed to update quantity', 'error');
            }
            
            return data;
        } catch (error) {
            this.log('Direct update API call failed', 'error', error);
            this.showNotification('Network error occurred', 'error');
            return { success: false, message: error.message };
        }
    },
    
    // Update cart badge
    updateCartBadge: function() {
        // Try to get count from existing cart systems
        let cartCount = 0;
        
        if (window.cartSystem && typeof window.cartSystem.getCartCount === 'function') {
            cartCount = window.cartSystem.getCartCount();
        } else if (window.ProdAxSysCart && typeof window.ProdAxSysCart.getCartCount === 'function') {
            cartCount = window.ProdAxSysCart.getCartCount();
        }
        
        // Update badges
        const badges = document.querySelectorAll('#cart-badge, .cart-badge, .cart-count, #cartBadge, #cartCount');
        badges.forEach(badge => {
            if (badge) {
                badge.textContent = cartCount;
                if (cartCount > 0) {
                    badge.style.display = 'flex';
                    badge.classList.remove('hidden');
                } else {
                    badge.style.display = 'none';
                    badge.classList.add('hidden');
                }
            }
        });
        
        this.log(`Cart badge updated: ${cartCount}`);
    },
    
    // Show notification
    showNotification: function(message, type = 'info') {
        // Try to use existing notification systems
        if (typeof window.showNotification === 'function') {
            window.showNotification(message, type);
            return;
        }
        
        if (typeof showToast === 'function') {
            showToast(message, type);
            return;
        }
        
        // Fallback to console and alert
        this.log(`Notification: ${message}`, type);
        
        // Simple alert as last resort
        if (type === 'error') {
            alert('Error: ' + message);
        }
    }
};

// Auto-initialize when script loads
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
        window.CartUtils.init();
    });
} else {
    window.CartUtils.init();
}

// Also initialize immediately for safety
window.CartUtils.init();

console.log('[CART-UTILS] Cart utilities script loaded and initialized');