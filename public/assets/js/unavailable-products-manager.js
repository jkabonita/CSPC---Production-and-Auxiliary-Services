/**
 * ===============================================
 * UNAVAILABLE PRODUCTS UI ENHANCEMENT SCRIPT
 * ===============================================
 * JavaScript optimizations for better unavailable product handling
 */

// Enhanced Product Card Manager
class UnavailableProductsManager {
    constructor() {
        this.init();
    }
    
    init() {
        this.hideDebugElements();
        this.optimizeUnavailableCards();
        this.addAccessibilityFeatures();
        this.initializeProductSorting();
        
        console.log('🔧 [UNAVAILABLE-PRODUCTS] Manager initialized');
    }
    
    /**
     * Hide debug/test elements in production
     */
    hideDebugElements() {
        // Hide all test buttons unless in debug mode
        const testButtons = document.querySelectorAll('[data-test], .test-button, [class*="test"]');
        testButtons.forEach(button => {
            if (button.textContent.toLowerCase().includes('test') || 
                button.textContent.toLowerCase().includes('debug')) {
                button.style.display = 'none';
            }
        });
        
        // Remove debug-specific content
        const debugElements = document.querySelectorAll('[data-debug="true"]');
        debugElements.forEach(element => {
            element.remove();
        });
    }
    
    /**
     * Optimize unavailable product cards
     */
    optimizeUnavailableCards() {
        const unavailableCards = document.querySelectorAll('.product-card.unavailable');
        
        unavailableCards.forEach(card => {
            this.enhanceUnavailableCard(card);
        });
    }
    
    /**
     * Enhanced unavailable card functionality
     */
    enhanceUnavailableCard(card) {
        // Add enhanced hover effects
        card.addEventListener('mouseenter', () => {
            card.style.transform = 'translateY(-2px) scale(1.01)';
            card.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
        });
        
        card.addEventListener('mouseleave', () => {
            card.style.transform = 'translateY(0) scale(1)';
        });
        
        // Add click-to-pre-order functionality for the whole card
        card.addEventListener('click', (e) => {
            // Don't trigger if clicking on buttons or links
            if (e.target.closest('button') || e.target.closest('a')) {
                return;
            }
            
            const productId = this.extractProductId(card);
            if (productId) {
                this.showPreOrderModal(productId, card);
            }
        });
        
        // Add visual feedback for interaction
        card.style.cursor = 'pointer';
        card.title = 'Click to view pre-order options';
    }
    
    /**
     * Extract product ID from card
     */
    extractProductId(card) {
        const preOrderButton = card.querySelector('[onclick*="addToPreOrder"]');
        if (preOrderButton) {
            const onclickValue = preOrderButton.getAttribute('onclick');
            const match = onclickValue.match(/addToPreOrder\((\d+)\)/);
            return match ? match[1] : null;
        }
        return null;
    }
    
    /**
     * Show enhanced pre-order modal
     */
    showPreOrderModal(productId, card) {
        const productName = card.querySelector('.product-title')?.textContent || 'Product';
        const productPrice = card.querySelector('.product-price')?.textContent || 'Price not available';
        const productImage = card.querySelector('.product-image')?.src || '';
        
        // Create modal content
        const modalHTML = `
            <div id="preOrderModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
                <div class="bg-white rounded-3xl shadow-2xl max-w-md w-full overflow-hidden transform transition-all duration-300 scale-95">
                    <!-- Header -->
                    <div class="bg-gradient-to-r from-orange-500 to-amber-500 p-6 text-white">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xl font-bold">Pre-Order Product</h3>
                            <button onclick="closePreOrderModal()" class="p-2 hover:bg-white/20 rounded-lg transition-colors">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Content -->
                    <div class="p-6 space-y-4">
                        <!-- Product Info -->
                        <div class="flex items-center space-x-4">
                            <div class="w-16 h-16 bg-gray-100 rounded-lg overflow-hidden flex-shrink-0">
                                <img src="${productImage}" alt="${productName}" class="w-full h-full object-cover" onerror="this.src=((window.APP_CONFIG?.baseUrl || '').replace(/\/$/, '') + '/images/branding/paxs-logo.png')">
                            </div>
                            <div class="flex-1">
                                <h4 class="font-semibold text-gray-900">${productName}</h4>
                                <p class="text-gray-600">${productPrice}</p>
                            </div>
                        </div>
                        
                        <!-- Pre-order Information -->
                        <div class="bg-amber-50 border border-amber-200 rounded-lg p-4">
                            <div class="flex items-start space-x-3">
                                <svg class="w-5 h-5 text-amber-600 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <div>
                                    <h5 class="font-medium text-amber-800">What is Pre-Order?</h5>
                                    <p class="text-sm text-amber-700 mt-1">You'll be notified via email when this product becomes available. No payment required now.</p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Benefits -->
                        <div class="space-y-2">
                            <h5 class="font-medium text-gray-900">Pre-Order Benefits:</h5>
                            <ul class="space-y-1 text-sm text-gray-600">
                                <li class="flex items-center space-x-2">
                                    <svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                    <span>Priority notification when back in stock</span>
                                </li>
                                <li class="flex items-center space-x-2">
                                    <svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                    <span>Reserve your item before general availability</span>
                                </li>
                                <li class="flex items-center space-x-2">
                                    <svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                    <span>No payment required until purchase</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                    
                    <!-- Actions -->
                    <div class="px-6 pb-6 flex space-x-3">
                        <button onclick="closePreOrderModal()" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-800 py-3 px-4 rounded-xl font-semibold transition-colors">
                            Cancel
                        </button>
                        <button onclick="confirmPreOrder(${productId})" class="flex-1 bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white py-3 px-4 rounded-xl font-semibold transition-all transform hover:scale-[1.02]">
                            Confirm Pre-Order
                        </button>
                    </div>
                </div>
            </div>
        `;
        
        // Add modal to DOM
        document.body.insertAdjacentHTML('beforeend', modalHTML);
        
        // Animate modal in
        setTimeout(() => {
            const modal = document.getElementById('preOrderModal');
            const content = modal.querySelector('.bg-white');
            if (content) {
                content.style.transform = 'scale(1)';
            }
        }, 10);
    }
    
