/**
 * Unified Cart System for PRODAXSYS - Student Shopping
 * Handles real-time cart updates with badges and console logging
 * Compatible with all shopping pages
 */

class ProdAxSysCart {
    constructor() {
    // Use dynamic base URL instead of hardcoded origin
    // Check APP_CONFIG (student) or ADMIN_CONFIG (admin) and strip trailing slash
    const configBaseUrl = window.APP_CONFIG?.baseUrl || window.ADMIN_CONFIG?.baseUrl || window.location.origin;
    this.baseUrl = configBaseUrl.replace(/\/$/, '');
    this.apiEndpoint = '/api/cart';
            this.isInitialized = false;
        this.initializationCount = 0;
        this.loadCartDataCount = 0;
        this.lastLoadTime = null;
        this.cartData = {
            items: [],
            count: 0,
            total: 0,
            formattedTotal: '₱0.00'
        };
        
        // Console logging configuration
        this.enableLogging = true;
        this.logPrefix = '[CART-JS]';
        
        // Badge selectors for different page layouts
        this.badgeSelectors = [
            '#cartBadge',           // Modern navigation
            '#cart-count',          // Generic cart count
            '.cart-badge',          // CSS class badge
            '.cart-count',          // CSS class count
            '#cartCount',           // Alternative ID
            '.nav-badge',           // Navigation badge
            '.mobile-badge'         // Mobile navigation badge
        ];
        
        this.log('🔄 Cart constructor called', 'warn', {
            timestamp: new Date().toISOString(),
            url: window.location.href,
            isInitialized: this.isInitialized,
            initCount: this.initializationCount
        });
        
        this.init();
    }

    init() {
        this.initializationCount++;
        
        this.log('🚀 Cart init() called', 'warn', {
            initCount: this.initializationCount,
            isInitialized: this.isInitialized,
            timestamp: new Date().toISOString()
        });
        
        if (this.isInitialized) {
            this.log('⚠️ Cart already initialized, skipping...', 'error');
            return;
        }
        
        this.log('Initializing ProdAxSys Cart System');
        
        // Check if user is authenticated
        const authStatus = this.checkAuthentication();
        this.log(' Authentication check result:', 'info', authStatus);
        
        // Load initial cart data
        this.loadCartData();
        
        // Set up event listeners
        this.setupEventListeners();
        
        this.isInitialized = true;
        this.log('Cart system initialized successfully', 'success', {
            initCount: this.initializationCount,
            timestamp: new Date().toISOString()
        });
    }

    log(message, type = 'info', data = null) {
        if (!this.enableLogging) return;
        
        const timestamp = new Date().toISOString();
        const prefix = `${this.logPrefix} [${timestamp}]`;
        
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
    }

    checkAuthentication() {
        // Check both body data attribute and session storage
        const bodyStudentId = document.body.dataset.studentId;
        const sessionStudentId = sessionStorage.getItem('student_id');
        
        // Sync session storage with body data if available
        if (bodyStudentId && !sessionStudentId) {
            sessionStorage.setItem('student_id', bodyStudentId);
        }
        
        const hasStudentSession = bodyStudentId || sessionStudentId;
        
        const authInfo = { 
            bodyId: bodyStudentId, 
            sessionId: sessionStudentId, 
            authenticated: !!hasStudentSession,
            timestamp: new Date().toISOString(),
            url: window.location.href
        };
        
        this.log('🔍 Authentication check details', 'info', authInfo);
        
        return !!hasStudentSession;
    }

    setupEventListeners() {
        // Listen for storage changes for multi-tab sync
        window.addEventListener('storage', (e) => {
            if (e.key === 'cart_count') {
                this.updateBadges(parseInt(e.newValue) || 0);
                this.log('Cart count updated from storage', 'info', { newCount: e.newValue });
            }
        });

        // Listen for cart events from other parts of the application
        document.addEventListener('cartUpdated', (e) => {
            this.log('Cart updated event received', 'info', e.detail);
            this.loadCartData();
        });

        this.log('Event listeners setup complete');
    }

    async loadCartData() {
        this.loadCartDataCount++;
        this.lastLoadTime = new Date().toISOString();
        
        this.log('📦 loadCartData() called', 'warn', {
            callCount: this.loadCartDataCount,
            timestamp: this.lastLoadTime,
            currentCount: this.cartData.count
        });
        
        try {
            this.log('Loading cart data from server');
            
            // Only load cart data if user is authenticated
            const isAuthenticated = this.checkAuthentication();
            if (!isAuthenticated) {
                this.log('❌ User not authenticated, setting cart count to 0', 'error');
                this.updateBadges(0);
                this.updateSessionStorage(0);
                return;
            }
            
            this.log('✅ Authentication passed, making API request');
            
            const response = await fetch(`${this.baseUrl}${this.apiEndpoint}`, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/json'
                }
            });

