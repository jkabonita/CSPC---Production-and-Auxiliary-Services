<?= $this->extend('layouts/admin/skydash_admin_layout') ?>

<?= $this->section('page_title') ?><?= $title ?><?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
<li class="breadcrumb-item"><a href="<?= base_url('admin/orders') ?>">Orders</a></li>
<li class="breadcrumb-item active">Order #<?= $order['order_number'] ?></li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php 
// Load photo helper for consistent photo handling
helper('photo');

// Helper function for student photo with enhanced fallback
function getStudentPhotoUrl($order) {
    // Create student data array for photo helper
    $student = [
        'id' => $order['student_id'] ?? null,
        'photo' => $order['student_photo'] ?? null,
        'google_photo' => $order['student_google_photo_url'] ?? null,
        'google_id' => $order['student_google_id'] ?? null,
        'name' => $order['student_name'] ?? '',
        'email' => $order['student_email'] ?? ''
    ];
    
    return getStudentPhoto($student);
}

// Helper function for product image fallback
function getProductImageUrl($productImage, $productName) {
    if (!empty($productImage)) {
        $imagePath = FCPATH . 'uploads/products/' . $productImage;
        if (file_exists($imagePath)) {
            return base_url('uploads/products/' . $productImage);
        }
    }
    
    // Return placeholder for product
    return base_url('placeholder.png');
}

// Helper function for status badge classes
function getStatusBadgeClass($status) {
    $classes = [
        'pending' => 'bg-warning text-dark',
        'confirmed' => 'bg-info',
        'ready' => 'bg-purple',
        'completed' => 'bg-success',
        'cancelled' => 'bg-danger'
    ];
    return $classes[$status] ?? 'bg-secondary';
}
?>