    /**
     * Add accessibility features
     */
    addAccessibilityFeatures() {
        const unavailableCards = document.querySelectorAll('.product-card.unavailable');
        
        unavailableCards.forEach(card => {
            // Add ARIA labels
            card.setAttribute('aria-label', 'Unavailable product - click to pre-order');
            card.setAttribute('role', 'button');
            card.setAttribute('tabindex', '0');
            
            // Add keyboard navigation
            card.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    card.click();
                }
            });
        });
    }
    
    /**
     * Initialize product sorting (available products first)
     */
    initializeProductSorting() {
        const productGrid = document.getElementById('productsGrid');
        if (!productGrid) return;
        
        const cards = Array.from(productGrid.children);
        
        // Sort cards: available first, unavailable last
        cards.sort((a, b) => {
            const aUnavailable = a.classList.contains('unavailable');
            const bUnavailable = b.classList.contains('unavailable');
            
            if (aUnavailable && !bUnavailable) return 1;
            if (!aUnavailable && bUnavailable) return -1;
            return 0;
        });
        
        // Re-append sorted cards
        cards.forEach(card => productGrid.appendChild(card));
    }
}

/**
 * Global functions for modal management
 */
window.closePreOrderModal = function() {
    const modal = document.getElementById('preOrderModal');
    if (modal) {
        const content = modal.querySelector('.bg-white');
        if (content) {
            content.style.transform = 'scale(0.95)';
        }
        setTimeout(() => {
            modal.remove();
        }, 300);
    }
};

window.confirmPreOrder = async function(productId) {
    const modal = document.getElementById('preOrderModal');
    const confirmButton = modal?.querySelector('button[onclick*="confirmPreOrder"]');
    
    if (confirmButton) {
        const originalText = confirmButton.innerHTML;
        confirmButton.innerHTML = `
            <svg class="w-5 h-5 animate-spin inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
            </svg>
            Processing...
        `;
        confirmButton.disabled = true;
    }
    
    try {
        // Use the existing addToPreOrder function
        await addToPreOrder(productId);
        
        // Close modal on success
        setTimeout(() => {
            window.closePreOrderModal();
        }, 1000);
        
    } catch (error) {
        console.error('Pre-order failed:', error);
        
        if (confirmButton) {
            confirmButton.innerHTML = originalText;
            confirmButton.disabled = false;
        }
    }
};

/**
 * Enhanced unavailable product styling
 */
function enhanceUnavailableProductStyling() {
    const style = document.createElement('style');
    style.textContent = `
        /* Enhanced unavailable product animations */
        .product-card.unavailable {
            position: relative;
            overflow: hidden;
        }
        
        .product-card.unavailable::after {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
            pointer-events: none;
        }
        
        .product-card.unavailable:hover::after {
            left: 100%;
        }
        
        /* Improved focus styles */
        .product-card.unavailable:focus {
            outline: 3px solid #f59e0b;
            outline-offset: 2px;
        }
        
        /* Modal animations */
        #preOrderModal {
            animation: modalFadeIn 0.3s ease-out;
        }
        
        @keyframes modalFadeIn {
            from {
                opacity: 0;
                backdrop-filter: blur(0px);
            }
            to {
                opacity: 1;
                backdrop-filter: blur(8px);
            }
        }
        
        /* Badge pulse animation */
        .temporarily-unavailable-badge,
        .unavailable-badge,
        .stock-warning {
            animation: badgePulse 2s ease-in-out infinite;
        }
        
        @keyframes badgePulse {
            0%, 100% {
                opacity: 1;
                transform: scale(1);
            }
            50% {
                opacity: 0.8;
                transform: scale(1.05);
            }
        }
        
        /* Responsive improvements */
        @media (max-width: 640px) {
            #preOrderModal .bg-white {
                margin: 20px;
                max-width: calc(100vw - 40px);
            }
        }
    `;
    
    document.head.appendChild(style);
}

/**
 * Initialize when DOM is ready
 */
document.addEventListener('DOMContentLoaded', function() {
    // Initialize the unavailable products manager
    new UnavailableProductsManager();
    
    // Enhance styling
    enhanceUnavailableProductStyling();
    
    // Close modal on escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('preOrderModal');
            if (modal) {
                window.closePreOrderModal();
            }
        }
    });
    
    console.log('✅ [UNAVAILABLE-PRODUCTS] All enhancements loaded');
});

// Export for global access
window.UnavailableProductsManager = UnavailableProductsManager;