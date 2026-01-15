<?php
// Data validation and sanitization to prevent "Array to string conversion" errors
if (!isset($order) || !is_array($order)) {
    $order = [];
}

// Ensure all scalar fields are actually scalar values, not arrays
$scalarFields = ['id', 'order_number', 'student_id', 'student_name', 'student_email', 
                 'student_id_number', 'pickup_location', 'status', 'total_amount', 
                 'created_at', 'updated_at', 'google_id', 'profile_photo', 'photo', 'google_photo'];

foreach ($scalarFields as $field) {
    if (isset($order[$field]) && is_array($order[$field])) {
        // If it's an array, try to get the first value or set to empty string
        $order[$field] = !empty($order[$field]) ? (string)reset($order[$field]) : '';
    }
    // Ensure field exists even if null
    if (!isset($order[$field])) {
        $order[$field] = '';
    }
}

// Ensure items is an array
if (!isset($order['items']) || !is_array($order['items'])) {
    $order['items'] = [];
}

// Set default pickup location if empty
if (empty($order['pickup_location'])) {
    $order['pickup_location'] = 'Student Center';
}
?>
<!-- QR Completion Modal - Properly Styled -->
<div class="modal fade" id="qrCompletionModal" tabindex="-1" data-order-id="<?= $order['id'] ?>">
    <div class="modal-dialog modal-lg" style="max-width: 900px;">
        <div class="modal-content" style="border-radius: 12px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
            <!-- Success Header with Green Background -->
            <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 20px; text-align: center;">
                <div style="font-size: 3rem; margin-bottom: 10px;">
                    <i class="mdi mdi-qrcode-scan"></i>
                </div>
                <h4 style="margin-bottom: 5px; color: white; font-weight: 700;">QR Code Scanned Successfully!</h4>
                <p style="margin-bottom: 0; color: rgba(255,255,255,0.95); font-size: 1.1rem;">Order <strong>#<?= esc($order['order_number']) ?></strong> is ready for completion</p>
            </div>

            <!-- Order Details -->
            <div class="modal-body" style="padding: 0;">
                <!-- Customer Info with Profile Photo -->
                <div style="padding: 20px; border-bottom: 1px solid #dee2e6;">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 style="color: #6c757d; margin-bottom: 15px; font-weight: 600;">Customer Information</h6>
                            <div class="d-flex align-items-center mb-3">
                                <?php
                                // Generate student photo URL using the proper photo helper
                                $studentPhotoUrl = '';
                                if (!empty($order['student_id'])) {
                                    try {
                                        // Prepare student data for the photo helper
                                        $studentData = [
                                            'id' => $order['student_id'],
                                            'name' => $order['student_name'] ?? '',
                                            'email' => $order['student_email'] ?? '',
                                            'google_id' => $order['google_id'] ?? null,
                                            'profile_photo' => $order['profile_photo'] ?? null,
                                            'photo' => $order['photo'] ?? null,
                                            'google_photo' => $order['google_photo'] ?? null,
                                            'student_email' => $order['student_email'] ?? '',
                                            'student_name' => $order['student_name'] ?? ''
                                        ];
                                        
                                        // Use the proper photo helper function with error handling
                                        if (function_exists('getStudentPhoto')) {
                                            $studentPhotoUrl = getStudentPhoto($studentData);
                                            // Ensure result is a string
                                            if (is_array($studentPhotoUrl)) {
                                                $studentPhotoUrl = '';
                                            }
                                        }
                                    } catch (\Exception $e) {
                                        // Silently fail and use fallback
                                        $studentPhotoUrl = '';
                                    }
                                }

                                // Generate initials for avatar fallback
                                $initials = 'U';
                                if (!empty($order['student_name'])) {
                                    $nameParts = explode(' ', trim($order['student_name']));
                                    if (count($nameParts) >= 2) {
                                        $initials = strtoupper(substr($nameParts[0], 0, 1) . substr(end($nameParts), 0, 1));
                                    } else {
                                        $initials = strtoupper(substr($order['student_name'], 0, 2));
                                    }
                                }
                                ?>
                                <?php if (!empty($studentPhotoUrl)): ?>
                                    <img src="<?= esc($studentPhotoUrl) ?>" 
                                         alt="<?= esc($order['student_name'] ?? 'Student') ?>" 
                                         style="width: 48px; height: 48px; object-fit: cover; border: 2px solid #dee2e6; border-radius: 50%; margin-right: 12px;">
                                <?php else: ?>
                                    <div style="background: #007bff; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 12px; width: 48px; height: 48px; font-size: 16px; font-weight: bold;">
                                        <?= $initials ?>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <h6 style="margin-bottom: 2px; color: #212529; font-weight: 600;"><?= esc($order['student_name']) ?></h6>
                                    <small style="color: #6c757d;"><?= esc($order['student_id_number']) ?></small>
                                </div>
                            </div>
                            <p style="margin-bottom: 0;"><strong>Email:</strong> <?= esc($order['student_email']) ?></p>
                        </div>
                        <div class="col-md-6">
                            <h6 style="color: #6c757d; margin-bottom: 10px; font-weight: 600;">Order Information</h6>
                            <p style="margin-bottom: 5px;"><strong>Order Date:</strong> <?= date('M j, Y g:i A', strtotime($order['created_at'])) ?></p>
                            <p style="margin-bottom: 5px;"><strong>Status:</strong> 
                                <span class="badge" style="background: #007bff; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px;">Ready</span>
                            </p>
                            <p style="margin-bottom: 0;"><strong>Pickup Location:</strong> <?= esc($order['pickup_location']) ?></p>
                        </div>
                    </div>
                </div>

                <!-- Order Items with Product Images and Checkboxes -->
                <div style="padding: 20px;">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 style="color: #6c757d; margin-bottom: 0; font-weight: 600;">
                            <i class="mdi mdi-format-list-checks me-2"></i>Verify & Adjust Order Items
                        </h6>
                        <small class="text-muted">Uncheck unavailable items or adjust quantities</small>
                    </div>
                    <div style="max-height: 400px; overflow-y: auto;" id="orderItemsList">
                        <?php 
                        $subtotal = 0; 
                        // Pre-calculate subtotal with variation-aware pricing
                        foreach ($order['items'] as $item) {
                            $itemPrice = $item['price']; // Default to base price
                            
                            // Check if item has variation price adjustment
                            if (isset($item['variation_price_adjustment']) && $item['variation_price_adjustment'] > 0) {
                                $itemPrice = $item['variation_price_adjustment'];
                            } elseif (isset($item['unit_price']) && $item['unit_price'] > 0) {
                                $itemPrice = $item['unit_price'];
                            } elseif (isset($item['adjusted_price']) && $item['adjusted_price'] > 0) {
                                $itemPrice = $item['adjusted_price'];
                            }
                            
                            $subtotal += ($item['quantity'] * $itemPrice);
                        }
                        ?>
                        <?php 
                        // Load ProductModel to get stock information
                        $productModel = new \App\Models\ProductModel();
                        ?>
                        <?php foreach ($order['items'] as $item): ?>
                            <?php
                            // Calculate display price for this item
                            $displayPrice = $item['price'];
                            if (isset($item['variation_price_adjustment']) && $item['variation_price_adjustment'] > 0) {
                                $displayPrice = $item['variation_price_adjustment'];
                            } elseif (isset($item['unit_price']) && $item['unit_price'] > 0) {
                                $displayPrice = $item['unit_price'];
                            } elseif (isset($item['adjusted_price']) && $item['adjusted_price'] > 0) {
                                $displayPrice = $item['adjusted_price'];
                            }
                            
                            // Calculate available stock for this product
                            $availableStock = 0;
                            try {
                                $product = $productModel->find($item['product_id']);
                                if ($product) {
                                    // Start with base product stock
                                    $availableStock = (int)$product['stock'];
                                    
                                    // Check if item has variations - if so, use variation stock instead of base stock
                                    if (!empty($item['selected_variations'])) {
                                        $variations = is_string($item['selected_variations']) 
                                            ? json_decode($item['selected_variations'], true) 
                                            : $item['selected_variations'];
                                        
                                        if (!empty($variations) && is_array($variations)) {
                                            // Get variation option IDs and find the variation stock
                                            $db = \Config\Database::connect();
                                            $builder = $db->table('product_variation_options');
                                            
                                            // For products with variations, use the VARIATION stock, not base stock
                                            // The stock_adjustment field represents the variation's available stock
                                            $variationStock = null;
                                            foreach ($variations as $variation) {
                                                if (isset($variation['option_id'])) {
                                                    $option = $builder->where('id', $variation['option_id'])->get()->getRowArray();
                                                    if ($option && isset($option['stock_adjustment'])) {
                                                        // Use the variation's stock_adjustment as the available stock
                                                        // If multiple variations, use the minimum (most restrictive)
                                                        $varStock = (int)$option['stock_adjustment'];
                                                        if ($variationStock === null || $varStock < $variationStock) {
                                                            $variationStock = $varStock;
                                                        }
                                                    }
                                                }
                                            }
                                            
                                            // If we found variation stock, use it instead of base stock
                                            if ($variationStock !== null) {
                                                $availableStock = $variationStock;
                                            }
                                        }
                                    }
                                }
                                // Ensure stock is not negative
                                $availableStock = max(0, $availableStock);
                            } catch (\Exception $e) {
                                // Log error but don't break the modal
                                log_message('error', 'Failed to get stock for product ' . $item['product_id'] . ': ' . $e->getMessage());
                                $availableStock = $item['quantity']; // Fallback to original quantity
                            }
                            ?>
                            <div class="order-item-row" 
                                 data-item-id="<?= $item['id'] ?>" 
                                 data-product-id="<?= $item['product_id'] ?>"
                                 data-price="<?= $displayPrice ?>" 
                                 data-original-qty="<?= $item['quantity'] ?>"
                                 data-selected-variations='<?= htmlspecialchars(!empty($item['selected_variations']) ? (is_string($item['selected_variations']) ? $item['selected_variations'] : json_encode($item['selected_variations'])) : '[]', ENT_QUOTES, 'UTF-8') ?>'
                                 style="margin-bottom: 12px; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; transition: all 0.3s ease; background: white;">
                                <div class="row align-items-center">
                                    <!-- Checkbox -->
                                    <div class="col-auto" style="padding-right: 8px;">
                                        <input type="checkbox" 
                                               class="item-checkbox form-check-input" 
                                               checked 
                                               data-item-id="<?= $item['id'] ?>"
                                               onchange="toggleItem(this)"
                                               style="width: 22px; height: 22px; cursor: pointer; margin-top: 15px;">
                                    </div>
                                    
                                    <!-- Product Image -->
                                    <div class="col-auto">
                                        <?php if (!empty($item['image_url'])): ?>
                                            <img src="<?= base_url('uploads/products/' . $item['image_url']) ?>" 
                                                 alt="<?= esc($item['product_name']) ?>"
                                                 style="width: 55px; height: 55px; object-fit: cover; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);"
                                                 onerror="this.src='<?= base_url('assets/images/productplaceholder.png') ?>'">
                                        <?php else: ?>
                                            <div style="background: #f8f9fa; border-radius: 8px; display: flex; align-items: center; justify-content: center; width: 55px; height: 55px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                                                <i class="mdi mdi-package-variant" style="font-size: 28px; color: #6c757d;"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Product Info -->
                                    <div class="col" style="min-width: 0;">
                                        <h6 style="margin-bottom: 4px; font-size: 14px; font-weight: 600; color: #212529;"><?= esc($item['product_name']) ?></h6>
                                        <?php 
                                        // Display variation information if available
                                        if (!empty($item['selected_variations'])): 
                                            if (is_string($item['selected_variations'])) {
                                                $variations = json_decode($item['selected_variations'], true);
                                            } elseif (is_array($item['selected_variations'])) {
                                                $variations = $item['selected_variations'];
                                            } else {
                                                $variations = [];
                                            }
                                            
                                            if (!empty($variations) && is_array($variations)):
                                                $isObjectArray = isset($variations[0]) && is_array($variations[0]);
                                        ?>
                                            <div style="margin-top: 4px; margin-bottom: 4px;">
                                                <?php if ($isObjectArray): ?>
                                                    <?php 
                                                    foreach ($variations as $variation): 
                                                        if (isset($variation['option_name'])):
                                                            $varLabel = $variation['variation_name'] ?? '';
                                                    ?>
                                                        <span style="background: #17a2b8; color: white; padding: 3px 8px; border-radius: 4px; font-size: 11px; display: inline-block; margin-right: 4px;">
                                                            <?php if ($varLabel): ?><?= esc($varLabel) ?>: <?php endif; ?>
                                                            <strong><?= esc($variation['option_name']) ?></strong>
                                                        </span>
                                                    <?php 
                                                        endif;
                                                    endforeach; 
                                                    ?>
                                                <?php else: ?>
                                                    <?php foreach ($variations as $variationName => $optionName): ?>
                                                        <span style="background: #17a2b8; color: white; padding: 3px 8px; border-radius: 4px; font-size: 11px; display: inline-block; margin-right: 4px;">
                                                            <?= esc($variationName) ?>: <strong><?= esc($optionName) ?></strong>
                                                        </span>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </div>
                                        <?php 
                                            endif;
                                        endif; 
                                        ?>
                                        <small style="color: #6c757d; font-weight: 500;">Unit Price: ₱<?= number_format($displayPrice, 2) ?></small>
                                    </div>
                                    
                                    <!-- Quantity Adjuster -->
                                    <div class="col-auto">
                                        <div class="d-flex flex-column align-items-center">
                                            <div class="d-flex align-items-center mb-1" style="gap: 4px;">
                                                <button type="button" 
                                                        class="btn btn-sm btn-outline-secondary qty-btn-minus" 
                                                        onclick="adjustQuantity(<?= $item['id'] ?>, -1)"
                                                        style="width: 30px; height: 30px; padding: 0; border-radius: 6px; display: flex; align-items: center; justify-content: center;">
                                                    <i class="mdi mdi-minus" style="font-size: 16px;"></i>
                                                </button>
                                                <input type="number" 
                                                       class="form-control form-control-sm text-center quantity-input" 
                                                       id="qty-<?= $item['id'] ?>"
                                                       data-item-id="<?= $item['id'] ?>"
                                                       value="<?= $item['quantity'] ?>" 
                                                       min="1" 
                                                       max="<?= $availableStock ?>"
                                                       data-original="<?= $item['quantity'] ?>"
                                                       data-available-stock="<?= $availableStock ?>"
                                                       onchange="updateQuantity(<?= $item['id'] ?>)"
                                                       style="width: 70px; font-weight: 700; font-size: 15px; border: 2px solid #dee2e6; border-radius: 6px;">
                                                <button type="button" 
                                                        class="btn btn-sm btn-outline-secondary qty-btn-plus" 
                                                        onclick="adjustQuantity(<?= $item['id'] ?>, 1)"
                                                        style="width: 30px; height: 30px; padding: 0; border-radius: 6px; display: flex; align-items: center; justify-content: center;">
                                                    <i class="mdi mdi-plus" style="font-size: 16px;"></i>
                                                </button>
                                            </div>
                                            <small class="text-muted" style="font-size: 10px;">Orig: <?= $item['quantity'] ?></small>
                                            <small class="text-info" style="font-size: 10px; display: block;">Stock: <?= $availableStock ?></small>
                                        </div>
                                    </div>
                                    
                                    <!-- Subtotal -->
                                    <div class="col-auto text-end">
                                        <strong class="item-subtotal" id="subtotal-<?= $item['id'] ?>" style="color: #28a745; font-size: 16px; font-weight: 700; display: block; min-width: 80px;">
                                            ₱<?= number_format($item['quantity'] * $displayPrice, 2) ?>
                                        </strong>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <!-- Total -->
                        <div style="margin-top: 20px; padding: 20px; background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); border-radius: 10px; border: 2px solid #28a745;">
                            <div class="row align-items-center">
                                <div class="col-6">
                                    <h5 style="margin-bottom: 0; color: #212529; font-weight: 700;">
                                        <i class="mdi mdi-calculator me-2"></i>Total Amount:
                                    </h5>
                                    <small class="text-muted" id="itemCount"><?= count($order['items']) ?> items selected</small>
                                </div>
                                <div class="col-6 text-end">
                                    <div>
                                        <small class="text-muted" style="text-decoration: line-through; display: block;" id="originalTotal">Original: ₱<?= number_format($order['total_amount'], 2) ?></small>
                                        <h4 style="margin-bottom: 0; color: #28a745; font-weight: 800; font-size: 24px;" id="adjustedTotal">
                                            ₱<?= number_format($order['total_amount'], 2) ?>
                                        </h4>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            
                <!-- Action Buttons -->
                <div class="modal-footer" style="padding: 20px; background: #f8f9fa; border-top: 2px solid #dee2e6; position: relative; z-index: 1050;">
                    <div class="w-100">
                        <!-- Add Product Button -->
                        <div class="mb-3">
                            <button type="button" 
                                    class="btn btn-success w-100" 
                                    onclick="openAddProductModal()"
                                    style="padding: 12px; font-weight: 600; border-radius: 8px; background: linear-gradient(135deg, #28a745 0%, #20c997 100%); border: none; box-shadow: 0 2px 8px rgba(40, 167, 69, 0.3);">
                                <i class="mdi mdi-plus-circle me-2"></i>Add More Products to This Order
                            </button>
                        </div>
                        <div class="row g-3">
                        <div class="col-md-4">
                            <button type="button" 
                                    class="btn btn-light w-100" 
                                    data-bs-dismiss="modal"
                                    style="padding: 14px; font-weight: 600; border-radius: 8px; border: 2px solid #dee2e6; cursor: pointer; pointer-events: auto;">
                                <i class="mdi mdi-close me-2"></i>Cancel
                            </button>
                        </div>
                        <div class="col-md-8">
                            <button type="button" 
                                    class="btn btn-primary w-100" 
                                    id="submitOrderToCashierBtn"
                                    onclick="console.log('Submit button clicked'); submitOrderToCashier()"
                                    style="padding: 14px; font-weight: 700; border-radius: 8px; background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); border: none; font-size: 1.1rem; box-shadow: 0 4px 12px rgba(0, 123, 255, 0.3); cursor: pointer; pointer-events: auto; position: relative; z-index: 1;">
                                <i class="mdi mdi-send me-2"></i>Submit Order to Cashier
                            </button>
                        </div>
                    </div>
                    <div class="mt-3 text-center">
                        <small style="color: #6c757d; font-size: 13px;">
                            <i class="mdi mdi-information me-1"></i>
                            Order will be sent to cashier for OR number entry and payment processing
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Payment Completed Modal - Shows after cashier inputs OR number -->
<div class="modal fade" id="paymentCompletedModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 500px;">
        <div class="modal-content" style="border-radius: 16px; overflow: hidden; border: none; box-shadow: 0 10px 40px rgba(0,0,0,0.15);">
            <!-- Success Header -->
            <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 30px 20px; text-align: center;">
                <div style="font-size: 4rem; margin-bottom: 15px; animation: bounceIn 0.6s;">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h3 style="margin-bottom: 10px; color: white; font-weight: 700;">Payment Completed!</h3>
                <p style="margin-bottom: 0; color: rgba(255,255,255,0.95); font-size: 1.1rem;">Order Successfully Processed</p>
            </div>

            <!-- Payment Details -->
            <div class="modal-body" style="padding: 30px;">
                <div class="text-center mb-4">
                    <div class="alert alert-success" style="border-left: 4px solid #28a745; background: #d4edda;">
                        <div class="d-flex align-items-center justify-content-center">
                            <i class="fas fa-receipt text-success me-3" style="font-size: 2rem;"></i>
                            <div>
                                <h5 class="mb-1"><strong>OR Number Recorded</strong></h5>
                                <p class="mb-0" id="completedORNumber" style="font-size: 1.3rem; font-weight: 700; color: #155724;">-</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row text-center mb-3">
                    <div class="col-6">
                        <div class="p-3 bg-light rounded">
                            <small class="text-muted d-block mb-1">Order Number</small>
                            <strong id="completedOrderNumber" style="font-size: 1.1rem;">-</strong>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 bg-light rounded">
                            <small class="text-muted d-block mb-1">Total Amount</small>
                            <strong id="completedAmount" class="text-success" style="font-size: 1.1rem;">₱0.00</strong>
                        </div>
                    </div>
                </div>

                <div class="p-3 bg-light rounded mb-3">
                    <small class="text-muted d-block mb-2"><i class="fas fa-user me-1"></i> Customer</small>
                    <strong id="completedCustomerName">-</strong>
                </div>

                <div class="p-3 bg-light rounded">
                    <small class="text-muted d-block mb-2"><i class="fas fa-clock me-1"></i> Completed At</small>
                    <strong id="completedTimestamp">-</strong>
                </div>
            </div>

            <!-- Footer -->
            <div class="modal-footer" style="padding: 20px; background: #f8f9fa; border-top: 1px solid #dee2e6;">
                <button type="button" class="btn btn-success w-100" data-bs-dismiss="modal" style="padding: 12px; font-weight: 600; border-radius: 8px;">
                    <i class="fas fa-check me-2"></i>Done
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Order Submitted Success Modal -->
<div class="modal fade" id="orderSubmittedModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 500px;">
        <div class="modal-content" style="border-radius: 16px; overflow: hidden; border: none; box-shadow: 0 10px 40px rgba(0,0,0,0.15);">
            <!-- Success Header -->
            <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 30px 20px; text-align: center;">
                <div style="font-size: 4rem; margin-bottom: 15px; animation: bounceIn 0.6s;">
                    <i class="mdi mdi-check-circle"></i>
                </div>
                <h3 style="margin-bottom: 10px; color: white; font-weight: 700;">Order Submitted Successfully!</h3>
                <p style="margin-bottom: 0; color: rgba(255,255,255,0.95); font-size: 1.1rem;">Sent to Cashier for OR Entry</p>
            </div>

            <!-- Details -->
            <div class="modal-body" style="padding: 30px;">
                <div class="text-center mb-4">
                    <div class="alert alert-success" style="border-left: 4px solid #28a745; background: #d4edda;">
                        <div class="d-flex align-items-center justify-content-center">
                            <i class="mdi mdi-cash-register text-success me-3" style="font-size: 2.5rem;"></i>
                            <div class="text-start">
                                <h5 class="mb-1"><strong>Awaiting OR Number Entry</strong></h5>
                                <p class="mb-0" style="font-size: 0.95rem; color: #155724;">Cashier will enter the OR number to complete this order</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row text-center mb-3">
                    <div class="col-12">
                        <div class="p-3 bg-light rounded mb-3">
                            <small class="text-muted d-block mb-1">Order Number</small>
                            <strong id="submittedOrderNumber" style="font-size: 1.3rem; color: #007bff;">-</strong>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 bg-light rounded">
                            <small class="text-muted d-block mb-1">Items</small>
                            <strong id="submittedItemCount" style="font-size: 1.1rem;">-</strong>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 bg-light rounded">
                            <small class="text-muted d-block mb-1">Total Amount</small>
                            <strong id="submittedAmount" class="text-success" style="font-size: 1.1rem;">₱0.00</strong>
                        </div>
                    </div>
                </div>

                <div class="p-3 rounded" style="background: #e7f3ff; border-left: 4px solid #007bff;">
                    <div class="d-flex align-items-start">
                        <i class="mdi mdi-information text-primary me-2" style="font-size: 1.5rem;"></i>
                        <div>
                            <strong class="text-primary d-block mb-1">Next Steps:</strong>
                            <small class="text-dark">
                                1. Order status changed to "Awaiting OR"<br>
                                2. Cashier will see this order in their queue<br>
                                3. Cashier enters OR number and confirms payment<br>
                                4. Order will be marked as completed
                            </small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="modal-footer" style="padding: 20px; background: #f8f9fa; border-top: 1px solid #dee2e6;">
                <button type="button" class="btn btn-primary w-100" data-bs-dismiss="modal" onclick="refreshOrdersTable()" style="padding: 12px; font-weight: 600; border-radius: 8px;">
                    <i class="mdi mdi-check me-2"></i>Done
                </button>
            </div>
        </div>
    </div>
