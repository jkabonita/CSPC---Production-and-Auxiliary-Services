<?= $this->extend('layouts/admin/skydash_admin_layout') ?>

<?= $this->section('content') ?>
<!-- Page header -->
<div class="bg-white shadow">
    <div class="px-4 sm:px-6 lg:max-w-7xl lg:mx-auto lg:px-8">
        <div class="py-6 md:flex md:items-center md:justify-between">
            <div class="flex-1 min-w-0">
                <h1 class="text-2xl font-bold leading-7 text-gray-900 sm:text-3xl sm:truncate">
                    Dashboard
                </h1>
            </div>
            <div class="mt-4 flex md:mt-0 md:ml-4">
                <button type="button" onclick="openQRCodeModal()" class="ml-3 inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-sunset-600 hover:bg-sunset-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-sunset-500">
                    <i class="fas fa-qrcode mr-2"></i>
                    Scan QR Code
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Main content -->
<div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
    <!-- Replace with dashboard content -->
    <?= $this->include('admin/partials/dashboard') ?>
</div>
<?= $this->endSection() ?> 