<!-- QR Scanner - Order Not Ready Modal -->
<div class="modal fade" id="qrNotReadyModal" tabindex="-1" aria-labelledby="qrNotReadyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title" id="qrNotReadyModalLabel">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Order Not Ready for Pickup
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body">
                <!-- Order Status Alert -->
                <div class="alert alert-warning" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-clock me-3 fa-2x"></i>
                        <div>
                            <h6 class="alert-heading mb-1">Order Status: <?= ucfirst($order['status']) ?></h6>
                            <p class="mb-0"><?= $status_message ?></p>
                        </div>
                    </div>
                </div>

                <!-- Order Details -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card border-0 bg-light">
                            <div class="card-header bg-primary text-white">
                                <h6 class="mb-0"><i class="fas fa-receipt me-2"></i>Order Information</h6>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm mb-0">
                                    <tr>
                                        <td><strong>Order #:</strong></td>
                                        <td><?= $order['order_number'] ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Order Date:</strong></td>
                                        <td><?= date('M j, Y g:i A', strtotime($order['created_at'])) ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Total Amount:</strong></td>
                                        <td><span class="badge bg-success">₱<?= number_format($order['total_amount'], 2) ?></span></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Payment:</strong></td>
                                        <td><?= ucfirst($order['payment_method']) ?></td>
                                    </tr>
                                    <?php if (!empty($order['pickup_location'])): ?>
                                    <tr>
                                        <td><strong>Pickup Location:</strong></td>
                                        <td><?= $order['pickup_location'] ?></td>
                                    </tr>
                                    <?php endif; ?>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card border-0 bg-light">
                            <div class="card-header bg-info text-white">
                                <h6 class="mb-0"><i class="fas fa-user me-2"></i>Customer Information</h6>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm mb-0">
                                    <tr>
                                        <td><strong>Name:</strong></td>
                                        <td><?= $order['student_name'] ?: 'N/A' ?></td>
                                    </tr>
                                    <?php if (!empty($order['student_id_number'])): ?>
                                    <tr>
                                        <td><strong>Student ID:</strong></td>
                                        <td><?= $order['student_id_number'] ?></td>
                                    </tr>
                                    <?php endif; ?>
                                    <tr>
                                        <td><strong>Email:</strong></td>
                                        <td><small><?= $order['student_email'] ?: 'N/A' ?></small></td>
                                    </tr>
                                    <?php if (!empty($order['customer_phone'])): ?>
                                    <tr>
                                        <td><strong>Phone:</strong></td>
                                        <td><?= $order['customer_phone'] ?></td>
                                    </tr>
                                    <?php endif; ?>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Order Items -->
                <div class="card mt-3 border-0 bg-light">
                    <div class="card-header bg-secondary text-white">
                        <h6 class="mb-0"><i class="fas fa-shopping-bag me-2"></i>Order Items</h6>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($order['items'])): ?>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>Quantity</th>
                                            <th>Unit Price</th>
                                            <th>Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($order['items'] as $item): ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <?php if (!empty($item['image'])): ?>
                                                        <img src="<?= base_url('uploads/products/' . $item['image']) ?>" 
                                                             alt="<?= esc($item['product_name']) ?>" 
                                                             class="me-2" 
                                                             style="width: 40px; height: 40px; object-fit: cover; border-radius: 4px;">
                                                    <?php endif; ?>
                                                    <span><?= esc($item['product_name'] ?: 'Unknown Product') ?></span>
                                                </div>
                                            </td>
                                            <td><span class="badge bg-primary"><?= $item['quantity'] ?></span></td>
                                            <td>₱<?= number_format($item['price'], 2) ?></td>
                                            <td><strong>₱<?= number_format($item['quantity'] * $item['price'], 2) ?></strong></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center text-muted py-3">
                                <i class="fas fa-inbox fa-2x mb-2"></i>
                                <p>No items found for this order</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Special Instructions -->
                <?php if (!empty($order['special_instructions'])): ?>
                <div class="alert alert-info mt-3">
                    <h6><i class="fas fa-sticky-note me-2"></i>Special Instructions:</h6>
                    <p class="mb-0"><?= nl2br(esc($order['special_instructions'])) ?></p>
                </div>
                <?php endif; ?>

                <!-- Status Timeline -->
                <div class="card mt-3 border-0 bg-light">
                    <div class="card-header bg-dark text-white">
                        <h6 class="mb-0"><i class="fas fa-history me-2"></i>Order Timeline</h6>
                    </div>
                    <div class="card-body">
                        <div class="timeline">
                            <div class="timeline-item <?= in_array($order['status'], ['pending', 'confirmed', 'ready', 'completed']) ? 'completed' : '' ?>">
                                <div class="timeline-marker bg-success"></div>
                                <div class="timeline-content">
                                    <h6 class="timeline-title">Order Placed</h6>
                                    <p class="timeline-description"><?= date('M j, Y g:i A', strtotime($order['created_at'])) ?></p>
                                </div>
                            </div>
                            
                            <div class="timeline-item <?= in_array($order['status'], ['confirmed', 'ready', 'completed']) ? 'completed' : ($order['status'] === 'pending' ? 'current' : '') ?>">
                                <div class="timeline-marker <?= in_array($order['status'], ['confirmed', 'ready', 'completed']) ? 'bg-success' : ($order['status'] === 'pending' ? 'bg-warning' : 'bg-secondary') ?>"></div>
                                <div class="timeline-content">
                                    <h6 class="timeline-title">Order Confirmed</h6>
                                    <p class="timeline-description">
                                        <?= $order['status'] === 'pending' ? 'Waiting for confirmation...' : 'Confirmed by admin' ?>
                                    </p>
                                </div>
                            </div>
                            
                            <div class="timeline-item <?= in_array($order['status'], ['ready', 'completed']) ? 'completed' : ($order['status'] === 'confirmed' ? 'current' : '') ?>">
                                <div class="timeline-marker <?= in_array($order['status'], ['ready', 'completed']) ? 'bg-success' : ($order['status'] === 'confirmed' ? 'bg-warning' : 'bg-secondary') ?>"></div>
                                <div class="timeline-content">
                                    <h6 class="timeline-title">Order Ready</h6>
                                    <p class="timeline-description">
                                        <?= $order['status'] === 'ready' || $order['status'] === 'completed' ? 'Ready for pickup!' : 'Being prepared...' ?>
                                    </p>
                                </div>
                            </div>
                            
                            <div class="timeline-item <?= $order['status'] === 'completed' ? 'completed' : '' ?>">
                                <div class="timeline-marker <?= $order['status'] === 'completed' ? 'bg-success' : 'bg-secondary' ?>"></div>
                                <div class="timeline-content">
                                    <h6 class="timeline-title">Order Completed</h6>
                                    <p class="timeline-description">
                                        <?= $order['status'] === 'completed' ? 'Order has been picked up' : 'Awaiting pickup...' ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <div class="d-flex justify-content-between w-100">
                    <div>
                        <?php if (isset($can_mark_ready) && $can_mark_ready): ?>
                            <button type="button" class="btn btn-success" id="markOrderReady" data-order-id="<?= $order['id'] ?>">
                                <i class="fas fa-check me-1"></i>Mark as Ready
                            </button>
                        <?php endif; ?>
                        <button type="button" class="btn btn-info" onclick="window.open('/admin/orders/view/<?= $order['id'] ?>', '_blank')">
                            <i class="fas fa-eye me-1"></i>View Full Details
                        </button>
                    </div>
                    <div>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i>Close
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Timeline CSS -->
<style>
.timeline {
    position: relative;
    padding-left: 30px;
}

