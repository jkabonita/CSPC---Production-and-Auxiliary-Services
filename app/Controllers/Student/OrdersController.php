<?php

namespace App\Controllers\Student;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class OrdersController extends BaseController
{
    protected $orderModel;
    protected $studentModel;

    public function __construct()
    {
        $this->orderModel = new \App\Models\OrderModel();
        $this->studentModel = new \App\Models\StudentModel();
        helper(['form', 'url']);
    }

    /**
     * API endpoint to get real-time order status
     * Called via AJAX polling for live updates
     */
    public function getOrderStatus($orderId)
    {
        $studentId = session()->get('student_id');
        
        if (!$studentId) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Not authenticated'
            ]);
        }

        try {
            $db = \Config\Database::connect();
            
            // Get current order status
            $order = $db->table('orders')
                        ->where('id', $orderId)
                        ->where('student_id', $studentId)
                        ->get()
                        ->getRowArray();

            if (!$order) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Order not found'
                ]);
            }

            return $this->response->setJSON([
                'success' => true,
                'status' => $order['status'],
                'updated_at' => $order['updated_at'],
                'or_number' => $order['or_number'] ?? null,
                'payment_completed_at' => $order['payment_completed_at'] ?? null,
                'qr_scanned' => !empty($order['qr_scanned_at']),
                'needs_refresh' => false // Will be set to true if major status change detected
            ]);
            
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error checking order status: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * View specific order with QR code
     */
    public function view($orderId)
    {
        $studentId = session()->get('student_id');
        
        if (!$studentId) {
            return redirect()->to('/login');
        }

        try {
            $db = \Config\Database::connect();
            
            // Get order with customer details
            $order = $db->table('orders')
                        ->where('id', $orderId)
                        ->where('student_id', $studentId)
                        ->get()
                        ->getRowArray();

            if (!$order) {
                throw new \Exception('Order not found');
            }

            // Check for QR code expiration and auto-cancel if needed
            $this->checkAndHandleQRExpiration($order);
            
            // Refresh order data after potential auto-cancellation
            $order = $db->table('orders')
                        ->where('id', $orderId)
                        ->where('student_id', $studentId)
                        ->get()
                        ->getRowArray();

            // Get order items with product details
            $orderItems = $db->table('order_items oi')
                            ->select('oi.*, p.name, p.image, p.description')
                            ->join('products p', 'p.id = oi.product_id')
                            ->where('oi.order_id', $orderId)
                            ->get()
                            ->getResultArray();

            // Format order data
            $order['formatted_total'] = '₱' . number_format($order['total_amount'], 2);
            $order['formatted_date'] = date('M d, Y g:i A', strtotime($order['created_at']));
            $order['status_badge'] = $this->getStatusBadge($order['status']);
            $order['items'] = $orderItems;
            
            // Calculate summary
            $order['item_count'] = count($orderItems);
            $order['total_quantity'] = array_sum(array_column($orderItems, 'quantity'));

            // Check QR code expiration status
            $order['qr_expired'] = $this->isQRExpired($order);
            $order['qr_expiration_message'] = $this->getQRExpirationMessage($order);
            $order['qr_status_info'] = $this->getQRStatusInfo($order);

            // Return requests feature disabled - order_returns table removed
            $order['has_return_request'] = false;

            // Format pickup location
            $pickupLocations = [
                'main_office' => 'Main Office - Production and Auxiliary Services',
                'cafeteria' => 'Cafeteria Building',
                'library' => 'Library Building'
            ];
            $order['pickup_location_name'] = $pickupLocations[$order['pickup_location']] ?? $order['pickup_location'];

            $data = [
                'page_title' => 'Order #' . $order['order_number'],
                'order' => $order
            ];

            return view('student/orders/view', $data);

        } catch (\Exception $e) {
            log_message('error', '[ORDER-VIEW] Exception in view method: ' . $e->getMessage());
            log_message('error', '[ORDER-VIEW] Stack trace: ' . $e->getTraceAsString());
            return redirect()->to('/student/orders')->with('error', 'Error loading order: ' . $e->getMessage());
        }
    }

    /**
     * Get status badge HTML
     */
    private function getStatusBadge($status)
    {
        $badges = [
            'pending' => '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800"><i class="fas fa-clock mr-1"></i>Pending</span>',
            'confirmed' => '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800"><i class="fas fa-check-circle mr-1"></i>Confirmed</span>',
            'completed' => '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800"><i class="fas fa-check-double mr-1"></i>Completed</span>',
            'cancelled' => '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800"><i class="fas fa-times-circle mr-1"></i>Cancelled</span>'
        ];

        return $badges[$status] ?? '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">Unknown</span>';
    }

    /**
     * Display orders page
     */
    public function index()
    {
        $studentId = session()->get('student_id');
        
        if (!$studentId) {
            return redirect()->to('/auth/login');
        }

        try {
            // Auto-expire any orders with expired QR codes (on-the-fly validation)
            $this->orderModel->checkAndExpireOrders($studentId);
            
            // Get orders for the student
            $orders = $this->orderModel->where('student_id', $studentId)
                                     ->orderBy('created_at', 'DESC')
                                     ->findAll();

            // Get student's total spent - calculate from completed orders only
            $totalSpent = 0;
            foreach ($orders as $order) {
                // Only count completed orders (not cancelled or pending)
                if (strtolower($order['status']) === 'completed') {
                    $totalSpent += floatval($order['total_amount'] ?? 0);
                }
            }

            // Calculate order statistics with case-insensitive status matching
            $orderStats = [
                'total_orders' => count($orders),
                'pending_orders' => count(array_filter($orders, fn($o) => strtolower($o['status'] ?? '') === 'pending')),
                'completed_orders' => count(array_filter($orders, fn($o) => strtolower($o['status'] ?? '') === 'completed')),
                'total_spent' => $totalSpent
            ];

            // Process orders data to match template expectations
            foreach ($orders as &$order) {
                // Map id to order_id for template compatibility
                $order['order_id'] = $order['id'];
                
                // Format data
                $order['formatted_total'] = '₱' . number_format($order['total_amount'], 2);
                $order['formatted_date'] = date('M d, Y g:i A', strtotime($order['created_at']));
                $order['status_badge'] = $this->getStatusBadge($order['status']);
                
                // Get order items from order_items table
                $db = \Config\Database::connect();
                $orderItems = $db->table('order_items oi')
                                ->select('oi.*, p.name as product_name, p.image as product_image')
                                ->join('products p', 'p.id = oi.product_id', 'left')
                                ->where('oi.order_id', $order['id'])
                                ->get()
                                ->getResultArray();
                
                $order['items'] = $orderItems;
                $order['item_count'] = count($orderItems);
            }

            $data = [
                'title' => 'My Orders',
                'orders' => $orders,
                'orderStats' => $orderStats,
                'totalSpent' => $totalSpent // Pass totalSpent directly to view
            ];

            return view('student/orders/index', $data);

        } catch (\Exception $e) {
            $data = [
                'title' => 'My Orders',
                'orders' => [],
                'orderStats' => [
                    'total_orders' => 0,
                    'pending_orders' => 0,
                    'completed_orders' => 0,
                    'total_spent' => 0
                ],
                'totalSpent' => 0, // Pass default value
                'error' => 'Error loading orders: ' . $e->getMessage()
            ];

            return view('student/orders/index', $data);
        }
    }

    /**
     * Get orders data for AJAX requests
     */
    public function data()
    {
        try {
            log_message('info', '[ORDERS-DATA-DEBUG] ====== ORDERS DATA REQUEST STARTED ======');
            
            $studentId = session()->get('student_id');
            log_message('info', '[ORDERS-DATA-DEBUG] Student ID from session: ' . ($studentId ?? 'null'));
            
            if (!$studentId) {
                log_message('warning', '[ORDERS-DATA-DEBUG] No student ID in session - unauthorized');
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Unauthorized'
                ]);
            }

            log_message('info', '[ORDERS-DATA-DEBUG] Fetching orders for student: ' . $studentId);
            
            // Get orders for the student
            $orders = $this->orderModel->where('student_id', $studentId)
                                     ->orderBy('created_at', 'DESC')
                                     ->findAll();

            log_message('info', '[ORDERS-DATA-DEBUG] Found ' . count($orders) . ' orders');
            log_message('info', '[ORDERS-DATA-DEBUG] Orders data: ' . json_encode($orders));

            // Process orders data
            foreach ($orders as $index => &$order) {
                log_message('info', '[ORDERS-DATA-DEBUG] Processing order ID: ' . $order['id']);
                
                // Check for QR code expiration and auto-cancel if needed
                $this->checkAndHandleQRExpiration($order);
                
                // Refresh order data after potential auto-cancellation
                $refreshedOrder = $this->orderModel->find($order['id']);
                if ($refreshedOrder) {
                    $orders[$index] = $refreshedOrder;
                    $order = $refreshedOrder;
                }
                
                // Get order items from order_items table
                $db = \Config\Database::connect();
                $orderItems = $db->table('order_items oi')
                                ->select('oi.*, p.name as product_name, p.image')
                                ->join('products p', 'p.id = oi.product_id', 'left')
                                ->where('oi.order_id', $order['id'])
                                ->get()
                                ->getResultArray();
                
                log_message('info', '[ORDERS-DATA-DEBUG] Order ' . $order['id'] . ' has ' . count($orderItems) . ' items');
                
                // Get customer information from students table
                $student = $this->studentModel->find($order['student_id']);
                
                $order['items'] = $orderItems; // Keep 'items' for JavaScript compatibility
                $order['formatted_total'] = '₱' . number_format($order['total_amount'], 2);
                $order['formatted_date'] = date('M d, Y g:i A', strtotime($order['created_at']));
                $order['status_badge'] = $this->getStatusBadge($order['status']);
                
                // Add customer information
                $order['customer_first_name'] = $student['first_name'] ?? '';
                $order['customer_last_name'] = $student['last_name'] ?? '';
                $order['customer_email'] = $student['email'] ?? '';
                $order['customer_phone'] = $student['phone'] ?? '';
                
                // Get comprehensive QR status info (same as detail view)
                $order['qr_status_info'] = $this->getQRStatusInfo($order);
                $order['qr_expired'] = $this->isQRExpired($order);
                $order['qr_expiration_message'] = $this->getQRExpirationMessage($order);
                
                // Legacy compatibility fields
                $hasQR = !empty($order['qr_code']);
                $qrExpired = $order['qr_expired'];
                $qrExpiresAt = $order['qr_expires_at'];
                
                // QR is available if it exists, hasn't expired, and order isn't cancelled
                $order['qr_codes'] = $hasQR && !$qrExpired && $order['status'] !== 'cancelled';
                $order['qr_expires_at_formatted'] = $qrExpiresAt ? date('M d, Y g:i A', strtotime($qrExpiresAt)) : null;
                
                log_message('info', '[ORDERS-DATA-DEBUG] Order ' . $order['id'] . ' QR status: hasQR=' . ($hasQR ? 'yes' : 'no') . ', expired=' . ($qrExpired ? 'yes' : 'no') . ', expires_at=' . $qrExpiresAt . ', status=' . $order['status'] . ', qr_available=' . ($order['qr_codes'] ? 'yes' : 'no') . ', status_type=' . ($order['qr_status_info']['type'] ?? 'available'));
            }

            log_message('info', '[ORDERS-DATA-DEBUG] Processed orders count: ' . count($orders));
            log_message('info', '[ORDERS-DATA-DEBUG] Sending successful response');

            return $this->response->setJSON([
                'success' => true,
                'orders' => $orders
            ]);

        } catch (\Exception $e) {
            log_message('error', '[ORDERS-DATA-DEBUG] Exception in data method: ' . $e->getMessage());
            log_message('error', '[ORDERS-DATA-DEBUG] Exception trace: ' . $e->getTraceAsString());
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error fetching orders: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get order details via AJAX
     */
    public function getOrderDetails($orderId)
    {
        try {
            $studentId = session()->get('student_id');
            
            if (!$studentId) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Unauthorized'
                ]);
            }

            $order = $this->orderModel->where('id', $orderId)
                                    ->where('student_id', $studentId)
                                    ->first();

            if (!$order) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Order not found'
                ]);
            }

            // Process order data
            // Get order items from order_items table
            $db = \Config\Database::connect();
            $orderItems = $db->table('order_items oi')
                            ->select('oi.*, p.name as product_name, p.image')
                            ->join('products p', 'p.id = oi.product_id', 'left')
                            ->where('oi.order_id', $order['id'])
                            ->get()
                            ->getResultArray();
            
            $order['items'] = $orderItems;
            $order['formatted_total'] = '₱' . number_format($order['total_amount'], 2);
            $order['formatted_date'] = date('M d, Y g:i A', strtotime($order['created_at']));
            $order['status_badge'] = $this->getStatusBadge($order['status']);

            // Calculate order summary
            $itemCount = count($order['items']);
            $totalQuantity = array_sum(array_column($order['items'], 'quantity'));

            $order['summary'] = [
                'item_count' => $itemCount,
                'total_quantity' => $totalQuantity
            ];

            return $this->response->setJSON([
                'success' => true,
                'order' => $order
            ]);

        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error fetching order details: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Cancel an order - Using automatic CSRF protection
     */
    public function cancelOrder($orderId)
    {
        try {
            log_message('info', '[CANCEL-ORDER-DEBUG] Starting cancellation for order ID: ' . $orderId);
            
            $studentId = session()->get('student_id');
            log_message('info', '[CANCEL-ORDER-DEBUG] Student ID from session: ' . ($studentId ?? 'null'));
            
            if (!$studentId) {
                log_message('warning', '[CANCEL-ORDER-DEBUG] No student ID in session');
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Unauthorized - Please log in again'
                ])->setStatusCode(401);
            }

            // Validate this is an AJAX request
            $request = $this->request;
            $isAjax = $request->isAJAX() || $request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest';
            
            log_message('info', '[CANCEL-ORDER-DEBUG] Request is AJAX: ' . ($isAjax ? 'yes' : 'no'));
            
            if (!$isAjax) {
                log_message('warning', '[CANCEL-ORDER-DEBUG] Non-AJAX request rejected for security');
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Invalid request method'
                ])->setStatusCode(400);
            }

            // CSRF validation is now handled automatically by CodeIgniter's CSRF filter
            // No manual validation needed
            
            log_message('info', '[CANCEL-ORDER-DEBUG] CSRF validation handled by filter');

            // Get POST data - handle form-encoded data
            $reason = $request->getPost('reason');
            $customReason = $request->getPost('custom_reason');
            
            log_message('info', '[CANCEL-ORDER-DEBUG] Form data: reason=' . ($reason ?? 'null') . ', custom_reason=' . ($customReason ?? 'null'));

            $order = $this->orderModel->where('id', $orderId)
                                    ->where('student_id', $studentId)
                                    ->first();

            if (!$order) {
                log_message('warning', '[CANCEL-ORDER-DEBUG] Order not found or not owned by student');
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Order not found'
                ])->setStatusCode(404);
            }

            log_message('info', '[CANCEL-ORDER-DEBUG] Order found: ' . $order['order_number'] . ', Status: ' . $order['status']);

            // Check if order can be cancelled
            if ($order['status'] === 'completed' || $order['status'] === 'cancelled') {
                log_message('warning', '[CANCEL-ORDER-DEBUG] Order cannot be cancelled, current status: ' . $order['status']);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Order cannot be cancelled (Status: ' . $order['status'] . ')'
                ])->setStatusCode(400);
            }

            // Determine cancellation reason with proper formatting
            $cancellationReason = !empty($customReason) ? $customReason : $reason;
            
            // Add context about who cancelled
            $fullCancellationReason = 'Cancelled by student: ' . $cancellationReason;
            
            log_message('info', '[CANCEL-ORDER-DEBUG] Cancellation reason: ' . $fullCancellationReason);

            // Get complete order details with student information for notifications
            $db = \Config\Database::connect();
            $orderDetails = $db->table('orders o')
                ->select('o.*, sa.email, sp.name as student_name, sp.student_id_number')
                ->join('students_auth sa', 'o.student_id = sa.id', 'left')
                ->join('student_profiles sp', 'sa.id = sp.student_id', 'left')
                ->where('o.id', $orderId)
                ->get()->getRowArray();

            // Update order status
            $updated = $this->orderModel->update($orderId, [
                'status' => 'cancelled',
                'cancelled_at' => date('Y-m-d H:i:s'),
                'cancellation_reason' => $fullCancellationReason,
                'updated_at' => date('Y-m-d H:i:s')
            ]);

            if ($updated) {
                log_message('info', '[CANCEL-ORDER-DEBUG] Order ' . $orderId . ' cancelled successfully by student ' . $studentId);
                
                // ===================================================================
                // SEND NOTIFICATIONS AND EMAIL ASYNCHRONOUSLY (Non-blocking)
                // ===================================================================
                // Spawn background process to send notifications without blocking response
                if ($orderDetails && $orderDetails['student_id']) {
                    // Start background task (doesn't block)
                    $this->sendCancellationNotificationsAsync($orderDetails, $fullCancellationReason);
                }
                // ===================================================================
                
                // Return immediately without waiting for email/notification
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Order cancelled successfully'
                ]);
            } else {
                log_message('error', '[CANCEL-ORDER-DEBUG] Failed to update order in database');
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to cancel order - database error'
                ])->setStatusCode(500);
            }
        }

        catch (\Exception $e) {
            log_message('error', '[CANCEL-ORDER-DEBUG] Exception: ' . $e->getMessage());
            log_message('error', '[CANCEL-ORDER-DEBUG] Stack trace: ' . $e->getTraceAsString());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error cancelling order: ' . $e->getMessage()
            ])->setStatusCode(500);
        }
    }

    /**
     * Send cancellation notifications asynchronously (non-blocking)
     * This runs in the background and doesn't delay the HTTP response
     */
    private function sendCancellationNotificationsAsync($orderDetails, $cancellationReason)
    {
        // Use fastcgi_finish_request() if available to close connection immediately
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
        
        try {
            // 1. Create in-app notification
            $notificationModel = new \App\Models\NotificationModel();
            $notificationResult = $notificationModel->createOrderStatusNotification(
                $orderDetails['student_id'],
                $orderDetails['order_number'],
                'cancelled',
                [
                    'order_id' => $orderDetails['id'],
                    'order_number' => $orderDetails['order_number'],
                    'total_amount' => $orderDetails['total_amount'],
                    'cancellation_reason' => $cancellationReason,
                    'cancelled_at' => date('Y-m-d H:i:s'),
                    'cancelled_by' => 'student'
                ]
            );
            
            if ($notificationResult['success']) {
                log_message('info', '[STUDENT-CANCEL] ✅ In-app notification sent successfully');
            } else {
                log_message('warning', '[STUDENT-CANCEL] ⚠️ In-app notification failed: ' . json_encode($notificationResult));
            }
            
            // 2. Send cancellation email
            try {
                log_message('info', '[STUDENT-CANCEL] Sending cancellation email to: ' . $orderDetails['email']);
                
                $orderEmailService = new \App\Services\OrderEmailService();
                
                // Get order items for email
                $db = \Config\Database::connect();
                $orderItems = $db->table('order_items oi')
                    ->select('oi.quantity, oi.price, p.name as product_name')
                    ->join('products p', 'oi.product_id = p.id')
                    ->where('oi.order_id', $orderDetails['id'])
                    ->get()->getResultArray();
                
                // Prepare email data
                $emailData = [
                    'id' => $orderDetails['id'],
                    'order_number' => $orderDetails['order_number'],
                    'total_amount' => $orderDetails['total_amount'],
                    'cancellation_reason' => $cancellationReason,
                    'items' => $orderItems,
                    'cancelled_at' => date('Y-m-d H:i:s')
                ];
                
                // Send cancellation email
                $emailSent = $orderEmailService->sendOrderCancelledEmail(
                    $orderDetails['email'],
                    $orderDetails['student_name'] ?? 'Student',
                    $emailData
                );
                
                if ($emailSent) {
                    log_message('info', '[STUDENT-CANCEL] ✅ Cancellation email sent successfully to: ' . $orderDetails['email']);
                } else {
                    log_message('warning', '[STUDENT-CANCEL] ⚠️ Email sending returned false for: ' . $orderDetails['email']);
                }
                
            } catch (\Exception $emailError) {
                log_message('error', '[STUDENT-CANCEL] ❌ Email sending failed: ' . $emailError->getMessage());
            }
            
        } catch (\Exception $notificationError) {
            log_message('error', '[STUDENT-CANCEL] ❌ Background notification failed: ' . $notificationError->getMessage());
        }
    }

    /**
     * Reorder items - Fixed to use database cart system with variation stock validation
     */
    public function reorder($orderId)
    {
        try {
            log_message('info', '[REORDER] Starting reorder for order ID: ' . $orderId);
            
            $studentId = session()->get('student_id');
            log_message('info', '[REORDER] Student ID from session: ' . ($studentId ?? 'null'));
            
            if (!$studentId) {
                log_message('warning', '[REORDER] No student ID in session');
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Unauthorized - Please log in again'
                ]);
            }

            $order = $this->orderModel->where('id', $orderId)
                                    ->where('student_id', $studentId)
                                    ->first();

            if (!$order) {
                log_message('warning', '[REORDER] Order not found: ' . $orderId);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Order not found'
                ]);
            }

            log_message('info', '[REORDER] Order found: ' . $order['order_number']);

            // Get order items from order_items table
            $db = \Config\Database::connect();
            $orderItems = $db->table('order_items oi')
                            ->select('oi.*, p.name as product_name, p.image, p.stock, p.id as product_exists')
                            ->join('products p', 'p.id = oi.product_id', 'left')
                            ->where('oi.order_id', $order['id'])
                            ->get()
                            ->getResultArray();
            
            if (empty($orderItems)) {
                log_message('warning', '[REORDER] No items found for order: ' . $orderId);
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'No items to reorder'
                ]);
            }

            log_message('info', '[REORDER] Found ' . count($orderItems) . ' items to reorder');

            // Use proper database cart system instead of session
            $cartModel = new \App\Models\ShoppingCartModel();
            $itemsAdded = 0;
            $unavailableItems = [];
            
            foreach ($orderItems as $item) {
                $productId = $item['product_id'];
                $quantity = $item['quantity'];
                $selectedVariations = $item['selected_variations'];
                $variationPriceAdjustment = $item['variation_price_adjustment'] ?? 0;
                
                log_message('info', '[REORDER] Processing item: Product ID ' . $productId . ', Quantity: ' . $quantity . ', Exists: ' . ($item['product_exists'] ?? 'no') . ', Stock: ' . ($item['stock'] ?? 'unknown') . ', Variations: ' . ($selectedVariations ?? 'none'));
                
                // Check if product still exists (not deleted)
                if (empty($item['product_exists'])) {
                    $unavailableItems[] = $item['product_name'] . ' (product no longer available)';
                    log_message('warning', '[REORDER] Product no longer exists: ' . $item['product_name']);
                    continue;
                }
                
                // Check stock availability - including variation stock if applicable
                $availableStock = $item['stock'];
                $variationInfo = '';
                
                if (!empty($selectedVariations)) {
                    $parsedVariations = json_decode($selectedVariations, true);
                    if (!empty($parsedVariations) && is_array($parsedVariations)) {
                        // Get variation option names for display
                        $variationNames = [];
                        foreach ($parsedVariations as $variation) {
                            if (!empty($variation['option_name'])) {
                                $variationNames[] = $variation['option_name'];
                            }
                            
                            // Check variation-specific stock
                            if (!empty($variation['option_id'])) {
                                $optionStock = $db->table('product_variation_options')
                                    ->select('stock_adjustment, option_name')
                                    ->where('id', $variation['option_id'])
                                    ->where('is_active', 1)
                                    ->get()
                                    ->getRowArray();
                                
                                if ($optionStock) {
                                    // Use variation stock if available
                                    $availableStock = (int)$optionStock['stock_adjustment'];
                                    log_message('info', '[REORDER] Variation option ' . $variation['option_id'] . ' stock: ' . $availableStock);
                                } else {
                                    // Variation option no longer exists or inactive
                                    $unavailableItems[] = $item['product_name'] . ' (' . implode(', ', $variationNames) . ') - variation no longer available';
                                    log_message('warning', '[REORDER] Variation option no longer available: ' . $variation['option_id']);
                                    continue 2; // Skip this item entirely
                                }
                            }
                        }
                        $variationInfo = !empty($variationNames) ? ' (' . implode(', ', $variationNames) . ')' : '';
                    }
                }
                
                // Check stock availability
                if ($availableStock < $quantity) {
                    if ($availableStock <= 0) {
                        $unavailableItems[] = $item['product_name'] . $variationInfo . ' (out of stock)';
                    } else {
                        $unavailableItems[] = $item['product_name'] . $variationInfo . ' (only ' . $availableStock . ' available, requested ' . $quantity . ')';
                    }
                    log_message('warning', '[REORDER] Insufficient stock for: ' . $item['product_name'] . $variationInfo . ' (requested: ' . $quantity . ', available: ' . $availableStock . ')');
                    continue;
                }
                
                // Add to database cart with variations
                if ($cartModel->addToCart($studentId, $productId, $quantity, $selectedVariations, $variationPriceAdjustment)) {
                    $itemsAdded++;
                    log_message('info', '[REORDER] Added to cart: Product ID ' . $productId . ', Quantity: ' . $quantity . ', Variations: ' . ($selectedVariations ?? 'none'));
                } else {
                    log_message('error', '[REORDER] Failed to add to cart: Product ID ' . $productId);
                }
            }

            // Get updated cart count from database
            $cartCount = $cartModel->getCartItemCount($studentId);
            $cartTotal = $cartModel->getCartTotal($studentId);
            
            // Update session cart count for immediate UI update
            session()->set('cart_count', $cartCount);
            
            log_message('info', '[REORDER] Reorder complete. Items added: ' . $itemsAdded . ', Total cart count: ' . $cartCount . ', Cart total: ' . $cartTotal);

            if ($itemsAdded > 0) {
                $message = $itemsAdded . ' item' . ($itemsAdded > 1 ? 's' : '') . ' added to cart successfully';
                
                if (!empty($unavailableItems)) {
                    $message .= '. Some items were unavailable: ' . implode(', ', $unavailableItems);
                }
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => $message,
                    'cart_count' => $cartCount,
                    'cart_total' => $cartTotal,
                    'items_added' => $itemsAdded,
                    'unavailable_items' => $unavailableItems,
                    'redirect' => base_url('student/shopping')
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'No items could be added to cart. ' . (!empty($unavailableItems) ? 'Unavailable items: ' . implode(', ', $unavailableItems) : 'All items are currently unavailable.'),
                    'cart_count' => $cartCount,
                    'unavailable_items' => $unavailableItems
                ]);
            }

        } catch (\Exception $e) {
            log_message('error', '[REORDER] Exception: ' . $e->getMessage());
            log_message('error', '[REORDER] Stack trace: ' . $e->getTraceAsString());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error reordering items: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Generate QR code for order tracking
     */
    public function generateQR($orderId)
    {
        try {
            $studentId = session()->get('student_id');
            
            if (!$studentId) {
                return redirect()->to('/auth/login');
            }

            $order = $this->orderModel->where('id', $orderId)
                                    ->where('student_id', $studentId)
                                    ->first();

            if (!$order) {
                throw new \Exception('Order not found');
            }

            // Generate QR code data
            $qrData = json_encode([
                'order_id' => $orderId,
                'student_id' => $studentId,
                'total_amount' => $order['total_amount'],
                'status' => $order['status'],
                'timestamp' => time()
            ]);

            // Include QR code library (you may need to install this via Composer)
            require_once APPPATH . 'ThirdParty/phpqrcode/qrlib.php';
            
            $qrDir = WRITEPATH . 'uploads/qr_codes/';
            if (!is_dir($qrDir)) {
                mkdir($qrDir, 0755, true);
            }
            
            $qrFile = $qrDir . 'order_' . $orderId . '_' . $studentId . '.png';
            
            // Generate QR code
            \QRcode::png($qrData, $qrFile, QR_ECLEVEL_L, 8);
            
            // Update order with QR code path
            $this->orderModel->update($orderId, [
                'qr_code' => 'uploads/qr_codes/order_' . $orderId . '_' . $studentId . '.png'
            ]);

            // Return the QR code image
            $this->response->setHeader('Content-Type', 'image/png');
            return $this->response->setBody(file_get_contents($qrFile));

        } catch (\Exception $e) {
            // Return error image or redirect
            return redirect()->back()->with('error', 'Error generating QR code: ' . $e->getMessage());
        }
    }

    /**
     * Download QR code for order - Only available for confirmed orders
     */
    public function downloadQR($orderId)
    {
        try {
            log_message('info', '[QR-DOWNLOAD] Starting download for order ID: ' . $orderId);
            
            $studentId = session()->get('student_id');
            log_message('info', '[QR-DOWNLOAD] Student ID: ' . ($studentId ?? 'null'));
            
            if (!$studentId) {
                log_message('warning', '[QR-DOWNLOAD] No student ID in session');
                return $this->response->setStatusCode(401)->setJSON(['error' => 'Unauthorized']);
            }

            $order = $this->orderModel->where('id', $orderId)
                                    ->where('student_id', $studentId)
                                    ->first();

            if (!$order) {
                log_message('error', '[QR-DOWNLOAD] Order not found: ' . $orderId);
                return $this->response->setStatusCode(404)->setJSON(['error' => 'Order not found']);
            }

            log_message('info', '[QR-DOWNLOAD] Order found: ' . $order['order_number'] . ', Status: ' . $order['status']);
            
            // Check if order is confirmed or later - QR code only available for confirmed orders
            if (!in_array($order['status'], ['confirmed', 'ready', 'completed'])) {
                log_message('warning', '[QR-DOWNLOAD] QR code not available for order status: ' . $order['status']);
                return redirect()->back()->with('error', 'QR codes are only available for confirmed orders');
            }

            // Use QRCodeService for proper QR generation
            $qrService = new \App\Services\QRCodeService();
            
            // Prepare comprehensive order data for QR
            $orderData = [
                'id' => $order['id'],
                'order_number' => $order['order_number'],
                'student_id' => $order['student_id'],
                'total_amount' => $order['total_amount'],
                'status' => $order['status'],
                'pickup_location' => $order['pickup_location'],
                'created_at' => $order['created_at'],
                'generated_at' => date('Y-m-d H:i:s'),
                'expires_at' => date('Y-m-d H:i:s', strtotime('+7 days')),
                'verification_code' => 'ORD' . str_pad($order['id'], 6, '0', STR_PAD_LEFT) . 'VER'
            ];
            
            log_message('info', '[QR-DOWNLOAD] Generating QR with comprehensive order data');
            $result = $qrService->generateOrderQR($orderData);
            
            if (!$result['success']) {
                log_message('error', '[QR-DOWNLOAD] QR generation failed: ' . $result['error']);
                return $this->response->setStatusCode(500)->setJSON(['error' => 'Failed to generate QR code: ' . $result['error']]);
            }
            
            log_message('info', '[QR-DOWNLOAD] QR generated successfully: ' . $result['file_name']);
            
            // Read the generated file
            if (!file_exists($result['file_path'])) {
                log_message('error', '[QR-DOWNLOAD] Generated file not found: ' . $result['file_path']);
                return $this->response->setStatusCode(500)->setJSON(['error' => 'QR file not found']);
            }
            
            $qrFileContents = file_get_contents($result['file_path']);
            
            // Determine file type and set appropriate headers
            $fileExtension = pathinfo($result['file_path'], PATHINFO_EXTENSION);
            $contentType = ($fileExtension === 'svg') ? 'image/svg+xml' : 'image/png';
            $downloadExtension = ($fileExtension === 'svg') ? 'svg' : 'png';
            
            // Set headers for download
            $downloadFilename = 'order_' . $order['order_number'] . '_qr_code.' . $downloadExtension;
            
            log_message('info', '[QR-DOWNLOAD] Sending ' . $fileExtension . ' file as download: ' . $downloadFilename);
            
            return $this->response
                ->setHeader('Content-Type', $contentType)
                ->setHeader('Content-Disposition', 'attachment; filename="' . $downloadFilename . '"')
                ->setHeader('Content-Length', strlen($qrFileContents))
                ->setHeader('Cache-Control', 'no-cache, no-store, must-revalidate')
                ->setHeader('Pragma', 'no-cache')
                ->setHeader('Expires', '0')
                ->setBody($qrFileContents);

        } catch (\Exception $e) {
            log_message('error', '[QR-DOWNLOAD] Exception: ' . $e->getMessage());
            log_message('error', '[QR-DOWNLOAD] Stack trace: ' . $e->getTraceAsString());
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Error generating QR code: ' . $e->getMessage()]);
        }
    }

    /**
     * View QR code image in browser - Only available for confirmed orders
     */
    public function viewQR($orderId)
    {
        try {
            log_message('info', '[QR-VIEW] Starting view for order ID: ' . $orderId);
            
            $studentId = session()->get('student_id');
            log_message('info', '[QR-VIEW] Student ID: ' . ($studentId ?? 'null'));
            
            if (!$studentId) {
                log_message('warning', '[QR-VIEW] No student ID in session');
                return $this->response->setStatusCode(401)->setJSON(['error' => 'Unauthorized']);
            }

            $order = $this->orderModel->where('id', $orderId)
                                    ->where('student_id', $studentId)
                                    ->first();

            if (!$order) {
                log_message('error', '[QR-VIEW] Order not found: ' . $orderId);
                return $this->response->setStatusCode(404)->setJSON(['error' => 'Order not found']);
            }

            log_message('info', '[QR-VIEW] Order found: ' . $order['order_number'] . ', Status: ' . $order['status']);
            
            // Check if order is confirmed or later - QR code only available for confirmed orders
            if (!in_array($order['status'], ['confirmed', 'ready', 'completed'])) {
                log_message('warning', '[QR-VIEW] QR code not available for order status: ' . $order['status']);
                return $this->response->setStatusCode(403)->setJSON([
                    'error' => 'QR code not available', 
                    'message' => 'QR codes are only generated for confirmed orders'
                ]);
            }

            // Use QRCodeService for proper QR generation
            $qrService = new \App\Services\QRCodeService();
            
            // Prepare comprehensive order data for QR
            $orderData = [
                'id' => $order['id'],
                'order_number' => $order['order_number'],
                'student_id' => $order['student_id'],
                'total_amount' => $order['total_amount'],
                'status' => $order['status'],
                'pickup_location' => $order['pickup_location'],
                'created_at' => $order['created_at'],
                'generated_at' => date('Y-m-d H:i:s'),
                'expires_at' => date('Y-m-d H:i:s', strtotime('+7 days')),
                'verification_code' => 'ORD' . str_pad($order['id'], 6, '0', STR_PAD_LEFT) . 'VER'
            ];
            
            log_message('info', '[QR-VIEW] Generating QR with comprehensive order data');
            $result = $qrService->generateOrderQR($orderData);
            
            if (!$result['success']) {
                log_message('error', '[QR-VIEW] QR generation failed: ' . $result['error']);
                return $this->response->setStatusCode(500)->setJSON(['error' => 'Failed to generate QR code: ' . $result['error']]);
            }
            
            log_message('info', '[QR-VIEW] QR generated successfully: ' . $result['file_name']);
            
            // Read the generated file
            if (!file_exists($result['file_path'])) {
                log_message('error', '[QR-VIEW] Generated file not found: ' . $result['file_path']);
                return $this->response->setStatusCode(500)->setJSON(['error' => 'QR file not found']);
            }
            
            $qrFileContents = file_get_contents($result['file_path']);
            
            // Determine file type and set appropriate content type
            $fileExtension = pathinfo($result['file_path'], PATHINFO_EXTENSION);
            $contentType = ($fileExtension === 'svg') ? 'image/svg+xml' : 'image/png';
            
            log_message('info', '[QR-VIEW] Returning ' . $fileExtension . ' QR image, size: ' . strlen($qrFileContents) . ' bytes');
            
            // Return as image with correct content type
            return $this->response
                ->setHeader('Content-Type', $contentType)
                ->setHeader('Cache-Control', 'public, max-age=3600') // Cache for 1 hour since QR codes are static
                ->setHeader('Pragma', 'public')
                ->setBody($qrFileContents);

        } catch (\Exception $e) {
            log_message('error', '[QR-VIEW] Exception: ' . $e->getMessage());
            log_message('error', '[QR-VIEW] Stack trace: ' . $e->getTraceAsString());
            return $this->response->setStatusCode(500)->setJSON(['error' => 'QR Generation Error: ' . $e->getMessage()]);
        }
    }

    /**
     * Check if QR code is expired (uses qr_expires_at field from database)
     */
    private function isQRExpired($order)
    {
        if ($order['status'] === 'cancelled' || $order['status'] === 'completed') {
            return false; // Don't consider completed/cancelled orders as expired
        }
        
        // Use the qr_expires_at field from database if available
        if (!empty($order['qr_expires_at'])) {
            return strtotime($order['qr_expires_at']) < time();
        }
        
        // Fallback: Calculate 7 days from order creation if qr_expires_at is not set
        $orderCreatedAt = strtotime($order['created_at']);
        $expirationTime = strtotime('+7 days', $orderCreatedAt);
        
        return time() > $expirationTime;
    }

    /**
     * Get appropriate QR expiration message
     */
    private function getQRExpirationMessage($order)
    {
        if ($order['status'] === 'cancelled') {
            // Check if it was auto-cancelled due to expiration
            if (!empty($order['cancellation_reason']) && 
                strpos($order['cancellation_reason'], 'QR code expired') !== false) {
                return 'QR Code expired - Order automatically cancelled after 7 days';
            }
            // Manual cancellation or legacy cancellation
            if (!empty($order['cancellation_reason'])) {
                return 'QR Code not available - Order has been cancelled';
            } else {
                // Legacy cancellation without reason
                return 'QR Code not available - Order has been cancelled';
            }
        }
        
        if ($this->isQRExpired($order)) {
            return 'QR Code expired - Order will be automatically cancelled';
        }
        
        return '';
    }

    /**
     * Get QR status info including type and styling
     */
    private function getQRStatusInfo($order)
    {
        $statusInfo = [
            'show_error' => false,
            'icon' => '',
            'icon_color' => '',
            'bg_color' => '',
            'message' => '',
            'type' => 'available'
        ];
        
        if ($order['status'] === 'cancelled') {
            $statusInfo['show_error'] = true;
            $statusInfo['type'] = 'cancelled';
            
            // Check if it was auto-cancelled due to expiration
            if (!empty($order['cancellation_reason']) && 
                strpos($order['cancellation_reason'], 'QR code expired') !== false) {
                $statusInfo['type'] = 'expired';
                $statusInfo['icon'] = 'fas fa-clock';
                $statusInfo['icon_color'] = 'text-orange-600';
                $statusInfo['bg_color'] = 'bg-orange-100';
                $statusInfo['message'] = 'QR Code Expired';
            } else {
                // Manual cancellation or legacy cancellation without reason
                $statusInfo['icon'] = 'fas fa-times-circle';
                $statusInfo['icon_color'] = 'text-red-600';
                $statusInfo['bg_color'] = 'bg-red-100';
                $statusInfo['message'] = 'Order Cancelled';
            }
        } elseif ($this->isQRExpired($order)) {
            $statusInfo['show_error'] = true;
            $statusInfo['type'] = 'expired';
            $statusInfo['icon'] = 'fas fa-clock';
            $statusInfo['icon_color'] = 'text-orange-600';
            $statusInfo['bg_color'] = 'bg-orange-100';
            $statusInfo['message'] = 'QR Code Expired';
        }
        
        return $statusInfo;
    }

    /**
     * Check and handle QR expiration - auto-cancel orders with expired QR codes
     */
    private function checkAndHandleQRExpiration($order)
    {
        // Skip if already cancelled or completed
        if ($order['status'] === 'cancelled' || $order['status'] === 'completed') {
            return;
        }
        
        // Check if QR code has expired (7 days)
        if ($this->isQRExpired($order)) {
            log_message('info', '[QR-EXPIRATION] Auto-cancelling expired order: ' . $order['id']);
            
            // Get complete order details with student information for notifications
            $db = \Config\Database::connect();
            $orderDetails = $db->table('orders o')
                ->select('o.*, sa.email, sp.name as student_name, sp.student_id_number')
                ->join('students_auth sa', 'o.student_id = sa.id', 'left')
                ->join('student_profiles sp', 'sa.id = sp.student_id', 'left')
                ->where('o.id', $order['id'])
                ->get()->getRowArray();
            
            // Auto-cancel the order
            $cancellationReason = 'Automatically cancelled - QR code expired after 7 days';
            $updated = $this->orderModel->update($order['id'], [
                'status' => 'cancelled',
                'cancelled_at' => date('Y-m-d H:i:s'),
                'cancellation_reason' => $cancellationReason
            ]);
            
            if ($updated) {
                log_message('info', '[QR-EXPIRATION] Order ' . $order['id'] . ' auto-cancelled due to QR expiration');
                
                // Send notifications async (non-blocking)
                if ($orderDetails && $orderDetails['student_id']) {
                    $this->sendCancellationNotificationsAsync($orderDetails, $cancellationReason);
                }
            } else {
                log_message('error', '[QR-EXPIRATION] Failed to auto-cancel expired order: ' . $order['id']);
            }
        }
    }

    /**
     * Batch process to auto-cancel orders with expired QR codes
     * This method can be called via cron job or scheduled task
     */
    public function processExpiredOrders()
    {
        try {
            log_message('info', '[QR-BATCH-EXPIRATION] Starting batch processing of expired orders');
            
            // Get all non-cancelled, non-completed orders
            $orders = $this->orderModel->whereNotIn('status', ['cancelled', 'completed'])
                                     ->findAll();
            
            $processedCount = 0;
            $cancelledCount = 0;
            
            foreach ($orders as $order) {
                $processedCount++;
                
                if ($this->isQRExpired($order)) {
                    log_message('info', '[QR-BATCH-EXPIRATION] Processing expired order: ' . $order['id']);
                    
                    $updated = $this->orderModel->update($order['id'], [
                        'status' => 'cancelled',
                        'cancelled_at' => date('Y-m-d H:i:s'),
                        'cancellation_reason' => 'Automatically cancelled - QR code expired after 7 days'
                    ]);
                    
                    if ($updated) {
                        $cancelledCount++;
                        log_message('info', '[QR-BATCH-EXPIRATION] Auto-cancelled order: ' . $order['id']);
                    }
                }
            }
            
            log_message('info', '[QR-BATCH-EXPIRATION] Batch processing complete. Processed: ' . $processedCount . ', Cancelled: ' . $cancelledCount);
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Processed ' . $processedCount . ' orders, cancelled ' . $cancelledCount . ' expired orders',
                'processed' => $processedCount,
                'cancelled' => $cancelledCount
            ]);
            
        } catch (\Exception $e) {
            log_message('error', '[QR-BATCH-EXPIRATION] Exception: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error processing expired orders: ' . $e->getMessage()
            ]);
        }
    }
}