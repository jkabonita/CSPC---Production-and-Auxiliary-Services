/**
 * Enhanced Search with Real-time Dropdown Functionality
 * 
 * Features:
 * - Real-time search as you type
 * - Dropdown appears below search bar
 * - Live updates on products page
 * - Mobile responsive
 * - Keyboard navigation support
 */

class EnhancedSearch {
    constructor() {
        this.searchTimeout = null;
        this.currentResults = [];
        this.selectedIndex = -1;
        this.isVisible = false;
        this.minSearchLength = 1;
        this.searchDelay = 200;
        
        // Store references to inputs and dropdowns
        this.desktopInput = null;
        this.mobileInput = null;
        this.productsInput = null;
        this.desktopDropdown = null;
        this.mobileDropdown = null;
        this.productsDropdown = null;
        
        this.init();
    }
    
    init() {
        console.log('🔍 [ENHANCED-SEARCH] Initializing enhanced search system...');
        
        // Wait for DOM to be ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.initializeAfterDOM());
        } else {
            this.initializeAfterDOM();
        }
    }
    
    initializeAfterDOM() {
        console.log('🔍 [ENHANCED-SEARCH] DOM ready, initializing search components...');
        
        // Initialize navigation search
        this.initNavigationSearch();
        
        // Initialize products page search if on products page
        if (window.location.pathname.includes('/student/products')) {
            this.initProductsPageSearch();
        }
        
        // Bind global events
        this.bindGlobalEvents();
        
        console.log('✅ [ENHANCED-SEARCH] Enhanced search system initialized successfully');
    }
    
    initNavigationSearch() {
        // Desktop search
        this.desktopInput = document.getElementById('desktop-search');
        if (this.desktopInput) {
            console.log('🖥️ [DESKTOP-SEARCH] Found desktop search input');
            this.setupSearchInput(this.desktopInput, 'desktop');
        } else {
            console.warn('⚠️ [DESKTOP-SEARCH] Desktop search input not found');
        }
        
        // Mobile search  
        this.mobileInput = document.getElementById('mobile-search-input');
        if (this.mobileInput) {
            console.log('📱 [MOBILE-SEARCH] Found mobile search input');
            this.setupSearchInput(this.mobileInput, 'mobile');
        } else {
            console.warn('⚠️ [MOBILE-SEARCH] Mobile search input not found');
        }
    }
    
    initProductsPageSearch() {
        console.log('📄 [PRODUCTS-SEARCH] Initializing products page search...');
        
        // Find products search input
        this.productsInput = document.getElementById('product-search') || 
                           document.querySelector('input[data-products-search="true"]') ||
                           document.querySelector('input[name="search"]');
        
        if (this.productsInput) {
            console.log('📄 [PRODUCTS-SEARCH] Found products search input:', this.productsInput.id);
            this.setupSearchInput(this.productsInput, 'products');
            
            // Remove old onkeypress handler
            this.productsInput.removeAttribute('onkeypress');
            
            // Initialize with current URL search if exists (no sync with navigation)
            const urlParams = new URLSearchParams(window.location.search);
            const searchTerm = urlParams.get('search');
            if (searchTerm && this.productsInput.value !== searchTerm) {
                this.productsInput.value = searchTerm;
            }
        } else {
            console.warn('⚠️ [PRODUCTS-SEARCH] Products search input not found');
        }
    }
    
    setupSearchInput(input, type) {
        if (!input) return;
        
        console.log(`🔧 [${type.toUpperCase()}-SEARCH] Setting up ${type} search input`);
        
        // Remove existing event listeners by cloning the input
        const newInput = input.cloneNode(true);
        input.parentNode.replaceChild(newInput, input);
        
        // Update reference
        if (type === 'desktop') this.desktopInput = newInput;
        else if (type === 'mobile') this.mobileInput = newInput;
        else if (type === 'products') this.productsInput = newInput;
        
        // Create dropdown if needed
        this.createDropdown(newInput, type);
        
        // Bind events
        newInput.addEventListener('input', (e) => this.handleInput(e, type));
        newInput.addEventListener('focus', (e) => this.handleFocus(e, type));
        newInput.addEventListener('keydown', (e) => this.handleKeydown(e, type));
        newInput.addEventListener('blur', (e) => this.handleBlur(e, type));
        
        console.log(`✅ [${type.toUpperCase()}-SEARCH] ${type} search setup complete`);
    }
    
    createDropdown(input, type) {
        // Skip dropdown creation for products page search
        if (type === 'products') {
            console.log('📄 [PRODUCTS-SEARCH] Skipping dropdown creation for products search');
            return;
        }
        
        // Check if dropdown already exists
        const existingDropdown = document.getElementById(`${type}-search-dropdown`);
        if (existingDropdown) {
            existingDropdown.remove();
        }
        
        const dropdown = document.createElement('div');
        dropdown.id = `${type}-search-dropdown`;
        dropdown.className = 'absolute top-full left-0 right-0 bg-white border border-stroke rounded-md shadow-card z-50 hidden mt-1 max-h-80 overflow-y-auto';
        
        // Insert dropdown after the input's parent container
        const container = input.closest('.relative') || input.parentNode;
        if (container.style.position !== 'relative') {
            container.style.position = 'relative';
        }
        container.appendChild(dropdown);
        
        // Store reference
        if (type === 'desktop') this.desktopDropdown = dropdown;
        else if (type === 'mobile') this.mobileDropdown = dropdown;
        else if (type === 'products') this.productsDropdown = dropdown;
        
        console.log(`📋 [${type.toUpperCase()}-DROPDOWN] Created dropdown for ${type} search`);
    }
    
    handleInput(event, type) {
        const query = event.target.value.trim();
        console.log(`🔍 [${type.toUpperCase()}-INPUT] Input event: "${query}"`);
        
        // Clear previous timeout
        if (this.searchTimeout) {
            clearTimeout(this.searchTimeout);
        }
        
        // Only handle products page updates if this is the products page search input
        if (type === 'products' && window.location.pathname.includes('/student/products')) {
            // Products page search should NOT show dropdown - just update the page
            console.log('📄 [PRODUCTS-SEARCH] Updating products page (no dropdown)');
            this.searchTimeout = setTimeout(() => {
                this.updateProductsPage(query);
            }, this.searchDelay);
            // Explicitly hide dropdown for products search
            this.hideDropdown(type);
            return;
        }
        
        // Handle dropdown search for navigation inputs only
        if ((type === 'desktop' || type === 'mobile') && query.length >= this.minSearchLength) {
            this.searchTimeout = setTimeout(() => {
                this.performDropdownSearch(query, type);
            }, this.searchDelay);
        } else if (type === 'desktop' || type === 'mobile') {
            this.hideDropdown(type);
        }
    }
    
    syncSearchInputs(sourceType = null, query = null) {
        // Get query from source input or detect current value
        if (!query) {
            if (sourceType === 'desktop' && this.desktopInput) {
                query = this.desktopInput.value.trim();
            } else if (sourceType === 'mobile' && this.mobileInput) {
                query = this.mobileInput.value.trim();
            } else if (sourceType === 'products' && this.productsInput) {
                query = this.productsInput.value.trim();
            } else {
                // Auto-detect from URL or products input
                const urlParams = new URLSearchParams(window.location.search);
                query = urlParams.get('search') || (this.productsInput ? this.productsInput.value.trim() : '');
            }
        }
        
        // Sync all inputs to the same value
        const inputs = [
            { input: this.desktopInput, type: 'desktop' },
            { input: this.mobileInput, type: 'mobile' },
            { input: this.productsInput, type: 'products' }
        ];
        
        inputs.forEach(({ input, type }) => {
            if (input && type !== sourceType && input.value.trim() !== query) {
                input.value = query;
                console.log(`🔄 [SYNC] Synced ${type} input to: "${query}"`);
            }
        });
    }
    
    async performDropdownSearch(query, type) {
        console.log(`🔍 [${type.toUpperCase()}-DROPDOWN] Performing search for: "${query}"`);
        
        try {
            const url = `${window.APP_CONFIG.baseUrl}/student/products/searchApi?q=${encodeURIComponent(query)}&limit=5`;
            const response = await fetch(url);
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            
            const data = await response.json();
            console.log(`📊 [${type.toUpperCase()}-DROPDOWN] Search results:`, data);
            
            if (data.success && data.products) {
                this.showDropdownResults(data.products, type);
            } else {
                this.showNoResults(type);
            }
        } catch (error) {
            console.error(`❌ [${type.toUpperCase()}-DROPDOWN] Search error:`, error);
            this.showDropdownError(type);
        }
    }
    
    showDropdownResults(products, type) {
        const dropdown = this.getDropdown(type);
        if (!dropdown) {
            console.warn(`⚠️ [${type.toUpperCase()}-DROPDOWN] Dropdown not found`);
            return;
        }
        
        if (products.length === 0) {
            this.showNoResults(type);
            return;
        }
        
        const html = products.map(product => `
            <div class="p-3 hover:bg-gray-2 cursor-pointer border-b border-stroke last:border-b-0" 
                 onclick="goToProduct('${product.id}')">
                <div class="flex items-center space-x-3">
                    <img src="${product.image_url || '/placeholder.png'}" 
                         alt="${product.name}" 
                         class="w-10 h-10 object-cover rounded-md">
                    <div class="flex-1 min-w-0">
                        <h4 class="text-sm font-medium text-black truncate">${product.name}</h4>
                        <p class="text-xs text-bodydark truncate">${product.category || 'No category'}</p>
                    </div>
                </div>
            </div>
        `).join('');
        
        dropdown.innerHTML = html;
        dropdown.classList.remove('hidden');
        
        console.log(`📋 [${type.toUpperCase()}-DROPDOWN] Showing ${products.length} results`);
    }
    
    showNoResults(type) {
        const dropdown = this.getDropdown(type);
        if (!dropdown) return;
        
        dropdown.innerHTML = `
            <div class="p-4 text-center text-bodydark">
                <svg class="w-8 h-8 mx-auto mb-2 text-bodydark1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <p class="text-sm">No products found</p>
                <p class="text-xs">Try a different search term</p>
            </div>
        `;
        dropdown.classList.remove('hidden');
    }
    
    showDropdownError(type) {
        const dropdown = this.getDropdown(type);
        if (!dropdown) return;
        
        dropdown.innerHTML = `
            <div class="p-4 text-center text-meta-1">
                <svg class="w-8 h-8 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <p class="text-sm">Search unavailable</p>
                <p class="text-xs">Please try again later</p>
            </div>
        `;
        dropdown.classList.remove('hidden');
    }
    
    async updateProductsPage(query) {
        console.log(`📄 [PRODUCTS-PAGE] Updating products for query: "${query}"`);
        
        const container = document.getElementById('products-grid') || 
                         document.querySelector('.products-grid') || 
                         document.querySelector('[data-products-container]');
        
        if (!container) {
            console.warn('⚠️ [PRODUCTS-PAGE] Products container not found');
            return;
        }
        
        // Show loading state
        this.showProductsLoading(container);
        
        try {
            let url = `${window.APP_CONFIG.baseUrl}/student/products/search?limit=20`;
            if (query.length > 0) {
                url += `&q=${encodeURIComponent(query)}`;
            }
            
            const response = await fetch(url);
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            
            const data = await response.json();
            console.log('📊 [PRODUCTS-PAGE] Fetched products:', data);
            
            if (data.success) {
                this.updateProductsDisplay(data.products || [], container);
                this.updatePageTitle(query, data.products?.length || 0);
                this.updateURL(query);
            } else {
                throw new Error(data.message || 'Failed to load products');
            }
        } catch (error) {
            console.error('❌ [PRODUCTS-PAGE] Error updating products:', error);
            this.showProductsError(container);
        }
    }
    
    showProductsLoading(container) {
        container.innerHTML = `
            <div class="col-span-full flex justify-center items-center py-12">
                <div class="text-center">
                    <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-primary mx-auto mb-4"></div>
                    <p class="text-bodydark">Searching products...</p>
                </div>
            </div>
        `;
    }
    
    showProductsError(container) {
        container.innerHTML = `
            <div class="col-span-full flex justify-center items-center py-12">
                <div class="text-center">
                    <svg class="w-16 h-16 text-meta-1 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <h3 class="text-lg font-medium text-black mb-2">Failed to load products</h3>
                    <p class="text-bodydark mb-4">Please try again or contact support if the problem persists.</p>
                    <button onclick="location.reload()" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90">
                        Reload Page
                    </button>
                </div>
            </div>
        `;
    }
    
    updateProductsDisplay(products, container) {
        if (products.length === 0) {
            container.innerHTML = `
                <div class="col-span-full flex justify-center items-center py-12">
                    <div class="text-center">
                        <svg class="w-16 h-16 text-bodydark1 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <h3 class="text-lg font-medium text-black mb-2">No products found</h3>
                        <p class="text-bodydark">Try adjusting your search terms or browse all products.</p>
                    </div>
                </div>
            `;
            return;
        }
        
        // Generate product grid HTML
        const html = products.map(product => this.generateProductCard(product)).join('');
        container.innerHTML = html;
        
        console.log(`✅ [PRODUCTS-PAGE] Updated display with ${products.length} products`);
    }
    
    generateProductCard(product) {
        const imageUrl = product.image_url || '/placeholder.png';
        const price = parseFloat(product.price || 0).toFixed(2);
        const isOutOfStock = product.stock <= 0;
        
        return `
            <div class="bg-white rounded-xl shadow-card border border-stroke hover:shadow-default transition-shadow duration-200 overflow-hidden">
                <div class="relative">
                    <img src="${imageUrl}" 
                         alt="${product.name}" 
                         class="w-full h-48 object-cover">
                    ${isOutOfStock ? `
                        <div class="absolute inset-0 bg-black bg-opacity-50 flex items-center justify-center">
                            <span class="bg-meta-1 text-white px-3 py-1 rounded-full text-sm font-medium">Out of Stock</span>
                        </div>
                    ` : ''}
                </div>
                <div class="p-4">
                    <h3 class="text-sm font-semibold text-black mb-2 line-clamp-2">${product.name}</h3>
                    <p class="text-xs text-bodydark mb-3 line-clamp-2">${product.description || 'No description available'}</p>
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-lg font-bold text-primary">₱${price}</span>
                        <span class="text-xs text-bodydark">Stock: ${product.stock}</span>
                    </div>
                    <div class="flex gap-2">
                        <button onclick="quickView(${product.id})" 
                                class="flex-1 px-3 py-2 bg-gray-2 text-black text-xs font-medium rounded-lg hover:bg-bodydark1 transition-colors duration-200">
                            Quick View
                        </button>
                        <button onclick="addToCart(${product.id})" 
                                ${isOutOfStock ? 'disabled' : ''}
                                class="flex-1 px-3 py-2 ${isOutOfStock ? 'bg-stroke text-bodydark cursor-not-allowed' : 'bg-primary text-white hover:bg-primary/90'} text-xs font-medium rounded-lg transition-colors duration-200">
                            ${isOutOfStock ? 'Out of Stock' : 'Add to Cart'}
                        </button>
                    </div>
                </div>
            </div>
        `;
    }
    
    updatePageTitle(query, count) {
        const titleElement = document.querySelector('h1');
        if (titleElement) {
            if (query) {
                titleElement.textContent = `Search Results for "${query}"`;
            } else {
                titleElement.textContent = 'All Products';
            }
        }
        
        const countElement = document.querySelector('p.text-bodydark');
        if (countElement) {
            countElement.textContent = `Showing ${count} product${count !== 1 ? 's' : ''}`;
        }
    }
    
    updateURL(query) {
        const url = new URL(window.location);
        if (query) {
            url.searchParams.set('search', query);
        } else {
            url.searchParams.delete('search');
        }
        window.history.replaceState({}, '', url);
    }
    
    handleFocus(event, type) {
        const query = event.target.value.trim();
        // Only show dropdown for navigation searches, not products page search
        if ((type === 'desktop' || type === 'mobile') && query.length >= this.minSearchLength) {
            this.performDropdownSearch(query, type);
        }
        // Products search focuses but doesn't show dropdown
        if (type === 'products') {
            console.log('📄 [PRODUCTS-SEARCH] Focus event - no dropdown for products search');
        }
    }
    
    handleKeydown(event, type) {
        if (event.key === 'Enter') {
            event.preventDefault();
            const query = event.target.value.trim();
            
            if (type === 'desktop' || type === 'mobile') {
                // Navigation search - redirect to products page
                if (query) {
                    window.location.href = `${window.APP_CONFIG.baseUrl}/student/products?search=${encodeURIComponent(query)}`;
                } else {
                    window.location.href = `${window.APP_CONFIG.baseUrl}/student/products`;
                }
            } else if (type === 'products') {
                // Products page search - just trigger the search
                this.updateProductsPage(query);
            }
        } else if (event.key === 'Escape') {
            this.hideDropdown(type);
        }
    }
    
    handleBlur(event, type) {
        // Hide dropdown after a short delay to allow for clicks
        setTimeout(() => {
            this.hideDropdown(type);
        }, 150);
    }
    
    hideDropdown(type) {
        const dropdown = this.getDropdown(type);
        if (dropdown) {
            dropdown.classList.add('hidden');
        }
    }
    
    getDropdown(type) {
        if (type === 'desktop') return this.desktopDropdown;
        if (type === 'mobile') return this.mobileDropdown;
        if (type === 'products') return this.productsDropdown;
        return null;
    }
    
    bindGlobalEvents() {
        // Close dropdowns when clicking outside
        document.addEventListener('click', (event) => {
            const isSearchInput = event.target.closest('input[type="text"]') && 
                                  (event.target.id === 'desktop-search' || 
                                   event.target.id === 'product-search' ||
                                   event.target.closest('#mobile-search'));
            
            if (!isSearchInput) {
                this.hideDropdown('desktop');
                this.hideDropdown('mobile');
                this.hideDropdown('products');
            }
        });
        
        console.log('🌐 [GLOBAL-EVENTS] Global event listeners bound');
    }
}

// Global functions for product interactions
window.goToProduct = function(productId) {
    window.location.href = `${window.APP_CONFIG.baseUrl}/student/products/${productId}`;
};

window.clearSearch = function() {
    const inputs = ['desktop-search', 'product-search'];
    inputs.forEach(id => {
        const input = document.getElementById(id);
        if (input) input.value = '';
    });
    
    if (window.location.pathname.includes('/student/products')) {
        window.location.href = `${window.APP_CONFIG.baseUrl}/student/products`;
    }
};

// Initialize enhanced search when the script loads
console.log('🚀 [ENHANCED-SEARCH] Script loaded, creating EnhancedSearch instance...');
window.enhancedSearch = new EnhancedSearch();