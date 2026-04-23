<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\OrderModel;
use App\Models\VehiclePassModel;
use App\Services\QRCodeService;
use QrReader\QrReader;

class QRScannerController extends BaseController
{
    protected $orderModel;
    protected $vehiclePassModel;
    protected $qrCodeService;

    public function __construct()
    {
        $this->orderModel = new OrderModel();
        $this->vehiclePassModel = new VehiclePassModel();
        $this->qrCodeService = new QRCodeService();
    }

    /**
     * Process QR code data (unified endpoint for camera scanning)
     */
    public function process()
    {
        $startTime = microtime(true);
        log_message('info', '[QR-SCANNER] ====== QR PROCESSING SESSION START ======');
        log_message('info', '[QR-SCANNER] Request method: ' . $this->request->getMethod());
        log_message('info', '[QR-SCANNER] Request URI: ' . $this->request->getUri());
        log_message('info', '[QR-SCANNER] Request headers: ' . json_encode($this->request->getHeaders()));
        
        try {
            // Get input data from both POST and JSON
            $input = $this->request->getJSON(true) ?? [];
            $postData = $this->request->getPost();
            
            log_message('info', '[QR-SCANNER] Raw JSON input: ' . json_encode($input));
            log_message('info', '[QR-SCANNER] Raw POST data: ' . json_encode($postData));
            
            $qrData = $input['qr_data'] ?? $this->request->getPost('qr_data');
            $orderNumber = $input['order_number'] ?? '';
            $action = $input['action'] ?? '';
            $scanType = $input['scan_type'] ?? 'unknown';
            
            log_message('info', '[QR-SCANNER] Extracted parameters:');
            log_message('info', '[QR-SCANNER]   - QR Data length: ' . (is_string($qrData) ? strlen($qrData) : 'Not string'));
            log_message('info', '[QR-SCANNER]   - QR Data preview: ' . (is_string($qrData) ? substr($qrData, 0, 200) . '...' : 'Not string'));
            log_message('info', '[QR-SCANNER]   - Order Number: ' . $orderNumber);
            log_message('info', '[QR-SCANNER]   - Action: ' . $action);
            log_message('info', '[QR-SCANNER]   - Scan Type: ' . $scanType);
            
            if (empty($qrData)) {
                log_message('error', '[QR-SCANNER] No QR data provided in request');
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'No QR data provided',
                    'message' => 'QR data is required for processing',
                    'debug' => [
                        'input' => $input,
                        'post' => $postData,
                        'request_method' => $this->request->getMethod()
                    ]
                ]);
            }

            log_message('info', '[QR-SCANNER] QR data validation passed, starting processing...');
            
