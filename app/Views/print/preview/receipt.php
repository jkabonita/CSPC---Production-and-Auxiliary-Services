<?= $this->extend('print/preview/base_preview') ?>

<?= $this->section('preview_content') ?>
<div class="receipt-preview bg-white p-8" style="min-height: 11in;">
    <!-- Receipt Header -->
    <div class="text-center mb-8">
        <div class="bg-gradient-to-r from-blue-600 to-blue-800 text-white p-6 rounded-lg mb-6">
            <i class="fas fa-university text-3xl mb-2"></i>
            <h1 class="text-2xl font-bold mb-1">PRODAXSYS - CSPC</h1>
            <p class="text-sm opacity-90 mb-3">Camarines Sur Polytechnic Colleges</p>
            <div class="bg-white bg-opacity-20 rounded p-3">
                <p class="text-lg font-bold">OFFICIAL RECEIPT #<?= $order['order_number'] ?></p>
            </div>
        </div>
    </div>

    <!-- Customer & Transaction Info -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
        <!-- Customer Information -->
        <div class="bg-blue-50 p-6 rounded-lg border">
            <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center">
                <i class="fas fa-user mr-2 text-blue-600"></i>Customer Info
            </h3>
            <div class="space-y-3">
                <div class="flex justify-between">
                    <span class="text-gray-600 font-medium">Name:</span>
                    <span class="text-gray-800 font-bold"><?= esc($studentInfo['name'] ?? $order['student_name'] ?? 'N/A') ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600 font-medium">CSPC ID:</span>
                    <span class="text-blue-700 font-bold"><?= esc($studentInfo['student_id_number'] ?? $order['cspc_id'] ?? 'N/A') ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600 font-medium">Email:</span>
                    <span class="text-gray-800 text-sm"><?= esc($studentInfo['auth_email'] ?? $order['student_email'] ?? 'N/A') ?></span>
                </div>
                <?php if (!empty($studentInfo['program']) || !empty($studentInfo['course'])): ?>
                <div class="flex justify-between">
                    <span class="text-gray-600 font-medium">Course:</span>
                    <span class="text-gray-800"><?= esc($studentInfo['program'] ?? $studentInfo['course']) ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Transaction Details -->
        <div class="bg-gray-50 p-6 rounded-lg border">
            <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center">
                <i class="fas fa-info-circle mr-2 text-blue-600"></i>Transaction Info
            </h3>
            <div class="space-y-3">
                <div class="flex justify-between">
                    <span class="text-gray-600 font-medium">Date:</span>
                    <span class="text-gray-800 font-bold"><?= date('M j, Y', strtotime($order['created_at'] ?? 'now')) ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600 font-medium">Time:</span>
                    <span class="text-gray-800 font-bold"><?= date('g:i A', strtotime($order['created_at'] ?? 'now')) ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600 font-medium">Cashier:</span>
                    <span class="text-gray-800 font-bold"><?= esc($cashier['name'] ?? 'System') ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600 font-medium">Order ID:</span>
                    <span class="text-gray-800 font-mono font-bold text-sm"><?= esc($order['order_number'] ?? 'N/A') ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Order Items -->
    <div class="mb-8">
        <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center">
            <i class="fas fa-shopping-cart mr-2 text-green-600"></i>Order Items
        </h3>
        
        <div class="bg-gray-50 rounded-lg border overflow-hidden">
            <table class="w-full">
                <thead class="bg-gray-200">
                    <tr>
                        <th class="text-left py-3 px-4 font-bold text-gray-800">Product</th>
                        <th class="text-center py-3 px-4 font-bold text-gray-800 w-20">Qty</th>
                        <th class="text-center py-3 px-4 font-bold text-gray-800 w-24">Price</th>
                        <th class="text-right py-3 px-4 font-bold text-gray-800 w-28">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $subtotal = 0; ?>
                    <?php foreach ($orderItems as $item): ?>
                        <?php $itemTotal = $item['quantity'] * $item['price']; ?>
                        <?php $subtotal += $itemTotal; ?>
                        <tr class="border-b border-gray-200">
                            <td class="py-3 px-4">
                                <div class="font-medium text-gray-800"><?= esc($item['product_name']) ?></div>
                                <?php if (!empty($item['product_description'])): ?>
                                    <div class="text-sm text-gray-600"><?= esc(substr($item['product_description'], 0, 60)) ?><?= strlen($item['product_description']) > 60 ? '...' : '' ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center py-3 px-4 font-bold"><?= $item['quantity'] ?></td>
                            <td class="text-center py-3 px-4">₱<?= number_format($item['price'], 2) ?></td>
                            <td class="text-right py-3 px-4 font-bold">₱<?= number_format($itemTotal, 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Payment Summary -->
    <div class="mb-8">
        <div class="bg-green-50 p-6 rounded-lg border">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Payment Details -->
                <div>
                    <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-calculator mr-2 text-green-600"></i>Payment Summary
                    </h3>
                    <div class="space-y-2">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Subtotal:</span>
                            <span class="text-gray-800 font-bold">₱<?= number_format($subtotal, 2) ?></span>
                        </div>
                        <div class="border-t border-gray-300 my-2"></div>
                        <div class="flex justify-between text-lg">
                            <span class="font-bold text-gray-800">TOTAL:</span>
                            <span class="font-bold text-green-700">₱<?= number_format($order['total_amount'] ?? $subtotal, 2) ?></span>
                        </div>
                    </div>
                </div>
                
                <!-- Status & QR Info -->
                <div class="text-center">
                    <div class="w-20 h-20 bg-blue-100 rounded-lg mx-auto mb-3 flex items-center justify-center">
                        <i class="fas fa-qrcode text-2xl text-blue-600"></i>
                    </div>
                    <p class="text-sm text-gray-600 font-bold mb-1">Verification Code</p>
                    <p class="text-sm font-mono mb-4">ORD-<?= str_pad($order['id'] ?? '0000', 4, '0', STR_PAD_LEFT) ?></p>
                    
                    <div class="space-y-2">
                        <div class="text-center">
                            <span class="text-xs bg-blue-100 text-blue-800 px-3 py-1 rounded-full">
                                <?= esc($order['payment_method'] ?? 'Cash on Pickup') ?>
                            </span>
                        </div>
                        <div class="text-center">
                            <span class="text-xs bg-green-100 text-green-800 px-3 py-1 rounded-full">
                                <?= esc(ucfirst($order['status'] ?? 'pending')) ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <div class="text-center space-y-4 border-t-2 border-gray-200 pt-6">
        <p class="text-lg font-bold text-green-600">
            <i class="fas fa-heart mr-2"></i>Thank you for your purchase!
        </p>
        <p class="text-gray-600">Keep this receipt for your records</p>
        
       
            <p class="text-sm opacity-90">Proof of purchase - <?= date('M j, Y g:i A') ?></p>
        </div>
        
        <p class="text-xs text-gray-500">
            Production and Auxiliary Services © <?= date('Y') ?> CSPC
        </p>
    </div>
</div>
<?= $this->endSection() ?>