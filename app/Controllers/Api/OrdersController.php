<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Helpers\ApiResponse;
use CodeIgniter\HTTP\ResponseInterface;

class OrdersController extends BaseController
{
    protected $orderModel;

    public function __construct()
    {
        $this->orderModel = new \App\Models\OrderModel();
        helper(['form', 'url']);
    }

    /**
     * Get recent orders for logged-in student
     */
    public function recent()
    {
        try {
            $studentId = session()->get('student_id');
            
            if (!$studentId) {
                return $this->response->setJSON(
                    ApiResponse::authenticationError('Please log in to view orders')
                )->setStatusCode(ApiResponse::HTTP_UNAUTHORIZED);
            }

            // Get recent orders (last 10)
            $orders = $this->orderModel
                ->where('student_id', $studentId)
                ->orderBy('created_at', 'DESC')
                ->limit(10)
                ->findAll();

            // Format orders data
            $formattedOrders = array_map(function($order) {
                return [
                    'id' => $order['id'],
                    'order_number' => $order['order_number'] ?? 'N/A',
                    'status' => $order['status'],
                    'total_amount' => $order['total_amount'],
                    'created_at' => $order['created_at'],
                    'formatted_total' => '₱' . number_format($order['total_amount'], 2),
                    'formatted_date' => date('M d, Y g:i A', strtotime($order['created_at']))
                ];
            }, $orders);

            return $this->response->setJSON(
                ApiResponse::success([
                    'orders' => $formattedOrders,
                    'count' => count($formattedOrders)
                ], 'Recent orders retrieved successfully')
            )->setStatusCode(ApiResponse::HTTP_OK);

        } catch (\Exception $e) {
            log_message('error', 'Error loading recent orders: ' . $e->getMessage());
            
            $response = ApiResponse::handleException($e);
            return $this->response->setJSON($response)->setStatusCode($response['status_code']);
        }
    }

    /**
     * Get order statistics
     */
    public function stats()
    {
        try {
            $studentId = session()->get('student_id');
            
            if (!$studentId) {
                return $this->response->setJSON(
                    ApiResponse::authenticationError('Please log in to view order statistics')
                )->setStatusCode(ApiResponse::HTTP_UNAUTHORIZED);
            }

            $stats = [
                'total' => $this->orderModel->where('student_id', $studentId)->countAllResults(),
                'pending' => $this->orderModel->where('student_id', $studentId)->where('status', 'pending')->countAllResults(),
                'confirmed' => $this->orderModel->where('student_id', $studentId)->where('status', 'confirmed')->countAllResults(),
                'completed' => $this->orderModel->where('student_id', $studentId)->where('status', 'completed')->countAllResults(),
                'cancelled' => $this->orderModel->where('student_id', $studentId)->where('status', 'cancelled')->countAllResults()
            ];

            return $this->response->setJSON(
                ApiResponse::success([
                    'stats' => $stats
                ], 'Order statistics retrieved successfully')
            )->setStatusCode(ApiResponse::HTTP_OK);

        } catch (\Exception $e) {
            log_message('error', 'Error loading order statistics: ' . $e->getMessage());
            
            $response = ApiResponse::handleException($e);
            return $this->response->setJSON($response)->setStatusCode($response['status_code']);
        }
    }

