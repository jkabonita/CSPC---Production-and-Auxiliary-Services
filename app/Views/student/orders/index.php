<?= $this->extend('layouts/student/main_layout') ?>

<?= $this->section('content') ?>

<!-- Modern E-commerce Orders Header -->
<div class="relative overflow-hidden bg-gradient-to-br from-white via-gray-50 to-blue-50 py-6 lg:py-8">
    <div class="absolute inset-0 bg-gradient-to-r from-primary/5 to-secondary/5"></div>
    <div class="relative max-w-280 mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Breadcrumb Navigation -->
        <nav class="flex mb-3" aria-label="Breadcrumb">
            <ol class="inline-flex items-center space-x-1 md:space-x-3">
                <li class="inline-flex items-center">
                    <a href="<?= base_url('student/dashboard') ?>" class="text-bodydark hover:text-primary transition-colors">
                        <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z"/>
                        </svg>
                        Dashboard
                    </a>
                </li>
                <li>
                    <div class="flex items-center">
                        <svg class="w-4 h-4 text-bodydark2" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/>
                        </svg>
                        <span class="ml-1 text-bodydark font-medium">My Orders</span>
                    </div>
                </li>
            </ol>
        </nav>
        
        <!-- Header Content -->
        <div class="text-left">
            <h1 class="text-2xl md:text-3xl font-bold text-black mb-2">
                My
                <span class="bg-gradient-to-r from-primary to-secondary bg-clip-text text-transparent">
                    Orders
                </span>
            </h1>
            <p class="text-bodydark text-sm max-w-2xl">
                Track your purchases and review your order history
            </p>
        </div>
        
        <!-- Enhanced Quick Stats -->
        <?php if (!empty($orders)): ?>
            <div class="mt-4 grid grid-cols-2 md:grid-cols-4 gap-3">
                <div class="bg-white/80 backdrop-blur-sm border border-stroke/50 rounded-xl p-4 text-center shadow-card hover:shadow-6 transition-all duration-300">
                    <div class="text-xl font-bold text-black mb-0.5"><?= count($orders) ?></div>
                    <div class="text-xs text-bodydark font-medium">Total Orders</div>
                    <div class="w-6 h-0.5 bg-gradient-to-r from-primary to-secondary rounded-full mx-auto mt-1.5"></div>
                </div>
                <div class="bg-white/80 backdrop-blur-sm border border-stroke/50 rounded-xl p-4 text-center shadow-card hover:shadow-6 transition-all duration-300">
                    <div class="text-xl font-bold text-meta-6 mb-0.5"><?= count(array_filter($orders, fn($o) => strtolower($o['status']) === 'pending')) ?></div>
                    <div class="text-xs text-bodydark font-medium">Pending</div>
                    <div class="w-6 h-0.5 bg-meta-6 rounded-full mx-auto mt-1.5"></div>
                </div>
                <div class="bg-white/80 backdrop-blur-sm border border-stroke/50 rounded-xl p-4 text-center shadow-card hover:shadow-6 transition-all duration-300">
                    <div class="text-xl font-bold text-meta-3 mb-0.5"><?= count(array_filter($orders, fn($o) => strtolower($o['status']) === 'completed')) ?></div>
                    <div class="text-xs text-bodydark font-medium">Completed</div>
                    <div class="w-6 h-0.5 bg-meta-3 rounded-full mx-auto mt-1.5"></div>
                </div>
                <div class="bg-white/80 backdrop-blur-sm border border-stroke/50 rounded-xl p-4 text-center shadow-card hover:shadow-6 transition-all duration-300">
                    <div class="text-xl font-bold text-black mb-0.5">₱<?= number_format($totalSpent ?? 0, 2) ?></div>
                    <div class="text-xs text-bodydark font-medium">Total Spent</div>
                    <div class="w-6 h-0.5 bg-gradient-to-r from-green-400 to-green-600 rounded-full mx-auto mt-1.5"></div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Enhanced Orders Content -->