</div>

<!-- OR Number Entry Modal -->
<div class="modal fade" id="orNumberEntryModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 500px;">
        <div class="modal-content" style="border-radius: 16px; overflow: hidden; border: none; box-shadow: 0 10px 40px rgba(0,0,0,0.15);">
            <!-- Header -->
            <div style="background: linear-gradient(135deg, #ffc107 0%, #ff9800 100%); color: white; padding: 25px 20px; text-align: center;">
                <div style="font-size: 3rem; margin-bottom: 10px;">
                    <i class="fas fa-receipt"></i>
                </div>
                <h4 style="margin-bottom: 5px; color: white; font-weight: 700;">Enter Official Receipt Number</h4>
                <p style="margin-bottom: 0; color: rgba(255,255,255,0.95);">Complete payment for this order</p>
            </div>

            <!-- Body -->
            <div class="modal-body" style="padding: 30px;">
                <div class="alert alert-info mb-4">
                    <h6 class="mb-2">Order Summary:</h6>
                    <div><strong>Order #:</strong> <span id="orModalOrderNumber">-</span></div>
                    <div><strong>Total Amount:</strong> <span id="orModalAmount" class="text-success">₱0.00</span></div>
                    <div id="orModalAdjustmentNote" class="mt-2" style="display: none;">
                        <span class="badge bg-warning text-dark">
                            <i class="fas fa-exclamation-triangle me-1"></i>
                            Order amount adjusted
                        </span>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="orNumberInput" class="form-label" style="font-weight: 600;">Official Receipt Number *</label>
                    <input type="text" 
                           class="form-control form-control-lg" 
                           id="orNumberInput" 
                           placeholder="Enter OR number"
                           style="border: 2px solid #dee2e6; border-radius: 8px; font-size: 1.1rem; font-weight: 600;">
                    <small class="text-muted">This will be recorded for accounting purposes</small>
                </div>
            </div>

            <!-- Footer -->
            <div class="modal-footer" style="padding: 20px; background: #f8f9fa; border-top: 1px solid #dee2e6;">
                <button type="button" class="btn btn-secondary" onclick="cancelOREntry()">
                    <i class="fas fa-times me-2"></i>Cancel
                </button>
                <button type="button" class="btn btn-success" onclick="submitORNumber()" style="min-width: 150px;">
                    <i class="fas fa-check me-2"></i>Complete Order
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Stock Validation Error Modal -->
<div class="modal fade" id="stockValidationErrorModal" tabindex="-1" style="z-index: 1070;">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 500px;">
        <div class="modal-content" style="border-radius: 16px; overflow: hidden; border: none; box-shadow: 0 10px 40px rgba(0,0,0,0.2);">
            <!-- Error Header -->
            <div style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white; padding: 25px 20px; text-align: center;">
                <div style="font-size: 3.5rem; margin-bottom: 10px;">
                    <i class="mdi mdi-alert-circle"></i>
                </div>
                <h4 style="margin-bottom: 5px; color: white; font-weight: 700;">STOCK VALIDATION FAILED</h4>
            </div>

            <!-- Body -->
            <div class="modal-body" style="padding: 25px;">
                <div id="stockValidationErrorList" style="max-height: 300px; overflow-y: auto;">
                    <!-- Error items will be inserted here -->
                </div>
                
                <div class="alert alert-warning mt-3 mb-0" style="border-left: 4px solid #ffc107;">
                    <div class="d-flex align-items-start">
                        <i class="mdi mdi-information text-warning me-2" style="font-size: 1.3rem; margin-top: 2px;"></i>
                        <div>
                            <strong>Stock levels have been updated.</strong><br>
                            <small>Please adjust quantities.</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="modal-footer" style="padding: 15px 20px; background: #f8f9fa; border-top: 1px solid #dee2e6;">
                <button type="button" class="btn btn-primary w-100" data-bs-dismiss="modal" style="padding: 12px; font-weight: 600; border-radius: 8px;">
                    <i class="mdi mdi-check me-2"></i>OK
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Add Product Selection Modal -->
<div class="modal fade" id="addProductModal" tabindex="-1" data-bs-backdrop="static" style="z-index: 1060;">
    <div class="modal-dialog modal-lg" style="max-width: 800px;">
        <div class="modal-content" style="border-radius: 12px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
            <!-- Header -->
            <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; padding: 20px; text-align: center;">
                <div style="font-size: 2.5rem; margin-bottom: 10px;">
                    <i class="mdi mdi-cart-plus"></i>
                </div>
                <h4 style="margin-bottom: 5px; color: white; font-weight: 700;">Add Product to Order</h4>
                <p style="margin-bottom: 0; color: rgba(255,255,255,0.95);">Select a product and quantity to add</p>
            </div>

            <!-- Body -->
            <div class="modal-body" style="padding: 20px; max-height: 500px; overflow-y: auto;">
                <!-- Loading State -->
                <div id="addProductLoading" class="text-center py-5">
                    <div class="spinner-border text-success" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2 text-muted">Loading available products...</p>
                </div>

                <!-- Products Grid -->
                <div id="productsGrid" class="row g-3" style="display: none;">
                    <!-- Products will be loaded here -->
                </div>

                <!-- No Products State -->
                <div id="noProductsState" class="text-center py-5" style="display: none;">
                    <i class="mdi mdi-package-variant-closed" style="font-size: 4rem; color: #6c757d;"></i>
                    <p class="mt-2 text-muted">No products available with stock</p>
                </div>

                <!-- Selected Product Details -->
                <div id="selectedProductDetails" class="mt-4" style="display: none;">
                    <hr>
                    <h6 class="text-muted mb-3"><i class="mdi mdi-check-circle text-success me-2"></i>Selected Product</h6>
                    <div class="card" style="border: 2px solid #28a745; border-radius: 10px;">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-auto">
                                    <img id="selectedProductImage" src="" alt="Product" style="width: 80px; height: 80px; object-fit: cover; border-radius: 8px;">
                                </div>
                                <div class="col">
                                    <h5 id="selectedProductName" class="mb-1" style="font-weight: 600;">Product Name</h5>
                                    <p id="selectedProductPrice" class="mb-0 text-success" style="font-weight: 700;">₱0.00</p>
                                    <small id="selectedProductStock" class="text-muted">Stock: 0</small>
                                </div>
                                <div class="col-auto">
                                    <!-- Variations Container -->
                                    <div id="productVariationsContainer" style="display: none;">
                                        <!-- Variations will be loaded here -->
                                    </div>
                                    
                                    <!-- Quantity Selector -->
                                    <div class="d-flex align-items-center mt-2">
                                        <label class="me-2" style="font-weight: 600;">Qty:</label>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="adjustAddProductQty(-1)" style="width: 36px; height: 36px; padding: 0;">
                                            <i class="mdi mdi-minus"></i>
                                        </button>
                                        <input type="number" id="addProductQty" value="1" min="1" max="1" 
                                               class="form-control form-control-sm text-center mx-2" 
                                               style="width: 90px; height: 36px; font-weight: 700; font-size: 16px;" onchange="validateAddProductQty()">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="adjustAddProductQty(1)" style="width: 36px; height: 36px; padding: 0;">
                                            <i class="mdi mdi-plus"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <!-- Subtotal -->
                            <div class="mt-3 p-2 bg-light rounded d-flex justify-content-between align-items-center">
                                <span style="font-weight: 600;">Subtotal:</span>
                                <span id="addProductSubtotal" class="text-success" style="font-weight: 700; font-size: 1.2rem;">₱0.00</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="modal-footer" style="padding: 20px; background: #f8f9fa; border-top: 1px solid #dee2e6;">
                <button type="button" class="btn btn-secondary" onclick="closeAddProductModal()">
                    <i class="mdi mdi-arrow-left me-2"></i>Back to Order
                </button>
                <button type="button" class="btn btn-success" id="confirmAddProductBtn" onclick="confirmAddProduct()" disabled style="min-width: 150px;">
                    <i class="mdi mdi-plus me-2"></i>Add to Order
                </button>
            </div>
        </div>
    </div>
