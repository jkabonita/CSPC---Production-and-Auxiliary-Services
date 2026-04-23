<?= $this->extend('components/header') ?>

<?= $this->section('content') ?>
<!-- Cart Modal -->
<div id="cartModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
    <div class="card max-w-4xl w-full mx-4 max-h-[90vh] overflow-hidden">
        <div class="card-header">
            <div class="flex items-center justify-between">
                <h3 class="card-title">Shopping Cart</h3>
                <button onclick="closeCartModal()" class="btn btn-ghost btn-sm btn-icon">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        
        <div class="card-content overflow-auto max-h-[70vh]">
            <div id="cartItemsContainer">
                <!-- Cart items will be loaded here -->
            </div>
        </div>
        
        <div class="card-footer border-t bg-muted/30">
            <div class="flex items-center justify-between w-full">
                <div class="text-lg font-bold text-foreground">
                    Total: <span id="cartModalTotal">₱0.00</span>
                </div>
                <div class="flex space-x-3">
                    <button onclick="closeCartModal()" class="btn btn-outline">
                        Continue Shopping
                    </button>
                    <button onclick="proceedToCheckout()" class="btn btn-primary" id="checkoutBtn">
                        <i class="fas fa-credit-card mr-2"></i>Proceed to Checkout
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Cart Button (Floating) -->
<?php if (session()->get('student_logged_in')): ?>
    <div id="quickCartButton" class="fixed bottom-6 right-6 z-40" style="display: none;">
        <button onclick="openCartModal()" class="btn btn-primary btn-lg rounded-full w-16 h-16 shadow-lg hover:shadow-xl transition-shadow">
            <div class="relative">
                <i class="fas fa-shopping-cart text-xl"></i>
                <span id="quickCartCount" class="absolute -top-2 -right-2 bg-white text-primary text-xs rounded-full px-1.5 py-0.5 min-w-[20px] text-center font-bold">0</span>
            </div>
        </button>
    </div>
<?php endif; ?>

