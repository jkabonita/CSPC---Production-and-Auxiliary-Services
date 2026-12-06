<?= $this->extend('layouts/student/main_layout') ?>

<?= $this->section('title') ?>Checkout - PRODAXSYS<?= $this->endSection() ?>

<?= $this->section('content') ?>

<!-- Modern E-commerce Checkout Header -->
<div class="relative overflow-hidden bg-gradient-to-br from-white via-gray-50 to-blue-50 py-12 lg:py-16">
    <div class="absolute inset-0 bg-gradient-to-r from-primary/5 to-secondary/5"></div>
    <div class="relative max-w-280 mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Breadcrumb Navigation -->
        <nav class="flex mb-6" aria-label="Breadcrumb">
            <ol class="inline-flex items-center space-x-1 md:space-x-3">
                <li class="inline-flex items-center">
                    <a href="<?= base_url('student/dashboard') ?>" class="text-bodydark hover:text-primary transition-colors">
                        <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z"/>
                        </svg>
                        Dashboard
                    </a>
                </li>
                <?php if (!(isset($isBuyNow) && $isBuyNow)): ?>
                <li>
                    <div class="flex items-center">
                        <svg class="w-4 h-4 text-bodydark2" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/>
                        </svg>
                        <a href="<?= base_url('student/cart') ?>" class="ml-1 text-bodydark hover:text-primary transition-colors">Cart</a>
                    </div>
                </li>
                <?php endif; ?>
                <li>
                    <div class="flex items-center">
                        <svg class="w-4 h-4 text-bodydark2" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/>
                        </svg>
                        <span class="ml-1 text-bodydark font-medium">Checkout</span>
                    </div>
                </li>
            </ol>
        </nav>
        
        <!-- Header Content -->
        <div class="text-left">
            <h1 class="text-3xl md:text-4xl lg:text-5xl font-bold text-black mb-4">
                <?= isset($isBuyNow) && $isBuyNow ? '⚡ Quick' : '🛒 Secure' ?>
                <span class="bg-gradient-to-r from-primary to-secondary bg-clip-text text-transparent">
                    Checkout
                </span>
            </h1>
            <p class="text-bodydark text-lg max-w-2xl">
                Complete your order with campus pickup & secure payment
            </p>
        </div>
        
        <!-- Checkout Progress Indicator -->
        <div class="mt-8">
            <div class="flex items-center justify-center space-x-4 sm:space-x-8">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-gradient-to-r from-primary to-secondary rounded-full flex items-center justify-center text-white font-semibold text-sm">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                    <span class="ml-3 text-sm font-medium text-black">Cart Review</span>
                </div>
                <div class="flex-1 h-1 bg-gradient-to-r from-primary to-secondary rounded-full"></div>
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-gradient-to-r from-primary to-secondary rounded-full flex items-center justify-center text-white font-semibold text-sm animate-pulse">
                        2
                    </div>
                    <span class="ml-3 text-sm font-medium text-primary">Checkout</span>
                </div>
                <div class="flex-1 h-1 bg-stroke rounded-full"></div>
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-stroke rounded-full flex items-center justify-center text-bodydark font-semibold text-sm">
                        3
                    </div>
                    <span class="ml-3 text-sm font-medium text-bodydark">Confirmation</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced Checkout Content -->
