<?= $this->extend('layouts/gsu_admin/layout_router') ?>

<?= $this->section('page_title') ?>Approved Vehicle Passes<?= $this->endSection() ?>

<?= $this->section('content') ?>

<!-- Print Styles -->
<style media="print">
    @page {
        size: landscape;
        margin: 10mm;
    }
    
    body {
        font-size: 10pt;
    }
    
    .no-print {
        display: none !important;
    }
    
    .print-only {
        display: block !important;
    }
    
    table {
        page-break-inside: auto;
    }
    
    tr {
        page-break-inside: avoid;
        page-break-after: auto;
    }
    
    thead {
        display: table-header-group;
    }
    
    .bg-gray-2 {
        background-color: #f9fafb !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
</style>

<!-- Compact Page Header -->
<div class="mb-6 no-print">
    <div class="staff-page-heading flex flex-col sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-title-lg font-bold text-black flex items-center">
                <span class="inline-flex items-center justify-center w-10 h-10 bg-meta-3/10 rounded-lg mr-3">
                    <i class="fas fa-check-circle text-meta-3"></i>
                </span>
                Approved Vehicle Passes
            </h1>
            <p class="text-sm text-bodydark mt-1 ml-13">Manage all approved vehicle pass applications</p>
        </div>
        
        <!-- Compact Action Buttons -->
        <div class="flex flex-wrap items-center gap-2 mt-4 sm:mt-0">
            <!-- Real-time Status with Auto-refresh Indicator -->
            <div id="approved-realtime-status" class="inline-flex items-center px-3 py-1.5 bg-white border border-stroke shadow-card rounded-lg text-xs">
                <div class="w-1.5 h-1.5 bg-meta-3 rounded-full animate-pulse mr-2"></div>
                <span class="font-medium text-black">Auto-refresh: <span id="countdown">30</span>s</span>
            </div>
            
            <button onclick="printTable()" 
                    class="inline-flex items-center px-3 py-1.5 bg-white text-black border border-stroke hover:bg-gray-2 rounded-lg text-sm font-medium transition-colors shadow-card">
                <i class="fas fa-print text-xs mr-1.5"></i>
                Print
            </button>
            
            <button onclick="exportToPDF()" 
                    class="inline-flex items-center px-3 py-1.5 bg-meta-3 text-white hover:bg-meta-3/90 rounded-lg text-sm font-medium transition-colors shadow-card">
                <i class="fas fa-file-pdf text-xs mr-1.5"></i>
                Export PDF
            </button>
        </div>
    </div>
</div>

<!-- Print Header (Hidden on Screen) -->
<div class="print-only hidden mb-6">
    <div class="text-center">
        <h1 class="text-2xl font-bold text-black mb-2">Guam Seventh-day Adventist Clinic</h1>
        <h2 class="text-xl font-semibold text-black mb-1">Approved Vehicle Passes Report</h2>
        <p class="text-sm text-bodydark">Generated: <span id="print-date"><?= date('F j, Y g:i A') ?></span></p>
    </div>
</div>

<!-- Compact Statistics Cards -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6 no-print">
    <!-- Total Approved -->
    <div class="bg-white border border-stroke shadow-card rounded-lg p-3 hover:shadow-6 transition-shadow">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs text-bodydark font-medium mb-1">Total Approved</p>
                <p class="text-xl font-bold text-black" id="stat-total-approved"><?= count($applications) ?></p>
            </div>
            <div class="w-10 h-10 bg-meta-3/10 rounded-lg flex items-center justify-center">
                <i class="fas fa-check-circle text-meta-3"></i>
            </div>
        </div>
    </div>
    
    <!-- Active Passes -->
    <div class="bg-white border border-stroke shadow-card rounded-lg p-3 hover:shadow-6 transition-shadow">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs text-bodydark font-medium mb-1">Active Passes</p>
                <p class="text-xl font-bold text-black" id="stat-active-passes">
                    <?= count(array_filter($applications, function($app) { 
                        return !empty($app['sticker_number']) && ($app['sticker_valid_until'] ?? '') > date('Y-m-d'); 
                    })) ?>
                </p>
            </div>
            <div class="w-10 h-10 bg-primary/10 rounded-lg flex items-center justify-center">
                <i class="fas fa-car text-primary"></i>
            </div>
        </div>
    </div>
    
    <!-- With Stickers -->
    <div class="bg-white border border-stroke shadow-card rounded-lg p-3 hover:shadow-6 transition-shadow">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs text-bodydark font-medium mb-1">With Stickers</p>
                <p class="text-xl font-bold text-black" id="stat-with-stickers">
                    <?= count(array_filter($applications, function($app) { 
                        return !empty($app['sticker_number']); 
                    })) ?>
                </p>
            </div>
            <div class="w-10 h-10 bg-secondary/10 rounded-lg flex items-center justify-center">
                <i class="fas fa-tag text-secondary"></i>
            </div>
        </div>
    </div>
    
    <!-- This Week -->
    <div class="bg-white border border-stroke shadow-card rounded-lg p-3 hover:shadow-6 transition-shadow">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-xs text-bodydark font-medium mb-1">This Week</p>
                <p class="text-xl font-bold text-black" id="stat-this-week">
                    <?= count(array_filter($applications, function($app) { 
                        return isset($app['approved_at']) && strtotime($app['approved_at']) >= strtotime('-1 week'); 
                    })) ?>
                </p>
            </div>
            <div class="w-10 h-10 bg-meta-6/10 rounded-lg flex items-center justify-center">
                <i class="fas fa-calendar-week text-meta-6"></i>
            </div>
        </div>
    </div>
</div>

<!-- DataTable Card -->
<div class="bg-white border border-stroke shadow-card rounded-lg overflow-hidden">
    <!-- DataTable Header -->
    <div class="px-4 py-3 border-b border-stroke bg-gray-2 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 no-print">
        <div class="flex items-center">
            <h3 class="text-sm font-semibold text-black">
                <i class="fas fa-table mr-2 text-primary"></i>
                Approved Applications
            </h3>
            <span class="ml-3 px-2 py-1 bg-white border border-stroke rounded text-xs font-medium text-black" id="showing-count">
                <?= count($applications) ?>
            </span>
        </div>
        
        <!-- Compact Search and Filters -->
        <div class="flex flex-wrap items-center gap-2">
            <!-- Search -->
            <div class="relative">
                <input type="text" 
                       id="search-approved" aria-label="Search approved applications"
                       class="pl-8 pr-3 py-1.5 border border-stroke rounded-lg text-xs focus:ring-1 focus:ring-primary focus:border-primary w-full sm:w-48"
                       placeholder="Search..." />
                <i class="fas fa-search absolute left-2.5 top-2.5 text-xs text-bodydark"></i>
            </div>
            
            <!-- Sticker Filter -->
            <select id="filter-sticker" aria-label="Sticker assignment"
                    class="px-2 py-1.5 border border-stroke rounded-lg text-xs focus:ring-1 focus:ring-primary bg-white">
                <option value="">All Stickers</option>
                <option value="assigned">With Sticker</option>
                <option value="not_assigned">No Sticker</option>
            </select>
            
            <!-- Date Filter -->
            <select id="filter-date" aria-label="Approval date"
                    class="px-2 py-1.5 border border-stroke rounded-lg text-xs focus:ring-1 focus:ring-primary bg-white">
                <option value="">All Dates</option>
                <option value="today">Today</option>
                <option value="week">Last 7 days</option>
                <option value="month">This Month</option>
            </select>
            
            <!-- Clear Button -->
            <button onclick="clearFilters()" 
                    class="px-2 py-1.5 bg-gray-2 text-bodydark border border-stroke rounded-lg text-xs hover:bg-stroke transition-colors">
                <i class="fas fa-times mr-1"></i>
                Clear
            </button>
        </div>
    </div>

    <!-- Responsive DataTable -->
    <div class="overflow-x-auto">
        <table class="w-full text-xs" id="approved-table">
            <thead class="bg-gray-2 border-b border-stroke">
                <tr>
                    <th class="px-3 py-2 text-left font-semibold text-black cursor-pointer hover:bg-stroke group no-print" onclick="sortTable('application_number')">
                        <div class="flex items-center">
                            <span>App #</span>
                            <i class="fas fa-sort ml-1 text-bodydark group-hover:text-primary text-xs"></i>
                        </div>
                    </th>
                    <th class="px-3 py-2 text-left font-semibold text-black cursor-pointer hover:bg-stroke group no-print" onclick="sortTable('student_name')">
                        <div class="flex items-center">
                            <span>Applicant</span>
                            <i class="fas fa-sort ml-1 text-bodydark group-hover:text-primary text-xs"></i>
                        </div>
                    </th>
                    <th class="px-3 py-2 text-left font-semibold text-black cursor-pointer hover:bg-stroke group no-print" onclick="sortTable('vehicle')">
                        <div class="flex items-center">
                            <span>Vehicle</span>
                            <i class="fas fa-sort ml-1 text-bodydark group-hover:text-primary text-xs"></i>
                        </div>
                    </th>
                    <th class="px-3 py-2 text-left font-semibold text-black cursor-pointer hover:bg-stroke group no-print" onclick="sortTable('sticker_number')">
                        <div class="flex items-center">
                            <span>Sticker</span>
                            <i class="fas fa-sort ml-1 text-bodydark group-hover:text-primary text-xs"></i>
                        </div>
                    </th>
                    <th class="px-3 py-2 text-left font-semibold text-black">
                        Approval Stage
                    </th>
                    <th class="px-3 py-2 text-left font-semibold text-black cursor-pointer hover:bg-stroke group hidden md:table-cell no-print" onclick="sortTable('approved_at')">
                        <div class="flex items-center">
                            <span>Approved</span>
                            <i class="fas fa-sort ml-1 text-bodydark group-hover:text-primary text-xs"></i>
                        </div>
                    </th>
                    <th class="px-3 py-2 text-left font-semibold text-black hidden lg:table-cell">
                        Valid Until
                    </th>
                    <!-- Print-only headers -->
                    <th class="print-only hidden px-3 py-2 text-left font-semibold text-black">App #</th>
                    <th class="print-only hidden px-3 py-2 text-left font-semibold text-black">Student</th>
                    <th class="print-only hidden px-3 py-2 text-left font-semibold text-black">Vehicle</th>
                    <th class="print-only hidden px-3 py-2 text-left font-semibold text-black">Plate</th>
                    <th class="print-only hidden px-3 py-2 text-left font-semibold text-black">Sticker</th>
                    <th class="print-only hidden px-3 py-2 text-left font-semibold text-black">Approved</th>
                    <th class="print-only hidden px-3 py-2 text-left font-semibold text-black">Valid Until</th>
                </tr>
            </thead>
            <tbody id="approved-table-body" class="divide-y divide-stroke">
                <?php if (empty($applications)): ?>
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center">
                            <div class="flex flex-col items-center">
                                <div class="w-12 h-12 bg-gray-2 rounded-full flex items-center justify-center mb-3">
                                    <i class="fas fa-check-circle text-2xl text-bodydark"></i>
                                </div>
                                <p class="font-medium text-black">No Approved Applications</p>
                                <p class="text-xs text-bodydark mt-1">There are currently no approved vehicle pass applications.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($applications as $app): ?>
                        <tr class="hover:bg-gray-2 transition-colors group" data-app-id="<?= $app['id'] ?>" data-approved-date="<?= !empty($app['approved_at']) ? date('Y-m-d', strtotime($app['approved_at'])) : '' ?>" data-has-sticker="<?= empty($app['sticker_number']) ? '0' : '1' ?>" data-searchable="<?= esc(strtolower(($app['applicant_name'] ?? '') . ' ' . ($app['display_name'] ?? '') . ' ' . ($app['email'] ?? '') . ' ' . ($app['application_number'] ?? '') . ' ' . ($app['plate_number'] ?? '') . ' ' . ($app['sticker_number'] ?? '') . ' ' . ($app['vehicle_make'] ?? '') . ' ' . ($app['vehicle_model'] ?? ''))) ?>">
                            <!-- Application Number -->
                            <td class="px-3 py-2.5">
                                <div class="font-semibold text-primary"><?= esc($app['application_number'] ?? 'N/A') ?></div>
                                <div class="text-xs text-bodydark md:hidden">
                                    <?= esc($app['applicant_name'] ?? $app['display_name'] ?? 'N/A') ?>
                                </div>
                            </td>
                            
                            <!-- Applicant Details -->
                            <td class="px-3 py-2.5 hidden md:table-cell">
                                <div class="font-medium text-black"><?= esc($app['applicant_name'] ?? $app['display_name'] ?? 'N/A') ?></div>
                                <div class="text-xs text-bodydark truncate max-w-[200px]"><?= esc($app['email'] ?? $app['student_email'] ?? 'N/A') ?></div>
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-xs font-medium bg-primary/10 text-primary mt-0.5">
                                    <?= ucfirst($app['applicant_type'] ?? 'student') ?>
                                </span>
                            </td>
                            
                            <!-- Vehicle Information -->
                            <td class="px-3 py-2.5">
                                <?php 
                                $vType = $app['vehicle_type'] ?? 'motorcycle';
                                $vTypeIcon = $vType === '4_wheel' ? 'fa-car' : 'fa-motorcycle';
                                $vTypeClass = $vType === '4_wheel' ? 'bg-blue-100 text-blue-800' : 'bg-amber-100 text-amber-800';
                                $vTypeLabel = $vType === '4_wheel' ? '4W' : 'MC';
                                ?>
                                <div class="font-medium text-black">
                                    <span class="inline-flex items-center px-1 py-0.5 rounded text-xs font-medium <?= $vTypeClass ?> mr-1" title="<?= $vType === '4_wheel' ? '4-Wheel Vehicle' : 'Motorcycle' ?>">
                                        <i class="fas <?= $vTypeIcon ?> mr-0.5"></i><?= $vTypeLabel ?>
                                    </span>
                                    <?= esc(($app['vehicle_make'] ?? '') . ' ' . ($app['vehicle_model'] ?? '')) ?>
                                </div>
                                <div class="text-xs text-bodydark"><?= esc(($app['vehicle_year'] ?? '') . ' • ' . ($app['vehicle_color'] ?? '')) ?></div>
                                <div class="inline-flex items-center px-1.5 py-0.5 bg-black text-white rounded text-xs font-medium mt-0.5">
                                    <?= esc($app['plate_number'] ?? 'N/A') ?>
                                </div>
                            </td>
                            
                            <!-- Sticker Number -->
                            <td class="px-3 py-2.5">
                                <?php if (!empty($app['sticker_number'])): ?>
                                    <div class="inline-flex items-center px-2 py-1 bg-meta-3 text-white rounded font-semibold">
                                        <i class="fas fa-tag text-xs mr-1"></i>
                                        <?= esc($app['sticker_number']) ?>
                                    </div>
                                    <?php if (!empty($app['sticker_assigned_at'])): ?>
                                        <div class="text-xs text-bodydark mt-0.5">
                                            <?= date('M j, Y', strtotime($app['sticker_assigned_at'])) ?>
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-2 py-1 bg-meta-6 text-white rounded text-xs font-semibold">
                                        <i class="fas fa-exclamation-triangle text-xs mr-1"></i>
                                        Not Assigned
                                    </span>
                                <?php endif; ?>
                            </td>
                            
                            <!-- Approval Stage -->
                            <td class="px-3 py-2.5">
                                <?php if (!empty($app['approval_stage'])): ?>
                                    <?php
                                    $approvalConfig = match($app['approval_stage']) {
                                        'partially_approved' => ['bg-yellow-500 text-white', 'hourglass-half', 'Partially Approved'],
                                        'fully_approved' => ['bg-green-600 text-white', 'check-double', 'Fully Approved'],
                                        default => ['bg-blue-600 text-white', 'clock', 'Approved (Pending Submission of Proof)']
                                    };
                                    ?>
                                    <span class="inline-flex items-center px-3 py-1.5 rounded-full text-sm font-semibold <?= $approvalConfig[0] ?>">
                                        <i class="fas fa-<?= $approvalConfig[1] ?> mr-2"></i>
                                        <?= $approvalConfig[2] ?>
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-2 py-1 bg-blue-500 text-white rounded-full text-xs">
                                        <i class="fas fa-clock mr-1"></i>
                                        Pending Stage
                                    </span>
                                <?php endif; ?>
                            </td>
                            
                            <!-- Approved Date -->
                            <td class="px-3 py-2.5 hidden md:table-cell">
                                <div class="font-medium text-black text-xs">
                                    <?= !empty($app['approved_at']) ? date('M j, Y', strtotime($app['approved_at'])) : 'N/A' ?>
                                </div>
                                <div class="text-xs text-bodydark">
                                    <?= !empty($app['approved_at']) ? date('g:i A', strtotime($app['approved_at'])) : '' ?>
                                </div>
                            </td>
                            
                            <!-- Valid Until -->
                            <td class="px-3 py-2.5 hidden lg:table-cell">
                                <?php if (!empty($app['sticker_valid_until'])): ?>
                                    <?php 
                                    $validUntil = strtotime($app['sticker_valid_until']);
                                    $isExpired = $validUntil < time();
                                    $daysLeft = ceil(($validUntil - time()) / (24 * 60 * 60));
                                    ?>
                                    <div class="font-medium text-xs <?= $isExpired ? 'text-meta-1' : ($daysLeft <= 30 ? 'text-meta-6' : 'text-meta-3') ?>">
                                        <?= date('M j, Y', $validUntil) ?>
                                    </div>
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-xs font-medium mt-0.5 <?= $isExpired ? 'bg-meta-1/10 text-meta-1' : ($daysLeft <= 30 ? 'bg-meta-6/10 text-meta-6' : 'bg-meta-3/10 text-meta-3') ?>">
                                        <?php if ($isExpired): ?>
                                            <i class="fas fa-ban text-xs mr-1"></i>Expired
                                        <?php elseif ($daysLeft <= 30): ?>
                                            <i class="fas fa-clock text-xs mr-1"></i><?= $daysLeft ?>d left
                                        <?php else: ?>
                                            <i class="fas fa-check text-xs mr-1"></i>Valid
                                        <?php endif; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-bodydark text-xs">No expiry</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- DataTable Footer -->
    <div class="px-4 py-3 border-t border-stroke bg-gray-2 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 no-print">
        <div class="text-xs text-bodydark">
            Showing <span class="font-medium text-black" id="showing-count-footer"><?= count($applications) ?></span> of <span class="font-medium text-black" id="total-count"><?= count($applications) ?></span> entries
        </div>
        <div class="flex items-center gap-2 text-xs">
            <span class="text-bodydark">
                <i class="fas fa-clock mr-1"></i>
                Last updated: <span id="approved-last-updated">Just now</span>
            </span>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>

<script>
// Real-time data refresh for approved applications
let approvedUpdateInterval;
let countdownInterval;
let accessCheckInterval;
const refreshInterval = 30000; // 30 seconds
let countdown = 30;

document.addEventListener('DOMContentLoaded', function() {
    console.log('✅ Approved Vehicle Passes DataTable loaded');
    
    // Initialize search functionality
    initializeSearch();
    
    // Initialize filters
    initializeFilters();
    
    // Initialize real-time updates with auto-refresh
    initializeRealTimeUpdates();
    
    // Initialize sorting
    initializeSorting();
});

function initializeSearch() {
    const searchInput = document.getElementById('search-approved');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            filterApprovedApplications();
        });
    }
}

