<?= $this->extend('layouts/student/main_layout') ?>
<?php
// Load required helpers
helper('text');
?>

<?= $this->section('head') ?>
<!-- Order View Page - Redesigned with Dashboard Design System -->
<style>
/* Additional custom styles for order view */
.order-timeline {
    position: relative;
}

.order-timeline::before {
    content: '';
    position: absolute;
    left: 16px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: linear-gradient(to bottom, #3C50E0, #E2E8F0);
}

.timeline-step {
    position: relative;
    padding-left: 40px;
}

.timeline-step:not(:last-child) {
    margin-bottom: 24px;
}

.timeline-dot {
    position: absolute;
    left: -24px;
    top: 2px;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 3px solid white;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.timeline-dot.completed {
    background: #10B981;
}

.timeline-dot.pending {
    background: #E2E8F0;
}

.timeline-dot.active {
    animation: pulse-dot 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
    box-shadow: 0 0 0 0 currentColor;
}

@keyframes pulse-dot {
    0%, 100% {
        opacity: 1;
        box-shadow: 0 0 0 0 rgba(255, 165, 0, 0.7);
    }
    50% {
        opacity: 0.9;
        box-shadow: 0 0 0 10px rgba(255, 165, 0, 0);
    }
}

.qr-scan-animation {
    position: relative;
    overflow: hidden;
}

.qr-scan-animation::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 2px;
    background: linear-gradient(90deg, transparent, #3C50E0, transparent);
    animation: scan 2s infinite linear;
}

@keyframes scan {
    0% { transform: translateY(-100%); }
    100% { transform: translateY(100%); }
}

.product-item:hover {
    transform: translateY(-1px);
    transition: all 0.2s ease;
}

.status-badge {
    display: inline-flex;
    align-items: center;
    padding: 6px 12px;
    border-radius: 9999px;
    font-size: 12px;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.status-pending {
    background: #FEF3C7;
    color: #92400E;
}

.status-confirmed {
    background: #DBEAFE;
    color: #1E40AF;
}

.status-completed {
    background: #D1FAE5;
    color: #065F46;
}

.status-cancelled {
    background: #FEE2E2;
    color: #991B1B;
}

/* Return button styling - REMOVED (returns feature disabled) */
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- Modern Order View Page - Dashboard Design System -->
<div class="bg-gray min-h-screen">
    <!-- Header Section with Breadcrumb -->
    <div class="bg-white border-b border-stroke">
        <div class="max-w-280 mx-auto px-4 sm:px-6 lg:px-8 py-6">
            <!-- Breadcrumb Navigation -->
            <nav class="flex mb-4" aria-label="Breadcrumb">
                <ol class="flex items-center space-x-2 text-sm">
                    <li>
                        <a href="<?= dynamic_site_url('/student/dashboard') ?>" class="text-bodydark hover:text-primary transition-colors">
                            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z"/>
                            </svg>
                        </a>
                    </li>
                    <li class="flex items-center">
                        <svg class="h-4 w-4 text-bodydark mx-2" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/>
                        </svg>
                        <a href="<?= dynamic_site_url('/student/orders') ?>" class="text-bodydark hover:text-primary transition-colors">Orders</a>
                    </li>
                    <li class="flex items-center">
                        <svg class="h-4 w-4 text-bodydark mx-2" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/>
                        </svg>
                        <span class="text-black font-medium"><?= $order['order_number'] ?></span>
                    </li>
                </ol>
            </nav>

            <!-- Page Header -->
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0 flex-1">
                    <h1 class="text-title-xl font-bold text-black mb-2">
                        Order #<?= $order['order_number'] ?>
                    </h1>
                    <div class="flex flex-wrap items-center gap-4 text-sm text-bodydark">
                        <div class="flex items-center">
                            <svg class="mr-2 h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/>
                            </svg>
                            <?= date('M d, Y \a\t g:i A', strtotime($order['created_at'])) ?>
                        </div>
                        <div class="flex items-center">
                            <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M8 11v6h8v-6M8 11H6a2 2 0 00-2 2v6a2 2 0 002 2h12a2 2 0 002-2v-6a2 2 0 00-2-2h-2"/>
                            </svg>
                            <?= $order['item_count'] ?> item<?= $order['item_count'] != 1 ? 's' : '' ?>
                        </div>
                        <div class="flex items-center font-semibold text-primary">
                            <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"/>
                            </svg>
                            <?= $order['formatted_total'] ?>
                        </div>
                    </div>
                </div>
                
                <!-- Status Badge and Actions -->
                <div class="mt-6 lg:mt-0 flex flex-col sm:flex-row gap-3">
                    <!-- Status Badge -->
                    <div class="flex-shrink-0">
                        <?php 
                        $statusClass = '';
                        $statusText = ucfirst($order['status']);
                        switch($order['status']) {
                            case 'pending':
                                $statusClass = 'bg-meta-6/10 text-meta-6';
                                $statusText = 'Order Placed';
                                break;
                            case 'confirmed':
                                $statusClass = 'bg-primary/10 text-primary';
                                $statusText = 'Order Confirmed';
                                break;
                            case 'ready':
                                $statusClass = 'bg-meta-5/10 text-meta-5';
                                $statusText = 'Ready for Pickup';
                                break;
                            case 'awaiting_or':
                                $statusClass = 'bg-warning/10 text-warning';
                                $statusText = 'Processing Payment';
                                break;
                            case 'completed':
                                $statusClass = 'bg-meta-3/10 text-meta-3';
                                $statusText = 'Order Complete';
                                break;
                            case 'cancelled':
                                $statusClass = 'bg-meta-1/10 text-meta-1';
                                $statusText = 'Order Cancelled';
                                break;
                            default:
                                $statusClass = 'bg-bodydark1/10 text-bodydark';
                        }
                        ?>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium <?= $statusClass ?>">
                            <span class="w-2 h-2 rounded-full mr-2 <?php
                                switch($order['status']) {
                                    case 'pending': echo 'bg-meta-6'; break;
                                    case 'confirmed': echo 'bg-primary'; break;
                                    case 'ready': echo 'bg-meta-5'; break;
                                    case 'awaiting_or': echo 'bg-warning'; break;
                                    case 'completed': echo 'bg-meta-3'; break;
                                    case 'cancelled': echo 'bg-meta-1'; break;
                                    default: echo 'bg-bodydark';
                                }
                            ?>"></span>
                            <?= $statusText ?>
                        </span>
                    </div>
                    
                    <!-- Admin Checkout Indicator -->
                    <?php if (!empty($order['created_via_admin_checkout']) && $order['created_via_admin_checkout'] == 1): ?>
                    <div class="flex-shrink-0 mt-2 sm:mt-0 sm:ml-3">
                        <div class="inline-flex items-center px-3 py-2 rounded-lg bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 shadow-sm">
                            <svg class="w-4 h-4 text-blue-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                            <div class="text-xs">
                                <div class="font-semibold text-blue-700">Processed at PAXS Office</div>
                                <div class="text-blue-600 text-[10px] mt-0.5">
                                    <?= date('M j, Y g:i A', strtotime($order['admin_checkout_at'])) ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Action Buttons -->
                    <div class="flex flex-col sm:flex-row gap-2">
                        <?php if (!in_array($order['status'], ['cancelled', 'completed']) && !$order['qr_status_info']['show_error']): ?>
                            <button type="button" 
                                    id="cancelOrderBtn"
                                    class="inline-flex items-center px-4 py-2 bg-white text-meta-1 border border-meta-1 font-medium rounded-xl hover:bg-meta-1 hover:text-white transition-colors duration-200">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                                Cancel Order
                            </button>
                        <?php endif; ?>
                        
                        <a href="<?= dynamic_site_url('/student/orders') ?>" 
                           class="inline-flex items-center px-6 py-2 bg-primary text-white font-medium rounded-xl hover:bg-primary/90 transition-colors duration-200">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                            </svg>
                            Back to Orders
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Area -->
    <div class="max-w-280 mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Left Column - QR Code and Order Items -->
            <div class="lg:col-span-2 space-y-6">
                
                <!-- QR Code Section - Only show when order is confirmed or later -->
                <?php if (in_array($order['status'], ['confirmed', 'ready', 'completed'])): ?>
                <div class="bg-white border border-stroke shadow-card rounded-xl p-6">
                    <div class="flex items-center mb-6">
                        <div class="w-10 h-10 bg-primary/10 rounded-xl flex items-center justify-center mr-3">
                            <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                            </svg>
                        </div>
                        <h2 class="text-title-md font-bold text-black">QR Code for Pickup</h2>
                    </div>
                    
                    <?php if ($order['qr_status_info']['show_error']): ?>
                        <?php $statusInfo = $order['qr_status_info']; ?>
                        <div class="text-center py-12">
                            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-xl <?= $statusInfo['bg_color'] ?> mb-4">
                                <i class="<?= $statusInfo['icon'] ?> <?= $statusInfo['icon_color'] ?> text-2xl"></i>
                            </div>
                            <h3 class="text-title-sm font-semibold text-black mb-3"><?= $statusInfo['message'] ?></h3>
                            <p class="text-bodydark max-w-md mx-auto"><?= $order['qr_expiration_message'] ?></p>
                            
                            <?php if ($statusInfo['type'] === 'expired'): ?>
                                <div class="mt-6 bg-meta-6/10 border border-meta-6/20 rounded-xl p-4">
                                    <div class="flex items-center justify-center">
                                        <svg class="h-5 w-5 text-meta-6 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                        </svg>
                                        <div class="text-left">
                                            <h3 class="text-sm font-medium text-meta-6">QR Code Expired</h3>
                                            <p class="mt-1 text-sm text-meta-6/80">
                                                QR codes expire 7 days after order placement to ensure timely pickup.
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            <?php elseif ($statusInfo['type'] === 'cancelled'): ?>
                                <div class="mt-6 bg-meta-1/10 border border-meta-1/20 rounded-xl p-4">
                                    <div class="flex items-center justify-center">
                                        <svg class="h-5 w-5 text-meta-1 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                                        </svg>
                                        <div class="text-left">
                                            <h3 class="text-sm font-medium text-meta-1">Order Cancelled</h3>
                                            <p class="mt-1 text-sm text-meta-1/80">
                                                This order has been cancelled and cannot be picked up.
                                                <?php if (!empty($order['cancellation_reason'])): ?>
                                                    <br><strong>Reason:</strong> <?= $order['cancellation_reason'] ?>
                                                <?php endif; ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <!-- Payment Processing Banner - Show when awaiting OR number -->
                        <?php if ($order['status'] === 'awaiting_or'): ?>
                        <div class="mb-6 bg-gradient-to-r from-warning/10 to-warning/5 border-l-4 border-warning rounded-r-xl p-4">
                            <div class="flex items-start">
                                <div class="flex-shrink-0">
                                    <div class="w-10 h-10 bg-warning/20 rounded-lg flex items-center justify-center">
                                        <svg class="w-5 h-5 text-warning animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    </div>
                                </div>
                                <div class="ml-4 flex-1">
                                    <h4 class="text-sm font-semibold text-warning mb-1">Payment Processing in Progress</h4>
                                    <p class="text-sm text-bodydark mb-2">
                                        Great news! Your QR code has been scanned successfully. The cashier is currently processing your payment and will issue an Official Receipt (OR) number.
                                    </p>
                                    <div class="flex items-center text-xs text-warning font-medium">
                                        <svg class="w-4 h-4 mr-1 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                        </svg>
                                        This page will update automatically once payment is complete
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Active QR Code Display -->
                        <div class="text-center">
                            <!-- QR Code Container -->
                            <div class="mx-auto max-w-sm mb-6">
                                <div class="relative bg-white p-6 rounded-xl border-2 border-primary/20 qr-scan-animation">
                                    <img src="<?= base_url('student/orders/view-qr/' . $order['id']) ?>" 
                                         alt="QR Code for Order <?= $order['order_number'] ?>" 
                                         class="w-full h-auto mx-auto rounded-lg" 
                                         style="image-rendering: pixelated; min-width: 280px; min-height: 280px;"
                                         onerror="this.onerror=null; this.style.display='none'; this.nextElementSibling.style.display='flex';"
                                         loading="lazy">
                                    
                                    <!-- Fallback for QR Code Error -->
                                    <div class="hidden items-center justify-center bg-gray-2 rounded-lg border-2 border-dashed border-stroke h-70 w-full">
                                        <div class="text-center p-8">
                                            <svg class="mx-auto h-16 w-16 text-bodydark" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                                <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                            <h3 class="mt-4 text-title-sm text-black">QR Code Unavailable</h3>
                                            <p class="mt-2 text-sm text-bodydark">Unable to load QR code</p>
                                        </div>
                                    </div>
                                    
                                    <!-- Decorative corners -->
                                    <div class="absolute -top-2 -left-2 w-6 h-6 border-t-3 border-l-3 border-primary rounded-tl-lg"></div>
                                    <div class="absolute -top-2 -right-2 w-6 h-6 border-t-3 border-r-3 border-primary rounded-tr-lg"></div>
                                    <div class="absolute -bottom-2 -left-2 w-6 h-6 border-b-3 border-l-3 border-primary rounded-bl-lg"></div>
                                    <div class="absolute -bottom-2 -right-2 w-6 h-6 border-b-3 border-r-3 border-primary rounded-br-lg"></div>
                                </div>
                                
                                <div class="mt-4">
                                    <p class="text-title-sm font-semibold text-black">Order #<?= $order['order_number'] ?></p>
                                    <p class="text-sm text-bodydark mt-1">Show this QR code to staff</p>
                                </div>
                            </div>
                            
                            <!-- Action Buttons -->
                            <div class="flex flex-col sm:flex-row gap-3 justify-center mb-6">
                                <a href="<?= base_url('student/orders/download-qr/' . $order['id']) ?>" 
                                   class="inline-flex items-center px-6 py-3 bg-primary text-white font-medium rounded-xl hover:bg-primary/90 transition-colors duration-200">
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                    Download QR Code
                                </a>
                                <button type="button" 
                                        onclick="printQR()"
                                        class="inline-flex items-center px-6 py-3 bg-white text-black border border-stroke font-medium rounded-xl hover:bg-gray-2 transition-colors duration-200">
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                                    </svg>
                                    Print QR Code
                                </button>
                                <button type="button" 
                                        onclick="showFullscreenQR()"
                                        class="inline-flex items-center px-6 py-3 bg-white text-black border border-stroke font-medium rounded-xl hover:bg-gray-2 transition-colors duration-200">
                                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>
                                    </svg>
                                    Full Screen
                                </button>
                            </div>
                            
                            <!-- Expiration Notice -->
                            <?php if (!empty($order['qr_expires_at'])): ?>
                                <div class="bg-meta-6/10 border border-meta-6/20 rounded-xl p-4">
                                    <div class="flex items-center justify-center mb-2">
                                        <svg class="h-4 w-4 text-meta-6 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/>
                                        </svg>
                                        <span class="text-sm font-medium text-meta-6">QR Code Expires</span>
                                    </div>
                                    <p class="text-sm text-meta-6 font-semibold">
                                        <?= date('M d, Y g:i A', strtotime($order['qr_expires_at'])) ?>
                                    </p>
                                    <p class="text-xs text-meta-6/80 mt-1">Please pickup your order before expiration</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <?php else: ?>
                <!-- Order Status Message - Show when QR code is not yet available -->
                <div class="bg-white border border-stroke shadow-card rounded-xl p-6">
                    <div class="flex items-center mb-6">
                        <div class="w-10 h-10 bg-meta-6/10 rounded-xl flex items-center justify-center mr-3">
                            <svg class="w-5 h-5 text-meta-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <h2 class="text-title-md font-bold text-black">Order Status</h2>
                    </div>
                    
                    <div class="text-center py-12">
                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-xl bg-meta-6/10 mb-4">
                            <svg class="w-8 h-8 text-meta-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <h3 class="text-title-sm font-semibold text-black mb-3">QR Code Not Yet Available</h3>
                        <p class="text-bodydark max-w-md mx-auto mb-6">
                            Your QR code will be generated once your order is confirmed by our team. 
                            You'll receive a notification when it's ready for pickup.
                        </p>
                        
                        <div class="bg-primary/10 border border-primary/20 rounded-xl p-4 max-w-md mx-auto">
                            <div class="flex items-center justify-center">
                                <svg class="h-5 w-5 text-primary mr-2" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                                </svg>
                                <div class="text-left">
                                    <h3 class="text-sm font-medium text-primary">Order Status: <?= ucfirst(str_replace('_', ' ', $order['status'])) ?></h3>
                                    <p class="mt-1 text-sm text-primary/80">
                                        <?php 
                                        switch($order['status']) {
                                            case 'pending':
                                                echo 'Your order is waiting for admin confirmation.';
                                                break;
                                            case 'cancelled':
                                                echo 'This order has been cancelled.';
                                                break;
                                            default:
                                                echo 'Your order is being processed.';
                                        }
                                        ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Admin Modification Notice - Show when admin modified quantities at PAXS Office -->
                <?php if (!empty($order['created_via_admin_checkout']) && $order['created_via_admin_checkout'] == 1): ?>
                <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border-l-4 border-blue-500 shadow-card rounded-xl p-6">
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                        </div>
                        <div class="ml-4 flex-1">
                            <div class="flex items-center justify-between mb-2">
                                <h3 class="text-lg font-bold text-blue-900">
                                    <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                    </svg>
                                    Order Modified at PAXS Office
                                </h3>
                                <span class="text-xs text-blue-600 font-medium px-3 py-1 bg-blue-100 rounded-full">
                                    <?= date('M j, Y g:i A', strtotime($order['admin_checkout_at'])) ?>
                                </span>
                            </div>
                            <div class="space-y-3">
                                <p class="text-sm text-blue-800 leading-relaxed">
                                    <svg class="w-4 h-4 inline mr-1 text-blue-600" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                                    </svg>
                                    <strong>Your order was processed at our PAXS Office.</strong> Our staff adjusted the quantities based on:
                                </p>
                                <ul class="text-sm text-blue-800 space-y-2 ml-5">
                                    <li class="flex items-start">
                                        <svg class="w-4 h-4 text-blue-600 mr-2 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                        </svg>
                                        <span><strong>Available stock at pickup</strong> - Some items may have limited inventory</span>
                                    </li>
                                    <li class="flex items-start">
                                        <svg class="w-4 h-4 text-blue-600 mr-2 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                        </svg>
                                        <span><strong>Your specific requests</strong> - Changes made as you requested during pickup</span>
                                    </li>
                                    <li class="flex items-start">
                                        <svg class="w-4 h-4 text-blue-600 mr-2 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                        </svg>
                                        <span><strong>Product availability</strong> - Ensuring you receive exactly what you need</span>
                                    </li>
                                </ul>
                                <div class="mt-4 bg-white/50 border border-blue-200 rounded-lg p-3">
                                    <p class="text-xs text-blue-700">
                                        <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        <strong>Final charges reflect the actual quantities received.</strong> Any adjusted items are marked below with "QTY ADJUSTED" badges showing original vs. received quantities.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Order Items -->
                <div class="bg-white border border-stroke shadow-card rounded-xl p-6">
                    <div class="flex items-center mb-6">
                        <div class="w-10 h-10 bg-primary/10 rounded-xl flex items-center justify-center mr-3">
                            <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                            </svg>
                        </div>
                        <h2 class="text-title-md font-bold text-black">Order Items</h2>
                        <span class="ml-auto text-sm text-bodydark"><?= $order['item_count'] ?> item<?= $order['item_count'] != 1 ? 's' : '' ?></span>
                    </div>
                    
                    <div class="space-y-4">
                        <?php 
                        // Load the ProductImage helper
                        helper('ProductImage');
                        foreach ($order['items'] as $item): 
                            $isCancelled = !empty($item['is_cancelled']) && $item['is_cancelled'] == 1;
                            $isAdjusted = !empty($item['adjusted_quantity']) && $item['adjusted_quantity'] != $item['quantity'];
                        ?>
                            <div class="group relative bg-gray-2/50 hover:bg-white border border-stroke/50 hover:border-stroke rounded-xl p-4 transition-all duration-200 hover:shadow-sm <?= $isCancelled ? 'opacity-60 bg-red-50' : '' ?>">
                                <?php if ($isCancelled): ?>
                                    <div class="absolute top-2 right-2 z-10">
                                        <span class="inline-flex items-center px-3 py-1 bg-danger text-white rounded-full text-xs font-semibold">
                                            <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                            </svg>
                                            CANCELLED
                                        </span>
                                    </div>
                                <?php elseif ($isAdjusted): ?>
                                    <div class="absolute top-2 right-2 z-10">
                                        <span class="inline-flex items-center px-3 py-1 bg-warning text-white rounded-full text-xs font-semibold">
                                            <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                            </svg>
                                            QTY ADJUSTED
                                        </span>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="flex items-start">
                                    <!-- Product Image -->
                                    <div class="flex-shrink-0 mr-4">
                                        <div class="w-16 h-16 bg-gray-2 rounded-xl overflow-hidden border border-stroke <?= $isCancelled ? 'grayscale' : '' ?>">
                                            <img src="<?= getProductImageUrl($item['image'], true) ?>" 
                                                 alt="<?= esc($item['name']) ?>"
                                                 class="w-full h-full object-cover"
                                                 loading="lazy"
                                                 onerror="this.onerror=null; this.src='<?= getProductImageUrl(null) ?>';">
                                        </div>
                                    </div>
                                    
                                    <!-- Product Details -->
                                    <div class="flex-1 min-w-0">
                                        <div class="flex justify-between items-start mb-2">
                                            <div class="flex-1 pr-4">
                                                <h3 class="text-title-sm font-semibold <?= $isCancelled ? 'line-through text-bodydark' : 'text-black group-hover:text-primary' ?> transition-colors line-clamp-2">
                                                    <?= esc($item['name']) ?>
                                                </h3>
                                                <?php if (!empty($item['description'])): ?>
                                                    <p class="text-sm text-bodydark mt-1 line-clamp-2">
                                                        <?= esc(character_limiter($item['description'], 100)) ?>
                                                    </p>
                                                <?php endif; ?>
                                                
                                                <?php 
                                                // Display variation options if they exist
                                                $selectedVariations = [];
                                                if (!empty($item['selected_variations'])) {
                                                    $selectedVariations = is_string($item['selected_variations']) 
                                                        ? json_decode($item['selected_variations'], true) 
                                                        : $item['selected_variations'];
                                                }
                                                if (!empty($selectedVariations) && is_array($selectedVariations)): 
                                                ?>
                                                    <div class="flex flex-wrap gap-1.5 mt-2">
                                                        <?php foreach ($selectedVariations as $variation): ?>
                                                            <?php if (!empty($variation['option_name'])): ?>
                                                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-indigo-100 text-indigo-700 border border-indigo-200">
                                                                    <svg class="w-3 h-3 mr-1 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                                                                    </svg>
                                                                    <?= esc($variation['option_name']) ?>
                                                                </span>
                                                            <?php endif; ?>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <?php if ($isCancelled && !empty($item['cancelled_reason'])): ?>
                                                    <p class="text-xs text-danger mt-2 italic">
                                                        <svg class="w-3 h-3 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                        </svg>
                                                        <?= esc($item['cancelled_reason']) ?>
                                                    </p>
                                                <?php endif; ?>
                                                
                                                <?php if ($isAdjusted): ?>
                                                    <p class="text-xs text-warning mt-2">
                                                        <svg class="w-3 h-3 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                        </svg>
                                                        Original quantity: <?= $item['original_quantity'] ?> → Received: <?= $item['adjusted_quantity'] ?>
                                                    </p>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <!-- Price -->
                                            <div class="text-right flex-shrink-0">
                                                <?php if (!$isCancelled): ?>
                                                    <p class="text-title-sm font-bold text-primary">
                                                        ₱<?= number_format((float)$item['price'] * (int)($item['adjusted_quantity'] ?? $item['quantity']), 2) ?>
                                                    </p>
                                                    <?php if (($item['adjusted_quantity'] ?? $item['quantity']) > 1): ?>
                                                        <p class="text-xs text-bodydark">
                                                            ₱<?= number_format((float)$item['price'], 2) ?> each
                                                        </p>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <p class="text-title-sm font-bold text-danger line-through">
                                                        ₱<?= number_format((float)$item['price'] * (int)$item['original_quantity'], 2) ?>
                                                    </p>
                                                    <p class="text-xs text-bodydark">Not charged</p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        
                                        <!-- Quantity and Details -->
                                        <div class="flex items-center justify-between text-sm">
                                            <div class="flex items-center space-x-4">
                                                <!-- Quantity Badge -->
                                                <?php if (!$isCancelled): ?>
                                                    <div class="inline-flex items-center px-3 py-1 bg-primary/10 text-primary rounded-lg font-medium">
                                                        <span class="text-xs mr-1">Qty:</span>
                                                        <span class="font-semibold"><?= (int)($item['adjusted_quantity'] ?? $item['quantity']) ?></span>
                                                    </div>
                                                    
                                                    <!-- Unit Price -->
                                                    <span class="text-bodydark">
                                                        ₱<?= number_format((float)$item['price'], 2) ?> per item
                                                    </span>
                                                <?php else: ?>
                                                    <div class="inline-flex items-center px-3 py-1 bg-danger/10 text-danger rounded-lg font-medium">
                                                        <span class="text-xs">Item removed at pickup</span>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Order Total Summary -->
                    <div class="mt-6 pt-6 border-t border-stroke">
                        <div class="space-y-3">
                            <div class="flex justify-between text-sm">
                                <span class="text-bodydark">Subtotal (<?= $order['item_count'] ?> item<?= $order['item_count'] != 1 ? 's' : '' ?>)</span>
                                <span class="font-medium text-black"><?= $order['formatted_total'] ?></span>
                            </div>
                            
                            <div class="flex justify-between text-sm">
                                <span class="text-bodydark">Pickup fee</span>
                                <span class="font-medium text-meta-3">Free</span>
                            </div>
                            
                            <div class="flex justify-between text-sm">
                                <span class="text-bodydark">Tax</span>
                                <span class="font-medium text-black">Included</span>
                            </div>
                            
                            <div class="flex justify-between items-center pt-3 border-t border-stroke">
                                <span class="text-title-sm font-bold text-black">Total</span>
                                <span class="text-title-md font-bold text-primary"><?= $order['formatted_total'] ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column - Order Summary and Timeline -->
            <div class="space-y-6">
                <!-- Order Status Timeline -->
                <div class="bg-white border border-stroke shadow-card rounded-xl p-6">
                    <div class="flex items-center mb-6">
                        <div class="w-10 h-10 bg-primary/10 rounded-xl flex items-center justify-center mr-3">
                            <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <h2 class="text-title-md font-bold text-black">Order Status</h2>
                    </div>
                    
                    <div class="order-timeline space-y-6">
                        <!-- Order Placed -->
                        <div class="timeline-step">
                            <div class="timeline-dot completed bg-meta-3">
                                <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                </svg>
                            </div>
                            <div>
                                <h4 class="text-sm font-semibold text-black">Order Placed</h4>
                                <p class="text-xs text-bodydark mt-1"><?= date('M d, Y g:i A', strtotime($order['created_at'])) ?></p>
                            </div>
                        </div>

                        <?php if ($order['status'] === 'cancelled'): ?>
                            <!-- Cancelled Status -->
                            <div class="timeline-step">
                                <div class="timeline-dot completed bg-meta-1">
                                    <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                                    </svg>
                                </div>
                                <div>
                                    <h4 class="text-sm font-semibold text-meta-1">Order Cancelled</h4>
                                    <p class="text-xs text-bodydark mt-1">
                                        <?= !empty($order['cancelled_at']) ? date('M d, Y g:i A', strtotime($order['cancelled_at'])) : 'Cancelled' ?>
                                    </p>
                                    <?php if (!empty($order['cancellation_reason'])): ?>
                                        <p class="text-xs text-meta-1 mt-1 font-medium"><?= $order['cancellation_reason'] ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <!-- Order Confirmed -->
                            <div class="timeline-step">
                                <div class="timeline-dot <?= in_array($order['status'], ['confirmed', 'ready', 'awaiting_or', 'completed']) ? 'completed' : 'pending' ?>" style="background-color: <?= in_array($order['status'], ['confirmed', 'ready', 'awaiting_or', 'completed']) ? '#3C50E0' : '#E2E8F0' ?>;">
                                    <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                    </svg>
                                </div>
                                <div>
                                    <h4 class="text-sm font-semibold <?= in_array($order['status'], ['confirmed', 'ready', 'awaiting_or', 'completed']) ? 'text-black' : 'text-bodydark' ?>">Order Confirmed</h4>
                                    <p class="text-xs text-bodydark mt-1">
                                        <?= in_array($order['status'], ['confirmed', 'ready', 'awaiting_or', 'completed']) ? 'Confirmed by admin - now preparing' : 'Awaiting admin confirmation' ?>
                                    </p>
                                    <?php if (!empty($order['confirmed_at']) && in_array($order['status'], ['confirmed', 'ready', 'awaiting_or', 'completed'])): ?>
                                        <p class="text-xs text-primary font-medium mt-1"><?= date('M d, Y g:i A', strtotime($order['confirmed_at'])) ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Ready for Pickup -->
                            <div class="timeline-step">
                            <div class="timeline-dot <?= in_array($order['status'], ['ready', 'awaiting_or', 'completed']) ? 'completed' : 'pending' ?>" style="background-color: <?= in_array($order['status'], ['ready', 'awaiting_or', 'completed']) ? '#6577F3' : '#E2E8F0' ?>;">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                            </svg>
                            </div>
                            <div>
                            <h4 class="text-sm font-semibold <?= in_array($order['status'], ['ready', 'awaiting_or', 'completed']) ? 'text-black' : 'text-bodydark' ?>">Ready for Pickup</h4>
                                    <p class="text-xs text-bodydark mt-1">
                                        <?php 
                                        if ($order['status'] === 'ready' && empty($order['qr_scanned'])) {
                                            echo 'Ready! Waiting for admin to process pickup';
                                        } elseif ($order['status'] === 'ready' && !empty($order['qr_scanned'])) {
                                            echo 'Picked up! Awaiting payment processing';
                                        } elseif (in_array($order['status'], ['awaiting_or', 'completed'])) {
                                            echo 'Order was scanned and verified';
                                        } else {
                                            echo 'Order is being prepared';
                                        }
                                        ?>
                                    </p>
                                    <?php if (!empty($order['ready_at']) && in_array($order['status'], ['ready', 'awaiting_or', 'completed'])): ?>
                                        <p class="text-xs text-meta-5 font-medium mt-1"><?= date('M d, Y g:i A', strtotime($order['ready_at'])) ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Processing Payment (Awaiting OR Number) -->
                            <div class="timeline-step">
                            <div class="timeline-dot <?= $order['status'] === 'completed' ? 'completed' : ($order['status'] === 'awaiting_or' ? 'active' : 'pending') ?>" style="background-color: <?= $order['status'] === 'completed' ? '#FFA500' : ($order['status'] === 'awaiting_or' ? '#FFA500' : '#E2E8F0') ?>;">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            </div>
                            <div>
                            <h4 class="text-sm font-semibold <?= in_array($order['status'], ['awaiting_or', 'completed']) ? 'text-black' : 'text-bodydark' ?>">Processing Payment</h4>
                                    <p class="text-xs text-bodydark mt-1">
                                        <?php 
                                        if ($order['status'] === 'awaiting_or' || ($order['status'] === 'ready' && !empty($order['qr_scanned']))) {
                                            echo 'Cashier is processing your payment and will issue OR number';
                                        } elseif ($order['status'] === 'completed') {
                                            echo 'Payment completed successfully';
                                        } else {
                                            echo 'Payment will be processed after pickup';
                                        }
                                        ?>
                                    </p>
                                    <?php if (!empty($order['or_number']) && !empty($order['payment_completed_at'])): ?>
                                        <p class="text-xs text-warning font-medium mt-1">OR #<?= esc($order['or_number']) ?></p>
                                        <p class="text-xs text-bodydark mt-1"><?= date('M d, Y g:i A', strtotime($order['payment_completed_at'])) ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Order Complete -->
                            <div class="timeline-step">
                                <div class="timeline-dot <?= $order['status'] === 'completed' ? 'completed' : 'pending' ?>" style="background-color: <?= $order['status'] === 'completed' ? '#10B981' : '#E2E8F0' ?>;">
                                    <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                    </svg>
                                </div>
                                <div>
                                    <h4 class="text-sm font-semibold <?= $order['status'] === 'completed' ? 'text-black' : 'text-bodydark' ?>">Order Complete</h4>
                                    <p class="text-xs text-bodydark mt-1">
                                        <?= $order['status'] === 'completed' ? 'Thank you for your order!' : 'Will be complete after payment' ?>
                                    </p>
                                    <?php if (!empty($order['admin_verified_at']) && $order['status'] === 'completed'): ?>
                                        <p class="text-xs text-meta-3 font-medium mt-1"><?= date('M d, Y g:i A', strtotime($order['admin_verified_at'])) ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Order Details Card -->
                <div class="bg-white border border-stroke shadow-card rounded-xl p-6">
                    <div class="flex items-center mb-6">
                        <div class="w-10 h-10 bg-primary/10 rounded-xl flex items-center justify-center mr-3">
                            <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        <h2 class="text-title-md font-bold text-black">Order Details</h2>
                    </div>
                    
                    <div class="space-y-4">
                        <!-- Order Number -->
                        <div class="flex justify-between items-center py-2 border-b border-stroke/50">
                            <span class="text-sm text-bodydark">Order Number</span>
                            <span class="text-sm font-semibold text-black"><?= $order['order_number'] ?></span>
                        </div>
                        
                        <!-- Customer Info -->
                        <div class="flex justify-between items-center py-2 border-b border-stroke/50">
                            <span class="text-sm text-bodydark">Customer</span>
                            <span class="text-sm font-medium text-black text-right">
                                <?= $order['customer_first_name'] . ' ' . $order['customer_last_name'] ?>
                            </span>
                        </div>
                        
                        <!-- Email -->
                        <div class="flex justify-between items-center py-2 border-b border-stroke/50">
                            <span class="text-sm text-bodydark">Email</span>
                            <span class="text-sm text-black text-right break-all"><?= $order['customer_email'] ?></span>
                        </div>
                        
                        <!-- Phone -->
                        <div class="flex justify-between items-center py-2 border-b border-stroke/50">
                            <span class="text-sm text-bodydark">Phone</span>
                            <span class="text-sm text-black"><?= $order['customer_phone'] ?></span>
                        </div>
                        
                        <!-- Pickup Location -->
                        <div class="flex justify-between items-center py-2 border-b border-stroke/50">
                            <span class="text-sm text-bodydark">Pickup Location</span>
                            <span class="text-sm font-medium text-black text-right"><?= $order['pickup_location_name'] ?></span>
                        </div>
                        
                        <!-- Payment Method -->
                        <div class="flex justify-between items-center py-2 border-b border-stroke/50">
                            <span class="text-sm text-bodydark">Payment Method</span>
                            <span class="inline-flex items-center px-3 py-1 bg-meta-3/10 text-meta-3 rounded-lg text-xs font-medium">
                                <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"/>
                                </svg>
                                Cash on Pickup
                            </span>
                        </div>
                        
                        <!-- Official Receipt Number - Only show if payment completed -->
                        <?php if (!empty($order['or_number']) && !empty($order['payment_completed_at'])): ?>
                        <div class="mt-4 -mx-4 px-4">
                            <div class="bg-gradient-to-r from-meta-3/10 to-success/5 border border-meta-3/20 rounded-xl p-4">
                                <div class="flex items-start justify-between">
                                    <div class="flex items-start flex-1">
                                        <div class="flex-shrink-0">
                                            <div class="w-10 h-10 bg-meta-3/20 rounded-lg flex items-center justify-center">
                                                <svg class="w-5 h-5 text-meta-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                </svg>
                                            </div>
                                        </div>
                                        <div class="ml-3 flex-1">
                                            <h4 class="text-sm font-semibold text-meta-3 mb-1">Official Receipt Issued</h4>
                                            <p class="text-xs text-bodydark mb-2">Your payment has been recorded</p>
                                            <div class="bg-white/60 rounded-lg p-2 inline-block">
                                                <span class="text-xs text-bodydark">OR Number:</span>
                                                <span class="ml-2 text-sm font-bold text-meta-3">#<?= esc($order['or_number']) ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-right ml-4">
                                        <div class="flex items-center text-xs text-meta-3 mb-1">
                                            <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            <span class="font-medium">Paid</span>
                                        </div>
                                        <p class="text-xs text-bodydark">
                                            <?= date('M d, Y', strtotime($order['payment_completed_at'])) ?>
                                        </p>
                                        <p class="text-xs text-bodydark">
                                            <?= date('g:i A', strtotime($order['payment_completed_at'])) ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php elseif ($order['status'] === 'awaiting_or' || ($order['status'] === 'ready' && !empty($order['qr_scanned']))): ?>
                        <!-- Show awaiting payment message -->
                        <div class="mt-4 -mx-4 px-4">
                            <div class="bg-warning/10 border border-warning/20 rounded-xl p-4">
                                <div class="flex items-start">
                                    <div class="flex-shrink-0">
                                        <div class="w-10 h-10 bg-warning/20 rounded-lg flex items-center justify-center">
                                            <svg class="w-5 h-5 text-warning animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                        </div>
                                    </div>
                                    <div class="ml-3 flex-1">
                                        <h4 class="text-sm font-semibold text-warning mb-1">Processing Payment</h4>
                                        <p class="text-xs text-bodydark">Your order has been scanned. The cashier is currently processing your payment and will issue an Official Receipt (OR) number shortly.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Special Instructions -->
                        <?php if (!empty($order['special_instructions'])): ?>
                            <div class="mt-6 pt-4 border-t border-stroke">
                                <h4 class="text-sm font-semibold text-black mb-3">Special Instructions</h4>
                                <div class="bg-gray-2/50 rounded-xl p-4">
                                    <p class="text-sm text-black leading-relaxed"><?= nl2br(htmlspecialchars($order['special_instructions'])) ?></p>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Return Eligibility Notice - REMOVED (returns feature disabled) -->
                    </div>
                </div>
                
                <!-- Quick Actions Card -->
                <div class="bg-white border border-stroke shadow-card rounded-xl p-6">
                    <h3 class="text-title-sm font-bold text-black mb-4">Quick Actions</h3>
                    <div class="space-y-3">
                        <a href="<?= dynamic_site_url('/student/orders') ?>" 
                           class="w-full inline-flex items-center justify-center px-4 py-3 bg-primary text-white font-medium rounded-xl hover:bg-primary/90 transition-colors duration-200">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                            </svg>
                            View All Orders
                        </a>
                        
                        <a href="<?= dynamic_site_url('/student/dashboard') ?>" 
                           class="w-full inline-flex items-center justify-center px-4 py-3 bg-white text-black border border-stroke font-medium rounded-xl hover:bg-gray-2 transition-colors duration-200">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2H5a2 2 0 00-2-2z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5a2 2 0 012-2h4a2 2 0 012 2v3H8V5z"/>
                            </svg>
                            Back to Dashboard
                        </a>
                        
                        <?php if ($order['status'] === 'completed'): ?>
                            <!-- <button type="button" 
                                    class="w-full inline-flex items-center justify-center px-4 py-3 bg-meta-3/10 text-meta-3 border border-meta-3/20 font-medium rounded-xl hover:bg-meta-3/20 transition-colors duration-200">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                                </svg>
                                Leave Feedback
                            </button> -->
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Fullscreen QR Code Modal -->
<div id="fullscreenQRModal" class="relative z-50 hidden" aria-labelledby="fullscreen-qr-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-black bg-opacity-90 transition-opacity"></div>
    <div class="fixed inset-0 z-10 w-screen overflow-y-auto">
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative transform bg-white rounded-3xl shadow-2xl transition-all max-w-lg w-full">
                <!-- Close Button -->
                <button type="button" 
                        onclick="closeFullscreenQR()" 
                        class="absolute -top-4 -right-4 w-10 h-10 bg-white rounded-full shadow-lg flex items-center justify-center text-gray-400 hover:text-gray-500 z-10">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
                
                <!-- QR Code Content -->
                <div class="p-8 text-center">
                    <h3 class="title-section text-gray-900 mb-4" id="fullscreen-qr-title">Scan QR Code</h3>
                    
                    <!-- Large QR Code -->
                    <div class="relative bg-white p-6 rounded-2xl border-4 border-blue-600 mb-6">
                        <img id="fullscreenQRImage" 
                             src="<?= base_url('student/orders/view-qr/' . $order['id']) ?>" 
                             alt="QR Code for Order <?= $order['order_number'] ?>" 
                             class="qr-optimized w-full h-auto max-w-lg mx-auto">
                        
                        <!-- Scanning Animation Overlay -->
                        <div class="absolute inset-0 pointer-events-none">
                            <div class="scanning-line"></div>
                        </div>
                    </div>
                    
                    <!-- Order Info -->
                    <div class="text-center">
                        <p class="title-card text-gray-900">Order #<?= $order['order_number'] ?></p>
                        <p class="text-small text-gray-600 mt-1"><?= $order['formatted_total'] ?></p>
                        <p class="text-xs text-gray-600 mt-2">Hold steady for scanning</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Cancel Order Modal -->
<div id="cancelOrderModal" class="relative z-50 hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-black/60 backdrop-blur-sm transition-opacity"></div>
    <div class="fixed inset-0 z-10 w-screen overflow-y-auto">
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative transform overflow-hidden rounded-2xl bg-white shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-md">
                <!-- Close Button -->
                <button type="button" 
                        onclick="closeCancelModal()"
                        class="absolute top-4 right-4 text-bodydark hover:text-black transition-colors z-10">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
                
                <!-- Modal Content -->
                <div class="px-6 py-8 sm:px-8">
                    <!-- Icon -->
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-meta-1/10 to-red-100 mb-6">
                        <svg class="h-8 w-8 text-meta-1" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                        </svg>
                    </div>
                    
                    <!-- Title and Description -->
                    <div class="text-center mb-8">
                        <h3 class="text-title-lg font-bold text-black mb-3" id="modal-title">
                            Cancel Order?
                        </h3>
                        <p class="text-bodydark text-base leading-relaxed">
                            Are you sure you want to cancel order <span class="font-semibold text-black">#<?= $order['order_number'] ?></span>?
                        </p>
                        <p class="text-sm text-bodydark mt-2">
                            This action cannot be undone.
                        </p>
                    </div>
                    
                    <!-- Warning Box -->
                    <div class="bg-meta-1/5 border border-meta-1/20 rounded-xl p-4 mb-6">
                        <div class="flex items-start">
                            <svg class="w-5 h-5 text-meta-1 mr-3 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                            </svg>
                            <div class="text-sm text-meta-1">
                                <p class="font-semibold mb-1">Please Note:</p>
                                <p>Once cancelled, you'll need to place a new order if you change your mind.</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="flex flex-col-reverse sm:flex-row gap-3">
                        <button type="button" 
                                id="closeCancelBtn"
                                onclick="closeCancelModal()"
                                class="flex-1 px-6 py-3 bg-white text-black border-2 border-stroke font-semibold rounded-xl hover:bg-gray-2 hover:border-bodydark transition-all duration-200">
                            Keep Order
                        </button>
                        <button type="button" 
                                id="confirmCancelBtn"
                                onclick="confirmCancelOrder()"
                                class="flex-1 px-6 py-3 bg-gradient-to-r from-meta-1 to-red-600 text-white font-semibold rounded-xl hover:from-meta-1/90 hover:to-red-600/90 shadow-lg hover:shadow-xl transition-all duration-200">
                            Cancel Order
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
// === BULLETPROOF CANCEL ORDER SYSTEM ===
console.log('🚀 Loading cancel order system...');

// Define all functions globally first
window.openCancelModal = function() {
    console.log('✅ openCancelModal called');
    const modal = document.getElementById('cancelOrderModal');
    if (modal) {
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        console.log('✅ Modal opened successfully');
    } else {
        console.error('❌ Modal not found');
        alert('Modal not found - please refresh page');
    }
};

window.closeCancelModal = function() {
    console.log('✅ closeCancelModal called');
    const modal = document.getElementById('cancelOrderModal');
    if (modal) {
        modal.classList.add('hidden');
        document.body.style.overflow = 'auto';
        console.log('✅ Modal closed');
    }
};

window.confirmCancelOrder = function() {
    console.log('✅ confirmCancelOrder called');
    
    // Prevent double submission
    const cancelButton = document.getElementById('confirmCancelBtn');
    if (cancelButton && cancelButton.disabled) {
        console.log('⚠️ Button already disabled - preventing double submission');
        return;
    }
    
    // Show loading and disable button
    if (cancelButton) {
        cancelButton.innerHTML = '<svg class="animate-spin h-5 w-5 mx-auto" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>';
        cancelButton.disabled = true;
    }
    
    // Also disable close button
    const closeButton = document.getElementById('closeCancelBtn');
    if (closeButton) {
        closeButton.disabled = true;
    }
    
    // Get order ID from URL
    const urlParts = window.location.pathname.split('/');
    const orderId = urlParts[urlParts.length - 1];
    
    console.log('📤 Making API call to cancel order:', orderId);
    
    // CSRF is disabled globally - no token needed
    console.log('📤 CSRF disabled - proceeding without token');
    
    // Prepare form data (no reason needed)
    const formData = new URLSearchParams();
    formData.append('reason', 'Cancelled by student'); // Default reason
    
    console.log('📤 Form data:', Object.fromEntries(formData));
    
    // Make API call (CSRF disabled globally)
    fetch(`<?= base_url('/student/orders/cancel/') ?>${orderId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
    })
    .then(response => {
        console.log('📥 Raw response status:', response.status, response.statusText);
        return response.json();
    })
    .then(result => {
        console.log('📥 API Response:', result);
        console.log('🔵 Response success field:', result.success, '(type:', typeof result.success, ')');
        console.log('🔵 Response message:', result.message);
        
        // Close modal first
        closeCancelModal();
        
        // Check if success is explicitly true
        if (result.success === true) {
            console.log('✅ Success condition met - showing success message');
            // Show success message with better styling
            const successDiv = document.createElement('div');
            successDiv.className = 'fixed top-4 right-4 bg-meta-3 text-white px-6 py-4 rounded-xl shadow-2xl z-50 flex items-center animate-fade-in';
            successDiv.innerHTML = `
                <svg class="w-5 h-5 mr-3" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                <span class="font-semibold">Order cancelled successfully</span>
            `;
            document.body.appendChild(successDiv);
            
            setTimeout(() => {
                successDiv.remove();
                window.location.href = '<?= base_url('/student/orders') ?>';
            }, 2000);
        } else {
            console.log('❌ Error condition met - showing error message');
            // Show error message with better styling
            const errorDiv = document.createElement('div');
            errorDiv.className = 'fixed top-4 right-4 bg-meta-1 text-white px-6 py-4 rounded-xl shadow-2xl z-50 flex items-center animate-fade-in';
            errorDiv.innerHTML = `
                <svg class="w-5 h-5 mr-3" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                </svg>
                <span class="font-semibold">${result.message || 'Failed to cancel order'}</span>
            `;
            document.body.appendChild(errorDiv);
            
            setTimeout(() => {
                errorDiv.remove();
            }, 4000);
            
            // Restore buttons if modal is still open
            if (cancelButton) {
                cancelButton.innerHTML = 'Cancel Order';
                cancelButton.disabled = false;
            }
            if (closeButton) {
                closeButton.disabled = false;
            }
        }
    })
    .catch(error => {
        console.error('❌ Error:', error);
        
        // Close modal
        closeCancelModal();
        
        // Show error message with better styling
        const errorDiv = document.createElement('div');
        errorDiv.className = 'fixed top-4 right-4 bg-meta-1 text-white px-6 py-4 rounded-xl shadow-2xl z-50 flex items-center animate-fade-in';
        errorDiv.innerHTML = `
            <svg class="w-5 h-5 mr-3" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
            </svg>
            <span class="font-semibold">Error: ${error.message || 'Network error occurred'}</span>
        `;
        document.body.appendChild(errorDiv);
        
        setTimeout(() => {
            errorDiv.remove();
        }, 4000);
        
        // Restore button if modal is still open
        if (cancelButton) {
            cancelButton.innerHTML = 'Cancel Order';
            cancelButton.disabled = false;
        }
    });
};

// QR Functions
window.printQR = function() {
    console.log('🖨️ printQR called');
    const qrImage = document.querySelector('img[alt*="QR Code"]');
    if (!qrImage) {
        alert('QR code not available');
        return;
    }
    
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <html>
            <head><title>Order QR Code</title></head>
            <body style="text-align: center; padding: 20px;">
                <h2>Order QR Code</h2>
                <p>Order #: <?= $order['order_number'] ?></p>
                <img src="${qrImage.src}" alt="QR Code" style="max-width: 300px;">
            </body>
        </html>
    `);
    printWindow.document.close();
    printWindow.print();
};

window.showFullscreenQR = function() {
    console.log('🖼️ showFullscreenQR called');
    const modal = document.getElementById('fullscreenQRModal');
    if (modal) {
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }
};

window.closeFullscreenQR = function() {
    console.log('❌ closeFullscreenQR called');
    const modal = document.getElementById('fullscreenQRModal');
    if (modal) {
        modal.classList.add('hidden');
        document.body.style.overflow = 'auto';
    }
};

console.log('✅ All functions defined globally');

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    console.log('🎯 DOM loaded - attaching event listeners');
    
    // Cancel Order Button
    const cancelOrderBtn = document.getElementById('cancelOrderBtn');
    if (cancelOrderBtn) {
        console.log('✅ Found cancel order button - attaching listener');
        cancelOrderBtn.addEventListener('click', function(e) {
            e.preventDefault();
            console.log('🔥 Cancel button clicked!');
            openCancelModal();
        });
    } else {
        console.log('ℹ️ Cancel order button not found (order may be cancelled or expired)');
    }
    
    // Modal Confirm Button
    const confirmBtn = document.getElementById('confirmCancelBtn');
    if (confirmBtn) {
        console.log('✅ Found confirm button - attaching listener');
        confirmBtn.addEventListener('click', function(e) {
            e.preventDefault();
            console.log('🔥 Confirm button clicked!');
            confirmCancelOrder();
        });
    }
    
    // Modal Close Button
    const closeBtn = document.getElementById('closeCancelBtn');
    if (closeBtn) {
        console.log('✅ Found close button - attaching listener');
        closeBtn.addEventListener('click', function(e) {
            e.preventDefault();
            console.log('🔥 Close button clicked!');
            closeCancelModal();
        });
    }
    
    // Modal click outside to close
    document.addEventListener('click', function(event) {
        const cancelModal = document.getElementById('cancelOrderModal');
        const qrModal = document.getElementById('fullscreenQRModal');
        
        if (event.target === cancelModal) {
            closeCancelModal();
        }
        if (event.target === qrModal) {
            closeFullscreenQR();
        }
    });
    
    // ESC key to close modals
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeCancelModal();
            closeFullscreenQR();
        }
    });
    
    console.log('🎉 All event listeners attached successfully!');
});
    
    // ========================
    // REAL-TIME ORDER STATUS POLLING
    // ========================
    let currentOrderStatus = '<?= $order['status'] ?>';
    let pollingInterval = null;
    
    // Function to check order status
    function checkOrderStatus() {
        const orderId = <?= $order['id'] ?>;
        
        fetch('<?= base_url('student/orders/status/') ?>' + orderId)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Check if status has changed
                    if (data.status !== currentOrderStatus) {
                        console.log(' Order status changed from', currentOrderStatus, 'to', data.status);
                        
                        // Show notification
                        const notification = document.createElement('div');
                        notification.className = 'fixed top-4 right-4 bg-green-500 text-white px-6 py-4 rounded-lg shadow-lg z-50 animate-fade-in';
                        notification.innerHTML = `
                            <div class="flex items-center gap-3">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <div>
                                    <div class="font-semibold">Order Status Updated!</div>
                                    <div class="text-sm">Status changed to: ${data.status}</div>
                                    <div class="text-xs mt-1">Refreshing page...</div>
                                </div>
                            </div>
                        `;
                        document.body.appendChild(notification);
                        
                        // Refresh page after 2 seconds to show updated status
                        setTimeout(() => {
                            location.reload();
                        }, 2000);
                        
                        // Stop polling since we're about to refresh
                        if (pollingInterval) {
                            clearInterval(pollingInterval);
                        }
                    }
                } else {
                    console.warn(' Order status check failed:', data.message);
                }
            })
            .catch(error => {
                console.error(' Error checking order status:', error);
            });
    }
    
    // Start polling every 3 seconds
    console.log(' Starting real-time order status polling (every 3 seconds)...');
    pollingInterval = setInterval(checkOrderStatus, 3000);
    
    // Stop polling when page is hidden (tab switch, minimize)
    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            console.log(' Page hidden - pausing polling');
            if (pollingInterval) {
                clearInterval(pollingInterval);
                pollingInterval = null;
            }
        } else {
            console.log(' Page visible - resuming polling');
            if (!pollingInterval) {
                pollingInterval = setInterval(checkOrderStatus, 3000);
            }
        }
    });
    
    // Clean up on page unload
    window.addEventListener('beforeunload', function() {
        if (pollingInterval) {
            clearInterval(pollingInterval);
        }
    });
    
    console.log(' Real-time polling system initialized');

console.log('🏁 Cancel order system loaded completely');
</script>
<?= $this->endSection() ?>
