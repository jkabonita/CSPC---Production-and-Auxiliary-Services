<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt - Order #<?= $order['order_number'] ?></title>
    
    <style>
        @page {
            size: A4;
            margin: 0.5in;
        }
        
        @media print {
            body { 
                background: white !important; 
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
                font-size: 10pt;
                line-height: 1.2;
                color: black;
                font-family: 'Arial', sans-serif;
                margin: 0;
                padding: 0;
            }
            
            .receipt-container { 
                width: 100%; 
                margin: 0;
                padding: 10px;
                box-shadow: none;
                border: none;
            }
            
            .print-header { 
                background-color: #0056b3 !important; 
                color: white !important; 
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .bg-colors { 
                background-color: #f8f9fa !important;
                color: black !important;
                border: 1px solid #dee2e6 !important;
            }
        }
        
        body { 
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #1a202c;
        }
        
        .receipt-container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            padding: 20px;
        }
        
        .print-header {
            background: linear-gradient(135deg, #0056b3 0%, #007bff 100%);
            color: white;
            padding: 20px;
            text-align: center;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .header-title {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .info-section {
            display: table;
            width: 100%;
            margin-bottom: 20px;
        }
        
        .info-column {
            display: table-cell;
            width: 50%;
            vertical-align: top;
            padding: 15px;
            background: #f8f9fa;
            border: 1px solid #e2e8f0;
        }
        
        .info-column:first-child {
            border-right: none;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        
        .info-label {
            font-weight: 600;
            color: #4a5568;
        }
        
        .info-value {
            font-weight: bold;
            color: #2d3748;
        }
        
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            background: #f8f9fa;
            border: 1px solid #e2e8f0;
        }
        
        .items-table th {
            background: #e2e8f0;
            padding: 12px 8px;
            text-align: left;
            font-weight: bold;
            border-bottom: 2px solid #cbd5e0;
        }
        
        .items-table td {
            padding: 10px 8px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        
        .total-section {
            background: #f0fff4;
            border: 2px solid #10b981;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            font-size: 18px;
            font-weight: bold;
        }
        
        .footer-section {
            text-align: center;
            padding: 20px;
            background: #0056b3;
            color: white;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <div class="receipt-container">
        <!-- Header -->
        <div class="print-header">
            <div class="header-title">PRODAXSYS - CSPC</div>
            <p>Camarines Sur Polytechnic Colleges</p>
            <div style="background: rgba(255,255,255,0.2); padding: 10px; border-radius: 5px; margin-top: 10px;">
                <strong>OFFICIAL RECEIPT #<?= $order['order_number'] ?></strong>
            </div>
        </div>

        <!-- Customer & Transaction Info -->
        <div class="info-section">
            <div class="info-column">
                <h3 style="margin-top: 0; margin-bottom: 15px; font-size: 16px; font-weight: bold;">Customer Information</h3>
                <div class="info-row">
                    <span class="info-label">Name:</span>
                    <span class="info-value"><?= esc($studentInfo['name'] ?? $order['student_name'] ?? 'N/A') ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">CSPC ID:</span>
                    <span class="info-value"><?= esc($studentInfo['student_id_number'] ?? $order['cspc_id'] ?? 'N/A') ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Email:</span>
                    <span class="info-value" style="font-size: 11px;"><?= esc($studentInfo['auth_email'] ?? $order['student_email'] ?? 'N/A') ?></span>
                </div>
            </div>
            <div class="info-column">
                <h3 style="margin-top: 0; margin-bottom: 15px; font-size: 16px; font-weight: bold;">Transaction Details</h3>
                <div class="info-row">
                    <span class="info-label">Date:</span>
                    <span class="info-value"><?= date('M j, Y', strtotime($order['created_at'] ?? 'now')) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Time:</span>
                    <span class="info-value"><?= date('g:i A', strtotime($order['created_at'] ?? 'now')) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Cashier:</span>
                    <span class="info-value"><?= esc($cashier['name'] ?? 'System') ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Status:</span>
                    <span class="info-value"><?= esc(ucfirst($order['status'] ?? 'pending')) ?></span>
                </div>
            </div>
        </div>

        <!-- Order Items -->
        <h3 style="margin-bottom: 10px; font-size: 16px; font-weight: bold;">Order Items</h3>
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 50%;">Product</th>
                    <th style="width: 15%; text-align: center;">Qty</th>
                    <th style="width: 15%; text-align: center;">Price</th>
                    <th style="width: 20%; text-align: right;">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php $subtotal = 0; ?>
                <?php foreach ($orderItems as $item): ?>
                    <?php $itemTotal = $item['quantity'] * $item['price']; ?>
                    <?php $subtotal += $itemTotal; ?>
                    <tr>
                        <td>
                            <div class="font-bold"><?= esc($item['product_name']) ?></div>
                            <?php if (!empty($item['product_description'])): ?>
                                <div style="font-size: 10px; color: #666;"><?= esc(substr($item['product_description'], 0, 50)) ?><?= strlen($item['product_description']) > 50 ? '...' : '' ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-center font-bold"><?= $item['quantity'] ?></td>
                        <td class="text-center">₱<?= number_format($item['price'], 2) ?></td>
                        <td class="text-right font-bold">₱<?= number_format($itemTotal, 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Total -->
        <div class="total-section">
            <div class="total-row">
                <span>TOTAL AMOUNT:</span>
                <span>₱<?= number_format($order['total_amount'] ?? $subtotal, 2) ?></span>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer-section">
            <p style="margin: 0 0 10px;"><strong>Thank you for your purchase!</strong></p>
            <p style="margin: 0 0 10px; font-size: 11px;">Keep this receipt for your records</p>
            <p style="margin: 0; font-size: 10px; opacity: 0.8;">
                Production and Auxiliary Services © <?= date('Y') ?> CSPC
            </p>
        </div>
    </div>
</body>
</html>