function initializeFilters() {
    ['filter-sticker', 'filter-date'].forEach(filterId => {
        const filter = document.getElementById(filterId);
        if (filter) {
            filter.addEventListener('change', filterApprovedApplications);
        }
    });
}

function filterApprovedApplications() {
    const searchTerm = document.getElementById('search-approved')?.value.toLowerCase() || '';
    const stickerFilter = document.getElementById('filter-sticker')?.value || '';
    const dateFilter = document.getElementById('filter-date')?.value || '';
    
    const rows = document.querySelectorAll('#approved-table-body tr[data-app-id]');
    let visibleCount = 0;
    
    rows.forEach(row => {
        let shouldShow = true;
        
        // Search filter
        if (searchTerm) {
            const searchableAttr = row.getAttribute('data-searchable') || '';
            const searchableText = searchableAttr + ' ' + row.textContent.toLowerCase();
            if (!searchableText.includes(searchTerm)) {
                shouldShow = false;
            }
        }
        
        if (stickerFilter && shouldShow) {
            shouldShow = stickerFilter === 'assigned' ? row.dataset.hasSticker === '1' : row.dataset.hasSticker === '0';
        }
        if (dateFilter && shouldShow) {
            const approved = row.dataset.approvedDate ? new Date(row.dataset.approvedDate + 'T00:00:00') : null;
            const today = new Date();today.setHours(0,0,0,0);
            if (!approved || Number.isNaN(approved.getTime())) shouldShow=false;
            else if (dateFilter === 'today') shouldShow=approved.getTime() === today.getTime();
            else if (dateFilter === 'week') { const start=new Date(today);start.setDate(today.getDate()-6);shouldShow=approved>=start && approved<=today; }
            else if (dateFilter === 'month') shouldShow=approved.getMonth()===today.getMonth() && approved.getFullYear()===today.getFullYear();
        }

        if (shouldShow) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });
    
    let empty = document.getElementById('approved-filter-empty');
    if (visibleCount === 0 && rows.length) {
        if (!empty) {empty=document.createElement('tr');empty.id='approved-filter-empty';const cell=document.createElement('td');cell.colSpan=7;cell.className='staff-empty';cell.textContent='No approved applications match these filters.';empty.append(cell);document.getElementById('approved-table-body').append(empty);}
        empty.hidden=false;
    } else if(empty) empty.hidden=true;
    // Update counts
    document.getElementById('showing-count').textContent = visibleCount;
    document.getElementById('showing-count-footer').textContent = visibleCount;
}

