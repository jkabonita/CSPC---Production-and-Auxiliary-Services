<?php
// Load product image helper
helper('ProductImage');
?>
<!-- Universal Pre-Orders Modal Content -->
<div class="bg-white rounded-lg shadow-xl max-w-lg w-full max-h-[90vh] overflow-hidden">
    <!-- Header -->
    <div class="bg-gradient-to-r from-orange-500 to-red-600 px-6 py-4 flex items-center justify-between">
        <div class="flex items-center space-x-3">
            <svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 24 24">
                <path d="M12 2L3.09 8.26L4 21h16l.91-12.74L12 2zm0 3.52L15.55 9H8.45L12 5.52zM6.76 11h10.48l-.6 8H7.36l-.6-8z"/>
            </svg>
            <h3 class="text-white font-bold text-lg">My Pre-Orders</h3>
            <?php if (isset($pre_orders_count) && $pre_orders_count > 0): ?>
                <span class="bg-white text-orange-600 text-sm px-3 py-1 rounded-full font-bold">
                    <?= $pre_orders_count ?>
                </span>
            <?php endif; ?>
        </div>
        <button onclick="closePreOrdersModal()" class="text-white hover:text-gray-200 transition-colors">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <!-- Content -->
    <div class="max-h-96 overflow-y-auto">
        <?php if (!empty($available_items)): ?>
            <!-- ✨ ENHANCED: Available Items Section with prominent call-to-action -->
            <div class="bg-gradient-to-r from-green-50 to-emerald-50 border border-green-200 rounded-lg p-4 mb-3">
                <div class="flex items-start space-x-3 mb-3">
                    <div class="flex-shrink-0">
                        <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center">
                            <svg class="w-6 h-6 text-green-600" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/>
                            </svg>
                        </div>
                    </div>
                    <div class="flex-1">
                        <div class="flex items-center justify-between">
                            <h4 class="text-lg font-bold text-green-800 flex items-center">
                                🎉 Great News! Your pre-ordered items are now available!
                            </h4>
                            <span class="bg-green-200 text-green-800 text-sm px-3 py-1 rounded-full font-bold animate-pulse">
                                <?= count($available_items) ?> Available
                            </span>
                        </div>
                        <p class="text-green-700 text-sm mt-1 mb-3">
                            <?php if (count($available_items) === 1): ?>
                                The item you pre-ordered is back in stock and ready to add to your cart!
                            <?php else: ?>
                                <?= count($available_items) ?> of your pre-ordered items are back in stock and ready to add to your cart!
                            <?php endif; ?>
                        </p>
                        
                        <!-- Available Items List with Enhanced UI -->
                        <div class="space-y-2">
                            <?php foreach ($available_items as $item): ?>
                                <div class="bg-white rounded-lg p-3 border border-green-200 hover:border-green-300 transition-colors">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center space-x-3">
                                            <img src="<?= getProductImageUrl($item['image']) ?>" 
                                                 alt="<?= esc($item['product_name']) ?>"
                                                 class="w-12 h-12 rounded-lg object-cover"
                                                 onerror="this.src='<?= base_url("images/branding/paxs-logo.png") ?>'">
                                            <div>
                                                <h5 class="font-medium text-gray-900"><?= esc($item['product_name']) ?></h5>
                                                <div class="flex items-center space-x-2 mt-1">
                                                    <span class="text-lg font-bold text-green-600">
                                                        ₱<?= number_format($item['price'], 2) ?>
                                                    </span>
                                                    <span class="text-sm text-green-600 bg-green-100 px-2 py-0.5 rounded">
                                                        <?= $item['stock'] ?> in stock
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        <button onclick="addToCartFromPreOrder(<?= $item['product_id'] ?>)" 
                                                class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors font-medium flex items-center space-x-2 shadow-md hover:shadow-lg transform hover:scale-105">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                                            </svg>
                                            <span>Add to Cart</span>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <?php if (count($available_items) > 3): ?>
                            <div class="mt-3 text-center">
                                <button onclick="loadPreOrdersModal()" 
                                        class="text-green-600 hover:text-green-800 text-sm font-medium underline">
                                    View all <?= count($available_items) ?> available items →
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if (empty($pre_order_items)): ?>
            <!-- Enhanced Empty State -->
            <div class="text-center py-12 px-6">
                <div class="w-20 h-20 bg-orange-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-10 h-10 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                    </svg>
                </div>
                <h4 class="text-xl font-bold text-gray-900 mb-2">No pre-orders yet</h4>
                <p class="text-gray-600 mb-6 leading-relaxed">
                    Pre-order out-of-stock items to get notified when they're back in stock. 
                    You'll be the first to know when your favorite products become available!
                </p>
                <div class="space-y-3">
                    <button onclick="closePreOrdersModal()" 
                            class="w-full bg-orange-500 text-white px-6 py-3 rounded-lg hover:bg-orange-600 transition-colors font-medium flex items-center justify-center space-x-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <span>Browse Products</span>
                    </button>
                    <p class="text-sm text-gray-500">
                        📞 You'll receive notifications when pre-ordered items are available
                    </p>
                </div>
            </div>
        <?php else: ?>
            <!-- Pre-Order Items -->
            <div class="divide-y divide-gray-100">
                <?php foreach ($pre_order_items as $item): ?>
                    <div class="pre-order-item p-4 hover:bg-gray-50" data-product-id="<?= $item['product_id'] ?>">
                        <div class="flex items-center space-x-3">
                            <!-- Product Image -->
                            <div class="flex-shrink-0">
                                <img src="<?= getProductImageUrl($item['image']) ?>" 
                                     alt="<?= esc($item['product_name']) ?>"
                                     class="w-12 h-12 rounded-lg object-cover"
                                     onerror="this.src='<?= base_url("images/branding/paxs-logo.png") ?>'">
                            </div>

                            <!-- Product Info -->
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between">
                                    <h4 class="text-sm font-medium text-gray-900 truncate">
                                        <?= esc($item['product_name']) ?>
                                    </h4>
                                    <button onclick="removeFromPreOrders(<?= $item['product_id'] ?>)" 
                                            class="text-gray-400 hover:text-red-500 transition-colors"
                                            title="Remove from pre-orders">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                    </button>
                                </div>
                                
                                <div class="flex items-center justify-between mt-1">
                                    <div class="flex items-center space-x-2">
                                        <span class="text-sm font-semibold text-gray-900">
                                            ₱<?= number_format($item['price'], 2) ?>
                                        </span>
                                    </div>
                                    
                                    <!-- Stock Status -->
                                    <?php if ($item['stock'] > 0): ?>
                                        <span class="inline-flex items-center text-xs bg-green-100 text-green-800 px-2 py-1 rounded-full">
                                            <div class="w-1.5 h-1.5 bg-green-400 rounded-full mr-1"></div>
                                            In Stock (<?= $item['stock'] ?>)
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center text-xs bg-orange-100 text-orange-800 px-2 py-1 rounded-full">
                                            <div class="w-1.5 h-1.5 bg-orange-400 rounded-full mr-1"></div>
                                            Out of Stock
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Action Buttons -->
                                <div class="flex items-center space-x-2 mt-3">
                                    <?php if ($item['stock'] > 0): ?>
                                        <a href="<?= base_url('student/products/' . $item['product_id']) ?>" 
                                           class="flex-1 bg-gray-100 text-gray-700 text-xs px-3 py-1.5 rounded-md hover:bg-gray-200 transition-colors text-center">
                                            View Details
                                        </a>
                                    <?php else: ?>
                                        <div class="flex-1 text-center">
                                            <span class="text-xs text-orange-600 font-medium">Pre-ordered</span>
                                            <?php if ($item['notify_when_available']): ?>
                                                <span class="text-xs text-gray-500 block">You'll be notified when available</span>
                                            <?php endif; ?>
                                        </div>
                                        <button onclick="togglePreOrderNotification(<?= $item['product_id'] ?>)" 
                                                class="text-xs <?= $item['notify_when_available'] ? 'text-blue-600' : 'text-gray-400' ?> hover:text-blue-800"
                                                title="<?= $item['notify_when_available'] ? 'Disable notifications' : 'Enable notifications' ?>">
                                            <svg class="w-4 h-4" fill="<?= $item['notify_when_available'] ? 'currentColor' : 'none' ?>" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                            </svg>
                                        </button>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="text-xs text-gray-400 mt-2">
                                    Pre-ordered <?= date('M j, Y', strtotime($item['created_at'])) ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Enhanced Footer -->
    <div class="bg-gray-50 px-6 py-4 border-t">
        <div class="flex items-center justify-between">
            <?php if (!empty($pre_order_items)): ?>
                <div class="flex items-center space-x-2 text-sm text-gray-600">
                    <svg class="w-4 h-4 text-orange-500" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 2L3.09 8.26L4 21h16l.91-12.74L12 2zm0 3.52L15.55 9H8.45L12 5.52zM6.76 11h10.48l-.6 8H7.36l-.6-8z"/>
                    </svg>
                    <span class="font-medium">
                        <?= count($pre_order_items) ?> item<?= count($pre_order_items) !== 1 ? 's' : '' ?> pre-ordered
                    </span>
                </div>
                <div class="text-sm text-gray-500">
                    🔔 You'll be notified when available
                </div>
            <?php else: ?>
                <a href="<?= base_url('student/products') ?>" 
                   onclick="closePreOrdersModal()"
                   class="flex-1 text-center text-sm text-blue-600 hover:text-blue-800 font-medium py-1 hover:bg-blue-50 rounded transition-colors">
                    🛒 Start Shopping →
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.pre-order-item {
    transition: all 0.3s ease-in-out;
}

