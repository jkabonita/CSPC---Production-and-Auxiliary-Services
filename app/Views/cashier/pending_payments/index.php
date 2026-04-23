<?= $this->extend('cashier/layout') ?>

<?= $this->section('content') ?>
<div class="container-fluid py-4">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1">⏳ Pending Payments - OR Number Entry</h2>
            <p class="text-muted mb-0">Enter Official Receipt numbers for scanned orders and vehicle passes</p>
        </div>
        <div>
            <button class="btn btn-outline-primary" onclick="location.reload()">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card border-warning">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avatar-sm bg-warning-subtle text-warning rounded-3">
                                <i class="fas fa-shopping-cart fs-4"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h4 class="mb-1"><?= count($pending_orders) ?></h4>
                            <p class="text-muted mb-0">Pending Product Orders</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card border-info">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0">
                            <div class="avatar-sm bg-info-subtle text-info rounded-3">
                                <i class="fas fa-car fs-4"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h4 class="mb-1"><?= count($pending_vehicle_passes) ?></h4>
                            <p class="text-muted mb-0">Pending Vehicle Passes</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Search and Filter -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="<?= base_url('cashier/pending-payments') ?>">
                <div class="row g-3">
                    <div class="col-md-6">
                        <input type="text" name="search" class="form-control" 
                               placeholder="Search by order number, name, ID number, plate..." 
                               value="<?= esc($currentSearch) ?>">
                    </div>
                    <div class="col-md-4">
                        <select name="type" class="form-select">
                            <option value="all" <?= $currentType === 'all' ? 'selected' : '' ?>>All Types</option>
                            <option value="orders" <?= $currentType === 'orders' ? 'selected' : '' ?>>Product Orders Only</option>
                            <option value="vehicle_passes" <?= $currentType === 'vehicle_passes' ? 'selected' : '' ?>>Vehicle Passes Only</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Pending Product Orders -->
    <?php if ($currentType === 'all' || $currentType === 'orders'): ?>
    <div class="card mb-4">
        <div class="card-header bg-warning-subtle">
            <h5 class="mb-0"><i class="fas fa-shopping-cart"></i> Pending Product Orders (<?= count($pending_orders) ?>)</h5>
        </div>
        <div class="card-body p-0">
            <?php if (empty($pending_orders)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i>
                    <p class="mt-3 text-muted">No pending product orders. All caught up!</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Order #</th>
                                <th>Student Info</th>
                                <th>Products</th>
                                <th>Amount</th>
                                <th>Scanned At</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending_orders as $order): ?>
                            <tr>
                                <td>
                                    <strong><?= esc($order['order_number']) ?></strong>
                                    <br><small class="text-muted">ID: <?= $order['id'] ?></small>
                                </td>
                                <td>
                                    <div>
                                        <strong><?= esc($order['student_name'] ?? 'N/A') ?></strong>
                                        <br><small class="text-muted"><?= esc($order['cspc_id'] ?? 'N/A') ?></small>
                                        <br><small class="text-muted"><?= esc($order['student_email'] ?? '') ?></small>
                                    </div>
                                </td>
                                <td>
                                    <small><?= esc($order['products']) ?></small>
                                </td>
                                <td>
                                    <strong class="text-success">₱<?= number_format($order['total_amount'], 2) ?></strong>
                                </td>
                                <td>
                                    <small><?= date('M d, Y h:i A', strtotime($order['qr_scanned_at'])) ?></small>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-primary" 
                                            onclick="openORNumberModal('order', <?= $order['id'] ?>, '<?= esc($order['order_number']) ?>', <?= $order['total_amount'] ?>)">
                                        <i class="fas fa-receipt"></i> Input OR #
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Pending Vehicle Passes -->
    <?php if ($currentType === 'all' || $currentType === 'vehicle_passes'): ?>
    <div class="card">
        <div class="card-header bg-info-subtle">
            <h5 class="mb-0"><i class="fas fa-car"></i> Pending Vehicle Passes (<?= count($pending_vehicle_passes) ?>)</h5>
        </div>
        <div class="card-body p-0">
            <?php if (empty($pending_vehicle_passes)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i>
                    <p class="mt-3 text-muted">No pending vehicle passes. All caught up!</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Application #</th>
                                <th>Student Info</th>
                                <th>Vehicle Details</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Approved At</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending_vehicle_passes as $vp): ?>
                            <tr>
                                <td>
                                    <strong><?= esc($vp['application_number']) ?></strong>
                                    <br><small class="text-muted">ID: <?= $vp['id'] ?></small>
                                </td>
                                <td>
                                    <div>
                                        <strong><?= esc($vp['student_name'] ?? $vp['applicant_name'] ?? 'N/A') ?></strong>
                                        <br><small class="text-muted"><?= esc($vp['cspc_id'] ?? 'N/A') ?></small>
                                        <br><small class="text-muted"><?= esc($vp['student_email'] ?? '') ?></small>
                                    </div>
                                </td>
                                <td>
                                    <div>
                                        <strong><?= esc($vp['plate_number']) ?></strong>
                                        <br><small class="text-muted"><?= esc($vp['vehicle_make'] . ' ' . $vp['vehicle_model']) ?></small>
                                        <br><small class="text-muted"><?= esc($vp['vehicle_color']) ?></small>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?= ucfirst($vp['applicant_type']) ?></span>
                                </td>
                                <td>
                                    <strong class="text-success">₱<?= number_format($vp['price'], 2) ?></strong>
                                </td>
                                <td>
                                    <small><?= date('M d, Y h:i A', strtotime($vp['approved_at'])) ?></small>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-primary" 
                                            onclick="openORNumberModal('vehicle_pass', <?= $vp['id'] ?>, '<?= esc($vp['application_number']) ?>', <?= $vp['price'] ?>)">
                                        <i class="fas fa-receipt"></i> Input OR #
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- OR Number Input Modal -->
<div class="modal fade" id="orNumberModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-receipt"></i> Input Official Receipt Number
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="modalDetails" class="mb-3">
                    <!-- Details will be populated by JavaScript -->
                </div>
                <div class="mb-3">
                    <label for="orNumberInput" class="form-label">Official Receipt Number <span class="text-danger">*</span></label>
                    <input type="text" class="form-control form-control-lg" id="orNumberInput" 
                           placeholder="Enter OR number (e.g., 12345678)" required>
                    <small class="text-muted">Enter the official receipt number from the payment transaction</small>
                </div>
                <input type="hidden" id="itemType">
                <input type="hidden" id="itemId">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="submitORNumber()">
                    <i class="fas fa-check"></i> Submit OR Number
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let orModal = null;

