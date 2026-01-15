<!-- QR Order Cancelled Modal -->
<div class="modal fade" id="qrOrderCancelledModal" tabindex="-1" role="dialog" aria-labelledby="qrOrderCancelledModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content border-danger">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="qrOrderCancelledModalLabel">
                    <i class="mdi mdi-alert-circle-outline me-2"></i>
                    Order Automatically Cancelled
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <?php
                    // Safe date formatting helper - handles NULL values
                    $formatDate = function($dateValue, $format = 'M j, Y g:i A') {
                        if (empty($dateValue) || $dateValue === null) {
                            return 'Not available';
                        }
                        $timestamp = strtotime($dateValue);
                        return $timestamp ? date($format, $timestamp) : 'Invalid date';
                    };
                    
                    // Calculate hours expired safely
                    $hoursExpired = 0;
                    if (!empty($order['qr_expires_at'])) {
                        $expiryTimestamp = strtotime($order['qr_expires_at']);
                        if ($expiryTimestamp) {
                            $hoursExpired = max(0, round((time() - $expiryTimestamp) / 3600));
                        }
                    }
                    
                    // Safe values
                    $qrExpiresAt = $formatDate($order['qr_expires_at'] ?? null);
                    $cancelledAt = $formatDate($order['cancelled_at'] ?? null);
                    $createdAt = $formatDate($order['created_at'] ?? null);
                    $cancellationReason = !empty($order['cancellation_reason']) ? $order['cancellation_reason'] : 'QR Code Expired';
                ?>
                
                <div class="text-center mb-4">
                    <div class="mb-3">
                        <i class="mdi mdi-qrcode-remove text-danger" style="font-size: 4rem;"></i>
                    </div>
                    <h4 class="text-danger mb-3"><?= esc($order['order_number'] ?? 'N/A') ?></h4>
                    <div class="alert alert-warning border-left-warning" role="alert">
                        <div class="d-flex align-items-center">
                            <i class="mdi mdi-clock-alert-outline text-warning me-2" style="font-size: 1.5rem;"></i>
                            <div>
                                <h6 class="mb-1">QR Code Expired</h6>
                                <small class="text-muted">
                                    This order was automatically cancelled because its QR code expired on 
                                    <strong><?= $qrExpiresAt ?></strong>
                                    <?php if ($hoursExpired > 0): ?>
                                        (<?= $hoursExpired ?> hours ago)
                                    <?php endif; ?>
                                </small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Order Details Section -->
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header bg-light">
                        <h6 class="mb-0">
                            <i class="mdi mdi-information-outline me-2"></i>
                            Order Information
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-2">
                                    <small class="text-muted">Order Number:</small><br>
                                    <strong><?= esc($order['order_number'] ?? 'N/A') ?></strong>
                                </div>
                                <div class="mb-2">
                                    <small class="text-muted">Student Name:</small><br>
                                    <strong><?= esc($order['student_name'] ?? 'Unknown Student') ?></strong>
                                </div>
                                <div class="mb-2">
                                    <small class="text-muted">Total Amount:</small><br>
                                    <strong>₱<?= number_format($order['total_amount'] ?? 0, 2) ?></strong>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-2">
                                    <small class="text-muted">Status:</small><br>
                                    <span class="badge bg-danger">
                                        <i class="mdi mdi-cancel me-1"></i>
                                        Cancelled
                                    </span>
                                </div>
                                <div class="mb-2">
                                    <small class="text-muted">Cancelled At:</small><br>
                                    <strong><?= $cancelledAt ?></strong>
                                </div>
                                <div class="mb-2">
                                    <small class="text-muted">Cancellation Reason:</small><br>
                                    <span class="text-warning">
                                        <i class="mdi mdi-clock-remove-outline me-1"></i>
                                        <?= esc($cancellationReason) ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Timeline Section -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-light">
                        <h6 class="mb-0">
                            <i class="mdi mdi-timeline-clock-outline me-2"></i>
                            Order Timeline
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="timeline">
                            <div class="timeline-item">
                                <div class="timeline-marker bg-success"></div>
                                <div class="timeline-content">
                                    <h6 class="timeline-title">Order Created</h6>
                                    <p class="timeline-text text-muted">
                                        <?= $createdAt ?>
                                    </p>
                                </div>
                            </div>
                            <?php if (!empty($order['qr_expires_at'])): ?>
                            <div class="timeline-item">
                                <div class="timeline-marker bg-warning"></div>
                                <div class="timeline-content">
                                    <h6 class="timeline-title">QR Code Expired</h6>
                                    <p class="timeline-text text-muted">
                                        <?= $qrExpiresAt ?>
                                        <?php if ($hoursExpired > 0): ?>
                                            <br><small>(<?= $hoursExpired ?> hours ago)</small>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>
                            <?php endif; ?>
                            <div class="timeline-item">
                                <div class="timeline-marker bg-danger"></div>
                                <div class="timeline-content">
                                    <h6 class="timeline-title">Order Automatically Cancelled</h6>
                                    <p class="timeline-text text-muted">
                                        <?= $cancelledAt ?>
                                        <br><small>System automatically cancelled due to QR expiration</small>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

               
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="mdi mdi-close me-2"></i>
                    Close
                </button>
                <a href="<?= base_url('admin/orders') ?>" class="btn btn-primary">
                    <i class="mdi mdi-view-list me-2"></i>
                    View All Orders
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Custom Timeline CSS -->
<style>
.timeline {
    position: relative;
    padding-left: 20px;
}

.timeline::before {
    content: '';
    position: absolute;
    left: 10px;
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
    left: -15px;
    top: 0;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    border: 2px solid white;
    z-index: 1;
}

.timeline-content {
    margin-left: 10px;
}

.timeline-title {
    margin-bottom: 5px;
    font-size: 0.9rem;
    font-weight: 600;
}

.timeline-text {
    font-size: 0.8rem;
    margin: 0;
}

.border-left-warning {
    border-left: 4px solid #ffc107 !important;
}
</style>
