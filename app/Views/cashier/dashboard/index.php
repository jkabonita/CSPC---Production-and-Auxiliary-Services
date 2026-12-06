<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'Cashier Dashboard - PRODAXSYS' ?></title>
    
    <!-- Tailwind CSS with Custom Configuration (Same as Student View) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#3C50E0',
                        secondary: '#80CAEE',
                        black: '#1C2434',
                        gray: '#EFF4FB',
                        'gray-2': '#F7F9FC',
                        stroke: '#E2E8F0',
                        bodydark: '#64748B',
                        bodydark1: '#DEE4EE',
                        bodydark2: '#8A99AF',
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
                        '4.5': '18px',
                        '5.5': '22px',
                        '6.5': '26px',
                        '7.5': '30px',
                        '8.5': '34px',
                        '9.5': '38px',
                        '10.5': '42px',
                        '11.5': '46px',
                        '12.5': '50px',
                        '13': '52px',
                        '13.5': '54px',
                        '14.5': '58px',
                        '15': '60px',
                        '15.5': '62px',
                        '16.5': '66px',
                        '17': '68px',
                        '17.5': '70px',
                        '18': '72px',
                        '18.5': '74px',
                        '19': '76px',
                        '19.5': '78px',
                        '21': '84px',
                        '21.5': '86px',
                        '22': '88px',
                        '22.5': '90px',
                        '25': '100px',
                        '27': '108px',
                        '27.5': '110px',
                        '30': '120px',
                        '32.5': '130px',
                        '35': '140px',
                        '37.5': '150px',
                        '40': '160px',
                        '42.5': '170px',
                        '45': '180px',
                        '47.5': '190px',
                        '50': '200px',
                        '55': '220px',
                        '60': '240px',
                        '62.5': '250px',
                        '65': '260px',
                        '67.5': '270px',
                        '70': '280px',
                        '72.5': '290px',
                        '75': '300px',
                        '80': '320px',
                        '85': '340px',
                        '90': '360px',
                        '95': '380px',
                        '100': '400px',
                        '110': '440px',
                        '120': '480px',
                        '125': '500px',
                        '130': '520px',
                        '140': '560px',
                        '150': '600px',
                        '165': '660px',
                        '180': '720px',
                        '200': '800px',
                        '280': '1120px'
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
                        'switcher': '0px 2px 4px rgba(0, 0, 0, 0.2), inset 0px 2px 2px #FFFFFF, inset 0px -1px 1px rgba(0, 0, 0, 0.1)',
                        'switch-1': '0px 0px 5px rgba(0, 0, 0, 0.15)',
                        '1': '0px 1px 3px rgba(0, 0, 0, 0.08)',
                        '2': '0px 1px 4px rgba(0, 0, 0, 0.12)',
                        '3': '0px 1px 5px rgba(0, 0, 0, 0.14)',
                        '4': '0px 4px 6px -1px rgba(0, 0, 0, 0.1)',
                        '5': '0px 10px 15px -3px rgba(0, 0, 0, 0.1)',
                        '6': '0px 20px 25px -5px rgba(0, 0, 0, 0.1)'
                    }
                }
            }
        }
    </script>
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <!-- Alpine.js -->
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <style>
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        
        .fade-in { animation: fadeIn 0.3s ease-in-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        
        .pulse-ring { animation: pulse-ring 1.5s cubic-bezier(0.215, 0.61, 0.355, 1) infinite; }
        @keyframes pulse-ring { 0% { transform: scale(0.33); } 80%, 100% { opacity: 0; } }
        
        .shimmer { animation: shimmer 2s infinite; background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%); background-size: 200% 100%; }
        @keyframes shimmer { 0% { background-position: -200% 0; } 100% { background-position: 200% 0; } }
        
        /* Custom scrollbar - Same as student view */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: #3C50E0; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #2563eb; }
        
        .custom-scrollbar::-webkit-scrollbar { width: 6px; height: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 10px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #c1c1c1; border-radius: 10px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #a1a1a1; }
        
        /* Sticky header for tables */
        .sticky-header th { position: sticky; top: 0; z-index: 10; }
        
        /* Highlight animation */
        .highlight-row { animation: highlightPulse 2s ease-in-out; }
        @keyframes highlightPulse { 0%, 100% { background-color: transparent; } 50% { background-color: #fef3c7; } }
        
        /* Sticky Navigation - Same as student view */
        .sticky-nav {
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }
        
        .sticky-nav.scrolled {
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }
    </style>
    <link rel="icon" type="image/png" href="<?= base_url('images/branding/paxs-icon-32.png') ?>">
</head>
<body class="font-inter bg-gray antialiased min-h-screen" x-data="cashierDashboard()">
    <!-- Navigation Header - Same styling pattern as Student View -->
    <nav class="bg-white shadow-default border-b border-stroke sticky top-0 z-50 sticky-nav">
        <div class="max-w-280 mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center space-x-4">
                    <div class="flex items-center">
                        <a href="<?= base_url('cashier/dashboard') ?>" class="flex items-center">
                            <img class="h-8 w-auto" src="<?= base_url("images/branding/paxs-logo.png") ?>" alt="PRODAXSYS">
                        </a>
                        <div class="ml-3">
                            <h1 class="text-lg font-bold text-black">PRODAXSYS</h1>
                            <span class="text-xs text-bodydark">Cashier Dashboard</span>
                        </div>
                    </div>
                    
                    <!-- Live Status -->
                    <div class="hidden sm:flex items-center space-x-2 px-3 py-1.5 bg-meta-3/10 rounded-full border border-meta-3/20">
                        <div class="w-2 h-2 bg-meta-3 rounded-full pulse-ring"></div>
                        <span class="text-xs font-medium text-meta-3">Live</span>
                    </div>
                </div>
                
                <div class="flex items-center space-x-3">
                    <!-- Current Time -->
                    <div class="hidden md:block text-sm text-bodydark bg-gray-2 px-3 py-1.5 rounded-lg">
                        <i class="fas fa-clock mr-1 text-bodydark2"></i>
                        <span x-text="currentTime"></span>
                    </div>
                    
                    <!-- Cashier Info -->
                    <div class="flex items-center space-x-2 bg-gray-2 px-3 py-1.5 rounded-lg">
                        <div class="w-7 h-7 bg-gradient-to-r from-primary to-primary/80 rounded-full flex items-center justify-center">
                            <i class="fas fa-user text-white text-xs"></i>
                        </div>
                        <span class="text-sm font-medium text-black hidden sm:inline">
                            <?= $cashier['name'] ?? 'Cashier' ?>
                        </span>
                    </div>
                    
                    <!-- Logout -->
                    <a href="/cashier/logout" 
                       class="flex items-center px-3 py-1.5 text-sm text-meta-1 hover:text-white hover:bg-meta-1 rounded-lg transition-all duration-200 border border-meta-1/30 hover:border-meta-1">
                        <i class="fas fa-sign-out-alt mr-1"></i>
                        <span class="hidden sm:inline">Logout</span>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-280 mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <!-- Stats Cards Row -->
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4 mb-6 fade-in">
            <!-- Awaiting Payment (Priority) -->
            <div class="bg-gradient-to-br from-meta-8 to-meta-6 rounded-xl shadow-card p-4 text-white transform hover:scale-[1.02] transition-transform duration-200 col-span-2 md:col-span-1">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs font-medium text-white/80 uppercase tracking-wide">Awaiting OR#</p>
                        <p class="text-2xl font-bold mt-1">
                            <?php 
                            $db = \Config\Database::connect();
                            $pendingOrders = $db->query("SELECT COUNT(*) as count FROM orders WHERE status IN ('ready', 'awaiting_or') AND or_number IS NULL AND qr_scanned = 1")->getRow()->count;
                            $pendingVP = $db->query("SELECT COUNT(*) as count FROM vehicle_passes WHERE status = 'approved' AND approval_stage IN ('gsu_approved', 'sticker_assigned') AND or_number IS NULL")->getRow()->count;
                            $totalPending = $pendingOrders + $pendingVP;
                            echo number_format($totalPending);
                            ?>
                        </p>
                        <div class="flex space-x-2 mt-1 text-xs text-white/80">
                            <span><i class="fas fa-shopping-cart mr-1"></i><?= $pendingOrders ?></span>
                            <span><i class="fas fa-car mr-1"></i><?= $pendingVP ?></span>
                        </div>
                    </div>
                    <div class="p-2 bg-white/20 rounded-lg">
                        <i class="fas fa-hand-holding-usd text-2xl"></i>
                    </div>
                </div>
            </div>
            
            <!-- Total Transactions -->
            <div class="bg-white rounded-xl shadow-card border border-stroke p-4 hover:shadow-default transition-shadow">
                <div class="flex items-center">
                    <div class="p-2 bg-primary/10 rounded-lg">
                        <i class="fas fa-receipt text-primary"></i>
                    </div>
                    <div class="ml-3">
                        <p class="text-xs font-medium text-bodydark uppercase">Total</p>
                        <p class="text-xl font-bold text-black"><?= number_format($stats['total_transactions']) ?></p>
                        <p class="text-xs text-meta-3 font-medium">₱<?= number_format($stats['total_revenue'], 2) ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Completed -->
            <div class="bg-white rounded-xl shadow-card border border-stroke p-4 hover:shadow-default transition-shadow">
                <div class="flex items-center">
                    <div class="p-2 bg-meta-3/10 rounded-lg">
                        <i class="fas fa-check-circle text-meta-3"></i>
                    </div>
                    <div class="ml-3">
                        <p class="text-xs font-medium text-bodydark uppercase">Completed</p>
                        <p class="text-xl font-bold text-black"><?= number_format($stats['completed_transactions']) ?></p>
                        <p class="text-xs text-meta-3 font-medium">₱<?= number_format($stats['completed_revenue'], 2) ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Pending -->
            <div class="bg-white rounded-xl shadow-card border border-stroke p-4 hover:shadow-default transition-shadow">
                <div class="flex items-center">
                    <div class="p-2 bg-meta-6/10 rounded-lg">
                        <i class="fas fa-clock text-meta-6"></i>
                    </div>
                    <div class="ml-3">
                        <p class="text-xs font-medium text-bodydark uppercase">Pending</p>
                        <p class="text-xl font-bold text-black"><?= number_format($stats['pending_transactions']) ?></p>
                        <p class="text-xs text-meta-6 font-medium">₱<?= number_format($stats['pending_revenue'], 2) ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Today -->
            <div class="bg-white rounded-xl shadow-card border border-stroke p-4 hover:shadow-default transition-shadow">
                <div class="flex items-center">
                    <div class="p-2 bg-secondary/20 rounded-lg">
                        <i class="fas fa-calendar-day text-primary"></i>
                    </div>
                    <div class="ml-3">
                        <p class="text-xs font-medium text-bodydark uppercase">Today</p>
                        <p class="text-xl font-bold text-black"><?= number_format($stats['today_transactions']) ?></p>
                        <p class="text-xs text-primary font-medium">₱<?= number_format($stats['today_revenue'], 2) ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters Section -->
        <div class="bg-white rounded-xl shadow-card border border-stroke mb-6 fade-in">
            <div class="p-4">
                <form method="GET" class="flex flex-wrap items-end gap-3">
                    <!-- Transaction Type Filter -->
                    <div class="w-full sm:w-auto">
                        <label class="block text-xs font-medium text-bodydark mb-1">Type</label>
                        <select name="type" 
                                @change="$el.form.submit()"
                                class="w-full sm:w-40 px-3 py-2 text-sm border border-stroke rounded-lg focus:ring-2 focus:ring-primary focus:border-primary bg-white">
                            <option value="all" <?= ($currentType ?? 'all') === 'all' ? 'selected' : '' ?>>All Transactions</option>
                            <option value="orders" <?= ($currentType ?? '') === 'orders' ? 'selected' : '' ?>>Product Orders</option>
                            <option value="vehicle_passes" <?= ($currentType ?? '') === 'vehicle_passes' ? 'selected' : '' ?>>Vehicle Passes</option>
                        </select>
                    </div>
                    
                    <!-- Status Filter -->
                    <div class="w-full sm:w-auto">
                        <label class="block text-xs font-medium text-bodydark mb-1">Status</label>
                        <select name="status" 
                                @change="$el.form.submit()"
                                class="w-full sm:w-36 px-3 py-2 text-sm border border-stroke rounded-lg focus:ring-2 focus:ring-primary focus:border-primary bg-white">
                            <option value="all" <?= $currentStatus === 'all' ? 'selected' : '' ?>>All Status</option>
                            <option value="awaiting_or" <?= $currentStatus === 'awaiting_or' ? 'selected' : '' ?>>Awaiting OR#</option>
                            <option value="completed" <?= $currentStatus === 'completed' ? 'selected' : '' ?>>Completed</option>
                            <option value="pending" <?= $currentStatus === 'pending' ? 'selected' : '' ?>>Pending</option>
                        </select>
                    </div>
                    
                    <!-- Date Filter -->
                    <div class="w-full sm:w-auto">
                        <label class="block text-xs font-medium text-bodydark mb-1">Date</label>
                        <input type="date" 
                               name="date" 
                               value="<?= esc($currentDate) ?>" 
                               @change="$el.form.submit()"
                               class="w-full sm:w-40 px-3 py-2 text-sm border border-stroke rounded-lg focus:ring-2 focus:ring-primary focus:border-primary">
                    </div>
                    
                    <!-- Search -->
                    <div class="flex-1 min-w-[200px]">
                        <label class="block text-xs font-medium text-bodydark mb-1">Search</label>
                        <div class="relative">
                            <input type="text" 
                                   name="search" 
                                   value="<?= esc($currentSearch) ?>" 
                                   placeholder="Order #, Name, CSPC ID, Plate #..." 
                                   class="w-full pl-9 pr-4 py-2 text-sm border border-stroke rounded-lg focus:ring-2 focus:ring-primary focus:border-primary">
                            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-bodydark text-sm"></i>
                        </div>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="flex space-x-2">
                        <button type="submit" 
                                class="px-4 py-2 bg-primary text-white text-sm font-medium rounded-lg hover:bg-primary/90 transition-colors">
                            <i class="fas fa-search mr-1"></i>Filter
                        </button>
                        <a href="/cashier/dashboard" 
                           class="px-4 py-2 bg-gray-2 text-bodydark text-sm font-medium rounded-lg hover:bg-stroke transition-colors">
                            <i class="fas fa-times mr-1"></i>Clear
                        </a>
                        
                        <!-- Export Dropdown -->
                        <div class="relative" x-data="{ exportOpen: false }">
                            <button type="button" 
                                    @click="exportOpen = !exportOpen"
                                    @click.away="exportOpen = false"
                                    class="px-4 py-2 bg-meta-3 text-white text-sm font-medium rounded-lg hover:bg-meta-3/90 transition-colors flex items-center">
                                <i class="fas fa-file-export mr-1"></i>Export
                                <i class="fas fa-chevron-down ml-2 text-xs transition-transform" :class="exportOpen ? 'rotate-180' : ''"></i>
                            </button>
                            
                            <!-- Dropdown Menu -->
                            <div x-show="exportOpen"
                                 x-transition:enter="transition ease-out duration-100"
                                 x-transition:enter-start="transform opacity-0 scale-95"
                                 x-transition:enter-end="transform opacity-100 scale-100"
                                 x-transition:leave="transition ease-in duration-75"
                                 x-transition:leave-start="transform opacity-100 scale-100"
                                 x-transition:leave-end="transform opacity-0 scale-95"
                                 class="absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-default border border-stroke z-50 overflow-hidden">
                                <div class="py-2">
                                    <div class="px-3 py-2 text-xs font-semibold text-bodydark uppercase tracking-wide border-b border-stroke">Export Reports</div>
                                    
                                    <!-- Product Orders Export -->
                                    <button @click="exportReport('orders'); exportOpen = false;"
                                            class="w-full px-4 py-3 text-left hover:bg-primary/5 transition-colors flex items-center space-x-3 group">
                                        <div class="w-10 h-10 bg-primary/10 rounded-lg flex items-center justify-center group-hover:bg-primary/20 transition-colors">
                                            <i class="fas fa-shopping-cart text-primary"></i>
                                        </div>
                                        <div>
                                            <div class="text-sm font-medium text-black">Product Orders</div>
                                            <div class="text-xs text-bodydark">Export orders with OR numbers</div>
                                        </div>
                                    </button>
                                    
                                    <!-- Vehicle Passes Export -->
                                    <button @click="exportReport('vehicle_passes'); exportOpen = false;"
                                            class="w-full px-4 py-3 text-left hover:bg-meta-5/5 transition-colors flex items-center space-x-3 group">
                                        <div class="w-10 h-10 bg-meta-5/10 rounded-lg flex items-center justify-center group-hover:bg-meta-5/20 transition-colors">
                                            <i class="fas fa-car text-meta-5"></i>
                                        </div>
                                        <div>
                                            <div class="text-sm font-medium text-black">Vehicle Passes</div>
                                            <div class="text-xs text-bodydark">Export passes with OR & sticker #</div>
                                        </div>
                                    </button>
                                    
                                    <div class="border-t border-stroke my-1"></div>
                                    
                                    <!-- Combined Export -->
                                    <button @click="exportReport('all'); exportOpen = false;"
                                            class="w-full px-4 py-3 text-left hover:bg-meta-3/5 transition-colors flex items-center space-x-3 group">
                                        <div class="w-10 h-10 bg-meta-3/10 rounded-lg flex items-center justify-center group-hover:bg-meta-3/20 transition-colors">
                                            <i class="fas fa-file-pdf text-meta-3"></i>
                                        </div>
                                        <div>
                                            <div class="text-sm font-medium text-black">All Transactions</div>
                                            <div class="text-xs text-bodydark">Combined report with all OR#</div>
                                        </div>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Auto-refresh indicator -->
                    <div class="flex items-center space-x-2 text-xs text-bodydark ml-auto">
                        <i class="fas fa-sync-alt" :class="{ 'animate-spin': isRefreshing }"></i>
                        <span>Refresh in <span x-text="autoRefreshCountdown" class="font-bold text-primary"></span>s</span>
                    </div>
                </form>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <!-- Product Orders Section (2/3 width) -->
            <div class="lg:col-span-2 bg-white rounded-xl shadow-card border border-stroke fade-in" 
                 x-show="currentType === 'all' || currentType === 'orders'">
                <div class="px-4 py-3 border-b border-stroke flex items-center justify-between bg-gradient-to-r from-primary/5 to-secondary/5">
                    <h3 class="text-sm font-bold text-black">
                        <i class="fas fa-shopping-cart mr-2 text-primary"></i>
                        Product Orders
                        <span class="text-xs font-normal text-gray-500 ml-2">(<?= count($transactions) ?> records)</span>
                    </h3>
                    <div class="flex items-center space-x-2">
                        <!-- View Toggle -->
                        <div class="flex bg-gray-2 rounded-lg p-0.5">
                            <button @click="productView = 'table'" 
                                    :class="productView === 'table' ? 'bg-white shadow-card text-primary' : 'text-bodydark'" 
                                    class="px-2 py-1 text-xs font-medium rounded-md transition-all">
                                <i class="fas fa-list"></i>
                            </button>
                            <button @click="productView = 'card'" 
                                    :class="productView === 'card' ? 'bg-white shadow-card text-primary' : 'text-bodydark'" 
                                    class="px-2 py-1 text-xs font-medium rounded-md transition-all">
                                <i class="fas fa-th-large"></i>
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Table View -->
                <div x-show="productView === 'table'" class="overflow-auto max-h-[500px] custom-scrollbar">
                    <?php if (empty($transactions)): ?>
                        <div class="px-6 py-12 text-center text-gray-500">
                            <i class="fas fa-inbox text-4xl mb-3 text-gray-300"></i>
                            <p class="font-medium">No product orders found</p>
                            <p class="text-sm">Try adjusting your filters</p>
                        </div>
                    <?php else: ?>
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 sticky-header">
                                <tr>
                                    <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase bg-gray-50">Order</th>
                                    <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 uppercase bg-gray-50">Customer</th>
                                    <th class="px-3 py-2 text-center text-xs font-semibold text-gray-600 uppercase bg-gray-50">Amount</th>
                                    <th class="px-3 py-2 text-center text-xs font-semibold text-gray-600 uppercase bg-gray-50">OR Number</th>
                                    <th class="px-3 py-2 text-center text-xs font-semibold text-gray-600 uppercase bg-gray-50">Status</th>
                                    <th class="px-3 py-2 text-center text-xs font-semibold text-gray-600 uppercase bg-gray-50">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-100">
                                <?php foreach ($transactions as $transaction): ?>
                                    <?php
                                    $isAwaitingPayment = ($transaction['status'] === 'awaiting_or') || 
                                                         ($transaction['status'] === 'ready' && !empty($transaction['qr_scanned']));
                                    $needsOrNumber = empty($transaction['or_number']) && $isAwaitingPayment;
                                    $rowClass = $needsOrNumber ? 'bg-orange-50 border-l-4 border-orange-400' : '';
                                    ?>
                                    <tr class="hover:bg-gray-50 transition-colors <?= $rowClass ?>">
                                        <!-- Order Info -->
                                        <td class="px-3 py-2">
                                            <div class="flex items-center space-x-2">
                                                <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center flex-shrink-0">
                                                    <i class="fas fa-receipt text-blue-600 text-xs"></i>
                                                </div>
                                                <div>
                                                    <div class="font-semibold text-gray-900 text-xs"><?= esc($transaction['order_number']) ?></div>
                                                    <div class="text-xs text-gray-500"><?= date('M j, g:i A', strtotime($transaction['created_at'])) ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        
                                        <!-- Customer -->
                                        <td class="px-3 py-2">
                                            <div class="flex items-center space-x-2">
                                                <?php if (!empty($transaction['student_photo'])): ?>
                                                    <img class="h-8 w-8 rounded-full object-cover border border-gray-200" 
                                                         src="<?= esc($transaction['student_photo']) ?>" 
                                                         alt="<?= esc($transaction['student_name']) ?>"
                                                         onerror="this.onerror=null; this.innerHTML='<i class=\'fas fa-user\'></i>';">
                                                <?php else: ?>
                                                    <div class="h-8 w-8 rounded-full bg-gray-200 flex items-center justify-center">
                                                        <i class="fas fa-user text-gray-400 text-xs"></i>
                                                    </div>
                                                <?php endif; ?>
                                                <div>
                                                    <div class="font-medium text-gray-900 text-xs truncate max-w-[120px]"><?= esc($transaction['student_name']) ?></div>
                                                    <div class="text-xs text-gray-500"><?= esc($transaction['cspc_id']) ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        
                                        <!-- Amount -->
                                        <td class="px-3 py-2 text-center">
                                            <div class="inline-flex flex-col items-center px-2 py-1 bg-green-50 border border-green-200 rounded-lg">
                                                <span class="font-bold text-green-700 text-sm">₱<?= number_format($transaction['total_amount'], 2) ?></span>
                                                <span class="text-xs text-green-600"><?= $transaction['total_items'] ?> item<?= $transaction['total_items'] > 1 ? 's' : '' ?></span>
                                            </div>
                                        </td>
                                        
                                        <!-- OR Number -->
                                        <td class="px-3 py-2 text-center" x-data="{ editing: false, orInput: '<?= esc($transaction['or_number'] ?? '') ?>' }">
                                            <template x-if="editing">
                                                <div class="flex flex-col items-center space-y-1">
                                                    <input type="text" 
                                                           x-model="orInput"
                                                           x-ref="orInput<?= $transaction['id'] ?>"
                                                           @keyup.enter="saveOrderOR(<?= $transaction['id'] ?>, orInput); editing = false;"
                                                           @keyup.escape="editing = false; orInput = '<?= esc($transaction['or_number'] ?? '') ?>'"
                                                           placeholder="Enter OR#"
                                                           class="w-28 px-2 py-1 text-xs border-2 border-blue-400 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-center font-bold">
                                                    <div class="flex space-x-1">
                                                        <button @click="saveOrderOR(<?= $transaction['id'] ?>, orInput); editing = false;"
                                                                class="px-2 py-1 bg-green-500 text-white text-xs rounded hover:bg-green-600">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                        <button @click="editing = false; orInput = '<?= esc($transaction['or_number'] ?? '') ?>'"
                                                                class="px-2 py-1 bg-gray-400 text-white text-xs rounded hover:bg-gray-500">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </template>
                                            <?php if (!empty($transaction['or_number'])): ?>
                                            <template x-if="!editing">
                                                <div class="inline-flex items-center px-2 py-1 bg-green-100 border border-green-300 rounded-lg">
                                                    <i class="fas fa-check-circle text-green-600 mr-1 text-xs"></i>
                                                    <span class="text-xs font-bold text-green-700"><?= esc($transaction['or_number']) ?></span>
                                                    <button @click="editing = true; $nextTick(() => $refs.orInput<?= $transaction['id'] ?>?.focus())"
                                                            class="ml-1 p-0.5 text-gray-400 hover:text-blue-600 rounded">
                                                        <i class="fas fa-pencil-alt text-xs"></i>
                                                    </button>
                                                </div>
                                            </template>
                                            <?php elseif ($isAwaitingPayment): ?>
                                            <template x-if="!editing">
                                                <button @click="editing = true; $nextTick(() => $refs.orInput<?= $transaction['id'] ?>?.focus())"
                                                        class="inline-flex items-center px-3 py-1.5 bg-gradient-to-r from-orange-500 to-orange-600 text-white text-xs font-bold rounded-lg hover:from-orange-600 hover:to-orange-700 shadow-sm animate-pulse">
                                                    <i class="fas fa-hand-holding-usd mr-1"></i>ENTER OR#
                                                </button>
                                            </template>
                                            <?php else: ?>
                                            <template x-if="!editing">
                                                <span class="text-xs text-gray-400">—</span>
                                            </template>
                                            <?php endif; ?>
                                        </td>
                                        
                                        <!-- Status -->
                                        <td class="px-3 py-2 text-center">
                                            <?php 
                                            $statusConfig = [
                                                'completed' => ['bg' => 'bg-green-100', 'text' => 'text-green-700', 'icon' => 'fa-check-circle'],
                                                'awaiting_or' => ['bg' => 'bg-orange-100', 'text' => 'text-orange-700', 'icon' => 'fa-hand-holding-usd'],
                                                'ready' => ['bg' => 'bg-blue-100', 'text' => 'text-blue-700', 'icon' => 'fa-box-open'],
                                                'pending' => ['bg' => 'bg-yellow-100', 'text' => 'text-yellow-700', 'icon' => 'fa-hourglass-half'],
                                                'confirmed' => ['bg' => 'bg-purple-100', 'text' => 'text-purple-700', 'icon' => 'fa-clipboard-check'],
                                            ];
                                            $displayStatus = $isAwaitingPayment && empty($transaction['or_number']) ? 'awaiting_or' : $transaction['status'];
                                            $config = $statusConfig[$displayStatus] ?? ['bg' => 'bg-gray-100', 'text' => 'text-gray-700', 'icon' => 'fa-question-circle'];
                                            ?>
                                            <span class="inline-flex items-center px-2 py-1 rounded-lg text-xs font-medium <?= $config['bg'] ?> <?= $config['text'] ?>">
                                                <i class="fas <?= $config['icon'] ?> mr-1"></i>
                                                <?= ucfirst(str_replace('_', ' ', $displayStatus)) ?>
                                            </span>
                                        </td>
                                        
                                        <!-- Actions -->
                                        <td class="px-3 py-2 text-center">
                                            <a href="<?= base_url('cashier/receipt/' . $transaction['id']) ?>" 
                                               target="_blank"
                                               class="inline-flex items-center px-2 py-1 bg-blue-600 text-white text-xs font-medium rounded hover:bg-blue-700 transition-colors">
                                                <i class="fas fa-print mr-1"></i>Print
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
                
                <!-- Card View -->
                <div x-show="productView === 'card'" class="p-4 max-h-[500px] overflow-auto custom-scrollbar">
                    <?php if (empty($transactions)): ?>
                        <div class="text-center text-gray-500 py-12">
                            <i class="fas fa-inbox text-4xl mb-3 text-gray-300"></i>
                            <p class="font-medium">No product orders found</p>
                        </div>
                    <?php else: ?>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <?php foreach ($transactions as $transaction): ?>
                                <?php
                                $isAwaitingPayment = ($transaction['status'] === 'awaiting_or') || 
                                                     ($transaction['status'] === 'ready' && !empty($transaction['qr_scanned']));
                                $needsOrNumber = empty($transaction['or_number']) && $isAwaitingPayment;
                                ?>
                                <div class="bg-white border <?= $needsOrNumber ? 'border-orange-300 bg-orange-50' : 'border-gray-200' ?> rounded-lg p-3 hover:shadow-md transition-shadow">
                                    <div class="flex justify-between items-start mb-2">
                                        <div>
                                            <div class="font-semibold text-gray-900 text-sm"><?= esc($transaction['order_number']) ?></div>
                                            <div class="text-xs text-gray-500"><?= date('M j, g:i A', strtotime($transaction['created_at'])) ?></div>
                                        </div>
                                        <span class="text-lg font-bold text-green-600">₱<?= number_format($transaction['total_amount'], 2) ?></span>
                                    </div>
                                    <div class="flex items-center space-x-2 mb-2">
                                        <div class="h-6 w-6 rounded-full bg-gray-200 flex items-center justify-center">
                                            <i class="fas fa-user text-gray-400 text-xs"></i>
                                        </div>
                                        <div>
                                            <div class="text-xs font-medium text-gray-900"><?= esc($transaction['student_name']) ?></div>
                                            <div class="text-xs text-gray-500"><?= esc($transaction['cspc_id']) ?></div>
                                        </div>
                                    </div>
                                    <div class="flex justify-between items-center">
                                        <?php if (!empty($transaction['or_number'])): ?>
                                            <span class="text-xs font-medium text-green-600"><i class="fas fa-check-circle mr-1"></i>OR: <?= esc($transaction['or_number']) ?></span>
                                        <?php elseif ($needsOrNumber): ?>
                                            <span class="text-xs font-medium text-orange-600 animate-pulse"><i class="fas fa-exclamation-circle mr-1"></i>Needs OR#</span>
                                        <?php else: ?>
                                            <span class="text-xs text-gray-400">Pending</span>
                                        <?php endif; ?>
                                        <a href="<?= base_url('cashier/receipt/' . $transaction['id']) ?>" target="_blank"
                                           class="text-xs text-blue-600 hover:text-blue-800 font-medium">
                                            <i class="fas fa-print mr-1"></i>Print
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Vehicle Passes Section (1/3 width - Always Visible) -->
            <div class="lg:col-span-1 bg-white rounded-xl shadow-card border border-stroke fade-in"
                 x-show="currentType === 'all' || currentType === 'vehicle_passes'">
                <div class="px-4 py-3 border-b border-stroke bg-gradient-to-r from-meta-5/5 to-primary/5">
                    <h3 class="text-sm font-bold text-black">
                        <i class="fas fa-car mr-2 text-meta-5"></i>
                        Vehicle Passes
                        <?php 
                        // Fetch pending vehicle passes count
                        $pendingVPCount = $db->query("SELECT COUNT(*) as count FROM vehicle_passes WHERE status = 'approved' AND approval_stage IN ('gsu_approved', 'sticker_assigned') AND or_number IS NULL")->getRow()->count;
                        if ($pendingVPCount > 0): ?>
                        <span class="ml-2 px-2 py-0.5 text-xs font-bold text-white bg-meta-1 rounded-full"><?= $pendingVPCount ?> pending</span>
                        <?php endif; ?>
                    </h3>
                </div>
                
                <div class="overflow-auto max-h-[500px] custom-scrollbar">
                    <?php 
                    // Fetch vehicle passes with sticker_assigned status included
                    $vpQuery = $db->query("
                        SELECT 
                            vp.*,
                            sp.name as student_name,
                            sp.student_id_number as cspc_id,
                            sp.program as student_course,
                            sa.email as student_email
                        FROM vehicle_passes vp
                        LEFT JOIN student_profiles sp ON sp.student_id = vp.student_id
                        LEFT JOIN students_auth sa ON sa.id = vp.student_id
                        WHERE vp.status = 'approved'
                        ORDER BY 
                            CASE 
                                WHEN vp.or_number IS NULL AND vp.sticker_number IS NOT NULL AND vp.approval_stage = 'sticker_assigned' THEN 0
                                WHEN vp.or_number IS NULL AND vp.sticker_number IS NULL AND vp.approval_stage = 'gsu_approved' THEN 1
                                WHEN vp.or_number IS NOT NULL THEN 2
                                ELSE 3
                            END,
                            vp.approved_at DESC
                        LIMIT 30
                    ");
                    $vehiclePasses = $vpQuery->getResultArray();
                    ?>
                    
                    <?php if (empty($vehiclePasses)): ?>
                        <div class="px-4 py-12 text-center text-gray-500">
                            <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                <i class="fas fa-check-circle text-green-500 text-xl"></i>
                            </div>
                            <p class="font-medium">No vehicle passes</p>
                            <p class="text-xs">All caught up!</p>
                        </div>
                    <?php else: ?>
                        <div class="divide-y divide-gray-100">
                            <?php foreach ($vehiclePasses as $vp): ?>
                                <?php 
                                // Determine status based on workflow
                                // Workflow: GSU Approve -> Admin Sticker -> Cashier OR -> Full Approve
                                $hasSticker = !empty($vp['sticker_number']);
                                $hasOR = !empty($vp['or_number']);
                                $vpNeedsSticker = !$hasSticker && in_array($vp['approval_stage'], ['gsu_approved', 'pending']);
                                $vpNeedsOR = $hasSticker && !$hasOR && in_array($vp['approval_stage'], ['sticker_assigned', 'gsu_approved', 'partially_approved']);
                                $vpComplete = $hasOR;
                                
                                // Row styling based on status
                                $rowClass = '';
                                if ($vpNeedsOR) {
                                    $rowClass = 'bg-orange-50 border-l-4 border-orange-400';
                                } elseif ($vpNeedsSticker) {
                                    $rowClass = 'bg-yellow-50 border-l-4 border-yellow-400';
                                }
                                ?>
                                <div class="p-3 hover:bg-gray-50 transition-colors <?= $rowClass ?>"
                                     x-data="{ editing: false, orInput: '<?= esc($vp['or_number'] ?? '') ?>' }">
                                    <div class="flex justify-between items-start">
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center space-x-2 flex-wrap">
                                                <span class="font-semibold text-meta-5 text-xs"><?= esc($vp['application_number'] ?? 'VP-' . $vp['id']) ?></span>
                                                
                                                <!-- Status Badges -->
                                                <?php if ($vpComplete): ?>
                                                    <span class="px-1.5 py-0.5 text-xs font-medium text-green-700 bg-green-100 rounded">Paid</span>
                                                <?php elseif ($vpNeedsOR): ?>
                                                    <span class="px-1.5 py-0.5 text-xs font-bold text-orange-700 bg-orange-100 rounded animate-pulse">Enter OR#</span>
                                                <?php elseif ($vpNeedsSticker): ?>
                                                    <span class="px-1.5 py-0.5 text-xs font-medium text-yellow-700 bg-yellow-100 rounded">Awaiting Sticker</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="text-xs text-gray-700 font-medium mt-1 truncate"><?= esc($vp['student_name'] ?? 'Unknown') ?></div>
                                            <div class="text-xs text-gray-500"><?= esc($vp['cspc_id'] ?? 'N/A') ?></div>
                                            <div class="flex items-center space-x-2 mt-1 flex-wrap">
                                                <span class="inline-flex items-center text-xs text-blue-700 bg-blue-50 px-1.5 py-0.5 rounded">
                                                    <i class="fas fa-id-card mr-1"></i><?= esc($vp['plate_number'] ?? 'N/A') ?>
                                                </span>
                                                <?php if ($hasSticker): ?>
                                                    <span class="inline-flex items-center text-xs text-meta-5 bg-meta-5/10 px-1.5 py-0.5 rounded">
                                                        <i class="fas fa-tag mr-1"></i><?= esc($vp['sticker_number']) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="text-right flex-shrink-0 ml-2">
                                            <div class="text-sm font-bold text-green-600">₱<?= number_format($vp['price'] ?? 0, 2) ?></div>
                                            <div class="text-xs text-gray-400"><?= date('M j', strtotime($vp['approved_at'] ?? $vp['created_at'])) ?></div>
                                        </div>
                                    </div>
                                    
                                    <!-- OR Number Entry -->
                                    <div class="mt-2">
                                        <template x-if="editing">
                                            <div class="flex items-center space-x-1">
                                                <input type="text" 
                                                       x-model="orInput"
                                                       x-ref="vpOrInput<?= $vp['id'] ?>"
                                                       @keyup.enter="saveVpOR(<?= $vp['id'] ?>, orInput); editing = false;"
                                                       @keyup.escape="editing = false; orInput = '<?= esc($vp['or_number'] ?? '') ?>'"
                                                       placeholder="Enter OR#"
                                                       class="flex-1 px-2 py-1 text-xs border-2 border-meta-5 rounded focus:outline-none focus:ring-2 focus:ring-primary font-bold">
                                                <button @click="saveVpOR(<?= $vp['id'] ?>, orInput); editing = false;"
                                                        class="px-2 py-1 bg-green-500 text-white text-xs rounded hover:bg-green-600">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                                <button @click="editing = false; orInput = '<?= esc($vp['or_number'] ?? '') ?>'"
                                                        class="px-2 py-1 bg-gray-400 text-white text-xs rounded hover:bg-gray-500">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                        </template>
                                        <?php if ($hasOR): ?>
                                        <template x-if="!editing">
                                            <div class="flex items-center justify-between">
                                                <div class="inline-flex items-center px-2 py-1 bg-green-100 border border-green-300 rounded text-xs">
                                                    <i class="fas fa-check-circle text-green-600 mr-1"></i>
                                                    <span class="font-bold text-green-700">OR: <?= esc($vp['or_number']) ?></span>
                                                    <button @click="editing = true; $nextTick(() => $refs.vpOrInput<?= $vp['id'] ?>?.focus())"
                                                            class="ml-1 text-gray-400 hover:text-blue-600">
                                                        <i class="fas fa-pencil-alt"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </template>
                                        <?php elseif ($vpNeedsOR): ?>
                                        <template x-if="!editing">
                                            <button @click="editing = true; $nextTick(() => $refs.vpOrInput<?= $vp['id'] ?>?.focus())"
                                                    class="w-full px-3 py-1.5 bg-gradient-to-r from-orange-500 to-orange-600 text-white text-xs font-bold rounded hover:from-orange-600 hover:to-orange-700 shadow-sm animate-pulse">
                                                <i class="fas fa-hand-holding-usd mr-1"></i>ENTER OR#
                                            </button>
                                        </template>
                                        <?php elseif ($vpNeedsSticker): ?>
                                        <template x-if="!editing">
                                            <div class="flex items-center px-2 py-1.5 bg-yellow-100 border border-yellow-300 rounded text-xs">
                                                <i class="fas fa-clock text-yellow-600 mr-1"></i>
                                                <span class="text-yellow-700">Waiting for Admin to assign sticker</span>
                                            </div>
                                        </template>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- View All Link -->
                <div class="px-4 py-2 border-t border-stroke bg-gray-2">
                    <a href="<?= base_url('cashier/pending-payments?type=vehicle_passes') ?>" 
                       class="text-xs text-meta-5 hover:text-primary font-medium flex items-center justify-center">
                        <span>View All Vehicle Passes</span>
                        <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast Notification -->
    <div x-show="showToast" 
         x-transition:enter="transform ease-out duration-300"
         x-transition:enter-start="translate-x-full opacity-0"
         x-transition:enter-end="translate-x-0 opacity-100"
         x-transition:leave="transform ease-in duration-200"
         x-transition:leave-start="translate-x-0 opacity-100"
         x-transition:leave-end="translate-x-full opacity-0"
         class="fixed bottom-4 right-4 px-4 py-3 rounded-lg shadow-lg text-white z-50"
         :class="toastType === 'success' ? 'bg-green-500' : toastType === 'error' ? 'bg-red-500' : 'bg-blue-500'">
        <div class="flex items-center space-x-2">
            <i class="fas" :class="toastType === 'success' ? 'fa-check-circle' : toastType === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle'"></i>
            <span x-text="toastMessage"></span>
        </div>
    </div>

    <script>
        function cashierDashboard() {
            return {
                currentTime: '',
                autoRefreshCountdown: 60,
                isRefreshing: false,
                productView: 'table',
                currentType: '<?= ($currentType ?? 'all') ?>',
                
                // Toast notifications
                showToast: false,
                toastMessage: '',
                toastType: 'success',
                
                init() {
                    this.updateTime();
                    setInterval(() => this.updateTime(), 1000);
                    
                    // Auto-refresh countdown
                    setInterval(() => {
                        this.autoRefreshCountdown--;
                        if (this.autoRefreshCountdown <= 0) {
                            this.refreshData();
                            this.autoRefreshCountdown = 60;
                        }
                    }, 1000);
                },
                
                updateTime() {
                    const now = new Date();
                    this.currentTime = now.toLocaleTimeString('en-US', { 
                        hour12: true, 
                        hour: 'numeric', 
                        minute: '2-digit',
                        second: '2-digit'
                    });
                },
                
                refreshData() {
                    this.isRefreshing = true;
                    window.location.reload();
                },
                
                toast(message, type = 'success') {
                    this.toastMessage = message;
                    this.toastType = type;
                    this.showToast = true;
                    setTimeout(() => this.showToast = false, 4000);
                },
                
                async saveOrderOR(orderId, orNumber) {
                    if (!orNumber || !orNumber.trim()) {
                        this.toast('Please enter an OR number', 'error');
                        return;
                    }
                    
                    try {
                        const response = await fetch(`/cashier/order/${orderId}/add-or`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({ or_number: orNumber.trim() })
                        });
                        
                        const result = await response.json();
                        
                        if (result.success) {
                            this.toast('OR number saved successfully!', 'success');
                            setTimeout(() => window.location.reload(), 1500);
                        } else {
                            this.toast(result.message || 'Failed to save OR number', 'error');
                        }
                    } catch (error) {
                        console.error('Error:', error);
                        this.toast('An error occurred. Please try again.', 'error');
                    }
                },
                
                async saveVpOR(vehiclePassId, orNumber) {
                    if (!orNumber || !orNumber.trim()) {
                        this.toast('Please enter an OR number', 'error');
                        return;
                    }
                    
                    // Basic client-side validation
                    const trimmedOR = orNumber.trim();
                    if (trimmedOR.length < 3) {
                        this.toast('OR number must be at least 3 characters', 'error');
                        return;
                    }
                    
                    try {
                        const response = await fetch(`/cashier/vehicle-pass/${vehiclePassId}/add-or`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({ or_number: trimmedOR })
                        });
                        
                        const result = await response.json();
                        
                        if (result.success) {
                            this.toast('OR number saved successfully!', 'success');
                            setTimeout(() => window.location.reload(), 1500);
                        } else {
                            // Show detailed error message based on error type
                            let errorMessage = result.message || 'Failed to save OR number';
                            
                            // Add helpful context for specific errors
                            if (result.error_type === 'prerequisite' && result.missing_step === 'sticker_assignment') {
                                errorMessage = '⚠️ ' + errorMessage;
                                this.toast(errorMessage, 'warning');
                            } else if (result.error_type === 'duplicate') {
                                errorMessage = '❌ ' + errorMessage;
                                this.toast(errorMessage, 'error');
                            } else {
                                this.toast(errorMessage, 'error');
                            }
                        }
                    } catch (error) {
                        console.error('Error:', error);
                        this.toast('An error occurred. Please try again.', 'error');
                    }
                },
                
                exportTransactions() {
                    const currentParams = new URLSearchParams(window.location.search);
                    const exportUrl = '/cashier/export/transactions?' + currentParams.toString();
                    window.open(exportUrl, '_blank');
                    this.toast('Generating PDF report...', 'info');
                },
                
                exportReport(type) {
                    const currentParams = new URLSearchParams(window.location.search);
                    
                    // Set the export type
                    currentParams.set('export_type', type);
                    
                    // Include current filters
                    const date = currentParams.get('date') || new Date().toISOString().split('T')[0];
                    const status = currentParams.get('status') || 'all';
                    const search = currentParams.get('search') || '';
                    
                    let exportUrl = '';
                    let reportName = '';
                    
                    switch(type) {
                        case 'orders':
                            exportUrl = '/cashier/export/orders?' + currentParams.toString();
                            reportName = 'Product Orders Report';
                            break;
                        case 'vehicle_passes':
                            exportUrl = '/cashier/export/vehicle-passes?' + currentParams.toString();
                            reportName = 'Vehicle Passes Report';
                            break;
                        case 'all':
                        default:
                            exportUrl = '/cashier/export/transactions?' + currentParams.toString();
                            reportName = 'All Transactions Report';
                            break;
                    }
                    
                    window.open(exportUrl, '_blank');
                    this.toast(`Generating ${reportName}...`, 'info');
                }
            }
        }
    </script>
</body>
</html>