document.addEventListener('DOMContentLoaded', function() {
    orModal = new bootstrap.Modal(document.getElementById('orNumberModal'));
});

function openORNumberModal(type, id, number, amount) {
    const detailsHtml = `
        <div class="alert alert-info">
            <h6 class="mb-2">${type === 'order' ? 'Order' : 'Vehicle Pass'} Details:</h6>
            <div><strong>Number:</strong> ${number}</div>
            <div><strong>Amount:</strong> <span class="text-success">₱${parseFloat(amount).toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span></div>
        </div>
    `;
    
    document.getElementById('modalDetails').innerHTML = detailsHtml;
    document.getElementById('itemType').value = type;
    document.getElementById('itemId').value = id;
    document.getElementById('orNumberInput').value = '';
    
    orModal.show();
    
    // Focus on input field
    setTimeout(() => {
        document.getElementById('orNumberInput').focus();
    }, 500);
}

function submitORNumber() {
    const type = document.getElementById('itemType').value;
    const id = document.getElementById('itemId').value;
    const orNumber = document.getElementById('orNumberInput').value.trim();
    
    if (!orNumber) {
        alert('Please enter an OR number');
        return;
    }
    
    const endpoint = type === 'order' 
        ? '<?= base_url('cashier/submit-order-or-number') ?>'
        : '<?= base_url('cashier/submit-vehicle-pass-or-number') ?>';
    
    const formData = new FormData();
    formData.append(type === 'order' ? 'order_id' : 'vehicle_pass_id', id);
    formData.append('or_number', orNumber);
    
    // Disable button
    event.target.disabled = true;
    event.target.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
    
    fetch(endpoint, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            orModal.hide();
            
            // Show payment completed modal with details
            showPaymentCompletedModal({
                type: type,
                orNumber: orNumber,
                orderNumber: document.getElementById('modalDetails').textContent.match(/Number:\s*(.+)/)?.[1]?.trim() || 'N/A',
                amount: document.getElementById('modalDetails').textContent.match(/₱([\d,]+\.\d{2})/)?.[1] || '0.00',
                completedAt: new Date().toLocaleString('en-PH', {
                    month: 'short',
                    day: 'numeric',
                    year: 'numeric',
                    hour: 'numeric',
                    minute: '2-digit',
                    hour12: true
                })
            });
            
            // Reload after modal is closed
            setTimeout(() => location.reload(), 5000); // Auto-reload after 5 seconds
        } else {
            alert('❌ Error: ' + data.message);
            event.target.disabled = false;
            event.target.innerHTML = '<i class="fas fa-check"></i> Submit OR Number';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('❌ Network error. Please try again.');
        event.target.disabled = false;
        event.target.innerHTML = '<i class="fas fa-check"></i> Submit OR Number';
    });
}

