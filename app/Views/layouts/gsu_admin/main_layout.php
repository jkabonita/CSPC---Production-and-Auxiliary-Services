<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token-name" content="<?= csrf_token() ?>">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <title><?= $this->renderSection('page_title') ?: 'GSU Admin - Vehicle Pass Management' ?></title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?= base_url('favicon.ico') ?>">
    
    <!-- App Configuration for JavaScript -->
    <script>
        window.APP_CONFIG = {
            baseUrl: '<?= base_url() ?>',
            csrfToken: '<?= csrf_hash() ?>',
            csrfTokenName: '<?= csrf_token() ?>'
        };
    </script>
    
    <!-- Tailwind CSS - Compiled Version -->
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
    
    <!-- Tailwind CDN as Fallback -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        // Simple real-time dashboard functionality for GSU Admin
        let realTimeInterval;
        
        // Simple real-time update system
        function initializeRealTimeNotifications() {
            console.log('🌐 Initializing Simple Real-Time Updates for GSU Admin');
            
            // Start periodic updates every 30 seconds
            startRealTimeUpdates();
            
            console.log('✅ Real-time updates initialization complete');
        }
        
        function startRealTimeUpdates() {
            // Clear any existing interval
            if (realTimeInterval) {
                clearInterval(realTimeInterval);
            }
            
            // Start real-time polling every 30 seconds
            realTimeInterval = setInterval(function() {
                checkForUpdates();
            }, 30000);
            
            // Check immediately on load
            setTimeout(checkForUpdates, 2000);
            
            console.log('🔄 Real-time updates started - checking every 30 seconds');
        }
        
        function checkForUpdates() {
            console.log('🔄 Checking for dashboard updates...', new Date().toLocaleTimeString());
            
            fetch(window.GSU_CONFIG.baseUrl + '/gsu/api/dashboard-stats', {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin',
                cache: 'no-cache'
            })
            .then(response => {
                console.log('📡 API Response status:', response.status);
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                console.log('📊 Dashboard data received:', data);
                if (data.success) {
                    // Update dashboard stats if on dashboard page
                    if (typeof updateDashboardStats === 'function') {
                        updateDashboardStats(data.stats);
                    }
                    
                    // Update notification badges
                    updateGlobalNotificationBadges(data.stats);
                    
                    // Check for new vehicle pass applications only
                    if (data.newApplications && data.newApplications.length > 0) {
                        console.log('🔔 New vehicle pass applications found:', data.newApplications.length);
                        showNewVehiclePassNotification(data.newApplications);
                    }
                    
                    console.log('✅ Dashboard updated successfully');
                } else {
                    console.warn('⚠️ Dashboard API returned error:', data.message);
                }
            })
            .catch(error => {
                console.error('❌ Dashboard update failed:', error);
            });
        }
        
        function updateGlobalNotificationBadges(stats) {
            const notificationBadge = document.getElementById('notification-count');
            if (notificationBadge && stats.pending !== undefined) {
                const newCount = stats.pending || 0;
                notificationBadge.textContent = newCount;
                
                // Add animation for changes
                if (newCount > 0) {
                    notificationBadge.classList.add('animate-pulse');
                } else {
                    notificationBadge.classList.remove('animate-pulse');
                }
            }
        }
        
        function showNewVehiclePassNotification(applications) {
            const count = applications.length;
            const message = count === 1 
                ? `New vehicle pass application from ${applications[0].studentName || applications[0].student_name}` 
                : `${count} new vehicle pass applications received`;
            
            // Use the existing toast system
            if (window.Utils && window.Utils.showToast) {
                window.Utils.showToast(message, 'info', 8000);
            }
            
            // Play notification sound
            playNotificationSound();
        }
        
        function playNotificationSound() {
            try {
                const audioContext = new (window.AudioContext || window.webkitAudioContext)();
                const oscillator = audioContext.createOscillator();
                const gainNode = audioContext.createGain();
                
                oscillator.connect(gainNode);
                gainNode.connect(audioContext.destination);
                
                oscillator.frequency.setValueAtTime(800, audioContext.currentTime);
                oscillator.frequency.setValueAtTime(600, audioContext.currentTime + 0.1);
                
                gainNode.gain.setValueAtTime(0, audioContext.currentTime);
                gainNode.gain.linearRampToValueAtTime(0.1, audioContext.currentTime + 0.01);
                gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.2);
                
                oscillator.start(audioContext.currentTime);
                oscillator.stop(audioContext.currentTime + 0.2);
            } catch (error) {
                console.log('Could not play notification sound:', error);
            }
        }
        
        // Real-time access level monitoring for GSU admins
        function initializeAccessLevelMonitoring() {
            console.log('🔍 Initializing access level monitoring...');
            
            function checkAccessLevel() {
                fetch(window.GSU_CONFIG.baseUrl + '/gsu/api/check-access-level', {
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Content-Type': 'application/json'
                    },
                    credentials: 'same-origin',
                    cache: 'no-cache'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.access_level_changed) {
                        console.log('🚀 Access level changed:', data);
                        
                        if (window.Utils && window.Utils.showToast) {
                            const message = data.access_level === 'full' 
                                ? '🎉 Access upgraded to FULL! Refreshing interface...' 
                                : '⚠️ Access changed to PARTIAL. Redirecting...';
                            window.Utils.showToast(message, 'info', 3000);
                        }
                        
                        // Redirect based on new access level
                        setTimeout(() => {
                            if (data.access_level === 'full') {
                                // Redirect to main vehicle pass page
                                window.location.href = window.GSU_CONFIG.baseUrl + '/gsu/vehicle-pass';
                            } else {
                                // Redirect to approved applications only
                                window.location.href = window.GSU_CONFIG.baseUrl + '/gsu/vehicle-pass/approved';
                            }
                        }, 1500);
                    }
                })
                .catch(error => {
                    console.error('❌ Error checking access level:', error);
                });
            }
            
            // Check every 10 seconds in the layout
            setInterval(checkAccessLevel, 10000);
            
            // Check when user returns to tab
            document.addEventListener('visibilitychange', function() {
                if (!document.hidden) {
                    setTimeout(checkAccessLevel, 1000);
                }
            });
            
            console.log('✅ Access level monitoring initialized');
        }
        
        // Cleanup on page unload
        window.addEventListener('beforeunload', function() {
            if (realTimeInterval) {
                clearInterval(realTimeInterval);
            }
        });
        
        // Real-time access level monitoring for full access users
        function initializeAccessLevelMonitoring() {
            console.log('🔄 Initializing access level monitoring for full access users');
            
            function checkAccessLevelChange() {
                fetch(window.GSU_CONFIG.baseUrl + '/gsu/api/check-access-level', {
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Content-Type': 'application/json'
                    },
                    credentials: 'same-origin',
                    cache: 'no-cache'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.access_level === 'partial') {
                        // User access has been downgraded to partial - redirect to approved page
                        console.log('⚠️ Access level downgraded to partial - redirecting');
                        if (window.Utils && window.Utils.showToast) {
                            window.Utils.showToast('Access level changed to partial. Redirecting...', 'warning', 3000);
                        }
                        setTimeout(() => {
                            window.location.href = window.GSU_CONFIG.baseUrl + '/gsu/vehicle-pass/approved';
                        }, 1500);
                    } else if (data.access_level === 'full') {
                        console.log('✅ Access level confirmed as full - staying on current page');
                    }
                })
                .catch(error => {
                    console.error('❌ Error checking access level:', error);
                });
            }
            
            // Check access level every 10 seconds
            setInterval(checkAccessLevelChange, 10000);
            
            console.log('✅ Access level monitoring initialized');
        }

        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#3C50E0',
                        secondary: '#80CAEE',
                        black: '#1C2434',
                        gray: '#EFF4FB',
                        'gray-2': '#F7F9FC',
                        'gray-3': '#FAFAFA',
                        stroke: '#E2E8F0',
                        bodydark: '#64748B',
                        bodydark1: '#DEE4EE',
                        bodydark2: '#8A99AF',
                        graydark: '#333A48',
                        'gsu-blue': '#1e40af',
                        'gsu-dark': '#1e293b',
                        'gsu-gold': '#f59e0b',
                        'gsu-accent': '#3b82f6',
                        'navy': '#0f172a',
                        'slate': {
                            25: '#fcfcfd',
                            50: '#f8fafc',
                            100: '#f1f5f9',
                            200: '#e2e8f0',
                            300: '#cbd5e1',
                            400: '#94a3b8',
                            500: '#64748b',
                            600: '#475569',
                            700: '#334155',
                            800: '#1e293b',
                            900: '#0f172a',
                            950: '#020617'
                        },
                        meta: {
                            1: '#DC3545',
                            2: '#EFF2F7',
                            3: '#10B981',
                            4: '#313D4A',
                            5: '#259AE6',
                            6: '#FFBA00',
                            7: '#FF6766',
                            8: '#F0950C',
                            9: '#E5E7EB',
                            10: '#3C50E0'
                        }
                    },
                    spacing: {
                        '280': '70rem'
                    },
                    fontSize: {
                        'title-xxl': ['44px', '55px'],
                        'title-xl': ['36px', '45px'],
                        'title-xl2': ['33px', '41px'],
                        'title-lg': ['28px', '35px'],
                        'title-md': ['24px', '30px'],
                        'title-md2': ['26px', '30px'],
                        'title-sm': ['20px', '26px'],
                        'title-sm2': ['22px', '28px'],
                        'title-xsm': ['18px', '24px']
                    },
                    boxShadow: {
                        'default': '0px 8px 13px -3px rgba(0, 0, 0, 0.07)',
                        'card': '0px 1px 3px rgba(0, 0, 0, 0.12)',
                        'card-2': '0px 1px 2px rgba(0, 0, 0, 0.05)',
                        'nav': '0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06)',
                        '4': '0px 4px 6px -1px rgba(0, 0, 0, 0.1), 0px 2px 4px -1px rgba(0, 0, 0, 0.06)',
                        '6': '0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05)',
                        'lg': '0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05)',
                        'xl': '0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04)'
                    }
                }
            }
        }
    </script>
    
    <!-- Alpine.js -->
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom Styles -->
    <style>
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
        }
        
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        
        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #3C50E0, #1e40af);
            border-radius: 3px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
        }

        /* Navigation styles */
        .nav-link {
            @apply relative flex items-center px-6 py-3 text-slate-600 hover:text-slate-900 hover:bg-slate-50 rounded-lg transition-all duration-200 group font-medium;
        }
        
        .nav-link.active {
            @apply text-gsu-blue bg-blue-50 shadow-sm;
        }
        
        .nav-link.active::before {
            content: '';
            @apply absolute left-0 top-0 bottom-0 w-1 bg-gradient-to-b from-gsu-blue to-gsu-accent rounded-r-full;
        }
        
        .nav-link i {
            @apply w-5 text-center mr-3 transition-colors duration-200;
        }
        
        .nav-badge {
            @apply ml-auto inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800;
        }
        
        .nav-badge.urgent {
            @apply bg-red-100 text-red-800 animate-pulse;
        }
        
        /* Mega menu styles */
        .mega-menu {
            @apply absolute left-0 mt-0 w-full bg-white shadow-xl border-t border-slate-200 z-50;
        }
        
        /* Modern breadcrumb */
        .breadcrumb-item {
            @apply flex items-center text-sm text-slate-500;
        }
        
        .breadcrumb-item:not(:last-child)::after {
            content: '/';
            @apply ml-2 mr-2 text-slate-400;
        }
        
        .breadcrumb-item:last-child {
            @apply text-slate-900 font-medium;
        }
    </style>