.pre-order-item.removing {
    pointer-events: none;
    opacity: 0.5;
}

.pre-order-item:hover:not(.removing) {
    transform: translateX(2px);
    background-color: #f9fafb;
}

.pre-order-item img {
    transition: transform 0.2s ease-in-out;
}

.pre-order-item:hover:not(.removing) img {
    transform: scale(1.05);
}

/* Loading state for buttons */
.btn-loading {
    opacity: 0.6;
    pointer-events: none;
    position: relative;
}

.btn-loading::after {
    content: '';
    position: absolute;
    width: 16px;
    height: 16px;
    margin: auto;
    border: 2px solid transparent;
    border-top-color: currentColor;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
</style>

<script>
// Note: removeFromPreOrders is now defined globally in main_layout.php
// This ensures consistent behavior across all pages and modals

function updatePreOrderQuantity(productId, quantity) {
    if (!productId || quantity < 0) return;
    
    // Update UI immediately for better UX
    const quantitySpan = document.querySelector(`[data-quantity="${productId}"]`);
    if (quantitySpan) {
        quantitySpan.textContent = quantity;
    }
    
    // Update quantity badge
    const qtyBadge = document.querySelector(`[data-product-id="${productId}"] .text-blue-800`);
    if (qtyBadge) {
        qtyBadge.textContent = `Qty: ${quantity}`;
    }
    
    if (quantity === 0) {
        // Remove item if quantity is 0
        removeFromPreOrders(productId);
        return;
    }
    
    fetch('<?= base_url('student/pre-orders/update-quantity') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ 
            product_id: productId, 
            quantity: quantity 
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (window.Utils?.showToast) {
                window.Utils.showToast(data.message, 'success');
            }
            
            // Update pre-orders count if available
            if (data.pre_orders_count !== undefined) {
                updatePreOrdersCount();
            }
        } else {
            // Revert UI changes if failed
            if (quantitySpan) {
                // You might want to store original quantity or fetch it again
                location.reload(); // Simple solution for now
            }
            
            if (window.Utils?.showToast) {
                window.Utils.showToast(data.message || 'Failed to update quantity', 'error');
            }
        }
    })
    .catch(error => {
        console.error('Error updating quantity:', error);
        
        // Revert UI changes
        location.reload();
        
        if (window.Utils?.showToast) {
            window.Utils.showToast('Failed to update quantity', 'error');
        }
    });
}