    /**
     * Create new order from checkout
     */
    public function create()
    {
        try {
            // Get student ID from session or header
            $studentId = session()->get('student_id');
            
            if (!$studentId) {
                // Check if student ID was passed in request headers as fallback
                $bodyStudentId = $this->request->getHeaderLine('X-Student-ID');
                if ($bodyStudentId) {
                    $studentId = $bodyStudentId;
                }
            }
            
            if (!$studentId) {
                return $this->response->setJSON(
                    ApiResponse::authenticationError('Please log in to place an order')
                )->setStatusCode(ApiResponse::HTTP_UNAUTHORIZED);
            }

            // Get JSON data from request
            $data = $this->request->getJSON(true);
            
            if (!$data) {
                return $this->response->setJSON(
                    ApiResponse::badRequestError('Invalid request data')
                )->setStatusCode(ApiResponse::HTTP_BAD_REQUEST);
            }

            // Initialize required models
            $cartModel = new \App\Models\ShoppingCartModel();
            $orderItemModel = new \App\Models\OrderItemModel();
            $productModel = new \App\Models\ProductModel();
            $qrCodeService = new \App\Services\QRCodeService();

            // Check if this is a buy now order or cart order
            $isBuyNow = isset($data['product_id']) && !empty($data['product_id']);
            
            if ($isBuyNow) {
                // Handle Buy Now order
                $productId = $data['product_id'];
                $quantity = (int)($data['quantity'] ?? 1);
                
                if ($quantity <= 0) {
                    return $this->response->setJSON(
                        ApiResponse::badRequestError('Invalid quantity specified')
                    )->setStatusCode(ApiResponse::HTTP_BAD_REQUEST);
                }
                
                $product = $productModel->find($productId);
                if (!$product || $product['status'] !== 'active') {
                    return $this->response->setJSON(
                        ApiResponse::notFoundError('Product not found or unavailable')
                    )->setStatusCode(ApiResponse::HTTP_NOT_FOUND);
                }

                if ($product['stock'] < $quantity) {
                    return $this->response->setJSON(
                        ApiResponse::conflictError('Insufficient stock available. Only ' . $product['stock'] . ' items left.')
                    )->setStatusCode(ApiResponse::HTTP_CONFLICT);
                }

                $orderItems = [[
                    'product_id' => $productId,
                    'product' => $product,
                    'quantity' => $quantity,
                    'price' => $product['price']
                ]];
                $totalAmount = $product['price'] * $quantity;
                
            } else {
                // Handle Cart order
                $cartItems = $cartModel->getCartItemsWithProduct($studentId);
                
                if (empty($cartItems)) {
                    return $this->response->setJSON(
                        ApiResponse::badRequestError('Your cart is empty')
                    )->setStatusCode(ApiResponse::HTTP_BAD_REQUEST);
                }

                $orderItems = $cartItems;
                $totalAmount = $cartModel->getCartTotal($studentId);
            }

            // Validate stock for all items
            foreach ($orderItems as $item) {
                $product = $item['product'] ?? $productModel->find($item['product_id']);
                if (!$product || $product['stock'] < $item['quantity']) {
                    return $this->response->setJSON(
                        ApiResponse::conflictError('Insufficient stock for ' . ($product['name'] ?? 'product'))
                    )->setStatusCode(ApiResponse::HTTP_CONFLICT);
                }
            }

            // Generate order details
            $orderNumber = $this->orderModel->generateOrderNumber();
            $verificationToken = $this->orderModel->generateVerificationToken();
            $qrExpiresAt = date('Y-m-d H:i:s', strtotime('+1 day')); // QR expires in 24 hours

            // Create order
            $orderData = [
                'order_number' => $orderNumber,
                'student_id' => $studentId,
                'total_amount' => $totalAmount,
                'verification_token' => $verificationToken,
                'qr_expires_at' => $qrExpiresAt,
                'status' => 'pending',
                // Add customer information from checkout form
                'customer_name' => $data['customer_name'] ?? '',
                'customer_email' => $data['customer_email'] ?? '',
                'pickup_location' => $data['pickup_location'] ?? 'main_office',
                'special_instructions' => $data['special_instructions'] ?? ''
            ];

            $orderId = $this->orderModel->insert($orderData);

            if (!$orderId) {
                return $this->response->setJSON(
                    ApiResponse::error('Failed to create order', ApiResponse::HTTP_INTERNAL_SERVER_ERROR)
                )->setStatusCode(ApiResponse::HTTP_INTERNAL_SERVER_ERROR);
            }

            // Create order items and generate QR codes
            foreach ($orderItems as $item) {
                $orderItemId = $orderItemModel->insert([
                    'order_id' => $orderId,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price']
                ]);

                if (!$orderItemId) {
                    log_message('error', 'Failed to create order item for product: ' . $item['product_id']);
                    continue;
                }

                // Generate QR code for individual item
                $itemQRData = json_encode([
                    'type' => 'item',
                    'order_id' => $orderId,
                    'order_item_id' => $orderItemId,
                    'product_id' => $item['product_id'],
                    'token' => $verificationToken
                ]);

                $orderItemModel->update($orderItemId, ['qr_code' => $itemQRData]);

                // Update product stock
                $productModel->updateStock($item['product_id'], $item['quantity']);
            }

            // Generate master QR code for order
            try {
                $qrImagePath = $qrCodeService->generateOrderQR($orderId, $orderNumber, $verificationToken);
                
                // Update order with QR code path
                $this->orderModel->update($orderId, ['qr_code_path' => $qrImagePath]);
                
                log_message('info', '[ORDER] QR code generated successfully for order: ' . $orderNumber);
                
            } catch (\Exception $e) {
                log_message('error', '[ORDER] Failed to generate QR code for order: ' . $orderNumber . ' - ' . $e->getMessage());
                // Continue without QR code if generation fails
            }

            // Generate master QR data for order
            $orderQRData = json_encode([
                'type' => 'order',
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'token' => $verificationToken,
                'total_amount' => $totalAmount
            ]);

            $this->orderModel->update($orderId, ['qr_code' => $orderQRData]);

            // Clear cart if this was a cart order
            if (!$isBuyNow) {
                $cartModel->clearCart($studentId);
            }

            log_message('info', '[ORDER] Order created successfully: ' . $orderNumber . ' for student: ' . $studentId);

            return $this->response->setJSON(
                ApiResponse::orderSuccess([
                    'order_id' => $orderId,
                    'order_number' => $orderNumber,
                    'total_amount' => $totalAmount,
                    'redirect_url' => base_url('/shop/order/' . $orderId)
                ], 'Order placed successfully!')
            )->setStatusCode(ApiResponse::HTTP_CREATED);

        } catch (\Exception $e) {
            log_message('error', '[ORDER] Error creating order: ' . $e->getMessage());
            
            $response = ApiResponse::handleException($e);
            return $this->response->setJSON($response)->setStatusCode($response['status_code']);
        }
    }
} 