<div class="max-w-280 px-4 py-8 sm:px-6 lg:px-8 lg:py-12 mx-auto">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Checkout Form Section -->
        <div class="lg:col-span-2 space-y-8">
            <form id="checkout-form" class="space-y-8">
                <?= csrf_field() ?>
                
                <?php if (isset($isBuyNow) && $isBuyNow && isset($buyNowProduct)): ?>
                    <input type="hidden" name="product_id" value="<?= $buyNowProduct['product_id'] ?>">
                    <input type="hidden" name="quantity" value="<?= $buyNowProduct['quantity'] ?>">
                <?php endif; ?>

                <!-- Customer Information Card -->
                <div class="bg-white border border-stroke/50 shadow-card rounded-2xl p-6 hover:shadow-6 transition-all duration-300">
                    <div class="flex items-center mb-6">
                        <div class="w-12 h-12 bg-gradient-to-br from-primary/10 to-secondary/10 rounded-2xl flex items-center justify-center border border-primary/20">
                            <svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <h2 class="text-xl font-bold text-black">Customer Information</h2>
                            <p class="text-sm text-bodydark">Please provide your contact details</p>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div class="space-y-2">
                            <label for="first_name" class="block text-sm font-semibold text-black">
                                First Name <span class="text-meta-1">*</span>
                            </label>
                            <input type="text" id="first_name" name="first_name" required
                                   value="<?= isset($student_profile['name']) ? explode(' ', $student_profile['name'])[0] : '' ?>"
                                   class="w-full px-4 py-3.5 border border-stroke rounded-xl text-sm bg-white text-black placeholder-bodydark focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all duration-200"
                                   placeholder="Enter your first name">
                        </div>
                        
                        <div class="space-y-2">
                            <label for="middle_name" class="block text-sm font-semibold text-black">
                                Middle Name
                                <span class="text-bodydark font-normal text-xs">(Optional)</span>
                            </label>
                            <input type="text" id="middle_name" name="middle_name"
                                   value="<?php 
                                       if (isset($student_profile['name'])) {
                                           $nameParts = explode(' ', $student_profile['name']);
                                           echo count($nameParts) > 2 ? $nameParts[1] : '';
                                       }
                                   ?>"
                                   class="w-full px-4 py-3.5 border border-stroke rounded-xl text-sm bg-white text-black placeholder-bodydark focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all duration-200"
                                   placeholder="Enter your middle name">
                        </div>
                        
                        <div class="space-y-2">
                            <label for="last_name" class="block text-sm font-semibold text-black">
                                Last Name <span class="text-meta-1">*</span>
                            </label>
                            <input type="text" id="last_name" name="last_name" required
                                   value="<?php 
                                       if (isset($student_profile['name']) && str_contains($student_profile['name'], ' ')) {
                                           $nameParts = explode(' ', $student_profile['name']);
                                           echo count($nameParts) > 2 ? end($nameParts) : substr($student_profile['name'], strpos($student_profile['name'], ' ') + 1);
                                       }
                                   ?>"
                                   class="w-full px-4 py-3.5 border border-stroke rounded-xl text-sm bg-white text-black placeholder-bodydark focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all duration-200"
                                   placeholder="Enter your last name">
                        </div>
                        
                        <div class="space-y-2">
                            <label for="email" class="block text-sm font-semibold text-black">
                                Email Address <span class="text-meta-1">*</span>
                            </label>
                            <input type="email" id="email" name="email" required
                                   value="<?= $student_email ?>"
                                   class="w-full px-4 py-3.5 border border-stroke rounded-xl text-sm bg-white text-black placeholder-bodydark focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all duration-200"
                                   placeholder="your.email@example.com">
                        </div>
                        
                        <div class="space-y-2">
                            <label for="phone" class="block text-sm font-semibold text-black">
                                Phone Number <span class="text-meta-1">*</span>
                            </label>
                            <input type="tel" id="phone" name="phone" required
                                   value="<?= $student_profile['phone'] ?? '' ?>"
                                   class="w-full px-4 py-3.5 border border-stroke rounded-xl text-sm bg-white text-black placeholder-bodydark focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all duration-200"
                                   placeholder="+63 912 345 6789">
                        </div>
                    </div>
                    
                    <div class="mt-6 space-y-2">
                        <label for="pickup_notes" class="block text-sm font-semibold text-black">
                            Special Instructions
                            <span class="text-bodydark font-normal">(Optional)</span>
                        </label>
                        <textarea id="pickup_notes" name="pickup_notes" rows="4"
                                  class="w-full px-4 py-3.5 border border-stroke rounded-xl text-sm bg-white text-black placeholder-bodydark focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all duration-200 resize-none"
                                  placeholder="Any special instructions for pickup or order preparation..."></textarea>
                    </div>
                </div>

                <!-- Payment Method Card -->
                <div class="bg-white border border-stroke/50 shadow-card rounded-2xl p-6 hover:shadow-6 transition-all duration-300">
                    <div class="flex items-center mb-6">
                        <div class="w-12 h-12 bg-gradient-to-br from-primary/10 to-secondary/10 rounded-2xl flex items-center justify-center border border-primary/20">
                            <svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <h2 class="text-xl font-bold text-black">Payment Method</h2>
                            <p class="text-sm text-bodydark">How would you like to pay?</p>
                        </div>
                    </div>
                    
                    <div class="bg-gradient-to-r from-meta-3/5 to-green-500/5 border border-meta-3/20 rounded-2xl p-6">
                        <div class="flex items-center">
                            <div class="w-14 h-14 bg-gradient-to-br from-meta-3/10 to-green-500/10 rounded-2xl flex items-center justify-center border border-meta-3/30">
                                <svg class="w-7 h-7 text-meta-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"/>
                                </svg>
                            </div>
                            <div class="ml-4 flex-1">
                                <h3 class="font-bold text-black text-lg mb-1">Cash on Pickup</h3>
                                <p class="text-sm text-bodydark mb-3">Pay when you collect your order at the Production and Auxiliary Services</p>
                                <div class="flex items-center space-x-4 text-xs">
                                    <div class="flex items-center text-meta-3">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        <span class="font-medium">Secure</span>
                                    </div>
                                    <div class="flex items-center text-meta-3">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                        </svg>
                                        <span class="font-medium">Fast</span>
                                    </div>
                                    <div class="flex items-center text-meta-3">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        <span class="font-medium">No waiting</span>
                                    </div>
                                </div>
                            </div>
                            <div class="w-8 h-8 bg-meta-3 rounded-full flex items-center justify-center">
                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pickup Information Card -->
                <div class="bg-white border border-stroke/50 shadow-card rounded-2xl p-6 hover:shadow-6 transition-all duration-300">
                    <div class="flex items-center mb-6">
                        <div class="w-12 h-12 bg-gradient-to-br from-primary/10 to-secondary/10 rounded-2xl flex items-center justify-center border border-primary/20">
                            <svg class="w-6 h-6 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <h2 class="text-xl font-bold text-black">Pickup Information</h2>
                            <p class="text-sm text-bodydark">Where and when to collect your order</p>
                        </div>
                    </div>
                    
                    <div class="bg-gradient-to-r from-primary/5 to-secondary/5 border border-primary/10 rounded-2xl p-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <h3 class="font-bold text-black mb-3 flex items-center">
                                    <svg class="w-5 h-5 text-primary mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-4m-5 0H9m0 0H5m6 0a2 2 0 100-4 2 2 0 000 4zm0 0a2 2 0 100 4 2 2 0 000-4z"/>
                                    </svg>
                                    Pickup Location
                                </h3>
                                <p class="font-semibold text-primary mb-1">Production and Auxiliary Services CSPC Main Campus</p>
                                <p class="text-sm text-bodydark mb-2">Main Campus, Second Floor</p>
                               
                            </div>
                            <div>
                                <h3 class="font-bold text-black mb-3 flex items-center">
                                    <svg class="w-5 h-5 text-primary mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    Pickup Hours
                                </h3>
                                <p class="font-semibold text-primary mb-1">Monday - Friday</p>
                                <p class="text-sm text-bodydark mb-2">8:00 AM - 5:00 PM</p>
                                <p class="text-xs text-bodydark">Except holidays</p>
                            </div>
                        </div>
                        <div class="mt-6 p-4 bg-white/50 rounded-xl border border-white/20">
                            <p class="text-sm text-bodydark flex items-start">
                                <svg class="w-5 h-5 text-primary mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <strong>Important:</strong> Please bring your QR code and valid student ID for order pickup verification.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex flex-col sm:flex-row gap-4">
                    <button type="button" onclick="goBack()" 
                            class="py-4 px-6 border border-stroke rounded-xl text-black font-semibold hover:bg-gray-2 hover:border-primary/30 focus:outline-none focus:bg-gray-2 transition-all duration-200 flex items-center justify-center">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        Back to <?= isset($isBuyNow) && $isBuyNow ? 'Products' : 'Cart' ?>
                    </button>
                    <button type="submit" id="place-order-btn"
                            class="flex-1 bg-gradient-to-r from-primary to-secondary text-white py-4 px-8 rounded-xl font-semibold hover:from-primary/90 hover:to-secondary/90 focus:outline-none shadow-4 hover:shadow-6 transition-all duration-200">
                        <span class="flex items-center justify-center">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m-.4-1H2m5.4 13a2 2 0 11-4 0 2 2 0 014 0zm10 0a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                            Place Order Now
                        </span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Order Summary Sidebar -->
        <div class="lg:col-span-1">
            <div class="bg-white border border-stroke/50 shadow-card rounded-2xl p-6 sticky top-6 hover:shadow-6 transition-all duration-300">
                <div class="flex items-center mb-6">
                    <div class="w-10 h-10 bg-gradient-to-br from-primary/10 to-secondary/10 rounded-2xl flex items-center justify-center border border-primary/20">
                        <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                    </div>
                    <h2 class="ml-3 text-lg font-bold text-black">Order Summary</h2>
                </div>
                
                <div id="order-items" class="space-y-4 mb-6">
                    <!-- Order items will be loaded here -->
                    <div class="animate-pulse">
                        <div class="flex items-center space-x-3">
                            <div class="w-12 h-12 bg-gray-2 rounded-xl"></div>
                            <div class="flex-1">
                                <div class="h-4 bg-gray-2 rounded mb-2"></div>
                                <div class="h-3 bg-gray-2 rounded w-3/4"></div>
                            </div>
                            <div class="h-4 w-16 bg-gray-2 rounded"></div>
                        </div>
                    </div>
                </div>
                
                <div class="border-t border-stroke/50 pt-6">
                    <div class="space-y-3 mb-6">
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-bodydark">Subtotal:</span>
                            <span class="font-medium text-black" id="order-subtotal">₱0.00</span>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-bodydark">Campus Pickup:</span>
                            <span class="font-medium text-meta-3">FREE</span>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-bodydark">Processing Fee:</span>
                            <span class="font-medium text-meta-3">₱0.00</span>
                        </div>
                    </div>
                    
                    <div class="bg-gradient-to-r from-primary/5 to-secondary/5 border border-primary/10 rounded-xl p-4 mb-6">
                        <div class="flex justify-between items-center">
                            <span class="text-lg font-bold text-black">Total:</span>
                            <span class="text-2xl font-bold text-primary" id="order-total">₱0.00</span>
                        </div>
                    </div>
                    
                    <div class="space-y-3 text-sm text-bodydark">
                        <div class="flex items-center">
                            <svg class="w-4 h-4 text-meta-3 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>Campus pickup available</span>
                        </div>
                        <div class="flex items-center">
                            <svg class="w-4 h-4 text-meta-3 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>Cash payment on pickup</span>
                        </div>
                        <div class="flex items-center">
                            <svg class="w-4 h-4 text-meta-3 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>QR code order verification</span>
                        </div>
                        <div class="flex items-center">
                            <svg class="w-4 h-4 text-meta-3 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>No additional fees</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Processing Modal -->