function addToCartFromPreOrder(productId) {
    if (!productId) return;
    
    // Add visual feedback
    const button = event.target;
    const originalText = button.textContent;
    button.disabled = true;
    button.textContent = 'Adding...';
    
    // Use the correct API endpoint from routes
    fetch('<?= base_url('api/cart/add') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ 
            product_id: productId, 
            quantity: 1 
        })
    })
    .then(response => response.json())
    .then(data => {
        // Restore button state
        button.disabled = false;
        button.textContent = originalText;
        
        if (data.success) {
            if (window.Utils?.showToast) {
                window.Utils.showToast(data.message || 'Added to cart!', 'success');
            }
            
            // Update cart count if function exists
            if (typeof updateCartCount === 'function') {
                updateCartCount();
            } else if (data.cart_count !== undefined) {
                // Update cart count badge manually
                const cartBadges = document.querySelectorAll('.cart-count-badge, [data-cart-count]');
                cartBadges.forEach(badge => {
                    if (data.cart_count > 0) {
                        badge.textContent = data.cart_count;
                        badge.classList.remove('hidden');
                    }
                });
            }
            
            // Optionally remove from pre-orders after adding to cart
            setTimeout(() => {
                if (confirm('Item added to cart! Remove from pre-orders?')) {
                    removeFromPreOrders(productId);
                }
            }, 1000);
        } else {
            if (window.Utils?.showToast) {
                window.Utils.showToast(data.message || 'Failed to add to cart', 'error');
            }
        }
    })
    .catch(error => {
        console.error('Error adding to cart:', error);
        
        // Restore button state
        button.disabled = false;
        button.textContent = originalText;
        
        if (window.Utils?.showToast) {
            window.Utils.showToast('Failed to add to cart', 'error');
        }
    });
}