<div class="max-w-280 px-4 py-4 sm:px-6 lg:px-8 lg:py-6 mx-auto">
    
    <!-- Lazada/Shopee Style Status Tabs -->
    <div class="mb-4">
        <div class="bg-white border border-stroke/50 rounded-2xl shadow-card overflow-hidden">
            <div class="flex overflow-x-auto scrollbar-hide">
                <button type="button" 
                        onclick="openStatusModal('all')" 
                        id="tab-all"
                        class="status-tab flex-1 min-w-[100px] py-3 px-4 text-center font-semibold text-xs transition-all duration-200 border-b-2 border-primary bg-primary/5 text-primary">
                    <div class="flex flex-col items-center gap-0.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                        <span>All</span>
                        <span class="text-[10px] opacity-70"><?= count($orders) ?></span>
                    </div>
                </button>
                
                <button type="button" 
                        onclick="openStatusModal('pending')" 
                        id="tab-pending"
                        class="status-tab flex-1 min-w-[100px] py-3 px-4 text-center font-semibold text-xs transition-all duration-200 border-b-2 border-transparent hover:bg-gray-2 text-bodydark">
                    <div class="flex flex-col items-center gap-1">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Pending</span>
                        <span class="text-xs opacity-70"><?= count(array_filter($orders, fn($o) => strtolower($o['status']) === 'pending')) ?></span>
                    </div>
                </button>
                
                <button type="button" 
                        onclick="openStatusModal('confirmed')" 
                        id="tab-confirmed"
                        class="status-tab flex-1 min-w-[120px] py-4 px-6 text-center font-semibold text-sm transition-all duration-200 border-b-3 border-transparent hover:bg-gray-2 text-bodydark">
                    <div class="flex flex-col items-center gap-1">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Confirmed</span>
                        <span class="text-xs opacity-70"><?= count(array_filter($orders, fn($o) => strtolower($o['status']) === 'confirmed')) ?></span>
                    </div>
                </button>
                
                <button type="button" 
                        onclick="openStatusModal('ready')" 
                        id="tab-ready"
                        class="status-tab flex-1 min-w-[120px] py-4 px-6 text-center font-semibold text-sm transition-all duration-200 border-b-3 border-transparent hover:bg-gray-2 text-bodydark">
                    <div class="flex flex-col items-center gap-1">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                        </svg>
                        <span>Ready</span>
                        <span class="text-xs opacity-70"><?= count(array_filter($orders, fn($o) => strtolower($o['status']) === 'ready')) ?></span>
                    </div>
                </button>
                
                <button type="button" 
                        onclick="openStatusModal('completed')" 
                        id="tab-completed"
                        class="status-tab flex-1 min-w-[120px] py-4 px-6 text-center font-semibold text-sm transition-all duration-200 border-b-3 border-transparent hover:bg-gray-2 text-bodydark">
                    <div class="flex flex-col items-center gap-1">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                        </svg>
                        <span>Completed</span>
                        <span class="text-xs opacity-70"><?= count(array_filter($orders, fn($o) => strtolower($o['status']) === 'completed')) ?></span>
                    </div>
                </button>
                
                <button type="button" 
                        onclick="openStatusModal('cancelled')" 
                        id="tab-cancelled"
                        class="status-tab flex-1 min-w-[120px] py-4 px-6 text-center font-semibold text-sm transition-all duration-200 border-b-3 border-transparent hover:bg-gray-2 text-bodydark">
                    <div class="flex flex-col items-center gap-1">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Cancelled</span>
                        <span class="text-xs opacity-70"><?= count(array_filter($orders, fn($o) => strtolower($o['status']) === 'cancelled')) ?></span>
                    </div>
                </button>
            </div>
        </div>
    </div>
    
    <!-- Modern Search and Filter Controls -->
    <div class="mb-4 bg-white border border-stroke/50 rounded-2xl shadow-card p-4">
        <div class="flex flex-col xl:flex-row gap-4 justify-between items-start xl:items-center">
            
            <!-- Enhanced Real-time Search Input -->
            <div class="relative flex-1 max-w-md">
                <div class="absolute inset-y-0 left-0 flex items-center pointer-events-none z-20 pl-3">
                    <svg class="w-4 h-4 text-bodydark" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="8"/>
                        <path d="m21 21-4.35-4.35"/>
                    </svg>
                </div>
                <input type="text" 
                       id="orders-search"
                       class="py-2.5 pl-10 pr-9 block w-full border border-stroke rounded-xl text-sm bg-white text-black placeholder-bodydark focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all duration-200" 
                       placeholder="Search by order number, status, or product..."
                       autocomplete="off">
                <div class="absolute inset-y-0 right-0 flex items-center pr-2.5 z-30">
                    <button type="button" id="clear-search" class="p-1 rounded-md hover:bg-gray-100 active:bg-gray-200 transition-colors hidden">
                        <svg class="w-4 h-4 text-bodydark2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>
            
            <!-- Enhanced Filter Controls -->
            <div class="flex flex-wrap gap-3 items-center">
                <!-- Status Filter -->
                <div class="flex items-center gap-x-2">
                    <label class="text-xs font-semibold text-black min-w-0 flex-shrink-0">Status:</label>
                    <select id="status-filter" 
                            class="py-2 px-3 pr-8 block border border-stroke rounded-xl text-xs bg-white text-black focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all min-w-0">
                        <option value="all">All Orders</option>
                        <option value="pending">🟡 Pending</option>
                        <option value="confirmed">🔵 Confirmed</option>
                        <option value="completed">🟢 Completed</option>
                        <option value="cancelled">🔴 Cancelled</option>
                    </select>
                </div>
                
                <!-- Date Range Filter -->
                <div class="flex items-center gap-x-2">
                    <label class="text-xs font-semibold text-black min-w-0 flex-shrink-0">Period:</label>
                    <select id="date-filter" 
                            class="py-2 px-3 pr-8 block border border-stroke rounded-xl text-xs bg-white text-black focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all min-w-0">
                        <option value="all">All Time</option>
                        <option value="today">Today</option>
                        <option value="week">This Week</option>
                        <option value="month">This Month</option>
                        <option value="year">This Year</option>
                    </select>
                </div>
                
                <!-- Sort Options -->
                <div class="flex items-center gap-x-2">
                    <label class="text-xs font-semibold text-black min-w-0 flex-shrink-0">Sort:</label>
                    <select id="sort-filter" 
                            class="py-2 px-3 pr-8 block border border-stroke rounded-xl text-xs bg-white text-black focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all min-w-0">
                        <option value="newest">📅 Newest First</option>
                        <option value="oldest">📅 Oldest First</option>
                        <option value="amount-high">💰 Highest Amount</option>
                        <option value="amount-low">💰 Lowest Amount</option>
                        <option value="status">📊 By Status</option>
                    </select>
                </div>
                
                <!-- View Toggle -->
                <div class="flex items-center bg-gray-2 rounded-lg p-0.5">
                    <button type="button" id="grid-view-btn" onclick="setViewMode('grid')" class="p-1.5 rounded-md transition-all duration-200 bg-white shadow-sm">
                        <svg class="w-3.5 h-3.5 text-black" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <rect x="3" y="3" width="7" height="7"/>
                            <rect x="14" y="3" width="7" height="7"/>
                            <rect x="3" y="14" width="7" height="7"/>
                            <rect x="14" y="14" width="7" height="7"/>
                        </svg>
                    </button>
                    <button type="button" id="list-view-btn" onclick="setViewMode('list')" class="p-1.5 rounded-md transition-all duration-200 text-bodydark hover:bg-white/50">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <line x1="8" y1="6" x2="21" y2="6"/>
                            <line x1="8" y1="12" x2="21" y2="12"/>
                            <line x1="8" y1="18" x2="21" y2="18"/>
                            <line x1="3" y1="6" x2="3.01" y2="6"/>
                            <line x1="3" y1="12" x2="3.01" y2="12"/>
                            <line x1="3" y1="18" x2="3.01" y2="18"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Active Filters Display -->
        <div id="active-filters" class="mt-4 flex flex-wrap gap-2 hidden">
            <span class="text-sm font-medium text-black mr-2">Active filters:</span>
            <!-- Dynamic filter tags will be inserted here -->
        </div>
        
        <!-- Search Results Counter -->
        <div id="search-results" class="mt-4 text-sm text-bodydark hidden">
            <!-- Results counter will be shown here -->
        </div>
    </div>
    
    <!-- Orders Container -->
    <div id="orders-container">
        <?php if (!empty($orders)): ?>
            <!-- Enhanced Orders Grid -->
            <div class="space-y-3" id="orders-list">
                <?php foreach ($orders as $order): ?>
                    <div class="order-item bg-white border border-stroke/50 shadow-card rounded-xl p-4 hover:shadow-8 hover:border-primary/20 transition-all duration-300 group" 
                         data-status="<?= strtolower($order['status']) ?>" 
                         data-search="<?= strtolower($order['order_number'] . ' ' . $order['status'] . ' ' . implode(' ', array_column($order['items'], 'product_name'))) ?>"
                         data-date="<?= date('Y-m-d', strtotime($order['created_at'])) ?>"
                         data-amount="<?= $order['total_amount'] ?>">
                        
                        <!-- Enhanced Order Header -->
                        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 mb-4">
                            <div class="flex items-start gap-x-3">
                                <div class="flex-shrink-0">
                                    <div class="w-12 h-12 bg-gradient-to-br from-primary/10 to-secondary/10 rounded-xl flex items-center justify-center border border-primary/20 group-hover:border-primary/40 transition-all duration-300">
                                        <span class="text-xs font-bold text-primary">
                                            #<?= substr($order['order_number'], -4) ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="grow min-w-0">
                                    <h3 class="text-base font-bold text-black mb-0.5 group-hover:text-primary transition-colors">
                                        Order #<?= esc($order['order_number']) ?>
                                    </h3>
                                    <p class="text-xs text-bodydark mb-1">
                                        Placed on <span class="font-medium"><?= date('M j, Y \a\t g:i A', strtotime($order['created_at'])) ?></span>
                                    </p>
                                    <div class="flex items-center gap-x-3 text-[10px] text-bodydark">
                                        <div class="flex items-center gap-x-1">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                                            </svg>
                                            <span><?= count($order['items']) ?> item<?= count($order['items']) > 1 ? 's' : '' ?></span>
                                        </div>
                                        <span>•</span>
                                        <div class="flex items-center gap-x-1">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                                            </svg>
                                            <span><?= ucfirst(str_replace('_', ' ', $order['payment_method'] ?? 'Not specified')) ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3">
                                <!-- Enhanced Status Badge -->
                                <?php 
                                $statusClass = '';
                                switch(strtolower($order['status'])) {
                                    case 'pending':
                                        $statusClass = 'bg-gradient-to-r from-meta-6/10 to-meta-6/20 text-meta-6 border border-meta-6/30';
                                        $dotClass = 'bg-meta-6 animate-pulse';
                                        break;
                                    case 'confirmed':
                                        $statusClass = 'bg-gradient-to-r from-primary/10 to-primary/20 text-primary border border-primary/30';
                                        $dotClass = 'bg-primary';
                                        break;
                                    case 'ready':
                                        $statusClass = 'bg-gradient-to-r from-meta-5/10 to-meta-5/20 text-meta-5 border border-meta-5/30';
                                        $dotClass = 'bg-meta-5 animate-pulse';
                                        break;
                                    case 'awaiting_or':
                                        $statusClass = 'bg-gradient-to-r from-warning/10 to-warning/20 text-warning border border-warning/30';
                                        $dotClass = 'bg-warning animate-pulse';
                                        break;
                                    case 'completed':
                                        $statusClass = 'bg-gradient-to-r from-meta-3/10 to-meta-3/20 text-meta-3 border border-meta-3/30';
                                        $dotClass = 'bg-meta-3';
                                        break;
                                    case 'cancelled':
                                        $statusClass = 'bg-gradient-to-r from-meta-1/10 to-meta-1/20 text-meta-1 border border-meta-1/30';
                                        $dotClass = 'bg-meta-1';
                                        break;
                                    default:
                                        $statusClass = 'bg-gradient-to-r from-bodydark1/10 to-bodydark1/20 text-bodydark border border-bodydark1/30';
                                        $dotClass = 'bg-bodydark';
                                }
                                
                                // Format status display text
                                $statusDisplay = $order['status'] === 'awaiting_or' ? 'Awaiting OR' : ucfirst($order['status']);
                                ?>
                                <span class="inline-flex items-center gap-x-1.5 py-1.5 px-3 rounded-full text-xs font-semibold <?= $statusClass ?>">
                                    <span class="w-1.5 h-1.5 rounded-full <?= $dotClass ?>"></span>
                                    <?= $statusDisplay ?>
                                </span>
                                
                                <!-- Enhanced Total Amount -->
                                <div class="text-right">
                                    <p class="text-lg font-bold text-black mb-0.5">
                                        ₱<?= number_format($order['total_amount'], 2) ?>
                                    </p>
                                    <p class="text-[10px] text-bodydark uppercase tracking-wide font-medium">
                                        Total Amount
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Enhanced Order Items Preview -->
                        <div class="mb-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                                <?php 
                                // Load the ProductImage helper
                                helper('ProductImage');
                                foreach (array_slice($order['items'], 0, 3) as $item): 
                                ?>
                                    <div class="flex items-center gap-x-2 p-3 bg-gradient-to-r from-gray-2 to-gray rounded-lg border border-stroke/30 hover:border-primary/30 transition-all duration-200">
                                        <div class="flex-shrink-0">
                                            <div class="relative w-10 h-10 rounded-lg overflow-hidden bg-white border border-stroke/50">
                                                <img class="w-full h-full object-cover" 
                                                     src="<?= getProductImageUrl($item['product_image'] ?? $item['image'] ?? null, true) ?>" 
                                                     alt="<?= esc($item['product_name']) ?>"
                                                     loading="lazy"
                                                     onerror="this.src='<?= base_url("images/branding/paxs-logo.png") ?>'">
                                                <div class="absolute inset-0 bg-gradient-to-t from-black/10 to-transparent"></div>
                                            </div>
                                        </div>
                                        
                                        <div class="grow min-w-0">
                                            <h4 class="font-semibold text-black text-xs truncate mb-0.5"><?= esc($item['product_name']) ?></h4>
                                            <p class="text-[10px] text-bodydark">
                                                Qty: <span class="font-medium"><?= $item['quantity'] ?></span> × 
                                                <span class="font-medium">₱<?= number_format($item['price'], 2) ?></span>
                                            </p>
                                        </div>
                                        
                                        <div class="text-right flex-shrink-0">
                                            <p class="font-bold text-black text-xs">
                                                ₱<?= number_format($item['quantity'] * $item['price'], 2) ?>
                                            </p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                
                                <?php if (count($order['items']) > 3): ?>
                                    <div class="flex items-center justify-center p-3 bg-gradient-to-r from-gray-2 to-gray rounded-lg border-2 border-dashed border-stroke hover:border-primary/50 transition-colors">
                                        <span class="text-xs text-bodydark font-medium">
                                            +<?= count($order['items']) - 3 ?> more item<?= count($order['items']) - 3 > 1 ? 's' : '' ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Enhanced Order Actions -->
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 pt-4 border-t border-stroke/50">
                            <div class="flex items-center gap-x-4 text-xs text-bodydark">
                                <!-- Delivery Method -->
                                <?php if (!empty($order['delivery_method'])): ?>
                                    <div class="flex items-center gap-x-1.5">
                                        <div class="w-1 h-1 bg-primary rounded-full"></div>
                                        <span class="font-medium"><?= ucfirst(str_replace('_', ' ', $order['delivery_method'])) ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Last Updated -->
                                <div class="flex items-center gap-x-1.5">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <circle cx="12" cy="12" r="10"/>
                                        <polyline points="12,6 12,12 16,14"/>
                                    </svg>
                                    <span>Updated <?= date('M j, g:i A', strtotime($order['updated_at'] ?? $order['created_at'])) ?></span>
                                </div>
                            </div>
                            
                            <div class="flex items-center gap-x-2">
                                <!-- View Details Button -->
                                <a href="<?= base_url('student/orders/view/' . $order['id']) ?>" 
                                   class="py-2 px-4 inline-flex items-center gap-x-1.5 text-xs font-semibold rounded-lg border border-stroke bg-white text-black shadow-card hover:bg-gray-2 hover:shadow-6 hover:border-primary/30 focus:outline-none focus:bg-gray-2 transition-all duration-200">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    View Details
                                </a>
                                
                                <!-- Status-specific Action Buttons -->
                                <?php if (strtolower($order['status']) === 'completed'): ?>
                                <button type="button" 
                                class="py-2 px-4 inline-flex items-center gap-x-1.5 text-xs font-semibold rounded-lg border border-transparent bg-gradient-to-r from-primary to-secondary text-white hover:from-primary/90 hover:to-secondary/90 focus:outline-none shadow-4 hover:shadow-6 transition-all duration-200"
                                onclick="reorderItems('<?= $order['id'] ?>')"> 
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m-.4-1H2m5.4 13a2 2 0 11-4 0 2 2 0 014 0zm10 0a2 2 0 11-4 0 2 2 0 014 0z"/>
                                </svg>
                                Buy Again
                                </button>
                                <?php elseif (strtolower($order['status']) === 'pending'): ?>
                                    <button type="button" 
                                            class="py-2 px-4 inline-flex items-center gap-x-1.5 text-xs font-semibold rounded-lg border border-transparent bg-gradient-to-r from-meta-1 to-red-600 text-white hover:from-meta-1/90 hover:to-red-600/90 focus:outline-none shadow-4 hover:shadow-6 transition-all duration-200"
                                            onclick="cancelOrder('<?= $order['id'] ?>', '<?= $order['order_number'] ?>')">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                        Cancel Order
                                    </button>
                                <?php elseif (strtolower($order['status']) === 'confirmed'): ?>
                                    <div class="px-3 py-1.5 bg-gradient-to-r from-primary/10 to-secondary/10 rounded-lg border border-primary/20">
                                        <span class="text-xs font-medium text-primary">Processing...</span>
                                    </div>
                                <?php elseif (strtolower($order['status']) === 'ready'): ?>
                                    <div class="px-3 py-1.5 bg-gradient-to-r from-meta-5/10 to-meta-5/20 rounded-lg border border-meta-5/30">
                                        <span class="text-xs font-medium text-meta-5 flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5 animate-pulse" fill="currentColor" viewBox="0 0 24 24">
                                                <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                            Ready for Pickup
                                        </span>
                                    </div>
                                <?php elseif (strtolower($order['status']) === 'awaiting_or'): ?>
                                    <div class="px-3 py-1.5 bg-gradient-to-r from-warning/10 to-warning/20 rounded-lg border border-warning/30">
                                        <span class="text-xs font-medium text-warning flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5 animate-pulse" fill="currentColor" viewBox="0 0 24 24">
                                                <path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                            Processing Payment
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        
            <!-- Load More Button -->
            <?php if (count($orders) >= 10): ?>
                <div class="text-center mt-6">
                    <button type="button" 
                            id="load-more-orders"
                            class="py-2.5 px-6 inline-flex items-center gap-x-1.5 text-sm font-semibold rounded-lg border border-transparent bg-gradient-to-r from-primary to-secondary text-white hover:from-primary/90 hover:to-secondary/90 focus:outline-none shadow-4 hover:shadow-6 transition-all duration-200"
                            onclick="loadMoreOrders()">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"/>
                        </svg>
                        Load More Orders
                    </button>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <!-- Enhanced Empty State -->
            <div class="text-center py-12">
                <div class="max-w-md mx-auto">
                    <div class="mb-6">
                        <div class="w-20 h-20 bg-gradient-to-br from-primary/10 to-secondary/10 rounded-2xl flex items-center justify-center mx-auto mb-4 border border-primary/20">
                            <svg class="w-10 h-10 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                            </svg>
                        </div>
                        <h3 class="text-xl font-bold text-black mb-2">No Orders Yet</h3>
                        <p class="text-bodydark text-sm mb-6">
                            You haven't placed any orders yet. Start shopping to see your order history here.
                        </p>
                    </div>
                    
                    <div class="space-y-3">
                        <a href="<?= base_url('student/products') ?>" 
                           class="w-full py-3 px-5 inline-flex items-center justify-center gap-x-1.5 text-sm font-semibold rounded-lg border border-transparent bg-gradient-to-r from-primary to-secondary text-white hover:from-primary/90 hover:to-secondary/90 focus:outline-none shadow-4 hover:shadow-6 transition-all duration-200">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m-.4-1H2m5.4 13a2 2 0 11-4 0 2 2 0 014 0zm10 0a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                            Start Shopping
                        </a>
                        
                        <a href="<?= base_url('student/vehicle-pass') ?>" 
                           class="w-full py-2.5 px-5 inline-flex items-center justify-center gap-x-1.5 text-sm font-semibold rounded-lg border border-stroke bg-white text-black hover:bg-gray-2 hover:border-primary/30 focus:outline-none transition-all duration-200">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/>
                            </svg>
                            Apply for Vehicle Pass
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- No Results Message -->
    <div id="no-results" class="text-center py-12 hidden">
        <div class="max-w-md mx-auto">
            <div class="w-16 h-16 bg-gray-2 rounded-2xl flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-bodydark" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>
            <h3 class="text-lg font-bold text-black mb-2">No orders found</h3>
            <p class="text-bodydark text-sm mb-4">
                Try adjusting your search or filters to find what you're looking for.
            </p>
            <button type="button" onclick="clearAllFilters()" 
                    class="py-2.5 px-5 inline-flex items-center gap-x-1.5 text-sm font-semibold rounded-lg border border-transparent bg-primary text-white hover:bg-primary/90 focus:outline-none transition-all duration-200">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
                Clear All Filters
            </button>
        </div>
    </div>
