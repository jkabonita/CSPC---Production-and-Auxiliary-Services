<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Receipt - Order #<?= $order['order_number'] ?></title>
    
    <style>
        @page {
            size: 8.5in 11in;
            margin: 0;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body { 
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 9pt;
            line-height: 1.3;
            color: #000;
            background: #fff;
            width: 8.5in;
            height: 11in;
            padding: 0.4in 0.5in;
            margin: 0;
        }
        
        .receipt-container {
            width: 100%;
            height: 100%;
            display: table;
        }
        
        .header {
            position: relative;
            background: #0056b3;
            color: #fff;
            padding: 12px 15px;
            text-align: center;
            margin-bottom: 12px;
            border-radius: 6px;
        }
        
        .header h1 {
            font-size: 16pt;
            font-weight: bold;
            margin-bottom: 3px;
        }
        
        .header p {
            font-size: 8pt;
            margin: 2px 0;
        }
        
        .receipt-number {
            background: rgba(255, 255, 255, 0.2);
            padding: 6px;
            margin-top: 6px;
            border-radius: 4px;
        }
        
        .receipt-number p {
            font-size: 10pt;
            font-weight: bold;
        }
        
        .two-column {
            width: 100%;
            margin-bottom: 12px;
            overflow: hidden;
        }
        
        .column {
            width: 48.5%;
            float: left;
            background: #f8f9fa;
            padding: 10px;
            border: 1px solid #dee2e6;
            border-radius: 4px;
        }
        
        .column:first-child {
            margin-right: 3%;
        }
        
        .column h3 {
            font-size: 10pt;
            font-weight: bold;
            margin-bottom: 6px;
            color: #0056b3;
        }
        
        .info-row {
            margin: 3px 0;
            font-size: 8pt;
        }
        
        .info-row strong {
            display: inline-block;
            width: 85px;
            font-weight: bold;
        }
        
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 12px 0 10px 0;
        }
        
        .items-table thead {
            background: #0056b3;
            color: #fff;
        }
        
        .items-table th {
            padding: 6px 8px;
            text-align: left;
            font-size: 8pt;
            font-weight: bold;
        }
        
        .items-table td {
            padding: 5px 8px;
            border-bottom: 1px solid #dee2e6;
            font-size: 8pt;
        }
        
        .items-table tbody tr:nth-child(even) {
            background: #f8f9fa;
        }
        
        .text-right {
            text-align: right;
        }
        
        .text-center {
            text-align: center;
        }
        
        .summary-section {
            width: 100%;
            margin-top: 10px;
            overflow: hidden;
        }
        
        .summary-box {
            width: 280px;
            float: right;
            background: #f8f9fa;
            padding: 10px;
            border: 2px solid #0056b3;
            border-radius: 4px;
        }
        
        .summary-row {
            margin: 4px 0;
            font-size: 9pt;
            overflow: hidden;
        }
        
        .summary-row strong {
            float: left;
            font-weight: bold;
        }
        
        .summary-row span {
            float: right;
        }
        
        .summary-row.total {
            border-top: 2px solid #0056b3;
            padding-top: 8px;
            margin-top: 8px;
            font-size: 11pt;
            font-weight: bold;
            color: #0056b3;
        }
        
        .footer {
            margin-top: 15px;
            text-align: center;
            border-top: 1px solid #dee2e6;
            padding-top: 10px;
            clear: both;
        }
        
        .footer p {
            font-size: 8pt;
            margin: 3px 0;
        }
        
        .footer .thank-you {
            font-size: 10pt;
            font-weight: bold;
            color: #28a745;
            margin-bottom: 6px;
        }
        
        .footer .small-text {
            font-size: 7pt;
            color: #6c757d;
        }
        
        .dotted-line {
            border-bottom: 1px dotted #cbd5e1;
            margin: 10px 0;
        }
        
        /* Print-specific styles */
        @media print {
            body {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
            
            .header {
                background: #0056b3 !important;
                color: #fff !important;
            }
        }
    </style>
</head>
<body>
    <div class="receipt-container">
        
        <!-- Header -->
        <div class="header">
            <img src="data:image/png;base64,<?= base64_encode(file_get_contents(FCPATH . 'images/branding/paxs-icon-192.png')) ?>" alt="PAXS logo" width="40" height="40" style="position:absolute;left:15px;top:12px;width:40px;height:40px">
            <h1>PRODAXSYS - CSPC</h1>
            <p>Camarines Sur Polytechnic Colleges</p>
            <p>Production and Auxiliary Services</p>
            <div class="receipt-number">
                <p>OFFICIAL RECEIPT #<?= $order['order_number'] ?></p>
            </div>
        </div>

        <!-- Two Column Layout -->
        <div class="two-column">
            <!-- Customer Information -->
            <div class="column">
                <h3>Customer Information</h3>
                <div class="info-row">
                    <strong>Name:</strong> <?= esc($studentInfo['name'] ?? $order['student_name']) ?>
                </div>
                <div class="info-row">
                    <strong>CSPC ID:</strong> <?= esc($studentInfo['student_id_number'] ?? $order['cspc_id']) ?>
                </div>
                <div class="info-row">
                    <strong>Email:</strong> <?= esc($studentInfo['email'] ?? $order['student_email']) ?>
                </div>
                <div class="info-row">
                    <strong>Phone:</strong> <?= esc($studentInfo['phone'] ?? 'N/A') ?>
                </div>
            </div>

            <!-- Transaction Details -->
            <div class="column">
                <h3>Transaction Details</h3>
                <div class="info-row">
                    <strong>Order Date:</strong> <?= date('F j, Y', strtotime($order['created_at'])) ?>
                </div>
                <div class="info-row">
                    <strong>Order Time:</strong> <?= date('g:i A', strtotime($order['created_at'])) ?>
                </div>
                <div class="info-row">
                    <strong>Payment:</strong> <?= ucfirst($order['payment_method'] ?? 'Cash') ?>
                </div>
                <div class="info-row">
                    <strong>Status:</strong> <?= ucfirst($order['status']) ?>
                </div>
                <div class="info-row">
                    <strong>Cashier:</strong> <?= esc($cashier['name'] ?? 'N/A') ?>
                </div>
            </div>
        </div>

        <!-- Items Table -->
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 8%;">#</th>
                    <th style="width: 44%;">Product</th>
                    <th style="width: 14%;" class="text-center">Qty</th>
                    <th style="width: 17%;" class="text-right">Price</th>
                    <th style="width: 17%;" class="text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php $itemNumber = 1; ?>
                <?php foreach ($orderItems as $item): ?>
                <tr>
                    <td><?= $itemNumber++ ?></td>
                    <td>
                        <strong><?= esc($item['product_name']) ?></strong>
                        <?php if (!empty($item['product_description'])): ?>
                            <br><span style="font-size: 7pt; color: #6c757d;"><?= substr(esc($item['product_description']), 0, 60) ?><?= strlen($item['product_description']) > 60 ? '...' : '' ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center"><?= $item['quantity'] ?></td>
                    <td class="text-right">&#8369;<?= number_format($item['price'], 2) ?></td>
                    <td class="text-right">&#8369;<?= number_format($item['quantity'] * $item['price'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Summary Section -->
        <div class="summary-section">
            <div class="summary-box">
                <div class="summary-row">
                    <strong>Subtotal:</strong>
                    <span>&#8369;<?= number_format($order['total_amount'], 2) ?></span>
                </div>
                <div class="summary-row">
                    <strong>Tax (0%):</strong>
                    <span>&#8369;0.00</span>
                </div>
                <div class="summary-row">
                    <strong>Discount:</strong>
                    <span>&#8369;0.00</span>
                </div>
                <div class="summary-row total">
                    <strong>TOTAL:</strong>
                    <span>&#8369;<?= number_format($order['total_amount'], 2) ?></span>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <div class="dotted-line"></div>
            <p class="thank-you">Thank you for your purchase!</p>
            <p>Keep this receipt for your records</p>
            <p class="small-text">Generated: <?= date('F j, Y \a\t g:i A') ?></p>
            <p class="small-text">Production and Auxiliary Services © <?= date('Y') ?> CSPC</p>
        </div>
        
    </div>
</body>
</html>