function clearFilters() {
    document.getElementById('search-approved').value = '';
    document.getElementById('filter-sticker').value = '';
    document.getElementById('filter-date').value = '';
    filterApprovedApplications();
}

function initializeRealTimeUpdates() {
    // Refresh table data via AJAX (not full page reload)
    async function refreshApprovedData() {
        if (document.hidden || window.StaffShell?.isEditing() || refreshApprovedData.busy) return;
        refreshApprovedData.busy = true;
        console.log('🔄 Auto-refreshing approved applications data...');
        
        try {
            const response = await fetch(window.GSU_CONFIG.baseUrl + 'gsu/api/get-approved-applications', {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/json'
                },
                credentials: 'same-origin',
                cache: 'no-cache'
            });
            
            if (!response.ok) {
                throw new Error('Failed to fetch data');
            }
            
            const data = await response.json();
            
            if (data.success && data.html) {
                // Update only the table body
                const tableBody = document.getElementById('approved-table-body');
                if (tableBody) {
                    tableBody.innerHTML = data.html;

                }
                
                // Update statistics if provided
                if (data.stats) {
                    updateStatistics(data.stats);
                }
                if(currentSort.column){const direction=currentSort.direction;currentSort.direction=direction==='asc'?'desc':'asc';sortTable(currentSort.column);}
                filterApprovedApplications();
                
                console.log('✅ Table data refreshed successfully');
            }
            
            // Update timestamp
            const timestampElement = document.getElementById('approved-last-updated');
            if (timestampElement) {
                const now = new Date();
                timestampElement.textContent = now.toLocaleTimeString();
            }
            
        } catch (error) {
            console.error('❌ Error refreshing data:', error);
            // Don't show error toast for network issues, just log it
        }
        
        // Reset countdown
        countdown = 30;
        refreshApprovedData.busy = false;
    }
    
    // Update statistics display
    function updateStatistics(stats) {
        if (stats.total_approved !== undefined) {
            const totalEl = document.getElementById('stat-total-approved');
            if (totalEl) totalEl.textContent = stats.total_approved;
            
            // Update count displays
            const showingCount = document.getElementById('showing-count');
            const showingCountFooter = document.getElementById('showing-count-footer');
            const totalCount = document.getElementById('total-count');
            
            if (showingCount) showingCount.textContent = stats.total_approved;
            if (showingCountFooter) showingCountFooter.textContent = stats.total_approved;
            if (totalCount) totalCount.textContent = stats.total_approved;
        }
        if (stats.active_passes !== undefined) {
            const activeEl = document.getElementById('stat-active-passes');
            if (activeEl) activeEl.textContent = stats.active_passes;
        }
        if (stats.with_stickers !== undefined) {
            const stickersEl = document.getElementById('stat-with-stickers');
            if (stickersEl) stickersEl.textContent = stats.with_stickers;
        }
        if (stats.this_week !== undefined) {
            const weekEl = document.getElementById('stat-this-week');
            if (weekEl) weekEl.textContent = stats.this_week;
        }
    }
    
    // Countdown display
    function updateCountdown() {
        if (document.hidden || window.StaffShell?.isEditing()) return;
        countdown--;
        const countdownElement = document.getElementById('countdown');
        if (countdownElement) {
            countdownElement.textContent = countdown;
        }
        
        if (countdown <= 0) {
            countdown = 30;
        }
    }
    
    // Set up periodic refresh every 30 seconds
    approvedUpdateInterval = setInterval(refreshApprovedData, refreshInterval);
    
    // Set up countdown display every 1 second
    countdownInterval = setInterval(updateCountdown, 1000);
    
    // Real-time access level monitoring - check every 30 seconds
    function checkAccessLevel() {
        if (document.hidden) return;
        fetch(window.GSU_CONFIG.baseUrl + 'gsu/api/check-access-level', {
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
            if (data.success && data.access_level === 'full' && window.GSU_CONFIG.accessLevel === 'partial') {
                console.log('🔄 Access level upgraded to full - redirecting to dashboard');
                if (window.Utils && window.Utils.showToast) {
                    window.Utils.showToast('Your access has been upgraded to full! Redirecting to dashboard...', 'success', 3000);
                }
                // Stop all intervals
                clearInterval(approvedUpdateInterval);
                clearInterval(countdownInterval);
                clearInterval(accessCheckInterval);
                
                setTimeout(() => {
                    window.location.href = window.GSU_CONFIG.baseUrl + 'gsu/dashboard';
                }, 2000);
            }
        })
        .catch(error => {
            console.error('❌ Error checking access level:', error);
        });
    }
    
    // Check access level every 30 seconds (same as data refresh)
    accessCheckInterval = setInterval(checkAccessLevel, 30000);
    
    // Check immediately on page load
    setTimeout(checkAccessLevel, 1000);
    
    console.log('✅ Approved applications DataTable initialized with 30-second auto-refresh');
}