<!-- Empty Cart State -->
<div id="emptyCartState" class="text-center py-12 hidden">
    <div class="w-16 h-16 bg-muted rounded-full flex items-center justify-center mx-auto mb-4">
        <i class="fas fa-shopping-cart text-2xl text-muted-foreground"></i>
    </div>
    <h3 class="text-lg font-medium text-foreground mb-2">Your cart is empty</h3>
    <p class="text-muted-foreground mb-4">Add some products to get started</p>
    <button onclick="closeCartModal()" class="btn btn-primary">
        <i class="fas fa-shopping-bag mr-2"></i>Continue Shopping
    </button>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    // Simple toast notification function
    function showToast(message, type = 'info') {
        console.log('[CART-MODAL] Toast:', message, type);
        
        // Try to use global toast function first
        if (typeof window.showToast === 'function') {
            window.showToast(message, type);
            return;
        }
        
        if (typeof ProdAxSys !== 'undefined' && ProdAxSys.showToast) {
            ProdAxSys.showToast(message, type);
            return;
        }
        
        // Fallback to console and alert
        if (type === 'error') {
            console.error('Cart Error:', message);
            alert('Error: ' + message);
        } else if (type === 'success') {
            console.log('Cart Success:', message);
        } else {
            console.log('Cart Info:', message);
        }
    }
    
    // Cart modal functions
    function openCartModal() {
        const modal = document.getElementById('cartModal');
        modal.classList.remove('hidden');
        loadCartItems();
    }
    
    function closeCartModal() {
        const modal = document.getElementById('cartModal');
        modal.classList.add('hidden');
    }
    
    function loadCartItems() {
        const container = document.getElementById('cartItemsContainer');
        const emptyState = document.getElementById('emptyCartState');
        
        container.innerHTML = '<div class="text-center py-8"><i class="fas fa-spinner fa-spin text-2xl text-primary"></i></div>';
        
        fetch('<?= base_url('api/cart') ?>')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data && data.data.items && data.data.items.length > 0) {
                container.innerHTML = '';
                emptyState.classList.add('hidden');
                
                data.data.items.forEach(item => {
                    const itemElement = createCartItemElement(item);
                    container.appendChild(itemElement);
                });
                
                updateCartModalTotal(data.data.total);
                document.getElementById('checkoutBtn').disabled = false;
            } else {
                container.innerHTML = '';
                container.appendChild(emptyState.cloneNode(true));
                emptyState.classList.remove('hidden');
                updateCartModalTotal(0);
                document.getElementById('checkoutBtn').disabled = true;
            }
        })
        .catch(error => {
            console.error('Error loading cart items:', error);
            container.innerHTML = '<div class="text-center py-8 text-red-500">Error loading cart items</div>';
        });
    }
    
    function createCartItemElement(item) {
        const div = document.createElement('div');
        div.className = 'flex items-center space-x-4 p-4 border border-border rounded-lg mb-3';
        div.innerHTML = `
            <img src="${item.image || '<?= base_url('assets/images/productplaceholder.png') ?>'}" 
                 alt="${item.name}" 
                 class="cart-item-image"
                 onerror="this.src='<?= base_url('assets/images/productplaceholder.png') ?>'">
            <div class="flex-1">
                <h4 class="font-medium text-foreground">${item.name}</h4>
                <p class="text-sm text-muted-foreground">${item.description}</p>
                <p class="text-lg font-bold text-primary">₱${parseFloat(item.price).toFixed(2)}</p>
            </div>
            <div class="flex items-center space-x-2">
                <button onclick="updateCartQuantity(${item.product_id}, ${item.quantity - 1})" 
                        class="btn btn-outline btn-sm btn-icon" ${item.quantity <= 1 ? 'disabled' : ''}>
                    <i class="fas fa-minus"></i>
                </button>
                <span class="w-12 text-center font-medium">${item.quantity}</span>
                <button onclick="updateCartQuantity(${item.product_id}, ${item.quantity + 1})" 
                        class="btn btn-outline btn-sm btn-icon">
                    <i class="fas fa-plus"></i>
                </button>
            </div>
            <div class="text-right">
                <p class="font-bold text-foreground">₱${(parseFloat(item.price) * parseInt(item.quantity)).toFixed(2)}</p>
                <button onclick="removeFromCart(${item.product_id})" 
                        class="btn btn-ghost btn-sm text-red-600 hover:text-red-700 mt-1">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        `;
        return div;
    }
    
    function updateCartQuantity(productId, newQuantity) {
        console.log('[CART-MODAL] updateCartQuantity called:', { productId, newQuantity });
        
        if (newQuantity < 1) {
            removeFromCart(productId);
            return;
        }
        
        // Find the item element and update UI immediately (optimistic update)
        const itemElements = document.querySelectorAll('#cartItemsContainer > div');
        let targetElement = null;
        let currentQuantityElement = null;
        let subtotalElement = null;
        let pricePerUnit = 0;
        
        itemElements.forEach(element => {
            const decrementBtn = element.querySelector('button[onclick*="updateCartQuantity(' + productId + ',"]');
            if (decrementBtn) {
                targetElement = element;
                currentQuantityElement = element.querySelector('.w-12.text-center.font-medium');
                subtotalElement = element.querySelector('.text-right .font-bold.text-foreground');
                
                // Extract price per unit from the displayed price
                const priceElement = element.querySelector('.text-lg.font-bold.text-primary');
                if (priceElement) {
                    const priceText = priceElement.textContent.replace('₱', '').replace(',', '');
                    pricePerUnit = parseFloat(priceText) || 0;
                }
            }
        });
        
        // Update UI immediately
        if (currentQuantityElement && subtotalElement && pricePerUnit > 0) {
            const oldQuantity = parseInt(currentQuantityElement.textContent);
            currentQuantityElement.textContent = newQuantity;
            const newSubtotal = pricePerUnit * newQuantity;
            subtotalElement.textContent = '₱' + newSubtotal.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            
            // Update button states and onclick attributes
            const decrementBtn = targetElement.querySelector('button[onclick*="updateCartQuantity(' + productId + ',"]');
            const incrementBtn = targetElement.querySelectorAll('button[onclick*="updateCartQuantity(' + productId + ',"]')[1];
            
            if (decrementBtn) {
                decrementBtn.setAttribute('onclick', `updateCartQuantity(${productId}, ${newQuantity - 1})`);
                if (newQuantity <= 1) {
                    decrementBtn.disabled = true;
                    decrementBtn.classList.add('opacity-50', 'cursor-not-allowed');
                } else {
                    decrementBtn.disabled = false;
                    decrementBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                }
            }
            
            if (incrementBtn) {
                incrementBtn.setAttribute('onclick', `updateCartQuantity(${productId}, ${newQuantity + 1})`);
            }
            
            // Recalculate and update total immediately
            updateCartTotalFromItems();
        }
        
        // Use the global cart system if available (background update)
        if (window.cartSystem && typeof window.cartSystem.updateQuantity === 'function') {
            console.log('[CART-MODAL] Using global cart system for quantity update');
            window.cartSystem.updateQuantity(productId, newQuantity)
                .then(data => {
                    if (data.success) {
                        // Update cart badge from server response
                        updateQuickCartButton();
                        
                        // Update modal total from server response if available
                        if (data.data && data.data.total) {
                            updateCartModalTotal(data.data.total);
                        }
                    } else {
                        // Revert UI changes on error and reload
                        showToast(data.message || 'Failed to update quantity', 'error');
                        loadCartItems();
                    }
                })
                .catch(error => {
                    console.error('Error updating quantity via global system:', error);
                    showToast('An error occurred', 'error');
                    loadCartItems();
                });
            return;
        }
        
        // Fallback to direct API call (background update)
        console.log('[CART-MODAL] Using direct API call for quantity update');
        fetch('<?= base_url('api/cart/update') ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                product_id: productId,
                quantity: newQuantity
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update cart badge from server response
                updateQuickCartButton();
                
                // Update modal total from server response if available
                if (data.data && data.data.total) {
                    updateCartModalTotal(data.data.total);
                }
            } else {
                // Revert UI changes on error and reload
                showToast(data.message || 'Failed to update quantity', 'error');
                loadCartItems();
            }
        })
        .catch(error => {
            console.error('Error updating cart:', error);
            showToast('An error occurred', 'error');
            loadCartItems();
        });
    }
    
    function removeFromCart(productId) {
        console.log('[CART-MODAL] removeFromCart called:', { productId });
        
        if (!confirm('Remove this item from cart?')) return;
        
        // Use the global cart system if available
        if (window.cartSystem && typeof window.cartSystem.removeFromCart === 'function') {
            console.log('[CART-MODAL] Using global cart system for item removal');
            window.cartSystem.removeFromCart(productId)
                .then(data => {
                    if (data.success) {
                        showToast('Item removed from cart', 'success');
                        loadCartItems();
                        updateQuickCartButton();
                    } else {
                        showToast(data.message || 'Failed to remove item', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error removing item via global system:', error);
                    showToast('An error occurred', 'error');
                });
            return;
        }
        
        // Fallback to direct API call
        console.log('[CART-MODAL] Using direct API call for item removal');
        fetch('<?= base_url('api/cart/remove') ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                product_id: productId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('Item removed from cart', 'success');
                loadCartItems();
                updateQuickCartButton();
            } else {
                showToast(data.message || 'Failed to remove item', 'error');
            }
        })
        .catch(error => {
            console.error('Error removing item:', error);
            showToast('An error occurred', 'error');
        });
    }
    
    function updateCartModalTotal(total) {
        const totalElement = document.getElementById('cartModalTotal');
        if (totalElement) {
            if (typeof ProdAxSys !== 'undefined' && ProdAxSys.formatCurrency) {
                totalElement.textContent = ProdAxSys.formatCurrency(total);
            } else {
                // Fallback formatting
                const formatted = parseFloat(total).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                totalElement.textContent = '₱' + formatted;
            }
        }
    }
    
    function updateCartTotalFromItems() {
        const itemElements = document.querySelectorAll('#cartItemsContainer > div');
        let total = 0;
        
        itemElements.forEach(element => {
            const subtotalElement = element.querySelector('.text-right .font-bold.text-foreground');
            if (subtotalElement) {
                const subtotalText = subtotalElement.textContent.replace('₱', '').replace(/,/g, '');
                const subtotal = parseFloat(subtotalText) || 0;
                total += subtotal;
            }
        });
        
        updateCartModalTotal(total);
        console.log('[CART-MODAL] Updated total from items:', total);
    }
    
    function updateQuickCartButton() {
        fetch('<?= base_url('api/cart') ?>')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const button = document.getElementById('quickCartButton');
                const count = document.getElementById('quickCartCount');
                
                const cartCount = data.data ? data.data.count : 0;
                
                if (cartCount > 0) {
                    button.style.display = 'block';
                    count.textContent = cartCount;
                } else {
                    button.style.display = 'none';
                }
            }
        })
        .catch(error => console.error('Error updating cart button:', error));
    }
    
    function proceedToCheckout() {
        window.location.href = '<?= base_url('checkout') ?>';
    }
    
    // Initialize cart button
    <?php if (session()->get('student_logged_in')): ?>
        updateQuickCartButton();
        // Auto-refresh every 30 seconds
        setInterval(updateQuickCartButton, 30000);
    <?php endif; ?>
    
    // Close modal when clicking outside
    document.getElementById('cartModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeCartModal();
        }
    });
    
    // Global cart functions for other pages
    window.openCartModal = openCartModal;
    window.updateQuickCartButton = updateQuickCartButton;
</script>
<?= $this->endSection() ?>