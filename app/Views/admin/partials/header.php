<?php if(session()->get('admin_logged_in')): ?>

<!-- Mobile Sidebar Overlay -->
<div id="sidebar-overlay" class="fixed inset-0 z-40 bg-gray-600 bg-opacity-75 hidden lg:hidden" data-hs-overlay="#sidebar">
    <div class="fixed inset-0" data-hs-overlay-close="#sidebar"></div>
</div>

<!-- Sidebar -->
<aside id="sidebar" class="hs-overlay [--auto-close:lg] hs-overlay-open:translate-x-0 -translate-x-full transition-all duration-300 transform fixed top-0 start-0 bottom-0 z-[60] w-64 bg-white border-e border-gray-200 pt-7 pb-10 overflow-y-auto lg:block lg:translate-x-0 lg:end-auto lg:bottom-0">
    <div class="px-6">
        <a class="flex-none text-xl font-semibold text-gray-800" href="<?= base_url('admin/dashboard') ?>">
            <img class="h-8 w-auto" src="<?= base_url('images/branding/paxs-logo.png') ?>" alt="PAXS logo">
        </a>
    </div>

    <nav class="hs-accordion-group p-6 w-full flex flex-col flex-wrap" data-hs-accordion-always-open>
        <ul class="space-y-1.5">
            <li>
                <a class="flex items-center gap-x-3.5 py-2 px-2.5 <?= url_is('admin/dashboard') ? 'bg-gray-100 text-gray-800' : 'text-gray-700 hover:bg-gray-100' ?> text-sm rounded-lg" href="<?= base_url('admin/dashboard') ?>">
                    <i class="fas fa-tachometer-alt flex-shrink-0 size-4"></i>
                    Dashboard
                </a>
            </li>
            <li>
                <a class="flex items-center gap-x-3.5 py-2 px-2.5 <?= url_is('admin/orders*') ? 'bg-gray-100 text-gray-800' : 'text-gray-700 hover:bg-gray-100' ?> text-sm rounded-lg" href="<?= base_url('admin/orders') ?>">
                    <i class="fas fa-shopping-cart flex-shrink-0 size-4"></i>
                    Orders
                </a>
            </li>
            <li>
                <a class="flex items-center gap-x-3.5 py-2 px-2.5 <?= url_is('admin/inventory*') ? 'bg-gray-100 text-gray-800' : 'text-gray-700 hover:bg-gray-100' ?> text-sm rounded-lg" href="<?= base_url('admin/inventory') ?>">
                    <i class="fas fa-box flex-shrink-0 size-4"></i>
                    Inventory
                </a>
            </li>
            <li>
                <a class="flex items-center gap-x-3.5 py-2 px-2.5 <?= url_is('admin/students*') ? 'bg-gray-100 text-gray-800' : 'text-gray-700 hover:bg-gray-100' ?> text-sm rounded-lg" href="<?= base_url('admin/students') ?>">
                    <i class="fas fa-user-graduate flex-shrink-0 size-4"></i>
                    Members
                </a>
            </li>
            <li>
                <a class="flex items-center gap-x-3.5 py-2 px-2.5 <?= url_is('admin/reports*') ? 'bg-gray-100 text-gray-800' : 'text-gray-700 hover:bg-gray-100' ?> text-sm rounded-lg" href="<?= base_url('admin/reports') ?>">
                    <i class="fas fa-chart-bar flex-shrink-0 size-4"></i>
                    Reports
                </a>
            </li>
            <li>
                <a class="flex items-center gap-x-3.5 py-2 px-2.5 <?= url_is('admin/settings*') ? 'bg-gray-100 text-gray-800' : 'text-gray-700 hover:bg-gray-100' ?> text-sm rounded-lg" href="<?= base_url('admin/settings') ?>">
                    <i class="fas fa-cog flex-shrink-0 size-4"></i>
                    Settings
                </a>
            </li>
        </ul>
    </nav>
</aside>

