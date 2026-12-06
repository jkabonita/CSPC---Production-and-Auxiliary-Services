<?= $this->extend('layouts/admin/skydash_admin_layout') ?>

<?= $this->section('page_styles') ?>
<style>
@media print {
    .no-print {
        display: none !important;
    }
    
    .print-container {
        padding: 0 !important;
        margin: 0 !important;
        box-shadow: none !important;
        border: none !important;
        max-width: none !important;
    }
    
    body {
        background: white !important;
        font-size: 11px !important;
        line-height: 1.3 !important;
        color: #000 !important;
    }
    
    .receipt-header {
        border-bottom: 2px solid #000 !important;
        margin-bottom: 15px !important;
        page-break-after: avoid !important;
    }
    
    .receipt-footer {
        border-top: 1px solid #000 !important;
        margin-top: 15px !important;
        padding-top: 10px !important;
        page-break-before: avoid !important;
    }
    
    .receipt-info {
        margin-bottom: 15px !important;
    }
    
    .items-table {
        margin-bottom: 15px !important;
    }
    
    .total-section {
        margin-bottom: 15px !important;
    }
}

.receipt-container {
    max-width: 900px;
    margin: 0 auto;
    background: white;
    padding: 40px;
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
    border: 1px solid #e5e7eb;
}

.receipt-header {
    text-align: center;
    border-bottom: 3px solid #3b82f6;
    padding-bottom: 25px;
    margin-bottom: 35px;
    background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
    margin: -40px -40px 35px -40px;
    padding: 30px 40px 25px 40px;
    border-radius: 12px 12px 0 0;
}

.company-logo {
    width: 90px;
    height: 90px;
    margin: 0 auto 20px;
    background: transparent;
    border-radius: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    color: white;
    box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
}

.receipt-info {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 40px;
    margin-bottom: 35px;
    padding: 25px;
    background: #f8fafc;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
}

.info-section h4 {
    color: #1e293b;
    font-size: 15px;
    font-weight: 700;
    margin-bottom: 15px;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    border-bottom: 2px solid #3b82f6;
    padding-bottom: 8px;
}

.info-section p {
    margin: 8px 0;
    color: #475569;
    font-size: 14px;
    line-height: 1.5;
}

.info-section p strong {
    color: #1e293b;
    font-weight: 600;
    min-width: 120px;
    display: inline-block;
}

.items-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 35px;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
}