</div>

<script>
console.log('🛍️ [ORDERS] Initializing real-time search...');

// Global variables
let currentView = 'grid';
let originalOrdersHTML = '';
let filteredOrders = [];
let searchTimeout = null;
const SEARCH_DELAY = 150; // ms
const BASE_URL = '<?= base_url() ?>';
const CSRF_TOKEN = '<?= csrf_token() ?>';

// Add custom styles for modal scrolling
const style = document.createElement('style');
style.textContent = `
    .scrollbar-hide::-webkit-scrollbar {
        display: none;
    }
    .scrollbar-hide {
        -ms-overflow-style: none;
        scrollbar-width: none;
    }
    @media (max-width: 640px) {
        body.modal-open {
            overflow: hidden;
        }
    }
`;
document.head.appendChild(style);

// Initialize page
document.addEventListener('DOMContentLoaded', function() {
    console.log('🛍️ [ORDERS] Page loaded, setting up real-time search');
    
    try {
        const ordersList = document.getElementById('orders-list');
        if (ordersList) {
            originalOrdersHTML = ordersList.innerHTML;
        }
        
        // Setup real-time search
        setupRealTimeSearch();
        
        // Setup filter event listeners
        setupFilterListeners();
        
        // Check for order confirmation notification (from URL parameter)
        checkForOrderConfirmation();
        
        console.log('✅ [ORDERS] Real-time search initialized successfully');
    } catch (error) {
        console.error('❌ [ORDERS] Error initializing search:', error);
    }
});