let currentSort = { column: null, direction: 'asc' };

function initializeSorting() {
    document.querySelectorAll('th[onclick]').forEach(header=>{
        header.tabIndex=0;header.setAttribute('aria-sort','none');
        header.addEventListener('keydown',event=>{if(event.key==='Enter'||event.key===' '){event.preventDefault();header.click();}});
    });
    console.log('🔄 Table sorting initialized');
}

function sortTable(column) {
    const tableBody = document.getElementById('approved-table-body');
    const rows = Array.from(tableBody.querySelectorAll('tr[data-app-id]'));
    
    // Determine sort direction
    if (currentSort.column === column) {
        currentSort.direction = currentSort.direction === 'asc' ? 'desc' : 'asc';
    } else {
        currentSort.column = column;
        currentSort.direction = 'asc';
    }
    
    // Sort rows
    rows.sort((a, b) => {
        let aVal, bVal;
        
        switch (column) {
            case 'application_number':
                aVal = a.children[0].textContent.trim();
                bVal = b.children[0].textContent.trim();
                break;
            case 'student_name':
                aVal = a.children[1]?.textContent.trim() || '';
                bVal = b.children[1]?.textContent.trim() || '';
                break;
            case 'vehicle':
                aVal = a.children[2].textContent.trim();
                bVal = b.children[2].textContent.trim();
                break;
            case 'sticker_number':
                aVal = a.children[3].textContent.trim();
                bVal = b.children[3].textContent.trim();
                break;
            case 'approved_at':
                aVal = a.children[4]?.textContent.trim() || '';
                bVal = b.children[4]?.textContent.trim() || '';
                break;
            default:
                return 0;
        }
        
        // Handle natural sorting for application numbers
        if (column === 'application_number') {
            const aNum = parseInt(aVal.replace(/\D/g, '')) || 0;
            const bNum = parseInt(bVal.replace(/\D/g, '')) || 0;
            return currentSort.direction === 'asc' ? aNum - bNum : bNum - aNum;
        }
        
        // String comparison
        const comparison = aVal.localeCompare(bVal);
        return currentSort.direction === 'asc' ? comparison : -comparison;
    });
    
    // Reappend sorted rows
    rows.forEach(row => tableBody.appendChild(row));
    
    // Update sort indicators
    updateSortIndicators(column);
}

