<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\OrderModel;
use App\Models\StudentModel;
use App\Models\ProductModel;
use App\Services\ComprehensiveNotificationService;
use App\Services\QRCodeService;
use App\Services\PDFService;

class Orders extends BaseController
{
    protected $orderModel;
    protected $studentModel;
    protected $productModel;
    protected $notificationService;
    protected $qrCodeService;
    protected $pdfService;

    public function __construct()
    {
        $this->orderModel = new OrderModel();
        $this->studentModel = new StudentModel();
        $this->productModel = new ProductModel();
        $this->notificationService = new ComprehensiveNotificationService();
        $this->qrCodeService = new QRCodeService();
        $this->pdfService = new PDFService();
        helper('photo');
    }

    /**
     * Debug test method to check JSON response
     */
    public function testJson()
    {
        // Clear any output buffers
        while (ob_get_level()) {
            ob_end_clean();
        }
        
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'success' => true,
            'message' => 'Test JSON response working',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit;
    }

    /**
     * Lookup order by order number (for QR scanner modal)
     */
    public function lookup()
    {
        // Add comprehensive debugging
        log_message('info', '[ORDER-LOOKUP] Method called - URI: ' . $this->request->getUri());
        log_message('info', '[ORDER-LOOKUP] Query params: ' . json_encode($this->request->getGet()));
        log_message('info', '[ORDER-LOOKUP] Session admin logged in: ' . (session()->get('admin_logged_in') ? 'true' : 'false'));
        log_message('info', '[ORDER-LOOKUP] Request method: ' . $this->request->getMethod());
        log_message('info', '[ORDER-LOOKUP] Is AJAX: ' . ($this->request->isAJAX() ? 'true' : 'false'));
        
        if (!session()->get('admin_logged_in')) {
            log_message('warning', '[ORDER-LOOKUP] Authentication failed - not logged in as admin');
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $orderNumber = $this->request->getGet('order_number');
        $modal = $this->request->getGet('modal'); // Check if this is for modal display
        $source = $this->request->getGet('source'); // Track where the lookup came from
        
        log_message('info', '[ORDER-LOOKUP] Parameters - Order Number: ' . $orderNumber . ', Modal: ' . $modal . ', Source: ' . $source);

        if (!$orderNumber) {
            log_message('error', '[ORDER-LOOKUP] Missing order number parameter');
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Order number is required'
            ]);
        }

        try {
            log_message('info', '[ORDER-LOOKUP] Starting database lookup for order number: ' . $orderNumber);
            $db = \Config\Database::connect();
            
            // Search for order by order number
            $order = $db->table('orders o')
                ->select('o.*, sa.email, sa.google_id, sp.name as student_name, sp.student_id_number, 
                         sp.profile_photo, sp.photo, sp.google_photo, sp.program as course, sp.college, sp.phone as contact_number')
                ->join('students_auth sa', 'o.student_id = sa.id', 'left')
                ->join('student_profiles sp', 'o.student_id = sp.student_id', 'left')
                ->where('o.order_number', $orderNumber)
                ->get()->getRowArray();

            if (!$order) {
                log_message('warning', '[ORDER-LOOKUP] Order not found in database for number: ' . $orderNumber);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Order not found with number: ' . $orderNumber
                ]);
            }
            
            log_message('info', '[ORDER-LOOKUP] Order found - ID: ' . $order['id'] . ', Status: ' . $order['status']);

            // Get order items with product details
            $orderItems = $db->table('order_items oi')
                ->select('oi.*, p.name as product_name, p.price, p.image as image_url, c.name as category_name, p.description')
                ->join('products p', 'oi.product_id = p.id', 'left')
                ->join('categories c', 'p.category_id = c.id', 'left')
                ->where('oi.order_id', $order['id'])
                ->get()->getResultArray();

            // Enrich order items with variation names
            foreach ($orderItems as &$item) {
                if (!empty($item['selected_variations'])) {
                    $variations = json_decode($item['selected_variations'], true);
                    if (is_array($variations) && !empty($variations)) {
                        // Check if variations are in array-of-objects format
                        if (isset($variations[0]) && is_array($variations[0])) {
                            // Enrich with variation names from database
                            foreach ($variations as &$variation) {
                                if (isset($variation['variation_id'])) {
                                    $varName = $db->table('product_variations')
                                        ->select('variation_name')
                                        ->where('id', $variation['variation_id'])
                                        ->get()->getRow();
                                    if ($varName) {
                                        $variation['variation_name'] = $varName->variation_name;
                                    }
                                }
                            }
                            // Update the selected_variations with enriched data
                            $item['selected_variations'] = $variations;
                        }
                    }
                }
            }
            unset($item); // Break reference

            // Add items to order array
            $order['items'] = $orderItems;
            
            log_message('info', '[ORDER-LOOKUP] Found ' . count($orderItems) . ' order items');

            // Format order data for display
            $order['formatted_date'] = date('M j, Y g:i A', strtotime($order['created_at']));
            $order['formatted_updated'] = $order['updated_at'] ? date('M j, Y g:i A', strtotime($order['updated_at'])) : null;
            $order['formatted_amount'] = '₱' . number_format($order['total_amount'], 2);
            
            // Fix field mapping for modal view compatibility
            $order['student_email'] = $order['email']; // The modal expects 'student_email'
            $order['pickup_location'] = $order['pickup_location'] ?? 'Student Center'; // Default pickup location
            
            // Add student photo URL using photo helper
            if ($order['student_name']) {
                $studentData = [
                    'id' => $order['student_id'],
                    'name' => $order['student_name'],
                    'email' => $order['email'],
                    'profile_photo' => $order['profile_photo'],
                    'photo' => $order['photo'],
                    'google_photo' => $order['google_photo'],
                    'google_id' => $order['google_id']
                ];
                $order['student_photo_url'] = function_exists('getStudentPhoto') ? getStudentPhoto($studentData) : null;
            }

            log_message('info', "[ORDER-LOOKUP] Successfully processed order lookup - Order ID: {$order['id']}, Source: {$source}");

            // If this is a modal request, return the appropriate modal type
            if (!empty($modal)) {
                log_message('info', '[ORDER-LOOKUP] Returning modal data response');
                
                // Check if this is a completion modal request (from QR scanner)
                $action = $this->request->getGet('action');
                if ($action === 'completion_modal' || $source === 'qr_scanner_completion') {
                    log_message('info', '[ORDER-LOOKUP] Generating QR completion modal');
                    
                    // Check if order is ready for pickup/completion
                    if ($order['status'] !== 'ready') {
                        log_message('warning', '[ORDER-LOOKUP] Order not ready for completion. Status: ' . $order['status']);
                        
                        // For cancelled orders, show cancelled order modal with full details
                        if ($order['status'] === 'cancelled') {
                            try {
                                // Calculate hours expired if QR expired
                                $hoursExpired = 0;
                                if ($order['qr_expires_at']) {
                                    $expireTime = strtotime($order['qr_expires_at']);
                                    $now = time();
                                    $hoursExpired = round(($now - $expireTime) / 3600, 1);
                                }
                                
                                // Clear output buffer and generate modal
                                while (ob_get_level()) {
                                    ob_end_clean();
                                }
                                
                                ob_start();
                                echo view('admin/orders/qr_order_cancelled_modal', [
                                    'order' => $order,
                                    'hours_expired' => $hoursExpired
                                ]);
                                $modalHtml = ob_get_clean();
                                
                                log_message('info', '[ORDER-LOOKUP] Cancelled order modal generated, length: ' . strlen($modalHtml));
                                
                                // Clear buffer again and return JSON
                                while (ob_get_level()) {
                                    ob_end_clean();
                                }
                                
                                header('Content-Type: application/json; charset=UTF-8');
                                $response = [
                                    'success' => false,
                                    'message' => 'Order has been cancelled.',
                                    'order_status' => 'cancelled',
                                    'order_id' => $order['id'],
                                    'order_number' => $order['order_number'],
                                    'modal_html' => $modalHtml,
                                    'modal_type' => 'cancelled',
                                    'show_modal' => true,
                                    'order' => $order
                                ];
                                
                                echo json_encode($response);
                                exit;
                                
                            } catch (\Exception $e) {
                                log_message('error', '[ORDER-LOOKUP] Error generating cancelled modal: ' . $e->getMessage());
                                return $this->response->setJSON([
                                    'success' => false,
                                    'message' => 'Order has been cancelled.',
                                    'order_status' => 'cancelled',
                                    'order_id' => $order['id'],
                                    'order_number' => $order['order_number']
                                ]);
                            }
                        }
                        
                        // For other non-ready statuses, show regular error message
                        $statusMessages = [
                            'pending' => 'Order is still pending and not yet ready for pickup.',
                            'confirmed' => 'Order is confirmed but not yet ready for pickup. Please confirm first if the order is ready for pickup.',
                            'awaiting_or' => 'Order has been submitted to cashier for OR number entry and payment processing. Please wait for cashier to complete the transaction.',
                            'completed' => 'Order has already been completed.'
                        ];
                        
                        $message = $statusMessages[$order['status']] ?? 'Order is not ready for pickup yet. Current status: ' . ucfirst($order['status']);
                        
                        return $this->response->setJSON([
                            'success' => false,
                            'message' => $message,
                            'order_status' => $order['status'],
                            'order_id' => $order['id'],
                            'order_number' => $order['order_number']
                        ]);
                    }
                    
                    // Add items to the order array for the modal
                    $order['items'] = $orderItems;
                    
                    try {
                        // Generate the completion modal HTML and capture it properly
                        // Clear any existing output buffer and start fresh
                        while (ob_get_level()) {
                            ob_end_clean();
                        }
                        
                        ob_start();
                        echo view('admin/orders/qr_completion_modal', [
                            'order' => $order
                        ]);
                        $modalHtml = ob_get_clean();
                        
                        log_message('info', '[ORDER-LOOKUP] Modal HTML captured successfully, length: ' . strlen($modalHtml));
                        log_message('debug', '[ORDER-LOOKUP] Modal HTML preview: ' . substr($modalHtml, 0, 100));
                        
                        // Clear output buffer again and set proper headers
                        while (ob_get_level()) {
                            ob_end_clean();
                        }
                        
                        // Ensure we return JSON with proper headers
                        header('Content-Type: application/json; charset=UTF-8');
                        $response = [
                            'success' => true,
                            'message' => 'Order found successfully - Ready for completion',
                            'order_id' => $order['id'],
                            'order_number' => $order['order_number'],
                            'modal_html' => $modalHtml,
                            'modal_type' => 'completion',
                            'source' => $source,
                            'lookup_type' => 'order_number'
                        ];
                        
                        echo json_encode($response);
                        exit; // Important: Stop execution to prevent any further output
                        
                    } catch (\Exception $e) {
                        log_message('error', '[ORDER-LOOKUP] Error generating modal HTML: ' . $e->getMessage());
                        return $this->response->setJSON([
                            'success' => false,
                            'message' => 'Error generating completion modal: ' . $e->getMessage()
                        ]);
                    }
                } else {
                    // Regular details modal
                    return $this->response->setJSON([
                        'success' => true,
                        'message' => 'Order found successfully',
                        'order_id' => $order['id'],
                        'order_number' => $order['order_number'],
                        'order' => $order,
                        'source' => $source,
                        'lookup_type' => 'order_number'
                    ]);
                }
            }
            
