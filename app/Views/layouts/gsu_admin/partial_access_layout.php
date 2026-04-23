<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token-name" content="<?= csrf_token() ?>">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <title><?= $this->renderSection('page_title') ?: 'GSU Admin - Approved Applications' ?></title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?= base_url('favicon.ico') ?>">
    
    <!-- Tailwind CSS - Compiled Version -->
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
    
    <!-- Tailwind CDN as Fallback -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#3C50E0',
                        secondary: '#80CAEE',
                        stroke: '#E2E8F0',
                        gray: '#EFF4FB',
                        'gray-2': '#F7F9FC',
                        'gray-3': '#FAFAFA',
                        graydark: '#333A48',
                        bodydark: '#64748B',
                        bodydark1: '#DEE4EE',
                        bodydark2: '#8A99AF',
                        black: '#1C2434',
                        'meta-1': '#DC3545',
                        'meta-2': '#EFF2F7',
                        'meta-3': '#10B981',
                        'meta-4': '#313D4A',
                        'meta-5': '#259AE6',
                        'meta-6': '#FFBA00',
                        'meta-7': '#FF6766',
                        'meta-8': '#F0950C',
                        'meta-9': '#E5E7EB',
                        'meta-10': '#0FADCF',
                        success: '#219653',
                        danger: '#D34053',
                        warning: '#FFA70B',
                        'gsu-blue': '#1e40af',
                        'gsu-dark': '#1e293b',
                        'gsu-gold': '#f59e0b',
                        'gsu-accent': '#3b82f6'
                    },
                    spacing: {
                        '280': '70rem'
                    },
                    fontSize: {
                        'title-xxl': ['44px', '55px'],
                        'title-xl': ['36px', '45px'],
                        'title-lg': ['24px', '30px'],
                        'title-md': ['20px', '26px'],
                        'title-sm': ['18px', '24px']
                    },
                    boxShadow: {
                        'default': '0px 8px 13px -3px rgba(0, 0, 0, 0.07)',
                        'card': '0px 1px 3px rgba(0, 0, 0, 0.12)',
                        'card-2': '0px 1px 2px rgba(0, 0, 0, 0.05)',
                        'switcher': '0px 2px 4px rgba(0, 0, 0, 0.2)',
                        '4': '0px 4px 6px -1px rgba(0, 0, 0, 0.1), 0px 2px 4px -1px rgba(0, 0, 0, 0.06)',
                        '6': '0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05)'
                    }
                }
            }
        }
    </script>
    
    <!-- Alpine.js -->
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- QR Scanner Local Library -->
    <script src="<?= base_url('qr-scanner-master/qr-scanner.umd.min.js') ?>"></script>
    
    <!-- QR Scanner Styles -->
    <style>
        /* QR Scanner Modal Styling */
        .qr-modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.75);
            backdrop-filter: blur(8px);
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .qr-modal-content {
            background: #ffffff;
            border-radius: 20px;
            max-width: 560px;
            width: 90%;
            max-height: 90vh;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
            animation: modalSlideIn 0.3s ease;
            display: flex;
            flex-direction: column;
        }
        
        .qr-modal-header {
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
            padding: 20px 24px;
            border-radius: 20px 20px 0 0;
            margin: 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .qr-modal-header h4 {
            color: #ffffff;
            margin: 0;
            font-weight: 600;
            font-size: 1.25rem;
        }
        
        .qr-modal-header .btn-close {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            opacity: 1;
            border-radius: 50%;
            width: 32px;
            height: 32px;
            padding: 0;
            color: white;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .qr-modal-header .btn-close:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        
        .qr-modal-body {
            padding: 24px;
            background: #ffffff;
            flex: 1;
            overflow-y: auto;
        }
        
        .qr-modal-footer {
            padding: 16px 24px;
            background: #f8f9fa;
            border-radius: 0 0 20px 20px;
            border-top: 1px solid #e9ecef;
        }
        
        .qr-scanner-container {
            position: relative;
            border-radius: 12px;
            overflow: hidden;
            background: #f8f9fa;
            min-height: 400px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        
        #qr-video {
            width: 100%;
            height: 400px;
            object-fit: cover;
            border-radius: 12px;
            background: #000;
        }
        
        #qr-loading {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(248, 249, 250, 0.95);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            z-index: 2;
        }
        
        #scanner-status {
            border-radius: 8px;
            border: none;
            font-size: 0.9rem;
        }
        
        .qr-scanner-button { 
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
            border: none;
            transition: all 0.3s ease;
        }
        
        .qr-scanner-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(30, 64, 175, 0.4);
        }
        
        /* Sticker Result Modal */
        .sticker-result-modal {
            max-width: 600px;
            max-height: 85vh;
        }
        
        .sticker-result-modal .qr-modal-body {
            max-height: 60vh;
            overflow-y: auto;
        }
    </style>