// Check for order confirmation from URL parameter
function checkForOrderConfirmation() {
    const urlParams = new URLSearchParams(window.location.search);
    const orderConfirmed = urlParams.get('order_confirmed');
    const orderNumber = urlParams.get('order_number');
    
    if (orderConfirmed === 'true' && orderNumber) {
        // Show confirmation modal
        showOrderConfirmedModal(orderNumber);
        
        // Clean URL (remove parameters)
        const cleanUrl = window.location.pathname;
        window.history.replaceState({}, document.title, cleanUrl);
    }
}

// Show order confirmed modal (Lazada/Shopee style)
function showOrderConfirmedModal(orderNumber) {
    const modalHTML = `
        <div id="order-confirmed-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
            <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4 transform transition-all duration-300 scale-95 opacity-0">
                <div class="p-8">
                    <!-- Success Animation Icon -->
                    <div class="flex items-center justify-center mb-6">
                        <div class="relative">
                            <div class="w-24 h-24 bg-gradient-to-br from-meta-3/20 to-green-100 rounded-full flex items-center justify-center border-4 border-meta-3/30 animate-pulse">
                                <svg class="w-12 h-12 text-meta-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                </svg>
                            </div>
                            <div class="absolute -top-2 -right-2 w-8 h-8 bg-gradient-to-br from-primary to-secondary rounded-full flex items-center justify-center">
                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Modal Content -->
                    <div class="text-center mb-8">
                        <h3 class="text-2xl font-bold text-black mb-3">
                            🎉 Order Confirmed!
                        </h3>
                        <p class="text-bodydark text-base leading-relaxed mb-4">
                            Your order <span class="font-bold text-primary">#${orderNumber}</span> has been confirmed and is being processed.
                        </p>
                        <div class="bg-gradient-to-r from-primary/5 to-secondary/5 border border-primary/20 rounded-xl p-4">
                            <p class="text-sm text-primary font-medium mb-2">
                                🔔 What's next?
                            </p>
                            <ul class="text-xs text-left text-bodydark space-y-1.5">
                                <li class="flex items-start gap-2">
                                    <svg class="w-4 h-4 text-meta-3 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                    </svg>
                                    <span>We're preparing your order</span>
                                </li>
                                <li class="flex items-start gap-2">
                                    <svg class="w-4 h-4 text-meta-3 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                    </svg>
                                    <span>You'll be notified when it's ready for pickup</span>
                                </li>
                                <li class="flex items-start gap-2">
                                    <svg class="w-4 h-4 text-meta-3 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                    </svg>
                                    <span>Track your order status anytime</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                    
                    <!-- Modal Actions -->
                    <div class="space-y-3">
                        <button type="button" 
                                onclick="closeOrderConfirmedModal()" 
                                class="w-full py-3.5 px-4 text-sm font-semibold rounded-xl border border-transparent bg-gradient-to-r from-primary to-secondary text-white hover:from-primary/90 hover:to-secondary/90 focus:outline-none focus:ring-2 focus:ring-primary/20 shadow-4 hover:shadow-6 transition-all duration-200">
                            <span class="flex items-center justify-center gap-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                </svg>
                                View My Orders
                            </span>
                        </button>
                        <button type="button" 
                                onclick="window.location.href='${BASE_URL}/student/products'" 
                                class="w-full py-3 px-4 text-sm font-semibold rounded-xl border border-stroke bg-white text-black hover:bg-gray-2 hover:border-primary/30 focus:outline-none focus:ring-2 focus:ring-primary/20 transition-all duration-200">
                            <span class="flex items-center justify-center gap-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m-.4-1H2m5.4 13a2 2 0 11-4 0 2 2 0 014 0zm10 0a2 2 0 11-4 0 2 2 0 014 0z"/>
                                </svg>
                                Continue Shopping
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Add modal to page
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    
    // Prevent body scroll on mobile
    document.body.classList.add('modal-open');
    
    // Animate modal in
    setTimeout(() => {
        const modal = document.getElementById('order-confirmed-modal');
        const modalContent = modal.querySelector('div > div');
        if (modal && modalContent) {
            modalContent.classList.remove('scale-95', 'opacity-0');
            modalContent.classList.add('scale-100', 'opacity-100');
        }
    }, 10);
    
    // Close modal on backdrop click
    document.getElementById('order-confirmed-modal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closeOrderConfirmedModal();
        }
    });
    
    // Close modal on Escape key
    document.addEventListener('keydown', function escapeHandler(e) {
        if (e.key === 'Escape') {
            closeOrderConfirmedModal();
            document.removeEventListener('keydown', escapeHandler);
        }
    });
}

// Close order confirmed modal
function closeOrderConfirmedModal() {
    const modal = document.getElementById('order-confirmed-modal');
    if (modal) {
        const modalContent = modal.querySelector('div > div');
        if (modalContent) {
            modalContent.classList.add('scale-95', 'opacity-0');
            modalContent.classList.remove('scale-100', 'opacity-100');
        }
        
        setTimeout(() => {
            modal.remove();
            // Auto-filter to confirmed tab
            filterByTab('confirmed');
        }, 300);
    }
}

// Setup real-time search
function setupRealTimeSearch() {
    const searchInput = document.getElementById('orders-search');
    const clearButton = document.getElementById('clear-search');
    
    if (!searchInput) {
        console.warn('⚠️ [ORDERS] Search input not found');
        return;
    }
    
    // Real-time search with debouncing
    searchInput.addEventListener('input', function(e) {
        const value = e.target.value.trim();
        
        // Show/hide clear button
        if (clearButton) {
            if (value.length > 0) {
                clearButton.classList.remove('hidden');
            } else {
                clearButton.classList.add('hidden');
            }
        }
        
        // Debounce search
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            performRealTimeSearch(value);
        }, SEARCH_DELAY);
    });
    
    // Handle Enter key
    searchInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            clearTimeout(searchTimeout);
            performRealTimeSearch(e.target.value.trim());
        }
    });
    
    // Add click handler to clear button
    if (clearButton) {
        clearButton.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            clearSearch();
        });
    }
}

// Setup filter event listeners
function setupFilterListeners() {
    const statusFilter = document.getElementById('status-filter');
    const dateFilter = document.getElementById('date-filter');
    const sortFilter = document.getElementById('sort-filter');
    
    if (statusFilter) {
        statusFilter.addEventListener('change', function(e) {
            filterOrdersByStatus(e.target.value);
        });
    }
    
    if (dateFilter) {
        dateFilter.addEventListener('change', function(e) {
            filterOrdersByDate(e.target.value);
        });
    }
    
    if (sortFilter) {
        sortFilter.addEventListener('change', function(e) {
            sortOrders(e.target.value);
        });
    }
}

// Apply all active filters
function applyAllFilters() {
    const searchTerm = document.getElementById('orders-search')?.value?.trim() || '';
    const statusFilter = document.getElementById('status-filter')?.value || 'all';
    const dateFilter = document.getElementById('date-filter')?.value || 'all';
    
    const orderItems = document.querySelectorAll('.order-item');
    const searchLower = searchTerm.toLowerCase();
    const now = new Date();
    let visibleCount = 0;
    
    orderItems.forEach((order, index) => {
        const searchData = order.getAttribute('data-search') || '';
        const orderStatus = order.getAttribute('data-status');
        const orderDate = new Date(order.getAttribute('data-date'));
        
        // Search match
        const searchMatch = searchTerm === '' || searchData.includes(searchLower);
        
        // Status match
        const statusMatch = statusFilter === 'all' || orderStatus === statusFilter;
        
        // Date match
        let dateMatch = true;
        switch(dateFilter) {
            case 'today':
                dateMatch = orderDate.toDateString() === now.toDateString();
                break;
            case 'week':
                const weekAgo = new Date(now.getTime() - 7 * 24 * 60 * 60 * 1000);
                dateMatch = orderDate >= weekAgo;
                break;
            case 'month':
                const monthAgo = new Date(now.getFullYear(), now.getMonth() - 1, now.getDate());
                dateMatch = orderDate >= monthAgo;
                break;
            case 'year':
                const yearAgo = new Date(now.getFullYear() - 1, now.getMonth(), now.getDate());
                dateMatch = orderDate >= yearAgo;
                break;
            default:
                dateMatch = true;
        }
        
        const isVisible = searchMatch && statusMatch && dateMatch;
        
        if (isVisible) {
            visibleCount++;
            order.style.display = 'block';
            
            // Add smooth entrance animation
            order.style.opacity = '0';
            order.style.transform = 'translateY(20px)';
            setTimeout(() => {
                order.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
                order.style.opacity = '1';
                order.style.transform = 'translateY(0)';
            }, index * 30);
        } else {
            order.style.display = 'none';
        }
    });
    
    // Update results counter and show/hide no results
    updateSearchResults(visibleCount, searchTerm);
    updateActiveFilters();
    
    return visibleCount;
}

// Enhanced real-time search function
function performRealTimeSearch(searchTerm) {
    console.log('🔍 [ORDERS] Performing real-time search:', searchTerm);
    const visibleCount = applyAllFilters();
    console.log(`✅ [ORDERS] Search complete. Found ${visibleCount} orders`);
}

// Update search results counter
function updateSearchResults(count, searchTerm) {
    const resultsContainer = document.getElementById('search-results');
    const noResultsContainer = document.getElementById('no-results');
    const ordersContainer = document.getElementById('orders-list');
    
    if (searchTerm !== '') {
        if (resultsContainer) {
            resultsContainer.classList.remove('hidden');
            resultsContainer.innerHTML = `
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <span>Found <strong>${count}</strong> order${count !== 1 ? 's' : ''} matching "${searchTerm}"</span>
                </div>
            `;
        }
        
        // Show/hide no results message
        if (count === 0) {
            if (noResultsContainer) noResultsContainer.classList.remove('hidden');
            if (ordersContainer) ordersContainer.classList.add('hidden');
        } else {
            if (noResultsContainer) noResultsContainer.classList.add('hidden');
            if (ordersContainer) ordersContainer.classList.remove('hidden');
        }
    } else {
        if (resultsContainer) resultsContainer.classList.add('hidden');
        if (noResultsContainer) noResultsContainer.classList.add('hidden');
        if (ordersContainer) ordersContainer.classList.remove('hidden');
    }
}

// Clear search function
function clearSearch() {
    console.log('🗑️ [ORDERS] Clearing search');
    
    const searchInput = document.getElementById('orders-search');
    const clearButton = document.getElementById('clear-search');
    const resultsContainer = document.getElementById('search-results');
    
    if (searchInput) {
        searchInput.value = '';
        searchInput.focus();
        
        if (clearButton) {
            clearButton.classList.add('hidden');
        }
        
        if (resultsContainer) {
            resultsContainer.classList.add('hidden');
        }
        
        // Re-apply current filters without search term
        applyAllFilters();
    }
}

// Open status modal with filtered orders (Lazada/Shopee style)
function openStatusModal(status) {
    console.log('📋 [ORDERS] Opening status modal for:', status);
    
    // Get all orders
    const allOrders = document.querySelectorAll('.order-item');
    let filteredOrders = [];
    
    // Filter orders by status
    allOrders.forEach(order => {
        const orderStatus = order.getAttribute('data-status');
        if (status === 'all' || orderStatus === status) {
            filteredOrders.push(order.cloneNode(true));
        }
    });
    
    // Get status info
    const statusInfo = getStatusInfo(status);
    
    // Build modal HTML
    const modalHTML = `
        <div id="status-orders-modal" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/50 backdrop-blur-sm">
            <div class="bg-white rounded-t-3xl sm:rounded-2xl shadow-2xl w-full sm:max-w-4xl max-h-[90vh] sm:max-h-[85vh] mx-0 sm:mx-4 transform transition-all duration-300 translate-y-full sm:scale-95 sm:opacity-0">
                <!-- Modal Header -->
                <div class="sticky top-0 z-10 bg-gradient-to-r ${statusInfo.gradient} border-b border-stroke/30 backdrop-blur-sm">
                    <div class="flex items-center justify-between p-6">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-white/90 backdrop-blur rounded-xl flex items-center justify-center shadow-lg">
                                ${statusInfo.icon}
                            </div>
                            <div>
                                <h3 class="text-xl font-bold ${statusInfo.textColor} mb-1">
                                    ${statusInfo.title}
                                </h3>
                                <p class="text-sm ${statusInfo.textColor} opacity-80">
                                    ${filteredOrders.length} order${filteredOrders.length !== 1 ? 's' : ''}
                                </p>
                            </div>
                        </div>
                        <button type="button" 
                                onclick="closeStatusModal()" 
                                class="w-10 h-10 flex items-center justify-center rounded-xl bg-white/90 hover:bg-white shadow-lg hover:shadow-xl transition-all duration-200 group">
                            <svg class="w-5 h-5 text-bodydark group-hover:text-black transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>
                
                <!-- Modal Body -->
                <div class="overflow-y-auto" style="max-height: calc(90vh - 100px);">
                    <div class="p-6">
                        ${filteredOrders.length > 0 ? `
                            <div class="space-y-4" id="modal-orders-list">
                                <!-- Orders will be inserted here -->
                            </div>
                        ` : `
                            <div class="text-center py-16">
                                <div class="w-20 h-20 bg-gray-2 rounded-3xl flex items-center justify-center mx-auto mb-6">
                                    <svg class="w-10 h-10 text-bodydark" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                                    </svg>
                                </div>
                                <h3 class="text-xl font-bold text-black mb-3">No ${statusInfo.title} Orders</h3>
                                <p class="text-bodydark mb-6">
                                    You don't have any orders with this status yet.
                                </p>
                                <button type="button" 
                                        onclick="closeStatusModal()" 
                                        class="py-3 px-6 inline-flex items-center gap-x-2 text-sm font-semibold rounded-xl border border-stroke bg-white text-black hover:bg-gray-2 hover:border-primary/30 focus:outline-none transition-all duration-200">
                                    Close
                                </button>
                            </div>
                        `}
                    </div>
                </div>
                
                <!-- Modal Footer (if has orders) -->
                ${filteredOrders.length > 0 ? `
                    <div class="sticky bottom-0 bg-white border-t border-stroke/30 p-4 backdrop-blur-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-sm text-bodydark">
                                Showing <span class="font-bold text-black">${filteredOrders.length}</span> ${status === 'all' ? '' : status} order${filteredOrders.length !== 1 ? 's' : ''}
                            </p>
                            <button type="button" 
                                    onclick="closeStatusModal()" 
                                    class="py-2.5 px-5 text-sm font-semibold rounded-xl border border-stroke bg-white text-black hover:bg-gray-2 hover:border-primary/30 focus:outline-none transition-all duration-200">
                                Close
                            </button>
                        </div>
                    </div>
                ` : ''}
            </div>
        </div>
    `;
    
    // Add modal to page
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    
    // Insert filtered orders
    if (filteredOrders.length > 0) {
        const modalOrdersList = document.getElementById('modal-orders-list');
        if (modalOrdersList) {
            filteredOrders.forEach((orderClone, index) => {
                // Make the order clickable to view details
                const orderId = orderClone.querySelector('a[href*="/student/orders/view/"]')?.getAttribute('href')?.split('/').pop();
                if (orderId) {
                    orderClone.style.cursor = 'pointer';
                    orderClone.onclick = function(e) {
                        // Don't trigger if clicking on a button
                        if (e.target.tagName !== 'BUTTON' && !e.target.closest('button')) {
                            window.location.href = `${BASE_URL}/student/orders/view/${orderId}`;
                        }
                    };
                }
                
                // Add hover effect
                orderClone.classList.add('hover:scale-[1.01]');
                orderClone.style.opacity = '0';
                orderClone.style.transform = 'translateY(20px)';
                modalOrdersList.appendChild(orderClone);
                
                // Staggered animation
                setTimeout(() => {
                    orderClone.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
                    orderClone.style.opacity = '1';
                    orderClone.style.transform = 'translateY(0)';
                }, index * 50);
            });
        }
    }
    
    // Animate modal in
    setTimeout(() => {
        const modal = document.getElementById('status-orders-modal');
        const modalContent = modal?.querySelector('div');
        if (modal && modalContent) {
            modalContent.classList.remove('translate-y-full', 'sm:scale-95', 'sm:opacity-0');
            modalContent.classList.add('translate-y-0', 'sm:scale-100', 'sm:opacity-100');
        }
    }, 10);
    
    // Close modal on backdrop click
    document.getElementById('status-orders-modal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closeStatusModal();
        }
    });
    
    // Close modal on Escape key
    document.addEventListener('keydown', function escapeHandler(e) {
        if (e.key === 'Escape') {
            closeStatusModal();
            document.removeEventListener('keydown', escapeHandler);
        }
    });
    
    console.log(`✅ [ORDERS] Status modal opened with ${filteredOrders.length} orders`);
}

// Get status information for modal
function getStatusInfo(status) {
    const statusConfigs = {
        all: {
            title: 'All Orders',
            icon: `<svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>`,
            gradient: 'from-primary/10 to-secondary/10',
            textColor: 'text-primary'
        },
        pending: {
            title: 'Pending Orders',
            icon: `<svg class="w-6 h-6 text-meta-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>`,
            gradient: 'from-meta-6/10 to-yellow-100',
            textColor: 'text-meta-6'
        },
        confirmed: {
            title: 'Confirmed Orders',
            icon: `<svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>`,
            gradient: 'from-primary/10 to-blue-100',
            textColor: 'text-primary'
        },
        ready: {
            title: 'Ready for Pickup',
            icon: `<svg class="w-6 h-6 text-meta-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                </svg>`,
            gradient: 'from-meta-5/10 to-purple-100',
            textColor: 'text-meta-5'
        },
        completed: {
            title: 'Completed Orders',
            icon: `<svg class="w-6 h-6 text-meta-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>`,
            gradient: 'from-meta-3/10 to-green-100',
            textColor: 'text-meta-3'
        },
        cancelled: {
            title: 'Cancelled Orders',
            icon: `<svg class="w-6 h-6 text-meta-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>`,
            gradient: 'from-meta-1/10 to-red-100',
            textColor: 'text-meta-1'
        }
    };
    
    return statusConfigs[status] || statusConfigs.all;
}

