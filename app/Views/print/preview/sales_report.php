<?= $this->extend('print/preview/base_preview') ?>

<?= $this->section('preview_content') ?>
<div class="sales-report-preview bg-white p-8" style="min-height: 11in;">
    <!-- Report Header -->
    <div class="text-center mb-8">
        <div class="bg-gradient-to-r from-blue-600 to-blue-800 text-white p-6 rounded-lg mb-6">
            <i class="fas fa-chart-line text-3xl mb-2"></i>
            <h1 class="text-2xl font-bold mb-1">Sales Performance Report</h1>
            <p class="text-sm opacity-90 mb-3">Camarines Sur Polytechnic Colleges</p>
            <div class="bg-white bg-opacity-20 rounded p-3">
                <p class="text-lg font-bold">
                    Period: <?= date('M j, Y', strtotime($startDate)) ?> - <?= date('M j, Y', strtotime($endDate)) ?>
                </p>
            </div>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="bg-blue-50 p-6 rounded-lg border text-center">
            <div class="text-3xl font-bold text-blue-600 mb-2">
                ₱<?= number_format(array_sum(array_column($salesData, 'total_amount')), 2) ?>
            </div>
            <div class="text-gray-600 font-medium">Total Revenue</div>
        </div>
        <div class="bg-green-50 p-6 rounded-lg border text-center">
            <div class="text-3xl font-bold text-green-600 mb-2">
                <?= count($salesData) ?>
            </div>
            <div class="text-gray-600 font-medium">Total Orders</div>
        </div>
        <div class="bg-purple-50 p-6 rounded-lg border text-center">
            <div class="text-3xl font-bold text-purple-600 mb-2">
                ₱<?= count($salesData) > 0 ? number_format(array_sum(array_column($salesData, 'total_amount')) / count($salesData), 2) : '0.00' ?>
            </div>
            <div class="text-gray-600 font-medium">Average Order</div>
        </div>
    </div>

    <!-- Sales Data Table -->
    <div class="mb-8">
        <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center">
            <i class="fas fa-table mr-2 text-blue-600"></i>Sales Details
        </h3>
        
        <div class="bg-gray-50 rounded-lg border overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-gray-200">
                    <tr>
                        <th class="text-left py-3 px-4 font-bold text-gray-800">Order #</th>
                        <th class="text-left py-3 px-4 font-bold text-gray-800">Date</th>
                        <th class="text-left py-3 px-4 font-bold text-gray-800">Customer</th>
                        <th class="text-left py-3 px-4 font-bold text-gray-800">College</th>
                        <th class="text-right py-3 px-4 font-bold text-gray-800">Amount</th>
                        <th class="text-center py-3 px-4 font-bold text-gray-800">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($salesData)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-8 text-gray-500">
                                <i class="fas fa-inbox text-4xl mb-2"></i>
                                <div>No sales data found for the selected period</div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($salesData as $sale): ?>
                            <tr class="border-b border-gray-200 hover:bg-gray-50">
                                <td class="py-3 px-4 font-mono text-sm"><?= esc($sale['order_number'] ?? 'N/A') ?></td>
                                <td class="py-3 px-4"><?= date('M j, Y', strtotime($sale['order_date'] ?? 'now')) ?></td>
                                <td class="py-3 px-4 font-medium"><?= esc($sale['customer_name'] ?? 'N/A') ?></td>
                                <td class="py-3 px-4"><?= esc($sale['college'] ?? 'N/A') ?></td>
                                <td class="py-3 px-4 text-right font-bold">₱<?= number_format($sale['total_amount'] ?? 0, 2) ?></td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2 py-1 text-xs rounded-full <?= 
                                        ($sale['status'] ?? '') === 'completed' ? 'bg-green-100 text-green-800' : 
                                        (($sale['status'] ?? '') === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800') 
                                    ?>">
                                        <?= esc(ucfirst($sale['status'] ?? 'unknown')) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Footer -->
    <div class="text-center space-y-4 border-t-2 border-gray-200 pt-6">
        <div class="bg-blue-600 text-white p-4 rounded-lg">
            <p class="font-bold">
                <i class="fas fa-chart-bar mr-2"></i>PRODAXSYS SALES REPORT
            </p>
            <p class="text-sm opacity-90">Generated on <?= date('F j, Y \a\t g:i A') ?></p>
        </div>
        
        <p class="text-xs text-gray-500">
            Production and Auxiliary Services © <?= date('Y') ?> CSPC
        </p>
    </div>
</div>
<?= $this->endSection() ?>