.timeline::before {
    content: '';
    position: absolute;
    left: 15px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: #dee2e6;
}

.timeline-item {
    position: relative;
    margin-bottom: 20px;
}

.timeline-marker {
    position: absolute;
    left: -22px;
    top: 0;
    width: 14px;
    height: 14px;
    border-radius: 50%;
    border: 2px solid #fff;
    box-shadow: 0 0 0 2px #dee2e6;
}

.timeline-item.completed .timeline-marker {
    box-shadow: 0 0 0 2px #198754;
}

.timeline-item.current .timeline-marker {
    box-shadow: 0 0 0 2px #ffc107;
    animation: pulse 1.5s infinite;
}

@keyframes pulse {
    0% { box-shadow: 0 0 0 2px #ffc107, 0 0 0 4px rgba(255, 193, 7, 0.3); }
    50% { box-shadow: 0 0 0 2px #ffc107, 0 0 0 8px rgba(255, 193, 7, 0.1); }
    100% { box-shadow: 0 0 0 2px #ffc107, 0 0 0 4px rgba(255, 193, 7, 0.3); }
}

.timeline-title {
    font-size: 14px;
    margin-bottom: 4px;
    color: #495057;
}

.timeline-description {
    font-size: 12px;
    color: #6c757d;
    margin-bottom: 0;
}
</style>

<!-- Modal JavaScript -->
<script>
$(document).ready(function() {
    // Handle Mark as Ready button
    $('#markOrderReady').click(function() {
        const orderId = $(this).data('order-id');
        const button = $(this);
        
        // Confirm action
        if (!confirm('Are you sure you want to mark this order as ready for pickup?')) {
            return;
        }
        
        // Disable button and show loading
        button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Updating...');
        
        // Send AJAX request to update order status
        $.ajax({
            url: '/admin/orders/update-status',
            method: 'POST',
            data: {
                order_id: orderId,
                status: 'ready',
                send_notification: true
            },
            success: function(response) {
                if (response.success) {
                    // Show success message
                    toastr.success(response.message || 'Order marked as ready successfully!');
                    
                    // Close modal
                    $('#qrNotReadyModal').modal('hide');
                    
                    // Optionally reload the page or update the UI
                    if (typeof reloadOrdersTable === 'function') {
                        reloadOrdersTable();
                    }
                } else {
                    toastr.error(response.message || 'Failed to update order status');
                    button.prop('disabled', false).html('<i class="fas fa-check me-1"></i>Mark as Ready');
                }
            },
            error: function(xhr, status, error) {
                toastr.error('Error updating order status: ' + error);
                button.prop('disabled', false).html('<i class="fas fa-check me-1"></i>Mark as Ready');
            }
        });
    });
});
</script>