</div>

<style>
/* Add Product Modal Styles */
.product-card {
    cursor: pointer;
    transition: all 0.2s ease;
    border: 2px solid transparent;
}

.product-card:hover {
    border-color: #28a745;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.product-card.selected {
    border-color: #28a745;
    background: #d4edda;
}

.product-card.out-of-stock {
    opacity: 0.5;
    cursor: not-allowed;
}

.product-card.out-of-stock:hover {
    border-color: transparent;
    transform: none;
}

.variation-option {
    cursor: pointer;
    transition: all 0.2s ease;
}

.variation-option:hover {
    background: #e9ecef;
}

.variation-option.selected {
    background: #d4edda;
    border-color: #28a745;
}

.variation-option.out-of-stock {
    opacity: 0.5;
    cursor: not-allowed;
}

@keyframes bounceIn {
    0% { transform: scale(0); opacity: 0; }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); opacity: 1; }
}

@keyframes pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.05); }
}

/* Responsive Modal Styles */
@media (max-width: 768px) {
    .modal-dialog {
        margin: 0.5rem;
        max-width: calc(100% - 1rem) !important;
    }
    
    #qrCompletionModal .modal-body {
        padding: 15px !important;
    }
    
    #paymentCompletedModal .modal-body {
        padding: 20px !important;
    }
    
    .modal-content {
        border-radius: 12px !important;
    }
}

@media (max-width: 576px) {
    #qrCompletionModal h4,
    #paymentCompletedModal h3 {
        font-size: 1.25rem !important;
    }
    
    #completedORNumber {
        font-size: 1.1rem !important;
    }
    
    .modal-dialog {
        margin: 0.25rem;
        max-width: calc(100% - 0.5rem) !important;
    }
}
</style>