            log_message('info', '[ORDER-LOOKUP] Redirecting to order view page');
            // For non-modal requests, redirect to order view
            return redirect()->to('/admin/orders/view/' . $order['id']);

        } catch (\Exception $e) {
            log_message('error', '[ORDER-LOOKUP] Database error: ' . $e->getMessage());
            log_message('error', '[ORDER-LOOKUP] Stack trace: ' . $e->getTraceAsString());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error looking up order: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Emergency fallback to create order notification directly
     */
    private function createEmergencyOrderNotification($order, $status, $notificationData)
    {
        $db = \Config\Database::connect();
        
        $statusMessages = [
            'confirmed' => 'Your order #{order_number} has been confirmed and is being prepared.',
            'ready' => 'Your order #{order_number} is ready for pickup! Please collect within 24 hours.'
        ];
        
        $message = str_replace('{order_number}', $order['order_number'], $statusMessages[$status] ?? 'Order status updated');
        
        $emergencyNotification = [
            'student_id' => $order['student_id'],
            'title' => 'Order Status Update',
            'message' => $message,
            'type' => 'order_update',
            'related_id' => $order['id'],
            'data' => json_encode($notificationData),
            'is_read' => 0,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        return $db->table('notifications')->insert($emergencyNotification);
    }

    /**
     * Update order status with comprehensive notifications
     */
    public function updateOrderStatus()
    {
        // COMPREHENSIVE DEBUG LOGGING
        log_message('info', '🔵 [ORDER-STATUS-UPDATE] ==================== METHOD CALLED ====================');
        log_message('info', '🔵 [ORDER-STATUS-UPDATE] Request Method: ' . $this->request->getMethod());
        log_message('info', '🔵 [ORDER-STATUS-UPDATE] Is AJAX: ' . ($this->request->isAJAX() ? 'YES' : 'NO'));
        log_message('info', '🔵 [ORDER-STATUS-UPDATE] Content-Type: ' . $this->request->getHeaderLine('Content-Type'));
        log_message('info', '🔵 [ORDER-STATUS-UPDATE] Raw Input: ' . $this->request->getBody());
        
        if (!session()->get('admin_logged_in')) {
            log_message('warning', '❌ [ORDER-STATUS-UPDATE] Unauthorized - admin not logged in');
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }
        
        log_message('info', '✅ [ORDER-STATUS-UPDATE] Admin authenticated - ID: ' . session()->get('admin_id'));

        $input = $this->request->getJSON(true) ?: $this->request->getPost();
        log_message('info', '🔵 [ORDER-STATUS-UPDATE] Parsed Input: ' . json_encode($input));
        
        $orderId = $input['order_id'] ?? null;
        $status = $input['status'] ?? null;
        $adjustedItems = $input['adjusted_items'] ?? [];
        $newItems = $input['new_items'] ?? []; // NEW: Handle products added during QR completion
        $adminId = session()->get('admin_id');

        log_message('info', '🔵 [ORDER-STATUS-UPDATE] Processing status update - Order ID: ' . $orderId . ', New Status: ' . $status . ', Admin ID: ' . $adminId);
        
        // Check if items were adjusted
        $itemsAdjusted = !empty($adjustedItems);
        if ($itemsAdjusted) {
            log_message('info', '🔵 [ORDER-STATUS-UPDATE] Adjusted items detected: ' . count($adjustedItems) . ' items');
        }
        
        // Check if new items were added
        $hasNewItems = !empty($newItems);
        if ($hasNewItems) {
            log_message('info', '🔵 [ORDER-STATUS-UPDATE] New items detected: ' . count($newItems) . ' items');
        }

        if (!$orderId || !$status) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Missing required parameters'
            ]);
        }

        // Validate status
        if (!in_array($status, ['pending', 'confirmed', 'ready', 'awaiting_or', 'completed', 'cancelled'])) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Invalid status. Allowed: pending, confirmed, ready, awaiting_or, completed, cancelled'
            ]);
        }
        
        // STOCK VALIDATION - Check if admin adjusted quantities
        if ($itemsAdjusted && !empty($adjustedItems)) {
            log_message('info', '🔵 [STOCK-VALIDATION] Validating stock for adjusted items');
            
            $db = \Config\Database::connect();
            $productModel = new \App\Models\ProductModel();
            
            foreach ($adjustedItems as $adjustedItem) {
                $itemId = $adjustedItem['item_id'] ?? null;
                $newQuantity = $adjustedItem['quantity'] ?? 0;
                
                if (!$itemId || $newQuantity <= 0) {
                    continue; // Skip invalid items
                }
                
                // Get original order item details
                $orderItem = $db->table('order_items')
                    ->where('id', $itemId)
                    ->get()->getRowArray();
                
                if (!$orderItem) {
                    log_message('warning', '🔵 [STOCK-VALIDATION] Order item not found: ' . $itemId);
                    continue;
                }
                
                $productId = $orderItem['product_id'];
                $originalQuantity = $orderItem['quantity'];
                
                // ALWAYS validate quantity against available stock (not just increases)
                // This prevents submitting orders where original quantity exceeds current stock
                log_message('info', '🔵 [STOCK-VALIDATION] Validating item ' . $itemId . ' - Original: ' . $originalQuantity . ', Requested: ' . $newQuantity);
                
                // Get product details
                $product = $productModel->find($productId);
                if (!$product) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Product not found for item ID: ' . $itemId
                    ]);
                }
                
                // Calculate available stock
                $availableStock = (int)$product['stock'];
                
                // Check if item has variations
                if (!empty($orderItem['selected_variations'])) {
                    $variations = json_decode($orderItem['selected_variations'], true);
                    if (is_array($variations)) {
                        foreach ($variations as $variation) {
                            if (isset($variation['option_id'])) {
                                $option = $db->table('product_variation_options')
                                    ->where('id', $variation['option_id'])
                                    ->get()->getRowArray();
                                if ($option && isset($option['stock_adjustment'])) {
                                    $availableStock += (int)$option['stock_adjustment'];
                                }
                            }
                        }
                    }
                }
                
                // Ensure stock is not negative
                $availableStock = max(0, $availableStock);
                
                // Validate quantity against available stock
                if ($newQuantity > $availableStock) {
                    log_message('error', '🔵 [STOCK-VALIDATION] FAILED - Product: ' . $product['name'] . ', Requested: ' . $newQuantity . ', Available: ' . $availableStock);
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => "Cannot process order. {$product['name']} requested quantity: {$newQuantity}, available stock: {$availableStock}"
                    ]);
                }
                
                log_message('info', '🔵 [STOCK-VALIDATION] PASSED - Product: ' . $product['name'] . ', Requested: ' . $newQuantity . ', Available: ' . $availableStock);
            }
            
            log_message('info', '🔵 [STOCK-VALIDATION] All items passed stock validation');
        }
        
        // UPDATE ORDER ITEMS QUANTITIES - Apply adjusted items to order
        if ($itemsAdjusted && !empty($adjustedItems)) {
            log_message('info', '🔵 [ORDER-ITEMS-UPDATE] Applying quantity adjustments to order items');
            
            $db = \Config\Database::connect();
            $adminModified = false;
            $totalAmountChange = 0;
            
            foreach ($adjustedItems as $adjustedItem) {
                $itemId = $adjustedItem['item_id'] ?? null;
                $newQuantity = (int)($adjustedItem['quantity'] ?? 0);
                
                if (!$itemId || $newQuantity <= 0) {
                    continue;
                }
                
                // Get current order item
                $orderItem = $db->table('order_items')
                    ->where('id', $itemId)
                    ->get()->getRowArray();
                
                if (!$orderItem) {
                    continue;
                }
                
                $originalQuantity = (int)$orderItem['quantity'];
                
                // Only update if quantity actually changed
                if ($newQuantity != $originalQuantity) {
                    // Calculate price change
                    $priceChange = ($newQuantity - $originalQuantity) * $orderItem['price'];
                    $totalAmountChange += $priceChange;
                    
                    // Update order item quantity
                    $db->table('order_items')
                        ->where('id', $itemId)
                        ->update(['quantity' => $newQuantity]);
                    
                    log_message('info', "🔵 [ORDER-ITEMS-UPDATE] Updated item {$itemId}: {$originalQuantity} → {$newQuantity} (price change: ₱{$priceChange})");
                    
                    $adminModified = true;
                }
            }
            
            // Update total amount if items were modified
            if ($adminModified && $totalAmountChange != 0) {
                $db->table('orders')
                    ->where('id', $orderId)
                    ->set('total_amount', 'total_amount + ' . $totalAmountChange, false)
                    ->update();
                
                log_message('info', "🔵 [ORDER-ITEMS-UPDATE] Updated total amount by ₱{$totalAmountChange}");
            }
            
            log_message('info', '🔵 [ORDER-ITEMS-UPDATE] Order items update complete. Admin modified: ' . ($adminModified ? 'YES' : 'NO'));
        }
        
        // =====================================================================
        // INSERT NEW ITEMS - Handle products added during QR completion modal
        // =====================================================================
        if ($hasNewItems && !empty($newItems)) {
            log_message('info', '🟢 [NEW-ITEMS-INSERT] Processing ' . count($newItems) . ' new items to add to order');
            
            $db = \Config\Database::connect();
            $productModel = new \App\Models\ProductModel();
            $newItemsTotalAmount = 0;
            
            foreach ($newItems as $newItem) {
                $productId = $newItem['product_id'] ?? null;
                $quantity = (int)($newItem['quantity'] ?? 0);
                $price = (float)($newItem['price'] ?? 0);
                $selectedVariations = $newItem['selected_variations'] ?? [];
                
                if (!$productId || $quantity <= 0 || $price <= 0) {
                    log_message('warning', '🟢 [NEW-ITEMS-INSERT] Skipping invalid item: ' . json_encode($newItem));
                    continue;
                }
                
                // Validate product exists
                $product = $productModel->find($productId);
                if (!$product) {
                    log_message('error', '🟢 [NEW-ITEMS-INSERT] Product not found: ' . $productId);
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Product not found: ID ' . $productId
                    ]);
                }
                
                // Calculate available stock
                $availableStock = (int)$product['stock'];
                
                // If product has variations, check variation stock
                if (!empty($selectedVariations)) {
                    foreach ($selectedVariations as $variation) {
                        if (isset($variation['option_id'])) {
                            $option = $db->table('product_variation_options')
                                ->where('id', $variation['option_id'])
                                ->get()->getRowArray();
                            if ($option && isset($option['stock_adjustment'])) {
                                $availableStock += (int)$option['stock_adjustment'];
                            }
                        }
                    }
                }
                
                $availableStock = max(0, $availableStock);
                
                // Validate stock availability
                if ($quantity > $availableStock) {
                    log_message('error', '🟢 [NEW-ITEMS-INSERT] Insufficient stock - Product: ' . $product['name'] . ', Requested: ' . $quantity . ', Available: ' . $availableStock);
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => "Cannot add {$product['name']}. Requested quantity: {$quantity}, available stock: {$availableStock}"
                    ]);
                }
                
                // Calculate variation price adjustment
                $variationPriceAdjustment = 0;
                if (!empty($selectedVariations)) {
                    foreach ($selectedVariations as $variation) {
                        if (isset($variation['price_adjustment'])) {
                            $variationPriceAdjustment += (float)$variation['price_adjustment'];
                        }
                    }
                }
                
                // Prepare order item data
                $orderItemData = [
                    'order_id' => $orderId,
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'price' => $price, // Unit price including variations
                    'selected_variations' => !empty($selectedVariations) ? json_encode($selectedVariations) : null,
                    'variation_price_adjustment' => $variationPriceAdjustment,
                    'status' => 'pending',
                    'created_at' => date('Y-m-d H:i:s')
                ];
                
                // Insert new order item
                $inserted = $db->table('order_items')->insert($orderItemData);
                
                if ($inserted) {
                    $itemTotal = $quantity * $price;
                    $newItemsTotalAmount += $itemTotal;
                    log_message('info', '🟢 [NEW-ITEMS-INSERT] Added: ' . $product['name'] . ' x ' . $quantity . ' @ ₱' . number_format($price, 2) . ' = ₱' . number_format($itemTotal, 2));
                } else {
                    log_message('error', '🟢 [NEW-ITEMS-INSERT] Failed to insert item for product: ' . $productId);
                }
            }
            
            // Update order total amount with new items
            if ($newItemsTotalAmount > 0) {
                $db->table('orders')
                    ->where('id', $orderId)
                    ->set('total_amount', 'total_amount + ' . $newItemsTotalAmount, false)
                    ->update();
                
                log_message('info', '🟢 [NEW-ITEMS-INSERT] Updated order total by +₱' . number_format($newItemsTotalAmount, 2));
                
                // Mark order as admin modified since items were added
                $db->table('orders')
                    ->where('id', $orderId)
                    ->update([
                        'created_via_admin_checkout' => 1,
                        'admin_checkout_by' => $adminId,
                        'admin_checkout_at' => date('Y-m-d H:i:s')
                    ]);
            }
            
            log_message('info', '🟢 [NEW-ITEMS-INSERT] New items insertion complete. Total added: ₱' . number_format($newItemsTotalAmount, 2));
        }
        // =====================================================================

        try {
            $db = \Config\Database::connect();
            
            // Get complete order details with student information for notifications
            $order = $db->table('orders o')
                ->select('o.*, sa.email, sp.name as student_name, sp.student_id_number')
                ->join('students_auth sa', 'o.student_id = sa.id', 'left')
                ->join('student_profiles sp', 'sa.id = sp.student_id', 'left')
                ->where('o.id', $orderId)
                ->get()->getRowArray();
            
            if (!$order) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Order not found'
                ]);
            }
            
            $currentStatus = $order['status'];
            
            // Skip update if status is already the same
            if ($currentStatus === $status) {
                return $this->response->setJSON([
                    'success' => true,
                    'message' => "Order is already in '{$status}' status",
                    'previous_status' => $currentStatus,
                    'new_status' => $status
                ]);
            }

            log_message('info', '[ORDER-STATUS-UPDATE] Status change: ' . $currentStatus . ' -> ' . $status);

            // Prepare update data
            $updateData = [
                'status' => $status,
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            // Add cancellation reason with prefix if status is cancelled
            if ($status === 'cancelled') {
                // Add cancellation reason from input or default
                $cancellationReason = $input['reason'] ?? $input['cancellation_reason'] ?? 'Order cancelled by administrator';
                // Add "Cancelled by admin:" prefix to make source clear
                $updateData['cancelled_at'] = date('Y-m-d H:i:s');
                $updateData['cancellation_reason'] = 'Cancelled by admin: ' . $cancellationReason;
            }
            
            // SET ADMIN TRACKING FIELDS - If items were adjusted
            if ($itemsAdjusted && !empty($adjustedItems)) {
                // Check if any items were actually modified (quantities changed)
                $actuallyModified = false;
                foreach ($adjustedItems as $adjustedItem) {
                    $itemId = $adjustedItem['item_id'] ?? null;
                    $newQuantity = (int)($adjustedItem['quantity'] ?? 0);
                    
                    if ($itemId && $newQuantity > 0) {
                        $orderItem = $db->table('order_items')
                            ->where('id', $itemId)
                            ->get()->getRowArray();
                        
                        if ($orderItem && (int)$orderItem['quantity'] != $newQuantity) {
                            $actuallyModified = true;
                            break;
                        }
                    }
                }
                
                if ($actuallyModified) {
                    $updateData['created_via_admin_checkout'] = 1;
                    $updateData['admin_checkout_by'] = $adminId;
                    $updateData['admin_checkout_at'] = date('Y-m-d H:i:s');
                    log_message('info', '🔵 [ORDER-STATUS-UPDATE] Setting admin checkout tracking fields');
                }
            }
            
            // Add status-specific timestamps
            if ($status === 'confirmed' && empty($order['confirmed_at'])) {
                $updateData['confirmed_at'] = date('Y-m-d H:i:s');
            }
            
            if ($status === 'ready' && empty($order['ready_at'])) {
                $updateData['ready_at'] = date('Y-m-d H:i:s');
            }
            
            if ($status === 'completed') {
                $updateData['admin_verified_by'] = $adminId;
                $updateData['admin_verified_at'] = date('Y-m-d H:i:s');
                
                // Ensure payment_completed_at is set
                if (empty($order['payment_completed_at'])) {
                    $updateData['payment_completed_at'] = date('Y-m-d H:i:s');
                }
            }
            
            // Start transaction for stock updates
            $db->transStart();
            
            try {
                // Update order status
                $updated = $db->table('orders')->where('id', $orderId)->update($updateData);
                
                if (!$updated) {
                    throw new \Exception('Failed to update order status');
                }
                
                // Decrease stock when order is completed (and it wasn't already completed)
                if ($status === 'completed' && $currentStatus !== 'completed') {
                    log_message('info', '[ORDER-STATUS-UPDATE] Decreasing stock for completed order ' . $orderId);
                    
                    // Get all items in this order with variation details
                    $orderItems = $db->table('order_items')
                        ->select('product_id, quantity, selected_variations')
                        ->where('order_id', $orderId)
                        ->get()->getResultArray();
                    
                    if (!empty($orderItems)) {
                        foreach ($orderItems as $item) {
                            $productId = $item['product_id'];
                            $quantity = (int)$item['quantity'];
                            $selectedVariations = json_decode($item['selected_variations'] ?? '[]', true);
                            
                            log_message('info', '[ORDER-STATUS-UPDATE] Processing item - Product ID: ' . $productId . ', Quantity: ' . $quantity);
                            
                            if (!empty($selectedVariations)) {
                                // Product has variations - decrement option stock
                                log_message('info', '[ORDER-STATUS-UPDATE] Product has variations: ' . json_encode($selectedVariations));
                                
                                foreach ($selectedVariations as $variation) {
                                    $optionId = $variation['option_id'] ?? null;
                                    if ($optionId) {
                                        // Get current stock before decrement
                                        $currentOption = $db->table('product_variation_options')
                                            ->select('option_name, stock_adjustment')
                                            ->where('id', $optionId)
                                            ->get()
                                            ->getRowArray();
                                        
                                        if ($currentOption) {
                                            $oldStock = $currentOption['stock_adjustment'];
                                            
                                            // Decrement stock
                                            $db->table('product_variation_options')
                                                ->where('id', $optionId)
                                                ->set('stock_adjustment', 'stock_adjustment - ' . $quantity, FALSE)
                                                ->update();
                                            
                                            $newStock = $oldStock - $quantity;
                                            log_message('info', '[ORDER-STATUS-UPDATE] Decremented option "' . $currentOption['option_name'] . '" (ID: ' . $optionId . ') stock: ' . $oldStock . ' -> ' . $newStock);
                                        } else {
                                            log_message('warning', '[ORDER-STATUS-UPDATE] Variation option not found: ' . $optionId);
                                        }
                                    }
                                }
                            } else {
                                // No variations - decrement base product stock
                                log_message('info', '[ORDER-STATUS-UPDATE] Product has no variations, decrementing base stock');
                                
                                // Get current stock before decrement
                                $currentProduct = $db->table('products')
                                    ->select('name, stock')
                                    ->where('id', $productId)
                                    ->get()
                                    ->getRowArray();
                                
                                if ($currentProduct) {
                                    $oldStock = $currentProduct['stock'];
                                    
                                    // Decrement stock
                                    $db->table('products')
                                        ->where('id', $productId)
                                        ->set('stock', 'stock - ' . $quantity, FALSE)
                                        ->update();
                                    
                                    $newStock = $oldStock - $quantity;
                                    log_message('info', '[ORDER-STATUS-UPDATE] Decremented product "' . $currentProduct['name'] . '" (ID: ' . $productId . ') stock: ' . $oldStock . ' -> ' . $newStock);
                                } else {
                                    log_message('warning', '[ORDER-STATUS-UPDATE] Product not found: ' . $productId);
                                }
                            }
                        }
                        
                        log_message('info', '[ORDER-STATUS-UPDATE] Stock decrement completed for ' . count($orderItems) . ' items');
                    } else {
                        log_message('warning', '[ORDER-STATUS-UPDATE] No order items found for order ' . $orderId);
                    }
                }
                
                // Commit transaction
                $db->transComplete();
                
                if ($db->transStatus() === false) {
                    throw new \Exception('Transaction failed - stock update rolled back');
                }
                
            } catch (\Exception $e) {
                $db->transRollback();
                log_message('error', '[ORDER-STATUS-UPDATE] Transaction error: ' . $e->getMessage());
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to update order status: ' . $e->getMessage()
                ]);
            }

            if ($updated) {
                log_message('info', '[ORDER-STATUS-UPDATE] Database update successful');
                
                // Generate success message
                $statusMessages = [
                    'confirmed' => 'Order confirmed successfully! Notification and email being sent to student.',
                    'ready' => 'Order marked as ready for pickup! Notification and email being sent to student.',
                    'awaiting_or' => 'Order submitted to cashier successfully! Student being notified via email.',
                    'completed' => 'Order completed successfully!',
                    'cancelled' => 'Order cancelled successfully. Student being notified.',
                    'pending' => 'Order status reset to pending.'
                ];
                
                $message = $statusMessages[$status] ?? "Order status updated to {$status} successfully!";
                
                log_message('info', '[ORDER-STATUS-UPDATE] ✅ Status update completed successfully');
                
                // Prepare response
                $responseData = [
                    'success' => true,
                    'message' => $message,
                    'previous_status' => $currentStatus,
                    'new_status' => $status,
                    'reload_table' => true,
                    'trigger_universal_modal' => in_array($status, ['confirmed', 'ready']) // Flag for frontend
                ];
                
                // Send response immediately
                $this->response->setJSON($responseData);
                $this->response->send();
                
                // ===================================================================
                // SEND NOTIFICATIONS AND EMAIL ASYNCHRONOUSLY (Non-blocking)
                // ===================================================================
                // Close connection to client immediately
                if (function_exists('fastcgi_finish_request')) {
                    fastcgi_finish_request();
                } else {
                    // Fallback for non-FPM environments
                    ignore_user_abort(true);
                    set_time_limit(0);
                    ob_end_flush();
                    flush();
                }
                
                // NOW send notifications in background (client already received response)
                // Include 'awaiting_or' to send email when order is submitted to cashier
                if (in_array($status, ['confirmed', 'ready', 'cancelled', 'awaiting_or']) && $order['student_id']) {
                    // Get order items for notification
                    $orderItems = $db->table('order_items oi')
                        ->select('oi.quantity, oi.price, p.name as product_name')
                        ->join('products p', 'oi.product_id = p.id')
                        ->where('oi.order_id', $orderId)
                        ->get()->getResultArray();
                    
                    // Add items to order array
                    $order['items'] = $orderItems;
                    
                    // Execute background task (client won't wait for this)
                    $this->sendOrderStatusNotificationsAsync($order, $status, $orderId);
                }
                // ===================================================================
                
                exit; // Ensure script terminates after async processing
            } else {
                log_message('error', '[ORDER-STATUS-UPDATE] Database update failed');
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to update order status'
                ]);
            }
        } catch (\Exception $e) {
            log_message('error', '[ORDER-STATUS-UPDATE] Exception: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Database error occurred while updating order status: ' . $e->getMessage()
            ]);
        }
    }



    /**
     * Get pending/actionable orders count for sidebar badge
     */
    public function getPendingCount()
    {
        // Check if admin is logged in
        if (!session()->get('admin_logged_in')) {
            return $this->response->setJSON([
                'success' => false,
                'count' => 0
            ]);
        }

        try {
            $db = \Config\Database::connect();
            
            // Count orders that need admin action (pending, confirmed, ready)
            $count = $db->table('orders')
                ->whereIn('status', ['pending', 'confirmed', 'ready'])
                ->countAllResults();

            return $this->response->setJSON([
                'success' => true,
                'count' => $count
            ]);
        } catch (\Exception $e) {
            log_message('error', '[ORDERS-PENDING-COUNT] Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'count' => 0
            ]);
        }
    }

    /**
     * Display orders management page
     */
    public function index()
    {
        if (!session()->get('admin_logged_in')) {
            return redirect()->to('/admin/login');
        }

        $data = [
            'title' => 'Order Management',
            'page_title' => 'Orders',
            'breadcrumb' => [
                'Dashboard' => '/admin/dashboard',
                'Orders' => ''
            ]
        ];

        return view('admin/orders/index', $data);
    }

    /**
     * View individual order details
     */
    public function view($orderId = null)
    {
        if (!session()->get('admin_logged_in')) {
            return redirect()->to('/admin/login');
        }

        if (!$orderId) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Order ID is required'
                ]);
            }
            return redirect()->to('/admin/orders')->with('error', 'Order ID is required');
        }

        try {
            $db = \Config\Database::connect();
            
            // Get order with comprehensive student details
            $order = $db->table('orders o')
                ->select('o.*, sa.email, sa.google_id, sp.name as student_name, sp.student_id_number, 
                         sp.profile_photo, sp.photo, sp.google_photo, sp.program as course, sp.college as year_level, sp.phone as contact_number')
                ->join('students_auth sa', 'o.student_id = sa.id', 'left')
                ->join('student_profiles sp', 'o.student_id = sp.student_id', 'left')
                ->where('o.id', $orderId)
                ->get()->getRowArray();

            if (!$order) {
                if ($this->request->isAJAX()) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Order not found'
                    ]);
                }
                return redirect()->to('/admin/orders')->with('error', 'Order not found');
            }

            // Get order items with product details
            $orderItems = $db->table('order_items oi')
                ->select('oi.id, oi.order_id, oi.product_id, oi.quantity, oi.price, oi.selected_variations, 
                         oi.variation_price_adjustment, oi.status, oi.created_at,
                         p.name as product_name, p.image as image_url, p.description,
                         c.name as category_name,
                         (oi.quantity * oi.price) as subtotal')
                ->join('products p', 'oi.product_id = p.id', 'left')
                ->join('categories c', 'p.category_id = c.id', 'left')
                ->where('oi.order_id', $orderId)
                ->get()->getResultArray();
            
            // Enrich order items with variation names
            foreach ($orderItems as &$item) {
                if (!empty($item['selected_variations'])) {
                    $variations = json_decode($item['selected_variations'], true);
                    if (is_array($variations) && !empty($variations)) {
                        // Check if variations are in array-of-objects format
                        if (isset($variations[0]) && is_array($variations[0])) {
                            // Enrich with variation names from database
                            foreach ($variations as &$variation) {
                                if (isset($variation['variation_id'])) {
                                    $varName = $db->table('product_variations')
                                        ->select('variation_name')
                                        ->where('id', $variation['variation_id'])
                                        ->get()->getRow();
                                    if ($varName) {
                                        $variation['variation_name'] = $varName->variation_name;
                                    }
                                }
                            }
                            // Update the selected_variations with enriched data
                            $item['selected_variations'] = $variations;
                        }
                    }
                }
            }
            unset($item); // Break reference
            
            // Debug: Log the first item to verify image_url is present
            if (!empty($orderItems)) {
                log_message('debug', '[ORDER-VIEW] First item keys: ' . implode(', ', array_keys($orderItems[0])));
                log_message('debug', '[ORDER-VIEW] First item image_url: ' . ($orderItems[0]['image_url'] ?? 'NULL'));
            }

            // Calculate order summary
            $subtotal = 0;
            foreach ($orderItems as $item) {
                $subtotal += $item['quantity'] * $item['price'];
            }
            
            $order['subtotal'] = $subtotal;
            $order['tax'] = $subtotal * 0.12; // 12% tax
            $order['shipping'] = 50; // Fixed shipping fee
            $order['calculated_total'] = $subtotal + $order['tax'] + $order['shipping'];

            // Format dates for display
            $order['formatted_date'] = date('M j, Y g:i A', strtotime($order['created_at']));
            $order['formatted_updated'] = $order['updated_at'] ? date('M j, Y g:i A', strtotime($order['updated_at'])) : null;
            
            // Add student photo URL using photo helper
            if ($order['student_name']) {
                $studentData = [
                    'id' => $order['student_id'],
                    'name' => $order['student_name'],
                    'email' => $order['email'],
                    'profile_photo' => $order['profile_photo'],
                    'photo' => $order['photo'],
                    'google_photo' => $order['google_photo'],
                    'google_id' => $order['google_id']
                ];
                $order['student_photo_url'] = function_exists('getStudentPhoto') ? getStudentPhoto($studentData) : null;
            }

            // Add items to order array for the modal AND for JavaScript
            $order['items'] = $orderItems;
            
            // Load the view modal with enhanced data
            $data = [
                'order' => $order,
                'orderItems' => $orderItems
            ];

            $html = view('admin/orders/view_modal', $data);

            return $this->response->setJSON([
                'success' => true,
                'html' => $html,
                'order' => $order // Now includes items array!
            ]);

        } catch (\Exception $e) {
            log_message('error', '[ORDER-VIEW] Error loading order details for ID ' . $orderId . ': ' . $e->getMessage());
            log_message('error', '[ORDER-VIEW] Stack trace: ' . $e->getTraceAsString());
            log_message('error', '[ORDER-VIEW] File: ' . $e->getFile() . ' Line: ' . $e->getLine());
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error loading order details: ' . $e->getMessage(),
                'error_file' => basename($e->getFile()),
                'error_line' => $e->getLine(),
                'error_trace' => explode("\n", $e->getTraceAsString()) // Split for readability
            ]);
        }
    }

    /**
     * Get orders data for DataTable (AJAX)
     */
    public function getData()
    {
        if (!session()->get('admin_logged_in')) {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }

        $request = $this->request;
        $db = \Config\Database::connect();
        
        // Get DataTables request parameters
        $draw = intval($request->getPost('draw') ?? $request->getGet('draw') ?? 1);
        $start = intval($request->getPost('start') ?? $request->getGet('start') ?? 0);
        $length = intval($request->getPost('length') ?? $request->getGet('length') ?? 10);
        $searchValue = $request->getPost('search')['value'] ?? $request->getGet('search') ?? '';
        $orderColumnIndex = intval($request->getPost('order')[0]['column'] ?? 0);
        $orderDirection = $request->getPost('order')[0]['dir'] ?? 'desc';
        
        // Custom filter parameters
        $status = $request->getPost('status') ?? $request->getGet('status') ?? '';
        $dateFrom = $request->getPost('date_from') ?? $request->getGet('date_from') ?? '';
        $dateTo = $request->getPost('date_to') ?? $request->getGet('date_to') ?? '';
        $sortBy = $request->getPost('sort_by') ?? $request->getGet('sort_by') ?? 'created_at_desc';

        // Define columns for ordering
        $columns = ['o.id', 'o.order_number', 'sp.name', 'o.total_amount', 'o.status', 'o.payment_method', 'o.created_at'];
        $orderColumn = $columns[$orderColumnIndex] ?? 'o.created_at';

        // Build base query
        $builder = $db->table('orders o');
        $builder->select('o.id, o.order_number, o.total_amount, o.status, o.payment_method, o.created_at, o.qr_expires_at, o.student_id, sp.name as student_name, sp.student_id_number, sa.email as student_email, sa.google_id, sp.profile_photo, sp.photo, sp.google_photo');
        $builder->join('students_auth sa', 'o.student_id = sa.id', 'left');
        $builder->join('student_profiles sp', 'sa.id = sp.student_id', 'left');

        // Apply filters
        if (!empty($status)) {
            $builder->where('o.status', $status);
        }
        if (!empty($dateFrom)) {
            $builder->where('DATE(o.created_at) >=', $dateFrom);
        }
        if (!empty($dateTo)) {
            $builder->where('DATE(o.created_at) <=', $dateTo);
        }
        if (!empty($searchValue)) {
            $builder->groupStart()
                ->like('o.order_number', $searchValue)
                ->orLike('sp.name', $searchValue)
                ->orLike('sp.student_id_number', $searchValue)
                ->orLike('sa.email', $searchValue)
                ->groupEnd();
        }

        // Get total count without filters (for recordsTotal)
        $totalBuilder = $db->table('orders o')
            ->join('students_auth sa', 'o.student_id = sa.id', 'left')
            ->join('student_profiles sp', 'sa.id = sp.student_id', 'left');
        $recordsTotal = $totalBuilder->countAllResults();

        // Get filtered count (for recordsFiltered)
        $filteredBuilder = clone $builder;
        $recordsFiltered = $filteredBuilder->countAllResults(false);

        // Apply custom sorting - ALL status filters now show LATEST to OLDEST (DESC)
        switch ($sortBy) {
            case 'needs_action':
                // Priority sorting with newest first within each priority
                $builder->orderBy('CASE 
                    WHEN o.status = "pending" THEN 1
                    WHEN o.status = "confirmed" THEN 2  
                    WHEN o.status = "ready" THEN 3
                    WHEN o.status = "awaiting_or" THEN 4
                    WHEN o.status = "cancelled" THEN 5
                    WHEN o.status = "completed" THEN 6
                    ELSE 7
                END', 'ASC', FALSE);
                $builder->orderBy('o.created_at', 'DESC');
                break;
                
            case 'created_at_asc':
                // Oldest to newest
                $builder->orderBy('o.created_at', 'ASC');
                break;
                
            case 'amount_desc':
                // Highest amount first, then by date descending
                $builder->orderBy('o.total_amount', 'DESC');
                $builder->orderBy('o.created_at', 'DESC');
                break;
                
            case 'amount_asc':
                // Lowest amount first, then by date descending
                $builder->orderBy('o.total_amount', 'ASC');
                $builder->orderBy('o.created_at', 'DESC');
                break;
                
            case 'student_name_asc':
                // Alphabetically A-Z, then by date descending
                $builder->orderBy('sp.name', 'ASC');
                $builder->orderBy('o.created_at', 'DESC');
                break;
                
            case 'student_name_desc':
                // Alphabetically Z-A, then by date descending
                $builder->orderBy('sp.name', 'DESC');
                $builder->orderBy('o.created_at', 'DESC');
                break;
                
            case 'created_at_desc':
            default:
                // LATEST to OLDEST (newest first) - this is now the default for ALL status filter
                $builder->orderBy('o.created_at', 'DESC');
                break;
        }
        
        $builder->limit($length, $start);

        $orders = $builder->get()->getResultArray();

        // Format data for DataTables
        $data = [];
        foreach ($orders as $order) {
            // Get student profile photo using the proper photo helper
            $studentPhotoUrl = '';
            if (!empty($order['student_id'])) {
                $studentData = [
                    'id' => $order['student_id'],
                    'name' => $order['student_name'] ?? '',
                    'email' => $order['student_email'] ?? '',
                    'google_id' => $order['google_id'] ?? null,
                    'profile_photo' => $order['profile_photo'] ?? null,
                    'photo' => $order['photo'] ?? null,
                    'google_photo' => $order['google_photo'] ?? null
                ];
                $studentPhotoUrl = getStudentPhoto($studentData);
            }
            
            $statusBadge = $this->getStatusBadge($order['status']);
            $formattedDate = date('M j, Y g:i A', strtotime($order['created_at']));
            $formattedAmount = '₱' . number_format($order['total_amount'], 2);
            
            // Check if QR is expired
            $qrStatus = '';
            if ($order['qr_expires_at'] && strtotime($order['qr_expires_at']) < time()) {
                $qrStatus = ' <small class="text-danger">(QR Expired)</small>';
            }
            
            $data[] = [
                $order['id'], // 0 - Order ID for actions
                $order['order_number'], // 1 - Order number (non-clickable)
                $order['student_name'] ?: 'Unknown Student', // 2 - Student name
                $formattedAmount, // 3 - Amount
                '<span class="badge ' . $statusBadge . '">' . ucfirst($order['status']) . '</span>' . $qrStatus, // 4 - Status
                $formattedDate, // 5 - Date
                $studentPhotoUrl // 6 - Photo URL (hidden)
            ];
        }

        return $this->response->setJSON([
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data
        ]);
    }

    /**
     * Get status badge class
     */
    private function getStatusBadge($status)
    {
        $badges = [
            'pending' => 'badge-opacity-warning',
            'confirmed' => 'badge-opacity-info',
            'ready' => 'badge-opacity-success',
            'completed' => 'badge-opacity-success',
            'cancelled' => 'badge-opacity-danger'
        ];

        return $badges[$status] ?? 'badge-opacity-secondary';
    }



    /**
     * Process order completion from QR scanning or manual completion
     * This endpoint is used by the admin interface modals
     */
    public function processCompletion()
    {
        if (!session()->get('admin_logged_in')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $input = $this->request->getJSON(true) ?: $this->request->getPost();
        $orderId = $input['order_id'] ?? null;
        $confirm = $input['confirm'] ?? false;

        log_message('info', "[ORDER-COMPLETION] Processing completion for order {$orderId}");

        if (!$orderId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Order ID is required'
            ]);
        }

        if (!$confirm) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Completion confirmation is required'
            ]);
        }

        // Use the existing updateOrderStatus logic but call it directly
        try {
            // Get current order details
            $db = \Config\Database::connect();
            $currentOrder = $db->table('orders o')
                ->select('o.*, sp.name as student_name, sa.email as student_email')
                ->join('students_auth sa', 'o.student_id = sa.id', 'left')
                ->join('student_profiles sp', 'sa.id = sp.student_id', 'left')
                ->where('o.id', $orderId)
                ->get()->getRowArray();
            
            if (!$currentOrder) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Order not found'
                ]);
            }

            // Update order status to completed
            $updated = $this->orderModel->updateStatus($orderId, 'completed');
            
            if ($updated) {
                $adminId = session()->get('admin_id');
                
                // Update completion timestamp
                $updateData = [
                    'updated_at' => date('Y-m-d H:i:s'),
                    'admin_verified_by' => $adminId,
                    'admin_verified_at' => date('Y-m-d H:i:s')
                ];
                $db->table('orders')->where('id', $orderId)->update($updateData);
                
                // Send comprehensive notification
                if ($currentOrder['student_id']) {
                    try {
                        log_message('info', "[ORDER-COMPLETION] Sending completion notification to student {$currentOrder['student_id']}");
                        
                        $result = $this->notificationService->notifyStudentOrderUpdate(
                            $orderId,
                            $currentOrder['student_id'],
                            'completed',
                            ['completed_by' => 'admin', 'completion_method' => 'qr_scan']
                        );
                        
                        if ($result) {
                            log_message('info', "[ORDER-COMPLETION] Completion notification sent successfully");
                        } else {
                            log_message('error', "[ORDER-COMPLETION] Failed to send completion notification");
                        }
                    } catch (\Exception $e) {
                        log_message('error', "[ORDER-COMPLETION] Error sending completion notification: " . $e->getMessage());
                    }
                }
                
                log_message('info', "[ORDER-COMPLETION] Order {$orderId} completed successfully by admin {$adminId}");
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Order completed successfully! Student has been notified.'
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to update order status to completed'
                ]);
            }
            
        } catch (\Exception $e) {
            log_message('error', "[ORDER-COMPLETION] Error: " . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error completing order: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Cancel order with notification
     * This endpoint is used by the admin interface modals
     */
    public function cancel()
    {
        if (!session()->get('admin_logged_in')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $input = $this->request->getJSON(true) ?: $this->request->getPost();
        $orderId = $input['order_id'] ?? null;
        $reason = $input['reason'] ?? 'Cancelled by admin';
        $sendNotification = $input['send_notification'] ?? true;

        log_message('info', "[ORDER-CANCELLATION] Processing cancellation for order {$orderId}, reason: {$reason}");

        if (!$orderId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Order ID is required'
            ]);
        }

        // Use the existing updateOrderStatus logic but call it directly
        try {
            // Get current order details
            $db = \Config\Database::connect();
            $currentOrder = $db->table('orders o')
                ->select('o.*, sp.name as student_name, sa.email as student_email')
                ->join('students_auth sa', 'o.student_id = sa.id', 'left')
                ->join('student_profiles sp', 'sa.id = sp.student_id', 'left')
                ->where('o.id', $orderId)
                ->get()->getRowArray();
            
            if (!$currentOrder) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Order not found'
                ]);
            }

            // Update order status to cancelled
            $updated = $this->orderModel->updateStatus($orderId, 'cancelled');
            
            if ($updated) {
                $adminId = session()->get('admin_id');
                
                // Update cancellation details
                $updateData = [
                    'updated_at' => date('Y-m-d H:i:s'),
                    'cancelled_at' => date('Y-m-d H:i:s'),
                    'admin_verified_by' => $adminId
                ];
                $db->table('orders')->where('id', $orderId)->update($updateData);
                
                // Send comprehensive notification
                if ($sendNotification && $currentOrder['student_id']) {
                    try {
                        log_message('info', "[ORDER-CANCELLATION] Sending cancellation notification to student {$currentOrder['student_id']}");
                        
                        $result = $this->notificationService->notifyStudentOrderUpdate(
                            $orderId,
                            $currentOrder['student_id'],
                            'cancelled',
                            ['reason' => $reason, 'cancelled_by' => 'admin']
                        );
                        
                        if ($result) {
                            log_message('info', "[ORDER-CANCELLATION] Cancellation notification sent successfully");
                        } else {
                            log_message('error', "[ORDER-CANCELLATION] Failed to send cancellation notification");
                        }
                    } catch (\Exception $e) {
                        log_message('error', "[ORDER-CANCELLATION] Error sending cancellation notification: " . $e->getMessage());
                    }
                }
                
                log_message('info', "[ORDER-CANCELLATION] Order {$orderId} cancelled successfully by admin {$adminId}");
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Order cancelled successfully! Student has been notified.'
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to cancel order'
                ]);
            }
            
        } catch (\Exception $e) {
            log_message('error', "[ORDER-CANCELLATION] Error: " . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error cancelling order: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Process QR code upload for order verification
     * Shows modal if order is not ready for pickup
     */
    public function processQRUpload()
    {
        if (!session()->get('admin_logged_in')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        try {
            $file = $this->request->getFile('qr_image');
            
            if (!$file || !$file->isValid()) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'No valid QR code image uploaded'
                ]);
            }

            // Read and decode QR from uploaded file
            $qrContent = $this->decodeQRFromImage($file);
            
            if (!$qrContent) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Could not read QR code from uploaded image'
                ]);
            }

            return $this->processQRContent($qrContent);

        } catch (\Exception $e) {
            log_message('error', 'QR Upload processing error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error processing QR code: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Process QR code from manual text entry
     * Shows modal if order is not ready for pickup
     */
    public function processQRText()
    {
        if (!session()->get('admin_logged_in')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        try {
            $input = $this->request->getJSON(true) ?: $this->request->getPost();
            $qrContent = $input['qr_text'] ?? null;
            
            if (empty($qrContent)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'QR code text is required'
                ]);
            }

            return $this->processQRContent($qrContent);

        } catch (\Exception $e) {
            log_message('error', 'QR Text processing error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error processing QR code: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Process QR code from camera scan
     * Shows modal if order is not ready for pickup
     */
    public function processQRCamera()
    {
        if (!session()->get('admin_logged_in')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        try {
            $input = $this->request->getJSON(true) ?: $this->request->getPost();
            $qrContent = $input['qr_data'] ?? null;
            
            if (empty($qrContent)) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'QR code data is required'
                ]);
            }

            return $this->processQRContent($qrContent);

        } catch (\Exception $e) {
            log_message('error', 'QR Camera processing error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error processing QR code: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Core QR content processing method
     * Determines if it's an order QR and shows appropriate response
     */
    private function processQRContent($qrContent)
    {
        try {
            // Try to decode QR content as JSON
            $qrData = json_decode($qrContent, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                // If not JSON, try to extract order ID from simple format
                if (preg_match('/ORDER[_\-]?(\d+)/i', $qrContent, $matches)) {
                    $orderId = (int)$matches[1];
                } else {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Invalid QR code format. This appears to be a non-order QR code.',
                        'qr_type' => 'unknown'
                    ]);
                }
            } else {
                // JSON format QR code
                $orderId = $qrData['id'] ?? ($qrData['order_id'] ?? null);
                
                if (!$orderId) {
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'QR code does not contain valid order information',
                        'qr_type' => 'invalid_order'
                    ]);
                }
            }

            // Get order details from database
            $db = \Config\Database::connect();
            $order = $db->table('orders o')
                ->select('o.*, sp.name as student_name, sp.student_id_number, sa.email as student_email')
                ->join('students_auth sa', 'o.student_id = sa.id', 'left')
                ->join('student_profiles sp', 'sa.id = sp.student_id', 'left')
                ->where('o.id', $orderId)
                ->get()->getRowArray();

            if (!$order) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Order not found in system. Order ID: ' . $orderId,
                    'qr_type' => 'order_not_found'
                ]);
            }

            // Get order items for display
            $orderItems = $db->table('order_items oi')
                ->select('oi.quantity, oi.price, p.name as product_name, p.image')
                ->join('products p', 'oi.product_id = p.id', 'left')
                ->where('oi.order_id', $orderId)
                ->get()->getResultArray();

            $order['items'] = $orderItems;
            
            // Check order status - show modal if not ready for pickup
            if ($order['status'] === 'ready' || $order['status'] === 'completed') {
                // Order is ready - process normally
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Order is ready for pickup!',
                    'qr_type' => 'order_ready',
                    'order' => $order,
                    'action' => 'process_pickup'
                ]);
            } else {
                // Order is NOT ready - show modal with order details
                $statusMessages = [
                    'pending' => 'Order is still pending confirmation.',
                    'confirmed' => 'Order has been confirmed but is not yet ready for pickup.',
                    'cancelled' => 'This order has been cancelled.'
                ];
                
                $statusMessage = $statusMessages[$order['status']] ?? 'Order status: ' . $order['status'];
                
                // Generate modal HTML for not-ready orders
                $modalData = [
                    'order' => $order,
                    'status_message' => $statusMessage,
                    'can_mark_ready' => in_array($order['status'], ['confirmed']) // Only confirmed orders can be marked ready
                ];
                
                $modalHtml = view('admin/orders/qr_not_ready_modal', $modalData);
                
                return $this->response->setJSON([
                    'success' => false,
                    'message' => $statusMessage,
                    'qr_type' => 'order_not_ready',
                    'order' => $order,
                    'modal_html' => $modalHtml,
                    'show_modal' => true,
                    'action' => 'show_not_ready_modal'
                ]);
            }

        } catch (\Exception $e) {
            log_message('error', 'QR Content processing error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error processing QR code content: ' . $e->getMessage(),
                'qr_type' => 'processing_error'
            ]);
        }
    }

    /**
     * Generate PDF receipt for an order
     */
    public function receiptPDF($orderId = null)
    {
        if (!session()->get('admin_logged_in')) {
            return redirect()->to('/admin/login');
        }

        if (!$orderId) {
            return redirect()->to('/admin/orders')->with('error', 'Order ID is required');
        }

        try {
            $db = \Config\Database::connect();
            
            // Get order with comprehensive details
            $order = $db->table('orders o')
                ->select('o.*, sa.email, sa.google_id, sp.name as student_name, sp.student_id_number, 
                         sp.profile_photo, sp.photo, sp.google_photo, sp.program as course, sp.college, sp.phone as contact_number')
                ->join('students_auth sa', 'o.student_id = sa.id', 'left')
                ->join('student_profiles sp', 'o.student_id = sp.student_id', 'left')
                ->where('o.id', $orderId)
                ->get()->getRowArray();

            if (!$order) {
                return redirect()->to('/admin/orders')->with('error', 'Order not found');
            }

            // Get order items with product details
            $orderItems = $db->table('order_items oi')
                ->select('oi.*, p.name as product_name, p.price, p.image as image_url, c.name as category_name, p.description as product_description')
                ->join('products p', 'oi.product_id = p.id', 'left')
                ->join('categories c', 'p.category_id = c.id', 'left')
                ->where('oi.order_id', $orderId)
                ->get()->getResultArray();
            
            // Get cashier info (current admin)
            $adminId = session()->get('admin_id');
            $cashier = $db->table('admins')->where('id', $adminId)->get()->getRowArray();
            
            // Prepare student info array
            $studentInfo = [
                'name' => $order['student_name'],
                'student_id_number' => $order['student_id_number'],
                'auth_email' => $order['email'],
                'phone' => $order['contact_number'],
                'course' => $order['course'],
                'college' => $order['college']
            ];
            
            // Generate PDF using PDFService
            $pdfService = new \App\Services\PDFService();
            return $pdfService->generateReceipt($order, $orderItems, $studentInfo, $cashier);
            
        } catch (\Exception $e) {
            log_message('error', 'PDF Receipt generation error: ' . $e->getMessage());
            return redirect()->to('/admin/orders')->with('error', 'Failed to generate PDF receipt');
        }
    }
    
    /**
     * Export orders to PDF report
     */
    public function export()
    {
        // Check admin authentication
        if (!session()->get('admin_logged_in')) {
            return redirect()->to('/admin/login')->with('error', 'Please log in to access admin panel.');
        }

        // Set memory and time limits for export
        ini_set('memory_limit', '1024M');
        ini_set('max_execution_time', 300);
        set_time_limit(300);

        try {
            log_message('info', '[ADMIN-ORDERS-EXPORT] Starting orders export');
            
            // Get all orders with student details
            $db = \Config\Database::connect();
            
            $orders = $db->table('orders o')
                ->select('o.*, sa.email, sp.name as student_name, sp.student_id_number, sp.department, sp.phone')
                ->join('students_auth sa', 'o.student_id = sa.id', 'left')
                ->join('student_profiles sp', 'o.student_id = sp.student_id', 'left')
                ->orderBy('o.created_at', 'DESC')
                ->limit(500) // Limit for performance
                ->get()->getResultArray();
            
            log_message('info', '[ADMIN-ORDERS-EXPORT] Found ' . count($orders) . ' orders to export');
            
            if (empty($orders)) {
                return $this->generateOrdersCSV([], 'No orders found to export');
            }
            
            // Get order statistics
            $statistics = $this->getOrderStatistics();
            
            // Try PDF generation
            try {
                log_message('info', '[ADMIN-ORDERS-EXPORT] Attempting PDF generation...');
                
                // Load DOMPDF
                $vendorAutoload = ROOTPATH . 'vendor/autoload.php';
                if (!file_exists($vendorAutoload)) {
                    throw new \Exception('Composer autoloader not found');
                }
                require_once $vendorAutoload;
                
                if (!class_exists('\\Dompdf\\Dompdf')) {
                    throw new \Exception('DOMPDF not installed');
                }
                
                // Create PDF
                $options = new \Dompdf\Options();
                $options->set('defaultFont', 'DejaVu Sans');
                $options->set('isRemoteEnabled', false);
                $options->set('isPhpEnabled', false);
                
                $dompdf = new \Dompdf\Dompdf($options);
                
                // Generate HTML
                $html = $this->generateOrdersHTML($orders, $statistics);
                
                // Generate PDF
                $dompdf->loadHtml($html);
                $dompdf->setPaper('A4', 'landscape');
                $dompdf->render();
                
                $pdfOutput = $dompdf->output();
                $pdfSize = strlen($pdfOutput);
                
                if ($pdfSize < 1000) {
                    throw new \Exception('PDF output too small');
                }
                
                log_message('info', '[ADMIN-ORDERS-EXPORT] PDF generated successfully (size: ' . $pdfSize . ' bytes)');
                
                // Return PDF
                $filename = 'Orders_Report_' . date('Y-m-d_H-i-s') . '.pdf';
                
                $this->response->setHeader('Content-Type', 'application/pdf');
                $this->response->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"');
                $this->response->setHeader('Content-Length', (string)$pdfSize);
                $this->response->setHeader('Cache-Control', 'no-cache, must-revalidate');
                
                return $this->response->setBody($pdfOutput);
                
            } catch (\Exception $e) {
                log_message('error', '[ADMIN-ORDERS-EXPORT] PDF generation failed: ' . $e->getMessage());
                
                // Fallback to CSV
                return $this->generateOrdersCSV($orders, $statistics, 'PDF generation failed: ' . $e->getMessage());
            }
            
        } catch (\Exception $e) {
            log_message('error', '[ADMIN-ORDERS-EXPORT] Export failed: ' . $e->getMessage());
            
            // Final fallback
            return $this->generateOrdersCSV([], null, 'Export failed: ' . $e->getMessage());
        }
    }
    
    /**
     * Generate HTML for orders PDF export
     */
    private function generateOrdersHTML($orders, $statistics)
    {
        $generatedDate = date('F j, Y \\a\\t g:i A');
        $totalOrders = count($orders);
        
        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Orders Report</title>
    <style>
        body { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 11px; margin: 15px; color: #333; }
        .header { background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%); color: white; padding: 20px; text-align: center; margin-bottom: 20px; border-radius: 8px; }
        .header h1 { margin: 0 0 5px 0; font-size: 24px; font-weight: bold; }
        .header p { margin: 0; font-size: 14px; opacity: 0.9; }
        .stats-grid { display: table; width: 100%; margin-bottom: 20px; }
        .stat-row { display: table-row; }
        .stat-cell { display: table-cell; background: #f8f9fa; border: 1px solid #dee2e6; padding: 12px; text-align: center; vertical-align: middle; width: 20%; }
        .stat-number { font-size: 18px; font-weight: bold; color: #1e40af; }
        .stat-label { font-size: 10px; color: #666; margin-top: 3px; }
        .data-table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 9px; }
        .data-table th { background: #1e40af; color: white; padding: 8px 4px; text-align: left; border: 1px solid #1e40af; font-weight: bold; }
        .data-table td { padding: 6px 4px; border: 1px solid #dee2e6; vertical-align: top; }
        .data-table tbody tr:nth-child(even) { background: #f8f9fa; }
        .status-pending { color: #d97706; background: #fef3c7; padding: 2px 4px; border-radius: 3px; }
        .status-confirmed { color: #0891b2; background: #cffafe; padding: 2px 4px; border-radius: 3px; }
        .status-ready { color: #059669; background: #d1fae5; padding: 2px 4px; border-radius: 3px; }
        .status-completed { color: #16a34a; background: #dcfce7; padding: 2px 4px; border-radius: 3px; }
        .status-cancelled { color: #dc2626; background: #fee2e2; padding: 2px 4px; border-radius: 3px; }
        .footer { margin-top: 20px; text-align: center; color: #666; font-size: 10px; border-top: 1px solid #dee2e6; padding-top: 10px; }
        .section-title { font-size: 14px; font-weight: bold; color: #1e40af; margin: 15px 0 8px 0; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Orders Report</h1>
        <p>Camarines Sur Polytechnic Colleges - PRODAXSYS</p>
        <p>Generated: ' . $generatedDate . '</p>
    </div>
    
    <div class="section-title">Statistics Overview</div>
    <div class="stats-grid">
        <div class="stat-row">
            <div class="stat-cell">
                <div class="stat-number">' . $statistics['total_orders'] . '</div>
                <div class="stat-label">Total Orders</div>
            </div>
            <div class="stat-cell">
                <div class="stat-number">' . $statistics['pending'] . '</div>
                <div class="stat-label">Pending</div>
            </div>
            <div class="stat-cell">
                <div class="stat-number">' . $statistics['confirmed'] . '</div>
                <div class="stat-label">Confirmed</div>
            </div>
            <div class="stat-cell">
                <div class="stat-number">' . $statistics['completed'] . '</div>
                <div class="stat-label">Completed</div>
            </div>
            <div class="stat-cell">
                <div class="stat-number">₱' . number_format($statistics['total_revenue'], 2) . '</div>
                <div class="stat-label">Total Revenue</div>
            </div>
        </div>
    </div>
    
    <div class="section-title">Orders List (' . $totalOrders . ' records)</div>';
    
    if (empty($orders)) {
        $html .= '<p style="text-align: center; color: #666; font-style: italic; padding: 40px;">No orders found.</p>';
    } else {
        $html .= '<table class="data-table">
            <thead>
                <tr>
                    <th style="width: 10%;">Order #</th>
                    <th style="width: 15%;">Student</th>
                    <th style="width: 10%;">Student ID</th>
                    <th style="width: 15%;">Email</th>
                    <th style="width: 10%;">Amount</th>
                    <th style="width: 10%;">Status</th>
                    <th style="width: 10%;">Order Date</th>
                    <th style="width: 10%;">Payment</th>
                    <th style="width: 10%;">Contact</th>
                </tr>
            </thead>
            <tbody>';
        
        foreach ($orders as $order) {
            $status = ucfirst($order['status'] ?? 'pending');
            $statusClass = 'status-' . strtolower($status);
            
            $html .= '<tr>
                <td>' . htmlspecialchars($order['order_number'] ?? 'N/A') . '</td>
                <td>' . htmlspecialchars($order['student_name'] ?? 'N/A') . '</td>
                <td>' . htmlspecialchars($order['student_id_number'] ?? 'N/A') . '</td>
                <td>' . htmlspecialchars($order['email'] ?? 'N/A') . '</td>
                <td>₱' . number_format($order['total_amount'] ?? 0, 2) . '</td>
                <td><span class="' . $statusClass . '">' . htmlspecialchars($status) . '</span></td>
                <td>' . ($order['created_at'] ? date('M j, Y', strtotime($order['created_at'])) : 'N/A') . '</td>
                <td>' . htmlspecialchars(ucfirst($order['payment_method'] ?? 'N/A')) . '</td>
                <td>' . htmlspecialchars($order['phone'] ?? 'N/A') . '</td>
            </tr>';
        }
        
        $html .= '</tbody>
        </table>';
    }
    
    $html .= '
    <div class="footer">
        <p><strong>Orders Report</strong></p>
        <p>Camarines Sur Polytechnic Colleges - PRODAXSYS</p>
        <p>Generated on ' . $generatedDate . ' | Total Records: ' . $totalOrders . '</p>
        <p>PRODAXSYS v1.0 - Product Management System</p>
    </div>
</body>
</html>';
    
    return $html;
    }
    
    /**
     * Generate CSV fallback for orders
     */
    private function generateOrdersCSV($orders, $statistics = null, $errorMessage = null)
    {
        log_message('info', '[ADMIN-ORDERS-CSV] Generating CSV fallback');
        
        if ($statistics === null) {
            $statistics = $this->getOrderStatistics();
        }
        
        $filename = 'Orders_Report_' . date('Y-m-d_H-i-s') . '.csv';
        
        // Set CSV headers
        $this->response->setHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->response->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"');
        $this->response->setHeader('Cache-Control', 'no-cache, must-revalidate');
        
        // Create CSV content
        $csvContent = "\xEF\xBB\xBF"; // UTF-8 BOM
        $output = fopen('php://temp', 'r+');
        
        // Add header
        fputcsv($output, ['Orders Report - Generated: ' . date('Y-m-d H:i:s')]);
        
        if ($errorMessage) {
            fputcsv($output, ['ERROR: ' . $errorMessage]);
        }
        
        fputcsv($output, ['']);
        fputcsv($output, ['STATISTICS']);
        fputcsv($output, ['Total Orders', $statistics['total_orders']]);
        fputcsv($output, ['Pending', $statistics['pending']]);
        fputcsv($output, ['Confirmed', $statistics['confirmed']]);
        fputcsv($output, ['Completed', $statistics['completed']]);
        fputcsv($output, ['Total Revenue', '₱' . number_format($statistics['total_revenue'], 2)]);
        fputcsv($output, ['']);
        
        // Add headers
        fputcsv($output, [
            'Order Number',
            'Student Name',
            'Student ID',
            'Email',
            'Department',
            'Phone',
            'Total Amount',
            'Payment Method',
            'Status',
            'Order Date',
            'Special Instructions'
        ]);
        
        // Add data
        foreach ($orders as $order) {
            fputcsv($output, [
                $order['order_number'] ?? 'N/A',
                $order['student_name'] ?? 'N/A',
                $order['student_id_number'] ?? 'N/A',
                $order['email'] ?? 'N/A',
                $order['department'] ?? 'N/A',
                $order['phone'] ?? 'N/A',
                '₱' . number_format($order['total_amount'] ?? 0, 2),
                ucfirst($order['payment_method'] ?? 'N/A'),
                ucfirst($order['status'] ?? 'pending'),
                $order['created_at'] ? date('M j, Y H:i', strtotime($order['created_at'])) : 'N/A',
                $order['special_instructions'] ?? 'N/A'
            ]);
        }
        
        // Get content
        rewind($output);
        $csvContent .= stream_get_contents($output);
        fclose($output);
        
        return $this->response->setBody($csvContent);
    }
    
    /**
     * Get order statistics
     */
    private function getOrderStatistics()
    {
        try {
            $db = \Config\Database::connect();
            
            // Get total count
            $totalOrders = $db->table('orders')->countAllResults();
            
            // Get status counts
            $statusCounts = $db->table('orders')
                ->select('status, COUNT(*) as count')
                ->groupBy('status')
                ->get()->getResultArray();
            
            $statistics = [
                'total_orders' => $totalOrders,
                'pending' => 0,
                'confirmed' => 0,
                'ready' => 0,
                'completed' => 0,
                'cancelled' => 0,
                'total_revenue' => 0
            ];
            
            // Fill status counts
            foreach ($statusCounts as $row) {
                $status = $row['status'] ?? 'pending';
                if (isset($statistics[$status])) {
                    $statistics[$status] = (int)$row['count'];
                }
            }
            
            // Get revenue (completed orders only)
            $revenueResult = $db->table('orders')
                ->selectSum('total_amount', 'revenue')
                ->where('status', 'completed')
                ->get()->getRow();
            
            $statistics['total_revenue'] = (float)($revenueResult->revenue ?? 0);
            
            return $statistics;
            
        } catch (\Exception $e) {
            log_message('error', '[ADMIN-ORDERS-STATS] Error: ' . $e->getMessage());
            return [
                'total_orders' => 0,
                'pending' => 0,
                'confirmed' => 0,
                'ready' => 0,
                'completed' => 0,
                'cancelled' => 0,
                'total_revenue' => 0
            ];
        }
    }

    // ================================
    // EXPORT FUNCTIONS
    // ================================

    /**
     * Export orders report to PDF
     */
    public function exportOrdersReport()
    {
        if (!session()->get('admin_logged_in')) {
            return redirect()->to('/admin/login');
        }

        try {
            log_message('info', '[ORDERS-EXPORT] Starting orders export...');

            $db = \Config\Database::connect();
            
            // Get comprehensive order data
            $ordersData = $db->query("
                SELECT 
                    o.order_number,
                    DATE_FORMAT(o.created_at, '%Y-%m-%d %H:%i:%s') as order_date,
                    COALESCE(sp.name, 'Guest Customer') as customer_name,
                    COALESCE(sa.email, 'No Email') as customer_email,
                    COALESCE(sp.student_id_number, 'N/A') as student_id,
                    COALESCE(sp.college, 'Not Specified') as college,
                    o.total_amount,
                    UPPER(o.status) as status,
                    COALESCE(o.payment_method, 'Cash') as payment_method,
                    GROUP_CONCAT(CONCAT(p.name, ' (Qty: ', oi.quantity, ')') SEPARATOR ', ') as items,
                    COUNT(oi.id) as item_count
                FROM orders o
                LEFT JOIN students_auth sa ON o.student_id = sa.id
                LEFT JOIN student_profiles sp ON sa.id = sp.student_id
                LEFT JOIN order_items oi ON o.id = oi.order_id
                LEFT JOIN products p ON oi.product_id = p.id
                GROUP BY o.id
                ORDER BY o.created_at DESC
                LIMIT 500
            ")->getResultArray();

            // Get summary statistics
            $statistics = $this->getOrderStatistics();

            return $this->pdfService->generateSalesReport($ordersData, date('Y-m-01'), date('Y-m-d'));

        } catch (\Exception $e) {
            log_message('error', '[ORDERS-EXPORT] Export failed: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Failed to generate orders report: ' . $e->getMessage());
        }
    }

    /**
     * Generate receipt for specific order
     */
    public function generateReceipt($orderId)
    {
        if (!session()->get('admin_logged_in')) {
            return redirect()->to('/admin/login');
        }

        try {
            log_message('info', '[ORDERS-RECEIPT] Generating receipt for order: ' . $orderId);

            $db = \Config\Database::connect();
            
            // Get order data with customer info
            $order = $db->table('orders o')
                ->select('o.*, sa.email, sp.name as customer_name, sp.student_id_number, sp.college, sp.phone')
                ->join('students_auth sa', 'o.student_id = sa.id', 'left')
                ->join('student_profiles sp', 'o.student_id = sp.student_id', 'left')
                ->where('o.id', $orderId)
                ->get()->getRowArray();

            if (!$order) {
                return redirect()->back()->with('error', 'Order not found.');
            }

            // Get order items
            $orderItems = $db->table('order_items oi')
                ->select('oi.*, p.name as product_name')
                ->join('products p', 'oi.product_id = p.id')
                ->where('oi.order_id', $orderId)
                ->get()->getResultArray();

            $order['items'] = $orderItems;

            // Customer data
            $customerData = [
                'name' => $order['customer_name'] ?? 'Guest Customer',
                'email' => $order['email'] ?? '',
                'student_id' => $order['student_id_number'] ?? '',
                'college' => $order['college'] ?? ''
            ];

            return $this->pdfService->generateStudentReceipt($order, $customerData);

        } catch (\Exception $e) {
            log_message('error', '[ORDERS-RECEIPT] Receipt generation failed: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Failed to generate receipt: ' . $e->getMessage());
        }
    }

    /**
     * Export daily sales summary
     */
    public function exportDailySummary($date = null)
    {
        if (!session()->get('admin_logged_in')) {
            return redirect()->to('/admin/login');
        }

        $targetDate = $date ? date('Y-m-d', strtotime($date)) : date('Y-m-d');

        try {
            log_message('info', '[ORDERS-DAILY] Exporting daily summary for: ' . $targetDate);

            $db = \Config\Database::connect();
            
            // Get daily orders
            $dailyOrders = $db->query("
                SELECT 
                    o.order_number,
                    TIME(o.created_at) as order_time,
                    COALESCE(sp.name, 'Guest') as customer_name,
                    o.total_amount,
                    o.status,
                    COUNT(oi.id) as item_count
                FROM orders o
                LEFT JOIN students_auth sa ON o.student_id = sa.id
                LEFT JOIN student_profiles sp ON sa.id = sp.student_id
                LEFT JOIN order_items oi ON o.id = oi.order_id
                WHERE DATE(o.created_at) = ?
                GROUP BY o.id
                ORDER BY o.created_at ASC
            ", [$targetDate])->getResultArray();

            // Calculate daily totals
            $dailyStats = [
                'date' => $targetDate,
                'total_orders' => count($dailyOrders),
                'total_revenue' => array_sum(array_column(array_filter($dailyOrders, fn($order) => $order['status'] === 'completed'), 'total_amount')),
                'completed_orders' => count(array_filter($dailyOrders, fn($order) => $order['status'] === 'completed')),
                'pending_orders' => count(array_filter($dailyOrders, fn($order) => in_array($order['status'], ['pending', 'confirmed', 'ready'])))
            ];

            return $this->pdfService->generateSalesReport($dailyOrders, $targetDate, $targetDate);

        } catch (\Exception $e) {
            log_message('error', '[ORDERS-DAILY] Daily summary export failed: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Failed to generate daily summary: ' . $e->getMessage());
        }
    }

    /**
     * Delete/Remove order (Admin only)
     */
    public function delete($orderId = null)
    {
        if (!session()->get('admin_logged_in')) {
            return $this->response->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $input = $this->request->getJSON(true) ?: $this->request->getPost();
        $orderId = $orderId ?: ($input['order_id'] ?? null);
        $reason = $input['reason'] ?? 'Deleted by admin';
        $confirm = $input['confirm'] ?? false;

        log_message('info', "[ORDER-DELETE] Processing deletion for order {$orderId}, reason: {$reason}");

        if (!$orderId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Order ID is required'
            ]);
        }

        if (!$confirm) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Deletion confirmation is required'
            ]);
        }

        try {
            $db = \Config\Database::connect();
            
            // Get order details before deletion
            $order = $db->table('orders o')
                ->select('o.*, sp.name as student_name, sa.email as student_email')
                ->join('students_auth sa', 'o.student_id = sa.id', 'left')
                ->join('student_profiles sp', 'sa.id = sp.student_id', 'left')
                ->where('o.id', $orderId)
                ->get()->getRowArray();
            
            if (!$order) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Order not found'
                ]);
            }

            // Start transaction
            $db->transStart();
            
            try {
                // Delete order items first (foreign key constraint)
                $db->table('order_items')->where('order_id', $orderId)->delete();
                
                // Delete the order
                $deleted = $db->table('orders')->where('id', $orderId)->delete();
                
                if (!$deleted) {
                    throw new \Exception('Failed to delete order from database');
                }
                
                $db->transCommit();
                
                $adminId = session()->get('admin_id');
                
                // Log the deletion
                log_message('info', "[ORDER-DELETE] Order {$orderId} (#{$order['order_number']}) deleted by admin {$adminId}. Reason: {$reason}");
                
                // Send notification to student if they have an account
                if ($order['student_id']) {
                    try {
                        $result = $this->notificationService->notifyStudentOrderUpdate(
                            $orderId,
                            $order['student_id'],
                            'deleted',
                            [
                                'reason' => $reason,
                                'deleted_by' => 'admin',
                                'order_number' => $order['order_number'],
                                'original_amount' => $order['total_amount']
                            ]
                        );
                        
                        if ($result) {
                            log_message('info', "[ORDER-DELETE] Deletion notification sent to student {$order['student_id']}");
                        }
                    } catch (\Exception $e) {
                        log_message('error', "[ORDER-DELETE] Failed to send deletion notification: " . $e->getMessage());
                    }
                }
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => "Order #{$order['order_number']} has been permanently deleted. Student has been notified."
                ]);
                
            } catch (\Exception $e) {
                $db->transRollback();
                throw $e;
            }
            
        } catch (\Exception $e) {
            log_message('error', "[ORDER-DELETE] Error deleting order: " . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error deleting order: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Update order status with comprehensive notifications (POST method)
     * This method is specifically for POST requests to handle order completion from QR modal
     */
    public function postUpdateOrderStatus()
    {
        // Delegate to the main updateOrderStatus method
        return $this->updateOrderStatus();
    }

    /**
     * API endpoint for getting order list with filters (AJAX)
     * Used by the orders management page for card view
     */
    public function apiList()
    {
        try {
            // Auto-expire any orders with expired QR codes (on-the-fly validation)
            $this->orderModel->checkAndExpireOrders();

            $db = \Config\Database::connect();
            
            // Get filters from request - Support both GET params and JSON body
            $jsonInput = $this->request->getJSON(true) ?: [];
            $status = $this->request->getGet('status') ?? $this->request->getPost('status') ?? ($jsonInput['status'] ?? '');
            $searchTerm = $this->request->getGet('search') ?? $this->request->getPost('search') ?? ($jsonInput['search'] ?? '');
            $dateFrom = $this->request->getGet('date_from') ?? $this->request->getPost('date_from') ?? ($jsonInput['date_from'] ?? '');
            $dateTo = $this->request->getGet('date_to') ?? $this->request->getPost('date_to') ?? ($jsonInput['date_to'] ?? '');
            $sortBy = $this->request->getGet('sort_by') ?? $this->request->getPost('sort_by') ?? ($jsonInput['sort_by'] ?? 'created_at_desc');
            
            log_message('info', '[ORDERS-API-LIST] Filters: status=' . ($status ?? 'all') . ', search=' . ($searchTerm ?? 'none') . ', sort=' . $sortBy);
            
            // Build query - SELECT ALL PHOTO FIELDS for photo helper
            $builder = $db->table('orders o')
                ->select('o.*, sa.email, sa.google_id, sp.name as student_name, sp.student_id_number, sp.phone as contact_number, sp.profile_photo, sp.photo, sp.google_photo')
                ->join('students_auth sa', 'o.student_id = sa.id', 'left')
                ->join('student_profiles sp', 'o.student_id = sp.student_id', 'left');
            
            // Apply status filter
            if ($status && $status !== 'all') {
                $builder->where('o.status', $status);
            }
            
            // Apply search filter
            if ($searchTerm) {
                $builder->groupStart()
                    ->like('o.order_number', $searchTerm)
                    ->orLike('sp.name', $searchTerm)
                    ->orLike('sa.email', $searchTerm)
                    ->orLike('sp.student_id_number', $searchTerm)
                    ->groupEnd();
            }
            
            // Apply date range filter
            if ($dateFrom) {
                $builder->where('DATE(o.created_at) >=', $dateFrom);
            }
            if ($dateTo) {
                $builder->where('DATE(o.created_at) <=', $dateTo);
            }
            
            // Apply sorting - ALL status filters now show LATEST to OLDEST (DESC)
            switch ($sortBy) {
                case 'needs_action':
                    // Priority: pending(1) → confirmed(2) → ready(3) → awaiting_or(4) → cancelled(5) → completed(6)
                    $builder->orderBy('CASE 
                        WHEN o.status = "pending" THEN 1
                        WHEN o.status = "confirmed" THEN 2  
                        WHEN o.status = "ready" THEN 3
                        WHEN o.status = "awaiting_or" THEN 4
                        WHEN o.status = "cancelled" THEN 5
                        WHEN o.status = "completed" THEN 6
                        ELSE 7
                    END', 'ASC', FALSE);
                    $builder->orderBy('o.created_at', 'DESC');
                    break;
                    
                case 'created_at_asc':
                    // Oldest to newest
                    $builder->orderBy('o.created_at', 'ASC');
                    break;
                    
                case 'amount_desc':
                    // Highest amount first, then by date descending
                    $builder->orderBy('o.total_amount', 'DESC');
                    $builder->orderBy('o.created_at', 'DESC');
                    break;
                    
                case 'amount_asc':
                    // Lowest amount first, then by date descending
                    $builder->orderBy('o.total_amount', 'ASC');
                    $builder->orderBy('o.created_at', 'DESC');
                    break;
                    
                case 'student_name_asc':
                    // Alphabetically A-Z, then by date descending
                    $builder->orderBy('sp.name', 'ASC');
                    $builder->orderBy('o.created_at', 'DESC');
                    break;
                    
                case 'student_name_desc':
                    // Alphabetically Z-A, then by date descending
                    $builder->orderBy('sp.name', 'DESC');
                    $builder->orderBy('o.created_at', 'DESC');
                    break;
                    
                case 'created_at_desc':
                default:
                    // LATEST to OLDEST (newest first) - this is now the default for ALL status filter
                    $builder->orderBy('o.created_at', 'DESC');
                    break;
            }
            
            // Get results
            $orders = $builder->get()->getResultArray();
            
            log_message('info', '[ORDERS-API-LIST] Returning ' . count($orders) . ' orders');
            
            // Format orders for frontend
            foreach ($orders as &$order) {
                $order['formatted_date'] = date('M j, Y g:i A', strtotime($order['created_at']));
                $order['formatted_amount'] = '₱' . number_format($order['total_amount'], 2);
                $order['status_badge_class'] = $this->getStatusBadgeClass($order['status']);
                $order['days_old'] = floor((time() - strtotime($order['created_at'])) / 86400);
                
                // Fetch order items for this order
                $orderItems = $db->table('order_items oi')
                    ->select('oi.id, oi.order_id, oi.product_id, oi.quantity, oi.price, oi.selected_variations, p.name as product_name, p.image')
                    ->join('products p', 'oi.product_id = p.id', 'left')
                    ->where('oi.order_id', $order['id'])
                    ->get()->getResultArray();
                
                $order['items'] = $orderItems;
                
                // Add student photo URL using photo helper
                if ($order['student_id']) {
                    $studentData = [
                        'id' => $order['student_id'],
                        'name' => $order['student_name'] ?? '',
                        'email' => $order['email'] ?? '',
                        'google_id' => $order['google_id'] ?? null,
                        'profile_photo' => $order['profile_photo'] ?? null,
                        'photo' => $order['photo'] ?? null,
                        'google_photo' => $order['google_photo'] ?? null
                    ];
                    $order['student_photo'] = getStudentPhoto($studentData);
                } else {
                    $order['student_photo'] = generateAvatar('Guest', '', 150);
                }
            }
            
            return $this->response->setJSON([
                'success' => true,
                'data' => $orders,
                'count' => count($orders)
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[ORDERS-API-LIST] Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error loading orders: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * API endpoint for getting order statistics (AJAX)
     * Used by the orders management page for summary cards
     */
    public function apiStats()
    {
        try {
            $db = \Config\Database::connect();
            
            // Get status counts
            $statuses = ['pending', 'confirmed', 'ready', 'awaiting_or', 'completed', 'cancelled'];
            $statusCounts = [];
            
            foreach ($statuses as $status) {
                $count = $db->table('orders')
                    ->where('status', $status)
                    ->countAllResults();
                $statusCounts[$status] = $count;
            }
            
            // Get total orders
            $totalOrders = $db->table('orders')->countAllResults();
            
            // Get today's orders
            $todayOrders = $db->table('orders')
                ->where('DATE(created_at)', date('Y-m-d'))
                ->countAllResults();
            
            // Get total revenue (completed orders only)
            $revenue = $db->table('orders')
                ->selectSum('total_amount', 'revenue')
                ->where('status', 'completed')
                ->get()->getRow();
            // Fix: Ensure $totalRevenue is never null to prevent PHP 8.x deprecation warning with number_format()
            $totalRevenue = (float)(($revenue && $revenue->revenue !== null) ? $revenue->revenue : 0);
            
            log_message('info', '[ORDERS-API-STATS] Stats generated successfully');
            
            return $this->response->setJSON([
                'success' => true,
                'data' => [
                    'total_orders' => $totalOrders,
                    'today_orders' => (int)$todayOrders,
                    'total_revenue' => $totalRevenue,
                    'status_counts' => $statusCounts,
                    'formatted_revenue' => '₱' . number_format($totalRevenue, 2)
                ]
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[ORDERS-API-STATS] Error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error loading stats: ' . $e->getMessage()
            ]);
        }
    }
    
    /**
     * Helper function to get status badge CSS class
     */
    private function getStatusBadgeClass($status)
    {
        $classes = [
            'pending' => 'bg-yellow-100 text-yellow-800',
            'confirmed' => 'bg-blue-100 text-blue-800',
            'ready' => 'bg-green-100 text-green-800',
            'awaiting_or' => 'bg-purple-100 text-purple-800',
            'completed' => 'bg-gray-100 text-gray-800',
            'cancelled' => 'bg-red-100 text-red-800'
        ];
        return $classes[$status] ?? 'bg-gray-100 text-gray-800';
    }
    
    /**
     * Send order status notifications asynchronously (non-blocking)
     * This runs in the background and doesn't delay the HTTP response
     * NOTE: Connection already closed by caller, just execute email/notification logic
     */
    private function sendOrderStatusNotificationsAsync($order, $status, $orderId)
    {        
        try {
            log_message('info', '[ADMIN-STATUS-ASYNC] Sending notifications for order ' . $orderId . ', status: ' . $status);
            
            // Create notification data
            $notificationData = [
                'order_id' => $orderId,
                'order_number' => $order['order_number'],
                'status' => $status,
                'total_amount' => $order['total_amount'],
                'items' => $order['items'] ?? [],
                'pickup_location' => $order['pickup_location'] ?? 'Student Center',
                'status_changed_at' => date('Y-m-d H:i:s')
            ];
            
            // Add QR expiration info for ready status
            if ($status === 'ready') {
                $notificationData['qr_expires_in_hours'] = 24;
                $notificationData['pickup_reminder'] = 'Please pickup within 24 hours';
            }
            
            // For cancelled status, add cancellation context
            if ($status === 'cancelled') {
                $notificationData['cancelled_by'] = 'admin';
                $notificationData['cancellation_reason'] = $order['cancellation_reason'] ?? 'Order cancelled by administrator';
            }
            
            // 1. Send in-app notification
            try {
                $result = $this->notificationService->notifyStudentOrderUpdate(
                    $orderId,
                    $order['student_id'],
                    $status,
                    $notificationData
                );
                
                if ($result) {
                    log_message('info', '[ADMIN-STATUS-ASYNC] ✅ In-app notification sent successfully');
                } else {
                    log_message('error', '[ADMIN-STATUS-ASYNC] ❌ In-app notification failed via service');
                    
                    // Emergency fallback - create notification directly
                    $this->createEmergencyOrderNotification($order, $status, $notificationData);
                    log_message('info', '[ADMIN-STATUS-ASYNC] ✅ Emergency notification created');
                }
            } catch (\Exception $notificationError) {
                log_message('error', '[ADMIN-STATUS-ASYNC] ❌ Notification exception: ' . $notificationError->getMessage());
                
                // Try emergency fallback
                try {
                    $this->createEmergencyOrderNotification($order, $status, $notificationData);
                    log_message('info', '[ADMIN-STATUS-ASYNC] ✅ Emergency notification created after exception');
                } catch (\Exception $fallbackError) {
                    log_message('error', '[ADMIN-STATUS-ASYNC] ❌ Emergency notification also failed: ' . $fallbackError->getMessage());
                }
            }
            
            // 2. Send email notifications for specific statuses
            // Handle "awaiting_or" status - Send email when order is sent to cashier
            if ($status === 'awaiting_or' && !empty($order['email']) && !empty($order['student_name'])) {
                try {
                    log_message('info', '[ADMIN-STATUS-ASYNC] 📧 Sending "Order Sent to Cashier" email to: ' . $order['email']);
                    
                    $orderEmailService = new \App\Services\OrderEmailService();
                    $emailResult = $orderEmailService->sendOrderSentToCashierEmail(
                        $order['email'],
                        $order['student_name'],
                        $notificationData
                    );
                    
                    if ($emailResult) {
                        log_message('info', '[ADMIN-STATUS-ASYNC] ✅ "Order Sent to Cashier" email sent successfully');
                    } else {
                        log_message('error', '[ADMIN-STATUS-ASYNC] ❌ "Order Sent to Cashier" email failed');
                    }
                } catch (\Exception $emailError) {
                    log_message('error', '[ADMIN-STATUS-ASYNC] ❌ Email exception: ' . $emailError->getMessage());
                }
            }
            
            // Other email notifications are handled by ComprehensiveNotificationService via helper functions
            // The helper functions (sendOrderReadyEmailWithQR, etc.) are called automatically
            // when notifyStudentOrderUpdate() is executed above
            log_message('info', '[ADMIN-STATUS-ASYNC] Email will be sent via ComprehensiveNotificationService helper integration');
            
        } catch (\Exception $asyncError) {
            log_message('error', '[ADMIN-STATUS-ASYNC] ❌ Background notification failed: ' . $asyncError->getMessage());
        }
    }
}