function updateSortIndicators(activeColumn) {
    document.querySelectorAll('th[onclick]').forEach(header=>header.setAttribute('aria-sort','none'));
    const selected=document.querySelector('th[onclick="sortTable(\''+activeColumn+'\')"]');
    selected?.setAttribute('aria-sort',currentSort.direction==='asc'?'ascending':'descending');
    // Remove all existing sort indicators
    document.querySelectorAll('th i.fa-sort, th i.fa-sort-up, th i.fa-sort-down').forEach(icon => {
        icon.className = 'fas fa-sort ml-1 text-bodydark group-hover:text-primary text-xs';
    });
    
    // Add indicator for active column
    const activeHeaders = document.querySelectorAll(`th[onclick="sortTable('${activeColumn}')"] i`);
    activeHeaders.forEach(icon => {
        icon.className = `fas fa-sort-${currentSort.direction === 'asc' ? 'up' : 'down'} ml-1 text-primary text-xs`;
    });
}

// Print entire table
function printTable() {
    // Update print date
    const printDateElement = document.getElementById('print-date');
    if (printDateElement) {
        printDateElement.textContent = new Date().toLocaleString('en-US', {
            year: 'numeric',
            month: 'long',
            day: 'numeric',
            hour: 'numeric',
            minute: '2-digit',
            hour12: true
        });
    }
    
    window.print();
}