<div id="processing-modal" class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center">
    <div class="bg-white rounded-2xl p-8 max-w-sm mx-4 shadow-2xl">
        <div class="text-center">
            <div class="w-16 h-16 bg-gradient-to-r from-primary to-secondary rounded-2xl flex items-center justify-center mx-auto mb-6">
                <svg class="w-8 h-8 text-white animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
            </div>
            <h3 class="text-xl font-bold text-black mb-2">Processing Order</h3>
            <p class="text-bodydark">Please wait while we process your order and generate your QR code...</p>
        </div>
    </div>
</div>

<!-- Enhanced JavaScript for Modern Checkout -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    loadOrderSummary();
    setupFormValidation();
    
    document.getElementById('checkout-form').addEventListener('submit', handleCheckoutSubmit);
    
    console.log('🛒 Modern E-commerce Checkout initialized');
});

async function loadOrderSummary() {
    try {
        const isBuyNow = <?= isset($isBuyNow) && $isBuyNow ? 'true' : 'false' ?>;
        
        if (isBuyNow) {
            // Buy Now order summary
            const product = <?= isset($buyNowProduct) ? json_encode($buyNowProduct) : 'null' ?>;
            console.log('Buy Now Product Data:', product);
            if (product) {
                displayBuyNowSummary(product);
            } else {
                console.error('Buy Now product data not found');
                showErrorToast('Product information not available');
            }
        } else {
            // Cart order summary - USE SERVER-RENDERED DATA (already filtered by selected IDs)
            <?php if (isset($cartItems) && !empty($cartItems)): ?>
            // Use the filtered cart items from the controller (respects checkbox selection)
            const cartItemsFromServer = <?= json_encode($cartItems) ?>;
            console.log('[CHECKOUT] Using server-filtered cart items:', cartItemsFromServer.length, 'items');
            console.log('[CHECKOUT] Selected cart IDs from URL:', '<?= $selectedCartIds ?? "none" ?>');
            
            // Calculate total from filtered items
            let calculatedTotal = 0;
            cartItemsFromServer.forEach(item => {
                const basePrice = parseFloat(item.price) || 0;
                const variationPrice = parseFloat(item.variation_price_adjustment) || 0;
                const effectivePrice = variationPrice > 0 ? variationPrice : basePrice;
                const qty = parseInt(item.quantity) || 1;
                calculatedTotal += effectivePrice * qty;
            });
            
            console.log('[CHECKOUT] Calculated total from filtered items:', calculatedTotal);
            
            displayCartSummary({
                cart_items: cartItemsFromServer,
                items: cartItemsFromServer,
                total: calculatedTotal
            });
            <?php else: ?>
            // Fallback to API if no cart items from server (should not happen for cart checkout)
            console.warn('[CHECKOUT] No server cart items, falling back to API');
            const response = await fetch('<?= base_url('/api/cart') ?>', {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            if (response.ok) {
                const data = await response.json();
                if (data.success) {
                    displayCartSummary(data.data || data);
                }
            }
            <?php endif; ?>
        }
    } catch (error) {
        console.error('Error loading order summary:', error);
        showErrorToast('Failed to load order summary');
    }
}

function displayBuyNowSummary(product) {
    const itemsContainer = document.getElementById('order-items');
    const productData = product.product;
    const quantity = product.quantity;
    const variations = product.variations || [];
    let selectedVariations = product.selected_variations || [];
    let variationPriceAdjustment = parseFloat(product.variation_price_adjustment || 0);
    
    // CRITICAL FIX: Use available_stock from controller (variation-specific if applicable)
    // Fallback to base stock only if available_stock not provided
    const availableStock = product.available_stock !== undefined ? product.available_stock : productData.stock;
    
    // IMPORTANT: If product has NO variations, ignore any stale selected_variations data
    // This prevents showing variations from a previous product
    if (!Array.isArray(variations) || variations.length === 0) {
        console.log('⚠️ [CHECKOUT] Product has no variations, clearing any stale variation data');
        selectedVariations = [];
        variationPriceAdjustment = 0;
    } else {
        // Validate that selected variations belong to this product's variations
        if (Array.isArray(selectedVariations) && selectedVariations.length > 0) {
            // Get valid variation IDs - check both 'id' and 'variation_id' keys from variations array
            const validVariationIds = variations.map(v => {
                const id = v.id || v.variation_id;
                return parseInt(id);
            });
            
            console.log('🔍 [CHECKOUT] Valid variation IDs from product:', validVariationIds);
            console.log('🔍 [CHECKOUT] Selected variations to validate:', selectedVariations);
            
            const validatedVariations = selectedVariations.filter(selected => {
                const varId = parseInt(selected.variation_id);
                const isValid = validVariationIds.includes(varId);
                console.log(`🔍 [CHECKOUT] Checking variation_id ${varId}: ${isValid ? 'VALID' : 'INVALID'}`);
                return isValid;
            });
            
            if (validatedVariations.length !== selectedVariations.length) {
                console.log('⚠️ [CHECKOUT] Some selected variations filtered out. Before:', selectedVariations.length, 'After:', validatedVariations.length);
                selectedVariations = validatedVariations;
                
                // If no valid variations remain, clear the price adjustment
                if (selectedVariations.length === 0) {
                    console.log('⚠️ [CHECKOUT] No valid variations remain, resetting price adjustment to 0');
                    variationPriceAdjustment = 0;
                }
            } else {
                console.log('✅ [CHECKOUT] All selected variations are valid');
            }
        }
    }
    
    console.log('📊 [CHECKOUT] Buy Now Summary Data:', {
        product: productData.name,
        quantity,
        basePrice: productData.price,
        baseStock: productData.stock,
        availableStock: availableStock,
        isVariationStock: product.available_stock !== undefined,
        variations: variations.length,
        selectedVariations: selectedVariations.length,
        variationPriceAdjustment
    });
    
    // Calculate base price
    const basePrice = parseFloat(productData.price);
    
    // Use ABSOLUTE pricing logic: if variation_price_adjustment > 0, use it as the ABSOLUTE final price
    const finalPrice = variationPriceAdjustment > 0 ? variationPriceAdjustment : basePrice;
    const pricePerItem = finalPrice;
    const total = pricePerItem * quantity;
    
    console.log('💰 [CHECKOUT] Price Calculation:', {
        basePrice,
        variationPriceAdjustment,
        finalPrice,
        quantity,
        total
    });
    
    // Build variation display HTML - ONLY if product has valid variations AND selectedVariations match
    let variationHTML = '';
    if (variations.length > 0 && Array.isArray(selectedVariations) && selectedVariations.length > 0) {
        variationHTML = '<div class="mt-3 pt-3 border-t border-stroke/30 space-y-2">';
        
        selectedVariations.forEach(selected => {
            const optionName = selected.option_name || 'Selected';
            
            // Find the matching variation to get variation name
            const matchingVariation = variations.find(v => v.id == selected.variation_id);
            const variationName = matchingVariation ? (matchingVariation.variation_name || matchingVariation.name || 'Option') : 'Option';
            
            variationHTML += `
                <div class="flex justify-between items-center px-3 py-2 bg-gradient-to-r from-primary/5 to-secondary/5 rounded-lg border border-primary/10">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-primary flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span class="text-xs">
                            <span class="font-bold text-black">${escapeHtml(variationName)}:</span> 
                            <span class="font-semibold text-primary">${escapeHtml(optionName)}</span>
                        </span>
                    </div>
                    ${variationPriceAdjustment > 0 ? `
                        <span class="text-xs font-bold px-2 py-1 rounded-md bg-primary/10 text-primary">
                            ₱${variationPriceAdjustment.toFixed(2)}
                        </span>
                    ` : `<span class="text-xs text-bodydark2">Base price</span>`}
                </div>
            `;
        });
        
        variationHTML += '</div>';
    }
    
        // FIXED: Use image_url (full URL from API) or construct proper URL via product-image route
    const productImageUrl = productData.image_url || 
                           (productData.image ? `<?= base_url('product-image/') ?>${productData.image}` : '<?= base_url("images/branding/paxs-logo.png") ?>');
    
    itemsContainer.innerHTML = `
        <div class="p-4 bg-gradient-to-r from-gray-2 to-gray rounded-xl border border-stroke/30">
            <div class="flex items-center space-x-4">
                <div class="relative w-16 h-16 rounded-xl overflow-hidden bg-white border border-stroke/50 flex-shrink-0">
                    <img src="${productImageUrl}" 
                         alt="${escapeHtml(productData.name)}" 
                         class="w-full h-full object-cover"
                         onerror="this.src='<?= base_url("images/branding/paxs-logo.png") ?>'">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/10 to-transparent"></div>
                </div>
                <div class="flex-1 min-w-0">
                    <h3 class="font-semibold text-black text-sm mb-1">${escapeHtml(productData.name)}</h3>
                    <p class="text-xs text-bodydark">
                        Qty: <span class="font-medium">${quantity}</span> × 
                        <span class="font-medium">₱${pricePerItem.toFixed(2)}</span>
                        ${variationPriceAdjustment > 0 ? `
                            <span class="text-bodydark2 text-[10px]">
                                (Variation price)
                            </span>
                        ` : `
                            <span class="text-bodydark2 text-[10px]">
                                (Base price)
                            </span>
                        `}
                    </p>
                    <!-- Stock availability indicator -->
                    <p class="text-xs mt-1">
                        <span class="${availableStock > 5 ? 'text-meta-3' : (availableStock > 0 ? 'text-yellow-600' : 'text-meta-1')}">
                            <svg class="w-3 h-3 inline-block mr-1" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            ${availableStock} in stock${selectedVariations.length > 0 ? ' (variation)' : ''}
                        </span>
                    </p>
                </div>
                <span class="font-bold text-black flex-shrink-0">₱${total.toFixed(2)}</span>
            </div>
            ${variationHTML}
        </div>
    `;
    
    updateTotals(total);
}

// Helper function to escape HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function displayCartSummary(cartData) {
    const itemsContainer = document.getElementById('order-items');
    const items = cartData.cart_items || cartData.items || [];
    const total = cartData.total || 0;
    
    if (items.length === 0) {
        itemsContainer.innerHTML = `
            <div class="text-center py-8">
                <div class="w-16 h-16 bg-gradient-to-br from-primary/10 to-secondary/10 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4m-.4-1H2m5.4 13a2 2 0 11-4 0 2 2 0 014 0zm10 0a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </div>
                <p class="text-bodydark">Your cart is empty</p>
            </div>
        `;
        return;
    }
    
    itemsContainer.innerHTML = items.map(item => {
        // Parse variations if they exist
        let parsedVariations = null;
        if (item.parsed_variations) {
            try {
                parsedVariations = typeof item.parsed_variations === 'string' 
                    ? JSON.parse(item.parsed_variations) 
                    : item.parsed_variations;
            } catch (e) {
                console.error('Error parsing variations:', e);
            }
        }
        
        // Convert array format [{"variation_id":4,"option_id":12,"option_name":"Small"}] to object format
        if (Array.isArray(parsedVariations)) {
            const variationsObj = {};
            parsedVariations.forEach(v => {
                variationsObj[v.variation_id] = v.option_name;
            });
            parsedVariations = variationsObj;
        }
        
        // Calculate price with ABSOLUTE pricing logic
        const basePrice = parseFloat(item.price);
        const variationAdjustment = parseFloat(item.variation_price_adjustment || 0);
        // If variation_price_adjustment > 0, use it as ABSOLUTE price
        // Otherwise, use base price
        const effectivePrice = variationAdjustment > 0 ? variationAdjustment : basePrice;
        
        // Build variations HTML
        let variationsHTML = '';
        if (parsedVariations && typeof parsedVariations === 'object' && Object.keys(parsedVariations).length > 0) {
            variationsHTML = '<div class="mt-3 pt-3 border-t border-stroke/30 space-y-2">';
            
            // Display variations (simplified - just show option names)
            Object.entries(parsedVariations).forEach(([variationId, optionName]) => {
                // Capitalize option name
                const displayOptionName = typeof optionName === 'string' 
                    ? optionName.charAt(0).toUpperCase() + optionName.slice(1)
                    : optionName;
                
                variationsHTML += `
                    <div class="flex items-center gap-2 px-3 py-1.5 bg-gradient-to-r from-primary/5 to-secondary/5 rounded-md border border-primary/10">
                        <svg class="w-3 h-3 text-primary flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span class="text-xs font-semibold text-primary">${escapeHtml(displayOptionName)}</span>
                    </div>
                `;
            });
            variationsHTML += '</div>';
        }
        
                // FIXED: Use image_url (full URL from API) or construct proper URL via product-image route
        const itemImageUrl = item.image_url || 
                            (item.image ? `<?= base_url('product-image/') ?>${item.image}` : '<?= base_url("images/branding/paxs-logo.png") ?>');
        
        return `
            <div class="p-4 bg-gradient-to-r from-gray-2 to-gray rounded-xl border border-stroke/30">
                <div class="flex items-center space-x-4">
                    <div class="relative w-16 h-16 rounded-xl overflow-hidden bg-white border border-stroke/50 flex-shrink-0">
                        <img src="${itemImageUrl}" 
                             alt="${item.name}" 
                             class="w-full h-full object-cover"
                             onerror="this.src='<?= base_url("images/branding/paxs-logo.png") ?>'">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/10 to-transparent"></div>
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 class="font-semibold text-black text-sm mb-1">${item.name}</h3>
                        <p class="text-xs text-bodydark">
                            Qty: <span class="font-medium">${item.quantity}</span> × 
                            <span class="font-medium">₱${effectivePrice.toFixed(2)}</span>
                            ${variationAdjustment > 0 ? `
                                <span class="text-bodydark2 text-[10px]">
                                    (Variation price)
                                </span>
                            ` : `
                                <span class="text-bodydark2 text-[10px]">
                                    (Base price)
                                </span>
                            `}
                        </p>
                    </div>
                    <span class="font-bold text-black flex-shrink-0">₱${(effectivePrice * item.quantity).toFixed(2)}</span>
                </div>
                ${variationsHTML}
            </div>
        `;
    }).join('');
    
    updateTotals(total);
}

/**
 * Fetch and display proper variation names for old format cart items
 */
async function fetchAndDisplayVariations(productId, variationsObject, cartItemId) {
    try {
        // Fetch product details to get variation information
        const response = await fetch(`<?= base_url('api/products/') ?>${productId}`);
        if (!response.ok) throw new Error('Failed to fetch product details');
        
        const productData = await response.json();
        
        // Map variation IDs to names
        const variationMap = {};
        if (productData.data && productData.data.variations && Array.isArray(productData.data.variations)) {
            productData.data.variations.forEach(variation => {
                variationMap[`variation_${variation.id}`] = variation.variation_name || variation.name || 'Option';
            });
        }
        
        // Build the variations HTML with proper names
        let variationsHTML = '';
        
        Object.entries(variationsObject).forEach(([key, optionName]) => {
            // Get the proper variation name or use fallback
            const variationName = variationMap[key] || 'Option';
            
            // Capitalize option name
            const displayOptionName = typeof optionName === 'string' 
                ? optionName.charAt(0).toUpperCase() + optionName.slice(1)
                : optionName;
            
            variationsHTML += `
                <div class="flex items-center gap-2 px-3 py-1.5 bg-gradient-to-r from-primary/5 to-secondary/5 rounded-md border border-primary/10">
                    <svg class="w-3 h-3 text-primary flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span class="text-xs">
                        <span class="font-bold text-black">${escapeHtml(variationName)}:</span>
                        <span class="font-semibold text-primary">${escapeHtml(displayOptionName)}</span>
                    </span>
                </div>
            `;
        });
        
        // Find the cart item element and update its variations section
        const itemsContainer = document.getElementById('order-items');
        if (itemsContainer) {
            const itemCards = itemsContainer.querySelectorAll('.bg-gradient-to-r.from-gray-2');
            itemCards.forEach(card => {
                // Check if this card contains our cart item by looking for the product name or other identifier
                // Since we don't have a data attribute, we'll update all cards that have the loading placeholder
                const placeholder = card.querySelector('.animate-pulse');
                if (placeholder) {
                    const variationsContainer = placeholder.parentElement;
                    if (variationsContainer) {
                        variationsContainer.innerHTML = variationsHTML;
                    }
                }
            });
        }
        
    } catch (error) {
        console.error('Error fetching variation names:', error);
        // Keep the placeholder or fallback to "Option"
    }
}

function updateTotals(total) {
    const subtotal = parseFloat(total);
    document.getElementById('order-subtotal').textContent = `₱${subtotal.toFixed(2)}`;
    document.getElementById('order-total').textContent = `₱${subtotal.toFixed(2)}`;
}

function setupFormValidation() {
    const form = document.getElementById('checkout-form');
    const inputs = form.querySelectorAll('input[required], textarea[required]');
    
    inputs.forEach(input => {
        input.addEventListener('blur', validateField);
        input.addEventListener('input', clearFieldError);
    });
}

function validateField(event) {
    const field = event.target;
    const value = field.value.trim();
    let isValid = true;
    let errorMessage = '';
    
    // Remove existing error styling
    field.classList.remove('border-meta-1', 'focus:border-meta-1', 'focus:ring-meta-1/20');
    const existingError = field.parentNode.querySelector('.field-error');
    if (existingError) {
        existingError.remove();
    }
    
    // Validate based on field type
    switch(field.type) {
        case 'email':
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(value)) {
                isValid = false;
                errorMessage = 'Please enter a valid email address';
            }
            break;
        case 'tel':
            const phoneRegex = /^[\+]?[0-9\s\-\(\)]{10,15}$/;
            if (!phoneRegex.test(value)) {
                isValid = false;
                errorMessage = 'Please enter a valid phone number';
            }
            break;
        default:
            if (field.hasAttribute('required') && !value) {
                isValid = false;
                errorMessage = 'This field is required';
            } else if (value.length < 2) {
                isValid = false;
                errorMessage = 'Please enter at least 2 characters';
            }
    }
    
    if (!isValid) {
        field.classList.add('border-meta-1', 'focus:border-meta-1', 'focus:ring-meta-1/20');
        const errorDiv = document.createElement('div');
        errorDiv.className = 'field-error text-xs text-meta-1 mt-1';
        errorDiv.textContent = errorMessage;
        field.parentNode.appendChild(errorDiv);
    }
    
    return isValid;
}

