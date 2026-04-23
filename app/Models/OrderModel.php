<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderModel extends Model
{
    protected $table = 'orders';
    protected $primaryKey = 'id';
    
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    
    protected $allowedFields = [
        'student_id',
        'order_number',
        'customer_first_name',
        'customer_middle_name',
        'customer_last_name',
        'customer_email',
        'customer_phone',
        'pickup_location',
        'special_instructions',
        'payment_method',
        'total_amount',
        'or_number',
        'or_number_entered_at',
        'or_number_entered_by',
        'payment_completed_at',
        'status',
        'cancelled_at',
        'cancellation_reason',
        'order_type',
        'qr_code',
        'qr_expires_at',
        'qr_scanned',
        'admin_verified_by',
        'admin_verified_at',
        'qr_scanned_at',
        'confirmed_at',
        'ready_at',
        'is_returnable',
        'return_deadline',
        'has_return_request',
        'created_via_admin_checkout',
        'admin_checkout_by',
        'admin_checkout_at'
    ];
    
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    
    protected $validationRules = [
        'student_id' => 'required|integer',
        'total_amount' => 'required|decimal',
        'status' => 'required|in_list[pending,confirmed,ready,awaiting_or,completed,cancelled]'
    ];
    
    protected $validationMessages = [
        'student_id' => [
            'required' => 'Student ID is required',
            'integer' => 'Student ID must be a valid number'
        ],
        'total_amount' => [
            'required' => 'Total amount is required',
            'decimal' => 'Total amount must be a valid decimal number'
        ],
        'status' => [
            'required' => 'Order status is required',
            'in_list' => 'Invalid order status'
        ]
    ];
    
    protected $skipValidation = false;
    protected $cleanValidationRules = true;

    /**
     * Override update method to ensure proper parameter handling
     */
    public function update($id = null, $data = null): bool
    {
        // Ensure $id is properly cast to integer
        if ($id !== null) {
            $id = (int) $id;
        }
        
        // Ensure $data is an associative array with string keys
        if (is_array($data)) {
            $cleanData = [];
            foreach ($data as $key => $value) {
                $cleanData[(string) $key] = $value;
            }
            $data = $cleanData;
        }
        
        return parent::update($id, $data);
    }
    
    /**
     * Update order status and handle stock management
     */
    public function updateOrderStatus($orderId, $newStatus, $userId = null)
    {
        $db = \Config\Database::connect();
        $db->transStart();
        
        try {
            // Get current order details
            $currentOrder = $this->find($orderId);
            if (!$currentOrder) {
                $db->transRollback();
                return ['success' => false, 'message' => 'Order not found'];
            }
            
            $oldStatus = $currentOrder['status'];
            
            // Update order status
            $updateData = ['status' => $newStatus];
            if ($userId) {
                $updateData['admin_verified_by'] = $userId;
                $updateData['admin_verified_at'] = date('Y-m-d H:i:s');
            }
            
            $updated = $this->update($orderId, $updateData);
            if (!$updated) {
                $db->transRollback();
                return ['success' => false, 'message' => 'Failed to update order status'];
            }
            
            // Handle stock management based on status changes
            $stockResult = $this->handleStockManagement($orderId, $oldStatus, $newStatus);
            if (!$stockResult['success']) {
                $db->transRollback();
                return $stockResult;
            }
            
            $db->transComplete();
            
            if ($db->transStatus() === false) {
                return ['success' => false, 'message' => 'Transaction failed'];
            }
            
            return [
                'success' => true, 
                'message' => 'Order status updated successfully',
                'stock_changes' => $stockResult['changes'] ?? []
            ];
            
        } catch (\Exception $e) {
            $db->transRollback();
            log_message('error', 'Order status update error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Error updating order status: ' . $e->getMessage()];
        }
    }
    
    /**
     * Handle stock management when order status changes
     */
    private function handleStockManagement($orderId, $oldStatus, $newStatus)
    {
        $db = \Config\Database::connect();
        $changes = [];
        
        try {
            // Get order items
            $orderItems = $db->table('order_items')
                            ->where('order_id', $orderId)
                            ->get()
                            ->getResultArray();
            
            if (empty($orderItems)) {
                return ['success' => true, 'changes' => []];
            }
            
            // Stock deduction: when order becomes 'ready' (ready for pickup)
            if ($oldStatus !== 'ready' && $newStatus === 'ready') {
                foreach ($orderItems as $item) {
                    $productId = $item['product_id'];
                    $quantity = $item['quantity'];
                    
                    // Get current stock
                    $product = $db->table('products')
                                 ->where('id', $productId)
                                 ->get()
                                 ->getRowArray();
                    
                    if (!$product) {
                        return ['success' => false, 'message' => "Product ID {$productId} not found"];
                    }
                    
                    $currentStock = $product['stock'];
                    $newStock = max(0, $currentStock - $quantity);
                    
                    // Update product stock
                    $updated = $db->table('products')
                                 ->where('id', $productId)
                                 ->update([
                                     'stock' => $newStock,
                                     'updated_at' => date('Y-m-d H:i:s')
                                 ]);
                    
                    if (!$updated) {
                        return ['success' => false, 'message' => "Failed to update stock for product ID {$productId}"];
                    }
                    
                    $changes[] = [
                        'product_id' => $productId,
                        'product_name' => $product['name'],
                        'action' => 'decreased',
                        'quantity' => $quantity,
                        'old_stock' => $currentStock,
                        'new_stock' => $newStock
                    ];
                    
                    // Log stock change
                    $db->table('stock_changes')->insert([
                        'product_id' => $productId,
                        'order_id' => $orderId,
                        'change_type' => 'order_ready',
                        'quantity_changed' => -$quantity,
                        'old_stock' => $currentStock,
                        'new_stock' => $newStock,
                        'created_at' => date('Y-m-d H:i:s')
                    ]);
                }
            }
            
            // Stock restoration: when ready order is cancelled
            elseif ($oldStatus === 'ready' && $newStatus === 'cancelled') {
                foreach ($orderItems as $item) {
                    $productId = $item['product_id'];
                    $quantity = $item['quantity'];
                    
                    // Get current stock
                    $product = $db->table('products')
                                 ->where('id', $productId)
                                 ->get()
                                 ->getRowArray();
                    
                    if (!$product) {
                        return ['success' => false, 'message' => "Product ID {$productId} not found"];
                    }
                    
                    $currentStock = $product['stock'];
                    $newStock = $currentStock + $quantity;
                    
                    // Update product stock
                    $updated = $db->table('products')
                                 ->where('id', $productId)
                                 ->update([
                                     'stock' => $newStock,
                                     'updated_at' => date('Y-m-d H:i:s')
                                 ]);
                    
                    if (!$updated) {
                        return ['success' => false, 'message' => "Failed to restore stock for product ID {$productId}"];
                    }
                    
                    $changes[] = [
                        'product_id' => $productId,
                        'product_name' => $product['name'],
                        'action' => 'restored',
                        'quantity' => $quantity,
                        'old_stock' => $currentStock,
                        'new_stock' => $newStock
                    ];
                    
                    // Log stock change
                    $db->table('stock_changes')->insert([
                        'product_id' => $productId,
                        'order_id' => $orderId,
                        'change_type' => 'order_cancelled',
                        'quantity_changed' => $quantity,
                        'old_stock' => $currentStock,
                        'new_stock' => $newStock,
                        'created_at' => date('Y-m-d H:i:s')
                    ]);
                }
            }
            
            return ['success' => true, 'changes' => $changes];
            
        } catch (\Exception $e) {
            log_message('error', 'Stock management error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Stock management error: ' . $e->getMessage()];
        }
    }

    /**
     * Get orders with student information
     */
    public function getOrdersWithStudent($studentId = null)
    {
        $builder = $this->db->table($this->table);
        $builder->select('orders.*, sp.name as student_name, sa.email as student_email');
        $builder->join('students_auth sa', 'sa.id = orders.student_id', 'left');
        $builder->join('student_profiles sp', 'sp.student_id = sa.id', 'left');
        
        if ($studentId) {
            $builder->where('orders.student_id', $studentId);
        }
        
        $builder->orderBy('orders.created_at', 'DESC');
        
        return $builder->get()->getResultArray();
    }

    /**
     * Get order statistics
     */
    public function getOrderStats($studentId = null)
    {
        $builder = $this->db->table($this->table);
        
        if ($studentId) {
            $builder->where('student_id', $studentId);
        }
        
        $stats = [
            'total' => $builder->countAllResults(false),
            'pending' => $builder->where('status', 'pending')->countAllResults(false),
            'confirmed' => $builder->where('status', 'confirmed')->countAllResults(false),
            'completed' => $builder->where('status', 'completed')->countAllResults(false),
            'cancelled' => $builder->where('status', 'cancelled')->countAllResults()
        ];
        
        // Get total revenue
        $revenueBuilder = $this->db->table($this->table);
        if ($studentId) {
            $revenueBuilder->where('student_id', $studentId);
        }
        $revenueBuilder->where('status', 'completed');
        $revenueBuilder->selectSum('total_amount', 'total_revenue');
        $revenueResult = $revenueBuilder->get()->getRowArray();
        
        $stats['total_revenue'] = $revenueResult['total_revenue'] ?? 0;
        
        return $stats;
    }

    /**
     * Get recent orders
     */
    public function getRecentOrders($limit = 10, $studentId = null)
    {
        $builder = $this->db->table($this->table);
        $builder->select('orders.*, sp.name as student_name');
        $builder->join('students_auth sa', 'sa.id = orders.student_id', 'left');
        $builder->join('student_profiles sp', 'sp.student_id = sa.id', 'left');
        
        if ($studentId) {
            $builder->where('orders.student_id', $studentId);
        }
        
        $builder->orderBy('orders.created_at', 'DESC');
        $builder->limit($limit);
        
        return $builder->get()->getResultArray();
    }

    /**
     * Search orders
     */
    public function searchOrders($searchTerm, $studentId = null)
    {
        $builder = $this->db->table($this->table);
        $builder->select('orders.*, sp.name as student_name');
        $builder->join('students_auth sa', 'sa.id = orders.student_id', 'left');
        $builder->join('student_profiles sp', 'sp.student_id = sa.id', 'left');
        
        if ($studentId) {
            $builder->where('orders.student_id', $studentId);
        }
        
        $builder->groupStart()
               ->like('orders.order_number', $searchTerm)
               ->orLike('orders.customer_first_name', $searchTerm)
               ->orLike('orders.customer_middle_name', $searchTerm)
               ->orLike('orders.customer_last_name', $searchTerm)
               ->orLike('sp.name', $searchTerm)
               ->groupEnd();
               
        $builder->orderBy('orders.created_at', 'DESC');
        
        return $builder->get()->getResultArray();
    }

    /**
     * Update order status with automatic email notifications and revenue tracking
     */
    public function updateStatus($orderId, $status, $notes = null)
    {
        // Get order details before update for email notification and revenue tracking
        $orderDetails = $this->getOrderWithDetails($orderId);
        
        $updateData = [
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        if ($notes) {
            $updateData['notes'] = $notes;
        }
        
        // Add timestamp for specific statuses
        if ($status === 'completed') {
            $updateData['completed_at'] = date('Y-m-d H:i:s');
        } elseif ($status === 'cancelled') {
            $updateData['cancelled_at'] = date('Y-m-d H:i:s');
        }
        
        // Update the order
        $updateResult = $this->update($orderId, $updateData);
        
        // If status changed to completed and update was successful
        if ($updateResult && $status === 'completed' && $orderDetails) {
            // Send email notification
            $this->sendOrderCompletedEmail($orderDetails);
            
            // Update revenue tracking
            $this->updateRevenueTracking($orderDetails);
        }
        
        return $updateResult;
    }
    
    /**
     * Update revenue tracking when order is completed
     */
    private function updateRevenueTracking($orderDetails)
    {
        try {
            $db = \Config\Database::connect();
            $orderAmount = (float) $orderDetails['total_amount'];
            $studentId = (int) $orderDetails['student_id'];
            
            // Update student's total_spent
            $db->query("
                UPDATE student_profiles 
                SET total_spent = total_spent + ?,
                    updated_at = NOW()
                WHERE student_id = ?
            ", [$orderAmount, $studentId]);
            
            // Update system total revenue
            $db->query("
                UPDATE system_stats 
                SET stat_value = stat_value + ?,
                    updated_at = NOW()
                WHERE stat_key = 'total_revenue'
            ", [$orderAmount]);
            
            log_message('info', "[REVENUE-TRACKING] Updated revenue tracking for order {$orderDetails['order_number']}: +₱{$orderAmount} (Student ID: {$studentId})");
            
        } catch (\Exception $e) {
            // Don't fail the order completion if revenue tracking fails
            log_message('error', '[REVENUE-TRACKING] Failed to update revenue tracking: ' . $e->getMessage());
        }
    }
    
    /**
     * Get order with full details including items
     */
    private function getOrderWithDetails($orderId)
    {
        try {
            // Get order with student info
            $builder = $this->db->table($this->table);
            $builder->select('orders.*, sp.name as student_name, sa.email as student_email');
            $builder->join('students_auth sa', 'sa.id = orders.student_id', 'left');
            $builder->join('student_profiles sp', 'sp.student_id = sa.id', 'left');
            $builder->where('orders.id', $orderId);
            $order = $builder->get()->getRowArray();
            
            if (!$order) {
                return null;
            }
            
            // Get order items
            $itemsBuilder = $this->db->table('order_items oi');
            $itemsBuilder->select('oi.*, p.name as product_name');
            $itemsBuilder->join('products p', 'p.id = oi.product_id', 'left');
            $itemsBuilder->where('oi.order_id', $orderId);
            $items = $itemsBuilder->get()->getResultArray();
            
            $order['items'] = $items;
            return $order;
            
        } catch (\Exception $e) {
            log_message('error', '[ORDER-MODEL] Failed to get order details for ID ' . $orderId . ': ' . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Send order completed email notification
     */
    private function sendOrderCompletedEmail($orderDetails)
    {
        try {
            // Check if we have required email information
            if (!isset($orderDetails['student_email']) || !isset($orderDetails['student_name'])) {
                log_message('warning', '[ORDER-MODEL] Missing student email or name for order completion notification');
                return false;
            }
            
            // Map pickup location for email
            $pickupLocations = [
                'main_office' => 'Main Office - Production and Auxiliary Services',
                'cafeteria' => 'Cafeteria Building', 
                'library' => 'Library Building'
            ];
            
            // Prepare order details for email
            $emailOrderDetails = [
                'order_number' => $orderDetails['order_number'],
                'order_date' => $orderDetails['created_at'],
                'completion_date' => date('Y-m-d H:i:s'),
                'total_amount' => (float) $orderDetails['total_amount'],
                'pickup_location' => $pickupLocations[$orderDetails['pickup_location']] ?? 'CSPC Campus Store',
                'items' => []
            ];
            
            // Format order items for email
            if (isset($orderDetails['items']) && is_array($orderDetails['items'])) {
                foreach ($orderDetails['items'] as $item) {
                    $emailOrderDetails['items'][] = [
                        'name' => $item['product_name'] ?? 'Product #' . $item['product_id'],
                        'quantity' => (int) $item['quantity'],
                        'price' => (float) $item['price']
                    ];
                }
            }
            
            // Send order completed email
            $emailService = new \App\Services\EmailService();
            $emailSent = $emailService->sendOrderCompletedEmail(
                $orderDetails['student_email'],
                $orderDetails['student_name'],
                $emailOrderDetails
            );
            
            if ($emailSent) {
                log_message('info', '[ORDER-MODEL] Order completed email sent successfully to: ' . $orderDetails['student_email'] . ' for order: ' . $orderDetails['order_number']);
            } else {
                log_message('error', '[ORDER-MODEL] Failed to send order completed email to: ' . $orderDetails['student_email'] . ' for order: ' . $orderDetails['order_number']);
            }
            
            return $emailSent;
            
        } catch (\Exception $e) {
            // Don't fail the status update if email fails
            log_message('error', '[ORDER-MODEL] Order completed email notification failed: ' . $e->getMessage());
            log_message('error', '[ORDER-MODEL] Email error trace: ' . $e->getTraceAsString());
            return false;
        }
    }

    /**
     * Get orders by date range
     */
    public function getOrdersByDateRange($startDate, $endDate, $studentId = null)
    {
        $builder = $this->db->table($this->table);
        $builder->select('orders.*, sp.name as student_name');
        $builder->join('students_auth sa', 'sa.id = orders.student_id', 'left');
        $builder->join('student_profiles sp', 'sp.student_id = sa.id', 'left');
        
        if ($studentId) {
            $builder->where('orders.student_id', $studentId);
        }
        
        $builder->where('orders.created_at >=', $startDate);
        $builder->where('orders.created_at <=', $endDate);
        $builder->orderBy('orders.created_at', 'DESC');
        
        return $builder->get()->getResultArray();
    }

    /**
     * Get top selling items from orders
     */
    public function getTopSellingItems($limit = 10)
    {
        $db = \Config\Database::connect();
        
        // Get top selling items from order_items table
        $builder = $db->table('order_items oi');
        $builder->select('oi.product_id, p.name as product_name, SUM(oi.quantity) as total_quantity, COUNT(DISTINCT oi.order_id) as order_count');
        $builder->join('products p', 'p.id = oi.product_id', 'left');
        $builder->join('orders o', 'o.id = oi.order_id AND o.status = "completed"', 'inner');
        $builder->groupBy('oi.product_id, p.name');
        $builder->orderBy('total_quantity', 'DESC');
        $builder->limit($limit);
        
        return $builder->get()->getResultArray();
    }

    /**
     * Generate a unique order number in PAXSYYYYMMDD + 5-digit format
     */
    public function generateOrderNumber()
    {
        $prefix = 'PAXS';
        $timestamp = date('Ymd'); // YYYYMMDD format
        
        // Get the count of orders created today to generate next sequence
        $today = date('Y-m-d');
        $todayCount = $this->where('DATE(created_at)', $today)->countAllResults();
        
        // Start sequence from 1, format as 5-digit number
        $sequence = str_pad($todayCount + 1, 5, '0', STR_PAD_LEFT);
        
        // Ensure uniqueness by checking if order number already exists
        do {
            $orderNumber = $prefix . $timestamp . $sequence;
            $existing = $this->where('order_number', $orderNumber)->first();
            
            // If exists, increment sequence
            if ($existing) {
                $todayCount++;
                $sequence = str_pad($todayCount + 1, 5, '0', STR_PAD_LEFT);
            }
        } while ($existing);
        
        return $orderNumber;
    }

    /**
     * Get student's total spent amount
     */
    public function getStudentTotalSpent($studentId)
    {
        try {
            $db = \Config\Database::connect();
            $builder = $db->table('student_profiles');
            $builder->select('total_spent');
            $builder->where('student_id', $studentId);
            $result = $builder->get()->getRowArray();
            
            return $result ? (float) $result['total_spent'] : 0.00;
        } catch (\Exception $e) {
            log_message('error', '[ORDER-MODEL] Failed to get student total spent: ' . $e->getMessage());
            return 0.00;
        }
    }
    
    /**
     * Get system total revenue
     */
    public function getSystemTotalRevenue()
    {
        try {
            $db = \Config\Database::connect();
            
            // Calculate total revenue from completed orders directly
            $builder = $db->table('orders');
            $builder->selectSum('total_amount', 'total_revenue');
            $builder->where('status', 'completed');
            $result = $builder->get()->getRowArray();
            
            return $result ? (float) $result['total_revenue'] : 0.00;
        } catch (\Exception $e) {
            log_message('error', '[ORDER-MODEL] Failed to get system total revenue: ' . $e->getMessage());
            return 0.00;
        }
    }
    
    /**
     * Recalculate and sync student total spent (for data integrity)
     */
    public function syncStudentTotalSpent($studentId)
    {
        try {
            $db = \Config\Database::connect();
            
            // Calculate actual total from completed orders
            $builder = $db->table('orders');
            $builder->selectSum('total_amount', 'calculated_total');
            $builder->where('student_id', $studentId);
            $builder->where('status', 'completed');
            $result = $builder->get()->getRowArray();
            
            $calculatedTotal = $result ? (float) $result['calculated_total'] : 0.00;
            
            // Update student profile
            $db->table('student_profiles')
                ->where('student_id', $studentId)
                ->update([
                    'total_spent' => $calculatedTotal,
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
                
            log_message('info', "[REVENUE-SYNC] Synced student {$studentId} total spent: ₱{$calculatedTotal}");
            return $calculatedTotal;
            
        } catch (\Exception $e) {
            log_message('error', '[REVENUE-SYNC] Failed to sync student total spent: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Recalculate and sync system total revenue (for data integrity)
     * This method now just returns the calculated total since we're calculating directly from orders
     */
    public function syncSystemTotalRevenue()
    {
        try {
            // Just return the calculated total from completed orders
            return $this->getSystemTotalRevenue();
        } catch (\Exception $e) {
            log_message('error', '[REVENUE-SYNC] Failed to sync system total revenue: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Generate a verification token for QR codes
     */
    public function generateVerificationToken()
    {
        return bin2hex(random_bytes(16)); // 32 character hex string
    }

    /**
     * Check and update expired QR codes for orders (on-the-fly validation)
     * This method automatically marks orders as 'expired' when their QR code expires
     * Call this method before displaying orders or during order lookup
     * 
     * @param int|null $studentId Optional - check only for specific student
     * @return array Statistics about updated orders
     */
    public function checkAndExpireOrders(?int $studentId = null): array
    {
        $now = date('Y-m-d H:i:s');
        $stats = ['checked' => 0, 'expired' => 0, 'orders' => []];
        
        try {
            // Build query for pending orders with expired QR codes
            $builder = $this->builder();
            $builder->where('status', 'pending')
                    ->where('qr_expires_at IS NOT NULL')
                    ->where('qr_expires_at <', $now);
            
            if ($studentId !== null) {
                $builder->where('student_id', $studentId);
            }
            
            $expiredOrders = $builder->get()->getResultArray();
            $stats['checked'] = count($expiredOrders);
            
            foreach ($expiredOrders as $order) {
                // Update order status to expired
                $this->update($order['id'], [
                    'status' => 'expired',
                    'cancelled_at' => $now,
                    'cancellation_reason' => 'QR code expired - payment window elapsed'
                ]);
                
                $stats['expired']++;
                $stats['orders'][] = $order['order_number'];
                
                // Create notification for the student
                $this->createExpirationNotification($order);
                
                log_message('info', "[ORDER-EXPIRATION] Order {$order['order_number']} marked as expired (QR expired at {$order['qr_expires_at']})");
            }
            
            if ($stats['expired'] > 0) {
                log_message('info', "[ORDER-EXPIRATION] Auto-expired {$stats['expired']} orders with expired QR codes");
            }
            
        } catch (\Exception $e) {
            log_message('error', '[ORDER-EXPIRATION] Error checking expired orders: ' . $e->getMessage());
        }
        
        return $stats;
    }

    /**
     * Check single order expiration status and update if needed
     * 
     * @param int $orderId The order ID to check
     * @return array|null The order data (updated if expired), or null if not found
     */
    public function checkAndGetOrder(int $orderId): ?array
    {
        $order = $this->find($orderId);
        
        if (!$order) {
            return null;
        }
        
        // Check if order should be expired
        if ($order['status'] === 'pending' && 
            !empty($order['qr_expires_at']) && 
            strtotime($order['qr_expires_at']) < time()) {
            
            $now = date('Y-m-d H:i:s');
            $this->update($orderId, [
                'status' => 'expired',
                'cancelled_at' => $now,
                'cancellation_reason' => 'QR code expired - payment window elapsed'
            ]);
            
            // Create notification
            $this->createExpirationNotification($order);
            
            log_message('info', "[ORDER-EXPIRATION] Order {$order['order_number']} marked as expired on access");
            
            // Return updated order
            return $this->find($orderId);
        }
        
        return $order;
    }

    /**
     * Create notification for expired order
     * 
     * @param array $order The order data
     */
    protected function createExpirationNotification(array $order): void
    {
        try {
            $notificationModel = new \App\Models\NotificationModel();
            $notificationModel->insert([
                'student_id' => $order['student_id'],
                'type' => 'order_expired',
                'title' => 'Order Expired',
                'message' => "Your order #{$order['order_number']} has expired. The QR code payment window has elapsed. Please create a new order if you still wish to make this purchase.",
                'data' => json_encode([
                    'order_id' => $order['id'],
                    'order_number' => $order['order_number'],
                    'expired_at' => date('Y-m-d H:i:s')
                ]),
                'is_read' => 0,
                'created_at' => date('Y-m-d H:i:s')
            ]);
        } catch (\Exception $e) {
            log_message('error', '[ORDER-EXPIRATION] Failed to create expiration notification: ' . $e->getMessage());
        }
    }

    /**
     * Get orders with automatic expiration check
     * Use this instead of direct find/findAll for student-facing views
     * 
     * @param int $studentId The student ID
     * @return array Orders with expiration status updated
     */
    public function getStudentOrdersWithExpirationCheck(int $studentId): array
    {
        // First, check and update any expired orders
        $this->checkAndExpireOrders($studentId);
        
        // Then return all orders for the student
        return $this->where('student_id', $studentId)
                    ->orderBy('created_at', 'DESC')
                    ->findAll();
    }
}