</head>

<body class="font-inter bg-slate-50 antialiased" x-data="{ sidebarOpen: false, userMenuOpen: false }">
    <!-- Top Navigation Bar (Simplified for Partial Access) -->
    <header class="sticky top-0 z-40 bg-white border-b border-slate-200 shadow-sm">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex h-16 items-center justify-between">
                <!-- Left Section: Logo -->
                <div class="flex items-center">
                    <!-- Mobile menu button -->
                    <button @click="sidebarOpen = true" 
                            class="lg:hidden -ml-2 mr-2 h-10 w-10 rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-600">
                        <i class="fas fa-bars text-lg"></i>
                    </button>
                    
                    <!-- Logo -->
                    <div class="flex items-center space-x-3">
                        <a href="<?= base_url('gsu/vehicle-pass/approved') ?>" class="flex items-center space-x-3">
                            <img src="https://iili.io/K2vC8c7.th.png" 
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';" 
                                 alt="ProdAXsys" class="h-10 w-auto object-contain" />
                            <div class="hidden h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-gsu-blue to-gsu-accent shadow-lg">
                                <i class="fas fa-shield-alt text-white text-lg"></i>
                            </div>
                        </a>
                        <div class="hidden sm:block">
                            <h1 class="text-xl font-bold text-slate-900">CSPC GSU</h1>
                            <p class="text-xs text-slate-500 -mt-0.5">Approved Applications</p>
                        </div>
                    </div>

                    <!-- Simple Navigation (Desktop) -->
                    <nav class="hidden lg:ml-8 lg:flex lg:space-x-1">
                        <a href="<?= base_url('gsu/vehicle-pass/approved') ?>" 
                           class="flex items-center px-4 py-2 text-slate-700 hover:bg-slate-100 rounded-lg font-medium">
                            <i class="fas fa-check-circle mr-2"></i>
                            <span>Approved Applications</span>
                        </a>
                        
                        <!-- Access level indicator -->
                        <div class="flex items-center px-3 py-2 text-sm bg-amber-100 text-amber-800 rounded-lg">
                            <i class="fas fa-info-circle mr-2"></i>
                            <span class="font-medium">Partial Access</span>
                        </div>
                    </nav>
                </div>

                <!-- Right Section: QR Scanner + User Menu -->
                <div class="flex items-center space-x-3">
                    <!-- QR Scanner Button -->
                    <button onclick="openQRScanner()" 
                            class="qr-scanner-button flex items-center space-x-2 px-4 py-2 rounded-lg text-white font-medium hover:shadow-lg transition-all duration-200"
                            title="Scan Sticker QR Code">
                        <i class="fas fa-qrcode"></i>
                        <span class="hidden sm:inline">Scan Sticker</span>
                    </button>
                    
                    <!-- User Menu -->
                    <div class="relative" @click.away="userMenuOpen = false">
                        <button @click="userMenuOpen = !userMenuOpen"
                                class="flex items-center space-x-3 rounded-lg p-2 hover:bg-slate-100 transition-colors duration-200">
                            <div class="h-8 w-8 rounded-lg bg-gradient-to-br from-gsu-blue to-gsu-accent flex items-center justify-center">
                                <i class="fas fa-user-shield text-white text-sm"></i>
                            </div>
                            <div class="hidden md:block text-left">
                                <p class="text-sm font-medium text-slate-900"><?= esc($gsu_admin['name'] ?? 'GSU Admin') ?></p>
                                <p class="text-xs text-slate-500">Partial Access</p>
                            </div>
                            <i class="fas fa-chevron-down text-slate-400 text-xs transition-transform duration-200" 
                               :class="{ 'rotate-180': userMenuOpen }"></i>
                        </button>

                        <!-- User dropdown -->
                        <div x-show="userMenuOpen"
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 scale-95"
                             x-transition:enter-end="opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-75"
                             x-transition:leave-start="opacity-100 scale-100"
                             x-transition:leave-end="opacity-0 scale-95"
                             class="absolute right-0 mt-2 w-64 rounded-xl bg-white shadow-xl border border-slate-200 z-50">
                            <div class="p-4 border-b border-slate-200">
                                <div class="flex items-center space-x-3">
                                    <div class="h-10 w-10 rounded-lg bg-gradient-to-br from-gsu-blue to-gsu-accent flex items-center justify-center">
                                        <i class="fas fa-user-shield text-white"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-slate-900"><?= esc($gsu_admin['name'] ?? 'GSU Admin') ?></p>
                                        <p class="text-xs text-slate-500">Partial Access</p>
                                    </div>
                                </div>
                            </div>
                            <div class="p-2">
                                <div class="border-t border-slate-200 my-2"></div>
                                <button onclick="confirmLogout()" 
                                        class="flex items-center w-full px-3 py-2 text-sm text-red-600 hover:bg-red-50 rounded-lg transition-colors duration-200">
                                    <i class="fas fa-sign-out-alt mr-3 w-4"></i>
                                    Sign Out
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Mobile Sidebar (Simplified) -->
    <div x-show="sidebarOpen" 
         @click="sidebarOpen = false"
         class="fixed inset-0 bg-black bg-opacity-50 z-40 lg:hidden"
         x-transition:enter="transition-opacity ease-linear duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-300"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"></div>

    <div :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
         class="fixed inset-y-0 left-0 z-50 w-80 bg-white shadow-xl transform transition-transform duration-300 ease-in-out lg:hidden">
        
        <!-- Mobile Sidebar Header -->
        <div class="flex items-center justify-between h-16 px-6 bg-gradient-to-r from-gsu-blue to-gsu-dark border-b border-slate-200">
            <div class="flex items-center space-x-3">
                <div class="w-8 h-8 bg-gsu-gold rounded-xl flex items-center justify-center">
                    <i class="fas fa-shield-alt text-white text-sm"></i>
                </div>
                <div class="text-white">
                    <h2 class="font-bold text-sm">CSPC GSU</h2>
                    <p class="text-xs opacity-90">Partial Access</p>
                </div>
            </div>
            <button @click="sidebarOpen = false" class="text-white hover:text-amber-300">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>

        <!-- Mobile Navigation -->
        <nav class="p-6 space-y-2 flex-1 overflow-y-auto">
            <div class="space-y-1">
                <a href="<?= base_url('gsu/vehicle-pass/approved') ?>" 
                   class="flex items-center p-3 rounded-lg text-slate-700 hover:bg-slate-100 bg-blue-50 text-gsu-blue">
                    <i class="fas fa-check-circle w-5 mr-3"></i>
                    <span class="font-medium">Approved Applications</span>
                </a>
            </div>
            
            <div class="pt-6 border-t border-slate-200">
                <div class="bg-amber-50 border border-amber-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <i class="fas fa-info-circle text-amber-600 mr-3"></i>
                        <div>
                            <p class="text-sm font-medium text-amber-800">Partial Access Account</p>
                            <p class="text-xs text-amber-600 mt-1">You can only view approved applications</p>
                        </div>
                    </div>
                </div>
            </div>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="lg:pl-0">
        <!-- Breadcrumb -->
        <div class="bg-white border-b border-slate-200 px-4 py-3 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-7xl">
                <nav class="flex items-center space-x-1 text-sm">
                    <a href="<?= base_url('gsu/vehicle-pass/approved') ?>" class="flex items-center text-slate-500 hover:text-gsu-blue">
                        <i class="fas fa-home mr-1"></i>
                        Home
                    </a>
                    <span class="mx-2 text-slate-400">/</span>
                    <span class="text-slate-900 font-medium">
                        <?= $this->renderSection('page_title') ?: 'Approved Applications' ?>
                    </span>
                </nav>
            </div>
        </div>

        <!-- Page Content -->
        <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
            <?= $this->renderSection('content') ?>
        </main>
    </div>

    <!-- Logout Confirmation Modal -->
    <div id="logout-modal" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-2xl shadow-xl p-6 w-full max-w-md mx-4 transform scale-95 opacity-0 transition-all duration-200" id="logout-modal-content">
            <div class="flex items-center justify-center w-14 h-14 mx-auto bg-red-100 rounded-full mb-4">
                <i class="fas fa-sign-out-alt text-red-600 text-xl"></i>
            </div>
            <h3 class="text-xl font-semibold text-slate-900 text-center mb-2">Confirm Sign Out</h3>
            <p class="text-slate-600 text-center mb-8">Are you sure you want to sign out from the GSU Admin Panel?</p>
            <div class="flex space-x-3">
                <button onclick="hideLogoutModal()" 
                        class="flex-1 px-4 py-3 text-slate-700 bg-slate-100 rounded-xl hover:bg-slate-200 font-medium transition-colors duration-200">
                    Cancel
                </button>
                <a href="<?= base_url('gsu/logout') ?>" 
                   class="flex-1 px-4 py-3 bg-red-600 text-white rounded-xl hover:bg-red-700 font-medium transition-colors duration-200 text-center">
                    Sign Out
                </a>
            </div>
        </div>
    </div>

    <!-- Toast Notifications -->
    <div id="toast-container" class="fixed top-4 right-4 z-50 space-y-2"></div>

    <!-- QR Scanner Modal -->
    <div id="qr-scanner-modal" class="qr-modal-overlay" onclick="closeQRScannerOnBackdrop(event)">
        <div class="qr-modal-content">
            <div class="qr-modal-header">
                <h4><i class="fas fa-tag mr-2"></i>Sticker QR Scanner</h4>
                <button class="btn-close" onclick="closeQRScanner()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="qr-modal-body">
                <div class="qr-scanner-container">
                    <video id="qr-video" playsinline></video>
                    <div id="qr-loading">
                        <div class="mb-3">
                            <i class="fas fa-camera text-4xl text-slate-400"></i>
                        </div>
                        <div class="text-center">
                            <h6 class="font-semibold text-slate-700 mb-1">Camera Loading...</h6>
                            <p class="text-sm text-slate-500">Please allow camera access when prompted</p>
                        </div>
                    </div>
                </div>
                <div id="scanner-status" class="mt-3 p-3 bg-blue-100 text-blue-800 text-center rounded-lg">
                    <i class="fas fa-search mr-2"></i>
                    <span id="scanner-status-text">Point camera at a Sticker QR code (format: STICKER:SN00001)</span>
                </div>
            </div>
            <div class="qr-modal-footer text-center">
                <p class="text-sm text-slate-500">
                    <i class="fas fa-info-circle mr-1"></i>
                    Only sticker QR codes are accepted (e.g., STICKER:SN00001)
                </p>
            </div>
        </div>
    </div>

    <!-- Sticker Result Modal -->
    <div id="sticker-result-modal" class="qr-modal-overlay" onclick="closeStickerResultOnBackdrop(event)">
        <div class="qr-modal-content sticker-result-modal">
            <div class="qr-modal-header">
                <h4><i class="fas fa-tag mr-2"></i>Sticker Information</h4>
                <button class="btn-close" onclick="closeStickerResultModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="qr-modal-body" id="sticker-result-content">
                <!-- Content will be dynamically inserted -->
            </div>
            <div class="qr-modal-footer flex justify-end gap-3">
                <button onclick="closeStickerResultModal()" 
                        class="px-4 py-2 bg-slate-100 text-slate-700 rounded-lg hover:bg-slate-200 font-medium transition-colors">
                    Close
                </button>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script>
        // Global configuration
        window.GSU_CONFIG = {
            baseUrl: '<?= base_url() ?>',
            csrfToken: '<?= csrf_hash() ?>',
            access_level: 'partial'
        };

        // Enhanced toast notification system
        window.Utils = {
            showToast: function(message, type = 'info', duration = 5000) {
                const container = document.getElementById('toast-container');
                const toast = document.createElement('div');
                
                const icons = {
                    success: 'fas fa-check-circle',
                    error: 'fas fa-exclamation-circle',
                    warning: 'fas fa-exclamation-triangle',
                    info: 'fas fa-info-circle'
                };

                const colors = {
                    success: 'bg-green-600 text-white',
                    error: 'bg-red-600 text-white',
                    warning: 'bg-amber-500 text-white',
                    info: 'bg-blue-600 text-white'
                };

                toast.className = `${colors[type] || colors.info} px-6 py-4 rounded-xl shadow-lg transform translate-x-full transition-all duration-300 max-w-96 backdrop-blur-sm`;
                toast.innerHTML = `
                    <div class="flex items-center space-x-3">
                        <i class="${icons[type] || icons.info} text-lg"></i>
                        <div class="flex-1">
                            <p class="font-medium text-sm">${message}</p>
                        </div>
                        <button onclick="this.parentElement.parentElement.remove()" class="text-white/75 hover:text-white transition-colors">
                            <i class="fas fa-times text-sm"></i>
                        </button>
                    </div>
                `;
                
                container.appendChild(toast);
                
                setTimeout(() => toast.classList.remove('translate-x-full'), 100);
                setTimeout(() => {
                    toast.classList.add('translate-x-full');
                    setTimeout(() => toast.remove(), 300);
                }, duration);
            }
        };

        // Enhanced logout functions
        function confirmLogout() {
            const modal = document.getElementById('logout-modal');
            const content = document.getElementById('logout-modal-content');
            modal.classList.remove('hidden');
            setTimeout(() => {
                content.classList.remove('scale-95', 'opacity-0');
                content.classList.add('scale-100', 'opacity-100');
            }, 10);
        }

        function hideLogoutModal() {
            const modal = document.getElementById('logout-modal');
            const content = document.getElementById('logout-modal-content');
            content.classList.remove('scale-100', 'opacity-100');
            content.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 200);
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            console.log('🚀 GSU Admin Partial Access Panel loaded');
            
            // Close modal with Escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    hideLogoutModal();
                    closeQRScanner();
                    closeStickerResultModal();
                }
            });
        });

        // ============================================
        // QR SCANNER FUNCTIONALITY - STICKER ONLY
        // ============================================
        let qrScanner = null;
        let isScanning = false;

        // Open QR Scanner Modal
        function openQRScanner() {
            const modal = document.getElementById('qr-scanner-modal');
            modal.style.display = 'flex';
            updateScannerStatus('Initializing camera...', 'info');
            initQRScanner();
        }

        // Close QR Scanner Modal
        function closeQRScanner() {
            const modal = document.getElementById('qr-scanner-modal');
            modal.style.display = 'none';
            stopQRScanner();
        }

        // Close when clicking on backdrop
        function closeQRScannerOnBackdrop(event) {
            if (event.target.id === 'qr-scanner-modal') {
                closeQRScanner();
            }
        }

        // Initialize QR Scanner
        async function initQRScanner() {
            try {
                const videoElem = document.getElementById('qr-video');
                const loadingElem = document.getElementById('qr-loading');

                // Check if QrScanner is available
                if (typeof QrScanner === 'undefined') {
                    updateScannerStatus('QR Scanner library not loaded. Please refresh the page.', 'error');
                    return;
                }

                // Check camera availability
                const hasCamera = await QrScanner.hasCamera();
                if (!hasCamera) {
                    updateScannerStatus('No camera found on this device.', 'error');
                    return;
                }

                // Stop existing scanner if any
                if (qrScanner) {
                    qrScanner.stop();
                    qrScanner.destroy();
                }

                // Create new scanner instance
                qrScanner = new QrScanner(
                    videoElem,
                    result => handleQRScanResult(result),
                    {
                        preferredCamera: 'environment',
                        highlightScanRegion: true,
                        highlightCodeOutline: true,
                        maxScansPerSecond: 3
                    }
                );

                // Start the scanner
                await qrScanner.start();
                isScanning = true;
                loadingElem.style.display = 'none';
                updateScannerStatus('Scanner active - point at a Sticker QR code (STICKER:SN00001)', 'success');
                console.log('✅ QR Scanner started successfully');

            } catch (error) {
                console.error('❌ QR Scanner initialization error:', error);
                let errorMessage = 'Failed to initialize camera.';
                
                if (error.name === 'NotAllowedError') {
                    errorMessage = 'Camera access denied. Please allow camera permissions.';
                } else if (error.name === 'NotFoundError') {
                    errorMessage = 'No camera found on this device.';
                } else if (error.name === 'NotReadableError') {
                    errorMessage = 'Camera is in use by another application.';
                }
                
                updateScannerStatus(errorMessage, 'error');
            }
        }

        // Stop QR Scanner
        function stopQRScanner() {
            if (qrScanner) {
                try {
                    qrScanner.stop();
                    qrScanner.destroy();
                    qrScanner = null;
                    isScanning = false;
                    console.log('🛑 QR Scanner stopped');
                } catch (error) {
                    console.warn('Error stopping scanner:', error);
                }
            }
            
            // Reset loading state
            const loadingElem = document.getElementById('qr-loading');
            if (loadingElem) {
                loadingElem.style.display = 'flex';
            }
        }

        // Handle QR Scan Result - STICKER FORMAT ONLY
        async function handleQRScanResult(result) {
            if (!isScanning) return;
            
            const qrData = result.data.trim();
            console.log('📱 QR Code scanned:', qrData);
            
            // Prevent multiple scans
            isScanning = false;
            updateScannerStatus('Processing QR code...', 'info');
            
            try {
                // Check if it matches STICKER:SNXXXXX format
                const stickerMatch = qrData.match(/^STICKER:([A-Z0-9]+)$/i);
                
                if (stickerMatch) {
                    const stickerNumber = stickerMatch[1].toUpperCase();
                    console.log('🏷️ Sticker number detected:', stickerNumber);
                    updateScannerStatus('Sticker found! Looking up details...', 'success');
                    
                    // Close scanner and lookup the sticker
                    closeQRScanner();
                    await lookupStickerNumber(stickerNumber);
                    
                } else {
                    // Invalid format - not a sticker QR code
                    console.log('❌ Invalid format. Expected STICKER:SNXXXXX, got:', qrData);
                    updateScannerStatus('Invalid QR format. Only sticker QR codes are accepted (e.g., STICKER:SN00001)', 'error');
                    
                    // Allow scanning again after 2 seconds
                    setTimeout(() => {
                        isScanning = true;
                        updateScannerStatus('Scanner active - point at a Sticker QR code (STICKER:SN00001)', 'success');
                    }, 2000);
                }

            } catch (error) {
                console.error('Error processing QR code:', error);
                updateScannerStatus('Error processing QR code. Please try again.', 'error');
                
                setTimeout(() => {
                    isScanning = true;
                    updateScannerStatus('Scanner active - point at a Sticker QR code (STICKER:SN00001)', 'success');
                }, 2000);
            }
        }

        // Lookup sticker by number
        async function lookupStickerNumber(stickerNumber) {
            try {
                const response = await fetch(window.GSU_CONFIG.baseUrl + 'gsu/api/lookup-sticker', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ sticker_number: stickerNumber })
                });

                const data = await response.json();
                console.log('📦 Sticker lookup response:', data);
                
                showStickerResultModal(stickerNumber, data);
                
            } catch (error) {
                console.error('Lookup error:', error);
                window.Utils.showToast('Error looking up sticker. Please try again.', 'error');
            }
        }

        // Show sticker result modal
        function showStickerResultModal(stickerNumber, data) {
            const modal = document.getElementById('sticker-result-modal');
            const content = document.getElementById('sticker-result-content');
            
            // Helper function to get sticker type badge with color coding
            const getStickerTypeBadge = (stickerType) => {
                if (!stickerType) return '';
                
                const typeConfig = {
                    'employee': { label: 'Employee Sticker', bgClass: 'bg-orange-100', textClass: 'text-orange-800', icon: 'fa-briefcase' },
                    'student': { label: 'Student Sticker', bgClass: 'bg-blue-100', textClass: 'text-blue-800', icon: 'fa-graduation-cap' },
                    'visitor': { label: 'Visitor Sticker', bgClass: 'bg-purple-100', textClass: 'text-purple-800', icon: 'fa-user-tag' }
                };
                
                const config = typeConfig[stickerType.toLowerCase()] || { label: stickerType, bgClass: 'bg-gray-100', textClass: 'text-gray-800', icon: 'fa-tag' };
                
                return `<span class="inline-flex items-center px-3 py-1.5 ${config.bgClass} ${config.textClass} rounded-full text-sm font-semibold">
                    <i class="fas ${config.icon} mr-1.5"></i>${config.label}
                </span>`;
            };
            
            let html = '';
            
            if (data.success && data.is_assigned) {
                // Sticker is assigned to an application
                const app = data.application;
                const stickerTypeBadge = getStickerTypeBadge(data.sticker_type);
                
                // Format dates
                const formatDate = (dateStr) => {
                    if (!dateStr) return 'N/A';
                    const date = new Date(dateStr);
                    return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
                };
                
                // Format vehicle type
                const vehicleTypeLabel = app.vehicle_type === '4_wheel' ? '4-Wheel Vehicle' : 'Motorcycle';
                const vehicleTypeIcon = app.vehicle_type === '4_wheel' ? 'fa-car' : 'fa-motorcycle';
                const vehicleTypeClass = app.vehicle_type === '4_wheel' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800';
                
                // Format applicant type
                const applicantTypeLabel = (app.applicant_type || 'student').charAt(0).toUpperCase() + (app.applicant_type || 'student').slice(1);
                
                // Check sticker validity
                let validityBadge = '';
                if (app.sticker_valid_until) {
                    const validUntil = new Date(app.sticker_valid_until);
                    const now = new Date();
                    const daysLeft = Math.ceil((validUntil - now) / (1000 * 60 * 60 * 24));
                    if (daysLeft < 0) {
                        validityBadge = '<span class="px-2 py-0.5 bg-red-100 text-red-800 rounded text-xs font-medium"><i class="fas fa-ban mr-1"></i>Expired</span>';
                    } else if (daysLeft <= 30) {
                        validityBadge = `<span class="px-2 py-0.5 bg-amber-100 text-amber-800 rounded text-xs font-medium"><i class="fas fa-clock mr-1"></i>${daysLeft} days left</span>`;
                    } else {
                        validityBadge = '<span class="px-2 py-0.5 bg-green-100 text-green-800 rounded text-xs font-medium"><i class="fas fa-check mr-1"></i>Valid</span>';
                    }
                }
                
                html = `
                    <div class="text-center mb-6">
                        <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-tag text-green-600 text-2xl"></i>
                        </div>
                        <h3 class="text-xl font-bold text-slate-900">${stickerNumber}</h3>
                        ${stickerTypeBadge ? `<div class="mt-2">${stickerTypeBadge}</div>` : ''}
                        <p class="text-sm text-green-600 font-medium mt-2">
                            <i class="fas fa-check-circle mr-1"></i>Assigned to Application
                        </p>
                    </div>
                    
                    <!-- Application Information Section -->
                    <div class="mb-4">
                        <h4 class="text-sm font-semibold text-slate-700 mb-2 flex items-center">
                            <i class="fas fa-file-alt text-primary mr-2"></i>Application Information
                        </h4>
                        <div class="bg-slate-50 rounded-xl p-4 space-y-2">
                            <div class="flex justify-between items-center py-2 border-b border-slate-200">
                                <span class="text-slate-600 text-sm">Application #</span>
                                <span class="font-semibold text-primary">${app.application_number || 'N/A'}</span>
                            </div>
                            ${data.sticker_type ? `
                            <div class="flex justify-between items-center py-2 border-b border-slate-200">
                                <span class="text-slate-600 text-sm">Sticker Type</span>
                                ${getStickerTypeBadge(data.sticker_type)}
                            </div>
                            ` : ''}
                            <div class="flex justify-between items-center py-2 border-b border-slate-200">
                                <span class="text-slate-600 text-sm">Applicant Type</span>
                                <span class="px-2 py-1 bg-primary/10 text-primary rounded text-xs font-medium">${applicantTypeLabel}</span>
                            </div>
                            <div class="flex justify-between items-center py-2 border-b border-slate-200">
                                <span class="text-slate-600 text-sm">Sticker Assigned</span>
                                <span class="text-slate-900 text-sm">${formatDate(app.sticker_assigned_at)}</span>
                            </div>
                            <div class="flex justify-between items-center py-2 border-b border-slate-200">
                                <span class="text-slate-600 text-sm">Valid Until</span>
                                <div class="flex items-center gap-2">
                                    <span class="text-slate-900 text-sm">${formatDate(app.sticker_valid_until)}</span>
                                    ${validityBadge}
                                </div>
                            </div>

                        </div>
                    </div>
                    
                    <!-- Applicant Information Section -->
                    <div class="mb-4">
                        <h4 class="text-sm font-semibold text-slate-700 mb-2 flex items-center">
                            <i class="fas fa-user text-primary mr-2"></i>Applicant Information
                        </h4>
                        <div class="bg-slate-50 rounded-xl p-4 space-y-2">
                            <div class="flex justify-between items-center py-2 border-b border-slate-200">
                                <span class="text-slate-600 text-sm">Full Name</span>
                                <span class="font-medium text-slate-900">${app.applicant_name || app.name || app.student_name || 'N/A'}</span>
                            </div>
                            ${app.student_id_number ? `
                            <div class="flex justify-between items-center py-2 border-b border-slate-200">
                                <span class="text-slate-600 text-sm">Student ID</span>
                                <span class="font-mono text-slate-900">${app.student_id_number}</span>
                            </div>
                            ` : ''}

                            ${app.phone ? `
                            <div class="flex justify-between items-center py-2 border-b border-slate-200">
                                <span class="text-slate-600 text-sm">Phone</span>
                                <span class="text-slate-900">${app.phone}</span>
                            </div>
                            ` : ''}
                            ${app.college ? `
                            <div class="flex justify-between items-center py-2 border-b border-slate-200">
                                <span class="text-slate-600 text-sm">College</span>
                                <span class="text-slate-900 text-sm">${app.college}</span>
                            </div>
                            ` : ''}
                            ${app.program ? `
                            <div class="flex justify-between items-center py-2">
                                <span class="text-slate-600 text-sm">Program</span>
                                <span class="text-slate-900 text-sm truncate max-w-[200px]">${app.program}</span>
                            </div>
                            ` : ''}
                        </div>
                    </div>
                    
                    <!-- Vehicle Information Section -->
                    <div class="mb-4">
                        <h4 class="text-sm font-semibold text-slate-700 mb-2 flex items-center">
                            <i class="fas ${vehicleTypeIcon} text-primary mr-2"></i>Vehicle Information
                        </h4>
                        <div class="bg-slate-50 rounded-xl p-4 space-y-2">
                            <div class="flex justify-between items-center py-2 border-b border-slate-200">
                                <span class="text-slate-600 text-sm">Vehicle Type</span>
                                <span class="px-2 py-1 ${vehicleTypeClass} rounded text-xs font-medium">
                                    <i class="fas ${vehicleTypeIcon} mr-1"></i>${vehicleTypeLabel}
                                </span>
                            </div>
                            <div class="flex justify-between items-center py-2 border-b border-slate-200">
                                <span class="text-slate-600 text-sm">Make</span>
                                <span class="font-medium text-slate-900">${app.vehicle_make || 'N/A'}</span>
                            </div>
                            <div class="flex justify-between items-center py-2 border-b border-slate-200">
                                <span class="text-slate-600 text-sm">Model</span>
                                <span class="font-medium text-slate-900">${app.vehicle_model || 'N/A'}</span>
                            </div>
                            ${app.vehicle_year ? `
                            <div class="flex justify-between items-center py-2 border-b border-slate-200">
                                <span class="text-slate-600 text-sm">Year</span>
                                <span class="text-slate-900">${app.vehicle_year}</span>
                            </div>
                            ` : ''}
                            ${app.vehicle_color ? `
                            <div class="flex justify-between items-center py-2 border-b border-slate-200">
                                <span class="text-slate-600 text-sm">Color</span>
                                <span class="text-slate-900">${app.vehicle_color}</span>
                            </div>
                            ` : ''}
                            <div class="flex justify-between items-center py-2">
                                <span class="text-slate-600 text-sm">Plate Number</span>
                                <span class="font-mono font-bold text-slate-900 bg-slate-200 px-2 py-1 rounded">${app.plate_number || 'N/A'}</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="p-3 bg-amber-50 border border-amber-200 rounded-lg">
                        <div class="flex items-start">
                            <i class="fas fa-info-circle text-amber-600 mr-2 mt-0.5"></i>
                            <p class="text-sm text-amber-800">
                                <strong>View Only:</strong> You have partial access and cannot modify this application.
                            </p>
                        </div>
                    </div>
                `;
                
            } else if (data.success && !data.is_assigned) {
                // Sticker exists but not assigned
                const stickerTypeBadge = getStickerTypeBadge(data.sticker_type);
                
                html = `
                    <div class="text-center mb-6">
                        <div class="w-16 h-16 bg-amber-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-tag text-amber-600 text-2xl"></i>
                        </div>
                        <h3 class="text-xl font-bold text-slate-900">${stickerNumber}</h3>
                        ${stickerTypeBadge ? `<div class="mt-2">${stickerTypeBadge}</div>` : ''}
                        <p class="text-sm text-amber-600 font-medium mt-2">
                            <i class="fas fa-exclamation-circle mr-1"></i>Not Yet Assigned
                        </p>
                    </div>
                    
                    <div class="bg-slate-50 rounded-xl p-4">
                        ${data.sticker_type ? `
                        <div class="flex justify-between items-center py-2 border-b border-slate-200">
                            <span class="text-slate-600 text-sm">Sticker Type</span>
                            ${getStickerTypeBadge(data.sticker_type)}
                        </div>
                        ` : ''}
                        <div class="flex justify-between items-center py-2 border-b border-slate-200">
                            <span class="text-slate-600 text-sm">Sticker Status</span>
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                ${data.sticker_status || 'Available'}
                            </span>
                        </div>
                        <div class="flex justify-between items-center py-2">
                            <span class="text-slate-600 text-sm">Created</span>
                            <span class="text-slate-900">${data.created_at || 'N/A'}</span>
                        </div>
                    </div>
                    
                    <div class="mt-4 p-3 bg-slate-100 border border-slate-200 rounded-lg">
                        <div class="flex items-start">
                            <i class="fas fa-lock text-slate-500 mr-2 mt-0.5"></i>
                            <p class="text-sm text-slate-600">
                                <strong>View Only:</strong> This sticker is not yet assigned to any application. You have partial access and cannot assign stickers.
                            </p>
                        </div>
                    </div>
                `;
                
            } else {
                // Sticker not found
                html = `
                    <div class="text-center mb-6">
                        <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-times text-red-600 text-2xl"></i>
                        </div>
                        <h3 class="text-xl font-bold text-slate-900">${stickerNumber}</h3>
                        <p class="text-sm text-red-600 font-medium mt-1">
                            <i class="fas fa-times-circle mr-1"></i>Sticker Not Found
                        </p>
                    </div>
                    
                    <div class="bg-red-50 rounded-xl p-4 text-center">
                        <p class="text-sm text-red-800">
                            ${data.message || 'This sticker number does not exist in the system.'}
                        </p>
                    </div>
                `;
            }
            
            content.innerHTML = html;
            modal.style.display = 'flex';
        }

        // Format approval stage for display
        function formatApprovalStage(stage) {
            const stages = {
                'pending': 'Pending',
                'gsu_approved': 'GSU Approved',
                'sticker_assigned': 'Sticker Assigned',
                'payment_completed': 'Payment Completed',
                'partially_approved': 'Partially Approved',
                'fully_approved': 'Fully Approved'
            };
            return stages[stage] || stage || 'Unknown';
        }

        // Close sticker result modal
        function closeStickerResultModal() {
            const modal = document.getElementById('sticker-result-modal');
            modal.style.display = 'none';
        }

        // Close when clicking on backdrop
        function closeStickerResultOnBackdrop(event) {
            if (event.target.id === 'sticker-result-modal') {
                closeStickerResultModal();
            }
        }

        // Update scanner status display
        function updateScannerStatus(message, type = 'info') {
            const statusDiv = document.getElementById('scanner-status');
            const statusText = document.getElementById('scanner-status-text');
            
            if (!statusDiv || !statusText) return;
            
            // Remove all status classes
            statusDiv.classList.remove('bg-blue-100', 'text-blue-800', 'bg-green-100', 'text-green-800', 'bg-red-100', 'text-red-800', 'bg-amber-100', 'text-amber-800');
            
            // Add appropriate classes based on type
            switch (type) {
                case 'success':
                    statusDiv.classList.add('bg-green-100', 'text-green-800');
                    break;
                case 'error':
                    statusDiv.classList.add('bg-red-100', 'text-red-800');
                    break;
                case 'warning':
                    statusDiv.classList.add('bg-amber-100', 'text-amber-800');
                    break;
                default:
                    statusDiv.classList.add('bg-blue-100', 'text-blue-800');
            }
            
            statusText.textContent = message;
        }
    </script>

    <!-- Page-specific scripts -->
    <?= $this->renderSection('page_scripts') ?>
</body>
</html>
