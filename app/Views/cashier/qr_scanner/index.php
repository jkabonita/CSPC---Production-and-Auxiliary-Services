<?= $this->extend('layouts/cashier/main_layout') ?>

<?= $this->section('content') ?>
<div class="container mx-auto px-4 py-6">
    <div class="mb-6">
        <h1 class="text-3xl font-bold text-gray-900">QR Code Scanner</h1>
        <p class="text-gray-600 mt-2">Scan QR codes for quick order processing</p>
    </div>

    <!-- QR Scanner Interface -->
    <div class="bg-white rounded-lg shadow p-6">
        <div class="text-center">
            <div class="mb-6">
                <div class="inline-flex items-center justify-center w-24 h-24 bg-blue-100 rounded-full mb-4">
                    <svg class="w-12 h-12 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M12 12h.01M12 12v.01M12 12l-2 2m2-2v4"/>
                    </svg>
                </div>
                <h3 class="text-lg font-medium text-gray-900 mb-2">QR Code Scanner</h3>
                <p class="text-gray-600">Position QR code within the frame to scan</p>
            </div>

            <!-- Scanner Container -->
            <div class="relative mx-auto max-w-sm">
                <div class="aspect-square bg-gray-100 rounded-lg border-2 border-dashed border-gray-300 flex items-center justify-center">
                    <div class="text-center">
                        <svg class="mx-auto h-16 w-16 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 4V2a1 1 0 011-1h3m0 0h3a1 1 0 011 1v2M7 4h10M7 4v16a1 1 0 001 1h8a1 1 0 001-1V4M7 4H5a1 1 0 00-1 1v2m0 0v10a1 1 0 001 1h2"/>
                        </svg>
                        <p class="mt-2 text-sm text-gray-500">Scanner Area</p>
                    </div>
                </div>
                
                <!-- Scanner corners -->
                <div class="absolute top-2 left-2 w-6 h-6 border-t-2 border-l-2 border-blue-500"></div>
                <div class="absolute top-2 right-2 w-6 h-6 border-t-2 border-r-2 border-blue-500"></div>
                <div class="absolute bottom-2 left-2 w-6 h-6 border-b-2 border-l-2 border-blue-500"></div>
                <div class="absolute bottom-2 right-2 w-6 h-6 border-b-2 border-r-2 border-blue-500"></div>
            </div>

            <!-- Action Buttons -->
            <div class="mt-6 flex flex-col sm:flex-row gap-3 justify-center">
                <button class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                    <svg class="-ml-1 mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                    Start Scanner
                </button>
                <button class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                    <svg class="-ml-1 mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3a1 1 0 011-1h6a1 1 0 011 1v4m-6 0h6M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V9a2 2 0 00-2-2h-2"/>
                    </svg>
                    Manual Input
                </button>
            </div>
        </div>

        <!-- Status Messages -->
        <div class="mt-6">
            <div id="scanner-status" class="hidden p-4 rounded-md">
                <p class="text-sm"></p>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // QR Scanner functionality placeholder
    // This would be implemented with a QR scanning library
    console.log('QR Scanner interface loaded');
});
</script>
<?= $this->endSection() ?> 