// Print single pass
function printSinglePass(appId) {
    window.open(`${window.GSU_CONFIG.baseUrl}gsu/vehicle-pass/view/${appId}`, '_blank');
}

// Export to PDF function
function exportToPDF() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF('landscape');
    
    // Add title
    doc.setFontSize(18);
    doc.text('Guam Seventh-day Adventist Clinic', 14, 15);
    doc.setFontSize(14);
    doc.text('Approved Vehicle Passes Report', 14, 22);
    doc.setFontSize(10);
    doc.text(`Generated: ${new Date().toLocaleString('en-US')}`, 14, 28);
    
    // Get visible rows only
    const rows = [];
    const tableRows = document.querySelectorAll('#approved-table-body tr[data-app-id]');
    
    tableRows.forEach(row => {
        if (row.style.display !== 'none') {
            const cells = row.querySelectorAll('td');
            const rowData = [
                cells[0]?.querySelector('.font-semibold')?.textContent.trim() || 'N/A', // App #
                cells[1]?.querySelector('.font-medium')?.textContent.trim() || 'N/A', // Applicant
                cells[2]?.querySelector('.font-medium')?.textContent.trim() || 'N/A', // Vehicle
                cells[2]?.querySelector('.bg-black')?.textContent.trim() || 'N/A', // Plate
                cells[3]?.textContent.replace(/\s+/g, ' ').trim() || 'N/A', // Sticker
                cells[4]?.querySelector('.font-medium')?.textContent.trim() || 'N/A', // Approved
                cells[5]?.querySelector('.font-medium')?.textContent.trim() || 'N/A'  // Valid Until
            ];
            rows.push(rowData);
        }
    });
    
    // Add table
    doc.autoTable({
        startY: 35,
        head: [['App #', 'Applicant', 'Vehicle', 'Plate', 'Sticker', 'Approved', 'Valid Until']],
        body: rows,
        theme: 'grid',
        styles: { fontSize: 8, cellPadding: 2 },
        headStyles: { fillColor: [60, 80, 224], fontStyle: 'bold' },
        alternateRowStyles: { fillColor: [249, 250, 251] },
        margin: { top: 35 }
    });
    
    // Add footer with page numbers
    const pageCount = doc.internal.getNumberOfPages();
    for (let i = 1; i <= pageCount; i++) {
        doc.setPage(i);
        doc.setFontSize(8);
        doc.text(
            `Page ${i} of ${pageCount}`,
            doc.internal.pageSize.width / 2,
            doc.internal.pageSize.height - 10,
            { align: 'center' }
        );
    }
    
    // Save the PDF
    const filename = `Approved_Vehicle_Passes_${new Date().toISOString().split('T')[0]}.pdf`;
    doc.save(filename);
    
    console.log('✅ PDF exported successfully:', filename);
}

// Cleanup on page unload
window.addEventListener('beforeunload', function() {
    if (approvedUpdateInterval) {
        clearInterval(approvedUpdateInterval);
    }
    if (countdownInterval) {
        clearInterval(countdownInterval);
    }
});

console.log('✨ GSU Approved Vehicle Passes DataTable ready with auto-refresh');
</script>
<?= $this->endSection() ?>
