<?php
// Generate student photo URL using the proper photo helper
$studentPhotoUrl = '';
if (!empty($order['student_id'])) {
    // Prepare student data for the photo helper
    $studentData = [
        'id' => $order['student_id'],
        'name' => $order['student_name'] ?? '',
        'email' => $order['email'] ?? '',
        'google_id' => $order['google_id'] ?? null,
        'profile_photo' => $order['profile_photo'] ?? null,
        'photo' => $order['photo'] ?? null,
        'google_photo' => $order['google_photo'] ?? null,
        'student_email' => $order['email'] ?? '',
        'student_name' => $order['student_name'] ?? ''
    ];
    
    // Use the proper photo helper function
    $studentPhotoUrl = getStudentPhoto($studentData);
}

// Generate initials for avatar fallback
$initials = 'U';
if (!empty($order['student_name'])) {
    $nameParts = explode(' ', trim($order['student_name']));
    if (count($nameParts) >= 2) {
        $initials = strtoupper(substr($nameParts[0], 0, 1) . substr(end($nameParts), 0, 1));
    } else {
        $initials = strtoupper(substr($order['student_name'], 0, 2));
    }
}
?>

<div class="row">
    <!-- Order Header -->
    <div class="col-12 mb-4">
        <div class="d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center">
                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" 
                     style="width: 48px; height: 48px; font-size: 18px; font-weight: bold;">
                    <i class="mdi mdi-receipt"></i>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <h4 class="mb-1 font-weight-bold"><?= $order['order_number'] ?? '#ORDER' . str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></h4>
                        <button type="button" 
                                class="btn btn-sm btn-outline-primary copy-btn" 
                                onclick="copyToClipboard('<?= $order['order_number'] ?? '#ORDER' . str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?>', this)"
                                title="Copy Order Number">
                            <i class="mdi mdi-content-copy"></i>
                        </button>
                    </div>
                    <p class="text-muted mb-0">Order Details</p>
                </div>
            </div>
            <div class="text-right">
                <?php
                $statusClass = [
                    'pending' => 'badge-warning',
                    'confirmed' => 'badge-info', 
                    'ready' => 'badge-primary',
                    'awaiting_or' => 'badge-warning',
                    'completed' => 'badge-success',
                    'cancelled' => 'badge-danger'
                ][$order['status']] ?? 'badge-secondary';
                
                $statusDisplay = $order['status'] === 'awaiting_or' ? 'AWAITING OR' : strtoupper($order['status'] ?? 'UNKNOWN');
                ?>
                <span class="badge <?= $statusClass ?> badge-lg px-3 py-2 font-size-12 font-weight-bold">
                    <?= $statusDisplay ?>
                </span>
                <div class="mt-2">
                    <small class="text-muted">
                        Created: <?= date('M j, Y g:i A', strtotime($order['created_at'])) ?>
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Customer Information -->
    <div class="col-md-6 mb-4">
        <div class="card h-100">
            <div class="card-header bg-light">
                <h6 class="card-title mb-0"><i class="mdi mdi-account me-2"></i>Customer Information</h6>
            </div>
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <?php if (!empty($studentPhotoUrl)): ?>
                        <img src="<?= esc($studentPhotoUrl) ?>" 
                             alt="<?= esc($order['student_name'] ?? 'Student') ?>" 
                             class="rounded-circle me-3"
                             style="width: 56px; height: 56px; object-fit: cover; border: 2px solid #dee2e6;">
                    <?php else: ?>
                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" 
                             style="width: 56px; height: 56px; font-size: 20px; font-weight: bold;">
                            <?= $initials ?>
                        </div>
                    <?php endif; ?>
                    
                    <div>
                        <h6 class="mb-1 font-weight-bold"><?= esc($order['student_name'] ?? 'Unknown Student') ?></h6>
                        <?php if (!empty($order['student_number'])): ?>
                            <p class="text-primary mb-0 font-weight-medium">ID: <?= esc($order['student_number']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="row g-3">
                    <?php if (!empty($order['email'])): ?>
                        <div class="col-12">
                            <div class="d-flex align-items-center">
                                <i class="mdi mdi-email text-muted me-2"></i>
                                <span class="text-muted small">Email:</span>
                                <span class="ms-2"><?= esc($order['email']) ?></span>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($order['customer_phone']) || !empty($order['contact_number'])): ?>
                        <div class="col-12">
                            <div class="d-flex align-items-center">
                                <i class="mdi mdi-phone text-muted me-2"></i>
                                <span class="text-muted small">Contact:</span>
                                <span class="ms-2">
                                    <?php if (!empty($order['customer_phone'])): ?>
                                        <?= esc($order['customer_phone']) ?> <small class="text-muted">(Order Phone)</small>
                                    <?php elseif (!empty($order['contact_number'])): ?>
                                        <?= esc($order['contact_number']) ?> <small class="text-muted">(Profile Phone)</small>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($order['course'])): ?>
                        <div class="col-12">
                            <div class="d-flex align-items-center">
                                <i class="mdi mdi-school text-muted me-2"></i>
                                <span class="text-muted small">Course:</span>
                                <span class="ms-2"><?= esc($order['course']) ?> 
                                    <?php if (!empty($order['year_level'])): ?>
                                        (Year <?= esc($order['year_level']) ?>)
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Order Summary -->
    <div class="col-md-6 mb-4">
        <div class="card h-100">
            <div class="card-header bg-light">
                <h6 class="card-title mb-0"><i class="mdi mdi-clipboard-text me-2"></i>Order Summary</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-6">
                        <div class="text-center p-3 bg-light rounded">
                            <h5 class="text-primary mb-1 font-weight-bold">₱<?= number_format($order['total_amount'] ?? 0, 2) ?></h5>
                            <p class="text-muted mb-0 small">Total Amount</p>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="text-center p-3 bg-light rounded">
                            <h5 class="text-info mb-1 font-weight-bold"><?= count($orderItems ?? []) ?></h5>
                            <p class="text-muted mb-0 small">Items</p>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="text-center p-3 bg-light rounded">
                            <h6 class="text-success mb-1 font-weight-bold"><?= strtoupper($order['payment_method'] ?? 'N/A') ?></h6>
                            <p class="text-muted mb-0 small">Payment</p>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="text-center p-3 bg-light rounded">
                            <h6 class="text-warning mb-1 font-weight-bold">
                                <?php
                                $qtyTotal = 0;
                                if (!empty($orderItems)) {
                                    foreach ($orderItems as $item) {
                                        $qtyTotal += $item['quantity'] ?? 0;
                                    }
                                }
                                echo $qtyTotal;
                                ?>
                            </h6>
                            <p class="text-muted mb-0 small">Quantity</p>
                        </div>
                    </div>
                </div>
                
                <hr class="my-3">
                
                <!-- Special Instructions -->
                <?php if (!empty($order['special_instructions'])): ?>
                    <div class="mb-3">
                        <div class="d-flex align-items-start">
                            <i class="mdi mdi-note-text text-muted me-2 mt-1"></i>
                            <div class="flex-grow-1">
                                <span class="text-muted small d-block">Special Instructions:</span>
                                <div class="mt-1 p-2 bg-light rounded">
                                    <?= nl2br(esc($order['special_instructions'])) ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <hr class="my-3">
                
                <div class="d-flex justify-content-between align-items-center">
                    <span class="text-muted small">Order Date:</span>
                    <span class="font-weight-medium"><?= date('M j, Y g:i A', strtotime($order['created_at'])) ?></span>
                </div>
                
                <?php if (!empty($order['admin_verified_at'])): ?>
                    <div class="d-flex justify-content-between align-items-center mt-2">
                        <span class="text-muted small">Completed Date:</span>
                        <span class="font-weight-medium text-success"><?= date('M j, Y g:i A', strtotime($order['admin_verified_at'])) ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Order Items -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <h6 class="card-title mb-0"><i class="mdi mdi-cart me-2"></i>Order Items</h6>
                <span class="badge badge-info"><?= count($orderItems ?? []) ?> item(s)</span>
            </div>
            <div class="card-body">
                <?php if (!empty($orderItems)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="bg-light">
                                <tr>
                                    <th style="width: 80px;">Image</th>
                                    <th>Product</th>
                                    <th style="width: 100px;" class="text-center">Qty</th>
                                    <th style="width: 120px;" class="text-right">Unit Price</th>
                                    <th style="width: 120px;" class="text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $subtotal = 0;
                                foreach ($orderItems as $item): 
                                    $itemTotal = ($item['quantity'] ?? 0) * ($item['price'] ?? 0);
                                    $subtotal += $itemTotal;
                                ?>
                                    <tr>
                                        <td>
                                            <?php if (!empty($item['image_url'])): ?>
                                                <img src="<?= base_url('uploads/products/' . $item['image_url']) ?>" 
                                                     alt="<?= esc($item['product_name']) ?>"
                                                     class="rounded"
                                                     style="width: 60px; height: 60px; object-fit: cover;"
                                                     onerror="this.src='<?= base_url('assets/images/productplaceholder.png') ?>'">
                                            <?php else: ?>
                                                <div class="bg-light rounded d-flex align-items-center justify-content-center" 
                                                     style="width: 60px; height: 60px;">
                                                    <i class="mdi mdi-package-variant text-muted"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div>
                                                <h6 class="mb-1 font-weight-bold"><?= esc($item['product_name'] ?? 'Unknown Product') ?></h6>
                                                <?php if (!empty($item['category_name'])): ?>
                                                    <span class="badge badge-light"><?= esc($item['category_name']) ?></span>
                                                <?php endif; ?>
                                                
                                                <?php 
                                                // Display variation information if available
                                                if (!empty($item['selected_variations'])): 
                                                    // Handle both string (JSON) and array formats
                                                    if (is_string($item['selected_variations'])) {
                                                        $variations = json_decode($item['selected_variations'], true);
                                                    } elseif (is_array($item['selected_variations'])) {
                                                        $variations = $item['selected_variations'];
                                                    } else {
                                                        $variations = [];
                                                    }
                                                    
                                                    if (!empty($variations) && is_array($variations)):
                                                        // Check format: either key-value pairs {"Size":"Small"} or array of objects [{"option_name":"Small"}]
                                                        $isObjectArray = isset($variations[0]) && is_array($variations[0]);
                                                ?>
                                                    <div class="mt-2">
                                                        <?php if ($isObjectArray): ?>
                                                            <?php 
                                                            // Format: [{"variation_id":6,"option_id":15,"option_name":"Small","variation_name":"Size"}]
                                                            foreach ($variations as $variation): 
                                                                if (isset($variation['option_name'])):
                                                                    // Try to get variation name from variation_name field or use generic label
                                                                    $varLabel = $variation['variation_name'] ?? '';
                                                            ?>
                                                                <span class="badge badge-info me-1" style="font-size: 11px;">
                                                                    <i class="mdi mdi-format-list-bulleted-type"></i>
                                                                    <?php if ($varLabel): ?>
                                                                        <?= esc($varLabel) ?>: 
                                                                    <?php endif; ?>
                                                                    <strong><?= esc($variation['option_name']) ?></strong>
                                                                </span>
                                                            <?php 
                                                                endif;
                                                            endforeach; 
                                                            ?>
                                                        <?php else: ?>
                                                            <?php 
                                                            // Format: {"Size":"Small","Color":"Red"}
                                                            foreach ($variations as $variationName => $optionName): 
                                                            ?>
                                                                <span class="badge badge-info me-1" style="font-size: 11px;">
                                                                    <i class="mdi mdi-format-list-bulleted-type"></i>
                                                                    <?= esc($variationName) ?>: <strong><?= esc($optionName) ?></strong>
                                                                </span>
                                                            <?php endforeach; ?>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php 
                                                    endif;
                                                endif; 
                                                ?>
                                                
                                                <?php if (!empty($item['description'])): ?>
                                                    <p class="text-muted small mb-0 mt-1"><?= esc(substr($item['description'], 0, 100)) ?><?= strlen($item['description']) > 100 ? '...' : '' ?></p>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge badge-primary badge-lg"><?= $item['quantity'] ?? 0 ?></span>
                                        </td>
                                        <td class="text-right font-weight-medium">
                                            ₱<?= number_format($item['price'] ?? 0, 2) ?>
                                        </td>
                                        <td class="text-right font-weight-bold">
                                            ₱<?= number_format($itemTotal, 2) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="bg-light">
                                <tr>
                                    <td colspan="4" class="text-right font-weight-bold">Subtotal:</td>
                                    <td class="text-right font-weight-bold">₱<?= number_format($subtotal, 2) ?></td>
                                </tr>
                                <tr class="table-active">
                                    <td colspan="4" class="text-right font-weight-bold h6">Total Amount:</td>
                                    <td class="text-right font-weight-bold h5 text-success">₱<?= number_format($order['total_amount'] ?? $subtotal, 2) ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <div class="bg-light rounded-circle d-flex align-items-center justify-content-center mb-3 mx-auto" style="width: 80px; height: 80px;">
                            <i class="mdi mdi-cart-off text-muted" style="font-size: 36px;"></i>
                        </div>
                        <?php if (($order['total_amount'] ?? 0) > 0): ?>
                            <p class="text-warning font-weight-bold mb-2">⚠️ Data Integrity Issue</p>
                            <p class="text-muted mb-1">This order has a total of ₱<?= number_format($order['total_amount'], 2) ?> but no items in the database.</p>
                            <p class="text-muted small">Order items may have been deleted or not properly saved during order creation.</p>
                        <?php else: ?>
                            <p class="text-muted">No items found for this order</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Order Actions -->
<?php if ($order['status'] === 'pending'): ?>
    <div class="row mt-4">
        <div class="col-12">
            <div class="card border-warning">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h6 class="text-warning mb-1"><i class="mdi mdi-clock-outline me-2"></i>Order Actions</h6>
                            <p class="text-muted mb-0 small">This order is pending and requires confirmation.</p>
                        </div>
                        <div class="btn-group" role="group">
                            <button type="button" 
                                    class="btn btn-primary btn-lg" 
                                    onclick="updateOrderStatusFromModal(<?= $order['id'] ?>, 'confirmed')"
                                    title="Confirm Order">
                                <i class="mdi mdi-check-circle me-2"></i>Confirm Order
                            </button>
                            <button type="button" 
                                    class="btn btn-danger btn-lg" 
                                    onclick="updateOrderStatusFromModal(<?= $order['id'] ?>, 'cancelled')"
                                    title="Cancel Order">
                                <i class="mdi mdi-cancel me-2"></i>Cancel Order
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php elseif ($order['status'] === 'confirmed'): ?>
    <div class="row mt-4">
        <div class="col-12">
            <div class="card border-info">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h6 class="text-info mb-1"><i class="mdi mdi-clipboard-check-outline me-2"></i>Order Confirmed</h6>
                            <p class="text-muted mb-0 small">Order has been confirmed. Mark as ready when prepared.</p>
                        </div>
                        <div class="btn-group" role="group">
                            <button type="button" 
                                    class="btn btn-success btn-lg" 
                                    onclick="updateOrderStatusFromModal(<?= $order['id'] ?>, 'ready')"
                                    title="Mark as Ready for Pickup">
                                <i class="mdi mdi-package-check me-2"></i>Ready for Pickup
                            </button>
                            <button type="button" 
                                    class="btn btn-danger btn-lg" 
                                    onclick="updateOrderStatusFromModal(<?= $order['id'] ?>, 'cancelled')"
                                    title="Cancel Order">
                                <i class="mdi mdi-cancel me-2"></i>Cancel Order
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php elseif ($order['status'] === 'ready'): ?>
    <div class="row mt-4">
        <div class="col-12">
            <div class="card border-success">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h6 class="text-success mb-1"><i class="mdi mdi-package-variant-closed me-2"></i>Ready for Pickup</h6>
                            <p class="text-muted mb-0 small">Order is ready - can be scanned and submitted to cashier for OR entry</p>
                        </div>
                        <div class="btn-group" role="group">
                           
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php elseif ($order['status'] === 'awaiting_or'): ?>
    <div class="row mt-4">
        <div class="col-12">
            <div class="card border-warning">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h6 class="text-warning mb-1"><i class="mdi mdi-clock-outline me-2"></i>Awaiting OR Number</h6>
                            <p class="text-muted mb-0 small">Order has been submitted to cashier for OR number entry and payment processing</p>
                        </div>
                        <div>
                            <span class="badge badge-warning badge-lg">Processing Payment</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php elseif ($order['status'] === 'completed'): ?>
    <div class="row mt-4">
        <div class="col-12">
            <div class="alert alert-success d-flex align-items-center" role="alert">
                <i class="mdi mdi-check-circle me-3" style="font-size: 1.5rem;"></i>
                <div>
                    <h6 class="mb-1">Order Completed</h6>
                    <p class="mb-0 small">This order has been successfully completed and picked up.</p>
                </div>
            </div>
        </div>
    </div>
<?php elseif ($order['status'] === 'cancelled'): ?>
    <div class="row mt-4">
        <div class="col-12">
            <div class="alert alert-danger d-flex align-items-center" role="alert">
                <i class="mdi mdi-cancel me-3" style="font-size: 1.5rem;"></i>
                <div>
                    <h6 class="mb-1">Order Cancelled</h6>
                    <p class="mb-0 small">This order has been cancelled.</p>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
// Function to update order status from modal
function updateOrderStatusFromModal(orderId, newStatus) {
    console.log('🔵 [DEBUG] updateOrderStatusFromModal called');
    console.log('🔵 [DEBUG] Order ID:', orderId);
    console.log('🔵 [DEBUG] New Status:', newStatus);
    
    const statusMessages = {
        'confirmed': 'confirm',
        'ready': 'mark as ready for pickup',
        'completed': 'complete',
        'cancelled': 'cancel'
    };
    
    const actionText = statusMessages[newStatus] || newStatus;
    console.log('🔵 [DEBUG] Action Text:', actionText);
    
    if (!confirm(`Are you sure you want to ${actionText} this order?`)) {
        console.log('🔵 [DEBUG] User cancelled confirmation dialog');
        return;
    }
    
    console.log('🔵 [DEBUG] User confirmed, proceeding with update');
    
    const loadingText = `${actionText.charAt(0).toUpperCase() + actionText.slice(1)}ing order...`;
    showToast(loadingText, 'info');
    
    const url = '<?= base_url('admin/orders/updateOrderStatus') ?>';
    console.log('🔵 [DEBUG] Fetch URL:', url);
    
    const requestBody = {
        order_id: orderId,
        status: newStatus,
        send_notification: true
    };
    console.log('🔵 [DEBUG] Request Body:', JSON.stringify(requestBody, null, 2));
    
    fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(requestBody)
    })
    .then(response => {
        console.log('🔵 [DEBUG] Response Status:', response.status);
        console.log('🔵 [DEBUG] Response OK:', response.ok);
        if (!response.ok) {
            console.error('❌ [DEBUG] HTTP Error:', response.status, response.statusText);
        }
        return response.json();
    })
    .then(data => {
        console.log('🔵 [DEBUG] Response Data:', JSON.stringify(data, null, 2));
        if (data.success) {
            console.log('✅ [DEBUG] Update successful!');
            const successMessage = data.message || `Order ${newStatus} successfully!`;
            showToast(successMessage, 'success');
            
            // Show notification status if provided
            if (data.notification_sent) {
                setTimeout(() => {
                    showToast('Student has been notified of the status change', 'info');
                }, 1000);
            }
            
            // Close the modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('orderDetailModal'));
            if (modal) {
                modal.hide();
            }
            
            // Refresh the orders data
            // First try window.refreshData() - this is the main refresh function for the table
            if (typeof window.refreshData === 'function') {
                window.refreshData();
            }
            // Fallback: try window.ordersManager.refreshData()
            else if (window.ordersManager && typeof window.ordersManager.refreshData === 'function') {
                window.ordersManager.refreshData();
            }
            // Last resort: reload page
            else {
                console.log('Reloading page to refresh data...');
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            }
        } else {
            console.error('❌ [DEBUG] Update failed:', data.message);
            showToast(data.message || `Failed to ${actionText} order`, 'error');
        }
    })
    .catch(error => {
        console.error('❌ [DEBUG] Fetch error:', error);
        console.error('❌ [DEBUG] Error details:', {
            name: error.name,
            message: error.message,
            stack: error.stack
        });
        showToast(`Error ${actionText}ing order. Please try again.`, 'error');
    });
}