function togglePreOrderNotification(productId) {
    if (!productId) return;
    
    fetch('<?= base_url('student/pre-orders/toggle-notification') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({ product_id: productId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update notification icon
            const notificationBtn = document.querySelector(`[data-product-id="${productId}"] button[onclick*="togglePreOrderNotification"]`);
            if (notificationBtn) {
                const svg = notificationBtn.querySelector('svg');
                if (data.notify_when_available) {
                    svg.setAttribute('fill', 'currentColor');
                    notificationBtn.className = notificationBtn.className.replace('text-gray-400', 'text-blue-600');
                    notificationBtn.title = 'Disable notifications';
                } else {
                    svg.setAttribute('fill', 'none');
                    notificationBtn.className = notificationBtn.className.replace('text-blue-600', 'text-gray-400');
                    notificationBtn.title = 'Enable notifications';
                }
            }
            
            if (window.Utils?.showToast) {
                window.Utils.showToast(data.message, 'success');
            }
        } else {
            if (window.Utils?.showToast) {
                window.Utils.showToast(data.message || 'Failed to update notification preference', 'error');
            }
        }
    })
    .catch(error => {
        console.error('Error toggling notification:', error);
        if (window.Utils?.showToast) {
            window.Utils.showToast('Failed to update notification preference', 'error');
        }
    });
}

function updatePreOrdersCount() {
    fetch('<?= base_url('student/pre-orders/items') ?>')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update all pre-orders count badges
                const badges = document.querySelectorAll('.pre-orders-count-badge');
                badges.forEach(badge => {
                    if (data.pre_orders_count > 0) {
                        badge.textContent = data.pre_orders_count;
                        badge.classList.remove('hidden');
                    } else {
                        badge.classList.add('hidden');
                    }
                });
            }
        })
        .catch(error => {
            console.error('Error updating pre-orders count:', error);
        });
}

function updateProductPreOrderButton(productId, inPreOrders) {
    // Update pre-order buttons on the page
    const buttons = document.querySelectorAll(`[data-product-id="${productId}"] .pre-order-btn`);
    buttons.forEach(button => {
        if (inPreOrders) {
            button.textContent = 'Remove from Pre-Orders';
            button.className = button.className.replace('bg-orange-500', 'bg-gray-500');
            button.setAttribute('onclick', `removeFromPreOrders(${productId})`);
        } else {
            button.textContent = 'Pre-Order';
            button.className = button.className.replace('bg-gray-500', 'bg-orange-500');
            button.setAttribute('onclick', `addToPreOrders(${productId})`);
        }
    });
}
</script>