function clearFieldError(event) {
    const field = event.target;
    field.classList.remove('border-meta-1', 'focus:border-meta-1', 'focus:ring-meta-1/20');
    const existingError = field.parentNode.querySelector('.field-error');
    if (existingError) {
        existingError.remove();
    }
}

async function handleCheckoutSubmit(event) {
    event.preventDefault();
    
    const form = event.target;
    const submitBtn = document.getElementById('place-order-btn');
    const originalContent = submitBtn.innerHTML;
    
    // Validate all required fields
    const requiredFields = form.querySelectorAll('input[required], textarea[required]');
    let isFormValid = true;
    
    requiredFields.forEach(field => {
        if (!validateField({ target: field })) {
            isFormValid = false;
        }
    });
    
    if (!isFormValid) {
        showErrorToast('Please fix the errors in the form before submitting');
        return;
    }
    
    try {
        // Show processing state
        submitBtn.disabled = true;
        submitBtn.innerHTML = `
            <span class="flex items-center justify-center">
                <svg class="w-5 h-5 mr-2 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                Processing Order...
            </span>
        `;
        document.getElementById('processing-modal').classList.remove('hidden');
        
        // Gather form data
        const formData = new FormData(form);
        console.log('🔍 [CHECKOUT-DEBUG] FormData entries:');
        for (let [key, value] of formData.entries()) {
            console.log(`  ${key}: ${value}`);
        }
        const data = Object.fromEntries(formData.entries());
        
        // Add selected cart IDs if this is a cart checkout (from checkbox selection)
        const selectedCartIds = <?= isset($selectedCartIds) && $selectedCartIds ? "'{$selectedCartIds}'" : 'null' ?>;
        if (selectedCartIds && !data.product_id) {
            data.selected_cart_ids = selectedCartIds;
            console.log('📦 [CHECKOUT] Selected cart IDs:', selectedCartIds);
        }
        
        console.log('🔍 [CHECKOUT-DEBUG] Final data object:', data);
        
        // Add variation data for buy now orders
        const isBuyNow = <?= isset($isBuyNow) && $isBuyNow ? 'true' : 'false' ?>;
        if (isBuyNow) {
            const product = <?= isset($buyNowProduct) ? json_encode($buyNowProduct) : 'null' ?>;
            if (product && product.selected_variations) {
                // Always send as JSON string for backend processing
                const variationsData = typeof product.selected_variations === 'string' 
                    ? product.selected_variations 
                    : JSON.stringify(product.selected_variations);
                data.variations = variationsData;
                console.log('📦 [CHECKOUT] Variation data being sent:', data.variations);
            }
        }
        
        // Submit order
        console.log('📤 [CHECKOUT] Submitting order data:', data);
        const response = await fetch('<?= base_url('student/checkout/process') ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': '<?= csrf_hash() ?>'
            },
            body: JSON.stringify(data)
        });
        
        console.log('📥 [CHECKOUT] Response status:', response.status);
        
        if (!response.ok) {
            const errorText = await response.text();
            console.error('❌ [CHECKOUT] HTTP Error:', response.status, errorText);
            throw new Error(`HTTP ${response.status}: ${errorText.substring(0, 100)}`);
        }
        
        const result = await response.json();
        console.log('📊 [CHECKOUT] Response data:', result);
        
        if (result.success) {
            // Success - show QR generation message and redirect to order view
            const message = result.data.qr_code ? 
                'Order placed successfully! QR code generated and ready for pickup.' : 
                'Order placed successfully! QR code will be available shortly.';
                
            showSuccessToast(message);
            
            // Show success modal with QR info if available
            if (result.data.qr_code) {
                showSuccessModal(result.data);
            }
            
            // Redirect to order view to see QR code
            setTimeout(() => {
                window.location.href = result.data.redirect_url;
            }, 2000);
        } else {
            throw new Error(result.message || 'Failed to place order');
        }
        
    } catch (error) {
        console.error('Checkout error:', error);
        
        // Hide processing modal
        document.getElementById('processing-modal').classList.add('hidden');
        
        // Reset button
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalContent;
        
        // Show error
        showErrorToast(error.message || 'An error occurred while placing your order');
    }
}