// Toast notification function (if not already defined)
if (typeof showToast === 'undefined') {
    function showToast(message, type = 'info') {
        // Create toast if it doesn't exist
        let toastContainer = document.getElementById('toast-container');
        if (!toastContainer) {
            toastContainer = document.createElement('div');
            toastContainer.id = 'toast-container';
            toastContainer.className = 'position-fixed top-0 end-0 p-3';
            toastContainer.style.zIndex = '9999';
            document.body.appendChild(toastContainer);
        }
        
        const toastId = 'toast-' + Date.now();
        const bgClass = type === 'success' ? 'bg-success' : type === 'error' ? 'bg-danger' : 'bg-info';
        
        const toastHtml = `
            <div class="toast ${bgClass} text-white" id="${toastId}" role="alert">
                <div class="toast-header ${bgClass} text-white border-0">
                    <i class="mdi mdi-${type === 'success' ? 'check-circle' : type === 'error' ? 'alert-circle' : 'information'} me-2"></i>
                    <strong class="me-auto">${type === 'success' ? 'Success' : type === 'error' ? 'Error' : 'Info'}</strong>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
                </div>
                <div class="toast-body">${message}</div>
            </div>
        `;
        
        toastContainer.insertAdjacentHTML('beforeend', toastHtml);
        
        const toastElement = document.getElementById(toastId);
        const toast = new bootstrap.Toast(toastElement);
        toast.show();
        
        // Remove toast after it's hidden
        toastElement.addEventListener('hidden.bs.toast', function() {
            toastElement.remove();
        });
    }
}

