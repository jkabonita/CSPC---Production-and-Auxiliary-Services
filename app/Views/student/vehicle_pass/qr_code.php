<?= $this->extend('layouts/student/main_layout') ?>

<?= $this->section('content') ?>
<div class="container mx-auto px-4 py-6">
    <!-- Breadcrumb -->
    <nav class="text-sm breadcrumbs mb-6">
        <ul class="flex items-center space-x-2 text-gray-600">
            <li><a href="<?= base_url('/') ?>" class="hover:text-blue-600">Home</a></li>
            <li><span>/</span></li>
            <li><a href="<?= base_url('/student/vehicle-pass') ?>" class="hover:text-blue-600">Vehicle Pass</a></li>
            <li><span>/</span></li>
            <li class="text-gray-900 font-medium">QR Code</li>
        </ul>
    </nav>

    <div class="max-w-2xl mx-auto">
        <!-- Header -->
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Vehicle Pass QR Code</h1>
            <p class="text-gray-600">Present this QR code at Production and Auxilary Services with your ID</p>
        </div>

        <!-- Vehicle Pass Info -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-semibold text-gray-900">Vehicle Pass #<?= esc($application['vehicle_pass_number']) ?></h2>
                <span class="px-3 py-1 text-sm rounded-full 
                    <?= $application['status'] === 'approved' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' ?>">
                    <?= ucfirst($application['status']) ?>
                </span>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div>
                    <span class="text-gray-600">Application #:</span>
                    <span class="font-medium"><?= esc($application['application_number']) ?></span>
                </div>
                <div>
                    <span class="text-gray-600">Vehicle:</span>
                    <span class="font-medium"><?= esc($application['vehicle_make'] . ' ' . $application['vehicle_model']) ?></span>
                </div>
                <div>
                    <span class="text-gray-600">Plate Number:</span>
                    <span class="font-medium font-mono"><?= esc($application['plate_number']) ?></span>
                </div>
                <div>
                    <span class="text-gray-600">Valid Until:</span>
                    <span class="font-medium <?= $isExpired ? 'text-red-600' : 'text-green-600' ?>">
                        <?= date('M d, Y', strtotime($application['valid_until'])) ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- QR Code Display -->
        <div class="bg-white rounded-lg shadow-md p-8 text-center mb-6">
            <?php if ($isExpired): ?>
                <!-- Expired Vehicle Pass -->
                <div class="text-red-600 mb-4">
                    <svg class="w-16 h-16 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 19.5c-.77.833.192 2.5 1.732 2.5z"/>
                    </svg>
                    <h3 class="text-xl font-bold mb-2">Vehicle Pass Expired</h3>
                    <p class="text-gray-600">This vehicle pass has expired and can no longer be used for campus entry.</p>
                    <p class="text-sm text-gray-500 mt-2">Please apply for a new vehicle pass if needed.</p>
                </div>
            <?php elseif ($application['status'] === 'approved'): ?>
                <!-- Active Vehicle Pass QR Code -->
                <div class="mb-4">
                    <img src="<?= base_url('/student/vehicle-pass/qr/' . $application['id']) ?>" 
                         alt="Vehicle Pass QR Code" 
                         class="mx-auto border border-gray-200 rounded-lg shadow-sm"
                         style="max-width: 300px; height: auto;">
                </div>
                
                <div class="text-green-600 mb-4">
                    <svg class="w-8 h-8 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <p class="font-medium">Vehicle Pass QR Code Ready</p>
                </div>
                
                <div class="bg-gray-50 rounded-lg p-4 text-sm text-gray-600">
                    <h4 class="font-medium text-gray-900 mb-2">Campus Entry Instructions:</h4>
                    <ul class="text-left space-y-1">
                        <li>• Present this QR code to security at the main gate</li>
                        <li>• Have your Valid ID ready for verification</li>
                        <li>• Ensure the vehicle matches the registered plate number</li>
                        <li>• Vehicle pass valid until <?= date('M d, Y', strtotime($application['valid_until'])) ?></li>
                        <li>• Contact GSU Admin if you encounter any issues</li>
                    </ul>
                </div>
            <?php else: ?>
                <!-- Vehicle Pass Not Approved -->
                <div class="text-gray-600">
                    <svg class="w-16 h-16 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <h3 class="text-xl font-bold mb-2">QR Code Not Available</h3>
                    <p>Vehicle pass QR code is only available for approved applications.</p>
                    <p class="text-sm text-gray-500 mt-2">Current status: <?= ucfirst($application['status']) ?></p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Vehicle Information -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Vehicle Information</h3>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="flex items-center space-x-3 py-2">
                    <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-car text-blue-600"></i>
                    </div>
                    <div>
                        <p class="font-medium text-gray-900"><?= esc($application['vehicle_make'] . ' ' . $application['vehicle_model']) ?></p>
                        <p class="text-sm text-gray-600"><?= esc($application['vehicle_year']) ?> - <?= esc($application['vehicle_color']) ?></p>
                    </div>
                </div>
                
                <div class="flex items-center space-x-3 py-2">
                    <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-id-card text-green-600"></i>
                    </div>
                    <div>
                        <p class="font-medium text-gray-900"><?= esc($application['plate_number']) ?></p>
                        <p class="text-sm text-gray-600">License Plate</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex flex-col sm:flex-row gap-3 justify-center">
            <a href="<?= base_url('/student/vehicle-pass') ?>" 
               class="px-6 py-3 bg-gray-600 text-white rounded-md hover:bg-gray-700 transition-colors text-center">
                <i class="fas fa-arrow-left mr-2"></i>Back to Vehicle Pass
            </a>
            
            <?php if (!$isExpired && $application['status'] === 'approved'): ?>
                <button onclick="window.print()" 
                        class="px-6 py-3 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors">
                    <i class="fas fa-print mr-2"></i>Print QR Code
                </button>
                
                <a href="<?= base_url('/student/vehicle-pass/download-qr/' . $application['id']) ?>" 
                   class="px-6 py-3 bg-green-600 text-white rounded-md hover:bg-green-700 transition-colors text-center">
                    <i class="fas fa-download mr-2"></i>Download QR Code
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (!$isExpired && $application['status'] === 'approved'): ?>
<script>
// Print styles
const printStyles = `
    @media print {
        body * { visibility: hidden; }
        .qr-print-area, .qr-print-area * { visibility: visible; }
        .qr-print-area {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            text-align: center;
        }
        nav, .action-buttons, .breadcrumb { display: none !important; }
    }
`;

const styleSheet = document.createElement('style');
styleSheet.innerText = printStyles;
document.head.appendChild(styleSheet);

// Add print class to QR code area
document.querySelector('.bg-white.rounded-lg.shadow-md.p-8.text-center.mb-6').classList.add('qr-print-area');
</script>
<?php endif; ?>

<style>
@media print {
    body * { visibility: hidden; }
    .qr-print-area, .qr-print-area * { visibility: visible; }
    .qr-print-area {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        text-align: center;
        padding: 20px;
    }
    nav, .breadcrumb, .action-buttons { display: none !important; }
}
</style>

<?= $this->endSection() ?>