// Close status modal
function closeStatusModal() {
    const modal = document.getElementById('status-orders-modal');
    if (modal) {
        const modalContent = modal.querySelector('div');
        if (modalContent) {
            modalContent.classList.add('translate-y-full', 'sm:scale-95', 'sm:opacity-0');
            modalContent.classList.remove('translate-y-0', 'sm:scale-100', 'sm:opacity-100');
        }
        
        setTimeout(() => {
            modal.remove();
            // Re-enable body scroll
            document.body.classList.remove('modal-open');
        }, 300);
    }
}

// Lazada/Shopee style tab filtering
function filterByTab(status) {
    console.log('📊 [ORDERS] Filtering by tab:', status);
    
    // Update tab active states
    document.querySelectorAll('.status-tab').forEach(tab => {
        tab.classList.remove('border-primary', 'bg-primary/5', 'text-primary');
        tab.classList.add('border-transparent', 'text-bodydark');
    });
    
    const activeTab = document.getElementById(`tab-${status}`);
    if (activeTab) {
        activeTab.classList.add('border-primary', 'bg-primary/5', 'text-primary');
        activeTab.classList.remove('border-transparent', 'text-bodydark');
    }
    
    // Update status filter dropdown to match
    const statusFilter = document.getElementById('status-filter');
    if (statusFilter) {
        statusFilter.value = status;
    }
    
    // Apply filters
    const visibleCount = applyAllFilters();
    console.log(`✅ [ORDERS] Tab filter applied. Found ${visibleCount} orders`);
    
    // Scroll to orders
    document.getElementById('orders-list')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

// Enhanced status filter with real-time search compatibility
function filterOrdersByStatus(status) {
    console.log('📊 [ORDERS] Filtering by status:', status);
    
    // Update tab to match dropdown
    filterByTab(status);
}

// Enhanced date filter with real-time search compatibility
function filterOrdersByDate(period) {
    console.log('📅 [ORDERS] Filtering by date:', period);
    const visibleCount = applyAllFilters();
    console.log(`✅ [ORDERS] Date filter applied. Found ${visibleCount} orders`);
}

// Enhanced sorting function
function sortOrders(sortBy) {
    console.log('🔄 [ORDERS] Sorting by:', sortBy);
    
    const container = document.getElementById('orders-list');
    if (!container) return;
    
    const orders = Array.from(container.querySelectorAll('.order-item'));
    
    orders.sort((a, b) => {
        switch(sortBy) {
            case 'newest':
                return new Date(b.getAttribute('data-date')) - new Date(a.getAttribute('data-date'));
            case 'oldest':
                return new Date(a.getAttribute('data-date')) - new Date(b.getAttribute('data-date'));
            case 'amount-high':
                return parseFloat(b.getAttribute('data-amount')) - parseFloat(a.getAttribute('data-amount'));
            case 'amount-low':
                return parseFloat(a.getAttribute('data-amount')) - parseFloat(b.getAttribute('data-amount'));
            case 'status':
                return a.getAttribute('data-status').localeCompare(b.getAttribute('data-status'));
            default:
                return 0;
        }
    });
    
    // Re-append sorted orders with staggered animation
    orders.forEach((order, index) => {
        order.style.opacity = '0';
        order.style.transform = 'translateY(20px)';
        container.appendChild(order);
        
        setTimeout(() => {
            order.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
            order.style.opacity = '1';
            order.style.transform = 'translateY(0)';
        }, index * 50);
    });
}

// View mode toggle
function setViewMode(mode) {
    currentView = mode;
    const gridBtn = document.getElementById('grid-view-btn');
    const listBtn = document.getElementById('list-view-btn');
    const container = document.getElementById('orders-list');
    
    if (mode === 'grid') {
        if (gridBtn) {
            gridBtn.classList.add('bg-white', 'shadow-sm', 'text-black');
            gridBtn.classList.remove('text-bodydark', 'hover:bg-white/50');
        }
        if (listBtn) {
            listBtn.classList.remove('bg-white', 'shadow-sm', 'text-black');
            listBtn.classList.add('text-bodydark', 'hover:bg-white/50');
        }
        if (container) {
            container.classList.remove('space-y-3');
            container.classList.add('space-y-6');
        }
    } else {
        if (listBtn) {
            listBtn.classList.add('bg-white', 'shadow-sm', 'text-black');
            listBtn.classList.remove('text-bodydark', 'hover:bg-white/50');
        }
        if (gridBtn) {
            gridBtn.classList.remove('bg-white', 'shadow-sm', 'text-black');
            gridBtn.classList.add('text-bodydark', 'hover:bg-white/50');
        }
        if (container) {
            container.classList.remove('space-y-6');
            container.classList.add('space-y-3');
        }
    }
}

// Update active filters display
function updateActiveFilters() {
    const activeFiltersContainer = document.getElementById('active-filters');
    if (!activeFiltersContainer) return;
    
    const filters = [];
    
    // Check search filter
    const searchInput = document.getElementById('orders-search');
    if (searchInput?.value?.trim()) {
        filters.push({ type: 'search', value: searchInput.value, label: `Search: "${searchInput.value}"` });
    }
    
    // Check status filter
    const statusFilter = document.getElementById('status-filter');
    if (statusFilter?.value && statusFilter.value !== 'all') {
        filters.push({ type: 'status', value: statusFilter.value, label: `Status: ${statusFilter.options[statusFilter.selectedIndex].text}` });
    }
    
    // Check date filter
    const dateFilter = document.getElementById('date-filter');
    if (dateFilter?.value && dateFilter.value !== 'all') {
        filters.push({ type: 'date', value: dateFilter.value, label: `Period: ${dateFilter.options[dateFilter.selectedIndex].text}` });
    }
    
    if (filters.length > 0) {
        activeFiltersContainer.classList.remove('hidden');
        const filterTags = filters.map(filter => 
            `<span class="inline-flex items-center gap-x-2 py-1.5 px-3 rounded-full text-xs font-medium bg-primary/10 text-primary border border-primary/20">
                ${filter.label}
                <button type="button" onclick="removeFilter('${filter.type}')" class="hover:bg-primary/20 rounded-full p-0.5 transition-colors">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </span>`
        ).join('');
        
        activeFiltersContainer.innerHTML = `
            <span class="text-sm font-medium text-black mr-2">Active filters:</span>
            ${filterTags}
            <button type="button" onclick="clearAllFilters()" class="ml-2 text-xs text-bodydark hover:text-primary transition-colors font-medium">
                Clear all
            </button>
        `;
    } else {
        activeFiltersContainer.classList.add('hidden');
    }
}

// Remove specific filter
function removeFilter(type) {
    console.log('🗑️ [ORDERS] Removing filter:', type);
    
    switch(type) {
        case 'search':
            const searchInput = document.getElementById('orders-search');
            const clearButton = document.getElementById('clear-search');
            if (searchInput) {
                searchInput.value = '';
                if (clearButton) {
                    clearButton.classList.add('hidden');
                }
                applyAllFilters();
            }
            break;
        case 'status':
            const statusFilter = document.getElementById('status-filter');
            if (statusFilter) {
                statusFilter.value = 'all';
                applyAllFilters();
            }
            break;
        case 'date':
            const dateFilter = document.getElementById('date-filter');
            if (dateFilter) {
                dateFilter.value = 'all';
                applyAllFilters();
            }
            break;
    }
    
    console.log('✅ [ORDERS] Filter removed successfully');
}

// Clear all filters
function clearAllFilters() {
    console.log('🗑️ [ORDERS] Clearing all filters');
    
    // Clear search input
    const searchInput = document.getElementById('orders-search');
    const clearButton = document.getElementById('clear-search');
    const resultsContainer = document.getElementById('search-results');
    const noResultsContainer = document.getElementById('no-results');
    const ordersContainer = document.getElementById('orders-list');
    
    if (searchInput) {
        searchInput.value = '';
    }
    
    if (clearButton) {
        clearButton.classList.add('hidden');
    }
    
    if (resultsContainer) {
        resultsContainer.classList.add('hidden');
    }
    
    // Reset all filters
    const statusFilter = document.getElementById('status-filter');
    const dateFilter = document.getElementById('date-filter');
    const sortFilter = document.getElementById('sort-filter');
    
    if (statusFilter) statusFilter.value = 'all';
    if (dateFilter) dateFilter.value = 'all';
    if (sortFilter) sortFilter.value = 'newest';
    
    // Show all orders
    const orderItems = document.querySelectorAll('.order-item');
    let visibleCount = 0;
    
    orderItems.forEach((order, index) => {
        order.style.display = 'block';
        visibleCount++;
        
        // Add smooth entrance animation
        order.style.opacity = '0';
        order.style.transform = 'translateY(20px)';
        setTimeout(() => {
            order.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
            order.style.opacity = '1';
            order.style.transform = 'translateY(0)';
        }, index * 30);
    });
    
    // Show orders container, hide no results
    if (noResultsContainer) noResultsContainer.classList.add('hidden');
    if (ordersContainer) ordersContainer.classList.remove('hidden');
    
    // Update UI
    updateActiveFilters();
    
    console.log(`✅ [ORDERS] All filters cleared. Showing ${visibleCount} orders`);
}

// Order action functions
function reorderItems(orderId) {
    // Show reorder confirmation modal
    const modalHTML = `
        <div id="reorder-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
            <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4 transform transition-all duration-300 scale-95 opacity-0">
                <div class="p-6">
                    <!-- Modal Header -->
                    <div class="flex items-center justify-center mb-6">
                        <div class="w-16 h-16 bg-gradient-to-br from-primary/10 to-secondary/10 rounded-2xl flex items-center justify-center border border-primary/20">
                            <svg class="w-8 h-8 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m-.4-1H2m5.4 13a2 2 0 11-4 0 2 2 0 014 0zm10 0a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                        </div>
                    </div>
                    
                    <!-- Modal Content -->
                    <div class="text-center mb-8">
                        <h3 class="text-xl font-bold text-black mb-3">Add to Cart</h3>
                        <p class="text-bodydark text-sm leading-relaxed mb-4">
                            Add all items from this order to your cart?
                        </p>
                        <div class="bg-gradient-to-r from-primary/5 to-secondary/5 border border-primary/20 rounded-xl p-4">
                            <p class="text-xs text-primary font-medium">
                                🛒 Items will be added with current prices and availability.
                            </p>
                        </div>
                    </div>
                    
                    <!-- Modal Actions -->
                    <div class="flex flex-col sm:flex-row gap-3">
                        <button type="button" 
                                onclick="closeReorderModal()" 
                                class="flex-1 py-3 px-4 text-sm font-semibold rounded-xl border border-stroke bg-white text-black hover:bg-gray-2 hover:border-primary/30 focus:outline-none focus:ring-2 focus:ring-primary/20 transition-all duration-200">
                            Cancel
                        </button>
                        <button type="button" 
                                onclick="confirmReorder('${orderId}')" 
                                class="flex-1 py-3 px-4 text-sm font-semibold rounded-xl border border-transparent bg-gradient-to-r from-primary to-secondary text-white hover:from-primary/90 hover:to-secondary/90 focus:outline-none focus:ring-2 focus:ring-primary/20 shadow-4 hover:shadow-6 transition-all duration-200">
                            <span class="flex items-center justify-center gap-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m-.4-1H2m5.4 13a2 2 0 11-4 0 2 2 0 014 0zm10 0a2 2 0 11-4 0 2 2 0 014 0z"/>
                                </svg>
                                Add to Cart
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Add modal to page
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    
    // Animate modal in
    setTimeout(() => {
        const modal = document.getElementById('reorder-modal');
        const modalContent = modal.querySelector('div > div');
        if (modal && modalContent) {
            modalContent.classList.remove('scale-95', 'opacity-0');
            modalContent.classList.add('scale-100', 'opacity-100');
        }
    }, 10);
    
    // Close modal on backdrop click
    document.getElementById('reorder-modal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeReorderModal();
        }
    });
}

// Close reorder modal
function closeReorderModal() {
    const modal = document.getElementById('reorder-modal');
    if (modal) {
        const modalContent = modal.querySelector('div > div');
        if (modalContent) {
            modalContent.classList.add('scale-95', 'opacity-0');
            modalContent.classList.remove('scale-100', 'opacity-100');
        }
        
        setTimeout(() => {
            modal.remove();
        }, 300);
    }
}

// Confirm reorder
function confirmReorder(orderId) {
    console.log('🛒 [REORDER] Starting reorder for order ID:', orderId);
    
    // Close the modal first
    closeReorderModal();
    
    // Show loading state
    showLoadingModal('Adding items to your cart...');
    
    fetch(`${BASE_URL}/student/orders/reorder/${orderId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': CSRF_TOKEN
        }
    })
    .then(response => {
        console.log('📡 [REORDER] Response status:', response.status);
        return response.json();
    })
    .then(data => {
        console.log('📥 [REORDER] Response data:', data);
        
        // Close loading modal
        closeLoadingModal();
        
        if (data.success) {
            // Update cart count using the cart_count from response
            if (typeof updateCartBadge === 'function' && data.cart_count !== undefined) {
                updateCartBadge(data.cart_count);
                console.log('✅ [REORDER] Cart badge updated with count:', data.cart_count);
            } else {
                console.log('⚠️ [REORDER] updateCartBadge function not found or cart_count missing:', {
                    hasFunction: typeof updateCartBadge === 'function',
                    cartCount: data.cart_count
                });
                
                // Fallback: manually update cart badges if the function doesn't exist
                if (data.cart_count !== undefined) {
                    const badges = ['cart-badge', 'mobile-cart-badge'];
                    badges.forEach(badgeId => {
                        const badge = document.getElementById(badgeId);
                        if (badge) {
                            badge.textContent = data.cart_count;
                            badge.classList.toggle('hidden', data.cart_count === 0);
                            console.log('✅ [REORDER] Manually updated badge:', badgeId, 'with count:', data.cart_count);
                        }
                    });
                }
            }
            
            // Show success modal
            showSuccessModal(
                'Items Added Successfully!',
                'All items from this order have been added to your cart. You can review them in the cart.'
            );
        } else {
            console.error('❌ [REORDER] Server error:', data.message);
            showErrorModal(
                'Failed to Add Items',
                data.message || 'Some items could not be added to your cart. Please try again.'
            );
        }
    })
    .catch(error => {
        console.error('❌ [REORDER] Network error:', error);
        closeLoadingModal();
        showErrorModal(
            'Network Error',
            'Unable to connect to the server. Please check your internet connection and try again.'
        );
    });
}