<script>
// Complete order function that uses the existing updateOrderStatus endpoint
function completeOrderFromModal(orderId) {
    console.log('📦 [QR-COMPLETION] Completing order ID:', orderId);
    
    const btn = document.querySelector('[data-order-id="' + orderId + '"]');
    const originalText = btn ? btn.innerHTML : '';
    
    // Show loading state
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="mdi mdi-loading mdi-spin me-1"></i>Processing...';
    }
    
    // Use the existing updateOrderStatus endpoint
    fetch('<?= base_url("admin/orders/updateOrderStatus") ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            '<?= csrf_header() ?>': '<?= csrf_hash() ?>'
        },
        body: JSON.stringify({
            order_id: orderId,
            status: 'completed',
            send_notification: true
        })
    })
    .then(response => {
        console.log('📡 [QR-COMPLETION] Response status:', response.status);
        return response.json();
    })
    .then(data => {
        console.log('📦 [QR-COMPLETION] Response data:', data);
        
        if (data.success) {
            // Show success message using existing toast function
            if (typeof showToast === 'function') {
                showToast('Order completed successfully!', 'success');
            } else if (typeof showGlobalNotification === 'function') {
                showGlobalNotification('Order completed successfully!', 'success');
            } else {
                alert('Order completed successfully!');
            }
            
            // Close all modals
            const modals = document.querySelectorAll('#qrCompletionModal, #qrScannerModal, #manualEntryModal');
            modals.forEach(modal => {
                const modalInstance = bootstrap.Modal.getInstance(modal);
                if (modalInstance) {
                    modalInstance.hide();
                } else {
                    modal.style.display = 'none';
                }
            });
            
            // Force remove any remaining modal backdrops
            setTimeout(() => {
                const backdrops = document.querySelectorAll('.modal-backdrop');
                backdrops.forEach(backdrop => backdrop.remove());
                
                // Remove modal-open class from body
                document.body.classList.remove('modal-open');
                document.body.style.paddingRight = '';
                document.body.style.overflow = '';
            }, 300);
            
            // Refresh orders table if available
            if (window.ordersManagerInstance) {
                setTimeout(() => {
                    if (window.ordersManagerInstance.loadOrders) {
                        window.ordersManagerInstance.loadOrders();
                    }
                    if (window.ordersManagerInstance.loadStats) {
                        window.ordersManagerInstance.loadStats();
                    }
                    if (window.ordersManagerInstance.ordersTable) {
                        window.ordersManagerInstance.ordersTable.ajax.reload(null, false);
                    }
                }, 500);
            } else if (window.location.pathname.includes('/admin/orders')) {
                // Fallback: reload page if no manager available
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            }
        } else {
            // Show error message
            if (typeof showToast === 'function') {
                showToast(data.message || 'Failed to complete order', 'error');
            } else if (typeof showGlobalNotification === 'function') {
                showGlobalNotification(data.message || 'Failed to complete order', 'error');
            } else {
                alert(data.message || 'Failed to complete order');
            }
            
            // Reset button
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        }
    })
    .catch(error => {
        console.error('❌ [QR-COMPLETION] Network error:', error);
        
        // Show error message
        if (typeof showToast === 'function') {
            showToast('Network error occurred', 'error');
        } else if (typeof showGlobalNotification === 'function') {
            showGlobalNotification('Network error occurred', 'error');
        } else {
            alert('Network error occurred');
        }
        
        // Reset button
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    });
}

// ========================================
// REAL-TIME STOCK VALIDATION FUNCTION
// ========================================

// Validate stock levels in real-time before submission
window.validateStockBeforeSubmit = async function() {
    console.log('📡 [STOCK-VALIDATION] Starting real-time stock validation...');
    
    const productIds = [];
    const itemsToValidate = [];
    
    // Collect all products/variations to validate
    document.querySelectorAll('.order-item-row').forEach(row => {
        const checkbox = row.querySelector('.item-checkbox');
        if (checkbox && checkbox.checked) {
            const productId = row.dataset.productId;
            const qtyInput = row.querySelector('.quantity-input');
            const requestedQty = qtyInput ? parseInt(qtyInput.value) || 0 : 0;
            const variationsJson = row.dataset.selectedVariations || '[]';
            let variations = [];
            try {
                variations = JSON.parse(variationsJson);
            } catch (e) {
                variations = [];
            }
            
            itemsToValidate.push({
                product_id: productId,
                quantity: requestedQty,
                variations: variations
            });
            
            if (productId && !productIds.includes(productId)) {
                productIds.push(productId);
            }
        }
    });
    
    console.log('📡 [STOCK-VALIDATION] Items to validate:', itemsToValidate);
    
    if (productIds.length === 0) {
        return { valid: true, errors: [] };
    }
    
    try {
        // Fetch current stock levels from server (with aggregation)
        const response = await fetch('<?= base_url("api/products/validate-stock") ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                items: itemsToValidate
            })
        });
        
        const result = await response.json();
        console.log('📡 [STOCK-VALIDATION] Server response:', result);
        
        // Check the direct valid flag from server (includes aggregation logic)
        if (result.success && result.valid === false) {
            // Server says validation failed - return the errors
            console.warn('⚠️ [STOCK-VALIDATION] Server validation FAILED:', result.errors);
            return {
                valid: false,
                errors: result.errors || ['Stock validation failed']
            };
        }
        
        if (result.success && result.valid === true) {
            console.log('✅ [STOCK-VALIDATION] Server validation PASSED');
            return { valid: true, errors: [] };
        }
        
        // Fallback: Check individual items if valid flag not present
        if (result.success && (result.data || result.items)) {
            const stockData = result.data || result.items;
            const errors = [];
            
            stockData.forEach((stockInfo) => {
                if (!stockInfo.valid) {
                    const productName = stockInfo.product_name || 'Unknown Product';
                    const availableStock = parseInt(stockInfo.available_stock) || 0;
                    const requestedQty = parseInt(stockInfo.requested_qty) || 0;
                    
                    if (availableStock === 0) {
                        errors.push(`${productName}: Out of stock (tried to order ${requestedQty})`);
                    } else {
                        errors.push(`${productName}: Only ${availableStock} available, but ${requestedQty} requested (total across all order items)`);
                    }
                }
            });
            
            if (errors.length > 0) {
                return { valid: false, errors: errors };
            }
        }
        
        // Server returned success with no explicit validation result
        return { valid: true, errors: [] };
        
    } catch (error) {
        console.error('❌ [STOCK-VALIDATION] Network error:', error);
        // On network error, return valid=false to force a retry
        return { 
            valid: false, 
            errors: ['Network error - could not validate stock. Please try again.'] 
        };
    }
};

// ========================================
// ITEM ADJUSTMENT FUNCTIONS
// ========================================