function goBack() {
    const isBuyNow = <?= isset($isBuyNow) && $isBuyNow ? 'true' : 'false' ?>;
    if (isBuyNow) {
        window.history.back();
    } else {
        window.location.href = '<?= base_url('student/cart') ?>';
    }
}

function showSuccessModal(orderData) {
    // Create and show a success modal with QR info
    const modal = document.createElement('div');
    modal.className = 'fixed inset-0 z-50 overflow-y-auto';
    modal.innerHTML = `
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div class="fixed inset-0 bg-black/50 backdrop-blur-sm transition-opacity"></div>
            <div class="relative transform overflow-hidden rounded-2xl bg-white px-6 pb-6 pt-8 text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-md sm:p-8">
                <div>
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-r from-meta-3/10 to-green-500/10 border border-meta-3/20">
                        <svg class="h-8 w-8 text-meta-3" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                    </div>
                    <div class="mt-4 text-center">
                        <h3 class="text-xl font-bold leading-6 text-black mb-2">Order Placed Successfully!</h3>
                        <div class="mt-3">
                            <p class="text-sm text-bodydark mb-4">
                                Order #${orderData.order_number} has been created with QR code for pickup verification.
                            </p>
                            <div class="p-4 bg-gradient-to-r from-meta-3/5 to-green-500/5 rounded-xl border border-meta-3/20">
                                <div class="flex items-center justify-center mb-2">
                                    <svg class="h-6 w-6 text-meta-3 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1v-2a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1z" />
                                    </svg>
                                    <span class="font-semibold text-meta-3">QR Code Generated</span>
                                </div>
                                <p class="text-xs text-meta-7">Ready for pickup verification at Production and Auxiliary Services CSPC Main Campus</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="mt-6">
                    <button type="button" onclick="this.closest('.fixed').remove()" 
                            class="inline-flex w-full justify-center rounded-xl bg-gradient-to-r from-primary to-secondary px-4 py-3 text-sm font-semibold text-white shadow-4 hover:from-primary/90 hover:to-secondary/90 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary transition-all duration-200">
                        View Order & QR Code
                    </button>
                </div>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    // Auto-remove modal after 4 seconds
    setTimeout(() => {
        if (modal && modal.parentNode) {
            modal.remove();
        }
    }, 4000);
}

// Toast notification functions (simplified for demo)
function showSuccessToast(message) {
    console.log('✅ Success:', message);
    // TODO: Implement actual toast notifications
}

function showErrorToast(message) {
    console.log('❌ Error:', message);
    // TODO: Implement actual toast notifications
}

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Escape to close modals
    if (e.key === 'Escape') {
        const modal = document.getElementById('processing-modal');
        if (!modal.classList.contains('hidden')) {
            e.preventDefault();
        }
    }
});

console.log('🎉 Modern E-commerce Checkout interface ready!');
</script>

<?= $this->endSection() ?>