function cancelOrder(orderId, orderNumber) {
    // Show cancel confirmation modal
    showCancelOrderModal(orderId, orderNumber);
}

// Show cancel order confirmation modal
function showCancelOrderModal(orderId, orderNumber) {
    const modalHTML = `
        <div id="cancel-order-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
            <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4 transform transition-all duration-300 scale-95 opacity-0">
                <div class="p-6">
                    <!-- Modal Header -->
                    <div class="flex items-center justify-center mb-6">
                        <div class="w-16 h-16 bg-gradient-to-br from-meta-1/10 to-red-100 rounded-2xl flex items-center justify-center border border-meta-1/20">
                            <svg class="w-8 h-8 text-meta-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.464 0L4.35 16.5c-.77.833.192 2.5 1.732 2.5z"/>
                            </svg>
                        </div>
                    </div>
                    
                    <!-- Modal Content -->
                    <div class="text-center mb-8">
                        <h3 class="text-xl font-bold text-black mb-3">Cancel Order</h3>
                        <p class="text-bodydark text-sm leading-relaxed mb-4">
                            Are you sure you want to cancel order <span class="font-semibold text-black">#${orderNumber}</span>?
                        </p>
                        <div class="bg-gradient-to-r from-meta-1/5 to-red-50 border border-meta-1/20 rounded-xl p-4">
                            <p class="text-xs text-meta-1 font-medium">
                                ⚠️ This action cannot be undone. Your order will be permanently cancelled.
                            </p>
                        </div>
                    </div>
                    
                    <!-- Modal Actions -->
                    <div class="flex flex-col sm:flex-row gap-3">
                        <button type="button" 
                                onclick="closeCancelOrderModal()" 
                                class="flex-1 py-3 px-4 text-sm font-semibold rounded-xl border border-stroke bg-white text-black hover:bg-gray-2 hover:border-primary/30 focus:outline-none focus:ring-2 focus:ring-primary/20 transition-all duration-200">
                            Keep Order
                        </button>
                        <button type="button" 
                                onclick="confirmCancelOrder('${orderId}', '${orderNumber}')" 
                                class="flex-1 py-3 px-4 text-sm font-semibold rounded-xl border border-transparent bg-gradient-to-r from-meta-1 to-red-600 text-white hover:from-meta-1/90 hover:to-red-600/90 focus:outline-none focus:ring-2 focus:ring-meta-1/20 shadow-4 hover:shadow-6 transition-all duration-200">
                            <span class="flex items-center justify-center gap-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                                Cancel Order
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Add modal to page
    document.body.insertAdjacentHTML('beforeend', modalHTML);
    
    // Animate modal in
    setTimeout(() => {
        const modal = document.getElementById('cancel-order-modal');
        const modalContent = modal.querySelector('div > div');
        if (modal && modalContent) {
            modalContent.classList.remove('scale-95', 'opacity-0');
            modalContent.classList.add('scale-100', 'opacity-100');
        }
    }, 10);
    
    // Close modal on backdrop click
    document.getElementById('cancel-order-modal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeCancelOrderModal();
        }
    });
    
    // Close modal on Escape key
    document.addEventListener('keydown', function escapeHandler(e) {
        if (e.key === 'Escape') {
            closeCancelOrderModal();
            document.removeEventListener('keydown', escapeHandler);
        }
    });
}

// Close cancel order modal
function closeCancelOrderModal() {
    const modal = document.getElementById('cancel-order-modal');
    if (modal) {
        const modalContent = modal.querySelector('div > div');
        if (modalContent) {
            modalContent.classList.add('scale-95', 'opacity-0');
            modalContent.classList.remove('scale-100', 'opacity-100');
        }
        
        setTimeout(() => {
            modal.remove();
        }, 300);
    }
}

// Confirm cancel order
function confirmCancelOrder(orderId, orderNumber) {
    // Close the modal first
    closeCancelOrderModal();
    
    // Show loading state
    showLoadingModal('Cancelling your order...');
    
    fetch(`${BASE_URL}/student/orders/cancel/${orderId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': CSRF_TOKEN
        }
    })
    .then(response => response.json())
    .then(data => {
        // Close loading modal
        closeLoadingModal();
        
        if (data.success) {
            // Show success modal
            showSuccessModal(
                'Order Cancelled Successfully!',
                `Order #${orderNumber} has been cancelled successfully. You will be redirected to refresh the page.`,
                () => {
                    window.location.reload();
                }
            );
        } else {
            showErrorModal(
                'Failed to Cancel Order',
                data.message || 'An error occurred while cancelling your order. Please try again.'
            );
        }
    })
    .catch(error => {
        console.error('Cancel order error:', error);
        closeLoadingModal();
        showErrorModal(
            'Network Error',
            'Unable to connect to the server. Please check your internet connection and try again.'
        );
    });
}

