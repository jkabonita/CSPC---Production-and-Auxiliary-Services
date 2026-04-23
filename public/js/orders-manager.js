/**
 * Orders Management with CSRF Protection
 * Enhanced order cancellation with proper CSRF token handling
 */
class OrdersManager {
    constructor() {
        this.debug = true;
        this.init();
    }

    init() {
        this.log('Orders Manager initialized');
        this.bindEvents();
        this.loadOrdersData();
    }

    bindEvents() {
        // Cancel order button click
        $(document).on('click', '.cancel-order-btn', (e) => {
            e.preventDefault();
            const orderId = $(e.target).data('order-id');
            this.showCancelDialog(orderId);
        });

        // Cancel dialog confirm
        $(document).on('click', '#confirmCancelOrder', () => {
            this.processCancelOrder();
        });

        // Refresh orders button
        $(document).on('click', '.refresh-orders-btn', () => {
            this.loadOrdersData();
        });
    }

    async loadOrdersData() {
        this.log('Loading orders data...');
        
        try {
            // Use dynamic base URL instead of hardcoded path
            const baseUrl = window.ADMIN_CONFIG ? window.ADMIN_CONFIG.baseUrl : '';
            const url = baseUrl ? baseUrl.replace(/\/$/, '') + '/student/orders/data' : '/student/orders/data';
            
            const response = await fetch(url, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                credentials: 'same-origin'
            });

            if (response.ok) {
                const data = await response.json();
                this.log('Orders data loaded successfully', data);
                this.renderOrdersTable(data.orders || []);
            } else {
                this.log('Failed to load orders data', response.status);
                this.showError('Failed to load orders data');
            }
        } catch (error) {
            this.log('Error loading orders data', error);
            this.showError('Error loading orders: ' + error.message);
        }
    }

    renderOrdersTable(orders) {
        const tbody = $('#ordersTableBody');
        if (!tbody.length) {
            this.log('Orders table body not found');
            return;
        }

        tbody.empty();

        if (orders.length === 0) {
            tbody.append(`
                <tr>
                    <td colspan="8" class="text-center py-4 text-gray-500">
                        No orders found
                    </td>
                </tr>
            `);
            return;
        }

        orders.forEach(order => {
            const row = this.createOrderRow(order);
            tbody.append(row);
        });

        this.log(`Rendered ${orders.length} orders`);
    }

    createOrderRow(order) {
        const statusBadge = this.getStatusBadge(order.status);
        const qrStatus = this.getQRStatus(order);
        const actions = this.getOrderActions(order);
        
        return `
            <tr class="border-b hover:bg-gray-50">
                <td class="px-4 py-3 font-medium">${order.order_number}</td>
                <td class="px-4 py-3">₱${parseFloat(order.total_amount).toLocaleString()}</td>
                <td class="px-4 py-3">${statusBadge}</td>
                <td class="px-4 py-3">${this.formatDate(order.created_at)}</td>
                <td class="px-4 py-3">${order.pickup_location.replace('_', ' ').toUpperCase()}</td>
                <td class="px-4 py-3">${qrStatus}</td>
                <td class="px-4 py-3">${order.items_count || 0} items</td>
                <td class="px-4 py-3">${actions}</td>
            </tr>
        `;
    }

    getStatusBadge(status) {
        const badges = {
            'pending': '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Pending</span>',
            'confirmed': '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">Confirmed</span>',
            'ready': '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Ready</span>',
            'completed': '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Completed</span>',
            'cancelled': '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Cancelled</span>'
        };
        return badges[status] || '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">Unknown</span>';
    }

    getQRStatus(order) {
        if (order.status === 'cancelled') {
            return '<span class="text-red-600 text-sm">Not Available</span>';
        }
        
        if (order.qr_available === 'yes') {
            return '<span class="text-green-600 text-sm">Available</span>';
        } else if (order.status_type === 'expired') {
            return '<span class="text-red-600 text-sm">Expired</span>';
        } else {
            return '<span class="text-gray-600 text-sm">Not Available</span>';
        }
    }

    getOrderActions(order) {
        let actions = '';
        
        // View details button (always available)
        actions += `<button class="text-blue-600 hover:text-blue-800 mr-2 view-order-btn" data-order-id="${order.id}" title="View Details">
            <i class="fas fa-eye"></i>
        </button>`;
        
        // QR download button (only if QR is available)
        if (order.qr_available === 'yes' && order.status !== 'cancelled') {
            const baseUrl = window.ADMIN_CONFIG ? window.ADMIN_CONFIG.baseUrl : '';
            const qrUrl = baseUrl ? baseUrl.replace(/\/$/, '') + `/student/orders/qr/${order.id}` : `/student/orders/qr/${order.id}`;
            actions += `<a href="${qrUrl}" class="text-green-600 hover:text-green-800 mr-2" title="Download QR Code" target="_blank">
                <i class="fas fa-qrcode"></i>
            </a>`;
        }
        
        // Cancel button (only for pending orders)
        if (order.status === 'pending') {
            actions += `<button class="text-red-600 hover:text-red-800 cancel-order-btn" data-order-id="${order.id}" title="Cancel Order">
                <i class="fas fa-times"></i>
            </button>`;
        }
        
        return actions;
    }

    showCancelDialog(orderId) {
        const order = this.findOrderById(orderId);
        if (!order) {
            this.showError('Order not found');
            return;
        }

        // Create cancel dialog
        const dialogHtml = `
            <div id="cancelOrderModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
                <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                    <div class="mt-3 text-center">
                        <h3 class="text-lg font-medium text-gray-900">Cancel Order</h3>
                        <div class="mt-2 px-7 py-3">
                            <p class="text-sm text-gray-500">
                                Are you sure you want to cancel order <strong>${order.order_number}</strong>?
                            </p>
                            <div class="mt-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Reason (Optional):</label>
                                <textarea id="cancelReason" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" 
                                    placeholder="Please provide a reason for cancellation..." rows="3"></textarea>
                            </div>
                        </div>
                        <div class="items-center px-4 py-3">
                            <button id="confirmCancelOrder" data-order-id="${orderId}" 
                                class="px-4 py-2 bg-red-500 text-white text-base font-medium rounded-md w-24 mr-2 hover:bg-red-600 focus:outline-none focus:ring-2 focus:ring-red-300">
                                Cancel Order
                            </button>
                            <button id="closeCancelModal" 
                                class="px-4 py-2 bg-gray-500 text-white text-base font-medium rounded-md w-24 hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-gray-300">
                                Close
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        // Remove existing modal if any
        $('#cancelOrderModal').remove();
        
        // Add modal to page
        $('body').append(dialogHtml);

        // Bind close events
        $('#closeCancelModal, #cancelOrderModal').on('click', (e) => {
            if (e.target.id === 'closeCancelModal' || e.target.id === 'cancelOrderModal') {
                $('#cancelOrderModal').remove();
            }
        });
    }

    async processCancelOrder() {
        const orderId = $('#confirmCancelOrder').data('order-id');
        const reason = $('#cancelReason').val().trim();
        
        this.log(`Processing cancel order ${orderId} with reason: "${reason}"`);

        // Disable button and show loading
        const cancelBtn = $('#confirmCancelOrder');
        const originalText = cancelBtn.text();
        cancelBtn.prop('disabled', true).text('Cancelling...');

        try {
            // Use the CSRF handler to cancel the order
            const result = await window.csrfHandler.cancelOrder(orderId, reason);
            
            if (result.success) {
                this.log('Order cancelled successfully', result);
                this.showSuccess('Order cancelled successfully!');
                $('#cancelOrderModal').remove();
                
                // Reload orders data
                setTimeout(() => {
                    this.loadOrdersData();
                }, 1000);
            } else {
                this.log('Order cancellation failed', result);
                this.showError(result.error || 'Failed to cancel order');
                cancelBtn.prop('disabled', false).text(originalText);
            }
        } catch (error) {
            this.log('Order cancellation error', error);
            this.showError('Error cancelling order: ' + error.message);
            cancelBtn.prop('disabled', false).text(originalText);
        }
    }

    findOrderById(orderId) {
        // This would typically be stored from the last loadOrdersData call
        // For now, we'll make a simple implementation
        return { 
            id: orderId, 
            order_number: `ORD-${orderId}` 
        };
    }

    formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString() + ' ' + date.toLocaleTimeString();
    }

    showSuccess(message) {
        this.showNotification(message, 'success');
    }

    showError(message) {
        this.showNotification(message, 'error');
    }

    showNotification(message, type = 'info') {
        const bgColor = type === 'success' ? 'bg-green-500' : 'bg-red-500';
        const notification = `
            <div id="notification" class="fixed top-4 right-4 ${bgColor} text-white px-6 py-3 rounded-lg shadow-lg z-50">
                <div class="flex items-center">
                    <span>${message}</span>
                    <button class="ml-4 text-white hover:text-gray-200" onclick="$('#notification').remove()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        `;
        
        $('#notification').remove();
        $('body').append(notification);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            $('#notification').fadeOut(() => {
                $('#notification').remove();
            });
        }, 5000);
    }

    log(message, data = null) {
        if (this.debug) {
            console.log(`[OrdersManager] ${message}`, data || '');
        }
    }
}

// Initialize when document is ready
$(document).ready(() => {
    // Wait for CSRF handler to be available
    const initOrdersManager = () => {
        if (window.csrfHandler) {
            window.ordersManager = new OrdersManager();
        } else {
            setTimeout(initOrdersManager, 100);
        }
    };
    
    initOrdersManager();
});