.items-table th {
    background: linear-gradient(135deg, #1e293b, #334155);
    color: white;
    padding: 15px 12px;
    text-align: left;
    font-weight: 600;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.items-table td {
    padding: 15px 12px;
    border-bottom: 1px solid #e5e7eb;
    color: #475569;
    vertical-align: middle;
}

.items-table tbody tr:nth-child(even) {
    background: #f8fafc;
}

.items-table tbody tr:hover {
    background: #f1f5f9;
}

.items-table .item-image {
    width: 45px;
    height: 45px;
    object-fit: cover;
    border-radius: 6px;
    border: 1px solid #e2e8f0;
}

.total-section {
    background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 35px;
    border: 2px solid #e2e8f0;
}

.total-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
    font-size: 15px;
    align-items: center;
}

.total-row.final {
    border-top: 3px solid #3b82f6;
    padding-top: 15px;
    margin-top: 15px;
    font-weight: 700;
    font-size: 20px;
    color: #059669;
    background: white;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 0;
}

.receipt-footer {
    text-align: center;
    border-top: 2px solid #e5e7eb;
    padding-top: 25px;
    color: #6b7280;
    font-size: 13px;
    line-height: 1.6;
}

.status-badge {
    display: inline-block;
    padding: 6px 14px;
    border-radius: 25px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border: 2px solid currentColor;
}

.status-completed {
    background: #d1fae5;
    color: #065f46;
    border-color: #10b981;
}

.status-pending {
    background: #fef3c7;
    color: #92400e;
    border-color: #f59e0b;
}

.status-cancelled {
    background: #fee2e2;
    color: #991b1b;
    border-color: #ef4444;
}

.status-ready {
    background: #dbeafe;
    color: #1e40af;
    border-color: #3b82f6;
}

.print-buttons {
    text-align: center;
    margin-bottom: 30px;
    padding: 20px;
}

.btn-print {
    background: linear-gradient(135deg, #3b82f6, #1d4ed8);
    color: white;
    border: none;
    padding: 12px 24px;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    margin: 0 8px;
    transition: all 0.2s ease;
    box-shadow: 0 4px 6px rgba(59, 130, 246, 0.25);
}

.btn-print:hover {
    background: linear-gradient(135deg, #1d4ed8, #1e40af);
    transform: translateY(-1px);
    box-shadow: 0 6px 12px rgba(59, 130, 246, 0.35);
}

.btn-back {
    background: linear-gradient(135deg, #6b7280, #4b5563);
    color: white;
    border: none;
    padding: 12px 24px;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    margin: 0 8px;
    text-decoration: none;
    display: inline-block;
    transition: all 0.2s ease;
    box-shadow: 0 4px 6px rgba(107, 114, 128, 0.25);
}

.btn-back:hover {
    background: linear-gradient(135deg, #4b5563, #374151);
    color: white;
    text-decoration: none;
    transform: translateY(-1px);
    box-shadow: 0 6px 12px rgba(107, 114, 128, 0.35);
}

/* Special instructions styling */
.special-instructions {
    background: linear-gradient(135deg, #fef7cd, #fef3c7);
    border: 1px solid #f59e0b;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 25px;
    border-left: 4px solid #f59e0b;
}

.special-instructions h4 {
    margin: 0 0 10px 0;
    color: #92400e;
    font-size: 14px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.special-instructions p {
    margin: 0;
    color: #451a03;
    font-size: 14px;
    line-height: 1.5;
}
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="main-panel">
    <div class="content-wrapper">
        <div class="row">
            <div class="col-12">
                <!-- Print Buttons -->
                <div class="print-buttons no-print">
                    <button type="button" class="btn-print" onclick="window.print()">
                        <i class="fas fa-print me-2"></i>Print Receipt
                    </button>
                    <a href="<?= base_url('admin/orders') ?>" class="btn-back">
                        <i class="fas fa-arrow-left me-2"></i>Back to Orders
                    </a>
                </div>

                <!-- Receipt Container -->
                <div class="receipt-container print-container">
                    <!-- Header -->
                    <div class="receipt-header">
                        <div class="company-logo">
                            <img src="<?= base_url("images/branding/paxs-logo.png") ?>" alt="PAXS logo" width="90" height="90" style="width:90px;height:90px;object-fit:contain">
                        </div>
                        <h1 style="margin: 0; color: #111827; font-size: 28px; font-weight: 700;">ProdAxSys</h1>
                        <p style="margin: 5px 0 0 0; color: #6b7280; font-size: 14px;">Product Ordering System</p>
                        <p style="margin: 5px 0 0 0; color: #6b7280; font-size: 12px;">Official Receipt</p>
                    </div>

                    <!-- Receipt Info -->
                    <div class="receipt-info">
                        <div class="info-section">
                            <h4>Order Information</h4>
                            <p><strong>Receipt #:</strong> <?= $order['order_number'] ?></p>
                            <p><strong>Order ID:</strong> <?= $order['id'] ?></p>
                            <p><strong>Order Date:</strong> <?= $order['formatted_date'] ?></p>
                            <?php if (!empty($order['formatted_completed'])): ?>
                                <p><strong>Completed:</strong> <?= $order['formatted_completed'] ?></p>
                            <?php endif; ?>
                            <p><strong>Status:</strong> 
                                <span class="status-badge status-<?= $order['status'] ?>">
                                    <?= ucfirst($order['status']) ?>
                                </span>
                            </p>
                            <p><strong>Payment Method:</strong> <?= ucwords(str_replace('_', ' ', $order['payment_method'] ?? 'cash_on_pickup')) ?></p>
                        </div>
                        
                        <div class="info-section">
                            <h4>Customer Information</h4>
                            <p><strong>Name:</strong> <?= $order['student_name'] ?? 'N/A' ?></p>
                            <p><strong>Student ID:</strong> <?= $order['student_number'] ?? 'N/A' ?></p>
                            <p><strong>Email:</strong> <?= $order['student_email'] ?? 'N/A' ?></p>
                            <?php if (!empty($order['student_phone'])): ?>
                                <p><strong>Phone:</strong> <?= $order['student_phone'] ?></p>
                            <?php endif; ?>
                            <?php if (!empty($order['pickup_location'])): ?>
                                <p><strong>Pickup Location:</strong> <?= ucwords(str_replace('_', ' ', $order['pickup_location'])) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Items Table -->
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th style="width: 60px;">Image</th>
                                <th>Product</th>
                                <th style="width: 80px; text-align: center;">Qty</th>
                                <th style="width: 120px; text-align: right;">Unit Price</th>
                                <th style="width: 120px; text-align: right;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($order['items'])): ?>
                                <?php foreach ($order['items'] as $item): ?>
                                    <tr>
                                        <td>
                                            <?php
                                            $imagePath = '';
                                            if (!empty($item['product_image'])) {
                                                $fullPath = FCPATH . 'uploads/products/' . $item['product_image'];
                                                if (file_exists($fullPath)) {
                                                    $imagePath = base_url('uploads/products/' . $item['product_image']);
                                                }
                                            }
                                            if (empty($imagePath)) {
                                                $imagePath = base_url('placeholder.png');
                                            }
                                            ?>
                                            <img src="<?= $imagePath ?>" alt="<?= htmlspecialchars($item['product_name'] ?? 'Product') ?>" class="item-image">
                                        </td>
                                        <td>
                                            <strong><?= htmlspecialchars($item['product_name'] ?? 'Unknown Product') ?></strong>
                                            <?php if (!empty($item['category_name'])): ?>
                                                <br><small style="color: #9ca3af;"><?= htmlspecialchars($item['category_name']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align: center;"><?= $item['quantity'] ?></td>
                                        <td style="text-align: right;">₱<?= number_format($item['price'], 2) ?></td>
                                        <td style="text-align: right; font-weight: 600;">₱<?= number_format($item['quantity'] * $item['price'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 40px; color: #9ca3af;">
                                        <i class="fas fa-box text-4xl mb-3"></i>
                                        <p>No items found in this order</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>

                    <!-- Totals -->
                    <div class="total-section">
                        <div class="total-row">
                            <span>Subtotal:</span>
                            <span>₱<?= number_format($order['subtotal'], 2) ?></span>
                        </div>
                        <?php if ($order['tax_amount'] > 0): ?>
                            <div class="total-row">
                                <span>Tax:</span>
                                <span>₱<?= number_format($order['tax_amount'], 2) ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if ($order['discount_amount'] > 0): ?>
                            <div class="total-row">
                                <span>Discount:</span>
                                <span>-₱<?= number_format($order['discount_amount'], 2) ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="total-row final">
                            <span>Total Amount:</span>
                            <span>₱<?= number_format($order['total_amount'], 2) ?></span>
                        </div>
                    </div>

                    <?php if (!empty($order['special_instructions'])): ?>
                        <div class="special-instructions">
                            <h4><i class="fas fa-sticky-note me-2"></i>Special Instructions</h4>
                            <p><?= nl2br(htmlspecialchars($order['special_instructions'])) ?></p>
                        </div>
                    <?php endif; ?>

                    <!-- Footer -->
                    <div class="receipt-footer">
                        <p><strong>Thank you for your order!</strong></p>
                        <p>This is an official receipt for order #<?= $order['order_number'] ?></p>
                        <p>Generated on <?= date('M j, Y g:i A') ?> | ProdAxSys - Product Ordering System</p>
                        <?php if ($order['status'] === 'completed'): ?>
                            <p style="margin-top: 10px; color: #059669; font-weight: 600;">✓ Order completed and verified</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script>
// Print function
function printReceipt() {
    window.print();
}

// Auto-focus for better UX
document.addEventListener('DOMContentLoaded', function() {
    // Add subtle animations
    const receipt = document.querySelector('.receipt-container');
    if (receipt) {
        receipt.style.opacity = '0';
        receipt.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            receipt.style.transition = 'all 0.5s ease';
            receipt.style.opacity = '1';
            receipt.style.transform = 'translateY(0)';
        }, 100);
    }
    
    console.log('Receipt loaded for order: <?= $order['order_number'] ?>');
});

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl+P or Cmd+P for print
    if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
        e.preventDefault();
        printReceipt();
    }
    
    // Escape to go back
    if (e.key === 'Escape') {
        window.location.href = '<?= base_url('admin/orders') ?>';
    }
});
</script>
<?= $this->endSection() ?>