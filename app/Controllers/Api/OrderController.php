<?php

namespace App\Controllers\Api;

use CodeIgniter\RESTful\ResourceController;
use App\Models\OrderModel;
use App\Models\OrderItemModel;
use App\Models\ShoppingCartModel;
use App\Models\ProductModel;
use App\Models\StudentModel;
use App\Services\ComprehensiveNotificationService;

class OrderController extends ResourceController
{
    protected $modelName = 'App\Models\OrderModel';
    protected $format = 'json';

    protected $orderModel;
    protected $orderItemModel;
    protected $cartModel;
    protected $productModel;
    protected $studentModel;
    protected $notificationService;

    public function __construct()
    {
        $this->orderModel = new OrderModel();
        $this->orderItemModel = new OrderItemModel();
        $this->cartModel = new ShoppingCartModel();
        $this->productModel = new ProductModel();
        $this->studentModel = new StudentModel();
        $this->notificationService = new ComprehensiveNotificationService();
    }

    /**
     * Create a new order from cart items
     */
    public function create()
    {
        // Check if user is logged in
        $session = \Config\Services::session();
        $studentId = $session->get('student_id');
        
        if (!$studentId) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Authentication required',
                'data' => null
            ], 401);
        }

        try {
            // Get input data
            $json = $this->request->getJSON(true);
            
            if (!$json) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Invalid JSON data',
                    'data' => null
                ], 400);
            }

            // Validate required fields
            $requiredFields = ['first_name', 'last_name', 'email', 'phone', 'pickup_method', 'payment_method'];
            foreach ($requiredFields as $field) {
                if (empty($json[$field])) {
                    return $this->respond([
                        'status' => 'error',
                        'message' => "Field '{$field}' is required",
                        'data' => null
                    ], 400);
                }
            }

            // Get cart items for the student
            $cartItems = $this->cartModel->getCartItemsWithProduct($studentId);
            
            if (empty($cartItems)) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Cart is empty',
                    'data' => null
                ], 400);
            }

            // Start database transaction
            $db = \Config\Database::connect();
            $db->transStart();

            // Generate order details
            $orderNumber = $this->orderModel->generateOrderNumber();
            $verificationToken = $this->orderModel->generateVerificationToken();
            $qrExpiresAt = date('Y-m-d H:i:s', strtotime('+7 days'));
            $totalAmount = (float) $json['total'];

            log_message('info', '[API-ORDER] Creating order for student: ' . $studentId . ', total: ' . $totalAmount);

            // Create order
            $orderData = [
                'order_number' => $orderNumber,
                'student_id' => (int) $studentId,
                'customer_first_name' => trim($json['first_name']),
                'customer_last_name' => trim($json['last_name']),
                'customer_email' => trim($json['email']),
                'customer_phone' => trim($json['phone']),
                'pickup_location' => $json['pickup_location'] ?? 'main_office',
                'special_instructions' => $json['special_instructions'] ?? '',
                'payment_method' => $json['payment_method'],
                'total_amount' => $totalAmount,
                'verification_token' => $verificationToken,
                'qr_expires_at' => $qrExpiresAt,
                'order_type' => 'cart',
                'status' => 'pending'
            ];
            
            $orderId = $this->orderModel->insert($orderData);
            
            if (!$orderId) {
                $db->transRollback();
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Failed to create order',
                    'data' => null
                ], 500);
            }
            
            log_message('info', '[API-ORDER] Order created with ID: ' . $orderId);

            // Create order items
            foreach ($cartItems as $item) {
                $orderItemData = [
                    'order_id' => (int) $orderId,
                    'product_id' => (int) $item['product_id'],
                    'quantity' => (int) $item['quantity'],
                    'price' => (float) $item['price'],
                    'created_at' => date('Y-m-d H:i:s') // Explicitly set timestamp
                ];
                
                log_message('info', '[API-ORDER] Inserting order item data: ' . json_encode($orderItemData));
                
                $orderItemId = $this->orderItemModel->insert($orderItemData);
                
                if (!$orderItemId) {
                    $db->transRollback();
                    log_message('error', '[API-ORDER] Failed to insert order item: ' . json_encode($orderItemData));
                    return $this->respond([
                        'status' => 'error',
                        'message' => 'Failed to create order item for product: ' . $item['product_id'],
                        'data' => null
                    ], 500);
                }
                
                log_message('info', '[API-ORDER] Order item created with ID: ' . $orderItemId);

                // Generate QR code for individual item
                $itemQRData = json_encode([
                    'type' => 'item',
                    'order_id' => $orderId,
                    'order_item_id' => $orderItemId,
                    'product_id' => $item['product_id'],
                    'token' => $verificationToken,
                    'expires_at' => $qrExpiresAt
                ]);

                // Update order item with QR code
                $updateData = ['qr_code' => $itemQRData];
                $updateResult = $this->orderItemModel->where('id', $orderItemId)->set($updateData)->update();
                
                if (!$updateResult) {
                    log_message('warning', '[API-ORDER] Failed to update order item QR code for item: ' . $orderItemId);
                }

                // Update product stock
                $stockUpdateResult = $this->productModel->updateStock($item['product_id'], $item['quantity']);
                
                if (!$stockUpdateResult) {
                    log_message('warning', '[API-ORDER] Failed to update stock for product: ' . $item['product_id']);
                }
            }

            // Generate master QR code for order
            $orderQRData = json_encode([
                'order_number' => $orderNumber,
                'student_id' => (string) $studentId,
                'total_amount' => $totalAmount,
                'verification_token' => $verificationToken,
                'timestamp' => time()
            ]);
            
            $base64QRData = base64_encode($orderQRData);

            // Update order with QR code
            $orderUpdateData = ['qr_code' => $base64QRData];
            $orderUpdateResult = $this->orderModel->where('id', $orderId)->set($orderUpdateData)->update();
            
            if (!$orderUpdateResult) {
                log_message('warning', '[API-ORDER] Failed to update order QR code for order: ' . $orderId);
            }

            // Clear cart
            $this->cartModel->clearCart($studentId);
            
            log_message('info', '[API-ORDER] Order processing completed successfully: ' . $orderNumber);
            
            // Complete transaction
            $db->transComplete();
            
            if ($db->transStatus() === false) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Database transaction failed',
                    'data' => null
                ], 500);
            }

            // ======================================
            // SEND COMPREHENSIVE NOTIFICATIONS
            // ======================================
            
            // 1. NOTIFY ALL ADMINS OF NEW ORDER (Student → Admin)
            try {
                $adminNotificationSent = $this->notificationService->notifyAdminsNewOrder($orderId, $studentId);
                
                if ($adminNotificationSent) {
                    log_message('info', '[API-ORDER] Admin notification sent successfully for order: ' . $orderNumber);
                } else {
                    log_message('warning', '[API-ORDER] Failed to send admin notification for order: ' . $orderNumber);
                }
            } catch (\Exception $e) {
                // Don't fail order creation if notification fails
                log_message('error', '[API-ORDER] Admin notification failed: ' . $e->getMessage());
            }
            
            // 2. SEND ORDER PLACED EMAIL NOTIFICATION
            try {
                // Get student info for email
                $student = $this->studentModel->find($studentId);
                
                if ($student) {
                    // Map pickup location for email
                    $pickupLocations = [
                        'main_office' => 'Main Office - Production and Auxiliary Services',
                        'cafeteria' => 'Cafeteria Building',
                        'library' => 'Library Building'
                    ];
                    
                    // Prepare order details for email
                    $orderDetails = [
                        'order_number' => $orderNumber,
                        'order_date' => date('Y-m-d H:i:s'),
                        'total_amount' => $totalAmount,
                        'pickup_location' => $pickupLocations[$orderData['pickup_location']] ?? 'CSPC Campus Store',
                        'items' => []
                    ];
                    
                    // Format cart items for email
                    foreach ($cartItems as $item) {
                        $orderDetails['items'][] = [
                            'name' => $item['name'] ?? 'Product #' . $item['product_id'],
                            'quantity' => (int) $item['quantity'],
                            'price' => (float) $item['price']
                        ];
                    }
                    
                    // Send order placed email
                    $emailService = new \App\Services\EmailService();
                    $emailSent = $emailService->sendOrderPlacedEmail(
                        $student['email'],
                        $student['name'],
                        $orderDetails
                    );
                    
                    if ($emailSent) {
                        log_message('info', '[API-ORDER] Order placed email sent successfully to: ' . $student['email']);
                    } else {
                        log_message('error', '[API-ORDER] Failed to send order placed email to: ' . $student['email']);
                    }
                } else {
                    log_message('error', '[API-ORDER] Student not found for email notification: ' . $studentId);
                }
            } catch (\Exception $e) {
                // Don't fail the order creation if email fails
                log_message('error', '[API-ORDER] Order email notification failed: ' . $e->getMessage());
                log_message('error', '[API-ORDER] Email error trace: ' . $e->getTraceAsString());
            }

            // Return success response
            return $this->respond([
                'status' => 'success',
                'message' => 'Order placed successfully!',
                'data' => [
                    'order_id' => $orderId,
                    'order_number' => $orderNumber,
                    'total_amount' => $totalAmount,
                    'redirect_url' => base_url('/student/orders/view/' . $orderId)
                ]
            ], 201);
            
        } catch (\Exception $e) {
            // Rollback transaction if started
            if (isset($db)) {
                $db->transRollback();
            }
            
            log_message('error', '[API-ORDER] Error processing order: ' . $e->getMessage());
            log_message('error', '[API-ORDER] Stack trace: ' . $e->getTraceAsString());
            
            return $this->respond([
                'status' => 'error',
                'message' => 'Failed to process order. Please try again.',
                'data' => null
            ], 500);
        }
    }

    /**
     * Get order details
     */
    public function show($id = null)
    {
        $session = \Config\Services::session();
        $studentId = $session->get('student_id');
        
        if (!$studentId) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Authentication required',
                'data' => null
            ], 401);
        }

        if (!$id) {
            return $this->respond([
                'status' => 'error',
                'message' => 'Order ID is required',
                'data' => null
            ], 400);
        }

        try {
            // Get order with student verification
            $order = $this->orderModel->where('id', $id)
                                    ->where('student_id', $studentId)
                                    ->first();
            
            if (!$order) {
                return $this->respond([
                    'status' => 'error',
                    'message' => 'Order not found',
                    'data' => null
                ], 404);
            }

            // Get order items with product details
            $orderItems = $this->orderItemModel->getOrderItemsWithProduct($id);

            return $this->respond([
                'status' => 'success',
                'message' => 'Order retrieved successfully',
                'data' => [
                    'order' => $order,
                    'items' => $orderItems
                ]
            ], 200);
            
        } catch (\Exception $e) {
            log_message('error', '[API-ORDER] Error retrieving order: ' . $e->getMessage());
            
            return $this->respond([
                'status' => 'error',
                'message' => 'Failed to retrieve order',
                'data' => null
            ], 500);
        }
    }
}