<!-- Main Content -->
<div class="w-full lg:ps-64">
    <!-- Header -->
    <header class="sticky top-0 inset-x-0 flex flex-wrap sm:justify-start sm:flex-nowrap z-[48] w-full bg-white border-b text-sm py-2.5 sm:py-4 lg:ps-64">
        <nav class="flex basis-full items-center w-full mx-auto px-4 sm:px-6" aria-label="Global">
            <!-- Mobile Menu Button -->
            <div class="lg:hidden">
                <button type="button" class="size-8 flex justify-center items-center gap-x-2 border border-gray-200 text-gray-800 hover:text-gray-500 rounded-lg focus:outline-none focus:text-gray-500" data-hs-overlay="#sidebar" aria-controls="sidebar" aria-label="Toggle navigation">
                    <span class="sr-only">Toggle Navigation</span>
                    <i class="fas fa-bars"></i>
                </button>
            </div>

            <!-- Search -->
            <div class="w-full sm:w-auto sm:flex-1 flex justify-center sm:justify-start">
                <div class="max-w-xs">
                    <div class="relative">
                        <div class="absolute inset-y-0 start-0 flex items-center pointer-events-none z-20 ps-3.5">
                            <i class="fas fa-search text-gray-400"></i>
                        </div>
                        <input type="text" class="py-2 ps-10 pe-16 block w-full bg-gray-100 border-transparent rounded-lg text-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Search...">
                    </div>
                </div>
            </div>

            <!-- Right Side -->
            <div class="flex flex-row items-center justify-end gap-2">
                <!-- QR Scanner Button -->
                <button type="button" class="size-8 inline-flex justify-center items-center gap-x-2 text-sm font-semibold rounded-full border border-transparent text-gray-800 hover:bg-gray-100" id="openQrScanner">
                    <i class="fas fa-qrcode"></i>
                </button>

                <!-- Notifications -->
                <div class="hs-dropdown relative inline-flex">
                    <button id="hs-dropdown-notifications" type="button" class="size-8 inline-flex justify-center items-center gap-x-2 text-sm font-semibold rounded-full border border-transparent text-gray-800 hover:bg-gray-100">
                        <i class="fas fa-bell"></i>
                        <span class="sr-only">Notifications</span>
                    </button>

                    <div class="hs-dropdown-menu transition-[opacity,margin] duration hs-dropdown-open:opacity-100 opacity-0 hidden min-w-60 bg-white shadow-md rounded-lg p-2 mt-2" aria-labelledby="hs-dropdown-notifications">
                        <div class="py-2 first:pt-0 last:pb-0">
                            <span class="block py-2 px-3 text-xs font-medium uppercase text-gray-400">
                                Notifications
                            </span>
                            <a class="flex items-center gap-x-3.5 py-2 px-3 rounded-lg text-sm text-gray-800 hover:bg-gray-100" href="#">
                                <i class="fas fa-shopping-cart"></i>
                                New order received
                            </a>
                            <a class="flex items-center gap-x-3.5 py-2 px-3 rounded-lg text-sm text-gray-800 hover:bg-gray-100" href="#">
                                <i class="fas fa-exclamation-triangle"></i>
                                Low stock alert
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Profile Dropdown -->
                <div class="hs-dropdown relative inline-flex">
                    <button id="hs-dropdown-with-header" type="button" class="size-8 inline-flex justify-center items-center gap-x-2 text-sm font-semibold rounded-full border border-transparent text-gray-800 hover:bg-gray-100">
                        <img class="inline-block size-8 rounded-full" src="<?= base_url('placeholder.png') ?>" alt="Avatar">
                    </button>

                    <div class="hs-dropdown-menu transition-[opacity,margin] duration hs-dropdown-open:opacity-100 opacity-0 hidden min-w-60 bg-white shadow-md rounded-lg p-2 mt-2" aria-labelledby="hs-dropdown-with-header">
                        <div class="py-3 px-5 -m-2 bg-gray-100 rounded-t-lg">
                            <p class="text-sm text-gray-500">Signed in as</p>
                            <p class="text-sm font-medium text-gray-800"><?= esc(session()->get('admin_name')) ?></p>
                        </div>
                        <div class="mt-2 py-2 first:pt-0 last:pb-0">
                            <a class="flex items-center gap-x-3.5 py-2 px-3 rounded-lg text-sm text-gray-800 hover:bg-gray-100" href="<?= base_url('admin/profile') ?>">
                                <i class="fas fa-user"></i>
                                Profile
                            </a>
                            <a class="flex items-center gap-x-3.5 py-2 px-3 rounded-lg text-sm text-gray-800 hover:bg-gray-100" href="<?= base_url('admin/settings') ?>">
                                <i class="fas fa-cog"></i>
                                Settings
                            </a>
                            <div class="border-t border-gray-200 my-2"></div>
                            <a class="flex items-center gap-x-3.5 py-2 px-3 rounded-lg text-sm text-gray-800 hover:bg-gray-100" href="<?= base_url('admin/logout') ?>">
                                <i class="fas fa-sign-out-alt"></i>
                                Sign out
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </nav>
    </header>

    <!-- QR Scanner Modal -->
    <div id="hs-basic-modal" class="hs-overlay hidden size-full fixed top-0 start-0 z-[80] overflow-x-hidden overflow-y-auto pointer-events-none">
        <div class="hs-overlay-open:mt-7 hs-overlay-open:opacity-100 hs-overlay-open:duration-500 mt-0 opacity-0 ease-out transition-all sm:max-w-lg sm:w-full m-3 sm:mx-auto">
            <div class="flex flex-col bg-white border shadow-sm rounded-xl pointer-events-auto">
                <div class="flex justify-between items-center py-3 px-4 border-b">
                    <h3 class="font-bold text-gray-800">
                        QR Code Scanner
                    </h3>
                    <button type="button" class="flex justify-center items-center size-7 text-sm font-semibold rounded-full border border-transparent text-gray-800 hover:bg-gray-100" data-hs-overlay="#hs-basic-modal">
                        <span class="sr-only">Close</span>
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="p-4 overflow-y-auto">
                    <div id="qr-reader" style="width: 100%;"></div>
                </div>
                <div class="flex justify-end items-center gap-x-2 py-3 px-4 border-t">
                    <button type="button" class="py-2 px-3 inline-flex items-center gap-x-2 text-sm font-medium rounded-lg border border-gray-200 bg-white text-gray-800 shadow-sm hover:bg-gray-50" data-hs-overlay="#hs-basic-modal">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Header JavaScript -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize PrelineUI components
        if (window.HSStaticMethods) {
            window.HSStaticMethods.autoInit();
        }
        
        // QR Scanner functionality
        const openQrScanner = document.getElementById('openQrScanner');
        if (openQrScanner) {
            openQrScanner.addEventListener('click', function() {
                HSOverlay.open(document.querySelector('#hs-basic-modal'));
            });
        }
    });
    </script>

<?php endif; ?> 