<!-- Order Details Header -->
<div class="row">
    <div class="col-md-12 grid-margin">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="card-title mb-0">Order Details - #<?= $order['order_number'] ?></h4>
                        <p class="text-muted mt-1">Complete order information and management</p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="<?= base_url('admin/orders') ?>" class="btn btn-outline-secondary btn-sm">
                            <i class="mdi mdi-arrow-left"></i> Back to Orders
                        </a>
                        <a href="<?= base_url('admin/orders/receipt/' . $order['id']) ?>" 
                           target="_blank"
                           class="btn btn-primary btn-sm">
                            <i class="mdi mdi-receipt"></i> View Receipt
                        </a>
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="window.print()">
                            <i class="mdi mdi-printer"></i> Print
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Order Content -->
<div class="row">
    <div class="col-md-12 grid-margin">
        <div class="card">
            <div class="card-body">
                <div class="container-fluid">
                    <!-- Student & Order Overview -->
                    <div class="row">
                        <!-- Student Information -->
                        <div class="col-lg-4 mb-4">
                            <div class="card h-100">
                                <div class="card-body text-center">
                                    <div class="mb-3">
                                        <img src="<?= getStudentPhotoUrl($order) ?>" 
                                             alt="<?= $order['student_name'] ?? 'Student' ?>" 
                                             class="rounded-circle border border-primary"
                                             style="width: 80px; height: 80px; object-fit: cover;"
                                             onerror="this.src='<?= generateAvatar($order['student_name'] ?? 'Student', $order['student_email'] ?? '') ?>';">
                                    </div>
                                    <h5 class="card-title mb-1"><?= $order['student_name'] ?? 'Unknown Student' ?></h5>
                                    <p class="text-muted mb-2"><?= $order['student_number'] ?? 'No Student ID' ?></p>
                                    <p class="text-primary mb-2"><?= $order['student_email'] ?? 'No Email' ?></p>
                                    <?php if (!empty($order['customer_phone']) || !empty($order['student_phone'])): ?>
                                        <p class="text-muted mb-0">📞 
                                            <?php if (!empty($order['customer_phone'])): ?>
                                                <?= $order['customer_phone'] ?> <small>(Order Phone)</small>
                                            <?php elseif (!empty($order['student_phone'])): ?>
                                                <?= $order['student_phone'] ?> <small>(Profile Phone)</small>
                                            <?php endif; ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Order Summary -->
                        <div class="col-lg-8 mb-4">
                            <div class="card h-100">
                                <div class="card-body">
                                    <h5 class="card-title mb-4">📋 Order Summary</h5>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label text-muted">Order Number</label>
                                            <div>
                                                <span class="badge bg-primary"><?= $order['order_number'] ?></span>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label text-muted">Status</label>
                                            <div>
                                                <span class="badge <?= getStatusBadgeClass($order['status']) ?>"><?= ucfirst($order['status']) ?></span>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label text-muted">Order Type</label>
                                            <div>
                                                <span class="badge <?= $order['order_type'] === 'buy_now' ? 'bg-info' : 'bg-primary' ?>">
                                                    <?= $order['order_type'] === 'buy_now' ? 'Buy Now' : 'Cart Order' ?>
                                                </span>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label text-muted">Total Amount</label>
                                            <div>
                                                <h4 class="text-success mb-0">₱<?= number_format($order['total_amount'], 2) ?></h4>
                                            </div>
                                        </div>
                                        
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label text-muted">Payment Method</label>
                                            <p class="mb-0"><?= ucwords(str_replace('_', ' ', $order['payment_method'] ?? 'cash_on_pickup')) ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Timeline Information -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title mb-4">📅 Timeline</h5>
                                    <div class="row">
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label text-muted">Created</label>
                                            <p class="mb-0"><?= $order['formatted_date'] ?? 'N/A' ?></p>
                                        </div>
                                        
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label text-muted">Last Updated</label>
                                            <p class="mb-0"><?= $order['formatted_updated'] ?? 'N/A' ?></p>
                                        </div>
                                        
                                        <?php if (!empty($order['cancelled_at'])): ?>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label text-muted">Cancelled</label>
                                            <p class="text-danger mb-0"><?= $order['formatted_cancelled'] ?></p>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if (!empty($order['qr_expires_at'])): ?>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label text-muted">QR Expires</label>
                                            <p class="<?= ($order['qr_expired'] ?? false) ? 'text-danger' : 'text-primary' ?> mb-0">
                                                <?= $order['formatted_qr_expires'] ?>
                                                <?= ($order['qr_expired'] ?? false) ? ' (Expired)' : '' ?>
                                            </p>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Additional Details -->
                    <?php if (!empty($order['pickup_location']) || !empty($order['special_instructions']) || !empty($order['cancellation_reason'])): ?>
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title mb-4">📝 Additional Details</h5>
                                    <div class="row">
                                        <?php if (!empty($order['pickup_location'])): ?>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label text-muted">📍 Pickup Location</label>
                                            <p class="mb-0"><?= ucwords(str_replace('_', ' ', $order['pickup_location'])) ?></p>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if (!empty($order['special_instructions'])): ?>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label text-muted">📝 Special Instructions</label>
                                            <p class="mb-0"><?= nl2br(htmlspecialchars($order['special_instructions'])) ?></p>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if (!empty($order['cancellation_reason'])): ?>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label text-muted">❌ Cancellation Reason</label>
                                            <p class="text-danger mb-0"><?= nl2br(htmlspecialchars($order['cancellation_reason'])) ?></p>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Order Items -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center mb-4">
                                        <h5 class="card-title mb-0">🛍️ Order Items</h5>
                                        <span class="badge bg-primary">
                                            <?= count($order['items']) ?> item<?= count($order['items']) !== 1 ? 's' : '' ?>
                                        </span>
                                    </div>
                                    
                                    <?php if (!empty($order['items'])): ?>
                                        <?php foreach ($order['items'] as $item): ?>
                                            <div class="row align-items-center mb-3 p-3 bg-light rounded">
                                                <div class="col-auto">
                                                    <img src="<?= getProductImageUrl($item['product_image'] ?? '', $item['product_name'] ?? '') ?>" 
                                                         alt="<?= $item['product_name'] ?? 'Product' ?>" 
                                                         class="rounded border"
                                                         style="width: 64px; height: 64px; object-fit: cover;"
                                                         onerror="this.src='<?= base_url('placeholder.png') ?>';">
                                                </div>
                                                
                                                <div class="col">
                                                    <h6 class="mb-1"><?= $item['product_name'] ?? 'Unknown Product' ?></h6>
                                                    <?php if (!empty($item['product_description'])): ?>
                                                        <p class="text-muted small mb-1"><?= substr($item['product_description'], 0, 80) ?><?= strlen($item['product_description']) > 80 ? '...' : '' ?></p>
                                                    <?php endif; ?>
                                                    <?php if (!empty($item['category_name'])): ?>
                                                        <span class="badge bg-secondary"><?= $item['category_name'] ?></span>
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
                                                            // Check format: either key-value pairs or array of objects
                                                            $isObjectArray = isset($variations[0]) && is_array($variations[0]);
                                                    ?>
                                                    <div class="mt-2">
                                                        <?php if ($isObjectArray): ?>
                                                            <?php foreach ($variations as $variation): ?>
                                                                <?php if (isset($variation['option_name'])): ?>
                                                                    <span class="badge bg-info me-1">
                                                                        <?php if (!empty($variation['variation_name'])): ?>
                                                                            <?= esc($variation['variation_name']) ?>: 
                                                                        <?php endif; ?>
                                                                        <strong><?= esc($variation['option_name']) ?></strong>
                                                                    </span>
                                                                <?php endif; ?>
                                                            <?php endforeach; ?>
                                                        <?php else: ?>
                                                            <?php foreach ($variations as $variationName => $optionName): ?>
                                                                <span class="badge bg-info me-1">
                                                                    <?= esc($variationName) ?>: <strong><?= esc($optionName) ?></strong>
                                                                </span>
                                                            <?php endforeach; ?>
                                                        <?php endif; ?>
                                                    </div>
                                                    <?php 
                                                        endif;
                                                    endif; 
                                                    ?>
                                                </div>
                                                
                                                <div class="col-auto text-end">
                                                    <p class="mb-1">Qty: <strong><?= $item['quantity'] ?></strong></p>
                                                    <p class="mb-1">Price: <strong>₱<?= number_format($item['price'], 2) ?></strong></p>
                                                    <p class="h6 text-success mb-0">₱<?= number_format($item['quantity'] * $item['price'], 2) ?></p>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                        
                                        <!-- Total -->
                                        <div class="border-top pt-3">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <h5 class="mb-0">Total Amount:</h5>
                                                <h4 class="text-success mb-0">₱<?= number_format($order['total_amount'], 2) ?></h4>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-center py-5">
                                            <i class="mdi mdi-package text-muted" style="font-size: 48px;"></i>
                                            <p class="text-muted mt-3">No items found in this order</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Admin Actions -->
                    <div class="row">
                        <div class="col-12">
                            <?php if ($order['status'] === 'completed'): ?>
                            <div class="card border-success">
                                <div class="card-body bg-light-success">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="text-success mb-1">✅ This order has been completed</h6>
                                            <p class="text-muted small mb-0">Order ID: <?= $order['id'] ?> | Completed: <?= $order['formatted_updated'] ?? 'N/A' ?></p>
                                        </div>
                                        <div class="d-flex gap-2">
                                            <a href="<?= base_url('admin/orders/receipt/' . $order['id']) ?>" 
                                               target="_blank"
                                               class="btn btn-primary btn-sm">
                                                <i class="mdi mdi-receipt"></i> View Receipt
                                            </a>
                                            <div class="text-success">
                                                <i class="mdi mdi-check-circle" style="font-size: 24px;"></i>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php elseif ($order['status'] === 'cancelled'): ?>
                            <div class="card border-danger">
                                <div class="card-body bg-light-danger">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="text-danger mb-1">❌ This order has been cancelled</h6>
                                            <p class="text-muted small mb-0">Order ID: <?= $order['id'] ?> | Cancelled: <?= $order['formatted_updated'] ?? 'N/A' ?></p>
                                        </div>
                                        <div class="d-flex gap-2">
                                            <button type="button" 
                                                    class="btn btn-warning btn-sm" 
                                                    onclick="updateOrderStatus(<?= $order['id'] ?>, 'pending')">
                                                <i class="mdi mdi-refresh"></i> Reactivate
                                            </button>
                                            <a href="<?= base_url('admin/orders/receipt/' . $order['id']) ?>" 
                                               target="_blank"
                                               class="btn btn-primary btn-sm">
                                                <i class="mdi mdi-receipt"></i> View Receipt
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <p class="text-muted mb-1">Order ID: <?= $order['id'] ?></p>
                                            <p class="text-muted mb-1">Last Updated: <?= $order['formatted_updated'] ?? 'N/A' ?></p>
                                            <p class="text-info small mb-0">💡 Orders can only be confirmed via QR Scanner when customer picks up</p>
                                        </div>
                                        <div class="d-flex gap-2">
                                            <?php if ($order['status'] === 'pending'): ?>
                                                <button type="button" 
                                                        class="btn btn-danger btn-sm" 
                                                        onclick="updateOrderStatus(<?= $order['id'] ?>, 'cancelled')">
                                                    <i class="mdi mdi-close"></i> Cancel Order
                                                </button>
                                            <?php endif; ?>
                                            
                                            <a href="<?= base_url('admin/orders/receipt/' . $order['id']) ?>" 
                                               target="_blank"
                                               class="btn btn-primary btn-sm">
                                                <i class="mdi mdi-receipt"></i> View Receipt
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script>
// Order management functions for direct view page
console.log('📦 Order View Page loaded');

