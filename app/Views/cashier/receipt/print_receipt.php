<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt - Order #<?= esc($order['order_number']) ?></title>
    
    <!-- Tailwind CSS -->
    <link rel="stylesheet" href="<?= base_url('assets/css/staff-utilities.css') ?>">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        @page {
            size: 8.5in 11in;
            margin: 0.5in;
        }
        
        @media print {
            .no-print { display: none !important; }
            .print-only { display: block !important; }
            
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
                max-width: none; 
                width: 100%; 
                margin: 0;
                padding: 10px;
                box-shadow: none;
                border: none;
                border-radius: 0;
            }
            
            .print-header { 
                background-color: #0056b3 !important; 
                color: white !important; 
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .gradient-bg { 
                background-color: #f8f9fa !important;
                color: black !important;
                border: 1px solid #dee2e6 !important;
            }
            
            .text-colors { color: black !important; }
            .border-colors { border-color: #dee2e6 !important; }
            .bg-colors { background-color: #f8f9fa !important; }
            
            .compact-section { margin-bottom: 15px !important; }
            .compact-padding { padding: 8px !important; }
            .compact-spacing { margin: 4px 0 !important; }
        }
        
        @media screen {
            .receipt-paper {
                background: linear-gradient(to bottom, #ffffff 0%, #f8fafc 100%);
                box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
                border-radius: 12px;
                border: 2px solid #e2e8f0;
            }
        }
        
        .dotted-line {
            border-bottom: 1px dotted #cbd5e1;
            margin: 8px 0;
        }
        
        .gradient-header {
            background: linear-gradient(135deg, #0056b3 0%, #007bff 100%);
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 4px;
            page-break-inside: avoid;
        }
        
        .item-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 6px 0;
            border-bottom: 1px solid #e9ecef;
            page-break-inside: avoid;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 3px 0;
        }
        
        .compact-section {
            margin-bottom: 20px;
            page-break-inside: avoid;
        }
        
        .compact-padding {
            padding: 12px;
        }
        
        .compact-spacing {
            margin: 6px 0;
        }
        
        /* Compact font sizes */
        .header-text { font-size: 16pt; font-weight: bold; }
        .large-text { font-size: 11pt; font-weight: bold; }
        .medium-text { font-size: 10pt; }
        .small-text { font-size: 9pt; }
        .tiny-text { font-size: 8pt; }
        
        /* Single page guarantee */
        .receipt-container {
            width: 100%;
            max-width: 7.5in;
            margin: 0 auto;
            height: auto;
            min-height: 0;
            overflow: visible;
        }
        
        .two-column {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            align-items: start;
        }
        @media screen and (max-width: 640px) {
            body { padding: 16px !important; }
            .no-print { display:flex; flex-wrap:wrap; justify-content:center; gap:8px; }
            .no-print > * { margin-left:0 !important; }
            .two-column { grid-template-columns: 1fr; gap:12px; }
            .receipt-container { overflow-wrap:anywhere; }
            table { font-size:11px; }
            th, td { padding:6px !important; }
        }
    </style>
</head>
<body class="bg-gray-100 p-6">
    <!-- Print Controls -->
    <div class="no-print mb-8 text-center space-x-4">
        <button onclick="printReceipt()" 
                class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition-all duration-200">
            <i class="fas fa-print mr-2"></i>Print Receipt
        </button>
        <button onclick="downloadPDF()" 
                class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700 transition-all duration-200">
            <i class="fas fa-download mr-2"></i>Download PDF
        </button>
        <a href="<?= base_url('cashier/dashboard') ?>" class="bg-gray-600 text-white px-6 py-2 rounded-lg hover:bg-gray-700">Back to overview</a>
    </div>

    <!-- Receipt Container - Single Page Layout -->
    <div class="receipt-container mx-auto receipt-paper compact-padding">
        
        <!-- Compact Header -->
        <div class="compact-section">
            <div class="print-header gradient-header text-white compact-padding rounded text-center">
                <img src="<?= base_url('images/branding/paxs-logo.png') ?>" alt="PAXS logo" width="40" height="40" style="display:block;width:40px;height:40px;object-fit:contain;margin:0 auto 4px">
                <h1 class="header-text mb-1">PRODAXSYS - CSPC</h1>
                <p class="small-text opacity-90 mb-2">Camarines Sur Polytechnic Colleges</p>
                <div class="bg-white bg-opacity-20 rounded compact-padding">
                    <p class="medium-text font-bold">OFFICIAL RECEIPT #<?= esc($order['order_number']) ?></p>
                </div>
            </div>
        </div>

        <!-- Two Column Layout for Customer & Transaction Info -->
        <div class="two-column compact-section">
            <!-- Customer Information -->
            <div class="gradient-bg bg-blue-50 compact-padding rounded border">
                <h3 class="large-text text-colors font-bold mb-2 flex items-center">
                    <i class="fas fa-user mr-2 text-blue-600"></i>Customer Info
                </h3>
                <div class="space-y-1">
                    <div class="info-row">
                        <span class="text-colors small-text font-semibold">Name:</span>
                        <span class="text-colors small-text font-bold"><?= esc($studentInfo['name'] ?? $order['student_name']) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="text-colors small-text font-semibold">CSPC ID:</span>
                        <span class="text-colors small-text font-bold text-blue-700"><?= esc($studentInfo['student_id_number'] ?? $order['cspc_id']) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="text-colors tiny-text font-semibold">Email:</span>
                        <span class="text-colors tiny-text"><?= esc($studentInfo['auth_email'] ?? $order['student_email']) ?></span>
                    </div>
                    <?php if (!empty($studentInfo['course']) || !empty($studentInfo['program'])): ?>
                    <div class="info-row">
                        <span class="text-colors small-text font-semibold">Course:</span>
                        <span class="text-colors small-text"><?= esc($studentInfo['course'] ?? $studentInfo['program']) ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Transaction Details -->
            <div class="bg-colors bg-gray-50 compact-padding rounded border">
                <h3 class="large-text text-colors font-bold mb-2 flex items-center">
                    <i class="fas fa-info-circle mr-2 text-blue-600"></i>Transaction Info
                </h3>
                <div class="space-y-1">
                    <div class="info-row">
                        <span class="text-colors small-text font-semibold">Date:</span>
                        <span class="text-colors small-text font-bold"><?= date('M j, Y', strtotime($order['created_at'])) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="text-colors small-text font-semibold">Time:</span>
                        <span class="text-colors small-text font-bold"><?= date('g:i A', strtotime($order['created_at'])) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="text-colors small-text font-semibold">Cashier:</span>
                        <span class="text-colors small-text font-bold"><?= esc($cashier['name']) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="text-colors tiny-text font-semibold">Transaction ID:</span>
                        <span class="text-colors tiny-text font-mono font-bold"><?= esc($order['order_number']) ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Compact Order Items -->
        <div class="compact-section">
            <h3 class="large-text text-colors font-bold mb-2 flex items-center">
                <i class="fas fa-shopping-cart mr-2 text-green-600"></i>Order Items
            </h3>
            
            <div class="bg-colors bg-gray-50 rounded compact-padding border">
                <!-- Compact Items Header -->
                <div class="item-row font-bold text-gray-800 border-b-2 border-gray-400 pb-1">
                    <div class="flex-1">
                        <span class="small-text">Product</span>
                    </div>
                    <div style="width: 50px;" class="text-center">
                        <span class="small-text">Qty</span>
                    </div>
                    <div style="width: 70px;" class="text-center">
                        <span class="small-text">Price</span>
                    </div>
                    <div style="width: 80px;" class="text-right">
                        <span class="small-text">Total</span>
                    </div>
                </div>

                <?php $subtotal = 0; ?>
                <?php foreach ($orderItems as $item): ?>
                    <?php $itemTotal = $item['quantity'] * $item['price']; ?>
                    <?php $subtotal += $itemTotal; ?>
                    
                    <div class="item-row text-colors">
                        <div class="flex-1 pr-2">
                            <span class="small-text font-bold"><?= esc($item['product_name']) ?></span>
                            <?php if (!empty($item['product_description'])): ?>
                                <br><span class="tiny-text text-gray-600"><?= esc(substr($item['product_description'], 0, 40)) ?><?= strlen($item['product_description']) > 40 ? '...' : '' ?></span>
                            <?php endif; ?>
                        </div>
                        <div style="width: 50px;" class="text-center">
                            <span class="small-text font-bold"><?= $item['quantity'] ?></span>
                        </div>
                        <div style="width: 70px;" class="text-center">
                            <span class="tiny-text">₱<?= number_format($item['price'], 2) ?></span>
                        </div>
                        <div style="width: 80px;" class="text-right">
                            <span class="small-text font-bold">₱<?= number_format($itemTotal, 2) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Compact Payment Summary -->
        <div class="compact-section">
            <div class="gradient-bg bg-green-50 compact-padding rounded border">
                <div class="two-column">
                    <!-- Payment Details -->
                    <div>
                        <h3 class="large-text text-colors font-bold mb-2">
                            <i class="fas fa-calculator mr-2 text-green-600"></i>Payment Summary
                        </h3>
                        <div class="summary-row">
                            <span class="text-colors medium-text">Subtotal:</span>
                            <span class="text-colors medium-text font-bold">₱<?= number_format($subtotal, 2) ?></span>
                        </div>
                        <div class="dotted-line"></div>
                        <div class="summary-row">
                            <span class="text-colors large-text font-bold">TOTAL:</span>
                            <span class="text-colors large-text font-bold text-green-700">₱<?= number_format($order['total_amount'], 2) ?></span>
                        </div>
                    </div>
                    
                    <!-- Status -->
                    <div class="text-center">
                        <div class="w-16 h-16 bg-blue-100 rounded mx-auto mb-2 flex items-center justify-center">
                            <i class="fas fa-check-circle text-2xl text-green-600"></i>
                        </div>
                        <p class="tiny-text text-gray-600 font-bold">Order Completed</p>
                        
                        <div class="mt-2 space-y-1">
                            <div class="text-center">
                                <span class="tiny-text bg-blue-100 text-blue-800 px-2 py-1 rounded">
                                    <?= esc($order['payment_method'] ?? 'Cash') ?>
                                </span>
                            </div>
                            <div class="text-center">
                                <span class="tiny-text bg-green-100 text-green-800 px-2 py-1 rounded">
                                    <?= esc($order['status']) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Compact Footer -->
        <div class="text-center space-y-2">
            <div class="dotted-line"></div>
            <p class="text-colors medium-text font-bold text-green-600">
                <i class="fas fa-heart mr-1"></i>Thank you for your purchase!
            </p>
            <p class="text-colors small-text">Keep this receipt for your records</p>
            
           
                <p class="tiny-text opacity-90">Proof of purchase - <?= date('M j, Y g:i A') ?></p>
            </div>
            
            <p class="text-colors tiny-text text-gray-500 mt-2">
                Production and Auxiliary Services © <?= date('Y') ?> CSPC
            </p>
        </div>
    </div>

    <!-- JavaScript -->
    <script>
        // Initialize print preview data
        window.receiptData = {
            order: <?= json_encode($order, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>,
            orderItems: <?= json_encode($orderItems, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>,
            studentInfo: <?= json_encode($studentInfo ?? [], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>,
            cashier: <?= json_encode($cashier ?? [], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>
        };
        
        // Function to get receipt data for preview
        window.getReceiptData = function() {
            return window.receiptData;
        };
        
        // Print receipt function
        function printReceipt() {
            window.print();
        }
        
        // Download PDF function
        function downloadPDF() {
            window.location.href = '/cashier/receipt/pdf/<?= $order['id'] ?>';
        }
        
        // Auto-show print dialog if requested
        window.addEventListener('load', function() {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('auto_print') === '1') {
                setTimeout(() => {
                    window.print();
                }, 500);
            }
        });
        
        console.log('🎉 Enhanced Receipt with Print Preview loaded!');
    </script>
</body>
</html>