            // Parse QR data if it's JSON
            $parsedData = null;
            if (is_string($qrData)) {
                log_message('info', '[QR-SCANNER] Attempting to parse QR data as JSON...');
                $parsedData = json_decode($qrData, true);
                
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $jsonError = json_last_error_msg();
                    log_message('warning', '[QR-SCANNER] Failed to parse QR data as JSON: ' . $jsonError);
                    log_message('info', '[QR-SCANNER] Raw QR data (first 500 chars): ' . substr($qrData, 0, 500));
                    log_message('info', '[QR-SCANNER] Data type: ' . gettype($qrData));
                    // Not JSON, treat as plain text
                    $parsedData = null;
                } else {
                    log_message('info', '[QR-SCANNER] Successfully parsed JSON data');
                    log_message('info', '[QR-SCANNER] Parsed data keys: ' . json_encode(array_keys($parsedData)));
                    log_message('info', '[QR-SCANNER] Parsed data: ' . json_encode($parsedData));
                }
            } else {
                log_message('warning', '[QR-SCANNER] QR data is not a string: ' . gettype($qrData));
            }
            
            // Extract order number from parsed data if available
            if (empty($orderNumber) && $parsedData && isset($parsedData['order_number'])) {
                $orderNumber = $parsedData['order_number'];
                log_message('info', '[QR-SCANNER] Extracted order number from parsed data: ' . $orderNumber);
            }
            
            // Admin session validation
            $adminId = session('admin_id');
            $adminName = session('admin_name');
            $adminLoggedIn = session('admin_logged_in');
            
            log_message('info', '[QR-SCANNER] Admin session info:');
            log_message('info', '[QR-SCANNER]   - Admin ID: ' . ($adminId ?? 'null'));
            log_message('info', '[QR-SCANNER]   - Admin Name: ' . ($adminName ?? 'null'));
            log_message('info', '[QR-SCANNER]   - Admin Logged In: ' . ($adminLoggedIn ? 'true' : 'false'));
            
            // If this is an order completion request
            if ($action === 'complete_order' && !empty($orderNumber)) {
                log_message('info', '[QR-SCANNER] Processing order completion request for: ' . $orderNumber);
                return $this->completeOrder($orderNumber, $parsedData);
            }
            
            // Default: Process the QR data using existing logic (for backward compatibility)
            log_message('info', '[QR-SCANNER] Using default QR processing logic (backward compatibility)');
            $processResult = $this->processQRData($qrData);
            log_message('info', '[QR-SCANNER] Default processing result: ' . json_encode($processResult));
            
            $endTime = microtime(true);
            $processingTime = ($endTime - $startTime) * 1000; // Convert to milliseconds
            log_message('info', '[QR-SCANNER] Processing completed in: ' . round($processingTime, 2) . 'ms');
            
            return $this->response->setJSON([
                'success' => true,
                'result' => $processResult,
                'qr_data' => $qrData,
                'scan_method' => 'camera',
                'message' => 'QR code processed successfully',
                'processing_time_ms' => round($processingTime, 2),
                'debug' => [
                    'action' => $action,
                    'order_number' => $orderNumber,
                    'parsed_data_keys' => $parsedData ? array_keys($parsedData) : null
                ]
            ]);

        } catch (\Exception $e) {
            $endTime = microtime(true);
            $processingTime = ($endTime - $startTime) * 1000;
            
            log_message('error', '[QR-SCANNER] ====== CRITICAL EXCEPTION ======');
            log_message('error', '[QR-SCANNER] Exception class: ' . get_class($e));
            log_message('error', '[QR-SCANNER] Exception message: ' . $e->getMessage());
            log_message('error', '[QR-SCANNER] Exception file: ' . $e->getFile() . ':' . $e->getLine());
            log_message('error', '[QR-SCANNER] Exception trace: ' . $e->getTraceAsString());
            log_message('error', '[QR-SCANNER] Processing time before error: ' . round($processingTime, 2) . 'ms');
            
            return $this->response->setJSON([
                'success' => false,
                'error' => 'System error occurred',
                'message' => 'A system error occurred while processing QR data: ' . $e->getMessage(),
                'debug' => [
                    'exception_class' => get_class($e),
                    'exception_file' => $e->getFile(),
                    'exception_line' => $e->getLine(),
                    'processing_time_ms' => round($processingTime, 2)
                ]
            ]);
        } finally {
            log_message('info', '[QR-SCANNER] ====== QR PROCESSING SESSION END ======');
        }
    }
    
    /**
     * Complete an order based on QR scan
     */
    private function completeOrder($orderNumber, $qrData = null)
    {
        $startTime = microtime(true);
        log_message('info', '[ORDER-COMPLETION] ====== ORDER COMPLETION START ======');
        log_message('info', '[ORDER-COMPLETION] Order Number: ' . $orderNumber);
        log_message('info', '[ORDER-COMPLETION] QR Data provided: ' . ($qrData ? 'Yes' : 'No'));
        
        if ($qrData) {
            log_message('info', '[ORDER-COMPLETION] QR Data structure: ' . json_encode($qrData));
        }
        
        try {
            // Validate admin session
            $adminId = session('admin_id');
            $adminName = session('admin_name');
            $adminLoggedIn = session('admin_logged_in');
            
            log_message('info', '[ORDER-COMPLETION] Admin validation:');
            log_message('info', '[ORDER-COMPLETION]   - Admin ID: ' . ($adminId ?? 'null'));
            log_message('info', '[ORDER-COMPLETION]   - Admin Name: ' . ($adminName ?? 'null'));
            log_message('info', '[ORDER-COMPLETION]   - Admin Logged In: ' . ($adminLoggedIn ? 'true' : 'false'));
            
            if (!$adminLoggedIn || !$adminId) {
                log_message('error', '[ORDER-COMPLETION] Admin not authenticated');
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Authentication required',
                    'message' => 'Admin authentication is required to complete orders',
                    'redirect' => '/admin/login'
                ]);
            }
            
            // Find the order by order number
            log_message('info', '[ORDER-COMPLETION] Searching for order: ' . $orderNumber);
            $order = $this->orderModel->where('order_number', $orderNumber)->first();
            
            if (!$order) {
                log_message('error', '[ORDER-COMPLETION] Order not found: ' . $orderNumber);
                log_message('info', '[ORDER-COMPLETION] Running additional search queries...');
                
                // Try additional search methods
                $allOrdersCount = $this->orderModel->countAll();
                $recentOrders = $this->orderModel->orderBy('id', 'DESC')->findAll(5);
                
                log_message('info', '[ORDER-COMPLETION] Total orders in database: ' . $allOrdersCount);
                log_message('info', '[ORDER-COMPLETION] Recent order numbers: ' . json_encode(array_column($recentOrders, 'order_number')));
                
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Order not found: ' . $orderNumber,
                    'debug' => [
                        'searched_order_number' => $orderNumber,
                        'total_orders_in_db' => $allOrdersCount,
                        'recent_orders' => array_column($recentOrders, 'order_number')
                    ]
                ]);
            }
            
            log_message('info', '[ORDER-COMPLETION] Order found successfully');
            log_message('info', '[ORDER-COMPLETION] Order details:');
            log_message('info', '[ORDER-COMPLETION]   - Order ID: ' . $order['id']);
            log_message('info', '[ORDER-COMPLETION]   - Order Number: ' . $order['order_number']);
            log_message('info', '[ORDER-COMPLETION]   - Current Status: ' . $order['status']);
            log_message('info', '[ORDER-COMPLETION]   - Student ID: ' . $order['student_id']);
            log_message('info', '[ORDER-COMPLETION]   - Total Amount: ' . ($order['total_amount'] ?? 'N/A'));
            log_message('info', '[ORDER-COMPLETION]   - Created At: ' . $order['created_at']);
            
            // Check if order is already completed
            if ($order['status'] === 'completed') {
                log_message('warning', '[ORDER-COMPLETION] Order already completed');
                
                $studentInfo = $this->getStudentInfo($order['student_id']);
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Order was already completed',
                    'order' => $order,
                    'student_info' => $studentInfo,
                    'already_completed' => true
                ]);
            }
            
            log_message('info', '[ORDER-COMPLETION] Order not yet completed, proceeding with completion...');
            
            // Check if order can be completed
            $validStatuses = ['ready', 'confirmed', 'pending', 'ready_for_pickup'];
            if (!in_array($order['status'], $validStatuses)) {
                log_message('warning', '[ORDER-COMPLETION] Order cannot be completed - invalid status: ' . $order['status']);
                log_message('info', '[ORDER-COMPLETION] Valid statuses are: ' . implode(', ', $validStatuses));
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Order cannot be completed. Current status: ' . $order['status'],
                    'debug' => [
                        'current_status' => $order['status'],
                        'valid_statuses' => $validStatuses
                    ]
                ]);
            }
            
            // Check if order has expired
            if (!empty($order['expires_at'])) {
                log_message('info', '[ORDER-COMPLETION] Checking order expiry: ' . $order['expires_at']);
                $expiresAt = new \DateTime($order['expires_at']);
                $now = new \DateTime();
                
                if ($now > $expiresAt) {
                    log_message('warning', '[ORDER-COMPLETION] Order has expired: ' . $orderNumber);
                    return $this->response->setJSON([
                        'success' => false,
                        'message' => 'Order has expired and cannot be completed',
                        'debug' => [
                            'expires_at' => $order['expires_at'],
                            'current_time' => $now->format('Y-m-d H:i:s')
                        ]
                    ]);
                }
            } else {
                log_message('info', '[ORDER-COMPLETION] No expiry date set for order');
            }
            
            // Verification code check removed - not needed for order completion
            log_message('info', '[ORDER-COMPLETION] Skipping verification code check - not required');
            
            // Get student info before completing order
            log_message('info', '[ORDER-COMPLETION] Loading student information for ID: ' . $order['student_id']);
            $studentInfo = $this->getStudentInfo($order['student_id']);
            
            if (!$studentInfo) {
                log_message('warning', '[ORDER-COMPLETION] Student info not found for ID: ' . $order['student_id']);
            } else {
                log_message('info', '[ORDER-COMPLETION] Student found: ' . ($studentInfo['name'] ?? 'N/A'));
            }
            
            // Mark order as awaiting OR number entry (cashier will complete it)
            log_message('info', '[ORDER-COMPLETION] Updating order status to awaiting_or for cashier OR number entry...');
            $updateData = [
                'status' => 'awaiting_or',
                'qr_scanned' => 1,
                'qr_scanned_at' => date('Y-m-d H:i:s'),
                'admin_verified_by' => $adminId,
                'admin_verified_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            log_message('info', '[ORDER-COMPLETION] Update data: ' . json_encode($updateData));
            
            $updated = $this->orderModel->update($order['id'], $updateData);
            
            if (!$updated) {
                log_message('error', '[ORDER-COMPLETION] Failed to update order status for: ' . $orderNumber);
                $dbError = $this->orderModel->errors();
                log_message('error', '[ORDER-COMPLETION] Database errors: ' . json_encode($dbError));
                
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Failed to update order status',
                    'debug' => [
                        'db_errors' => $dbError,
                        'update_data' => $updateData
                    ]
                ]);
            }
            
            log_message('info', '[ORDER-COMPLETION] Order status updated successfully: ' . $orderNumber);
            
            // **STOCK DECREMENT LOGIC** - Decrement stock for all order items
            log_message('info', '[ORDER-COMPLETION] Starting stock decrement for order: ' . $orderNumber);
            try {
                $db = \Config\Database::connect();
                $orderItems = $db->table('order_items')->where('order_id', $order['id'])->get()->getResultArray();
                
                log_message('info', '[ORDER-COMPLETION] Found ' . count($orderItems) . ' items to process');
                
                foreach ($orderItems as $item) {
                    $quantity = $item['quantity'];
                    $productId = $item['product_id'];
                    $selectedVariations = json_decode($item['selected_variations'] ?? '[]', true);
                    
                    log_message('info', '[ORDER-COMPLETION] Processing item - Product ID: ' . $productId . ', Quantity: ' . $quantity);
                    
                    if (!empty($selectedVariations)) {
                        // Product has variations - decrement option stock
                        log_message('info', '[ORDER-COMPLETION] Product has variations: ' . json_encode($selectedVariations));
                        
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
                                    log_message('info', '[ORDER-COMPLETION] Decremented option "' . $currentOption['option_name'] . '" (ID: ' . $optionId . ') stock: ' . $oldStock . ' -> ' . $newStock);
                                } else {
                                    log_message('warning', '[ORDER-COMPLETION] Variation option not found: ' . $optionId);
                                }
                            }
                        }
                    } else {
                        // No variations - decrement base product stock
                        log_message('info', '[ORDER-COMPLETION] Product has no variations, decrementing base stock');
                        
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
                            log_message('info', '[ORDER-COMPLETION] Decremented product "' . $currentProduct['name'] . '" (ID: ' . $productId . ') stock: ' . $oldStock . ' -> ' . $newStock);
                        } else {
                            log_message('warning', '[ORDER-COMPLETION] Product not found: ' . $productId);
                        }
                    }
                }
                
                log_message('info', '[ORDER-COMPLETION] Stock decrement completed successfully');
            } catch (\Exception $stockException) {
                log_message('error', '[ORDER-COMPLETION] Stock decrement error: ' . $stockException->getMessage());
                log_message('error', '[ORDER-COMPLETION] Stock decrement trace: ' . $stockException->getTraceAsString());
                // Don't fail the order completion if stock decrement fails, just log it
            }
            
            // Get updated order data
            log_message('info', '[ORDER-COMPLETION] Retrieving updated order data...');
            $updatedOrder = $this->orderModel->find($order['id']);
            
            // Log the activity
            log_message('info', '[ORDER-COMPLETION] Logging completion activity...');
            $this->logActivity('order_completed_via_qr', [
                'order_id' => $order['id'],
                'order_number' => $orderNumber,
                'admin_id' => $adminId,
                'scan_method' => 'camera',
                'completed_at' => date('Y-m-d H:i:s')
            ]);
            
            // Create notification for student (awaiting payment)
            log_message('info', '[ORDER-COMPLETION] Creating scan notification...');
            $this->createOrderNotification($order['student_id'], $order['id'], 'scanned');
            
            $endTime = microtime(true);
            $processingTime = ($endTime - $startTime) * 1000;
            
            log_message('info', '[ORDER-COMPLETION] Order scan successful in: ' . round($processingTime, 2) . 'ms');
            log_message('info', '[ORDER-COMPLETION] ====== ORDER SCAN SUCCESS - AWAITING OR NUMBER ======');
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'QR Code scanned successfully. Order is now awaiting OR number entry by cashier.',
                'order' => $updatedOrder,
                'student_info' => $studentInfo,
                'scanned_at' => date('Y-m-d H:i:s'),
                'admin_name' => $adminName,
                'processing_time_ms' => round($processingTime, 2),
                'requires_or_number' => true,
                'next_step' => 'Cashier must input OR number to complete payment'
            ]);
            
        } catch (\Exception $e) {
            $endTime = microtime(true);
            $processingTime = ($endTime - $startTime) * 1000;
            
            log_message('error', '[ORDER-COMPLETION] ====== CRITICAL EXCEPTION ======');
            log_message('error', '[ORDER-COMPLETION] Exception class: ' . get_class($e));
            log_message('error', '[ORDER-COMPLETION] Exception message: ' . $e->getMessage());
            log_message('error', '[ORDER-COMPLETION] Exception file: ' . $e->getFile() . ':' . $e->getLine());
            log_message('error', '[ORDER-COMPLETION] Exception trace: ' . $e->getTraceAsString());
            log_message('error', '[ORDER-COMPLETION] Processing time before error: ' . round($processingTime, 2) . 'ms');
            
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Internal server error: ' . $e->getMessage(),
                'debug' => [
                    'exception_class' => get_class($e),
                    'exception_file' => $e->getFile(),
                    'exception_line' => $e->getLine(),
                    'order_number' => $orderNumber,
                    'processing_time_ms' => round($processingTime, 2)
                ]
            ]);
        } finally {
            log_message('info', '[ORDER-COMPLETION] ====== ORDER COMPLETION END ======');
        }
    }
    
    /**
     * Get student information
     */
    private function getStudentInfo($studentId)
    {
        if (empty($studentId)) {
            return null;
        }
        
        try {
            $db = \Config\Database::connect();
            
            $student = $db->query("
                SELECT 
                    sa.id,
                    sa.email,
                    sp.name,
                    sp.student_id_number,
                    sp.phone,
                    sp.program,
                    sp.college
                FROM students_auth sa
                LEFT JOIN student_profiles sp ON sa.id = sp.student_id
                WHERE sa.id = ?
            ", [$studentId])->getRow();
            
            return $student ? (array)$student : null;
            
        } catch (\Exception $e) {
            log_message('error', '[QR-SCANNER] Failed to get student info: ' . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Log activity
     */
    private function logActivity($action, $details = [])
    {
        try {
            $db = \Config\Database::connect();
            
            // Check if activities table exists
            if ($db->tableExists('activities')) {
                $db->table('activities')->insert([
                    'user_type' => 'admin',
                    'user_id' => session('admin_id'),
                    'action' => $action,
                    'details' => json_encode($details),
                    'ip_address' => $this->request->getIPAddress(),
                    'user_agent' => $this->request->getUserAgent(),
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }
        } catch (\Exception $e) {
            log_message('warning', '[QR-SCANNER] Failed to log activity: ' . $e->getMessage());
        }
    }
    
    /**
     * Create order notification
     */
    private function createOrderNotification($studentId, $orderId, $status)
    {
        try {
            $db = \Config\Database::connect();
            
            // Check if notifications table exists
            if ($db->tableExists('notifications')) {
                $message = $this->getNotificationMessage($status);
                
                $db->table('notifications')->insert([
                    'user_type' => 'student',
                    'user_id' => $studentId,
                    'type' => 'order_update',
                    'title' => 'Order ' . ucfirst($status),
                    'message' => $message,
                    'data' => json_encode([
                        'order_id' => $orderId,
                        'status' => $status,
                        'completed_by' => 'admin'
                    ]),
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }
        } catch (\Exception $e) {
            log_message('warning', '[QR-SCANNER] Failed to create notification: ' . $e->getMessage());
        }
    }
    
    /**
     * Get notification message based on status
     */
    private function getNotificationMessage($status)
    {
        $messages = [
            'completed' => 'Your order has been completed and is ready for pickup!',
            'ready' => 'Your order is ready for pickup.',
            'confirmed' => 'Your order has been confirmed and is being prepared.',
        ];
        
        return $messages[$status] ?? 'Your order status has been updated.';
    }

    /**
     * Main QR Scanner page
     */
    public function index()
    {
        $data = [
            'title' => 'QR Code Scanner',
            'page_title' => 'QR Code Scanner',
            'breadcrumbs' => [
                ['title' => 'Dashboard', 'url' => base_url('admin/dashboard')],
                ['title' => 'QR Scanner', 'url' => '']
            ]
        ];

        return view('admin/qr_scanner/index', $data);
    }

    /**
     * Upload and scan QR code from image file (for modal interface)
     */
    public function scanFile()
    {
        try {
            log_message('info', '[QR-SCANNER] File upload scan initiated');

            // Check for both possible field names from the modal
            $file = $this->request->getFile('qr_file') ?? $this->request->getFile('qr_image');
            
            if (!$file) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'No image file uploaded',
                    'message' => 'Please select an image file to upload'
                ]);
            }
            
            if (!$file->isValid() || $file->hasMoved()) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Invalid file upload',
                    'message' => 'The uploaded file is invalid or corrupted'
                ]);
            }

            // Validate file type
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            if (!in_array($file->getMimeType(), $allowedTypes)) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Invalid file type',
                    'message' => 'Please upload JPG, PNG, or GIF images only.'
                ]);
            }

            // Validate file size (max 5MB)
            if ($file->getSize() > 5 * 1024 * 1024) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'File too large',
                    'message' => 'File size must be less than 5MB.'
                ]);
            }

            // Create temp directory for QR scanning
            $tempDir = WRITEPATH . 'uploads/temp_qr_scans/';
            if (!is_dir($tempDir)) {
                mkdir($tempDir, 0755, true);
            }

            // Move file to temp location
            $fileName = 'qr_scan_' . time() . '_' . uniqid() . '.' . $file->getExtension();
            $filePath = $tempDir . $fileName;
            
            if (!$file->move($tempDir, $fileName)) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Failed to save uploaded file',
                    'message' => 'Unable to save the uploaded file to server'
                ]);
            }

            log_message('info', '[QR-SCANNER] File uploaded successfully: ' . $fileName);

            // Scan QR code from the uploaded image
            $scanResult = $this->decodeQRFromImage($filePath);

            // Clean up temp file
            @unlink($filePath);

            if (!$scanResult['success']) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => $scanResult['error'],
                    'message' => $scanResult['error']
                ]);
            }

            // Process the scanned QR data
            $processResult = $this->processQRData($scanResult['data']);
            
            // Return result in format expected by modal
            return $this->response->setJSON([
                'success' => true,
                'order' => $processResult, // Modal expects 'order' key for backward compatibility
                'qr_data' => $scanResult['data'],
                'decoded_info' => $processResult,
                'scan_method' => 'image_upload',
                'message' => 'QR code scanned successfully from uploaded image'
            ]);

        } catch (\Exception $e) {
            log_message('error', '[QR-SCANNER] Exception in scanFile: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'System error occurred',
                'message' => 'A system error occurred while processing the image: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Scan QR code from text/manual input (for modal interface)
     */
    public function scanText()
    {
        try {
            // Check for both possible field names from the modal
            $qrData = $this->request->getPost('qr_text') ?? $this->request->getPost('qr_data');
            
            if (empty($qrData)) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'No QR data provided',
                    'message' => 'Please enter QR code data in the text area'
                ]);
            }

            log_message('info', '[QR-SCANNER] Manual QR data scan: ' . substr($qrData, 0, 100) . '...');

            // Process the QR data
            $processResult = $this->processQRData($qrData);
            
            // Return result in format expected by modal
            return $this->response->setJSON([
                'success' => true,
                'order' => $processResult, // Modal expects 'order' key for backward compatibility
                'qr_data' => $qrData,
                'decoded_info' => $processResult,
                'scan_method' => 'manual_input',
                'message' => 'QR data processed successfully'
            ]);

        } catch (\Exception $e) {
            log_message('error', '[QR-SCANNER] Exception in scanText: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'System error occurred',
                'message' => 'A system error occurred while processing QR data: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Save vehicle pass sticker number
     * UPDATED: Now includes sticker type validation based on email domain
     */
    public function saveVehiclePassSticker()
    {
        try {
            $applicationId = $this->request->getPost('application_id');
            $stickerNumber = $this->request->getPost('sticker_number');
            $notes = $this->request->getPost('notes') ?? '';
            
            if (empty($applicationId) || empty($stickerNumber)) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Missing required fields',
                    'message' => 'Application ID and sticker number are required'
                ]);
            }

            $vehiclePass = $this->vehiclePassModel->find($applicationId);
            
            if (!$vehiclePass) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Vehicle pass not found',
                    'message' => 'The specified vehicle pass could not be found'
                ]);
            }

            // Check if vehicle pass is approved and not expired
            if ($vehiclePass['status'] !== 'approved') {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Vehicle pass not approved',
                    'message' => 'Only approved vehicle passes can have stickers assigned'
                ]);
            }

            $isExpired = false;
            if ($vehiclePass['valid_until']) {
                $isExpired = strtotime($vehiclePass['valid_until']) < time();
            }

            if ($isExpired) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Vehicle pass expired',
                    'message' => 'Cannot assign sticker to expired vehicle pass'
                ]);
            }
            
            // ============================================
            // STICKER TYPE VALIDATION (EMAIL DOMAIN CHECK)
            // ============================================
            // Check if sticker exists in pre-assigned pool with type
            $db = \Config\Database::connect();
            
            $preAssignedSticker = $db->table('pre_assigned_stickers')
                ->where('sticker_number', strtoupper($stickerNumber))
                ->get()
                ->getRowArray();
            
            if ($preAssignedSticker && !empty($preAssignedSticker['applicant_type'])) {
                // Get applicant email
                $studentAuth = $db->table('students_auth')
                    ->select('email')
                    ->where('id', $vehiclePass['student_id'])
                    ->get()
                    ->getRowArray();
                
                $applicantEmail = $studentAuth['email'] ?? null;
                $stickerApplicantType = $preAssignedSticker['applicant_type'];
                
                // Validate sticker type matches email domain
                $typeValidation = \App\Controllers\Admin\StickerNumbers::validateStickerTypeForEmail($stickerApplicantType, $applicantEmail);
                
                if (!$typeValidation['valid']) {
                    log_message('warning', "[QR-SCANNER] Sticker type mismatch: Sticker {$stickerNumber} is for {$stickerApplicantType}, but applicant email {$applicantEmail} indicates {$typeValidation['expected_type']}");
                    
                    return $this->response->setJSON([
                        'success' => false,
                        'error' => 'Sticker type mismatch',
                        'message' => $typeValidation['message'],
                        'sticker_type' => $stickerApplicantType,
                        'expected_type' => $typeValidation['expected_type'],
                        'email' => $applicantEmail,
                        'suggestion' => "Please select a sticker from the '{$typeValidation['expected_type']}' pool instead."
                    ]);
                }
                
                log_message('info', "[QR-SCANNER] ✅ Sticker type '{$stickerApplicantType}' validated for email '{$applicantEmail}'");
            }
            // ============================================

            // Update vehicle pass with sticker information
            $adminId = session()->get('admin_id') ?? 1;
            
            $updateData = [
                'sticker_number' => $stickerNumber,
                'sticker_assigned_at' => date('Y-m-d H:i:s'),
                'sticker_assigned_by' => $adminId,
                'sticker_notes' => $notes
            ];

            $success = $this->vehiclePassModel->update($applicationId, $updateData);
            
            if ($success) {
                // Update pre-assigned sticker status if exists
                if ($preAssignedSticker) {
                    $db->table('pre_assigned_stickers')
                        ->where('id', $preAssignedSticker['id'])
                        ->update([
                            'status' => 'assigned',
                            'vehicle_pass_id' => $applicationId,
                            'assigned_at' => date('Y-m-d H:i:s'),
                            'assigned_by' => $adminId,
                            'updated_at' => date('Y-m-d H:i:s')
                        ]);
                }
                
                log_message('info', '[QR-SCANNER] Sticker assigned to vehicle pass: ' . $applicationId . ' - Sticker: ' . $stickerNumber . ' by admin: ' . $adminId);
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Sticker number saved successfully',
                    'application_id' => $applicationId,
                    'sticker_number' => $stickerNumber,
                    'assigned_at' => $updateData['sticker_assigned_at'],
                    'assigned_by' => $adminId
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Database update failed',
                    'message' => 'Failed to save sticker number in the database'
                ]);
            }

        } catch (\Exception $e) {
            log_message('error', '[QR-SCANNER] Error saving vehicle pass sticker: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'System error occurred',
                'message' => 'A system error occurred while saving sticker number: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Get QR scanner system status
     */
    public function systemStatus()
    {
        try {
            // Check QR scanning capabilities
            $status = [
                'qr_decoder_library' => class_exists('QrReader\\QrReader'),
                'qr_generator_library' => class_exists('Endroid\\QrCode\\QrCode'),
                'gd_extension' => extension_loaded('gd'),
                'imagick_extension' => extension_loaded('imagick'),
                'file_upload_enabled' => (bool) ini_get('file_uploads'),
                'max_upload_size' => ini_get('upload_max_filesize'),
                'temp_dir_writable' => is_writable(WRITEPATH . 'uploads/'),
                'timestamp' => date('Y-m-d H:i:s')
            ];
            
            // Get QR service status including encryption
            $qrServiceStatus = $this->qrCodeService->getSystemStatus();
            
            // Merge with QR service status
            $status = array_merge($status, [
                'qr_service_status' => $qrServiceStatus,
                'encryption_enabled' => $qrServiceStatus['qr_encryption']['enabled'],
                'encryption_status' => $qrServiceStatus['qr_encryption']['status']
            ]);

            return $this->response->setJSON([
                'success' => true,
                'status' => $status,
                'recommendations' => $this->getSystemRecommendations($status)
            ]);

        } catch (\Exception $e) {
            log_message('error', '[QR-SCANNER] Exception in systemStatus: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Failed to get system status'
            ]);
        }
    }

    /**
     * Decode QR code from image file (now supports encryption)
     */
    private function decodeQRFromImage($imagePath)
    {
        try {
            log_message('info', '[QR-SCANNER] Attempting to decode QR from: ' . $imagePath);
            
            // Use the QRCodeService for unified scanning (supports encryption)
            $scanResult = $this->qrCodeService->scanQRCode($imagePath);
            
            if ($scanResult['success']) {
                $qrData = $scanResult['decoded_data'];
                
                // Log encryption status
                if ($scanResult['is_encrypted']) {
                    log_message('info', '[QR-SCANNER] Successfully decoded encrypted QR code');
                } else {
                    log_message('info', '[QR-SCANNER] Successfully decoded unencrypted QR code');
                }
                
                // Return the decoded data (could be array from JSON or string)
                return [
                    'success' => true, 
                    'data' => is_array($qrData) ? json_encode($qrData) : $qrData,
                    'decoded_data' => $qrData,
                    'is_encrypted' => $scanResult['is_encrypted'],
                    'metadata' => $scanResult['metadata'] ?? null,
                    'warning' => $scanResult['warning'] ?? null
                ];
            } else {
                log_message('warning', '[QR-SCANNER] Failed to decode QR code: ' . $scanResult['error']);
                return [
                    'success' => false, 
                    'error' => $scanResult['error']
                ];
            }

        } catch (\Exception $e) {
            log_message('error', '[QR-SCANNER] QR decode error: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Failed to decode QR code from image: ' . $e->getMessage()];
        }
    }

    /**
     * Process and identify QR data (supports both encrypted and unencrypted)
     * UNIFIED METHOD: Both QR scanning and manual input use this same logic
     */
    private function processQRData($qrData)
    {
        try {
            log_message('info', '[QR-SCANNER] Processing QR data (UNIFIED): ' . substr($qrData, 0, 200));

            // STEP 1: Handle string data (from both QR scan and manual input)
            if (is_string($qrData)) {
                $cleanedData = trim($qrData);
                
                // PRIORITY 1: Check for Application Number pattern (VP + 8 digits)
                if (preg_match('/^VP\d{8}$/', $cleanedData)) {
                    log_message('info', '[QR-SCANNER] DETECTED: Vehicle pass application number (database format): ' . $cleanedData);
                    return $this->processVehiclePassApplicationNumber($cleanedData);
                }
                
                // PRIORITY 2: Check for alternative application number formats
                if (preg_match('/^APP-\d{4}-\d+$/i', $cleanedData) || 
                    preg_match('/^\d{4}-\d+$/', $cleanedData) ||
                    stripos($cleanedData, 'application') !== false) {
                    log_message('info', '[QR-SCANNER] DETECTED: Alternative application number format: ' . $cleanedData);
                    return $this->processVehiclePassApplicationNumber($cleanedData);
                }
                
                // PRIORITY 3: Try encryption service if available
                $encryptionService = $this->qrCodeService->encryptionService ?? null;
                if ($encryptionService) {
                    $decryptResult = $encryptionService->scanAndDecrypt($qrData);
                    
                    if ($decryptResult['success']) {
                        $decodedData = $decryptResult['data'];
                        log_message('info', '[QR-SCANNER] Successfully processed encrypted QR data');
                    } else {
                        // Try as regular JSON
                        $decodedData = json_decode($qrData, true);
                        
                        if (json_last_error() !== JSON_ERROR_NONE) {
                            // PRIORITY 4: Check for order patterns
                            if (preg_match('/^ORD-\d{8}-\d{4}$/', $cleanedData) ||
                                preg_match('/^\d+$/', $cleanedData) && strlen($cleanedData) >= 3) {
                                log_message('info', '[QR-SCANNER] DETECTED: Order number: ' . $cleanedData);
                                return $this->processOrderIdentifier($cleanedData);
                            }
                            
                            // FALLBACK: Treat as plain text
                            return [
                                'type' => 'text',
                                'status' => 'info',
                                'message' => 'Plain text QR code detected',
                                'data' => $qrData,
                                'length' => strlen($qrData)
                            ];
                        }
                    }
                } else {
                    // No encryption service - try JSON decode
                    $decodedData = json_decode($qrData, true);
                    
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        // PRIORITY 4: Check for order patterns
                        if (preg_match('/^ORD-\d{8}-\d{4}$/', $cleanedData) ||
                            preg_match('/^\d+$/', $cleanedData) && strlen($cleanedData) >= 3) {
                            log_message('info', '[QR-SCANNER] DETECTED: Order number: ' . $cleanedData);
                            return $this->processOrderIdentifier($cleanedData);
                        }
                        
                        return [
                            'type' => 'text',
                            'status' => 'info',
                            'message' => 'Plain text QR code detected',
                            'data' => $qrData,
                            'length' => strlen($qrData)
                        ];
                    }
                }
            } else {
                // Data is already decoded (from image scan)
                $decodedData = $qrData;
            }
            
            // STEP 2: Process structured data (JSON)
            if (is_array($decodedData)) {
                // Check for application number in JSON structure
                if (isset($decodedData['application_number']) && 
                    preg_match('/^VP\d{8}$/', $decodedData['application_number'])) {
                    log_message('info', '[QR-SCANNER] DETECTED: Application number in JSON: ' . $decodedData['application_number']);
                    return $this->processVehiclePassApplicationNumber($decodedData['application_number']);
                }
                
                // Check the type field
                $type = $decodedData['type'] ?? 'unknown';
                
                if ($type === 'vehicle_pass' || isset($decodedData['vehicle_pass_number'])) {
                    return $this->processVehiclePassQR($decodedData);
                } elseif ($type === 'order' || isset($decodedData['order_number']) || isset($decodedData['id'])) {
                    // Product order QR (with or without explicit type)
                    return $this->processOrderQR($decodedData);
                } else {
                    return [
                        'type' => 'unknown',
                        'status' => 'error',
                        'message' => 'Unknown QR code type: ' . $type,
                        'raw_data' => $decodedData
                    ];
                }
            } else {
                // STEP 3: Handle plain text fallback
                $cleanedData = trim($decodedData);
                
                // Final check for application number
                if (preg_match('/^VP\d{8}$/', $cleanedData)) {
                    log_message('info', '[QR-SCANNER] DETECTED: Vehicle pass application number (final check): ' . $cleanedData);
                    return $this->processVehiclePassApplicationNumber($cleanedData);
                }
                
                // Check for order patterns
                if (preg_match('/^ORD-\d{8}-\d{4}$/', $cleanedData) ||
                    preg_match('/^\d+$/', $cleanedData) && strlen($cleanedData) >= 3) {
                    log_message('info', '[QR-SCANNER] DETECTED: Order number (final check): ' . $cleanedData);
                    return $this->processOrderIdentifier($cleanedData);
                }
                
                return [
                    'type' => 'text',
                    'status' => 'info',
                    'message' => 'Text QR code detected',
                    'data' => $decodedData,
                    'length' => strlen($decodedData ?? '')
                ];
            }

        } catch (\Exception $e) {
            log_message('error', '[QR-SCANNER] Error processing QR data: ' . $e->getMessage());
            return [
                'type' => 'error',
                'status' => 'error',
                'message' => 'Failed to process QR data: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Process Order QR code - Enhanced Auto-completion with better messaging
     */
    private function processOrderQR($qrData)
    {
        try {
            $orderId = $qrData['order_id'] ?? $qrData['id'] ?? null;
            
            if (!$orderId) {
                return [
                    'type' => 'order',
                    'status' => 'error',
                    'message' => 'Order ID not found in QR code'
                ];
            }

            // Get order from database with student details
            $order = $this->orderModel->find($orderId);
            
            if (!$order) {
                return [
                    'type' => 'order',
                    'status' => 'error',
                    'message' => 'Order not found in database',
                    'order_id' => $orderId
                ];
            }

            // Get student information for better messaging
            $studentInfo = $this->getStudentInfo($order['student_id']);
            $studentName = $studentInfo['name'] ?? 'Student';

            // Check order status and expiration
            $isExpired = false;
            if ($order['qr_expires_at']) {
                $isExpired = strtotime($order['qr_expires_at']) < time();
            }

            // ENHANCED: Check if order is already completed with detailed response
            if ($order['status'] === 'completed') {
                log_message('info', '[QR-SCANNER] QR scanned for already completed order: ' . $order['order_number']);
                
                // Get completion details
                $completedAt = $order['completed_at'] ? date('M j, Y g:i A', strtotime($order['completed_at'])) : 'Unknown';
                $completedBy = $order['completed_by'] ?? $order['admin_completed_by'] ?? 'Unknown Admin';
                
                return [
                    'type' => 'order',
                    'status' => 'already_completed',
                    'order_id' => $orderId,
                    'order_number' => $order['order_number'] ?? 'N/A',
                    'total_amount' => $order['total_amount'] ?? 0,
                    'order_status' => $order['status'],
                    'student_name' => $studentName,
                    'pickup_location' => ucwords(str_replace('_', ' ', $order['pickup_location'] ?? 'CSPC - Production and Auxiliary Services')),
                    'verification_code' => $order['verification_code'] ?? 'N/A',
                    'message' => 'QR Code Already Scanned and Completed',
                    'detail_message' => "This order has already been completed and the QR code was previously scanned.\n\nCompleted: {$completedAt}\nBy: {$completedBy}",
                    'qr_data' => $qrData,
                    'auto_action' => 'show_already_completed',
                    'completed_at' => $order['completed_at'],
                    'completed_by' => $completedBy,
                    'show_receipt' => true,
                    'receipt_url' => base_url('admin/orders/receipt/' . $orderId)
                ];
            }

            // Check if order is expired
            if (!empty($order['qr_expires_at'])) {
                $qrExpiresAt = new \DateTime($order['qr_expires_at']);
                $now = new \DateTime();
                
                if ($now > $qrExpiresAt) {
                    log_message('warning', '[QR-SCANNER] Order QR code has expired: ' . $order['order_number']);
                    return [
                        'type' => 'order',
                        'status' => 'qr_expired',
                        'order_id' => $orderId,
                        'order_number' => $order['order_number'] ?? 'N/A',
                        'total_amount' => $order['total_amount'] ?? 0,
                        'order_status' => $order['status'],
                        'student_name' => $studentName,
                        'message' => '⏰ QR Code Expired',
                        'detail_message' => "This QR code has expired and can no longer be used.\n\nQR Expired: " . $qrExpiresAt->format('M j, Y g:i A') . "\nCurrent Time: " . $now->format('M j, Y g:i A'),
                        'qr_data' => $qrData,
                        'auto_action' => 'none',
                        'qr_expires_at' => $order['qr_expires_at'],
                        'current_time' => $now->format('Y-m-d H:i:s')
                    ];
                }
            }

            // Check if order can be completed
            $canComplete = in_array($order['status'], ['ready_for_pickup', 'confirmed', 'pending', 'ready']);
            
            if ($canComplete) {
                // ENHANCED AUTO-COMPLETE THE ORDER with backend confirmation
                $adminId = session()->get('admin_id') ?? 1;
                $adminName = session()->get('admin_name') ?? 'Admin';
                
                $updateData = [
                    'status' => 'completed',
                    'completed_at' => date('Y-m-d H:i:s'),
                    'completed_by' => $adminId,
                    'admin_completed_by' => $adminId,
                    'qr_scanned_at' => date('Y-m-d H:i:s'),
                    'completion_notes' => 'Auto-completed via QR scan by ' . $adminName,
                    'updated_at' => date('Y-m-d H:i:s')
                ];

                $success = $this->orderModel->update($orderId, $updateData);
                
                if ($success) {
                    log_message('info', '[QR-SCANNER] Order auto-completed via QR scan: ' . $orderId . ' by admin: ' . $adminId);
                    
                    // Log the completion activity
                    $this->logActivity('order_completed_via_qr_scan', [
                        'order_id' => $orderId,
                        'order_number' => $order['order_number'],
                        'student_id' => $order['student_id'],
                        'student_name' => $studentName,
                        'admin_id' => $adminId,
                        'admin_name' => $adminName,
                        'total_amount' => $order['total_amount'],
                        'auto_completed' => true,
                        'scan_method' => 'qr_scanner'
                    ]);
                    
                    // Create notification for student
                    $this->createOrderNotification($order['student_id'], $orderId, 'completed');
                    
                    // ENHANCED SUCCESS RESPONSE with automatic backend confirmation
                    return [
                        'type' => 'order',
                        'status' => 'completed',
                        'order_id' => $orderId,
                        'order_number' => $order['order_number'] ?? 'N/A',
                        'total_amount' => $order['total_amount'] ?? 0,
                        'order_status' => 'completed',
                        'student_name' => $studentName,
                        'pickup_location' => ucwords(str_replace('_', ' ', $order['pickup_location'] ?? 'CSPC - Production and Auxiliary Services')),
                        'verification_code' => $order['verification_code'] ?? 'ORD000064VER',
                        'message' => 'Order Completed Successfully!',
                        'detail_message' => "The order has been marked as completed and is ready for pickup.\n\nOrder Date: " . date('M j, Y g:i A', strtotime($order['created_at'])) . "\nCompleted At: " . date('M j, Y g:i A'),
                        'qr_data' => $qrData,
                        'auto_action' => 'auto_completed',
                        'completed_at' => $updateData['completed_at'],
                        'completed_by' => $adminName,
                        'admin_id' => $adminId,
                        'backend_confirmed' => true,
                        'show_receipt' => true,
                        'receipt_url' => base_url('admin/orders/receipt/' . $orderId),
                        // Enhanced display info for the success prompt
                        'display_info' => [
                            'student_name' => $studentName,
                            'order_number' => $order['order_number'],
                            'total_amount' => '₱' . number_format($order['total_amount'] ?? 0, 2),
                            'pickup_location' => ucwords(str_replace('_', ' ', $order['pickup_location'] ?? 'CSPC - Production and Auxiliary Services')),
                            'order_date' => date('F j, Y \a\t g:i A', strtotime($order['created_at'])),
                            'completed_date' => date('F j, Y \a\t g:i A'),
                            'verification_code' => $order['verification_code'] ?? 'ORD000064VER',
                            'status_badge' => 'COMPLETED'
                        ]
                    ];
                } else {
                    return [
                        'type' => 'order',
                        'status' => 'error',
                        'message' => 'Failed to complete order - database error',
                        'order_id' => $orderId
                    ];
                }
            } else {
                return [
                    'type' => 'order',
                    'status' => 'invalid',
                    'order_id' => $orderId,
                    'order_number' => $order['order_number'] ?? 'N/A',
                    'total_amount' => $order['total_amount'] ?? 0,
                    'order_status' => $order['status'],
                    'student_name' => $studentName,
                    'message' => '❌ Order cannot be completed - invalid status: ' . $order['status'],
                    'qr_data' => $qrData,
                    'auto_action' => 'none'
                ];
            }

        } catch (\Exception $e) {
            log_message('error', '[QR-SCANNER] Error processing order QR: ' . $e->getMessage());
            return [
                'type' => 'order',
                'status' => 'error',
                'message' => 'Failed to process order QR: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Process Order by identifier (order number or ID)
     */
    private function processOrderIdentifier($orderIdentifier)
    {
        try {
            log_message('info', '[QR-SCANNER] Processing order identifier: ' . $orderIdentifier);
            
            // Try to find order by order_number first, then by ID
            $order = null;
            
            // Check if it's a database format order number (ORD-YYYYMMDD-XXXX)
            if (preg_match('/^ORD-\d{8}-\d{4}$/', $orderIdentifier)) {
                $order = $this->orderModel->where('order_number', $orderIdentifier)->first();
            } 
            // Check if it's a numeric ID
            elseif (preg_match('/^\d+$/', $orderIdentifier)) {
                $order = $this->orderModel->find($orderIdentifier);
                
                // If not found by ID, try by order_number as well
                if (!$order) {
                    $order = $this->orderModel->where('order_number', $orderIdentifier)->first();
                }
            }
            
            if (!$order) {
                return [
                    'type' => 'order',
                    'status' => 'error',
                    'message' => 'Order not found for identifier: ' . $orderIdentifier,
                    'order_identifier' => $orderIdentifier
                ];
            }
            
            // Use the existing processOrderQR method with order data
            $orderData = [
                'order_id' => $order['id'],
                'order_number' => $order['order_number'],
                'type' => 'order'
            ];
            
            return $this->processOrderQR($orderData);
            
        } catch (\Exception $e) {
            log_message('error', '[QR-SCANNER] Error processing order identifier: ' . $e->getMessage());
            return [
                'type' => 'order',
                'status' => 'error',
                'message' => 'Failed to process order identifier: ' . $e->getMessage(),
                'order_identifier' => $orderIdentifier
            ];
        }
    }
    /**
     * Process Vehicle Pass QR code by application number - Enhanced with debugging
     */
    private function processVehiclePassApplicationNumber($applicationNumber)
    {
        try {
            log_message('info', '[QR-SCANNER] Processing vehicle pass application number: ' . $applicationNumber);
            
            // Get vehicle pass from database using application number with complete student details
            $vehiclePass = $this->vehiclePassModel->getByApplicationNumberWithDetails($applicationNumber);
            
            if (!$vehiclePass) {
                log_message('warning', '[QR-SCANNER] Vehicle pass not found for application number: ' . $applicationNumber);
                return [
                    'type' => 'vehicle_pass',
                    'status' => 'error',
                    'message' => 'Vehicle pass not found for application number: ' . $applicationNumber,
                    'application_number' => $applicationNumber
                ];
            }

            // DEBUG: Log the raw data from database
            log_message('info', '[QR-SCANNER] Raw vehicle pass data: ' . json_encode($vehiclePass));
            log_message('info', '[QR-SCANNER] Database status field: ' . ($vehiclePass['status'] ?? 'NULL'));
            log_message('info', '[QR-SCANNER] Vehicle pass ID: ' . $vehiclePass['id']);
            log_message('info', '[QR-SCANNER] Student: ' . ($vehiclePass['student_name'] ?? 'N/A'));

            // FIXED: Enhanced status detection - check multiple possible status values
            $rawStatus = $vehiclePass['status'] ?? '';
            $dbStatus = strtolower(trim($rawStatus));
            
            // Status arrays based on database enum values: 'pending','under_review','approved','rejected','cancelled','expired','invalid'
            $approvedStatuses = ['approved', 'active', 'valid'];
            $pendingStatuses = ['pending', 'under_review', 'review', 'processing'];
            $rejectedStatuses = ['rejected', 'denied', 'cancelled', 'invalid'];
            $expiredStatuses = ['expired'];
            
            $isApproved = in_array($dbStatus, $approvedStatuses);
            $isPending = in_array($dbStatus, $pendingStatuses);
            $isRejected = in_array($dbStatus, $rejectedStatuses);
            $isExpiredStatus = in_array($dbStatus, $expiredStatuses);
            
            log_message('info', '[QR-SCANNER] DETAILED STATUS CHECK:');
            log_message('info', '[QR-SCANNER] - Raw status from DB: "' . $rawStatus . '"');
            log_message('info', '[QR-SCANNER] - Cleaned status: "' . $dbStatus . '"');
            log_message('info', '[QR-SCANNER] - isApproved (' . implode(',', $approvedStatuses) . '): ' . ($isApproved ? 'TRUE' : 'FALSE'));
            log_message('info', '[QR-SCANNER] - isPending (' . implode(',', $pendingStatuses) . '): ' . ($isPending ? 'TRUE' : 'FALSE'));
            log_message('info', '[QR-SCANNER] - isRejected (' . implode(',', $rejectedStatuses) . '): ' . ($isRejected ? 'TRUE' : 'FALSE'));
            log_message('info', '[QR-SCANNER] - isExpiredStatus (' . implode(',', $expiredStatuses) . '): ' . ($isExpiredStatus ? 'TRUE' : 'FALSE'));
            
            log_message('info', '[QR-SCANNER] Status analysis - DB Status: ' . $dbStatus . ', isApproved: ' . ($isApproved ? 'YES' : 'NO') . ', isPending: ' . ($isPending ? 'YES' : 'NO'));

            // Check if QR code is expired (separate from vehicle pass validity)
            $qrExpired = false;
            $qrExpiryDate = $vehiclePass['qr_expires_at'] ?? null;
            
            if ($qrExpiryDate) {
                $qrExpired = strtotime($qrExpiryDate) < time();
                log_message('info', '[QR-SCANNER] QR expiry check - QR expires at: ' . $qrExpiryDate . ', isQRExpired: ' . ($qrExpired ? 'YES' : 'NO'));
            }
            
            // If QR code is expired, deny access regardless of vehicle pass status
            if ($qrExpired) {
                log_message('warning', '[QR-SCANNER] Vehicle pass QR code has expired: ' . $applicationNumber);
                return [
                    'type' => 'vehicle_pass',
                    'status' => 'qr_expired',
                    'application_id' => $vehiclePass['id'],
                    'application_number' => $vehiclePass['application_number'],
                    'student_name' => $vehiclePass['student_name'] ?? 'N/A',
                    'plate_number' => $vehiclePass['plate_number'] ?? 'N/A',
                    'vehicle_info' => trim(($vehiclePass['vehicle_make'] ?? '') . ' ' . ($vehiclePass['vehicle_model'] ?? '') . ' ' . ($vehiclePass['vehicle_year'] ?? '')),
                    'pass_status' => $vehiclePass['status'],
                    'qr_expires_at' => $qrExpiryDate,
                    'message' => '⏰ QR Code Expired',
                    'detail_message' => "This QR code has expired and can no longer be used for sticker assignment.\n\nQR Expired: " . date('M j, Y g:i A', strtotime($qrExpiryDate)) . "\nNote: Vehicle pass is still valid, but you need to contact admin for a new QR code.",
                    'qr_data' => $applicationNumber,
                    'can_access' => false,
                    'requires_sticker_input' => false,
                    'auto_action' => 'none'
                ];
            }

            // Determine final access status (vehicle pass doesn't expire, only QR code does)
            $canAccess = $isApproved;
            
            // FIXED: Determine display status based on conditions with proper priority
            $displayStatus = 'unknown';
            if ($isExpiredStatus) {
                $displayStatus = 'expired';
            } elseif ($isApproved) {
                $displayStatus = 'valid';
            } elseif ($isPending) {
                $displayStatus = 'pending';
            } elseif ($isRejected) {
                $displayStatus = 'rejected';
            } else {
                $displayStatus = 'inactive';
            }
            
            log_message('info', '[QR-SCANNER] FINAL STATUS DETERMINATION:');
            log_message('info', '[QR-SCANNER] - displayStatus: ' . $displayStatus);
            log_message('info', '[QR-SCANNER] - canAccess: ' . ($canAccess ? 'YES' : 'NO'));
            log_message('info', '[QR-SCANNER] - Logic: isApproved=' . ($isApproved ? 'T' : 'F') . ', isPending=' . ($isPending ? 'T' : 'F'));

            // Prepare comprehensive response with enhanced debugging
            $response = [
                'type' => 'vehicle_pass',
                'status' => $displayStatus,
                'application_id' => $vehiclePass['id'],
                'application_number' => $vehiclePass['application_number'],
                'vehicle_pass_number' => $vehiclePass['vehicle_pass_number'] ?? null,
                'student_name' => $vehiclePass['student_name'] ?? 'N/A',
                'student_id_number' => $vehiclePass['student_id_number'] ?? 'N/A',
                'student_email' => $vehiclePass['student_email'] ?? 'N/A',
                'department' => $vehiclePass['department'] ?? 'N/A',
                'phone' => $vehiclePass['phone'] ?? 'N/A',
                'plate_number' => $vehiclePass['plate_number'] ?? 'N/A',
                'vehicle_make' => $vehiclePass['vehicle_make'] ?? 'N/A',
                'vehicle_model' => $vehiclePass['vehicle_model'] ?? 'N/A',
                'vehicle_year' => $vehiclePass['vehicle_year'] ?? 'N/A',
                'vehicle_color' => $vehiclePass['vehicle_color'] ?? 'N/A',
                'vehicle_info' => trim(($vehiclePass['vehicle_make'] ?? '') . ' ' . ($vehiclePass['vehicle_model'] ?? '') . ' ' . ($vehiclePass['vehicle_year'] ?? '')),
                'pass_status' => $vehiclePass['status'], // Raw database status
                'database_status' => $dbStatus, // Cleaned database status
                'qr_expires_at' => $vehiclePass['qr_expires_at'] ?? null,
                'created_at' => $vehiclePass['created_at'],
                'approved_at' => $vehiclePass['approved_at'],
                'remarks' => $vehiclePass['remarks'] ?? 'None',
                'is_approved' => $isApproved,
                'is_pending' => $isPending,
                'is_rejected' => $isRejected,
                'can_access' => $canAccess,
                'sticker_number' => $vehiclePass['sticker_number'] ?? null,
                'sticker_assigned_at' => $vehiclePass['sticker_assigned_at'] ?? null,
                'sticker_assigned_by' => $vehiclePass['sticker_assigned_by'] ?? null,
                'message' => $this->getEnhancedVehiclePassStatusMessage($displayStatus, false, $rawStatus),
                'qr_data' => $applicationNumber,
                'requires_sticker_input' => $canAccess && !$vehiclePass['sticker_number'],
                'auto_action' => $canAccess ? 'show_sticker_form' : 'none',
                
                // Enhanced debugging info
                'debug_info' => [
                    'query_method' => 'getByApplicationNumberWithDetails',
                    'database_response' => 'success',
                    'raw_status_from_db' => $rawStatus,
                    'cleaned_status' => $dbStatus,
                    'status_arrays' => [
                        'approvedStatuses' => $approvedStatuses,
                        'pendingStatuses' => $pendingStatuses,
                        'rejectedStatuses' => $rejectedStatuses,
                        'expiredStatuses' => $expiredStatuses
                    ],
                    'status_checks' => [
                        'isApproved' => $isApproved,
                        'isPending' => $isPending,
                        'isRejected' => $isRejected,
                        'isExpiredStatus' => $isExpiredStatus,
                        'isExpired' => $isExpired
                    ],
                    'final_determination' => [
                        'displayStatus' => $displayStatus,
                        'canAccess' => $canAccess,
                        'logic_summary' => 'expired=' . ($isExpired ? 'T' : 'F') . ', approved=' . ($isApproved ? 'T' : 'F') . ', pending=' . ($isPending ? 'T' : 'F')
                    ],
                    'date_fields' => [
                        'approved_at' => $vehiclePass['approved_at'] ?? 'NULL',
                        'valid_from' => $vehiclePass['valid_from'] ?? 'NULL',
                        'valid_until' => $vehiclePass['valid_until'] ?? 'NULL'
                    ],
                    'data_quality' => [
                        'student_data_found' => !empty($vehiclePass['student_name']),
                        'vehicle_data_complete' => !empty($vehiclePass['plate_number']) && !empty($vehiclePass['vehicle_make'])
                    ],
                    'processing_info' => [
                        'processed_at' => date('Y-m-d H:i:s'),
                        'application_number_searched' => $applicationNumber
                    ]
                ]
            ];
            
            log_message('info', '[QR-SCANNER] Response prepared successfully with status: ' . $displayStatus);
            log_message('info', '[QR-SCANNER] Debug info: ' . json_encode($response['debug_info']));
            
            return $response;

        } catch (\Exception $e) {
            log_message('error', '[QR-SCANNER] Error processing vehicle pass application number: ' . $e->getMessage());
            log_message('error', '[QR-SCANNER] Stack trace: ' . $e->getTraceAsString());
            return [
                'type' => 'vehicle_pass',
                'status' => 'error',
                'message' => 'Failed to process vehicle pass application number: ' . $e->getMessage(),
                'application_number' => $applicationNumber,
                'debug_info' => [
                    'error' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'application_number_searched' => $applicationNumber
                ]
            ];
        }
    }
    /**
     * Process Vehicle Pass QR code - Show input form for sticker number
     */
    private function processVehiclePassQR($qrData)
    {
        try {
            $applicationId = $qrData['id'] ?? null;
            $vehiclePassNumber = $qrData['vehicle_pass_number'] ?? null;
            
            if (!$applicationId && !$vehiclePassNumber) {
                return [
                    'type' => 'vehicle_pass',
                    'status' => 'error',
                    'message' => 'Vehicle pass ID or number not found in QR code'
                ];
            }

            // Get vehicle pass from database
            if ($applicationId) {
                $vehiclePass = $this->vehiclePassModel->find($applicationId);
            } else {
                $vehiclePass = $this->vehiclePassModel->where('vehicle_pass_number', $vehiclePassNumber)->first();
            }
            
            if (!$vehiclePass) {
                return [
                    'type' => 'vehicle_pass',
                    'status' => 'error',
                    'message' => 'Vehicle pass not found in database',
                    'application_id' => $applicationId,
                    'vehicle_pass_number' => $vehiclePassNumber
                ];
            }

            // Check if vehicle pass is valid
            $isExpired = false;
            $isActive = $vehiclePass['status'] === 'approved';
            
            if ($vehiclePass['valid_until']) {
                $isExpired = strtotime($vehiclePass['valid_until']) < time();
            }

            $canAccess = $isActive && !$isExpired;

            // Get student details
            $db = \Config\Database::connect();
            $student = $db->table('student_profiles sp')
                         ->select('sp.name, sp.student_id_number, sa.email')
                         ->join('students_auth sa', 'sa.id = sp.student_id')
                         ->where('sp.student_id', $vehiclePass['student_id'])
                         ->get()
                         ->getRowArray();

            // Check if vehicle pass requires OR number (partially_approved means waiting for payment)
            $requiresORNumber = ($vehiclePass['approval_stage'] === 'partially_approved' && empty($vehiclePass['or_number']));
            $paymentCompleted = !empty($vehiclePass['or_number']) && !empty($vehiclePass['payment_completed_at']);

            return [
                'type' => 'vehicle_pass',
                'status' => $canAccess ? 'valid' : ($isExpired ? 'expired' : 'inactive'),
                'application_id' => $vehiclePass['id'],
                'vehicle_pass_number' => $vehiclePass['vehicle_pass_number'],
                'student_name' => $student['name'] ?? $qrData['student_name'] ?? 'N/A',
                'student_id_number' => $student['student_id_number'] ?? $qrData['student_id_number'] ?? 'N/A',
                'plate_number' => $vehiclePass['plate_number'],
                'vehicle_info' => trim(($vehiclePass['vehicle_make'] ?? '') . ' ' . ($vehiclePass['vehicle_model'] ?? '')),
                'vehicle_color' => $vehiclePass['vehicle_color'] ?? 'N/A',
                'pass_status' => $vehiclePass['status'],
                'approval_stage' => $vehiclePass['approval_stage'],
                'price' => $vehiclePass['price'],
                'applicant_type' => $vehiclePass['applicant_type'],
                'or_number' => $vehiclePass['or_number'],
                'payment_completed' => $paymentCompleted,
                'valid_from' => $vehiclePass['valid_from'],
                'valid_until' => $vehiclePass['valid_until'],
                'is_expired' => $isExpired,
                'is_active' => $isActive,
                'can_access' => $canAccess,
                'message' => $requiresORNumber ? 'Vehicle pass scanned. Awaiting cashier OR number entry for payment completion.' : $this->getVehiclePassStatusMessage($vehiclePass['status'], $isExpired),
                'qr_data' => $qrData,
                'requires_or_number' => $requiresORNumber,
                'requires_sticker_input' => $canAccess && $paymentCompleted, // Show sticker input only if payment completed
                'auto_action' => $requiresORNumber ? 'show_or_number_form' : 'show_sticker_form',
                'next_step' => $requiresORNumber ? 'Cashier must input OR number to complete payment' : ($canAccess ? 'Ready for sticker assignment' : 'Access denied')
            ];

        } catch (\Exception $e) {
            log_message('error', '[QR-SCANNER] Error processing vehicle pass QR: ' . $e->getMessage());
            return [
                'type' => 'vehicle_pass',
                'status' => 'error',
                'message' => 'Failed to process vehicle pass QR: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Complete order transaction (internal method)
     */
    private function completeOrderInternal($orderId, $action)
    {
        try {
            $order = $this->orderModel->find($orderId);
            
            if (!$order) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Order not found'
                ]);
            }

            // Update order status based on action
            $newStatus = 'completed';
            $adminId = session()->get('admin_id') ?? 1; // Default admin if not set
            
            $updateData = [
                'status' => $newStatus,
                'completed_at' => date('Y-m-d H:i:s'),
                'completed_by' => $adminId
            ];

            if ($action === 'scan') {
                $updateData['qr_scanned_at'] = date('Y-m-d H:i:s');
            }

            $success = $this->orderModel->update($orderId, $updateData);
            
            if ($success) {
                log_message('info', '[QR-SCANNER] Order completed: ' . $orderId . ' by admin: ' . $adminId);
                
                return $this->response->setJSON([
                    'success' => true,
                    'message' => 'Order marked as completed successfully',
                    'order_id' => $orderId,
                    'new_status' => $newStatus
                ]);
            } else {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Failed to update order status'
                ]);
            }

        } catch (\Exception $e) {
            log_message('error', '[QR-SCANNER] Error completing order: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'System error occurred'
            ]);
        }
    }

    /**
     * Process vehicle pass access
     */
    private function processVehiclePass($applicationId, $action)
    {
        try {
            $vehiclePass = $this->vehiclePassModel->find($applicationId);
            
            if (!$vehiclePass) {
                return $this->response->setJSON([
                    'success' => false,
                    'error' => 'Vehicle pass not found'
                ]);
            }

            // Log the access attempt
            $adminId = session()->get('admin_id') ?? 1;
            $accessTime = date('Y-m-d H:i:s');
            
            // For vehicle passes, we just log the scan - don't change status
            // You might want to create a separate access log table
            
            log_message('info', '[QR-SCANNER] Vehicle pass accessed: ' . $applicationId . ' by admin: ' . $adminId);
            
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Vehicle pass access logged successfully',
                'application_id' => $applicationId,
                'access_time' => $accessTime
            ]);

        } catch (\Exception $e) {
            log_message('error', '[QR-SCANNER] Error processing vehicle pass: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => 'System error occurred'
            ]);
        }
    }

    /**
     * Get order status message
     */
    private function getOrderStatusMessage($status, $isExpired)
    {
        if ($isExpired) {
            return ' This order QR code has expired';
        }

        switch ($status) {
            case 'pending':
                return ' Order is still pending - cannot complete yet';
            case 'confirmed':
                return ' Order confirmed - ready to complete';
            case 'ready_for_pickup':
                return ' Order ready for pickup - can complete now';
            case 'completed':
                return ' Order already completed';
            case 'cancelled':
                return ' Order has been cancelled';
            default:
                return ' Unknown order status: ' . $status;
        }
    }

    /**
     * Get enhanced vehicle pass status message with debugging info
     */
    private function getEnhancedVehiclePassStatusMessage($displayStatus, $isExpired, $dbStatus)
    {
        if ($isExpired) {
            return '⚠️ This vehicle pass has expired and cannot be used for campus access';
        }

        switch ($displayStatus) {
            case 'valid':
                return '✅ Vehicle pass is APPROVED and valid for campus access';
            case 'pending':
                return '🕒 Vehicle pass application is still PENDING approval';
            case 'rejected':
                return '❌ Vehicle pass application was REJECTED';
            case 'cancelled':
                return '❌ Vehicle pass application was CANCELLED';
            case 'inactive':
                return '⚠️ Vehicle pass is not active (Status: ' . $dbStatus . ')';
            default:
                return '❓ Unknown vehicle pass status: ' . $dbStatus . ' (Display: ' . $displayStatus . ')';
        }
    }

    /**
     * Get vehicle pass status message (legacy method)
     */
    private function getVehiclePassStatusMessage($status, $isExpired)
    {
        if ($isExpired) {
            return '⚠️ This vehicle pass has expired';
        }

        switch ($status) {
            case 'approved':
                return '✅ Vehicle pass is active and valid';
            case 'pending':
                return '🕒 Vehicle pass application is still pending';
            case 'rejected':
                return '❌ Vehicle pass application was rejected';
            case 'cancelled':
                return '❌ Vehicle pass application was cancelled';
            default:
                return '❓ Unknown vehicle pass status: ' . $status;
        }
    }

    /**
     * Get system recommendations
     */
    private function getSystemRecommendations($status)
    {
        $recommendations = [];

        if (!$status['qr_decoder_library']) {
            $recommendations[] = 'Install QR decoder library (khanamiryan/qrcode-detector-decoder) for image scanning';
        }
        
        if (!$status['qr_generator_library']) {
            $recommendations[] = 'Install QR generator library (endroid/qr-code) for QR code generation';
        }

        if (!$status['gd_extension']) {
            $recommendations[] = 'Enable GD extension for image processing';
        }

        if (!$status['file_upload_enabled']) {
            $recommendations[] = 'Enable file uploads in PHP configuration';
        }

        if (!$status['temp_dir_writable']) {
            $recommendations[] = 'Make uploads directory writable';
        }

        if (empty($recommendations)) {
            $recommendations[] = 'System is properly configured for QR scanning';
        }

        return $recommendations;
    }
}