function showPaymentCompletedModal(data) {
    // Create modal HTML if it doesn't exist
    let completedModal = document.getElementById('paymentCompletedModal');
    if (!completedModal) {
        const modalHtml = `
        <div class="modal fade" id="paymentCompletedModal" tabindex="-1" data-bs-backdrop="static">
            <div class="modal-dialog modal-dialog-centered" style="max-width: 500px;">
                <div class="modal-content" style="border-radius: 16px; overflow: hidden; border: none; box-shadow: 0 10px 40px rgba(0,0,0,0.15);">
                    <!-- Success Header -->
                    <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 30px 20px; text-align: center;">
                        <div style="font-size: 4rem; margin-bottom: 15px; animation: bounceIn 0.6s;">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h3 style="margin-bottom: 10px; color: white; font-weight: 700;">Payment Completed!</h3>
                        <p style="margin-bottom: 0; color: rgba(255,255,255,0.95); font-size: 1.1rem;">
                            ${data.type === 'order' ? 'Order' : 'Vehicle Pass'} Successfully Processed
                        </p>
                    </div>

                    <!-- Payment Details -->
                    <div class="modal-body" style="padding: 30px;">
                        <div class="text-center mb-4">
                            <div class="alert alert-success" style="border-left: 4px solid #28a745; background: #d4edda;">
                                <div class="d-flex align-items-center justify-content-center">
                                    <i class="fas fa-receipt text-success me-3" style="font-size: 2rem;"></i>
                                    <div>
                                        <h5 class="mb-1"><strong>OR Number Recorded</strong></h5>
                                        <p class="mb-0" style="font-size: 1.3rem; font-weight: 700; color: #155724;">#${data.orNumber}</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row text-center mb-3">
                            <div class="col-6">
                                <div class="p-3 bg-light rounded">
                                    <small class="text-muted d-block mb-1">${data.type === 'order' ? 'Order Number' : 'Pass Number'}</small>
                                    <strong style="font-size: 1.1rem;">${data.orderNumber}</strong>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 bg-light rounded">
                                    <small class="text-muted d-block mb-1">Total Amount</small>
                                    <strong class="text-success" style="font-size: 1.1rem;">₱${data.amount}</strong>
                                </div>
                            </div>
                        </div>

                        <div class="p-3 bg-light rounded">
                            <small class="text-muted d-block mb-2"><i class="fas fa-clock me-1"></i> Completed At</small>
                            <strong>${data.completedAt}</strong>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="modal-footer" style="padding: 20px; background: #f8f9fa; border-top: 1px solid #dee2e6;">
                        <button type="button" class="btn btn-success w-100" onclick="closeCompletedModal()" style="padding: 12px; font-weight: 600; border-radius: 8px;">
                            <i class="fas fa-check me-2"></i>Done
                        </button>
                    </div>
                </div>
            </div>
        </div>
        `;
        document.body.insertAdjacentHTML('beforeend', modalHtml);
        completedModal = document.getElementById('paymentCompletedModal');
    } else {
        // Update existing modal with new data
        completedModal.querySelector('.modal-body p[style*="font-size: 1.3rem"]').textContent = '#' + data.orNumber;
        completedModal.querySelector('.row .col-6:first-child strong').textContent = data.orderNumber;
        completedModal.querySelector('.row .col-6:last-child strong').textContent = '₱' + data.amount;
        completedModal.querySelector('.p-3.bg-light.rounded strong').textContent = data.completedAt;
    }
    
    // Show the modal
    const bsModal = new bootstrap.Modal(completedModal);
    bsModal.show();
}

function closeCompletedModal() {
    const completedModal = bootstrap.Modal.getInstance(document.getElementById('paymentCompletedModal'));
    if (completedModal) {
        completedModal.hide();
    }
    location.reload(); // Reload immediately when user closes
}

// Allow Enter key to submit
document.getElementById('orNumberInput')?.addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        submitORNumber();
    }
});
</script>

<style>
.avatar-sm {
    width: 3rem;
    height: 3rem;
    display: flex;
    align-items: center;
    justify-content: center;
}

.bg-warning-subtle {
    background-color: #fff3cd !important;
}

.bg-info-subtle {
    background-color: #cff4fc !important;
}

@keyframes bounceIn {
    0% { transform: scale(0); opacity: 0; }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); opacity: 1; }
}

/* Responsive modal styles */
@media (max-width: 768px) {
    #paymentCompletedModal .modal-dialog {
        margin: 0.5rem;
        max-width: calc(100% - 1rem) !important;
    }
    
    #paymentCompletedModal .modal-body {
        padding: 20px !important;
    }
    
    #paymentCompletedModal h3 {
        font-size: 1.25rem !important;
    }
}

@media (max-width: 576px) {
    #paymentCompletedModal .modal-dialog {
        margin: 0.25rem;
        max-width: calc(100% - 0.5rem) !important;
    }
}
</style>

<?= $this->endSection() ?>