            this.log('📡 API Response received', 'info', {
                status: response.status,
                ok: response.ok,
                timestamp: new Date().toISOString()
            });

        const data = await response.json();
        
            this.log('📝 Raw API response data:', 'info', data);

            // Handle new ApiResponse format where data is nested
            const responseData = data.data || data;
            const isSuccess = data.success !== undefined ? data.success : true;
            
            this.log('🔍 Parsed response data:', 'info', {
                responseData: responseData,
                isSuccess: isSuccess,
                hasNestedData: !!data.data,
                cartCount: responseData.cart_count || responseData.count
            });

            if (isSuccess) {
                const newCartData = {
                    items: responseData.cart_items || responseData.items || [],
                    count: responseData.cart_count || responseData.count || 0,
                    total: responseData.total || 0,
                    formattedTotal: responseData.formatted_total || '₱0.00'
                };
                
                this.log('📋 Cart data before update:', 'info', this.cartData);
                this.cartData = newCartData;
                this.log('📋 Cart data after update:', 'info', this.cartData);
                
                this.updateBadges(this.cartData.count);
                this.updateSessionStorage();
                
                this.log('Cart data loaded successfully', 'success', {
                    items: this.cartData.items.length,
                    count: this.cartData.count,
                    total: this.cartData.formattedTotal,
                    timestamp: new Date().toISOString()
                });
        } else {
                this.log('❌ Failed to load cart data', 'error', data.message);
                this.updateBadges(0);
            }
        } catch (error) {
            this.log('🚨 Error loading cart data', 'error', {
                message: error.message,
                stack: error.stack,
                timestamp: new Date().toISOString()
            });
            this.updateBadges(0);
        }
    }

    async addToCart(productId, quantity = 1) {
        try {
            this.log(`Adding product to cart: ID=${productId}, Quantity=${quantity}`);
            
            // Check authentication first
            if (!this.checkAuthentication()) {
                this.log('User not authenticated, redirecting to login', 'warn');
                this.showNotification('Please sign in to add items to cart', 'warning');
                
                // Redirect to login after a short delay
                setTimeout(() => {
                    window.location.href = '/login';
                }, 1500);
                return { success: false, message: 'Authentication required' };
            }
            
            // Show loading state if possible
            this.showLoadingState(productId);
            
            const response = await fetch(`${this.baseUrl}${this.apiEndpoint}/add`, {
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
            
            // Handle new ApiResponse format where data is nested
            const responseData = data.data || data;
            const isSuccess = data.success !== undefined ? data.success : true;
            
            if (isSuccess) {
                // Update cart count immediately - try multiple possible locations
                const cartCount = data.cart_count || responseData.cart_count || data.cartCount || responseData.cartCount || 0;
                
                this.updateBadges(cartCount);
                this.updateSessionStorage(cartCount);
                
                // Show success notification
                this.showNotification(data.message || 'Product added to cart!', 'success');
                
                // Trigger cart update event
                this.triggerCartEvent('itemAdded', {
                    productId: productId,
                    quantity: quantity,
                    cartCount: cartCount,
                    productName: responseData.product_name || data.product_name
                });
                
                this.log('Product added to cart successfully', 'success', {
                    productId: productId,
                    quantity: quantity,
                    newCartCount: cartCount,
                    productName: responseData.product_name || data.product_name
                });
                
                // Reload cart data for accurate totals
                setTimeout(() => this.loadCartData(), 100);
                
                return data;
            } else {
                this.showNotification(data.message || 'Failed to add product to cart', 'error');
                this.log('Failed to add product to cart', 'error', data.message);
                return data;
            }
        } catch (error) {
            this.showNotification('Network error occurred', 'error');
            this.log('Network error adding to cart', 'error', error.message);
            throw error;
        } finally {
            this.hideLoadingState(productId);
        }
    }

    async updateQuantity(productId, newQuantity) {
        try {
            this.log(`Updating cart quantity: Product=${productId}, NewQuantity=${newQuantity}`);
            
            // Check authentication first
            if (!this.checkAuthentication()) {
                this.log('User not authenticated, redirecting to login', 'warn');
                this.showNotification('Please sign in to manage your cart', 'warning');
                setTimeout(() => {
                    window.location.href = '/login';
                }, 1500);
                return { success: false, message: 'Authentication required' };
            }
            
            const response = await fetch(`${this.baseUrl}${this.apiEndpoint}/update`, {
        method: 'POST',
        headers: {
                    'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
                body: JSON.stringify({
                    product_id: productId,
                    quantity: newQuantity
                })
            });

            const data = await response.json();
            
            // Handle new ApiResponse format where data is nested
            const responseData = data.data || data;
            const isSuccess = data.success !== undefined ? data.success : true;
            
            if (isSuccess) {
                // Update cart count immediately - try multiple possible locations
                const cartCount = data.cart_count || responseData.cart_count || data.cartCount || responseData.cartCount || 0;
                
                this.updateBadges(cartCount);
                this.updateSessionStorage(cartCount);
                
                this.showNotification(data.message, 'success');
                
                this.triggerCartEvent('quantityUpdated', {
                    productId: productId,
                    newQuantity: newQuantity,
                    cartCount: cartCount
                });
                
                this.log('Cart quantity updated successfully', 'success', {
                    productId: productId,
                    newQuantity: newQuantity,
                    cartCount: cartCount
                });
                
                return data;
            } else {
                this.showNotification(data.message, 'error');
                this.log('Failed to update cart quantity', 'error', data.message);
                return data;
            }
        } catch (error) {
            this.showNotification('Network error occurred', 'error');
            this.log('Network error updating cart', 'error', error.message);
            throw error;
        }
    }

    async removeItem(productId) {
        try {
            this.log(`Removing item from cart: Product=${productId}`);
            
            // Check authentication first
            if (!this.checkAuthentication()) {
                this.log('User not authenticated, redirecting to login', 'warn');
                this.showNotification('Please sign in to manage your cart', 'warning');
                setTimeout(() => {
                    window.location.href = '/login';
                }, 1500);
                return { success: false, message: 'Authentication required' };
            }
            
            const response = await fetch(`${this.baseUrl}${this.apiEndpoint}/remove`, {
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
            
            // Handle new ApiResponse format where data is nested
            const responseData = data.data || data;
            const isSuccess = data.success !== undefined ? data.success : true;
            
            if (isSuccess) {
                // Update cart count immediately - try multiple possible locations
                const cartCount = data.cart_count || responseData.cart_count || data.cartCount || responseData.cartCount || 0;
                
                this.updateBadges(cartCount);
                this.updateSessionStorage(cartCount);
                
                this.showNotification(data.message, 'success');
                
                this.triggerCartEvent('itemRemoved', {
                    productId: productId,
                    cartCount: cartCount
                });
                
                this.log('Item removed from cart successfully', 'success', {
                    productId: productId,
                    cartCount: cartCount
                });
                
                return data;
            } else {
                this.showNotification(data.message, 'error');
                this.log('Failed to remove item from cart', 'error', data.message);
                return data;
            }
        } catch (error) {
            this.showNotification('Network error occurred', 'error');
            this.log('Network error removing item', 'error', error.message);
            throw error;
        }
    }

    updateBadges(count) {
        this.log(`🏷️ updateBadges() called with count: ${count}`, 'warn', {
            timestamp: new Date().toISOString(),
            previousCount: this.cartData.count,
            newCount: count
        });
        
        let updatedBadges = 0;
        let foundBadges = [];
        
        this.badgeSelectors.forEach(selector => {
            const badges = document.querySelectorAll(selector);
            badges.forEach(badge => {
                if (badge) {
                    const oldText = badge.textContent;
                    badge.textContent = count;
                    
                    // Show/hide badge based on count
                    if (count > 0) {
                        badge.style.display = 'flex';
                        badge.classList.remove('hidden');
                    } else {
                        badge.style.display = 'none';
                        badge.classList.add('hidden');
                    }
                    
                    foundBadges.push({
                        selector: selector,
                        element: badge.tagName,
                        oldText: oldText,
                        newText: badge.textContent,
                        visible: count > 0
                    });
                    
                    updatedBadges++;
                    this.log(`Updated badge: ${selector}`, 'info');
                }
            });
        });
        
        this.log(`📊 Badge update summary:`, 'info', {
            totalUpdated: updatedBadges,
            count: count,
            foundBadges: foundBadges,
            timestamp: new Date().toISOString()
        });
        
        // Update any additional cart counters in the page
        const cartCounters = document.querySelectorAll('[data-cart-count]');
        cartCounters.forEach(counter => {
            counter.textContent = count;
            counter.setAttribute('data-cart-count', count);
        });
        
        // Also check if badges are getting reset after update
        setTimeout(() => {
            this.log('🕰️ Badge verification after 100ms:', 'warn');
            this.badgeSelectors.forEach(selector => {
                const badges = document.querySelectorAll(selector);
                badges.forEach(badge => {
                    if (badge) {
                        this.log(`Badge ${selector} current text: "${badge.textContent}"`, 'info');
                    }
                });
            });
        }, 100);
    }

    updateSessionStorage(count = null) {
        const cartCount = count !== null ? count : this.cartData.count;
        sessionStorage.setItem('cart_count', cartCount);
        this.log(`Session storage updated: cart_count=${cartCount}`);
    }

    triggerCartEvent(eventType, data) {
        const event = new CustomEvent('cartUpdated', {
            detail: {
                type: eventType,
                ...data,
                timestamp: new Date().toISOString()
            }
        });
        document.dispatchEvent(event);
        this.log(`Cart event triggered: ${eventType}`, 'info', data);
    }

    showLoadingState(productId) {
        const button = document.querySelector(`[data-product-id="${productId}"] button, button[onclick*="${productId}"]`);
        if (button) {
            button.disabled = true;
            button.classList.add('loading');
            const originalText = button.textContent;
            button.setAttribute('data-original-text', originalText);
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
        }
    }

    hideLoadingState(productId) {
        const button = document.querySelector(`[data-product-id="${productId}"] button, button[onclick*="${productId}"]`);
        if (button && button.hasAttribute('data-original-text')) {
            button.disabled = false;
            button.classList.remove('loading');
            button.textContent = button.getAttribute('data-original-text');
            button.removeAttribute('data-original-text');
        }
    }

    showNotification(message, type = 'info') {
        // Try to use existing notification systems first
        if (typeof showToast === 'function') {
            showToast(message, type);
            return;
        }
        
        if (typeof showNotification === 'function') {
            showNotification(message, type);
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
        
        this.log(`Notification shown: ${message} (${type})`);
    }

    // Public methods for backward compatibility
    async addItem(productId, quantity = 1) {
        return this.addToCart(productId, quantity);
    }

    async updateItem(productId, quantity) {
        return this.updateQuantity(productId, quantity);
    }

    async removeFromCart(productId) {
        return this.removeItem(productId);
    }

    getCartData() {
        return this.cartData;
    }

    getCartCount() {
        return this.cartData.count;
    }
}

// Initialize the cart system (prevent duplicate declarations)
if (!window.ProdAxSysCart) {
    window.ProdAxSysCart = new ProdAxSysCart();
}

// Expose global functions for backward compatibility
// NOTE: This function should check if product has required variations first
window.addToCart = async function(productId, quantity = 1) {
    console.log('🛒 [CART.JS] Global addToCart called:', { productId, quantity });
    
    // Check if product has required variations
    if (window.openVariationModal) {
        try {
            // Fetch product details to check for variations
            const response = await fetch(`${window.APP_CONFIG?.baseUrl || ''}/api/products/${productId}`, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            if (response.ok) {
                const data = await response.json();
                const product = data.data || data;
                
                // Check if product has required variations
                const hasVariations = product.variations && product.variations.length > 0;
                const hasRequiredVariations = product.variations?.some(v => v.is_required);
                
                console.log('🛒 [CART.JS] Product variation check:', { 
                    productId, 
                    hasVariations, 
                    hasRequiredVariations 
                });
                
                // If product has variations, open modal instead of adding directly
                if (hasVariations || hasRequiredVariations) {
                    console.log('🛒 [CART.JS] Product has variations, opening modal');
                    window.openVariationModal(productId, 'cart');
                    return { success: true, message: 'Opening variation selection', modal_opened: true };
                }
            }
        } catch (error) {
            console.error('🛒 [CART.JS] Error checking variations:', error);
            // Continue with normal add to cart on error
        }
    }
    
    // No variations or modal not available - add directly
    if (!window.ProdAxSysCart) {
        console.error('[CART-JS] ProdAxSysCart not initialized');
        return Promise.resolve({ success: false, message: 'Cart system not initialized' });
    }
    
    console.log('🛒 [CART.JS] Adding to cart directly (no variations)');
    return window.ProdAxSysCart.addToCart(productId, quantity);
};

window.updateCartQuantity = function(productId, quantity) {
    return window.ProdAxSysCart.updateQuantity(productId, quantity);
};

window.removeFromCart = function(productId) {
    return window.ProdAxSysCart.removeItem(productId);
};

window.updateCartBadge = function(count = null) {
    if (count !== null) {
        window.ProdAxSysCart.updateBadges(count);
    } else {
        window.ProdAxSysCart.loadCartData();
    }
};

window.updateCartCount = function(count) {
    window.ProdAxSysCart.updateBadges(count);
};

// Legacy function for existing code
window.loadCartContents = function() {
    return window.ProdAxSysCart.loadCartData();
};

// Initialize when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        // Cart is already initialized in the constructor, no need to call init() again
        console.log('[CART-JS] DOM ready - Cart system already initialized');
    }); 
} else {
    // Cart is already initialized in the constructor, no need to call init() again
    console.log('[CART-JS] DOM already ready - Cart system already initialized');
}

console.log('[CART-JS] Unified Cart System Loaded - Version 2.0'); 