</head>

<body class="font-inter bg-slate-50 antialiased" x-data="{ 
    sidebarOpen: false, 
    userMenuOpen: false, 
    notificationsOpen: false,
    megaMenuOpen: false 
}">
    <!-- Top Navigation Bar (Ecommerce Style) -->
    <header class="sticky top-0 z-40 bg-white border-b border-slate-200 shadow-nav">
        <!-- Primary Navigation -->
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex h-16 items-center justify-between">
                <!-- Left Section: Logo and Primary Nav -->
                <div class="flex items-center">
                    <!-- Mobile menu button -->
                    <button @click="sidebarOpen = true" 
                            class="lg:hidden -ml-2 mr-2 h-10 w-10 rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-600">
                        <i class="fas fa-bars text-lg"></i>
                    </button>
                    
                    <!-- Logo -->
                    <div class="flex items-center space-x-3">
                        <a href="<?= base_url('gsu/dashboard') ?>" class="flex items-center space-x-3">
                            <img src="https://iili.io/K2vC8c7.th.png" 
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';" 
                                 alt="ProdAXsys" class="h-10 w-auto object-contain" />
                            <div class="hidden h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-gsu-blue to-gsu-accent shadow-lg">
                                <i class="fas fa-shield-alt text-white text-lg"></i>
                            </div>
                        </a>
                        <div class="hidden sm:block">
                            <h1 class="text-xl font-bold text-slate-900">CSPC GSU</h1>
                            <p class="text-xs text-slate-500 -mt-0.5">Administration Panel</p>
                        </div>
                    </div>

                    <!-- Primary Navigation (Desktop) -->
                    <nav class="hidden lg:ml-8 lg:flex lg:space-x-1">
                        <a href="<?= base_url('gsu/dashboard') ?>" 
                           class="nav-link <?= (uri_string() == 'gsu/dashboard' || uri_string() == 'gsu') ? 'active' : '' ?>">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Dashboard</span>
                        </a>
                        
                        <?php 
                        $gsu_access_level = session('gsu_access_level') ?: 'partial';
                        ?>
                        
                        <?php if ($gsu_access_level === 'full'): ?>
                        <div class="relative" @mouseenter="megaMenuOpen = true" @mouseleave="megaMenuOpen = false">
                            <a href="<?= base_url('gsu/vehicle-pass') ?>" 
                               class="nav-link <?= (strpos(uri_string(), 'gsu/vehicle-pass') !== false) ? 'active' : '' ?>">
                                <i class="fas fa-car"></i>
                                <span>Vehicle Pass</span>
                                <i class="fas fa-chevron-down ml-1 text-xs transition-transform duration-200" 
                                   :class="{ 'rotate-180': megaMenuOpen }"></i>
                            </a>
                            
                            <!-- Mega Menu Dropdown -->
                            <div x-show="megaMenuOpen"
                                 x-transition:enter="transition ease-out duration-200"
                                 x-transition:enter-start="opacity-0 scale-95"
                                 x-transition:enter-end="opacity-100 scale-100"
                                 x-transition:leave="transition ease-in duration-75"
                                 x-transition:leave-start="opacity-100 scale-100"
                                 x-transition:leave-end="opacity-0 scale-95"
                                 class="absolute left-0 mt-2 w-80 rounded-xl bg-white shadow-xl border border-slate-200 p-6">
                                <div class="grid grid-cols-1 gap-4">
                                    <div>
                                        <h3 class="text-sm font-semibold text-slate-900 mb-3">Applications</h3>
                                        <div class="space-y-1">
                                            <a href="<?= base_url('gsu/vehicle-pass') ?>" 
                                               class="flex items-center p-2 rounded-lg hover:bg-slate-50 group">
                                                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 group-hover:bg-blue-100">
                                                    <i class="fas fa-list text-blue-600 text-sm"></i>
                                                </div>
                                                <div class="ml-3">
                                                    <p class="text-sm font-medium text-slate-900">All Applications</p>
                                                    <p class="text-xs text-slate-500">View and manage all requests</p>
                                                </div>
                                            </a>
                                        </div>
                                    </div>
                                    
                                    <div class="border-t border-slate-200 pt-4">
                                        <h3 class="text-sm font-semibold text-slate-900 mb-3">Tools</h3>
                                        <div class="space-y-1">
                                            <a href="<?= base_url('gsu/vehicle-pass/statistics') ?>" 
                                               class="flex items-center p-2 rounded-lg hover:bg-slate-50 group">
                                                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-purple-50 group-hover:bg-purple-100">
                                                    <i class="fas fa-chart-bar text-purple-600 text-sm"></i>
                                                </div>
                                                <div class="ml-3">
                                                    <p class="text-sm font-medium text-slate-900">Analytics</p>
                                                    <p class="text-xs text-slate-500">Reports & insights</p>
                                                </div>
                                            </a>
                                            
                                            <a href="<?= base_url('gsu/vehicle-pass/export') ?>" 
                                               class="flex items-center p-2 rounded-lg hover:bg-slate-50 group">
                                                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 group-hover:bg-emerald-100">
                                                    <i class="fas fa-download text-emerald-600 text-sm"></i>
                                                </div>
                                                <div class="ml-3">
                                                    <p class="text-sm font-medium text-slate-900">Export Data</p>
                                                    <p class="text-xs text-slate-500">Download reports</p>
                                                </div>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php else: ?>
                        <!-- Simple link for partial access users -->
                        <a href="<?= base_url('gsu/vehicle-pass/approved') ?>" 
                           class="nav-link <?= (strpos(uri_string(), 'gsu/vehicle-pass') !== false) ? 'active' : '' ?>">
                            <i class="fas fa-check-circle"></i>
                            <span>Approved Applications</span>
                        </a>
                        <?php endif; ?>
                    </nav>
                </div>

                <!-- Right Section: Notifications, User Menu -->
                <div class="flex items-center space-x-3">
                    
                    <!-- Notifications -->
                    <div class="relative" @click.away="notificationsOpen = false">
                        <button @click="notificationsOpen = !notificationsOpen"
                                class="relative h-10 w-10 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-600 flex items-center justify-center">
                            <i class="fas fa-bell text-lg"></i>
                            <!-- Notification badge -->
                            <span class="absolute -top-1 -right-1 h-4 w-4 rounded-full bg-red-500 text-xs text-white flex items-center justify-center font-medium" id="notification-count">
                                <?= isset($vehiclePassStats['pending']) ? $vehiclePassStats['pending'] : '0' ?>
                            </span>
                        </button>
                        
                        <!-- Notifications dropdown -->
                        <div x-show="notificationsOpen"
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 scale-95"
                             x-transition:enter-end="opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-75"
                             x-transition:leave-start="opacity-100 scale-100"
                             x-transition:leave-end="opacity-0 scale-95"
                             class="absolute right-0 mt-2 w-80 rounded-xl bg-white shadow-xl border border-slate-200 z-50">
                            <div class="p-4 border-b border-slate-200">
                                <h3 class="text-lg font-semibold text-slate-900">Notifications</h3>
                                <p class="text-sm text-slate-500">Recent activity and alerts</p>
                            </div>
                            <div class="max-h-64 overflow-y-auto">
                                <?php 
                                $hasNotifications = false;
                                
                                // Check for pending applications
                                if (isset($vehiclePassStats['pending']) && $vehiclePassStats['pending'] > 0): 
                                    $hasNotifications = true;
                                ?>
                                <a href="<?= base_url('gsu/vehicle-pass?status=pending') ?>" 
                                   class="flex items-start p-4 hover:bg-slate-50 border-b border-slate-100">
                                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-100">
                                        <i class="fas fa-clock text-amber-600 text-sm"></i>
                                    </div>
                                    <div class="ml-3 flex-1">
                                        <p class="text-sm font-medium text-slate-900">
                                            <?= $vehiclePassStats['pending'] ?> pending application<?= $vehiclePassStats['pending'] > 1 ? 's' : '' ?>
                                        </p>
                                        <p class="text-xs text-slate-500 mt-1">Require immediate review</p>
                                    </div>
                                    <span class="text-xs text-slate-400">now</span>
                                </a>
                                <?php endif; ?>
                                
                                <?php 
                                // Check for under review applications
                                if (isset($vehiclePassStats['under_review']) && $vehiclePassStats['under_review'] > 0): 
                                    $hasNotifications = true;
                                ?>
                                <a href="<?= base_url('gsu/vehicle-pass?status=under_review') ?>" 
                                   class="flex items-start p-4 hover:bg-slate-50 border-b border-slate-100">
                                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-100">
                                        <i class="fas fa-search text-blue-600 text-sm"></i>
                                    </div>
                                    <div class="ml-3 flex-1">
                                        <p class="text-sm font-medium text-slate-900">
                                            <?= $vehiclePassStats['under_review'] ?> under review
                                        </p>
                                        <p class="text-xs text-slate-500 mt-1">Applications being reviewed</p>
                                    </div>
                                    <span class="text-xs text-slate-400">now</span>
                                </a>
                                <?php endif; ?>
                                
                                <?php if (!$hasNotifications): ?>
                                <div class="p-4 text-center">
                                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 mx-auto mb-3">
                                        <i class="fas fa-bell-slash text-slate-400 text-lg"></i>
                                    </div>
                                    <p class="text-sm text-slate-500">No pending notifications</p>
                                    <p class="text-xs text-slate-400 mt-1">All caught up!</p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- User Menu -->
                    <div class="relative" @click.away="userMenuOpen = false">
                        <button @click="userMenuOpen = !userMenuOpen"
                                class="flex items-center space-x-3 rounded-lg p-2 hover:bg-slate-100 transition-colors duration-200">
                            <div class="h-8 w-8 rounded-lg bg-gradient-to-br from-gsu-blue to-gsu-accent flex items-center justify-center">
                                <i class="fas fa-user-shield text-white text-sm"></i>
                            </div>
                            <div class="hidden md:block text-left">
                                <p class="text-sm font-medium text-slate-900"><?= esc($gsu_admin['name'] ?? 'GSU Admin') ?></p>
                                <?php 
                                $gsu_access_level = session('gsu_access_level') ?: 'partial';
                                ?>
                                <p class="text-xs text-slate-500">
                                    <?= $gsu_access_level === 'full' ? 'Full Administrator' : 'Partial Access' ?>
                                </p>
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
                                        <?php 
                                        $gsu_access_level = session('gsu_access_level') ?: 'partial';
                                        ?>
                                        <p class="text-xs text-slate-500">
                                            <?= $gsu_access_level === 'full' ? 'Full Administrator' : 'Partial Access' ?>
                                        </p>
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

    <!-- Mobile Sidebar -->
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
                    <p class="text-xs opacity-90">Admin Panel</p>
                </div>
            </div>
            <button @click="sidebarOpen = false" class="text-white hover:text-amber-300">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>

        <!-- Mobile Navigation -->
        <nav class="p-6 space-y-2 flex-1 overflow-y-auto">
            <?php 
            $gsu_access_level = session('gsu_access_level') ?: 'partial';
            ?>
            
            <div class="space-y-1">
                <a href="<?= base_url('gsu/dashboard') ?>" 
                   class="flex items-center p-3 rounded-lg text-slate-700 hover:bg-slate-100 <?= (uri_string() == 'gsu/dashboard' || uri_string() == 'gsu') ? 'bg-blue-50 text-gsu-blue' : '' ?>">
                    <i class="fas fa-tachometer-alt w-5 mr-3"></i>
                    <span class="font-medium">Dashboard</span>
                </a>
                
                <?php if ($gsu_access_level === 'full'): ?>
                <a href="<?= base_url('gsu/vehicle-pass') ?>" 
                   class="flex items-center p-3 rounded-lg text-slate-700 hover:bg-slate-100 <?= (strpos(uri_string(), 'gsu/vehicle-pass') !== false && uri_string() !== 'gsu/vehicle-pass/approved') ? 'bg-blue-50 text-gsu-blue' : '' ?>">
                    <i class="fas fa-car w-5 mr-3"></i>
                    <span class="font-medium">All Vehicle Pass Applications</span>
                </a>
                <?php else: ?>
                <a href="<?= base_url('gsu/vehicle-pass/approved') ?>" 
                   class="flex items-center p-3 rounded-lg text-slate-700 hover:bg-slate-100 <?= (strpos(uri_string(), 'gsu/vehicle-pass/approved') !== false) ? 'bg-blue-50 text-gsu-blue' : '' ?>">
                    <i class="fas fa-check-circle w-5 mr-3"></i>
                    <span class="font-medium">Approved Applications</span>
                </a>
                <?php endif; ?>
            </div>

            <?php if ($gsu_access_level === 'full'): ?>
            <div class="pt-6 border-t border-slate-200">
                <p class="px-3 text-xs font-semibold text-slate-500 uppercase tracking-wide mb-3">Management</p>
                <div class="space-y-1">
                    <a href="<?= base_url('gsu/vehicle-pass/statistics') ?>" 
                       class="flex items-center p-3 rounded-lg text-slate-700 hover:bg-slate-100">
                        <i class="fas fa-chart-bar w-5 mr-3"></i>
                        <span class="font-medium">Analytics & Reports</span>
                    </a>
                    
                    <a href="<?= base_url('gsu/vehicle-pass/export') ?>" 
                       class="flex items-center p-3 rounded-lg text-slate-700 hover:bg-slate-100">
                        <i class="fas fa-download w-5 mr-3"></i>
                        <span class="font-medium">Export Data</span>
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="lg:pl-0">
        <!-- Breadcrumb -->
        <div class="bg-white border-b border-slate-200 px-4 py-3 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-7xl">
                <nav class="flex items-center space-x-1 text-sm">
                    <a href="<?= base_url('gsu/dashboard') ?>" class="breadcrumb-item hover:text-gsu-blue">
                        <i class="fas fa-home mr-1"></i>
                        Home
                    </a>
                    <span class="breadcrumb-item">
                        <?= $this->renderSection('page_title') ?: 'Dashboard' ?>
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

    <!-- Scripts -->
    <script>
        // Global configuration
        window.GSU_CONFIG = {
            baseUrl: '<?= base_url() ?>',
            csrfToken: '<?= csrf_hash() ?>',
            colors: {
                primary: '#3C50E0',
                secondary: '#80CAEE',
                success: '#10B981', 
                warning: '#FFBA00',
                danger: '#DC3545',
                black: '#1C2434',
                gray: '#EFF4FB'
            }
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

        // Initialize on page load (GSU ADMIN ONLY)
        document.addEventListener('DOMContentLoaded', function() {
            // Only initialize GSU-specific real-time system if we're actually on GSU admin pages
            const currentPath = window.location.pathname;
            if (currentPath.startsWith('/gsu') || currentPath.includes('/gsu/')) {
                console.log('🚀 GSU Admin Panel loaded with simple real-time updates');
                
                // Initialize GSU-specific real-time system
                initializeRealTimeNotifications();
                
                // Initialize real-time access level monitoring
                initializeAccessLevelMonitoring();
            } else {
                console.log('🚀 GSU Admin layout loaded but not on GSU pages - skipping GSU-specific initialization');
            }
            
            // Close modal with Escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    hideLogoutModal();
                }
            });

            // Add loading states to buttons
            document.querySelectorAll('button[type="submit"], a[href*="delete"], a[href*="approve"]').forEach(button => {
                button.addEventListener('click', function() {
                    if (!this.classList.contains('loading')) {
                        this.classList.add('loading');
                        const originalText = this.innerHTML;
                        this.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Loading...';
                        
                        setTimeout(() => {
                            this.classList.remove('loading');
                            this.innerHTML = originalText;
                        }, 3000);
                    }
                });
            });

            // Auto-hide alerts after 5 seconds
            document.querySelectorAll('.alert').forEach(alert => {
                setTimeout(() => {
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-10px)';
                    setTimeout(() => alert.remove(), 300);
                }, 5000);
            });
        });
    </script>

    <!-- Page-specific scripts -->
    <?= $this->renderSection('page_scripts') ?>
</body>
</html>