// Function to handle status updates
function updateOrderStatus(orderId, newStatus) {
    if (!confirm(`Are you sure you want to change this order status to ${newStatus}?`)) {
        return;
    }
    
    fetch('<?= base_url('admin/orders/update-status') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': window.ADMIN_CONFIG?.csrfToken || ''
        },
        body: JSON.stringify({
            order_id: orderId,
            status: newStatus
        })
    })
    .then(response => response.json())
    .then(response => {
        if (response.success) {
            // Show success message
            showToast('Order status updated successfully!', 'success');
            // Reload page to show updated status
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            showToast('Error updating order status: ' + response.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error updating order status:', error);
        showToast('Error updating order status. Please try again.', 'error');
    });
}

// Function to show toast notifications
function showToast(message, type = 'info') {
    // Create toast element
    const toast = document.createElement('div');
    toast.className = `alert alert-${type === 'success' ? 'success' : 'danger'} alert-dismissible fade show`;
    toast.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    toast.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    `;
    
    document.body.appendChild(toast);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (toast.parentNode) {
            toast.parentNode.removeChild(toast);
        }
    }, 5000);
}

// Function to open receipt in new window
function openReceipt(orderId) {
    const receiptUrl = `<?= base_url('admin/orders/receipt/') ?>${orderId}`;
    window.open(receiptUrl, '_blank', 'width=800,height=900,scrollbars=yes,resizable=yes');
}

// Function to print the current page
function printPage() {
    window.print();
}

console.log('✅ Order View Page scripts loaded successfully');
</script>
<?= $this->endSection() ?>