// Submit Order to Cashier for OR Entry
window.submitOrderToCashier = async function() {
    console.log('🚀 submitOrderToCashier() function called');
    
    // Disable submit button immediately to prevent double-clicks
    const submitBtn = document.getElementById('submitOrderToCashierBtn');
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin me-2"></i>Validating Stock...';
    }
    
    try {
        // *** STEP 1: Re-fetch current stock levels from server before validating ***
        console.log('📡 [STOCK-VALIDATION] Fetching current stock levels from server...');
        const stockValidationResult = await validateStockBeforeSubmit();
        
        if (!stockValidationResult.valid) {
            // Stock changed - show styled error modal
            showStockValidationErrorModal(stockValidationResult.errors);
            
            // Re-enable button
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="mdi mdi-send me-2"></i>Submit Order to Cashier';
            }
            return;
        }
        
        // Update button text
        if (submitBtn) {
            submitBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin me-2"></i>Submitting...';
        }
        
        // *** STEP 2: Collect adjusted items data (existing + new) ***
        const adjustedItems = [];
        const newItems = []; // For newly added products
        let totalAmount = 0;
        let itemCount = 0;
        let stockErrors = [];
        
        document.querySelectorAll('.order-item-row').forEach(row => {
            const itemId = row.dataset.itemId;
            const isNewItem = row.dataset.isNew === 'true';
            const checkbox = row.querySelector('.item-checkbox');
            const qtyInput = row.querySelector('.quantity-input');
            const price = parseFloat(row.dataset.price) || 0;
            const currentQty = qtyInput ? parseInt(qtyInput.value) || 0 : 0;
            const availableStock = parseInt(qtyInput?.dataset.availableStock) || 0;
            const productName = row.querySelector('h6')?.textContent?.replace('NEW', '').trim() || 'Unknown Product';
            
            if (checkbox && checkbox.checked) {
                // *** CRITICAL: Validate quantity against available stock ***
                if (currentQty > availableStock) {
                    stockErrors.push(`${productName}: Requested ${currentQty}, but only ${availableStock} available`);
                }
                
                // Also validate quantity is at least 1
                if (currentQty < 1) {
                    stockErrors.push(`${productName}: Quantity must be at least 1`);
                }
                
                if (isNewItem) {
                    // This is a newly added product
                    const selectedVariations = row.dataset.selectedVariations ? JSON.parse(row.dataset.selectedVariations) : [];
                    newItems.push({
                        product_id: row.dataset.productId,
                        quantity: currentQty,
                        price: price,
                        selected_variations: selectedVariations,
                        available_stock: availableStock
                    });
                } else {
                    // This is an existing order item
                    adjustedItems.push({
                        item_id: itemId,
                        quantity: currentQty,
                        price: price,
                        product_id: row.dataset.productId,
                        available_stock: availableStock
                    });
                }
                
                totalAmount += (price * currentQty);
                itemCount++;
            }
        });
        
        console.log('📦 Adjusted items:', adjustedItems);
        console.log('🆕 New items:', newItems);
        console.log('💰 Total amount:', totalAmount);
        console.log('🔢 Item count:', itemCount);
        
        // *** CRITICAL: Block submission if any stock errors ***
        if (stockErrors.length > 0) {
            showStockValidationErrorModal(stockErrors);
            
            // Re-enable button
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="mdi mdi-send me-2"></i>Submit Order to Cashier';
            }
            return;
        }
        
        // Validate at least one item is selected
        if (itemCount === 0) {
            showToast('Please select at least one item to proceed.', 'warning');
            
            // Re-enable button
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="mdi mdi-send me-2"></i>Submit Order to Cashier';
            }
            return;
        }
    
        // Get order data from modal
        const modal = document.getElementById('qrCompletionModal');
        const orderId = modal ? modal.dataset.orderId : null;
        const orderNumberMatch = document.querySelector('#qrCompletionModal h4')?.textContent.match(/#(\w+)/);
        const orderNumber = orderNumberMatch ? orderNumberMatch[1] : '';
        
        if (!orderId) {
            showToast('Order ID not found. Please try again.', 'error');
            
            // Re-enable button
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="mdi mdi-send me-2"></i>Submit Order to Cashier';
            }
            return;
        }
        
        // Note: submitBtn already disabled at the start of function
        // Update order status to 'awaiting_or' with adjusted and new items
        const response = await fetch(`<?= base_url('admin/orders/update-status') ?>`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                order_id: orderId,
                status: 'awaiting_or',
                adjusted_items: adjustedItems,
                new_items: newItems, // Include newly added products
                total_amount: totalAmount
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            // First, properly hide the QR completion modal using Bootstrap API
            const qrModalEl = document.getElementById('qrCompletionModal');
            let qrModal = null;
            
            if (qrModalEl) {
                try {
                    qrModal = bootstrap.Modal.getInstance(qrModalEl);
                    if (qrModal) {
                        // Remove focus trap before hiding to prevent focus errors
                        qrModalEl.removeAttribute('tabindex');
                        qrModal.hide();
                    }
                } catch (e) {
                    console.warn('[QR-COMPLETION] Error hiding modal:', e);
                    // Fallback: manually hide
                    qrModalEl.classList.remove('show');
                    qrModalEl.style.display = 'none';
                }
            }
            
            // Wait for modal transition to complete before showing success modal
            setTimeout(() => {
                // Clean up any leftover backdrops from QR completion modal
                document.querySelectorAll('.modal-backdrop').forEach(backdrop => {
                    backdrop.remove();
                });
                
                // Remove modal-open class if no other modals are showing
                const visibleModals = document.querySelectorAll('.modal.show');
                if (visibleModals.length === 0) {
                    document.body.classList.remove('modal-open');
                    document.body.style.overflow = '';
                    document.body.style.paddingRight = '';
                }
                
                // Show success modal - with null checks
                const submittedOrderNumber = document.getElementById('submittedOrderNumber');
                const submittedItemCount = document.getElementById('submittedItemCount');
                const submittedAmount = document.getElementById('submittedAmount');
                
                if (submittedOrderNumber) submittedOrderNumber.textContent = orderNumber;
                if (submittedItemCount) submittedItemCount.textContent = `${itemCount} ${itemCount === 1 ? 'item' : 'items'}`;
                if (submittedAmount) submittedAmount.textContent = `₱${totalAmount.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
                
                const orderSubmittedModal = document.getElementById('orderSubmittedModal');
                if (orderSubmittedModal) {
                    try {
                        const successModal = new bootstrap.Modal(orderSubmittedModal);
                        successModal.show();
                    } catch (e) {
                        console.warn('[QR-COMPLETION] Error showing success modal:', e);
                        // Fallback: show toast and refresh
                        showToast('Order submitted to cashier successfully!', 'success');
                        setTimeout(() => {
                            if (typeof window.refreshOrdersTable === 'function') {
                                window.refreshOrdersTable();
                            } else {
                                location.reload();
                            }
                        }, 500);
                    }
                } else {
                    // Fallback: show toast and refresh
                    showToast('Order submitted to cashier successfully!', 'success');
                    setTimeout(() => {
                        if (typeof window.refreshOrdersTable === 'function') {
                            window.refreshOrdersTable();
                        } else {
                            location.reload();
                        }
                    }, 500);
                }
            }, 350); // Wait for modal hide animation
            
        } else {
            showToast(result.message || 'Failed to submit order. Please try again.', 'error');
            // Re-enable button
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="mdi mdi-send me-2"></i>Submit Order to Cashier';
            }
        }
        
    } catch (error) {
        console.error('Error submitting order to cashier:', error);
        showToast('An error occurred while submitting the order. Please try again.', 'error');
        
        // Re-enable button
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="mdi mdi-send me-2"></i>Submit Order to Cashier';
        }
    }
};

// Refresh orders table after submission
window.refreshOrdersTable = function() {
    if (typeof window.ordersManager !== 'undefined' && typeof window.ordersManager.refreshData === 'function') {
        window.ordersManager.refreshData();
    } else if (typeof window.loadTableData === 'function') {
        window.loadTableData();
    } else {
        location.reload();
    }
};

// ========================================

// Proceed to OR Entry with adjusted items
window.proceedToOREntry = function() {
    // Collect adjusted items data
    const adjustedItems = [];
    let totalAmount = 0;
    let hasChanges = false;
    
    document.querySelectorAll('.order-item-row').forEach(row => {
        const itemId = row.dataset.itemId;
        const checkbox = row.querySelector('.item-checkbox');
        const qtyInput = row.querySelector('.quantity-input');
        const price = parseFloat(row.dataset.price) || 0;
        const originalQty = parseInt(row.dataset.originalQty) || 0;
        const currentQty = qtyInput ? parseInt(qtyInput.value) || 0 : 0;
        
        const itemData = {
            item_id: itemId,
            checked: checkbox ? checkbox.checked : false,
            quantity: currentQty
        };
        
        adjustedItems.push(itemData);
        
        // Calculate total for checked items
        if (itemData.checked) {
            totalAmount += (price * currentQty);
        }
        
        // Check if there are changes
        if (!itemData.checked || currentQty !== originalQty) {
            hasChanges = true;
        }
    });
    
    // Get order data from modal
    const modal = document.getElementById('qrCompletionModal');
    const orderId = modal ? modal.dataset.orderId : null;
    const orderNumber = modal ? modal.querySelector('h4')?.textContent.match(/#(\w+)/)?.[1] : '';
    const originalTotal = parseFloat(document.getElementById('adjustedTotal')?.dataset.original || 0);
    
    // Store data for OR submission
    window.currentOrderData = {
        orderId: orderId,
        orderNumber: orderNumber,
        adjustedItems: adjustedItems,
        totalAmount: totalAmount,
        originalTotal: originalTotal,
        hasChanges: hasChanges
    };
    
    // Update OR modal with order info
    document.getElementById('orModalOrderNumber').textContent = orderNumber;
    document.getElementById('orModalAmount').textContent = `₱${totalAmount.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
    
    // Show adjustment note if amount changed
    const adjustmentNote = document.getElementById('orModalAdjustmentNote');
    if (hasChanges && Math.abs(totalAmount - originalTotal) > 0.01) {
        adjustmentNote.style.display = 'block';
    } else {
        adjustmentNote.style.display = 'none';
    }
    
    // Close QR modal and open OR modal
    const qrModal = bootstrap.Modal.getInstance(document.getElementById('qrCompletionModal'));
    if (qrModal) qrModal.hide();
    
    const orModal = new bootstrap.Modal(document.getElementById('orNumberEntryModal'));
    orModal.show();
    
    // Focus on OR input
    setTimeout(() => {
        document.getElementById('orNumberInput')?.focus();
    }, 500);
};

// Cancel OR entry and go back to item adjustment
window.cancelOREntry = function() {
    const orModal = bootstrap.Modal.getInstance(document.getElementById('orNumberEntryModal'));
    if (orModal) orModal.hide();
    
    const qrModal = new bootstrap.Modal(document.getElementById('qrCompletionModal'));
    qrModal.show();
};

// Submit OR number and complete order with adjustments
window.submitORNumber = function() {
    const orNumber = document.getElementById('orNumberInput')?.value.trim();
    
    if (!orNumber) {
        showToast('Please enter an OR number', 'warning');
        document.getElementById('orNumberInput')?.focus();
        return;
    }
    
    if (!window.currentOrderData) {
        showToast('Order data not found. Please try again.', 'error');
        return;
    }
    
    const button = event.target;
    const originalText = button.innerHTML;
    button.disabled = true;
    button.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
    
    // Prepare data
    const requestData = {
        order_id: window.currentOrderData.orderId,
        or_number: orNumber,
        adjusted_items: window.currentOrderData.adjustedItems
    };
    
    // Submit to server
    fetch('<?= base_url('cashier/complete-order-with-adjustments') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(requestData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Close OR modal
            const orModal = bootstrap.Modal.getInstance(document.getElementById('orNumberEntryModal'));
            if (orModal) orModal.hide();
            
            // Show payment completed modal
            showPaymentCompletedModal({
                or_number: data.or_number,
                order_number: data.order_number,
                amount: data.adjusted_total || window.currentOrderData.totalAmount,
                customer_name: 'Student', // Get from order data if available
                timestamp: new Date().toLocaleString('en-US', {
                    month: 'short',
                    day: 'numeric',
                    year: 'numeric',
                    hour: 'numeric',
                    minute: '2-digit',
                    hour12: true
                })
            });
            
            // Clear stored data
            window.currentOrderData = null;
            document.getElementById('orNumberInput').value = '';
            
            // Refresh page after delay
            setTimeout(() => {
                window.location.reload();
            }, 3000);
            
        } else {
            showToast(data.message || 'Failed to complete order', 'error');
            button.disabled = false;
            button.innerHTML = originalText;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Network error. Please try again.', 'error');
        button.disabled = false;
        button.innerHTML = originalText;
    });
};

// Show payment completed modal with data
window.showPaymentCompletedModal = function(data) {
    const completedORNumber = document.getElementById('completedORNumber');
    const completedOrderNumber = document.getElementById('completedOrderNumber');
    const completedAmount = document.getElementById('completedAmount');
    const completedCustomerName = document.getElementById('completedCustomerName');
    const completedTimestamp = document.getElementById('completedTimestamp');
    
    if (completedORNumber) completedORNumber.textContent = data.or_number;
    if (completedOrderNumber) completedOrderNumber.textContent = data.order_number;
    if (completedAmount) completedAmount.textContent = `₱${parseFloat(data.amount).toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
    if (completedCustomerName) completedCustomerName.textContent = data.customer_name || '-';
    if (completedTimestamp) completedTimestamp.textContent = data.timestamp;
    
    const paymentCompletedModal = document.getElementById('paymentCompletedModal');
    if (paymentCompletedModal) {
        const completedModal = new bootstrap.Modal(paymentCompletedModal);
        completedModal.show();
    } else {
        console.warn('Payment completed modal not found in DOM');
    }
};

// Toggle item checkbox (check/uncheck)
window.toggleItem = function(checkbox) {
    const itemId = checkbox.dataset.itemId;
    const itemRow = checkbox.closest('.order-item-row');
    
    if (!checkbox.checked) {
        // Item unchecked - mark as removed
        itemRow.style.opacity = '0.5';
        itemRow.style.background = '#f8d7da';
        itemRow.style.borderColor = '#dc3545';
        itemRow.querySelector('.quantity-input').disabled = true;
        itemRow.querySelectorAll('.qty-btn-minus, .qty-btn-plus').forEach(btn => btn.disabled = true);
    } else {
        // Item checked - restore normal state
        itemRow.style.opacity = '1';
        itemRow.style.background = 'white';
        itemRow.style.borderColor = '#e9ecef';
        itemRow.querySelector('.quantity-input').disabled = false;
        itemRow.querySelectorAll('.qty-btn-minus, .qty-btn-plus').forEach(btn => btn.disabled = false);
    }
    
    recalculateTotal();
};

// Adjust quantity using +/- buttons
window.adjustQuantity = function(itemId, delta) {
    const qtyInput = document.getElementById(`qty-${itemId}`);
    if (!qtyInput) return;
    
    const currentQty = parseInt(qtyInput.value) || 1;
    const availableStock = parseInt(qtyInput.dataset.availableStock) || currentQty;
    const newQty = currentQty + delta;
    
    // Validate: must be between 1 and available stock (not original quantity)
    if (newQty >= 1 && newQty <= availableStock) {
        qtyInput.value = newQty;
        updateQuantity(itemId);
    } else if (newQty > availableStock) {
        // Show toast when trying to exceed stock
        const productName = qtyInput.closest('.order-item-row')?.querySelector('h6')?.textContent || 'this item';
        showToast(`Cannot exceed available stock for ${productName}. Only ${availableStock} units available.`, 'warning');
    }
};

// Update quantity (called when input changes)
window.updateQuantity = function(itemId) {
    const qtyInput = document.getElementById(`qty-${itemId}`);
    if (!qtyInput) return;
    
    const quantity = parseInt(qtyInput.value) || 1;
    const availableStock = parseInt(qtyInput.dataset.availableStock) || quantity;
    
    // Validate: must be between 1 and available stock (not original quantity)
    if (quantity < 1) {
        qtyInput.value = 1;
        showToast('Quantity must be at least 1', 'warning');
    } else if (quantity > availableStock) {
        qtyInput.value = availableStock;
        const productName = qtyInput.closest('.order-item-row')?.querySelector('h6')?.textContent || 'this item';
        showToast(`Cannot exceed available stock for ${productName}. Maximum ${availableStock} units available. Quantity adjusted to ${availableStock}.`, 'warning');
    }
    
    // Update subtotal
    const itemRow = qtyInput.closest('.order-item-row');
    const price = parseFloat(itemRow.dataset.price) || 0;
    const newQuantity = parseInt(qtyInput.value) || 1;
    const subtotal = price * newQuantity;
    
    const subtotalElem = document.getElementById(`subtotal-${itemId}`);
    if (subtotalElem) {
        subtotalElem.textContent = `₱${subtotal.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
    }
    
    recalculateTotal();
};

// Remove item completely
window.removeItem = function(itemId) {
    const itemRow = document.querySelector(`.order-item-row[data-item-id="${itemId}"]`);
    if (!itemRow) return;
    
    // Item will be unchecked (visual indication of removal)
    // No confirmation needed as unchecking is easily reversible
    
    // Uncheck the checkbox (marks as removed)
    const checkbox = itemRow.querySelector('.item-checkbox');
    if (checkbox) {
        checkbox.checked = false;
        toggleItem(checkbox);
    }
};

// Recalculate total based on checked items and quantities
window.recalculateTotal = function() {
    let total = 0;
    let itemCount = 0;
    
    document.querySelectorAll('.order-item-row').forEach(row => {
        const checkbox = row.querySelector('.item-checkbox');
        if (checkbox && checkbox.checked) {
            const price = parseFloat(row.dataset.price) || 0;
            const qtyInput = row.querySelector('.quantity-input');
            const quantity = qtyInput ? parseInt(qtyInput.value) || 1 : 1;
            total += (price * quantity);
            itemCount++;
        }
    });
    
    // Update total display
    const adjustedTotalElem = document.getElementById('adjustedTotal');
    if (adjustedTotalElem) {
        adjustedTotalElem.textContent = `₱${total.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
        
        // Highlight if changed
        const originalTotal = parseFloat(adjustedTotalElem.dataset.original || total);
        if (Math.abs(total - originalTotal) > 0.01) {
            adjustedTotalElem.style.color = '#ff6b6b';
            adjustedTotalElem.style.animation = 'pulse 0.5s ease-in-out';
        } else {
            adjustedTotalElem.style.color = '#28a745';
        }
    }
    
    // Update item count
    const itemCountElem = document.getElementById('itemCount');
    if (itemCountElem) {
        const totalItems = document.querySelectorAll('.order-item-row').length;
        itemCountElem.textContent = `${itemCount} of ${totalItems} items selected`;
        
        if (itemCount < totalItems) {
            itemCountElem.style.color = '#ff6b6b';
            itemCountElem.style.fontWeight = '700';
        } else {
            itemCountElem.style.color = '#6c757d';
            itemCountElem.style.fontWeight = '400';
        }
    }
};

// Store original total on page load
document.addEventListener('DOMContentLoaded', function() {
    const adjustedTotalElem = document.getElementById('adjustedTotal');
    if (adjustedTotalElem && !adjustedTotalElem.dataset.original) {
        const totalText = adjustedTotalElem.textContent.replace(/[₱,]/g, '');
        adjustedTotalElem.dataset.original = parseFloat(totalText) || 0;
    }
});

// ========================================
// STOCK VALIDATION ERROR MODAL
// ========================================

window.showStockValidationErrorModal = function(errors) {
    console.log('🚨 [STOCK-ERROR] Showing stock validation error modal:', errors);
    
    // Build error list HTML
    let errorListHtml = '';
    errors.forEach(error => {
        errorListHtml += `
            <div class="d-flex align-items-start mb-3 p-3" style="background: #fff5f5; border-radius: 8px; border-left: 4px solid #dc3545;">
                <i class="mdi mdi-alert-octagon text-danger me-3" style="font-size: 1.5rem; margin-top: 2px;"></i>
                <div>
                    <strong style="color: #721c24;">${escapeHtml(error)}</strong>
                </div>
            </div>
        `;
    });
    
    // Insert errors into modal
    document.getElementById('stockValidationErrorList').innerHTML = errorListHtml;
    
    // Show the modal
    const modalEl = document.getElementById('stockValidationErrorModal');
    if (modalEl) {
        // Move to body if nested
        if (modalEl.parentElement !== document.body) {
            document.body.appendChild(modalEl);
        }
        
        try {
            if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                let modal = bootstrap.Modal.getInstance(modalEl);
                if (!modal) {
                    modal = new bootstrap.Modal(modalEl);
                }
                modal.show();
            } else if (typeof $ !== 'undefined' && $.fn.modal) {
                $(modalEl).modal('show');
            } else {
                // Fallback
                modalEl.classList.add('show');
                modalEl.style.display = 'block';
                document.body.classList.add('modal-open');
            }
        } catch (e) {
            console.error('Error showing stock validation modal:', e);
            // Ultimate fallback - use alert
            alert('❌ STOCK VALIDATION FAILED:\n\n' + errors.join('\n'));
        }
    } else {
        // Modal not found - use alert as fallback
        alert('❌ STOCK VALIDATION FAILED:\n\n' + errors.join('\n'));
    }
};

// Helper function to escape HTML
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Note: All functions are already defined as window.functionName above
// so they are globally accessible for onclick handlers

// ========================================
// ADD PRODUCT TO ORDER FUNCTIONS
// ========================================

let selectedProductData = null;
let selectedVariations = {};
let availableProducts = [];

// Open Add Product Modal
window.openAddProductModal = function() {
    console.log('🛒 [ADD-PRODUCT] Opening add product modal');
    
    // Reset state
    selectedProductData = null;
    selectedVariations = {};
    
    // Get the modal element - look for it anywhere in the document (including dynamically loaded content)
    let addProductModalEl = document.getElementById('addProductModal');
    
    // If not found by ID, try to find it within any completion modal container
    if (!addProductModalEl) {
        console.log('🔍 [ADD-PRODUCT] Modal not found by ID, searching in DOM...');
        const completionModals = document.querySelectorAll('[id*="Completion"], [id*="completion"]');
        completionModals.forEach(container => {
            const nested = container.querySelector('#addProductModal');
            if (nested) {
                addProductModalEl = nested;
                console.log('✅ [ADD-PRODUCT] Found modal nested in:', container.id);
            }
        });
    }
    
    // Still not found - it might be dynamically loaded, try document.body
    if (!addProductModalEl) {
        console.log('🔍 [ADD-PRODUCT] Searching entire document body...');
        addProductModalEl = document.body.querySelector('#addProductModal');
    }
    
    if (!addProductModalEl) {
        console.error('❌ [ADD-PRODUCT] Modal element not found anywhere in DOM');
        alert('Error: Add Product modal not found. Please refresh the page and try again.');
        return;
    }
    
    console.log('✅ [ADD-PRODUCT] Modal element found:', addProductModalEl.id);
    
    // IMPORTANT: Move the modal to document.body to ensure it renders correctly above other modals
    // This fixes the "nested modal" issue where Bootstrap can't properly show modals inside other modals
    if (addProductModalEl.parentElement.id !== 'body' && addProductModalEl.parentElement !== document.body) {
        console.log('📦 [ADD-PRODUCT] Moving modal to document.body for proper rendering');
        document.body.appendChild(addProductModalEl);
    }
    
    // Try Bootstrap 5 first, fall back to Bootstrap 4, then jQuery
    let addProductModal = null;
    
    try {
        // Check if bootstrap.Modal exists (Bootstrap 5)
        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            // Get existing instance or create new one
            addProductModal = bootstrap.Modal.getInstance(addProductModalEl);
            if (!addProductModal) {
                addProductModal = new bootstrap.Modal(addProductModalEl, {
                    backdrop: 'static',
                    keyboard: true
                });
            }
            addProductModal.show();
            console.log('✅ [ADD-PRODUCT] Modal opened via Bootstrap 5');
        } else {
            throw new Error('Bootstrap 5 Modal not available');
        }
    } catch (bs5Error) {
        console.warn('⚠️ [ADD-PRODUCT] Bootstrap 5 Modal failed:', bs5Error.message);
        
        try {
            // Try jQuery Bootstrap 4 method
            if (typeof $ !== 'undefined' && typeof $.fn.modal !== 'undefined') {
                $(addProductModalEl).modal({
                    backdrop: 'static',
                    keyboard: true,
                    show: true
                });
                console.log('✅ [ADD-PRODUCT] Modal opened via jQuery Bootstrap 4');
            } else {
                throw new Error('jQuery Modal not available');
            }
        } catch (bs4Error) {
            console.warn('⚠️ [ADD-PRODUCT] jQuery Bootstrap 4 Modal failed:', bs4Error.message);
            
            // Last resort: manually show modal
            addProductModalEl.classList.add('show');
            addProductModalEl.style.display = 'block';
            addProductModalEl.setAttribute('aria-hidden', 'false');
            addProductModalEl.setAttribute('aria-modal', 'true');
            addProductModalEl.setAttribute('role', 'dialog');
            document.body.classList.add('modal-open');
            
            // Add backdrop
            let backdrop = document.querySelector('.modal-backdrop.add-product-backdrop');
            if (!backdrop) {
                backdrop = document.createElement('div');
                backdrop.className = 'modal-backdrop fade show add-product-backdrop';
                backdrop.style.zIndex = '1055';
                document.body.appendChild(backdrop);
            }
            
            // Ensure modal is above the backdrop
            addProductModalEl.style.zIndex = '1056';
            
            console.log('✅ [ADD-PRODUCT] Modal opened via manual DOM manipulation');
        }
    }
    
    // Load products regardless of how modal was opened
    loadAvailableProducts();
};

// Close Add Product Modal
window.closeAddProductModal = function() {
    console.log('🛒 [ADD-PRODUCT] Closing add product modal');
    
    const addProductModalEl = document.getElementById('addProductModal');
    if (!addProductModalEl) {
        console.warn('⚠️ [ADD-PRODUCT] Modal element not found for closing');
        return;
    }
    
    let modalClosed = false;
    
    try {
        // Try Bootstrap 5 first
        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            const addProductModal = bootstrap.Modal.getInstance(addProductModalEl);
            if (addProductModal) {
                addProductModal.hide();
                console.log('✅ [ADD-PRODUCT] Modal closed via Bootstrap 5');
                modalClosed = true;
            }
        }
    } catch (e) {
        console.warn('⚠️ [ADD-PRODUCT] Bootstrap 5 close failed:', e.message);
    }
    
    if (!modalClosed) {
        try {
            // Try jQuery Bootstrap 4 method
            if (typeof $ !== 'undefined' && typeof $.fn.modal !== 'undefined') {
                $(addProductModalEl).modal('hide');
                console.log('✅ [ADD-PRODUCT] Modal closed via jQuery Bootstrap 4');
                modalClosed = true;
            }
        } catch (e) {
            console.warn('⚠️ [ADD-PRODUCT] jQuery Bootstrap 4 close failed:', e.message);
        }
    }
    
    if (!modalClosed) {
        // Fallback: manually hide modal
        addProductModalEl.classList.remove('show');
        addProductModalEl.style.display = 'none';
        addProductModalEl.setAttribute('aria-hidden', 'true');
        addProductModalEl.removeAttribute('aria-modal');
        addProductModalEl.removeAttribute('role');
        addProductModalEl.style.zIndex = '';
        console.log('✅ [ADD-PRODUCT] Modal closed via manual DOM manipulation');
    }
    
    // Always remove the add-product-specific backdrop
    const addProductBackdrop = document.querySelector('.modal-backdrop.add-product-backdrop');
    if (addProductBackdrop) {
        addProductBackdrop.remove();
        console.log('✅ [ADD-PRODUCT] Add product backdrop removed');
    }
    
    // Only remove modal-open if no other modals are visible
    const visibleModals = document.querySelectorAll('.modal.show');
    if (visibleModals.length === 0) {
        document.body.classList.remove('modal-open');
        document.body.style.paddingRight = '';
    }
    
    resetAddProductUI();
};

// Reset Add Product UI state
function resetAddProductUI() {
    document.getElementById('selectedProductDetails').style.display = 'none';
    document.getElementById('confirmAddProductBtn').disabled = true;
    selectedProductData = null;
    selectedVariations = {};
}

// Load available products from API
window.loadAvailableProducts = async function() {
    console.log('📦 [ADD-PRODUCT] Loading available products...');
    
    // Show loading
    document.getElementById('addProductLoading').style.display = 'block';
    document.getElementById('productsGrid').style.display = 'none';
    document.getElementById('noProductsState').style.display = 'none';
    
    try {
        const response = await fetch('<?= base_url("api/products") ?>', {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        
        const data = await response.json();
        console.log('📦 [ADD-PRODUCT] Products loaded:', data);
        
        if (data.success && data.data && data.data.length > 0) {
            availableProducts = data.data.filter(p => p.stock > 0 || hasVariationStock(p));
            
            if (availableProducts.length > 0) {
                renderProductsGrid(availableProducts);
                document.getElementById('productsGrid').style.display = 'flex';
            } else {
                document.getElementById('noProductsState').style.display = 'block';
            }
        } else {
            document.getElementById('noProductsState').style.display = 'block';
        }
    } catch (error) {
        console.error('❌ [ADD-PRODUCT] Error loading products:', error);
        document.getElementById('noProductsState').style.display = 'block';
    } finally {
        document.getElementById('addProductLoading').style.display = 'none';
    }
};

// Check if product has variation stock
function hasVariationStock(product) {
    if (!product.variations || product.variations.length === 0) return false;
    
    for (const variation of product.variations) {
        if (variation.options) {
            for (const option of variation.options) {
                if (option.stock_adjustment > 0) return true;
            }
        }
    }
    return false;
}

// Render products grid
function renderProductsGrid(products) {
    const grid = document.getElementById('productsGrid');
    grid.innerHTML = '';
    
    products.forEach(product => {
        const hasStock = product.stock > 0 || hasVariationStock(product);
        const imageUrl = product.image_url || product.image 
            ? (product.image_url || `<?= base_url('uploads/products/') ?>${product.image}`)
            : '<?= base_url("assets/images/productplaceholder.png") ?>';
        
        const card = document.createElement('div');
        card.className = 'col-md-4 col-sm-6';
        card.innerHTML = `
            <div class="card product-card h-100 ${!hasStock ? 'out-of-stock' : ''}" 
                 data-product-id="${product.id}" 
                 onclick="${hasStock ? `selectProduct(${product.id})` : ''}">
                <img src="${imageUrl}" class="card-img-top" alt="${product.name}" 
                     style="height: 120px; object-fit: cover;"
                     onerror="this.src='<?= base_url("assets/images/productplaceholder.png") ?>'">
                <div class="card-body p-2">
                    <h6 class="card-title mb-1" style="font-size: 13px; font-weight: 600;">${product.name}</h6>
                    <p class="card-text mb-1">
                        <span class="text-success fw-bold">₱${parseFloat(product.price).toFixed(2)}</span>
                    </p>
                    <small class="${hasStock ? 'text-muted' : 'text-danger'}">
                        ${hasStock ? `Stock: ${product.stock}${product.has_variations ? '+' : ''}` : 'Out of Stock'}
                    </small>
                    ${product.has_variations ? '<span class="badge bg-info ms-1" style="font-size: 9px;">Has Options</span>' : ''}
                </div>
            </div>
        `;
        grid.appendChild(card);
    });
}

// Calculate already used quantity for a product in the current order
window.getAlreadyUsedQuantity = function(productId, variationOptionId = null) {
    let usedQty = 0;
    
    document.querySelectorAll('.order-item-row').forEach(row => {
        const rowProductId = row.dataset.productId;
        const checkbox = row.querySelector('.item-checkbox');
        const qtyInput = row.querySelector('.quantity-input');
        
        // Only count if checkbox is checked and product matches
        if (checkbox && checkbox.checked && rowProductId == productId) {
            const rowQty = parseInt(qtyInput?.value) || 0;
            
            // If we're checking for a specific variation, only count matching variations
            if (variationOptionId) {
                const rowVariations = row.dataset.selectedVariations ? JSON.parse(row.dataset.selectedVariations) : [];
                const hasMatchingVariation = rowVariations.some(v => v.option_id == variationOptionId);
                if (hasMatchingVariation) {
                    usedQty += rowQty;
                }
            } else {
                // No variation specified, count all of this product
                usedQty += rowQty;
            }
        }
    });
    
    console.log(`📊 [ADD-PRODUCT] Already used for product ${productId}${variationOptionId ? ' (option ' + variationOptionId + ')' : ''}: ${usedQty}`);
    return usedQty;
};

// Select a product
window.selectProduct = async function(productId) {
    console.log('🎯 [ADD-PRODUCT] Selecting product:', productId);
    
    // Remove selection from other cards
    document.querySelectorAll('.product-card').forEach(card => card.classList.remove('selected'));
    
    // Select this card
    const selectedCard = document.querySelector(`.product-card[data-product-id="${productId}"]`);
    if (selectedCard) selectedCard.classList.add('selected');
    
    // Find product data
    const product = availableProducts.find(p => p.id == productId);
    if (!product) {
        console.error('❌ [ADD-PRODUCT] Product not found:', productId);
        return;
    }
    
    selectedProductData = product;
    selectedVariations = {};
    
    // Update selected product display
    const imageUrl = product.image_url || product.image 
        ? (product.image_url || `<?= base_url('uploads/products/') ?>${product.image}`)
        : '<?= base_url("assets/images/productplaceholder.png") ?>';
    
    document.getElementById('selectedProductImage').src = imageUrl;
    document.getElementById('selectedProductName').textContent = product.name;
    document.getElementById('selectedProductPrice').textContent = `₱${parseFloat(product.price).toFixed(2)}`;
    
    // For products WITH variations, don't show stock yet - wait for variation selection
    // For products WITHOUT variations, show the base stock minus already used
    const qtyInput = document.getElementById('addProductQty');
    
    if (product.has_variations && product.variations && product.variations.length > 0) {
        // Product has variations - show "Select variation" message
        document.getElementById('selectedProductStock').innerHTML = '<small class="text-info"><i class="mdi mdi-information"></i> Select a variation to see available stock</small>';
        qtyInput.value = 1;
        qtyInput.max = 1; // Will be updated when variation is selected
        qtyInput.disabled = true; // Disable until variation selected
    } else {
        // No variations - calculate remaining stock from base stock
        const alreadyUsed = getAlreadyUsedQuantity(productId);
        const remainingStock = Math.max(0, product.stock - alreadyUsed);
        
        if (alreadyUsed > 0) {
            document.getElementById('selectedProductStock').innerHTML = `Stock: ${remainingStock} <small class="text-warning">(${alreadyUsed} already in order)</small>`;
        } else {
            document.getElementById('selectedProductStock').textContent = `Stock: ${remainingStock}`;
        }
        
        qtyInput.value = remainingStock > 0 ? 1 : 0;
        qtyInput.max = remainingStock;
        qtyInput.disabled = false;
    }
    
    // Handle variations if product has them
    const variationsContainer = document.getElementById('productVariationsContainer');
    if (product.has_variations && product.variations && product.variations.length > 0) {
        variationsContainer.innerHTML = renderVariationsSelector(product.variations);
        variationsContainer.style.display = 'block';
        document.getElementById('confirmAddProductBtn').disabled = true; // Disable until variation selected
    } else {
        variationsContainer.style.display = 'none';
        document.getElementById('confirmAddProductBtn').disabled = false;
    }
    
    // Show selected product section
    document.getElementById('selectedProductDetails').style.display = 'block';
    
    // Update subtotal
    updateAddProductSubtotal();
};

// Render variations selector
function renderVariationsSelector(variations) {
    let html = '';
    
    variations.forEach(variation => {
        html += `
            <div class="mb-2">
                <label class="form-label mb-1" style="font-size: 12px; font-weight: 600;">
                    ${variation.variation_name}
                    ${variation.is_required ? '<span class="text-danger">*</span>' : ''}
                </label>
                <div class="d-flex flex-wrap gap-1">
        `;
        
        if (variation.options && variation.options.length > 0) {
            variation.options.forEach(option => {
                const hasStock = option.stock_adjustment > 0;
                const priceText = option.price_adjustment > 0 ? `₱${parseFloat(option.price_adjustment).toFixed(2)}` : '';
                
                html += `
                    <button type="button" 
                            class="btn btn-sm btn-outline-secondary variation-option ${!hasStock ? 'out-of-stock' : ''}" 
                            data-variation-id="${variation.id}"
                            data-option-id="${option.id}"
                            data-option-name="${option.option_name}"
                            data-price="${option.price_adjustment || 0}"
                            data-stock="${option.stock_adjustment || 0}"
                            onclick="${hasStock ? `selectVariationOption(${variation.id}, ${option.id}, '${option.option_name}', ${option.price_adjustment || 0}, ${option.stock_adjustment || 0})` : ''}"
                            ${!hasStock ? 'disabled' : ''}
                            style="font-size: 11px; padding: 4px 8px;">
                        ${option.option_name}
                        ${priceText ? `<br><small class="text-success">${priceText}</small>` : ''}
                        ${!hasStock ? '<br><small class="text-danger">No Stock</small>' : ''}
                    </button>
                `;
            });
        }
        
        html += `
                </div>
            </div>
        `;
    });
    
    return html;
}

// Select a variation option
window.selectVariationOption = function(variationId, optionId, optionName, priceAdjustment, stock) {
    console.log('🎛️ [ADD-PRODUCT] Selecting variation:', { variationId, optionId, optionName, priceAdjustment, stock });
    
    // Update UI - remove selection from siblings
    document.querySelectorAll(`[data-variation-id="${variationId}"]`).forEach(btn => {
        btn.classList.remove('selected', 'btn-success');
        btn.classList.add('btn-outline-secondary');
    });
    
    // Select this option
    const selectedBtn = document.querySelector(`[data-variation-id="${variationId}"][data-option-id="${optionId}"]`);
    if (selectedBtn) {
        selectedBtn.classList.remove('btn-outline-secondary');
        selectedBtn.classList.add('selected', 'btn-success');
    }
    
    // Calculate remaining stock for this specific variation option
    // stock parameter is the VARIATION's stock_adjustment (absolute value)
    const alreadyUsed = getAlreadyUsedQuantity(selectedProductData.id, optionId);
    const remainingStock = Math.max(0, stock - alreadyUsed);
    
    console.log(`📊 [ADD-PRODUCT] Variation stock: ${stock}, Already used: ${alreadyUsed}, Remaining: ${remainingStock}`);
    
    // Store selection with remaining stock
    selectedVariations[variationId] = {
        option_id: optionId,
        option_name: optionName,
        price_adjustment: priceAdjustment,
        stock: stock,
        remaining_stock: remainingStock
    };
    
    // Enable and update quantity input based on REMAINING variation stock
    const qtyInput = document.getElementById('addProductQty');
    qtyInput.disabled = false;
    qtyInput.max = remainingStock;
    qtyInput.value = remainingStock > 0 ? Math.min(parseInt(qtyInput.value) || 1, remainingStock) : 0;
    
    // Update price display if variation has price adjustment
    if (priceAdjustment > 0) {
        document.getElementById('selectedProductPrice').textContent = `₱${parseFloat(priceAdjustment).toFixed(2)}`;
    } else {
        document.getElementById('selectedProductPrice').textContent = `₱${parseFloat(selectedProductData.price).toFixed(2)}`;
    }
    
    // Update stock display with remaining info
    if (alreadyUsed > 0) {
        document.getElementById('selectedProductStock').innerHTML = `Stock: ${remainingStock} <small class="text-warning">(${alreadyUsed} already in order)</small>`;
    } else {
        document.getElementById('selectedProductStock').textContent = `Stock: ${remainingStock}`;
    }
    
    // Disable confirm button if no stock remaining
    if (remainingStock <= 0) {
        document.getElementById('confirmAddProductBtn').disabled = true;
        document.getElementById('selectedProductStock').innerHTML = `<span class="text-danger"><i class="mdi mdi-alert"></i> No stock available (all ${stock} already in order)</span>`;
    }
    
    // Check if all required variations are selected
    checkVariationRequirements();
    
    // Update subtotal
    updateAddProductSubtotal();
};

// Check if all required variations are selected
function checkVariationRequirements() {
    if (!selectedProductData || !selectedProductData.variations) {
        document.getElementById('confirmAddProductBtn').disabled = false;
        return;
    }
    
    const requiredVariations = selectedProductData.variations.filter(v => v.is_required);
    let allSelected = true;
    
    for (const variation of requiredVariations) {
        if (!selectedVariations[variation.id]) {
            allSelected = false;
            break;
        }
    }
    
    document.getElementById('confirmAddProductBtn').disabled = !allSelected;
}

// Adjust quantity for add product
window.adjustAddProductQty = function(delta) {
    const qtyInput = document.getElementById('addProductQty');
    const currentQty = parseInt(qtyInput.value) || 1;
    const maxQty = parseInt(qtyInput.max) || 1;
    const newQty = Math.max(1, Math.min(maxQty, currentQty + delta));
    
    qtyInput.value = newQty;
    updateAddProductSubtotal();
};

// Validate quantity input
window.validateAddProductQty = function() {
    const qtyInput = document.getElementById('addProductQty');
    const maxQty = parseInt(qtyInput.max) || 1;
    let qty = parseInt(qtyInput.value) || 1;
    
    if (qty < 1) qty = 1;
    if (qty > maxQty) qty = maxQty;
    
    qtyInput.value = qty;
    updateAddProductSubtotal();
};

// Update subtotal display
function updateAddProductSubtotal() {
    if (!selectedProductData) return;
    
    const qty = parseInt(document.getElementById('addProductQty').value) || 1;
    let price = parseFloat(selectedProductData.price);
    
    // Check if variation has price adjustment
    for (const varId in selectedVariations) {
        if (selectedVariations[varId].price_adjustment > 0) {
            price = selectedVariations[varId].price_adjustment;
            break;
        }
    }
    
    const subtotal = price * qty;
    document.getElementById('addProductSubtotal').textContent = `₱${subtotal.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
}

// Confirm and add product to order
window.confirmAddProduct = async function() {
    if (!selectedProductData || !selectedProductData.name) {
        showToast('Please select a product first.', 'warning');
        return;
    }
    
    const qtyInput = document.getElementById('addProductQty');
    if (!qtyInput) {
        showToast('Quantity input not found. Please try again.', 'error');
        return;
    }
    
    const qty = parseInt(qtyInput.value) || 1;
    const maxAllowed = parseInt(qtyInput.max) || 0;
    
    // Validate quantity doesn't exceed remaining stock
    if (qty > maxAllowed) {
        showStockValidationErrorModal([`Cannot add ${qty} units. Only ${maxAllowed} remaining in stock.`]);
        return;
    }
    
    if (qty <= 0 || maxAllowed <= 0) {
        showStockValidationErrorModal(['No stock available for this product/variation.']);
        return;
    }
    
    let price = parseFloat(selectedProductData.price) || 0;
    
    // Get variation price if selected
    for (const varId in selectedVariations) {
        if (selectedVariations[varId].price_adjustment > 0) {
            price = selectedVariations[varId].price_adjustment;
            break;
        }
    }
    
    console.log('✅ [ADD-PRODUCT] Confirming add product:', {
        product: selectedProductData,
        quantity: qty,
        price: price,
        variations: selectedVariations
    });
    
    // Prepare variation data
    const variationData = Object.keys(selectedVariations).map(varId => ({
        variation_id: parseInt(varId),
        option_id: selectedVariations[varId].option_id,
        option_name: selectedVariations[varId].option_name
    }));
    
    // Create new item row HTML
    const newItemId = 'new_' + Date.now(); // Temporary ID for new items
    const imageUrl = selectedProductData.image_url || selectedProductData.image 
        ? (selectedProductData.image_url || `<?= base_url('uploads/products/') ?>${selectedProductData.image}`)
        : '<?= base_url("assets/images/productplaceholder.png") ?>';
    
    const variationBadges = variationData.map(v => 
        `<span style="background: #17a2b8; color: white; padding: 3px 8px; border-radius: 4px; font-size: 11px; display: inline-block; margin-right: 4px;">
            <strong>${v.option_name}</strong>
        </span>`
    ).join('');
    
    // Get REMAINING stock for max quantity (accounting for what's already in order)
    let maxStock = selectedProductData.stock;
    let alreadyUsed = 0;
    
    for (const varId in selectedVariations) {
        maxStock = selectedVariations[varId].remaining_stock || selectedVariations[varId].stock;
        alreadyUsed = getAlreadyUsedQuantity(selectedProductData.id, selectedVariations[varId].option_id);
        break;
    }
    
    // If no variations, calculate for base product
    if (Object.keys(selectedVariations).length === 0) {
        alreadyUsed = getAlreadyUsedQuantity(selectedProductData.id);
        maxStock = Math.max(0, selectedProductData.stock - alreadyUsed);
    }
    
    const newRowHtml = `
        <div class="order-item-row" 
             data-item-id="${newItemId}" 
             data-product-id="${selectedProductData.id}"
             data-price="${price}" 
             data-original-qty="${qty}"
             data-is-new="true"
             data-selected-variations='${JSON.stringify(variationData)}'
             style="margin-bottom: 12px; padding: 12px; border: 2px solid #28a745; border-radius: 8px; transition: all 0.3s ease; background: #d4edda;">
            <div class="row align-items-center">
                <!-- Checkbox -->
                <div class="col-auto" style="padding-right: 8px;">
                    <input type="checkbox" 
                           class="item-checkbox form-check-input" 
                           checked 
                           data-item-id="${newItemId}"
                           onchange="toggleItem(this)"
                           style="width: 22px; height: 22px; cursor: pointer; margin-top: 15px;">
                </div>
                
                <!-- Product Image -->
                <div class="col-auto">
                    <img src="${imageUrl}" 
                         alt="${selectedProductData.name}"
                         style="width: 55px; height: 55px; object-fit: cover; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);"
                         onerror="this.src='<?= base_url('assets/images/productplaceholder.png') ?>'">
                </div>
                
                <!-- Product Info -->
                <div class="col" style="min-width: 0;">
                    <h6 style="margin-bottom: 4px; font-size: 14px; font-weight: 600; color: #212529;">
                        ${selectedProductData.name}
                        <span class="badge bg-success ms-2" style="font-size: 10px;">NEW</span>
                    </h6>
                    ${variationBadges ? `<div style="margin-top: 4px; margin-bottom: 4px;">${variationBadges}</div>` : ''}
                    <small style="color: #6c757d; font-weight: 500;">Unit Price: ₱${price.toFixed(2)}</small>
                </div>
                
                <!-- Quantity Adjuster -->
                <div class="col-auto">
                    <div class="d-flex flex-column align-items-center">
                        <div class="d-flex align-items-center mb-1" style="gap: 4px;">
                            <button type="button" 
                                    class="btn btn-sm btn-outline-secondary qty-btn-minus" 
                                    onclick="adjustQuantity('${newItemId}', -1)"
                                    style="width: 30px; height: 30px; padding: 0; border-radius: 6px; display: flex; align-items: center; justify-content: center;">
                                <i class="mdi mdi-minus" style="font-size: 16px;"></i>
                            </button>
                            <input type="number" 
                                   class="form-control form-control-sm text-center quantity-input" 
                                   id="qty-${newItemId}"
                                   data-item-id="${newItemId}"
                                   value="${qty}" 
                                   min="1" 
                                   max="${maxStock}"
                                   data-original="${qty}"
                                   data-available-stock="${maxStock}"
                                   onchange="updateQuantity('${newItemId}')"
                                   style="width: 70px; font-weight: 700; font-size: 15px; border: 2px solid #dee2e6; border-radius: 6px;">
                            <button type="button" 
                                    class="btn btn-sm btn-outline-secondary qty-btn-plus" 
                                    onclick="adjustQuantity('${newItemId}', 1)"
                                    style="width: 30px; height: 30px; padding: 0; border-radius: 6px; display: flex; align-items: center; justify-content: center;">
                                <i class="mdi mdi-plus" style="font-size: 16px;"></i>
                            </button>
                        </div>
                        <small class="text-success" style="font-size: 10px;">Added Now</small>
                        <small class="text-info" style="font-size: 10px; display: block;">Stock: ${maxStock}</small>
                    </div>
                </div>
                
                <!-- Subtotal -->
                <div class="col-auto text-end">
                    <strong class="item-subtotal" id="subtotal-${newItemId}" style="color: #28a745; font-size: 16px; font-weight: 700; display: block; min-width: 80px;">
                        ₱${(qty * price).toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2})}
                    </strong>
                </div>
            </div>
        </div>
    `;
    
    // Insert new row at the top of the order items list (before the total section)
    const orderItemsList = document.getElementById('orderItemsList');
    const totalSection = orderItemsList.querySelector('[style*="margin-top: 20px"]');
    
    if (totalSection) {
        totalSection.insertAdjacentHTML('beforebegin', newRowHtml);
    } else {
        // Fallback: append to the list
        orderItemsList.insertAdjacentHTML('beforeend', newRowHtml);
    }
    
    // Recalculate total
    recalculateTotal();
    
    // Close add product modal
    closeAddProductModal();
    
    // Show success message
    showToast(`${selectedProductData.name} (x${qty}) added to order!`, 'success');
};

</script>