function loadMoreOrders() {
    const loadingButton = document.getElementById('load-more-orders');
    const currentOffset = document.querySelectorAll('.order-item').length;
    
    if (loadingButton) {
        loadingButton.disabled = true;
        loadingButton.innerHTML = `
            <svg class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
            </svg>
            Loading...
        `;
    }
    
    fetch(`${BASE_URL}/student/orders/load-more?offset=${currentOffset}`, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.html) {
            const ordersList = document.getElementById('orders-list');
            if (ordersList) {
                ordersList.insertAdjacentHTML('beforeend', data.html);
            }
            
            if (!data.hasMore && loadingButton) {
                loadingButton.style.display = 'none';
            }
        } else {
            showErrorToast('No more orders to load');
        }
    })
    .catch(error => {
        console.error('Load more error:', error);
        showErrorToast('Failed to load more orders');
    })
    .finally(() => {
        if (loadingButton) {
            loadingButton.disabled = false;
            loadingButton.innerHTML = `
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"/>
                </svg>
                Load More Orders
            `;
        }
    });
}

// Modal notification functions
function showLoadingModal(message) {
    const loadingHTML = `
        <div id="loading-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
            <div class="bg-white rounded-2xl shadow-2xl max-w-sm w-full mx-4 p-8 text-center">
                <div class="mb-6">
                    <div class="w-16 h-16 bg-gradient-to-br from-primary/10 to-secondary/10 rounded-2xl flex items-center justify-center mx-auto border border-primary/20">
                        <svg class="w-8 h-8 text-primary animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                    </div>
                </div>
                <h3 class="text-lg font-bold text-black mb-2">Please Wait</h3>
                <p class="text-bodydark text-sm">${message}</p>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', loadingHTML);
}

function closeLoadingModal() {
    const modal = document.getElementById('loading-modal');
    if (modal) {
        modal.remove();
    }
}

function showSuccessModal(title, message, callback = null) {
    const successHTML = `
        <div id="success-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
            <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4 transform transition-all duration-300 scale-95 opacity-0">
                <div class="p-6">
                    <!-- Success Icon -->
                    <div class="flex items-center justify-center mb-6">
                        <div class="w-16 h-16 bg-gradient-to-br from-meta-3/10 to-green-100 rounded-2xl flex items-center justify-center border border-meta-3/20">
                            <svg class="w-8 h-8 text-meta-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                        </div>
                    </div>
                    
                    <!-- Content -->
                    <div class="text-center mb-8">
                        <h3 class="text-xl font-bold text-black mb-3">${title}</h3>
                        <p class="text-bodydark text-sm leading-relaxed">${message}</p>
                    </div>
                    
                    <!-- Action -->
                    <button type="button" 
                            onclick="closeSuccessModal(${callback ? 'true' : 'false'})" 
                            class="w-full py-3 px-4 text-sm font-semibold rounded-xl border border-transparent bg-gradient-to-r from-meta-3 to-green-600 text-white hover:from-meta-3/90 hover:to-green-600/90 focus:outline-none focus:ring-2 focus:ring-meta-3/20 shadow-4 hover:shadow-6 transition-all duration-200">
                        Continue
                    </button>
                </div>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', successHTML);
    
    // Store callback for later use
    if (callback) {
        window.successModalCallback = callback;
    }
    
    // Animate modal in
    setTimeout(() => {
        const modal = document.getElementById('success-modal');
        const modalContent = modal.querySelector('div > div');
        if (modal && modalContent) {
            modalContent.classList.remove('scale-95', 'opacity-0');
            modalContent.classList.add('scale-100', 'opacity-100');
        }
    }, 10);
}