// Copy to clipboard function with visual feedback
if (typeof copyToClipboard === 'undefined') {
    function copyToClipboard(text, button) {
        navigator.clipboard.writeText(text).then(() => {
            // Store original button content
            const originalHTML = button.innerHTML;
            
            // Show success feedback
            button.innerHTML = '<i class="mdi mdi-check"></i>';
            button.classList.remove('btn-outline-primary');
            button.classList.add('btn-success');
            
            // Show toast notification
            if (typeof showToast !== 'undefined') {
                showToast('Copied to clipboard: ' + text, 'success');
            }
            
            // Reset button after 2 seconds
            setTimeout(() => {
                button.innerHTML = originalHTML;
                button.classList.remove('btn-success');
                button.classList.add('btn-outline-primary');
            }, 2000);
        }).catch(err => {
            console.error('Failed to copy:', err);
            if (typeof showToast !== 'undefined') {
                showToast('Failed to copy to clipboard', 'error');
            }
        });
    }
}
</script>

<style>
.copy-btn {
    padding: 0.25rem 0.5rem;
    font-size: 0.875rem;
    transition: all 0.2s ease;
}

.copy-btn:hover {
    transform: scale(1.05);
}

.copy-btn i {
    font-size: 1rem;
}

.gap-2 {
    gap: 0.5rem !important;
}
</style>