function closeSuccessModal(hasCallback = false) {
    const modal = document.getElementById('success-modal');
    if (modal) {
        const modalContent = modal.querySelector('div > div');
        if (modalContent) {
            modalContent.classList.add('scale-95', 'opacity-0');
            modalContent.classList.remove('scale-100', 'opacity-100');
        }
        
        setTimeout(() => {
            modal.remove();
            if (hasCallback && window.successModalCallback) {
                window.successModalCallback();
                delete window.successModalCallback;
            }
        }, 300);
    }
}

function showErrorModal(title, message) {
    const errorHTML = `
        <div id="error-modal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
            <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-4 transform transition-all duration-300 scale-95 opacity-0">
                <div class="p-6">
                    <!-- Error Icon -->
                    <div class="flex items-center justify-center mb-6">
                        <div class="w-16 h-16 bg-gradient-to-br from-meta-1/10 to-red-100 rounded-2xl flex items-center justify-center border border-meta-1/20">
                            <svg class="w-8 h-8 text-meta-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </div>
                    </div>
                    
                    <!-- Content -->
                    <div class="text-center mb-8">
                        <h3 class="text-xl font-bold text-black mb-3">${title}</h3>
                        <p class="text-bodydark text-sm leading-relaxed">${message}</p>
                    </div>
                    
                    <!-- Action -->
                    <button type="button" 
                            onclick="closeErrorModal()" 
                            class="w-full py-3 px-4 text-sm font-semibold rounded-xl border border-transparent bg-gradient-to-r from-meta-1 to-red-600 text-white hover:from-meta-1/90 hover:to-red-600/90 focus:outline-none focus:ring-2 focus:ring-meta-1/20 shadow-4 hover:shadow-6 transition-all duration-200">
                        Try Again
                    </button>
                </div>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', errorHTML);
    
    // Animate modal in
    setTimeout(() => {
        const modal = document.getElementById('error-modal');
        const modalContent = modal.querySelector('div > div');
        if (modal && modalContent) {
            modalContent.classList.remove('scale-95', 'opacity-0');
            modalContent.classList.add('scale-100', 'opacity-100');
        }
    }, 10);
}

function closeErrorModal() {
    const modal = document.getElementById('error-modal');
    if (modal) {
        const modalContent = modal.querySelector('div > div');
        if (modalContent) {
            modalContent.classList.add('scale-95', 'opacity-0');
            modalContent.classList.remove('scale-100', 'opacity-100');
        }
        
        setTimeout(() => {
            modal.remove();
        }, 300);
    }
}

// Legacy toast functions for compatibility
function showLoadingToast(message) {
    console.log('🔄 Loading:', message);
}

function showSuccessToast(message) {
    console.log('✅ Success:', message);
}

function showErrorToast(message) {
    console.log('❌ Error:', message);
}

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl/Cmd + K to focus search
    if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
        e.preventDefault();
        const searchInput = document.getElementById('orders-search');
        if (searchInput) searchInput.focus();
    }
    
    // Escape to clear search
    if (e.key === 'Escape') {
        const searchInput = document.getElementById('orders-search');
        if (searchInput === document.activeElement) {
            clearSearch();
            searchInput.blur();
        }
    }
});

// Legacy function for compatibility (if called from inline handlers)
function filterOrders(searchTerm) {
    performRealTimeSearch(searchTerm);
}

console.log('✅ [ORDERS] Real-time search system ready!');
console.log('🛒 [ORDERS] Cart badge update function available:', typeof updateCartBadge === 'function');
</script>

<?= $this->endSection() ?>